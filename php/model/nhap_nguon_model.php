<?php
// =============================================================================
// NHẬP TỪ CHỨNG TỪ NGUỒN: điền sẵn form từ chứng từ đã có (giống src/shared/SourceImportService.js).
//   production-plans  ← đơn hàng đã tiếp nhận (phần thành phẩm chưa lập kế hoạch)
//   purchase-orders   ← kế hoạch mua đã duyệt
//   lots              ← đơn mua còn chờ nhận (phần chưa có lô / chưa thực kiểm)
// Chỉ đọc dữ liệu; khi lưu, form vẫn được kiểm tra lại với nguồn hiện tại.
//   finished-reports  ← kế hoạch sản xuất đã duyệt (các lô đã nhập từng đợt)
//   production-reports ← kế hoạch sản xuất đã duyệt (nhu cầu nguyên vật liệu)
//   stock-requests    ← nguồn của yêu cầu nhập/xuất kho (phần còn lại chưa yêu cầu, tồn khả dụng, bằng chứng kiểm kê)
// =============================================================================

class NhapNguonModel extends ModelCoSo
{
    /** Kế hoạch mua đã duyệt chưa có đơn mua (ô chọn nguồn của đơn mua). */
    public static function ke_hoach_mua_cho_dat(array $u): array
    {
        kiem_vai_tro($u, ['PURCHASER']);
        return array_map(
            fn($r) => array_merge($r, ['id' => (string) $r['id'], 'name' => $r['code']]),
            self::tat_ca(
                'SELECT p.MaBanGhi,p.Ma' .
                    ' FROM KeHoachMuaBan p' .
                    " WHERE p.Kieu='PURCHASE' AND p.TrangThai='APPROVED' AND NOT EXISTS(SELECT 1" .
                    ' FROM DonMuaHang o' .
                    ' WHERE o.MaKeHoachKinhDoanh=p.MaBanGhi)' .
                    ' ORDER BY p.MaBanGhi DESC' .
                    ' LIMIT 100'
            )
        );
    }

    /** Chỉ giữ dòng có số lượng còn lại > 0. */
    private static function con_lai(array $dong): array
    {
        return array_values(array_filter($dong, fn($r) => so_luong((string) $r['quantity'], false) > 0));
    }

    public static function xem_truoc(array $u, string $dich, array $q): array
    {
        chi_cac_truong($q, [
            'source_id',
            'purpose',
            'production_source_mode',
            'workshop_id',
            'warehouse_id',
            'workflow_source',
            'sale_plan_id'
        ]);
        $ma = $q['source_id'] ?? null;
        loi(
            !la_ma($ma) &&
                !(
                    $dich === 'stock-requests' &&
                    ($q['workflow_source'] ?? null) === 'true' &&
                    ($q['purpose'] ?? null) === 'PURCHASE_RECEIPT' &&
                    preg_match('/^ORDER:[1-9]\d*$/', chuoi_js($ma))
                ),
            'VALIDATION_ERROR',
            'Chọn chứng từ nguồn.'
        );
        if (array_key_exists('workflow_source', $q)) {
            loi(
                $dich !== 'stock-requests' || $q['workflow_source'] !== 'true',
                'VALIDATION_ERROR',
                'Nguồn luồng nhập/xuất không hợp lệ.'
            );
            // Form chọn theo luồng: đổi lựa chọn (KHSX / kế hoạch / báo cáo) ra chứng từ nguồn rồi xem trước như thường.
            $nguon = NguonYeuCauKhoModel::quy_doi(
                $u,
                $q['purpose'] ?? null,
                $ma,
                $q['workshop_id'] ?? null,
                $q['sale_plan_id'] ?? null
            );
            $truong = match ($q['purpose'] ?? null) {
                'PURCHASE_RECEIPT' => 'purchase_order_id',
                'SALE_ISSUE' => 'business_plan_id',
                'PRODUCTION_ISSUE' => 'production_plan_id',
                default => 'production_report_id'
            };
            $kq = self::xem_truoc(
                $u,
                $dich,
                array_merge(
                    [
                        'source_id' => $nguon[$truong] ?? null,
                        'purpose' => $q['purpose'] ?? null,
                        'production_source_mode' => $nguon['production_source_mode'],
                        'workshop_id' => $q['workshop_id'] ?? null
                    ],
                    co_gia_tri($q['warehouse_id'] ?? null) ? ['warehouse_id' => $q['warehouse_id']] : []
                )
            );
            $kq['workflow_source_id'] = chuoi_js($ma);
            $kq['source_lots'] = NguonYeuCauKhoModel::lo_nguon(
                array_merge(['purpose' => $q['purpose'] ?? null], $nguon)
            );
            return $kq;
        }

        if ($dich === 'finished-reports') {
            kiem_vai_tro($u, ['WORKSHOP_OWNER']);
            $kh = KeHoachSanXuatModel::chi_tiet($u, $ma);
            kiem_trang_thai($kh, ['APPROVED', 'IN_PROGRESS']);
            $lo = self::tat_ca(
                'SELECT l.MaMatHang,l.Ma AS lot_code,l.SoLuongNhan AS SoLuong,l.NgaySanXuat,' .
                    'l.HanSuDung' .
                    ' FROM ChiTietLo l' .
                    ' JOIN PhieuYeuCauNhapXuat r ON r.MaBanGhi=l.MaYeuCauNhapThanhPham' .
                    " WHERE l.MaKeHoachSanXuat=? AND (r.TrangThai<>'CANCELLED' OR EXISTS(SELECT 1" .
                    ' FROM PhieuKho d' .
                    ' WHERE d.MaYeuCauKho=r.MaBanGhi))' .
                    ' ORDER BY l.MaBanGhi',
                [(string) $ma]
            );
            return [
                'production_plan_id' => (string) $ma,
                'source_code' => $kh['code'],
                'outputs' => array_map(
                    fn($l) => array_merge($l, [
                        'item_id' => (string) $l['item_id'],
                        'manufactured_date' => phan_ngay($l['manufactured_date']),
                        'expiry_date' => phan_ngay($l['expiry_date'])
                    ]),
                    $lo
                ),
                'warnings' => [
                    'Đã lấy các dòng lô từ từng đợt nhập. Giữ nguyên các dòng này; chỉ thêm thành phẩm thực tế chưa ghi nhận. Nhập nguyên vật liệu thực dùng và xác nhận hoàn tất toàn bộ trước khi gửi tổng kết.'
                ]
            ];
        }
        if ($dich === 'production-reports') {
            kiem_vai_tro($u, ['WORKSHOP_OWNER']);
            $kh = KeHoachSanXuatModel::chi_tiet($u, $ma);
            kiem_trang_thai($kh, ['APPROVED', 'IN_PROGRESS']);
            return [
                'source_code' => $kh['code'],
                'production_plan_id' => (string) $ma,
                'workshop_id' => $kh['workshop_id'],
                'lines' => array_map(
                    fn($l) => [
                        'item_id' => $l['item_id'],
                        'item_name' => $l['item_name'],
                        'required_quantity' => $l['required_quantity']
                    ],
                    $kh['materials']
                ),
                'warnings' => [
                    'nguyên vật liệu đã gồm dự phòng của kế hoạch; không cộng thêm 10%. Có thể sửa theo nhu cầu thực tế.'
                ]
            ];
        }
        if ($dich === 'production-plans') {
            kiem_vai_tro($u, ['PLANNER']);
            $don = DonHangModel::chi_tiet($u, $ma);
            kiem_trang_thai($don, ['RECEIVED', 'APPROVED', 'IN_PROGRESS']);
            $da_lap = [];
            foreach (
                self::tat_ca(
                    'SELECT l.MaMatHang,l.SoLuong' .
                        ' FROM ChiTietKeHoachSanXuat l' .
                        ' JOIN KeHoachSanXuat p ON p.MaBanGhi=l.MaKeHoachSanXuat' .
                        " WHERE l.LoaiChiTiet='THANH_PHAM' AND p.MaDonHang=? AND p.TrangThai<>'CANCELLED'",
                    [(string) $ma]
                )
                as $r
            ) {
                $da_lap[(string) $r['item_id']] =
                    ($da_lap[(string) $r['item_id']] ?? 0) + so_luong((string) $r['quantity'], false);
            }
            return [
                'source_code' => $don['code'],
                'customer_order_id' => (string) $ma,
                'customer_name' => $don['customer_name'],
                'recipient_name' => $don['recipient_name'],
                'recipient_phone' => $don['recipient_phone'],
                'delivery_address' => $don['delivery_address'],
                'latest_delivery_date' => $don['latest_delivery_date'],
                'customer_note' => $don['note'],
                'order_lines' => $don['lines'],
                'outputs' => self::con_lai(
                    array_map(
                        fn($l) => [
                            'item_id' => (string) $l['item_id'],
                            'item_name' => $l['item_name'],
                            'quantity' => thap_phan(
                                max(
                                    0,
                                    so_luong((string) $l['quantity'], false) -
                                        ($da_lap[(string) $l['item_id']] ?? 0)
                                )
                            )
                        ],
                        $don['lines']
                    )
                ),
                'warnings' => ['Chọn xưởng, thời gian và nguyên vật liệu trước khi lưu.']
            ];
        }
        if ($dich === 'purchase-orders') {
            kiem_vai_tro($u, ['PURCHASER']);
            $kh = KeHoachMuaBanModel::chi_tiet($u, $ma);
            loi(
                $kh['type'] !== 'PURCHASE' || $kh['status'] !== 'APPROVED',
                'PURCHASE_APPROVAL_REQUIRED',
                'Chỉ chọn kế hoạch mua nguyên vật liệu đã được phê duyệt.',
                409
            );
            return [
                'source_code' => $kh['code'],
                'business_plan_id' => (string) $ma,
                'expected_delivery_date' => $kh['planned_date'],
                'lines' => array_map(
                    fn($l) => [
                        'item_id' => (string) $l['item_id'],
                        'item_name' => $l['item_name'],
                        'business_plan_line_id' => (string) $l['id'],
                        'quantity' => $l['quantity'],
                        'unit_price' => $l['unit_price']
                    ],
                    $kh['lines']
                ),
                'warnings' => [
                    'Số lượng và ngày nhận theo kế hoạch đã duyệt. Chọn nhà cung cấp cho từng nguyên vật liệu.'
                ]
            ];
        }
        if ($dich === 'lots') {
            kiem_vai_tro($u, ['WAREHOUSE_MANAGER']);
            $don = self::mot(
                'SELECT MaBanGhi,Ma' .
                    ' FROM DonMuaHang' .
                    " WHERE MaBanGhi=? AND TrangThai IN ('PENDING','PARTIALLY_RECEIVED')",
                [(string) $ma]
            );
            loi(!$don, 'NOT_FOUND', 'Đơn mua không còn chờ nhận.', 404);
            $dong = self::tat_ca(
                'SELECT p.MaBanGhi,i.Ten AS item_name,p.MaNhaCungCap,s.Ten AS supplier_name,p.SoLuong,' .
                    'COALESCE((SELECT SUM(l.SoLuongNhan)' .
                    ' FROM ChiTietLo l' .
                    ' WHERE l.MaChiTietDonMuaHang=p.MaBanGhi),0) AS received,' .
                    'COALESCE((SELECT SUM(IF(x.MaLo IS NULL,x.ThucNhan,x.SoLoi))' .
                    ' FROM ThucKiemKeHoachMua x' .
                    ' WHERE x.MaDongDonMua=p.MaBanGhi),0) AS checked' .
                    ' FROM ChiTietDonMuaHang p' .
                    ' JOIN MatHang i ON i.MaBanGhi=p.MaMatHang' .
                    ' LEFT JOIN NhaCungCap s ON s.MaBanGhi=p.MaNhaCungCap' .
                    ' WHERE p.MaDonMuaHang=?',
                [(string) $ma]
            );
            return [
                'source_code' => $don['code'],
                'purchase_order_id' => (string) $ma,
                'lines' => self::con_lai(
                    array_map(function ($l) {
                        $da_ghi =
                            so_luong((string) $l['received'], false) +
                            so_luong((string) $l['checked'], false);
                        return [
                            'item_id' => (string) $l['id'],
                            'purchase_order_line_id' => (string) $l['id'],
                            'item_name' => $l['item_name'],
                            'supplier_id' => $l['supplier_id'] === null ? null : (string) $l['supplier_id'],
                            'supplier_name' => $l['supplier_name'],
                            'ordered_quantity' => $l['quantity'],
                            'already_recorded_quantity' => thap_phan($da_ghi),
                            'quantity' => thap_phan(
                                max(0, so_luong((string) $l['quantity'], false) - $da_ghi)
                            )
                        ];
                    }, $dong)
                ),
                'warnings' => [
                    'Chỉ hiển thị phần đơn mua chưa có lô hoặc kết quả thực kiểm. Phần lỗi đã ghi nhận không được nhận lại như hàng mới. Tồn chỉ tăng khi ghi phiếu nhập.'
                ]
            ];
        }
        loi($dich !== 'stock-requests', 'NOT_FOUND', 'Không có luồng nhập nguồn này.', 404);
        return self::nguon_yeu_cau_kho($u, $ma, $q);
    }

    /** Cộng dồn số lượng theo mặt hàng. */
    private static function cong(array $dong): array
    {
        $tong = [];
        foreach ($dong as $r) {
            $tong[chuoi_js($r['item_id'])] =
                ($tong[chuoi_js($r['item_id'])] ?? 0) + so_luong(chuoi_js($r['quantity']), false);
        }
        return $tong;
    }

    /**
     * Dòng điền sẵn cho form yêu cầu nhập/xuất: phần nguồn còn lại chưa được yêu cầu; xuất NVL theo kho đã chọn không vượt tồn khả dụng;
     * xuất bán kèm bằng chứng tồn từng lô / vị trí và kết quả kiểm kê gần nhất. Chỉ đọc (giao dịch được hoàn tác).
     */
    private static function nguon_yeu_cau_kho(array $u, $ma, array $q): array
    {
        kiem_vai_tro($u, ['WORKSHOP_OWNER']);
        $muc_dich = $q['purpose'] ?? null;
        $che_do = dau_tien($q['production_source_mode'] ?? null, 'REPORT');
        loi(
            !in_array($che_do, ['REPORT', 'PLAN'], true) ||
                ($che_do === 'PLAN' && $muc_dich !== 'PRODUCTION_ISSUE'),
            'VALIDATION_ERROR',
            'Nguồn xuất nguyên vật liệu không hợp lệ.'
        );
        $dn = NguonYeuCauKhoModel::dinh_nghia($muc_dich, $che_do);
        loi(!$dn, 'VALIDATION_ERROR', 'Chọn loại nhập/xuất.');
        $xuong = $q['workshop_id'] ?? null;
        if (in_array($muc_dich, ['PRODUCTION_ISSUE', 'PRODUCTION_RECEIPT', 'MATERIAL_PURCHASE'], true)) {
            $nguon =
                $che_do === 'PLAN'
                    ? KeHoachSanXuatModel::chi_tiet($u, $ma)
                    : ($muc_dich === 'PRODUCTION_RECEIPT'
                        ? BaoCaoThanhPhamModel::chi_tiet($u, $ma)
                        : BaoCaoSanXuatModel::chi_tiet($u, $ma));
            $xuong = $nguon['workshop_id'];
        }
        loi(
            !la_ma($xuong) || !in_array(chuoi_js($xuong), $u['workshop_ids'], true),
            'FORBIDDEN',
            'Nguồn ngoài xưởng được giao.',
            403
        );
        $kho = $q['warehouse_id'] ?? null;
        if (co_gia_tri($kho)) {
            loi(!la_ma($kho), 'VALIDATION_ERROR', 'Kho không hợp lệ.');
        }
        $c = csdl();
        $c->beginTransaction();
        try {
            $tt = NguonYeuCauKhoModel::nap($muc_dich, $ma, $xuong, $che_do);
            $theo_kh =
                in_array($muc_dich, ['PRODUCTION_ISSUE', 'PRODUCTION_RECEIPT'], true) &&
                !($muc_dich === 'PRODUCTION_RECEIPT' && ($tt['source']['KieuThanhPham'] ?? null) === 'PART');
            if ($muc_dich === 'SALE_ISSUE') {
                $bc = BaoCaoThanhPhamModel::chi_tiet($u, $tt['source']['finished_report_id']);
                loi(
                    chuoi_js($bc['workshop_id']) !== chuoi_js($xuong),
                    'FORBIDDEN',
                    'Báo cáo thành phẩm ngoài xưởng được chọn.',
                    403
                );
            }
            $cot = NguonYeuCauKhoModel::COT_NGUON[$theo_kh ? 'production_plan_id' : $dn['field']];
            $da_yeu_cau = self::cong(
                self::tat_ca(
                    'SELECT l.MaMatHang,l.SoLuong' .
                        ' FROM ChiTietPhieuYeuCauNhapXuat l' .
                        ' JOIN PhieuYeuCauNhapXuat r ON r.MaBanGhi=l.MaYeuCauKho' .
                        " WHERE r.$cot=? AND r.PhuongThuc=? AND r.TrangThai<>'CANCELLED'",
                    [$theo_kh ? chuoi_js($tt['source']['production_plan_id']) : chuoi_js($ma), $muc_dich]
                )
            );
            $tran = $tt['limits'];
            $bang_chung = [];
            $canh_bao = [];
            if ($muc_dich === 'PURCHASE_RECEIPT') {
                $tran = self::cong(
                    self::tat_ca(
                        'SELECT l.MaMatHang,q.SoLuongDat AS SoLuong' .
                            ' FROM ChiTietLo l' .
                            ' JOIN ChiTietKetQuaKiemTraQCAC q ON q.MaChiTietLo=l.MaBanGhi' .
                            ' JOIN ChiTietDonMuaHang p ON p.MaBanGhi=l.MaChiTietDonMuaHang' .
                            ' WHERE p.MaDonMuaHang=?',
                        [chuoi_js($ma)]
                    )
                );
                $canh_bao[] = 'Chỉ lấy lượng nguyên vật liệu đã đạt QC và chưa được yêu cầu nhập.';
            }
            $dong = [];
            foreach ($tran as $hang => $toi_da) {
                $n = $toi_da - ($da_yeu_cau[(string) $hang] ?? 0);
                if ($n > 0) {
                    $dong[] = ['item_id' => (string) $hang, 'quantity' => thap_phan($n)];
                }
            }
            $giu_cho =
                'COALESCE((SELECT SUM(a.SoLuong-a.SoLuongDaGhi)' .
                ' FROM PhanCongKho a' .
                ' JOIN CongViec t ON t.MaBanGhi=a.MaCongViec' .
                ' WHERE a.MaChiTietLo=b.MaChiTietLo AND a.MaViTriKho=b.MaViTriKho' .
                " AND a.NhomChatLuong='AVAILABLE' AND t.LoaiCongViec='WAREHOUSE_OUT'" .
                " AND t.TrangThai<>'CANCELLED'),0) AS reserved";
            if ($muc_dich === 'PRODUCTION_ISSUE' && co_gia_tri($kho)) {
                $co = [];
                foreach (
                    self::tat_ca(
                        "SELECT l.MaMatHang,b.SoLuong,$giu_cho FROM TonKho b" .
                            ' JOIN ChiTietLo l ON l.MaBanGhi=b.MaChiTietLo' .
                            ' JOIN ViTriKho loc ON loc.MaBanGhi=b.MaViTriKho' .
                            ' JOIN Kho w ON w.MaBanGhi=loc.MaKho' .
                            " WHERE loc.MaKho=? AND b.NhomChatLuong='AVAILABLE'" .
                            " AND l.TrangThaiKiemTra IN ('PASSED','PARTIAL') AND (l.HanSuDung IS NULL" .
                            ' OR l.HanSuDung>=?) AND loc.ConHoatDong=1 AND w.ConHoatDong=1',
                        [chuoi_js($kho), hom_nay()]
                    )
                    as $s
                ) {
                    $n = so_luong((string) $s['quantity'], false) - so_luong((string) $s['reserved'], false);
                    if ($n > 0) {
                        $co[(string) $s['item_id']] = ($co[(string) $s['item_id']] ?? 0) + $n;
                    }
                }
                foreach ($dong as &$l) {
                    $l['required_quantity'] = $l['quantity'];
                    $l['available_quantity'] = thap_phan($co[$l['item_id']] ?? 0);
                    if (so_luong($l['quantity'], false) > so_luong($l['available_quantity'], false)) {
                        $l['quantity'] = $l['available_quantity'];
                    }
                }
                unset($l);
                $canh_bao[] =
                    'Lượng xuất gợi ý bằng nhu cầu còn lại nhưng không vượt tồn khả dụng của kho đã chọn; đã trừ phần giữ chỗ, hàng lỗi, cách ly và hết hạn.';
            }
            if ($muc_dich === 'SALE_ISSUE') {
                loi(
                    !co_gia_tri($tt['source']['finished_report_id'] ?? null),
                    'SOURCE_REQUIRED',
                    'Kế hoạch bán chưa có báo cáo thành phẩm nguồn.',
                    409
                );
                $co = [];
                $ton = self::tat_ca(
                    'SELECT l.MaBanGhi AS MaChiTietLo,l.MaMatHang,l.Ma AS lot_code,l.TrangThaiKiemTra,' .
                        "b.MaViTriKho,b.SoLuong,loc.MaKho,$giu_cho FROM ChiTietLoBaoCaoSanXuat o" .
                        ' JOIN ChiTietLo l ON l.MaBanGhi=o.MaChiTietLo' .
                        ' JOIN TonKho b ON b.MaChiTietLo=l.MaBanGhi' .
                        ' JOIN ViTriKho loc ON loc.MaBanGhi=b.MaViTriKho' .
                        ' JOIN Kho w ON w.MaBanGhi=loc.MaKho' .
                        ' WHERE ' .
                        KeHoachMuaBanModel::pham_vi_bao_cao_ban('o') .
                        " AND b.NhomChatLuong='AVAILABLE' AND l.TrangThaiKiemTra IN ('PASSED','PARTIAL') AND (l.HanSuDung IS NULL OR l.HanSuDung>=DATE(DATE_ADD(UTC_TIMESTAMP(),INTERVAL 7 HOUR))) AND loc.ConHoatDong=1 AND w.ConHoatDong=1" .
                        (co_gia_tri($kho) ? ' AND loc.MaKho=?' : ''),
                    [
                        chuoi_js($tt['source']['finished_report_id']),
                        ...co_gia_tri($kho) ? [chuoi_js($kho)] : []
                    ]
                );
                foreach ($ton as $s) {
                    $n = so_luong((string) $s['quantity'], false) - so_luong((string) $s['reserved'], false);
                    if ($n <= 0) {
                        continue;
                    }
                    $co[(string) $s['item_id']] = ($co[(string) $s['item_id']] ?? 0) + $n;
                    $kiem = self::mot(
                        'SELECT sw.MaBanGhi AS MaKhoKiemKe,s.Ma,sw.TrangThaiBienBan,s.TrangThai,' .
                            'sl.SoLuongThucTe,sl.TrangThaiXuLy' .
                            ' FROM ChiTietPhieuKiemKe sl' .
                            ' JOIN PhieuKiemKe sw ON sw.MaBanGhi=sl.MaKhoKiemKe' .
                            ' JOIN DotKiemKe s ON s.MaBanGhi=sw.MaDotKiemKe' .
                            " WHERE sl.MaChiTietLo=? AND sl.MaViTriKho=? AND sl.NhomChatLuong='AVAILABLE'" .
                            " AND s.LoaiDot='COUNT'" .
                            ' ORDER BY s.MaBanGhi DESC' .
                            ' LIMIT 1',
                        [(string) $s['lot_id'], (string) $s['location_id']]
                    );
                    $bang_chung[] = array_merge($s, [
                        'lot_id' => (string) $s['lot_id'],
                        'item_id' => (string) $s['item_id'],
                        'location_id' => (string) $s['location_id'],
                        'warehouse_id' => (string) $s['warehouse_id'],
                        'available_quantity' => thap_phan($n),
                        'stocktake' => $kiem ?: null
                    ]);
                }
                foreach ($dong as &$l) {
                    $n = $co[$l['item_id']] ?? 0;
                    if (so_luong($l['quantity'], false) > $n) {
                        $l['quantity'] = thap_phan($n);
                    }
                }
                unset($l);
                $canh_bao[] =
                    'Đối chiếu báo cáo thành phẩm, QC và tồn sau điều chỉnh kiểm kê. Nếu chưa có kiểm kê, không tạo số đếm giả.';
            }
            if (
                co_gia_tri($kho) &&
                (int) self::mot(
                    'SELECT COUNT(*) AS total' .
                        ' FROM PhieuKiemKe w' .
                        ' JOIN DotKiemKe s ON s.MaBanGhi=w.MaDotKiemKe' .
                        " WHERE w.MaKho=? AND s.LoaiDot='COUNT' AND w.TrangThai IN ('COUNTING','COMPLETED')" .
                        " AND s.TrangThai<>'CLOSED'",
                    [chuoi_js($kho)]
                )['total']
            ) {
                $canh_bao[] = 'Kho đang khóa kiểm kê: chưa thể phân công/ghi phiếu.';
            }
            $ten = [];
            if ($dong) {
                foreach (
                    self::tat_ca(
                        'SELECT MaBanGhi,Ten FROM MatHang WHERE MaBanGhi IN (' . self::dau_hoi($dong) . ')',
                        array_column($dong, 'item_id')
                    )
                    as $h
                ) {
                    $ten[(string) $h['id']] = $h['name'];
                }
            }
            $kq = [
                'source_code' => $tt['source']['code'],
                'purpose' => $muc_dich,
                $dn['field'] => chuoi_js($ma),
                'production_source_mode' => $che_do,
                'workshop_id' => chuoi_js($xuong),
                'finished_report_id' => co_gia_tri($tt['source']['finished_report_id'] ?? null)
                    ? (string) $tt['source']['finished_report_id']
                    : null
            ];
            $kq['lines'] = array_map(function ($l) use ($ten) {
                if (isset($ten[$l['item_id']])) {
                    $l['item_name'] = $ten[$l['item_id']];
                }
                return $l;
            }, array_values(array_filter($dong, fn($l) => so_luong($l['quantity'], false) > 0)));
            $kq['evidence'] = $bang_chung;
            $kq['warnings'] = $canh_bao;
            return $kq;
        } finally {
            if ($c->inTransaction()) {
                $c->rollBack();
            }
        }
    }
}
