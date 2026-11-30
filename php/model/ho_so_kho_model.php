<?php
// =============================================================================
// HỒ SƠ KHO: mỗi yêu cầu nhập/xuất đã có ít nhất một phiếu kho (giống WarehouseRecordService.js).
//   Thay view cũ HoSoKho = PhieuYeuCauNhapXuat có phiếu kho; mã hồ sơ trùng mã yêu cầu.
//   Chi tiết gồm các phiếu, dòng phiếu (lô, vị trí) và lượng yêu cầu / đã ghi theo mặt hàng.
// =============================================================================

class HoSoKhoModel extends ModelCoSo
{
    /** Cột của hồ sơ, đúng thứ tự view cũ HoSoKho. */
    private const COT = 'x.MaBanGhi,x.MaBanGhi AS MaYeuCauKho,x.MaNguoiPhuTrach,x.GhiChu,x.NgayTao,x.NgayCapNhat';
    private const TU = ' FROM PhieuYeuCauNhapXuat x JOIN PhieuYeuCauNhapXuat r ON r.MaBanGhi=x.MaBanGhi';
    private const CO_PHIEU = 'EXISTS(SELECT 1 FROM PhieuKho d WHERE d.MaYeuCauKho=x.MaBanGhi)';

    private static function chuan(array $r): array
    {
        $r['actions'] = [];
        foreach ($r as $k => $v) {
            if ($k === 'id' || str_ends_with($k, '_id')) {
                $r[$k] = $v === null ? null : (string) $v;
            }
        }
        return $r;
    }

    public static function danh_sach(array $u, array $q = []): array
    {
        kiem_vai_tro($u, quyen('read')['warehouse-records']);
        chi_cac_truong($q, ['page', 'per_page', 'q', 'sort']);
        $trang = phan_trang($q);
        $dk = [self::CO_PHIEU];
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
        }
        if (co_gia_tri($q['q'] ?? null)) {
            kiem_chu($q['q'], 'q', 150);
            $dk[] = 'r.Ma LIKE ?';
            $ts[] = '%' . $q['q'] . '%';
        }
        loi(
            co_gia_tri($q['sort'] ?? null) && $q['sort'] !== 'newest',
            'VALIDATION_ERROR',
            'Cách sắp xếp không hợp lệ.'
        );
        $loc = ' WHERE ' . implode(' AND ', $dk);
        $tong = (int) self::mot('SELECT COUNT(*) AS total' . self::TU . $loc, $ts)['total'];
        $dong = self::tat_ca(
            'SELECT ' .
                self::COT .
                ',r.Ma AS stock_request_code,r.MaXuong,r.MaKho,r.Kieu,r.TrangThai AS request_status' .
                self::TU .
                $loc .
                ' ORDER BY x.MaBanGhi DESC LIMIT ? OFFSET ?',
            [...$ts, $trang['per_page'], $trang['offset']]
        );
        return [
            'data' => array_map(fn($r) => self::chuan($r), $dong),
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
        kiem_vai_tro($u, quyen('read')['warehouse-records']);
        loi(!la_ma($ma), 'NOT_FOUND', 'Không tìm thấy hồ sơ kho.', 404);
        $r = self::mot(
            'SELECT ' .
                self::COT .
                ',r.Ma AS stock_request_code,r.MaXuong,r.MaKho,r.Kieu,r.TrangThai AS request_status' .
                self::TU .
                ' WHERE ' .
                self::CO_PHIEU .
                ' AND x.MaBanGhi=?',
            [chuoi_js($ma)]
        );
        $xem_duoc =
            $r &&
            (co_vai_tro($u, 'DIRECTOR') ||
                co_vai_tro($u, 'WAREHOUSE_MANAGER') ||
                (co_vai_tro($u, 'WORKSHOP_OWNER') &&
                    in_array(chuoi_js($r['workshop_id']), $u['workshop_ids'], true)));
        loi(!$xem_duoc, 'NOT_FOUND', 'Không tìm thấy hồ sơ kho.', 404);
        $ma_yc = (string) $r['stock_request_id'];
        $kq = self::chuan($r);
        $kq['documents'] = array_map(
            fn($x) => self::chuan($x),
            self::tat_ca(
                'SELECT MaBanGhi,Ma,Kieu,NgayGhiSo,MaNguoiGhiSo,GhiChu' .
                    ' FROM PhieuKho' .
                    ' WHERE MaYeuCauKho=?' .
                    ' ORDER BY NgayGhiSo,MaBanGhi',
                [$ma_yc]
            )
        );
        $kq['document_lines'] = array_map(
            fn($x) => self::chuan($x),
            self::tat_ca(
                'SELECT dl.*,d.Ma AS document_code,d.Kieu,l.Ma AS lot_code,h.Ma AS lot_header_code,' .
                    'i.Ten AS item_name,u.Ten AS unit' .
                    ' FROM ChiTietPhieuKho dl' .
                    ' JOIN PhieuKho d ON d.MaBanGhi=dl.MaPhieuKho' .
                    ' JOIN ChiTietLo l ON l.MaBanGhi=dl.MaChiTietLo' .
                    ' JOIN MatHang i ON i.MaBanGhi=l.MaMatHang' .
                    ' JOIN DonViTinh u ON u.MaBanGhi=i.MaDonViTinh' .
                    ' LEFT JOIN LoHang h ON h.MaBanGhi=l.MaLoHang' .
                    ' WHERE d.MaYeuCauKho=?' .
                    ' ORDER BY d.MaBanGhi,dl.MaBanGhi',
                [$ma_yc]
            )
        );
        $kq['lines'] = array_map(
            fn($x) => self::chuan($x),
            self::tat_ca(
                'SELECT r.MaMatHang,i.Ma AS item_code,i.Ten AS item_name,' .
                    'r.SoLuong AS requested_quantity,COALESCE(SUM(d.SoLuong),0) AS posted_quantity' .
                    ' FROM ChiTietPhieuYeuCauNhapXuat r' .
                    ' JOIN MatHang i ON i.MaBanGhi=r.MaMatHang' .
                    ' LEFT JOIN ChiTietPhieuKho d ON d.MaChiTietYeuCauKho=r.MaBanGhi' .
                    ' WHERE r.MaYeuCauKho=?' .
                    ' GROUP BY r.MaBanGhi' .
                    ' ORDER BY r.MaBanGhi',
                [$ma_yc]
            )
        );
        return $kq;
    }

    /** Quản lý kho phụ trách xác nhận hồ sơ của yêu cầu đã xử lý đủ (hồ sơ có sẵn theo yêu cầu, không thêm dòng mới). */
    public static function tao(array $u, $b): array
    {
        kiem_vai_tro($u, ['WAREHOUSE_MANAGER']);
        chi_cac_truong($b, ['stock_request_id', 'note']);
        loi(!la_ma($b['stock_request_id'] ?? null), 'VALIDATION_ERROR', 'Yêu cầu kho không hợp lệ.');
        if (array_key_exists('note', $b)) {
            kiem_chu($b['note'], 'note', 5000, false);
        }
        $ma = self::giao_dich(function () use ($u, $b) {
            $yc = self::mot('SELECT * FROM PhieuYeuCauNhapXuat WHERE MaBanGhi=? FOR UPDATE', [
                chuoi_js($b['stock_request_id'])
            ]);
            loi(!$yc, 'NOT_FOUND', 'Không tìm thấy yêu cầu kho.', 404);
            loi(
                chuoi_js($yc['manager_id']) !== (string) $u['id'],
                'FORBIDDEN',
                'Bạn không phụ trách yêu cầu này.',
                403
            );
            loi($yc['status'] !== 'FULFILLED', 'INVALID_STATE', 'Yêu cầu chưa được xử lý đủ.', 409);
            return (string) $yc['id'];
        });
        return self::chi_tiet($u, $ma);
    }
}
