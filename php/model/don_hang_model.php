<?php
// =============================================================================
// ĐƠN HÀNG CỦA KHÁCH (bảng DonHang, ChiTietDonHang)
//   UC-02 Đặt đơn hàng          → tao()
//   UC-03 Quản lý đơn hàng      → danh_sach(), chi_tiet()
//   UC-03.1 Sửa đơn hàng        → sua()
//   UC-29 Tiếp nhận đơn hàng    → tiep_nhan()
// Giống src/modules/customer-orders/*.js của bản Node.
// =============================================================================

class DonHangModel extends ModelCoSo
{
    private const TRANG_THAI = ['SUBMITTED', 'RECEIVED', 'APPROVED', 'REJECTED', 'IN_PROGRESS', 'COMPLETED'];
    /** Các trường địa chỉ giao hàng theo tỉnh / phường (form mới gửi lên). */
    private const PHAN_DIA_CHI = ['delivery_province_code', 'delivery_ward_code', 'delivery_street'];
    private const NGUOI_NHAN = ['recipient_name', 'recipient_phone'];

    /** Khách hàng chỉ thấy đơn của mình; bộ phận lập kế hoạch, ban giám đốc thấy tất cả. */
    public static function chi_cua_khach(array $u): bool
    {
        return co_vai_tro($u, 'CUSTOMER') && !co_vai_tro($u, 'PLANNER') && !co_vai_tro($u, 'DIRECTOR');
    }

    /** Dữ liệu một đơn gửi cho trình duyệt, kèm nút được bấm (sửa / tiếp nhận). */
    private static function trinh_bay(array $u, array $r): array
    {
        if (isset($r['order_sequence'])) {
            $r['display_code'] = MaChungTuModel::ma_hien_thi(
                $r['code'],
                MaChungTuModel::ma('DH', $r['customer_name'], (int) $r['order_sequence'])
            );
        }
        foreach (['id', 'customer_id', 'received_by', 'reviewed_by'] as $k) {
            if (isset($r[$k])) {
                $r[$k] = (string) $r[$k];
            }
        }
        $r['latest_delivery_date'] = self::ngay($r['latest_delivery_date']);
        $r['delivery_province_code'] = $r['MaTinhThanhGiao'] ?? null;
        $r['delivery_ward_code'] = $r['MaPhuongXaGiao'] ?? null;
        $r['delivery_street'] = $r['SoNhaTenDuongGiao'] ?? null;
        $r['recipient_name'] = $r['TenNguoiNhan'] ?? null;
        $r['recipient_phone'] = $r['SoDienThoaiNguoiNhan'] ?? null;
        unset(
            $r['TenNguoiNhan'],
            $r['SoDienThoaiNguoiNhan'],
            $r['MaTinhThanhGiao'],
            $r['MaPhuongXaGiao'],
            $r['SoNhaTenDuongGiao']
        );
        $r['actions'] = [];
        if (
            co_vai_tro($u, 'CUSTOMER') &&
            (string) $r['customer_user_id'] === (string) $u['id'] &&
            in_array($r['status'], ['SUBMITTED', 'RECEIVED'], true)
        ) {
            $r['actions'][] = 'edit';
        }
        if (co_vai_tro($u, 'PLANNER') && $r['status'] === 'SUBMITTED') {
            $r['actions'][] = 'receive';
        }
        unset($r['customer_user_id']);
        return $r;
    }

    /** "2026-11-28T00:00:00.000Z" → "2026-11-28" (cột DATE). */
    public static function ngay($v)
    {
        return is_string($v) && str_ends_with($v, 'T00:00:00.000Z') ? substr($v, 0, 10) : $v;
    }

    public static function danh_sach(array $u, array $q = []): array
    {
        kiem_vai_tro($u, quyen('read')['customer-orders']);
        chi_cac_truong($q, ['page', 'per_page', 'q', 'status', 'from', 'to', 'sort']);
        $trang = phan_trang($q);
        $dieu_kien = [];
        $tham_so = [];
        if (self::chi_cua_khach($u)) {
            $dieu_kien[] = 'c.MaNguoiDung = ?';
            $tham_so[] = $u['id'];
        }
        if (!empty($q['q'])) {
            kiem_chu($q['q'], 'q', 150);
            $dieu_kien[] = '(o.Ma LIKE ? OR c.Ten LIKE ?)';
            array_push($tham_so, '%' . $q['q'] . '%', '%' . $q['q'] . '%');
        }
        if (!empty($q['status'])) {
            loi(
                !in_array($q['status'], self::TRANG_THAI, true),
                'VALIDATION_ERROR',
                'Trạng thái không hợp lệ.'
            );
            $dieu_kien[] = 'o.TrangThai = ?';
            $tham_so[] = $q['status'];
        }
        if (!empty($q['from'])) {
            kiem_ngay($q['from'], 'from');
            $dieu_kien[] = 'DATE(o.NgayTao) >= ?';
            $tham_so[] = $q['from'];
        }
        if (!empty($q['to'])) {
            kiem_ngay($q['to'], 'to');
            $dieu_kien[] = 'DATE(o.NgayTao) <= ?';
            $tham_so[] = $q['to'];
        }
        loi(
            !empty($q['from']) && !empty($q['to']) && $q['from'] > $q['to'],
            'VALIDATION_ERROR',
            'Khoảng ngày không hợp lệ.'
        );
        loi(!empty($q['sort']) && $q['sort'] !== 'newest', 'VALIDATION_ERROR', 'Cách sắp xếp không hợp lệ.');
        $loc = $dieu_kien ? ' WHERE ' . implode(' AND ', $dieu_kien) : '';
        $tong = (int) self::mot(
            'SELECT COUNT(*) AS total' .
                ' FROM DonHang o' .
                ' JOIN KhachHang c ON c.MaBanGhi=o.MaKhachHang' .
                $loc,
            $tham_so
        )['total'];
        $dong = self::tat_ca(
            'SELECT o.*,c.Ten AS customer_name,c.MaNguoiDung AS customer_user_id,(SELECT COUNT(*)' .
                ' FROM ChiTietDonHang l' .
                ' WHERE l.MaDonHang=o.MaBanGhi) AS line_count,' .
                '(SELECT COUNT(*)' .
                ' FROM DonHang prior' .
                ' WHERE prior.MaKhachHang=o.MaKhachHang' .
                ' AND prior.MaBanGhi<=o.MaBanGhi) AS order_sequence' .
                ' FROM DonHang o' .
                ' JOIN KhachHang c ON c.MaBanGhi=o.MaKhachHang' .
                $loc .
                ' ORDER BY o.MaBanGhi DESC LIMIT ? OFFSET ?',
            [...$tham_so, $trang['per_page'], $trang['offset']]
        );
        return [
            'data' => array_map(fn($r) => self::trinh_bay($u, $r), $dong),
            'meta' => [
                'page' => $trang['page'],
                'per_page' => $trang['per_page'],
                'total' => $tong,
                'total_pages' => (int) ceil($tong / $trang['per_page'])
            ]
        ];
    }

    /** Một đơn (khóa dòng khi cần sửa). Khách chỉ đọc được đơn của mình. */
    private static function doc($u, $ma, bool $khoa = false): array
    {
        loi(!la_ma($ma), 'NOT_FOUND', 'Không tìm thấy đơn hàng.', 404);
        $chi_khach = self::chi_cua_khach($u);
        $dong = self::mot(
            'SELECT o.*,c.Ten AS customer_name,c.MaNguoiDung AS customer_user_id,(SELECT COUNT(*)' .
                ' FROM DonHang prior' .
                ' WHERE prior.MaKhachHang=o.MaKhachHang' .
                ' AND prior.MaBanGhi<=o.MaBanGhi) AS order_sequence' .
                ' FROM DonHang o' .
                ' JOIN KhachHang c ON c.MaBanGhi=o.MaKhachHang' .
                ' WHERE o.MaBanGhi = ?' .
                ($chi_khach ? ' AND c.MaNguoiDung = ?' : '') .
                ($khoa ? ' FOR UPDATE' : ''),
            $chi_khach ? [(string) $ma, $u['id']] : [(string) $ma]
        );
        loi(!$dong, 'NOT_FOUND', 'Không tìm thấy đơn hàng.', 404);
        return $dong;
    }

    /** Đơn kèm các dòng hàng (mã, tên, đơn vị, số lượng, đơn giá, thành tiền) và KHSX đã lập. */
    private static function day_du(array $u, $ma, bool $khoa = false): array
    {
        $dong = self::doc($u, $ma, $khoa);
        $hang = self::tat_ca(
            'SELECT l.*,i.Ma AS item_code,i.Ten AS item_name,u.Ten AS unit_name' .
                ' FROM ChiTietDonHang l' .
                ' JOIN MatHang i ON i.MaBanGhi=l.MaMatHang' .
                ' JOIN DonViTinh u ON u.MaBanGhi=i.MaDonViTinh' .
                ' WHERE l.MaDonHang=?' .
                ' ORDER BY l.MaBanGhi',
            [(string) $ma]
        );
        $kq = self::trinh_bay($u, $dong);
        $kq['lines'] = array_map(
            fn($l) => [
                'id' => (string) $l['id'],
                'customer_order_id' => (string) $l['customer_order_id'],
                'item_id' => (string) $l['item_id'],
                'item_code' => $l['item_code'],
                'item_name' => $l['item_name'],
                'unit' => $l['unit_name'],
                'quantity' => $l['quantity'],
                'unit_price' => $l['unit_price'],
                'total_amount' => tien(intdiv(gia($l['unit_price']) * so_luong($l['quantity'], false), 1000))
            ],
            $hang
        );
        if (!self::chi_cua_khach($u)) {
            $kq['production_plans'] = array_map(
                fn($p) => array_merge($p, [
                    'id' => (string) $p['id'],
                    'customer_order_id' => (string) $p['customer_order_id'],
                    'workshop_id' => (string) $p['workshop_id'],
                    'start_date' => self::ngay($p['start_date']),
                    'end_date' => self::ngay($p['end_date'])
                ]),
                self::tat_ca('SELECT p.* FROM KeHoachSanXuat p WHERE p.MaDonHang=? ORDER BY p.MaBanGhi', [
                    (string) $ma
                ])
            );
        }
        return $kq;
    }

    public static function chi_tiet(array $u, $ma): array
    {
        kiem_vai_tro($u, quyen('read')['customer-orders']);
        return self::day_du($u, $ma);
    }

    /** Kiểm tra các dòng hàng; trả về dòng đã chuẩn hóa và tổng tiền báo giá. */
    private static function kiem_dong_hang($dong): array
    {
        loi(
            !is_array($dong) || !array_is_list($dong) || !$dong || count($dong) > 100,
            'VALIDATION_ERROR',
            'Đơn hàng cần 1 đến 100 dòng.'
        );
        $ma_hang = [];
        foreach ($dong as $l) {
            chi_cac_truong($l, ['item_id', 'quantity', 'note']);
            loi(
                !la_ma($l['item_id'] ?? null) || in_array((string) $l['item_id'], $ma_hang, true),
                'VALIDATION_ERROR',
                'Mặt hàng trùng hoặc không hợp lệ.'
            );
            $ma_hang[] = (string) $l['item_id'];
            so_luong($l['quantity'] ?? null);
            if (array_key_exists('note', $l)) {
                kiem_chu($l['note'], 'note', 5000, false);
            }
        }
        $hang = [];
        foreach (
            self::tat_ca(
                'SELECT MaBanGhi,Ma,Ten,Loai,LaHangMau,DaCongBo,ConHoatDong,DonGiaThamKhao' .
                    ' FROM MatHang' .
                    ' WHERE MaBanGhi IN (' .
                    self::dau_hoi($ma_hang) .
                    ') LOCK IN SHARE MODE',
                $ma_hang
            )
            as $h
        ) {
            $hang[(string) $h['id']] = $h;
        }
        $tong = 0;
        $chuan = [];
        foreach ($dong as $l) {
            $h = $hang[(string) $l['item_id']] ?? null;
            loi(
                !$h ||
                    $h['kind'] !== 'FINISHED_PRODUCT' ||
                    !$h['is_sample'] ||
                    !$h['is_published'] ||
                    !$h['is_active'],
                'VALIDATION_ERROR',
                'Chỉ đặt thành phẩm mẫu đang công bố.'
            );
            $sl = so_luong($l['quantity']);
            $tong += intdiv($sl * gia((string) $h['reference_price']) + 500, 1000);
            $chuan[] = [
                'item_id' => (string) $h['id'],
                'quantity' => thap_phan($sl),
                'unit_price' => (string) $h['reference_price'],
                'note' => $l['note'] ?? null ?: null
            ];
        }
        return ['lines' => $chuan, 'quoted_total' => tien($tong)];
    }

    private static function nhat_ky(array $u, $ma, string $hanh_dong, $truoc, $sau): void
    {
        self::ghi(
            'INSERT INTO NhatKyHeThong (MaNguoiThucHien,LoaiTaiNguyen,MaTaiNguyen,HanhDong,' .
                'DuLieuTruoc,DuLieuSau,MaYeuCau)' .
                " VALUES (?,'customer-orders',?,?,?,?,?)",
            [$u['id'], (string) $ma, $hanh_dong, ma_hoa_json($truoc), ma_hoa_json($sau), ma_yeu_cau()]
        );
    }

    /** Báo cho mọi người có vai trò (ví dụ cả bộ phận lập kế hoạch). */
    private static function bao_vai_tro(string $vai_tro, $ma_don, string $tieu_de, string $khoa): void
    {
        self::ghi(
            'INSERT INTO ThongBao (MaNguoiDung,TieuDeThongBao,NoiDung,LoaiTaiNguyen,MaTaiNguyen,' .
                'KhoaThongBao)' .
                " SELECT DISTINCT u.MaBanGhi,?,?, 'customer-orders',?,?" .
                ' FROM NguoiDung u' .
                ' JOIN NguoiDungVaiTro ur ON ur.MaNguoiDung=u.MaBanGhi' .
                ' JOIN VaiTro r ON r.MaBanGhi=ur.MaVaiTro' .
                ' WHERE r.Ma=?' .
                ' ON DUPLICATE KEY UPDATE MaBanGhi=ThongBao.MaBanGhi',
            [$tieu_de, $tieu_de, (string) $ma_don, $khoa, $vai_tro]
        );
    }

    private static function bao_nguoi($ma_nguoi, $ma_don, string $tieu_de, string $khoa): void
    {
        self::ghi(
            'INSERT INTO ThongBao (MaNguoiDung,TieuDeThongBao,NoiDung,LoaiTaiNguyen,MaTaiNguyen,' .
                'KhoaThongBao)' .
                " VALUES (?,?,?,'customer-orders',?,?)" .
                ' ON DUPLICATE KEY UPDATE MaBanGhi=MaBanGhi',
            [(string) $ma_nguoi, $tieu_de, $tieu_de, (string) $ma_don, $khoa]
        );
    }

    // ------------------------------------------------------- địa chỉ, người nhận

    /**
     * Địa chỉ giao hàng gửi lên: theo tỉnh + phường + số nhà (form mới) hoặc một chuỗi (script cũ);
     * không gửi gì thì null (giữ địa chỉ cũ khi sửa).
     */
    private static function doc_dia_chi(array $b): ?array
    {
        if (array_intersect(self::PHAN_DIA_CHI, array_keys($b))) {
            loi(
                array_key_exists('delivery_address', $b),
                'VALIDATION_ERROR',
                'Chỉ gửi địa chỉ theo tỉnh/phường hoặc một chuỗi địa chỉ.'
            );
            return self::ghep_dia_chi(
                $b['delivery_province_code'] ?? null,
                $b['delivery_ward_code'] ?? null,
                $b['delivery_street'] ?? null
            );
        }
        if (array_key_exists('delivery_address', $b)) {
            return [
                'address' => trim(kiem_chu($b['delivery_address'], 'delivery_address', 500)),
                'province' => null,
                'ward' => null,
                'street' => null
            ];
        }
        return null;
    }

    /** Kiểm tra mã tỉnh, phường thuộc tỉnh, số nhà; ghép "Số nhà, Phường, Tỉnh" (giống vn-address.js). */
    private static function ghep_dia_chi($ma_tinh, $ma_phuong, $duong): array
    {
        static $tinh = null;
        if ($tinh === null) {
            $tinh = [];
            foreach (
                json_decode(
                    file_get_contents(__DIR__ . '/../view/tai_nguyen/data/vn-address-units.json'),
                    true
                )['provinces']
                as $p
            ) {
                $tinh[(string) $p['code']] = $p;
            }
        }
        $t = $tinh[(string) ($ma_tinh ?? '')] ?? null;
        loi(!$t, 'VALIDATION_ERROR', 'Vui lòng chọn Tỉnh/Thành phố giao hàng.');
        $phuong = null;
        foreach ($t['wards'] as $w) {
            if ((string) $w[0] === (string) ($ma_phuong ?? '')) {
                $phuong = $w;
                break;
            }
        }
        loi(!$phuong, 'VALIDATION_ERROR', 'Vui lòng chọn Phường/Xã thuộc Tỉnh/Thành phố đã chọn.');
        loi(
            !is_string($duong) || trim($duong) === '',
            'VALIDATION_ERROR',
            'Vui lòng nhập số nhà, tên đường.'
        );
        loi(do_dai(trim($duong)) > 300, 'VALIDATION_ERROR', 'Số nhà, tên đường tối đa 300 ký tự.');
        $duong = preg_replace('/\s+/u', ' ', trim($duong));
        return [
            'address' => $duong . ', ' . $phuong[1] . ', ' . $t['name'],
            'province' => $t['code'],
            'ward' => $phuong[0],
            'street' => $duong
        ];
    }

    /** Số điện thoại về dạng 0xxxxxxxxx (chấp nhận khoảng trắng, dấu chấm, gạch, +84). */
    private static function so_dien_thoai($v): string
    {
        loi(
            !is_string($v) || trim($v) === '',
            'VALIDATION_ERROR',
            'Vui lòng nhập số điện thoại người nhận.',
            422,
            ['recipient_phone' => ['Bắt buộc nhập']]
        );
        $so = preg_replace('/^\+?84(?=\d{9,10}$)/', '0', preg_replace('/[\s.\-()]/', '', trim($v)));
        loi(
            !preg_match('/^0\d{9,10}$/', $so),
            'VALIDATION_ERROR',
            'Số điện thoại người nhận không hợp lệ (10–11 số, bắt đầu bằng 0).',
            422,
            ['recipient_phone' => ['Ví dụ 0901234567']]
        );
        return $so;
    }

    /** Người nhận gửi lên; null nếu không gửi trường nào. */
    private static function doc_nguoi_nhan(array $b): ?array
    {
        if (!array_intersect(self::NGUOI_NHAN, array_keys($b))) {
            return null;
        }
        $ten = preg_replace(
            '/\s+/u',
            ' ',
            trim(kiem_chu($b['recipient_name'] ?? null, 'recipient_name', 150))
        );
        return ['name' => $ten, 'phone' => self::so_dien_thoai($b['recipient_phone'] ?? null)];
    }

    private static function nguoi_nhan_trong_ho_so(?array $khach): ?array
    {
        return $khach && ($khach['TenNguoiNhan'] ?? null) && ($khach['phone'] ?? null)
            ? ['name' => $khach['TenNguoiNhan'], 'phone' => $khach['phone']]
            : null;
    }

    /** Người nhận mặc định trong hồ sơ để điền sẵn form đặt hàng; null nếu khách chưa đặt lần nào. */
    public static function nguoi_nhan_mac_dinh(array $u): ?array
    {
        kiem_vai_tro($u, ['CUSTOMER']);
        return self::nguoi_nhan_trong_ho_so(
            self::mot('SELECT TenNguoiNhan,SoDienTho FROM KhachHang WHERE MaNguoiDung=?', [$u['id']])
        );
    }

    // ------------------------------------------------------------------- UC-02

    public static function tao(array $u, $b, ?string $khoa_chong_lap): array
    {
        kiem_vai_tro($u, ['CUSTOMER']);
        chi_cac_truong(
            $b,
            array_merge(['delivery_address'], self::PHAN_DIA_CHI, self::NGUOI_NHAN, [
                'update_profile',
                'latest_delivery_date',
                'note',
                'lines'
            ])
        );
        $dia_chi = self::doc_dia_chi($b);
        loi(!$dia_chi, 'VALIDATION_ERROR', 'Vui lòng nhập địa chỉ giao hàng.');
        $nhap = self::doc_nguoi_nhan($b);
        // Form đặt hàng bắt buộc có người nhận; script cũ (gửi một chuỗi địa chỉ) lấy theo hồ sơ.
        loi(
            !$nhap && $dia_chi['province'] !== null,
            'VALIDATION_ERROR',
            'Vui lòng nhập tên và số điện thoại người nhận.'
        );
        loi(
            array_key_exists('update_profile', $b) && !is_bool($b['update_profile']),
            'VALIDATION_ERROR',
            'Lựa chọn cập nhật hồ sơ không hợp lệ.'
        );
        kiem_ngay($b['latest_delivery_date'] ?? null, 'latest_delivery_date', true);
        if (array_key_exists('note', $b)) {
            kiem_chu($b['note'], 'note', 5000, false);
        }

        $ma = self::giao_dich(
            fn() => self::mot_lan($u, 'customer-order-create', $khoa_chong_lap, $b, function () use (
                $u,
                $b,
                $dia_chi,
                $nhap
            ) {
                $khach = self::mot(
                    'SELECT MaBanGhi,Ten,TenNguoiNhan,SoDienTho' .
                        ' FROM KhachHang' .
                        ' WHERE MaNguoiDung=? FOR UPDATE',
                    [$u['id']]
                );
                loi(!$khach, 'FORBIDDEN', 'Tài khoản chưa có hồ sơ khách hàng.', 403);
                $du_lieu = self::kiem_dong_hang($b['lines'] ?? null);
                $da_luu = self::nguoi_nhan_trong_ho_so($khach);
                $nguoi_nhan = $nhap ?: $da_luu;
                $so_don = (int) self::mot('SELECT COUNT(*) AS total FROM DonHang WHERE MaKhachHang=?', [
                    (string) $khach['id']
                ])['total'];
                $ma_don = MaChungTuModel::phan_biet_trung_ten(
                    'DonHang',
                    MaChungTuModel::ma('DH', $khach['name'], $so_don + 1),
                    $khach['id']
                );
                $ma = self::ghi(
                    'INSERT INTO DonHang (Ma,MaKhachHang,TenNguoiNhan,SoDienThoaiNguoiNhan,DiaChiGiaoHang,' .
                        'MaTinhThanhGiao,MaPhuongXaGiao,SoNhaTenDuongGiao,NgayGiaoChamNhat,GhiChu,TrangThai,' .
                        'TongTienBaoGia,PhienBan)' .
                        " VALUES (?,?,?,?,?,?,?,?,?,?,'SUBMITTED',?,1)",
                    [
                        $ma_don,
                        (string) $khach['id'],
                        $nguoi_nhan['name'] ?? null,
                        $nguoi_nhan['phone'] ?? null,
                        $dia_chi['address'],
                        $dia_chi['province'],
                        $dia_chi['ward'],
                        $dia_chi['street'],
                        $b['latest_delivery_date'],
                        $b['note'] ?? null ?: null,
                        $du_lieu['quoted_total']
                    ]
                );
                foreach ($du_lieu['lines'] as $l) {
                    self::ghi(
                        'INSERT INTO ChiTietDonHang (MaDonHang,MaMatHang,SoLuong,DonGia,GhiChu)' .
                            ' VALUES (?,?,?,?,?)',
                        [$ma, $l['item_id'], $l['quantity'], $l['unit_price'], $l['note']]
                    );
                }
                // Lần đặt đầu tiên, hoặc khách đồng ý: lưu người nhận vào hồ sơ để điền sẵn lần sau.
                $luu_ho_so =
                    $nhap &&
                    (!$da_luu ||
                        (($b['update_profile'] ?? null) === true &&
                            ($da_luu['name'] !== $nhap['name'] || $da_luu['phone'] !== $nhap['phone'])));
                if ($luu_ho_so) {
                    self::ghi('UPDATE KhachHang SET TenNguoiNhan=?,SoDienTho=? WHERE MaBanGhi=?', [
                        $nhap['name'],
                        $nhap['phone'],
                        (string) $khach['id']
                    ]);
                }
                self::nhat_ky($u, $ma, 'CREATE', doi_tuong_rong(), [
                    'code' => $ma_don,
                    'status' => 'SUBMITTED',
                    'profile_saved' => (bool) $luu_ho_so
                ]);
                self::bao_vai_tro('PLANNER', $ma, 'Đơn hàng mới ' . $ma_don, 'order-' . $ma . '-created');
                return (int) $ma;
            })
        );
        return self::chi_tiet($u, $ma);
    }

    // ----------------------------------------------------------------- UC-03.1

    public static function sua(array $u, $ma, $b): array
    {
        kiem_vai_tro($u, ['CUSTOMER']);
        chi_cac_truong(
            $b,
            array_merge(['version', 'delivery_address'], self::PHAN_DIA_CHI, self::NGUOI_NHAN, [
                'latest_delivery_date',
                'note',
                'lines',
                'quantity_change_acknowledged'
            ])
        );
        loi(!is_int($b['version'] ?? null), 'VALIDATION_ERROR', 'Thiếu phiên bản đơn hàng.');
        loi(
            !array_intersect(
                array_merge(['delivery_address'], self::PHAN_DIA_CHI, self::NGUOI_NHAN, [
                    'latest_delivery_date',
                    'note',
                    'lines'
                ]),
                array_keys($b)
            ),
            'VALIDATION_ERROR',
            'Không có nội dung cần sửa.'
        );
        $dia_chi_moi = self::doc_dia_chi($b);
        $nguoi_nhan_moi = self::doc_nguoi_nhan($b);
        self::giao_dich(function () use ($u, $ma, $b, $dia_chi_moi, $nguoi_nhan_moi) {
            $don = self::doc($u, $ma, true);
            loi(
                (string) $don['customer_user_id'] !== (string) $u['id'],
                'NOT_FOUND',
                'Không tìm thấy đơn hàng.',
                404
            );
            kiem_phien_ban($don, $b['version']);
            kiem_trang_thai($don, ['SUBMITTED', 'RECEIVED']);
            $dia_chi = $dia_chi_moi ?: [
                'address' => $don['delivery_address'],
                'province' => $don['MaTinhThanhGiao'],
                'ward' => $don['MaPhuongXaGiao'],
                'street' => $don['SoNhaTenDuongGiao']
            ];
            $nguoi_nhan = $nguoi_nhan_moi ?: [
                'name' => $don['TenNguoiNhan'],
                'phone' => $don['SoDienThoaiNguoiNhan']
            ];
            $ngay = !array_key_exists('latest_delivery_date', $b)
                ? self::ngay($don['latest_delivery_date'])
                : kiem_ngay($b['latest_delivery_date'], 'latest_delivery_date', true);
            $ghi_chu = !array_key_exists('note', $b)
                ? $don['note']
                : (kiem_chu($b['note'], 'note', 5000, false) ?:
                null);
            $ket_thuc = self::mot(
                'SELECT MAX(NgayKetThuc) last_end' .
                    ' FROM KeHoachSanXuat' .
                    " WHERE MaDonHang=? AND TrangThai<>'CANCELLED'",
                [(string) $ma]
            )['last_end'];
            loi(
                $ket_thuc && self::ngay($ket_thuc) > $ngay,
                'DELIVERY_DEADLINE_EXCEEDED',
                'Ngày nhận mới không được trước ngày kết thúc KHSX đã lập.'
            );
            $tong = $don['quoted_total'];
            if (array_key_exists('lines', $b)) {
                $hien_tai = self::day_du($u, $ma);
                $moi = self::kiem_dong_hang($b['lines']);
                $cu = [];
                foreach ($hien_tai['lines'] as $l) {
                    $cu[$l['item_id']] = so_luong((string) $l['quantity']);
                }
                $doi = count($moi['lines']) !== count($cu);
                foreach ($moi['lines'] as $l) {
                    if (($cu[$l['item_id']] ?? null) !== so_luong($l['quantity'])) {
                        $doi = true;
                    }
                }
                loi(
                    $doi && ($b['quantity_change_acknowledged'] ?? null) !== true,
                    'VALIDATION_ERROR',
                    'Cần xác nhận thay đổi số lượng.'
                );
                // Số lượng mới không được thấp hơn phần đã lập kế hoạch sản xuất.
                $con = [];
                foreach ($moi['lines'] as $l) {
                    $con[$l['item_id']] = so_luong($l['quantity']);
                }
                foreach (
                    self::tat_ca(
                        'SELECT po.MaMatHang,po.SoLuong' .
                            ' FROM ChiTietKeHoachSanXuat po' .
                            ' JOIN KeHoachSanXuat p ON p.MaBanGhi=po.MaKeHoachSanXuat' .
                            " WHERE po.LoaiChiTiet='THANH_PHAM' AND p.MaDonHang=? AND p.TrangThai<>'CANCELLED'",
                        [(string) $ma]
                    )
                    as $da_lap
                ) {
                    $k = (string) $da_lap['item_id'];
                    $con[$k] = ($con[$k] ?? 0) - so_luong((string) $da_lap['quantity']);
                    loi(
                        $con[$k] < 0,
                        'SOURCE_LIMIT_EXCEEDED',
                        'Số lượng mới thấp hơn kế hoạch sản xuất đã lập.'
                    );
                }
                self::ghi('DELETE FROM ChiTietDonHang WHERE MaDonHang=?', [(string) $ma]);
                foreach ($moi['lines'] as $l) {
                    self::ghi(
                        'INSERT INTO ChiTietDonHang (MaDonHang,MaMatHang,SoLuong,DonGia,GhiChu)' .
                            ' VALUES (?,?,?,?,?)',
                        [(string) $ma, $l['item_id'], $l['quantity'], $l['unit_price'], $l['note']]
                    );
                }
                $tong = $moi['quoted_total'];
            }
            self::ghi(
                'UPDATE DonHang' .
                    ' SET TenNguoiNhan=?,SoDienThoaiNguoiNhan=?,DiaChiGiaoHang=?,MaTinhThanhGiao=?,' .
                    'MaPhuongXaGiao=?,SoNhaTenDuongGiao=?,NgayGiaoChamNhat=?,GhiChu=?,TongTienBaoGia=?,' .
                    'PhienBan=PhienBan+1' .
                    ' WHERE MaBanGhi=?',
                [
                    $nguoi_nhan['name'],
                    $nguoi_nhan['phone'],
                    $dia_chi['address'],
                    $dia_chi['province'],
                    $dia_chi['ward'],
                    $dia_chi['street'],
                    $ngay,
                    $ghi_chu,
                    $tong,
                    (string) $ma
                ]
            );
            self::nhat_ky(
                $u,
                $ma,
                'UPDATE',
                ['version' => $don['version']],
                ['version' => $don['version'] + 1]
            );
            // Đơn đã tiếp nhận: báo người tiếp nhận; chưa tiếp nhận: báo cả bộ phận lập kế hoạch.
            $tieu_de = 'Khách hàng đã sửa đơn ' . $don['code'];
            $khoa = 'order-' . $ma . '-updated-v' . ($don['version'] + 1);
            if ($don['status'] === 'RECEIVED' && $don['received_by']) {
                self::bao_nguoi($don['received_by'], $ma, $tieu_de, $khoa);
            } else {
                self::bao_vai_tro('PLANNER', $ma, $tieu_de, $khoa);
            }
        });
        return self::chi_tiet($u, $ma);
    }

    // ------------------------------------------------------------------- UC-29

    public static function tiep_nhan(array $u, $ma, $b): array
    {
        kiem_vai_tro($u, ['PLANNER']);
        chi_cac_truong($b, ['version']);
        loi(!is_int($b['version'] ?? null), 'VALIDATION_ERROR', 'Thiếu phiên bản đơn hàng.');
        self::giao_dich(function () use ($u, $ma, $b) {
            $don = self::doc($u, $ma, true);
            loi(
                $don['status'] !== 'SUBMITTED',
                'INVALID_STATE',
                'Đơn hàng đã được tiếp nhận hoặc không còn được phép tiếp nhận. Vui lòng tải lại danh sách và chọn đơn khác.',
                409
            );
            kiem_phien_ban($don, $b['version']);
            self::ghi(
                'UPDATE DonHang' .
                    " SET TrangThai = 'RECEIVED', MaNguoiTiepNhan = ?, NgayTiepNhan = UTC_TIMESTAMP(6)," .
                    ' PhienBan = PhienBan + 1' .
                    ' WHERE MaBanGhi = ?',
                [$u['id'], (string) $ma]
            );
            self::nhat_ky($u, $ma, 'RECEIVE', ['status' => 'SUBMITTED'], ['status' => 'RECEIVED']);
        });
        return self::chi_tiet($u, $ma);
    }

    /** Ban giám đốc không duyệt đơn trực tiếp: duyệt kế hoạch sản xuất thì đơn tự cập nhật. */
    public static function duyet(array $u): void
    {
        kiem_vai_tro($u, ['DIRECTOR']);
        throw new LoiNghiepVu(
            409,
            'PLAN_REVIEW_REQUIRED',
            'Vui lòng phê duyệt kế hoạch sản xuất. Đơn hàng tự cập nhật sau khi kế hoạch được duyệt.'
        );
    }
}
