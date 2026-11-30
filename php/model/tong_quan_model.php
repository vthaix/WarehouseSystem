<?php
// =============================================================================
// TRANG TỔNG QUAN VÀ SỐ VIỆC CHỜ
//   viec_cho():    các chứng từ đang chờ người dùng xử lý (giống pending-work.js)
//   huy_hieu():    con số đỏ cạnh từng menu (giống function-badges.js)
//   tong_quan():   các ô số liệu, kế hoạch chờ đặt mua trên trang chủ (giống workspace-overview.js)
// Số liệu tính từ dữ liệu thật; đọc thông báo không làm mất việc chờ.
// =============================================================================

class TongQuanModel extends ModelCoSo
{
    public static function viec_cho(array $u): array
    {
        $ket_qua = [];
        $co = fn($vai_tro) => co_vai_tro($u, $vai_tro);
        $them = function (string $loai, string $ly_do, string $sql, array $tham_so = []) use (&$ket_qua) {
            $ds = $ket_qua[$loai] ?? [];
            foreach (self::tat_ca($sql, $tham_so) as $dong) {
                $ma = (string) $dong['id'];
                if (!in_array($ma, array_column($ds, 'id'), true)) {
                    $ds[] = ['id' => $ma, 'reason' => $ly_do];
                }
            }
            $ket_qua[$loai] = $ds;
        };

        if ($co('DIRECTOR')) {
            $them(
                'production-plans',
                'Chờ phê duyệt',
                "SELECT MaBanGhi FROM KeHoachSanXuat WHERE TrangThai='DRAFT'"
            );
            $them(
                'business-plans',
                'Chờ phê duyệt',
                "SELECT MaBanGhi FROM KeHoachMuaBan WHERE TrangThai='PENDING_APPROVAL'"
            );
        }
        if ($co('PLANNER')) {
            $them(
                'business-plans',
                'Chờ điều chỉnh kế hoạch bị từ chối',
                "SELECT MaBanGhi FROM KeHoachMuaBan WHERE TrangThai='REJECTED'"
            );
            $them(
                'customer-orders',
                'Chờ tiếp nhận',
                "SELECT MaBanGhi FROM DonHang WHERE TrangThai='SUBMITTED'"
            );
            $them(
                'customer-orders',
                'Chờ lập kế hoạch sản xuất',
                'SELECT o.MaBanGhi' .
                    ' FROM DonHang o' .
                    " WHERE o.TrangThai='RECEIVED' AND NOT EXISTS(SELECT 1" .
                    ' FROM KeHoachSanXuat p' .
                    " WHERE p.MaDonHang=o.MaBanGhi AND p.TrangThai<>'CANCELLED')"
            );
            $them(
                'production-reports',
                'Chờ lập kế hoạch mua',
                'SELECT r.MaBanGhi' .
                    ' FROM BanBaoCaoSanXuat r' .
                    " WHERE r.LoaiBaoCao='SAN_XUAT' AND r.TrangThai='SUBMITTED'" .
                    " AND r.GuiBoPhanLapKeHoach=1 AND r.MucDichBaoCao='NHU_CAU'" .
                    ' AND EXISTS(SELECT 1' .
                    ' FROM ChiTietBaoCaoSanXuat l' .
                    " WHERE l.LoaiChiTiet='NHU_CAU' AND l.MaBaoCaoSanXuat=r.MaBanGhi" .
                    ' AND l.SoLuongCan-l.SoLuongHienCo>' .
                    'COALESCE((SELECT SUM(bl.SoLuong)' .
                    ' FROM KeHoachMuaBan p' .
                    ' JOIN ChiTietKeHoachMuaBan bl ON bl.MaKeHoachKinhDoanh=p.MaBanGhi' .
                    ' WHERE p.MaBaoCaoSanXuat=r.MaBanGhi AND bl.MaMatHang=l.MaMatHang' .
                    " AND p.TrangThai NOT IN ('REJECTED','CANCELLED')),0))"
            );
            $them(
                'finished-reports',
                'Chờ lập kế hoạch bán',
                'SELECT r.MaBanGhi' .
                    ' FROM BanBaoCaoSanXuat r' .
                    " WHERE r.LoaiBaoCao='THANH_PHAM' AND r.TrangThai='SUBMITTED' AND r.XacNhanHoanTat=1" .
                    ' AND NOT EXISTS(SELECT 1' .
                    ' FROM KeHoachMuaBan p' .
                    ' WHERE p.MaBaoCaoThanhPham=r.MaBanGhi' .
                    " AND p.TrangThai NOT IN ('REJECTED','CANCELLED'))"
            );
            $nguon = BienBanKiemKeModel::danh_sach_nguon_bu($u);
            foreach (
                ['business-plans' => 'MATERIAL', 'production-plans' => 'FINISHED_PRODUCT']
                as $loai => $kieu
            ) {
                foreach ($nguon as $n) {
                    foreach ($n['lines'] as $l) {
                        if ($l['kind'] === $kieu && (float) $l['remaining_compensation_quantity'] > 0) {
                            $ket_qua['compensation-' . $loai][] = [
                                'id' => $n['id'],
                                'reason' => 'Chờ lập kế hoạch bù'
                            ];
                            break;
                        }
                    }
                }
            }
        }
        if ($co('PURCHASER')) {
            $them(
                'business-plans',
                'Chờ đặt mua nguyên vật liệu',
                'SELECT p.MaBanGhi' .
                    ' FROM KeHoachMuaBan p' .
                    " WHERE p.Kieu='PURCHASE' AND p.TrangThai='APPROVED' AND NOT EXISTS(SELECT 1" .
                    ' FROM DonMuaHang o' .
                    ' WHERE o.MaKeHoachKinhDoanh=p.MaBanGhi)'
            );
        }
        if ($co('WAREHOUSE_MANAGER')) {
            foreach (['warehouse-inbound' => 'IN', 'warehouse-outbound' => 'OUT'] as $loai => $kieu) {
                $them(
                    $loai,
                    'Chờ điều phối / hoàn tất',
                    'SELECT MaBanGhi' .
                        ' FROM PhieuYeuCauNhapXuat' .
                        ' WHERE MaNguoiPhuTrach=? AND Kieu=?' .
                        " AND TrangThai IN ('PENDING','PARTIALLY_FULFILLED')",
                    [$u['id'], $kieu]
                );
            }
            $them(
                'exception-proposals',
                'Chờ xử lý ngoại lệ',
                "SELECT CONCAT('LOT-',MaBanGhi) AS id" .
                    ' FROM DotKiemKe' .
                    " WHERE BienBanTrangThai='SUBMITTED' AND NgoaiLeMoTa IS NOT NULL" .
                    " AND NgoaiLeTrangThai IN ('OPEN','APPROVED','REJECTED')"
            );
            $them(
                'purchase-checks',
                'Chờ tạo lô phần đạt',
                'SELECT DISTINCT s.MaBanGhi' .
                    ' FROM DotKiemKe s' .
                    ' JOIN ThucKiemKeHoachMua x ON x.MaDot=s.MaBanGhi' .
                    " WHERE s.KiemTheoKeHoach=1 AND s.TrangThai IN ('COMPLETED','CLOSED') AND x.SoDat>0" .
                    ' AND x.MaLo IS NULL'
            );
        }
        if ($co('WAREHOUSE_STAFF')) {
            foreach (['warehouse-inbound' => 'IN', 'warehouse-outbound' => 'OUT'] as $loai => $kieu) {
                $them(
                    $loai,
                    'Chờ ghi phiếu kho',
                    'SELECT DISTINCT r.MaBanGhi' .
                        ' FROM PhieuYeuCauNhapXuat r' .
                        ' JOIN PhanCongKho a ON a.MaYeuCauKho=r.MaBanGhi' .
                        ' JOIN CongViec t ON t.MaBanGhi=a.MaCongViec' .
                        " WHERE r.Kieu=? AND a.MaNguoiDung=? AND t.TrangThai IN ('PLANNED','IN_PROGRESS')" .
                        ' AND a.SoLuong>a.SoLuongDaGhi',
                    [$kieu, $u['id']]
                );
            }
        }
        if (
            array_intersect($u['roles'], [
                'DIRECTOR',
                'WAREHOUSE_MANAGER',
                'WAREHOUSE_STAFF',
                'QC_INSPECTOR',
                'STOCKTAKER',
                'WORKSHOP_OWNER',
                'PLANNER',
                'PURCHASER'
            ])
        ) {
            $them(
                'tasks',
                'Công việc chưa hoàn tất',
                'SELECT t.MaBanGhi' .
                    ' FROM CongViec t' .
                    " WHERE t.TrangThai IN ('PLANNED','IN_PROGRESS') AND (t.MaNguoiPhuTrach=?" .
                    ' OR EXISTS(SELECT 1' .
                    ' FROM PhanCongCongViec a' .
                    ' WHERE a.MaCongViec=t.MaBanGhi AND a.MaNguoiDung=?))',
                [$u['id'], $u['id']]
            );
        }
        if ($co('STOCKTAKER')) {
            // UC-15: kho trong đợt kiểm kê đã bắt đầu, được giao cho người này và chưa hoàn tất đếm.
            $them(
                'inspection-counts',
                'Chờ kiểm đếm kho được phân công',
                'SELECT DISTINCT s.MaBanGhi' .
                    ' FROM DotKiemKe s' .
                    ' JOIN PhieuKiemKe w ON w.MaDotKiemKe=s.MaBanGhi' .
                    ' JOIN PhanCongKiemKe a ON a.MaKhoKiemKe=w.MaBanGhi' .
                    " WHERE a.MaNguoiDung=? AND s.LoaiDot='COUNT' AND w.TrangThai='COUNTING'",
                [$u['id']]
            );
        }
        if ($co('QC_INSPECTOR') || $co('STOCKTAKER')) {
            $them(
                'stocktake-minutes',
                'Được phân công lập / gửi biên bản',
                "SELECT CONCAT('LOT-',MaBanGhi) AS id" .
                    ' FROM DotKiemKe' .
                    " WHERE NguoiLapBienBanDuocChon=? AND LoaiDot='QUALITY_CHECK'" .
                    " AND TrangThai IN ('COMPLETED','CLOSED') AND BienBanTrangThai='DRAFT'",
                [$u['id']]
            );
            foreach (
                [
                    ['QC_INSPECTOR', 'qc-inspections', 'KiemChatLuong', 'ThucNhan'],
                    ['STOCKTAKER', 'inspection-counts', 'KiemSoLuong', 'SoDem']
                ]
                as [$vai_tro, $loai, $co_kiem, $cot]
            ) {
                if (!$co($vai_tro)) {
                    continue;
                }
                $them(
                    $loai,
                    'Chờ thực kiểm theo kế hoạch',
                    'SELECT DISTINCT s.MaBanGhi' .
                        ' FROM DotKiemKe s' .
                        ' JOIN PhanCongLichKiemTra a ON a.MaLichKiemTra=s.MaBanGhi' .
                        ' JOIN DonMuaHang p ON p.MaKeHoachKinhDoanh=s.MaKeHoachMuaQC' .
                        ' JOIN ChiTietDonMuaHang l ON l.MaDonMuaHang=p.MaBanGhi' .
                        " WHERE a.MaNguoiDung=? AND s.KiemTheoKeHoach=1 AND s.$co_kiem=1 AND s.TrangThai='IN_PROGRESS' AND NOT EXISTS(SELECT 1" .
                        ' FROM ThucKiemKeHoachMua x' .
                        " WHERE x.MaDot=s.MaBanGhi AND x.MaDongDonMua=l.MaBanGhi AND x.$cot IS NOT NULL)",
                    [$u['id']]
                );
                $them(
                    $loai,
                    'Chờ kiểm tra lô được phân công',
                    'SELECT DISTINCT s.MaBanGhi' .
                        ' FROM DotKiemKe s' .
                        ' JOIN PhanCongLichKiemTra a ON a.MaLichKiemTra=s.MaBanGhi' .
                        ' JOIN LoLichKiemTra q ON q.MaLichKiemTra=s.MaBanGhi' .
                        ' JOIN ChiTietLo l ON l.MaBanGhi=q.MaChiTietLo' .
                        " WHERE a.MaNguoiDung=? AND s.$co_kiem=1 AND s.TrangThai='IN_PROGRESS' AND " .
                        ($vai_tro === 'QC_INSPECTOR'
                            ? "l.TrangThaiKiemTra='PENDING'"
                            : 'q.SoLuongDem IS NULL'),
                    [$u['id']]
                );
            }
        }
        $xuong = array_map('strval', $u['workshop_ids'] ?? []);
        if ($co('WORKSHOP_OWNER') && $xuong) {
            $hoi = self::dau_hoi($xuong);
            $them(
                'production-plans',
                'Chờ thực hiện sản xuất',
                'SELECT MaBanGhi' .
                    ' FROM KeHoachSanXuat' .
                    " WHERE TrangThai IN ('APPROVED','IN_PROGRESS') AND MaXuong IN ($hoi)",
                $xuong
            );
            $them(
                'exception-proposals',
                'Chờ quyết định của chủ xưởng',
                "SELECT CONCAT('LOT-',MaBanGhi) AS id" .
                    ' FROM DotKiemKe' .
                    " WHERE NgoaiLeTrangThai='PENDING_APPROVAL' AND NgoaiLeMaXuong IN ($hoi)",
                $xuong
            );
            $them(
                'exception-proposals',
                'Chờ phê duyệt đề xuất xử lý ngoại lệ',
                'SELECT MaBanGhi' .
                    ' FROM BanDeXuatXuLyNgoaiLe' .
                    " WHERE TrangThai='PENDING_APPROVAL' AND MaXuong IN ($hoi)",
                $xuong
            );
            $them(
                'stock-requests',
                'Yêu cầu chưa hoàn tất',
                "SELECT MaBanGhi FROM PhieuYeuCauNhapXuat WHERE MaXuong IN ($hoi) AND TrangThai IN ('PENDING','PARTIALLY_FULFILLED')",
                $xuong
            );
        }
        return $ket_qua;
    }

    public static function huy_hieu(array $u): array
    {
        $ket_qua = [];
        $co = fn($vai_tro) => co_vai_tro($u, $vai_tro);
        $dem = function (string $khoa, string $sql, array $tham_so = []) use (&$ket_qua) {
            $ket_qua[$khoa] = (int) self::mot($sql, $tham_so)['total'];
        };
        $ten_khac = [
            'minute-exceptions' => 'exception-proposals',
            'quality-campaigns' => 'stocktakes',
            'purchase-checks' => 'lots'
        ];
        $ket_qua['notifications'] = 0;
        foreach (
            self::tat_ca(
                'SELECT LoaiTaiNguyen,COUNT(*) AS total' .
                    ' FROM ThongBao' .
                    ' WHERE MaNguoiDung=? AND NgayDoc IS NULL' .
                    ' GROUP BY LoaiTaiNguyen',
                [$u['id']]
            )
            as $r
        ) {
            $n = (int) $r['total'];
            $ket_qua['notifications'] += $n;
            $khoa = $ten_khac[$r['resource_type']] ?? $r['resource_type'];
            if ($khoa && $khoa !== 'notifications') {
                $ket_qua[$khoa] = ($ket_qua[$khoa] ?? 0) + $n;
            }
        }
        if (!empty($ket_qua['stock-documents'])) {
            $ket_qua['warehouse-records'] = $ket_qua['stock-documents'];
        }
        $dem(
            'tasks',
            'SELECT COUNT(*) AS total' .
                ' FROM CongViec t' .
                " WHERE t.TrangThai IN ('PLANNED','IN_PROGRESS') AND (t.MaNguoiPhuTrach=?" .
                ' OR EXISTS(SELECT 1' .
                ' FROM PhanCongCongViec a' .
                ' WHERE a.MaCongViec=t.MaBanGhi AND a.MaNguoiDung=?))',
            [$u['id'], $u['id']]
        );
        if ($co('DIRECTOR')) {
            $dem('production-plans', "SELECT COUNT(*) AS total FROM KeHoachSanXuat WHERE TrangThai='DRAFT'");
            $dem(
                'business-plans',
                "SELECT COUNT(*) AS total FROM KeHoachMuaBan WHERE TrangThai='PENDING_APPROVAL'"
            );
        }
        if ($co('PLANNER')) {
            $dem('customer-orders', "SELECT COUNT(*) AS total FROM DonHang WHERE TrangThai='SUBMITTED'");
        }
        if ($co('PURCHASER')) {
            $dem(
                'purchase-orders',
                'SELECT COUNT(*) AS total' .
                    ' FROM KeHoachMuaBan p' .
                    " WHERE p.Kieu='PURCHASE' AND p.TrangThai='APPROVED' AND NOT EXISTS(SELECT 1" .
                    ' FROM DonMuaHang o' .
                    ' WHERE o.MaKeHoachKinhDoanh=p.MaBanGhi)'
            );
        }
        if ($co('WAREHOUSE_MANAGER') || $co('WAREHOUSE_STAFF')) {
            foreach (['warehouse-inbound' => 'IN', 'warehouse-outbound' => 'OUT'] as $khoa => $kieu) {
                if ($co('WAREHOUSE_MANAGER')) {
                    $dem(
                        $khoa,
                        'SELECT COUNT(*) total' .
                            ' FROM PhieuYeuCauNhapXuat' .
                            ' WHERE Kieu=? AND MaNguoiPhuTrach=?' .
                            " AND TrangThai IN ('PENDING','PARTIALLY_FULFILLED')",
                        [$kieu, $u['id']]
                    );
                } else {
                    $dem(
                        $khoa,
                        'SELECT COUNT(DISTINCT r.MaBanGhi) total' .
                            ' FROM PhieuYeuCauNhapXuat r' .
                            ' JOIN PhanCongKho a ON a.MaYeuCauKho=r.MaBanGhi' .
                            ' JOIN CongViec t ON t.MaBanGhi=a.MaCongViec' .
                            " WHERE r.Kieu=? AND a.MaNguoiDung=? AND t.TrangThai IN ('PLANNED','IN_PROGRESS')" .
                            ' AND a.SoLuong>a.SoLuongDaGhi',
                        [$kieu, $u['id']]
                    );
                }
            }
        }
        if ($co('STOCKTAKER')) {
            $dem(
                'inspection-counts',
                'SELECT COUNT(DISTINCT t.MaBanGhi) AS total' .
                    ' FROM CongViec t' .
                    ' JOIN PhanCongCongViec a ON a.MaCongViec=t.MaBanGhi' .
                    ' JOIN DotKiemKe s ON s.MaBanGhi=t.MaDotKiemKe' .
                    " WHERE a.MaNguoiDung=? AND t.LoaiCongViec='LOT_INSPECTION' AND s.KiemSoLuong=1" .
                    " AND s.TrangThai='IN_PROGRESS' AND EXISTS(SELECT 1" .
                    ' FROM LoLichKiemTra l' .
                    ' WHERE l.MaLichKiemTra=s.MaBanGhi AND l.SoLuongDem IS NULL)',
                [$u['id']]
            );
        }
        if ($co('QC_INSPECTOR')) {
            $dem(
                'qc-inspections',
                'SELECT COUNT(DISTINCT s.MaBanGhi) AS total' .
                    ' FROM DotKiemKe s' .
                    ' JOIN PhanCongLichKiemTra a ON a.MaLichKiemTra=s.MaBanGhi' .
                    " WHERE a.MaNguoiDung=? AND s.KiemChatLuong=1 AND s.TrangThai='IN_PROGRESS'" .
                    ' AND EXISTS(SELECT 1' .
                    ' FROM LoLichKiemTra q' .
                    ' JOIN ChiTietLo l ON l.MaBanGhi=q.MaChiTietLo' .
                    " WHERE q.MaLichKiemTra=s.MaBanGhi AND l.TrangThaiKiemTra='PENDING')",
                [$u['id']]
            );
        }
        if ($co('QC_INSPECTOR') || $co('STOCKTAKER')) {
            $dem(
                'stocktake-minutes',
                'SELECT COUNT(*) AS total' .
                    ' FROM DotKiemKe' .
                    " WHERE NguoiLapBienBanDuocChon=? AND LoaiDot='QUALITY_CHECK'" .
                    " AND TrangThai IN ('COMPLETED','CLOSED') AND BienBanTrangThai='DRAFT'",
                [$u['id']]
            );
        }
        foreach (
            [['QC_INSPECTOR', 'qc-inspections', 'ThucNhan'], ['STOCKTAKER', 'inspection-counts', 'SoDem']]
            as [$vai_tro, $khoa, $cot]
        ) {
            if (!$co($vai_tro)) {
                continue;
            }
            $cho = (int) self::mot(
                'SELECT COUNT(DISTINCT s.MaBanGhi) AS total' .
                    ' FROM DotKiemKe s' .
                    ' JOIN PhanCongLichKiemTra a ON a.MaLichKiemTra=s.MaBanGhi' .
                    ' JOIN DonMuaHang p ON p.MaKeHoachKinhDoanh=s.MaKeHoachMuaQC' .
                    ' JOIN ChiTietDonMuaHang l ON l.MaDonMuaHang=p.MaBanGhi' .
                    " WHERE a.MaNguoiDung=? AND s.KiemTheoKeHoach=1 AND s.TrangThai='IN_PROGRESS'" .
                    ' AND NOT EXISTS(SELECT 1' .
                    ' FROM ThucKiemKeHoachMua x' .
                    " WHERE x.MaDot=s.MaBanGhi AND x.MaDongDonMua=l.MaBanGhi AND x.$cot IS NOT NULL)",
                [$u['id']]
            )['total'];
            $ket_qua[$khoa] = ($ket_qua[$khoa] ?? 0) + $cho;
        }
        if ($co('WAREHOUSE_MANAGER')) {
            $dem(
                'lots',
                'SELECT COUNT(DISTINCT s.MaBanGhi) AS total' .
                    ' FROM DotKiemKe s' .
                    ' JOIN ThucKiemKeHoachMua x ON x.MaDot=s.MaBanGhi' .
                    " WHERE s.KiemTheoKeHoach=1 AND s.TrangThai IN ('COMPLETED','CLOSED') AND x.SoDat>0" .
                    ' AND x.MaLo IS NULL'
            );
        }
        if ($co('WAREHOUSE_MANAGER')) {
            $dem(
                'exception-proposals',
                'SELECT COUNT(*) AS total' .
                    ' FROM DotKiemKe' .
                    " WHERE BienBanTrangThai='SUBMITTED' AND NgoaiLeMoTa IS NOT NULL" .
                    " AND NgoaiLeTrangThai IN ('OPEN','APPROVED','REJECTED')"
            );
        } elseif ($co('WORKSHOP_OWNER')) {
            $xuong = array_map('strval', $u['workshop_ids'] ?? []);
            $ket_qua['exception-proposals'] = 0;
            if ($xuong) {
                $dem(
                    'exception-proposals',
                    'SELECT COUNT(*) AS total' .
                        ' FROM DotKiemKe' .
                        " WHERE NgoaiLeTrangThai='PENDING_APPROVAL' AND NgoaiLeMaXuong IN (" .
                        self::dau_hoi($xuong) .
                        ')',
                    $xuong
                );
            }
        }
        $dem_viec = [];
        foreach (self::viec_cho($u) as $khoa => $ds) {
            $menu = str_starts_with($khoa, 'compensation-')
                ? substr($khoa, strlen('compensation-'))
                : ($khoa === 'purchase-checks'
                    ? 'lots'
                    : $khoa);
            $dem_viec[$menu] = ($dem_viec[$menu] ?? 0) + count($ds);
        }
        foreach ($dem_viec as $khoa => $n) {
            $ket_qua[$khoa] = $n;
        }
        return $ket_qua;
    }

    /** Ô số liệu ở đầu trang tổng quan và danh sách kế hoạch chờ đặt mua. */
    public static function tong_quan(array $u, array $chuc_nang): array
    {
        $dem = self::huy_hieu($u);
        $mo_duoc = fn($k) => in_array($k, array_column($chuc_nang, 0), true);
        $cho_dat_mua = [];
        if (co_vai_tro($u, 'PURCHASER')) {
            $cho_dat_mua = array_map(
                fn($r) => array_merge($r, ['id' => (string) $r['id']]),
                self::tat_ca(
                    'SELECT p.MaBanGhi,p.Ma,p.NgayDuKien,p.NgayTao,(SELECT COUNT(*)' .
                        ' FROM ChiTietKeHoachMuaBan l' .
                        ' WHERE l.MaKeHoachKinhDoanh=p.MaBanGhi) AS line_count' .
                        ' FROM KeHoachMuaBan p' .
                        " WHERE p.Kieu='PURCHASE' AND p.TrangThai='APPROVED' AND NOT EXISTS(SELECT 1" .
                        ' FROM DonMuaHang o' .
                        ' WHERE o.MaKeHoachKinhDoanh=p.MaBanGhi)' .
                        ' ORDER BY p.MaBanGhi DESC' .
                        ' LIMIT 6'
                )
            );
            $dem['purchase-orders'] = (int) self::mot(
                'SELECT COUNT(*) total' .
                    ' FROM KeHoachMuaBan p' .
                    " WHERE p.Kieu='PURCHASE' AND p.TrangThai='APPROVED' AND NOT EXISTS(SELECT 1" .
                    ' FROM DonMuaHang o' .
                    ' WHERE o.MaKeHoachKinhDoanh=p.MaBanGhi)'
            )['total'];
        }
        $tieu_de = [
            'production-plans' => 'Kế hoạch sản xuất chờ duyệt',
            'business-plans' => 'Kế hoạch mua / bán chờ duyệt',
            'customer-orders' => 'Đơn hàng cần tiếp nhận',
            'purchase-orders' => 'Kế hoạch chờ đặt mua',
            'stock-requests' => 'Yêu cầu nhập / xuất cần xem',
            'tasks' => 'Công việc đang thực hiện',
            'qc-inspections' => 'Đợt chờ kiểm chất lượng',
            'inspection-counts' => 'Công việc chờ kiểm đếm',
            'stocktake-minutes' => 'Biên bản cần lập',
            'exception-proposals' => 'Ngoại lệ cần xử lý'
        ];
        // Quản lý kho thấy mọi yêu cầu: đếm yêu cầu đang chờ (giống stockRequests.list status=PENDING).
        if (co_vai_tro($u, 'WAREHOUSE_MANAGER')) {
            $dem['stock-requests'] = (int) self::mot(
                'SELECT COUNT(*) AS total FROM PhieuYeuCauNhapXuat r WHERE r.TrangThai=?',
                ['PENDING']
            )['total'];
        }
        if (co_vai_tro($u, 'CUSTOMER')) {
            $chi_khach = !co_vai_tro($u, 'PLANNER') && !co_vai_tro($u, 'DIRECTOR');
            $dem['customer-orders'] = (int) self::mot(
                'SELECT COUNT(*) AS total' .
                    ' FROM DonHang o' .
                    ' JOIN KhachHang c ON c.MaBanGhi=o.MaKhachHang' .
                    ($chi_khach ? ' WHERE c.MaNguoiDung = ?' : ''),
                $chi_khach ? [$u['id']] : []
            )['total'];
            $tieu_de['customer-orders'] = 'Đơn hàng của bạn';
        }
        $tieu_de['warehouse-inbound'] = 'Nhập kho cần thực hiện';
        $tieu_de['warehouse-outbound'] = 'Xuất kho cần thực hiện';
        $uu_tien = co_vai_tro($u, 'DIRECTOR')
            ? ['production-plans', 'business-plans', 'tasks', 'exception-proposals']
            : (co_vai_tro($u, 'PURCHASER')
                ? ['purchase-orders', 'tasks']
                : (array_intersect($u['roles'], ['WAREHOUSE_MANAGER', 'WAREHOUSE_STAFF'])
                    ? ['warehouse-inbound', 'warehouse-outbound', 'exception-proposals']
                    : array_keys($tieu_de)));
        $o = [];
        foreach ($uu_tien as $khoa) {
            if (!$mo_duoc($khoa) || !array_key_exists($khoa, $dem)) {
                continue;
            }
            $m = current(array_filter($chuc_nang, fn($m) => $m[0] === $khoa));
            $o[] = [
                'key' => $khoa,
                'label' => $tieu_de[$khoa],
                'count' => (int) $dem[$khoa],
                'url' => $m[5] . '?module=' . $khoa,
                'icon' => $m[2]
            ];
        }
        $o = array_slice($o, 0, 3);
        $o[] = [
            'key' => 'notifications',
            'label' => 'Thông báo chưa đọc',
            'count' => (int) ($dem['notifications'] ?? 0),
            'url' => '/notifications',
            'icon' => '♧'
        ];
        return ['tiles' => $o, 'counts' => $dem, 'purchaseReady' => $cho_dat_mua];
    }
}
