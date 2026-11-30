<?php
// =============================================================================
// ĐỀ XUẤT XỬ LÝ NGOẠI LỆ (UC-17) — giống src/modules/exceptions/ExceptionService.js
//   cùng proposal-workshop.js, remaining-failure.js, unreceived-failure.js.
//   Quản lý kho lập đề xuất cho: hàng QC lỗi (hủy, trả nhà cung cấp, giải phóng sau tái kiểm),
//   chênh lệch kiểm kê (điều chỉnh tồn theo số thực tế), hàng cách ly (XuLyCachLyModel).
//   Chủ xưởng phụ trách nguồn hàng duyệt / từ chối; quản lý kho áp dụng phương án đã duyệt.
//   Mã "LOT-<mã đợt>" là ngoại lệ ghi trong biên bản (NgoaiLeBienBanModel).
// =============================================================================

class XuLyNgoaiLeModel extends ModelCoSo
{
    private static function chuan(array $r): array
    {
        foreach ($r as $k => $v) {
            if (($k === 'id' || str_ends_with($k, '_id')) && $v !== null) {
                $r[$k] = (string) $v;
            }
        }
        return $r;
    }

    private static function la_ma_js($v): bool
    {
        return preg_match('/^[1-9]\d*$/', chuoi_js($v)) === 1;
    }

    private static function luong($v, bool $duong = false): int
    {
        return so_luong(chuoi_js($v), $duong);
    }

    public static function nhat_ky(array $u, $ma, string $hanh_dong): void
    {
        self::ghi(
            'INSERT INTO NhatKyHeThong(MaNguoiThucHien,LoaiTaiNguyen,MaTaiNguyen,HanhDong,' .
                'DuLieuSau,MaYeuCau)' .
                " VALUES (?,'exception-proposals',?,?,?,?)",
            [$u['id'], $ma, $hanh_dong, ma_hoa_json(['action' => $hanh_dong]), ma_yeu_cau()]
        );
    }

    /** Chủ xưởng của xưởng phụ trách đề xuất. */
    private static function la_nguoi_duyet(array $u, array $r): bool
    {
        return co_vai_tro($u, 'WORKSHOP_OWNER') &&
            $r['workshop_id'] !== null &&
            in_array(chuoi_js($r['workshop_id']), $u['workshop_ids'], true);
    }

    private static function trinh_bay(array $u, array $r): array
    {
        $thao_tac = [];
        if ($r['status'] === 'PENDING_APPROVAL' && self::la_nguoi_duyet($u, $r)) {
            $thao_tac = ['review'];
        } elseif (
            $r['status'] === 'APPROVED' &&
            in_array($r['action'], ['QUARANTINE', 'RELEASE'], true) &&
            co_vai_tro($u, 'QC_INSPECTOR')
        ) {
            $thao_tac = ['reinspect'];
        } elseif ($r['status'] === 'APPROVED' && co_vai_tro($u, 'WAREHOUSE_MANAGER')) {
            $thao_tac = ['apply'];
        }
        return array_merge(self::chuan($r), ['actions' => $thao_tac]);
    }

    private static function bao(
        array $nguoi,
        array $de_xuat,
        string $tieu_de,
        string $noi_dung,
        string $khoa
    ): void {
        foreach ($nguoi as $n) {
            self::ghi(
                'INSERT INTO ThongBao(MaNguoiDung,TieuDeThongBao,NoiDung,LoaiTaiNguyen,MaTaiNguyen,' .
                    'KhoaThongBao)' .
                    " VALUES (?,?,?,'exception-proposals',?,?)" .
                    ' ON DUPLICATE KEY UPDATE MaBanGhi=ThongBao.MaBanGhi',
                [$n, $tieu_de, $noi_dung, $de_xuat['id'], $khoa . '-' . chuoi_js($n)]
            );
        }
    }

    /** Báo chủ xưởng phụ trách có đề xuất mới cần phê duyệt. */
    public static function bao_nguoi_duyet($ma_de_xuat, $ma_xuong, $nguoi_lap): void
    {
        $d = self::mot('SELECT MaBanGhi,Ma,LyDo FROM BanDeXuatXuLyNgoaiLe WHERE MaBanGhi=?', [
            chuoi_js($ma_de_xuat)
        ]);
        self::bao(
            self::chu_xuong($ma_xuong, $nguoi_lap),
            $d,
            'Đề xuất xử lý ngoại lệ ' . $d['code'] . ' chờ phê duyệt',
            $d['reason'],
            'exception-' . $d['id'] . '-submitted'
        );
    }

    // ------------------------------------------------- xưởng phụ trách đề xuất (proposal-workshop.js)

    /** Mã xưởng nếu các dòng cho ra đúng một xưởng, ngược lại null. */
    private static function mot_xuong(array $dong): ?string
    {
        $ma = array_values(
            array_unique(
                array_map(
                    fn($r) => chuoi_js($r['workshop_id']),
                    array_filter($dong, fn($r) => $r['workshop_id'] !== null)
                )
            )
        );
        return count($ma) === 1 ? $ma[0] : null;
    }

    /** Xưởng của lô: kế hoạch sản xuất làm ra lô → yêu cầu nhập đơn mua của lô → kho đang giữ lô. */
    private static function xuong_cua_lo($ma_lo): ?string
    {
        $x = self::mot_xuong(
            self::tat_ca(
                'SELECT p.MaXuong' .
                    ' FROM ChiTietLo l' .
                    ' JOIN KeHoachSanXuat p ON p.MaBanGhi=l.MaKeHoachSanXuat' .
                    ' WHERE l.MaBanGhi=?',
                [chuoi_js($ma_lo)]
            )
        );
        if ($x) {
            return $x;
        }
        $x = self::mot_xuong(
            self::tat_ca(
                'SELECT r.MaXuong' .
                    ' FROM ChiTietLo l' .
                    ' JOIN ChiTietDonMuaHang pl ON pl.MaBanGhi=l.MaChiTietDonMuaHang' .
                    ' JOIN PhieuYeuCauNhapXuat r ON r.MaDonMuaHang=pl.MaDonMuaHang' .
                    " WHERE l.MaBanGhi=? AND r.PhuongThuc='PURCHASE_RECEIPT' AND r.TrangThai<>'CANCELLED'",
                [chuoi_js($ma_lo)]
            )
        );
        if ($x) {
            return $x;
        }
        return self::mot_xuong(
            self::tat_ca(
                'SELECT w.MaXuong' .
                    ' FROM TonKho b' .
                    ' JOIN ViTriKho loc ON loc.MaBanGhi=b.MaViTriKho' .
                    ' JOIN Kho w ON w.MaBanGhi=loc.MaKho' .
                    ' WHERE b.MaChiTietLo=? AND b.SoLuong>0',
                [chuoi_js($ma_lo)]
            )
        );
    }

    /** Xưởng phụ trách nguồn: dòng kiểm kê (kho được kiểm thuộc xưởng nào, không có thì theo lô) hoặc dòng QC (theo lô). */
    private static function xuong_nguon(array $nguon): ?string
    {
        if (co_gia_tri($nguon['stocktake_line_id'] ?? null)) {
            $l = self::mot(
                'SELECT l.MaChiTietLo,w.MaXuong' .
                    ' FROM ChiTietPhieuKiemKe l' .
                    ' JOIN PhieuKiemKe sw ON sw.MaBanGhi=l.MaKhoKiemKe' .
                    ' JOIN Kho w ON w.MaBanGhi=sw.MaKho' .
                    ' WHERE l.MaBanGhi=?',
                [$nguon['stocktake_line_id']]
            );
            if (!$l) {
                return null;
            }
            if ($l['workshop_id'] !== null) {
                return (string) $l['workshop_id'];
            }
            return self::xuong_cua_lo($l['lot_id']);
        }
        $l = self::mot('SELECT MaChiTietLo FROM ChiTietKetQuaKiemTraQCAC WHERE MaBanGhi=?', [
            $nguon['qc_inspection_line_id']
        ]);
        return $l ? self::xuong_cua_lo($l['lot_id']) : null;
    }

    /** Khi lập đề xuất: phải xác định đúng một xưởng và xưởng đó có chủ xưởng khác người lập để duyệt. */
    public static function xuong_duyet(array $nguon, $nguoi_lap): string
    {
        $x = self::xuong_nguon($nguon);
        loi(
            !$x,
            'SOURCE_REQUIRED',
            'Chưa xác định duy nhất xưởng phụ trách nguồn hàng (kho, kế hoạch sản xuất hoặc yêu cầu nhập). Kiểm tra nguồn trước khi lập đề xuất.',
            409
        );
        loi(
            !self::chu_xuong($x, $nguoi_lap),
            'VALIDATION_ERROR',
            'Xưởng phụ trách chưa có chủ xưởng đang hoạt động để phê duyệt.'
        );
        return $x;
    }

    private static function chu_xuong($ma_xuong, $tru = 0): array
    {
        return array_map(
            fn($r) => (string) $r['id'],
            self::tat_ca(
                'SELECT DISTINCT u.MaBanGhi' .
                    ' FROM NguoiDungXuong wu' .
                    ' JOIN NguoiDung u ON u.MaBanGhi=wu.MaNguoiDung' .
                    ' JOIN NguoiDungVaiTro ur ON ur.MaNguoiDung=u.MaBanGhi' .
                    ' JOIN VaiTro ro ON ro.MaBanGhi=ur.MaVaiTro' .
                    " WHERE wu.MaXuong=? AND u.TrangThai='ACTIVE' AND ro.Ma='WORKSHOP_OWNER'" .
                    ' AND u.MaBanGhi<>?',
                [$ma_xuong, $tru]
            )
        );
    }

    // ------------------------------------------------------------------- kiểm tra lượng

    /** Lượng xử lý cộng lượng đã hủy / trả (đã áp dụng) không vượt lượng lỗi của dòng QC. */
    public static function kiem_luong_loi_con(array $dong_qc, $so): void
    {
        $da = self::mot(
            'SELECT COALESCE(SUM(SoLuong),0) SoLuong' .
                ' FROM BanDeXuatXuLyNgoaiLe' .
                " WHERE MaChiTietKiemTraChatLuong=? AND Kieu='QC_FAILURE'" .
                " AND HanhDong IN ('SCRAP','RETURN_SUPPLIER') AND TrangThai='APPLIED'",
            [(string) $dong_qc['id']]
        );
        loi(
            self::luong($so, true) + self::luong($da['quantity']) > self::luong($dong_qc['failed_quantity']),
            'SOURCE_LIMIT_EXCEEDED',
            'Vượt lượng lỗi còn lại chưa xử lý.',
            409
        );
    }

    /**
     * Phần lỗi chưa từng nhập kho: lô có thể đã nhập phần đạt; tổng đã nhập (nhóm AVAILABLE) không được vượt lượng QC đạt,
     * và không có phiếu nhập vào nhóm cách ly (hàng cách ly có quy trình riêng).
     */
    private static function kiem_phan_loi_chua_nhap($ma_dong_qc): void
    {
        $l = self::mot(
            'SELECT q.MaChiTietLo,q.SoLuongDat' .
                ' FROM ChiTietKetQuaKiemTraQCAC q' .
                ' JOIN ChiTietLo l ON l.MaBanGhi=q.MaChiTietLo' .
                ' WHERE q.MaBanGhi=? FOR UPDATE',
            [$ma_dong_qc]
        );
        loi(!$l, 'NOT_FOUND', 'Không tìm thấy dòng QC.', 404);
        $da_nhap = 0;
        foreach (
            self::tat_ca(
                'SELECT dl.SoLuong,dl.NhomChatLuong' .
                    ' FROM ChiTietPhieuKho dl' .
                    ' JOIN PhieuKho d ON d.MaBanGhi=dl.MaPhieuKho' .
                    " WHERE dl.MaChiTietLo=? AND d.Kieu='IN' AND d.TrangThai='POSTED'",
                [(string) $l['lot_id']]
            )
            as $r
        ) {
            loi(
                $r['quality_bucket'] !== 'AVAILABLE',
                'INVALID_STATE',
                'Hàng cách ly cần quy trình xử lý tồn riêng.',
                409
            );
            $da_nhap += self::luong($r['quantity']);
        }
        loi(
            $da_nhap > self::luong($l['passed_quantity']),
            'INVALID_STATE',
            'Lượng đã nhập vượt lượng QC đạt; cần đối soát tồn trước khi xử lý phần lỗi.',
            409
        );
    }

    // ---------------------------------------------------------------------------- xem

    public static function chi_tiet(array $u, $ma): array
    {
        if (preg_match('/^LOT-[1-9]\d*$/', chuoi_js($ma))) {
            return NgoaiLeBienBanModel::chi_tiet($u, substr(chuoi_js($ma), 4));
        }
        kiem_vai_tro($u, quyen('read')['exception-proposals']);
        $d = self::doc($u, $ma);
        loi(
            !array_intersect(['DIRECTOR', 'WAREHOUSE_MANAGER', 'QC_INSPECTOR'], $u['roles']) &&
                !self::la_nguoi_duyet($u, $d),
            'NOT_FOUND',
            'Không tìm thấy đề xuất thuộc xưởng của bạn.',
            404
        );
        return $d;
    }

    /** Đề xuất kèm phân bổ vị trí (hàng cách ly), lịch sử duyệt và các lần tái kiểm. */
    private static function doc(array $u, $ma): array
    {
        loi(!self::la_ma_js($ma), 'NOT_FOUND', 'Không tìm thấy đề xuất.', 404);
        $r = self::mot('SELECT * FROM BanDeXuatXuLyNgoaiLe WHERE MaBanGhi=?', [chuoi_js($ma)]);
        loi(!$r, 'NOT_FOUND', 'Không tìm thấy đề xuất.', 404);
        $lich_su = self::tat_ca('SELECT * FROM KetQuaXuLyNgoaiLe WHERE MaDeXuatXuLy=? ORDER BY MaBanGhi', [
            chuoi_js($ma)
        ]);
        $tai_kiem = self::tat_ca('SELECT * FROM TaiKiemChatLuong WHERE MaDeXuatXuLy=? ORDER BY MaBanGhi', [
            chuoi_js($ma)
        ]);
        $phan_bo = self::tat_ca('SELECT * FROM PhanBoXuLy WHERE MaDeXuatXuLy=? ORDER BY MaViTriKho', [
            chuoi_js($ma)
        ]);
        return array_merge(self::trinh_bay($u, $r), [
            'allocations' => array_map(fn($x) => self::chuan($x), $phan_bo),
            'decision_history' => array_map(fn($x) => self::chuan($x), $lich_su),
            'reinspections' => array_map(function ($x) {
                $y = self::chuan($x);
                $ket_luan = $y['KetLuan'] ?? null;
                unset($y['KetLuan']);
                $y['result'] = $ket_luan;
                return $y;
            }, $tai_kiem)
        ]);
    }

    public static function danh_sach(array $u, array $q = []): array
    {
        return NgoaiLeBienBanModel::danh_sach($u, $q);
    }

    // ---------------------------------------------------------------------------- lập

    public static function tao(array $u, $b): array
    {
        kiem_vai_tro($u, ['WAREHOUSE_MANAGER']);
        chi_cac_truong($b, [
            'stocktake_id',
            'warehouse_id',
            'stocktake_line_id',
            'qc_inspection_line_id',
            'action',
            'quantity',
            'reason',
            'resolution_note',
            'quarantine',
            'allocations'
        ]);
        kiem_chu($b['reason'] ?? null, 'reason', 5000);
        kiem_chu($b['resolution_note'] ?? null, 'resolution_note', 5000);
        if (($b['quarantine'] ?? null) === true) {
            return XuLyCachLyModel::tao($u, $b);
        }
        loi(
            array_key_exists('quarantine', $b) || array_key_exists('allocations', $b),
            'VALIDATION_ERROR',
            'Phân bổ chỉ dùng cho xử lý cách ly.'
        );
        loi(
            co_gia_tri($b['stocktake_line_id'] ?? null) === co_gia_tri($b['qc_inspection_line_id'] ?? null),
            'VALIDATION_ERROR',
            'Chọn đúng một dòng nguồn.'
        );
        $ma = self::giao_dich(function () use ($u, $b) {
            if (co_gia_tri($b['stocktake_line_id'] ?? null)) {
                // Chênh lệch kiểm kê: điều chỉnh tồn theo số thực tế.
                kiem_vai_tro($u, ['WAREHOUSE_MANAGER']);
                $w = DotKiemKeModel::phieu($u, $b['stocktake_id'] ?? null, $b['warehouse_id'] ?? null, true);
                kiem_trang_thai($w, ['COMPLETED']);
                $l = self::mot(
                    'SELECT * FROM ChiTietPhieuKiemKe WHERE MaBanGhi=? AND MaKhoKiemKe=? FOR UPDATE',
                    [$b['stocktake_line_id'], (string) $w['id']]
                );
                loi(!$l || $l['actual_quantity'] === null, 'NOT_FOUND', 'Không tìm thấy dòng đã đếm.', 404);
                $lech = self::luong($l['actual_quantity']) - self::luong($l['system_quantity']);
                loi(
                    !$lech || $l['resolution_status'] === 'RESOLVED',
                    'INVALID_STATE',
                    'Dòng không còn chênh lệch.',
                    409
                );
                $so = thap_phan(abs($lech));
                $kieu = 'STOCKTAKE_DIFFERENCE';
                $hanh_dong = 'ADJUST_TO_ACTUAL';
            } else {
                // Hàng QC lỗi: hủy, trả nhà cung cấp hoặc giải phóng (sau tái kiểm).
                loi(
                    !self::la_ma_js($b['qc_inspection_line_id']),
                    'VALIDATION_ERROR',
                    'Dòng QC không hợp lệ.'
                );
                $l = self::mot(
                    'SELECT l.*,q.TrangThai,q.MaNguoiKiemTra' .
                        ' FROM ChiTietKetQuaKiemTraQCAC l' .
                        ' JOIN KetQuaKiemTraQCAC q ON q.MaBanGhi=l.MaPhieuKiemTraChatLuong' .
                        ' WHERE l.MaBanGhi=? FOR UPDATE',
                    [$b['qc_inspection_line_id']]
                );
                loi(!$l || $l['status'] !== 'RECORDED', 'INVALID_STATE', 'QC chưa có kết luận.', 409);
                loi(
                    !co_vai_tro($u, 'WAREHOUSE_MANAGER') &&
                        chuoi_js($l['inspector_id']) !== chuoi_js($u['id']),
                    'FORBIDDEN',
                    'QC chỉ lập đề xuất từ kết quả của mình.',
                    403
                );
                loi(
                    (bool) self::tat_ca('SELECT MaBanGhi FROM ChiTietLoTraVe WHERE MaChiTietLoGoc=?', [
                        (string) $l['lot_id']
                    ]),
                    'IN_USE',
                    'Hàng đã có chứng từ trả; không xử lý lần nữa.',
                    409
                );
                loi(
                    !in_array($b['action'] ?? null, ['SCRAP', 'RETURN_SUPPLIER', 'RELEASE'], true),
                    'VALIDATION_ERROR',
                    'Phương án không hợp lệ.'
                );
                so_luong($b['quantity'] ?? null);
                self::kiem_luong_loi_con($l, $b['quantity']);
                loi(
                    so_luong($b['quantity']) > self::luong($l['failed_quantity']),
                    'SOURCE_LIMIT_EXCEEDED',
                    'Vượt lượng lỗi.'
                );
                $so = $b['quantity'];
                $kieu = 'QC_FAILURE';
                $hanh_dong = $b['action'];
            }
            $cot_nguon = $kieu === 'QC_FAILURE' ? 'MaChiTietKiemTraChatLuong' : 'MaChiTietKiemKe';
            $truong_nguon = $kieu === 'QC_FAILURE' ? 'qc_inspection_line_id' : 'stocktake_line_id';
            $ma_nguon = $b[$truong_nguon];
            $con_hieu_luc = self::tat_ca(
                'SELECT MaBanGhi FROM BanDeXuatXuLyNgoaiLe WHERE ' .
                    $cot_nguon .
                    '=? AND ' .
                    ($kieu === 'QC_FAILURE'
                        ? "(TrangThai IN ('PENDING_APPROVAL','APPROVED') OR (Kieu<>'QC_FAILURE' AND TrangThai<>'REJECTED'))"
                        : "TrangThai<>'REJECTED'") .
                    ' LIMIT 1 FOR UPDATE',
                [$ma_nguon]
            );
            loi((bool) $con_hieu_luc, 'IN_USE', 'Dòng đã có đề xuất đang hiệu lực.', 409);
            // UC-17: đề xuất phải gửi được cho chủ xưởng phụ trách nguồn hàng.
            $xuong = self::xuong_duyet([$truong_nguon => $ma_nguon], $u['id']);
            $ma_dx = MaChungTuModel::ma_theo_bo_dem(
                'BanDeXuatXuLyNgoaiLe',
                $kieu === 'QC_FAILURE' ? 'DX-HANG-LOI' : 'DX-CHENH-LECH',
                $b['reason']
            );
            $ma = self::ghi(
                'INSERT INTO BanDeXuatXuLyNgoaiLe(Ma,Kieu,MaChiTietKiemTraChatLuong,MaChiTietKiemKe,' .
                    'MaXuong,MaNguoiTao,HanhDong,SoLuong,LyDo,GhiChuXuLy,TrangThai,PhienBan)' .
                    " VALUES (?,?,?,?,?,?,?,?,?,?,'PENDING_APPROVAL',1)",
                [
                    $ma_dx,
                    $kieu,
                    dau_tien($b['qc_inspection_line_id'] ?? null, null),
                    dau_tien($b['stocktake_line_id'] ?? null, null),
                    $xuong,
                    $u['id'],
                    $hanh_dong,
                    $so,
                    $b['reason'],
                    $b['resolution_note']
                ]
            );
            self::bao_nguoi_duyet($ma, $xuong, $u['id']);
            if ($kieu === 'STOCKTAKE_DIFFERENCE') {
                self::ghi(
                    'UPDATE ChiTietPhieuKiemKe' .
                        " SET TrangThaiXuLy='PENDING_APPROVAL',PhienBan=PhienBan+1" .
                        ' WHERE MaBanGhi=?',
                    [$ma_nguon]
                );
            }
            self::nhat_ky($u, $ma, 'CREATE');
            return $ma;
        });
        return self::chi_tiet($u, $ma);
    }

    // ---------------------------------------------------------------------------- duyệt

    public static function duyet(array $u, $ma, $b): array
    {
        if (preg_match('/^LOT-[1-9]\d*$/', chuoi_js($ma))) {
            return NgoaiLeBienBanModel::xu_ly($u, substr(chuoi_js($ma), 4), $b, 'review');
        }
        kiem_vai_tro($u, ['WORKSHOP_OWNER']);
        chi_cac_truong($b, ['version', 'decision', 'reason']);
        $quyet_dinh =
            ['APPROVE' => 'APPROVED', 'REJECT' => 'REJECTED'][$b['decision'] ?? ''] ??
            ($b['decision'] ?? null);
        loi(
            !in_array($quyet_dinh, ['APPROVED', 'REJECTED'], true),
            'VALIDATION_ERROR',
            'Quyết định không hợp lệ.'
        );
        if ($quyet_dinh === 'REJECTED') {
            kiem_chu($b['reason'] ?? null, 'reason', 5000);
        } elseif (array_key_exists('reason', $b)) {
            kiem_chu($b['reason'], 'reason', 5000, false);
        }
        self::giao_dich(function () use ($u, $ma, $b, $quyet_dinh) {
            $r = self::mot('SELECT * FROM BanDeXuatXuLyNgoaiLe WHERE MaBanGhi=? FOR UPDATE', [chuoi_js($ma)]);
            loi(!$r, 'NOT_FOUND', 'Không tìm thấy đề xuất.', 404);
            loi(!self::la_nguoi_duyet($u, $r), 'FORBIDDEN', 'Đề xuất không thuộc xưởng bạn phụ trách.', 403);
            kiem_phien_ban($r, $b['version'] ?? null);
            kiem_trang_thai($r, ['PENDING_APPROVAL']);
            loi(
                chuoi_js($r['created_by']) === chuoi_js($u['id']),
                'FORBIDDEN',
                'Người lập không tự duyệt đề xuất.',
                403
            );
            $ly_do = dau_tien($b['reason'] ?? null, null);
            self::ghi(
                'INSERT INTO KetQuaXuLyNgoaiLe(MaDeXuatXuLy,PhienBanDeXuat,QuyetDinh,MaNguoiDuyet,' .
                    'LyDo)' .
                    ' VALUES (?,?,?,?,?)',
                [chuoi_js($ma), $r['version'], $quyet_dinh, $u['id'], $ly_do]
            );
            self::ghi(
                'UPDATE BanDeXuatXuLyNgoaiLe' .
                    ' SET TrangThai=?,MaNguoiDuyet=?,NgayDuyet=UTC_TIMESTAMP(6),LyDoTuChoi=?,' .
                    'PhienBan=PhienBan+1' .
                    ' WHERE MaBanGhi=?',
                [$quyet_dinh, $u['id'], $quyet_dinh === 'REJECTED' ? $b['reason'] : null, chuoi_js($ma)]
            );
            if ($quyet_dinh === 'REJECTED' && co_gia_tri($r['stocktake_line_id'])) {
                self::ghi(
                    'UPDATE ChiTietPhieuKiemKe' .
                        " SET TrangThaiXuLy='NONE',PhienBan=PhienBan+1" .
                        ' WHERE MaBanGhi=?',
                    [$r['stocktake_line_id']]
                );
            }
            self::nhat_ky($u, chuoi_js($ma), 'REVIEW_' . $quyet_dinh);
            // UC-17 5.1: báo kết quả cho người lập đề xuất.
            self::bao(
                [$r['created_by']],
                $r,
                ($quyet_dinh === 'APPROVED' ? 'Đã duyệt đề xuất ' : 'Đã từ chối đề xuất ') . $r['code'],
                $quyet_dinh === 'APPROVED'
                    ? 'Có thể thực hiện phương án đã đề xuất.'
                    : 'Lý do: ' . chuoi_js($b['reason']),
                'exception-' . $r['id'] . '-review-' . $r['version']
            );
        });
        return self::chi_tiet($u, $ma);
    }

    // ------------------------------------------------------------------------- áp dụng

    public static function ap_dung(array $u, $ma, $b): array
    {
        if (preg_match('/^LOT-[1-9]\d*$/', chuoi_js($ma))) {
            return NgoaiLeBienBanModel::xu_ly($u, substr(chuoi_js($ma), 4), $b, 'apply');
        }
        kiem_vai_tro($u, ['WAREHOUSE_MANAGER']);
        chi_cac_truong($b, ['version']);
        self::giao_dich(function () use ($u, $ma, $b) {
            $r = self::mot('SELECT * FROM BanDeXuatXuLyNgoaiLe WHERE MaBanGhi=? FOR UPDATE', [chuoi_js($ma)]);
            loi(!$r, 'NOT_FOUND', 'Không tìm thấy đề xuất.', 404);
            kiem_phien_ban($r, $b['version'] ?? null);
            kiem_trang_thai($r, ['APPROVED']);
            if ($r['type'] === 'STOCKTAKE_DIFFERENCE') {
                self::dieu_chinh_ton($u, $r, $ma);
            } elseif ($r['type'] === 'QUARANTINE_DISPOSITION') {
                XuLyCachLyModel::ap_dung($u, $r);
            } else {
                self::kiem_phan_loi_chua_nhap($r['qc_inspection_line_id']);
                if ($r['action'] === 'RELEASE') {
                    self::giai_phong($u, $r);
                } else {
                    $l = self::mot(
                        'SELECT q.*,l.MaChiTietDonMuaHang' .
                            ' FROM ChiTietKetQuaKiemTraQCAC q' .
                            ' JOIN ChiTietLo l ON l.MaBanGhi=q.MaChiTietLo' .
                            ' WHERE q.MaBanGhi=? FOR UPDATE',
                        [$r['qc_inspection_line_id']]
                    );
                    loi(!$l, 'NOT_FOUND', 'Không tìm thấy dòng QC.', 404);
                    self::kiem_luong_loi_con($l, $r['quantity']);
                    loi(
                        self::luong($r['quantity'], true) > self::luong($l['failed_quantity']),
                        'SOURCE_LIMIT_EXCEEDED',
                        'Vượt lượng QC lỗi.'
                    );
                    if ($r['action'] === 'RETURN_SUPPLIER') {
                        loi(
                            !co_gia_tri($l['purchase_order_line_id']),
                            'INVALID_STATE',
                            'Thành phẩm không có nguồn mua để trả NCC.',
                            409
                        );
                        $dau_lo = self::ghi(
                            "INSERT INTO LoHang(Ma,LoaiLo,HuongTra,GhiChu) VALUES (?,'TRA_VE','NCC',?)",
                            [MaChungTuModel::ma_lo_tra_ncc($l['lot_id']), $r['resolution_note']]
                        );
                        self::ghi(
                            'INSERT INTO ChiTietLoTraVe(MaLoHang,MaChiTietLoGoc,SoLuong,MaDeXuatXuLy)' .
                                ' VALUES (?,?,?,?)',
                            [$dau_lo, $l['lot_id'], $r['quantity'], chuoi_js($ma)]
                        );
                    }
                }
            }
            self::ghi(
                'UPDATE BanDeXuatXuLyNgoaiLe' .
                    " SET TrangThai='APPLIED',NgayApDung=UTC_TIMESTAMP(6),PhienBan=PhienBan+1" .
                    ' WHERE MaBanGhi=?',
                [chuoi_js($ma)]
            );
            self::nhat_ky($u, chuoi_js($ma), 'APPLY');
        });
        return self::chi_tiet($u, $ma);
    }

    /** Chênh lệch kiểm kê: đưa tồn về số thực tế (tồn hiện tại phải còn đúng số đã chốt khi đếm). */
    private static function dieu_chinh_ton(array $u, array $r, $ma): void
    {
        $l = self::mot(
            'SELECT l.*,w.MaKho,w.TrangThai AS warehouse_status,w.TrangThaiBienBan' .
                ' FROM ChiTietPhieuKiemKe l' .
                ' JOIN PhieuKiemKe w ON w.MaBanGhi=l.MaKhoKiemKe' .
                ' WHERE l.MaBanGhi=? FOR UPDATE',
            [$r['stocktake_line_id']]
        );
        loi(
            !$l || $l['warehouse_status'] !== 'COMPLETED' || $l['conclusion_status'] !== 'SUBMITTED',
            'INVALID_STATE',
            'Cần kết luận đã gửi trước khi điều chỉnh.',
            409
        );
        self::tat_ca('SELECT MaBanGhi FROM Kho WHERE MaBanGhi=? FOR UPDATE', [(string) $l['warehouse_id']]);
        $ton = self::mot(
            'SELECT *' .
                ' FROM TonKho' .
                ' WHERE MaChiTietLo=? AND MaViTriKho=? AND NhomChatLuong=? FOR UPDATE',
            [(string) $l['lot_id'], (string) $l['location_id'], $l['quality_bucket']]
        );
        loi(
            !$ton || self::luong($ton['quantity']) !== self::luong($l['system_quantity']),
            'SNAPSHOT_CONFLICT',
            'Tồn đã đổi sau snapshot.',
            409
        );
        $thuc = self::luong($l['actual_quantity']);
        $lech = $thuc - self::luong($ton['quantity']);
        loi(
            abs($lech) !== self::luong($r['quantity'], true),
            'SOURCE_LIMIT_EXCEEDED',
            'Chênh lệch không khớp đề xuất.',
            409
        );
        $giu = self::mot(
            'SELECT COALESCE(SUM(a.SoLuong-a.SoLuongDaGhi),0) AS SoLuong' .
                ' FROM PhanCongKho a' .
                ' JOIN CongViec t ON t.MaBanGhi=a.MaCongViec' .
                ' WHERE a.MaChiTietLo=? AND a.MaViTriKho=? AND a.NhomChatLuong=?' .
                " AND t.LoaiCongViec='WAREHOUSE_OUT' AND t.TrangThai<>'CANCELLED'",
            [(string) $l['lot_id'], (string) $l['location_id'], $l['quality_bucket']]
        );
        loi(
            $thuc < self::luong($giu['quantity']),
            'RESERVATION_CONFLICT',
            'Cần giải phóng phân công trước khi giảm tồn dưới lượng giữ chỗ.',
            409
        );
        self::ghi('UPDATE TonKho SET SoLuong=?,PhienBan=PhienBan+1 WHERE MaBanGhi=?', [
            thap_phan($thuc),
            (string) $ton['id']
        ]);
        self::ghi(
            'INSERT INTO BienDongKho(MaChiTietLo,MaViTriKho,NhomChatLuong,BienDongSoLuong,' .
                'MaDeXuatXuLy,NgayGhiSo,MaNguoiTao,KhoaNghiepVu)' .
                ' VALUES (?,?,?,?,?,UTC_TIMESTAMP(6),?,?)',
            [
                (string) $l['lot_id'],
                (string) $l['location_id'],
                $l['quality_bucket'],
                thap_phan($lech),
                chuoi_js($ma),
                $u['id'],
                'exception-' . chuoi_js($ma)
            ]
        );
        self::ghi(
            'UPDATE ChiTietPhieuKiemKe' .
                " SET TrangThaiXuLy='RESOLVED',PhienBan=PhienBan+1" .
                ' WHERE MaBanGhi=?',
            [(string) $l['id']]
        );
    }

    /** Giải phóng phần lỗi sau khi tái kiểm đạt: chuyển lượng đó sang lượng đạt của kết quả QC gốc (chưa nhập kho). */
    private static function giai_phong(array $u, array $r): void
    {
        $kiem = self::mot(
            'SELECT * FROM TaiKiemChatLuong WHERE MaDeXuatXuLy=? ORDER BY MaBanGhi DESC LIMIT 1',
            [(string) $r['id']]
        );
        loi(
            !$kiem ||
                $kiem['KetLuan'] !== 'PASSED' ||
                self::luong($kiem['quantity'], true) !== self::luong($r['quantity'], true),
            'REINSPECTION_REQUIRED',
            'Cần kết quả tái kiểm đạt đúng lượng được duyệt.',
            409
        );
        $nguon = self::mot('SELECT * FROM ChiTietKetQuaKiemTraQCAC WHERE MaBanGhi=?', [
            $r['qc_inspection_line_id']
        ]);
        loi(!$nguon, 'NOT_FOUND', 'Không tìm thấy kết quả nguồn.', 404);
        $kq = self::mot('SELECT * FROM KetQuaKiemTraQCAC WHERE MaBanGhi=? FOR UPDATE', [
            (string) $nguon['qc_inspection_id']
        ]);
        $truoc = self::tat_ca(
            'SELECT *' .
                ' FROM ChiTietKetQuaKiemTraQCAC' .
                ' WHERE MaPhieuKiemTraChatLuong=?' .
                ' ORDER BY MaBanGhi FOR UPDATE',
            [(string) $kq['id']]
        );
        $dong = null;
        foreach ($truoc as $x) {
            if (chuoi_js($x['id']) === chuoi_js($nguon['id'])) {
                $dong = $x;
            }
        }
        $lo = self::mot('SELECT * FROM ChiTietLo WHERE MaBanGhi=? FOR UPDATE', [(string) $dong['lot_id']]);
        loi(
            (bool) self::tat_ca('SELECT MaBanGhi FROM ChiTietLoTraVe WHERE MaChiTietLoGoc=?', [
                (string) $dong['lot_id']
            ]),
            'IN_USE',
            'Hàng đã trả không thể đưa về lượng đạt bằng tái kiểm.',
            409
        );
        loi(
            co_gia_tri($lo['expiry_date']) && substr($lo['expiry_date'], 0, 10) < hom_nay(),
            'LOT_EXPIRED',
            'Không sử dụng lại hàng hết hạn.',
            409
        );
        $so = self::luong($r['quantity'], true);
        $loi = self::luong($dong['failed_quantity']);
        self::kiem_luong_loi_con($dong, $r['quantity']);
        loi($so > $loi, 'SOURCE_LIMIT_EXCEEDED', 'Vượt lượng lỗi còn lại.', 409);
        $loi_moi = $loi - $so;
        $dat_moi = self::luong($dong['passed_quantity']) + $so;
        self::ghi('UPDATE ChiTietKetQuaKiemTraQCAC SET SoLuongDat=?,SoLuongLoi=? WHERE MaBanGhi=?', [
            thap_phan($dat_moi),
            thap_phan($loi_moi),
            (string) $dong['id']
        ]);
        $sau = self::tat_ca(
            'SELECT *' .
                ' FROM ChiTietKetQuaKiemTraQCAC' .
                ' WHERE MaPhieuKiemTraChatLuong=?' .
                ' ORDER BY MaBanGhi',
            [(string) $kq['id']]
        );
        self::ghi(
            'INSERT INTO ChungTuBuQC(MaKetQuaKiemTra,PhienBanGoc,MaNguoiTao,LyDo,DuLieuTruoc,' .
                'DuLieuSau)' .
                ' VALUES (?,?,?,?,?,?)',
            [
                (string) $kq['id'],
                $kq['version'],
                $u['id'],
                'RELEASE ' . $r['code'] . ': ' . $kiem['note'],
                ma_hoa_json($truoc),
                ma_hoa_json($sau)
            ]
        );
        self::ghi('UPDATE KetQuaKiemTraQCAC SET PhienBan=PhienBan+1 WHERE MaBanGhi=?', [(string) $kq['id']]);
        self::ghi('UPDATE ChiTietLo SET TrangThaiKiemTra=?,PhienBan=PhienBan+1 WHERE MaBanGhi=?', [
            $loi_moi === 0 ? 'PASSED' : 'PARTIAL',
            (string) $lo['id']
        ]);
        PhieuKhoModel::cap_nhat_dot_nhap([(string) $lo['id']]);
        // Phần được giải phóng chưa từng nhập kho; muốn nhập vẫn qua yêu cầu nhập và phiếu nhập bình thường.
        self::nhat_ky($u, (string) $r['id'], 'RELEASE_QC');
    }

    // ------------------------------------------------------------------------- tái kiểm

    /** Nhân viên QC phụ trách kết quả nguồn tái kiểm lượng được duyệt (giải phóng / cách ly). */
    public static function tai_kiem(array $u, $ma, $b): array
    {
        kiem_vai_tro($u, ['QC_INSPECTOR']);
        chi_cac_truong($b, ['version', 'result', 'note']);
        kiem_chu($b['note'] ?? null, 'note', 5000);
        loi(
            !in_array($b['result'] ?? null, ['PASSED', 'FAILED'], true),
            'VALIDATION_ERROR',
            'Chọn kết luận đạt hoặc không đạt.'
        );
        self::giao_dich(function () use ($u, $ma, $b) {
            $r = self::mot('SELECT * FROM BanDeXuatXuLyNgoaiLe WHERE MaBanGhi=? FOR UPDATE', [chuoi_js($ma)]);
            loi(!$r, 'NOT_FOUND', 'Không tìm thấy đề xuất.', 404);
            kiem_phien_ban($r, $b['version'] ?? null);
            kiem_trang_thai($r, ['APPROVED']);
            loi(
                !(
                    ($r['action'] === 'RELEASE' &&
                        in_array($r['type'], ['QC_FAILURE', 'QUARANTINE_DISPOSITION'], true)) ||
                    ($r['action'] === 'QUARANTINE' && $r['type'] === 'QUARANTINE_DISPOSITION')
                ),
                'INVALID_STATE',
                'Đề xuất không yêu cầu tái kiểm.',
                409
            );
            $nguon = self::mot(
                'SELECT q.MaNguoiKiemTra' .
                    ' FROM ChiTietKetQuaKiemTraQCAC l' .
                    ' JOIN KetQuaKiemTraQCAC q ON q.MaBanGhi=l.MaPhieuKiemTraChatLuong' .
                    ' WHERE l.MaBanGhi=?',
                [$r['qc_inspection_line_id']]
            );
            loi(
                !$nguon || chuoi_js($nguon['inspector_id']) !== chuoi_js($u['id']),
                'FORBIDDEN',
                'Chỉ người QC phụ trách kết quả nguồn được tái kiểm.',
                403
            );
            self::ghi(
                'INSERT INTO TaiKiemChatLuong(MaDeXuatXuLy,PhienBanDeXuat,MaNguoiKiemTra,SoLuong,' .
                    'KetLuan,GhiChu)' .
                    ' VALUES (?,?,?,?,?,?)',
                [chuoi_js($ma), $r['version'], $u['id'], $r['quantity'], $b['result'], $b['note']]
            );
            self::ghi('UPDATE BanDeXuatXuLyNgoaiLe SET PhienBan=PhienBan+1 WHERE MaBanGhi=?', [
                chuoi_js($ma)
            ]);
            self::nhat_ky($u, chuoi_js($ma), 'REINSPECT_' . $b['result']);
        });
        return self::doc($u, $ma);
    }
}
