<?php
// =============================================================================
// LỊCH / ĐỢT KIỂM TRA CHẤT LƯỢNG — giống src/modules/quality/QualityCampaignService.js
//   Ban giám đốc lập đợt (bảng DotKiemKe, LoaiDot = QUALITY_CHECK) cho các phần lô thực tế
//   hoặc theo kế hoạch nguồn (kế hoạch mua / kế hoạch sản xuất), phân công nhân viên QA/QC
//   và Ban kiểm kê; bắt đầu đợt, gắn thêm phần lô khi hàng về, đóng đợt khi đã hoàn tất.
// =============================================================================

class DotKiemTraQcModel extends ModelCoSo
{
    private const VAI_TRO = ['DIRECTOR', 'WAREHOUSE_MANAGER', 'QC_INSPECTOR', 'STOCKTAKER'];

    private static function la_ma_js($v): bool
    {
        return preg_match('/^[1-9]\d*$/', chuoi_js($v)) === 1;
    }

    /** Danh sách mã hợp lệ, không trùng (so theo String như bản Node). */
    private static function danh_sach_ma_hop_le($ds, int $toi_da, bool $bat_buoc_co = true): bool
    {
        if (!is_array($ds) || !array_is_list($ds) || ($bat_buoc_co && !$ds) || count($ds) > $toi_da) {
            return false;
        }
        $chuoi = array_map('chuoi_js', $ds);
        if (count(array_unique($chuoi)) !== count($ds)) {
            return false;
        }
        foreach ($ds as $v) {
            if (!self::la_ma_js($v)) {
                return false;
            }
        }
        return true;
    }

    private static function nguoi_duoc_giao($ma): array
    {
        return array_map(
            fn($r) => (string) $r['user_id'],
            self::tat_ca('SELECT MaNguoiDung FROM PhanCongLichKiemTra WHERE MaLichKiemTra=?', [(string) $ma])
        );
    }

    private static function duoc_xem(array $u, array $r): bool
    {
        return co_vai_tro($u, 'DIRECTOR') ||
            co_vai_tro($u, 'WAREHOUSE_MANAGER') ||
            (array_intersect(['QC_INSPECTOR', 'STOCKTAKER'], $u['roles']) &&
                in_array(chuoi_js($u['id']), $r['assignee_ids'], true));
    }

    /** Thêm các thông tin trình bày: người được giao, nguồn kế hoạch, phần lô, thao tác được phép. */
    private static function trinh_bay(array $u, array $r): array
    {
        $giao = self::nguoi_duoc_giao($r['id']);
        $lo = self::tat_ca('SELECT MaChiTietLo FROM LoLichKiemTra WHERE MaLichKiemTra=?', [
            (string) $r['id']
        ]);
        $che_do = co_gia_tri($r['MaKeHoachMuaQC'])
            ? 'PURCHASE_PLAN'
            : (co_gia_tri($r['MaKeHoachSanXuatQC'])
                ? 'PRODUCTION_PLAN'
                : 'ACTUAL');
        $ma_nguon = dau_tien($r['MaKeHoachMuaQC'], $r['MaKeHoachSanXuatQC']);
        $ke_hoach = co_gia_tri($ma_nguon) ? NguonDotKiemModel::ke_hoach($che_do, $ma_nguon) : null;
        $nguoi_lap =
            in_array(chuoi_js($u['id']), $giao, true) &&
            chuoi_js($r['NguoiLapBienBanDuocChon']) === chuoi_js($u['id']);
        $thao_tac = [];
        if (co_vai_tro($u, 'DIRECTOR') && $r['status'] === 'PLANNED') {
            if (co_gia_tri($ma_nguon)) {
                $thao_tac[] = 'bindLots';
            }
            if ($lo || $che_do === 'PURCHASE_PLAN') {
                $thao_tac[] = 'start';
            }
        } elseif (co_vai_tro($u, 'DIRECTOR') && $r['status'] === 'COMPLETED') {
            $thao_tac = ['close'];
        }
        return array_merge($r, [
            'id' => (string) $r['id'],
            'created_by' => chuoi_js($r['created_by']),
            'assignee_ids' => $giao,
            'assigned_minute_author' => $nguoi_lap,
            'can_create_minute' =>
                $nguoi_lap &&
                in_array($r['status'], ['COMPLETED', 'CLOSED'], true) &&
                $r['BienBanKetLuan'] === null,
            'source_mode' => $che_do,
            'source_plan_id' => co_gia_tri($ma_nguon) ? (string) $ma_nguon : null,
            'source_code' => dau_tien($ke_hoach['code'] ?? null, null),
            'expected_date' => dau_tien($ke_hoach['expected_date'] ?? null, null),
            'lot_ids' => array_map(fn($l) => (string) $l['lot_id'], $lo),
            'planned_date' => phan_ngay($r['planned_date']),
            'actions' => $thao_tac
        ]);
    }

    public static function danh_sach(array $u, array $q = []): array
    {
        kiem_vai_tro($u, self::VAI_TRO);
        chi_cac_truong($q, ['page', 'per_page', 'q', 'status', 'sort']);
        $p = phan_trang($q);
        $dk = ["s.LoaiDot='QUALITY_CHECK'"];
        $ts = [];
        if (!co_vai_tro($u, 'DIRECTOR') && !co_vai_tro($u, 'WAREHOUSE_MANAGER')) {
            $dk[] =
                'EXISTS (SELECT 1' .
                ' FROM PhanCongLichKiemTra a' .
                ' WHERE a.MaLichKiemTra=s.MaBanGhi AND a.MaNguoiDung=?)';
            $ts[] = $u['id'];
        }
        if (co_gia_tri($q['status'] ?? null)) {
            loi(
                !in_array($q['status'], ['PLANNED', 'IN_PROGRESS', 'COMPLETED', 'CLOSED', 'CANCELLED'], true),
                'VALIDATION_ERROR',
                'Trạng thái không hợp lệ.'
            );
            $dk[] = 's.TrangThai=?';
            $ts[] = $q['status'];
        }
        if (co_gia_tri($q['q'] ?? null)) {
            kiem_chu($q['q'], 'q', 150);
            $dk[] = 's.Ma LIKE ?';
            $ts[] = '%' . $q['q'] . '%';
        }
        loi(
            co_gia_tri($q['sort'] ?? null) && $q['sort'] !== 'newest',
            'VALIDATION_ERROR',
            'Cách sắp xếp không hợp lệ.'
        );
        $loc = ' WHERE ' . implode(' AND ', $dk);
        $tong = (int) self::mot('SELECT COUNT(*) AS total FROM DotKiemKe s' . $loc, $ts)['total'];
        $dong = self::tat_ca(
            'SELECT s.* FROM DotKiemKe s' . $loc . ' ORDER BY s.MaBanGhi DESC LIMIT ? OFFSET ?',
            array_merge($ts, [$p['per_page'], $p['offset']])
        );
        return [
            'data' => array_map(fn($r) => self::trinh_bay($u, $r), $dong),
            'meta' => [
                'page' => $p['page'],
                'per_page' => $p['per_page'],
                'total' => $tong,
                'total_pages' => (int) ceil($tong / $p['per_page'])
            ]
        ];
    }

    public static function chi_tiet(array $u, $ma): array
    {
        kiem_vai_tro($u, self::VAI_TRO);
        loi(!self::la_ma_js($ma), 'NOT_FOUND', 'Không tìm thấy lịch QC.', 404);
        $r = self::mot("SELECT * FROM DotKiemKe WHERE MaBanGhi=? AND LoaiDot='QUALITY_CHECK'", [
            chuoi_js($ma)
        ]);
        loi(!$r, 'NOT_FOUND', 'Không tìm thấy lịch QC.', 404);
        $kq = self::trinh_bay($u, $r);
        loi(!self::duoc_xem($u, $kq), 'NOT_FOUND', 'Không tìm thấy lịch QC.', 404);
        $lo = self::tat_ca(
            'SELECT l.MaBanGhi,l.Ma,h.Ma AS lot_header_code,l.SoLuongNhan,l.TrangThaiKiemTra,' .
                'fr.Ma AS finished_report_code,i.Ten AS item_name,i.Loai' .
                ' FROM LoLichKiemTra q' .
                ' JOIN ChiTietLo l ON l.MaBanGhi=q.MaChiTietLo' .
                ' JOIN MatHang i ON i.MaBanGhi=l.MaMatHang' .
                ' LEFT JOIN LoHang h ON h.MaBanGhi=l.MaLoHang' .
                ' LEFT JOIN ChiTietLoBaoCaoSanXuat fo ON fo.MaChiTietLo=l.MaBanGhi' .
                ' LEFT JOIN BanBaoCaoSanXuat fr ON fr.MaBanGhi=fo.MaBaoCaoThanhPham' .
                " AND fr.LoaiBaoCao='THANH_PHAM'" .
                ' WHERE q.MaLichKiemTra=?' .
                ' ORDER BY l.MaBanGhi',
            [chuoi_js($ma)]
        );
        $dem = self::tat_ca(
            'SELECT MaChiTietLo,SoLuongDem,NguoiDem,ThoiDiemDem' .
                ' FROM LoLichKiemTra' .
                ' WHERE MaLichKiemTra=?',
            [chuoi_js($ma)]
        );
        $kq['lots'] = array_map(function ($l) use ($dem) {
            $d = null;
            foreach ($dem as $x) {
                if (chuoi_js($x['lot_id']) === chuoi_js($l['id'])) {
                    $d = $x;
                    break;
                }
            }
            return array_merge($l, [
                'id' => (string) $l['id'],
                'counted_quantity' => $d['SoLuongDem'] ?? null,
                'counted_by' => co_gia_tri($d['NguoiDem'] ?? null) ? (string) $d['NguoiDem'] : null,
                'counted_at' => dau_tien($d['ThoiDiemDem'] ?? null, null)
            ]);
        }, $lo);
        // Đợt chọn phần lô thực tế: ngày nhận dự kiến là ngày muộn nhất của các lô.
        if ($kq['source_plan_id'] === null && $kq['lot_ids']) {
            $ngay = self::tat_ca(
                'SELECT COALESCE(sr.NgayYeuCau,' .
                    "CASE WHEN fr.KieuThanhPham='PART' THEN fr.NgayHoanThanh ELSE NULL END,bp.NgayDuKien," .
                    'po.NgayGiaoDuKien,DATE_FORMAT(DATE_ADD(l.NgayTao,INTERVAL 7 HOUR),' .
                    "'%Y-%m-%d')) AS expected_date" .
                    ' FROM LoLichKiemTra q' .
                    ' JOIN ChiTietLo l ON l.MaBanGhi=q.MaChiTietLo' .
                    ' LEFT JOIN PhieuYeuCauNhapXuat sr ON sr.MaBanGhi=l.MaYeuCauNhapThanhPham' .
                    ' LEFT JOIN ChiTietLoBaoCaoSanXuat fo ON fo.MaChiTietLo=l.MaBanGhi' .
                    ' LEFT JOIN BanBaoCaoSanXuat fr ON fr.MaBanGhi=fo.MaBaoCaoThanhPham' .
                    " AND fr.LoaiBaoCao='THANH_PHAM'" .
                    ' LEFT JOIN ChiTietDonMuaHang pl ON pl.MaBanGhi=l.MaChiTietDonMuaHang' .
                    ' LEFT JOIN DonMuaHang po ON po.MaBanGhi=pl.MaDonMuaHang' .
                    ' LEFT JOIN KeHoachMuaBan bp ON bp.MaBanGhi=po.MaKeHoachKinhDoanh' .
                    ' WHERE q.MaLichKiemTra=?',
                [chuoi_js($ma)]
            );
            $ds = array_map(fn($d) => NguonDotKiemModel::ngay($d['expected_date']), $ngay);
            sort($ds, SORT_STRING);
            $kq['expected_date'] = $ds ? end($ds) : null;
        }
        if ($kq['source_plan_id'] !== null && co_vai_tro($u, 'DIRECTOR')) {
            $kq['eligible_lots'] = array_values(
                array_filter(
                    NguonDotKiemModel::lo_cho_kiem(),
                    fn($l) => NguonDotKiemModel::thuoc_nguon($l, $kq['source_mode'], $kq['source_plan_id'])
                )
            );
        }
        return $kq;
    }

    /** Lô chờ QC và kế hoạch nguồn để Ban giám đốc chọn khi lập lịch. */
    public static function nguon(array $u): array
    {
        kiem_vai_tro($u, ['DIRECTOR']);
        $mua = self::tat_ca(
            'SELECT MaBanGhi' .
                ' FROM KeHoachMuaBan' .
                " WHERE Kieu='PURCHASE' AND TrangThai IN ('APPROVED','IN_PROGRESS','COMPLETED')" .
                ' ORDER BY MaBanGhi DESC' .
                ' LIMIT 100'
        );
        $sx = self::tat_ca(
            'SELECT MaBanGhi' .
                ' FROM KeHoachSanXuat' .
                " WHERE TrangThai IN ('APPROVED','IN_PROGRESS','COMPLETED')" .
                ' ORDER BY MaBanGhi DESC' .
                ' LIMIT 100'
        );
        return [
            'lots' => NguonDotKiemModel::lo_cho_kiem(),
            'plans' => array_merge(
                array_map(fn($p) => NguonDotKiemModel::ke_hoach('PURCHASE_PLAN', $p['id']), $mua),
                array_map(fn($p) => NguonDotKiemModel::ke_hoach('PRODUCTION_PLAN', $p['id']), $sx)
            )
        ];
    }

    /**
     * Lập lịch QC. $trong_giao_dich = true khi được gọi từ UC-13 (lập công việc kiểm tra) đang mở giao dịch.
     * Trả về chi tiết lịch vừa lập.
     */
    public static function tao(array $u, $b, bool $trong_giao_dich = false): array
    {
        kiem_vai_tro($u, ['DIRECTOR']);
        chi_cac_truong($b, [
            'campaign_type',
            'quality_kind',
            'planned_date',
            'start_at',
            'end_at',
            'location',
            'assignee_ids',
            'lot_ids',
            'note',
            'source_mode',
            'source_plan_id'
        ]);
        $che_do = dau_tien($b['source_mode'] ?? null, 'ACTUAL');
        loi(
            !in_array($che_do, ['ACTUAL', 'PURCHASE_PLAN', 'PRODUCTION_PLAN'], true),
            'VALIDATION_ERROR',
            'Hình thức chọn lô không hợp lệ.'
        );
        loi(
            $che_do === 'ACTUAL' && co_gia_tri($b['source_plan_id'] ?? null),
            'VALIDATION_ERROR',
            'Lô thực tế không chọn thêm nguồn dự kiến.'
        );
        loi(
            ($b['campaign_type'] ?? null) !== 'QUALITY_CHECK' ||
                !in_array($b['quality_kind'] ?? null, ['MATERIAL', 'FINISHED_PRODUCT'], true),
            'VALIDATION_ERROR',
            'Loại lịch QC không hợp lệ.'
        );
        kiem_ngay($b['planned_date'] ?? null, 'planned_date', true);
        kiem_chu($b['location'] ?? null, 'location', 500);
        if (array_key_exists('note', $b)) {
            kiem_chu($b['note'], 'note', 5000, false);
        }
        [$bat_dau, $ket_thuc] = LichKiemTraModel::khoang($b['start_at'] ?? null, $b['end_at'] ?? null);
        loi(
            !self::danh_sach_ma_hop_le($b['assignee_ids'] ?? null, 50),
            'VALIDATION_ERROR',
            'Nhân viên QC không hợp lệ.'
        );
        loi(
            !self::danh_sach_ma_hop_le($b['lot_ids'] ?? null, 100, $che_do === 'ACTUAL'),
            'VALIDATION_ERROR',
            'Chọn phần lô thực tế hoặc lập lịch dự kiến theo kế hoạch.'
        );
        $viec = function () use ($u, $b, $che_do, $bat_dau, $ket_thuc) {
            $giao = $b['assignee_ids'];
            $hop_le = self::tat_ca(
                'SELECT DISTINCT ur.MaNguoiDung' .
                    ' FROM NguoiDungVaiTro ur' .
                    ' JOIN VaiTro r ON r.MaBanGhi=ur.MaVaiTro' .
                    ' JOIN NguoiDung u ON u.MaBanGhi=ur.MaNguoiDung' .
                    " WHERE r.Ma IN ('QC_INSPECTOR','STOCKTAKER') AND u.TrangThai='ACTIVE'" .
                    ' AND ur.MaNguoiDung IN (' .
                    self::dau_hoi($giao) .
                    ')',
                $giao
            );
            loi(count($hop_le) !== count($giao), 'VALIDATION_ERROR', 'Người được giao không có vai trò QC.');
            $ke_hoach =
                $che_do !== 'ACTUAL'
                    ? NguonDotKiemModel::ke_hoach($che_do, $b['source_plan_id'] ?? null, true)
                    : null;
            loi(
                $ke_hoach && $ke_hoach['quality_kind'] !== $b['quality_kind'],
                'VALIDATION_ERROR',
                'Loại hàng không khớp kế hoạch nguồn.'
            );
            // UC-13 ngoại lệ 4.5: mỗi kế hoạch nguồn chỉ có một đợt kiểm tra "dự kiến" (chưa gắn phần lô) còn hiệu lực.
            if ($ke_hoach && !$b['lot_ids']) {
                $mo = self::mot(
                    'SELECT s.Ma' .
                        ' FROM DotKiemKe s' .
                        ' WHERE s.MaKeHoachMuaQC<=>? AND s.MaKeHoachSanXuatQC<=>?' .
                        " AND s.TrangThai IN ('PLANNED','IN_PROGRESS') AND NOT EXISTS(SELECT 1" .
                        ' FROM LoLichKiemTra q' .
                        ' WHERE q.MaLichKiemTra=s.MaBanGhi)' .
                        ' LIMIT 1',
                    [
                        $che_do === 'PURCHASE_PLAN' ? $ke_hoach['id'] : null,
                        $che_do === 'PRODUCTION_PLAN' ? $ke_hoach['id'] : null
                    ]
                );
                loi(
                    (bool) $mo,
                    'DUPLICATE',
                    'Nguồn này đã có đợt kiểm tra dự kiến ' .
                        ($mo['code'] ?? '') .
                        ' còn hiệu lực. Mở đợt đó để gắn phần lô khi hàng về.',
                    409
                );
            }
            $lo = $b['lot_ids'] ? NguonDotKiemModel::lo_cho_kiem($b['lot_ids']) : [];
            loi(
                count($lo) !== count($b['lot_ids']) ||
                    array_filter(
                        $lo,
                        fn($l) => $l['qc_status'] !== 'PENDING' || $l['kind'] !== $b['quality_kind']
                    ),
                'VALIDATION_ERROR',
                'Lô không chờ QC hoặc sai loại.'
            );
            loi(
                $ke_hoach &&
                    array_filter(
                        $lo,
                        fn($l) => !NguonDotKiemModel::thuoc_nguon($l, $che_do, $ke_hoach['id'])
                    ),
                'VALIDATION_ERROR',
                'Phần lô thực tế không thuộc kế hoạch nguồn.'
            );
            LichKiemTraModel::kiem_ngay_bat_dau(
                $b['start_at'],
                $ke_hoach ? [$ke_hoach['expected_date']] : array_column($lo, 'expected_date')
            );
            foreach ($lo as $l) {
                if (co_gia_tri($l['production_plan_id'])) {
                    $bao_cao = self::tat_ca(
                        'SELECT r.MaBanGhi' .
                            ' FROM BanBaoCaoSanXuat r' .
                            ' JOIN ChiTietLoBaoCaoSanXuat o ON o.MaBaoCaoThanhPham=r.MaBanGhi' .
                            ' JOIN ChiTietLo l ON l.MaBanGhi=o.MaChiTietLo' .
                            " WHERE l.MaBanGhi=? AND r.LoaiBaoCao='THANH_PHAM' AND r.TrangThai='SUBMITTED'" .
                            ' UNION ALL' .
                            ' SELECT t.MaBanGhi' .
                            ' FROM ChiTietLoTraVe t' .
                            ' JOIN LoHang h ON h.MaBanGhi=t.MaLoHang' .
                            ' JOIN ChiTietPhieuKho dl ON dl.MaBanGhi=t.MaChiTietPhieuXuat' .
                            ' JOIN PhieuKho d ON d.MaBanGhi=dl.MaPhieuKho' .
                            " WHERE t.MaChiTietLoNhan=? AND h.HuongTra='KHACH_HANG' AND h.TrangThaiTra='POSTED'" .
                            " AND d.Kieu='OUT' AND d.TrangThai='POSTED'",
                        [$l['id'], $l['id']]
                    );
                    $tung_phan = self::tat_ca(
                        'SELECT l.MaBanGhi' .
                            ' FROM ChiTietLo l' .
                            ' JOIN PhieuYeuCauNhapXuat r ON r.MaBanGhi=l.MaYeuCauNhapThanhPham' .
                            ' JOIN KeHoachSanXuat p ON p.MaBanGhi=l.MaKeHoachSanXuat' .
                            " WHERE l.MaBanGhi=? AND r.LoaiNguonSanXuat='MANUAL'" .
                            " AND r.PhuongThuc='PRODUCTION_RECEIPT' AND r.TrangThai<>'CANCELLED'" .
                            " AND p.TrangThai IN ('APPROVED','IN_PROGRESS','COMPLETED')",
                        [$l['id']]
                    );
                    loi(
                        !$bao_cao && !$tung_phan,
                        'INVALID_STATE',
                        'Lô thành phẩm chưa có báo cáo đã gửi hoặc đợt nhập hợp lệ.',
                        409
                    );
                }
                loi(
                    (bool) self::tat_ca(
                        'SELECT q.MaLichKiemTra' .
                            ' FROM LoLichKiemTra q' .
                            ' JOIN DotKiemKe s ON s.MaBanGhi=q.MaLichKiemTra' .
                            " WHERE q.MaChiTietLo=? AND s.TrangThai IN ('PLANNED','IN_PROGRESS')",
                        [$l['id']]
                    ),
                    'DUPLICATE',
                    'Lô đã có lịch QC đang hoạt động.',
                    409
                );
            }
            $ma_dot = MaChungTuModel::ma_theo_bo_dem(
                'DotKiemKe',
                $b['quality_kind'] === 'MATERIAL' ? 'DOT-KIEM-NVL' : 'DOT-KIEM-TP',
                dau_tien($b['location'], 'KHO')
            );
            $ma = self::ghi(
                'INSERT INTO DotKiemKe (Ma,MaNguoiTao,NgayDuKien,BatDauLuc,KetThucLuc,LoaiMatHang,' .
                    'TrangThai,GhiChu,PhienBan,LoaiDot,LoaiKiemTra,DiaDiem)' .
                    " VALUES (?,?,?,?,?,?,'PLANNED',?,1,'QUALITY_CHECK',?,?)",
                [
                    $ma_dot,
                    $u['id'],
                    $b['planned_date'],
                    NguonYeuCauKhoModel::cot_ngay_gio($bat_dau),
                    NguonYeuCauKhoModel::cot_ngay_gio($ket_thuc),
                    $b['quality_kind'],
                    dau_tien($b['note'] ?? null, null),
                    $b['quality_kind'],
                    cat_trang($b['location'])
                ]
            );
            if ($ke_hoach) {
                self::ghi('UPDATE DotKiemKe SET MaKeHoachMuaQC=?,MaKeHoachSanXuatQC=? WHERE MaBanGhi=?', [
                    $che_do === 'PURCHASE_PLAN' ? $ke_hoach['id'] : null,
                    $che_do === 'PRODUCTION_PLAN' ? $ke_hoach['id'] : null,
                    $ma
                ]);
            }
            foreach ($b['lot_ids'] as $ma_lo) {
                self::ghi('INSERT INTO LoLichKiemTra (MaLichKiemTra,MaChiTietLo) VALUES (?,?)', [
                    $ma,
                    $ma_lo
                ]);
            }
            foreach ($giao as $ma_nguoi) {
                self::ghi('INSERT INTO PhanCongLichKiemTra (MaLichKiemTra,MaNguoiDung) VALUES (?,?)', [
                    $ma,
                    $ma_nguoi
                ]);
            }
            self::ghi(
                'INSERT INTO NhatKyHeThong (MaNguoiThucHien,LoaiTaiNguyen,MaTaiNguyen,HanhDong,' .
                    'DuLieuSau,MaYeuCau)' .
                    " VALUES (?,'stocktakes',?,'CREATE',?,?)",
                [
                    $u['id'],
                    $ma,
                    ma_hoa_json(['code' => $ma_dot, 'campaign_type' => 'QUALITY_CHECK']),
                    ma_yeu_cau()
                ]
            );
            return $ma;
        };
        $ma = $trong_giao_dich ? $viec() : self::giao_dich($viec);
        return self::chi_tiet($u, $ma);
    }

    /** Bắt đầu (PLANNED → IN_PROGRESS) hoặc đóng (COMPLETED → CLOSED) lịch QC. */
    public static function thao_tac_dot(array $u, $ma, $b, string $viec): array
    {
        kiem_vai_tro($u, ['DIRECTOR']);
        chi_cac_truong($b, $viec === 'start' ? ['version', 'simulate_early_start'] : ['version']);
        loi(
            array_key_exists('simulate_early_start', $b) && !is_bool($b['simulate_early_start']),
            'VALIDATION_ERROR',
            'Lựa chọn giả lập phải là true hoặc false.'
        );
        loi(!is_int($b['version'] ?? null), 'VALIDATION_ERROR', 'Thiếu phiên bản lịch QC.');
        self::giao_dich(function () use ($u, $ma, $b, $viec) {
            $r = self::mot(
                "SELECT * FROM DotKiemKe WHERE MaBanGhi=? AND LoaiDot='QUALITY_CHECK' FOR UPDATE",
                [chuoi_js($ma)]
            );
            loi(!$r, 'NOT_FOUND', 'Không tìm thấy lịch QC.', 404);
            kiem_phien_ban($r, $b['version']);
            kiem_trang_thai($r, [$viec === 'start' ? 'PLANNED' : 'COMPLETED']);
            if ($viec === 'start') {
                $lo = self::tat_ca('SELECT MaChiTietLo FROM LoLichKiemTra WHERE MaLichKiemTra=?', [
                    chuoi_js($ma)
                ]);
                // Theo kế hoạch mua mà hàng chưa thành lô: thực kiểm trực tiếp trên dòng đơn mua.
                if (!$lo && co_gia_tri($r['MaKeHoachMuaQC'])) {
                    loi(
                        !self::tat_ca('SELECT MaBanGhi FROM DonMuaHang WHERE MaKeHoachKinhDoanh=?', [
                            (string) $r['MaKeHoachMuaQC']
                        ]),
                        'SOURCE_REQUIRED',
                        'Kế hoạch mua chưa có đơn mua để thực kiểm.',
                        409
                    );
                    self::ghi('UPDATE DotKiemKe SET KiemTheoKeHoach=1 WHERE MaBanGhi=?', [chuoi_js($ma)]);
                }
                loi(
                    !$lo && !co_gia_tri($r['MaKeHoachMuaQC']),
                    'ACTUAL_LOT_REQUIRED',
                    'Hàng chưa được ghi nhận. Chọn phần lô thực tế trước khi bắt đầu QC.',
                    409
                );
                $che_do = co_gia_tri($r['MaKeHoachMuaQC']) ? 'PURCHASE_PLAN' : 'PRODUCTION_PLAN';
                $ma_nguon = dau_tien($r['MaKeHoachMuaQC'], $r['MaKeHoachSanXuatQC']);
                if (co_gia_tri($ma_nguon)) {
                    $ke_hoach = NguonDotKiemModel::ke_hoach($che_do, $ma_nguon, true);
                    LichKiemTraModel::kiem_ngay_bat_dau($r['start_at'], [$ke_hoach['expected_date']]);
                    loi(
                        ($b['simulate_early_start'] ?? null) !== true &&
                            hom_nay() < $ke_hoach['expected_date'],
                        'SOURCE_NOT_READY',
                        'Chưa đến ngày nhận hàng dự kiến của kế hoạch. Có thể chọn giả lập thử nghiệm để bắt đầu sớm.',
                        409
                    );
                }
            }
            $trang_thai = $viec === 'start' ? 'IN_PROGRESS' : 'CLOSED';
            self::ghi('UPDATE DotKiemKe SET TrangThai=?,PhienBan=PhienBan+1 WHERE MaBanGhi=?', [
                $trang_thai,
                chuoi_js($ma)
            ]);
            if ($viec === 'start') {
                self::ghi(
                    'UPDATE CongViec' .
                        " SET TrangThai='IN_PROGRESS',PhienBan=PhienBan+1" .
                        " WHERE MaDotKiemKe=? AND LoaiCongViec='LOT_INSPECTION' AND TrangThai='PLANNED'",
                    [chuoi_js($ma)]
                );
            }
            $sau = ['status' => $trang_thai];
            if ($viec === 'start') {
                $sau['simulate_early_start'] = ($b['simulate_early_start'] ?? null) === true;
            }
            self::ghi(
                'INSERT INTO NhatKyHeThong (MaNguoiThucHien,LoaiTaiNguyen,MaTaiNguyen,HanhDong,' .
                    'DuLieuTruoc,DuLieuSau,MaYeuCau)' .
                    " VALUES (?,'stocktakes',?,?,?,?,?)",
                [
                    $u['id'],
                    chuoi_js($ma),
                    strtoupper($viec),
                    ma_hoa_json(['status' => $r['status']]),
                    ma_hoa_json($sau),
                    ma_yeu_cau()
                ]
            );
        });
        return self::chi_tiet($u, $ma);
    }

    /** Gắn phần lô thực tế (hàng đã về) vào lịch lập theo kế hoạch nguồn, trước khi bắt đầu. */
    public static function gan_lo(array $u, $ma, $b): array
    {
        kiem_vai_tro($u, ['DIRECTOR']);
        chi_cac_truong($b, ['version', 'lot_ids']);
        loi(
            !self::danh_sach_ma_hop_le($b['lot_ids'] ?? null, 100),
            'VALIDATION_ERROR',
            'Chọn từng phần lô thực tế hợp lệ.'
        );
        self::giao_dich(function () use ($u, $ma, $b) {
            $r = self::mot(
                "SELECT * FROM DotKiemKe WHERE MaBanGhi=? AND LoaiDot='QUALITY_CHECK' FOR UPDATE",
                [chuoi_js($ma)]
            );
            loi(!$r, 'NOT_FOUND', 'Không tìm thấy lịch QC.', 404);
            kiem_phien_ban($r, $b['version'] ?? null);
            kiem_trang_thai($r, ['PLANNED']);
            $che_do = co_gia_tri($r['MaKeHoachMuaQC']) ? 'PURCHASE_PLAN' : 'PRODUCTION_PLAN';
            $ma_nguon = dau_tien($r['MaKeHoachMuaQC'], $r['MaKeHoachSanXuatQC']);
            loi(!co_gia_tri($ma_nguon), 'INVALID_STATE', 'Lịch này không dùng nguồn kế hoạch.', 409);
            NguonDotKiemModel::ke_hoach($che_do, $ma_nguon, true);
            $lo = NguonDotKiemModel::lo_cho_kiem($b['lot_ids']);
            loi(
                count($lo) !== count($b['lot_ids']) ||
                    array_filter(
                        $lo,
                        fn($l) => $l['kind'] !== $r['quality_kind'] ||
                            !NguonDotKiemModel::thuoc_nguon($l, $che_do, $ma_nguon)
                    ),
                'VALIDATION_ERROR',
                'Phần lô đã được phân công, đã kiểm tra hoặc không thuộc kế hoạch nguồn.'
            );
            foreach ($lo as $l) {
                if (!co_gia_tri($l['production_plan_id'])) {
                    continue;
                }
                $san_sang = self::tat_ca(
                    'SELECT r.MaBanGhi' .
                        ' FROM PhieuYeuCauNhapXuat r' .
                        " WHERE r.MaBanGhi=? AND r.PhuongThuc='PRODUCTION_RECEIPT'" .
                        " AND r.LoaiNguonSanXuat='MANUAL' AND r.TrangThai<>'CANCELLED'" .
                        ' UNION ALL' .
                        ' SELECT r.MaBanGhi' .
                        ' FROM BanBaoCaoSanXuat r' .
                        ' JOIN ChiTietLoBaoCaoSanXuat o ON o.MaBaoCaoThanhPham=r.MaBanGhi' .
                        " WHERE o.MaChiTietLo=? AND r.LoaiBaoCao='THANH_PHAM' AND r.TrangThai='SUBMITTED'",
                    [dau_tien($l['production_receipt_request_id'], null), $l['id']]
                );
                loi(
                    !$san_sang,
                    'INVALID_STATE',
                    'Đợt thành phẩm chưa có yêu cầu nhập hợp lệ hoặc báo cáo đã gửi.',
                    409
                );
            }
            foreach ($lo as $l) {
                self::ghi('INSERT INTO LoLichKiemTra(MaLichKiemTra,MaChiTietLo) VALUES (?,?)', [
                    chuoi_js($ma),
                    $l['id']
                ]);
            }
            self::ghi('UPDATE DotKiemKe SET PhienBan=PhienBan+1 WHERE MaBanGhi=?', [chuoi_js($ma)]);
            self::ghi(
                'INSERT INTO NhatKyHeThong(MaNguoiThucHien,LoaiTaiNguyen,MaTaiNguyen,HanhDong,' .
                    'DuLieuSau,MaYeuCau)' .
                    " VALUES (?,'stocktakes',?,'BIND_LOTS',?,?)",
                [$u['id'], chuoi_js($ma), ma_hoa_json(['lot_ids' => $b['lot_ids']]), ma_yeu_cau()]
            );
        });
        return self::chi_tiet($u, $ma);
    }
}
