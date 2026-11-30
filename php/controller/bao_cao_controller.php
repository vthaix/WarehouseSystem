<?php
// =============================================================================
// BÁO CÁO CỦA XƯỞNG: báo cáo sản xuất (production-reports) và báo cáo thành phẩm (finished-reports)
//   xem, lập, sửa nháp, gửi; ảnh đính kèm báo cáo sản xuất.
// =============================================================================

class BaoCaoController extends ControllerCoSo
{
    private const MODEL = [
        'production-reports' => 'BaoCaoSanXuatModel',
        'finished-reports' => 'BaoCaoThanhPhamModel'
    ];

    public static function danh_sach(string $loai): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('read')[$loai]);
        $kq = self::MODEL[$loai]::danh_sach(self::$nguoi_dung, self::$tham_so);
        self::tra_ve($kq['data'], 200, $kq['meta']);
    }

    public static function chi_tiet(string $loai, string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('read')[$loai]);
        self::tra_ve(self::MODEL[$loai]::chi_tiet(self::$nguoi_dung, $ma));
    }

    public static function tao(string $loai): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('create')[$loai]);
        $bc = self::MODEL[$loai]::tao(self::$nguoi_dung, self::$du_lieu);
        header('Location: /api/v1/' . $loai . '/' . $bc['id']);
        self::tra_ve($bc, 201);
    }

    public static function sua(string $loai, string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, quyen('editable')[$loai]);
        self::tra_ve(self::MODEL[$loai]::sua(self::$nguoi_dung, $ma, self::$du_lieu));
    }

    public static function gui(string $loai, string $ma): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['WORKSHOP_OWNER']);
        self::tra_ve(self::MODEL[$loai]::gui(self::$nguoi_dung, $ma, self::$du_lieu));
    }

    /** Chủ xưởng tải ảnh để chèn vào ghi chú báo cáo sản xuất. */
    public static function tai_anh(): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['WORKSHOP_OWNER']);
        self::tra_ve(AnhBaoCaoModel::luu(self::$nguoi_dung, self::$du_lieu), 201);
    }

    /** Xem ảnh của một báo cáo sản xuất (phải xem được báo cáo đó, ảnh phải nằm trong ghi chú). */
    public static function xem_anh(string $ma, string $ten): void
    {
        loi(!AnhDanhMucModel::ten_hop_le($ten), 'NOT_FOUND', 'Không tìm thấy ảnh.', 404);
        $bc = BaoCaoSanXuatModel::chi_tiet(self::$nguoi_dung, $ma);
        loi(
            !in_array($ten, AnhBaoCaoModel::lien_ket($bc['note']), true),
            'NOT_FOUND',
            'Ảnh không thuộc báo cáo.',
            404
        );
        $tep = AnhBaoCaoModel::thu_muc() . '/' . $ten;
        loi(!is_file($tep), 'NOT_FOUND', 'Không tìm thấy ảnh.', 404);
        Phien::luu();
        header('Cache-Control: private, no-store');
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
