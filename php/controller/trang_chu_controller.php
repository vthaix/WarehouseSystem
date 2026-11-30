<?php
// =============================================================================
// TRANG TỔNG QUAN VÀ TRANG DANH SÁCH CỦA TỪNG CHỨC NĂNG
//   Giống src/shared/FoundationWebRoutes.js + FoundationPageController.js.
//   Mỗi chức năng có một đường dẫn trong menu (cột 6 của config/dieu_huong.php).
//   Chức năng nào đã viết bằng PHP thì có trong DANH_SACH; chưa viết thì hiện trang "đang hoàn thiện".
// =============================================================================

class TrangChuController extends ControllerCoSo
{
    /** Đường dẫn cũ vẫn mở được, trỏ về chức năng tương ứng. */
    private const TEN_KHAC = [
        '/products' => 'items',
        '/orders/intake' => 'customer-orders',
        '/approvals/orders' => 'production-plans',
        '/approvals/plans' => 'business-plans',
        '/catalog/search' => 'items',
        '/warehouse/receive' => 'stock-requests',
        '/warehouse/issue' => 'stock-requests',
        '/stocktake-differences' => 'exception-proposals',
        '/inventory' => 'reports/inventory',
        '/stock-in' => 'stock-documents',
        '/stock-out' => 'stock-documents'
    ];

    /** Chức năng đã có danh sách bằng PHP: tên → hàm lấy dữ liệu (người dùng, tham số lọc) → [data, meta]. */
    private static function nguon_danh_sach(string $chuc_nang): ?callable
    {
        $nguon = [
            'notifications' => fn($u, $q) => ThongBaoModel::danh_sach($u, $q),
            'customer-orders' => fn($u, $q) => DonHangModel::danh_sach($u, $q),
            'material-prices' => fn($u, $q) => DonGiaNvlModel::danh_sach($u, $q),
            'production-plans' => fn($u, $q) => KeHoachSanXuatModel::danh_sach($u, $q),
            'business-plans' => fn($u, $q) => KeHoachMuaBanModel::danh_sach($u, $q),
            'purchase-orders' => fn($u, $q) => DonMuaHangModel::danh_sach($u, $q),
            'production-reports' => fn($u, $q) => BaoCaoSanXuatModel::danh_sach($u, $q),
            'finished-reports' => fn($u, $q) => BaoCaoThanhPhamModel::danh_sach($u, $q),
            'stock-requests' => fn($u, $q) => YeuCauKhoModel::danh_sach($u, $q),
            'warehouse-inbound' => fn($u, $q) => KhoController::nhap_xuat_theo_loai(
                $u,
                'warehouse-inbound',
                $q
            ),
            'warehouse-outbound' => fn($u, $q) => KhoController::nhap_xuat_theo_loai(
                $u,
                'warehouse-outbound',
                $q
            ),
            'stock-documents' => fn($u, $q) => PhieuKhoModel::danh_sach($u, $q),
            'warehouse-records' => fn($u, $q) => HoSoKhoModel::danh_sach($u, $q),
            'qc-inspections' => fn($u, $q) => KiemTraQcModel::danh_sach($u, $q),
            'inspection-counts' => fn($u, $q) => CongViecModel::viec_kiem_dem($u, $q),
            'tasks' => fn($u, $q) => CongViecModel::danh_sach($u, $q),
            'stocktakes' => fn($u, $q) => DotKiemKeModel::danh_sach($u, $q),
            'stocktake-minutes' => fn($u, $q) => BienBanDotKiemModel::danh_sach($u, $q),
            'exception-proposals' => fn($u, $q) => XuLyNgoaiLeModel::danh_sach($u, $q),
            'customer-returns' => fn($u, $q) => TraHangKhachModel::danh_sach($u, $q),
            'accounts' => fn($u, $q) => TaiKhoanModel::danh_sach($u, $q)
        ];
        if (str_starts_with($chuc_nang, 'reports/') && BaoCaoKhoModel::vai_tro(substr($chuc_nang, 8))) {
            return fn($u, $q) => BaoCaoKhoModel::lay_bao_cao($u, substr($chuc_nang, 8), $q);
        }
        // Danh mục, mặt hàng, kho, vị trí, nhà cung cấp, lô: danh mục mặc định lọc nhóm Thành phẩm.
        if (DuLieuDanhMucModel::ho_tro($chuc_nang) && $chuc_nang !== 'units') {
            return fn($u, $q) => DuLieuDanhMucController::danh_sach_theo_quyen(
                $u,
                $chuc_nang,
                $chuc_nang === 'categories' && empty($q['kind'])
                    ? array_merge($q, ['kind' => 'FINISHED_PRODUCT'])
                    : $q
            );
        }
        return $nguon[$chuc_nang] ?? null;
    }

    public static function goc(): void
    {
        self::chuyen_trang(self::$nguoi_dung ? '/dashboard' : '/login');
    }

    public static function tong_quan(): void
    {
        self::hien_chuc_nang('dashboard');
    }

    public static function la_trang_chuc_nang(string $duong_dan): bool
    {
        return isset(self::TEN_KHAC[$duong_dan]) ||
            in_array($duong_dan, array_column(dieu_huong('modules'), 5), true);
    }

    /** /customer/orders?module=customer-orders … */
    public static function trang_chuc_nang(string $duong_dan): void
    {
        $cung_duong_dan = array_values(array_filter(dieu_huong('modules'), fn($m) => $m[5] === $duong_dan));
        $chuc_nang =
            self::$tham_so['module'] ?? '' ?: self::TEN_KHAC[$duong_dan] ?? ($cung_duong_dan[0][0] ?? null);
        $hop_le = false;
        foreach (dieu_huong('modules') as $m) {
            if (
                $m[0] === $chuc_nang &&
                ($m[5] === $duong_dan || (self::TEN_KHAC[$duong_dan] ?? null) === $m[0])
            ) {
                $hop_le = true;
            }
        }
        loi(!$hop_le, 'NOT_FOUND', 'Không tìm thấy chức năng.', 404);
        self::hien_chuc_nang($chuc_nang);
    }

    /** Trang chi tiết /records/{chức năng}/{mã}. */
    public static function chi_tiet(string $chuc_nang, string $ma): void
    {
        $ngu_canh = self::ngu_canh($chuc_nang);
        loi(!$ngu_canh['supported'], 'NOT_IMPLEMENTED', 'Chức năng này chưa được triển khai với MySQL.', 501);
        $ban_ghi = match ($chuc_nang) {
            'notifications' => ThongBaoModel::lay(self::$nguoi_dung, $ma),
            'customer-orders' => DonHangModel::chi_tiet(self::$nguoi_dung, $ma),
            'material-prices' => DonGiaNvlModel::lay(self::$nguoi_dung, $ma),
            'production-plans' => KeHoachSanXuatModel::chi_tiet(self::$nguoi_dung, $ma),
            'business-plans' => KeHoachMuaBanModel::chi_tiet(self::$nguoi_dung, $ma),
            'purchase-orders' => DonMuaHangModel::chi_tiet(self::$nguoi_dung, $ma),
            'production-reports' => BaoCaoSanXuatModel::chi_tiet(self::$nguoi_dung, $ma),
            'finished-reports' => BaoCaoThanhPhamModel::chi_tiet(self::$nguoi_dung, $ma),
            'stock-requests' => YeuCauKhoModel::chi_tiet(self::$nguoi_dung, $ma),
            'warehouse-inbound', 'warehouse-outbound' => KhoController::lay_nhap_xuat(
                self::$nguoi_dung,
                $chuc_nang,
                $ma
            ),
            'stock-documents' => PhieuKhoModel::chi_tiet(self::$nguoi_dung, $ma),
            'warehouse-records' => HoSoKhoModel::chi_tiet(self::$nguoi_dung, $ma),
            'qc-inspections' => KiemTraQcModel::chi_tiet(self::$nguoi_dung, $ma),
            'stocktakes' => DotKiemKeModel::chi_tiet(self::$nguoi_dung, $ma),
            'stocktake-minutes' => DotKiemKeModel::bien_ban(self::$nguoi_dung, $ma),
            'tasks' => CongViecModel::chi_tiet(self::$nguoi_dung, $ma),
            'exception-proposals' => XuLyNgoaiLeModel::chi_tiet(self::$nguoi_dung, $ma),
            'customer-returns' => TraHangKhachModel::chi_tiet(self::$nguoi_dung, $ma),
            'accounts' => TaiKhoanModel::chi_tiet(self::$nguoi_dung, $ma),
            default => DuLieuDanhMucController::lay_theo_quyen(self::$nguoi_dung, $chuc_nang, $ma)
        };
        // Bản Node gán posted_at = undefined cho từng dòng phiếu kho: khi trả dữ liệu thì mất khóa này,
        // nhưng trang chi tiết vẫn in ô "Ngày ghi sổ: —" ở cuối mỗi dòng. Trang PHP thêm khóa rỗng để in giống vậy.
        if ($chuc_nang === 'stock-documents') {
            $ban_ghi['lines'] = array_map(
                fn($l) => array_key_exists('posted_at', $l) ? $l : $l + ['posted_at' => null],
                $ban_ghi['lines']
            );
        }
        self::hien_trang(
            'danh_sach/chi_tiet',
            array_merge($ngu_canh, [
                'record' => $ban_ghi,
                'boot' => ma_hoa_json([
                    'storage' => 'mysql',
                    'user' => $ngu_canh['user'],
                    'csrf' => $ngu_canh['csrf'],
                    'current' => $chuc_nang,
                    'form' => true
                ])
            ])
        );
    }

    private static function hien_chuc_nang(string $chuc_nang): void
    {
        $ngu_canh = self::ngu_canh($chuc_nang);
        $view =
            $chuc_nang === 'dashboard'
                ? 'trang_chu/tong_quan'
                : ($chuc_nang === 'warehouse-lookup'
                    ? 'kho/tra_cuu'
                    : ($ngu_canh['supported']
                        ? 'danh_sach/danh_sach'
                        : 'trang_chu/dang_hoan_thien'));
        self::hien_trang($view, $ngu_canh, $ngu_canh['supported'] ? 200 : 501);
    }

    /** Các biến cho view (giống context() của FoundationPageController). */
    public static function ngu_canh(string $chuc_nang): array
    {
        $u = self::$nguoi_dung;
        $tham_so = self::$tham_so;
        unset($tham_so['module']);
        $nguoi_dung = nguoi_dung_an_toan($u);
        $mo_duoc = chuc_nang_cua($u);
        $muc = current(array_filter($mo_duoc, fn($m) => $m[0] === $chuc_nang)) ?: null;
        loi(
            $chuc_nang !== 'dashboard' && !$muc,
            'FORBIDDEN',
            'Bạn không có quyền truy cập chức năng này.',
            403
        );

        $ket_qua = ['data' => [], 'meta' => ['page' => 1, 'total' => 0, 'total_pages' => 0]];
        $nguon = self::nguon_danh_sach($chuc_nang);
        if ($chuc_nang === 'dashboard') {
            $ket_qua = ThongBaoModel::danh_sach($u, ['per_page' => 5]);
        } elseif ($nguon) {
            $ket_qua = $nguon($u, $tham_so);
        }
        // Tra cứu kho (UC-22): trang vẽ sơ đồ kho từ dữ liệu warehouseMap, không có bảng danh sách.
        $so_do_kho = $chuc_nang === 'warehouse-lookup' ? TraCuuKhoModel::so_do($u, $tham_so) : null;
        $ho_tro = $chuc_nang === 'dashboard' || $nguon !== null || $chuc_nang === 'warehouse-lookup';
        // Hồ sơ nhập / xuất kho (UC-19/20) có bộ lọc kho và mặt hàng.
        $loc_phieu = $chuc_nang === 'stock-documents';
        $kho_loc =
            str_starts_with($chuc_nang, 'reports/') || $loc_phieu ? TraCuuKhoModel::kho_cho_bo_loc($u) : [];
        $hang_loc = $loc_phieu ? TraCuuKhoModel::mat_hang_cho_bo_loc() : [];
        $tong_quan = in_array($chuc_nang, ['dashboard', 'purchase-orders'], true)
            ? TongQuanModel::tong_quan($u, $mo_duoc)
            : null;

        $q = self::$tham_so;
        $query = [
            'kind' => $q['kind'] ?? '',
            'category_id' => $q['category_id'] ?? '',
            'q' => $q['q'] ?? '',
            'page' => $q['page'] ?? '' ?: 1,
            'status' => $q['status'] ?? '',
            'from' => $q['from'] ?? '',
            'to' => $q['to'] ?? '',
            'warehouse_id' => $q['warehouse_id'] ?? ''
        ];
        $csrf = Phien::ma_csrf();
        $tao_duoc =
            !in_array($chuc_nang, ['warehouse-records', 'stock-documents', 'tasks'], true) &&
            array_intersect(quyen('create')[$chuc_nang] ?? [], $u['roles']) &&
            $ho_tro;
        $trang = $q['page'] ?? 1;
        return [
            'workspace' => $tong_quan,
            'reportWarehouses' => $kho_loc,
            'reportItems' => $hang_loc,
            'user' => $nguoi_dung,
            'available' => $mo_duoc,
            'current' => $chuc_nang,
            'module' => $muc,
            'warehouseMap' => $so_do_kho,
            'columns' => dieu_huong('columns')[$chuc_nang] ?? [],
            'rows' => $ket_qua['data'],
            'meta' => $ket_qua['meta'],
            'query' => $query,
            'title' => $muc[1] ?? 'Tổng quan',
            'csrf' => $csrf,
            'canCreate' => (bool) $tao_duoc,
            'supported' => $ho_tro,
            'boot' => ma_hoa_json([
                'storage' => 'mysql',
                'user' => $nguoi_dung,
                'csrf' => $csrf,
                'current' => $chuc_nang,
                'rows' => $ket_qua['data'],
                'workspace' => $tong_quan,
                'warehouseMap' => $so_do_kho,
                'meta' => $ket_qua['meta'],
                'page' => is_numeric($trang) ? $trang + 0 : null,
                'form' => !$ho_tro
            ])
        ];
    }
}
