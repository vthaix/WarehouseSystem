<?php
// =============================================================================
// DANH MỤC VÀ DỮ LIỆU DANH MỤC (UC-06, UC-07): danh mục, mặt hàng, kho, vị trí lưu kho, nhà cung cấp.
//   $loai: categories | items | warehouses | warehouse-locations | suppliers | lots (lấy từ đường dẫn).
// =============================================================================

class DuLieuDanhMucController extends ControllerCoSo
{
    public static function danh_sach(string $loai): void
    {
        $kq = self::danh_sach_theo_quyen(self::$nguoi_dung, $loai, self::$tham_so);
        self::tra_ve($kq['data'], 200, $kq['meta']);
    }

    /** Danh sách (giống CatalogService.list): quản lý kho thấy nút sửa / xóa trên từng dòng. */
    public static function danh_sach_theo_quyen(array $u, string $loai, array $q): array
    {
        kiem_vai_tro($u, $loai === 'units' ? ['WAREHOUSE_MANAGER'] : quyen('read')[$loai] ?? null);
        $kq = DuLieuDanhMucModel::danh_sach($loai, $q);
        if (co_vai_tro($u, 'WAREHOUSE_MANAGER')) {
            foreach ($kq['data'] as &$dong) {
                $dong['actions'] = ['edit', 'delete'];
            }
        }
        return $kq;
    }

    public static function lay_theo_quyen(array $u, string $loai, $ma): array
    {
        kiem_vai_tro($u, quyen('read')[$loai] ?? null);
        $kq = DuLieuDanhMucModel::lay($loai, $ma);
        if (co_vai_tro($u, 'WAREHOUSE_MANAGER')) {
            $kq['actions'] = ['edit', 'delete'];
        }
        return $kq;
    }

    public static function chi_tiet(string $loai, string $ma): void
    {
        self::tra_ve(self::lay_theo_quyen(self::$nguoi_dung, $loai, $ma));
    }

    public static function them(string $loai): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('create')[$loai] ?? null);
        self::chi_quan_ly_kho();
        $ma = match ($loai) {
            'categories' => DanhMucModel::them(self::$nguoi_dung, self::$du_lieu),
            'items' => MatHangModel::them(self::$nguoi_dung, self::$du_lieu),
            default => DuLieuDanhMucModel::them(self::$nguoi_dung, $loai, self::$du_lieu)
        };
        $kq = DuLieuDanhMucModel::lay($loai, $ma);
        header('Location: /api/v1/' . $loai . '/' . $kq['id']);
        self::tra_ve($kq, 201);
    }

    public static function sua(string $loai, string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('editable')[$loai] ?? null);
        self::chi_quan_ly_kho();
        loi(!la_ma($ma), 'NOT_FOUND', 'Không tìm thấy dữ liệu.', 404);
        match ($loai) {
            'categories' => DanhMucModel::sua(self::$nguoi_dung, $ma, self::$du_lieu),
            'items' => MatHangModel::sua(self::$nguoi_dung, $ma, self::$du_lieu),
            default => DuLieuDanhMucModel::sua(self::$nguoi_dung, $loai, $ma, self::$du_lieu)
        };
        self::tra_ve(DuLieuDanhMucModel::lay($loai, $ma));
    }

    public static function xoa(string $loai, string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('editable')[$loai] ?? null);
        self::chi_quan_ly_kho();
        loi(!la_ma($ma), 'NOT_FOUND', 'Không tìm thấy dữ liệu.', 404);
        $b = self::$du_lieu;
        chi_cac_truong($b, DuLieuDanhMucModel::co_phien_ban($loai) ? ['version'] : []);
        match ($loai) {
            'categories' => DanhMucModel::xoa(self::$nguoi_dung, $ma, $b),
            'items' => MatHangModel::xoa(self::$nguoi_dung, $ma, $b),
            default => DuLieuDanhMucModel::xoa(self::$nguoi_dung, $loai, $ma)
        };
        self::tra_ve(['id' => $ma, 'deleted' => true]);
    }

    private static function chi_quan_ly_kho(): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['WAREHOUSE_MANAGER']);
    }

    /** Tải ảnh danh mục lên (quản lý kho). */
    public static function tai_anh(): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['WAREHOUSE_MANAGER']);
        self::tra_ve(AnhDanhMucModel::luu(self::$du_lieu), 201);
    }

    /** Xem ảnh danh mục đã tải lên (phải đăng nhập). */
    public static function xem_anh(string $ten): void
    {
        loi(!self::$nguoi_dung, 'UNAUTHENTICATED', 'Vui lòng đăng nhập.', 401);
        loi(
            !AnhDanhMucModel::ten_hop_le($ten) || !is_file(AnhDanhMucModel::thu_muc() . '/' . $ten),
            'NOT_FOUND',
            'Không tìm thấy ảnh.',
            404
        );
        $tep = AnhDanhMucModel::thu_muc() . '/' . $ten;
        Phien::luu();
        header('Cache-Control: private, max-age=3600');
        header(
            'Content-Type: ' .
                ['png' => 'image/png', 'jpg' => 'image/jpeg', 'webp' => 'image/webp'][
                    pathinfo($ten, PATHINFO_EXTENSION)
                ]
        );
        header('Content-Length: ' . filesize($tep));
        readfile($tep);
    }
}
