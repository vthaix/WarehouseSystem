<?php
// =============================================================================
// KẾ HOẠCH MUA NGUYÊN VẬT LIỆU / KẾ HOẠCH BÁN THÀNH PHẨM (bảng KeHoachMuaBan, ChiTietKeHoachMuaBan)
//   UC-04 Lập kế hoạch mua / bán            → tao()
//   UC-05.1, UC-05.2 Sửa / xóa kế hoạch      → sua(), xoa()
//   UC-32 Ban giám đốc duyệt                 → duyet()
// Giống src/modules/business-plans/BusinessPlanService.js của bản Node.
//
// Nguồn của kế hoạch:
//   MUA (PURCHASE): nhập tay (không nguồn), từ báo cáo nhu cầu / yêu cầu bổ sung của xưởng,
//                    hoặc bù từ biên bản kiểm kê thiếu hàng.
//   BÁN (SALE):     từ báo cáo thành phẩm của đơn hàng gốc.
// =============================================================================

class KeHoachMuaBanModel extends ModelCoSo
{
    private const TRANG_THAI = [
        'PENDING_APPROVAL',
        'APPROVED',
        'REJECTED',
        'IN_PROGRESS',
        'COMPLETED',
        'CANCELLED'
    ];
    private const KHONG_THAY = 'Không tìm thấy kế hoạch.';

    /** Báo cáo thành phẩm nguồn của kế hoạch bán: báo cáo đó, hoặc cả loạt báo cáo từng phần khi phần cuối đã xác nhận hoàn tất. */
    public static function pham_vi_bao_cao_ban(string $bi_danh, string $goc = '?'): string
    {
        return "$bi_danh.MaBaoCaoThanhPham IN (SELECT part.MaBanGhi" .
            ' FROM BanBaoCaoSanXuat part' .
            " JOIN BanBaoCaoSanXuat seed ON seed.MaBanGhi=$goc AND seed.LoaiBaoCao='THANH_PHAM'" .
            " WHERE part.LoaiBaoCao='THANH_PHAM' AND part.TrangThai='SUBMITTED'" .
            " AND (part.MaBanGhi=seed.MaBanGhi OR (seed.KieuThanhPham='PART'" .
            " AND seed.XacNhanHoanTat=1 AND part.KieuThanhPham='PART'" .
            ' AND part.MaKeHoachSanXuat=seed.MaKeHoachSanXuat)))';
    }

    private static function giao_dich_ke_hoach(callable $cong_viec)
    {
        return self::giao_dich_bao_loi($cong_viec, 'Kế hoạch đã tồn tại.', 'Kế hoạch đã được sử dụng.');
    }

    private static function trinh_bay(array $u, array $r): array
    {
        foreach (
            [
                'id',
                'supplier_id',
                'customer_id',
                'customer_order_id',
                'production_plan_id',
                'source_request_id',
                'production_report_id',
                'finished_report_id',
                'created_by',
                'reviewed_by'
            ]
            as $k
        ) {
            if (isset($r[$k])) {
                $r[$k] = chuoi_js($r[$k]);
            }
        }
        $r['planned_date'] = phan_ngay($r['planned_date'] ?? null);
        $r['actions'] = [];
        if (co_vai_tro($u, 'PLANNER') && in_array($r['status'], ['PENDING_APPROVAL', 'REJECTED'], true)) {
            array_push($r['actions'], 'edit', 'delete');
        }
        if (co_vai_tro($u, 'DIRECTOR') && $r['status'] === 'PENDING_APPROVAL') {
            $r['actions'][] = 'review';
        }
        return $r;
    }

    public static function danh_sach(array $u, array $q = []): array
    {
        kiem_vai_tro($u, quyen('read')['business-plans']);
        chi_cac_truong($q, ['page', 'per_page', 'q', 'status', 'type', 'sort']);
        $trang = phan_trang($q);
        $dieu_kien = [];
        $tham_so = [];
        if (co_gia_tri($q['status'] ?? null)) {
            loi(
                !in_array($q['status'], self::TRANG_THAI, true),
                'VALIDATION_ERROR',
                'Trạng thái không hợp lệ.'
            );
            $dieu_kien[] = 'p.TrangThai=?';
            $tham_so[] = $q['status'];
        }
        if (co_gia_tri($q['type'] ?? null)) {
            loi(
                !in_array($q['type'], ['PURCHASE', 'SALE'], true),
                'VALIDATION_ERROR',
                'Loại kế hoạch không hợp lệ.'
            );
            $dieu_kien[] = 'p.Kieu=?';
            $tham_so[] = $q['type'];
        }
        if (co_gia_tri($q['q'] ?? null)) {
            kiem_chu($q['q'], 'q', 150);
            $dieu_kien[] = 'p.Ma LIKE ?';
            $tham_so[] = '%' . $q['q'] . '%';
        }
        loi(
            co_gia_tri($q['sort'] ?? null) && $q['sort'] !== 'newest',
            'VALIDATION_ERROR',
            'Cách sắp xếp không hợp lệ.'
        );
        $loc = $dieu_kien ? ' WHERE ' . implode(' AND ', $dieu_kien) : '';
        $tong = (int) self::mot('SELECT COUNT(*) AS total FROM KeHoachMuaBan p' . $loc, $tham_so)['total'];
        $dong = self::tat_ca(
            'SELECT p.* FROM KeHoachMuaBan p' . $loc . ' ORDER BY p.MaBanGhi DESC LIMIT ? OFFSET ?',
            [...$tham_so, $trang['per_page'], $trang['offset']]
        );
        return [
            'data' => array_map(fn($r) => self::trinh_bay($u, $r), $dong),
            'meta' => [
                'page' => $trang['page'],
                'per_page' => $trang['per_page'],
                'total' => $tong,
                'total_pages' => (int) ceil($tong / $trang['per_page'])
            ]
        ];
    }

    /** Dòng KeHoachMuaBan (khóa khi cần sửa). */
    public static function doc($ma, bool $khoa = false): array
    {
        loi(!la_ma($ma), 'NOT_FOUND', self::KHONG_THAY, 404);
        $kh = self::mot('SELECT * FROM KeHoachMuaBan WHERE MaBanGhi=?' . ($khoa ? ' FOR UPDATE' : ''), [
            (string) $ma
        ]);
        loi(!$kh, 'NOT_FOUND', self::KHONG_THAY, 404);
        return $kh;
    }

    public static function chi_tiet(array $u, $ma): array
    {
        kiem_vai_tro($u, quyen('read')['business-plans']);
        $kh = self::doc($ma);
        if ($kh['type'] === 'SALE') {
            $nguon = self::mot(
                'SELECT o.Ma AS customer_order_code,c.Ten AS customer_name' .
                    ' FROM DonHang o' .
                    ' JOIN KhachHang c ON c.MaBanGhi=o.MaKhachHang' .
                    ' WHERE o.MaBanGhi=?',
                [$kh['customer_order_id']]
            );
            if ($nguon) {
                $kh = array_merge($kh, $nguon);
            }
        }
        $dong = self::tat_ca(
            'SELECT l.*,i.Ma AS item_code,i.Ten AS item_name' .
                ' FROM ChiTietKeHoachMuaBan l' .
                ' JOIN MatHang i ON i.MaBanGhi=l.MaMatHang' .
                ' WHERE l.MaKeHoachKinhDoanh=?' .
                ' ORDER BY l.MaBanGhi',
            [(string) $ma]
        );
        $kq = self::trinh_bay($u, $kh);
        $kq['lines'] = array_map(
            fn($l) => array_merge($l, [
                'price_estimate' => co_gia_tri($l['BangGiaUocLuong'] ?? null)
                    ? ($l['BangGiaUocLuong'] ?:
                    [])
                    : null,
                'id' => (string) $l['id'],
                'item_id' => (string) $l['item_id'],
                'business_plan_id' => (string) $l['business_plan_id']
            ]),
            $dong
        );
        return $kq;
    }

    /**
     * Kiểm tra các dòng; kế hoạch mua lấy giá ước lượng từ bảng giá nhà cung cấp (khi $uoc_gia);
     * kế hoạch bán không được vượt số lượng đơn hàng (trừ khi đã xác nhận).
     */
    private static function kiem_dong(
        string $loai,
        $dong,
        $ma_don,
        $tru = null,
        $da_xac_nhan = null,
        bool $uoc_gia = true
    ): array {
        loi(
            !is_array($dong) || !array_is_list($dong) || !$dong || count($dong) > 100,
            'VALIDATION_ERROR',
            'Kế hoạch cần 1 đến 100 dòng.'
        );
        $da_co = [];
        foreach ($dong as $l) {
            chi_cac_truong($l, ['item_id', 'quantity', 'unit_price']);
            loi(
                !la_ma($l['item_id'] ?? null) || in_array(chuoi_js($l['item_id']), $da_co, true),
                'VALIDATION_ERROR',
                'Mặt hàng trùng hoặc không hợp lệ.'
            );
            $da_co[] = chuoi_js($l['item_id']);
            so_luong($l['quantity'] ?? null);
            gia($l['unit_price'] ?? null);
        }
        $hang = [];
        foreach (
            self::tat_ca(
                'SELECT MaBanGhi,Loai,ConHoatDong FROM MatHang WHERE MaBanGhi IN (' .
                    self::dau_hoi($da_co) .
                    ') LOCK IN SHARE MODE',
                $da_co
            )
            as $h
        ) {
            $hang[(string) $h['id']] = $h;
        }
        $chuan = array_map(function ($l) use ($hang, $loai) {
            $h = $hang[chuoi_js($l['item_id'])] ?? null;
            loi(
                !$h ||
                    !$h['is_active'] ||
                    $h['kind'] !== ($loai === 'PURCHASE' ? 'MATERIAL' : 'FINISHED_PRODUCT'),
                'VALIDATION_ERROR',
                'Mặt hàng không phù hợp loại kế hoạch.'
            );
            return [
                'item_id' => chuoi_js($l['item_id']),
                'quantity' => thap_phan(so_luong($l['quantity'])),
                'unit_price' => tien(gia($l['unit_price']))
            ];
        }, $dong);
        if ($loai === 'PURCHASE' && $uoc_gia) {
            $bang_gia = BangGiaNccModel::danh_muc();
            foreach ($chuan as &$l) {
                foreach ($bang_gia as $m) {
                    if ($m['id'] !== $l['item_id']) {
                        continue;
                    }
                    if ($m['estimate']) {
                        $l['unit_price'] = $m['estimate']['unit_price'];
                        $l['price_estimate'] = $m['estimate'];
                    }
                    break;
                }
            }
            unset($l);
        }
        if ($loai === 'SALE') {
            $con = [];
            foreach (
                self::tat_ca('SELECT MaMatHang,SoLuong FROM ChiTietDonHang WHERE MaDonHang=?', [$ma_don])
                as $r
            ) {
                $con[(string) $r['item_id']] = so_luong((string) $r['quantity']);
            }
            $da_lap = self::tat_ca(
                'SELECT l.MaMatHang,l.SoLuong' .
                    ' FROM ChiTietKeHoachMuaBan l' .
                    ' JOIN KeHoachMuaBan p ON p.MaBanGhi=l.MaKeHoachKinhDoanh' .
                    " WHERE p.MaDonHang=? AND p.TrangThai NOT IN ('REJECTED','CANCELLED')" .
                    ($tru !== null ? ' AND p.MaBanGhi<>?' : ''),
                $tru !== null ? [$ma_don, (string) $tru] : [$ma_don]
            );
            foreach (array_merge($da_lap, $chuan) as $l) {
                $k = (string) $l['item_id'];
                $con[$k] = ($con[$k] ?? 0) - so_luong((string) $l['quantity']);
                xac_nhan_vuot($con[$k] < 0, $da_xac_nhan, 'Kế hoạch bán vượt số lượng đơn hàng.');
            }
        }
        return ['lines' => $chuan, 'total_amount' => tien(tong_tien($chuan))];
    }

    /**
     * Xác định và kiểm tra nguồn của kế hoạch (giống source()): $hien_co là dòng kế hoạch đang sửa / duyệt.
     * Trả về [type, supplier_id, customer_id, customer_order_id, production_plan_id, source_request_id, production_report_id, finished_report_id].
     */
    public static function nguon($b, ?array $hien_co = null): array
    {
        $loai = dau_tien($hien_co['type'] ?? null, $b['type'] ?? null);
        loi(!in_array($loai, ['PURCHASE', 'SALE'], true), 'VALIDATION_ERROR', 'Loại kế hoạch không hợp lệ.');
        if ($loai === 'PURCHASE') {
            loi(
                co_gia_tri($b['customer_id'] ?? null) ||
                    co_gia_tri($b['customer_order_id'] ?? null) ||
                    co_gia_tri($b['finished_report_id'] ?? null),
                'VALIDATION_ERROR',
                'Kế hoạch mua không chọn nguồn bán.'
            );
            $ma_yeu_cau = dau_tien(
                $hien_co['source_request_id'] ?? null,
                $b['source_request_id'] ?? null,
                null
            );
            $ma_ksx = dau_tien(
                $hien_co['production_plan_id'] ?? null,
                $b['production_plan_id'] ?? null,
                null
            );
            $ma_bao_cao = dau_tien(
                $hien_co['production_report_id'] ?? null,
                $b['production_report_id'] ?? null,
                null
            );
            if ($ma_yeu_cau !== null) {
                loi(!la_ma($ma_yeu_cau), 'VALIDATION_ERROR', 'Yêu cầu bổ sung nguyên vật liệu không hợp lệ.');
                $yc = self::mot(
                    'SELECT r.*,b.MaKeHoachSanXuat,b.TrangThai AS report_status,b.MucDichBaoCao,' .
                        'b.GuiBoPhanLapKeHoach' .
                        ' FROM PhieuYeuCauNhapXuat r' .
                        " JOIN BanBaoCaoSanXuat b ON b.MaBanGhi=r.MaBaoCaoSanXuat AND b.LoaiBaoCao='SAN_XUAT'" .
                        ' WHERE r.MaBanGhi=? FOR UPDATE',
                    [chuoi_js($ma_yeu_cau)]
                );
                loi(
                    !$yc ||
                        $yc['purpose'] !== 'MATERIAL_PURCHASE' ||
                        $yc['status'] !== 'PENDING' ||
                        $yc['report_status'] !== 'SUBMITTED' ||
                        $yc['report_purpose'] !== 'NHU_CAU' ||
                        !$yc['send_to_planner'],
                    'INVALID_STATE',
                    'Cần yêu cầu bổ sung từ báo cáo đã gửi và còn hiệu lực.',
                    409
                );
                $suy_ra = chuoi_js($yc['production_plan_id']);
                loi(
                    co_gia_tri($ma_ksx) && chuoi_js($ma_ksx) !== $suy_ra,
                    'VALIDATION_ERROR',
                    'Kế hoạch sản xuất không khớp yêu cầu bổ sung.'
                );
                $ma_ksx = $suy_ra;
                loi(
                    co_gia_tri($ma_bao_cao) &&
                        chuoi_js($ma_bao_cao) !== chuoi_js($yc['production_report_id']),
                    'VALIDATION_ERROR',
                    'Báo cáo không khớp yêu cầu nguồn.'
                );
                $ma_bao_cao = chuoi_js($yc['production_report_id']);
            }
            if ($ma_bao_cao !== null) {
                loi(!la_ma($ma_bao_cao), 'VALIDATION_ERROR', 'Báo cáo sản xuất không hợp lệ.');
                $bc = self::mot(
                    'SELECT MaBanGhi,MaKeHoachSanXuat,TrangThai,MucDichBaoCao,GuiBoPhanLapKeHoach' .
                        ' FROM BanBaoCaoSanXuat' .
                        " WHERE MaBanGhi=? AND LoaiBaoCao='SAN_XUAT' FOR UPDATE",
                    [chuoi_js($ma_bao_cao)]
                );
                loi(
                    !$bc ||
                        $bc['status'] !== 'SUBMITTED' ||
                        $bc['report_purpose'] !== 'NHU_CAU' ||
                        !$bc['send_to_planner'],
                    'INVALID_STATE',
                    'Báo cáo nguồn chưa gửi.',
                    409
                );
                loi(
                    co_gia_tri($ma_ksx) && chuoi_js($ma_ksx) !== chuoi_js($bc['production_plan_id']),
                    'VALIDATION_ERROR',
                    'Báo cáo không thuộc kế hoạch sản xuất nguồn.'
                );
                $ma_ksx = chuoi_js($bc['production_plan_id']);
            }
            // Kế hoạch mua nhập tay không có nguồn sản xuất; kế hoạch nhập từ báo cáo giữ việc kiểm tra nguồn.
            loi(
                $ma_ksx !== null && $ma_bao_cao === null && $ma_yeu_cau === null && !$hien_co,
                'VALIDATION_ERROR',
                'Import kế hoạch mua phải dựa trên báo cáo nhu cầu thực tế; nhập tay không chọn nguồn KHSX.'
            );
            if ($ma_ksx !== null) {
                loi(!la_ma($ma_ksx), 'VALIDATION_ERROR', 'Kế hoạch sản xuất không hợp lệ.');
                $ksx = self::mot(
                    'SELECT MaBanGhi,TrangThai FROM KeHoachSanXuat WHERE MaBanGhi=? FOR UPDATE',
                    [chuoi_js($ma_ksx)]
                );
                loi(
                    !$ksx || !in_array($ksx['status'], ['APPROVED', 'IN_PROGRESS'], true),
                    'INVALID_STATE',
                    'Kế hoạch sản xuất chưa duyệt hoặc đã kết thúc.',
                    409
                );
            }
            return [
                'type' => $loai,
                'supplier_id' => null,
                'customer_id' => null,
                'customer_order_id' => null,
                'production_plan_id' => $ma_ksx,
                'source_request_id' => $ma_yeu_cau,
                'production_report_id' => $ma_bao_cao,
                'finished_report_id' => null
            ];
        }
        $ma_bctp = dau_tien($hien_co['finished_report_id'] ?? null, $b['finished_report_id'] ?? null, null);
        $ma_don = co_gia_tri($b['customer_order_id'] ?? null)
            ? $b['customer_order_id']
            : $hien_co['customer_order_id'] ?? null;
        if (!co_gia_tri($ma_don) && $ma_bctp !== null) {
            $ma_don =
                self::mot(
                    'SELECT p.MaDonHang' .
                        ' FROM BanBaoCaoSanXuat r' .
                        ' JOIN KeHoachSanXuat p ON p.MaBanGhi=r.MaKeHoachSanXuat' .
                        " WHERE r.MaBanGhi=? AND r.LoaiBaoCao='THANH_PHAM'",
                    [chuoi_js($ma_bctp)]
                )['customer_order_id'] ?? null;
        }
        loi(
            !la_ma($ma_don) ||
                co_gia_tri($b['supplier_id'] ?? null) ||
                co_gia_tri($b['production_plan_id'] ?? null) ||
                co_gia_tri($b['source_request_id'] ?? null) ||
                co_gia_tri($b['production_report_id'] ?? null),
            'VALIDATION_ERROR',
            'Kế hoạch bán cần báo cáo thành phẩm của đơn hàng gốc; không chọn nguồn mua NVL.'
        );
        $don = self::mot('SELECT MaKhachHang,TrangThai FROM DonHang WHERE MaBanGhi=? FOR UPDATE', [
            chuoi_js($ma_don)
        ]);
        loi(
            !$don ||
                !in_array($don['status'], ['APPROVED', 'IN_PROGRESS'], true) ||
                (is_array($b) &&
                    array_key_exists('customer_id', $b) &&
                    chuoi_js($don['customer_id']) !== chuoi_js($b['customer_id'])),
            'INVALID_STATE',
            'Đơn hàng không hợp lệ hoặc chưa duyệt.',
            409
        );
        loi($ma_bctp === null && !$hien_co, 'VALIDATION_ERROR', 'Kế hoạch bán cần báo cáo thành phẩm nguồn.');
        if ($ma_bctp !== null) {
            loi(!la_ma($ma_bctp), 'VALIDATION_ERROR', 'Báo cáo thành phẩm không hợp lệ.');
            $bc = self::mot(
                'SELECT r.TrangThai,p.MaDonHang' .
                    ' FROM BanBaoCaoSanXuat r' .
                    ' JOIN KeHoachSanXuat p ON p.MaBanGhi=r.MaKeHoachSanXuat' .
                    " WHERE r.MaBanGhi=? AND r.LoaiBaoCao='THANH_PHAM' FOR UPDATE",
                [chuoi_js($ma_bctp)]
            );
            loi(
                !$bc ||
                    $bc['status'] !== 'SUBMITTED' ||
                    chuoi_js($bc['customer_order_id']) !== chuoi_js($ma_don),
                'INVALID_STATE',
                'Báo cáo thành phẩm chưa gửi hoặc không thuộc đơn hàng.',
                409
            );
        }
        return [
            'type' => $loai,
            'supplier_id' => null,
            'customer_id' => $don['customer_id'],
            'customer_order_id' => $ma_don,
            'production_plan_id' => null,
            'source_request_id' => null,
            'production_report_id' => null,
            'finished_report_id' => $ma_bctp
        ];
    }

    /**
     * Số lượng so với nguồn (giống validatePurchaseSource):
     *   bán  — không vượt thành phẩm báo cáo; lúc duyệt phải có đủ tồn đạt QC;
     *   mua  — không vượt nhu cầu của báo cáo / kế hoạch sản xuất nguồn.
     */
    public static function kiem_so_luong_nguon(
        array $nguon,
        array $dong,
        $tru = null,
        bool $dang_duyet = false,
        $da_xac_nhan = null
    ): void {
        $ma_tru = $tru !== null ? [(string) $tru] : [];
        $loai_tru = $tru !== null ? ' AND p.MaBanGhi<>?' : '';
        if ($nguon['type'] === 'SALE') {
            if (!co_gia_tri($nguon['finished_report_id'])) {
                return;
            }
            $bc = chuoi_js($nguon['finished_report_id']);
            $con = [];
            foreach (
                self::tat_ca(
                    'SELECT l.MaMatHang,o.SoLuong' .
                        ' FROM ChiTietLoBaoCaoSanXuat o' .
                        ' JOIN ChiTietLo l ON l.MaBanGhi=o.MaChiTietLo' .
                        ' WHERE ' .
                        self::pham_vi_bao_cao_ban('o'),
                    [$bc]
                )
                as $r
            ) {
                $con[(string) $r['item_id']] =
                    ($con[(string) $r['item_id']] ?? 0) + so_luong((string) $r['quantity']);
            }
            $da_lap = self::tat_ca(
                'SELECT l.MaMatHang,l.SoLuong' .
                    ' FROM ChiTietKeHoachMuaBan l' .
                    ' JOIN KeHoachMuaBan p ON p.MaBanGhi=l.MaKeHoachKinhDoanh' .
                    ' WHERE ' .
                    self::pham_vi_bao_cao_ban('p') .
                    " AND p.Kieu='SALE' AND p.TrangThai NOT IN ('REJECTED','CANCELLED')" .
                    $loai_tru .
                    ' FOR UPDATE',
                [$bc, ...$ma_tru]
            );
            foreach (array_merge($da_lap, $dong) as $r) {
                $k = (string) $r['item_id'];
                $con[$k] = ($con[$k] ?? 0) - so_luong((string) $r['quantity']);
                xac_nhan_vuot(
                    $con[$k] < 0,
                    $da_xac_nhan,
                    'Kế hoạch bán vượt lượng thành phẩm báo cáo nguồn.'
                );
            }
            if ($dang_duyet) {
                $ton = [];
                foreach (
                    self::tat_ca(
                        'SELECT l.MaMatHang,b.SoLuong' .
                            ' FROM ChiTietLoBaoCaoSanXuat o' .
                            ' JOIN ChiTietLo l ON l.MaBanGhi=o.MaChiTietLo' .
                            ' JOIN TonKho b ON b.MaChiTietLo=l.MaBanGhi' .
                            ' WHERE ' .
                            self::pham_vi_bao_cao_ban('o') .
                            " AND l.TrangThaiKiemTra IN ('PASSED','PARTIAL') AND b.NhomChatLuong='AVAILABLE'" .
                            ' AND (l.HanSuDung IS NULL' .
                            ' OR l.HanSuDung>=DATE(DATE_ADD(UTC_TIMESTAMP(),INTERVAL 7 HOUR)))' .
                            ' ORDER BY b.MaBanGhi FOR UPDATE',
                        [$bc]
                    )
                    as $r
                ) {
                    $ton[(string) $r['item_id']] =
                        ($ton[(string) $r['item_id']] ?? 0) + so_luong((string) $r['quantity'], false);
                }
                foreach ($dong as $r) {
                    loi(
                        so_luong((string) $r['quantity']) > ($ton[(string) $r['item_id']] ?? 0),
                        'INSUFFICIENT_STOCK',
                        'Thành phẩm nguồn chưa đạt QC, chưa nhập kho hoặc không đủ tồn đủ điều kiện.',
                        409
                    );
                }
            }
            return;
        }
        if ($nguon['type'] !== 'PURCHASE' || !co_gia_tri($nguon['production_plan_id'])) {
            return;
        }
        $ma_ksx = chuoi_js($nguon['production_plan_id']);
        $co_bao_cao = co_gia_tri($nguon['production_report_id']);
        $gioi_han = [];
        if ($co_bao_cao) {
            foreach (
                self::tat_ca(
                    'SELECT MaMatHang,GREATEST(SoLuongCan-SoLuongHienCo,0) AS SoLuong' .
                        ' FROM ChiTietBaoCaoSanXuat' .
                        " WHERE LoaiChiTiet='NHU_CAU' AND MaBaoCaoSanXuat=?",
                    [chuoi_js($nguon['production_report_id'])]
                )
                as $r
            ) {
                $gioi_han[(string) $r['item_id']] = so_luong((string) $r['quantity'], false);
            }
        } else {
            foreach (
                self::tat_ca(
                    'SELECT MaMatHang,SoLuongCan' .
                        ' FROM ChiTietKeHoachSanXuat' .
                        " WHERE LoaiChiTiet='NGUYEN_VAT_LIEU' AND MaKeHoachSanXuat=?",
                    [$ma_ksx]
                )
                as $r
            ) {
                $gioi_han[(string) $r['item_id']] = so_luong((string) $r['required_quantity']);
            }
        }
        // Khóa nguồn để hai người lập kế hoạch mua cùng lúc không vượt nhu cầu.
        if ($co_bao_cao) {
            foreach (
                self::tat_ca(
                    'SELECT l.MaMatHang,l.SoLuong' .
                        ' FROM ChiTietDonMuaHang l' .
                        ' JOIN DonMuaHang p ON p.MaBanGhi=l.MaDonMuaHang' .
                        " WHERE p.MaBaoCaoSanXuat=? AND p.LoaiNguonDonMua='REPORT'" .
                        " AND p.TrangThai<>'CANCELLED' FOR UPDATE",
                    [chuoi_js($nguon['production_report_id'])]
                )
                as $r
            ) {
                $gioi_han[(string) $r['item_id']] =
                    ($gioi_han[(string) $r['item_id']] ?? 0) - so_luong((string) $r['quantity']);
            }
        }
        $da_lap = self::tat_ca(
            'SELECT l.MaMatHang,l.SoLuong,p.MaBaoCaoSanXuat' .
                ' FROM ChiTietKeHoachMuaBan l' .
                ' JOIN KeHoachMuaBan p ON p.MaBanGhi=l.MaKeHoachKinhDoanh' .
                " WHERE p.MaKeHoachSanXuat=? AND p.Kieu='PURCHASE'" .
                " AND p.TrangThai NOT IN ('REJECTED','CANCELLED')" .
                $loai_tru .
                ' FOR UPDATE',
            [$ma_ksx, ...$ma_tru]
        );
        foreach ($da_lap as $r) {
            if (
                $co_bao_cao &&
                chuoi_js($r['production_report_id']) !== chuoi_js($nguon['production_report_id'])
            ) {
                continue;
            }
            $gioi_han[(string) $r['item_id']] =
                ($gioi_han[(string) $r['item_id']] ?? 0) - so_luong((string) $r['quantity']);
        }
        if (!$co_bao_cao && co_gia_tri($nguon['source_request_id'])) {
            $can = self::tat_ca(
                'SELECT MaMatHang,SoLuongCan' .
                    ' FROM ChiTietKeHoachSanXuat' .
                    " WHERE LoaiChiTiet='NGUYEN_VAT_LIEU' AND MaKeHoachSanXuat=?",
                [$ma_ksx]
            );
            if ($can) {
                $con = [];
                foreach ($can as $r) {
                    $con[(string) $r['item_id']] = so_luong((string) $r['required_quantity']);
                }
                foreach (array_merge($da_lap, $dong) as $r) {
                    $k = (string) $r['item_id'];
                    $con[$k] = ($con[$k] ?? 0) - so_luong((string) $r['quantity']);
                    xac_nhan_vuot(
                        $con[$k] < 0,
                        $da_xac_nhan,
                        'Tổng kế hoạch mua vượt nhu cầu của kế hoạch sản xuất.'
                    );
                }
            }
        }
        foreach ($dong as $l) {
            $k = (string) $l['item_id'];
            $gioi_han[$k] = ($gioi_han[$k] ?? 0) - so_luong((string) $l['quantity']);
            xac_nhan_vuot(
                $gioi_han[$k] < 0,
                $da_xac_nhan,
                'Kế hoạch mua vượt nhu cầu nguyên liệu của nguồn.'
            );
        }
    }

    /** Ngày dự kiến không ở quá khứ, không sau hạn sản xuất / giao hàng của đơn nguồn (planning-dates.businessDate). */
    public static function kiem_ngay_du_kien(array $nguon, $ngay): void
    {
        kiem_ngay($ngay, 'planned_date', true);
        $r = null;
        if ($nguon['type'] === 'PURCHASE' && co_gia_tri($nguon['production_plan_id'] ?? null)) {
            $r = self::mot(
                'SELECT p.NgayKetThuc,o.NgayGiaoChamNhat' .
                    ' FROM KeHoachSanXuat p' .
                    ' JOIN DonHang o ON o.MaBanGhi=p.MaDonHang' .
                    ' WHERE p.MaBanGhi=?',
                [chuoi_js($nguon['production_plan_id'])]
            );
        } elseif ($nguon['type'] === 'SALE' && co_gia_tri($nguon['customer_order_id'] ?? null)) {
            $r = self::mot('SELECT NgayGiaoChamNhat FROM DonHang WHERE MaBanGhi=?', [
                chuoi_js($nguon['customer_order_id'])
            ]);
        }
        if (!$r) {
            return;
        }
        $ngay_chuoi = fn($v) => substr(chuoi_js(phan_ngay($v)), 0, 10);
        $han = $ngay_chuoi($r['latest_delivery_date']);
        if (co_gia_tri($r['end_date'] ?? null) && strcmp($ngay_chuoi($r['end_date']), $han) < 0) {
            $han = $ngay_chuoi($r['end_date']);
        }
        loi(
            strcmp($ngay, $han) > 0,
            'DELIVERY_DEADLINE_EXCEEDED',
            'Ngày kế hoạch không được vượt hạn sản xuất / giao thành phẩm của đơn nguồn.'
        );
    }

    private static function them_dong($ma, array $dong): void
    {
        foreach ($dong as $l) {
            self::ghi(
                'INSERT INTO ChiTietKeHoachMuaBan (MaKeHoachKinhDoanh,MaMatHang,SoLuong,DonGia,' .
                    'BangGiaUocLuong)' .
                    ' VALUES (?,?,?,?,?)',
                [
                    (string) $ma,
                    $l['item_id'],
                    $l['quantity'],
                    $l['unit_price'],
                    isset($l['price_estimate']) ? ma_hoa_json($l['price_estimate']) : null
                ]
            );
        }
    }

    private static function nhat_ky(array $u, $ma, string $hanh_dong, $truoc, $sau): void
    {
        self::ghi(
            'INSERT INTO NhatKyHeThong (MaNguoiThucHien,LoaiTaiNguyen,MaTaiNguyen,HanhDong,' .
                'DuLieuTruoc,DuLieuSau,MaYeuCau)' .
                " VALUES (?,'business-plans',?,?,?,?,?)",
            [
                $u['id'],
                (string) $ma,
                $hanh_dong,
                $truoc === null ? null : ma_hoa_json($truoc),
                $sau === null ? null : ma_hoa_json($sau),
                ma_yeu_cau()
            ]
        );
    }

    private static function bao_vai_tro(
        string $vai_tro,
        $ma,
        string $tieu_de,
        string $noi_dung,
        string $khoa
    ): void {
        self::ghi(
            'INSERT INTO ThongBao (MaNguoiDung,TieuDeThongBao,NoiDung,LoaiTaiNguyen,MaTaiNguyen,' .
                'KhoaThongBao)' .
                " SELECT u.MaBanGhi,?,?, 'business-plans',?,?" .
                ' FROM NguoiDung u' .
                ' JOIN NguoiDungVaiTro ur ON ur.MaNguoiDung=u.MaBanGhi' .
                ' JOIN VaiTro r ON r.MaBanGhi=ur.MaVaiTro' .
                " WHERE u.TrangThai='ACTIVE' AND r.Ma=?" .
                ' ON DUPLICATE KEY UPDATE MaBanGhi=ThongBao.MaBanGhi',
            [$tieu_de, $noi_dung, (string) $ma, $khoa, $vai_tro]
        );
    }

    // ------------------------------------------------------------------ UC-04 lập

    public static function tao(array $u, $b): array
    {
        kiem_vai_tro($u, ['PLANNER']);
        kiem_xac_nhan_vuot($b);
        chi_cac_truong($b, [
            'confirm_plan_overage',
            'compensation_minute_id',
            'type',
            'supplier_id',
            'customer_id',
            'customer_order_id',
            'production_plan_id',
            'source_request_id',
            'production_report_id',
            'finished_report_id',
            'planned_date',
            'note',
            'lines'
        ]);
        kiem_ngay($b['planned_date'] ?? null, 'planned_date', true);
        if (array_key_exists('note', $b)) {
            kiem_chu($b['note'], 'note', 5000, false);
        }
        $xac_nhan = $b['confirm_plan_overage'] ?? null;
        $ma = self::giao_dich_ke_hoach(function () use ($u, $b, $xac_nhan) {
            $nguon = self::nguon($b);
            self::kiem_ngay_du_kien($nguon, $b['planned_date']);
            $du_lieu = self::kiem_dong(
                $nguon['type'],
                $b['lines'] ?? null,
                $nguon['customer_order_id'] === null ? null : chuoi_js($nguon['customer_order_id']),
                null,
                $xac_nhan
            );
            self::kiem_so_luong_nguon($nguon, $du_lieu['lines'], null, false, $xac_nhan);
            $bu = $b['compensation_minute_id'] ?? null;
            if (co_gia_tri($bu)) {
                loi(
                    $nguon['type'] !== 'PURCHASE' ||
                        co_gia_tri($nguon['production_report_id']) ||
                        co_gia_tri($nguon['source_request_id']) ||
                        co_gia_tri($nguon['production_plan_id']),
                    'VALIDATION_ERROR',
                    'Kế hoạch mua bù chỉ sử dụng biên bản làm nguồn.'
                );
                BienBanKiemKeModel::kiem_bu($bu, 'MATERIAL', $du_lieu['lines']);
            }
            $chu = null;
            if (co_gia_tri($nguon['customer_id'])) {
                $chu = self::mot('SELECT MaBanGhi,Ten FROM KhachHang WHERE MaBanGhi=? FOR UPDATE', [
                    chuoi_js($nguon['customer_id'])
                ]);
            } elseif (co_gia_tri($nguon['customer_order_id'])) {
                $chu = self::mot(
                    'SELECT c.MaBanGhi,c.Ten' .
                        ' FROM DonHang o' .
                        ' JOIN KhachHang c ON c.MaBanGhi=o.MaKhachHang' .
                        ' WHERE o.MaBanGhi=? FOR UPDATE',
                    [chuoi_js($nguon['customer_order_id'])]
                );
            }
            $chu ??= ['name' => 'NOIBO'];
            $theo_khach = co_gia_tri($nguon['customer_id']) || co_gia_tri($nguon['customer_order_id']);
            $stt = (int) self::mot(
                'SELECT COUNT(*) AS total' .
                    ' FROM KeHoachMuaBan b' .
                    ' LEFT JOIN DonHang o ON o.MaBanGhi=b.MaDonHang' .
                    ' WHERE b.Kieu=? AND ' .
                    ($theo_khach ? '(b.MaKhachHang=? OR o.MaKhachHang=?)' : '1=1'),
                $theo_khach ? [$nguon['type'], $chu['id'] ?? null, $chu['id'] ?? null] : [$nguon['type']]
            )['total'];
            $de_xuat = MaChungTuModel::ma(
                $nguon['type'] === 'PURCHASE' ? 'KHMUA' : 'KHBAN',
                $chu['name'],
                $stt + 1
            );
            $code = isset($chu['id'])
                ? MaChungTuModel::phan_biet_trung_ten('KeHoachMuaBan', $de_xuat, $chu['id'], 'KH')
                : $de_xuat;
            $ma = self::ghi(
                'INSERT INTO KeHoachMuaBan (Ma,Kieu,MaNhaCungCap,MaKhachHang,MaDonHang,' .
                    'MaKeHoachSanXuat,MaYeuCauNguon,MaBaoCaoSanXuat,MaBaoCaoThanhPham,NgayDuKien,GhiChu,' .
                    'TrangThai,MaNguoiTao,TongTien,PhienBan)' .
                    " VALUES (?,?,?,?,?,?,?,?,?,?,?,'PENDING_APPROVAL',?,?,1)",
                [
                    $code,
                    $nguon['type'],
                    $nguon['supplier_id'],
                    $nguon['customer_id'],
                    $nguon['customer_order_id'],
                    $nguon['production_plan_id'],
                    $nguon['source_request_id'],
                    $nguon['production_report_id'],
                    $nguon['finished_report_id'],
                    $b['planned_date'],
                    dau_tien($b['note'] ?? null, null),
                    $u['id'],
                    $du_lieu['total_amount']
                ]
            );
            if (co_gia_tri($bu)) {
                self::ghi('UPDATE KeHoachMuaBan SET MaBienBanBu=? WHERE MaBanGhi=?', [$bu, $ma]);
            }
            self::them_dong($ma, $du_lieu['lines']);
            self::nhat_ky($u, $ma, 'CREATE', null, [
                'code' => $code,
                'type' => $nguon['type'],
                'confirm_plan_overage' => $xac_nhan === true
            ]);
            self::bao_vai_tro(
                'DIRECTOR',
                $ma,
                "Kế hoạch $code chờ phê duyệt",
                "Xem kế hoạch $code tại UC-32.",
                "business-plan-$ma-pending-review"
            );
            return $ma;
        });
        return self::chi_tiet($u, $ma);
    }

    // ------------------------------------------------------------ UC-05.1 sửa

    public static function sua(array $u, $ma, $b): array
    {
        kiem_vai_tro($u, ['PLANNER']);
        kiem_xac_nhan_vuot($b);
        chi_cac_truong($b, [
            'confirm_plan_overage',
            'version',
            'supplier_id',
            'planned_date',
            'note',
            'lines'
        ]);
        loi(!is_int($b['version'] ?? null), 'VALIDATION_ERROR', 'Thiếu phiên bản kế hoạch.');
        loi(
            !array_intersect(['supplier_id', 'planned_date', 'note', 'lines'], array_keys($b)),
            'VALIDATION_ERROR',
            'Không có nội dung cần sửa.'
        );
        if (array_key_exists('planned_date', $b)) {
            kiem_ngay($b['planned_date'], 'planned_date', true);
        }
        if (array_key_exists('note', $b)) {
            kiem_chu($b['note'], 'note', 5000, false);
        }
        $xac_nhan = $b['confirm_plan_overage'] ?? null;
        self::giao_dich_ke_hoach(function () use ($u, $ma, $b, $xac_nhan) {
            $kh = self::doc($ma, true);
            kiem_phien_ban($kh, $b['version']);
            kiem_trang_thai($kh, ['PENDING_APPROVAL', 'REJECTED']);
            loi(
                co_gia_tri($b['supplier_id'] ?? null) && $kh['type'] !== 'PURCHASE',
                'VALIDATION_ERROR',
                'Không thể đổi nguồn kế hoạch bán.'
            );
            $nguon = self::nguon($b, $kh);
            $ngay = dau_tien($b['planned_date'] ?? null, phan_ngay($kh['planned_date']));
            self::kiem_ngay_du_kien($nguon, $ngay);
            $tong = $kh['total_amount'];
            if (!array_key_exists('lines', $b)) {
                self::kiem_so_luong_nguon(
                    $nguon,
                    self::tat_ca(
                        'SELECT MaMatHang,SoLuong FROM ChiTietKeHoachMuaBan WHERE MaKeHoachKinhDoanh=?',
                        [(string) $ma]
                    ),
                    $ma,
                    false,
                    $xac_nhan
                );
            } else {
                $du_lieu = self::kiem_dong(
                    $kh['type'],
                    $b['lines'],
                    $kh['customer_order_id'],
                    $ma,
                    $xac_nhan
                );
                self::kiem_so_luong_nguon($nguon, $du_lieu['lines'], $ma, false, $xac_nhan);
                $tong = $du_lieu['total_amount'];
                self::ghi('DELETE FROM ChiTietKeHoachMuaBan WHERE MaKeHoachKinhDoanh=?', [(string) $ma]);
                self::them_dong($ma, $du_lieu['lines']);
            }
            if (co_gia_tri($kh['MaBienBanBu'] ?? null)) {
                BienBanKiemKeModel::kiem_bu(
                    $kh['MaBienBanBu'],
                    'MATERIAL',
                    self::tat_ca(
                        'SELECT MaMatHang,SoLuong FROM ChiTietKeHoachMuaBan WHERE MaKeHoachKinhDoanh=?',
                        [(string) $ma]
                    ),
                    $ma
                );
            }
            self::ghi(
                'UPDATE KeHoachMuaBan' .
                    " SET MaNhaCungCap=?,NgayDuKien=?,GhiChu=?,TongTien=?,TrangThai='PENDING_APPROVAL'," .
                    'LyDoTuChoi=NULL,PhienBan=PhienBan+1' .
                    ' WHERE MaBanGhi=?',
                [
                    $nguon['supplier_id'],
                    $ngay,
                    array_key_exists('note', $b) ? dau_tien($b['note'], null) : $kh['note'],
                    $tong,
                    (string) $ma
                ]
            );
            self::nhat_ky($u, $ma, 'UPDATE', ['version' => $kh['version']], $b);
        });
        return self::chi_tiet($u, $ma);
    }

    // ------------------------------------------------------------- UC-32 duyệt

    public static function duyet(array $u, $ma, $b, $khoa): array
    {
        kiem_vai_tro($u, ['DIRECTOR']);
        kiem_xac_nhan_vuot($b);
        chi_cac_truong($b, ['confirm_plan_overage', 'version', 'decision', 'reason']);
        loi(
            !is_int($b['version'] ?? null) || !in_array($b['decision'] ?? null, ['APPROVE', 'REJECT'], true),
            'VALIDATION_ERROR',
            'Quyết định không hợp lệ.'
        );
        if ($b['decision'] === 'REJECT') {
            kiem_chu($b['reason'] ?? null, 'reason', 2000);
        }
        loi(
            !is_string($khoa) || do_dai($khoa) < 8 || do_dai($khoa) > 100,
            'VALIDATION_ERROR',
            'Cần Idempotency-Key hợp lệ.'
        );
        $bam = hash('sha256', ma_hoa_json(array_merge(['id' => (string) $ma], $b)));
        $xac_nhan = $b['confirm_plan_overage'] ?? null;
        return self::giao_dich_ke_hoach(
            fn() => self::chong_lap($u, 'business-plan-review', $khoa, $bam, function () use (
                $u,
                $ma,
                $b,
                $xac_nhan
            ) {
                $kh = self::doc($ma, true);
                kiem_phien_ban($kh, $b['version']);
                kiem_trang_thai($kh, ['PENDING_APPROVAL']);
                if ($b['decision'] === 'APPROVE') {
                    $nguon = self::nguon([], $kh);
                    self::kiem_ngay_du_kien($nguon, phan_ngay($kh['planned_date']));
                    $dong = self::tat_ca(
                        'SELECT MaMatHang,SoLuong,DonGia' .
                            ' FROM ChiTietKeHoachMuaBan' .
                            ' WHERE MaKeHoachKinhDoanh=?',
                        [(string) $ma]
                    );
                    self::kiem_dong(
                        $kh['type'],
                        array_map(
                            fn($l) => [
                                'item_id' => (string) $l['item_id'],
                                'quantity' => (string) $l['quantity'],
                                'unit_price' => (string) $l['unit_price']
                            ],
                            $dong
                        ),
                        $kh['customer_order_id'],
                        $ma,
                        $xac_nhan,
                        false
                    );
                    self::kiem_so_luong_nguon($nguon, $dong, $ma, true, $xac_nhan);
                }
                $trang_thai = $b['decision'] === 'APPROVE' ? 'APPROVED' : 'REJECTED';
                if ($trang_thai === 'APPROVED' && $kh['type'] === 'PURCHASE') {
                    self::bao_vai_tro(
                        'PURCHASER',
                        $ma,
                        'Kế hoạch mua ' . $kh['code'] . ' đã duyệt',
                        'Lập đơn mua nguyên vật liệu theo kế hoạch ' . $kh['code'] . '.',
                        "buy-plan-$ma-approved"
                    );
                }
                $ly_do = $trang_thai === 'REJECTED' ? cat_trang($b['reason']) : null;
                self::ghi(
                    'UPDATE KeHoachMuaBan' .
                        ' SET TrangThai=?,MaNguoiDuyet=?,NgayDuyet=UTC_TIMESTAMP(6),LyDoTuChoi=?,' .
                        'PhienBan=PhienBan+1' .
                        ' WHERE MaBanGhi=?',
                    [$trang_thai, $u['id'], $ly_do, (string) $ma]
                );
                // UC-32 bước 6 / 5.1: báo kết quả duyệt (kèm lý do khi từ chối) cho người lập kế hoạch.
                self::ghi(
                    'INSERT INTO ThongBao (MaNguoiDung,TieuDeThongBao,NoiDung,LoaiTaiNguyen,MaTaiNguyen,' .
                        'KhoaThongBao)' .
                        " VALUES (?,?,?,'business-plans',?,?)" .
                        ' ON DUPLICATE KEY UPDATE MaBanGhi=ThongBao.MaBanGhi',
                    [
                        (string) $kh['created_by'],
                        'Kế hoạch ' .
                        $kh['code'] .
                        ': ' .
                        ($trang_thai === 'APPROVED' ? 'đã duyệt' : 'bị từ chối'),
                        $trang_thai === 'REJECTED'
                            ? 'Lý do: ' . $ly_do
                            : 'Kế hoạch đã được Ban giám đốc phê duyệt.',
                        (string) $ma,
                        "business-plan-$ma-review-" . $kh['version']
                    ]
                );
                self::nhat_ky(
                    $u,
                    $ma,
                    'REVIEW',
                    ['status' => $kh['status']],
                    [
                        'status' => $trang_thai,
                        'reason' => dau_tien($b['reason'] ?? null, null),
                        'confirm_plan_overage' => $xac_nhan === true
                    ]
                );
                return self::chi_tiet($u, $ma);
            })
        );
    }

    // ------------------------------------------------------------- UC-05.2 xóa

    public static function xoa(array $u, $ma, $b): array
    {
        kiem_vai_tro($u, ['PLANNER']);
        chi_cac_truong($b ?: [], ['version']);
        loi(!is_int($b['version'] ?? null), 'VALIDATION_ERROR', 'Thiếu phiên bản kế hoạch.');
        self::giao_dich_ke_hoach(function () use ($u, $ma, $b) {
            $kh = self::doc($ma, true);
            kiem_phien_ban($kh, $b['version']);
            kiem_trang_thai($kh, ['PENDING_APPROVAL', 'REJECTED']);
            self::ghi('DELETE FROM ChiTietKeHoachMuaBan WHERE MaKeHoachKinhDoanh=?', [(string) $ma]);
            self::ghi('DELETE FROM KeHoachMuaBan WHERE MaBanGhi=?', [(string) $ma]);
            self::nhat_ky($u, $ma, 'DELETE', $kh, null);
        });
        return ['id' => (string) $ma, 'deleted' => true];
    }
}
