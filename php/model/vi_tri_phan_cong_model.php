<?php
// =============================================================================
// VỊ TRÍ TRONG KHO ĐƯỢC PHÂN CÔNG (bảng PhanCongKho) — giống src/shared/assigned-positions.js
//   Mỗi phần phân công còn hiệu lực: mặt hàng, lô, kho, khu, ô và số lượng còn phải làm.
//   Dùng ở chi tiết yêu cầu nhập/xuất, chi tiết công việc, biểu mẫu ghi phiếu và thông báo.
// =============================================================================

class ViTriPhanCongModel extends ModelCoSo
{
    /** "Khu A · Bột" → "Khu Bột"; không có tên khu → "Khu chung". */
    public static function ten_khu($khu): string
    {
        return preg_replace('/^Khu [A-Z] · /', 'Khu ', co_gia_tri($khu) ? (string) $khu : 'Khu chung');
    }

    /** "A-01 · Kệ bột" (bỏ phần trùng hoặc trống). */
    public static function ten_o(array $r): string
    {
        $phan = [];
        foreach ([$r['location_code'] ?? null, $r['location_name'] ?? null] as $v) {
            if (co_gia_tri($v) && !in_array($v, $phan, true)) {
                $phan[] = $v;
            }
        }
        return implode(' · ', $phan);
    }

    /**
     * Các phần phân công theo yêu cầu kho ($ma_yeu_cau) hoặc công việc ($ma_cong_viec);
     * có $ma_nguoi thì chỉ lấy phần giao cho nhân viên đó (khi đó không kèm tên người được giao).
     */
    public static function lay($ma_yeu_cau = null, $ma_cong_viec = null, $ma_nguoi = null): array
    {
        $dieu_kien = ["t.TrangThai<>'CANCELLED'"];
        $tham_so = [];
        if (co_gia_tri($ma_yeu_cau)) {
            $dieu_kien[] = 'a.MaYeuCauKho=?';
            $tham_so[] = (string) $ma_yeu_cau;
        }
        if (co_gia_tri($ma_cong_viec)) {
            $dieu_kien[] = 'a.MaCongViec=?';
            $tham_so[] = (string) $ma_cong_viec;
        }
        if (co_gia_tri($ma_nguoi)) {
            $dieu_kien[] = 'a.MaNguoiDung=?';
            $tham_so[] = (string) $ma_nguoi;
        }
        $dong = self::tat_ca(
            'SELECT a.SoLuong,a.SoLuongDaGhi,i.Ten AS item_name,un.Ten AS unit,l.Ma AS lot_code,' .
                'w.Ten AS warehouse_name,loc.TenKhu,loc.Ma AS location_code,loc.Ten AS location_name,' .
                'us.HoTen AS assignee_name' .
                ' FROM PhanCongKho a' .
                ' JOIN CongViec t ON t.MaBanGhi=a.MaCongViec' .
                ' JOIN ChiTietLo l ON l.MaBanGhi=a.MaChiTietLo' .
                ' JOIN MatHang i ON i.MaBanGhi=l.MaMatHang' .
                ' JOIN DonViTinh un ON un.MaBanGhi=i.MaDonViTinh' .
                ' JOIN ViTriKho loc ON loc.MaBanGhi=a.MaViTriKho' .
                ' JOIN Kho w ON w.MaBanGhi=loc.MaKho' .
                ' JOIN NguoiDung us ON us.MaBanGhi=a.MaNguoiDung WHERE ' .
                implode(' AND ', $dieu_kien) .
                ' ORDER BY a.MaBanGhi',
            $tham_so
        );
        return array_map(function ($r) use ($ma_nguoi) {
            $sl = so_luong((string) $r['quantity'], false);
            $kq = [
                'item_name' => $r['item_name'],
                'zone_name' => self::ten_khu($r['zone_name']),
                'location_name' => self::ten_o($r),
                'quantity' => thap_phan($sl),
                'remaining_quantity' => thap_phan($sl - so_luong((string) $r['posted_quantity'], false)),
                'unit' => $r['unit'],
                'lot_code' => $r['lot_code'],
                'warehouse_name' => $r['warehouse_name']
            ];
            if (!co_gia_tri($ma_nguoi)) {
                $kq['assignee_name'] = $r['assignee_name'];
            }
            return $kq;
        }, $dong);
    }
}
