<?php
// =============================================================================
// YÊU CẦU NHẬP / XUẤT KHO (bảng PhieuYeuCauNhapXuat, ChiTietPhieuYeuCauNhapXuat)
//   UC-23   Lập yêu cầu nhập/xuất        → tao()  (nhập thành phẩm từng phần: tao_dot_nhap())
//   UC-24   Xem yêu cầu                  → danh_sach(), chi_tiet()
//   UC-24.1 Sửa yêu cầu                  → sua()
//   UC-24.2 Hủy yêu cầu                  → huy()
// Giống src/modules/stock-requests/StockRequestService.js, request-lines.js, request-permissions.js,
// partial-receipt.js của bản Node. Nguồn hàng và lượng tối đa: NguonYeuCauKhoModel.
// =============================================================================

class YeuCauKhoModel extends ModelCoSo
{
    private const TRANG_THAI = ['PENDING', 'PARTIALLY_FULFILLED', 'FULFILLED', 'CANCELLED'];
    private const TRUONG_MA = [
        'id',
        'purchase_order_id',
        'business_plan_id',
        'production_plan_id',
        'production_report_id',
        'workshop_id',
        'warehouse_id',
        'created_by',
        'manager_id'
    ];
    private const TRUONG_NGUON = [
        'purchase_order_id',
        'business_plan_id',
        'production_plan_id',
        'production_report_id'
    ];
    /** Số công việc kho còn hiệu lực của yêu cầu: > 0 nghĩa là kho đã phân công. */
    private const SO_CONG_VIEC =
        '(SELECT COUNT(*)' .
        ' FROM CongViec t' .
        " WHERE t.MaYeuCauKho=r.MaBanGhi AND t.TrangThai<>'CANCELLED') AS active_task_count";

    // ------------------------------------------------------------ quyền xem, nút thao tác

    /** Ban giám đốc, quản lý kho xem tất cả. */
    private static function xem_tat_ca(array $u): bool
    {
        return co_vai_tro($u, 'WAREHOUSE_MANAGER') || co_vai_tro($u, 'DIRECTOR');
    }

    private static function xem_duoc(array $u, array $r): bool
    {
        if (self::xem_tat_ca($u)) {
            return true;
        }
        if (co_vai_tro($u, 'WORKSHOP_OWNER')) {
            return in_array((string) $r['workshop_id'], $u['workshop_ids'], true);
        }
        if (co_vai_tro($u, 'PLANNER')) {
            return $r['purpose'] === 'MATERIAL_PURCHASE';
        }
        return co_vai_tro($u, 'WAREHOUSE_STAFF') &&
            in_array((string) $u['id'], $r['assignee_ids'] ?? [], true);
    }

    /** Lý do quản lý kho không được hủy yêu cầu, hoặc null nếu được hủy. */
    private static function ly_do_khong_huy(array $u, array $r): ?array
    {
        if (!co_vai_tro($u, 'WAREHOUSE_MANAGER')) {
            return ['FORBIDDEN', 'Chỉ quản lý kho phụ trách được hủy.'];
        }
        if (chuoi_js($r['manager_id']) !== (string) $u['id']) {
            return ['FORBIDDEN', 'Không phụ trách yêu cầu này.'];
        }
        if ($r['purpose'] === 'MATERIAL_PURCHASE') {
            return ['INVALID_STATE', 'Yêu cầu này không thuộc điều phối kho.'];
        }
        if ($r['status'] !== 'PENDING') {
            return ['INVALID_STATE', 'Chỉ hủy được yêu cầu chưa ghi phiếu kho nào.'];
        }
        if (
            co_gia_tri($r['ThoiDiemThucHien'] ?? null) &&
            (int) (strtotime($r['ThoiDiemThucHien']) * 1000) + (int) substr($r['ThoiDiemThucHien'], 20, 3) <=
                bay_gio_ms()
        ) {
            return ['INVALID_STATE', 'Chỉ được hủy trước ngày giờ thực hiện.'];
        }
        return null;
    }

    private static function nut(array $u, array $r, bool $da_phan_cong): array
    {
        $nut = [];
        if (
            co_vai_tro($u, 'WORKSHOP_OWNER') &&
            !co_vai_tro($u, 'WAREHOUSE_MANAGER') &&
            in_array((string) $r['workshop_id'], $u['workshop_ids'], true) &&
            $r['status'] === 'PENDING' &&
            !$da_phan_cong
        ) {
            array_push($nut, ...$r['production_source_mode'] === 'MANUAL' ? ['delete'] : ['edit', 'delete']);
        }
        if (
            co_vai_tro($u, 'WAREHOUSE_MANAGER') &&
            chuoi_js($r['manager_id']) === (string) $u['id'] &&
            $r['purpose'] !== 'MATERIAL_PURCHASE' &&
            in_array($r['status'], ['PENDING', 'PARTIALLY_FULFILLED'], true)
        ) {
            $nut[] = 'dispatch';
        }
        if (!self::ly_do_khong_huy($u, $r)) {
            $nut[] = 'delete';
        }
        return $nut;
    }

    private static function trinh_bay(array $u, array $r): array
    {
        $kq = $r;
        foreach (self::TRUONG_MA as $k) {
            if (isset($kq[$k])) {
                $kq[$k] = chuoi_js($kq[$k]);
            }
        }
        $kq['requested_date'] = phan_ngay($kq['requested_date'] ?? null);
        $kq['requested_at'] = co_gia_tri($r['ThoiDiemThucHien'] ?? null) ? $r['ThoiDiemThucHien'] : null;
        $kq['dispatch_saved'] = (int) ($r['active_task_count'] ?? 0) > 0;
        $kq['actions'] = self::nut($u, $r, $kq['dispatch_saved']);
        unset($kq['ThoiDiemThucHien'], $kq['active_task_count'], $kq['assignee_ids']);
        return $kq;
    }

    // ------------------------------------------------------------------- UC-24 xem

    public static function danh_sach(array $u, array $q = []): array
    {
        kiem_vai_tro($u, quyen('read')['stock-requests']);
        chi_cac_truong($q, ['page', 'per_page', 'q', 'status', 'purpose', 'sort', 'type']);
        $trang = phan_trang($q);
        [$dieu_kien, $tham_so] = match (true) {
            self::xem_tat_ca($u) => [[], []],
            co_vai_tro($u, 'WORKSHOP_OWNER') => $u['workshop_ids']
                ? [['r.MaXuong IN (' . self::dau_hoi($u['workshop_ids']) . ')'], $u['workshop_ids']]
                : [['1=0'], []],
            co_vai_tro($u, 'PLANNER') => [["r.PhuongThuc='MATERIAL_PURCHASE'"], []],
            co_vai_tro($u, 'WAREHOUSE_STAFF') => [
                [
                    'EXISTS (SELECT 1' .
                    ' FROM PhanCongKho a' .
                    ' WHERE a.MaYeuCauKho=r.MaBanGhi AND a.MaNguoiDung=?)'
                ],
                [(string) $u['id']]
            ],
            default => [[], []]
        };
        if (co_gia_tri($q['type'] ?? null)) {
            loi(
                !in_array($q['type'], ['IN', 'OUT'], true),
                'VALIDATION_ERROR',
                'Loại nghiệp vụ không hợp lệ.'
            );
            array_unshift($dieu_kien, 'r.Kieu=?');
            array_unshift($tham_so, $q['type']);
        }
        if (co_gia_tri($q['q'] ?? null)) {
            kiem_chu($q['q'], 'q', 150);
            $dieu_kien[] = 'r.Ma LIKE ?';
            $tham_so[] = '%' . $q['q'] . '%';
        }
        if (co_gia_tri($q['status'] ?? null)) {
            loi(
                !in_array($q['status'], self::TRANG_THAI, true),
                'VALIDATION_ERROR',
                'Trạng thái không hợp lệ.'
            );
            $dieu_kien[] = 'r.TrangThai=?';
            $tham_so[] = $q['status'];
        }
        if (co_gia_tri($q['purpose'] ?? null)) {
            loi(
                !is_string($q['purpose']) || !isset(NguonYeuCauKhoModel::MUC_DICH[$q['purpose']]),
                'VALIDATION_ERROR',
                'Phương thức không hợp lệ.'
            );
            $dieu_kien[] = 'r.PhuongThuc=?';
            $tham_so[] = $q['purpose'];
        }
        loi(
            co_gia_tri($q['sort'] ?? null) && $q['sort'] !== 'newest',
            'VALIDATION_ERROR',
            'Cách sắp xếp không hợp lệ.'
        );
        $loc = $dieu_kien ? ' WHERE ' . implode(' AND ', $dieu_kien) : '';
        $tong = (int) self::mot('SELECT COUNT(*) AS total FROM PhieuYeuCauNhapXuat r' . $loc, $tham_so)[
            'total'
        ];
        // Yêu cầu còn việc (chờ / xử lý một phần) lên đầu, sau đó mới nhất trước.
        $dong = self::tat_ca(
            'SELECT r.*,' .
                self::SO_CONG_VIEC .
                ' FROM PhieuYeuCauNhapXuat r' .
                $loc .
                " ORDER BY CASE WHEN r.TrangThai IN ('PENDING'," .
                "'PARTIALLY_FULFILLED') THEN 0 ELSE 1 END, r.MaBanGhi DESC" .
                ' LIMIT ? OFFSET ?',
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

    /** Một yêu cầu kèm tên kho, xưởng, người…; kiểm tra quyền xem. */
    public static function doc(array $u, $ma, bool $khoa = false): array
    {
        loi(!la_ma($ma), 'NOT_FOUND', 'Không tìm thấy yêu cầu kho.', 404);
        $r = self::mot(
            'SELECT r.*,' .
                self::SO_CONG_VIEC .
                ',(SELECT Ten' .
                ' FROM Kho' .
                ' WHERE MaBanGhi=r.MaKho) AS warehouse_name,(SELECT Ten' .
                ' FROM Xuong' .
                ' WHERE MaBanGhi=r.MaXuong) AS workshop_name,(SELECT HoTen' .
                ' FROM NguoiDung' .
                ' WHERE MaBanGhi=r.MaNguoiPhuTrach) AS manager_name,(SELECT HoTen' .
                ' FROM NguoiDung' .
                ' WHERE MaBanGhi=r.MaNguoiTao) AS created_by_name,(SELECT Ma' .
                ' FROM KeHoachSanXuat' .
                ' WHERE MaBanGhi=r.MaKeHoachSanXuat) AS production_plan_code,(SELECT Ma' .
                ' FROM DonMuaHang' .
                ' WHERE MaBanGhi=r.MaDonMuaHang) AS purchase_order_code' .
                ' FROM PhieuYeuCauNhapXuat r' .
                ' WHERE r.MaBanGhi=?' .
                ($khoa ? ' FOR UPDATE' : ''),
            [chuoi_js($ma)]
        );
        loi(!$r, 'NOT_FOUND', 'Không tìm thấy yêu cầu kho.', 404);
        // Nhân viên kho chỉ xem yêu cầu mình được phân công.
        if (
            co_vai_tro($u, 'WAREHOUSE_STAFF') &&
            !co_vai_tro($u, 'WAREHOUSE_MANAGER') &&
            !co_vai_tro($u, 'DIRECTOR')
        ) {
            $r['assignee_ids'] = self::mot(
                'SELECT MaBanGhi FROM PhanCongKho WHERE MaYeuCauKho=? AND MaNguoiDung=? LIMIT 1',
                [chuoi_js($ma), (string) $u['id']]
            )
                ? [(string) $u['id']]
                : [];
        }
        loi(!self::xem_duoc($u, $r), 'NOT_FOUND', 'Không tìm thấy yêu cầu kho.', 404);
        return $r;
    }

    public static function chi_tiet(array $u, $ma): array
    {
        kiem_vai_tro($u, quyen('read')['stock-requests']);
        $r = self::doc($u, $ma);
        $kq = self::trinh_bay($u, $r);
        $kq['source_lots'] = NguonYeuCauKhoModel::lo_nguon($r);
        $kq['lines'] = self::dong_va_tien_do($r);
        if ($r['production_source_mode'] === 'MANUAL') {
            $kq['lots'] = self::lo_dot_nhap($ma);
        }
        if (co_vai_tro($u, 'WAREHOUSE_STAFF') || co_vai_tro($u, 'WAREHOUSE_MANAGER')) {
            $vi_tri = ViTriPhanCongModel::lay(
                chuoi_js($ma),
                null,
                co_vai_tro($u, 'WAREHOUSE_MANAGER') ? null : (string) $u['id']
            );
            if ($vi_tri) {
                $kq['assigned_positions'] = $vi_tri;
            }
        }
        if (co_vai_tro($u, 'WAREHOUSE_STAFF')) {
            $viec = self::mot(
                'SELECT DISTINCT t.MaBanGhi' .
                    ' FROM CongViec t' .
                    ' JOIN PhanCongCongViec a ON a.MaCongViec=t.MaBanGhi' .
                    ' WHERE t.MaYeuCauKho=? AND a.MaNguoiDung=?' .
                    " AND t.TrangThai IN ('PLANNED','IN_PROGRESS')" .
                    ' ORDER BY t.MaBanGhi' .
                    ' LIMIT 1',
                [chuoi_js($ma), (string) $u['id']]
            );
            if ($viec) {
                $kq['assigned_task_id'] = (string) $viec['id'];
                $kq['actions'][] = 'post';
            }
        }
        return $kq;
    }

    /** Dòng hàng kèm lượng đã ghi phiếu và còn phải xử lý (đợt nhập thủ công tính trên lượng QC đạt). */
    private static function dong_va_tien_do(array $r): array
    {
        $dong = self::tat_ca(
            'SELECT l.*,i.Ma AS item_code,i.Ten AS item_name,u.Ten AS unit' .
                ' FROM ChiTietPhieuYeuCauNhapXuat l' .
                ' JOIN MatHang i ON i.MaBanGhi=l.MaMatHang' .
                ' JOIN DonViTinh u ON u.MaBanGhi=i.MaDonViTinh' .
                ' WHERE l.MaYeuCauKho=?' .
                ' ORDER BY l.MaBanGhi',
            [(string) $r['id']]
        );
        $da_ghi = [];
        foreach (
            self::tat_ca(
                'SELECT dl.MaChiTietYeuCauKho,SUM(dl.SoLuong) AS SoLuong' .
                    ' FROM ChiTietPhieuKho dl' .
                    ' JOIN PhieuKho d ON d.MaBanGhi=dl.MaPhieuKho' .
                    ' WHERE d.MaYeuCauKho=?' .
                    ' GROUP BY dl.MaChiTietYeuCauKho',
                [(string) $r['id']]
            )
            as $p
        ) {
            $da_ghi[chuoi_js($p['stock_request_line_id'])] = so_luong((string) $p['quantity'], false);
        }
        $thu_cong = $r['production_source_mode'] === 'MANUAL';
        $qc = [];
        if ($thu_cong) {
            foreach (
                self::tat_ca(
                    'SELECT l.MaMatHang,q.SoLuongDat,q.SoLuongLoi' .
                        ' FROM ChiTietLo l' .
                        ' LEFT JOIN ChiTietKetQuaKiemTraQCAC q ON q.MaChiTietLo=l.MaBanGhi' .
                        ' WHERE l.MaYeuCauNhapThanhPham=?',
                    [(string) $r['id']]
                )
                as $x
            ) {
                $qc[(string) $x['item_id']] = $x;
            }
        }
        return array_map(function ($l) use ($da_ghi, $qc, $thu_cong) {
            $q = $qc[(string) $l['item_id']] ?? null;
            $xong = $da_ghi[(string) $l['id']] ?? 0;
            $muc_tieu = so_luong(chuoi_js($q['passed_quantity'] ?? $l['quantity']), false);
            $kq = array_merge($l, [
                'id' => (string) $l['id'],
                'stock_request_id' => (string) $l['stock_request_id'],
                'item_id' => (string) $l['item_id'],
                'fulfilled_quantity' => thap_phan($xong),
                'remaining_quantity' => thap_phan($muc_tieu - $xong)
            ]);
            if ($thu_cong) {
                $kq['qc_passed_quantity'] = $q['passed_quantity'] ?? null;
                $kq['qc_failed_quantity'] = $q['failed_quantity'] ?? null;
            }
            return $kq;
        }, $dong);
    }

    /** Lô thành phẩm do đợt nhập thủ công tạo ra. */
    private static function lo_dot_nhap($ma): array
    {
        return array_map(
            fn($l) => array_merge($l, [
                'id' => (string) $l['id'],
                'lot_header_id' => chuoi_js($l['lot_header_id']),
                'item_id' => (string) $l['item_id'],
                'manufactured_date' => phan_ngay($l['manufactured_date']),
                'expiry_date' => phan_ngay($l['expiry_date'])
            ]),
            self::tat_ca(
                'SELECT MaBanGhi,Ma AS lot_code,MaLoHang,MaMatHang,SoLuongNhan,NgaySanXuat,HanSuDung,' .
                    'TrangThaiKiemTra' .
                    ' FROM ChiTietLo' .
                    ' WHERE MaYeuCauNhapThanhPham=?' .
                    ' ORDER BY MaBanGhi',
                [chuoi_js($ma)]
            )
        );
    }

    // -------------------------------------------------------------- kiểm tra dòng hàng

    /**
     * 1–100 dòng, mặt hàng không trùng; tổng lượng của mọi yêu cầu còn hiệu lực trên cùng nguồn
     * không vượt lượng tối đa (giống request-lines.validate). Xuất NVL / nhập thành phẩm cộng dồn theo KHSX.
     */
    private static function kiem_dong(
        $muc_dich,
        $dong,
        array $toi_da,
        $ma_nguon,
        $tru,
        array $thong_tin
    ): array {
        loi(
            !is_array($dong) || !array_is_list($dong) || !$dong || count($dong) > 100,
            'VALIDATION_ERROR',
            'Yêu cầu cần 1 đến 100 dòng.'
        );
        $da_co = [];
        foreach ($dong as $l) {
            chi_cac_truong($l, ['item_id', 'quantity', 'note']);
            loi(
                !la_ma($l['item_id'] ?? null) || in_array(chuoi_js($l['item_id']), $da_co, true),
                'VALIDATION_ERROR',
                'Mặt hàng trùng hoặc không hợp lệ.'
            );
            $da_co[] = chuoi_js($l['item_id']);
            so_luong($l['quantity'] ?? null);
            if (array_key_exists('note', $l)) {
                kiem_chu($l['note'], 'note', 5000, false);
            }
        }
        $theo_kh =
            in_array($muc_dich, ['PRODUCTION_ISSUE', 'PRODUCTION_RECEIPT'], true) &&
            !(
                $muc_dich === 'PRODUCTION_RECEIPT' &&
                ($thong_tin['source']['KieuThanhPham'] ?? null) === 'PART'
            );
        $cot =
            NguonYeuCauKhoModel::COT_NGUON[
                $theo_kh ? 'production_plan_id' : $thong_tin['definition']['field']
            ];
        $gia_tri = $theo_kh ? chuoi_js($thong_tin['source']['production_plan_id']) : chuoi_js($ma_nguon);
        $da_dung = self::tat_ca(
            'SELECT l.MaMatHang,l.SoLuong' .
                ' FROM ChiTietPhieuYeuCauNhapXuat l' .
                ' JOIN PhieuYeuCauNhapXuat r ON r.MaBanGhi=l.MaYeuCauKho' .
                " WHERE r.$cot=? AND r.PhuongThuc=? AND r.TrangThai<>'CANCELLED'" .
                ($tru !== null ? ' AND r.MaBanGhi<>?' : '') .
                ' FOR UPDATE',
            [$gia_tri, $muc_dich, ...$tru !== null ? [chuoi_js($tru)] : []]
        );
        foreach (array_merge($da_dung, $dong) as $l) {
            $k = chuoi_js($l['item_id']);
            $toi_da[$k] = ($toi_da[$k] ?? 0) - so_luong(chuoi_js($l['quantity']));
            loi($toi_da[$k] < 0, 'SOURCE_LIMIT_EXCEEDED', 'Yêu cầu vượt số lượng nguồn.');
        }
        return array_map(
            fn($l) => [
                'item_id' => chuoi_js($l['item_id']),
                'quantity' => thap_phan(so_luong($l['quantity'])),
                'note' => dau_tien($l['note'] ?? null, null)
            ],
            $dong
        );
    }

    private static function them_dong($ma, array $dong): void
    {
        foreach ($dong as $l) {
            self::ghi(
                'INSERT INTO ChiTietPhieuYeuCauNhapXuat (MaYeuCauKho,MaMatHang,SoLuong,GhiChu)' .
                    ' VALUES (?,?,?,?)',
                [(string) $ma, $l['item_id'], $l['quantity'], $l['note']]
            );
        }
    }

    /** Quản lý kho được chỉ định phải đang hoạt động; không chỉ định thì null. */
    public static function quan_ly($ma): ?string
    {
        if (!co_gia_tri($ma)) {
            return null;
        }
        loi(!la_ma($ma), 'VALIDATION_ERROR', 'Quản lý kho không hợp lệ.');
        loi(
            !self::mot(
                'SELECT u.MaBanGhi' .
                    ' FROM NguoiDung u' .
                    ' JOIN NguoiDungVaiTro ur ON ur.MaNguoiDung=u.MaBanGhi' .
                    ' JOIN VaiTro r ON r.MaBanGhi=ur.MaVaiTro' .
                    " WHERE u.MaBanGhi=? AND u.TrangThai='ACTIVE' AND r.Ma='WAREHOUSE_MANAGER'",
                [chuoi_js($ma)]
            ),
            'VALIDATION_ERROR',
            'Người được chọn không phải quản lý kho.'
        );
        return chuoi_js($ma);
    }

    private static function kho_hoat_dong($ma): void
    {
        loi(
            !self::mot('SELECT MaBanGhi FROM Kho WHERE MaBanGhi=? AND ConHoatDong=1', [chuoi_js($ma)]),
            'VALIDATION_ERROR',
            'Kho không hoạt động.'
        );
    }

    private static function bao(
        string $ma_nguoi,
        string $tieu_de,
        string $noi_dung,
        $ma_yc,
        string $khoa
    ): void {
        self::ghi(
            'INSERT INTO ThongBao(MaNguoiDung,TieuDeThongBao,NoiDung,LoaiTaiNguyen,MaTaiNguyen,' .
                'KhoaThongBao)' .
                " VALUES (?,?,?,'stock-requests',?,?)" .
                ' ON DUPLICATE KEY UPDATE MaBanGhi=ThongBao.MaBanGhi',
            [$ma_nguoi, $tieu_de, $noi_dung, (string) $ma_yc, $khoa]
        );
    }

    private static function nhat_ky(array $u, $ma, string $hanh_dong, $truoc, $sau): void
    {
        self::ghi(
            'INSERT INTO NhatKyHeThong (MaNguoiThucHien,LoaiTaiNguyen,MaTaiNguyen,HanhDong,' .
                'DuLieuTruoc,DuLieuSau,MaYeuCau)' .
                " VALUES (?,'stock-requests',?,?,?,?,?)",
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

    /** Đề nghị mua đã được lập thành kế hoạch mua thì không sửa / hủy nữa. */
    private static function chua_lap_ke_hoach_mua(array $r): void
    {
        if ($r['purpose'] !== 'MATERIAL_PURCHASE') {
            return;
        }
        loi(
            (bool) self::mot(
                'SELECT MaBanGhi' .
                    ' FROM KeHoachMuaBan' .
                    " WHERE MaYeuCauNguon=? AND TrangThai NOT IN ('REJECTED','CANCELLED')" .
                    ' LIMIT 1 FOR UPDATE',
                [(string) $r['id']]
            ),
            'IN_USE',
            'Yêu cầu đã được dùng để lập kế hoạch mua, không thể sửa hoặc hủy.',
            409
        );
    }

    /** Chủ xưởng chỉ sửa / hủy được khi kho chưa phân công người thực hiện. */
    private static function chua_phan_cong($ma): void
    {
        loi(
            (int) self::mot(
                'SELECT COUNT(*) AS total' .
                    ' FROM CongViec' .
                    " WHERE MaYeuCauKho=? AND TrangThai<>'CANCELLED'",
                [chuoi_js($ma)]
            )['total'] > 0,
            'INVALID_STATE',
            'Yêu cầu đã được phân công; liên hệ quản lý kho.',
            409
        );
    }

    // ------------------------------------------------------------------ UC-23 lập

    public static function tao(array $u, $b): array
    {
        kiem_vai_tro($u, ['WORKSHOP_OWNER']);
        // Form gửi "workflow_source_id" (một KHSX / kế hoạch / báo cáo): quy đổi ra chứng từ nguồn rồi tạo như thường.
        if (is_array($b) && array_key_exists('workflow_source_id', $b)) {
            chi_cac_truong($b, [
                'purpose',
                'workflow_source_id',
                'sale_plan_id',
                'workshop_id',
                'warehouse_id',
                'manager_id',
                'requested_date',
                'requested_at',
                'note',
                'lines'
            ]);
            $nguon = NguonYeuCauKhoModel::quy_doi(
                $u,
                $b['purpose'] ?? null,
                $b['workflow_source_id'],
                $b['workshop_id'] ?? null,
                $b['sale_plan_id'] ?? null
            );
            unset($b['workflow_source_id'], $b['sale_plan_id']);
            return self::tao($u, array_merge($b, $nguon));
        }
        if (
            ($b['purpose'] ?? null) === 'PRODUCTION_RECEIPT' &&
            ($b['production_source_mode'] ?? null) === 'MANUAL'
        ) {
            return self::tao_dot_nhap($u, $b);
        }

        chi_cac_truong($b, [
            'purpose',
            'warehouse_id',
            'workshop_id',
            'manager_id',
            'requested_date',
            'requested_at',
            ...self::TRUONG_NGUON,
            'production_source_mode',
            'note',
            'lines'
        ]);
        $che_do = dau_tien($b['production_source_mode'] ?? null, 'REPORT');
        loi(
            !in_array($che_do, ['PLAN', 'REPORT'], true) ||
                ($che_do === 'PLAN' && ($b['purpose'] ?? null) !== 'PRODUCTION_ISSUE'),
            'VALIDATION_ERROR',
            'Nguồn sản xuất không hợp lệ.'
        );
        $dn = NguonYeuCauKhoModel::dinh_nghia($b['purpose'] ?? null, $che_do);
        loi(!$dn, 'VALIDATION_ERROR', 'Phương thức yêu cầu không hợp lệ.');
        loi(
            !la_ma($b['workshop_id'] ?? null) ||
                !in_array(chuoi_js($b['workshop_id']), $u['workshop_ids'], true) ||
                !la_ma($b['warehouse_id'] ?? null),
            'FORBIDDEN',
            'Xưởng hoặc kho không hợp lệ.',
            403
        );
        kiem_ngay($b['requested_date'] ?? null, 'requested_date', true);
        $thuc_hien = NguonYeuCauKhoModel::ngay_gio_thuc_hien($b);
        if (array_key_exists('note', $b)) {
            kiem_chu($b['note'], 'note', 5000, false);
        }
        foreach (self::TRUONG_NGUON as $k) {
            loi(
                $k !== $dn['field'] && array_key_exists($k, $b),
                'VALIDATION_ERROR',
                'Chỉ chọn một nguồn yêu cầu.'
            );
        }
        $ma_nguon = $b[$dn['field']] ?? null;

        $ma = self::giao_dich(function () use ($u, $b, $che_do, $dn, $thuc_hien, $ma_nguon) {
            self::kho_hoat_dong($b['warehouse_id']);
            $de_nghi_mua = $b['purpose'] === 'MATERIAL_PURCHASE';
            $quan_ly = $de_nghi_mua ? null : self::quan_ly($b['manager_id'] ?? null);
            loi(!$de_nghi_mua && !$quan_ly, 'VALIDATION_ERROR', 'Cần chỉ định quản lý kho.');
            $thong_tin = NguonYeuCauKhoModel::nap($b['purpose'], $ma_nguon, $b['workshop_id'], $che_do);
            $dong = self::kiem_dong(
                $b['purpose'],
                $b['lines'] ?? null,
                $thong_tin['limits'],
                $ma_nguon,
                null,
                $thong_tin
            );
            $code = MaChungTuModel::ma_theo_bo_dem(
                'PhieuYeuCauNhapXuat',
                NguonYeuCauKhoModel::TIEN_TO[$b['purpose']] ?? 'YC-KHO',
                MaChungTuModel::ten_xuong($b['workshop_id'])
            );
            $lien_ket = [
                'purchase_order_id' => null,
                'business_plan_id' => null,
                'production_plan_id' => null,
                'production_report_id' => null
            ];
            $lien_ket[$dn['field']] = $ma_nguon;
            if (in_array($b['purpose'], ['PRODUCTION_ISSUE', 'PRODUCTION_RECEIPT'], true)) {
                $lien_ket['production_plan_id'] = $thong_tin['source']['production_plan_id'];
            }
            $ma = self::ghi(
                'INSERT INTO PhieuYeuCauNhapXuat (Ma,Kieu,PhuongThuc,MaDonMuaHang,MaKeHoachKinhDoanh,' .
                    'MaKeHoachSanXuat,MaBaoCaoSanXuat,MaXuong,MaKho,MaNguoiTao,MaNguoiPhuTrach,NgayYeuCau,' .
                    'TrangThai,GhiChu,PhienBan,LoaiNguonSanXuat)' .
                    " VALUES (?,?,?,?,?,?,?,?,?,?,?,?,'PENDING',?,1,?)",
                [
                    $code,
                    $dn['type'],
                    $b['purpose'],
                    $lien_ket['purchase_order_id'],
                    $lien_ket['business_plan_id'],
                    $lien_ket['production_plan_id'],
                    $lien_ket['production_report_id'],
                    $b['workshop_id'],
                    $b['warehouse_id'],
                    $u['id'],
                    $quan_ly,
                    $b['requested_date'],
                    dau_tien($b['note'] ?? null, null),
                    $che_do
                ]
            );
            self::ghi('UPDATE PhieuYeuCauNhapXuat SET ThoiDiemThucHien=? WHERE MaBanGhi=?', [
                NguonYeuCauKhoModel::cot_ngay_gio($thuc_hien),
                $ma
            ]);
            self::them_dong($ma, $dong);
            if ($quan_ly) {
                self::bao(
                    $quan_ly,
                    'Yêu cầu ' . $code . ' cần phân công',
                    'Chủ xưởng đề nghị ' .
                        ($dn['type'] === 'IN' ? 'nhập' : 'xuất') .
                        ' kho; xem lô hàng và ngày giờ thực hiện.',
                    $ma,
                    'stock-request-' . $ma . '-created'
                );
            }
            self::nhat_ky($u, $ma, 'CREATE', null, ['code' => $code, 'purpose' => $b['purpose']]);
            return $ma;
        });
        return self::chi_tiet($u, $ma);
    }

    /**
     * Nhập thành phẩm từng phần do chủ xưởng tự nhập (partial-receipt.js): tạo lô thành phẩm (chờ QC) ngay khi lập.
     * receipt_key chống tạo trùng khi bấm gửi nhiều lần (cùng khóa, cùng nội dung → trả yêu cầu cũ).
     */
    private static function tao_dot_nhap(array $u, array $b): array
    {
        chi_cac_truong($b, [
            'purpose',
            'production_source_mode',
            'production_plan_id',
            'workshop_id',
            'warehouse_id',
            'manager_id',
            'requested_date',
            'note',
            'lines',
            'receipt_key'
        ]);
        foreach (['production_plan_id', 'workshop_id', 'warehouse_id', 'manager_id'] as $k) {
            loi(
                !preg_match('/^[1-9]\d*$/', co_gia_tri($b[$k] ?? null) ? chuoi_js($b[$k]) : ''),
                'VALIDATION_ERROR',
                'Chọn kế hoạch, xưởng, kho và quản lý hợp lệ.'
            );
        }
        loi(
            !preg_match(
                '/^[a-zA-Z0-9-]{16,80}$/',
                co_gia_tri($b['receipt_key'] ?? null) ? chuoi_js($b['receipt_key']) : ''
            ),
            'VALIDATION_ERROR',
            'Thiếu khóa chống trùng cho đợt nhập.'
        );
        loi(
            !in_array(chuoi_js($b['workshop_id']), $u['workshop_ids'], true),
            'FORBIDDEN',
            'Xưởng ngoài phạm vi.',
            403
        );
        kiem_ngay($b['requested_date'] ?? null, 'requested_date', true);
        if (array_key_exists('note', $b)) {
            kiem_chu($b['note'], 'note', 5000, false);
        }
        loi(
            !is_array($b['lines'] ?? null) ||
                !array_is_list($b['lines']) ||
                !$b['lines'] ||
                count($b['lines']) > 100,
            'VALIDATION_ERROR',
            'Cần 1 đến 100 dòng thành phẩm.'
        );
        $da_co = [];
        foreach ($b['lines'] as $l) {
            chi_cac_truong($l, ['item_id', 'quantity', 'manufactured_date', 'expiry_date', 'note']);
            so_luong($l['quantity'] ?? null);
            kiem_ngay($l['manufactured_date'] ?? null, 'manufactured_date', true);
            loi(
                $l['manufactured_date'] > hom_nay(),
                'VALIDATION_ERROR',
                'Ngày sản xuất không được ở tương lai.'
            );
            if (co_gia_tri($l['expiry_date'] ?? null)) {
                kiem_ngay($l['expiry_date'], 'expiry_date', true);
            }
            loi(
                co_gia_tri($l['expiry_date'] ?? null) && $l['expiry_date'] < $l['manufactured_date'],
                'VALIDATION_ERROR',
                'Hạn sử dụng trước ngày sản xuất.'
            );
            loi(
                in_array(chuoi_js($l['item_id'] ?? null), $da_co, true),
                'VALIDATION_ERROR',
                'Mặt hàng bị trùng.'
            );
            $da_co[] = chuoi_js($l['item_id'] ?? null);
            if (array_key_exists('note', $l)) {
                kiem_chu($l['note'], 'note', 5000, false);
            }
        }
        $ma = self::giao_dich(function () use ($u, $b) {
            $bam = hash('sha256', ma_hoa_json($b));
            self::ghi(
                'INSERT INTO YeuCauChongLap(MaNguoiDung,ThaoTac,KhoaChongLap,MaBamYeuCau,MaPhanHoi,' .
                    'NoiDungPhanHoi,HetHanLuc)' .
                    " VALUES (?,'partial-production-receipt',?,?,0,'{}',DATE_ADD(UTC_TIMESTAMP(6)," .
                    'INTERVAL 10 YEAR))' .
                    ' ON DUPLICATE KEY UPDATE MaBanGhi=MaBanGhi',
                [$u['id'], $b['receipt_key'], $bam]
            );
            $ban_ghi = self::mot(
                'SELECT MaBanGhi AS ma,MaBamYeuCau AS bam,MaPhanHoi AS trang_thai,' .
                    'NoiDungPhanHoi AS noi_dung' .
                    ' FROM YeuCauChongLap' .
                    " WHERE MaNguoiDung=? AND ThaoTac='partial-production-receipt'" .
                    ' AND KhoaChongLap=? FOR UPDATE',
                [$u['id'], $b['receipt_key']]
            );
            loi(
                $ban_ghi['bam'] !== $bam,
                'IDEMPOTENCY_CONFLICT',
                'Khóa đợt nhập đã dùng cho nội dung khác.',
                409
            );
            if ((int) $ban_ghi['trang_thai'] === 201) {
                return json_decode($ban_ghi['noi_dung'], true)['id'];
            }
            $ma = self::ghi_dot_nhap($u, $b);
            self::ghi('UPDATE YeuCauChongLap SET MaPhanHoi=201,NoiDungPhanHoi=? WHERE MaBanGhi=?', [
                ma_hoa_json(['id' => (string) $ma]),
                $ban_ghi['ma']
            ]);
            return $ma;
        });
        return self::chi_tiet($u, $ma);
    }

    private static function ghi_dot_nhap(array $u, array $b): string
    {
        $kh = self::mot('SELECT * FROM KeHoachSanXuat WHERE MaBanGhi=? FOR UPDATE', [
            chuoi_js($b['production_plan_id'])
        ]);
        loi(
            !$kh || chuoi_js($kh['workshop_id']) !== chuoi_js($b['workshop_id']),
            'NOT_FOUND',
            'Không tìm thấy kế hoạch thuộc xưởng.',
            404
        );
        kiem_trang_thai($kh, ['APPROVED', 'IN_PROGRESS']);
        loi(
            (bool) self::tat_ca(
                'SELECT MaBanGhi' .
                    ' FROM BanBaoCaoSanXuat' .
                    " WHERE LoaiBaoCao='THANH_PHAM' AND MaKeHoachSanXuat=? FOR UPDATE",
                [(string) $kh['id']]
            ),
            'IN_USE',
            'Đã lập báo cáo tổng kết, không thêm đợt nhập.',
            409
        );
        loi(
            !self::mot('SELECT MaBanGhi FROM Kho WHERE MaBanGhi=? AND ConHoatDong=1', [
                chuoi_js($b['warehouse_id'])
            ]),
            'VALIDATION_ERROR',
            'Kho không hoạt động.'
        );
        $quan_ly = self::quan_ly($b['manager_id']);
        loi(!$quan_ly, 'VALIDATION_ERROR', 'Cần chọn quản lý kho.');
        $duoc_nhap = array_map(
            fn($r) => (string) $r['item_id'],
            self::tat_ca(
                'SELECT p.MaMatHang' .
                    ' FROM ChiTietKeHoachSanXuat p' .
                    ' JOIN MatHang i ON i.MaBanGhi=p.MaMatHang' .
                    " WHERE p.LoaiChiTiet='THANH_PHAM' AND p.MaKeHoachSanXuat=?" .
                    " AND i.Loai='FINISHED_PRODUCT' AND i.ConHoatDong=1",
                [(string) $kh['id']]
            )
        );
        foreach ($b['lines'] as $l) {
            loi(
                !in_array(chuoi_js($l['item_id'] ?? null), $duoc_nhap, true),
                'VALIDATION_ERROR',
                'Thành phẩm không thuộc kế hoạch.'
            );
        }
        $code = MaChungTuModel::ma_theo_bo_dem(
            'PhieuYeuCauNhapXuat',
            'YC-NHAP-TP',
            MaChungTuModel::ten_xuong($b['workshop_id'])
        );
        $ma = self::ghi(
            'INSERT INTO PhieuYeuCauNhapXuat(Ma,Kieu,PhuongThuc,MaKeHoachSanXuat,MaXuong,MaKho,' .
                'MaNguoiTao,MaNguoiPhuTrach,NgayYeuCau,TrangThai,GhiChu,PhienBan,LoaiNguonSanXuat)' .
                " VALUES (?,'IN','PRODUCTION_RECEIPT',?,?,?,?,?,?,'PENDING',?,1,'MANUAL')",
            [
                $code,
                (string) $kh['id'],
                $b['workshop_id'],
                $b['warehouse_id'],
                $u['id'],
                $quan_ly,
                $b['requested_date'],
                dau_tien($b['note'] ?? null, null)
            ]
        );
        $dau_lo = MaChungTuModel::dau_lo_thanh_pham($kh['id']);
        foreach ($b['lines'] as $l) {
            $sl = thap_phan(so_luong($l['quantity']));
            self::ghi(
                'INSERT INTO ChiTietPhieuYeuCauNhapXuat(MaYeuCauKho,MaMatHang,SoLuong,GhiChu)' .
                    ' VALUES (?,?,?,?)',
                [$ma, $l['item_id'], $sl, dau_tien($l['note'] ?? null, null)]
            );
            LoHangModel::them_chi_tiet_lo([
                'Ma' => MaChungTuModel::ma_lo_thanh_pham($kh['id'], $l['item_id']),
                'MaLoHang' => $dau_lo,
                'MaMatHang' => $l['item_id'],
                'MaKeHoachSanXuat' => (string) $kh['id'],
                'MaYeuCauNhapThanhPham' => $ma,
                'NgaySanXuat' => $l['manufactured_date'],
                'HanSuDung' => dau_tien($l['expiry_date'] ?? null, null),
                'SoLuongNhan' => $sl,
                'TrangThaiKiemTra' => 'PENDING',
                'PhienBan' => 1
            ]);
        }
        self::nhat_ky($u, $ma, 'PARTIAL_RECEIPT', null, [
            'production_plan_id' => (string) $kh['id'],
            'lot_header_id' => (string) $dau_lo
        ]);
        return $ma;
    }

    // ------------------------------------------------------------------ UC-24.1 sửa

    public static function sua(array $u, $ma, $b): array
    {
        kiem_vai_tro($u, ['WORKSHOP_OWNER']);
        chi_cac_truong($b, [
            'version',
            'requested_date',
            'requested_at',
            'warehouse_id',
            'manager_id',
            'note',
            'lines'
        ]);
        loi(!is_int($b['version'] ?? null), 'VALIDATION_ERROR', 'Thiếu phiên bản yêu cầu.');
        loi(
            !array_intersect(
                ['requested_date', 'requested_at', 'warehouse_id', 'manager_id', 'note', 'lines'],
                array_keys($b)
            ),
            'VALIDATION_ERROR',
            'Không có nội dung cần sửa.'
        );
        if (array_key_exists('requested_date', $b)) {
            kiem_ngay($b['requested_date'], 'requested_date', true);
        }
        if (array_key_exists('note', $b)) {
            kiem_chu($b['note'], 'note', 5000, false);
        }
        self::giao_dich(function () use ($u, $ma, $b) {
            $goc = self::mot('SELECT * FROM PhieuYeuCauNhapXuat WHERE MaBanGhi=?', [chuoi_js($ma)]);
            loi(
                !$goc || !in_array(chuoi_js($goc['workshop_id']), $u['workshop_ids'], true),
                'NOT_FOUND',
                'Không tìm thấy yêu cầu.',
                404
            );
            $dn = NguonYeuCauKhoModel::dinh_nghia($goc['purpose'], $goc['production_source_mode']);
            $doi_gio = array_key_exists('requested_date', $b) || array_key_exists('requested_at', $b);
            $thuc_hien = $doi_gio ? NguonYeuCauKhoModel::ngay_gio_thuc_hien($b, $goc) : null;
            loi(
                $goc['production_source_mode'] === 'MANUAL',
                'IMMUTABLE_RECEIPT',
                'Đợt nhập đã ghi lô; hủy đợt chưa dùng rồi tạo lại thay vì sửa số lượng.',
                409
            );
            $thong_tin = NguonYeuCauKhoModel::nap(
                $goc['purpose'],
                $goc[$dn['field']],
                $goc['workshop_id'],
                $goc['production_source_mode']
            );
            $r = self::doc($u, $ma, true);
            kiem_phien_ban($r, $b['version']);
            kiem_trang_thai($r, ['PENDING']);
            self::chua_lap_ke_hoach_mua($r);
            self::chua_phan_cong($ma);
            if (array_key_exists('lines', $b)) {
                $dong = self::kiem_dong(
                    $r['purpose'],
                    $b['lines'],
                    $thong_tin['limits'],
                    $r[$dn['field']],
                    $ma,
                    $thong_tin
                );
                self::ghi('DELETE FROM ChiTietPhieuYeuCauNhapXuat WHERE MaYeuCauKho=?', [chuoi_js($ma)]);
                self::them_dong(chuoi_js($ma), $dong);
            }
            if (array_key_exists('warehouse_id', $b)) {
                loi(!la_ma($b['warehouse_id']), 'VALIDATION_ERROR', 'Kho không hợp lệ.');
                self::kho_hoat_dong($b['warehouse_id']);
            }
            $quan_ly = array_key_exists('manager_id', $b)
                ? self::quan_ly($b['manager_id'])
                : $r['manager_id'];
            self::ghi(
                'UPDATE PhieuYeuCauNhapXuat' .
                    ' SET NgayYeuCau=?,MaKho=?,MaNguoiPhuTrach=?,GhiChu=?,PhienBan=PhienBan+1' .
                    ' WHERE MaBanGhi=?',
                [
                    dau_tien($b['requested_date'] ?? null, phan_ngay($r['requested_date'])),
                    dau_tien($b['warehouse_id'] ?? null, $r['warehouse_id']),
                    $quan_ly,
                    array_key_exists('note', $b) ? dau_tien($b['note'], null) : $r['note'],
                    chuoi_js($ma)
                ]
            );
            if ($thuc_hien !== null) {
                self::ghi('UPDATE PhieuYeuCauNhapXuat SET ThoiDiemThucHien=? WHERE MaBanGhi=?', [
                    NguonYeuCauKhoModel::cot_ngay_gio($thuc_hien),
                    chuoi_js($ma)
                ]);
            }
            self::nhat_ky($u, $ma, 'UPDATE', ['version' => $r['version']], $b);
        });
        return self::chi_tiet($u, $ma);
    }

    // ------------------------------------------------------------------ UC-24.2 hủy

    /**
     * Chủ xưởng hủy khi yêu cầu còn chờ và kho chưa phân công; quản lý kho phụ trách hủy khi chưa ghi phiếu
     * và chưa tới giờ thực hiện (các công việc kho đi kèm bị hủy theo). Báo cho những người liên quan.
     */
    public static function huy(array $u, $ma, $b): array
    {
        $boi_quan_ly = co_vai_tro($u, 'WAREHOUSE_MANAGER');
        if (!$boi_quan_ly) {
            kiem_vai_tro($u, ['WORKSHOP_OWNER']);
        }
        chi_cac_truong($b, ['version']);
        loi(!is_int($b['version'] ?? null), 'VALIDATION_ERROR', 'Thiếu phiên bản yêu cầu.');
        self::giao_dich(function () use ($u, $ma, $b, $boi_quan_ly) {
            $r = self::doc($u, $ma, true);
            kiem_phien_ban($r, $b['version']);
            if ($boi_quan_ly) {
                $chan = self::ly_do_khong_huy($u, $r);
                if ($chan) {
                    throw new LoiNghiepVu(409, $chan[0], $chan[1]);
                }
            } else {
                kiem_trang_thai($r, ['PENDING']);
                self::chua_phan_cong($ma);
            }
            self::chua_lap_ke_hoach_mua($r);
            if ($r['production_source_mode'] === 'MANUAL') {
                loi(
                    (bool) self::mot(
                        'SELECT o.MaBanGhi' .
                            ' FROM ChiTietLoBaoCaoSanXuat o' .
                            ' JOIN ChiTietLo l ON l.MaBanGhi=o.MaChiTietLo' .
                            ' WHERE l.MaYeuCauNhapThanhPham=?' .
                            ' LIMIT 1',
                        [(string) $r['id']]
                    ),
                    'IN_USE',
                    'Đợt nhập đã được dùng trong báo cáo tổng kết.',
                    409
                );
                loi(
                    (bool) self::tat_ca(
                        'SELECT q.MaBanGhi' .
                            ' FROM ChiTietKetQuaKiemTraQCAC q' .
                            ' JOIN ChiTietLo l ON l.MaBanGhi=q.MaChiTietLo' .
                            ' WHERE l.MaYeuCauNhapThanhPham=?' .
                            ' UNION ALL' .
                            ' SELECT q.MaChiTietLo' .
                            ' FROM LoLichKiemTra q' .
                            ' JOIN ChiTietLo l ON l.MaBanGhi=q.MaChiTietLo' .
                            ' JOIN DotKiemKe s ON s.MaBanGhi=q.MaLichKiemTra' .
                            " WHERE l.MaYeuCauNhapThanhPham=? AND s.TrangThai IN ('PLANNED','IN_PROGRESS')",
                        [(string) $r['id'], (string) $r['id']]
                    ),
                    'IN_USE',
                    'Đợt nhập đã được lên lịch hoặc ghi kết quả QC, không hủy dữ liệu nguồn.',
                    409
                );
            }
            $viec_huy = array_map(
                fn($t) => [
                    'id' => (string) $t['id'],
                    'code' => $t['code'],
                    'user_id' => chuoi_js($t['user_id'])
                ],
                self::tat_ca(
                    'SELECT DISTINCT t.MaBanGhi,t.Ma,a.MaNguoiDung' .
                        ' FROM CongViec t' .
                        ' JOIN PhanCongKho a ON a.MaCongViec=t.MaBanGhi' .
                        " WHERE t.MaYeuCauKho=? AND t.TrangThai IN ('PLANNED','IN_PROGRESS') FOR UPDATE",
                    [chuoi_js($ma)]
                )
            );
            if ($viec_huy) {
                self::ghi(
                    'UPDATE CongViec' .
                        " SET TrangThai='CANCELLED',PhienBan=PhienBan+1" .
                        " WHERE MaYeuCauKho=? AND TrangThai IN ('PLANNED','IN_PROGRESS')",
                    [chuoi_js($ma)]
                );
            }
            self::ghi(
                'UPDATE PhieuYeuCauNhapXuat' .
                    " SET TrangThai='CANCELLED',PhienBan=PhienBan+1" .
                    ' WHERE MaBanGhi=?',
                [chuoi_js($ma)]
            );
            self::nhat_ky(
                $u,
                $ma,
                'CANCEL',
                ['status' => $r['status']],
                [
                    'status' => 'CANCELLED',
                    'by' => $boi_quan_ly ? 'WAREHOUSE_MANAGER' : 'WORKSHOP_OWNER',
                    'cancelled_task_ids' => array_column($viec_huy, 'id')
                ]
            );
            // UC-24.2 bước 4: báo quản lý kho phụ trách, chủ xưởng của xưởng, nhân viên có việc bị hủy (trừ người hủy).
            $nguoi_nhan = [];
            if (co_gia_tri($r['manager_id'])) {
                $nguoi_nhan[] = (string) $r['manager_id'];
            }
            foreach (
                self::tat_ca(
                    'SELECT DISTINCT wu.MaNguoiDung' .
                        ' FROM NguoiDungXuong wu' .
                        ' JOIN NguoiDungVaiTro ur ON ur.MaNguoiDung=wu.MaNguoiDung' .
                        ' JOIN VaiTro r ON r.MaBanGhi=ur.MaVaiTro' .
                        " WHERE wu.MaXuong=? AND r.Ma='WORKSHOP_OWNER'",
                    [(string) $r['workshop_id']]
                )
                as $o
            ) {
                $nguoi_nhan[] = (string) $o['user_id'];
            }
            foreach ($viec_huy as $t) {
                $nguoi_nhan[] = $t['user_id'];
            }
            $nguoi_nhan = array_values(
                array_filter(array_unique($nguoi_nhan), fn($n) => $n !== (string) $u['id'])
            );
            $ma_viec = implode(', ', array_values(array_unique(array_column($viec_huy, 'code'))));
            $noi_dung =
                dau_tien($u['full_name'] ?? null, 'Người phụ trách') .
                ' đã hủy yêu cầu' .
                ($viec_huy ? '; các công việc kho ' . $ma_viec . ' cũng bị hủy.' : '.');
            foreach ($nguoi_nhan as $n) {
                self::bao(
                    $n,
                    'Yêu cầu ' . $r['code'] . ' đã bị hủy',
                    $noi_dung,
                    $r['id'],
                    'stock-request-' . $r['id'] . '-cancelled-' . $n
                );
            }
        });
        return self::chi_tiet($u, $ma);
    }
}
