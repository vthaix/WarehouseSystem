<?php

class PhanCongKhoModel extends ModelCoSo
{
    private static function giong($a, $b): bool
    {
        return chuoi_js($a) === chuoi_js($b);
    }

    private static function chuoi_ma(array $r): array
    {
        foreach ($r as $k => $v) {
            if ($k === 'id' || str_ends_with($k, '_id')) {
                $r[$k] = $v === null ? null : (string) $v;
            }
        }
        return $r;
    }

    private static function luong($v): int
    {
        return so_luong(chuoi_js($v), false);
    }

    public static function xem_truoc(array $u, $ma, array $q): array
    {
        kiem_vai_tro($u, ['WAREHOUSE_MANAGER', 'WAREHOUSE_STAFF']);
        chi_cac_truong($q, ['task_id']);
        if (co_gia_tri($q['task_id'] ?? null)) {
            loi(!la_ma($q['task_id']), 'VALIDATION_ERROR', 'Công việc không hợp lệ.');
        }
        $quan_ly = co_vai_tro($u, 'WAREHOUSE_MANAGER');
        $yc = YeuCauKhoModel::doc($u, $ma);
        loi(
            $yc['purpose'] === 'MATERIAL_PURCHASE',
            'INVALID_STATE',
            'Yêu cầu mua nguyên liệu không ghi phiếu kho.',
            409
        );
        loi(
            $quan_ly && !self::giong($yc['manager_id'], $u['id']),
            'FORBIDDEN',
            'Bạn không phụ trách yêu cầu này.',
            403
        );
        $chi_tiet = YeuCauKhoModel::chi_tiet($u, $ma);
        $o = self::tat_ca(
            'SELECT MaBanGhi,Ma,Ten,TenKhu,MaLoaiHangPhuTrach,DoSau' .
                ' FROM ViTriKho' .
                ' WHERE MaKho=? AND ConHoatDong=1' .
                ' ORDER BY TenKhu,DoSau,MaBanGhi',
            [(string) $yc['warehouse_id']]
        );
        $loai_hang = [];
        foreach (self::tat_ca('SELECT MaBanGhi,MaLoaiHang FROM MatHang') as $h) {
            $loai_hang[(string) $h['id']] = $h['category_id'];
        }
        $lo = self::lo_cua_nguon($yc, $ma);
        $da_luu = self::tat_ca(
            'SELECT b.MaChiTietLo,l.MaMatHang,l.HanSuDung,b.MaViTriKho' .
                ' FROM TonKho b' .
                ' JOIN ChiTietLo l ON l.MaBanGhi=b.MaChiTietLo' .
                ' JOIN ViTriKho loc ON loc.MaBanGhi=b.MaViTriKho' .
                ' WHERE loc.MaKho=? AND b.SoLuong>0',
            [(string) $yc['warehouse_id']]
        );
        foreach ($lo as &$l) {
            $l['expiry_date'] = ThuTuLuuKhoModel::ngay($l['expiry_date']);
            $nhom = $loai_hang[(string) $l['item_id']] ?? null;
            $chon = array_values(
                array_filter(
                    $o,
                    fn($x) => $x['zone_category_id'] === null || self::giong($x['zone_category_id'], $nhom)
                )
            );
            $cung_hang = array_values(
                array_filter($da_luu, fn($r) => self::giong($r['item_id'], $l['item_id']))
            );
            $goi_y = ThuTuLuuKhoModel::goi_y($l, $chon, $cung_hang);
            $l['suggested_location_id'] = $goi_y['location_id'];
            $l['suggested_location_ids'] = $goi_y['location_ids'];
            $l['storage_hint'] = $goi_y['reason'];
        }
        unset($l);
        $giu =
            'COALESCE((SELECT SUM(a.SoLuong-a.SoLuongDaGhi)' .
            ' FROM PhanCongKho a' .
            ' JOIN CongViec t ON t.MaBanGhi=a.MaCongViec' .
            ' WHERE a.MaChiTietLo=b.MaChiTietLo AND a.MaViTriKho=b.MaViTriKho' .
            " AND a.NhomChatLuong=b.NhomChatLuong AND t.LoaiCongViec='WAREHOUSE_OUT'" .
            " AND t.TrangThai<>'CANCELLED'),0)";
        $ton = self::tat_ca(
            "SELECT b.MaChiTietLo,b.MaViTriKho,b.NhomChatLuong,b.SoLuong,$giu AS reserved_quantity,GREATEST(b.SoLuong-$giu,0) AS available_quantity" .
                ' FROM TonKho b' .
                ' JOIN ViTriKho loc ON loc.MaBanGhi=b.MaViTriKho' .
                ' WHERE loc.MaKho=?',
            [(string) $yc['warehouse_id']]
        );
        $cv = co_gia_tri($q['task_id'] ?? null);
        $phan_cong = self::tat_ca(
            'SELECT a.*,loc.Ma AS location_code,loc.Ten AS location_name,loc.TenKhu,' .
                'w.Ten AS warehouse_name' .
                ' FROM PhanCongKho a' .
                ' JOIN CongViec t ON t.MaBanGhi=a.MaCongViec' .
                ' JOIN ViTriKho loc ON loc.MaBanGhi=a.MaViTriKho' .
                ' JOIN Kho w ON w.MaBanGhi=loc.MaKho' .
                " WHERE a.MaYeuCauKho=? AND t.TrangThai<>'CANCELLED'" .
                ($cv ? ' AND a.MaCongViec=?' : ''),
            $cv ? [chuoi_js($ma), chuoi_js($q['task_id'])] : [chuoi_js($ma)]
        );
        $thay = $quan_ly
            ? $phan_cong
            : array_values(array_filter($phan_cong, fn($a) => self::giong($a['user_id'], $u['id'])));
        $dang_kiem = (bool) self::tat_ca(
            'SELECT sw.MaBanGhi' .
                ' FROM PhieuKiemKe sw' .
                ' JOIN DotKiemKe s ON s.MaBanGhi=sw.MaDotKiemKe' .
                " WHERE sw.MaKho=? AND sw.TrangThai IN ('COUNTING','COMPLETED') AND s.LoaiDot='COUNT'" .
                ' LIMIT 1',
            [(string) $yc['warehouse_id']]
        );
        $lo_ra = fn($x) => array_merge($x, ['id' => (string) $x['id'], 'item_id' => (string) $x['item_id']]);
        $ma_ra = fn($x) => array_merge($x, ['id' => (string) $x['id']]);
        $ton_ra = fn($x) => array_merge($x, [
            'lot_id' => (string) $x['lot_id'],
            'location_id' => (string) $x['location_id']
        ]);
        $dong = [];
        foreach ($chi_tiet['lines'] as $line) {
            if (
                !$quan_ly &&
                !array_filter($thay, fn($a) => self::giong($a['stock_request_line_id'], $line['id']))
            ) {
                continue;
            }
            $da_giao = array_values(
                array_filter($thay, fn($a) => self::giong($a['stock_request_line_id'], $line['id']))
            );
            $cua_dong = fn($x) => (string) $x['item_id'] === $line['item_id'];
            $dong[] = array_merge($line, [
                'unit' => dau_tien($line['unit'] ?? null, ''),
                'lots' => array_values(
                    array_map(
                        $lo_ra,
                        array_filter(
                            $lo,
                            fn($x) => $cua_dong($x) &&
                                ($quan_ly ||
                                    array_filter($da_giao, fn($a) => self::giong($a['lot_id'], $x['id'])))
                        )
                    )
                ),
                'locations' => array_values(
                    array_map(
                        $ma_ra,
                        array_filter(
                            $o,
                            fn($x) => ($quan_ly &&
                                ($yc['type'] !== 'IN' ||
                                    $x['zone_category_id'] === null ||
                                    self::giong(
                                        $x['zone_category_id'],
                                        $loai_hang[$line['item_id']] ?? null
                                    ))) ||
                                array_filter($da_giao, fn($a) => self::giong($a['location_id'], $x['id']))
                        )
                    )
                ),
                'balances' => array_values(
                    array_map(
                        $ton_ra,
                        array_filter(
                            $ton,
                            fn($b) => (bool) array_filter(
                                $lo,
                                fn($x) => self::giong($x['id'], $b['lot_id']) && $cua_dong($x)
                            )
                        )
                    )
                )
            ]);
        }
        $hang_yc = array_column($chi_tiet['lines'], 'item_id');
        return [
            'request' => $chi_tiet,
            'frozen' => $dang_kiem,
            'lines' => $dong,
            'locations' => array_map($ma_ra, $o),
            'eligible_lots' => array_values(
                array_map(
                    $lo_ra,
                    array_filter($lo, fn($x) => in_array((string) $x['item_id'], $hang_yc, true))
                )
            ),
            'balances' => array_map($ton_ra, $ton),
            'allocations' => array_map(fn($a) => self::chuoi_ma($a), $thay)
        ];
    }

    private static function lo_cua_nguon(array $yc, $ma): array
    {
        [$sql, $tham_so] = match (true) {
            $yc['production_source_mode'] === 'MANUAL' => [' AND l.MaYeuCauNhapThanhPham=?', [chuoi_js($ma)]],
            $yc['purpose'] === 'PURCHASE_RECEIPT' => [
                ' AND l.MaChiTietDonMuaHang IN (SELECT MaBanGhi' .
                ' FROM ChiTietDonMuaHang' .
                ' WHERE MaDonMuaHang=?)',
                [chuoi_js($yc['purchase_order_id'])]
            ],
            $yc['purpose'] === 'PRODUCTION_RECEIPT' => [
                ' AND l.MaBanGhi IN (SELECT MaChiTietLo' .
                ' FROM ChiTietLoBaoCaoSanXuat' .
                ' WHERE MaBaoCaoThanhPham=?)',
                [chuoi_js($yc['production_report_id'])]
            ],
            $yc['purpose'] === 'SALE_ISSUE' => [
                ' AND l.MaBanGhi IN (SELECT o.MaChiTietLo' .
                ' FROM ChiTietLoBaoCaoSanXuat o' .
                ' JOIN KeHoachMuaBan p ON p.MaBanGhi=?' .
                ' WHERE ' .
                KeHoachMuaBanModel::pham_vi_bao_cao_ban('o', 'p.MaBaoCaoThanhPham') .
                ')',
                [chuoi_js($yc['business_plan_id'])]
            ],
            default => ['', []]
        };
        $lo = self::tat_ca(
            'SELECT l.MaBanGhi,l.Ma,l.MaMatHang,l.HanSuDung,l.SoLuongNhan,l.TrangThaiKiemTra,' .
                'q.SoLuongDat,(SELECT MIN(doc.NgayGhiSo)' .
                ' FROM ChiTietPhieuKho d' .
                ' JOIN PhieuKho doc ON doc.MaBanGhi=d.MaPhieuKho' .
                ' JOIN ViTriKho pos ON pos.MaBanGhi=d.MaViTriKho' .
                " WHERE d.MaChiTietLo=l.MaBanGhi AND doc.Kieu='IN'" .
                ' AND pos.MaKho=?) AS first_received_at,COALESCE((SELECT SUM(d.SoLuong)' .
                ' FROM ChiTietPhieuKho d' .
                ' JOIN PhieuKho doc ON doc.MaBanGhi=d.MaPhieuKho' .
                " WHERE d.MaChiTietLo=l.MaBanGhi AND doc.Kieu='IN'),0) AS posted_quantity" .
                ' FROM ChiTietLo l' .
                ' JOIN ChiTietKetQuaKiemTraQCAC q ON q.MaChiTietLo=l.MaBanGhi' .
                ' JOIN KetQuaKiemTraQCAC qi ON qi.MaBanGhi=q.MaPhieuKiemTraChatLuong' .
                " AND qi.TrangThai='RECORDED'" .
                " WHERE l.TrangThaiKiemTra IN ('PASSED','PARTIAL') AND (l.HanSuDung IS NULL" .
                ' OR l.HanSuDung>=DATE(DATE_ADD(UTC_TIMESTAMP(),INTERVAL 7 HOUR)))' .
                $sql .
                ' ORDER BY (l.HanSuDung IS NULL),l.HanSuDung,(first_received_at IS NULL),' .
                'first_received_at,l.NgayTao,l.MaBanGhi' .
                ' LIMIT 500',
            [(string) $yc['warehouse_id'], ...$tham_so]
        );
        usort($lo, [ThuTuLuuKhoModel::class, 'so_sanh']);
        return $lo;
    }

    private static function khung_gio(array $b): array
    {
        if (!array_key_exists('start_at', $b) && !array_key_exists('end_at', $b)) {
            $bay_gio = bay_gio_ms();
            return ['ngay' => true, 'bat_dau' => $bay_gio, 'ket_thuc' => $bay_gio + 3600000];
        }
        $bat_dau = NguonYeuCauKhoModel::thoi_diem($b['start_at'] ?? null, 'start_at');
        $ket_thuc = NguonYeuCauKhoModel::thoi_diem($b['end_at'] ?? null, 'end_at');
        loi($ket_thuc <= $bat_dau, 'VALIDATION_ERROR', 'Thời gian kết thúc phải sau bắt đầu.');
        loi(
            gmdate('Y-m-d', intdiv($bat_dau + 7 * 3600000, 1000)) < hom_nay(),
            'VALIDATION_ERROR',
            'Ngày bắt đầu không được trong quá khứ.'
        );
        return ['ngay' => false, 'bat_dau' => $bat_dau, 'ket_thuc' => $ket_thuc];
    }

    private static function kiem_dau_vao($b, $khoa): array
    {
        chi_cac_truong($b, ['version', 'start_at', 'end_at', 'allocations', 'allocation_mode']);
        loi(
            array_key_exists('allocation_mode', $b) && $b['allocation_mode'] !== 'REPLACE_PENDING',
            'VALIDATION_ERROR',
            'Cách lưu phân công không hợp lệ.'
        );
        loi(!is_int($b['version'] ?? null), 'VALIDATION_ERROR', 'Thiếu phiên bản yêu cầu.');
        $gio = self::khung_gio($b);
        loi(
            !is_array($b['allocations'] ?? null) ||
                !array_is_list($b['allocations']) ||
                !$b['allocations'] ||
                count($b['allocations']) > 200,
            'VALIDATION_ERROR',
            'Phân công cần 1 đến 200 dòng.'
        );
        loi(
            !is_string($khoa) || do_dai($khoa) < 8 || do_dai($khoa) > 100,
            'VALIDATION_ERROR',
            'Cần Idempotency-Key hợp lệ.'
        );
        $da_co = [];
        foreach ($b['allocations'] as $l) {
            chi_cac_truong($l, [
                'assignee_id',
                'stock_request_line_id',
                'lot_id',
                'location_id',
                'quality_bucket',
                'quantity'
            ]);
            $ma = [
                $l['assignee_id'] ?? null,
                $l['stock_request_line_id'] ?? null,
                $l['lot_id'] ?? null,
                $l['location_id'] ?? null
            ];
            loi(
                array_filter($ma, fn($x) => !la_ma($x)) || ($l['quality_bucket'] ?? null) !== 'AVAILABLE',
                'VALIDATION_ERROR',
                'Phân công lô, vị trí hoặc nhân viên không hợp lệ.'
            );
            so_luong($l['quantity'] ?? null);
            $k = implode(':', array_map('chuoi_js', $ma));
            loi(in_array($k, $da_co, true), 'VALIDATION_ERROR', 'Dòng phân công trùng.');
            $da_co[] = $k;
        }
        return $gio;
    }

    private static function dau_vet(array $dong, bool $da_co): array
    {
        $kq = [];
        foreach ($dong as $r) {
            $n =
                so_luong(chuoi_js($r['quantity']), false) -
                ($da_co ? so_luong(chuoi_js($r['posted_quantity']), false) : 0);
            if ($n <= 0) {
                continue;
            }
            $k = implode(
                ':',
                array_map('chuoi_js', [
                    $r['assignee_id'] ?? ($r['user_id'] ?? null),
                    $r['stock_request_line_id'],
                    $r['lot_id'],
                    $r['location_id'],
                    $r['quality_bucket']
                ])
            );
            $kq[$k] = ($kq[$k] ?? 0) + $n;
        }
        return $kq;
    }

    private static function khong_doi(array $cu, array $moi): bool
    {
        $a = self::dau_vet($cu, true);
        $b = self::dau_vet($moi, false);
        if (count($a) !== count($b)) {
            return false;
        }
        foreach ($a as $k => $n) {
            if (($b[$k] ?? null) !== $n) {
                return false;
            }
        }
        return true;
    }

    private static function nhat_ky(array $u, $ma, string $hanh_dong, $du_lieu): void
    {
        self::ghi(
            'INSERT INTO NhatKyHeThong (MaNguoiThucHien,LoaiTaiNguyen,MaTaiNguyen,HanhDong,' .
                'DuLieuSau,MaYeuCau)' .
                " VALUES (?,'stock-requests',?,?,?,?)",
            [$u['id'], chuoi_js($ma), $hanh_dong, ma_hoa_json($du_lieu), ma_yeu_cau()]
        );
    }

    private static function lich_trung(array $nguoi, array $gio, $ma): void
    {
        if (!$nguoi) {
            return;
        }
        $ban = self::mot(
            'SELECT t.Ma,u.HoTen' .
                ' FROM CongViec t' .
                ' JOIN PhanCongCongViec a ON a.MaCongViec=t.MaBanGhi' .
                ' JOIN NguoiDung u ON u.MaBanGhi=a.MaNguoiDung' .
                ' WHERE a.MaNguoiDung IN (' .
                self::dau_hoi($nguoi) .
                ") AND t.TrangThai IN ('PLANNED','IN_PROGRESS') AND t.BatDauLuc<? AND t.KetThucLuc>? AND (t.MaYeuCauKho IS NULL OR t.MaYeuCauKho<>?) LIMIT 1",
            [
                ...$nguoi,
                NguonYeuCauKhoModel::cot_ngay_gio($gio['ket_thuc']),
                NguonYeuCauKhoModel::cot_ngay_gio($gio['bat_dau']),
                chuoi_js($ma)
            ]
        );
        loi(
            (bool) $ban,
            'SCHEDULE_CONFLICT',
            'Lịch trùng: ' .
                ($ban['full_name'] ?? '') .
                ' đã có công việc ' .
                ($ban['code'] ?? '') .
                ' trong khung giờ này. Chọn giờ hoặc nhân viên khác.',
            409
        );
    }

    public static function phan_cong(array $u, $ma, $b, $khoa): array
    {
        kiem_vai_tro($u, ['WAREHOUSE_MANAGER']);
        $gio = self::kiem_dau_vao($b, $khoa);
        $bam = hash('sha256', ma_hoa_json(array_merge(['requestId' => chuoi_js($ma)], $b)));
        return self::giao_dich(
            fn() => self::chong_lap($u, 'stock-dispatch', $khoa, $bam, function () use ($u, $ma, $b, $gio) {
                $yc = YeuCauKhoModel::doc($u, $ma, true);
                self::mot('SELECT MaBanGhi FROM Kho WHERE MaBanGhi=? FOR UPDATE', [
                    (string) $yc['warehouse_id']
                ]);
                loi(
                    (bool) self::mot(
                        'SELECT MaBanGhi' .
                            ' FROM PhieuKiemKe' .
                            " WHERE MaKho=? AND TrangThai IN ('COUNTING','COMPLETED')" .
                            ' LIMIT 1',
                        [(string) $yc['warehouse_id']]
                    ),
                    'WAREHOUSE_FROZEN',
                    'Kho đang kiểm kê.',
                    409
                );
                loi(
                    !self::giong($yc['manager_id'], $u['id']),
                    'FORBIDDEN',
                    'Bạn không phụ trách yêu cầu này.',
                    403
                );
                kiem_phien_ban($yc, $b['version']);
                kiem_trang_thai($yc, ['PENDING', 'PARTIALLY_FULFILLED']);
                loi(
                    $yc['purpose'] === 'MATERIAL_PURCHASE',
                    'INVALID_STATE',
                    'Yêu cầu mua nguyên liệu không phân công kho.',
                    409
                );
                if (in_array($yc['purpose'], ['PRODUCTION_ISSUE', 'PRODUCTION_RECEIPT'], true)) {
                    $theo_kh = in_array($yc['production_source_mode'], ['PLAN', 'MANUAL'], true);
                    loi(
                        !co_gia_tri($yc['production_report_id']) && !$theo_kh,
                        'SOURCE_REQUIRED',
                        'Yêu cầu lịch sử thiếu báo cáo nguồn; không được suy đoán lượng xuất.',
                        409
                    );
                    NguonYeuCauKhoModel::nap(
                        $yc['purpose'],
                        $theo_kh ? $yc['production_plan_id'] : $yc['production_report_id'],
                        $yc['workshop_id'],
                        $yc['production_source_mode']
                    );
                }
                $chi_tiet = YeuCauKhoModel::chi_tiet($u, $ma);
                $bao_cao_ban = null;
                if ($yc['purpose'] === 'SALE_ISSUE') {
                    NguonYeuCauKhoModel::san_sang_ban($yc['business_plan_id'], $yc['workshop_id']);
                    $kh = self::mot('SELECT * FROM KeHoachMuaBan WHERE MaBanGhi=? FOR UPDATE', [
                        chuoi_js($yc['business_plan_id'])
                    ]);
                    loi(
                        !(
                            $kh &&
                            co_gia_tri($kh['finished_report_id']) &&
                            in_array($kh['status'], ['APPROVED', 'IN_PROGRESS'], true)
                        ),
                        'INVALID_STATE',
                        'Cần kế hoạch bán đã duyệt có nguồn báo cáo.',
                        409
                    );
                    $bao_cao_ban = $kh['finished_report_id'];
                }
                $hien_co = self::tat_ca(
                    'SELECT a.*,t.Ma AS task_code' .
                        ' FROM PhanCongKho a' .
                        ' JOIN CongViec t ON t.MaBanGhi=a.MaCongViec' .
                        " WHERE a.MaYeuCauKho=? AND t.TrangThai<>'CANCELLED'",
                    [chuoi_js($ma)]
                );
                $da_toi_gio =
                    co_gia_tri($yc['ThoiDiemThucHien'] ?? null) &&
                    (int) (strtotime($yc['ThoiDiemThucHien']) * 1000) +
                        (int) substr($yc['ThoiDiemThucHien'], 20, 3) <=
                        bay_gio_ms();
                loi(
                    $hien_co && $da_toi_gio,
                    'INVALID_STATE',
                    'Chỉ được sửa phân công trước ngày giờ thực hiện.',
                    409
                );
                $giu_lai = $hien_co;
                if (($b['allocation_mode'] ?? null) === 'REPLACE_PENDING') {
                    if ($hien_co && self::khong_doi($hien_co, $b['allocations'])) {
                        return self::xac_nhan_lai($u, $yc, $ma, $hien_co, $gio);
                    }
                    $giu_lai = self::huy_phan_dang_cho($u, $ma, $hien_co);
                }
                $nguoi = array_values(
                    array_unique(array_map(fn($l) => chuoi_js($l['assignee_id']), $b['allocations']))
                );
                loi(
                    count(
                        self::tat_ca(
                            'SELECT DISTINCT u.MaBanGhi' .
                                ' FROM NguoiDung u' .
                                ' JOIN NguoiDungVaiTro ur ON ur.MaNguoiDung=u.MaBanGhi' .
                                ' JOIN VaiTro r ON r.MaBanGhi=ur.MaVaiTro' .
                                " WHERE u.TrangThai='ACTIVE' AND r.Ma='WAREHOUSE_STAFF' AND u.MaBanGhi IN (" .
                                self::dau_hoi($nguoi) .
                                ')',
                            $nguoi
                        )
                    ) !== count($nguoi),
                    'VALIDATION_ERROR',
                    'Người được giao không phải nhân viên kho.'
                );
                if (!$gio['ngay']) {
                    self::lich_trung($nguoi, $gio, $ma);
                }
                self::kiem_dong($yc, $chi_tiet, $giu_lai, $b['allocations'], $bao_cao_ban);
                $viec = [];
                foreach ($nguoi as $n) {
                    $viec[] = self::tao_viec($u, $yc, $ma, $n, $b['allocations'], $gio);
                }
                self::ghi('UPDATE PhieuYeuCauNhapXuat SET PhienBan=PhienBan+1 WHERE MaBanGhi=?', [
                    chuoi_js($ma)
                ]);
                self::nhat_ky($u, $ma, 'DISPATCH', ['tasks' => $viec, 'count' => count($b['allocations'])]);
                return [
                    'request_id' => chuoi_js($ma),
                    'version' => (int) $yc['version'] + 1,
                    'tasks' => $viec
                ];
            })
        );
    }

    private static function viec_dang_cho(array $phan_cong): array
    {
        $viec = [];
        foreach ($phan_cong as $a) {
            if (self::luong($a['quantity']) > self::luong($a['posted_quantity'])) {
                $viec[(string) $a['task_id']] = [
                    'id' => (string) $a['task_id'],
                    'assignee_id' => (string) $a['user_id'],
                    'code' => $a['task_code']
                ];
            }
        }
        return array_values($viec);
    }

    private static function xac_nhan_lai(array $u, array $yc, $ma, array $hien_co, array $gio): array
    {
        $viec = self::viec_dang_cho($hien_co);
        if (!$gio['ngay']) {
            self::lich_trung(array_values(array_unique(array_column($viec, 'assignee_id'))), $gio, $ma);
        }
        foreach ($viec as $t) {
            self::ghi(
                'UPDATE CongViec SET BatDauLuc=?,KetThucLuc=?,' .
                    ($gio['ngay'] ? "TrangThai='IN_PROGRESS'," : '') .
                    "PhienBan=PhienBan+1 WHERE MaBanGhi=? AND TrangThai IN ('PLANNED','IN_PROGRESS')",
                [
                    NguonYeuCauKhoModel::cot_ngay_gio($gio['bat_dau']),
                    NguonYeuCauKhoModel::cot_ngay_gio($gio['ket_thuc']),
                    $t['id']
                ]
            );
        }
        self::nhat_ky($u, $ma, 'CONFIRM_DISPATCH', ['tasks' => $viec]);
        return ['request_id' => chuoi_js($ma), 'version' => (int) $yc['version'], 'tasks' => $viec];
    }

    private static function huy_phan_dang_cho(array $u, $ma, array $hien_co): array
    {
        $ma_viec = array_values(
            array_unique(
                array_map(
                    fn($a) => (string) $a['task_id'],
                    array_filter(
                        $hien_co,
                        fn($a) => self::luong($a['quantity']) > self::luong($a['posted_quantity'])
                    )
                )
            )
        );
        foreach ($ma_viec as $t) {
            self::ghi(
                'UPDATE CongViec' .
                    " SET TrangThai='CANCELLED',PhienBan=PhienBan+1" .
                    " WHERE MaBanGhi=? AND MaYeuCauKho=? AND TrangThai IN ('PLANNED','IN_PROGRESS')",
                [$t, chuoi_js($ma)]
            );
        }
        if ($ma_viec) {
            self::nhat_ky($u, $ma, 'REPLACE_PENDING_DISPATCH', ['superseded_task_ids' => $ma_viec]);
        }
        return array_values(
            array_filter($hien_co, fn($a) => !in_array((string) $a['task_id'], $ma_viec, true))
        );
    }

    private static function kiem_dong(
        array $yc,
        array $chi_tiet,
        array $giu_lai,
        array $dong,
        $bao_cao_ban
    ): void {
        $con = [];
        foreach ($chi_tiet['lines'] as $l) {
            $con[$l['id']] = self::luong($l['remaining_quantity']);
        }
        foreach ($giu_lai as $a) {
            $k = (string) $a['stock_request_line_id'];
            $con[$k] =
                ($con[$k] ?? 0) - (so_luong(chuoi_js($a['quantity'])) - self::luong($a['posted_quantity']));
        }
        $ma_lo = array_values(array_unique(array_map(fn($l) => chuoi_js($l['lot_id']), $dong)));
        usort($ma_lo, fn($a, $b) => (int) $a <=> (int) $b);
        $lo = [];
        foreach (
            self::tat_ca(
                'SELECT l.MaBanGhi,l.MaMatHang,i.MaLoaiHang,l.SoLuongNhan,l.HanSuDung,' .
                    'l.TrangThaiKiemTra,l.MaChiTietDonMuaHang,l.MaKeHoachSanXuat,q.SoLuongDat' .
                    ' FROM ChiTietLo l' .
                    ' JOIN MatHang i ON i.MaBanGhi=l.MaMatHang' .
                    ' JOIN ChiTietKetQuaKiemTraQCAC q ON q.MaChiTietLo=l.MaBanGhi' .
                    ' WHERE l.MaBanGhi IN (' .
                    self::dau_hoi($ma_lo) .
                    ') ORDER BY l.MaBanGhi FOR UPDATE',
                $ma_lo
            )
            as $r
        ) {
            $lo[(string) $r['id']] = $r;
        }
        $ma_o = array_values(array_unique(array_map(fn($l) => chuoi_js($l['location_id']), $dong)));
        $o = [];
        foreach (
            self::tat_ca(
                'SELECT MaBanGhi,MaKho,MaLoaiHangPhuTrach' .
                    ' FROM ViTriKho' .
                    ' WHERE ConHoatDong=1 AND MaBanGhi IN (' .
                    self::dau_hoi($ma_o) .
                    ')',
                $ma_o
            )
            as $r
        ) {
            $o[(string) $r['id']] = $r;
        }
        $giu = [];
        foreach ($dong as $l) {
            $dong_yc = null;
            foreach ($chi_tiet['lines'] as $r) {
                if ($r['id'] === chuoi_js($l['stock_request_line_id'])) {
                    $dong_yc = $r;
                    break;
                }
            }
            $x = $lo[chuoi_js($l['lot_id'])] ?? null;
            $vt = $o[chuoi_js($l['location_id'])] ?? null;
            if ($bao_cao_ban !== null) {
                loi(
                    !self::mot(
                        'SELECT o.MaBanGhi FROM ChiTietLoBaoCaoSanXuat o WHERE ' .
                            KeHoachMuaBanModel::pham_vi_bao_cao_ban('o') .
                            ' AND o.MaChiTietLo=?',
                        [chuoi_js($bao_cao_ban), chuoi_js($l['lot_id'])]
                    ),
                    'VALIDATION_ERROR',
                    'Dòng lô không thuộc nguồn kế hoạch bán.'
                );
            }
            loi(
                !(
                    $dong_yc &&
                    $x &&
                    $vt &&
                    self::giong($vt['warehouse_id'], $yc['warehouse_id']) &&
                    (string) $x['item_id'] === $dong_yc['item_id'] &&
                    in_array($x['qc_status'], ['PASSED', 'PARTIAL'], true)
                ),
                'VALIDATION_ERROR',
                'Lô hoặc vị trí không phù hợp yêu cầu.'
            );
            loi(
                $yc['type'] === 'IN' &&
                    $vt['zone_category_id'] !== null &&
                    !self::giong($vt['zone_category_id'], $x['category_id']),
                'ZONE_ITEM_MISMATCH',
                'Vị trí không thuộc khu của mặt hàng này. Chọn đúng khu khi phân công nhập.',
                422
            );
            loi(
                co_gia_tri($x['expiry_date']) && phan_ngay($x['expiry_date']) < gmdate('Y-m-d'),
                'INVALID_STATE',
                'Dòng lô đã hết hạn.',
                409
            );
            if ($yc['purpose'] === 'PURCHASE_RECEIPT') {
                loi(
                    !self::mot(
                        'SELECT MaBanGhi' .
                            ' FROM ChiTietDonMuaHang' .
                            ' WHERE MaBanGhi=? AND MaDonMuaHang=? AND MaMatHang=?',
                        [
                            $x['purchase_order_line_id'] === null
                                ? null
                                : (string) $x['purchase_order_line_id'],
                            chuoi_js($yc['purchase_order_id']),
                            (string) $x['item_id']
                        ]
                    ),
                    'VALIDATION_ERROR',
                    'Lô không thuộc đơn mua nguồn.'
                );
            }
            if ($yc['purpose'] === 'PRODUCTION_RECEIPT') {
                loi(
                    !self::giong($x['production_plan_id'], $yc['production_plan_id']),
                    'VALIDATION_ERROR',
                    'Lô không thuộc kế hoạch sản xuất.'
                );
                if ($yc['production_source_mode'] === 'MANUAL') {
                    loi(
                        !self::mot(
                            'SELECT MaBanGhi FROM ChiTietLo WHERE MaBanGhi=? AND MaYeuCauNhapThanhPham=?',
                            [(string) $x['id'], (string) $yc['id']]
                        ),
                        'VALIDATION_ERROR',
                        'Lô không thuộc đợt nhập thành phẩm này.'
                    );
                } else {
                    loi(
                        !self::mot(
                            'SELECT MaBanGhi' .
                                ' FROM ChiTietLoBaoCaoSanXuat' .
                                ' WHERE MaBaoCaoThanhPham=? AND MaChiTietLo=?',
                            [chuoi_js($yc['production_report_id']), (string) $x['id']]
                        ),
                        'VALIDATION_ERROR',
                        'Dòng lô không thuộc báo cáo thành phẩm nguồn.'
                    );
                }
            }
            $sl = so_luong($l['quantity']);
            $con[$dong_yc['id']] = ($con[$dong_yc['id']] ?? 0) - $sl;
            loi($con[$dong_yc['id']] < 0, 'SOURCE_LIMIT_EXCEEDED', 'Phân công vượt lượng yêu cầu còn lại.');
            if ($yc['type'] === 'OUT') {
                $ton = self::mot(
                    'SELECT SoLuong' .
                        ' FROM TonKho' .
                        " WHERE MaChiTietLo=? AND MaViTriKho=? AND NhomChatLuong='AVAILABLE' FOR UPDATE",
                    [chuoi_js($l['lot_id']), chuoi_js($l['location_id'])]
                );
                $da_giu = self::mot(
                    'SELECT COALESCE(SUM(SoLuong-SoLuongDaGhi),0) AS SoLuong' .
                        ' FROM PhanCongKho a' .
                        ' JOIN CongViec t ON t.MaBanGhi=a.MaCongViec' .
                        " WHERE a.MaChiTietLo=? AND a.MaViTriKho=? AND a.NhomChatLuong='AVAILABLE'" .
                        " AND t.LoaiCongViec='WAREHOUSE_OUT' AND t.TrangThai<>'CANCELLED'",
                    [chuoi_js($l['lot_id']), chuoi_js($l['location_id'])]
                );
                $k = chuoi_js($l['lot_id']) . ':' . chuoi_js($l['location_id']);
                $giu[$k] = ($giu[$k] ?? 0) + $sl;
                loi(
                    $giu[$k] > ($ton ? self::luong($ton['quantity']) : 0) - self::luong($da_giu['quantity']),
                    'INSUFFICIENT_STOCK',
                    'Không đủ tồn khả dụng để phân công.',
                    409
                );
            } else {
                $da_nhap = self::mot(
                    'SELECT COALESCE(SUM(dl.SoLuong),0) AS SoLuong' .
                        ' FROM ChiTietPhieuKho dl' .
                        ' JOIN PhieuKho d ON d.MaBanGhi=dl.MaPhieuKho' .
                        " WHERE dl.MaChiTietLo=? AND d.Kieu='IN'",
                    [chuoi_js($l['lot_id'])]
                );
                $da_giu = self::mot(
                    'SELECT COALESCE(SUM(SoLuong-SoLuongDaGhi),0) AS SoLuong' .
                        ' FROM PhanCongKho a' .
                        ' JOIN CongViec t ON t.MaBanGhi=a.MaCongViec' .
                        " WHERE a.MaChiTietLo=? AND t.LoaiCongViec='WAREHOUSE_IN' AND t.TrangThai<>'CANCELLED'",
                    [chuoi_js($l['lot_id'])]
                );
                $k = chuoi_js($l['lot_id']);
                $giu[$k] = ($giu[$k] ?? 0) + $sl;
                loi(
                    $giu[$k] >
                        self::luong($x['passed_quantity']) -
                            self::luong($da_nhap['quantity']) -
                            self::luong($da_giu['quantity']),
                    'SOURCE_LIMIT_EXCEEDED',
                    'Lô không còn đủ lượng QC đạt để nhập.'
                );
            }
        }
    }

    private static function tao_viec(array $u, array $yc, $ma, string $nguoi, array $dong, array $gio): array
    {
        $code = MaChungTuModel::ma_theo_bo_dem(
            'CongViec',
            $yc['type'] === 'IN' ? 'CV-NHAP' : 'CV-XUAT',
            MaChungTuModel::ten_xuong($yc['workshop_id'])
        );
        $ma_viec = self::ghi(
            'INSERT INTO CongViec (Ma,TieuDe,MoTa,BatDauLuc,KetThucLuc,MucDoUuTien,TrangThai,' .
                'MaDotKiemKe,MaDonMuaHang,MaYeuCauKho,LoaiCongViec,MaNguoiPhuTrach,MaNguoiTao,' .
                'PhienBan)' .
                " VALUES (?,?,?,?,?,'NORMAL',?,NULL,NULL,?,?,?, ?,1)",
            [
                $code,
                'Xử lý yêu cầu kho ' . $yc['code'],
                null,
                NguonYeuCauKhoModel::cot_ngay_gio($gio['bat_dau']),
                NguonYeuCauKhoModel::cot_ngay_gio($gio['ket_thuc']),
                $gio['ngay'] ? 'IN_PROGRESS' : 'PLANNED',
                chuoi_js($ma),
                'WAREHOUSE_' . $yc['type'],
                $u['id'],
                $u['id']
            ]
        );
        self::ghi('INSERT INTO PhanCongCongViec (MaCongViec,MaNguoiDung) VALUES (?,?)', [$ma_viec, $nguoi]);
        foreach ($dong as $l) {
            if (chuoi_js($l['assignee_id']) !== $nguoi) {
                continue;
            }
            self::ghi(
                'INSERT INTO PhanCongKho (MaYeuCauKho,MaCongViec,MaChiTietYeuCauKho,MaNguoiDung,' .
                    'MaChiTietLo,MaViTriKho,NhomChatLuong,SoLuong,SoLuongDaGhi)' .
                    " VALUES (?,?,?,?,?,?,'AVAILABLE',?,0)",
                [
                    chuoi_js($ma),
                    $ma_viec,
                    $l['stock_request_line_id'],
                    $nguoi,
                    $l['lot_id'],
                    $l['location_id'],
                    thap_phan(so_luong($l['quantity']))
                ]
            );
        }
        $nhap = $yc['type'] === 'IN';
        $noi = implode(
            '; ',
            array_map(
                fn($p) => $p['item_name'] .
                    ': ' .
                    hien_so($p['quantity']) .
                    ' ' .
                    $p['unit'] .
                    ' tại ' .
                    $p['warehouse_name'] .
                    ' › ' .
                    $p['zone_name'] .
                    ' › ' .
                    $p['location_name'],
                ViTriPhanCongModel::lay(null, $ma_viec)
            )
        );
        $chu =
            'Vị trí ' .
            ($nhap ? 'nhập hàng' : 'lấy hàng') .
            ': ' .
            $noi .
            '. Đối chiếu giấy tờ và ghi lượng thực tế trong công việc được giao.';
        self::ghi(
            'INSERT INTO ThongBao(MaNguoiDung,TieuDeThongBao,NoiDung,LoaiTaiNguyen,MaTaiNguyen,' .
                'KhoaThongBao)' .
                " VALUES (?,?,?,'tasks',?,?)" .
                ' ON DUPLICATE KEY UPDATE MaBanGhi=ThongBao.MaBanGhi',
            [
                $nguoi,
                'Phân công ' . ($nhap ? 'nhập' : 'xuất') . ' kho ' . $yc['code'],
                mb_substr($chu, 0, 5000),
                $ma_viec,
                'warehouse-task-' . $ma_viec . '-assigned'
            ]
        );
        return ['id' => (string) $ma_viec, 'assignee_id' => $nguoi, 'code' => $code];
    }

    public static function huy_phan_cong(array $u, $ma_viec, $b): array
    {
        kiem_vai_tro($u, ['WAREHOUSE_MANAGER']);
        chi_cac_truong($b, ['version']);
        $t = self::mot('SELECT MaYeuCauKho FROM CongViec WHERE MaBanGhi=?', [chuoi_js($ma_viec)]);
        loi(!co_gia_tri($t['stock_request_id'] ?? null), 'NOT_FOUND', 'Không tìm thấy phân công kho.', 404);
        return self::giao_dich(function () use ($u, $ma_viec, $b, $t) {
            $yc = YeuCauKhoModel::doc($u, $t['stock_request_id'], true);
            loi(!self::giong($yc['manager_id'], $u['id']), 'FORBIDDEN', 'Không phụ trách yêu cầu.', 403);
            self::mot('SELECT MaBanGhi FROM Kho WHERE MaBanGhi=? FOR UPDATE', [(string) $yc['warehouse_id']]);
            $viec = self::mot('SELECT * FROM CongViec WHERE MaBanGhi=? FOR UPDATE', [chuoi_js($ma_viec)]);
            kiem_phien_ban($viec, $b['version'] ?? null);
            kiem_trang_thai($viec, ['PLANNED', 'IN_PROGRESS']);
            self::ghi("UPDATE CongViec SET TrangThai='CANCELLED',PhienBan=PhienBan+1 WHERE MaBanGhi=?", [
                chuoi_js($ma_viec)
            ]);
            self::ghi('UPDATE PhieuYeuCauNhapXuat SET PhienBan=PhienBan+1 WHERE MaBanGhi=?', [
                (string) $yc['id']
            ]);
            self::ghi(
                'INSERT INTO NhatKyHeThong(MaNguoiThucHien,LoaiTaiNguyen,MaTaiNguyen,HanhDong,' .
                    'DuLieuSau,MaYeuCau)' .
                    " VALUES (?,'tasks',?,'RELEASE_RESERVATION',?,?)",
                [
                    $u['id'],
                    chuoi_js($ma_viec),
                    ma_hoa_json(['stock_request_id' => (string) $yc['id']]),
                    ma_yeu_cau()
                ]
            );
            return ['task_id' => chuoi_js($ma_viec), 'status' => 'CANCELLED'];
        });
    }
}
