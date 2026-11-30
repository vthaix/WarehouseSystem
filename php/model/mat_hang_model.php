<?php

class MatHangModel extends ModelCoSo
{
    private const NOI_DA_DUNG = [
        ['ChiTietLo', 'lô hàng / tồn kho'],
        ['ChiTietPhieuYeuCauNhapXuat', 'yêu cầu nhập xuất'],
        ['ChiTietDonHang', 'đơn hàng'],
        ['ChiTietDonMuaHang', 'đơn mua hàng'],
        ['ChiTietKeHoachMuaBan', 'kế hoạch mua bán'],
        ['ChiTietKeHoachSanXuat', 'kế hoạch sản xuất'],
        ['ChiTietBaoCaoSanXuat', 'báo cáo sản xuất']
    ];

    public static function them(array $u, $b): string
    {
        $hang = DuLieuDanhMucModel::doc_du_lieu('items', $b, 'create');
        $hang['is_active'] ??= 1;
        $hang['is_sample'] ??= 0;
        $hang['is_published'] ??= 0;
        $hang['version'] = 1;
        self::kiem_hang_mau($hang['kind'], $hang);
        $rieng = self::tach_truong_rieng($hang);
        return DuLieuDanhMucModel::giao_dich_danh_muc(function () use ($u, $hang, $rieng) {
            self::kiem_danh_muc($hang['category_id'], $hang['kind']);
            self::kiem_don_vi($hang['unit_id']);
            DuLieuDanhMucModel::kiem_ten_chua_dung('items', $hang['name']);
            if (empty($hang['code'])) {
                $hang['code'] = DuLieuDanhMucModel::ma_tiep_theo(
                    'items',
                    $hang['kind'] === 'MATERIAL' ? 'NVL' : 'TP'
                );
            }
            $ma = DuLieuDanhMucModel::them_dong('items', $hang);
            self::ghi(
                $hang['kind'] === 'MATERIAL'
                    ? 'INSERT INTO NguyenVatLieu(MaMatHang) VALUES (?)'
                    : 'INSERT INTO ThanhPham(MaMatHang) VALUES (?)',
                [$ma]
            );
            self::luu_truong_rieng($ma, $hang['kind'], $rieng);
            DuLieuDanhMucModel::nhat_ky($u, 'items', $ma, 'CREATE', null, $hang);
            return $ma;
        });
    }

    public static function sua(array $u, $ma, $b): void
    {
        $thay_doi = DuLieuDanhMucModel::doc_du_lieu('items', $b, 'edit');
        $rieng = self::tach_truong_rieng($thay_doi);
        DuLieuDanhMucModel::giao_dich_danh_muc(function () use ($u, $ma, $b, $thay_doi, $rieng) {
            $hien_tai = DuLieuDanhMucModel::khoa_dong('items', $ma);
            kiem_phien_ban($hien_tai, $b['version'] ?? null);
            self::kiem_hang_mau($hien_tai['kind'], array_merge($hien_tai, $thay_doi));
            self::kiem_doi_danh_muc_don_vi($hien_tai, $thay_doi);
            self::kiem_danh_muc($thay_doi['category_id'] ?? null, $hien_tai['kind']);
            self::kiem_don_vi($thay_doi['unit_id'] ?? null);
            DuLieuDanhMucModel::kiem_ten_chua_dung('items', $thay_doi['name'] ?? null, $ma);
            DuLieuDanhMucModel::sua_dong('items', $ma, $thay_doi);
            self::luu_truong_rieng($ma, $hien_tai['kind'], $rieng);
            DuLieuDanhMucModel::nhat_ky(
                $u,
                'items',
                $ma,
                'UPDATE',
                $hien_tai,
                array_merge($thay_doi, $rieng)
            );
        });
    }

    public static function xoa(array $u, $ma, array $b): void
    {
        DuLieuDanhMucModel::giao_dich_danh_muc(function () use ($u, $ma, $b) {
            $hien_tai = DuLieuDanhMucModel::khoa_dong('items', $ma);
            kiem_phien_ban($hien_tai, $b['version'] ?? null);
            $da_dung = self::noi_da_dung($ma);
            loi(
                (bool) $da_dung,
                'IN_USE',
                'Không thể xóa mặt hàng vì đã phát sinh ' . implode(', ', $da_dung) . '.',
                409
            );
            DuLieuDanhMucModel::xoa_dong('items', $ma);
            DuLieuDanhMucModel::nhat_ky($u, 'items', $ma, 'DELETE', $hien_tai, null);
        });
    }

    private static function kiem_hang_mau(string $loai, array $hang): void
    {
        loi(
            ($hang['is_sample'] ?? null) === 1 && $loai !== 'FINISHED_PRODUCT',
            'VALIDATION_ERROR',
            'Chỉ thành phẩm được đánh dấu hàng mẫu.'
        );
        loi(
            ($hang['is_published'] ?? null) === 1 && ($hang['is_sample'] ?? null) !== 1,
            'VALIDATION_ERROR',
            'Chỉ công bố mặt hàng mẫu.'
        );
    }

    private static function kiem_danh_muc($ma_danh_muc, string $loai): void
    {
        if (!$ma_danh_muc) {
            return;
        }
        $danh_muc = self::mot('SELECT ConHoatDong,LoaiDanhMuc FROM LoaiHang WHERE MaBanGhi=?', [
            (string) $ma_danh_muc
        ]);
        loi(
            !$danh_muc || !$danh_muc['is_active'],
            'VALIDATION_ERROR',
            'Danh mục không còn được sử dụng. Vui lòng chọn lại.'
        );
        loi(
            $danh_muc['LoaiDanhMuc'] && $danh_muc['LoaiDanhMuc'] !== $loai,
            'VALIDATION_ERROR',
            'Mặt hàng phải thuộc đúng nhóm của danh mục.'
        );
    }

    private static function kiem_don_vi($ma_don_vi): void
    {
        if (!$ma_don_vi) {
            return;
        }
        loi(
            !self::mot('SELECT MaBanGhi FROM DonViTinh WHERE MaBanGhi=?', [(string) $ma_don_vi]),
            'VALIDATION_ERROR',
            'Đơn vị tính không tồn tại. Vui lòng chọn lại.'
        );
    }

    private static function kiem_doi_danh_muc_don_vi(array $hien_tai, array $thay_doi): void
    {
        $doi = [];
        if (
            !empty($thay_doi['category_id']) &&
            $thay_doi['category_id'] !== (string) $hien_tai['category_id']
        ) {
            $doi[] = 'danh mục';
        }
        if (!empty($thay_doi['unit_id']) && $thay_doi['unit_id'] !== (string) $hien_tai['unit_id']) {
            $doi[] = 'đơn vị tính';
        }
        if (!$doi) {
            return;
        }
        $da_dung = self::noi_da_dung($hien_tai['id']);
        loi(
            (bool) $da_dung,
            'IN_USE',
            'Không đổi được ' .
                implode(' và ', $doi) .
                ' vì mặt hàng đã phát sinh ' .
                implode(', ', $da_dung) .
                '. Thông tin cũ được giữ nguyên.',
            409
        );
    }

    private static function noi_da_dung($ma): array
    {
        $da_dung = [];
        foreach (self::NOI_DA_DUNG as [$bang, $nhan]) {
            if (self::mot("SELECT 1 AS used FROM $bang WHERE MaMatHang=? LIMIT 1", [(string) $ma])) {
                $da_dung[] = $nhan;
            }
        }
        return $da_dung;
    }

    private static function tach_truong_rieng(array &$hang): array
    {
        $rieng = [];
        foreach (['material_quality_standard', 'default_shelf_life_days'] as $k) {
            if (!array_key_exists($k, $hang)) {
                continue;
            }
            $rieng[$k] = $hang[$k];
            unset($hang[$k]);
        }
        return $rieng;
    }

    private static function luu_truong_rieng($ma, string $loai, array $rieng): void
    {
        $nvl = $loai === 'MATERIAL';
        $tp = $loai === 'FINISHED_PRODUCT';
        loi(
            !$nvl && ($rieng['material_quality_standard'] ?? null) !== null,
            'VALIDATION_ERROR',
            'Chỉ nguyên vật liệu có tiêu chuẩn nhập.'
        );
        loi(
            !$tp && ($rieng['default_shelf_life_days'] ?? null) !== null,
            'VALIDATION_ERROR',
            'Chỉ thành phẩm có hạn sử dụng mặc định.'
        );
        if ($nvl && array_key_exists('material_quality_standard', $rieng)) {
            self::ghi('UPDATE NguyenVatLieu SET TieuChuanNhap=? WHERE MaMatHang=?', [
                $rieng['material_quality_standard'],
                (string) $ma
            ]);
        }
        if ($tp && array_key_exists('default_shelf_life_days', $rieng)) {
            self::ghi('UPDATE ThanhPham SET HanSuDungMacDinhNgay=? WHERE MaMatHang=?', [
                $rieng['default_shelf_life_days'],
                (string) $ma
            ]);
        }
    }
}
