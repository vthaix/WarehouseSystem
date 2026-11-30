<?php

class LapDotKiemKeModel extends ModelCoSo
{
    private const DIA_DIEM_MAC_DINH = 'Khu kiểm tra lô hàng';

    private static array $khoa_lich = [];

    private static function sai(bool $dieu_kien, string $thong_bao): void
    {
        loi($dieu_kien, 'VALIDATION_ERROR', $thong_bao);
    }

    private static function trung(array $ds): bool
    {
        return count(array_unique(array_map('chuoi_js', $ds))) !== count($ds);
    }

    private static function muon_hon($a, $b)
    {
        return strcmp((string) $a, (string) $b) >= 0 ? $a : $b;
    }

    public static function nguon(array $u): array
    {
        kiem_vai_tro($u, ['DIRECTOR']);
        return self::nap_nguon();
    }

    private static function nap_nguon(): array
    {
        $lo_cho = NguonDotKiemModel::lo_cho_kiem(null, 1000);
        return [
            'finished_lots' => self::nhom_thanh_pham($lo_cho),
            'material_lots' => self::nhom_nguyen_lieu($lo_cho)
        ];
    }

    private static function nhom_thanh_pham(array $lo_cho): array
    {
        $nhom = [];
        $lay_nhom = function ($ma_dau, $ma) use (&$nhom) {
            $khoa = chuoi_js($ma_dau);
            if (!isset($nhom[$khoa])) {
                $nhom[$khoa] = ['id' => $khoa, 'code' => $ma, 'parts' => []];
            }
            return $khoa;
        };
        foreach ($lo_cho as $l) {
            if ($l['kind'] === 'FINISHED_PRODUCT') {
                $lay_nhom($l['lot_header_id'], dau_tien($l['lot_header_code'], $l['code']));
            }
        }
        foreach (self::bao_cao_da_gui() as $bc) {
            $dang_cho = null;
            foreach ($lo_cho as $l) {
                if ($l['id'] === chuoi_js($bc['lot_id'])) {
                    $dang_cho = $l;
                    break;
                }
            }
            $lo = $dang_cho ?: self::lo_cua_bao_cao($bc);
            $khoa = $lay_nhom($lo['lot_header_id'], $bc['lot_header_code']);
            self::them_vao_phan($nhom[$khoa], $bc, $lo, (bool) $dang_cho);
        }
        return array_values($nhom);
    }

    private static function bao_cao_da_gui(): array
    {
        return self::tat_ca(
            'SELECT r.MaBanGhi,r.Ma,r.NgayHoanThanh,o.MaChiTietLo,l.MaLoHang,l.Ma AS lot_code,' .
                'l.SoLuongNhan,l.TrangThaiKiemTra,i.Ten AS item_name,h.Ma AS lot_header_code' .
                ' FROM BanBaoCaoSanXuat r' .
                ' JOIN ChiTietLoBaoCaoSanXuat o ON o.MaBaoCaoThanhPham=r.MaBanGhi' .
                ' JOIN ChiTietLo l ON l.MaBanGhi=o.MaChiTietLo' .
                ' JOIN MatHang i ON i.MaBanGhi=l.MaMatHang' .
                ' JOIN LoHang h ON h.MaBanGhi=l.MaLoHang' .
                " WHERE r.LoaiBaoCao='THANH_PHAM' AND r.TrangThai='SUBMITTED'" .
                ' ORDER BY r.MaBanGhi DESC' .
                ' LIMIT 1000'
        );
    }

    private static function lo_cua_bao_cao(array $bc): array
    {
        return [
            'id' => chuoi_js($bc['lot_id']),
            'lot_header_id' => $bc['lot_header_id'],
            'code' => $bc['lot_code'],
            'item_name' => $bc['item_name'],
            'received_quantity' => $bc['received_quantity'],
            'expected_date' => NguonDotKiemModel::ngay(phan_ngay($bc['completed_date']))
        ];
    }

    private static function them_vao_phan(array &$nhom, array $bc, array $lo, bool $dang_cho): void
    {
        $vi_tri = null;
        foreach ($nhom['parts'] as $i => $p) {
            if ($p['id'] === chuoi_js($bc['id'])) {
                $vi_tri = $i;
                break;
            }
        }
        if ($vi_tri === null) {
            $nhom['parts'][] = [
                'id' => chuoi_js($bc['id']),
                'code' => $bc['code'],
                'available' => true,
                'expected_date' => $lo['expected_date'],
                'lot_ids' => [],
                'lines' => []
            ];
            $vi_tri = count($nhom['parts']) - 1;
        }
        $p = &$nhom['parts'][$vi_tri];
        if (!$dang_cho) {
            $p['available'] = false;
        }
        $p['expected_date'] = self::muon_hon($p['expected_date'], $lo['expected_date']);
        $p['lot_ids'][] = $lo['id'];
        $p['lines'][] = [
            'lot_id' => $lo['id'],
            'code' => $lo['code'],
            'item_name' => $lo['item_name'],
            'quantity' => $lo['received_quantity']
        ];
    }

    private static function nhom_nguyen_lieu(array $lo_cho): array
    {
        $nvl = array_values(array_filter($lo_cho, fn($l) => $l['kind'] === 'MATERIAL'));
        return array_merge(self::nhom_mua_truc_tiep($nvl), self::nhom_ke_hoach_mua($nvl));
    }

    private static function nhom_mua_truc_tiep(array $nvl): array
    {
        $nhom = [];
        foreach ($nvl as $l) {
            if (co_gia_tri($l['purchase_plan_id']) || !co_gia_tri($l['purchase_order_ref'])) {
                continue;
            }
            $khoa = 'PO:' . $l['purchase_order_ref'];
            if (!isset($nhom[$khoa])) {
                $nhom[$khoa] = [
                    'id' => $khoa,
                    'code' => 'đơn mua lập trực tiếp · ' . $l['purchase_order_code'],
                    'purchase_plan_id' => null,
                    'expected_date' => $l['expected_date'],
                    'lot_ids' => [],
                    'lines' => [],
                    'eligible_lots' => []
                ];
            }
            $nhom[$khoa]['lot_ids'][] = $l['id'];
            $nhom[$khoa]['lines'][] = [
                'lot_id' => $l['id'],
                'item_name' => $l['item_name'],
                'quantity' => $l['received_quantity'],
                'code' => $l['code']
            ];
            $nhom[$khoa]['eligible_lots'][] = self::lua_chon_lo($l);
        }
        return array_values($nhom);
    }

    private static function nhom_ke_hoach_mua(array $nvl): array
    {
        $ke_hoach = self::tat_ca(
            'SELECT MaBanGhi,Ma,NgayDuKien' .
                ' FROM KeHoachMuaBan' .
                " WHERE Kieu='PURCHASE' AND TrangThai IN ('APPROVED','IN_PROGRESS')" .
                ' ORDER BY MaBanGhi DESC' .
                ' LIMIT 100'
        );
        return array_map(
            fn($k) => [
                'id' => 'PLAN:' . $k['id'],
                'code' => 'nguyên vật liệu dự kiến · ' . $k['code'],
                'purchase_plan_id' => (string) $k['id'],
                'expected_date' => phan_ngay($k['planned_date']),
                'lot_ids' => [],
                'lines' => [],
                'eligible_lots' => array_values(
                    array_map(
                        fn($l) => self::lua_chon_lo($l),
                        array_filter($nvl, fn($l) => chuoi_js($l['purchase_plan_id']) === chuoi_js($k['id']))
                    )
                )
            ],
            $ke_hoach
        );
    }

    private static function lua_chon_lo(array $l): array
    {
        return ['id' => $l['id'], 'name' => $l['name'], 'expected_date' => $l['expected_date']];
    }

    public static function giao_dich_lich(callable $viec)
    {
        try {
            return self::giao_dich($viec);
        } finally {
            foreach (self::$khoa_lich as $khoa) {
                try {
                    self::tat_ca('SELECT RELEASE_LOCK(?) AS ok', [$khoa]);
                } catch (Throwable $loi) {
                }
            }
            self::$khoa_lich = [];
        }
    }

    public static function kiem_tra_chung(array $b, $bo_qua = null, bool $giu_gio_bat_dau = false): array
    {
        kiem_chu($b['title'] ?? null, 'title', 200);
        kiem_chu(dau_tien($b['description'] ?? null, ''), 'description', 5000, false);
        loi(
            !in_array($b['priority'] ?? null, ['LOW', 'NORMAL', 'HIGH'], true),
            'VALIDATION_ERROR',
            'Ưu tiên không hợp lệ.'
        );
        [$bat_dau, $ket_thuc] = LichKiemTraModel::khoang($b['start_at'] ?? null, $b['end_at'] ?? null);
        if (!$giu_gio_bat_dau) {
            self::sai(
                LichKiemTraModel::ngay_vn($bat_dau) < hom_nay(),
                'Ngày phân công không được trong quá khứ.'
            );
        }
        self::sai(
            $giu_gio_bat_dau && $ket_thuc <= bay_gio_ms(),
            'Giờ kết thúc mới phải sau thời điểm hiện tại.'
        );
        $giao = $b['assignee_ids'] ?? null;
        $khac_nhau = is_array($giao)
            ? count(
                    array_unique(array_map(fn($v) => (is_string($v) ? 's:' : 'n:') . chuoi_js($v), $giao))
                ) === count($giao)
            : false;
        self::sai(
            !is_array($giao) ||
                !array_is_list($giao) ||
                !$giao ||
                count($giao) > 50 ||
                !$khac_nhau ||
                array_filter($giao, fn($v) => !preg_match('/^[1-9]\d*$/', chuoi_js($v))),
            'Danh sách phân công không hợp lệ.'
        );
        $ma = array_map('chuoi_js', $giao);
        usort($ma, fn($x, $y) => strlen($x) !== strlen($y) ? strlen($x) <=> strlen($y) : strcmp($x, $y));
        $csdl = self::mot('SELECT DATABASE() AS schedule_database')['schedule_database'];
        foreach ($ma as $id) {
            $khoa = 'task:' . substr(hash('sha256', $csdl . ':' . $id), 0, 56);
            if (in_array($khoa, self::$khoa_lich, true)) {
                continue;
            }
            $duoc = self::mot('SELECT GET_LOCK(?,10) AS acquired', [$khoa]);
            loi(
                (int) $duoc['acquired'] !== 1,
                'SCHEDULE_CONFLICT',
                'Lịch đang được cập nhật. Vui lòng thử lại.',
                409
            );
            self::$khoa_lich[] = $khoa;
        }
        $nguoi = self::tat_ca(
            'SELECT MaBanGhi' .
                ' FROM NguoiDung' .
                " WHERE TrangThai='ACTIVE' AND EXISTS(SELECT 1" .
                ' FROM NguoiDungVaiTro ur' .
                ' JOIN VaiTro r ON r.MaBanGhi=ur.MaVaiTro' .
                " WHERE ur.MaNguoiDung=NguoiDung.MaBanGhi AND r.Ma IN ('STOCKTAKER','QC_INSPECTOR'))" .
                ' AND MaBanGhi IN (' .
                self::dau_hoi($ma) .
                ') ORDER BY MaBanGhi',
            $ma
        );
        self::sai(
            count($nguoi) !== count($ma),
            'Chỉ được phân công nhân viên đang hoạt động thuộc Ban kiểm kê hoặc QA/QC.'
        );
        $trung_lich = self::tat_ca(
            'SELECT t.MaBanGhi' .
                ' FROM CongViec t' .
                ' JOIN PhanCongCongViec a ON a.MaCongViec=t.MaBanGhi' .
                ' WHERE a.MaNguoiDung IN (' .
                self::dau_hoi($ma) .
                ") AND t.TrangThai IN ('PLANNED','IN_PROGRESS') AND t.BatDauLuc<? AND t.KetThucLuc>?" .
                ($bo_qua !== null ? ' AND t.MaBanGhi<>?' : '') .
                ' FOR UPDATE',
            array_merge(
                $ma,
                [NguonYeuCauKhoModel::cot_ngay_gio($ket_thuc), NguonYeuCauKhoModel::cot_ngay_gio($bat_dau)],
                $bo_qua !== null ? [chuoi_js($bo_qua)] : []
            )
        );
        loi((bool) $trung_lich, 'SCHEDULE_CONFLICT', 'Lịch công việc bị trùng.', 409);
        return ['start' => $bat_dau, 'end' => $ket_thuc, 'ids' => $ma];
    }

    public static function tao(array $u, $b): array
    {
        kiem_vai_tro($u, ['DIRECTOR']);
        chi_cac_truong($b, [
            'title',
            'description',
            'priority',
            'start_at',
            'end_at',
            'assignee_ids',
            'inspection_type',
            'lot_header_id',
            'finished_report_ids',
            'material_source',
            'material_lot_ids',
            'location',
            'minute_author_id'
        ]);
        $ma = self::giao_dich_lich(function () use ($u, $b) {
            $lich = self::kiem_tra_chung($b);
            $dot = co_gia_tri($b['inspection_type'] ?? null) ? self::tao_dot($u, $b, $lich['ids']) : null;
            $ma = self::them_cong_viec($u, $b, $lich);
            if ($dot) {
                self::ghi(
                    "UPDATE CongViec SET MaDotKiemKe=?,LoaiCongViec='LOT_INSPECTION' WHERE MaBanGhi=?",
                    [$dot['id'], $ma]
                );
            }
            foreach ($lich['ids'] as $nguoi) {
                self::ghi('INSERT INTO PhanCongCongViec (MaCongViec,MaNguoiDung) VALUES (?,?)', [
                    $ma,
                    $nguoi
                ]);
            }
            CongViecModel::nhat_ky($u, $ma, 'CREATE', $b);
            foreach ($lich['ids'] as $nguoi) {
                self::bao_viec_moi(
                    $nguoi,
                    $ma,
                    'Công việc mới: ' . $b['title'],
                    dau_tien($b['description'] ?? null, 'Bạn được phân công thực hiện công việc.'),
                    'task-' . $ma . '-assigned'
                );
            }
            if ($dot) {
                self::bao_viec_moi(
                    $dot['NguoiLapBienBanDuocChon'],
                    $ma,
                    'Bạn được phân công lập biên bản chung',
                    $b['title'],
                    'task-' . $ma . '-minute-author-created'
                );
            }
            return $ma;
        });
        return CongViecModel::chi_tiet($u, $ma);
    }

    private static function tao_dot(array $u, array $b, array $ma_nguoi): array
    {
        self::sai(
            !in_array($b['inspection_type'], ['MATERIAL', 'FINISHED_PRODUCT'], true),
            'Chọn kiểm tra thành phẩm hoặc kiểm tra nguyên vật liệu.'
        );
        $nguoi_lap = self::chon_nguoi_lap($b, $ma_nguoi);
        $nguon = self::nap_nguon();
        $chon =
            $b['inspection_type'] === 'FINISHED_PRODUCT'
                ? self::chon_lo_thanh_pham($nguon['finished_lots'], $b)
                : self::chon_lo_nguyen_lieu($nguon['material_lots'], $b);
        $dot = DotKiemTraQcModel::tao(
            $u,
            array_merge(
                ['campaign_type' => 'QUALITY_CHECK', 'quality_kind' => $b['inspection_type']],
                $chon,
                [
                    'planned_date' => LichKiemTraModel::ngay_vn($b['start_at']),
                    'start_at' => $b['start_at'],
                    'end_at' => $b['end_at'],
                    'location' => dau_tien($b['location'] ?? null, self::DIA_DIEM_MAC_DINH),
                    'note' => dau_tien($b['description'] ?? null, ''),
                    'assignee_ids' => $ma_nguoi
                ]
            ),
            true
        );
        PhamViKiemModel::dong_bo($dot['id'], $ma_nguoi);
        self::ghi('UPDATE DotKiemKe SET NguoiLapBienBanDuocChon=? WHERE MaBanGhi=?', [
            $nguoi_lap,
            $dot['id']
        ]);
        $dot['NguoiLapBienBanDuocChon'] = chuoi_js($nguoi_lap);
        return $dot;
    }

    private static function chon_nguoi_lap(array $b, array $ma_nguoi)
    {
        $duy_nhat = count($ma_nguoi) === 1 ? $ma_nguoi[0] : null;
        $nguoi_lap = dau_tien($b['minute_author_id'] ?? null, $duy_nhat);
        self::sai(
            !in_array(chuoi_js($nguoi_lap), $ma_nguoi, true),
            'Chọn một nhân viên được phân công để lập biên bản chung.'
        );
        return $nguoi_lap;
    }

    private static function chon_lo_thanh_pham(array $nhom_lo, array $b): array
    {
        $nhom = null;
        foreach ($nhom_lo as $g) {
            if ($g['id'] === chuoi_js($b['lot_header_id'] ?? 'undefined')) {
                $nhom = $g;
                break;
            }
        }
        $bao_cao = $b['finished_report_ids'] ?? null;
        $hop_le =
            is_array($bao_cao) &&
            array_is_list($bao_cao) &&
            count($bao_cao) > 0 &&
            count($bao_cao) <= 100 &&
            !self::trung($bao_cao);
        self::sai(!$nhom || !$hop_le, 'Chọn lô và từng phần theo báo cáo thành phẩm đã gửi.');
        $ma_lo = [];
        foreach ($bao_cao as $ma_bc) {
            $phan = null;
            foreach ($nhom['parts'] as $p) {
                if ($p['id'] === chuoi_js($ma_bc)) {
                    $phan = $p;
                    break;
                }
            }
            self::sai(
                !$phan || !$phan['available'],
                'Phần được chọn không thuộc lô, chưa gửi báo cáo hoặc đã được giao kiểm tra.'
            );
            array_push($ma_lo, ...$phan['lot_ids']);
        }
        return ['source_mode' => 'ACTUAL', 'lot_ids' => $ma_lo];
    }

    private static function chon_lo_nguyen_lieu(array $nhom_lo, array $b): array
    {
        $nvl = null;
        foreach ($nhom_lo as $g) {
            if ($g['id'] === ($b['material_source'] ?? null)) {
                $nvl = $g;
                break;
            }
        }
        self::sai(!$nvl, 'Chọn lô nguyên vật liệu theo kế hoạch mua đã duyệt hoặc đơn mua lập trực tiếp.');
        $ma_lo = $nvl['lot_ids'];
        if (array_key_exists('material_lot_ids', $b)) {
            self::kiem_lo_nguyen_lieu($nvl, $b['material_lot_ids']);
            $ma_lo = array_map('chuoi_js', $b['material_lot_ids']);
        }
        if (str_starts_with($nvl['id'], 'PLAN:')) {
            return [
                'source_mode' => 'PURCHASE_PLAN',
                'source_plan_id' => $nvl['purchase_plan_id'],
                'lot_ids' => $ma_lo
            ];
        }
        return ['source_mode' => 'ACTUAL', 'lot_ids' => $ma_lo];
    }

    private static function kiem_lo_nguyen_lieu(array $nvl, $ma_lo): void
    {
        self::sai(
            !is_array($ma_lo) || !array_is_list($ma_lo) || count($ma_lo) > 100 || self::trung($ma_lo),
            'Danh sách phần lô nguyên vật liệu không hợp lệ.'
        );
        $duoc_chon = array_column($nvl['eligible_lots'], 'id');
        self::sai(
            (bool) array_filter($ma_lo, fn($id) => !in_array(chuoi_js($id), $duoc_chon, true)),
            'Phần lô không thuộc nguồn đã chọn, đã giao kiểm tra hoặc không còn chờ QC.'
        );
        self::sai(count($duoc_chon) > 0 && !$ma_lo, 'Chọn ít nhất một phần lô nguyên vật liệu đã nhận.');
    }

    private static function them_cong_viec(array $u, array $b, array $lich): string
    {
        $ma = MaChungTuModel::ma_theo_bo_dem('CongViec', 'CV', $b['title']);
        return self::ghi(
            'INSERT INTO CongViec (Ma,TieuDe,MoTa,MucDoUuTien,BatDauLuc,KetThucLuc,TrangThai,' .
                'MaNguoiTao,PhienBan)' .
                " VALUES (?,?,?,?,?,?,'PLANNED',?,1)",
            [
                $ma,
                $b['title'],
                dau_tien($b['description'] ?? null, null),
                $b['priority'],
                NguonYeuCauKhoModel::cot_ngay_gio($lich['start']),
                NguonYeuCauKhoModel::cot_ngay_gio($lich['end']),
                $u['id']
            ]
        );
    }

    private static function bao_viec_moi($nguoi, $ma_viec, string $tieu_de, $noi_dung, string $khoa): void
    {
        self::ghi(
            'INSERT INTO ThongBao(MaNguoiDung,TieuDeThongBao,NoiDung,LoaiTaiNguyen,MaTaiNguyen,' .
                'KhoaThongBao)' .
                " VALUES (?,?,?,'tasks',?,?)" .
                ' ON DUPLICATE KEY UPDATE MaBanGhi=ThongBao.MaBanGhi',
            [$nguoi, $tieu_de, $noi_dung, $ma_viec, $khoa]
        );
    }
}
