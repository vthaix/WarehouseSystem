<?php
// =============================================================================
// CÔNG VIỆC (UC-25 xem, UC-25.1 sửa, UC-25.2 hủy; SUP-03 cập nhật tiến độ)
//   Giống src/modules/tasks/TaskService.js. Phần lập công việc / đợt kiểm tra (UC-13) nằm ở
//   LapDotKiemKeModel. Công việc có thể gắn với yêu cầu kho (phân công nhập / xuất)
//   hoặc với đợt kiểm tra lô (LOT_INSPECTION); khi đó các thao tác lấy theo trạng thái của nguồn.
// =============================================================================

class CongViecModel extends ModelCoSo
{
    /** Ghi nhật ký thao tác trên công việc, kèm dữ liệu người dùng gửi lên. */
    public static function nhat_ky(array $u, $ma, string $hanh_dong, $du_lieu): void
    {
        self::ghi(
            'INSERT INTO NhatKyHeThong (MaNguoiThucHien,LoaiTaiNguyen,MaTaiNguyen,HanhDong,' .
                'DuLieuSau,MaYeuCau)' .
                " VALUES (?,'tasks',?,?,?,?)",
            [
                $u['id'],
                $ma,
                $hanh_dong,
                ma_hoa_json($du_lieu === [] ? doi_tuong_rong() : $du_lieu),
                ma_yeu_cau()
            ]
        );
    }

    /** Công việc đã bắt đầu: đang thực hiện, hoặc đã tới giờ bắt đầu theo lịch. */
    private static function dang_dien_ra(array $cv): bool
    {
        return $cv['status'] === 'IN_PROGRESS' ||
            LichKiemTraModel::mili_giay($cv['start_at']) <= bay_gio_ms();
    }

    private static function bao_nguoi_duoc_giao(
        $nguoi,
        $ma,
        $phien_ban,
        string $tieu_de,
        string $noi_dung
    ): void {
        self::ghi(
            'INSERT INTO ThongBao(MaNguoiDung,TieuDeThongBao,NoiDung,LoaiTaiNguyen,MaTaiNguyen,' .
                'KhoaThongBao)' .
                " VALUES (?,?,?,'tasks',?,?)" .
                ' ON DUPLICATE KEY UPDATE MaBanGhi=ThongBao.MaBanGhi',
            [$nguoi, $tieu_de, $noi_dung, $ma, 'task-' . $ma . '-v' . $phien_ban . '-' . $nguoi]
        );
    }

    /** Danh sách công việc; $chi_kiem_dem: chỉ công việc kiểm tra lô có phần đếm số lượng (chức năng "Thực hiện kiểm kê"). */
    public static function danh_sach(array $u, array $q = [], bool $chi_kiem_dem = false): array
    {
        kiem_vai_tro($u, quyen('read')['tasks']);
        chi_cac_truong($q, ['page', 'per_page', 'q', 'status', 'sort']);
        $p = phan_trang($q);
        $dk = [];
        $ts = [];
        if (!co_vai_tro($u, 'DIRECTOR')) {
            $dk[] =
                '(t.MaNguoiPhuTrach=? OR EXISTS(SELECT 1' .
                ' FROM PhanCongCongViec a' .
                ' WHERE a.MaCongViec=t.MaBanGhi AND a.MaNguoiDung=?))';
            array_push($ts, $u['id'], $u['id']);
        }
        if ($chi_kiem_dem) {
            $dk[] =
                "t.LoaiCongViec='LOT_INSPECTION' AND EXISTS(SELECT 1" .
                ' FROM DotKiemKe s' .
                ' WHERE s.MaBanGhi=t.MaDotKiemKe AND s.KiemSoLuong=1)';
        }
        if (co_gia_tri($q['q'] ?? null)) {
            kiem_chu($q['q'], 'q', 150);
            $dk[] = 't.TieuDe LIKE ?';
            $ts[] = '%' . chuoi_js($q['q']) . '%';
        }
        if (co_gia_tri($q['status'] ?? null)) {
            loi(
                !in_array($q['status'], ['PLANNED', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED'], true),
                'VALIDATION_ERROR',
                'Trạng thái không hợp lệ.'
            );
            $dk[] = 't.TrangThai=?';
            $ts[] = $q['status'];
        }
        $goc = ' FROM CongViec t' . ($dk ? ' WHERE ' . implode(' AND ', $dk) : '');
        $tong = (int) self::mot('SELECT COUNT(*) AS total' . $goc, $ts)['total'];
        $dong = self::tat_ca(
            'SELECT t.*' .
                $goc .
                " ORDER BY CASE WHEN t.TrangThai IN ('PLANNED','IN_PROGRESS') THEN 0 ELSE 1 END," .
                ' t.MaBanGhi DESC' .
                ' LIMIT ? OFFSET ?',
            array_merge($ts, [$p['per_page'], $p['offset']])
        );
        return [
            'data' => array_map(fn($r) => self::chi_tiet($u, (string) $r['id']), $dong),
            'meta' => [
                'page' => $p['page'],
                'per_page' => $p['per_page'],
                'total' => $tong,
                'total_pages' => (int) ceil($tong / $p['per_page'])
            ]
        ];
    }

    /** Công việc kiểm tra lô có phần đếm số lượng của nhân viên Ban kiểm kê. */
    public static function viec_kiem_dem(array $u, array $q = []): array
    {
        kiem_vai_tro($u, ['STOCKTAKER']);
        return self::danh_sach($u, $q, true);
    }

    public static function chi_tiet(array $u, $ma): array
    {
        kiem_vai_tro($u, quyen('read')['tasks']);
        loi(!preg_match('/^[1-9]\d*$/', chuoi_js($ma)), 'NOT_FOUND', 'Không có công việc.', 404);
        $r = self::mot(
            'SELECT t.*,(SELECT HoTen' .
                ' FROM NguoiDung' .
                ' WHERE MaBanGhi=t.MaNguoiTao) AS created_by_name,(SELECT HoTen' .
                ' FROM NguoiDung' .
                ' WHERE MaBanGhi=t.MaNguoiPhuTrach) AS manager_name' .
                ' FROM CongViec t' .
                ' WHERE t.MaBanGhi=?',
            [chuoi_js($ma)]
        );
        loi(!$r, 'NOT_FOUND', 'Không có công việc.', 404);
        $giao = self::tat_ca(
            'SELECT a.MaNguoiDung,u.HoTen AS Ten' .
                ' FROM PhanCongCongViec a' .
                ' JOIN NguoiDung u ON u.MaBanGhi=a.MaNguoiDung' .
                ' WHERE a.MaCongViec=?' .
                ' ORDER BY a.MaNguoiDung',
            [chuoi_js($ma)]
        );
        $ids = array_map(fn($a) => (string) $a['user_id'], $giao);
        $toi = chuoi_js($u['id']);
        loi(
            !co_vai_tro($u, 'DIRECTOR') && chuoi_js($r['manager_id']) !== $toi && !in_array($toi, $ids, true),
            'NOT_FOUND',
            'Không có công việc.',
            404
        );
        $mo = in_array($r['status'], ['PLANNED', 'IN_PROGRESS'], true);
        $thao_tac = [];
        if (
            co_gia_tri($r['stock_request_id']) &&
            co_vai_tro($u, 'WAREHOUSE_MANAGER') &&
            chuoi_js($r['manager_id']) === $toi &&
            $mo
        ) {
            $thao_tac[] = 'cancelAllocation';
        }
        $giam_doc_quan_ly =
            co_vai_tro($u, 'DIRECTOR') &&
            !co_gia_tri($r['stock_request_id']) &&
            (!co_gia_tri($r['stocktake_id']) ||
                ($r['task_type'] === 'LOT_INSPECTION' && $r['status'] === 'PLANNED')) &&
            !in_array($r['status'], ['COMPLETED', 'CANCELLED'], true);
        // UC-25.1: sửa được khi chưa hoàn tất / hủy. UC-25.2 ngoại lệ 4.1: đang diễn ra thì không được xóa.
        if ($giam_doc_quan_ly) {
            $thao_tac[] = 'edit';
        }
        if ($giam_doc_quan_ly && !self::dang_dien_ra($r)) {
            $thao_tac[] = 'delete';
        }
        if (
            !co_gia_tri($r['stock_request_id']) &&
            !co_gia_tri($r['stocktake_id']) &&
            in_array($toi, $ids, true) &&
            $mo
        ) {
            $thao_tac[] = 'progress';
        }
        if (co_gia_tri($r['stock_request_id']) && in_array($toi, $ids, true) && $mo) {
            $thao_tac[] = 'postTask';
        }
        $dot =
            $r['task_type'] === 'LOT_INSPECTION' ? DotKiemTraQcModel::chi_tiet($u, $r['stocktake_id']) : null;
        $dong_kiem = $dot['lots'] ?? [];
        if ($dot && co_gia_tri($dot['KiemTheoKeHoach'])) {
            $nguoi_dem = self::tat_ca(
                'SELECT s.MaDongDonMua AS MaChiTietDonMuaHang,u.HoTen AS counted_by_name,' .
                    's.NgayDem AS NgayDem' .
                    ' FROM ThucKiemKeHoachMua s' .
                    ' LEFT JOIN NguoiDung u ON u.MaBanGhi=s.NguoiDem' .
                    ' WHERE s.MaDot=?',
                [$dot['id']]
            );
            $dong_kiem = array_map(function ($l) use ($nguoi_dem) {
                $d = null;
                foreach ($nguoi_dem as $x) {
                    if (chuoi_js($x['purchase_order_line_id']) === chuoi_js($l['purchase_order_line_id'])) {
                        $d = $x;
                        break;
                    }
                }
                return [
                    'item_name' => $l['item_name'],
                    'unit' => $l['unit'],
                    'planned_quantity' => $l['planned_quantity'],
                    'counted_quantity' => $l['counted_quantity'],
                    'counted_by_name' => dau_tien($d['counted_by_name'] ?? null, null),
                    'counted_at' => dau_tien($d['counted_at'] ?? null, null)
                ];
            }, ThucKiemKeHoachMuaModel::dong($dot));
        }
        if ($dot) {
            if (
                co_vai_tro($u, 'DIRECTOR') &&
                $r['status'] !== 'CANCELLED' &&
                $dot['BienBanTrangThai'] === 'DRAFT'
            ) {
                $thao_tac[] = 'assignMinuteAuthor';
            }
            if (co_vai_tro($u, 'DIRECTOR') && $dot['status'] === 'PLANNED') {
                if ($dot['lot_ids'] || $dot['source_mode'] === 'PURCHASE_PLAN') {
                    $thao_tac[] = 'startInspection';
                }
                if (co_gia_tri($dot['source_plan_id'])) {
                    $thao_tac[] = 'bindInspection';
                }
            }
            if (
                co_vai_tro($u, 'QC_INSPECTOR') &&
                in_array($toi, $ids, true) &&
                $dot['status'] === 'IN_PROGRESS' &&
                co_gia_tri($dot['KiemChatLuong'])
            ) {
                $thao_tac[] = 'recordInspection';
            }
            if (
                co_gia_tri($dot['KiemSoLuong']) &&
                co_vai_tro($u, 'STOCKTAKER') &&
                in_array($toi, $ids, true) &&
                $dot['status'] === 'IN_PROGRESS' &&
                array_filter($dong_kiem, fn($l) => $l['counted_quantity'] === null)
            ) {
                $thao_tac[] = 'recordCount';
            }
        }
        $vi_tri = co_gia_tri($r['stock_request_id']) ? ViTriPhanCongModel::lay(null, $ma) : [];
        $kq = $r;
        if ($vi_tri) {
            $kq['assigned_positions'] = $vi_tri;
        }
        if ($dot) {
            $kq['inspection'] = $dot;
            $kq['inspection_type'] = $dot['quality_kind'];
            $kq['inspection_lots'] = $dong_kiem;
        }
        $kq['id'] = (string) $r['id'];
        $kq['assignee_ids'] = $ids;
        $kq['assignee_names'] = implode(', ', array_column($giao, 'name'));
        $kq['minute_author_id'] =
            $dot && co_gia_tri($dot['NguoiLapBienBanDuocChon'])
                ? chuoi_js($dot['NguoiLapBienBanDuocChon'])
                : null;
        $kq['start_at'] = $r['start_at'];
        $kq['end_at'] = $r['end_at'];
        $kq['actions'] = $thao_tac;
        return $kq;
    }

    /** UC-25.1: sửa công việc (tiêu đề, mô tả, ưu tiên, giờ, người thực hiện); công việc kiểm tra lô sửa luôn đợt. */
    public static function sua(array $u, $ma, $b): array
    {
        kiem_vai_tro($u, ['DIRECTOR']);
        chi_cac_truong($b, [
            'version',
            'title',
            'description',
            'priority',
            'start_at',
            'end_at',
            'assignee_ids',
            'minute_author_id'
        ]);
        LapDotKiemKeModel::giao_dich_lich(function () use ($u, $ma, $b) {
            $cv = self::chi_tiet($u, $ma);
            $khoa = self::mot('SELECT * FROM CongViec WHERE MaBanGhi=? FOR UPDATE', [chuoi_js($ma)]);
            kiem_phien_ban($khoa, $b['version'] ?? null);
            loi(
                !in_array('edit', $cv['actions'], true),
                'INVALID_STATE',
                'Công việc liên kết phải sửa từ nguồn.',
                409
            );
            $moi = array_merge($cv, $b);
            $giu_gio =
                !array_key_exists('start_at', $b) ||
                (LichKiemTraModel::mili_giay($b['start_at']) !== null &&
                    LichKiemTraModel::mili_giay($b['start_at']) ===
                        LichKiemTraModel::mili_giay($cv['start_at']));
            $lich = LapDotKiemKeModel::kiem_tra_chung($moi, $ma, $giu_gio);
            if ($cv['task_type'] === 'LOT_INSPECTION') {
                $dot = self::mot('SELECT * FROM DotKiemKe WHERE MaBanGhi=? FOR UPDATE', [
                    $cv['stocktake_id']
                ]);
                kiem_trang_thai($dot, ['PLANNED']);
                LichKiemTraModel::kiem_ngay_bat_dau(
                    $moi['start_at'],
                    co_gia_tri($cv['inspection']['expected_date']) ? [$cv['inspection']['expected_date']] : []
                );
                self::ghi(
                    'UPDATE DotKiemKe' .
                        ' SET BatDauLuc=?,KetThucLuc=?,NgayDuKien=?,PhienBan=PhienBan+1' .
                        ' WHERE MaBanGhi=?',
                    [
                        NguonYeuCauKhoModel::cot_ngay_gio($lich['start']),
                        NguonYeuCauKhoModel::cot_ngay_gio($lich['end']),
                        LichKiemTraModel::ngay_vn($moi['start_at']),
                        $cv['stocktake_id']
                    ]
                );
                self::ghi('DELETE FROM PhanCongLichKiemTra WHERE MaLichKiemTra=?', [$cv['stocktake_id']]);
                foreach ($lich['ids'] as $nguoi) {
                    self::ghi('INSERT INTO PhanCongLichKiemTra(MaLichKiemTra,MaNguoiDung) VALUES (?,?)', [
                        $cv['stocktake_id'],
                        $nguoi
                    ]);
                }
                PhamViKiemModel::dong_bo($cv['stocktake_id'], $lich['ids']);
                $nguoi_lap = dau_tien($moi['minute_author_id'] ?? null, $dot['NguoiLapBienBanDuocChon']);
                loi(
                    !in_array(chuoi_js($nguoi_lap), $lich['ids'], true),
                    'VALIDATION_ERROR',
                    'Chọn người lập biên bản trong danh sách được phân công.'
                );
                self::ghi('UPDATE DotKiemKe SET NguoiLapBienBanDuocChon=? WHERE MaBanGhi=?', [
                    $nguoi_lap,
                    $cv['stocktake_id']
                ]);
                self::ghi('UPDATE DotKiemKe SET GhiChu=? WHERE MaBanGhi=?', [
                    dau_tien($moi['description'] ?? null, null),
                    $cv['stocktake_id']
                ]);
            }
            self::ghi(
                'UPDATE CongViec' .
                    ' SET TieuDe=?,MoTa=?,MucDoUuTien=?,BatDauLuc=?,KetThucLuc=?,PhienBan=PhienBan+1' .
                    ' WHERE MaBanGhi=?',
                [
                    $moi['title'],
                    dau_tien($moi['description'] ?? null, null),
                    $moi['priority'],
                    NguonYeuCauKhoModel::cot_ngay_gio($lich['start']),
                    NguonYeuCauKhoModel::cot_ngay_gio($lich['end']),
                    chuoi_js($ma)
                ]
            );
            self::ghi('DELETE FROM PhanCongCongViec WHERE MaCongViec=?', [chuoi_js($ma)]);
            foreach ($lich['ids'] as $nguoi) {
                self::ghi('INSERT INTO PhanCongCongViec (MaCongViec,MaNguoiDung) VALUES (?,?)', [
                    chuoi_js($ma),
                    $nguoi
                ]);
            }
            self::nhat_ky($u, chuoi_js($ma), 'UPDATE', $b);
            // Báo cho người được thêm, người bị bỏ và người vẫn giữ công việc.
            $truoc = array_map('strval', $cv['assignee_ids']);
            foreach ($lich['ids'] as $nguoi) {
                $cu = in_array($nguoi, $truoc, true);
                self::bao_nguoi_duoc_giao(
                    $nguoi,
                    chuoi_js($ma),
                    $khoa['version'],
                    $cu ? 'Công việc được cập nhật: ' . $moi['title'] : 'Công việc mới: ' . $moi['title'],
                    $cu
                        ? 'Ban giám đốc đã sửa thông tin hoặc thời gian công việc.'
                        : dau_tien($moi['description'] ?? null, 'Bạn được phân công thực hiện công việc.')
                );
            }
            foreach (array_unique($truoc) as $nguoi) {
                if (!in_array($nguoi, $lich['ids'], true)) {
                    self::bao_nguoi_duoc_giao(
                        $nguoi,
                        chuoi_js($ma),
                        $khoa['version'],
                        'Bạn không còn được phân công: ' . $moi['title'],
                        'Ban giám đốc đã đổi người thực hiện công việc.'
                    );
                }
            }
        });
        return self::chi_tiet($u, $ma);
    }

    /** UC-25.2: hủy công việc chưa bắt đầu; công việc kiểm tra lô hủy luôn đợt đang lên kế hoạch. */
    public static function huy(array $u, $ma, $b): array
    {
        kiem_vai_tro($u, ['DIRECTOR']);
        chi_cac_truong($b, ['version']);
        self::giao_dich(function () use ($u, $ma, $b) {
            $cv = self::chi_tiet($u, $ma);
            $khoa = self::mot('SELECT * FROM CongViec WHERE MaBanGhi=? FOR UPDATE', [chuoi_js($ma)]);
            kiem_phien_ban($khoa, $b['version'] ?? null);
            loi(
                self::dang_dien_ra($cv),
                'INVALID_STATE',
                'Công việc đang được tiến hành, không thể xóa.',
                409
            );
            loi(
                !in_array('delete', $cv['actions'], true),
                'INVALID_STATE',
                'Công việc không được hủy ở trạng thái này.',
                409
            );
            self::ghi("UPDATE CongViec SET TrangThai='CANCELLED',PhienBan=PhienBan+1 WHERE MaBanGhi=?", [
                chuoi_js($ma)
            ]);
            self::nhat_ky($u, chuoi_js($ma), 'CANCEL', $b);
            if ($cv['task_type'] === 'LOT_INSPECTION') {
                self::ghi(
                    'UPDATE DotKiemKe' .
                        " SET TrangThai='CANCELLED',PhienBan=PhienBan+1" .
                        " WHERE MaBanGhi=? AND TrangThai='PLANNED'",
                    [$cv['stocktake_id']]
                );
            }
            foreach ($cv['assignee_ids'] as $nguoi) {
                self::bao_nguoi_duoc_giao(
                    $nguoi,
                    chuoi_js($ma),
                    $khoa['version'],
                    'Công việc đã hủy: ' . $cv['title'],
                    'Ban giám đốc đã hủy công việc này.'
                );
            }
        });
        return self::chi_tiet($u, $ma);
    }

    /** SUP-03: người thực hiện cập nhật trạng thái, hoặc Ban kiểm kê ghi số đếm của công việc kiểm tra lô. */
    public static function tien_do(array $u, $ma, $b): array
    {
        chi_cac_truong($b, ['version', 'status', 'count_lines']);
        self::giao_dich(function () use ($u, $ma, $b) {
            $cv = self::chi_tiet($u, $ma);
            $khoa = self::mot('SELECT * FROM CongViec WHERE MaBanGhi=? FOR UPDATE', [chuoi_js($ma)]);
            kiem_phien_ban($khoa, $b['version'] ?? null);
            if (array_key_exists('count_lines', $b)) {
                loi(
                    array_key_exists('status', $b),
                    'VALIDATION_ERROR',
                    'Ghi số đếm không đồng thời đổi trạng thái.'
                );
                PhamViKiemModel::ghi_so_dem($u, $cv, $b);
                self::nhat_ky($u, chuoi_js($ma), 'RECORD_COUNT', $b);
                return;
            }
            $trang_thai = $b['status'] ?? null;
            loi(
                !in_array('progress', $cv['actions'], true) ||
                    !in_array($trang_thai, ['IN_PROGRESS', 'COMPLETED'], true) ||
                    ($khoa['status'] === 'PLANNED' && $trang_thai !== 'IN_PROGRESS'),
                'INVALID_STATE',
                'Chuyển trạng thái không hợp lệ.',
                409
            );
            self::ghi('UPDATE CongViec SET TrangThai=?,PhienBan=PhienBan+1 WHERE MaBanGhi=?', [
                $trang_thai,
                chuoi_js($ma)
            ]);
            self::nhat_ky($u, chuoi_js($ma), 'PROGRESS', $b);
        });
        return self::chi_tiet($u, $ma);
    }

    /** Ban giám đốc đổi người lập biên bản chung của công việc kiểm tra lô (trước khi gửi biên bản). */
    public static function chon_nguoi_lap(array $u, $ma, $b): array
    {
        kiem_vai_tro($u, ['DIRECTOR']);
        chi_cac_truong($b, ['version', 'minute_author_id']);
        self::giao_dich(function () use ($u, $ma, $b) {
            $cv = self::mot('SELECT * FROM CongViec WHERE MaBanGhi=? FOR UPDATE', [chuoi_js($ma)]);
            loi(
                !$cv || $cv['task_type'] !== 'LOT_INSPECTION',
                'NOT_FOUND',
                'Không tìm thấy công việc kiểm kê.',
                404
            );
            kiem_phien_ban($cv, $b['version'] ?? null);
            $dot = self::mot('SELECT * FROM DotKiemKe WHERE MaBanGhi=? FOR UPDATE', [$cv['stocktake_id']]);
            loi(
                $cv['status'] === 'CANCELLED' || $dot['BienBanTrangThai'] !== 'DRAFT',
                'INVALID_STATE',
                'Chỉ phân công người lập trước khi gửi biên bản.',
                409
            );
            $giao = array_map(
                fn($a) => chuoi_js($a['user_id']),
                self::tat_ca('SELECT MaNguoiDung FROM PhanCongCongViec WHERE MaCongViec=?', [chuoi_js($ma)])
            );
            loi(
                !in_array(chuoi_js($b['minute_author_id'] ?? 'undefined'), $giao, true),
                'VALIDATION_ERROR',
                'Người lập biên bản phải thuộc danh sách được phân công.'
            );
            self::ghi('UPDATE DotKiemKe SET NguoiLapBienBanDuocChon=?,PhienBan=PhienBan+1 WHERE MaBanGhi=?', [
                $b['minute_author_id'],
                $cv['stocktake_id']
            ]);
            self::ghi('UPDATE CongViec SET PhienBan=PhienBan+1 WHERE MaBanGhi=?', [chuoi_js($ma)]);
            self::nhat_ky($u, chuoi_js($ma), 'ASSIGN_MINUTE_AUTHOR', $b);
            self::ghi(
                'INSERT INTO ThongBao(MaNguoiDung,TieuDeThongBao,NoiDung,LoaiTaiNguyen,MaTaiNguyen,' .
                    'KhoaThongBao)' .
                    " VALUES (?,? ,?,'tasks',?,?)" .
                    ' ON DUPLICATE KEY UPDATE MaBanGhi=ThongBao.MaBanGhi',
                [
                    $b['minute_author_id'],
                    'Bạn được phân công lập biên bản chung',
                    $cv['title'],
                    chuoi_js($ma),
                    'task-' . chuoi_js($ma) . '-minute-author-' . ($cv['version'] + 1)
                ]
            );
        });
        return self::chi_tiet($u, $ma);
    }
}
