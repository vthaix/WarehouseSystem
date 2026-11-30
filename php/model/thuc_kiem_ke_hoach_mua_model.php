<?php
// =============================================================================
// THỰC KIỂM THEO KẾ HOẠCH MUA — giống src/modules/quality/purchase-plan-check.js
//   Đợt kiểm tra lập theo kế hoạch mua nhưng hàng về chưa thành lô: Ban kiểm kê đếm,
//   QA/QC ghi lượng thực nhận / đạt / lỗi ngay trên từng dòng đơn mua (bảng ThucKiemKeHoachMua).
//   Đủ kết quả thì đợt hoàn tất; quản lý kho tạo lô cho phần đạt, phần lỗi giữ trên kết quả gốc.
// =============================================================================

class ThucKiemKeHoachMuaModel extends ModelCoSo
{
    private static function luong($v): int
    {
        return so_luong(chuoi_js($v), false);
    }

    /** Đợt kiểm tra theo kế hoạch mua mà người dùng được xem (hoặc được phân công). */
    public static function dot(array $u, $ma, bool $khoa = false): array
    {
        kiem_vai_tro($u, ['DIRECTOR', 'WAREHOUSE_MANAGER', 'QC_INSPECTOR', 'STOCKTAKER']);
        loi(!la_ma($ma), 'NOT_FOUND', 'Đợt không hợp lệ.', 404);
        $r = self::mot(
            "SELECT * FROM DotKiemKe WHERE MaBanGhi=? AND LoaiDot='QUALITY_CHECK'" .
                ($khoa ? ' FOR UPDATE' : ''),
            [(string) $ma]
        );
        loi(
            !$r || !co_gia_tri($r['MaKeHoachMuaQC']) || !co_gia_tri($r['KiemTheoKeHoach']),
            'NOT_FOUND',
            'Đợt không thực kiểm trực tiếp theo kế hoạch mua.',
            404
        );
        if (!array_intersect(['DIRECTOR', 'WAREHOUSE_MANAGER'], $u['roles'])) {
            loi(
                !self::tat_ca(
                    'SELECT MaNguoiDung FROM PhanCongLichKiemTra WHERE MaLichKiemTra=? AND MaNguoiDung=?',
                    [(string) $ma, $u['id']]
                ),
                'FORBIDDEN',
                'Không được phân công đợt này.',
                403
            );
        }
        return $r;
    }

    /** Các dòng đơn mua của kế hoạch kèm kết quả đếm / QC đã ghi trong đợt. */
    public static function dong(array $r): array
    {
        $dong = self::tat_ca(
            'SELECT pl.MaBanGhi AS MaChiTietDonMuaHang,pl.MaMatHang,COALESCE(pl.MaNhaCungCap,' .
                'p.MaNhaCungCap) AS MaNhaCungCap,i.Ten AS item_name,u.Ten AS unit,' .
                'pl.SoLuong AS planned_quantity,' .
                'GREATEST(pl.SoLuong-COALESCE((SELECT SUM(dl.SoLuongNhan)' .
                ' FROM ChiTietLo dl' .
                ' WHERE dl.MaChiTietDonMuaHang=pl.MaBanGhi),' .
                '0)-COALESCE((SELECT SUM(IF(prev.MaLo IS NULL,prev.ThucNhan,prev.SoLoi))' .
                ' FROM ThucKiemKeHoachMua prev' .
                ' WHERE prev.MaDongDonMua=pl.MaBanGhi AND prev.MaDot<>?),0),0) AS remaining_quantity,' .
                's.SoDem AS counted_quantity,s.ThucNhan AS SoLuongNhan,s.SoDat AS SoLuongDat,s.SoLoi AS SoLuongLoi,s.MoTaLoi AS Loi,s.NguoiQC AS MaNguoiKiemTra,s.NgayQC AS NgayKiemTra,s.MaLo AS MaChiTietLo,' .
                'pl.SoNgayHanDung AS supplier_life_days,s.SoNgayHanDung AS saved_life_days,s.NgaySanXuat AS NgaySanXuat,s.HanSuDung AS HanSuDung,n.BangGiaNCC' .
                ' FROM DonMuaHang p' .
                ' JOIN ChiTietDonMuaHang pl ON pl.MaDonMuaHang=p.MaBanGhi' .
                ' JOIN MatHang i ON i.MaBanGhi=pl.MaMatHang' .
                ' JOIN NguyenVatLieu n ON n.MaMatHang=i.MaBanGhi' .
                ' JOIN DonViTinh u ON u.MaBanGhi=i.MaDonViTinh' .
                ' LEFT JOIN ThucKiemKeHoachMua s ON s.MaDot=? AND s.MaDongDonMua=pl.MaBanGhi' .
                ' WHERE p.MaKeHoachKinhDoanh=?' .
                " AND p.TrangThai IN ('PENDING','PARTIALLY_RECEIVED','RECEIVED')" .
                ' ORDER BY pl.MaBanGhi',
            [(string) $r['id'], (string) $r['id'], (string) $r['MaKeHoachMuaQC']]
        );
        return array_map(function ($x) {
            $chao = null;
            foreach ($x['BangGiaNCC'] ?? [] as $o) {
                if (chuoi_js($o['supplier_id'] ?? null) === chuoi_js($x['supplier_id'])) {
                    $chao = $o;
                    break;
                }
            }
            $han = $x['saved_life_days'] ?? ($x['supplier_life_days'] ?? ($chao['shelf_life_days'] ?? null));
            $ngay_sx = dau_tien(phan_ngay($x['manufactured_date']), hom_nay());
            $het_han = dau_tien(
                phan_ngay($x['expiry_date']),
                co_gia_tri($han) ? LoHangModel::han_dung($ngay_sx, $han) : null
            );
            unset($x['BangGiaNCC']);
            return array_merge($x, [
                'shelf_life_days' => $han,
                'manufactured_date' => $ngay_sx,
                'expiry_date' => $het_han,
                'purchase_order_line_id' => (string) $x['purchase_order_line_id'],
                'item_id' => (string) $x['item_id']
            ]);
        }, $dong);
    }

    public static function xem(array $u, $ma): array
    {
        $r = self::dot($u, $ma);
        return [
            'id' => (string) $r['id'],
            'code' => $r['code'],
            'version' => $r['version'],
            'status' => $r['status'],
            'can_quality' => co_vai_tro($u, 'QC_INSPECTOR') && co_gia_tri($r['KiemChatLuong']),
            'can_count' => co_vai_tro($u, 'STOCKTAKER') && co_gia_tri($r['KiemSoLuong']),
            'lines' => self::dong($r)
        ];
    }

    /** Ghi (hoặc sửa, khi $sua = true) số đếm của Ban kiểm kê / kết quả QC trên từng dòng đơn mua. */
    public static function ghi_ket_qua(array $u, $ma, $b, bool $sua = false): array
    {
        kiem_vai_tro($u, ['QC_INSPECTOR', 'STOCKTAKER']);
        chi_cac_truong($b, ['version', 'kind', 'lines']);
        $loai = $b['kind'] ?? null;
        loi(!in_array($loai, ['QUALITY', 'COUNT'], true), 'VALIDATION_ERROR', 'Loại kết quả không hợp lệ.');
        self::giao_dich(function () use ($u, $ma, $b, $sua, $loai) {
            $r = self::dot($u, $ma, true);
            kiem_phien_ban($r, $b['version'] ?? null);
            if ($sua) {
                loi(
                    $r['BienBanKetLuan'] !== null,
                    'INVALID_STATE',
                    'QC can only be edited before the minute is created.',
                    409
                );
            } else {
                kiem_trang_thai($r, ['IN_PROGRESS']);
            }
            loi(
                $loai === 'QUALITY'
                    ? !co_vai_tro($u, 'QC_INSPECTOR') || (!co_gia_tri($r['KiemChatLuong']) && !$sua)
                    : !co_vai_tro($u, 'STOCKTAKER') || !co_gia_tri($r['KiemSoLuong']),
                'FORBIDDEN',
                'Sai phần việc được phân công.',
                403
            );
            $nguon = self::dong($r);
            $gui = $b['lines'] ?? null;
            $ma_dong = is_array($gui)
                ? array_map(
                    fn($x) => chuoi_js(
                        is_array($x) && array_key_exists('purchase_order_line_id', $x)
                            ? $x['purchase_order_line_id']
                            : 'undefined'
                    ),
                    $gui
                )
                : [];
            loi(
                !$nguon ||
                    !is_array($gui) ||
                    !array_is_list($gui) ||
                    !$gui ||
                    (!$sua && count($gui) !== count($nguon)) ||
                    count(array_unique($ma_dong)) !== count($gui),
                'VALIDATION_ERROR',
                'Dòng kết quả QC không hợp lệ.'
            );
            foreach ($gui as $line) {
                chi_cac_truong(
                    $line,
                    $loai === 'QUALITY'
                        ? [
                            'purchase_order_line_id',
                            'received_quantity',
                            'passed_quantity',
                            'failed_quantity',
                            'issue',
                            'manufactured_date'
                        ]
                        : ['purchase_order_line_id', 'counted_quantity']
                );
                $src = null;
                foreach ($nguon as $s) {
                    if (
                        $s['purchase_order_line_id'] ===
                        chuoi_js($line['purchase_order_line_id'] ?? 'undefined')
                    ) {
                        $src = $s;
                        break;
                    }
                }
                loi(
                    !$src || (co_gia_tri($src['lot_id']) && !$sua),
                    'INVALID_STATE',
                    'Dòng không thuộc kế hoạch hoặc đã tạo lô.',
                    409
                );
                self::tat_ca('SELECT MaBanGhi FROM ChiTietDonMuaHang WHERE MaBanGhi=? FOR UPDATE', [
                    $src['purchase_order_line_id']
                ]);
                $cu = $loai === 'QUALITY' ? $src['received_quantity'] : $src['counted_quantity'];
                loi(
                    $sua ? $cu === null : $cu !== null,
                    'INVALID_STATE',
                    'QC row state does not allow this operation.',
                    409
                );
                if ($loai === 'QUALITY') {
                    $ngay_sx = dau_tien($line['manufactured_date'] ?? null, $src['manufactured_date']);
                    loi(
                        !co_gia_tri($src['shelf_life_days']),
                        'SOURCE_REQUIRED',
                        'Chưa cấu hình hạn dùng của NVL theo nhà cung cấp.'
                    );
                    kiem_ngay($ngay_sx, 'manufactured_date');
                    loi($ngay_sx > hom_nay(), 'VALIDATION_ERROR', 'Ngày sản xuất thực tế không ở tương lai.');
                    $het_han = LoHangModel::han_dung($ngay_sx, $src['shelf_life_days']);
                    $thuc = self::luong($line['received_quantity'] ?? null);
                    $dat = self::luong($line['passed_quantity'] ?? null);
                    $loi = self::luong($line['failed_quantity'] ?? null);
                    loi(
                        $dat + $loi !== $thuc,
                        'VALIDATION_ERROR',
                        'Lượng đạt cộng lượng lỗi phải bằng lượng thực kiểm.'
                    );
                    kiem_chu(dau_tien($line['issue'] ?? null, ''), 'issue', 5000, $loi > 0);
                    loi(
                        $dat > 0 && $het_han < hom_nay(),
                        'LOT_EXPIRED',
                        'Hàng đã hết hạn, không ghi lượng đạt để nhập kho.'
                    );
                    $da_nhap = self::mot(
                        'SELECT COALESCE(SUM(SoLuongNhan),0) AS total' .
                            ' FROM ChiTietLo' .
                            ' WHERE MaChiTietDonMuaHang=?',
                        [$src['purchase_order_line_id']]
                    );
                    $da_kiem = self::mot(
                        'SELECT COALESCE(SUM(IF(MaLo IS NULL,ThucNhan,SoLoi)),0) AS total' .
                            ' FROM ThucKiemKeHoachMua' .
                            ' WHERE MaDongDonMua=? AND MaDot<>?',
                        [$src['purchase_order_line_id'], (string) $ma]
                    );
                    loi(
                        $thuc + self::luong($da_nhap['total']) + self::luong($da_kiem['total']) >
                            self::luong($src['planned_quantity']),
                        'SOURCE_LIMIT_EXCEEDED',
                        'Lượng thực kiểm vượt phần đơn mua chưa được ghi nhận; ghi nhận phần thừa trong mô tả để xử lý riêng.'
                    );
                    self::ghi(
                        'INSERT INTO ThucKiemKeHoachMua(MaDot,MaDongDonMua,ThucNhan,SoDat,SoLoi,MoTaLoi,' .
                            'NguoiQC,NgayQC)' .
                            ' VALUES (?,?,?,?,?,?,?,UTC_TIMESTAMP(6))' .
                            ' ON DUPLICATE KEY UPDATE ThucNhan=VALUES(ThucNhan),SoDat=VALUES(SoDat),' .
                            'SoLoi=VALUES(SoLoi),MoTaLoi=VALUES(MoTaLoi),NguoiQC=VALUES(NguoiQC),' .
                            'NgayQC=VALUES(NgayQC)',
                        [
                            (string) $ma,
                            $src['purchase_order_line_id'],
                            $line['received_quantity'],
                            $line['passed_quantity'],
                            $line['failed_quantity'],
                            dau_tien($line['issue'] ?? null, null),
                            $u['id']
                        ]
                    );
                    self::ghi(
                        'UPDATE ThucKiemKeHoachMua' .
                            ' SET NgaySanXuat=?,HanSuDung=?,SoNgayHanDung=?' .
                            ' WHERE MaDot=? AND MaDongDonMua=?',
                        [
                            $ngay_sx,
                            $het_han,
                            $src['shelf_life_days'],
                            (string) $ma,
                            $src['purchase_order_line_id']
                        ]
                    );
                } else {
                    self::luong($line['counted_quantity'] ?? null);
                    self::ghi(
                        'INSERT INTO ThucKiemKeHoachMua(MaDot,MaDongDonMua,SoDem,NguoiDem,NgayDem)' .
                            ' VALUES (?,?,?,?,UTC_TIMESTAMP(6))' .
                            ' ON DUPLICATE KEY UPDATE SoDem=VALUES(SoDem),NguoiDem=VALUES(NguoiDem),' .
                            'NgayDem=VALUES(NgayDem)',
                        [(string) $ma, $src['purchase_order_line_id'], $line['counted_quantity'], $u['id']]
                    );
                }
            }
            // Đủ số đếm (nếu đợt kiểm số lượng) và đủ kết quả QC (nếu kiểm chất lượng) thì đợt hoàn tất.
            $du = true;
            foreach (self::dong($r) as $l) {
                if (
                    (co_gia_tri($r['KiemSoLuong']) && $l['counted_quantity'] === null) ||
                    (co_gia_tri($r['KiemChatLuong']) && $l['received_quantity'] === null)
                ) {
                    $du = false;
                }
            }
            self::ghi('UPDATE DotKiemKe SET TrangThai=?,PhienBan=PhienBan+1 WHERE MaBanGhi=?', [
                $du ? 'COMPLETED' : 'IN_PROGRESS',
                (string) $ma
            ]);
            if ($du) {
                self::ghi(
                    'UPDATE CongViec' .
                        " SET TrangThai='COMPLETED',PhienBan=PhienBan+1" .
                        " WHERE MaDotKiemKe=? AND LoaiCongViec='LOT_INSPECTION'",
                    [(string) $ma]
                );
                self::ghi(
                    'INSERT INTO ThongBao(MaNguoiDung,TieuDeThongBao,NoiDung,LoaiTaiNguyen,MaTaiNguyen,' .
                        'KhoaThongBao)' .
                        " SELECT DISTINCT u.MaBanGhi,?,?,'purchase-checks',?,?" .
                        ' FROM NguoiDung u' .
                        ' JOIN NguoiDungVaiTro ur ON ur.MaNguoiDung=u.MaBanGhi' .
                        ' JOIN VaiTro ro ON ro.MaBanGhi=ur.MaVaiTro' .
                        " WHERE ro.Ma='WAREHOUSE_MANAGER' AND u.TrangThai='ACTIVE'" .
                        ' ON DUPLICATE KEY UPDATE MaBanGhi=ThongBao.MaBanGhi',
                    [
                        'Kết quả thực kiểm ' . $r['code'],
                        'Đã có kết quả theo kế hoạch mua. Kiểm tra phần đạt để tạo lô, phần lỗi giữ riêng.',
                        (string) $ma,
                        'purchase-check-ready-' . $ma
                    ]
                );
                self::ghi(
                    'INSERT INTO ThongBao(MaNguoiDung,TieuDeThongBao,NoiDung,LoaiTaiNguyen,MaTaiNguyen,' .
                        'KhoaThongBao)' .
                        ' SELECT NguoiLapBienBanDuocChon,?,' .
                        "'Đã đủ kết quả thực kiểm theo kế hoạch mua.','stocktake-minutes',?,?" .
                        ' FROM DotKiemKe' .
                        ' WHERE MaBanGhi=? AND NguoiLapBienBanDuocChon IS NOT NULL' .
                        ' ON DUPLICATE KEY UPDATE MaBanGhi=ThongBao.MaBanGhi',
                    ['Lập biên bản ' . $r['code'], (string) $ma, 'plan-minute-ready-' . $ma, (string) $ma]
                );
            }
            DotKiemKeModel::nhat_ky($u, $ma, 'PURCHASE_PLAN_CHECK_' . $loai);
        });
        return self::xem($u, $ma);
    }

    /** UC-12.3 với đợt theo kế hoạch mua: xóa toàn bộ kết quả QC đã ghi để ghi lại (trước khi lập biên bản). */
    public static function xoa_ket_qua(array $u, $ma, $b): array
    {
        kiem_vai_tro($u, ['QC_INSPECTOR']);
        chi_cac_truong($b, ['version']);
        self::giao_dich(function () use ($u, $ma, $b) {
            $r = self::dot($u, $ma, true);
            kiem_phien_ban($r, $b['version'] ?? null);
            loi(
                $r['BienBanKetLuan'] !== null,
                'INVALID_STATE',
                'QC can only be deleted before the minute is created.',
                409
            );
            self::ghi(
                'UPDATE ThucKiemKeHoachMua' .
                    ' SET ThucNhan=NULL,SoDat=NULL,SoLoi=NULL,MoTaLoi=NULL,NguoiQC=NULL,NgayQC=NULL,' .
                    'NgaySanXuat=NULL,HanSuDung=NULL,SoNgayHanDung=NULL' .
                    ' WHERE MaDot=? AND ThucNhan IS NOT NULL',
                [(string) $ma]
            );
            self::ghi("UPDATE DotKiemKe SET TrangThai='IN_PROGRESS',PhienBan=PhienBan+1 WHERE MaBanGhi=?", [
                (string) $ma
            ]);
            self::ghi(
                'UPDATE CongViec' .
                    " SET TrangThai='IN_PROGRESS',PhienBan=PhienBan+1" .
                    " WHERE MaDotKiemKe=? AND LoaiCongViec='LOT_INSPECTION' AND TrangThai='COMPLETED'",
                [(string) $ma]
            );
            DotKiemKeModel::nhat_ky($u, $ma, 'DELETE_PURCHASE_PLAN_QC');
        });
        return self::xem($u, $ma);
    }

    /** Quản lý kho tạo lô nguyên vật liệu cho phần đạt (mỗi nhà cung cấp một đầu lô), kèm kết quả QC của lô. */
    public static function tao_lo(array $u, $ma, $b): array
    {
        kiem_vai_tro($u, ['WAREHOUSE_MANAGER']);
        chi_cac_truong($b, ['version', 'expiry_date', 'manufactured_date']);
        if (co_gia_tri($b['expiry_date'] ?? null)) {
            kiem_ngay($b['expiry_date'], 'expiry_date', true);
        }
        if (co_gia_tri($b['manufactured_date'] ?? null)) {
            kiem_ngay($b['manufactured_date'], 'manufactured_date', true);
        }
        loi(
            co_gia_tri($b['expiry_date'] ?? null) &&
                co_gia_tri($b['manufactured_date'] ?? null) &&
                $b['expiry_date'] < $b['manufactured_date'],
            'VALIDATION_ERROR',
            'Hạn dùng phải sau ngày sản xuất.'
        );
        self::giao_dich(function () use ($u, $ma, $b) {
            $r = self::dot($u, $ma, true);
            kiem_phien_ban($r, $b['version'] ?? null);
            kiem_trang_thai($r, ['COMPLETED', 'CLOSED']);
            loi(
                !co_gia_tri($r['KiemChatLuong']),
                'INVALID_STATE',
                'Cần có QC xác nhận chất lượng trước khi tạo lô.',
                409
            );
            $san_sang = array_values(
                array_filter(
                    self::dong($r),
                    fn($l) => !co_gia_tri($l['lot_id']) && self::luong(dau_tien($l['passed_quantity'], 0)) > 0
                )
            );
            loi(!$san_sang, 'INVALID_STATE', 'Không còn phần đạt chưa tạo lô.', 409);
            $dau_lo = [];
            foreach ($san_sang as $l) {
                $ncc = (string) $l['supplier_id'];
                if (!isset($dau_lo[$ncc])) {
                    $ma_dau = MaChungTuModel::ma_theo_bo_dem(
                        'LoHang',
                        'LO-NVL',
                        MaChungTuModel::ten_nha_cung_cap($l['supplier_id'])
                    );
                    $dau_lo[$ncc] = self::ghi("INSERT INTO LoHang(Ma,LoaiLo) VALUES (?,'NGUYEN_VAT_LIEU')", [
                        $ma_dau
                    ]);
                }
                $ma_lo = MaChungTuModel::ma_theo_bo_dem(
                    'ChiTietLo',
                    'NVL',
                    MaChungTuModel::ten_nha_cung_cap($l['supplier_id']) . '-' . $l['item_name']
                );
                $lo = self::ghi(
                    'INSERT INTO ChiTietLo(Ma,MaMatHang,MaChiTietDonMuaHang,SoLuongNhan,TrangThaiKiemTra,' .
                        'PhienBan,MaLoHang,NgaySanXuat,HanSuDung)' .
                        " VALUES (?,?,?,?,'PASSED',1,?,?,?)",
                    [
                        $ma_lo,
                        $l['item_id'],
                        $l['purchase_order_line_id'],
                        $l['passed_quantity'],
                        $dau_lo[$ncc],
                        $l['manufactured_date'],
                        $l['expiry_date']
                    ]
                );
                $ma_qc = MaChungTuModel::ma_theo_bo_dem(
                    'KetQuaKiemTraQCAC',
                    'QC-NVL',
                    MaChungTuModel::ten_nha_cung_cap($l['supplier_id'])
                );
                $qc = self::ghi(
                    'INSERT INTO KetQuaKiemTraQCAC(Ma,MaNguoiKiemTra,NgayKiemTra,GhiChu,TrangThai,' .
                        'PhienBan,MaLichKiemTra)' .
                        " VALUES (?,?,?,?,'RECORDED',1,?)",
                    [
                        $ma_qc,
                        $l['inspector_id'],
                        KiemTraQcModel::cot_tu_iso($l['inspected_at']),
                        'Phần đạt từ thực kiểm kế hoạch; lượng lỗi giữ trên kết quả gốc.',
                        (string) $ma
                    ]
                );
                self::ghi(
                    'INSERT INTO ChiTietKetQuaKiemTraQCAC(MaPhieuKiemTraChatLuong,MaChiTietLo,' .
                        'SoLuongKiemTra,SoLuongDat,SoLuongLoi,Loi)' .
                        ' VALUES (?,?,?,?,0,NULL)',
                    [$qc, $lo, $l['passed_quantity'], $l['passed_quantity']]
                );
                self::ghi('UPDATE ThucKiemKeHoachMua SET MaLo=? WHERE MaDot=? AND MaDongDonMua=?', [
                    $lo,
                    (string) $ma,
                    $l['purchase_order_line_id']
                ]);
                self::ghi('INSERT INTO LoLichKiemTra(MaLichKiemTra,MaChiTietLo) VALUES (?,?)', [
                    (string) $ma,
                    $lo
                ]);
            }
            self::ghi('UPDATE DotKiemKe SET PhienBan=PhienBan+1 WHERE MaBanGhi=?', [(string) $ma]);
            DotKiemKeModel::nhat_ky($u, $ma, 'CREATE_PASSED_MATERIAL_LOTS');
        });
        return self::xem($u, $ma);
    }
}
