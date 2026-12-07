<?php
class DuLieuTestController extends ControllerCoSo
{
    public static function dat_lai(): void
    {
        loi(!cau_hinh('xoa_du_lieu_test'), 'NOT_FOUND', 'Chức năng test đã tắt.', 404);
        // Chỉ quản trị hệ thống (ADMIN) được xóa dữ liệu test; vai trò khác gọi API thẳng cũng bị chặn.
        kiem_vai_tro(self::$nguoi_dung, ['ADMIN']);
        chi_cac_truong(self::$du_lieu, ['confirmation']);
        loi(
            (self::$du_lieu['confirmation'] ?? null) !== 'XOA DU LIEU TEST',
            'VALIDATION_ERROR',
            'Nhập đúng XOA DU LIEU TEST để xác nhận.'
        );
        $khoa = $_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? '';
        loi(!preg_match('/^[a-f0-9-]{36}$/', $khoa), 'VALIDATION_ERROR', 'Thiếu mã yêu cầu xóa dữ liệu.');
        $kq = DuLieuTestModel::dat_lai(self::$nguoi_dung, $khoa);
        Phien::huy();
        self::tra_ve($kq);
    }
}