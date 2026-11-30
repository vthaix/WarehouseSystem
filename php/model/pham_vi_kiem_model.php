<?php

class PhamViKiemModel extends ModelCoSo
{
    public static function suy_ra(array $ma_nguoi): array
    {
        $vai_tro = self::tat_ca(
            'SELECT DISTINCT r.Ma' .
                ' FROM NguoiDungVaiTro ur' .
                ' JOIN VaiTro r ON r.MaBanGhi=ur.MaVaiTro' .
                ' WHERE ur.MaNguoiDung IN (' .
                self::dau_hoi($ma_nguoi) .
                ") AND r.Ma IN ('STOCKTAKER','QC_INSPECTOR')",
            $ma_nguoi
        );
        $ma = array_column($vai_tro, 'code');
        return [
            'count' => in_array('STOCKTAKER', $ma, true),
            'quality' => in_array('QC_INSPECTOR', $ma, true)
        ];
    }

    public static function dong_bo($ma_dot, array $ma_nguoi): array
    {
        $pham_vi = self::suy_ra($ma_nguoi);
        self::ghi('UPDATE DotKiemKe SET KiemSoLuong=?,KiemChatLuong=? WHERE MaBanGhi=?', [
            $pham_vi['count'],
            $pham_vi['quality'],
            (string) $ma_dot
        ]);
        return $pham_vi;
    }

    public static function hoan_tat($ma_dot): void
    {
        $dot = self::mot('SELECT KiemSoLuong,KiemChatLuong FROM DotKiemKe WHERE MaBanGhi=? FOR UPDATE', [
            (string) $ma_dot
        ]);
        $con = self::mot(
            'SELECT COUNT(*) AS total,' .
                'SUM(CASE WHEN q.SoLuongDem IS NULL THEN 1 ELSE 0 END) AS count_pending,' .
                "SUM(CASE WHEN l.TrangThaiKiemTra='PENDING' THEN 1 ELSE 0 END) AS quality_pending" .
                ' FROM LoLichKiemTra q' .
                ' JOIN ChiTietLo l ON l.MaBanGhi=q.MaChiTietLo' .
                ' WHERE q.MaLichKiemTra=?',
            [(string) $ma_dot]
        );
        if (
            !(int) $con['total'] ||
            (co_gia_tri($dot['KiemSoLuong']) && (int) $con['count_pending']) ||
            (co_gia_tri($dot['KiemChatLuong']) && (int) $con['quality_pending'])
        ) {
            return;
        }
        self::ghi(
            'UPDATE DotKiemKe' .
                " SET TrangThai='COMPLETED',PhienBan=PhienBan+1" .
                " WHERE MaBanGhi=? AND TrangThai='IN_PROGRESS'",
            [(string) $ma_dot]
        );
        self::ghi(
            'UPDATE CongViec' .
                " SET TrangThai='COMPLETED',PhienBan=PhienBan+1" .
                " WHERE MaDotKiemKe=? AND LoaiCongViec='LOT_INSPECTION' AND TrangThai='IN_PROGRESS'",
            [(string) $ma_dot]
        );
        self::ghi(
            'INSERT INTO ThongBao(MaNguoiDung,TieuDeThongBao,NoiDung,LoaiTaiNguyen,MaTaiNguyen,' .
                'KhoaThongBao)' .
                " SELECT NguoiLapBienBanDuocChon,CONCAT('Lập biên bản đợt ',Ma)," .
                "'Số đếm và kết quả QC theo phạm vi được giao đã đầy đủ. Bạn được chỉ định lập biên bản chung.'," .
                "'stocktake-minutes',MaBanGhi,CONCAT('minute-ready-',MaBanGhi,'-'," .
                'NguoiLapBienBanDuocChon)' .
                ' FROM DotKiemKe' .
                ' WHERE MaBanGhi=? AND NguoiLapBienBanDuocChon IS NOT NULL' .
                ' ON DUPLICATE KEY UPDATE MaBanGhi=ThongBao.MaBanGhi',
            [(string) $ma_dot]
        );
    }

    public static function ghi_so_dem(array $u, array $cv, $b): void
    {
        loi(
            !in_array('recordCount', $cv['actions'], true),
            'FORBIDDEN',
            'Bạn không được ghi số đếm cho công việc này.',
            403
        );
        $dong = $b['count_lines'] ?? null;
        loi(
            !is_array($dong) || !array_is_list($dong) || !$dong || count($dong) > 100,
            'VALIDATION_ERROR',
            'Cần chọn dòng lô và số lượng đếm.'
        );
        loi(
            (bool) array_filter($dong, fn($x) => !is_array($x)),
            'VALIDATION_ERROR',
            'Dòng kiểm đếm không hợp lệ.'
        );
        $dot = self::mot('SELECT TrangThai FROM DotKiemKe WHERE MaBanGhi=? FOR UPDATE', [
            $cv['stocktake_id']
        ]);
        loi($dot['status'] !== 'IN_PROGRESS', 'INVALID_STATE', 'Đợt chưa bắt đầu hoặc đã kết thúc.', 409);
        $chua_dem = self::tat_ca(
            'SELECT MaChiTietLo' .
                ' FROM LoLichKiemTra' .
                ' WHERE MaLichKiemTra=? AND SoLuongDem IS NULL FOR UPDATE',
            [$cv['stocktake_id']]
        );
        $ma_gui = array_map(fn($x) => chuoi_js($x['lot_id'] ?? 'undefined'), $dong);
        loi(
            count($chua_dem) !== count($dong) ||
                array_filter($chua_dem, fn($l) => !in_array(chuoi_js($l['lot_id']), $ma_gui, true)),
            'VALIDATION_ERROR',
            'Nhập đầy đủ các dòng lô chưa kiểm đếm trong công việc và xác nhận một lần.'
        );
        $da_co = [];
        foreach ($dong as $line) {
            chi_cac_truong($line, ['lot_id', 'counted_quantity']);
            $ma_lo = chuoi_js($line['lot_id'] ?? 'undefined');
            loi(!preg_match('/^[1-9]\d*$/', $ma_lo), 'VALIDATION_ERROR', 'Dòng lô không hợp lệ.');
            loi(in_array($ma_lo, $da_co, true), 'VALIDATION_ERROR', 'Dòng lô bị trùng.');
            $da_co[] = $ma_lo;
            so_luong($line['counted_quantity'] ?? null, false);
            $lo = self::mot(
                'SELECT SoLuongDem' .
                    ' FROM LoLichKiemTra' .
                    ' WHERE MaLichKiemTra=? AND MaChiTietLo=? FOR UPDATE',
                [$cv['stocktake_id'], $line['lot_id']]
            );
            loi(
                !$lo || $lo['SoLuongDem'] !== null,
                'INVALID_STATE',
                'Dòng không thuộc đợt hoặc đã được ghi số đếm.',
                409
            );
            self::ghi(
                'UPDATE LoLichKiemTra' .
                    ' SET SoLuongDem=?,NguoiDem=?,ThoiDiemDem=NOW(6)' .
                    ' WHERE MaLichKiemTra=? AND MaChiTietLo=?',
                [$line['counted_quantity'], $u['id'], $cv['stocktake_id'], $line['lot_id']]
            );
        }
        self::ghi('UPDATE CongViec SET PhienBan=PhienBan+1 WHERE MaBanGhi=?', [$cv['id']]);
        self::hoan_tat($cv['stocktake_id']);
    }
}
