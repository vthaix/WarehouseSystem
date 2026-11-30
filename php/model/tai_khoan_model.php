<?php
// =============================================================================
// QUẢN LÝ TÀI KHOẢN (quản trị viên) — giống src/modules/auth/AccountService.js
//   Thêm / sửa / xóa mềm tài khoản, gán vai trò và xưởng phụ trách.
//   Luôn giữ ít nhất một quản trị viên đang hoạt động; không tự khóa hay tự xóa chính mình.
//   Đổi tài khoản thì tăng PhienBanPhien để các phiên đăng nhập cũ hết hiệu lực.
// =============================================================================

class TaiKhoanModel extends ModelCoSo
{
    private static function la_ma_js($v): bool
    {
        return preg_match('/^[1-9]\d*$/', chuoi_js($v)) === 1;
    }

    private static function trinh_bay(array $r): array
    {
        return [
            'id' => (string) $r['id'],
            'username' => $r['username'],
            'full_name' => $r['full_name'],
            'email' => dau_tien($r['email'], ''),
            'status' => $r['status'],
            'roles' => $r['roles'],
            'workshop_ids' => $r['workshop_ids'],
            'version' => $r['version'],
            'created_at' => $r['created_at'],
            'deleted' => co_gia_tri($r['DaXoa']),
            'actions' => co_gia_tri($r['DaXoa']) ? [] : ['edit', 'delete']
        ];
    }

    /** Vai trò và xưởng đang hoạt động cho form tài khoản. */
    public static function du_lieu_form(array $u): array
    {
        kiem_vai_tro($u, ['ADMIN']);
        return [
            'roles' => self::tat_ca('SELECT Ma AS MaBanGhi,Ten FROM VaiTro ORDER BY Ten'),
            'workshops' => array_map(
                fn($w) => array_merge($w, ['id' => (string) $w['id']]),
                self::tat_ca('SELECT MaBanGhi,Ma,Ten FROM Xuong WHERE ConHoatDong=1 ORDER BY Ten')
            )
        ];
    }

    public static function chi_tiet(array $u, $ma): array
    {
        kiem_vai_tro($u, ['ADMIN']);
        loi(!self::la_ma_js($ma), 'NOT_FOUND', 'Không tìm thấy tài khoản.', 404);
        $r = self::mot('SELECT * FROM NguoiDung WHERE MaBanGhi=? AND DaXoa=0', [chuoi_js($ma)]);
        loi(!$r, 'NOT_FOUND', 'Không tìm thấy tài khoản.', 404);
        return self::trinh_bay(NguoiDungModel::them_vai_tro($r));
    }

    public static function danh_sach(array $u, array $q = []): array
    {
        kiem_vai_tro($u, ['ADMIN']);
        chi_cac_truong($q, ['page', 'per_page', 'q', 'status', 'sort']);
        $p = phan_trang($q);
        $dk = ['DaXoa=0'];
        $ts = [];
        if (co_gia_tri($q['q'] ?? null)) {
            kiem_chu($q['q'], 'q', 150);
            $dk[] = '(TenDangNhap LIKE ? OR HoTen LIKE ?)';
            array_push($ts, '%' . $q['q'] . '%', '%' . $q['q'] . '%');
        }
        if (co_gia_tri($q['status'] ?? null)) {
            loi(
                !in_array($q['status'], ['ACTIVE', 'LOCKED'], true),
                'VALIDATION_ERROR',
                'Trạng thái tài khoản không hợp lệ.'
            );
            $dk[] = 'TrangThai=?';
            $ts[] = $q['status'];
        }
        $goc = ' FROM NguoiDung WHERE ' . implode(' AND ', $dk);
        $tong = (int) self::mot('SELECT COUNT(*) AS total' . $goc, $ts)['total'];
        $dong = self::tat_ca(
            'SELECT MaBanGhi' . $goc . ' ORDER BY MaBanGhi DESC LIMIT ? OFFSET ?',
            array_merge($ts, [$p['per_page'], $p['offset']])
        );
        return [
            'data' => array_map(fn($r) => self::chi_tiet($u, $r['id']), $dong),
            'meta' => array_merge($p, ['total' => $tong, 'total_pages' => (int) ceil($tong / $p['per_page'])])
        ];
    }

    /** Kiểm tra dữ liệu form tài khoản (thêm mới thì có tên đăng nhập và bắt buộc mật khẩu). */
    private static function kiem_tra($b, bool $them): void
    {
        chi_cac_truong(
            $b,
            $them
                ? ['username', 'full_name', 'email', 'password', 'roles', 'workshop_ids', 'status']
                : ['version', 'full_name', 'email', 'password', 'roles', 'workshop_ids', 'status']
        );
        if ($them) {
            loi(
                !is_string($b['username'] ?? null) ||
                    !preg_match('/^[A-Za-z0-9][A-Za-z0-9_.-]{2,79}$/', $b['username']),
                'VALIDATION_ERROR',
                'Tên đăng nhập gồm 3–80 chữ, số, dấu chấm, gạch ngang hoặc gạch dưới.'
            );
        }
        kiem_chu($b['full_name'] ?? null, 'full_name', 150);
        $email = $b['email'] ?? null;
        loi(
            co_gia_tri($email) &&
                (!preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/u', chuoi_js($email)) ||
                    do_dai(chuoi_js($email)) > 254),
            'VALIDATION_ERROR',
            'Email không hợp lệ.'
        );
        if ($them || co_gia_tri($b['password'] ?? null)) {
            loi(
                !is_string($b['password'] ?? null) ||
                    do_dai($b['password']) < 6 ||
                    do_dai($b['password']) > 128,
                'VALIDATION_ERROR',
                'Mật khẩu cần từ 6 đến 128 ký tự.'
            );
        }
        $vai_tro = $b['roles'] ?? null;
        loi(
            !is_array($vai_tro) ||
                !array_is_list($vai_tro) ||
                !$vai_tro ||
                count($vai_tro) > 10 ||
                array_filter($vai_tro, fn($r) => !is_string($r)) ||
                count(array_unique($vai_tro)) !== count($vai_tro),
            'VALIDATION_ERROR',
            'Chọn ít nhất một vai trò, không chọn trùng.'
        );
        loi(
            !in_array($b['status'] ?? null, ['ACTIVE', 'LOCKED'], true),
            'VALIDATION_ERROR',
            'Trạng thái tài khoản không hợp lệ.'
        );
        $xuong = $b['workshop_ids'] ?? null;
        loi(
            !is_array($xuong) ||
                !array_is_list($xuong) ||
                count($xuong) > 50 ||
                array_filter($xuong, fn($x) => !self::la_ma_js($x)) ||
                count(array_unique(array_map('chuoi_js', $xuong))) !== count($xuong),
            'VALIDATION_ERROR',
            'Danh sách xưởng không hợp lệ.'
        );
        loi(
            in_array('WORKSHOP_OWNER', $vai_tro, true) ? count($xuong) !== 1 : (bool) $xuong,
            'VALIDATION_ERROR',
            'Chủ xưởng phải có xưởng phụ trách; vai trò khác không được gắn xưởng.'
        );
    }

    /** Giao dịch có khóa vai trò ADMIN (để hai quản trị viên không cùng gỡ quản trị cuối cùng); trùng tên đăng nhập / email thì báo. */
    private static function giao_dich_tai_khoan(callable $viec)
    {
        return self::giao_dich_bao_loi(function () use ($viec) {
            self::tat_ca("SELECT MaBanGhi FROM VaiTro WHERE Ma='ADMIN' FOR UPDATE");
            return $viec();
        }, 'Tên đăng nhập hoặc email đã tồn tại.');
    }

    /** Phải còn ít nhất một quản trị viên đang hoạt động khác tài khoản $ma. */
    private static function giu_quan_tri($ma): void
    {
        $r = self::mot(
            'SELECT COUNT(*) AS total' .
                ' FROM NguoiDung u' .
                ' JOIN NguoiDungVaiTro ur ON ur.MaNguoiDung=u.MaBanGhi' .
                ' JOIN VaiTro r ON r.MaBanGhi=ur.MaVaiTro' .
                " WHERE r.Ma='ADMIN' AND u.TrangThai='ACTIVE' AND u.DaXoa=0 AND u.MaBanGhi<>?",
            [chuoi_js($ma)]
        );
        loi(
            !(int) $r['total'],
            'INVALID_STATE',
            'Phải giữ ít nhất một tài khoản quản trị đang hoạt động.',
            409
        );
    }

    /** Thêm ($ma = null) hoặc sửa tài khoản. */
    public static function luu(array $u, $ma, $b): array
    {
        kiem_vai_tro($u, ['ADMIN']);
        $them = $ma === null;
        self::kiem_tra($b, $them);
        $ket_qua = self::giao_dich_tai_khoan(function () use ($u, $ma, $b, $them) {
            if (!$them) {
                $cu = self::chi_tiet($u, $ma);
                kiem_phien_ban(
                    self::mot('SELECT * FROM NguoiDung WHERE MaBanGhi=? FOR UPDATE', [chuoi_js($ma)]),
                    $b['version'] ?? null
                );
                loi(
                    chuoi_js($ma) === chuoi_js($u['id']) &&
                        ($b['status'] !== 'ACTIVE' || !in_array('ADMIN', $b['roles'], true)),
                    'FORBIDDEN',
                    'Không tự khóa hoặc gỡ quyền quản trị của chính mình.',
                    403
                );
                if (
                    in_array('ADMIN', $cu['roles'], true) &&
                    ($b['status'] !== 'ACTIVE' || !in_array('ADMIN', $b['roles'], true))
                ) {
                    self::giu_quan_tri($ma);
                }
            }
            $vai_tro = self::tat_ca(
                'SELECT MaBanGhi,Ma FROM VaiTro WHERE Ma IN (' . self::dau_hoi($b['roles']) . ')',
                $b['roles']
            );
            loi(count($vai_tro) !== count($b['roles']), 'VALIDATION_ERROR', 'Vai trò không tồn tại.');
            if ($b['workshop_ids']) {
                $xuong = self::tat_ca(
                    'SELECT MaBanGhi FROM Xuong WHERE ConHoatDong=1 AND MaBanGhi IN (' .
                        self::dau_hoi($b['workshop_ids']) .
                        ')',
                    $b['workshop_ids']
                );
                loi(
                    count($xuong) !== count($b['workshop_ids']),
                    'VALIDATION_ERROR',
                    'Xưởng không tồn tại hoặc ngừng hoạt động.'
                );
            }
            $ho_ten = cat_trang($b['full_name']);
            $email = dau_tien($b['email'] ?? null, null);
            $mat_khau = co_gia_tri($b['password'] ?? null);
            if ($them) {
                $ma = self::ghi(
                    'INSERT INTO NguoiDung(TenDangNhap,MatKhauBam,HoTen,ThuDienTu,TrangThai,' .
                        'SoLanDangNhapSai,PhienBanPhien,PhienBan,DaXoa)' .
                        ' VALUES (?,?,?,?,?,0,1,1,0)',
                    [
                        $b['username'],
                        NguoiDungModel::bam_mat_khau($b['password']),
                        $ho_ten,
                        $email,
                        $b['status']
                    ]
                );
            } else {
                self::ghi(
                    'UPDATE NguoiDung' .
                        ' SET HoTen=?,ThuDienTu=?,TrangThai=?,PhienBanPhien=PhienBanPhien+1,' .
                        'PhienBan=PhienBan+1' .
                        ($mat_khau ? ',MatKhauBam=?' : '') .
                        ' WHERE MaBanGhi=?',
                    array_merge(
                        [$ho_ten, $email, $b['status']],
                        $mat_khau ? [NguoiDungModel::bam_mat_khau($b['password'])] : [],
                        [chuoi_js($ma)]
                    )
                );
                self::ghi('DELETE FROM NguoiDungVaiTro WHERE MaNguoiDung=?', [chuoi_js($ma)]);
                self::ghi('DELETE FROM NguoiDungXuong WHERE MaNguoiDung=?', [chuoi_js($ma)]);
            }
            foreach ($vai_tro as $r) {
                self::ghi('INSERT INTO NguoiDungVaiTro(MaNguoiDung,MaVaiTro) VALUES (?,?)', [
                    chuoi_js($ma),
                    $r['id']
                ]);
            }
            foreach ($b['workshop_ids'] as $x) {
                self::ghi('INSERT INTO NguoiDungXuong(MaXuong,MaNguoiDung) VALUES (?,?)', [
                    $x,
                    chuoi_js($ma)
                ]);
            }
            if (in_array('CUSTOMER', $b['roles'], true)) {
                self::ghi(
                    'INSERT INTO KhachHang(MaNguoiDung,Ma,Ten)' .
                        ' VALUES (?,?,?)' .
                        ' ON DUPLICATE KEY UPDATE Ten=VALUES(Ten)',
                    [chuoi_js($ma), 'KH-TK-' . chuoi_js($ma), $ho_ten]
                );
            }
            // Nhật ký chỉ ghi các trường công khai, không bao giờ ghi mật khẩu hay mã băm.
            self::ghi(
                'INSERT INTO NhatKyHeThong(MaNguoiThucHien,LoaiTaiNguyen,MaTaiNguyen,HanhDong,' .
                    'DuLieuSau,MaYeuCau)' .
                    " VALUES (?,'accounts',?,?,?,?)",
                [
                    $u['id'],
                    chuoi_js($ma),
                    $them ? 'CREATE' : 'UPDATE',
                    ma_hoa_json([
                        'roles' => $b['roles'],
                        'status' => $b['status'],
                        'workshop_ids' => $b['workshop_ids'],
                        'password_changed' => $mat_khau
                    ]),
                    ma_yeu_cau()
                ]
            );
            return chuoi_js($ma);
        });
        return self::chi_tiet($u, $ket_qua);
    }

    /** Xóa mềm: đánh dấu đã xóa, khóa tài khoản và hủy các phiên đăng nhập. */
    public static function xoa(array $u, $ma, $b): array
    {
        kiem_vai_tro($u, ['ADMIN']);
        chi_cac_truong($b, ['version']);
        loi(
            chuoi_js($ma) === chuoi_js($u['id']),
            'FORBIDDEN',
            'Không được xóa tài khoản đang đăng nhập.',
            403
        );
        self::giao_dich_tai_khoan(function () use ($u, $ma, $b) {
            $tk = self::chi_tiet($u, $ma);
            kiem_phien_ban(
                self::mot('SELECT * FROM NguoiDung WHERE MaBanGhi=? FOR UPDATE', [chuoi_js($ma)]),
                $b['version'] ?? null
            );
            if (in_array('ADMIN', $tk['roles'], true)) {
                self::giu_quan_tri($ma);
            }
            self::ghi(
                'UPDATE NguoiDung' .
                    " SET DaXoa=1,TrangThai='LOCKED',PhienBanPhien=PhienBanPhien+1,PhienBan=PhienBan+1" .
                    ' WHERE MaBanGhi=?',
                [chuoi_js($ma)]
            );
            self::ghi(
                'INSERT INTO NhatKyHeThong(MaNguoiThucHien,LoaiTaiNguyen,MaTaiNguyen,HanhDong,' .
                    'MaYeuCau)' .
                    " VALUES (?,'accounts',?,'DELETE',?)",
                [$u['id'], chuoi_js($ma), ma_yeu_cau()]
            );
        });
        return ['id' => chuoi_js($ma), 'deleted' => true];
    }
}
