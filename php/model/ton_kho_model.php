<?php
// =============================================================================
// TỒN KHO KHẢ DỤNG (bảng TonKho, PhanCongKho, CongViec)
//   Giống src/shared/available-stock.js: chỉ tính hàng đạt QC, còn hạn, ở kho đang hoạt động,
//   đã trừ phần đang giữ chỗ cho việc xuất kho chưa hủy.
//   Khóa các dòng kho trước rồi mới khóa dòng tồn (mọi chỗ ghi tồn đều khóa theo thứ tự này).
// =============================================================================

class TonKhoModel extends ModelCoSo
{
    /** Mã mặt hàng (chuỗi) → lượng khả dụng (đơn vị 1/1000). Gọi trong giao dịch đang mở. */
    public static function kha_dung(array $ma_hang): array
    {
        self::tat_ca('SELECT MaBanGhi FROM Kho ORDER BY MaBanGhi FOR UPDATE');
        $dong = self::tat_ca(
            'SELECT b.MaChiTietLo,b.MaViTriKho,b.SoLuong,l.MaMatHang,' .
                "
            COALESCE((SELECT SUM(a.SoLuong-a.SoLuongDaGhi)" .
                ' FROM PhanCongKho a' .
                " JOIN CongViec t ON t.MaBanGhi=a.MaCongViec
             " .
                ' WHERE a.MaChiTietLo=b.MaChiTietLo AND a.MaViTriKho=b.MaViTriKho' .
                " AND a.NhomChatLuong='AVAILABLE' AND t.LoaiCongViec='WAREHOUSE_OUT'" .
                " AND t.TrangThai<>'CANCELLED'),0) AS reserved
           " .
                ' FROM TonKho b' .
                ' JOIN ChiTietLo l ON l.MaBanGhi=b.MaChiTietLo' .
                " JOIN ViTriKho loc ON loc.MaBanGhi=b.MaViTriKho
           " .
                ' JOIN Kho w ON w.MaBanGhi=loc.MaKho' .
                " WHERE b.NhomChatLuong='AVAILABLE' AND w.ConHoatDong=1
           " .
                " AND l.TrangThaiKiemTra IN ('PASSED','PARTIAL') AND (l.HanSuDung IS NULL" .
                " OR l.HanSuDung>=DATE(DATE_ADD(UTC_TIMESTAMP(),INTERVAL 7 HOUR)))
           " .
                ' AND l.MaMatHang IN (' .
                self::dau_hoi($ma_hang) .
                ') ORDER BY b.MaChiTietLo,b.MaViTriKho FOR UPDATE',
            array_map('strval', $ma_hang)
        );
        $con = [];
        foreach ($ma_hang as $ma) {
            $con[(string) $ma] = 0;
        }
        foreach ($dong as $r) {
            $luong = so_luong((string) $r['quantity'], false) - so_luong((string) $r['reserved'], false);
            if ($luong > 0) {
                $con[(string) $r['item_id']] += $luong;
            }
        }
        return $con;
    }
}
