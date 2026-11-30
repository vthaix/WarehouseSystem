<?php
// =============================================================================
// BÁO CÁO THÀNH PHẨM CỦA XƯỞNG (bảng BanBaoCaoSanXuat loại THANH_PHAM)
//   Thành phẩm làm ra ghi thành lô (ChiTietLo, chờ QC) và dòng ChiTietLoBaoCaoSanXuat;
//   nguyên vật liệu đã dùng là ChiTietBaoCaoSanXuat loại NVL_SU_DUNG.
//   Kiểu FINAL: báo cáo tổng kết một lần. Kiểu PART: từng phần, phần cuối xác nhận hoàn tất.
// Giống src/modules/production/FinishedReportService.js của bản Node.
// Thay view cũ: BaoCaoThanhPham = BanBaoCaoSanXuat có LoaiBaoCao='THANH_PHAM';
//               NguyenLieuSuDung = ChiTietBaoCaoSanXuat có LoaiChiTiet='NVL_SU_DUNG' (cột MaBaoCaoSanXuat đọc ra là finished_report_id).
// =============================================================================

class BaoCaoThanhPhamModel extends ModelCoSo
{
    /** Cột của báo cáo, đúng thứ tự view cũ BaoCaoThanhPham. */
    public const COT = 'r.MaBanGhi,r.Ma,r.MaKeHoachSanXuat,r.MaNguoiTao,r.GhiChu,r.TrangThai,r.NgayGui,r.PhienBan,r.NgayTao,r.NgayCapNhat,r.NgayHoanThanh,r.LoaiBaoCao,r.XacNhanHoanTat,r.KieuThanhPham';
    private const KHONG_THAY = 'Không tìm thấy báo cáo.';
    private const STT =
        '(SELECT COUNT(*)' .
        ' FROM DonHang prior' .
        ' WHERE prior.MaKhachHang=o.MaKhachHang' .
        ' AND prior.MaBanGhi<=o.MaBanGhi) AS order_sequence,(SELECT COUNT(*)' .
        ' FROM KeHoachSanXuat prior' .
        ' WHERE prior.MaDonHang=p.MaDonHang' .
        ' AND prior.MaBanGhi<=p.MaBanGhi) AS plan_sequence,(SELECT COUNT(*)' .
        ' FROM BanBaoCaoSanXuat prior' .
        ' JOIN KeHoachSanXuat pp ON pp.MaBanGhi=prior.MaKeHoachSanXuat' .
        ' JOIN DonHang oo ON oo.MaBanGhi=pp.MaDonHang' .
        " WHERE prior.LoaiBaoCao='THANH_PHAM' AND oo.MaKhachHang=o.MaKhachHang" .
        ' AND prior.MaBanGhi<=r.MaBanGhi) AS report_sequence';
    private const TU =
        ' FROM BanBaoCaoSanXuat r' .
        ' JOIN KeHoachSanXuat p ON p.MaBanGhi=r.MaKeHoachSanXuat' .
        ' JOIN DonHang o ON o.MaBanGhi=p.MaDonHang' .
        ' JOIN KhachHang c ON c.MaBanGhi=o.MaKhachHang';

    private static function xem_duoc(array $u, array $r): bool
    {
        return co_vai_tro($u, 'DIRECTOR') ||
            co_vai_tro($u, 'PLANNER') ||
            (co_vai_tro($u, 'WORKSHOP_OWNER') &&
                in_array((string) $r['workshop_id'], $u['workshop_ids'], true));
    }

    private static function trinh_bay(array $u, array $r): array
    {
        $kq = $r;
        if (isset($r['report_sequence'])) {
            $kq['display_code'] = MaChungTuModel::ma_hien_thi(
                $r['code'],
                MaChungTuModel::ma('BCTP', $r['customer_name'], (int) $r['report_sequence'])
            );
        }
        if (isset($r['order_sequence'])) {
            $kq['production_plan_display_code'] = MaChungTuModel::ma_hien_thi(
                $r['production_plan_code'],
                MaChungTuModel::ma('KHSX', $r['customer_name'], (int) $r['order_sequence']) .
                    ((int) $r['plan_sequence'] > 1
                        ? '-' . str_pad((string) $r['plan_sequence'], 2, '0', STR_PAD_LEFT)
                        : '')
            );
        }
        $kq['report_mode'] = dau_tien($r['KieuThanhPham'] ?? null, 'FINAL');
        unset($kq['KieuThanhPham']);
        $kq['production_completed'] =
            ($r['production_completed'] ?? null) === null ? null : (bool) $r['production_completed'];
        foreach (['id', 'production_plan_id', 'created_by', 'workshop_id'] as $k) {
            if (isset($kq[$k])) {
                $kq[$k] = chuoi_js($kq[$k]);
            }
        }
        $kq['completed_date'] = phan_ngay($kq['completed_date'] ?? null);
        $kq['actions'] =
            co_vai_tro($u, 'WORKSHOP_OWNER') &&
            in_array((string) $r['workshop_id'], $u['workshop_ids'], true) &&
            $r['status'] === 'DRAFT'
                ? ['edit', 'submit']
                : [];
        return $kq;
    }

    public static function danh_sach(array $u, array $q = []): array
    {
        kiem_vai_tro($u, quyen('read')['finished-reports']);
        chi_cac_truong($q, ['page', 'per_page', 'q', 'status', 'sort']);
        $trang = phan_trang($q);
        $dieu_kien = ["r.LoaiBaoCao='THANH_PHAM'"];
        $tham_so = [];
        if (!co_vai_tro($u, 'DIRECTOR') && !co_vai_tro($u, 'PLANNER')) {
            if (!$u['workshop_ids']) {
                $dieu_kien[] = '1=0';
            } else {
                $dieu_kien[] = 'p.MaXuong IN (' . self::dau_hoi($u['workshop_ids']) . ')';
                array_push($tham_so, ...$u['workshop_ids']);
            }
        }
        if (co_gia_tri($q['status'] ?? null)) {
            loi(
                !in_array($q['status'], ['DRAFT', 'SUBMITTED'], true),
                'VALIDATION_ERROR',
                'Trạng thái không hợp lệ.'
            );
            $dieu_kien[] = 'r.TrangThai=?';
            $tham_so[] = $q['status'];
        }
        if (co_gia_tri($q['q'] ?? null)) {
            kiem_chu($q['q'], 'q', 150);
            $dieu_kien[] = 'r.Ma LIKE ?';
            $tham_so[] = '%' . $q['q'] . '%';
        }
        loi(
            co_gia_tri($q['sort'] ?? null) && $q['sort'] !== 'newest',
            'VALIDATION_ERROR',
            'Cách sắp xếp không hợp lệ.'
        );
        $loc = ' WHERE ' . implode(' AND ', $dieu_kien);
        $tong = (int) self::mot(
            'SELECT COUNT(*) AS total' .
                ' FROM BanBaoCaoSanXuat r' .
                ' JOIN KeHoachSanXuat p ON p.MaBanGhi=r.MaKeHoachSanXuat' .
                $loc,
            $tham_so
        )['total'];
        $dong = self::tat_ca(
            'SELECT ' .
                self::COT .
                ',p.MaXuong,p.MaDonHang,o.MaKhachHang,o.Ma AS customer_order_code,p.Ma AS production_plan_code,c.Ten AS customer_name,' .
                self::STT .
                self::TU .
                $loc .
                ' ORDER BY r.MaBanGhi DESC LIMIT ? OFFSET ?',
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

    public static function chi_tiet(array $u, $ma): array
    {
        kiem_vai_tro($u, quyen('read')['finished-reports']);
        loi(!la_ma($ma), 'NOT_FOUND', self::KHONG_THAY, 404);
        $r = self::mot(
            'SELECT ' .
                self::COT .
                ',p.MaXuong,p.MaDonHang,o.MaKhachHang,o.Ma AS customer_order_code,p.Ma AS production_plan_code,c.Ten AS customer_name,' .
                self::STT .
                ',w.Ten AS workshop_name,u.HoTen AS created_by_name' .
                self::TU .
                ' JOIN Xuong w ON w.MaBanGhi=p.MaXuong' .
                ' JOIN NguoiDung u ON u.MaBanGhi=r.MaNguoiTao' .
                " WHERE r.LoaiBaoCao='THANH_PHAM' AND r.MaBanGhi=?",
            [(string) $ma]
        );
        loi(!$r || !self::xem_duoc($u, $r), 'NOT_FOUND', self::KHONG_THAY, 404);
        $thanh_pham = self::tat_ca(
            'SELECT o.*,l.MaMatHang,l.Ma AS lot_code,l.MaLoHang,h.Ma AS lot_header_code,' .
                'l.NgaySanXuat,l.HanSuDung,l.TrangThaiKiemTra,i.Ten AS item_name' .
                ' FROM ChiTietLoBaoCaoSanXuat o' .
                ' JOIN ChiTietLo l ON l.MaBanGhi=o.MaChiTietLo' .
                ' JOIN MatHang i ON i.MaBanGhi=l.MaMatHang' .
                ' LEFT JOIN LoHang h ON h.MaBanGhi=l.MaLoHang' .
                ' WHERE o.MaBaoCaoThanhPham=?' .
                ' ORDER BY o.MaBanGhi',
            [(string) $ma]
        );
        $nguyen_lieu = self::tat_ca(
            'SELECT m.MaBanGhi,m.MaBaoCaoSanXuat AS MaBaoCaoThanhPham,m.MaMatHang,m.SoLuongSuDung,' .
                'm.LoaiChiTiet,m.NgayTao,m.NgayCapNhat,i.Ten AS item_name' .
                ' FROM ChiTietBaoCaoSanXuat m' .
                ' JOIN MatHang i ON i.MaBanGhi=m.MaMatHang' .
                " WHERE m.LoaiChiTiet='NVL_SU_DUNG' AND m.MaBaoCaoSanXuat=?" .
                ' ORDER BY m.MaBanGhi',
            [(string) $ma]
        );
        $ban = $thanh_pham;
        if (
            ($r['KieuThanhPham'] ?? null) === 'PART' &&
            (int) $r['production_completed'] === 1 &&
            $r['status'] === 'SUBMITTED'
        ) {
            $ban = self::tat_ca(
                'SELECT o.SoLuong,l.MaMatHang,i.Ten AS item_name,l.MaBanGhi AS MaChiTietLo' .
                    ' FROM ChiTietLoBaoCaoSanXuat o' .
                    ' JOIN ChiTietLo l ON l.MaBanGhi=o.MaChiTietLo' .
                    ' JOIN MatHang i ON i.MaBanGhi=l.MaMatHang' .
                    ' WHERE ' .
                    KeHoachMuaBanModel::pham_vi_bao_cao_ban('o'),
                [(string) $ma]
            );
        }
        $kq = self::trinh_bay($u, $r);
        $kq['sale_outputs'] = array_map(
            fn($o) => array_merge($o, [
                'item_id' => (string) $o['item_id'],
                'lot_id' => (string) $o['lot_id']
            ]),
            $ban
        );
        $kq['outputs'] = array_map(
            fn($o) => array_merge($o, [
                'id' => (string) $o['id'],
                'lot_id' => (string) $o['lot_id'],
                'lot_header_id' => co_gia_tri($o['lot_header_id']) ? (string) $o['lot_header_id'] : null,
                'item_id' => (string) $o['item_id'],
                'manufactured_date' => phan_ngay($o['manufactured_date']),
                'expiry_date' => phan_ngay($o['expiry_date'])
            ]),
            $thanh_pham
        );
        $kq['materials'] = array_map(
            fn($m) => array_merge($m, ['id' => (string) $m['id'], 'item_id' => (string) $m['item_id']]),
            $nguyen_lieu
        );
        return $kq;
    }

    /** Ngày hoàn thành từ ngày bắt đầu kế hoạch đến hạn giao; ngày sản xuất các lô từ ngày bắt đầu đến ngày hoàn thành. */
    private static function kiem_thoi_gian(array $kh, $ngay_xong, $thanh_pham): void
    {
        LoHangModel::ngay_thuc_te($ngay_xong, 'completed_date');
        $don = self::mot('SELECT NgayGiaoChamNhat FROM DonHang WHERE MaBanGhi=?', [
            (string) $kh['customer_order_id']
        ]);
        $bat_dau = phan_ngay($kh['start_date']);
        loi(
            $ngay_xong < $bat_dau || ($don && $ngay_xong > phan_ngay($don['latest_delivery_date'])),
            'VALIDATION_ERROR',
            'Ngày hoàn thành phải từ ngày bắt đầu sản xuất đến hạn giao đơn hàng.'
        );
        foreach (is_array($thanh_pham) ? $thanh_pham : [] as $o) {
            $ngay_sx = is_array($o) ? $o['manufactured_date'] ?? null : null;
            loi(
                $ngay_sx !== null && ($ngay_sx > $ngay_xong || $ngay_sx < $bat_dau),
                'VALIDATION_ERROR',
                'Ngày sản xuất thành phẩm phải từ ngày bắt đầu kế hoạch đến ngày hoàn thành báo cáo.'
            );
        }
    }

    /**
     * Kiểm tra các lô thành phẩm và nguyên vật liệu đã dùng (giống validate()).
     * $thanh_pham truyền tham chiếu: báo cáo từng phần chưa có mã lô thì được gán mã mới vào chính dữ liệu gửi lên.
     */
    private static function kiem(
        array $kh,
        &$thanh_pham,
        $nguyen_lieu,
        $tru = null,
        bool $tung_phan = false
    ): array {
        $lo_tung_dot = self::tat_ca(
            'SELECT l.*' .
                ' FROM ChiTietLo l' .
                ' JOIN PhieuYeuCauNhapXuat r ON r.MaBanGhi=l.MaYeuCauNhapThanhPham' .
                " WHERE l.MaKeHoachSanXuat=? AND (r.TrangThai<>'CANCELLED' OR EXISTS(SELECT 1" .
                ' FROM PhieuKho d' .
                ' WHERE d.MaYeuCauKho=r.MaBanGhi)) FOR UPDATE',
            [(string) $kh['id']]
        );
        $lo_theo_ma = [];
        if (!$tung_phan) {
            foreach ($lo_tung_dot as $l) {
                $lo_theo_ma[$l['code']] = $l;
            }
        }
        loi(
            !is_array($thanh_pham) || !array_is_list($thanh_pham) || !$thanh_pham || count($thanh_pham) > 100,
            'VALIDATION_ERROR',
            'Báo cáo cần 1 đến 100 lô thành phẩm.'
        );
        loi(
            !is_array($nguyen_lieu) || !array_is_list($nguyen_lieu) || count($nguyen_lieu) > 100,
            'VALIDATION_ERROR',
            'Danh sách nguyên liệu không hợp lệ.'
        );
        $ma_lo = [];
        $nvl_da_co = [];
        foreach ($thanh_pham as &$o) {
            chi_cac_truong($o, ['item_id', 'lot_code', 'quantity', 'manufactured_date', 'expiry_date']);
            loi(!la_ma($o['item_id'] ?? null), 'VALIDATION_ERROR', 'Thành phẩm không hợp lệ.');
            if (
                $tung_phan &&
                (!co_gia_tri($o['lot_code'] ?? null) ||
                    preg_match('/^TP-PHAN-|[a-f0-9]{8}-[a-f0-9]{4}-/i', chuoi_js($o['lot_code'])))
            ) {
                $o['lot_code'] = MaChungTuModel::ma_lo_thanh_pham($kh['id'], $o['item_id']);
            }
            kiem_chu($o['lot_code'] ?? null, 'lot_code', 50);
            loi(in_array($o['lot_code'], $ma_lo, true), 'VALIDATION_ERROR', 'Mã lô trùng trong báo cáo.');
            $ma_lo[] = $o['lot_code'];
            so_luong($o['quantity'] ?? null);
            $cu = $lo_theo_ma[$o['lot_code']] ?? null;
            if ($cu) {
                loi(
                    (string) $cu['item_id'] !== chuoi_js($o['item_id']) ||
                        so_luong((string) $cu['received_quantity']) !== so_luong($o['quantity']) ||
                        phan_ngay($cu['manufactured_date']) !== ($o['manufactured_date'] ?? null) ||
                        (phan_ngay($cu['expiry_date']) ?: null) !== ($o['expiry_date'] ?? null ?: null),
                    'IMMUTABLE_LOT',
                    'Dòng lô nhập từng phần phải giữ nguyên mặt hàng, số lượng và ngày.',
                    409
                );
            }
            LoHangModel::ngay_thuc_te($o['manufactured_date'] ?? null, 'manufactured_date');
            if (co_gia_tri($o['expiry_date'] ?? null)) {
                kiem_ngay($o['expiry_date'], 'expiry_date', !$cu);
            }
            loi(
                co_gia_tri($o['expiry_date'] ?? null) && $o['expiry_date'] < $o['manufactured_date'],
                'VALIDATION_ERROR',
                'Hạn sử dụng trước ngày sản xuất.'
            );
        }
        unset($o);
        foreach ($nguyen_lieu as $l) {
            chi_cac_truong($l, ['item_id', 'used_quantity']);
            loi(
                !la_ma($l['item_id'] ?? null) || in_array(chuoi_js($l['item_id']), $nvl_da_co, true),
                'VALIDATION_ERROR',
                'Nguyên liệu trùng hoặc không hợp lệ.'
            );
            $nvl_da_co[] = chuoi_js($l['item_id']);
            so_luong($l['used_quantity'] ?? null);
        }
        $ke_hoach = self::tat_ca(
            'SELECT MaMatHang,SoLuong' .
                ' FROM ChiTietKeHoachSanXuat' .
                " WHERE LoaiChiTiet='THANH_PHAM' AND MaKeHoachSanXuat=?",
            [(string) $kh['id']]
        );
        if (!$tung_phan) {
            foreach ($lo_tung_dot as $l) {
                loi(
                    !in_array($l['code'], $ma_lo, true),
                    'PARTIAL_LOTS_REQUIRED',
                    'Báo cáo tổng kết phải bao gồm mọi dòng lô đã ghi nhận của các đợt nhập.',
                    409
                );
            }
        }
        $con = [];
        foreach ($ke_hoach as $l) {
            $con[(string) $l['item_id']] = so_luong((string) $l['quantity']);
        }
        $loai_tru = $tru !== null ? ' AND r.MaBanGhi<>?' : '';
        $ma_tru = $tru !== null ? [(string) $tru] : [];
        $da_bao = self::tat_ca(
            'SELECT l.MaMatHang,o.SoLuong' .
                ' FROM ChiTietLoBaoCaoSanXuat o' .
                ' JOIN ChiTietLo l ON l.MaBanGhi=o.MaChiTietLo' .
                ' JOIN BanBaoCaoSanXuat r ON r.MaBanGhi=o.MaBaoCaoThanhPham' .
                " AND r.LoaiBaoCao='THANH_PHAM'" .
                ' WHERE r.MaKeHoachSanXuat=?' .
                $loai_tru,
            [(string) $kh['id'], ...$ma_tru]
        );
        foreach (array_merge($da_bao, $thanh_pham) as $l) {
            $k = chuoi_js($l['item_id']);
            $sau = ($con[$k] ?? 0) - so_luong(chuoi_js($l['quantity']));
            loi(!array_key_exists($k, $con), 'VALIDATION_ERROR', 'Thành phẩm không thuộc kế hoạch.');
            if ($tung_phan) {
                loi(
                    $sau < 0,
                    'SOURCE_LIMIT_EXCEEDED',
                    'Tổng lượng các phần thành phẩm vượt số lượng trong kế hoạch.'
                );
            }
            $con[$k] = $sau;
        }
        $duoc_dung = [];
        foreach (
            self::tat_ca(
                'SELECT MaMatHang,SoLuongCan' .
                    ' FROM ChiTietKeHoachSanXuat' .
                    " WHERE LoaiChiTiet='NGUYEN_VAT_LIEU' AND MaKeHoachSanXuat=?" .
                    ' UNION' .
                    ' SELECT d.MaMatHang,d.SoLuongCan' .
                    ' FROM ChiTietBaoCaoSanXuat d' .
                    " JOIN BanBaoCaoSanXuat r ON r.MaBanGhi=d.MaBaoCaoSanXuat AND r.LoaiBaoCao='SAN_XUAT'" .
                    " WHERE d.LoaiChiTiet='NHU_CAU' AND r.MaKeHoachSanXuat=? AND r.TrangThai='SUBMITTED'",
                [(string) $kh['id'], (string) $kh['id']]
            )
            as $l
        ) {
            $duoc_dung[(string) $l['item_id']] = true;
        }
        foreach ($nguyen_lieu as $l) {
            loi(
                !isset($duoc_dung[chuoi_js($l['item_id'])]),
                'VALIDATION_ERROR',
                'Nguyên liệu chưa có trong kế hoạch.'
            );
        }
        $da_cap = [];
        foreach (
            self::tat_ca(
                'SELECT l.MaMatHang,SUM(d.SoLuong) AS SoLuong' .
                    ' FROM ChiTietPhieuKho d' .
                    ' JOIN ChiTietLo l ON l.MaBanGhi=d.MaChiTietLo' .
                    ' JOIN PhieuKho doc ON doc.MaBanGhi=d.MaPhieuKho' .
                    ' JOIN PhieuYeuCauNhapXuat r ON r.MaBanGhi=doc.MaYeuCauKho' .
                    " WHERE r.MaKeHoachSanXuat=? AND r.PhuongThuc='PRODUCTION_ISSUE' AND doc.Kieu='OUT'" .
                    ' GROUP BY l.MaMatHang',
                [(string) $kh['id']]
            )
            as $r
        ) {
            $da_cap[(string) $r['item_id']] = so_luong((string) $r['quantity'], false);
        }
        $da_dung = self::tat_ca(
            'SELECT m.MaMatHang,m.SoLuongSuDung' .
                ' FROM ChiTietBaoCaoSanXuat m' .
                ' JOIN BanBaoCaoSanXuat r ON r.MaBanGhi=m.MaBaoCaoSanXuat' .
                " AND r.LoaiBaoCao='THANH_PHAM'" .
                " WHERE m.LoaiChiTiet='NVL_SU_DUNG' AND r.MaKeHoachSanXuat=?" .
                $loai_tru,
            [(string) $kh['id'], ...$ma_tru]
        );
        foreach (array_merge($da_dung, $nguyen_lieu) as $l) {
            $k = chuoi_js($l['item_id']);
            $sau = ($da_cap[$k] ?? 0) - so_luong(chuoi_js($l['used_quantity']));
            loi(
                $sau < 0,
                'SOURCE_LIMIT_EXCEEDED',
                'Tiêu hao vượt lượng nguyên vật liệu thực tế đã cấp cho kế hoạch.'
            );
            $da_cap[$k] = $sau;
        }
        return [
            'outputs' => array_map(
                fn($o) => [
                    'item_id' => chuoi_js($o['item_id']),
                    'lot_code' => cat_trang($o['lot_code']),
                    'quantity' => thap_phan(so_luong($o['quantity'])),
                    'manufactured_date' => $o['manufactured_date'],
                    'expiry_date' => dau_tien($o['expiry_date'] ?? null, null),
                    'existing_lot_id' => isset($lo_theo_ma[$o['lot_code']])
                        ? (string) $lo_theo_ma[$o['lot_code']]['id']
                        : null
                ],
                $thanh_pham
            ),
            'materials' => array_map(
                fn($l) => [
                    'item_id' => chuoi_js($l['item_id']),
                    'used_quantity' => thap_phan(so_luong($l['used_quantity']))
                ],
                $nguyen_lieu
            )
        ];
    }

    /** Ghi lô thành phẩm, dòng chi tiết báo cáo và nguyên vật liệu đã dùng (giống saveLines()). */
    private static function ghi_dong($ma, $ma_kh, array $du_lieu, bool $tung_phan): void
    {
        $dau_lo = $tung_phan ? MaChungTuModel::dau_lo_thanh_pham($ma_kh) : null;
        foreach ($du_lieu['outputs'] as $o) {
            $ma_lo =
                $o['existing_lot_id'] ??
                LoHangModel::them_chi_tiet_lo([
                    'Ma' => $o['lot_code'],
                    'MaMatHang' => $o['item_id'],
                    'MaChiTietDonMuaHang' => null,
                    'MaKeHoachSanXuat' => (string) $ma_kh,
                    'NgaySanXuat' => $o['manufactured_date'],
                    'HanSuDung' => $o['expiry_date'],
                    'SoLuongNhan' => $o['quantity'],
                    'TrangThaiKiemTra' => 'PENDING',
                    'PhienBan' => 1,
                    'MaLoHang' => $dau_lo
                ]);
            self::ghi(
                'INSERT INTO ChiTietBaoCaoSanXuat (MaBaoCaoSanXuat,MaMatHang,LoaiChiTiet,SoLuong)' .
                    " VALUES (?,?,'THANH_PHAM',?)" .
                    ' ON DUPLICATE KEY UPDATE SoLuong=SoLuong+VALUES(SoLuong)',
                [(string) $ma, $o['item_id'], $o['quantity']]
            );
            $chi_tiet = self::mot(
                'SELECT MaBanGhi FROM ChiTietBaoCaoSanXuat WHERE MaBaoCaoSanXuat=? AND MaMatHang=?',
                [(string) $ma, $o['item_id']]
            );
            self::ghi(
                'INSERT INTO ChiTietLoBaoCaoSanXuat (MaBaoCaoThanhPham,MaChiTietLo,SoLuong,' .
                    'MaChiTietBaoCao)' .
                    ' VALUES (?,?,?,?)',
                [(string) $ma, (string) $ma_lo, $o['quantity'], $chi_tiet['id']]
            );
        }
        foreach ($du_lieu['materials'] as $l) {
            self::ghi(
                'INSERT INTO ChiTietBaoCaoSanXuat (MaBaoCaoSanXuat,MaMatHang,SoLuongSuDung,' .
                    'LoaiChiTiet)' .
                    " VALUES (?,?,?,'NVL_SU_DUNG')",
                [(string) $ma, $l['item_id'], $l['used_quantity']]
            );
        }
    }

    private static function nhat_ky(array $u, $ma, string $hanh_dong, $truoc, $sau): void
    {
        self::ghi(
            'INSERT INTO NhatKyHeThong (MaNguoiThucHien,LoaiTaiNguyen,MaTaiNguyen,HanhDong,' .
                'DuLieuTruoc,DuLieuSau,MaYeuCau)' .
                " VALUES (?,'finished-reports',?,?,?,?,?)",
            [
                $u['id'],
                (string) $ma,
                $hanh_dong,
                $truoc === null ? null : ma_hoa_json($truoc),
                ma_hoa_json($sau),
                ma_yeu_cau()
            ]
        );
    }

    private static function ke_hoach_cua_xuong(array $u, $ma_kh, string $bao): array
    {
        $kh = self::mot('SELECT * FROM KeHoachSanXuat WHERE MaBanGhi=? FOR UPDATE', [chuoi_js($ma_kh)]);
        loi(!$kh || !in_array((string) $kh['workshop_id'], $u['workshop_ids'], true), 'NOT_FOUND', $bao, 404);
        return $kh;
    }

    public static function tao(array $u, $b): array
    {
        kiem_vai_tro($u, ['WORKSHOP_OWNER']);
        chi_cac_truong($b, [
            'production_plan_id',
            'completed_date',
            'production_completed',
            'report_mode',
            'note',
            'outputs',
            'materials'
        ]);
        loi(!la_ma($b['production_plan_id'] ?? null), 'VALIDATION_ERROR', 'Kế hoạch sản xuất không hợp lệ.');
        LoHangModel::ngay_thuc_te($b['completed_date'] ?? null, 'completed_date');
        $tung_phan = ($b['report_mode'] ?? null) === 'PART';
        loi(
            array_key_exists('report_mode', $b) && !in_array($b['report_mode'], ['PART', 'FINAL'], true),
            'VALIDATION_ERROR',
            'Loại báo cáo thành phẩm không hợp lệ.'
        );
        loi(
            $tung_phan
                ? !is_bool($b['production_completed'] ?? null)
                : ($b['production_completed'] ?? null) !== true,
            'VALIDATION_ERROR',
            'Chọn trạng thái hoàn tất của đợt sản xuất.'
        );
        if (array_key_exists('note', $b)) {
            kiem_chu($b['note'], 'note', 5000, false);
        }
        $ma = self::giao_dich_bao_loi(function () use ($u, $b, $tung_phan) {
            $kh = self::ke_hoach_cua_xuong(
                $u,
                $b['production_plan_id'],
                'Không tìm thấy kế hoạch thuộc xưởng.'
            );
            kiem_trang_thai($kh, ['APPROVED', 'IN_PROGRESS']);
            self::kiem_thoi_gian(
                $kh,
                $b['completed_date'],
                co_gia_tri($b['outputs'] ?? null) ? $b['outputs'] : []
            );
            $thanh_pham = $b['outputs'] ?? null;
            $du_lieu = self::kiem(
                $kh,
                $thanh_pham,
                co_gia_tri($b['materials'] ?? null) ? $b['materials'] : [],
                null,
                $tung_phan
            );
            $kh_hang = self::mot(
                'SELECT c.MaBanGhi,c.Ten' .
                    ' FROM DonHang o' .
                    ' JOIN KhachHang c ON c.MaBanGhi=o.MaKhachHang' .
                    ' WHERE o.MaBanGhi=? FOR UPDATE',
                [(string) $kh['customer_order_id']]
            );
            $stt = (int) self::mot(
                'SELECT COUNT(*) AS total' .
                    ' FROM BanBaoCaoSanXuat r' .
                    ' JOIN KeHoachSanXuat p ON p.MaBanGhi=r.MaKeHoachSanXuat' .
                    ' JOIN DonHang o ON o.MaBanGhi=p.MaDonHang' .
                    " WHERE r.LoaiBaoCao='THANH_PHAM' AND o.MaKhachHang=?",
                [$kh_hang['id']]
            )['total'];
            $code = MaChungTuModel::phan_biet_trung_ten(
                'BanBaoCaoSanXuat',
                MaChungTuModel::ma('BCTP', $kh_hang['name'], $stt + 1),
                $kh_hang['id']
            );
            loi(
                (bool) self::tat_ca(
                    'SELECT MaBanGhi' .
                        ' FROM BanBaoCaoSanXuat' .
                        " WHERE LoaiBaoCao='THANH_PHAM' AND MaKeHoachSanXuat=? AND (KieuThanhPham='FINAL'" .
                        ' OR XacNhanHoanTat=1) FOR UPDATE',
                    [(string) $kh['id']]
                ),
                'IN_USE',
                'Kế hoạch đã có báo cáo thành phẩm tổng kết; hãy hoàn thiện báo cáo hiện có.',
                409
            );
            $ma = self::ghi(
                'INSERT INTO BanBaoCaoSanXuat (Ma,MaKeHoachSanXuat,MaNguoiTao,NgayHoanThanh,GhiChu,' .
                    'TrangThai,PhienBan,LoaiBaoCao,XacNhanHoanTat)' .
                    " VALUES (?,?,?,?,?,'DRAFT',1,'THANH_PHAM',1)",
                [
                    $code,
                    $b['production_plan_id'],
                    $u['id'],
                    $b['completed_date'],
                    dau_tien($b['note'] ?? null, null)
                ]
            );
            self::ghi(
                'UPDATE BanBaoCaoSanXuat' .
                    ' SET KieuThanhPham=?,XacNhanHoanTat=?' .
                    " WHERE MaBanGhi=? AND LoaiBaoCao='THANH_PHAM'",
                [$tung_phan ? 'PART' : 'FINAL', $b['production_completed'], $ma]
            );
            self::ghi_dong($ma, $kh['id'], $du_lieu, $tung_phan);
            self::nhat_ky($u, $ma, 'CREATE', null, [
                'code' => $code,
                'production_plan_id' => $b['production_plan_id']
            ]);
            return $ma;
        }, 'Mã lô hoặc báo cáo đã tồn tại.');
        return self::chi_tiet($u, $ma);
    }

    public static function sua(array $u, $ma, $b): array
    {
        kiem_vai_tro($u, ['WORKSHOP_OWNER']);
        chi_cac_truong($b, [
            'version',
            'completed_date',
            'production_completed',
            'note',
            'outputs',
            'materials'
        ]);
        loi(!is_int($b['version'] ?? null), 'VALIDATION_ERROR', 'Thiếu phiên bản báo cáo.');
        loi(
            !array_intersect(
                ['completed_date', 'note', 'outputs', 'materials', 'production_completed'],
                array_keys($b)
            ),
            'VALIDATION_ERROR',
            'Không có nội dung cần sửa.'
        );
        if (array_key_exists('completed_date', $b)) {
            LoHangModel::ngay_thuc_te($b['completed_date'], 'completed_date');
        }
        loi(
            array_key_exists('production_completed', $b) && !is_bool($b['production_completed']),
            'VALIDATION_ERROR',
            'Trạng thái hoàn tất không hợp lệ.'
        );
        if (array_key_exists('note', $b)) {
            kiem_chu($b['note'], 'note', 5000, false);
        }
        self::giao_dich_bao_loi(
            function () use ($u, $ma, &$b) {
                $nguon = self::mot(
                    'SELECT MaKeHoachSanXuat' .
                        ' FROM BanBaoCaoSanXuat' .
                        " WHERE LoaiBaoCao='THANH_PHAM' AND MaBanGhi=?",
                    [chuoi_js($ma)]
                );
                loi(!$nguon, 'NOT_FOUND', self::KHONG_THAY, 404);
                $kh = self::ke_hoach_cua_xuong($u, $nguon['production_plan_id'], self::KHONG_THAY);
                $r = self::mot(
                    'SELECT ' .
                        str_replace('r.', '', self::COT) .
                        " FROM BanBaoCaoSanXuat WHERE LoaiBaoCao='THANH_PHAM' AND MaBanGhi=? FOR UPDATE",
                    [chuoi_js($ma)]
                );
                kiem_phien_ban($r, $b['version']);
                kiem_trang_thai($r, ['DRAFT']);
                $hien_tai = self::chi_tiet($u, $ma);
                self::kiem_thoi_gian(
                    $kh,
                    dau_tien($b['completed_date'] ?? null, phan_ngay($r['completed_date'])),
                    co_gia_tri($b['outputs'] ?? null) ? $b['outputs'] : $hien_tai['outputs']
                );
                loi(
                    ($r['KieuThanhPham'] ?? null) !== 'PART' &&
                        ($b['production_completed'] ?? null) === false,
                    'VALIDATION_ERROR',
                    'Báo cáo tổng kết cũ phải xác nhận hoàn tất.'
                );
                if (array_key_exists('production_completed', $b)) {
                    self::ghi(
                        'UPDATE BanBaoCaoSanXuat' .
                            ' SET XacNhanHoanTat=?' .
                            " WHERE MaBanGhi=? AND LoaiBaoCao='THANH_PHAM'",
                        [$b['production_completed'], chuoi_js($ma)]
                    );
                }
                if (array_key_exists('outputs', $b) || array_key_exists('materials', $b)) {
                    $hien_tai = self::chi_tiet($u, $ma);
                    $dung_gui_len = co_gia_tri($b['outputs'] ?? null);
                    $thanh_pham = $dung_gui_len
                        ? $b['outputs']
                        : array_map(
                            fn($l) => [
                                'item_id' => $l['item_id'],
                                'lot_code' => $l['lot_code'],
                                'quantity' => chuoi_js($l['quantity']),
                                'manufactured_date' => phan_ngay($l['manufactured_date']),
                                'expiry_date' => phan_ngay($l['expiry_date'])
                            ],
                            $hien_tai['outputs']
                        );
                    $nguyen_lieu = co_gia_tri($b['materials'] ?? null)
                        ? $b['materials']
                        : array_map(
                            fn($l) => [
                                'item_id' => $l['item_id'],
                                'used_quantity' => chuoi_js($l['used_quantity'])
                            ],
                            $hien_tai['materials']
                        );
                    $du_lieu = self::kiem(
                        $kh,
                        $thanh_pham,
                        $nguyen_lieu,
                        $ma,
                        ($r['KieuThanhPham'] ?? null) === 'PART'
                    );
                    if ($dung_gui_len) {
                        $b['outputs'] = $thanh_pham;
                    }
                    $lo = self::tat_ca(
                        'SELECT l.MaBanGhi,l.TrangThaiKiemTra,l.MaYeuCauNhapThanhPham' .
                            ' FROM ChiTietLo l' .
                            ' JOIN ChiTietLoBaoCaoSanXuat o ON o.MaChiTietLo=l.MaBanGhi' .
                            ' WHERE o.MaBaoCaoThanhPham=? FOR UPDATE',
                        [chuoi_js($ma)]
                    );
                    foreach ($lo as $l) {
                        loi(
                            $l['qc_status'] !== 'PENDING' && !co_gia_tri($l['production_receipt_request_id']),
                            'INVALID_STATE',
                            'Lô đã có kết quả QC.',
                            409
                        );
                    }
                    self::ghi('DELETE FROM ChiTietLoBaoCaoSanXuat WHERE MaBaoCaoThanhPham=?', [
                        chuoi_js($ma)
                    ]);
                    self::ghi(
                        'DELETE' .
                            ' FROM ChiTietBaoCaoSanXuat' .
                            " WHERE MaBaoCaoSanXuat=? AND LoaiChiTiet='NVL_SU_DUNG'",
                        [chuoi_js($ma)]
                    );
                    self::ghi('DELETE FROM ChiTietBaoCaoSanXuat WHERE MaBaoCaoSanXuat=?', [chuoi_js($ma)]);
                    foreach ($lo as $l) {
                        if (!co_gia_tri($l['production_receipt_request_id'])) {
                            self::ghi('DELETE FROM ChiTietLo WHERE MaBanGhi=?', [(string) $l['id']]);
                        }
                    }
                    self::ghi_dong($ma, $kh['id'], $du_lieu, ($r['KieuThanhPham'] ?? null) === 'PART');
                }
                self::ghi(
                    'UPDATE BanBaoCaoSanXuat' .
                        ' SET NgayHoanThanh=?,GhiChu=?,PhienBan=PhienBan+1' .
                        " WHERE MaBanGhi=? AND LoaiBaoCao='THANH_PHAM'",
                    [
                        dau_tien($b['completed_date'] ?? null, phan_ngay($r['completed_date'])),
                        array_key_exists('note', $b) ? dau_tien($b['note'], null) : $r['note'],
                        chuoi_js($ma)
                    ]
                );
                self::nhat_ky($u, $ma, 'UPDATE', ['version' => $r['version']], $b);
            },
            'Mã lô đã tồn tại.',
            'Lô đã được sử dụng.'
        );
        return self::chi_tiet($u, $ma);
    }

    public static function gui(array $u, $ma, $b): array
    {
        kiem_vai_tro($u, ['WORKSHOP_OWNER']);
        chi_cac_truong($b, ['version']);
        loi(!is_int($b['version'] ?? null), 'VALIDATION_ERROR', 'Thiếu phiên bản báo cáo.');
        self::giao_dich(function () use ($u, $ma, $b) {
            $r = self::mot(
                'SELECT ' .
                    self::COT .
                    ',p.MaXuong' .
                    ' FROM BanBaoCaoSanXuat r' .
                    ' JOIN KeHoachSanXuat p ON p.MaBanGhi=r.MaKeHoachSanXuat' .
                    " WHERE r.LoaiBaoCao='THANH_PHAM' AND r.MaBanGhi=? FOR UPDATE",
                [chuoi_js($ma)]
            );
            loi(
                !$r || !in_array((string) $r['workshop_id'], $u['workshop_ids'], true),
                'NOT_FOUND',
                self::KHONG_THAY,
                404
            );
            kiem_phien_ban($r, $b['version']);
            kiem_trang_thai($r, ['DRAFT']);
            $tung_phan = ($r['KieuThanhPham'] ?? null) === 'PART';
            loi(
                !$tung_phan && !$r['production_completed'],
                'INVALID_STATE',
                'Cần xác nhận đã hoàn tất toàn bộ sản xuất trước khi gửi tổng kết.',
                409
            );
            if ($tung_phan && $r['production_completed']) {
                loi(
                    (bool) self::tat_ca(
                        'SELECT MaBanGhi' .
                            ' FROM BanBaoCaoSanXuat' .
                            " WHERE LoaiBaoCao='THANH_PHAM' AND MaKeHoachSanXuat=? AND MaBanGhi<>?" .
                            " AND TrangThai='DRAFT' FOR UPDATE",
                        [(string) $r['production_plan_id'], chuoi_js($ma)]
                    ),
                    'INVALID_STATE',
                    'Còn báo cáo thành phẩm nháp của phần trước; hoàn thiện trước khi xác nhận đợt cuối.',
                    409
                );
            }
            loi(
                !(int) self::mot(
                    'SELECT COUNT(*) AS total FROM ChiTietLoBaoCaoSanXuat WHERE MaBaoCaoThanhPham=?',
                    [chuoi_js($ma)]
                )['total'],
                'INVALID_STATE',
                'Báo cáo chưa có lô thành phẩm.',
                409
            );
            self::ghi(
                'UPDATE BanBaoCaoSanXuat' .
                    " SET TrangThai='SUBMITTED',NgayGui=UTC_TIMESTAMP(6),PhienBan=PhienBan+1" .
                    " WHERE MaBanGhi=? AND LoaiBaoCao='THANH_PHAM'",
                [chuoi_js($ma)]
            );
            self::ghi(
                'UPDATE KeHoachSanXuat' .
                    ' SET TrangThai=?,PhienBan=PhienBan+1' .
                    " WHERE MaBanGhi=? AND TrangThai IN ('APPROVED','IN_PROGRESS')",
                [$r['production_completed'] ? 'COMPLETED' : 'IN_PROGRESS', (string) $r['production_plan_id']]
            );
            self::nhat_ky($u, $ma, 'SUBMIT', ['status' => 'DRAFT'], ['status' => 'SUBMITTED']);
            self::ghi(
                'INSERT INTO ThongBao (MaNguoiDung,TieuDeThongBao,NoiDung,LoaiTaiNguyen,MaTaiNguyen,' .
                    'KhoaThongBao)' .
                    " SELECT DISTINCT u.MaBanGhi,?,?, 'finished-reports',?,?" .
                    ' FROM NguoiDung u' .
                    ' JOIN NguoiDungVaiTro ur ON ur.MaNguoiDung=u.MaBanGhi' .
                    ' JOIN VaiTro r ON r.MaBanGhi=ur.MaVaiTro' .
                    " WHERE r.Ma='DIRECTOR'" .
                    ' ON DUPLICATE KEY UPDATE MaBanGhi=ThongBao.MaBanGhi',
                [
                    'Báo cáo thành phẩm ' . $r['code'] . ' đã gửi',
                    'Báo cáo thành phẩm ' . $r['code'] . ' đã gửi',
                    chuoi_js($ma),
                    'finished-' . chuoi_js($ma) . '-submitted'
                ]
            );
        });
        return self::chi_tiet($u, $ma);
    }
}
