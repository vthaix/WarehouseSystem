<?php
// =============================================================================
// NGUỒN CỦA ĐỢT KIỂM TRA CHẤT LƯỢNG — giống src/modules/quality/campaign-sources.js
//   Kế hoạch nguồn (kế hoạch mua đã duyệt hoặc kế hoạch sản xuất đã duyệt) và
//   các phần lô thực tế đang chờ QC, chưa nằm trong đợt kiểm tra nào còn hiệu lực.
// =============================================================================

class NguonDotKiemModel extends ModelCoSo
{
    /** Phần ngày của một giá trị (giống day() của bản Node: null thành "null"). */
    public static function ngay($v): string
    {
        return substr(chuoi_js($v), 0, 10);
    }

    /** Kế hoạch nguồn của đợt: mã, ngày nhận hàng dự kiến, các mặt hàng. */
    public static function ke_hoach($che_do, $ma, bool $khoa = false): array
    {
        loi(
            !in_array($che_do, ['PURCHASE_PLAN', 'PRODUCTION_PLAN'], true) ||
                !preg_match('/^[1-9]\d*$/', chuoi_js($ma)),
            'VALIDATION_ERROR',
            'Nguồn kế hoạch không hợp lệ.'
        );
        $mua = $che_do === 'PURCHASE_PLAN';
        $sql = $mua
            ? 'SELECT MaBanGhi,Ma,NgayDuKien AS expected_date,TrangThai' .
                ' FROM KeHoachMuaBan' .
                " WHERE MaBanGhi=? AND Kieu='PURCHASE'"
            : 'SELECT p.MaBanGhi,p.Ma,COALESCE(o.NgayGiaoChamNhat,p.NgayKetThuc) AS expected_date,' .
                'p.TrangThai' .
                ' FROM KeHoachSanXuat p' .
                ' JOIN DonHang o ON o.MaBanGhi=p.MaDonHang' .
                ' WHERE p.MaBanGhi=?';
        $r = self::mot($sql . ($khoa ? ' FOR UPDATE' : ''), [chuoi_js($ma)]);
        loi(
            !$r || !in_array($r['status'], ['APPROVED', 'IN_PROGRESS', 'COMPLETED'], true),
            'INVALID_STATE',
            'Kế hoạch nguồn chưa được duyệt hoặc đã hủy.',
            409
        );
        $dong = self::tat_ca(
            $mua
                ? 'SELECT l.MaMatHang,i.Ten AS item_name,l.SoLuong' .
                    ' FROM ChiTietKeHoachMuaBan l' .
                    ' JOIN MatHang i ON i.MaBanGhi=l.MaMatHang' .
                    ' WHERE l.MaKeHoachKinhDoanh=?'
                : 'SELECT l.MaMatHang,i.Ten AS item_name,l.SoLuong' .
                    ' FROM ChiTietKeHoachSanXuat l' .
                    ' JOIN MatHang i ON i.MaBanGhi=l.MaMatHang' .
                    " WHERE l.MaKeHoachSanXuat=? AND l.LoaiChiTiet='THANH_PHAM'",
            [chuoi_js($ma)]
        );
        return array_merge($r, [
            'id' => (string) $r['id'],
            'expected_date' => self::ngay($r['expected_date']),
            'source_mode' => $che_do,
            'lines' => $dong,
            'quality_kind' => $mua ? 'MATERIAL' : 'FINISHED_PRODUCT'
        ]);
    }

    /**
     * Phần lô đang chờ QC và chưa có đợt kiểm tra còn hiệu lực.
     * $ma_lo: chỉ lấy các lô này (khóa dòng để ghi đợt); không có thì lấy tối đa $toi_da lô mới nhất.
     */
    public static function lo_cho_kiem(?array $ma_lo = null, $toi_da = 100): array
    {
        $gioi_han = (int) min(1000, max(1, (int) $toi_da ?: 100));
        $dong = self::tat_ca(
            'SELECT l.*,h.Ma AS lot_header_code,i.Ten AS item_name,i.Loai,' .
                'po.MaKeHoachKinhDoanh AS purchase_plan_id,po.MaBanGhi AS purchase_order_ref,' .
                'po.Ma AS purchase_order_code,' .
                'COALESCE(sr.NgayYeuCau,' .
                "CASE WHEN fr.KieuThanhPham='PART' THEN fr.NgayHoanThanh ELSE NULL END,bp.NgayDuKien," .
                'po.NgayGiaoDuKien,DATE_FORMAT(DATE_ADD(l.NgayTao,INTERVAL 7 HOUR),' .
                "'%Y-%m-%d')) AS expected_date" .
                ' FROM ChiTietLo l' .
                ' JOIN MatHang i ON i.MaBanGhi=l.MaMatHang' .
                ' LEFT JOIN LoHang h ON h.MaBanGhi=l.MaLoHang' .
                ' LEFT JOIN PhieuYeuCauNhapXuat sr ON sr.MaBanGhi=l.MaYeuCauNhapThanhPham' .
                ' LEFT JOIN ChiTietLoBaoCaoSanXuat fo ON fo.MaChiTietLo=l.MaBanGhi' .
                ' LEFT JOIN BanBaoCaoSanXuat fr ON fr.MaBanGhi=fo.MaBaoCaoThanhPham' .
                " AND fr.LoaiBaoCao='THANH_PHAM'" .
                ' LEFT JOIN ChiTietDonMuaHang pl ON pl.MaBanGhi=l.MaChiTietDonMuaHang' .
                ' LEFT JOIN DonMuaHang po ON po.MaBanGhi=pl.MaDonMuaHang' .
                ' LEFT JOIN KeHoachMuaBan bp ON bp.MaBanGhi=po.MaKeHoachKinhDoanh' .
                " WHERE l.TrangThaiKiemTra='PENDING'" .
                ($ma_lo !== null ? ' AND l.MaBanGhi IN (' . self::dau_hoi($ma_lo) . ')' : '') .
                ' AND NOT EXISTS(SELECT 1' .
                ' FROM LoLichKiemTra q' .
                ' JOIN DotKiemKe s ON s.MaBanGhi=q.MaLichKiemTra' .
                " WHERE q.MaChiTietLo=l.MaBanGhi AND s.TrangThai IN ('PLANNED','IN_PROGRESS'))" .
                ' ORDER BY l.MaBanGhi DESC' .
                ($ma_lo !== null ? ' FOR UPDATE' : ' LIMIT ' . $gioi_han),
            array_map('chuoi_js', $ma_lo ?? [])
        );
        return array_map(function ($l) {
            $ngay = self::ngay($l['expected_date']);
            return array_merge($l, [
                'id' => (string) $l['id'],
                'expected_date' => $ngay,
                'name' =>
                    dau_tien($l['lot_header_code'], $l['code']) .
                    ' · ' .
                    $l['code'] .
                    ' · ' .
                    $l['item_name'] .
                    ' · ' .
                    hien_so($l['received_quantity']) .
                    ' · ' .
                    $ngay
            ]);
        }, $dong);
    }

    /** Lô thuộc kế hoạch nguồn (kế hoạch mua qua đơn mua, hoặc kế hoạch sản xuất). */
    public static function thuoc_nguon(array $lo, $che_do, $ma): bool
    {
        return chuoi_js($che_do === 'PURCHASE_PLAN' ? $lo['purchase_plan_id'] : $lo['production_plan_id']) ===
            chuoi_js($ma);
    }
}
