<?php
// =============================================================================
// BÁO CÁO SẢN XUẤT CỦA XƯỞNG (bảng BanBaoCaoSanXuat loại SAN_XUAT, ChiTietBaoCaoSanXuat loại NHU_CAU)
//   Mục đích: NHU_CAU (nhu cầu nguyên vật liệu), TIEN_DO (tiến độ), SU_CO (sự cố).
//   Lập / sửa nháp → gửi; báo cáo nhu cầu thiếu hàng thì tự gửi cho bộ phận lập kế hoạch.
//   Ảnh đính kèm nằm trong ghi chú dạng /images/production-reports/<mã>.png.
// Giống src/modules/production/ProductionReportService.js của bản Node.
// Thay view cũ: BaoCaoSanXuat = BanBaoCaoSanXuat có LoaiBaoCao='SAN_XUAT';
//               ChiTietNhuCauSanXuat = ChiTietBaoCaoSanXuat có LoaiChiTiet='NHU_CAU'.
// =============================================================================

class BaoCaoSanXuatModel extends ModelCoSo
{
    /** Cột của báo cáo, đúng thứ tự view cũ BaoCaoSanXuat. */
    public const COT = 'r.MaBanGhi,r.Ma,r.MaKeHoachSanXuat,r.MaNguoiTao,r.GhiChu,r.TrangThai,r.NgayGui,r.PhienBan,r.NgayTao,r.NgayCapNhat,r.MucDichBaoCao,r.PhanTramTienDo,r.GuiBoPhanLapKeHoach';
    /** Cột của dòng nhu cầu, đúng thứ tự view cũ ChiTietNhuCauSanXuat. */
    public const COT_DONG = 'l.MaBanGhi,l.MaBaoCaoSanXuat,l.MaMatHang,l.SoLuongHienCo,l.SoLuongCan,l.NgayTao,l.NgayCapNhat';
    private const KHONG_THAY = 'Không tìm thấy báo cáo.';

    private const CHON =
        'SELECT ' .
        self::COT .
        ',p.MaXuong,p.Ma AS production_plan_code,c.Ten AS customer_name,(SELECT COUNT(*)' .
        ' FROM DonHang prior' .
        ' WHERE prior.MaKhachHang=o.MaKhachHang' .
        ' AND prior.MaBanGhi<=o.MaBanGhi) AS order_sequence,(SELECT COUNT(*)' .
        ' FROM KeHoachSanXuat prior' .
        ' WHERE prior.MaDonHang=p.MaDonHang' .
        ' AND prior.MaBanGhi<=p.MaBanGhi) AS plan_sequence,(SELECT COUNT(*)' .
        ' FROM BanBaoCaoSanXuat prior' .
        ' JOIN KeHoachSanXuat pp ON pp.MaBanGhi=prior.MaKeHoachSanXuat' .
        ' JOIN DonHang oo ON oo.MaBanGhi=pp.MaDonHang' .
        " WHERE prior.LoaiBaoCao='SAN_XUAT' AND oo.MaKhachHang=o.MaKhachHang" .
        ' AND prior.MaBanGhi<=r.MaBanGhi) AS report_sequence,w.Ten AS workshop_name,' .
        'u.HoTen AS created_by_name' .
        ' FROM BanBaoCaoSanXuat r' .
        ' JOIN KeHoachSanXuat p ON p.MaBanGhi=r.MaKeHoachSanXuat' .
        ' JOIN DonHang o ON o.MaBanGhi=p.MaDonHang' .
        ' JOIN KhachHang c ON c.MaBanGhi=o.MaKhachHang' .
        ' JOIN Xuong w ON w.MaBanGhi=p.MaXuong' .
        ' JOIN NguoiDung u ON u.MaBanGhi=r.MaNguoiTao';

    /** Lập kế hoạch thấy báo cáo đã gửi cho mình; ban giám đốc thấy tất cả; chủ xưởng thấy báo cáo của xưởng mình. */
    private static function xem_duoc(array $u, array $r): bool
    {
        return (co_vai_tro($u, 'PLANNER') && (bool) $r['send_to_planner']) ||
            co_vai_tro($u, 'DIRECTOR') ||
            (co_vai_tro($u, 'WORKSHOP_OWNER') &&
                in_array((string) $r['workshop_id'], $u['workshop_ids'], true));
    }

    private static function trinh_bay(array $u, array $r): array
    {
        $kq = $r;
        if (isset($r['report_sequence'])) {
            $kq['display_code'] = MaChungTuModel::ma_hien_thi(
                $r['code'],
                MaChungTuModel::ma('BCSX', $r['customer_name'], (int) $r['report_sequence'])
            );
        }
        if (isset($r['order_sequence'])) {
            $kq['production_plan_display_code'] = MaChungTuModel::ma_hien_thi(
                $r['production_plan_code'],
                MaChungTuModel::ma('KHSX', $r['customer_name'], (int) $r['order_sequence']) .
                    ((int) $r['plan_sequence'] > 1
                        ? '-' . str_pad((string) $r['plan_sequence'], 2, '0', STR_PAD_LEFT)
                        : '')
            );
        }
        $kq['send_to_planner'] = (bool) $r['send_to_planner'];
        foreach (['id', 'production_plan_id', 'created_by', 'workshop_id'] as $k) {
            if (isset($kq[$k])) {
                $kq[$k] = chuoi_js($kq[$k]);
            }
        }
        $kq['actions'] =
            co_vai_tro($u, 'WORKSHOP_OWNER') &&
            in_array((string) $r['workshop_id'], $u['workshop_ids'], true) &&
            $r['status'] === 'DRAFT'
                ? ['edit', 'submit']
                : [];
        return $kq;
    }

    public static function danh_sach(array $u, array $q = []): array
    {
        kiem_vai_tro($u, quyen('read')['production-reports']);
        chi_cac_truong($q, ['page', 'per_page', 'q', 'status', 'sort']);
        $trang = phan_trang($q);
        $dieu_kien = ["r.LoaiBaoCao='SAN_XUAT'"];
        $tham_so = [];
        if (co_vai_tro($u, 'PLANNER') && !co_vai_tro($u, 'DIRECTOR') && !co_vai_tro($u, 'WORKSHOP_OWNER')) {
            $dieu_kien[] = 'r.GuiBoPhanLapKeHoach=1';
        }
        if (!co_vai_tro($u, 'PLANNER') && !co_vai_tro($u, 'DIRECTOR')) {
            if (!$u['workshop_ids']) {
                $dieu_kien[] = '1=0';
            } else {
                $dieu_kien[] = 'p.MaXuong IN (' . self::dau_hoi($u['workshop_ids']) . ')';
                array_push($tham_so, ...$u['workshop_ids']);
            }
        }
        if (co_gia_tri($q['status'] ?? null)) {
            loi(
                !in_array($q['status'], ['DRAFT', 'SUBMITTED'], true),
                'VALIDATION_ERROR',
                'Trạng thái không hợp lệ.'
            );
            $dieu_kien[] = 'r.TrangThai=?';
            $tham_so[] = $q['status'];
        }
        if (co_gia_tri($q['q'] ?? null)) {
            kiem_chu($q['q'], 'q', 150);
            $dieu_kien[] = 'r.Ma LIKE ?';
            $tham_so[] = '%' . $q['q'] . '%';
        }
        loi(
            co_gia_tri($q['sort'] ?? null) && $q['sort'] !== 'newest',
            'VALIDATION_ERROR',
            'Cách sắp xếp không hợp lệ.'
        );
        $loc = ' WHERE ' . implode(' AND ', $dieu_kien);
        $tong = (int) self::mot(
            'SELECT COUNT(*) AS total' .
                ' FROM BanBaoCaoSanXuat r' .
                ' JOIN KeHoachSanXuat p ON p.MaBanGhi=r.MaKeHoachSanXuat' .
                $loc,
            $tham_so
        )['total'];
        $dong = self::tat_ca(self::CHON . $loc . ' ORDER BY r.MaBanGhi DESC LIMIT ? OFFSET ?', [
            ...$tham_so,
            $trang['per_page'],
            $trang['offset']
        ]);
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

    public static function chi_tiet(array $u, $ma): array
    {
        kiem_vai_tro($u, quyen('read')['production-reports']);
        loi(!la_ma($ma), 'NOT_FOUND', self::KHONG_THAY, 404);
        $r = self::mot(self::CHON . " WHERE r.LoaiBaoCao='SAN_XUAT' AND r.MaBanGhi=?", [(string) $ma]);
        loi(!$r || !self::xem_duoc($u, $r), 'NOT_FOUND', self::KHONG_THAY, 404);
        $dong = self::tat_ca(
            'SELECT ' .
                self::COT_DONG .
                ',i.Ten AS item_name,i.Ma AS item_code,u.Ten AS unit_name' .
                ' FROM ChiTietBaoCaoSanXuat l' .
                ' JOIN MatHang i ON i.MaBanGhi=l.MaMatHang' .
                ' JOIN DonViTinh u ON u.MaBanGhi=i.MaDonViTinh' .
                " WHERE l.LoaiChiTiet='NHU_CAU' AND l.MaBaoCaoSanXuat=?" .
                ' ORDER BY l.MaBanGhi',
            [(string) $ma]
        );
        $kq = self::trinh_bay($u, $r);
        $kq['lines'] = array_map(function ($l) {
            $can = so_luong(chuoi_js($l['required_quantity']));
            $co = so_luong(chuoi_js($l['available_quantity']), false);
            return array_merge($l, [
                'id' => (string) $l['id'],
                'item_id' => (string) $l['item_id'],
                'production_report_id' => (string) $l['production_report_id'],
                'shortage_quantity' => thap_phan($can > $co ? $can - $co : 0)
            ]);
        }, $dong);
        return $kq;
    }

    /** Mục đích, ghi chú, tiến độ (dưới 100%), gửi cho lập kế hoạch (đúng / sai). */
    private static function kiem_thong_tin($muc_dich, $ghi_chu, $tien_do, $gui): void
    {
        loi(
            !in_array($muc_dich, ['NHU_CAU', 'TIEN_DO', 'SU_CO'], true) || !is_bool($gui),
            'VALIDATION_ERROR',
            'Mục đích hoặc người nhận báo cáo không hợp lệ.'
        );
        if ($muc_dich !== 'NHU_CAU') {
            kiem_chu($ghi_chu, 'note', 5000);
        }
        loi(
            $tien_do !== null &&
                (!preg_match('/^\d{1,2}(\.\d{1,2})?$/', chuoi_js($tien_do)) ||
                    (float) chuoi_js($tien_do) >= 100),
            'VALIDATION_ERROR',
            'Tiến độ khi đang sản xuất phải từ 0 đến dưới 100%.'
        );
    }

    /** Các dòng nhu cầu: nguyên vật liệu đang hoạt động; lượng hiện có lấy từ tồn khả dụng lúc lưu. */
    private static function kiem_dong($dong): array
    {
        loi(
            !is_array($dong) || !array_is_list($dong) || !$dong || count($dong) > 100,
            'VALIDATION_ERROR',
            'Báo cáo cần 1 đến 100 dòng nguyên liệu.'
        );
        $da_co = [];
        foreach ($dong as $l) {
            chi_cac_truong($l, ['item_id', 'available_quantity', 'required_quantity']);
            loi(
                !la_ma($l['item_id'] ?? null) || in_array(chuoi_js($l['item_id']), $da_co, true),
                'VALIDATION_ERROR',
                'Nguyên liệu trùng hoặc không hợp lệ.'
            );
            $da_co[] = chuoi_js($l['item_id']);
            if (array_key_exists('available_quantity', $l)) {
                so_luong($l['available_quantity'], false);
            }
            so_luong($l['required_quantity'] ?? null);
        }
        $hang = [];
        foreach (
            self::tat_ca(
                'SELECT MaBanGhi,Loai,ConHoatDong FROM MatHang WHERE MaBanGhi IN (' .
                    self::dau_hoi($da_co) .
                    ') LOCK IN SHARE MODE',
                $da_co
            )
            as $h
        ) {
            $hang[(string) $h['id']] = $h;
        }
        $ton = TonKhoModel::kha_dung($da_co);
        return array_map(function ($l) use ($hang, $ton) {
            $h = $hang[chuoi_js($l['item_id'])] ?? null;
            loi(
                !$h || $h['kind'] !== 'MATERIAL' || !$h['is_active'],
                'VALIDATION_ERROR',
                'Chỉ chọn nguyên liệu đang hoạt động.'
            );
            return [
                'item_id' => chuoi_js($l['item_id']),
                'available_quantity' => thap_phan($ton[chuoi_js($l['item_id'])] ?? 0),
                'required_quantity' => thap_phan(so_luong($l['required_quantity']))
            ];
        }, $dong);
    }

    private static function them_dong($ma, array $dong): void
    {
        foreach ($dong as $l) {
            self::ghi(
                'INSERT INTO ChiTietBaoCaoSanXuat (MaBaoCaoSanXuat,MaMatHang,SoLuongHienCo,SoLuongCan,' .
                    'LoaiChiTiet)' .
                    " VALUES (?,?,?,?,'NHU_CAU')",
                [(string) $ma, $l['item_id'], $l['available_quantity'], $l['required_quantity']]
            );
        }
    }

    private static function nhat_ky(array $u, $ma, string $hanh_dong, $truoc, $sau): void
    {
        self::ghi(
            'INSERT INTO NhatKyHeThong (MaNguoiThucHien,LoaiTaiNguyen,MaTaiNguyen,HanhDong,' .
                'DuLieuTruoc,DuLieuSau,MaYeuCau)' .
                " VALUES (?,'production-reports',?,?,?,?,?)",
            [
                $u['id'],
                (string) $ma,
                $hanh_dong,
                $truoc === null ? null : ma_hoa_json($truoc),
                ma_hoa_json($sau),
                ma_yeu_cau()
            ]
        );
    }

    /** Độ dài của `lines?.length` theo JavaScript (mảng: số phần tử; chuỗi: số ký tự; còn lại 0). */
    private static function so_dong($v): int
    {
        return is_array($v) ? count($v) : (is_string($v) ? do_dai($v) : 0);
    }

    /** Báo cáo (khóa dòng) kèm xưởng của kế hoạch; chỉ chủ xưởng của xưởng đó được sửa / gửi. */
    private static function doc_de_sua(array $u, $ma): array
    {
        $r = self::mot(
            'SELECT ' .
                self::COT .
                ',p.MaXuong' .
                ' FROM BanBaoCaoSanXuat r' .
                ' JOIN KeHoachSanXuat p ON p.MaBanGhi=r.MaKeHoachSanXuat' .
                " WHERE r.LoaiBaoCao='SAN_XUAT' AND r.MaBanGhi=? FOR UPDATE",
            [chuoi_js($ma)]
        );
        loi(
            !$r || !in_array((string) $r['workshop_id'], $u['workshop_ids'], true),
            'NOT_FOUND',
            self::KHONG_THAY,
            404
        );
        return $r;
    }

    public static function tao(array $u, $b): array
    {
        kiem_vai_tro($u, ['WORKSHOP_OWNER']);
        chi_cac_truong($b, [
            'production_plan_id',
            'note',
            'lines',
            'report_purpose',
            'progress_percentage',
            'send_to_planner'
        ]);
        $muc_dich = dau_tien(
            $b['report_purpose'] ?? null,
            self::so_dong($b['lines'] ?? null) ? 'NHU_CAU' : 'TIEN_DO'
        );
        $gui = $b['send_to_planner'] ?? $muc_dich === 'NHU_CAU';
        self::kiem_thong_tin($muc_dich, $b['note'] ?? null, $b['progress_percentage'] ?? null, $gui);
        loi(!la_ma($b['production_plan_id'] ?? null), 'VALIDATION_ERROR', 'Kế hoạch sản xuất không hợp lệ.');
        if (array_key_exists('note', $b)) {
            kiem_chu($b['note'], 'note', 5000, false);
        }
        $ma = self::giao_dich(function () use ($u, $b, $muc_dich, $gui) {
            $kh = self::mot('SELECT * FROM KeHoachSanXuat WHERE MaBanGhi=? FOR UPDATE', [
                chuoi_js($b['production_plan_id'])
            ]);
            loi(
                !$kh || !in_array((string) $kh['workshop_id'], $u['workshop_ids'], true),
                'NOT_FOUND',
                'Không tìm thấy kế hoạch thuộc xưởng.',
                404
            );
            kiem_trang_thai($kh, ['APPROVED', 'IN_PROGRESS']);
            AnhBaoCaoModel::kiem($u, $b['note'] ?? null);
            $da_co = self::mot(
                'SELECT MaBanGhi' .
                    ' FROM BanBaoCaoSanXuat' .
                    " WHERE LoaiBaoCao='SAN_XUAT' AND MaKeHoachSanXuat=? AND MucDichBaoCao='NHU_CAU'" .
                    ' LIMIT 1',
                [chuoi_js($b['production_plan_id'])]
            );
            loi(
                $muc_dich === 'NHU_CAU' && $da_co,
                'IN_USE',
                'Kế hoạch đã có báo cáo nhu cầu; hãy hoàn thiện báo cáo hiện có.',
                409
            );
            $dong = $muc_dich === 'NHU_CAU' ? self::kiem_dong($b['lines'] ?? null) : [];
            loi(
                $muc_dich !== 'NHU_CAU' && self::so_dong($b['lines'] ?? null),
                'VALIDATION_ERROR',
                'Báo cáo tiến độ/sự cố không có dòng nhu cầu nguyên vật liệu.'
            );
            $kh_hang = self::mot(
                'SELECT c.MaBanGhi,c.Ten' .
                    ' FROM KeHoachSanXuat p' .
                    ' JOIN DonHang o ON o.MaBanGhi=p.MaDonHang' .
                    ' JOIN KhachHang c ON c.MaBanGhi=o.MaKhachHang' .
                    ' WHERE p.MaBanGhi=? FOR UPDATE',
                [chuoi_js($b['production_plan_id'])]
            );
            $stt = (int) self::mot(
                'SELECT COUNT(*) AS total' .
                    ' FROM BanBaoCaoSanXuat r' .
                    ' JOIN KeHoachSanXuat p ON p.MaBanGhi=r.MaKeHoachSanXuat' .
                    ' JOIN DonHang o ON o.MaBanGhi=p.MaDonHang' .
                    " WHERE r.LoaiBaoCao='SAN_XUAT' AND o.MaKhachHang=?",
                [$kh_hang['id']]
            )['total'];
            $code = MaChungTuModel::phan_biet_trung_ten(
                'BanBaoCaoSanXuat',
                MaChungTuModel::ma('BCSX', $kh_hang['name'], $stt + 1),
                $kh_hang['id']
            );
            $ma = self::ghi(
                'INSERT INTO BanBaoCaoSanXuat (Ma,MaKeHoachSanXuat,MaNguoiTao,GhiChu,TrangThai,' .
                    'PhienBan,MucDichBaoCao,PhanTramTienDo,GuiBoPhanLapKeHoach,LoaiBaoCao)' .
                    " VALUES (?,?,?,?,'DRAFT',1,?,?,?,'SAN_XUAT')",
                [
                    $code,
                    $b['production_plan_id'],
                    $u['id'],
                    dau_tien($b['note'] ?? null, null),
                    $muc_dich,
                    $b['progress_percentage'] ?? null,
                    $gui
                ]
            );
            self::them_dong($ma, $dong);
            self::nhat_ky($u, $ma, 'CREATE', null, [
                'code' => $code,
                'production_plan_id' => $b['production_plan_id']
            ]);
            return $ma;
        });
        return self::chi_tiet($u, $ma);
    }

    public static function sua(array $u, $ma, $b): array
    {
        kiem_vai_tro($u, ['WORKSHOP_OWNER']);
        chi_cac_truong($b, ['version', 'note', 'lines', 'progress_percentage', 'send_to_planner']);
        loi(!is_int($b['version'] ?? null), 'VALIDATION_ERROR', 'Thiếu phiên bản báo cáo.');
        loi(
            !array_intersect(['note', 'lines', 'progress_percentage', 'send_to_planner'], array_keys($b)),
            'VALIDATION_ERROR',
            'Không có nội dung cần sửa.'
        );
        if (array_key_exists('note', $b)) {
            kiem_chu($b['note'], 'note', 5000, false);
        }
        self::giao_dich(function () use ($u, $ma, $b) {
            $r = self::doc_de_sua($u, $ma);
            kiem_phien_ban($r, $b['version']);
            kiem_trang_thai($r, ['DRAFT']);
            AnhBaoCaoModel::kiem($u, $b['note'] ?? $r['note'], $r['note']);
            self::kiem_thong_tin(
                $r['report_purpose'],
                $b['note'] ?? $r['note'],
                $b['progress_percentage'] ?? $r['progress_percentage'],
                $b['send_to_planner'] ?? (bool) $r['send_to_planner']
            );
            kiem_trang_thai(
                self::mot('SELECT TrangThai FROM KeHoachSanXuat WHERE MaBanGhi=?', [
                    (string) $r['production_plan_id']
                ]) ?? ['status' => null],
                ['APPROVED', 'IN_PROGRESS']
            );
            loi(
                $r['report_purpose'] !== 'NHU_CAU' && self::so_dong($b['lines'] ?? null),
                'VALIDATION_ERROR',
                'Tiến độ/sự cố không có dòng nhu cầu nguyên vật liệu.'
            );
            if (array_key_exists('lines', $b)) {
                $dong = $r['report_purpose'] === 'NHU_CAU' ? self::kiem_dong($b['lines']) : [];
                self::ghi(
                    "DELETE FROM ChiTietBaoCaoSanXuat WHERE MaBaoCaoSanXuat=? AND LoaiChiTiet='NHU_CAU'",
                    [chuoi_js($ma)]
                );
                self::them_dong($ma, $dong);
            }
            self::ghi(
                'UPDATE BanBaoCaoSanXuat' .
                    ' SET GhiChu=?,PhanTramTienDo=?,GuiBoPhanLapKeHoach=?,PhienBan=PhienBan+1' .
                    " WHERE MaBanGhi=? AND LoaiBaoCao='SAN_XUAT'",
                [
                    array_key_exists('note', $b) ? dau_tien($b['note'], null) : $r['note'],
                    $b['progress_percentage'] ?? $r['progress_percentage'],
                    $b['send_to_planner'] ?? (bool) $r['send_to_planner'],
                    chuoi_js($ma)
                ]
            );
            self::nhat_ky($u, $ma, 'UPDATE', ['version' => $r['version']], $b);
        });
        return self::chi_tiet($u, $ma);
    }

    public static function gui(array $u, $ma, $b): array
    {
        kiem_vai_tro($u, ['WORKSHOP_OWNER']);
        chi_cac_truong($b, ['version']);
        loi(!is_int($b['version'] ?? null), 'VALIDATION_ERROR', 'Thiếu phiên bản báo cáo.');
        self::giao_dich(function () use ($u, $ma, $b) {
            $r = self::doc_de_sua($u, $ma);
            kiem_phien_ban($r, $b['version']);
            kiem_trang_thai($r, ['DRAFT']);
            kiem_trang_thai(
                self::mot('SELECT TrangThai FROM KeHoachSanXuat WHERE MaBanGhi=? FOR UPDATE', [
                    (string) $r['production_plan_id']
                ]) ?? ['status' => null],
                ['APPROVED', 'IN_PROGRESS']
            );
            $dong = self::tat_ca(
                'SELECT MaMatHang,SoLuongCan' .
                    ' FROM ChiTietBaoCaoSanXuat' .
                    " WHERE LoaiChiTiet='NHU_CAU' AND MaBaoCaoSanXuat=?",
                [chuoi_js($ma)]
            );
            loi(
                $r['report_purpose'] === 'NHU_CAU' && !$dong,
                'INVALID_STATE',
                'Báo cáo chưa có nguyên liệu.',
                409
            );
            $ton = $dong ? TonKhoModel::kha_dung(array_map(fn($l) => (string) $l['item_id'], $dong)) : [];
            $gui = (bool) $r['send_to_planner'];
            if (!$gui && $r['report_purpose'] === 'NHU_CAU') {
                foreach ($dong as $l) {
                    if (so_luong((string) $l['required_quantity']) > ($ton[(string) $l['item_id']] ?? 0)) {
                        $gui = true;
                        break;
                    }
                }
            }
            foreach ($dong as $l) {
                self::ghi(
                    'UPDATE ChiTietBaoCaoSanXuat' .
                        ' SET SoLuongHienCo=?' .
                        " WHERE LoaiChiTiet='NHU_CAU' AND MaBaoCaoSanXuat=? AND MaMatHang=?",
                    [thap_phan($ton[(string) $l['item_id']] ?? 0), chuoi_js($ma), (string) $l['item_id']]
                );
            }
            self::ghi(
                'UPDATE BanBaoCaoSanXuat' .
                    " SET TrangThai='SUBMITTED',GuiBoPhanLapKeHoach=?,NgayGui=UTC_TIMESTAMP(6)," .
                    'PhienBan=PhienBan+1' .
                    " WHERE MaBanGhi=? AND LoaiBaoCao='SAN_XUAT'",
                [$gui, chuoi_js($ma)]
            );
            self::ghi(
                'UPDATE KeHoachSanXuat' .
                    " SET TrangThai='IN_PROGRESS',PhienBan=PhienBan+1" .
                    " WHERE MaBanGhi=? AND TrangThai='APPROVED'",
                [(string) $r['production_plan_id']]
            );
            self::nhat_ky($u, $ma, 'SUBMIT', ['status' => 'DRAFT'], ['status' => 'SUBMITTED']);
            self::ghi(
                'INSERT INTO ThongBao (MaNguoiDung,TieuDeThongBao,NoiDung,LoaiTaiNguyen,MaTaiNguyen,' .
                    'KhoaThongBao)' .
                    " SELECT DISTINCT u.MaBanGhi,?,?, 'production-reports',?,?" .
                    ' FROM NguoiDung u' .
                    ' JOIN NguoiDungVaiTro ur ON ur.MaNguoiDung=u.MaBanGhi' .
                    ' JOIN VaiTro r ON r.MaBanGhi=ur.MaVaiTro' .
                    " WHERE u.TrangThai='ACTIVE' AND (r.Ma='DIRECTOR' OR (r.Ma='PLANNER' AND ?=1))" .
                    ' ON DUPLICATE KEY UPDATE MaBanGhi=ThongBao.MaBanGhi',
                [
                    'Báo cáo sản xuất ' . $r['code'] . ' đã gửi',
                    'Báo cáo sản xuất ' . $r['code'] . ' đã gửi',
                    chuoi_js($ma),
                    'report-' . chuoi_js($ma) . '-submitted',
                    $gui
                ]
            );
        });
        return self::chi_tiet($u, $ma);
    }
}
