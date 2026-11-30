<?php
// =============================================================================
// ĐỢT KIỂM KÊ KHO (UC-15, UC-28) — giống src/modules/stocktakes/StocktakeService.js
//   Ban giám đốc lập đợt (DotKiemKe, LoaiDot = COUNT) cho một hay nhiều kho; mỗi kho có một phiếu
//   kiểm kê (PhieuKiemKe) giao cho nhân viên Ban kiểm kê đếm, có thể thêm QA/QC lập kết luận.
//   Bắt đầu đợt: chốt số tồn hệ thống vào từng dòng phiếu (ChiTietPhieuKiemKe), kho tạm khóa.
//   Người đếm nhập số thực tế, hoàn tất phiếu, lập và gửi kết luận; đóng đợt khi hết chênh lệch.
//   Đợt kiểm tra chất lượng (LoaiDot = QUALITY_CHECK) chuyển sang DotKiemTraQcModel.
// =============================================================================

class DotKiemKeModel extends ModelCoSo
{
    /** Cột id / *_id đổi sang chuỗi (giống normalize của bản Node). */
    private static function chuan(array $r): array
    {
        foreach ($r as $k => $v) {
            if (($k === 'id' || str_ends_with($k, '_id')) && $v !== null) {
                $r[$k] = (string) $v;
            }
        }
        return $r;
    }

    private static function la_ma_js($v): bool
    {
        return preg_match('/^[1-9]\d*$/', chuoi_js($v)) === 1;
    }

    /** Ghi nhật ký thao tác trên đợt (dùng chung cho đợt kiểm kê, lịch QC, biên bản). */
    public static function nhat_ky(array $u, $ma_dot, string $hanh_dong): void
    {
        self::ghi(
            'INSERT INTO NhatKyHeThong(MaNguoiThucHien,LoaiTaiNguyen,MaTaiNguyen,HanhDong,' .
                'DuLieuSau,MaYeuCau)' .
                " VALUES (?,'stocktakes',?,?,?,?)",
            [$u['id'], $ma_dot, $hanh_dong, ma_hoa_json(['action' => $hanh_dong]), ma_yeu_cau()]
        );
    }

    private static function thao_tac(array $u, array $r): array
    {
        if (!co_vai_tro($u, 'DIRECTOR')) {
            return [];
        }
        return $r['status'] === 'PLANNED'
            ? ['start']
            : (in_array($r['status'], ['IN_PROGRESS', 'COMPLETED'], true)
                ? ['close']
                : []);
    }

    public static function danh_sach(array $u, array $q = []): array
    {
        kiem_vai_tro($u, quyen('read')['stocktakes']);
        chi_cac_truong($q, ['page', 'per_page', 'q', 'status', 'sort', 'campaign_type']);
        $p = phan_trang($q);
        $dk = [];
        $ts = [];
        if (!array_intersect(['DIRECTOR', 'WAREHOUSE_MANAGER'], $u['roles'])) {
            $dk[] =
                "((s.LoaiDot='COUNT' AND (EXISTS(SELECT 1" .
                ' FROM PhieuKiemKe w' .
                ' JOIN PhanCongKiemKe a ON a.MaKhoKiemKe=w.MaBanGhi' .
                ' WHERE w.MaDotKiemKe=s.MaBanGhi AND a.MaNguoiDung=?) OR EXISTS(SELECT 1' .
                ' FROM PhieuKiemKe w' .
                ' JOIN PhanCongKetLuanKiemKe a ON a.MaPhieuKiemKe=w.MaBanGhi' .
                " WHERE w.MaDotKiemKe=s.MaBanGhi AND a.MaNguoiDung=?))) OR (s.LoaiDot='QUALITY_CHECK'" .
                ' AND EXISTS(SELECT 1' .
                ' FROM PhanCongLichKiemTra a' .
                ' WHERE a.MaLichKiemTra=s.MaBanGhi AND a.MaNguoiDung=?)))';
            array_push($ts, $u['id'], $u['id'], $u['id']);
        }
        if (co_gia_tri($q['q'] ?? null)) {
            kiem_chu($q['q'], 'q', 150);
            $dk[] = 's.Ma LIKE ?';
            $ts[] = '%' . chuoi_js($q['q']) . '%';
        }
        if (co_gia_tri($q['status'] ?? null)) {
            $dk[] = 's.TrangThai=?';
            $ts[] = $q['status'];
        }
        if (co_gia_tri($q['campaign_type'] ?? null)) {
            $dk[] = 's.LoaiDot=?';
            $ts[] = $q['campaign_type'];
        }
        $loc = $dk ? ' WHERE ' . implode(' AND ', $dk) : '';
        $tong = (int) self::mot('SELECT COUNT(*) AS total FROM DotKiemKe s' . $loc, $ts)['total'];
        $dong = self::tat_ca(
            'SELECT s.* FROM DotKiemKe s' . $loc . ' ORDER BY s.MaBanGhi DESC LIMIT ? OFFSET ?',
            array_merge($ts, [$p['per_page'], $p['offset']])
        );
        return [
            'data' => array_map(
                fn($r) => array_merge(self::chuan($r), ['actions' => self::thao_tac($u, $r)]),
                $dong
            ),
            'meta' => array_merge($p, ['total' => $tong, 'total_pages' => (int) ceil($tong / $p['per_page'])])
        ];
    }

    /** Phiếu kiểm kê của một kho trong đợt, kèm người đếm và người lập kết luận; người không liên quan thì không thấy. */
    public static function phieu(array $u, $ma_dot, $ma_kho, bool $khoa = false): array
    {
        loi(
            !self::la_ma_js($ma_dot) || !self::la_ma_js($ma_kho),
            'NOT_FOUND',
            'Không tìm thấy phiếu kiểm kê.',
            404
        );
        $w = self::mot(
            'SELECT w.*,k.Ten AS warehouse_name,k.Ma AS warehouse_code' .
                ' FROM PhieuKiemKe w' .
                ' JOIN DotKiemKe s ON s.MaBanGhi=w.MaDotKiemKe' .
                ' JOIN Kho k ON k.MaBanGhi=w.MaKho' .
                " WHERE w.MaDotKiemKe=? AND w.MaKho=? AND s.LoaiDot='COUNT'" .
                ($khoa ? ' FOR UPDATE' : ''),
            [chuoi_js($ma_dot), chuoi_js($ma_kho)]
        );
        loi(!$w, 'NOT_FOUND', 'Không tìm thấy phiếu kiểm kê.', 404);
        $w['assignee_ids'] = array_map(
            fn($r) => (string) $r['user_id'],
            self::tat_ca('SELECT MaNguoiDung FROM PhanCongKiemKe WHERE MaKhoKiemKe=?', [(string) $w['id']])
        );
        $w['conclusion_assignee_ids'] = array_map(
            fn($r) => (string) $r['user_id'],
            self::tat_ca('SELECT MaNguoiDung FROM PhanCongKetLuanKiemKe WHERE MaPhieuKiemKe=?', [
                (string) $w['id']
            ])
        );
        loi(
            !array_intersect(['DIRECTOR', 'WAREHOUSE_MANAGER'], $u['roles']) &&
                !in_array(chuoi_js($u['id']), $w['assignee_ids'], true) &&
                !in_array(chuoi_js($u['id']), $w['conclusion_assignee_ids'], true),
            'NOT_FOUND',
            'Không tìm thấy phiếu được giao.',
            404
        );
        return $w;
    }

    /** Phiếu kiểm kê một kho kèm các dòng (lô, vị trí, số hệ thống, số thực tế). */
    public static function dong_phieu(array $u, $ma_dot, $ma_kho): array
    {
        kiem_vai_tro($u, ['DIRECTOR', 'WAREHOUSE_MANAGER', 'STOCKTAKER', 'QC_INSPECTOR']);
        $w = self::phieu($u, $ma_dot, $ma_kho);
        $dong = self::tat_ca(
            'SELECT l.*,lot.MaMatHang,lot.Ma AS lot_code,i.Ten AS item_name,u.Ten AS unit_name,' .
                'loc.Ma AS location_code,loc.Ten AS location_name' .
                ' FROM ChiTietPhieuKiemKe l' .
                ' JOIN ChiTietLo lot ON lot.MaBanGhi=l.MaChiTietLo' .
                ' JOIN MatHang i ON i.MaBanGhi=lot.MaMatHang' .
                ' JOIN DonViTinh u ON u.MaBanGhi=i.MaDonViTinh' .
                ' JOIN ViTriKho loc ON loc.MaBanGhi=l.MaViTriKho' .
                ' WHERE l.MaKhoKiemKe=?' .
                ' ORDER BY l.MaBanGhi',
            [(string) $w['id']]
        );
        return array_merge(self::chuan($w), ['lines' => array_map(fn($r) => self::chuan($r), $dong)]);
    }

    public static function chi_tiet(array $u, $ma): array
    {
        kiem_vai_tro($u, quyen('read')['stocktakes']);
        loi(!self::la_ma_js($ma), 'NOT_FOUND', 'Không tìm thấy đợt.', 404);
        $r = self::mot('SELECT * FROM DotKiemKe WHERE MaBanGhi=?', [chuoi_js($ma)]);
        loi(!$r, 'NOT_FOUND', 'Không tìm thấy đợt.', 404);
        if ($r['campaign_type'] === 'QUALITY_CHECK') {
            return DotKiemTraQcModel::chi_tiet($u, $ma);
        }
        $kho = [];
        foreach (self::tat_ca('SELECT MaKho FROM PhieuKiemKe WHERE MaDotKiemKe=?', [chuoi_js($ma)]) as $w) {
            try {
                $kho[] = self::dong_phieu($u, $ma, $w['warehouse_id']);
            } catch (LoiNghiepVu $loi) {
                if ($loi->ma !== 'NOT_FOUND') {
                    throw $loi;
                }
            }
        }
        loi(!$kho, 'NOT_FOUND', 'Không tìm thấy đợt được giao.', 404);
        return array_merge(self::chuan($r), ['warehouses' => $kho, 'actions' => self::thao_tac($u, $r)]);
    }

    /** UC-15: lập đợt kiểm kê cho các kho, giao người đếm (Ban kiểm kê) và người lập kết luận bổ sung (QA/QC). */
    public static function tao(array $u, $b): array
    {
        kiem_vai_tro($u, ['DIRECTOR']);
        chi_cac_truong($b, [
            'campaign_type',
            'planned_date',
            'start_at',
            'end_at',
            'item_kind',
            'note',
            'warehouses'
        ]);
        kiem_ngay($b['planned_date'] ?? null, 'planned_date', true);
        [$bat_dau, $ket_thuc] = LichKiemTraModel::khoang($b['start_at'] ?? null, $b['end_at'] ?? null);
        loi(
            co_gia_tri($b['campaign_type'] ?? null) && $b['campaign_type'] !== 'COUNT',
            'VALIDATION_ERROR',
            'Loại đợt không hợp lệ.'
        );
        loi(
            co_gia_tri($b['item_kind'] ?? null) &&
                !in_array($b['item_kind'], ['MATERIAL', 'FINISHED_PRODUCT'], true),
            'VALIDATION_ERROR',
            'Loại hàng không hợp lệ.'
        );
        if (array_key_exists('note', $b)) {
            kiem_chu($b['note'], 'note', 5000, false);
        }
        $kho = $b['warehouses'] ?? null;
        loi(
            !is_array($kho) || !array_is_list($kho) || !$kho || count($kho) > 100,
            'VALIDATION_ERROR',
            'Cần kho kiểm kê.'
        );
        $da_co = [];
        $ds_ma = function ($ds) {
            if (!is_array($ds) || !array_is_list($ds)) {
                return null;
            }
            $chuoi = array_map('chuoi_js', $ds);
            return [
                'du' => $ds,
                'trung' => count(array_unique($chuoi)) !== count($ds),
                'sai' => (bool) array_filter($ds, fn($v) => !self::la_ma_js($v))
            ];
        };
        foreach ($kho as $w) {
            chi_cac_truong($w, ['warehouse_id', 'assignee_ids', 'conclusion_assignee_ids']);
            if (array_key_exists('conclusion_assignee_ids', $w)) {
                $kl = $ds_ma($w['conclusion_assignee_ids']);
                loi(
                    !$kl || count($kl['du']) > 100 || $kl['sai'] || $kl['trung'],
                    'VALIDATION_ERROR',
                    'Người lập kết luận không hợp lệ.'
                );
            }
            $dem = $ds_ma($w['assignee_ids'] ?? null);
            loi(
                !self::la_ma_js($w['warehouse_id'] ?? null) ||
                    in_array(chuoi_js($w['warehouse_id']), $da_co, true) ||
                    !$dem ||
                    !$dem['du'] ||
                    $dem['sai'] ||
                    $dem['trung'],
                'VALIDATION_ERROR',
                'Kho hoặc người đếm không hợp lệ.'
            );
            $da_co[] = chuoi_js($w['warehouse_id']);
        }
        $ma = self::giao_dich(function () use ($u, $b, $kho, $bat_dau, $ket_thuc) {
            $ma_dot = MaChungTuModel::ma_theo_bo_dem('DotKiemKe', 'DOT-KIEM-KE', $b['planned_date']);
            $ma = self::ghi(
                'INSERT INTO DotKiemKe(Ma,MaNguoiTao,NgayDuKien,BatDauLuc,KetThucLuc,LoaiMatHang,' .
                    'TrangThai,GhiChu,PhienBan,LoaiDot)' .
                    " VALUES (?,?,?,?,?,?,'PLANNED',?,1,'COUNT')",
                [
                    $ma_dot,
                    $u['id'],
                    $b['planned_date'],
                    NguonYeuCauKhoModel::cot_ngay_gio($bat_dau),
                    NguonYeuCauKhoModel::cot_ngay_gio($ket_thuc),
                    dau_tien($b['item_kind'] ?? null, null),
                    dau_tien($b['note'] ?? null, null)
                ]
            );
            foreach ($kho as $w) {
                loi(
                    !self::tat_ca('SELECT MaBanGhi FROM Kho WHERE MaBanGhi=? AND ConHoatDong=1', [
                        $w['warehouse_id']
                    ]),
                    'VALIDATION_ERROR',
                    'Kho không hoạt động.'
                );
                // UC-13/UC-15: người đếm là Ban kiểm kê; QA/QC chỉ được chọn ở ô "lập kết luận".
                $dem = self::tat_ca(
                    'SELECT DISTINCT u.MaBanGhi' .
                        ' FROM NguoiDung u' .
                        ' JOIN NguoiDungVaiTro ur ON ur.MaNguoiDung=u.MaBanGhi' .
                        ' JOIN VaiTro r ON r.MaBanGhi=ur.MaVaiTro' .
                        " WHERE u.TrangThai='ACTIVE' AND r.Ma='STOCKTAKER' AND u.MaBanGhi IN (" .
                        self::dau_hoi($w['assignee_ids']) .
                        ')',
                    $w['assignee_ids']
                );
                loi(
                    count($dem) !== count($w['assignee_ids']),
                    'VALIDATION_ERROR',
                    'Người đếm phải là nhân viên Ban kiểm kê đang hoạt động.'
                );
                $phieu = self::ghi(
                    'INSERT INTO PhieuKiemKe(MaDotKiemKe,MaKho,TrangThai,PhienBan)' .
                        " VALUES (?,?,'PLANNED',1)",
                    [$ma, $w['warehouse_id']]
                );
                foreach ($w['assignee_ids'] as $nguoi) {
                    self::ghi('INSERT INTO PhanCongKiemKe(MaKhoKiemKe,MaNguoiDung) VALUES (?,?)', [
                        $phieu,
                        $nguoi
                    ]);
                }
                foreach ($w['conclusion_assignee_ids'] ?? [] as $nguoi) {
                    loi(
                        !self::mot(
                            'SELECT u.MaBanGhi' .
                                ' FROM NguoiDung u' .
                                ' JOIN NguoiDungVaiTro ur ON ur.MaNguoiDung=u.MaBanGhi' .
                                ' JOIN VaiTro r ON r.MaBanGhi=ur.MaVaiTro' .
                                " WHERE u.MaBanGhi=? AND u.TrangThai='ACTIVE' AND r.Ma='QC_INSPECTOR'",
                            [$nguoi]
                        ),
                        'VALIDATION_ERROR',
                        'Người lập kết luận bổ sung phải thuộc QA/QC.'
                    );
                    self::ghi('INSERT INTO PhanCongKetLuanKiemKe(MaPhieuKiemKe,MaNguoiDung) VALUES (?,?)', [
                        $phieu,
                        $nguoi
                    ]);
                }
            }
            self::nhat_ky($u, $ma, 'CREATE');
            return $ma;
        });
        return self::chi_tiet($u, $ma);
    }

    /** Bắt đầu đợt (chốt số tồn, khóa kho) hoặc đóng đợt (mọi kho đã đếm, gửi kết luận, hết chênh lệch). */
    public static function thao_tac_dot(array $u, $ma, $b, string $viec): array
    {
        kiem_vai_tro($u, ['DIRECTOR']);
        chi_cac_truong($b, ['version']);
        loi(!is_int($b['version'] ?? null), 'VALIDATION_ERROR', 'Thiếu phiên bản.');
        self::giao_dich(function () use ($u, $ma, $b, $viec) {
            $r = self::mot('SELECT * FROM DotKiemKe WHERE MaBanGhi=? FOR UPDATE', [chuoi_js($ma)]);
            loi(!$r, 'NOT_FOUND', 'Không tìm thấy đợt.', 404);
            kiem_phien_ban($r, $b['version']);
            kiem_trang_thai($r, $viec === 'start' ? ['PLANNED'] : ['IN_PROGRESS', 'COMPLETED']);
            foreach (
                self::tat_ca('SELECT * FROM PhieuKiemKe WHERE MaDotKiemKe=? ORDER BY MaKho FOR UPDATE', [
                    chuoi_js($ma)
                ])
                as $w
            ) {
                self::tat_ca('SELECT MaBanGhi FROM Kho WHERE MaBanGhi=? FOR UPDATE', [
                    (string) $w['warehouse_id']
                ]);
                if ($viec === 'start') {
                    loi(
                        (bool) self::tat_ca(
                            'SELECT MaBanGhi' .
                                ' FROM PhieuKiemKe' .
                                " WHERE MaKho=? AND TrangThai IN ('COUNTING','COMPLETED') AND MaBanGhi<>?",
                            [(string) $w['warehouse_id'], (string) $w['id']]
                        ),
                        'WAREHOUSE_FROZEN',
                        'Kho đang kiểm kê đợt khác.',
                        409
                    );
                    $loai = co_gia_tri($r['item_kind']);
                    self::ghi(
                        'INSERT INTO ChiTietPhieuKiemKe(MaKhoKiemKe,MaChiTietLo,MaViTriKho,NhomChatLuong,' .
                            'SoLuongHeThong,TrangThaiXuLy,PhienBan)' .
                            " SELECT ?,b.MaChiTietLo,b.MaViTriKho,b.NhomChatLuong,b.SoLuong,'NONE',1" .
                            ' FROM TonKho b' .
                            ' JOIN ViTriKho loc ON loc.MaBanGhi=b.MaViTriKho' .
                            ' JOIN ChiTietLo l ON l.MaBanGhi=b.MaChiTietLo' .
                            ' JOIN MatHang i ON i.MaBanGhi=l.MaMatHang' .
                            ' WHERE loc.MaKho=?' .
                            ($loai ? ' AND i.Loai=?' : ''),
                        $loai
                            ? [(string) $w['id'], (string) $w['warehouse_id'], $r['item_kind']]
                            : [(string) $w['id'], (string) $w['warehouse_id']]
                    );
                    self::ghi(
                        'UPDATE PhieuKiemKe' .
                            " SET TrangThai='COUNTING',NgayChotSo=UTC_TIMESTAMP(6),PhienBan=PhienBan+1" .
                            ' WHERE MaBanGhi=?',
                        [(string) $w['id']]
                    );
                    self::bao_nguoi_dem($r, $w);
                } else {
                    loi(
                        $w['status'] !== 'COMPLETED' || $w['conclusion_status'] !== 'SUBMITTED',
                        'INVALID_STATE',
                        'Chưa hoàn tất đếm và gửi kết luận từng kho.',
                        409
                    );
                    $con = self::mot(
                        'SELECT COUNT(*) AS total' .
                            ' FROM ChiTietPhieuKiemKe' .
                            ' WHERE MaKhoKiemKe=? AND (SoLuongThucTe IS NULL OR (SoLuongThucTe<>SoLuongHeThong' .
                            " AND TrangThaiXuLy<>'RESOLVED'))",
                        [(string) $w['id']]
                    );
                    loi((int) $con['total'] > 0, 'UNRESOLVED_DIFFERENCE', 'Còn chênh lệch chưa xử lý.', 409);
                    self::ghi(
                        "UPDATE PhieuKiemKe SET TrangThai='CLOSED',PhienBan=PhienBan+1 WHERE MaBanGhi=?",
                        [(string) $w['id']]
                    );
                }
            }
            self::ghi('UPDATE DotKiemKe SET TrangThai=?,PhienBan=PhienBan+1 WHERE MaBanGhi=?', [
                $viec === 'start' ? 'IN_PROGRESS' : 'CLOSED',
                chuoi_js($ma)
            ]);
            self::nhat_ky($u, chuoi_js($ma), strtoupper($viec));
        });
        return self::chi_tiet($u, $ma);
    }

    /** Báo cho từng người đếm rằng kho được giao đã mở để kiểm đếm (mở ở chức năng "Thực hiện kiểm kê"). */
    private static function bao_nguoi_dem(array $dot, array $w): void
    {
        $kho = self::mot('SELECT Ten FROM Kho WHERE MaBanGhi=?', [(string) $w['warehouse_id']]);
        foreach (
            self::tat_ca('SELECT MaNguoiDung FROM PhanCongKiemKe WHERE MaKhoKiemKe=?', [(string) $w['id']])
            as $n
        ) {
            self::ghi(
                'INSERT INTO ThongBao(MaNguoiDung,TieuDeThongBao,NoiDung,LoaiTaiNguyen,MaTaiNguyen,' .
                    'KhoaThongBao)' .
                    " VALUES (?,?,?,'inspection-counts',?,?)" .
                    ' ON DUPLICATE KEY UPDATE MaBanGhi=ThongBao.MaBanGhi',
                [
                    $n['user_id'],
                    'Bắt đầu kiểm đếm: ' . dau_tien($kho['name'] ?? null, 'kho được giao'),
                    'Đợt ' . $dot['code'] . ' đã bắt đầu. Mở Thực hiện kiểm kê để nhập số đếm.',
                    $dot['id'],
                    'stocktake-' . $dot['id'] . '-warehouse-' . $w['id'] . '-counter-' . $n['user_id']
                ]
            );
        }
    }

    /** Người đếm nhập số thực tế (và nguyên nhân chênh lệch) cho các dòng phiếu đang đếm. */
    public static function nhap_so_dem(array $u, $ma_dot, $ma_kho, $b): array
    {
        kiem_vai_tro($u, ['STOCKTAKER', 'QC_INSPECTOR']);
        chi_cac_truong($b, ['lines']);
        $gui = $b['lines'] ?? null;
        loi(
            !is_array($gui) || !array_is_list($gui) || !$gui || count($gui) > 500,
            'VALIDATION_ERROR',
            'Cần dòng đếm.'
        );
        self::giao_dich(function () use ($u, $ma_dot, $ma_kho, $gui) {
            $w = self::phieu($u, $ma_dot, $ma_kho, true);
            loi(
                !in_array(chuoi_js($u['id']), $w['assignee_ids'], true),
                'FORBIDDEN',
                'Không được phân công.',
                403
            );
            kiem_trang_thai($w, ['COUNTING']);
            $da_co = [];
            foreach ($gui as $l) {
                chi_cac_truong($l, ['id', 'version', 'actual_quantity', 'cause']);
                loi(
                    !self::la_ma_js($l['id'] ?? null) || in_array(chuoi_js($l['id']), $da_co, true),
                    'VALIDATION_ERROR',
                    'Dòng đếm không hợp lệ.'
                );
                $da_co[] = chuoi_js($l['id']);
                $sl = so_luong($l['actual_quantity'] ?? null, false);
                if (array_key_exists('cause', $l)) {
                    kiem_chu($l['cause'], 'cause', 5000, false);
                }
                $r = self::mot(
                    'SELECT * FROM ChiTietPhieuKiemKe WHERE MaBanGhi=? AND MaKhoKiemKe=? FOR UPDATE',
                    [$l['id'], (string) $w['id']]
                );
                loi(!$r, 'NOT_FOUND', 'Dòng không thuộc phiếu.', 404);
                kiem_phien_ban($r, $l['version'] ?? null);
                self::ghi(
                    'UPDATE ChiTietPhieuKiemKe' .
                        ' SET SoLuongThucTe=?,NguyenNhan=?,MaNguoiDem=?,NgayDem=UTC_TIMESTAMP(6),' .
                        'PhienBan=PhienBan+1' .
                        ' WHERE MaBanGhi=?',
                    [thap_phan($sl), dau_tien($l['cause'] ?? null, null), $u['id'], $l['id']]
                );
            }
            self::ghi('UPDATE PhieuKiemKe SET PhienBan=PhienBan+1 WHERE MaBanGhi=?', [(string) $w['id']]);
        });
        return self::dong_phieu($u, $ma_dot, $ma_kho);
    }

    /** Người đếm hoàn tất phiếu khi mọi dòng đã có số thực tế. */
    public static function hoan_tat_phieu(array $u, $ma_dot, $ma_kho, $b): array
    {
        kiem_vai_tro($u, ['STOCKTAKER', 'QC_INSPECTOR']);
        chi_cac_truong($b, ['version']);
        self::giao_dich(function () use ($u, $ma_dot, $ma_kho, $b) {
            $w = self::phieu($u, $ma_dot, $ma_kho, true);
            loi(
                !in_array(chuoi_js($u['id']), $w['assignee_ids'], true),
                'FORBIDDEN',
                'Không được phân công.',
                403
            );
            kiem_phien_ban($w, $b['version'] ?? null);
            kiem_trang_thai($w, ['COUNTING']);
            $con = self::mot(
                'SELECT COUNT(*) AS total' .
                    ' FROM ChiTietPhieuKiemKe' .
                    ' WHERE MaKhoKiemKe=? AND SoLuongThucTe IS NULL',
                [(string) $w['id']]
            );
            loi((int) $con['total'] > 0, 'INCOMPLETE_COUNT', 'Còn dòng chưa đếm.', 409);
            self::ghi(
                'UPDATE PhieuKiemKe' .
                    " SET TrangThai='COMPLETED',NgayHoanTat=UTC_TIMESTAMP(6),PhienBan=PhienBan+1" .
                    ' WHERE MaBanGhi=?',
                [(string) $w['id']]
            );
        });
        return self::dong_phieu($u, $ma_dot, $ma_kho);
    }

    // ------------------------------------------------ kết luận từng kho (UC-28, biên bản kiểm kê kho)

    private static function ket_luan_ra(array $u, array $r): array
    {
        $kq = self::chuan($r);
        $kq['code'] =
            'BB-' .
            dau_tien($r['stocktake_code'], $r['stocktake_id']) .
            '-' .
            dau_tien($r['warehouse_code'], $r['warehouse_id']);
        $kq['status'] = $r['conclusion_status'];
        $kq['actions'] =
            array_intersect(['STOCKTAKER', 'QC_INSPECTOR'], $u['roles']) &&
            $r['conclusion_status'] === 'DRAFT'
                ? ['edit', 'submit']
                : [];
        return $kq;
    }

    /** Biên bản: kết luận của một kho ("<mã phiếu>") hoặc biên bản đợt kiểm tra lô ("LOT-<mã đợt>"). */
    public static function bien_ban(array $u, $ma): array
    {
        if (preg_match('/^LOT-[1-9]\d*$/', chuoi_js($ma))) {
            return BienBanDotKiemModel::chi_tiet($u, substr(chuoi_js($ma), 4));
        }
        kiem_vai_tro($u, quyen('read')['stocktake-minutes']);
        $r = self::mot(
            'SELECT w.*,s.Ma AS stocktake_code,k.Ma AS warehouse_code' .
                ' FROM PhieuKiemKe w' .
                ' JOIN DotKiemKe s ON s.MaBanGhi=w.MaDotKiemKe' .
                ' JOIN Kho k ON k.MaBanGhi=w.MaKho' .
                ' WHERE w.MaBanGhi=? AND w.NhanXet IS NOT NULL',
            [chuoi_js($ma)]
        );
        loi(!$r, 'NOT_FOUND', 'Không tìm thấy kết luận.', 404);
        self::phieu($u, $r['stocktake_id'], $r['warehouse_id']);
        return self::ket_luan_ra($u, $r);
    }

    /** Lập ($viec = create), sửa (edit) hoặc gửi (submit) kết luận của một kho sau khi đếm xong. */
    public static function ghi_bien_ban(array $u, $ma, $b, string $viec): array
    {
        if (
            (is_array($b) && array_key_exists('inspection_campaign_id', $b)) ||
            preg_match('/^LOT-[1-9]\d*$/', chuoi_js($ma))
        ) {
            return BienBanDotKiemModel::luu($u, $ma !== null ? substr(chuoi_js($ma), 4) : null, $b, $viec);
        }
        kiem_vai_tro($u, ['STOCKTAKER', 'QC_INSPECTOR']);
        chi_cac_truong(
            $b,
            $viec === 'create'
                ? ['stocktake_id', 'warehouse_id', 'remarks']
                : ($viec === 'submit'
                    ? ['version']
                    : ['version', 'remarks'])
        );
        if ($viec !== 'submit') {
            kiem_chu($b['remarks'] ?? null, 'remarks', 5000);
        }
        $phieu = self::giao_dich(function () use ($u, $ma, $b, $viec) {
            if ($viec === 'create') {
                $r = self::phieu($u, $b['stocktake_id'] ?? null, $b['warehouse_id'] ?? null, true);
            } else {
                $dong = self::mot('SELECT * FROM PhieuKiemKe WHERE MaBanGhi=? FOR UPDATE', [chuoi_js($ma)]);
                loi(!$dong, 'NOT_FOUND', 'Không tìm thấy kết luận.', 404);
                $r = self::phieu($u, $dong['stocktake_id'], $dong['warehouse_id'], true);
                kiem_phien_ban($r, $b['version'] ?? null);
            }
            loi(
                !in_array(chuoi_js($u['id']), $r['assignee_ids'], true) &&
                    !in_array(chuoi_js($u['id']), $r['conclusion_assignee_ids'], true),
                'FORBIDDEN',
                'Không được phân công.',
                403
            );
            kiem_trang_thai($r, ['COMPLETED']);
            loi(
                $r['conclusion_status'] !== 'DRAFT' || ($viec === 'create' && $r['remarks'] !== null),
                'INVALID_STATE',
                'Kết luận đã tồn tại hoặc đã gửi.',
                409
            );
            loi($viec === 'submit' && !co_gia_tri($r['remarks']), 'INVALID_STATE', 'Chưa có kết luận.', 409);
            self::ghi(
                'UPDATE PhieuKiemKe' .
                    " SET NhanXet=?,TrangThaiBienBan=?,NgayGui=IF(?='submit',UTC_TIMESTAMP(6),NgayGui)," .
                    'MaNguoiTao=?,PhienBan=PhienBan+1' .
                    ' WHERE MaBanGhi=?',
                [
                    $viec === 'submit' ? $r['remarks'] : $b['remarks'],
                    $viec === 'submit' ? 'SUBMITTED' : 'DRAFT',
                    $viec,
                    $u['id'],
                    (string) $r['id']
                ]
            );
            self::nhat_ky($u, $r['stocktake_id'], 'CONCLUSION_' . strtoupper($viec));
            return (string) $r['id'];
        });
        return self::bien_ban($u, $phieu);
    }

    /** Chênh lệch kiểm kê chưa xử lý: dòng đã đếm, số thực tế khác số hệ thống. */
    public static function chenh_lech(array $u, array $q = []): array
    {
        kiem_vai_tro($u, ['DIRECTOR', 'WAREHOUSE_MANAGER']);
        chi_cac_truong($q, ['page', 'per_page', 'stocktake_id', 'warehouse_id']);
        $p = phan_trang($q);
        $dk = [
            "w.TrangThai='COMPLETED'",
            'l.SoLuongThucTe IS NOT NULL',
            'l.SoLuongThucTe<>l.SoLuongHeThong',
            "l.TrangThaiXuLy<>'RESOLVED'"
        ];
        $ts = [];
        foreach (['stocktake_id' => 'MaDotKiemKe', 'warehouse_id' => 'MaKho'] as $k => $cot) {
            if (co_gia_tri($q[$k] ?? null)) {
                loi(!self::la_ma_js($q[$k]), 'VALIDATION_ERROR', 'ID không hợp lệ.');
                $dk[] = 'w.' . $cot . '=?';
                $ts[] = $q[$k];
            }
        }
        $goc =
            ' FROM ChiTietPhieuKiemKe l' .
            ' JOIN PhieuKiemKe w ON w.MaBanGhi=l.MaKhoKiemKe' .
            ' JOIN ChiTietLo lot ON lot.MaBanGhi=l.MaChiTietLo' .
            ' WHERE ' .
            implode(' AND ', $dk);
        $tong = (int) self::mot('SELECT COUNT(*) AS total' . $goc, $ts)['total'];
        $dong = self::tat_ca(
            'SELECT l.*,w.MaDotKiemKe,w.MaKho,lot.MaMatHang,(SELECT Ten' .
                ' FROM Kho' .
                ' WHERE MaBanGhi=w.MaKho) AS warehouse_name,(SELECT Ten' .
                ' FROM MatHang' .
                ' WHERE MaBanGhi=lot.MaMatHang) AS item_name' .
                $goc .
                ' ORDER BY l.MaBanGhi LIMIT ? OFFSET ?',
            array_merge($ts, [$p['per_page'], $p['offset']])
        );
        return [
            'data' => array_map(fn($r) => self::chuan($r), $dong),
            'meta' => array_merge($p, ['total' => $tong, 'total_pages' => (int) ceil($tong / $p['per_page'])])
        ];
    }
}
