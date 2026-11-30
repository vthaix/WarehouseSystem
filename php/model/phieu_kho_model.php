<?php
// =============================================================================
// PHIẾU NHẬP / XUẤT KHO (bảng PhieuKho, ChiTietPhieuKho, TonKho, BienDongKho)
//   UC-10/11 Nhân viên kho ghi lượng thực tế theo công việc được giao → ghi_so()
//   UC-19/20 Hồ sơ nhập / xuất kho: xem, lọc, xuất CSV               → danh_sach(), chi_tiet(), xuat_csv()
// Giống src/modules/warehouse/WarehouseFlowService.js (phần phiếu kho) của bản Node.
// Ghi sổ: tồn kho, biến động kho, lượng đã ghi của phân công; cập nhật trạng thái công việc,
// yêu cầu, đơn mua (nhận đủ), đơn khách và kế hoạch bán (giao đủ).
// =============================================================================

class PhieuKhoModel extends ModelCoSo
{
    private const KHONG_THAY = 'Không tìm thấy phiếu kho.';

    /** Cột id / *_id đổi sang chuỗi; thời điểm ghi sổ giữ dạng ISO. */
    private static function chuan(array $r): array
    {
        foreach ($r as $k => $v) {
            if ($k === 'id' || str_ends_with($k, '_id')) {
                $r[$k] = $v === null ? null : (string) $v;
            }
        }
        return $r;
    }

    public static function chi_tiet(array $u, $ma): array
    {
        kiem_vai_tro($u, quyen('read')['stock-documents']);
        loi(!la_ma($ma), 'NOT_FOUND', self::KHONG_THAY, 404);
        $d = self::mot(
            'SELECT d.*,r.MaXuong,r.PhuongThuc,r.Ma AS stock_request_code,k.Ten AS warehouse_name,' .
                'w.Ten AS workshop_name,u.HoTen AS posted_by_name' .
                ' FROM PhieuKho d' .
                ' LEFT JOIN PhieuYeuCauNhapXuat r ON r.MaBanGhi=d.MaYeuCauKho' .
                ' JOIN Kho k ON k.MaBanGhi=d.MaKho' .
                ' LEFT JOIN Xuong w ON w.MaBanGhi=r.MaXuong' .
                ' JOIN NguoiDung u ON u.MaBanGhi=d.MaNguoiGhiSo' .
                ' WHERE d.MaBanGhi=?',
            [chuoi_js($ma)]
        );
        loi(!$d, 'NOT_FOUND', self::KHONG_THAY, 404);
        loi(
            co_vai_tro($u, 'WORKSHOP_OWNER') &&
                !in_array(chuoi_js($d['workshop_id']), $u['workshop_ids'], true),
            'NOT_FOUND',
            self::KHONG_THAY,
            404
        );
        loi(
            co_vai_tro($u, 'WAREHOUSE_STAFF') &&
                !co_vai_tro($u, 'WAREHOUSE_MANAGER') &&
                chuoi_js($d['posted_by']) !== (string) $u['id'],
            'NOT_FOUND',
            self::KHONG_THAY,
            404
        );
        $dong = self::tat_ca(
            'SELECT l.*,lot.Ma AS lot_code,i.Ten AS item_name,u.Ten AS unit,' .
                'pos.Ma AS location_code,pos.TenKhu AS location_name' .
                ' FROM ChiTietPhieuKho l' .
                ' JOIN ChiTietLo lot ON lot.MaBanGhi=l.MaChiTietLo' .
                ' JOIN MatHang i ON i.MaBanGhi=lot.MaMatHang' .
                ' JOIN DonViTinh u ON u.MaBanGhi=i.MaDonViTinh' .
                ' JOIN ViTriKho pos ON pos.MaBanGhi=l.MaViTriKho' .
                ' WHERE l.MaPhieuKho=?' .
                ' ORDER BY l.MaBanGhi',
            [chuoi_js($ma)]
        );
        $kq = self::chuan($d);
        $kq['actions'] = [];
        $kq['lines'] = array_map(fn($l) => self::chuan($l), $dong);
        return $kq;
    }

    /** Lọc hồ sơ theo loại phiếu, trạng thái, kho, mặt hàng, khoảng ngày ghi sổ (giờ Việt Nam); $xuat: trả mọi dòng phiếu để xuất CSV. */
    public static function danh_sach(array $u, array $q = [], bool $xuat = false): array
    {
        kiem_vai_tro($u, quyen('read')['stock-documents']);
        chi_cac_truong($q, [
            'page',
            'per_page',
            'q',
            'type',
            'sort',
            'status',
            'warehouse_id',
            'item_id',
            'from',
            'to',
            ...$xuat ? ['format'] : []
        ]);
        if ($xuat) {
            loi(($q['format'] ?? null) !== 'csv', 'VALIDATION_ERROR', 'Chỉ hỗ trợ CSV.');
        }
        $trang = phan_trang($q);
        $dk = [];
        $ts = [];
        if (
            co_vai_tro($u, 'WORKSHOP_OWNER') &&
            !co_vai_tro($u, 'DIRECTOR') &&
            !co_vai_tro($u, 'WAREHOUSE_MANAGER')
        ) {
            if (!$u['workshop_ids']) {
                $dk[] = '1=0';
            } else {
                $dk[] = 'r.MaXuong IN (' . self::dau_hoi($u['workshop_ids']) . ')';
                array_push($ts, ...$u['workshop_ids']);
            }
        } elseif (
            co_vai_tro($u, 'WAREHOUSE_STAFF') &&
            !co_vai_tro($u, 'WAREHOUSE_MANAGER') &&
            !co_vai_tro($u, 'DIRECTOR')
        ) {
            $dk[] = 'd.MaNguoiGhiSo=?';
            $ts[] = (string) $u['id'];
        }
        if (co_gia_tri($q['q'] ?? null)) {
            kiem_chu($q['q'], 'q', 150);
            $dk[] = 'd.Ma LIKE ?';
            $ts[] = '%' . $q['q'] . '%';
        }
        if (co_gia_tri($q['type'] ?? null)) {
            loi(!in_array($q['type'], ['IN', 'OUT'], true), 'VALIDATION_ERROR', 'Loại phiếu không hợp lệ.');
            $dk[] = 'd.Kieu=?';
            $ts[] = $q['type'];
        }
        if (co_gia_tri($q['status'] ?? null)) {
            loi(
                !in_array($q['status'], ['POSTED', 'CANCELLED', 'DRAFT'], true),
                'VALIDATION_ERROR',
                'Trạng thái phiếu không hợp lệ.'
            );
            $dk[] = 'd.TrangThai=?';
            $ts[] = $q['status'];
        }
        foreach (['warehouse_id' => 'Kho', 'item_id' => 'Mặt hàng'] as $k => $nhan) {
            if (array_key_exists($k, $q)) {
                loi(!la_ma($q[$k]), 'VALIDATION_ERROR', $nhan . ' không hợp lệ.');
            }
        }
        if (co_gia_tri($q['warehouse_id'] ?? null)) {
            $dk[] = 'd.MaKho=?';
            $ts[] = $q['warehouse_id'];
        }
        if (co_gia_tri($q['item_id'] ?? null)) {
            $dk[] =
                'EXISTS(SELECT 1' .
                ' FROM ChiTietPhieuKho dl' .
                ' JOIN ChiTietLo lot ON lot.MaBanGhi=dl.MaChiTietLo' .
                ' WHERE dl.MaPhieuKho=d.MaBanGhi AND lot.MaMatHang=?)';
            $ts[] = $q['item_id'];
        }
        if (co_gia_tri($q['from'] ?? null)) {
            kiem_ngay($q['from'], 'from');
        }
        if (co_gia_tri($q['to'] ?? null)) {
            kiem_ngay($q['to'], 'to');
        }
        loi(
            co_gia_tri($q['from'] ?? null) && co_gia_tri($q['to'] ?? null) && $q['from'] > $q['to'],
            'VALIDATION_ERROR',
            'Khoảng ngày không hợp lệ: Từ ngày phải trước hoặc bằng Đến ngày.'
        );
        if (co_gia_tri($q['from'] ?? null)) {
            $dk[] = 'DATE(DATE_ADD(d.NgayGhiSo,INTERVAL 7 HOUR))>=?';
            $ts[] = $q['from'];
        }
        if (co_gia_tri($q['to'] ?? null)) {
            $dk[] = 'DATE(DATE_ADD(d.NgayGhiSo,INTERVAL 7 HOUR))<=?';
            $ts[] = $q['to'];
        }
        loi(
            co_gia_tri($q['sort'] ?? null) && $q['sort'] !== 'newest',
            'VALIDATION_ERROR',
            'Cách sắp xếp không hợp lệ.'
        );
        $nguon =
            ' FROM PhieuKho d' .
            ' LEFT JOIN PhieuYeuCauNhapXuat r ON r.MaBanGhi=d.MaYeuCauKho' .
            ' LEFT JOIN Kho w ON w.MaBanGhi=d.MaKho' .
            ($dk ? ' WHERE ' . implode(' AND ', $dk) : '');
        $tong = (int) self::mot('SELECT COUNT(*) AS total' . $nguon, $ts)['total'];
        if ($xuat) {
            loi($tong > 50000, 'EXPORT_TOO_LARGE', 'Hồ sơ vượt 50.000 phiếu; thu hẹp điều kiện lọc.', 422);
            return [
                'data' => self::tat_ca(
                    'SELECT d.Ma,d.Kieu,d.TrangThai,d.NgayGhiSo,w.Ten AS warehouse_name,' .
                        'r.Ma AS request_code,r.PhuongThuc,i.Ma AS item_code,i.Ten AS item_name,' .
                        'lot.Ma AS lot_code,loc.Ma AS location_code,dl.SoLuong' .
                        str_replace(
                            ' FROM PhieuKho d',
                            ' FROM PhieuKho d' .
                                ' JOIN ChiTietPhieuKho dl ON dl.MaPhieuKho=d.MaBanGhi' .
                                ' JOIN ChiTietLo lot ON lot.MaBanGhi=dl.MaChiTietLo' .
                                ' JOIN MatHang i ON i.MaBanGhi=lot.MaMatHang' .
                                ' LEFT JOIN ViTriKho loc ON loc.MaBanGhi=dl.MaViTriKho',
                            $nguon
                        ) .
                        ' ORDER BY d.NgayGhiSo DESC,d.MaBanGhi DESC,dl.MaBanGhi',
                    $ts
                )
            ];
        }
        $dong = self::tat_ca(
            'SELECT d.*,r.MaXuong,r.PhuongThuc,w.Ten AS warehouse_name' .
                $nguon .
                ' ORDER BY d.MaBanGhi DESC LIMIT ? OFFSET ?',
            [...$ts, $trang['per_page'], $trang['offset']]
        );
        return [
            'data' => array_map(fn($r) => array_merge(self::chuan($r), ['actions' => []]), $dong),
            'meta' => [
                'page' => $trang['page'],
                'per_page' => $trang['per_page'],
                'total' => $tong,
                'total_pages' => (int) ceil($tong / $trang['per_page'])
            ]
        ];
    }

    /** Nội dung tệp CSV hồ sơ nhập / xuất kho (mỗi dòng phiếu một hàng, có BOM để Excel đọc đúng tiếng Việt). */
    public static function xuat_csv(array $u, array $q): string
    {
        $dong = self::danh_sach($u, $q, true)['data'];
        $nhan = dieu_huong('labels');
        $o = function ($v) {
            $s = $v === null ? '' : chuoi_js($v);
            if (preg_match('/^[=+\-@]/', $s)) {
                $s = "'" . $s;
            }
            return preg_match('/[",\n]/', $s) ? '"' . str_replace('"', '""', $s) . '"' : $s;
        };
        $gio = fn($v) => co_gia_tri($v) ? gmdate('Y-m-d H:i', (int) strtotime($v) + 7 * 3600) : '';
        $hang = [
            [
                'Mã phiếu',
                'Loại phiếu',
                'Trạng thái',
                'Thời điểm ghi sổ',
                'Kho',
                'Yêu cầu nguồn',
                'Mục đích',
                'Mã mặt hàng',
                'Mặt hàng',
                'Lô',
                'Vị trí',
                'Số lượng'
            ]
        ];
        foreach ($dong as $r) {
            $hang[] = [
                $r['code'],
                $r['type'] === 'IN' ? 'Nhập kho' : 'Xuất kho',
                $nhan[$r['status']] ?? $r['status'],
                $gio($r['posted_at']),
                $r['warehouse_name'],
                $r['request_code'],
                ($r['purpose'] !== null ? ($nhan[$r['purpose']] ?? null) : null) ?: $r['purpose'],
                $r['item_code'],
                $r['item_name'],
                $r['lot_code'],
                $r['location_code'],
                hien_so($r['quantity'])
            ];
        }
        return "\u{FEFF}" . implode("\n", array_map(fn($h) => implode(',', array_map($o, $h)), $hang));
    }

    // ------------------------------------------------------------------ UC-10/11 ghi sổ

    public static function ghi_so(array $u, $b, $khoa): array
    {
        kiem_vai_tro($u, ['WAREHOUSE_STAFF']);
        chi_cac_truong($b, ['stock_request_id', 'request_version', 'task_id', 'note', 'allocations']);
        loi(
            !la_ma($b['stock_request_id'] ?? null) ||
                !la_ma($b['task_id'] ?? null) ||
                !is_int($b['request_version'] ?? null),
            'VALIDATION_ERROR',
            'Yêu cầu hoặc công việc không hợp lệ.'
        );
        loi(
            !is_array($b['allocations'] ?? null) ||
                !array_is_list($b['allocations']) ||
                !$b['allocations'] ||
                count($b['allocations']) > 200,
            'VALIDATION_ERROR',
            'Phiếu kho cần 1 đến 200 dòng.'
        );
        loi(
            !is_string($khoa) || do_dai($khoa) < 8 || do_dai($khoa) > 100,
            'VALIDATION_ERROR',
            'Cần Idempotency-Key hợp lệ.'
        );
        if (array_key_exists('note', $b)) {
            kiem_chu($b['note'], 'note', 5000, false);
        }
        $da_co = [];
        foreach ($b['allocations'] as $l) {
            chi_cac_truong($l, [
                'allocation_id',
                'stock_request_line_id',
                'lot_id',
                'location_id',
                'quality_bucket',
                'quantity',
                'difference_reason'
            ]);
            loi(
                array_filter(
                    ['stock_request_line_id', 'lot_id', 'location_id'],
                    fn($k) => !la_ma($l[$k] ?? null)
                ) ||
                    (co_gia_tri($l['allocation_id'] ?? null) && !la_ma($l['allocation_id'])) ||
                    ($l['quality_bucket'] ?? null) !== 'AVAILABLE',
                'VALIDATION_ERROR',
                'Dòng ghi sổ không hợp lệ.'
            );
            so_luong($l['quantity'] ?? null);
            $k = implode(
                ':',
                array_map('chuoi_js', [
                    $l['stock_request_line_id'],
                    $l['lot_id'],
                    $l['location_id'],
                    $l['quality_bucket']
                ])
            );
            loi(in_array($k, $da_co, true), 'VALIDATION_ERROR', 'Dòng ghi sổ trùng.');
            $da_co[] = $k;
            if (array_key_exists('difference_reason', $l)) {
                kiem_chu($l['difference_reason'], 'difference_reason', 5000, false);
            }
        }
        $bam = hash('sha256', ma_hoa_json($b));
        return self::giao_dich(
            fn() => self::chong_lap(
                $u,
                'stock-post',
                $khoa,
                $bam,
                fn() => self::ghi_so_trong_giao_dich($u, $b, $khoa)
            )
        );
    }

    private static function ghi_so_trong_giao_dich(array $u, array $b, string $khoa): array
    {
        $yc = self::mot('SELECT * FROM PhieuYeuCauNhapXuat WHERE MaBanGhi=? FOR UPDATE', [
            chuoi_js($b['stock_request_id'])
        ]);
        loi(!$yc, 'NOT_FOUND', 'Không tìm thấy yêu cầu kho.', 404);
        if ($yc['purpose'] === 'SALE_ISSUE') {
            NguonYeuCauKhoModel::san_sang_ban($yc['business_plan_id'], $yc['workshop_id']);
        }
        loi(
            in_array($yc['purpose'], ['PRODUCTION_ISSUE', 'PRODUCTION_RECEIPT'], true) &&
                !co_gia_tri($yc['production_report_id']) &&
                !in_array($yc['production_source_mode'], ['PLAN', 'MANUAL'], true),
            'SOURCE_REQUIRED',
            'Yêu cầu lịch sử thiếu báo cáo nguồn.',
            409
        );
        self::mot('SELECT MaBanGhi FROM Kho WHERE MaBanGhi=? FOR UPDATE', [(string) $yc['warehouse_id']]);
        kiem_phien_ban($yc, $b['request_version']);
        kiem_trang_thai($yc, ['PENDING', 'PARTIALLY_FULFILLED']);
        loi(
            $yc['purpose'] === 'MATERIAL_PURCHASE',
            'INVALID_STATE',
            'Yêu cầu mua nguyên liệu không ghi phiếu kho.',
            409
        );
        $viec = self::mot(
            'SELECT t.*' .
                ' FROM CongViec t' .
                ' JOIN PhanCongCongViec a ON a.MaCongViec=t.MaBanGhi' .
                ' WHERE t.MaBanGhi=? AND t.MaYeuCauKho=? AND a.MaNguoiDung=? FOR UPDATE',
            [chuoi_js($b['task_id']), chuoi_js($b['stock_request_id']), (string) $u['id']]
        );
        loi(
            !$viec || !in_array($viec['status'], ['PLANNED', 'IN_PROGRESS'], true),
            'FORBIDDEN',
            'Công việc không được giao hoặc đã hoàn tất.',
            403
        );
        loi(
            (bool) self::mot(
                'SELECT sw.MaBanGhi' .
                    ' FROM PhieuKiemKe sw' .
                    ' JOIN DotKiemKe s ON s.MaBanGhi=sw.MaDotKiemKe' .
                    " WHERE sw.MaKho=? AND sw.TrangThai IN ('COUNTING','COMPLETED') AND s.LoaiDot='COUNT'" .
                    ' LIMIT 1',
                [(string) $yc['warehouse_id']]
            ),
            'WAREHOUSE_LOCKED',
            'Kho đang kiểm kê, chưa thể ghi sổ.',
            409
        );
        $phan_cong = self::tat_ca(
            'SELECT a.*,l.MaMatHang' .
                ' FROM PhanCongKho a' .
                ' JOIN ChiTietPhieuYeuCauNhapXuat l ON l.MaBanGhi=a.MaChiTietYeuCauKho' .
                ' WHERE a.MaCongViec=? AND a.MaNguoiDung=?' .
                ' ORDER BY a.MaBanGhi FOR UPDATE',
            [chuoi_js($b['task_id']), (string) $u['id']]
        );
        $da_dung = [];
        $nhan = [];
        $vua_nhap = [];
        foreach ($b['allocations'] as $l) {
            $pc = null;
            foreach ($phan_cong as $r) {
                $khop = co_gia_tri($l['allocation_id'] ?? null)
                    ? chuoi_js($r['id']) === chuoi_js($l['allocation_id'])
                    : chuoi_js($r['stock_request_line_id']) === chuoi_js($l['stock_request_line_id']) &&
                        chuoi_js($r['lot_id']) === chuoi_js($l['lot_id']) &&
                        chuoi_js($r['location_id']) === chuoi_js($l['location_id']) &&
                        $r['quality_bucket'] === $l['quality_bucket'];
                if ($khop) {
                    $pc = $r;
                    break;
                }
            }
            loi(
                !$pc ||
                    in_array((string) $pc['id'], $da_dung, true) ||
                    chuoi_js($pc['stock_request_line_id']) !== chuoi_js($l['stock_request_line_id']) ||
                    chuoi_js($pc['lot_id']) !== chuoi_js($l['lot_id']) ||
                    chuoi_js($pc['location_id']) !== chuoi_js($l['location_id']),
                'FORBIDDEN',
                'Dòng không thuộc phân công của bạn.',
                403
            );
            $da_dung[] = (string) $pc['id'];
            $sl = so_luong($l['quantity']);
            loi(
                $sl > so_luong(chuoi_js($pc['quantity'])) - so_luong(chuoi_js($pc['posted_quantity']), false),
                'SOURCE_LIMIT_EXCEEDED',
                'Vượt lượng phân công còn lại.'
            );
            $lo = self::mot(
                'SELECT l.*,q.SoLuongDat' .
                    ' FROM ChiTietLo l' .
                    ' JOIN ChiTietKetQuaKiemTraQCAC q ON q.MaChiTietLo=l.MaBanGhi' .
                    ' WHERE l.MaBanGhi=? FOR UPDATE',
                [chuoi_js($l['lot_id'])]
            );
            loi(
                $lo && co_gia_tri($lo['expiry_date']) && phan_ngay($lo['expiry_date']) < gmdate('Y-m-d'),
                'INVALID_STATE',
                'Dòng lô đã hết hạn.',
                409
            );
            loi(
                !$lo ||
                    chuoi_js($lo['item_id']) !== chuoi_js($pc['item_id']) ||
                    !in_array($lo['qc_status'], ['PASSED', 'PARTIAL'], true),
                'INVALID_STATE',
                'Lô chưa đạt QC hoặc sai mặt hàng.',
                409
            );
            $vt = self::mot('SELECT MaKho FROM ViTriKho WHERE MaBanGhi=? AND ConHoatDong=1', [
                chuoi_js($l['location_id'])
            ]);
            loi(
                !$vt || chuoi_js($vt['warehouse_id']) !== chuoi_js($yc['warehouse_id']),
                'VALIDATION_ERROR',
                'Vị trí không thuộc kho.'
            );
            if ($yc['type'] === 'IN') {
                $da_ghi = self::mot(
                    'SELECT COALESCE(SUM(dl.SoLuong),0) AS SoLuong' .
                        ' FROM ChiTietPhieuKho dl' .
                        ' JOIN PhieuKho d ON d.MaBanGhi=dl.MaPhieuKho' .
                        " WHERE dl.MaChiTietLo=? AND d.Kieu='IN'",
                    [chuoi_js($l['lot_id'])]
                );
                $k = chuoi_js($l['lot_id']);
                $sau = ($vua_nhap[$k] ?? 0) + $sl;
                loi(
                    $sau >
                        so_luong(chuoi_js($lo['passed_quantity']), false) -
                            so_luong(chuoi_js($da_ghi['quantity']), false),
                    'SOURCE_LIMIT_EXCEEDED',
                    'Vượt lượng QC đạt của lô.'
                );
                $vua_nhap[$k] = $sau;
            } else {
                $ton = self::mot(
                    'SELECT SoLuong' .
                        ' FROM TonKho' .
                        " WHERE MaChiTietLo=? AND MaViTriKho=? AND NhomChatLuong='AVAILABLE' FOR UPDATE",
                    [chuoi_js($l['lot_id']), chuoi_js($l['location_id'])]
                );
                loi(
                    !$ton || $sl > so_luong(chuoi_js($ton['quantity']), false),
                    'INSUFFICIENT_STOCK',
                    'Không đủ tồn khả dụng.',
                    409
                );
            }
            $nhan[] = array_merge($l, ['allocation_id' => (string) $pc['id'], 'quantity' => thap_phan($sl)]);
        }
        $code = MaChungTuModel::ma_theo_bo_dem(
            'PhieuKho',
            $yc['type'] === 'IN' ? 'PHIEU-NHAP' : 'PHIEU-XUAT',
            MaChungTuModel::ten_xuong($yc['workshop_id'])
        );
        $ma = self::ghi(
            'INSERT INTO PhieuKho (Ma,Kieu,MaYeuCauKho,MaKho,MaNguoiGhiSo,NgayGhiSo,TrangThai,' .
                'GhiChu,KhoaChongLap,MaCongViec)' .
                " VALUES (?,?,?,?,?,UTC_TIMESTAMP(6),'POSTED',?,?,?)",
            [
                $code,
                $yc['type'],
                (string) $yc['id'],
                (string) $yc['warehouse_id'],
                $u['id'],
                dau_tien($b['note'] ?? null, null),
                $khoa,
                $b['task_id']
            ]
        );
        foreach ($nhan as $l) {
            $ma_dong = self::ghi(
                'INSERT INTO ChiTietPhieuKho (MaPhieuKho,MaChiTietYeuCauKho,MaChiTietLo,MaViTriKho,' .
                    'NhomChatLuong,SoLuong,LyDoChenhLech,MaPhanCongKho)' .
                    " VALUES (?,?,?,?,'AVAILABLE',?,?,?)",
                [
                    $ma,
                    $l['stock_request_line_id'],
                    $l['lot_id'],
                    $l['location_id'],
                    $l['quantity'],
                    dau_tien($l['difference_reason'] ?? null, null),
                    $l['allocation_id']
                ]
            );
            $nhap = $yc['type'] === 'IN';
            if ($nhap) {
                self::ghi(
                    'INSERT INTO TonKho (MaChiTietLo,MaViTriKho,NhomChatLuong,SoLuong,PhienBan)' .
                        " VALUES (?,?,'AVAILABLE',?,1)" .
                        ' ON DUPLICATE KEY UPDATE SoLuong=SoLuong+VALUES(SoLuong),PhienBan=PhienBan+1',
                    [$l['lot_id'], $l['location_id'], $l['quantity']]
                );
            } else {
                self::ghi(
                    'UPDATE TonKho' .
                        ' SET SoLuong=SoLuong-?,PhienBan=PhienBan+1' .
                        " WHERE MaChiTietLo=? AND MaViTriKho=? AND NhomChatLuong='AVAILABLE'",
                    [$l['quantity'], $l['lot_id'], $l['location_id']]
                );
            }
            self::ghi(
                'INSERT INTO BienDongKho (MaChiTietLo,MaViTriKho,NhomChatLuong,BienDongSoLuong,' .
                    'MaChiTietPhieuKho,MaDeXuatXuLy,MaChiTietKiemKe,NgayGhiSo,MaNguoiTao,KhoaNghiepVu)' .
                    " VALUES (?,?, 'AVAILABLE', ?, ?,NULL,NULL,UTC_TIMESTAMP(6),?,?)",
                [
                    $l['lot_id'],
                    $l['location_id'],
                    thap_phan($nhap ? so_luong($l['quantity']) : -so_luong($l['quantity'])),
                    $ma_dong,
                    $u['id'],
                    'stock-document-' . $ma . '-' . $ma_dong
                ]
            );
            self::ghi('UPDATE PhanCongKho SET SoLuongDaGhi=SoLuongDaGhi+? WHERE MaBanGhi=?', [
                $l['quantity'],
                $l['allocation_id']
            ]);
        }
        $con_viec = (int) self::mot(
            'SELECT COUNT(*) AS total' . ' FROM PhanCongKho' . ' WHERE MaCongViec=? AND SoLuongDaGhi<SoLuong',
            [chuoi_js($b['task_id'])]
        )['total'];
        self::ghi('UPDATE CongViec SET TrangThai=?,PhienBan=PhienBan+1 WHERE MaBanGhi=?', [
            $con_viec ? 'IN_PROGRESS' : 'COMPLETED',
            chuoi_js($b['task_id'])
        ]);
        $xong = true;
        foreach (
            self::tat_ca(
                'SELECT l.MaBanGhi,l.SoLuong,COALESCE(SUM(dl.SoLuong),0) AS posted' .
                    ' FROM ChiTietPhieuYeuCauNhapXuat l' .
                    ' LEFT JOIN ChiTietPhieuKho dl ON dl.MaChiTietYeuCauKho=l.MaBanGhi' .
                    ' WHERE l.MaYeuCauKho=?' .
                    ' GROUP BY l.MaBanGhi',
                [(string) $yc['id']]
            )
            as $r
        ) {
            if (so_luong(chuoi_js($r['quantity'])) !== so_luong(chuoi_js($r['posted']), false)) {
                $xong = false;
                break;
            }
        }
        self::ghi('UPDATE PhieuYeuCauNhapXuat SET TrangThai=?,PhienBan=PhienBan+1 WHERE MaBanGhi=?', [
            $xong ? 'FULFILLED' : 'PARTIALLY_FULFILLED',
            (string) $yc['id']
        ]);
        if ($yc['production_source_mode'] === 'MANUAL') {
            self::cap_nhat_dot_nhap(array_map(fn($l) => chuoi_js($l['lot_id']), $nhan));
        }
        if ($yc['purpose'] === 'PURCHASE_RECEIPT') {
            $dong = self::tat_ca(
                'SELECT pl.MaBanGhi,pl.SoLuong,' .
                    "COALESCE(SUM(CASE WHEN d.Kieu='IN' THEN dl.SoLuong ELSE 0 END),0) AS posted" .
                    ' FROM ChiTietDonMuaHang pl' .
                    ' LEFT JOIN ChiTietLo l ON l.MaChiTietDonMuaHang=pl.MaBanGhi' .
                    ' LEFT JOIN ChiTietPhieuKho dl ON dl.MaChiTietLo=l.MaBanGhi' .
                    ' LEFT JOIN PhieuKho d ON d.MaBanGhi=dl.MaPhieuKho' .
                    ' WHERE pl.MaDonMuaHang=?' .
                    ' GROUP BY pl.MaBanGhi',
                [$yc['purchase_order_id'] === null ? null : (string) $yc['purchase_order_id']]
            );
            $du = (bool) $dong;
            foreach ($dong as $r) {
                if (so_luong(chuoi_js($r['quantity'])) !== so_luong(chuoi_js($r['posted']), false)) {
                    $du = false;
                    break;
                }
            }
            self::ghi('UPDATE DonMuaHang SET TrangThai=?,PhienBan=PhienBan+1 WHERE MaBanGhi=?', [
                $du ? 'RECEIVED' : 'PARTIALLY_RECEIVED',
                $yc['purchase_order_id'] === null ? null : (string) $yc['purchase_order_id']
            ]);
        }
        if ($yc['purpose'] === 'SALE_ISSUE') {
            self::cap_nhat_giao_ban($yc);
        }
        self::ghi(
            'INSERT INTO NhatKyHeThong (MaNguoiThucHien,LoaiTaiNguyen,MaTaiNguyen,HanhDong,' .
                'DuLieuSau,MaYeuCau)' .
                " VALUES (?,'stock-documents',?,'POST',?,?)",
            [
                $u['id'],
                $ma,
                ma_hoa_json(['code' => $code, 'stock_request_id' => (string) $yc['id']]),
                ma_yeu_cau()
            ]
        );
        $kq = self::chi_tiet($u, $ma);
        self::ghi(
            'INSERT INTO ThongBao(MaNguoiDung,TieuDeThongBao,NoiDung,LoaiTaiNguyen,MaTaiNguyen,' .
                'KhoaThongBao)' .
                " SELECT DISTINCT u.MaBanGhi,?,?,'stock-documents',?,?" .
                ' FROM NguoiDung u' .
                ' JOIN NguoiDungVaiTro ur ON ur.MaNguoiDung=u.MaBanGhi' .
                ' JOIN VaiTro ro ON ro.MaBanGhi=ur.MaVaiTro' .
                " WHERE u.TrangThai='ACTIVE' AND (ro.Ma='DIRECTOR' OR (ro.Ma='WAREHOUSE_MANAGER'" .
                " AND u.MaBanGhi=?) OR (ro.Ma='WORKSHOP_OWNER' AND EXISTS(SELECT 1" .
                ' FROM NguoiDungXuong wu' .
                ' WHERE wu.MaNguoiDung=u.MaBanGhi AND wu.MaXuong=?)))' .
                ' ON DUPLICATE KEY UPDATE MaBanGhi=ThongBao.MaBanGhi',
            [
                'Phiếu ' . ($yc['type'] === 'IN' ? 'nhập' : 'xuất') . ' kho mới: ' . $code,
                'Nhân viên đã ghi lượng thực tế; hồ sơ kho được cập nhật.',
                $ma,
                'stock-document-' . $ma . '-posted',
                $yc['manager_id'] === null ? null : (string) $yc['manager_id'],
                (string) $yc['workshop_id']
            ]
        );
        return $kq;
    }

    /**
     * Đợt nhập thành phẩm thủ công (partial-progress.js): mọi lô đã có QC và đã nhập đủ lượng QC đạt → FULFILLED;
     * đã nhập một phần → PARTIALLY_FULFILLED; chưa nhập → PENDING. Gọi sau khi QC ghi kết quả hoặc kho ghi phiếu.
     */
    public static function cap_nhat_dot_nhap(array $ma_lo): void
    {
        if (!$ma_lo) {
            return;
        }
        foreach (
            self::tat_ca(
                'SELECT DISTINCT r.MaBanGhi' .
                    ' FROM PhieuYeuCauNhapXuat r' .
                    ' JOIN ChiTietLo l ON l.MaYeuCauNhapThanhPham=r.MaBanGhi' .
                    " WHERE r.LoaiNguonSanXuat='MANUAL' AND r.TrangThai<>'CANCELLED' AND l.MaBanGhi IN (" .
                    self::dau_hoi($ma_lo) .
                    ') ORDER BY r.MaBanGhi',
                array_values($ma_lo)
            )
            as $r
        ) {
            $yc = self::mot('SELECT TrangThai FROM PhieuYeuCauNhapXuat WHERE MaBanGhi=? FOR UPDATE', [
                (string) $r['id']
            ]);
            $qc = self::mot(
                'SELECT SUM(q.SoLuongDat) passed,SUM(q.MaBanGhi IS NULL) pending' .
                    ' FROM ChiTietLo l' .
                    ' LEFT JOIN ChiTietKetQuaKiemTraQCAC q ON q.MaChiTietLo=l.MaBanGhi' .
                    ' WHERE l.MaYeuCauNhapThanhPham=?',
                [(string) $r['id']]
            );
            $da = self::mot(
                'SELECT COALESCE(SUM(dl.SoLuong),0) SoLuong' .
                    ' FROM ChiTietPhieuKho dl' .
                    ' JOIN PhieuKho d ON d.MaBanGhi=dl.MaPhieuKho' .
                    " WHERE d.MaYeuCauKho=? AND d.Kieu='IN'",
                [(string) $r['id']]
            );
            $xong = so_luong(chuoi_js($da['quantity']), false);
            $dat = so_luong(chuoi_js(dau_tien($qc['passed'], '0')), false);
            $tt =
                !(int) $qc['pending'] && $xong >= $dat
                    ? 'FULFILLED'
                    : ($xong > 0
                        ? 'PARTIALLY_FULFILLED'
                        : 'PENDING');
            if ($tt !== $yc['status']) {
                self::ghi('UPDATE PhieuYeuCauNhapXuat SET TrangThai=?,PhienBan=PhienBan+1 WHERE MaBanGhi=?', [
                    $tt,
                    (string) $r['id']
                ]);
            }
        }
    }

    /** Xuất bán: đơn khách giao đủ thì COMPLETED; kế hoạch bán giao đủ mọi dòng (cộng mọi phiếu xuất bán) thì COMPLETED. */
    private static function cap_nhat_giao_ban(array $yc): void
    {
        $kh = self::mot('SELECT * FROM KeHoachMuaBan WHERE MaBanGhi=? FOR UPDATE', [
            chuoi_js($yc['business_plan_id'])
        ]);
        loi(
            !$kh || !in_array($kh['status'], ['APPROVED', 'IN_PROGRESS'], true),
            'INVALID_STATE',
            'Kế hoạch bán không còn hiệu lực.',
            409
        );
        $don = self::mot('SELECT * FROM DonHang WHERE MaBanGhi=? FOR UPDATE', [
            chuoi_js($kh['customer_order_id'])
        ]);
        loi(
            !$don || !in_array($don['status'], ['APPROVED', 'IN_PROGRESS'], true),
            'INVALID_STATE',
            'Đơn khách không còn được giao.',
            409
        );
        $giao = self::tat_ca(
            'SELECT ol.MaMatHang,ol.SoLuong,COALESCE((SELECT SUM(dl.SoLuong)' .
                ' FROM ChiTietPhieuKho dl' .
                ' JOIN ChiTietLo lot ON lot.MaBanGhi=dl.MaChiTietLo' .
                ' JOIN PhieuKho d ON d.MaBanGhi=dl.MaPhieuKho' .
                ' JOIN PhieuYeuCauNhapXuat r ON r.MaBanGhi=d.MaYeuCauKho' .
                ' JOIN KeHoachMuaBan p ON p.MaBanGhi=r.MaKeHoachKinhDoanh' .
                " WHERE r.PhuongThuc='SALE_ISSUE' AND d.Kieu='OUT' AND p.MaDonHang=ol.MaDonHang" .
                ' AND lot.MaMatHang=ol.MaMatHang),0) AS delivered' .
                ' FROM ChiTietDonHang ol' .
                ' WHERE ol.MaDonHang=?',
            [(string) $don['id']]
        );
        foreach ($giao as $l) {
            loi(
                so_luong(chuoi_js($l['delivered']), false) > so_luong(chuoi_js($l['quantity'])),
                'SOURCE_LIMIT_EXCEEDED',
                'Lượng giao vượt đơn khách.',
                409
            );
        }
        $du = (bool) $giao;
        foreach ($giao as $l) {
            if (so_luong(chuoi_js($l['delivered']), false) !== so_luong(chuoi_js($l['quantity']))) {
                $du = false;
                break;
            }
        }
        self::ghi('UPDATE DonHang SET TrangThai=?,PhienBan=PhienBan+1 WHERE MaBanGhi=?', [
            $du ? 'COMPLETED' : 'IN_PROGRESS',
            (string) $don['id']
        ]);
        $dong = self::tat_ca(
            'SELECT l.MaMatHang,SUM(l.SoLuong) AS SoLuong,COALESCE((SELECT SUM(dl.SoLuong)' .
                ' FROM ChiTietPhieuKho dl' .
                ' JOIN PhieuKho d ON d.MaBanGhi=dl.MaPhieuKho' .
                ' JOIN PhieuYeuCauNhapXuat r ON r.MaBanGhi=d.MaYeuCauKho' .
                ' JOIN ChiTietLo lot ON lot.MaBanGhi=dl.MaChiTietLo' .
                " WHERE r.MaKeHoachKinhDoanh=l.MaKeHoachKinhDoanh AND r.PhuongThuc='SALE_ISSUE'" .
                " AND d.Kieu='OUT' AND lot.MaMatHang=l.MaMatHang),0) AS delivered" .
                ' FROM ChiTietKeHoachMuaBan l' .
                ' WHERE l.MaKeHoachKinhDoanh=?' .
                ' GROUP BY l.MaKeHoachKinhDoanh,l.MaMatHang',
            [(string) $kh['id']]
        );
        $kh_xong = (bool) $dong;
        foreach ($dong as $l) {
            if (so_luong(chuoi_js($l['delivered']), false) < so_luong(chuoi_js($l['quantity']))) {
                $kh_xong = false;
                break;
            }
        }
        self::ghi('UPDATE KeHoachMuaBan SET TrangThai=?,PhienBan=PhienBan+1 WHERE MaBanGhi=?', [
            $kh_xong ? 'COMPLETED' : 'IN_PROGRESS',
            (string) $kh['id']
        ]);
    }
}
