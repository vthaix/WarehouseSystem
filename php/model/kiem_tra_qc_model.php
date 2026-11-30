<?php
// =============================================================================
// KẾT QUẢ KIỂM TRA CHẤT LƯỢNG (UC-12 ghi kết quả, UC-12.1 xem, UC-12.2 sửa, UC-12.3 xóa)
//   Giống src/modules/quality/QualityService.js và plan-results.js.
//   Nhân viên QA/QC được phân công vào đợt ghi kết quả cho từng lô: số kiểm = số đạt + số lỗi.
//   Nguyên vật liệu có phần lỗi thì tạo luôn lô trả nhà cung cấp. Đợt theo kế hoạch mua
//   (thực kiểm trên dòng đơn mua) hiện thêm một dòng "PLAN-<mã đợt>" trong danh sách.
// =============================================================================

class KiemTraQcModel extends ModelCoSo
{
    /** Danh sách kết quả gồm kết quả theo lô và kết quả thực kiểm theo kế hoạch mua (giống plan-results.js). */
    private const NGUON =
        "(
" .
        ' SELECT CAST(q.MaBanGhi AS CHAR) AS MaBanGhi,q.Ma,q.MaNguoiKiemTra,q.NgayKiemTra,' .
        'q.GhiChu,q.TrangThai,q.PhienBan,q.MaLichKiemTra,q.NgayTao,q.NgayCapNhat,' .
        "'LOT' AS record_source
" .
        ' FROM KetQuaKiemTraQCAC q' .
        " WHERE NOT EXISTS (
 " .
        ' SELECT 1' .
        ' FROM ThucKiemKeHoachMua s' .
        " WHERE s.MaDot=q.MaLichKiemTra AND s.ThucNhan IS NOT NULL
 )
" .
        " UNION ALL
" .
        " SELECT CONCAT('PLAN-',st.MaBanGhi) AS MaBanGhi,CONCAT('QC-',st.Ma) AS Ma," .
        "MIN(s.NguoiQC) AS MaNguoiKiemTra,
 MAX(s.NgayQC) AS NgayKiemTra,NULL AS GhiChu," .
        "'RECORDED' AS TrangThai,st.PhienBan,st.MaBanGhi AS MaLichKiemTra," .
        "
 MIN(s.NgayQC) AS NgayTao,MAX(s.NgayQC) AS NgayCapNhat," .
        "'PURCHASE_PLAN' AS record_source
" .
        ' FROM DotKiemKe st' .
        " JOIN ThucKiemKeHoachMua s ON s.MaDot=st.MaBanGhi
" .
        " WHERE st.KiemTheoKeHoach=1 AND s.ThucNhan IS NOT NULL
" .
        " GROUP BY st.MaBanGhi,st.Ma,st.PhienBan
) q";

    /** Chuỗi ngày giờ ISO đọc từ CSDL → giá trị ghi lại vào cột DATETIME (UTC). */
    public static function cot_tu_iso(?string $iso): ?string
    {
        return $iso === null ? null : str_replace('T', ' ', rtrim($iso, 'Z'));
    }

    /** Mã số dương theo cách bản Node kiểm tra String(giá trị). */
    private static function la_ma_js($v): bool
    {
        return preg_match('/^[1-9]\d*$/', chuoi_js($v)) === 1;
    }

    /** Number(v) là số nguyên (giống Number.isInteger(Number(v))). */
    private static function so_nguyen_js($v): bool
    {
        if ($v === null || is_bool($v) || is_int($v) || $v === []) {
            return true;
        }
        if (is_float($v)) {
            return is_finite($v) && floor($v) == $v;
        }
        if (is_string($v)) {
            $s = cat_trang($v);
            if ($s === '') {
                return true;
            }
            return is_numeric($s) && is_finite((float) $s) && floor((float) $s) == (float) $s;
        }
        return false;
    }

    private static function trang_thai_lo(int $dat, int $loi): string
    {
        return $loi === 0 ? 'PASSED' : ($dat === 0 ? 'FAILED' : 'PARTIAL');
    }

    private static function duoc_xem(array $u, array $r): bool
    {
        if (co_vai_tro($u, 'DIRECTOR')) {
            return true;
        }
        if (
            co_vai_tro($u, 'QC_INSPECTOR') &&
            self::tat_ca('SELECT MaBanGhi FROM PhanCongLichKiemTra WHERE MaLichKiemTra=? AND MaNguoiDung=?', [
                $r['campaign_id'],
                $u['id']
            ])
        ) {
            return true;
        }
        if (co_vai_tro($u, 'WORKSHOP_OWNER')) {
            $xuong = self::tat_ca(
                'SELECT DISTINCT p.MaXuong' .
                    ' FROM ChiTietKetQuaKiemTraQCAC q' .
                    ' JOIN ChiTietLo l ON l.MaBanGhi=q.MaChiTietLo' .
                    ' JOIN KeHoachSanXuat p ON p.MaBanGhi=l.MaKeHoachSanXuat' .
                    ' WHERE q.MaPhieuKiemTraChatLuong=?',
                [$r['id']]
            );
            foreach ($xuong as $x) {
                if (in_array(chuoi_js($x['workshop_id']), $u['workshop_ids'], true)) {
                    return true;
                }
            }
            return false;
        }
        return false;
    }

    private static function trinh_bay(array $r): array
    {
        foreach (['id', 'inspector_id', 'campaign_id'] as $k) {
            if (($r[$k] ?? null) !== null) {
                $r[$k] = (string) $r[$k];
            }
        }
        $r['actions'] = [];
        return $r;
    }

    /** Nhân viên QC được phân công sửa / xóa kết quả khi đợt chưa lập biên bản. */
    private static function thao_tac(array $u, array $r): array
    {
        if (!co_vai_tro($u, 'QC_INSPECTOR')) {
            return [];
        }
        $ma_dot = str_starts_with(chuoi_js($r['id']), 'PLAN-')
            ? substr(chuoi_js($r['id']), 5)
            : $r['campaign_id'];
        $dot = self::mot('SELECT BienBanKetLuan FROM DotKiemKe WHERE MaBanGhi=?', [$ma_dot]);
        $giao = self::tat_ca(
            'SELECT MaBanGhi FROM PhanCongLichKiemTra WHERE MaLichKiemTra=? AND MaNguoiDung=?',
            [$ma_dot, $u['id']]
        );
        return $dot && $dot['BienBanKetLuan'] === null && $giao ? ['edit', 'delete'] : [];
    }

    public static function danh_sach(array $u, array $q = []): array
    {
        kiem_vai_tro($u, quyen('read')['qc-inspections']);
        chi_cac_truong($q, ['page', 'per_page', 'q', 'status', 'sort']);
        $p = phan_trang($q);
        $dk = [];
        $ts = [];
        if (!co_vai_tro($u, 'DIRECTOR')) {
            $pham_vi = [];
            if (co_vai_tro($u, 'QC_INSPECTOR')) {
                $pham_vi[] =
                    'EXISTS (SELECT 1' .
                    ' FROM PhanCongLichKiemTra a' .
                    ' WHERE a.MaLichKiemTra=q.MaLichKiemTra AND a.MaNguoiDung=?)';
                $ts[] = $u['id'];
            }
            if (co_vai_tro($u, 'WORKSHOP_OWNER') && $u['workshop_ids']) {
                $pham_vi[] =
                    'EXISTS (SELECT 1' .
                    ' FROM ChiTietKetQuaKiemTraQCAC x' .
                    ' JOIN ChiTietLo l ON l.MaBanGhi=x.MaChiTietLo' .
                    ' JOIN KeHoachSanXuat p ON p.MaBanGhi=l.MaKeHoachSanXuat' .
                    ' WHERE x.MaPhieuKiemTraChatLuong=q.MaBanGhi AND p.MaXuong IN (' .
                    self::dau_hoi($u['workshop_ids']) .
                    '))';
                array_push($ts, ...$u['workshop_ids']);
            }
            $dk[] = $pham_vi ? '(' . implode(' OR ', $pham_vi) . ')' : '1=0';
        }
        if (co_gia_tri($q['status'] ?? null)) {
            loi(
                !in_array($q['status'], ['RECORDED', 'VOID'], true),
                'VALIDATION_ERROR',
                'Trạng thái không hợp lệ.'
            );
            $dk[] = 'q.TrangThai=?';
            $ts[] = $q['status'];
        }
        if (co_gia_tri($q['q'] ?? null)) {
            kiem_chu($q['q'], 'q', 150);
            $dk[] = 'q.Ma LIKE ?';
            $ts[] = '%' . $q['q'] . '%';
        }
        loi(
            co_gia_tri($q['sort'] ?? null) && $q['sort'] !== 'newest',
            'VALIDATION_ERROR',
            'Cách sắp xếp không hợp lệ.'
        );
        $loc = $dk ? ' WHERE ' . implode(' AND ', $dk) : '';
        $tong = (int) self::mot('SELECT COUNT(*) AS total FROM ' . self::NGUON . $loc, $ts)['total'];
        $dong = self::tat_ca(
            'SELECT q.*,(SELECT HoTen' .
                ' FROM NguoiDung' .
                ' WHERE MaBanGhi=q.MaNguoiKiemTra) AS inspector_name' .
                ' FROM ' .
                self::NGUON .
                $loc .
                ' ORDER BY q.NgayKiemTra DESC,q.MaBanGhi DESC LIMIT ? OFFSET ?',
            array_merge($ts, [$p['per_page'], $p['offset']])
        );
        return [
            'data' => array_map(
                fn($r) => array_merge(self::trinh_bay($r), ['actions' => self::thao_tac($u, $r)]),
                $dong
            ),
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
        kiem_vai_tro($u, quyen('read')['qc-inspections']);
        if (preg_match('/^PLAN-[1-9]\d*$/', chuoi_js($ma))) {
            $kq = self::ket_qua_ke_hoach($u, chuoi_js($ma));
            $kq['actions'] = self::thao_tac($u, $kq);
            return $kq;
        }
        loi(!self::la_ma_js($ma), 'NOT_FOUND', 'Không tìm thấy kết quả QC.', 404);
        $r = self::mot(
            'SELECT q.*,u.HoTen AS inspector_name' .
                ' FROM KetQuaKiemTraQCAC q' .
                ' JOIN NguoiDung u ON u.MaBanGhi=q.MaNguoiKiemTra' .
                ' WHERE q.MaBanGhi=?',
            [chuoi_js($ma)]
        );
        loi(!$r || !self::duoc_xem($u, $r), 'NOT_FOUND', 'Không tìm thấy kết quả QC.', 404);
        $dong = self::tat_ca(
            'SELECT q.*,l.Ma AS lot_code,i.Ten AS item_name,i.Loai' .
                ' FROM ChiTietKetQuaKiemTraQCAC q' .
                ' JOIN ChiTietLo l ON l.MaBanGhi=q.MaChiTietLo' .
                ' JOIN MatHang i ON i.MaBanGhi=l.MaMatHang' .
                ' WHERE q.MaPhieuKiemTraChatLuong=?' .
                ' ORDER BY q.MaBanGhi',
            [chuoi_js($ma)]
        );
        $bu = self::tat_ca('SELECT * FROM ChungTuBuQC WHERE MaKetQuaKiemTra=? ORDER BY MaBanGhi', [
            chuoi_js($ma)
        ]);
        $kq = self::trinh_bay($r);
        $kq['compensations'] = $bu;
        $kq['actions'] = self::thao_tac($u, $r);
        $kq['lines'] = array_map(
            fn($l) => array_merge($l, [
                'id' => (string) $l['id'],
                'lot_id' => (string) $l['lot_id'],
                'qc_inspection_id' => (string) $l['qc_inspection_id']
            ]),
            $dong
        );
        return $kq;
    }

    /** Kết quả "PLAN-<mã đợt>": các dòng đơn mua đã có lượng thực nhận trong đợt theo kế hoạch mua. */
    private static function ket_qua_ke_hoach(array $u, string $ma): array
    {
        $ma_dot = substr($ma, 5);
        $dot = self::mot('SELECT * FROM DotKiemKe WHERE MaBanGhi=? AND KiemTheoKeHoach=1', [$ma_dot]);
        loi(!$dot, 'NOT_FOUND', 'Không tìm thấy kết quả QC.', 404);
        $duoc = co_vai_tro($u, 'DIRECTOR');
        if (!$duoc && co_vai_tro($u, 'QC_INSPECTOR')) {
            $duoc = (bool) self::tat_ca(
                'SELECT MaBanGhi FROM PhanCongLichKiemTra WHERE MaLichKiemTra=? AND MaNguoiDung=?',
                [$ma_dot, $u['id']]
            );
        }
        loi(!$duoc, 'NOT_FOUND', 'Không tìm thấy kết quả QC.', 404);
        $dau = self::mot('SELECT q.* FROM ' . self::NGUON . ' WHERE q.MaBanGhi=?', [$ma]);
        loi(!$dau, 'NOT_FOUND', 'Không tìm thấy kết quả QC.', 404);
        $dong = array_values(
            array_filter(ThucKiemKeHoachMuaModel::dong($dot), fn($l) => $l['received_quantity'] !== null)
        );
        $nguoi = self::tat_ca(
            'SELECT MaBanGhi,HoTen' .
                ' FROM NguoiDung' .
                ' WHERE MaBanGhi IN (SELECT NguoiQC' .
                ' FROM ThucKiemKeHoachMua' .
                ' WHERE MaDot=? AND NguoiQC IS NOT NULL)',
            [$ma_dot]
        );
        $ten = function ($ma_nguoi) use ($nguoi) {
            foreach ($nguoi as $n) {
                if (chuoi_js($n['id']) === chuoi_js($ma_nguoi)) {
                    return dau_tien($n['full_name'], '');
                }
            }
            return '';
        };
        return array_merge($dau, [
            'id' => (string) $dau['id'],
            'campaign_id' => $ma_dot,
            'inspector_id' => chuoi_js($dau['inspector_id']),
            'inspector_name' => $ten($dau['inspector_id']),
            'lines' => array_map(
                fn($l) => [
                    'item_name' => $l['item_name'],
                    'unit' => $l['unit'],
                    'planned_quantity' => $l['planned_quantity'],
                    'inspected_quantity' => $l['received_quantity'],
                    'passed_quantity' => $l['passed_quantity'],
                    'failed_quantity' => $l['failed_quantity'],
                    'issue' => $l['issue'],
                    'manufactured_date' => $l['manufactured_date'],
                    'expiry_date' => $l['expiry_date'],
                    'inspector_name' => $ten($l['inspector_id']),
                    'inspected_at' => $l['inspected_at']
                ],
                $dong
            ),
            'actions' => []
        ]);
    }

    /** Đợt kiểm tra đang diễn ra mà nhân viên QC được phân công kiểm chất lượng. */
    private static function dot_dang_kiem(array $u, $ma): array
    {
        loi(!self::la_ma_js($ma), 'VALIDATION_ERROR', 'Lịch QC không hợp lệ.');
        $r = self::mot("SELECT * FROM DotKiemKe WHERE MaBanGhi=? AND LoaiDot='QUALITY_CHECK' FOR UPDATE", [
            chuoi_js($ma)
        ]);
        loi(
            !$r || $r['status'] !== 'IN_PROGRESS',
            'INVALID_STATE',
            'Lịch QC chưa bắt đầu hoặc đã hoàn tất.',
            409
        );
        $giao = self::tat_ca(
            'SELECT MaBanGhi FROM PhanCongLichKiemTra WHERE MaLichKiemTra=? AND MaNguoiDung=?',
            [chuoi_js($ma), $u['id']]
        );
        loi(
            !co_gia_tri($r['KiemChatLuong']),
            'FORBIDDEN',
            'Đợt này không phân công kiểm tra chất lượng.',
            403
        );
        loi(!$giao, 'FORBIDDEN', 'Bạn không được phân công lịch QC này.', 403);
        return $r;
    }

    /** Kiểm tra các dòng gửi lên: lô thuộc đợt, đúng loại, kiểm toàn bộ lượng lô, đạt + lỗi = kiểm. */
    private static function kiem_dong(array $dot, $dong, $dang_sua = null): array
    {
        loi(
            !is_array($dong) || !array_is_list($dong) || !$dong || count($dong) > 100,
            'VALIDATION_ERROR',
            'Phiếu QC cần 1 đến 100 dòng.'
        );
        $da_co = [];
        foreach ($dong as $line) {
            chi_cac_truong($line, [
                'lot_id',
                'inspected_quantity',
                'passed_quantity',
                'failed_quantity',
                'issue'
            ]);
            loi(
                !self::la_ma_js($line['lot_id'] ?? null) || in_array(chuoi_js($line['lot_id']), $da_co, true),
                'VALIDATION_ERROR',
                'Lô trùng hoặc không hợp lệ.'
            );
            $da_co[] = chuoi_js($line['lot_id']);
            $kiem = so_luong($line['inspected_quantity'] ?? null);
            $dat = so_luong($line['passed_quantity'] ?? null, false);
            $loi = so_luong($line['failed_quantity'] ?? null, false);
            loi($kiem !== $dat + $loi, 'VALIDATION_ERROR', 'Số đạt và lỗi không bằng số kiểm tra.');
            if ($loi > 0) {
                kiem_chu($line['issue'] ?? null, 'issue', 5000);
            } elseif (array_key_exists('issue', $line)) {
                kiem_chu($line['issue'], 'issue', 5000, false);
            }
        }
        $lo = self::tat_ca(
            'SELECT l.MaBanGhi,l.SoLuongNhan,l.TrangThaiKiemTra,i.Loai' .
                ' FROM ChiTietLo l' .
                ' JOIN MatHang i ON i.MaBanGhi=l.MaMatHang' .
                ' JOIN LoLichKiemTra q ON q.MaChiTietLo=l.MaBanGhi' .
                ' WHERE q.MaLichKiemTra=? AND l.MaBanGhi IN (' .
                self::dau_hoi($da_co) .
                ') FOR UPDATE',
            array_merge([(string) $dot['id']], $da_co)
        );
        loi(count($lo) !== count($dong), 'VALIDATION_ERROR', 'Lô không thuộc lịch QC.');
        $theo_ma = [];
        foreach ($lo as $l) {
            $theo_ma[(string) $l['id']] = $l;
        }
        foreach ($dong as $line) {
            $l = $theo_ma[chuoi_js($line['lot_id'])];
            loi(
                $l['kind'] !== $dot['quality_kind'] ||
                    ($l['qc_status'] !== 'PENDING' && !co_gia_tri($dang_sua)),
                'INVALID_STATE',
                'Lô đã được kiểm tra hoặc sai loại.',
                409
            );
            loi(
                so_luong($line['inspected_quantity']) !== so_luong((string) $l['received_quantity']),
                'VALIDATION_ERROR',
                'Phải kiểm tra toàn bộ lượng lô.'
            );
            if (co_gia_tri($dang_sua)) {
                loi(
                    (bool) self::tat_ca('SELECT MaBanGhi FROM ChiTietPhieuKho WHERE MaChiTietLo=? LIMIT 1', [
                        (string) $l['id']
                    ]),
                    'IN_USE',
                    'Lô đã được ghi phiếu kho.',
                    409
                );
            }
        }
        return array_map(
            fn($line) => [
                'lot_id' => chuoi_js($line['lot_id']),
                'inspected_quantity' => thap_phan(so_luong($line['inspected_quantity'])),
                'passed_quantity' => thap_phan(so_luong($line['passed_quantity'], false)),
                'failed_quantity' => thap_phan(so_luong($line['failed_quantity'], false)),
                'issue' => dau_tien($line['issue'] ?? null, null)
            ],
            $dong
        );
    }

    /** Thời điểm kiểm tra thực tế: ngày giờ có múi giờ, không ở tương lai (cho phép lệch 1 phút). */
    private static function kiem_thoi_diem($v): int
    {
        $ms = NguonYeuCauKhoModel::thoi_diem($v, 'inspected_at');
        loi(
            $ms > bay_gio_ms() + 60000,
            'VALIDATION_ERROR',
            'Thời điểm kiểm tra thực tế không được ở tương lai.'
        );
        loi(
            !is_string($v) || !preg_match('/(Z|[+-]\d\d:\d\d)$/', $v),
            'VALIDATION_ERROR',
            'Thời điểm kiểm tra không hợp lệ.'
        );
        return $ms;
    }

    /** UC-12: ghi kết quả QC cho các lô của đợt đang diễn ra. */
    public static function tao(array $u, $b): array
    {
        kiem_vai_tro($u, ['QC_INSPECTOR']);
        chi_cac_truong($b, ['campaign_id', 'inspected_at', 'note', 'lines']);
        $ms = self::kiem_thoi_diem($b['inspected_at'] ?? null);
        if (array_key_exists('note', $b)) {
            kiem_chu($b['note'], 'note', 5000, false);
        }
        $ma = self::giao_dich_bao_loi(function () use ($u, $b, $ms) {
            $dot = self::dot_dang_kiem($u, $b['campaign_id'] ?? null);
            $dong = self::kiem_dong($dot, $b['lines'] ?? null);
            $ma_qc = MaChungTuModel::ma_theo_bo_dem(
                'KetQuaKiemTraQCAC',
                $dot['quality_kind'] === 'MATERIAL' ? 'QC-NVL' : 'QC-TP',
                dau_tien($dot['location'], 'KIEM-HANG')
            );
            $ma = self::ghi(
                'INSERT INTO KetQuaKiemTraQCAC (Ma,MaNguoiKiemTra,NgayKiemTra,GhiChu,TrangThai,' .
                    'PhienBan,MaLichKiemTra)' .
                    " VALUES (?,?,?,?,'RECORDED',1,?)",
                [
                    $ma_qc,
                    $u['id'],
                    NguonYeuCauKhoModel::cot_ngay_gio($ms),
                    dau_tien($b['note'] ?? null, null),
                    (string) $dot['id']
                ]
            );
            foreach ($dong as $l) {
                $ma_dong = self::ghi(
                    'INSERT INTO ChiTietKetQuaKiemTraQCAC (MaPhieuKiemTraChatLuong,MaChiTietLo,' .
                        'SoLuongKiemTra,SoLuongDat,SoLuongLoi,Loi)' .
                        ' VALUES (?,?,?,?,?,?)',
                    [
                        $ma,
                        $l['lot_id'],
                        $l['inspected_quantity'],
                        $l['passed_quantity'],
                        $l['failed_quantity'],
                        $l['issue']
                    ]
                );
                // Nguyên vật liệu có phần lỗi: lập lô trả nhà cung cấp cho phần lỗi.
                if ($dot['quality_kind'] === 'MATERIAL' && so_luong($l['failed_quantity'], false) > 0) {
                    $dau_lo = self::ghi(
                        "INSERT INTO LoHang(Ma,LoaiLo,HuongTra,GhiChu) VALUES (?,'TRA_VE','NCC',?)",
                        [MaChungTuModel::ma_lo_tra_ncc($l['lot_id']), $l['issue']]
                    );
                    self::ghi(
                        'INSERT INTO ChiTietLoTraVe(MaLoHang,MaChiTietLoGoc,SoLuong,MaChiTietKiemTraChatLuong)' .
                            ' VALUES (?,?,?,?)',
                        [$dau_lo, $l['lot_id'], $l['failed_quantity'], $ma_dong]
                    );
                }
                self::ghi('UPDATE ChiTietLo SET TrangThaiKiemTra=?,PhienBan=PhienBan+1 WHERE MaBanGhi=?', [
                    self::trang_thai_lo(
                        so_luong($l['passed_quantity'], false),
                        so_luong($l['failed_quantity'], false)
                    ),
                    $l['lot_id']
                ]);
            }
            PhamViKiemModel::hoan_tat($dot['id']);
            PhieuKhoModel::cap_nhat_dot_nhap(array_column($dong, 'lot_id'));
            self::ghi(
                'INSERT INTO NhatKyHeThong (MaNguoiThucHien,LoaiTaiNguyen,MaTaiNguyen,HanhDong,' .
                    'DuLieuSau,MaYeuCau)' .
                    " VALUES (?,'qc-inspections',?,'CREATE',?,?)",
                [$u['id'], $ma, ma_hoa_json(['code' => $ma_qc, 'campaign_id' => $dot['id']]), ma_yeu_cau()]
            );
            return $ma;
        }, 'Lô đã có kết quả QC.');
        return self::chi_tiet($u, $ma);
    }

    /** UC-12.2: sửa kết quả QC (không thêm / bỏ lô) khi đợt chưa lập biên bản. */
    public static function sua(array $u, $ma, $b): array
    {
        kiem_vai_tro($u, ['QC_INSPECTOR']);
        chi_cac_truong($b, ['version', 'inspected_at', 'note', 'lines']);
        loi(
            !self::so_nguyen_js($b['version'] ?? null) || !array_key_exists('version', $b),
            'VALIDATION_ERROR',
            'Phiên bản kết quả QC không hợp lệ.'
        );
        $ms = self::kiem_thoi_diem($b['inspected_at'] ?? null);
        if (array_key_exists('note', $b)) {
            kiem_chu($b['note'], 'note', 5000, false);
        }
        self::giao_dich(function () use ($u, $ma, $b, $ms) {
            $r = self::mot('SELECT * FROM KetQuaKiemTraQCAC WHERE MaBanGhi=? FOR UPDATE', [chuoi_js($ma)]);
            loi(!$r, 'NOT_FOUND', 'Không tìm thấy kết quả QC.', 404);
            kiem_phien_ban($r, $b['version']);
            kiem_trang_thai($r, ['RECORDED']);
            $dot = self::mot('SELECT * FROM DotKiemKe WHERE MaBanGhi=? FOR UPDATE', [$r['campaign_id']]);
            loi(
                !$dot || $dot['BienBanKetLuan'] !== null,
                'INVALID_STATE',
                'Biên bản kiểm kê đã được lập, không thể sửa kết quả QC.',
                409
            );
            loi(
                !self::tat_ca(
                    'SELECT MaBanGhi FROM PhanCongLichKiemTra WHERE MaLichKiemTra=? AND MaNguoiDung=?',
                    [$r['campaign_id'], $u['id']]
                ),
                'FORBIDDEN',
                'Bạn không được phân công lịch QC này.',
                403
            );
            $dong_cu = self::chi_tiet($u, $ma)['lines'];
            $dong = self::kiem_dong($dot, $b['lines'] ?? null, $ma);
            $ma_cu = array_map(fn($x) => chuoi_js($x['lot_id']), $dong_cu);
            loi(
                count($dong) !== count($dong_cu) ||
                    array_filter($dong, fn($l) => !in_array($l['lot_id'], $ma_cu, true)),
                'VALIDATION_ERROR',
                'Không thể thêm hoặc bỏ lô khỏi kết quả QC.'
            );
            foreach ($dong as $l) {
                $cu = $dong_cu[array_search($l['lot_id'], $ma_cu, true)];
                self::ghi(
                    'UPDATE ChiTietKetQuaKiemTraQCAC' .
                        ' SET SoLuongKiemTra=?,SoLuongDat=?,SoLuongLoi=?,Loi=?' .
                        ' WHERE MaBanGhi=?',
                    [
                        $l['inspected_quantity'],
                        $l['passed_quantity'],
                        $l['failed_quantity'],
                        $l['issue'],
                        $cu['id']
                    ]
                );
                self::ghi('UPDATE ChiTietLo SET TrangThaiKiemTra=?,PhienBan=PhienBan+1 WHERE MaBanGhi=?', [
                    self::trang_thai_lo(
                        so_luong($l['passed_quantity'], false),
                        so_luong($l['failed_quantity'], false)
                    ),
                    $l['lot_id']
                ]);
            }
            self::ghi(
                'UPDATE KetQuaKiemTraQCAC' .
                    ' SET NgayKiemTra=?,GhiChu=?,PhienBan=PhienBan+1' .
                    ' WHERE MaBanGhi=?',
                [NguonYeuCauKhoModel::cot_ngay_gio($ms), dau_tien($b['note'] ?? null, null), chuoi_js($ma)]
            );
            PhieuKhoModel::cap_nhat_dot_nhap(array_column($dong, 'lot_id'));
            self::ghi(
                'INSERT INTO NhatKyHeThong(MaNguoiThucHien,LoaiTaiNguyen,MaTaiNguyen,HanhDong,' .
                    'DuLieuSau,MaYeuCau)' .
                    " VALUES (?,'qc-inspections',?,'UPDATE',?,?)",
                [$u['id'], chuoi_js($ma), ma_hoa_json(['campaign_id' => $r['campaign_id']]), ma_yeu_cau()]
            );
        });
        return self::chi_tiet($u, $ma);
    }

    /** UC-12.3: xóa kết quả QC; các lô trở lại chờ kiểm, đợt và công việc kiểm mở lại. */
    public static function xoa(array $u, $ma, $b): array
    {
        kiem_vai_tro($u, ['QC_INSPECTOR']);
        chi_cac_truong($b, ['version']);
        self::giao_dich(function () use ($u, $ma, $b) {
            $r = self::mot('SELECT * FROM KetQuaKiemTraQCAC WHERE MaBanGhi=? FOR UPDATE', [chuoi_js($ma)]);
            loi(!$r, 'NOT_FOUND', 'Không tìm thấy kết quả QC.', 404);
            kiem_phien_ban($r, $b['version'] ?? null);
            kiem_trang_thai($r, ['RECORDED']);
            $dot = self::mot('SELECT * FROM DotKiemKe WHERE MaBanGhi=? FOR UPDATE', [$r['campaign_id']]);
            loi(
                !$dot || $dot['BienBanKetLuan'] !== null,
                'INVALID_STATE',
                'Biên bản kiểm kê đã được lập, không thể xóa kết quả QC.',
                409
            );
            loi(
                !self::tat_ca(
                    'SELECT MaBanGhi FROM PhanCongLichKiemTra WHERE MaLichKiemTra=? AND MaNguoiDung=?',
                    [$r['campaign_id'], $u['id']]
                ),
                'FORBIDDEN',
                'Bạn không được phân công lịch QC này.',
                403
            );
            $dong = self::tat_ca(
                'SELECT MaBanGhi,MaChiTietLo' .
                    ' FROM ChiTietKetQuaKiemTraQCAC' .
                    ' WHERE MaPhieuKiemTraChatLuong=? FOR UPDATE',
                [chuoi_js($ma)]
            );
            $ma_lo = array_map(fn($l) => (string) $l['lot_id'], $dong);
            foreach ($dong as $l) {
                self::ghi(
                    'UPDATE ChiTietLo' .
                        " SET TrangThaiKiemTra='PENDING',PhienBan=PhienBan+1" .
                        ' WHERE MaBanGhi=?',
                    [$l['lot_id']]
                );
            }
            self::ghi('DELETE FROM ChiTietKetQuaKiemTraQCAC WHERE MaPhieuKiemTraChatLuong=?', [
                chuoi_js($ma)
            ]);
            self::ghi('DELETE FROM KetQuaKiemTraQCAC WHERE MaBanGhi=?', [chuoi_js($ma)]);
            self::ghi(
                'UPDATE DotKiemKe' .
                    " SET TrangThai='IN_PROGRESS',PhienBan=PhienBan+1" .
                    " WHERE MaBanGhi=? AND TrangThai='COMPLETED'",
                [$r['campaign_id']]
            );
            self::ghi(
                'UPDATE CongViec' .
                    " SET TrangThai='IN_PROGRESS',PhienBan=PhienBan+1" .
                    " WHERE MaDotKiemKe=? AND LoaiCongViec='LOT_INSPECTION' AND TrangThai='COMPLETED'",
                [$r['campaign_id']]
            );
            PhamViKiemModel::hoan_tat($r['campaign_id']);
            PhieuKhoModel::cap_nhat_dot_nhap($ma_lo);
            self::ghi(
                'INSERT INTO NhatKyHeThong(MaNguoiThucHien,LoaiTaiNguyen,MaTaiNguyen,HanhDong,' .
                    'DuLieuTruoc,MaYeuCau)' .
                    " VALUES (?,'qc-inspections',?,'DELETE',?,?)",
                [
                    $u['id'],
                    chuoi_js($ma),
                    ma_hoa_json(['code' => $r['code'], 'campaign_id' => $r['campaign_id']]),
                    ma_yeu_cau()
                ]
            );
        });
        return ['id' => chuoi_js($ma), 'deleted' => true];
    }

    /** Bù kết quả QC: đổi lượng đạt / lỗi khi lô chưa nhập, chưa phân công, chưa trả; lưu lại bản trước và sau. */
    public static function bu(array $u, $ma, $b): array
    {
        kiem_vai_tro($u, ['QC_INSPECTOR']);
        chi_cac_truong($b, ['version', 'reason', 'lines']);
        kiem_chu($b['reason'] ?? null, 'reason', 5000);
        $gui = $b['lines'] ?? null;
        loi(
            !is_array($gui) || !array_is_list($gui) || !$gui || count($gui) > 100,
            'VALIDATION_ERROR',
            'Cần dòng bù QC.'
        );
        self::giao_dich(function () use ($u, $ma, $b, $gui) {
            $r = self::mot('SELECT * FROM KetQuaKiemTraQCAC WHERE MaBanGhi=? FOR UPDATE', [chuoi_js($ma)]);
            loi(
                !$r || chuoi_js($r['inspector_id']) !== chuoi_js($u['id']),
                'NOT_FOUND',
                'Không tìm thấy kết quả QC thuộc bạn.',
                404
            );
            kiem_phien_ban($r, $b['version'] ?? null);
            kiem_trang_thai($r, ['RECORDED']);
            $goc = self::tat_ca(
                'SELECT *' .
                    ' FROM ChiTietKetQuaKiemTraQCAC' .
                    ' WHERE MaPhieuKiemTraChatLuong=?' .
                    ' ORDER BY MaBanGhi FOR UPDATE',
                [chuoi_js($ma)]
            );
            $da_co = [];
            foreach ($gui as $line) {
                chi_cac_truong($line, ['lot_id', 'passed_quantity', 'failed_quantity', 'issue']);
                $ma_lo = chuoi_js($line['lot_id'] ?? 'undefined');
                loi(in_array($ma_lo, $da_co, true), 'VALIDATION_ERROR', 'Dòng bù trùng.');
                $da_co[] = $ma_lo;
                $cu = null;
                foreach ($goc as $g) {
                    if (chuoi_js($g['lot_id']) === $ma_lo) {
                        $cu = $g;
                        break;
                    }
                }
                loi(!$cu, 'VALIDATION_ERROR', 'Dòng không thuộc kết quả gốc.');
                $dat = so_luong($line['passed_quantity'] ?? null, false);
                $loi = so_luong($line['failed_quantity'] ?? null, false);
                loi(
                    $dat + $loi !== so_luong((string) $cu['inspected_quantity']),
                    'VALIDATION_ERROR',
                    'Đạt cộng lỗi phải bằng số kiểm.'
                );
                if ($loi) {
                    kiem_chu($line['issue'] ?? null, 'issue', 5000);
                }
                self::tat_ca('SELECT MaBanGhi FROM ChiTietLo WHERE MaBanGhi=? FOR UPDATE', [$line['lot_id']]);
                $da_dung = self::tat_ca(
                    'SELECT MaBanGhi' .
                        ' FROM ChiTietPhieuKho' .
                        ' WHERE MaChiTietLo=?' .
                        ' UNION' .
                        ' SELECT a.MaBanGhi' .
                        ' FROM PhanCongKho a' .
                        ' JOIN CongViec t ON t.MaBanGhi=a.MaCongViec' .
                        " WHERE a.MaChiTietLo=? AND t.TrangThai<>'CANCELLED'" .
                        ' UNION' .
                        ' SELECT MaBanGhi' .
                        ' FROM ChiTietLoTraVe' .
                        ' WHERE MaChiTietLoGoc=?' .
                        ' UNION' .
                        ' SELECT p.MaBanGhi' .
                        ' FROM BanDeXuatXuLyNgoaiLe p' .
                        ' JOIN ChiTietKetQuaKiemTraQCAC l ON l.MaBanGhi=p.MaChiTietKiemTraChatLuong' .
                        " WHERE l.MaChiTietLo=? AND p.TrangThai<>'REJECTED'",
                    [$line['lot_id'], $line['lot_id'], $line['lot_id'], $line['lot_id']]
                );
                loi(
                    (bool) $da_dung,
                    'IN_USE',
                    'Dòng đã nhập, phân bổ hoặc trả. Cần xử lý ngoại lệ và chứng từ điều chỉnh, không sửa QC trực tiếp.',
                    409
                );
                $lo = self::mot('SELECT MaChiTietDonMuaHang FROM ChiTietLo WHERE MaBanGhi=?', [
                    $line['lot_id']
                ]);
                loi(
                    co_gia_tri($lo['purchase_order_line_id']) && $loi > 0,
                    'INVALID_STATE',
                    'nguyên vật liệu lỗi phải được ghi chứng từ trả theo kết luận, không sửa bằng đường bù này.',
                    409
                );
                self::ghi(
                    'UPDATE ChiTietKetQuaKiemTraQCAC' .
                        ' SET SoLuongDat=?,SoLuongLoi=?,Loi=?' .
                        ' WHERE MaBanGhi=?',
                    [
                        $line['passed_quantity'],
                        $line['failed_quantity'],
                        dau_tien($line['issue'] ?? null, null),
                        $cu['id']
                    ]
                );
                self::ghi('UPDATE ChiTietLo SET TrangThaiKiemTra=?,PhienBan=PhienBan+1 WHERE MaBanGhi=?', [
                    self::trang_thai_lo($dat, $loi),
                    $line['lot_id']
                ]);
            }
            $sau = self::tat_ca(
                'SELECT *' .
                    ' FROM ChiTietKetQuaKiemTraQCAC' .
                    ' WHERE MaPhieuKiemTraChatLuong=?' .
                    ' ORDER BY MaBanGhi',
                [chuoi_js($ma)]
            );
            PhieuKhoModel::cap_nhat_dot_nhap(array_map(fn($l) => $l['lot_id'], $gui));
            self::ghi(
                'INSERT INTO ChungTuBuQC(MaKetQuaKiemTra,PhienBanGoc,MaNguoiTao,LyDo,DuLieuTruoc,' .
                    'DuLieuSau)' .
                    ' VALUES (?,?,?,?,?,?)',
                [chuoi_js($ma), $r['version'], $u['id'], $b['reason'], ma_hoa_json($goc), ma_hoa_json($sau)]
            );
            self::ghi('UPDATE KetQuaKiemTraQCAC SET PhienBan=PhienBan+1 WHERE MaBanGhi=?', [chuoi_js($ma)]);
            self::ghi(
                'INSERT INTO NhatKyHeThong(MaNguoiThucHien,LoaiTaiNguyen,MaTaiNguyen,HanhDong,' .
                    'DuLieuSau,MaYeuCau)' .
                    " VALUES (?,'qc-inspections',?,'COMPENSATE',?,?)",
                [$u['id'], chuoi_js($ma), ma_hoa_json(['reason' => $b['reason']]), ma_yeu_cau()]
            );
        });
        return self::chi_tiet($u, $ma);
    }
}
