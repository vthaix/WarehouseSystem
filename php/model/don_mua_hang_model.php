<?php
// =============================================================================
// ĐƠN MUA NGUYÊN VẬT LIỆU (bảng DonMuaHang, ChiTietDonMuaHang)
//   UC-14 Xem đơn mua      → danh_sach(), chi_tiet()
//   UC-27 Lập đơn mua      → tao(): theo kế hoạch mua đã duyệt (PLAN) hoặc lập trực tiếp (MANUAL)
// Giống src/modules/purchasing/PurchaseOrderService.js của bản Node.
// Điều kiện của trigger cũ KiemDuyetDonMua được kiểm tra trong tao() trước khi thêm đơn.
// =============================================================================

class DonMuaHangModel extends ModelCoSo
{
    private const CHON =
        "SELECT p.*,COALESCE(s.Ten,'Nhiều nhà cung cấp') AS supplier_name," .
        '(SELECT COUNT(*)' .
        ' FROM DonMuaHang prior' .
        ' WHERE (prior.MaNhaCungCap=p.MaNhaCungCap OR (prior.MaNhaCungCap IS NULL' .
        ' AND p.MaNhaCungCap IS NULL)) AND prior.MaBanGhi<=p.MaBanGhi) AS purchase_sequence' .
        ' FROM DonMuaHang p' .
        ' LEFT JOIN NhaCungCap s ON s.MaBanGhi=p.MaNhaCungCap';

    private static function trinh_bay(array $r): array
    {
        $r['actions'] = [];
        if (isset($r['purchase_sequence'])) {
            $r['display_code'] = MaChungTuModel::ma_hien_thi(
                $r['code'],
                MaChungTuModel::ma(
                    'DM',
                    co_gia_tri($r['supplier_id']) ? $r['supplier_name'] : 'NHIEUNHACUNGCAP',
                    (int) $r['purchase_sequence']
                )
            );
        }
        foreach (['id', 'business_plan_id', 'supplier_id', 'created_by', 'production_report_id'] as $k) {
            if (isset($r[$k])) {
                $r[$k] = chuoi_js($r[$k]);
            }
        }
        $r['expected_delivery_date'] = phan_ngay($r['expected_delivery_date'] ?? null);
        return $r;
    }

    public static function danh_sach(array $u, array $q = []): array
    {
        kiem_vai_tro($u, quyen('read')['purchase-orders']);
        chi_cac_truong($q, ['page', 'per_page', 'q', 'status', 'sort']);
        $trang = phan_trang($q);
        $dieu_kien = [];
        $tham_so = [];
        if (co_gia_tri($q['q'] ?? null)) {
            kiem_chu($q['q'], 'q', 150);
            $dieu_kien[] = 'p.Ma LIKE ?';
            $tham_so[] = '%' . $q['q'] . '%';
        }
        if (co_gia_tri($q['status'] ?? null)) {
            loi(
                !in_array($q['status'], ['PENDING', 'PARTIALLY_RECEIVED', 'RECEIVED', 'CANCELLED'], true),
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
        $tong = (int) self::mot('SELECT COUNT(*) AS total FROM DonMuaHang p' . $loc, $tham_so)['total'];
        $dong = self::tat_ca(self::CHON . $loc . ' ORDER BY p.MaBanGhi DESC LIMIT ? OFFSET ?', [
            ...$tham_so,
            $trang['per_page'],
            $trang['offset']
        ]);
        return [
            'data' => array_map(fn($r) => self::trinh_bay($r), $dong),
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
        kiem_vai_tro($u, quyen('read')['purchase-orders']);
        loi(!la_ma($ma), 'NOT_FOUND', 'Không tìm thấy đơn mua.', 404);
        $don = self::mot(self::CHON . ' WHERE p.MaBanGhi=?', [(string) $ma]);
        loi(!$don, 'NOT_FOUND', 'Không tìm thấy đơn mua.', 404);
        $dong = self::tat_ca(
            'SELECT l.*,i.Ma AS item_code,i.Ten AS item_name,u.Ten AS unit_name,' .
                's.Ten AS supplier_name' .
                ' FROM ChiTietDonMuaHang l' .
                ' JOIN MatHang i ON i.MaBanGhi=l.MaMatHang' .
                ' JOIN DonViTinh u ON u.MaBanGhi=i.MaDonViTinh' .
                ' LEFT JOIN NhaCungCap s ON s.MaBanGhi=l.MaNhaCungCap' .
                ' WHERE l.MaDonMuaHang=?' .
                ' ORDER BY l.MaBanGhi',
            [(string) $ma]
        );
        $kq = self::trinh_bay($don);
        $kq['lines'] = array_map(
            fn($l) => array_merge($l, [
                'shelf_life_days' => $l['SoNgayHanDung'] ?? null,
                'id' => (string) $l['id'],
                'item_id' => (string) $l['item_id'],
                'supplier_id' => $l['supplier_id'] === null ? null : (string) $l['supplier_id'],
                'purchase_order_id' => (string) $l['purchase_order_id'],
                'business_plan_line_id' =>
                    $l['business_plan_line_id'] === null ? null : (string) $l['business_plan_line_id']
            ]),
            $dong
        );
        return $kq;
    }

    public static function tao(array $u, $b): array
    {
        kiem_vai_tro($u, ['PURCHASER']);
        chi_cac_truong($b, [
            'source_mode',
            'supplier_id',
            'business_plan_id',
            'production_report_id',
            'expected_delivery_date',
            'delivery_terms',
            'lines'
        ]);
        $hinh_thuc = dau_tien(
            $b['source_mode'] ?? null,
            co_gia_tri($b['business_plan_id'] ?? null) ? 'PLAN' : 'MANUAL'
        );
        // UC-27: hai hình thức — Theo kế hoạch mua đã duyệt (PLAN) hoặc Lập trực tiếp (MANUAL, luồng phụ 3.1).
        loi(
            !in_array($hinh_thuc, ['PLAN', 'MANUAL'], true),
            'VALIDATION_ERROR',
            'Hình thức mua không hợp lệ.'
        );
        loi(
            $hinh_thuc === 'MANUAL' &&
                (($b['business_plan_id'] ?? null) !== null || ($b['production_report_id'] ?? null) !== null),
            'VALIDATION_ERROR',
            'Đơn lập trực tiếp không gắn kế hoạch hoặc báo cáo nguồn.'
        );
        if ($hinh_thuc === 'PLAN') {
            loi(!la_ma($b['business_plan_id'] ?? null), 'VALIDATION_ERROR', 'Chọn kế hoạch mua đã duyệt.');
        }
        kiem_chu($b['delivery_terms'] ?? null, 'delivery_terms', 5000);
        $ma = self::giao_dich_bao_loi(function () use ($u, $b, $hinh_thuc) {
            $kh = null;
            $dong_kh = null;
            $ngay = $b['expected_delivery_date'] ?? null;
            if ($hinh_thuc === 'PLAN') {
                $kh = self::mot('SELECT * FROM KeHoachMuaBan WHERE MaBanGhi=? FOR UPDATE', [
                    chuoi_js($b['business_plan_id'])
                ]);
                loi(!$kh, 'NOT_FOUND', 'Không tìm thấy kế hoạch mua.', 404);
                loi(
                    $kh['type'] !== 'PURCHASE' || $kh['status'] !== 'APPROVED',
                    'INVALID_STATE',
                    'Kế hoạch mua nguyên vật liệu chưa được duyệt.',
                    409
                );
                loi(
                    ($b['production_report_id'] ?? null) !== null &&
                        chuoi_js($b['production_report_id']) !== chuoi_js($kh['production_report_id']),
                    'VALIDATION_ERROR',
                    'Báo cáo nguồn không khớp kế hoạch.'
                );
                $ngay = phan_ngay($kh['planned_date']);
                loi(
                    ($b['expected_delivery_date'] ?? null) !== null && $b['expected_delivery_date'] !== $ngay,
                    'VALIDATION_ERROR',
                    'Ngày nhận nguyên vật liệu phải theo kế hoạch mua của bộ phận lập kế hoạch.'
                );
                KeHoachMuaBanModel::kiem_ngay_du_kien($kh, $ngay);
                loi(
                    (bool) self::mot('SELECT MaBanGhi FROM DonMuaHang WHERE MaKeHoachKinhDoanh=?', [
                        $kh['id']
                    ]),
                    'DUPLICATE',
                    'Kế hoạch đã có đơn mua.',
                    409
                );
                $dong_kh = self::tat_ca(
                    'SELECT * FROM ChiTietKeHoachMuaBan WHERE MaKeHoachKinhDoanh=? ORDER BY MaBanGhi',
                    [$kh['id']]
                );
                // Ban giám đốc đã duyệt đúng số lượng kế hoạch (kể cả phần vượt đã xác nhận); không cho vượt thêm.
                KeHoachMuaBanModel::kiem_so_luong_nguon(
                    KeHoachMuaBanModel::nguon([], $kh),
                    $dong_kh,
                    $kh['id'],
                    false,
                    true
                );
            }
            kiem_ngay($ngay, 'expected_delivery_date', true); // không nhận ngày quá khứ (đơn lập trực tiếp tự chọn ngày)
            $nhap = co_gia_tri($b['lines'] ?? null)
                ? $b['lines']
                : ($dong_kh === null
                    ? null
                    : array_map(
                        fn($l) => [
                            'business_plan_line_id' => (string) $l['id'],
                            'unit_price' => (string) $l['unit_price'],
                            'supplier_id' => $b['supplier_id'] ?? null
                        ],
                        $dong_kh
                    ));
            loi(
                !is_array($nhap) || !array_is_list($nhap) || !$nhap || count($nhap) > 100,
                'VALIDATION_ERROR',
                'Đơn mua cần 1–100 dòng nguyên vật liệu.'
            );
            $da_co = [];
            $dong = array_map(function ($l) use ($hinh_thuc, $dong_kh, $b, &$da_co) {
                chi_cac_truong(
                    $l,
                    $hinh_thuc === 'PLAN'
                        ? ['business_plan_line_id', 'supplier_id', 'unit_price', 'quantity']
                        : ['item_id', 'quantity', 'unit_price', 'supplier_id']
                );
                $nguon = null;
                if ($hinh_thuc === 'PLAN') {
                    foreach ($dong_kh as $v) {
                        if ((string) $v['id'] === chuoi_js($l['business_plan_line_id'] ?? null)) {
                            $nguon = $v;
                            break;
                        }
                    }
                }
                loi($hinh_thuc === 'PLAN' && !$nguon, 'VALIDATION_ERROR', 'Dòng kế hoạch mua không hợp lệ.');
                $hang = $nguon ? (string) $nguon['item_id'] : $l['item_id'] ?? null;
                $ncc = dau_tien($l['supplier_id'] ?? null, $b['supplier_id'] ?? null);
                loi(
                    !la_ma($hang) || in_array(chuoi_js($hang), $da_co, true) || !la_ma($ncc),
                    'VALIDATION_ERROR',
                    'Mỗi nguyên vật liệu cần một nhà cung cấp, không trùng mặt hàng.'
                );
                $da_co[] = chuoi_js($hang);
                if ($nguon && ($l['quantity'] ?? null) !== null) {
                    loi(
                        so_luong($l['quantity']) !== so_luong((string) $nguon['quantity']),
                        'VALIDATION_ERROR',
                        'Số lượng phải đúng kế hoạch mua.'
                    );
                }
                return [
                    'item_id' => chuoi_js($hang),
                    'supplier_id' => chuoi_js($ncc),
                    'business_plan_line_id' => $nguon ? (string) $nguon['id'] : null,
                    'quantity' => thap_phan(
                        so_luong($nguon ? (string) $nguon['quantity'] : $l['quantity'] ?? null)
                    ),
                    'unit_price' => tien(gia($l['unit_price'] ?? null))
                ];
            }, $nhap);
            loi(
                $dong_kh !== null && count($dong) !== count($dong_kh),
                'VALIDATION_ERROR',
                'Đơn mua phải đủ các dòng kế hoạch.'
            );
            $ma_ncc = array_values(array_unique(array_column($dong, 'supplier_id')));
            loi(
                count(
                    self::tat_ca(
                        'SELECT MaBanGhi FROM NhaCungCap WHERE ConHoatDong=1 AND MaBanGhi IN (' .
                            self::dau_hoi($ma_ncc) .
                            ')',
                        $ma_ncc
                    )
                ) !== count($ma_ncc),
                'VALIDATION_ERROR',
                'Nhà cung cấp không tồn tại hoặc ngừng hoạt động.'
            );
            $vat_lieu = [];
            foreach (
                self::tat_ca(
                    'SELECT i.MaBanGhi,n.BangGiaNCC' .
                        ' FROM MatHang i' .
                        ' JOIN NguyenVatLieu n ON n.MaMatHang=i.MaBanGhi' .
                        " WHERE i.Loai='MATERIAL' AND i.ConHoatDong=1 AND i.MaBanGhi IN (" .
                        self::dau_hoi($da_co) .
                        ')',
                    $da_co
                )
                as $m
            ) {
                $vat_lieu[(string) $m['id']] = is_array($m['BangGiaNCC']) ? $m['BangGiaNCC'] : [];
            }
            loi(
                count($vat_lieu) !== count($da_co),
                'VALIDATION_ERROR',
                'Chỉ mua nguyên vật liệu đang hoạt động.'
            );
            foreach ($dong as &$l) {
                $chao = null;
                foreach ($vat_lieu[$l['item_id']] as $o) {
                    if (chuoi_js($o['supplier_id'] ?? null) === $l['supplier_id']) {
                        $chao = $o;
                        break;
                    }
                }
                $l['shelf_life_days'] = $chao['shelf_life_days'] ?? null;
                loi(
                    $chao === null,
                    'SUPPLIER_ITEM_MISMATCH',
                    'Nhà cung cấp không cung cấp nguyên vật liệu này. Chọn đúng nhà cung cấp trong danh mục cung ứng.',
                    422
                );
            }
            unset($l);
            $tong = tong_tien($dong);
            $ten_ncc = self::tat_ca(
                'SELECT MaBanGhi,Ten FROM NhaCungCap WHERE MaBanGhi IN (' .
                    self::dau_hoi($ma_ncc) .
                    ') ORDER BY MaBanGhi FOR UPDATE',
                $ma_ncc
            );
            $mot_ncc = count($ma_ncc) === 1;
            $stt = (int) self::mot(
                'SELECT COUNT(*) AS total FROM DonMuaHang WHERE ' .
                    ($mot_ncc ? 'MaNhaCungCap=?' : 'MaNhaCungCap IS NULL'),
                $mot_ncc ? [$ma_ncc[0]] : []
            )['total'];
            $de_xuat = MaChungTuModel::ma(
                'DM',
                count($ten_ncc) === 1 ? $ten_ncc[0]['name'] : 'NHIEUNHACUNGCAP',
                $stt + 1
            );
            $code = $mot_ncc
                ? MaChungTuModel::phan_biet_trung_ten('DonMuaHang', $de_xuat, $ma_ncc[0], 'NCC')
                : $de_xuat;
            // Thay trigger KiemDuyetDonMua: đơn lập trực tiếp không gắn kế hoạch; đơn theo kế hoạch chỉ từ kế hoạch mua đã duyệt.
            if (
                $hinh_thuc === 'PLAN' &&
                !self::mot(
                    'SELECT 1 AS co' .
                        ' FROM KeHoachMuaBan' .
                        " WHERE MaBanGhi=? AND Kieu='PURCHASE' AND TrangThai='APPROVED'",
                    [$kh['id']]
                )
            ) {
                throw new RuntimeException('Chi mua NVL tu ke hoach da duoc phe duyet');
            }
            $ma = self::ghi(
                'INSERT INTO DonMuaHang (Ma,MaKeHoachKinhDoanh,MaBaoCaoSanXuat,LoaiNguonDonMua,' .
                    'MaNhaCungCap,MaNguoiTao,NgayGiaoDuKien,DieuKhoanGiaoHang,TrangThai,TongTien,PhienBan)' .
                    " VALUES (?,?,?,?,?,?,?,?,'PENDING',?,1)",
                [
                    $code,
                    $kh['id'] ?? null,
                    $kh['production_report_id'] ?? null,
                    $hinh_thuc,
                    $mot_ncc ? $ma_ncc[0] : null,
                    $u['id'],
                    $ngay,
                    cat_trang($b['delivery_terms']),
                    tien($tong)
                ]
            );
            foreach ($dong as $l) {
                self::ghi(
                    'INSERT INTO ChiTietDonMuaHang (MaDonMuaHang,MaChiTietKeHoachKinhDoanh,MaMatHang,' .
                        'SoLuong,DonGia,MaNhaCungCap,SoNgayHanDung)' .
                        ' VALUES (?,?,?,?,?,?,?)',
                    [
                        $ma,
                        $l['business_plan_line_id'],
                        $l['item_id'],
                        $l['quantity'],
                        $l['unit_price'],
                        $l['supplier_id'],
                        $l['shelf_life_days']
                    ]
                );
            }
            self::ghi(
                'INSERT INTO NhatKyHeThong (MaNguoiThucHien,LoaiTaiNguyen,MaTaiNguyen,HanhDong,' .
                    'DuLieuSau,MaYeuCau)' .
                    " VALUES (?,'purchase-orders',?,'CREATE',?,?)",
                [
                    $u['id'],
                    $ma,
                    ma_hoa_json([
                        'code' => $code,
                        'source_mode' => $hinh_thuc,
                        'business_plan_id' => $kh['id'] ?? null,
                        'suppliers' => $ma_ncc
                    ]),
                    ma_yeu_cau()
                ]
            );
            return $ma;
        }, 'Kế hoạch đã có đơn mua.');
        return self::chi_tiet($u, $ma);
    }
}
