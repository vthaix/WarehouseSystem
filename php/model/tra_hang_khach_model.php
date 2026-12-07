<?php
// =============================================================================
// KHÁCH TRẢ HÀNG (UC-BS-02) — giống src/modules/returns/CustomerReturnService.js
//   Quản lý kho lập lô trả (LoHang hướng KHACH_HANG) từ các dòng phiếu giao khách đã ghi sổ,
//   giao nhân viên kho nhận. Nhân viên nhận thì hệ thống ghi phiếu nhập trả, tạo lô thành phẩm mới
//   chờ QC và đưa hàng vào khu cách ly (nhóm QUARANTINE). Chưa nhận thì người lập được hủy.
// =============================================================================

class TraHangKhachModel extends ModelCoSo
{
    // Ô cách ly lấy từ dòng trả đầu tiên: khi lập, mọi dòng của một lô trả dùng chung một ô.
    private const DAU =
        'SELECT h.*,h.TrangThaiTra AS TrangThai,h.PhienBanTra AS PhienBan,' .
        'w.Ten AS return_warehouse_name,u.HoTen AS return_receiver_name,' .
        'vt.Ma AS location_code,vt.Ten AS location_name,vt.TenKhu AS return_zone' .
        ' FROM LoHang h' .
        ' LEFT JOIN Kho w ON w.MaBanGhi=h.MaKhoNhanTra' .
        ' LEFT JOIN NguoiDung u ON u.MaBanGhi=h.MaNguoiNhanTra' .
        ' LEFT JOIN ViTriKho vt ON vt.MaBanGhi=(SELECT MIN(t.MaViTriNhan)' .
        ' FROM ChiTietLoTraVe t WHERE t.MaLoHang=h.MaBanGhi)';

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

    /** Nhân viên kho thuần (không kiêm vai trò quản lý / QC / giám đốc) chỉ thấy lô trả được giao cho mình. */
    private static function chi_cua_minh(array $u): bool
    {
        return co_vai_tro($u, 'WAREHOUSE_STAFF') &&
            !array_intersect(['DIRECTOR', 'WAREHOUSE_MANAGER', 'QC_INSPECTOR'], $u['roles']);
    }

    private static function trinh_bay(array $u, array $r): array
    {
        $thao_tac = [];
        if ($r['status'] === 'PENDING') {
            if (co_vai_tro($u, 'WAREHOUSE_MANAGER')) {
                $thao_tac = ['cancelReturn'];
            } elseif (
                chuoi_js($r['return_receiver_id']) === chuoi_js($u['id']) &&
                co_vai_tro($u, 'WAREHOUSE_STAFF')
            ) {
                $thao_tac = ['receiveReturn'];
            }
        }
        $r['return_location_name'] = self::vi_tri_nhan($r);
        unset($r['location_code'], $r['location_name'], $r['return_zone']);
        return array_merge(self::chuan($r), ['actions' => $thao_tac]);
    }

    /** Vị trí nhân viên đưa hàng trả vào: "Kho › Khu › Ô" (giống vị trí phân công nhập/xuất). */
    private static function vi_tri_nhan(array $r): ?string
    {
        $o = ViTriPhanCongModel::ten_o($r);
        if ($o === '') {
            return null;
        }
        $phan = [$r['return_warehouse_name'] ?? null, ViTriPhanCongModel::ten_khu($r['return_zone']), $o];
        return implode(' › ', array_filter($phan, 'co_gia_tri'));
    }

    private static function pham_vi(array $u, array $r): void
    {
        loi(
            self::chi_cua_minh($u) && chuoi_js($r['return_receiver_id']) !== chuoi_js($u['id']),
            'NOT_FOUND',
            'Không tìm thấy hàng trả được giao.',
            404
        );
    }

    private static function nhat_ky(array $u, $ma, string $hanh_dong): void
    {
        self::ghi(
            'INSERT INTO NhatKyHeThong(MaNguoiThucHien,LoaiTaiNguyen,MaTaiNguyen,HanhDong,' .
                'MaYeuCau)' .
                " VALUES (?,'customer-returns',?,?,?)",
            [$u['id'], $ma, $hanh_dong, ma_yeu_cau()]
        );
    }

    public static function danh_sach(array $u, array $q = []): array
    {
        kiem_vai_tro($u, quyen('read')['customer-returns']);
        chi_cac_truong($q, ['page', 'per_page', 'q', 'status', 'sort']);
        $p = phan_trang($q);
        $dk = ["h.HuongTra='KHACH_HANG'", 'h.TrangThaiTra IS NOT NULL'];
        $ts = [];
        if (self::chi_cua_minh($u)) {
            $dk[] = 'h.MaNguoiNhanTra=?';
            $ts[] = $u['id'];
        }
        if (co_gia_tri($q['q'] ?? null)) {
            kiem_chu($q['q'], 'q', 150);
            $dk[] = 'h.Ma LIKE ?';
            $ts[] = '%' . $q['q'] . '%';
        }
        if (co_gia_tri($q['status'] ?? null)) {
            loi(
                !in_array($q['status'], ['PENDING', 'POSTED', 'CANCELLED'], true),
                'VALIDATION_ERROR',
                'Trạng thái trả không hợp lệ.'
            );
            $dk[] = 'h.TrangThaiTra=?';
            $ts[] = $q['status'];
        }
        $loc = ' WHERE ' . implode(' AND ', $dk);
        $tong = (int) self::mot('SELECT COUNT(*) AS total FROM LoHang h' . $loc, $ts)['total'];
        $dong = self::tat_ca(
            self::DAU . $loc . ' ORDER BY h.MaBanGhi DESC LIMIT ? OFFSET ?',
            array_merge($ts, [$p['per_page'], $p['offset']])
        );
        return [
            'data' => array_map(fn($r) => self::trinh_bay($u, $r), $dong),
            'meta' => array_merge($p, ['total' => $tong, 'total_pages' => (int) ceil($tong / $p['per_page'])])
        ];
    }

    public static function chi_tiet(array $u, $ma): array
    {
        kiem_vai_tro($u, quyen('read')['customer-returns']);
        loi(!self::la_ma_js($ma), 'NOT_FOUND', 'Không tìm thấy hàng trả.', 404);
        $r = self::mot(
            self::DAU . " WHERE h.MaBanGhi=? AND h.HuongTra='KHACH_HANG' AND h.TrangThaiTra IS NOT NULL",
            [chuoi_js($ma)]
        );
        loi(!$r, 'NOT_FOUND', 'Không tìm thấy hàng trả.', 404);
        self::pham_vi($u, $r);
        $dong = self::tat_ca(
            'SELECT t.*,i.Ten AS item_name,i.MaDonViTinh,l.Ma AS original_lot_code,' .
                'd.Ma AS original_delivery_code,p.MaDonHang' .
                ' FROM ChiTietLoTraVe t' .
                ' JOIN ChiTietLo l ON l.MaBanGhi=t.MaChiTietLoGoc' .
                ' JOIN MatHang i ON i.MaBanGhi=l.MaMatHang' .
                ' JOIN ChiTietPhieuKho dl ON dl.MaBanGhi=t.MaChiTietPhieuXuat' .
                ' JOIN PhieuKho d ON d.MaBanGhi=dl.MaPhieuKho' .
                ' JOIN PhieuYeuCauNhapXuat rq ON rq.MaBanGhi=d.MaYeuCauKho' .
                ' JOIN KeHoachMuaBan p ON p.MaBanGhi=rq.MaKeHoachKinhDoanh' .
                ' WHERE t.MaLoHang=?' .
                ' ORDER BY t.MaBanGhi',
            [chuoi_js($ma)]
        );
        $phieu = self::mot('SELECT MaBanGhi FROM PhieuKho WHERE MaLoTraVe=?', [chuoi_js($ma)]);
        return array_merge(self::trinh_bay($u, $r), [
            'lines' => array_map(fn($l) => self::chuan($l), $dong),
            'stock_document_id' => $phieu ? (string) $phieu['id'] : null
        ]);
    }

    /** Dòng giao khách đã ghi sổ còn có thể trả (lượng giao lớn hơn lượng đã trả chưa hủy). */
    public static function dong_da_giao(array $u, array $q = []): array
    {
        kiem_vai_tro($u, ['WAREHOUSE_MANAGER']);
        chi_cac_truong($q, ['q']);
        $ts = [];
        $loc = '';
        if (co_gia_tri($q['q'] ?? null)) {
            kiem_chu($q['q'], 'q', 150);
            $loc = ' AND (d.Ma LIKE ? OR i.Ten LIKE ?)';
            array_push($ts, '%' . $q['q'] . '%', '%' . $q['q'] . '%');
        }
        $dong = self::tat_ca(
            'SELECT dl.MaBanGhi,dl.MaChiTietLo,dl.SoLuong,i.Ten AS item_name,' .
                'd.Ma AS delivery_code,p.MaDonHang,o.Ma AS customer_order_code,' .
                'cu.Ten AS customer_name,COALESCE((SELECT SUM(t.SoLuong)' .
                ' FROM ChiTietLoTraVe t' .
                ' JOIN LoHang h ON h.MaBanGhi=t.MaLoHang' .
                ' WHERE t.MaChiTietPhieuXuat=dl.MaBanGhi' .
                " AND h.TrangThaiTra<>'CANCELLED'),0) AS returned_quantity" .
                ' FROM ChiTietPhieuKho dl' .
                ' JOIN PhieuKho d ON d.MaBanGhi=dl.MaPhieuKho' .
                ' JOIN PhieuYeuCauNhapXuat r ON r.MaBanGhi=d.MaYeuCauKho' .
                ' JOIN KeHoachMuaBan p ON p.MaBanGhi=r.MaKeHoachKinhDoanh' .
                ' LEFT JOIN DonHang o ON o.MaBanGhi=p.MaDonHang' .
                ' LEFT JOIN KhachHang cu ON cu.MaBanGhi=o.MaKhachHang' .
                ' JOIN ChiTietLo l ON l.MaBanGhi=dl.MaChiTietLo' .
                ' JOIN MatHang i ON i.MaBanGhi=l.MaMatHang' .
                " WHERE d.Kieu='OUT' AND r.PhuongThuc='SALE_ISSUE' AND d.TrangThai='POSTED'" .
                $loc .
                ' ORDER BY dl.MaBanGhi DESC LIMIT 100',
            $ts
        );
        return array_values(
            array_filter(
                array_map(fn($r) => self::chuan($r), $dong),
                fn($r) => so_luong(chuoi_js($r['quantity'])) >
                    so_luong(chuoi_js($r['returned_quantity']), false)
            )
        );
    }

    /** Lập lô khách trả: kho nhận, nhân viên nhận, các dòng giao gốc cùng một đơn hàng, vị trí nhận. */
    public static function tao(array $u, $b): array
    {
        kiem_vai_tro($u, ['WAREHOUSE_MANAGER']);
        chi_cac_truong($b, ['warehouse_id', 'receiver_id', 'reason', 'lines']);
        kiem_chu($b['reason'] ?? null, 'reason', 5000);
        $gui = $b['lines'] ?? null;
        loi(
            !self::la_ma_js($b['warehouse_id'] ?? null) ||
                !self::la_ma_js($b['receiver_id'] ?? null) ||
                !is_array($gui) ||
                !array_is_list($gui) ||
                !$gui ||
                count($gui) > 100,
            'VALIDATION_ERROR',
            'Chọn kho, người nhận và 1–100 dòng trả.'
        );
        $da_co = [];
        foreach ($gui as $line) {
            chi_cac_truong($line, ['original_stock_document_line_id', 'quantity', 'location_id']);
            loi(
                !self::la_ma_js($line['original_stock_document_line_id'] ?? null) ||
                    !self::la_ma_js($line['location_id'] ?? null) ||
                    in_array(chuoi_js($line['original_stock_document_line_id']), $da_co, true),
                'VALIDATION_ERROR',
                'Dòng giao gốc trùng hoặc không hợp lệ.'
            );
            so_luong($line['quantity'] ?? null);
            $da_co[] = chuoi_js($line['original_stock_document_line_id']);
        }
        $ma = self::giao_dich(function () use ($u, $b, $gui, $da_co) {
            loi(
                !self::mot('SELECT MaBanGhi FROM Kho WHERE MaBanGhi=? AND ConHoatDong=1 FOR UPDATE', [
                    $b['warehouse_id']
                ]),
                'VALIDATION_ERROR',
                'Kho không hoạt động.'
            );
            loi(
                !self::mot(
                    'SELECT u.MaBanGhi' .
                        ' FROM NguoiDung u' .
                        ' JOIN NguoiDungVaiTro ur ON ur.MaNguoiDung=u.MaBanGhi' .
                        ' JOIN VaiTro r ON r.MaBanGhi=ur.MaVaiTro' .
                        " WHERE u.MaBanGhi=? AND u.TrangThai='ACTIVE' AND r.Ma='WAREHOUSE_STAFF'",
                    [$b['receiver_id']]
                ),
                'VALIDATION_ERROR',
                'Người nhận phải là nhân viên kho hoạt động.'
            );
            $ma_nguon = $da_co;
            usort(
                $ma_nguon,
                fn($x, $y) => strlen($x) !== strlen($y) ? strlen($x) <=> strlen($y) : strcmp($x, $y)
            );
            $nguon = self::tat_ca(
                'SELECT dl.MaBanGhi,dl.MaChiTietLo,dl.SoLuong,p.MaDonHang' .
                    ' FROM ChiTietPhieuKho dl' .
                    ' JOIN PhieuKho d ON d.MaBanGhi=dl.MaPhieuKho' .
                    ' JOIN PhieuYeuCauNhapXuat r ON r.MaBanGhi=d.MaYeuCauKho' .
                    ' JOIN KeHoachMuaBan p ON p.MaBanGhi=r.MaKeHoachKinhDoanh' .
                    ' WHERE dl.MaBanGhi IN (' .
                    self::dau_hoi($ma_nguon) .
                    ") AND d.Kieu='OUT' AND r.PhuongThuc='SALE_ISSUE' AND d.TrangThai='POSTED'" .
                    ' ORDER BY dl.MaBanGhi FOR UPDATE',
                $ma_nguon
            );
            loi(
                count($nguon) !== count($gui),
                'VALIDATION_ERROR',
                'Nguồn phải là dòng phiếu giao khách đã ghi sổ.'
            );
            loi(
                count(array_unique(array_map(fn($s) => chuoi_js($s['customer_order_id']), $nguon))) !== 1,
                'VALIDATION_ERROR',
                'Một lô trả chỉ nhận các dòng cùng đơn hàng.'
            );
            $tim = function ($line) use ($nguon) {
                foreach ($nguon as $s) {
                    if (chuoi_js($s['id']) === chuoi_js($line['original_stock_document_line_id'])) {
                        return $s;
                    }
                }
                return null;
            };
            foreach ($gui as $line) {
                loi(
                    !self::mot(
                        'SELECT MaBanGhi FROM ViTriKho WHERE MaBanGhi=? AND MaKho=? AND ConHoatDong=1',
                        [$line['location_id'], $b['warehouse_id']]
                    ),
                    'VALIDATION_ERROR',
                    'Vị trí không thuộc kho nhận.'
                );
                $s = $tim($line);
                $da_tra = self::mot(
                    'SELECT COALESCE(SUM(t.SoLuong),0) AS total' .
                        ' FROM ChiTietLoTraVe t' .
                        ' JOIN LoHang h ON h.MaBanGhi=t.MaLoHang' .
                        " WHERE t.MaChiTietPhieuXuat=? AND h.TrangThaiTra<>'CANCELLED' FOR UPDATE",
                    [$s['id']]
                );
                loi(
                    so_luong($line['quantity']) + so_luong(chuoi_js($da_tra['total']), false) >
                        so_luong(chuoi_js($s['quantity'])),
                    'SOURCE_LIMIT_EXCEEDED',
                    'Tổng trả không được vượt lượng đã giao.',
                    409
                );
            }
            $don = self::mot('SELECT Ma FROM DonHang WHERE MaBanGhi=?', [$nguon[0]['customer_order_id']]);
            $ma = self::ghi(
                'INSERT INTO LoHang(Ma,LoaiLo,HuongTra,GhiChu,TrangThaiTra,PhienBanTra,MaNguoiNhanTra,' .
                    'MaKhoNhanTra,MaNguoiLapTra)' .
                    " VALUES (?,'TRA_VE','KHACH_HANG',?,'PENDING',1,?,?,?)",
                [
                    MaChungTuModel::ma_theo_bo_dem('LoHang', 'LO-TRA-KH', 'KHACH-HANG'),
                    $b['reason'],
                    $b['receiver_id'],
                    $b['warehouse_id'],
                    $u['id']
                ]
            );
            foreach ($gui as $line) {
                $s = $tim($line);
                self::ghi(
                    'INSERT INTO ChiTietLoTraVe(MaLoHang,MaChiTietLoGoc,SoLuong,MaChiTietPhieuXuat,' .
                        'MaViTriNhan)' .
                        ' VALUES (?,?,?,?,?)',
                    [
                        $ma,
                        $s['lot_id'],
                        thap_phan(so_luong($line['quantity'])),
                        $s['id'],
                        $line['location_id']
                    ]
                );
            }
            self::nhat_ky($u, $ma, 'CREATE');
            // Báo nhân viên kho được giao nhận hàng trả; tồn chỉ tăng khi nhân viên ghi nhận đã nhận.
            $lo = self::mot('SELECT Ma FROM LoHang WHERE MaBanGhi=?', [$ma]);
            self::ghi(
                'INSERT INTO ThongBao(MaNguoiDung,TieuDeThongBao,NoiDung,LoaiTaiNguyen,MaTaiNguyen,' .
                    'KhoaThongBao)' .
                    " VALUES (?,?,?,'customer-returns',?,?)" .
                    ' ON DUPLICATE KEY UPDATE MaBanGhi=ThongBao.MaBanGhi',
                [
                    $b['receiver_id'],
                    'Nhận hàng khách trả ' . $lo['code'],
                    'Đơn ' . $don['code'] . ': nhận hàng trả vào khu cách ly. Lý do: ' . $b['reason'],
                    $ma,
                    'customer-return-' . $ma . '-assigned'
                ]
            );
            return $ma;
        });
        return self::chi_tiet($u, $ma);
    }

    /** Nhân viên nhận hàng trả ($viec = receive) hoặc người lập hủy lô trả chưa nhận ($viec = cancel). */
    public static function thao_tac(array $u, $ma, $b, string $viec): array
    {
        kiem_vai_tro($u, $viec === 'receive' ? ['WAREHOUSE_STAFF'] : ['WAREHOUSE_MANAGER']);
        chi_cac_truong($b, ['version']);
        self::giao_dich(function () use ($u, $ma, $b, $viec) {
            $h = self::mot(
                self::DAU .
                    " WHERE h.MaBanGhi=? AND h.HuongTra='KHACH_HANG'" .
                    ' AND h.TrangThaiTra IS NOT NULL FOR UPDATE',
                [chuoi_js($ma)]
            );
            loi(!$h, 'NOT_FOUND', 'Không tìm thấy hàng trả.', 404);
            self::pham_vi($u, $h);
            // Gửi lại lần nhận đã ghi thì không ghi lần hai.
            if ($viec === 'receive' && $h['status'] === 'POSTED') {
                return;
            }
            kiem_phien_ban($h, $b['version'] ?? null);
            kiem_trang_thai($h, ['PENDING']);
            if ($viec === 'cancel') {
                loi(
                    chuoi_js($h['return_creator_id']) !== chuoi_js($u['id']),
                    'FORBIDDEN',
                    'Chỉ người lập được hủy hàng trả chưa nhận.',
                    403
                );
                self::ghi(
                    'UPDATE LoHang' .
                        " SET TrangThaiTra='CANCELLED',PhienBanTra=PhienBanTra+1" .
                        ' WHERE MaBanGhi=?',
                    [chuoi_js($ma)]
                );
                self::nhat_ky($u, chuoi_js($ma), 'CANCEL');
                return;
            }
            loi(
                chuoi_js($h['return_receiver_id']) !== chuoi_js($u['id']),
                'FORBIDDEN',
                'Không được phân công nhận lô trả.',
                403
            );
            loi(
                !self::mot('SELECT MaBanGhi FROM Kho WHERE MaBanGhi=? AND ConHoatDong=1 FOR UPDATE', [
                    $h['return_warehouse_id']
                ]),
                'INVALID_STATE',
                'Kho không hoạt động.',
                409
            );
            $khoa = self::mot(
                'SELECT COUNT(*) AS total' .
                    ' FROM PhieuKiemKe w' .
                    ' JOIN DotKiemKe s ON s.MaBanGhi=w.MaDotKiemKe' .
                    " WHERE w.MaKho=? AND s.LoaiDot='COUNT' AND w.TrangThai IN ('COUNTING','COMPLETED')" .
                    " AND s.TrangThai<>'CLOSED'",
                [$h['return_warehouse_id']]
            );
            loi((int) $khoa['total'] > 0, 'WAREHOUSE_FROZEN', 'Kho đang kiểm kê.', 409);
            $dong = self::tat_ca(
                'SELECT t.*,l.MaMatHang,l.MaKeHoachSanXuat,l.NgaySanXuat,l.HanSuDung' .
                    ' FROM ChiTietLoTraVe t' .
                    ' JOIN ChiTietLo l ON l.MaBanGhi=t.MaChiTietLoGoc' .
                    ' WHERE t.MaLoHang=?' .
                    ' ORDER BY t.MaBanGhi FOR UPDATE',
                [chuoi_js($ma)]
            );
            $phieu = self::ghi(
                'INSERT INTO PhieuKho(Ma,Kieu,MaYeuCauKho,MaLoTraVe,MaKho,MaNguoiGhiSo,NgayGhiSo,' .
                    'TrangThai,GhiChu,KhoaChongLap)' .
                    " VALUES (?,'IN',NULL,?,?,?,UTC_TIMESTAMP(6),'POSTED',?,?)",
                [
                    MaChungTuModel::ma_theo_bo_dem('PhieuKho', 'PHIEU-NHAP-TRA', 'KHACH-HANG'),
                    chuoi_js($ma),
                    $h['return_warehouse_id'],
                    $u['id'],
                    $h['note'],
                    'customer-return-' . chuoi_js($ma)
                ]
            );
            foreach ($dong as $l) {
                loi(
                    !self::mot(
                        'SELECT MaBanGhi FROM ViTriKho WHERE MaBanGhi=? AND MaKho=? AND ConHoatDong=1',
                        [$l['return_location_id'], $h['return_warehouse_id']]
                    ),
                    'INVALID_STATE',
                    'Vị trí nhận không còn hoạt động.',
                    409
                );
                loi(
                    !co_gia_tri($l['production_plan_id']),
                    'INVALID_STATE',
                    'Dòng giao gốc không phải thành phẩm.',
                    409
                );
                // Hàng trả thành lô thành phẩm mới, chờ QC, nằm trong khu cách ly.
                $lo = self::ghi(
                    'INSERT INTO ChiTietLo(Ma,MaLoHang,MaMatHang,MaKeHoachSanXuat,NgaySanXuat,HanSuDung,' .
                        'SoLuongNhan,TrangThaiKiemTra,PhienBan)' .
                        " VALUES (?,?,?,?,?,?,?,'PENDING',1)",
                    [
                        MaChungTuModel::ma_theo_bo_dem(
                            'ChiTietLo',
                            'TP-TRA',
                            MaChungTuModel::ten_mat_hang($l['item_id'])
                        ),
                        chuoi_js($ma),
                        $l['item_id'],
                        $l['production_plan_id'],
                        phan_ngay($l['manufactured_date']),
                        phan_ngay($l['expiry_date']),
                        $l['quantity']
                    ]
                );
                self::ghi('UPDATE ChiTietLoTraVe SET MaChiTietLoNhan=? WHERE MaBanGhi=?', [$lo, $l['id']]);
                $dong_phieu = self::ghi(
                    'INSERT INTO ChiTietPhieuKho(MaPhieuKho,MaChiTietYeuCauKho,MaChiTietTraVe,MaChiTietLo,' .
                        'MaViTriKho,NhomChatLuong,SoLuong)' .
                        " VALUES (?,NULL,?,?,?,'QUARANTINE',?)",
                    [$phieu, $l['id'], $lo, $l['return_location_id'], $l['quantity']]
                );
                self::ghi(
                    'INSERT INTO TonKho(MaChiTietLo,MaViTriKho,NhomChatLuong,SoLuong,PhienBan)' .
                        " VALUES (?,?,'QUARANTINE',?,1)",
                    [$lo, $l['return_location_id'], $l['quantity']]
                );
                self::ghi(
                    'INSERT INTO BienDongKho(MaChiTietLo,MaViTriKho,NhomChatLuong,BienDongSoLuong,' .
                        'MaChiTietPhieuKho,NgayGhiSo,MaNguoiTao,KhoaNghiepVu)' .
                        " VALUES (?,?,'QUARANTINE',?,?,UTC_TIMESTAMP(6),?,?)",
                    [
                        $lo,
                        $l['return_location_id'],
                        $l['quantity'],
                        $dong_phieu,
                        $u['id'],
                        'customer-return-line-' . $l['id']
                    ]
                );
            }
            self::ghi("UPDATE LoHang SET TrangThaiTra='POSTED',PhienBanTra=PhienBanTra+1 WHERE MaBanGhi=?", [
                chuoi_js($ma)
            ]);
            self::nhat_ky($u, chuoi_js($ma), 'RECEIVE_QUARANTINE');
        });
        return self::chi_tiet($u, $ma);
    }
}
