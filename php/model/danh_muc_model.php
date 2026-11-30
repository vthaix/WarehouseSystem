<?php

class DanhMucModel extends ModelCoSo
{
    public static function them(array $u, $b): string
    {
        $danh_muc = DuLieuDanhMucModel::doc_du_lieu('categories', $b, 'create');
        $danh_muc['is_active'] ??= 1;
        return DuLieuDanhMucModel::giao_dich_danh_muc(function () use ($u, $danh_muc) {
            DuLieuDanhMucModel::kiem_ten_chua_dung('categories', $danh_muc['name']);
            if (empty($danh_muc['code'])) {
                $danh_muc['code'] = DuLieuDanhMucModel::ma_tiep_theo('categories', 'DM');
            }
            $ma = DuLieuDanhMucModel::them_dong('categories', $danh_muc);
            DuLieuDanhMucModel::nhat_ky($u, 'categories', $ma, 'CREATE', null, $danh_muc);
            return $ma;
        });
    }

    public static function sua(array $u, $ma, $b): void
    {
        $thay_doi = DuLieuDanhMucModel::doc_du_lieu('categories', $b, 'edit');
        DuLieuDanhMucModel::giao_dich_danh_muc(function () use ($u, $ma, $b, $thay_doi) {
            $hien_tai = DuLieuDanhMucModel::khoa_dong('categories', $ma);
            kiem_phien_ban($hien_tai, $b['version'] ?? null);
            self::kiem_doi_nhom($ma, $thay_doi['LoaiDanhMuc'] ?? null);
            DuLieuDanhMucModel::kiem_ten_chua_dung('categories', $thay_doi['name'] ?? null, $ma);
            DuLieuDanhMucModel::sua_dong('categories', $ma, $thay_doi);
            DuLieuDanhMucModel::nhat_ky($u, 'categories', $ma, 'UPDATE', $hien_tai, $thay_doi);
        });
    }

    public static function xoa(array $u, $ma, array $b): void
    {
        DuLieuDanhMucModel::giao_dich_danh_muc(function () use ($u, $ma, $b) {
            $hien_tai = DuLieuDanhMucModel::khoa_dong('categories', $ma);
            kiem_phien_ban($hien_tai, $b['version'] ?? null);
            self::kiem_chua_dung($ma);
            DuLieuDanhMucModel::xoa_dong('categories', $ma);
            DuLieuDanhMucModel::nhat_ky($u, 'categories', $ma, 'DELETE', $hien_tai, null);
        });
    }

    private static function kiem_doi_nhom($ma, ?string $nhom_moi): void
    {
        if (!$nhom_moi) {
            return;
        }
        $khac = (int) self::mot('SELECT COUNT(*) AS total FROM MatHang WHERE MaLoaiHang=? AND Loai<>?', [
            (string) $ma,
            $nhom_moi
        ])['total'];
        loi($khac > 0, 'IN_USE', 'Không đổi được nhóm: danh mục đang chứa mặt hàng thuộc nhóm khác.', 409);
    }

    private static function kiem_chua_dung($ma): void
    {
        $mat_hang = (int) self::mot('SELECT COUNT(*) AS total FROM MatHang WHERE MaLoaiHang=?', [
            (string) $ma
        ])['total'];
        $khu = (int) self::mot('SELECT COUNT(*) AS total FROM ViTriKho WHERE MaLoaiHangPhuTrach=?', [
            (string) $ma
        ])['total'];
        loi(
            $mat_hang > 0,
            'IN_USE',
            'Không thể xóa vì danh mục đang được sử dụng (' . $mat_hang . ' mặt hàng).',
            409
        );
        loi($khu > 0, 'IN_USE', 'Không thể xóa vì danh mục đang được gắn cho khu trong kho.', 409);
    }
}
