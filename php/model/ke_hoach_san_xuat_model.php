<?php
// =============================================================================
// KẾ HOẠCH SẢN XUẤT (bảng KeHoachSanXuat, ChiTietKeHoachSanXuat)
//   UC-04 Lập kế hoạch sản xuất từ đơn hàng   → tao()
//   UC-05 Sửa / hủy kế hoạch nháp             → sua(), huy()
//   UC-31 Ban giám đốc duyệt kế hoạch          → duyet()
//   Chủ xưởng đối chiếu nguyên vật liệu        → doi_chieu_nguyen_lieu()
// Giống src/modules/production/ProductionPlanService.js của bản Node.
//
// Một bảng ChiTietKeHoachSanXuat chứa cả hai loại dòng (thay cho hai view cũ):
//   LoaiChiTiet='THANH_PHAM'      → thành phẩm cần làm (cột SoLuong)
//   LoaiChiTiet='NGUYEN_VAT_LIEU' → nguyên vật liệu cần dùng (SoLuongCan, đã cộng dự phòng 10%)
// =============================================================================

class KeHoachSanXuatModel extends ModelCoSo
{
    private const TRANG_THAI = ['DRAFT', 'APPROVED', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED'];
    /** Cột của dòng thành phẩm, đúng thứ tự view cũ ThanhPhamKeHoachTuongThich. */
    private const COT_THANH_PHAM = 'po.MaBanGhi,po.MaKeHoachSanXuat,po.MaMatHang,po.SoLuong,po.NgayTao,po.NgayCapNhat';
    /** Cột của dòng nguyên vật liệu, đúng thứ tự view cũ ChiTietNguyenLieuKeHoachSanXuat. */
    private const COT_NGUYEN_LIEU = 'pm.MaBanGhi,pm.MaKeHoachSanXuat,pm.MaMatHang,pm.SoLuongCan,pm.LoaiChiTiet,pm.SoLuongConThieu,pm.SoLuongGoc,pm.TyLeDuPhong,pm.NgayTao,pm.NgayCapNhat';
    private const KHONG_THAY = 'Không tìm thấy kế hoạch.';

    /** Ban giám đốc, lập kế hoạch thấy tất cả; chủ xưởng chỉ thấy kế hoạch đã duyệt của xưởng mình. */
    private static function xem_duoc(array $u, array $kh): bool
    {
        if (co_vai_tro($u, 'DIRECTOR') || co_vai_tro($u, 'PLANNER')) {
            return true;
        }
        if (co_vai_tro($u, 'WORKSHOP_OWNER')) {
            return in_array($kh['status'], ['APPROVED', 'IN_PROGRESS', 'COMPLETED'], true) &&
                in_array((string) $kh['workshop_id'], $u['workshop_ids'], true);
        }
        return false;
    }

    /** Dữ liệu một kế hoạch gửi cho trình duyệt, kèm mã dễ đọc và nút được bấm. */
    private static function trinh_bay(array $u, array $r): array
    {
        if (isset($r['order_sequence'])) {
            $thu_tu =
                (int) $r['plan_sequence'] > 1
                    ? '-' . str_pad((string) $r['plan_sequence'], 2, '0', STR_PAD_LEFT)
                    : '';
            $r['display_code'] = MaChungTuModel::ma_hien_thi(
                $r['code'],
                MaChungTuModel::ma('KHSX', $r['customer_name'], (int) $r['order_sequence']) . $thu_tu
            );
            $r['customer_order_display_code'] = MaChungTuModel::ma_hien_thi(
                $r['customer_order_code'],
                MaChungTuModel::ma('DH', $r['customer_name'], (int) $r['order_sequence'])
            );
        }
        foreach (['id', 'customer_order_id', 'workshop_id', 'created_by'] as $k) {
            $r[$k] = chuoi_js($r[$k] ?? null);
        }
        $r['start_date'] = phan_ngay($r['start_date']);
        $r['end_date'] = phan_ngay($r['end_date']);
        if (array_key_exists('latest_delivery_date', $r)) {
            $r['latest_delivery_date'] = phan_ngay($r['latest_delivery_date']);
        }
        $r['actions'] =
            co_vai_tro($u, 'PLANNER') && $r['status'] === 'DRAFT'
                ? ['edit', 'cancel']
                : (co_vai_tro($u, 'DIRECTOR') && $r['status'] === 'DRAFT'
                    ? ['review']
                    : []);
        return $r;
    }

    private const CHON =
        'SELECT p.*,o.Ma AS customer_order_code,o.TongTienBaoGia AS order_total,' .
        'c.Ten AS customer_name,(SELECT COUNT(*)' .
        ' FROM DonHang prior' .
        ' WHERE prior.MaKhachHang=o.MaKhachHang' .
        ' AND prior.MaBanGhi<=o.MaBanGhi) AS order_sequence,(SELECT COUNT(*)' .
        ' FROM KeHoachSanXuat prior' .
        ' WHERE prior.MaDonHang=p.MaDonHang' .
        ' AND prior.MaBanGhi<=p.MaBanGhi) AS plan_sequence,w.Ten AS workshop_name,' .
        'u.HoTen AS created_by_name' .
        ' FROM KeHoachSanXuat p' .
        ' JOIN DonHang o ON o.MaBanGhi=p.MaDonHang' .
        ' JOIN KhachHang c ON c.MaBanGhi=o.MaKhachHang' .
        ' JOIN Xuong w ON w.MaBanGhi=p.MaXuong' .
        ' JOIN NguoiDung u ON u.MaBanGhi=p.MaNguoiTao';

    public static function danh_sach(array $u, array $q = []): array
    {
        kiem_vai_tro($u, quyen('read')['production-plans']);
        chi_cac_truong($q, ['page', 'per_page', 'q', 'status', 'sort']);
        $trang = phan_trang($q);
        $dieu_kien = [];
        $tham_so = [];
        if (!co_vai_tro($u, 'PLANNER') && !co_vai_tro($u, 'DIRECTOR')) {
            if (!co_vai_tro($u, 'WORKSHOP_OWNER') || !$u['workshop_ids']) {
                $dieu_kien[] = '1=0';
            } else {
                $dieu_kien[] = 'p.MaXuong IN (' . self::dau_hoi($u['workshop_ids']) . ')';
                array_push($tham_so, ...$u['workshop_ids']);
                $dieu_kien[] = "p.TrangThai IN ('APPROVED','IN_PROGRESS','COMPLETED')";
            }
        }
        if (co_gia_tri($q['q'] ?? null)) {
            kiem_chu($q['q'], 'q', 150);
            $dieu_kien[] = '(p.Ma LIKE ? OR o.Ma LIKE ?)';
            array_push($tham_so, '%' . $q['q'] . '%', '%' . $q['q'] . '%');
        }
        if (co_gia_tri($q['status'] ?? null)) {
            loi(
                !in_array($q['status'], self::TRANG_THAI, true),
                'VALIDATION_ERROR',
                'Trạng thái không hợp lệ.'
            );
            $dieu_kien[] = 'p.TrangThai=?';
            $tham_so[] = $q['status'];
        }
        loi(
            co_gia_tri($q['sort'] ?? null) && $q['sort'] !== 'newest',
            'VALIDATION_ERROR',
            'Cách sắp xếp không hợp lệ.'
        );
        $loc = $dieu_kien ? ' WHERE ' . implode(' AND ', $dieu_kien) : '';
        $tong = (int) self::mot(
            'SELECT COUNT(*) AS total' .
                ' FROM KeHoachSanXuat p' .
                ' JOIN DonHang o ON o.MaBanGhi=p.MaDonHang' .
                $loc,
            $tham_so
        )['total'];
        $dong = self::tat_ca(self::CHON . $loc . ' ORDER BY p.MaBanGhi DESC LIMIT ? OFFSET ?', [
            ...$tham_so,
            $trang['per_page'],
            $trang['offset']
        ]);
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

    /** Một kế hoạch kèm thông tin đơn nguồn, thành phẩm, nguyên vật liệu và tiến độ báo cáo. */
    public static function chi_tiet(array $u, $ma): array
    {
        kiem_vai_tro($u, quyen('read')['production-plans']);
        loi(!la_ma($ma), 'NOT_FOUND', self::KHONG_THAY, 404);
        $kh = self::mot(
            'SELECT p.*,o.Ma AS customer_order_code,o.TongTienBaoGia AS order_total,' .
                'o.TenNguoiNhan AS recipient_name,o.SoDienThoaiNguoiNhan AS recipient_phone,' .
                'o.DiaChiGiaoHang,o.NgayGiaoChamNhat,o.GhiChu AS customer_note,' .
                'o.TrangThai AS customer_order_status,c.Ten AS customer_name,(SELECT COUNT(*)' .
                ' FROM DonHang prior' .
                ' WHERE prior.MaKhachHang=o.MaKhachHang' .
                ' AND prior.MaBanGhi<=o.MaBanGhi) AS order_sequence,(SELECT COUNT(*)' .
                ' FROM KeHoachSanXuat prior' .
                ' WHERE prior.MaDonHang=p.MaDonHang' .
                ' AND prior.MaBanGhi<=p.MaBanGhi) AS plan_sequence,w.Ten AS workshop_name,' .
                'u.HoTen AS created_by_name' .
                ' FROM KeHoachSanXuat p' .
                ' JOIN DonHang o ON o.MaBanGhi=p.MaDonHang' .
                ' JOIN KhachHang c ON c.MaBanGhi=o.MaKhachHang' .
                ' JOIN Xuong w ON w.MaBanGhi=p.MaXuong' .
                ' JOIN NguoiDung u ON u.MaBanGhi=p.MaNguoiTao' .
                ' WHERE p.MaBanGhi=?',
            [(string) $ma]
        );
        loi(!$kh || !self::xem_duoc($u, $kh), 'NOT_FOUND', self::KHONG_THAY, 404);
        $thanh_pham = self::tat_ca(
            'SELECT ' .
                self::COT_THANH_PHAM .
                ',i.Ten AS item_name,i.Ma AS item_code' .
                ' FROM ChiTietKeHoachSanXuat po' .
                ' JOIN MatHang i ON i.MaBanGhi=po.MaMatHang' .
                " WHERE po.LoaiChiTiet='THANH_PHAM' AND po.MaKeHoachSanXuat=?" .
                ' ORDER BY po.MaBanGhi',
            [(string) $ma]
        );
        $nguyen_lieu = self::tat_ca(
            'SELECT ' .
                self::COT_NGUYEN_LIEU .
                ',i.Ten AS item_name,i.Ma AS item_code' .
                ' FROM ChiTietKeHoachSanXuat pm' .
                ' JOIN MatHang i ON i.MaBanGhi=pm.MaMatHang' .
                " WHERE pm.LoaiChiTiet='NGUYEN_VAT_LIEU' AND pm.MaKeHoachSanXuat=?" .
                ' ORDER BY pm.MaBanGhi',
            [(string) $ma]
        );
        $dong_don = self::tat_ca(
            'SELECT l.MaMatHang,i.Ma AS item_code,i.Ten AS item_name,l.SoLuong,l.DonGia,l.GhiChu' .
                ' FROM ChiTietDonHang l' .
                ' JOIN MatHang i ON i.MaBanGhi=l.MaMatHang' .
                ' WHERE l.MaDonHang=?' .
                ' ORDER BY l.MaBanGhi',
            [(string) $kh['customer_order_id']]
        );
        $ma_chuoi = fn($r) => array_merge($r, [
            'id' => (string) $r['id'],
            'item_id' => (string) $r['item_id']
        ]);
        $kq = self::trinh_bay($u, $kh);
        $kq['order_lines'] = array_map(
            fn($l) => array_merge($l, ['item_id' => (string) $l['item_id']]),
            $dong_don
        );
        $kq['finished_report_progress'] = self::tien_do_bao_cao($ma);
        $kq['outputs'] = array_map($ma_chuoi, $thanh_pham);
        $kq['materials'] = array_map($ma_chuoi, $nguyen_lieu);
        $kq['details'] = array_merge(
            array_map(fn($r) => array_merge($ma_chuoi($r), ['detail_kind' => 'THANH_PHAM']), $thanh_pham),
            array_map(
                fn($r) => array_merge($ma_chuoi($r), ['detail_kind' => 'NGUYEN_VAT_LIEU']),
                $nguyen_lieu
            )
        );
        return $kq;
    }

    /** Thành phẩm đã báo cáo, nguyên vật liệu đã xuất và đã báo dùng của kế hoạch (finished-report-progress.js). */
    private static function tien_do_bao_cao($ma): array
    {
        $luong = fn($dong) => array_map(
            fn($r) => [
                'item_id' => (string) $r['item_id'],
                'quantity' => thap_phan(so_luong((string) $r['quantity'], false))
            ],
            $dong
        );
        return [
            'reported_outputs' => $luong(
                self::tat_ca(
                    'SELECT l.MaMatHang,SUM(o.SoLuong) AS SoLuong' .
                        ' FROM ChiTietLoBaoCaoSanXuat o' .
                        ' JOIN ChiTietLo l ON l.MaBanGhi=o.MaChiTietLo' .
                        ' JOIN BanBaoCaoSanXuat r ON r.MaBanGhi=o.MaBaoCaoThanhPham' .
                        " AND r.LoaiBaoCao='THANH_PHAM'" .
                        ' WHERE r.MaKeHoachSanXuat=?' .
                        ' GROUP BY l.MaMatHang',
                    [(string) $ma]
                )
            ),
            'issued_materials' => $luong(
                self::tat_ca(
                    'SELECT l.MaMatHang,SUM(d.SoLuong) AS SoLuong' .
                        ' FROM ChiTietPhieuKho d' .
                        ' JOIN ChiTietLo l ON l.MaBanGhi=d.MaChiTietLo' .
                        ' JOIN PhieuKho doc ON doc.MaBanGhi=d.MaPhieuKho' .
                        ' JOIN PhieuYeuCauNhapXuat r ON r.MaBanGhi=doc.MaYeuCauKho' .
                        " WHERE r.MaKeHoachSanXuat=? AND r.PhuongThuc='PRODUCTION_ISSUE' AND doc.Kieu='OUT'" .
                        " AND doc.TrangThai='POSTED'" .
                        ' GROUP BY l.MaMatHang',
                    [(string) $ma]
                )
            ),
            'reported_materials' => $luong(
                self::tat_ca(
                    'SELECT m.MaMatHang,SUM(m.SoLuongSuDung) AS SoLuong' .
                        ' FROM ChiTietBaoCaoSanXuat m' .
                        ' JOIN BanBaoCaoSanXuat r ON r.MaBanGhi=m.MaBaoCaoSanXuat' .
                        " AND r.LoaiBaoCao='THANH_PHAM'" .
                        " WHERE m.LoaiChiTiet='NVL_SU_DUNG' AND r.MaKeHoachSanXuat=?" .
                        ' GROUP BY m.MaMatHang',
                    [(string) $ma]
                )
            )
        ];
    }

    /** Chủ xưởng / lập kế hoạch / ban giám đốc so nhu cầu nguyên vật liệu của kế hoạch với tồn khả dụng. */
    public static function doi_chieu_nguyen_lieu(array $u, $ma): array
    {
        kiem_vai_tro($u, ['WORKSHOP_OWNER', 'PLANNER', 'DIRECTOR']);
        return self::giao_dich(function () use ($u, $ma) {
            $kh = self::chi_tiet($u, $ma);
            kiem_trang_thai($kh, ['APPROVED', 'IN_PROGRESS']);
            loi(
                !$kh['materials'],
                'PLAN_MATERIALS_MISSING',
                'Kế hoạch chưa có định lượng nguyên vật liệu để đối chiếu; không thể kết luận đủ nguyên vật liệu.',
                409
            );
            $ton = TonKhoModel::kha_dung(array_column($kh['materials'], 'item_id'));
            $cong_thuc = null;
            $canh_bao = null;
            try {
                $cong_thuc = CongThucSanXuatModel::tinh(
                    array_map(
                        fn($l) => ['item_id' => $l['item_id'], 'quantity' => $l['quantity']],
                        $kh['outputs']
                    )
                );
            } catch (LoiNghiepVu $loi) {
                if ($loi->ma !== 'RECIPE_MISSING') {
                    throw $loi;
                }
                $canh_bao = $loi->getMessage();
            }
            $don_vi = [];
            foreach (
                self::tat_ca(
                    'SELECT i.MaBanGhi,u.Ten AS unit_name' .
                        ' FROM MatHang i' .
                        ' JOIN DonViTinh u ON u.MaBanGhi=i.MaDonViTinh'
                )
                as $r
            ) {
                $don_vi[(string) $r['id']] = $r['unit_name'];
            }
            $thieu = false;
            $dong = array_map(function ($l) use ($ton, $don_vi, &$thieu) {
                $can = so_luong($l['required_quantity']);
                $co = $ton[$l['item_id']] ?? 0;
                if ($can > $co) {
                    $thieu = true;
                }
                return array_merge($l, [
                    'unit' => $don_vi[$l['item_id']] ?? null,
                    'available_quantity' => thap_phan($co),
                    'shortage_quantity' => thap_phan($can > $co ? $can - $co : 0)
                ]);
            }, $kh['materials']);
            return [
                'production_plan_id' => $kh['id'],
                'production_plan_code' => $kh['code'],
                'workshop_id' => $kh['workshop_id'],
                'workshop_name' => $kh['workshop_name'],
                'checked_at' => iso_utc(bay_gio_ms()),
                'outputs' => $kh['outputs'],
                'lines' => $dong,
                'has_shortage' => $thieu,
                'recipe' => $cong_thuc,
                'recipe_warning' => $canh_bao,
                'notice' =>
                    'Nhu cầu lấy định lượng đã lưu trong KHSX, gồm dự phòng 10% một lần. Tồn khả dụng loại trừ giữ chỗ/hàng không đủ điều kiện; đây không phải kiểm kê vật lý.'
            ];
        });
    }

    /**
     * Kiểm tra các dòng thành phẩm ($loai FINISHED_PRODUCT, trường quantity) hoặc nguyên vật liệu
     * (MATERIAL, trường required_quantity). Nguyên vật liệu được cộng dự phòng 10% (làm tròn lên)
     * và tính trước lượng còn thiếu so với tồn khả dụng.
     */
    private static function kiem_dong($dong, string $loai, string $truong): array
    {
        loi(
            !is_array($dong) ||
                !array_is_list($dong) ||
                ($loai === 'FINISHED_PRODUCT' && !$dong) ||
                count($dong) > 100,
            'VALIDATION_ERROR',
            'Danh sách mặt hàng không hợp lệ.'
        );
        $da_co = [];
        foreach ($dong as $l) {
            chi_cac_truong($l, ['item_id', $truong]);
            loi(
                !la_ma($l['item_id'] ?? null) || in_array(chuoi_js($l['item_id']), $da_co, true),
                'VALIDATION_ERROR',
                'Mặt hàng trùng hoặc không hợp lệ.'
            );
            $da_co[] = chuoi_js($l['item_id']);
            so_luong($l[$truong] ?? null);
        }
        if (!$dong) {
            return [];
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
        $ton = $loai === 'MATERIAL' ? TonKhoModel::kha_dung($da_co) : [];
        return array_map(function ($l) use ($hang, $ton, $loai, $truong) {
            $h = $hang[chuoi_js($l['item_id'])] ?? null;
            loi(
                !$h || $h['kind'] !== $loai || !$h['is_active'],
                'VALIDATION_ERROR',
                'Loại mặt hàng không phù hợp kế hoạch.'
            );
            $goc = so_luong($l[$truong]);
            if ($loai !== 'MATERIAL') {
                return ['item_id' => chuoi_js($l['item_id']), $truong => thap_phan($goc)];
            }
            $can = intdiv($goc * 110 + 99, 100);
            $co = $ton[chuoi_js($l['item_id'])] ?? 0;
            return [
                'item_id' => chuoi_js($l['item_id']),
                $truong => thap_phan($can),
                'base_quantity' => thap_phan($goc),
                'estimated_shortage_quantity' => thap_phan($can > $co ? $can - $co : 0)
            ];
        }, $dong);
    }

    /** Tổng thành phẩm của các kế hoạch so với số lượng đơn hàng: mặt hàng phải thuộc đơn; vượt thì phải xác nhận. */
    private static function kiem_vuot_don($ma_don, array $dong, $da_xac_nhan, string $thong_bao): void
    {
        $con = [];
        foreach (
            self::tat_ca('SELECT MaMatHang,SoLuong FROM ChiTietDonHang WHERE MaDonHang=?', [(string) $ma_don])
            as $l
        ) {
            $con[(string) $l['item_id']] = so_luong((string) $l['quantity']);
        }
        foreach ($dong as $l) {
            $k = (string) $l['item_id'];
            loi(!array_key_exists($k, $con), 'SOURCE_MISMATCH', 'Mặt hàng không thuộc đơn hàng nguồn.');
            $con[$k] -= so_luong((string) $l['quantity']);
            xac_nhan_vuot($con[$k] < 0, $da_xac_nhan, $thong_bao);
        }
    }

    /** Thành phẩm đã phân cho các kế hoạch chưa hủy của đơn ($tru: bỏ qua một kế hoạch). */
    private static function da_phan_bo($ma_don, $tru = null): array
    {
        return self::tat_ca(
            'SELECT po.MaMatHang,po.SoLuong' .
                ' FROM ChiTietKeHoachSanXuat po' .
                ' JOIN KeHoachSanXuat p ON p.MaBanGhi=po.MaKeHoachSanXuat' .
                " WHERE po.LoaiChiTiet='THANH_PHAM' AND p.MaDonHang=?" .
                ($tru !== null ? ' AND p.MaBanGhi<>?' : '') .
                " AND p.TrangThai<>'CANCELLED'",
            $tru !== null ? [(string) $ma_don, (string) $tru] : [(string) $ma_don]
        );
    }

    /** Ngày bắt đầu / kết thúc không ở quá khứ, kết thúc không trước bắt đầu, không sau ngày giao của đơn (planning-dates.window). */
    public static function kiem_khung_ngay($bat_dau, $ket_thuc, $han_giao): void
    {
        kiem_ngay($bat_dau, 'start_date', true);
        kiem_ngay($ket_thuc, 'end_date', true);
        loi($ket_thuc < $bat_dau, 'VALIDATION_ERROR', 'Ngày kết thúc phải từ ngày bắt đầu trở đi.');
        loi(
            strcmp($ket_thuc, substr(chuoi_js(phan_ngay($han_giao)), 0, 10)) > 0,
            'DELIVERY_DEADLINE_EXCEEDED',
            'Ngày kết thúc KHSX không được vượt ngày giao thành phẩm của đơn hàng.',
            422,
            ['end_date' => ['Vượt ngày giao thành phẩm']]
        );
    }

    private static function them_dong(string $ma, array $thanh_pham, array $nguyen_lieu): void
    {
        foreach ($thanh_pham as $l) {
            self::ghi(
                'INSERT INTO ChiTietKeHoachSanXuat (MaKeHoachSanXuat,MaMatHang,SoLuong,LoaiChiTiet)' .
                    " VALUES (?,?,?,'THANH_PHAM')",
                [$ma, $l['item_id'], $l['quantity']]
            );
        }
        foreach ($nguyen_lieu as $l) {
            self::ghi(
                'INSERT INTO ChiTietKeHoachSanXuat (MaKeHoachSanXuat,MaMatHang,SoLuongCan,SoLuongGoc,' .
                    'SoLuongConThieu,TyLeDuPhong,LoaiChiTiet)' .
                    " VALUES (?,?,?,?,?,10,'NGUYEN_VAT_LIEU')",
                [
                    $ma,
                    $l['item_id'],
                    $l['required_quantity'],
                    $l['base_quantity'],
                    $l['estimated_shortage_quantity']
                ]
            );
        }
    }

    private static function nhat_ky(array $u, string $loai, $ma, string $hanh_dong, $truoc, $sau): void
    {
        self::ghi(
            'INSERT INTO NhatKyHeThong (MaNguoiThucHien,LoaiTaiNguyen,MaTaiNguyen,HanhDong,' .
                'DuLieuTruoc,DuLieuSau,MaYeuCau)' .
                ' VALUES (?,?,?,?,?,?,?)',
            [
                $u['id'],
                $loai,
                (string) $ma,
                $hanh_dong,
                $truoc === null ? null : ma_hoa_json($truoc),
                $sau === null ? null : ma_hoa_json($sau),
                ma_yeu_cau()
            ]
        );
    }

    private static function bao_xuong(
        $ma_xuong,
        $ma_kh,
        string $tieu_de,
        string $noi_dung,
        string $khoa
    ): void {
        self::ghi(
            'INSERT INTO ThongBao (MaNguoiDung,TieuDeThongBao,NoiDung,LoaiTaiNguyen,MaTaiNguyen,' .
                'KhoaThongBao)' .
                " SELECT wu.MaNguoiDung,?,?, 'production-plans',?,?" .
                ' FROM NguoiDungXuong wu' .
                ' JOIN NguoiDungVaiTro ur ON ur.MaNguoiDung=wu.MaNguoiDung' .
                ' JOIN VaiTro r ON r.MaBanGhi=ur.MaVaiTro' .
                " WHERE wu.MaXuong=? AND r.Ma='WORKSHOP_OWNER'" .
                ' ON DUPLICATE KEY UPDATE MaBanGhi=ThongBao.MaBanGhi',
            [$tieu_de, $noi_dung, (string) $ma_kh, $khoa, (string) $ma_xuong]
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
            'customer_order_id',
            'workshop_id',
            'start_date',
            'end_date',
            'outputs',
            'materials',
            'material_source',
            'note'
        ]);
        loi(
            !la_ma($b['customer_order_id'] ?? null) || !la_ma($b['workshop_id'] ?? null),
            'VALIDATION_ERROR',
            'Đơn hàng hoặc xưởng không hợp lệ.'
        );
        kiem_ngay($b['start_date'] ?? null, 'start_date', true);
        kiem_ngay($b['end_date'] ?? null, 'end_date', true);
        loi($b['end_date'] < $b['start_date'], 'VALIDATION_ERROR', 'Ngày kết thúc trước ngày bắt đầu.');
        loi(
            array_key_exists('materials', $b) &&
                !(is_array($b['materials']) && array_is_list($b['materials'])),
            'VALIDATION_ERROR',
            'Danh sách nguyên liệu không hợp lệ.'
        );
        if (array_key_exists('note', $b)) {
            kiem_chu($b['note'], 'note', 5000, false);
        }
        $ma = self::giao_dich(function () use ($u, $b) {
            $ma_don = $b['customer_order_id'];
            $don = self::mot('SELECT * FROM DonHang WHERE MaBanGhi=? FOR UPDATE', [(string) $ma_don]);
            loi(!$don, 'NOT_FOUND', 'Không tìm thấy đơn hàng.', 404);
            kiem_trang_thai($don, ['RECEIVED', 'APPROVED', 'IN_PROGRESS']);
            self::kiem_khung_ngay($b['start_date'], $b['end_date'], $don['latest_delivery_date']);
            loi(
                !self::mot('SELECT MaBanGhi FROM Xuong WHERE MaBanGhi=? AND ConHoatDong=1', [
                    (string) $b['workshop_id']
                ]),
                'VALIDATION_ERROR',
                'Xưởng không hoạt động.'
            );
            $thanh_pham = self::kiem_dong($b['outputs'] ?? null, 'FINISHED_PRODUCT', 'quantity');
            $bu = $b['compensation_minute_id'] ?? null;
            if (co_gia_tri($bu)) {
                BienBanKiemKeModel::kiem_bu($bu, 'FINISHED_PRODUCT', $thanh_pham, null, $b);
            }
            $nguon = $b['material_source'] ?? null;
            loi(
                co_gia_tri($nguon) && !in_array($nguon, ['RECIPE', 'MANUAL'], true),
                'VALIDATION_ERROR',
                'Nguồn định lượng không hợp lệ.'
            );
            $tu_dong =
                $nguon === 'RECIPE' ||
                (!array_key_exists('material_source', $b) && !array_key_exists('materials', $b));
            $nguyen_lieu = self::kiem_dong(
                $tu_dong
                    ? CongThucSanXuatModel::tinh($thanh_pham)['materials']
                    : (co_gia_tri($b['materials'] ?? null)
                        ? $b['materials']
                        : []),
                'MATERIAL',
                'required_quantity'
            );
            self::kiem_vuot_don(
                $ma_don,
                array_merge(self::da_phan_bo($ma_don), $thanh_pham),
                co_gia_tri($bu) ? true : $b['confirm_plan_overage'] ?? null,
                'Tổng kế hoạch vượt số lượng đơn hàng.'
            );

            $kh = self::mot(
                'SELECT c.MaBanGhi,c.Ten' .
                    ' FROM DonHang o' .
                    ' JOIN KhachHang c ON c.MaBanGhi=o.MaKhachHang' .
                    ' WHERE o.MaBanGhi=? FOR UPDATE',
                [(string) $ma_don]
            );
            $stt_don = (int) self::mot(
                'SELECT COUNT(*) AS total FROM DonHang WHERE MaKhachHang=? AND MaBanGhi<=?',
                [$kh['id'], (string) $ma_don]
            )['total'];
            $stt_kh = (int) self::mot('SELECT COUNT(*) AS total FROM KeHoachSanXuat WHERE MaDonHang=?', [
                (string) $ma_don
            ])['total'];
            $de_xuat =
                MaChungTuModel::ma('KHSX', $kh['name'], $stt_don) .
                ($stt_kh ? '-' . str_pad((string) ($stt_kh + 1), 2, '0', STR_PAD_LEFT) : '');
            $code = MaChungTuModel::phan_biet_trung_ten('KeHoachSanXuat', $de_xuat, $kh['id']);
            $ma = self::ghi(
                'INSERT INTO KeHoachSanXuat (Ma,MaDonHang,MaXuong,MaNguoiTao,NgayBatDau,NgayKetThuc,' .
                    'GhiChu,TrangThai,PhienBan)' .
                    " VALUES (?,?,?,?,?,?,?,'DRAFT',1)",
                [
                    $code,
                    $ma_don,
                    $b['workshop_id'],
                    $u['id'],
                    $b['start_date'],
                    $b['end_date'],
                    dau_tien($b['note'] ?? null, null)
                ]
            );
            if (co_gia_tri($bu)) {
                self::ghi('UPDATE KeHoachSanXuat SET MaBienBanBu=? WHERE MaBanGhi=?', [$bu, $ma]);
            }
            self::them_dong($ma, $thanh_pham, $nguyen_lieu);
            self::nhat_ky($u, 'production-plans', $ma, 'CREATE', null, [
                'code' => $code,
                'customer_order_id' => $ma_don
            ]);
            self::ghi(
                'INSERT INTO ThongBao (MaNguoiDung,TieuDeThongBao,NoiDung,LoaiTaiNguyen,MaTaiNguyen,' .
                    'KhoaThongBao)' .
                    " SELECT u.MaBanGhi,?,?, 'production-plans',?,?" .
                    ' FROM NguoiDung u' .
                    ' JOIN NguoiDungVaiTro ur ON ur.MaNguoiDung=u.MaBanGhi' .
                    ' JOIN VaiTro r ON r.MaBanGhi=ur.MaVaiTro' .
                    " WHERE u.TrangThai='ACTIVE' AND r.Ma='DIRECTOR'" .
                    ' ON DUPLICATE KEY UPDATE MaBanGhi=ThongBao.MaBanGhi',
                [
                    "KHSX $code chờ phê duyệt",
                    "Xem đơn hàng và xưởng của kế hoạch $code để phê duyệt tại UC-31.",
                    $ma,
                    "plan-$ma-pending-review"
                ]
            );
            return $ma;
        });
        return self::chi_tiet($u, $ma);
    }

    // ------------------------------------------------------------- UC-05 hủy, sửa

    public static function huy(array $u, $ma, $b): array
    {
        kiem_vai_tro($u, ['PLANNER']);
        chi_cac_truong($b, ['version']);
        loi(!is_int($b['version'] ?? null), 'VALIDATION_ERROR', 'Thiếu phiên bản kế hoạch.');
        loi(!la_ma($ma), 'NOT_FOUND', self::KHONG_THAY, 404);
        self::giao_dich(function () use ($u, $ma, $b) {
            $kh = self::mot('SELECT * FROM KeHoachSanXuat WHERE MaBanGhi=? FOR UPDATE', [(string) $ma]);
            loi(!$kh, 'NOT_FOUND', self::KHONG_THAY, 404);
            kiem_phien_ban($kh, $b['version']);
            kiem_trang_thai($kh, ['DRAFT']);
            self::ghi(
                'UPDATE KeHoachSanXuat' .
                    " SET TrangThai='CANCELLED',PhienBan=PhienBan+1" .
                    ' WHERE MaBanGhi=?',
                [(string) $ma]
            );
            self::nhat_ky(
                $u,
                'production-plans',
                $ma,
                'CANCEL',
                ['status' => 'DRAFT'],
                ['status' => 'CANCELLED']
            );
        });
        return self::chi_tiet($u, $ma);
    }

    public static function sua(array $u, $ma, $b): array
    {
        kiem_vai_tro($u, ['PLANNER']);
        loi(!la_ma($ma), 'NOT_FOUND', self::KHONG_THAY, 404);
        kiem_xac_nhan_vuot($b);
        chi_cac_truong($b, [
            'confirm_plan_overage',
            'version',
            'workshop_id',
            'start_date',
            'end_date',
            'outputs',
            'materials',
            'note'
        ]);
        loi(!is_int($b['version'] ?? null), 'VALIDATION_ERROR', 'Thiếu phiên bản kế hoạch.');
        loi(
            !array_intersect(
                ['workshop_id', 'start_date', 'end_date', 'outputs', 'materials', 'note'],
                array_keys($b)
            ),
            'VALIDATION_ERROR',
            'Không có nội dung cần sửa.'
        );
        if (array_key_exists('workshop_id', $b)) {
            loi(!la_ma($b['workshop_id']), 'VALIDATION_ERROR', 'Xưởng không hợp lệ.');
        }
        if (array_key_exists('start_date', $b)) {
            kiem_ngay($b['start_date'], 'start_date');
        }
        if (array_key_exists('end_date', $b)) {
            kiem_ngay($b['end_date'], 'end_date');
        }
        if (array_key_exists('note', $b)) {
            kiem_chu($b['note'], 'note', 5000, false);
        }
        self::giao_dich(function () use ($u, $ma, $b) {
            $nguon = self::mot('SELECT MaDonHang FROM KeHoachSanXuat WHERE MaBanGhi=?', [(string) $ma]);
            loi(!$nguon, 'NOT_FOUND', self::KHONG_THAY, 404);
            $don = self::mot('SELECT * FROM DonHang WHERE MaBanGhi=? FOR UPDATE', [
                (string) $nguon['customer_order_id']
            ]);
            loi(!$don, 'NOT_FOUND', 'Không tìm thấy đơn hàng.', 404);
            $kh = self::mot('SELECT * FROM KeHoachSanXuat WHERE MaBanGhi=? FOR UPDATE', [(string) $ma]);
            kiem_phien_ban($kh, $b['version']);
            kiem_trang_thai($kh, ['DRAFT']);
            $ma_xuong = dau_tien($b['workshop_id'] ?? null, $kh['workshop_id']);
            loi(
                !self::mot('SELECT MaBanGhi FROM Xuong WHERE MaBanGhi=? AND ConHoatDong=1', [
                    (string) $ma_xuong
                ]),
                'VALIDATION_ERROR',
                'Xưởng không hoạt động.'
            );
            $bat_dau = dau_tien($b['start_date'] ?? null, phan_ngay($kh['start_date']));
            $ket_thuc = dau_tien($b['end_date'] ?? null, phan_ngay($kh['end_date']));
            self::kiem_khung_ngay($bat_dau, $ket_thuc, $don['latest_delivery_date']);
            loi($ket_thuc < $bat_dau, 'VALIDATION_ERROR', 'Ngày kết thúc trước ngày bắt đầu.');
            $thanh_pham = array_key_exists('outputs', $b)
                ? self::kiem_dong($b['outputs'], 'FINISHED_PRODUCT', 'quantity')
                : null;
            $nguyen_lieu = array_key_exists('materials', $b)
                ? self::kiem_dong($b['materials'], 'MATERIAL', 'required_quantity')
                : null;
            if (co_gia_tri($kh['MaBienBanBu'] ?? null)) {
                $da_luu = self::tat_ca(
                    'SELECT MaMatHang,SoLuong' .
                        ' FROM ChiTietKeHoachSanXuat' .
                        " WHERE LoaiChiTiet='THANH_PHAM' AND MaKeHoachSanXuat=?",
                    [(string) $ma]
                );
                BienBanKiemKeModel::kiem_bu(
                    $kh['MaBienBanBu'],
                    'FINISHED_PRODUCT',
                    $thanh_pham ?: $da_luu,
                    $ma,
                    ['customer_order_id' => $kh['customer_order_id'], 'workshop_id' => $ma_xuong]
                );
            }
            if ($thanh_pham) {
                self::kiem_vuot_don(
                    $kh['customer_order_id'],
                    array_merge(self::da_phan_bo($kh['customer_order_id'], $ma), $thanh_pham),
                    co_gia_tri($kh['MaBienBanBu'] ?? null) ? true : $b['confirm_plan_overage'] ?? null,
                    'Tổng kế hoạch vượt số lượng đơn hàng.'
                );
                self::ghi(
                    'DELETE' .
                        ' FROM ChiTietKeHoachSanXuat' .
                        " WHERE MaKeHoachSanXuat=? AND LoaiChiTiet='THANH_PHAM'",
                    [(string) $ma]
                );
                self::them_dong((string) $ma, $thanh_pham, []);
            }
            if ($nguyen_lieu !== null) {
                self::ghi(
                    'DELETE' .
                        ' FROM ChiTietKeHoachSanXuat' .
                        " WHERE MaKeHoachSanXuat=? AND LoaiChiTiet='NGUYEN_VAT_LIEU'",
                    [(string) $ma]
                );
                self::them_dong((string) $ma, [], $nguyen_lieu);
            }
            self::ghi(
                'UPDATE KeHoachSanXuat' .
                    ' SET MaXuong=?,NgayBatDau=?,NgayKetThuc=?,GhiChu=?,PhienBan=PhienBan+1' .
                    ' WHERE MaBanGhi=?',
                [
                    $ma_xuong,
                    $bat_dau,
                    $ket_thuc,
                    array_key_exists('note', $b) ? dau_tien($b['note'], null) : $kh['note'],
                    (string) $ma
                ]
            );
            self::nhat_ky($u, 'production-plans', $ma, 'UPDATE', ['version' => $kh['version']], $b);
        });
        return self::chi_tiet($u, $ma);
    }

    // ------------------------------------------------------------------ UC-31 duyệt

    public static function duyet(array $u, $ma, $b, $khoa): array
    {
        kiem_vai_tro($u, ['DIRECTOR']);
        loi(!la_ma($ma), 'NOT_FOUND', self::KHONG_THAY, 404);
        kiem_xac_nhan_vuot($b);
        chi_cac_truong($b, ['confirm_plan_overage', 'version', 'decision', 'reason']);
        loi(
            !is_int($b['version'] ?? null) || !in_array($b['decision'] ?? null, ['APPROVE', 'REJECT'], true),
            'VALIDATION_ERROR',
            'Quyết định không hợp lệ.'
        );
        if ($b['decision'] === 'REJECT') {
            kiem_chu($b['reason'] ?? null, 'reason', 2000);
        } elseif (array_key_exists('reason', $b)) {
            kiem_chu($b['reason'], 'reason', 2000, false);
        }
        loi(
            !is_string($khoa) || do_dai($khoa) < 8 || do_dai($khoa) > 100,
            'VALIDATION_ERROR',
            'Cần Idempotency-Key hợp lệ.'
        );
        $bam = hash('sha256', ma_hoa_json(array_merge(['id' => (string) $ma], $b)));
        return self::giao_dich(
            fn() => self::chong_lap($u, 'production-plan-review', $khoa, $bam, function () use ($u, $ma, $b) {
                $nguon = self::mot('SELECT MaDonHang FROM KeHoachSanXuat WHERE MaBanGhi=?', [(string) $ma]);
                loi(!$nguon, 'NOT_FOUND', self::KHONG_THAY, 404);
                $don = self::mot('SELECT * FROM DonHang WHERE MaBanGhi=? FOR UPDATE', [
                    (string) $nguon['customer_order_id']
                ]);
                $kh = self::mot('SELECT * FROM KeHoachSanXuat WHERE MaBanGhi=? FOR UPDATE', [(string) $ma]);
                kiem_phien_ban($kh, $b['version']);
                kiem_trang_thai($kh, ['DRAFT']);
                $bu = $kh['MaBienBanBu'] ?? null;
                if ($b['decision'] === 'APPROVE') {
                    if (co_gia_tri($bu)) {
                        $da_luu = self::tat_ca(
                            'SELECT MaMatHang,SoLuong' .
                                ' FROM ChiTietKeHoachSanXuat' .
                                " WHERE LoaiChiTiet='THANH_PHAM' AND MaKeHoachSanXuat=?",
                            [(string) $ma]
                        );
                        BienBanKiemKeModel::kiem_bu($bu, 'FINISHED_PRODUCT', $da_luu, $ma, $kh);
                    }
                    loi(!$don, 'NOT_FOUND', 'Không tìm thấy đơn nguồn.', 404);
                    self::kiem_khung_ngay(
                        phan_ngay($kh['start_date']),
                        phan_ngay($kh['end_date']),
                        $don['latest_delivery_date']
                    );
                    loi(
                        !in_array($don['status'], ['RECEIVED', 'APPROVED', 'IN_PROGRESS'], true),
                        'INVALID_STATE',
                        'Đơn hàng chưa tiếp nhận hoặc không còn được lập kế hoạch sản xuất.',
                        409
                    );
                    self::kiem_vuot_don(
                        $kh['customer_order_id'],
                        self::da_phan_bo($kh['customer_order_id']),
                        co_gia_tri($bu) ? true : $b['confirm_plan_overage'] ?? null,
                        'Kế hoạch vượt số lượng đơn hàng.'
                    );
                    self::ghi(
                        "UPDATE KeHoachSanXuat SET TrangThai='APPROVED',PhienBan=PhienBan+1 WHERE MaBanGhi=?",
                        [(string) $ma]
                    );
                    if ($don['status'] === 'RECEIVED') {
                        self::ghi(
                            'UPDATE DonHang' .
                                " SET TrangThai='APPROVED',MaNguoiDuyet=?,NgayDuyet=UTC_TIMESTAMP(6),LyDoTuChoi=NULL," .
                                'PhienBan=PhienBan+1' .
                                ' WHERE MaBanGhi=?',
                            [$u['id'], (string) $kh['customer_order_id']]
                        );
                        self::nhat_ky(
                            $u,
                            'customer-orders',
                            $kh['customer_order_id'],
                            'PLAN_APPROVED',
                            ['status' => 'RECEIVED'],
                            ['status' => 'APPROVED', 'production_plan_id' => (string) $ma]
                        );
                        self::ghi(
                            'INSERT INTO ThongBao (MaNguoiDung,TieuDeThongBao,NoiDung,LoaiTaiNguyen,MaTaiNguyen,' .
                                'KhoaThongBao)' .
                                " SELECT c.MaNguoiDung,?,?, 'customer-orders',?,?" .
                                ' FROM KhachHang c' .
                                ' WHERE c.MaBanGhi=?' .
                                ' ON DUPLICATE KEY UPDATE MaBanGhi=ThongBao.MaBanGhi',
                            [
                                'Đơn hàng ' . $don['code'] . ': đã phê duyệt',
                                'Kế hoạch sản xuất ' . $kh['code'] . ' đã được duyệt.',
                                (string) $kh['customer_order_id'],
                                'order-' . $kh['customer_order_id'] . '-review-APPROVED',
                                (string) $don['customer_id']
                            ]
                        );
                    }
                    self::bao_xuong(
                        $kh['workshop_id'],
                        $ma,
                        'KHSX ' . $kh['code'] . ' đã duyệt',
                        'Kiểm tra nguyên vật liệu cho KHSX ' . $kh['code'] . '.',
                        "plan-$ma-approved"
                    );
                } else {
                    // Trả kế hoạch về để sửa; không từ chối đơn hàng hay các kế hoạch khác của đơn.
                    self::ghi('UPDATE KeHoachSanXuat SET PhienBan=PhienBan+1 WHERE MaBanGhi=?', [
                        (string) $ma
                    ]);
                }
                self::ghi(
                    'INSERT INTO ThongBao (MaNguoiDung,TieuDeThongBao,NoiDung,LoaiTaiNguyen,MaTaiNguyen,' .
                        'KhoaThongBao)' .
                        " VALUES (?,?,?,'production-plans',?,?)" .
                        ' ON DUPLICATE KEY UPDATE MaBanGhi=ThongBao.MaBanGhi',
                    [
                        (string) $kh['created_by'],
                        'KHSX ' .
                        $kh['code'] .
                        ': ' .
                        ($b['decision'] === 'APPROVE' ? 'đã duyệt' : 'cần chỉnh sửa'),
                        dau_tien($b['reason'] ?? null, 'Kế hoạch đã được phê duyệt.'),
                        (string) $ma,
                        "plan-$ma-review-" . $kh['version'] . '-' . $b['decision']
                    ]
                );
                self::nhat_ky(
                    $u,
                    'production-plans',
                    $ma,
                    'REVIEW',
                    ['status' => $kh['status']],
                    [
                        'decision' => $b['decision'],
                        'confirm_plan_overage' => ($b['confirm_plan_overage'] ?? null) === true,
                        'reason' => dau_tien($b['reason'] ?? null, null)
                    ]
                );
                return self::chi_tiet($u, $ma);
            })
        );
    }
}
