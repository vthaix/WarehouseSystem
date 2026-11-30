<?php
// =============================================================================
// DANH SÁCH CHO CÁC Ô CHỌN TRÊN FORM (/api/v1/lookup/...): xưởng, khách hàng, nhân viên, lô, dòng đơn mua…
// Giống phần router.get("/lookup/:resource") trong src/shared/ModuleRoutes.js.
// =============================================================================

class DanhSachChonModel extends ModelCoSo
{
    /** Dòng QC còn hàng tại vị trí: nhóm cách ly (quarantine-lines) hoặc khả dụng (stock-qc-lines). */
    public static function dong_qc_ton(string $nhom): array
    {
        $dong = self::tat_ca(
            'SELECT q.MaBanGhi,q.MaChiTietLo,q.SoLuongDat,q.SoLuongLoi,b.MaViTriKho,b.SoLuong,' .
                "CONCAT(l.Ma,' · ',i.Ten,' · vị trí ',(SELECT loc.Ma" .
                ' FROM ViTriKho loc' .
                ' WHERE loc.MaBanGhi=b.MaViTriKho)) AS Ten' .
                ' FROM ChiTietKetQuaKiemTraQCAC q' .
                ' JOIN KetQuaKiemTraQCAC qc ON qc.MaBanGhi=q.MaPhieuKiemTraChatLuong' .
                ' JOIN ChiTietLo l ON l.MaBanGhi=q.MaChiTietLo' .
                ' JOIN LoHang h ON h.MaBanGhi=l.MaLoHang' .
                ' JOIN MatHang i ON i.MaBanGhi=l.MaMatHang' .
                ' JOIN TonKho b ON b.MaChiTietLo=l.MaBanGhi' .
                " WHERE qc.TrangThai='RECORDED' AND (h.HuongTra IS NULL OR h.HuongTra<>'KHACH_HANG'" .
                " OR h.TrangThaiTra='POSTED') AND b.NhomChatLuong=? AND b.SoLuong>0" .
                ($nhom === 'AVAILABLE' ? " AND (h.HuongTra IS NULL OR h.HuongTra<>'KHACH_HANG')" : '') .
                ' ORDER BY q.MaBanGhi DESC,b.MaViTriKho LIMIT 500',
            [$nhom]
        );
        return array_map(
            fn($r) => array_merge($r, [
                'name' => $r['name'] . ' · tồn ' . hien_so($r['quantity']),
                'id' => $r['id'] . '-' . $r['location_id'],
                'qc_inspection_line_id' => (string) $r['id'],
                'lot_id' => (string) $r['lot_id'],
                'location_id' => (string) $r['location_id']
            ]),
            $dong
        );
    }

    /** Dòng QC có hàng lỗi chưa có đề xuất xử lý. */
    public static function dong_qc_loi(): array
    {
        $dong = self::tat_ca(
            'SELECT q.MaBanGhi,q.MaChiTietLo,q.Loi,(q.SoLuongLoi-COALESCE((SELECT SUM(p.SoLuong)' .
                ' FROM BanDeXuatXuLyNgoaiLe p' .
                " WHERE p.MaChiTietKiemTraChatLuong=q.MaBanGhi AND p.Kieu='QC_FAILURE'" .
                " AND p.HanhDong IN ('SCRAP','RETURN_SUPPLIER')" .
                " AND p.TrangThai='APPLIED'),0)) AS SoLuongLoi,CONCAT(l.Ma,' - ',i.Ten) AS Ten" .
                ' FROM ChiTietKetQuaKiemTraQCAC q' .
                ' JOIN ChiTietLo l ON l.MaBanGhi=q.MaChiTietLo' .
                ' JOIN MatHang i ON i.MaBanGhi=l.MaMatHang' .
                ' WHERE q.SoLuongLoi>0 AND NOT EXISTS(SELECT 1' .
                ' FROM ChiTietLoTraVe r' .
                ' WHERE r.MaChiTietLoGoc=q.MaChiTietLo) AND NOT EXISTS(SELECT 1' .
                ' FROM BanDeXuatXuLyNgoaiLe p' .
                ' WHERE p.MaChiTietKiemTraChatLuong=q.MaBanGhi' .
                " AND (p.TrangThai IN ('PENDING_APPROVAL','APPROVED') OR (p.Kieu<>'QC_FAILURE'" .
                " AND p.TrangThai<>'REJECTED')))" .
                ' HAVING SoLuongLoi>0' .
                ' ORDER BY q.MaBanGhi DESC' .
                ' LIMIT 100'
        );
        return array_map(
            fn($r) => array_merge($r, ['id' => (string) $r['id'], 'lot_id' => (string) $r['lot_id']]),
            $dong
        );
    }

    public static function xuong(array $u): array
    {
        $dong = self::tat_ca('SELECT MaBanGhi,Ten FROM Xuong WHERE ConHoatDong=1 ORDER BY MaBanGhi');
        $dong = array_filter(
            $dong,
            fn($r) => co_vai_tro($u, 'PLANNER') || in_array((string) $r['id'], $u['workshop_ids'], true)
        );
        return array_values(array_map(fn($r) => array_merge($r, ['id' => (string) $r['id']]), $dong));
    }

    public static function vi_tri_cua_kho($ma_kho): array
    {
        loi(!la_ma($ma_kho), 'VALIDATION_ERROR', 'Kho không hợp lệ.');
        return array_map(
            fn($r) => array_merge($r, [
                'id' => (string) $r['id'],
                'warehouse_id' => (string) $r['warehouse_id']
            ]),
            self::tat_ca(
                'SELECT MaBanGhi,MaKho,Ma,Ten' .
                    ' FROM ViTriKho' .
                    ' WHERE MaKho=? AND ConHoatDong=1' .
                    ' ORDER BY TenKhu,DoSau,MaBanGhi',
                [(string) $ma_kho]
            )
        );
    }

    public static function lo(): array
    {
        $dong = self::tat_ca(
            'SELECT l.*,DATE_FORMAT(DATE_ADD(l.NgayTao,INTERVAL 7 HOUR),' .
                "'%Y-%m-%d') AS received_date,i.Loai,i.Ten AS item_name,CONCAT(COALESCE(h.Ma,l.Ma)," .
                "' / ',l.Ma,' / ',i.Ten) AS Ten" .
                ' FROM ChiTietLo l' .
                ' JOIN MatHang i ON i.MaBanGhi=l.MaMatHang' .
                ' LEFT JOIN LoHang h ON h.MaBanGhi=l.MaLoHang' .
                ' ORDER BY l.MaBanGhi DESC' .
                ' LIMIT 100'
        );
        return array_map(
            fn($r) => array_merge($r, [
                'name' => $r['name'] . ' / ' . hien_so($r['received_quantity']),
                'id' => (string) $r['id'],
                'item_id' => (string) $r['item_id']
            ]),
            $dong
        );
    }

    public static function dong_don_mua_cho_nhan(): array
    {
        $dong = self::tat_ca(
            "SELECT l.*,CONCAT(p.Ma,' / ',i.Ten) AS Ten" .
                ' FROM ChiTietDonMuaHang l' .
                ' JOIN DonMuaHang p ON p.MaBanGhi=l.MaDonMuaHang' .
                ' JOIN MatHang i ON i.MaBanGhi=l.MaMatHang' .
                " WHERE p.TrangThai IN ('PENDING','PARTIALLY_RECEIVED')" .
                ' AND l.SoLuong>COALESCE((SELECT SUM(x.SoLuongNhan)' .
                ' FROM ChiTietLo x' .
                ' WHERE x.MaChiTietDonMuaHang=l.MaBanGhi),0)+COALESCE((SELECT SUM(IF(x.MaLo IS NULL,' .
                'x.ThucNhan,x.SoLoi))' .
                ' FROM ThucKiemKeHoachMua x' .
                ' WHERE x.MaDongDonMua=l.MaBanGhi),0)' .
                ' ORDER BY l.MaBanGhi DESC' .
                ' LIMIT 100'
        );
        return array_map(
            fn($r) => array_merge($r, ['id' => (string) $r['id'], 'item_id' => (string) $r['item_id']]),
            $dong
        );
    }

    public static function khach_hang(): array
    {
        return array_map(
            fn($r) => array_merge($r, ['id' => (string) $r['id']]),
            self::tat_ca('SELECT MaBanGhi,Ma,Ten FROM KhachHang ORDER BY MaBanGhi DESC LIMIT 100')
        );
    }

    public static function nguoi_dung(): array
    {
        return array_map(function ($r) {
            $u = NguoiDungModel::them_vai_tro($r);
            return [
                'id' => $u['id'],
                'name' => $u['full_name'],
                'username' => $u['username'],
                'roles' => $u['roles']
            ];
        }, self::tat_ca(
            'SELECT MaBanGhi,TenDangNhap,HoTen' .
                ' FROM NguoiDung' .
                " WHERE TrangThai='ACTIVE'" .
                ' ORDER BY MaBanGhi' .
                ' LIMIT 100'
        ));
    }

    public static function quan_ly_kho(): array
    {
        return array_map(
            fn($r) => array_merge($r, ['id' => (string) $r['id']]),
            self::tat_ca(
                'SELECT DISTINCT u.MaBanGhi,u.HoTen AS Ten' .
                    ' FROM NguoiDung u' .
                    ' JOIN NguoiDungVaiTro ur ON ur.MaNguoiDung=u.MaBanGhi' .
                    ' JOIN VaiTro r ON r.MaBanGhi=ur.MaVaiTro' .
                    " WHERE u.TrangThai='ACTIVE' AND r.Ma='WAREHOUSE_MANAGER'" .
                    ' ORDER BY u.MaBanGhi' .
                    ' LIMIT 100'
            )
        );
    }
}
