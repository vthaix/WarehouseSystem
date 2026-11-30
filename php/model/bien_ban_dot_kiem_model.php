<?php
// =============================================================================
// BIÊN BẢN CHUNG CỦA ĐỢT KIỂM TRA LÔ — giống src/modules/stocktakes/inspection-minutes.js
//   Mã biên bản dạng "LOT-<mã đợt>". Người được Ban giám đốc chỉ định lập biên bản sau khi đợt
//   hoàn tất: ghi nhận xét, mô tả ngoại lệ (nếu có), rồi gửi. Khi gửi, các dòng (số hệ thống,
//   số đếm, kết quả QC, phần thiếu) được chụp lại vào biên bản; phần thiếu báo kế hoạch bù.
//   Danh sách biên bản gồm cả kết luận từng kho của đợt kiểm kê (DotKiemKeModel).
// =============================================================================

class BienBanDotKiemModel extends ModelCoSo
{
    /** Đợt kiểm tra và quyền của người dùng: được phân công, là người lập biên bản được chỉ định. */
    private static function dot(array $u, $ma, bool $khoa = false): array
    {
        loi(!preg_match('/^[1-9]\d*$/', chuoi_js($ma)), 'NOT_FOUND', 'Không tìm thấy đợt kiểm tra.', 404);
        $r = self::mot(
            "SELECT * FROM DotKiemKe WHERE MaBanGhi=? AND LoaiDot='QUALITY_CHECK'" .
                ($khoa ? ' FOR UPDATE' : ''),
            [chuoi_js($ma)]
        );
        loi(!$r, 'NOT_FOUND', 'Không tìm thấy đợt kiểm tra.', 404);
        $giao = false;
        foreach (
            self::tat_ca('SELECT MaNguoiDung FROM PhanCongLichKiemTra WHERE MaLichKiemTra=?', [chuoi_js($ma)])
            as $a
        ) {
            if (chuoi_js($a['user_id']) === chuoi_js($u['id'])) {
                $giao = true;
            }
        }
        loi(
            !co_vai_tro($u, 'DIRECTOR') && !$giao,
            'NOT_FOUND',
            'Không tìm thấy đợt kiểm tra được phân công.',
            404
        );
        return [
            'row' => $r,
            'nguoi_lap' => $giao && chuoi_js($r['NguoiLapBienBanDuocChon']) === chuoi_js($u['id'])
        ];
    }

    /** Các dòng của biên bản: lô trong đợt (hoặc dòng đơn mua nếu thực kiểm theo kế hoạch mua) với số đếm và kết quả QC. */
    private static function dong($ma): array
    {
        $dot = self::mot('SELECT * FROM DotKiemKe WHERE MaBanGhi=?', [chuoi_js($ma)]);
        if ($dot && co_gia_tri($dot['KiemTheoKeHoach'])) {
            return array_map(
                fn($l) => array_merge($l, [
                    'lot_code' => co_gia_tri($l['lot_id']) ? 'Lô đã tạo' : 'Thực kiểm theo kế hoạch',
                    'system_quantity' => $l['planned_quantity'],
                    'difference_quantity' =>
                        $l['counted_quantity'] === null
                            ? null
                            : thap_phan(
                                so_luong(chuoi_js($l['counted_quantity']), false) -
                                    so_luong(chuoi_js($l['planned_quantity']), false)
                            ),
                    'inspected_quantity' => $l['received_quantity']
                ]),
                ThucKiemKeHoachMuaModel::dong($dot)
            );
        }
        $dong = self::tat_ca(
            'SELECT l.MaBanGhi AS MaChiTietLo,l.MaMatHang,i.Loai,p.MaDonHang,p.MaXuong,' .
                'h.Ma AS lot_header_code,l.Ma AS lot_code,i.Ten AS item_name,u.Ten AS unit,' .
                'l.SoLuongNhan AS SoLuongHeThong,q.SoLuongDem AS counted_quantity,' .
                '(q.SoLuongDem-l.SoLuongNhan) AS difference_quantity,q.NguoiDem AS MaNguoiDem,' .
                'q.ThoiDiemDem AS NgayDem,l.TrangThaiKiemTra,x.SoLuongKiemTra,x.SoLuongDat,' .
                'x.SoLuongLoi,x.Loi' .
                ' FROM LoLichKiemTra q' .
                ' JOIN ChiTietLo l ON l.MaBanGhi=q.MaChiTietLo' .
                ' JOIN MatHang i ON i.MaBanGhi=l.MaMatHang' .
                ' LEFT JOIN KeHoachSanXuat p ON p.MaBanGhi=l.MaKeHoachSanXuat' .
                ' JOIN DonViTinh u ON u.MaBanGhi=i.MaDonViTinh' .
                ' LEFT JOIN LoHang h ON h.MaBanGhi=l.MaLoHang' .
                ' LEFT JOIN (SELECT d.*' .
                ' FROM ChiTietKetQuaKiemTraQCAC d' .
                ' JOIN KetQuaKiemTraQCAC r ON r.MaBanGhi=d.MaPhieuKiemTraChatLuong' .
                " WHERE r.TrangThai='RECORDED') x ON x.MaChiTietLo=l.MaBanGhi" .
                ' WHERE q.MaLichKiemTra=?' .
                ' ORDER BY l.MaBanGhi',
            [chuoi_js($ma)]
        );
        return array_map(
            fn($r) => array_merge($r, [
                'lot_id' => (string) $r['lot_id'],
                'counted_by' => co_gia_tri($r['counted_by']) ? (string) $r['counted_by'] : null
            ]),
            $dong
        );
    }

    public static function chi_tiet(array $u, $ma): array
    {
        kiem_vai_tro($u, quyen('read')['stocktake-minutes']);
        ['row' => $r, 'nguoi_lap' => $nguoi_lap] = self::dot($u, $ma);
        loi($r['BienBanKetLuan'] === null, 'NOT_FOUND', 'Đợt chưa lập biên bản.', 404);
        $chup = $r['BienBanDuLieu'];
        return [
            'exception_mode' => co_gia_tri($r['NgoaiLeMoTa']) ? 'DESCRIBE' : 'NONE',
            'exception_description' => dau_tien($r['NgoaiLeMoTa'], ''),
            'exception_status' => $r['NgoaiLeTrangThai'],
            'id' => 'LOT-' . $r['id'],
            'code' => 'BB-' . $r['code'],
            'stocktake_id' => (string) $r['id'],
            'source_kind' => 'LOT_INSPECTION',
            'source_code' => $r['code'],
            'remarks' => $r['BienBanKetLuan'],
            'status' => $r['BienBanTrangThai'],
            'created_by' => co_gia_tri($r['BienBanNguoiLap']) ? (string) $r['BienBanNguoiLap'] : null,
            'submitted_at' => $r['BienBanNgayGui'],
            'version' => $r['version'],
            'lines' => BienBanKiemKeModel::thieu_hut($chup !== null ? $chup : self::dong($ma)),
            'actions' =>
                $nguoi_lap &&
                array_intersect(['QC_INSPECTOR', 'STOCKTAKER'], $u['roles']) &&
                $r['BienBanTrangThai'] === 'DRAFT'
                    ? ['edit', 'submit']
                    : []
        ];
    }

    /** Lập (create), sửa (edit) hoặc gửi (submit) biên bản chung của đợt. */
    public static function luu(array $u, $ma, $b, string $viec): array
    {
        kiem_vai_tro($u, ['STOCKTAKER', 'QC_INSPECTOR']);
        chi_cac_truong(
            $b,
            $viec === 'create'
                ? ['inspection_campaign_id', 'remarks', 'exception_mode', 'exception_description']
                : ($viec === 'submit'
                    ? ['version']
                    : ['version', 'remarks', 'exception_mode', 'exception_description'])
        );
        if ($viec !== 'submit') {
            kiem_chu($b['remarks'] ?? null, 'remarks', 5000);
        }
        $dich = $viec === 'create' ? $b['inspection_campaign_id'] ?? null : $ma;
        self::giao_dich(function () use ($u, $b, $viec, $dich) {
            ['row' => $r, 'nguoi_lap' => $nguoi_lap] = self::dot($u, $dich, true);
            loi(!$nguoi_lap, 'FORBIDDEN', 'Bạn không được phân công lập biên bản đợt này.', 403);
            kiem_trang_thai($r, ['COMPLETED', 'CLOSED']);
            if ($viec !== 'create') {
                kiem_phien_ban($r, $b['version'] ?? null);
            }
            loi(
                $r['BienBanTrangThai'] !== 'DRAFT' ||
                    ($viec === 'create' ? $r['BienBanKetLuan'] !== null : $r['BienBanKetLuan'] === null),
                'INVALID_STATE',
                'Biên bản đã tồn tại, chưa được lập hoặc đã gửi.',
                409
            );
            $chup = $viec === 'submit' ? BienBanKiemKeModel::thieu_hut(self::dong($dich)) : null;
            if ($viec !== 'submit') {
                $che_do = $b['exception_mode'] ?? (co_gia_tri($r['NgoaiLeMoTa']) ? 'DESCRIBE' : 'NONE');
                loi(
                    !in_array($che_do, ['NONE', 'DESCRIBE'], true),
                    'VALIDATION_ERROR',
                    'Lựa chọn ngoại lệ không hợp lệ.'
                );
                $mo_ta = $che_do === 'DESCRIBE' ? $b['exception_description'] ?? $r['NgoaiLeMoTa'] : null;
                if ($che_do === 'DESCRIBE') {
                    kiem_chu($mo_ta, 'exception_description', 5000);
                }
                self::ghi('UPDATE DotKiemKe SET NgoaiLeMoTa=? WHERE MaBanGhi=?', [$mo_ta, $dich]);
            } else {
                // Có phần thiếu: tự ghi mô tả ngoại lệ (nếu chưa có) và báo bộ phận kế hoạch lập kế hoạch bù.
                $thieu = array_values(
                    array_filter(
                        $chup,
                        fn($l) => co_gia_tri($l['shortage_quantity'] ?? null) &&
                            so_luong($l['shortage_quantity'], false) > 0
                    )
                );
                if ($thieu) {
                    if (!co_gia_tri($r['NgoaiLeMoTa'])) {
                        $r['NgoaiLeMoTa'] = implode(
                            '; ',
                            array_map(
                                fn($l) => $l['item_name'] .
                                    ': thiếu ' .
                                    hien_so($l['shortage_quantity']) .
                                    ' ' .
                                    dau_tien($l['unit'] ?? null, ''),
                                $thieu
                            )
                        );
                        self::ghi('UPDATE DotKiemKe SET NgoaiLeMoTa=? WHERE MaBanGhi=?', [
                            $r['NgoaiLeMoTa'],
                            $dich
                        ]);
                    }
                    self::ghi(
                        'INSERT INTO ThongBao(MaNguoiDung,TieuDeThongBao,NoiDung,LoaiTaiNguyen,MaTaiNguyen,' .
                            'KhoaThongBao)' .
                            " SELECT DISTINCT u.MaBanGhi,?,?,'compensation-sources',?,?" .
                            ' FROM NguoiDung u' .
                            ' JOIN NguoiDungVaiTro ur ON ur.MaNguoiDung=u.MaBanGhi' .
                            ' JOIN VaiTro r ON r.MaBanGhi=ur.MaVaiTro' .
                            " WHERE u.TrangThai='ACTIVE' AND r.Ma='PLANNER'" .
                            ' ON DUPLICATE KEY UPDATE MaBanGhi=ThongBao.MaBanGhi',
                        [
                            'Biên bản ' . $r['code'] . ' cần lập kế hoạch bù',
                            $r['NgoaiLeMoTa'] .
                            '; mở Kế hoạch mua/bán hoặc Kế hoạch sản xuất để lập bù từ biên bản.',
                            $dich,
                            'minute-compensation-' . chuoi_js($dich)
                        ]
                    );
                }
                self::ghi(
                    'INSERT INTO ThongBao(MaNguoiDung,TieuDeThongBao,NoiDung,LoaiTaiNguyen,MaTaiNguyen,' .
                        'KhoaThongBao)' .
                        " SELECT DISTINCT u.MaBanGhi,?,?,'stocktake-minutes',?,?" .
                        ' FROM NguoiDung u' .
                        ' JOIN NguoiDungVaiTro ur ON ur.MaNguoiDung=u.MaBanGhi' .
                        ' JOIN VaiTro r ON r.MaBanGhi=ur.MaVaiTro' .
                        " WHERE u.TrangThai='ACTIVE' AND r.Ma='DIRECTOR'" .
                        ' ON DUPLICATE KEY UPDATE MaBanGhi=ThongBao.MaBanGhi',
                    [
                        'Biên bản kiểm kê mới: ' . $r['code'],
                        $r['BienBanKetLuan'],
                        $dich,
                        'minute-' . chuoi_js($dich) . '-submitted'
                    ]
                );
                self::ghi(
                    'UPDATE DotKiemKe' .
                        " SET NgoaiLeTrangThai=IF(NgoaiLeMoTa IS NULL,'NONE','OPEN')" .
                        ' WHERE MaBanGhi=?',
                    [$dich]
                );
                if (co_gia_tri($r['NgoaiLeMoTa'])) {
                    self::ghi(
                        'INSERT INTO ThongBao(MaNguoiDung,TieuDeThongBao,NoiDung,LoaiTaiNguyen,MaTaiNguyen,' .
                            'KhoaThongBao)' .
                            " SELECT DISTINCT u.MaBanGhi,?,?,'minute-exceptions',?,?" .
                            ' FROM NguoiDung u' .
                            ' JOIN NguoiDungVaiTro ur ON ur.MaNguoiDung=u.MaBanGhi' .
                            ' JOIN VaiTro r ON r.MaBanGhi=ur.MaVaiTro' .
                            " WHERE u.TrangThai='ACTIVE' AND r.Ma='WAREHOUSE_MANAGER'" .
                            ' ON DUPLICATE KEY UPDATE MaBanGhi=ThongBao.MaBanGhi',
                        [
                            'Biên bản ' . $r['code'] . ' có ngoại lệ',
                            $r['NgoaiLeMoTa'],
                            $dich,
                            'minute-exception-' . chuoi_js($dich) . '-submitted'
                        ]
                    );
                }
            }
            self::ghi(
                'UPDATE DotKiemKe' .
                    ' SET BienBanKetLuan=?,BienBanTrangThai=?,BienBanNguoiLap=?,BienBanNgayGui=IF(?,' .
                    'UTC_TIMESTAMP(6),NULL),BienBanDuLieu=?,PhienBan=PhienBan+1' .
                    ' WHERE MaBanGhi=?',
                [
                    $viec === 'submit' ? $r['BienBanKetLuan'] : $b['remarks'],
                    $viec === 'submit' ? 'SUBMITTED' : 'DRAFT',
                    $u['id'],
                    $viec === 'submit',
                    $chup !== null ? ma_hoa_json($chup) : null,
                    $dich
                ]
            );
            DotKiemKeModel::nhat_ky($u, $dich, 'INSPECTION_MINUTE_' . strtoupper($viec));
        });
        return self::chi_tiet($u, $dich);
    }

    /** Danh sách biên bản: kết luận từng kho của đợt kiểm kê và biên bản chung của đợt kiểm tra lô. */
    public static function danh_sach(array $u, array $q = []): array
    {
        kiem_vai_tro($u, quyen('read')['stocktake-minutes']);
        chi_cac_truong($q, ['page', 'per_page', 'q', 'sort', 'status']);
        $p = phan_trang($q);
        $ts = [];
        $giam_doc = co_vai_tro($u, 'DIRECTOR');
        $kho = $giam_doc
            ? ''
            : ' AND (EXISTS(SELECT 1' .
                ' FROM PhanCongKiemKe a' .
                ' WHERE a.MaKhoKiemKe=w.MaBanGhi AND a.MaNguoiDung=?) OR EXISTS(SELECT 1' .
                ' FROM PhanCongKetLuanKiemKe a' .
                ' WHERE a.MaPhieuKiemKe=w.MaBanGhi AND a.MaNguoiDung=?))';
        if (!$giam_doc) {
            array_push($ts, $u['id'], $u['id']);
        }
        $lo = $giam_doc
            ? ''
            : ' AND EXISTS(SELECT 1' .
                ' FROM PhanCongLichKiemTra a' .
                ' WHERE a.MaLichKiemTra=s.MaBanGhi AND a.MaNguoiDung=?)';
        if (!$giam_doc) {
            $ts[] = $u['id'];
        }
        $goc =
            ' FROM (SELECT CAST(w.MaBanGhi AS CHAR) AS MaBanGhi,w.MaBanGhi AS sort_id,' .
            "CONCAT('BB-',s.Ma,'-',k.Ma) AS Ma,w.TrangThaiBienBan AS TrangThai" .
            ' FROM PhieuKiemKe w' .
            ' JOIN DotKiemKe s ON s.MaBanGhi=w.MaDotKiemKe' .
            ' JOIN Kho k ON k.MaBanGhi=w.MaKho' .
            ' WHERE w.NhanXet IS NOT NULL' .
            $kho .
            ' UNION ALL' .
            " SELECT CONCAT('LOT-',s.MaBanGhi) AS MaBanGhi,s.MaBanGhi AS sort_id,CONCAT('BB-'," .
            's.Ma) AS Ma,s.BienBanTrangThai AS TrangThai' .
            ' FROM DotKiemKe s' .
            " WHERE s.LoaiDot='QUALITY_CHECK' AND s.BienBanKetLuan IS NOT NULL" .
            $lo .
            ') minutes WHERE 1=1';
        if (co_gia_tri($q['q'] ?? null)) {
            kiem_chu($q['q'], 'q', 150);
            $goc .= ' AND Ma LIKE ?';
            $ts[] = '%' . chuoi_js($q['q']) . '%';
        }
        if (co_gia_tri($q['status'] ?? null)) {
            $goc .= ' AND TrangThai=?';
            $ts[] = $q['status'];
        }
        $tong = (int) self::mot('SELECT COUNT(*) AS total' . $goc, $ts)['total'];
        $dong = self::tat_ca(
            'SELECT MaBanGhi' . $goc . ' ORDER BY sort_id DESC,MaBanGhi DESC LIMIT ? OFFSET ?',
            array_merge($ts, [$p['per_page'], $p['offset']])
        );
        return [
            'data' => array_map(fn($r) => DotKiemKeModel::bien_ban($u, $r['id']), $dong),
            'meta' => array_merge($p, ['total' => $tong, 'total_pages' => (int) ceil($tong / $p['per_page'])])
        ];
    }
}
