<?php
// =============================================================================
// NGOẠI LỆ GHI TRONG BIÊN BẢN ĐỢT KIỂM TRA (UC-17) — giống src/modules/exceptions/minute-exceptions.js
//   và source-workshop.js. Mã dạng "LOT-<mã đợt>". Khi biên bản có mô tả ngoại lệ được gửi,
//   quản lý kho ghi cách xử lý: tự xử lý xong (RESOLVED) hoặc gửi chủ xưởng phụ trách duyệt.
//   Chủ xưởng đồng ý hoặc từ chối kèm ý kiến; quản lý kho làm theo phương án đã duyệt / ý kiến chủ xưởng.
// =============================================================================

class NgoaiLeBienBanModel extends ModelCoSo
{
    private const VAI_TRO = ['DIRECTOR', 'WAREHOUSE_MANAGER', 'WORKSHOP_OWNER'];

    /** Đợt có biên bản đã gửi và có ngoại lệ; chủ xưởng chỉ thấy ngoại lệ gửi cho xưởng mình. */
    private static function dong(array $u, $ma, bool $khoa = false): array
    {
        kiem_vai_tro($u, self::VAI_TRO);
        loi(!preg_match('/^[1-9]\d*$/', chuoi_js($ma)), 'NOT_FOUND', 'Không tìm thấy ngoại lệ.', 404);
        $r = self::mot(
            'SELECT *' .
                ' FROM DotKiemKe' .
                " WHERE MaBanGhi=? AND BienBanTrangThai='SUBMITTED' AND NgoaiLeMoTa IS NOT NULL" .
                ($khoa ? ' FOR UPDATE' : ''),
            [chuoi_js($ma)]
        );
        loi(!$r, 'NOT_FOUND', 'Không tìm thấy ngoại lệ trong biên bản đã gửi.', 404);
        if (!array_intersect(['DIRECTOR', 'WAREHOUSE_MANAGER'], $u['roles'])) {
            loi(
                !in_array(chuoi_js($r['NgoaiLeMaXuong']), $u['workshop_ids'], true),
                'NOT_FOUND',
                'Đề xuất không gửi cho xưởng của bạn.',
                404
            );
        }
        return $r;
    }

    /**
     * Xưởng phụ trách nguồn hàng của đợt (kế hoạch sản xuất / kế hoạch mua, lô trong đợt, kho được kiểm).
     * Chỉ trả về khi xác định được đúng một xưởng đang hoạt động.
     */
    public static function xuong_nguon(array $r): ?array
    {
        $dong = self::tat_ca(
            'SELECT DISTINCT MaXuong' .
                " FROM (
" .
                ' SELECT p.MaXuong' .
                ' FROM KeHoachSanXuat p' .
                " WHERE p.MaBanGhi=?
" .
                ' UNION' .
                ' SELECT COALESCE(p.MaXuong,s.MaXuong,p2.MaXuong)' .
                ' FROM KeHoachMuaBan b' .
                ' LEFT JOIN BanBaoCaoSanXuat br ON br.MaBanGhi=b.MaBaoCaoSanXuat' .
                " AND br.LoaiBaoCao='SAN_XUAT'" .
                ' LEFT JOIN KeHoachSanXuat p ON p.MaBanGhi=br.MaKeHoachSanXuat' .
                ' LEFT JOIN PhieuYeuCauNhapXuat s ON s.MaBanGhi=b.MaYeuCauNguon' .
                ' LEFT JOIN KeHoachSanXuat p2 ON p2.MaBanGhi=b.MaKeHoachSanXuat' .
                " WHERE b.MaBanGhi=?
" .
                ' UNION' .
                ' SELECT COALESCE(p.MaXuong,s.MaXuong,w.MaXuong)' .
                ' FROM LoLichKiemTra q' .
                ' JOIN ChiTietLo l ON l.MaBanGhi=q.MaChiTietLo' .
                ' LEFT JOIN KeHoachSanXuat p ON p.MaBanGhi=l.MaKeHoachSanXuat' .
                ' LEFT JOIN ChiTietDonMuaHang pl ON pl.MaBanGhi=l.MaChiTietDonMuaHang' .
                ' LEFT JOIN PhieuYeuCauNhapXuat s ON s.MaDonMuaHang=pl.MaDonMuaHang' .
                " AND s.PhuongThuc='PURCHASE_RECEIPT' AND s.TrangThai<>'CANCELLED'" .
                ' LEFT JOIN TonKho inv ON inv.MaChiTietLo=l.MaBanGhi' .
                ' LEFT JOIN ViTriKho loc ON loc.MaBanGhi=inv.MaViTriKho' .
                ' LEFT JOIN Kho w ON w.MaBanGhi=loc.MaKho' .
                " WHERE q.MaLichKiemTra=?
" .
                ' UNION' .
                ' SELECT w.MaXuong' .
                ' FROM PhieuKiemKe sw' .
                ' JOIN Kho w ON w.MaBanGhi=sw.MaKho' .
                " WHERE sw.MaDotKiemKe=?
 ) source" .
                ' WHERE MaXuong IS NOT NULL',
            [
                dau_tien($r['MaKeHoachSanXuatQC'], null),
                dau_tien($r['MaKeHoachMuaQC'], null),
                (string) $r['id'],
                (string) $r['id']
            ]
        );
        $ma = array_values(array_unique(array_map(fn($x) => chuoi_js($x['workshop_id']), $dong)));
        if (count($ma) !== 1) {
            return null;
        }
        $w = self::mot('SELECT MaBanGhi,Ten FROM Xuong WHERE MaBanGhi=? AND ConHoatDong=1', [$ma[0]]);
        return $w ? ['id' => (string) $w['id'], 'name' => $w['name']] : null;
    }

    public static function chi_tiet(array $u, $ma): array
    {
        $r = self::dong($u, $ma);
        $xuong = self::xuong_nguon($r);
        $lich_su = array_map(function ($h) {
            $d = $h['after_data'] ?? [];
            $x = ['actor_id' => chuoi_js($h['actor_id']), 'action' => $h['action']];
            if (is_array($d) && array_key_exists('status', $d)) {
                $x['decision_status'] = $d['status'];
            }
            if (is_array($d) && array_key_exists('description', $d)) {
                $x['resolution_note'] = $d['description'];
            }
            $x['workshop_id'] = co_gia_tri($d['workshop_id'] ?? null) ? chuoi_js($d['workshop_id']) : null;
            $x['created_at'] = $h['created_at'];
            return $x;
        }, self::tat_ca(
            'SELECT MaNguoiThucHien,HanhDong,DuLieuSau,NgayTao' .
                ' FROM NhatKyHeThong' .
                " WHERE LoaiTaiNguyen='minute-exceptions' AND MaTaiNguyen=?" .
                ' ORDER BY MaBanGhi',
            [chuoi_js($ma)]
        ));
        $trang_thai = $r['NgoaiLeTrangThai'];
        $thao_tac = [];
        if (
            co_vai_tro($u, 'WAREHOUSE_MANAGER') &&
            in_array($trang_thai, ['OPEN', 'REJECTED', 'APPROVED'], true)
        ) {
            $thao_tac = ['handleMinuteException'];
        } elseif (
            co_vai_tro($u, 'WORKSHOP_OWNER') &&
            in_array(chuoi_js($r['NgoaiLeMaXuong']), $u['workshop_ids'], true) &&
            $trang_thai === 'PENDING_APPROVAL'
        ) {
            $thao_tac = ['reviewMinuteException'];
        }
        return [
            'minute_lines' => $r['BienBanDuLieu'] ?? [],
            'minute_conclusion' => $r['BienBanKetLuan'],
            'id' => 'LOT-' . $r['id'],
            'code' => 'NL-' . $r['code'],
            'type' => 'MINUTE_EXCEPTION',
            'stocktake_id' => (string) $r['id'],
            'minute_id' => 'LOT-' . $r['id'],
            'reason' => $r['NgoaiLeMoTa'],
            'resolution_note' => dau_tien($r['NgoaiLeCachXuLy'], ''),
            'status' => $trang_thai,
            'workshop_id' => co_gia_tri($r['NgoaiLeMaXuong']) ? (string) $r['NgoaiLeMaXuong'] : null,
            'owner_instruction' => dau_tien($r['NgoaiLeYKienPheDuyet'], ''),
            'version' => $r['version'],
            'source_workshop' => $xuong,
            'eligible_workshops' => $xuong ? [['id' => $xuong['id'], 'name' => $xuong['name']]] : [],
            'decision_history' => $lich_su,
            'actions' => $thao_tac
        ];
    }

    /** Chủ xưởng duyệt ($viec = review) hoặc quản lý kho ghi cách xử lý / gửi duyệt ($viec = apply). */
    public static function xu_ly(array $u, $ma, $b, string $viec): array
    {
        kiem_vai_tro($u, $viec === 'review' ? ['WORKSHOP_OWNER'] : ['WAREHOUSE_MANAGER']);
        chi_cac_truong(
            $b,
            $viec === 'review'
                ? ['version', 'decision', 'reason']
                : ['version', 'resolution_note', 'request_approval', 'workshop_id']
        );
        self::giao_dich(function () use ($u, $ma, $b, $viec) {
            $r = self::dong($u, $ma, true);
            kiem_phien_ban($r, $b['version'] ?? null);
            $xuong = null;
            if ($viec === 'review') {
                loi(
                    !in_array(chuoi_js($r['NgoaiLeMaXuong']), $u['workshop_ids'], true),
                    'FORBIDDEN',
                    'Đề xuất không gửi cho xưởng của bạn.',
                    403
                );
                kiem_trang_thai(['status' => $r['NgoaiLeTrangThai']], ['PENDING_APPROVAL']);
                loi(
                    chuoi_js($r['NgoaiLeNguoiXuLy']) === chuoi_js($u['id']),
                    'FORBIDDEN',
                    'Người đề xuất không tự phê duyệt.',
                    403
                );
                loi(
                    !in_array($b['decision'] ?? null, ['APPROVE', 'REJECT'], true),
                    'VALIDATION_ERROR',
                    'Quyết định không hợp lệ.'
                );
                kiem_chu(dau_tien($b['reason'] ?? null, ''), 'reason', 5000, $b['decision'] === 'REJECT');
                $trang_thai = $b['decision'] === 'APPROVE' ? 'APPROVED' : 'REJECTED';
                $mo_ta = dau_tien($b['reason'] ?? null, null);
                self::ghi(
                    'UPDATE DotKiemKe' .
                        ' SET NgoaiLeTrangThai=?,NgoaiLeYKienPheDuyet=?,NgoaiLeNguoiDuyet=?,' .
                        'PhienBan=PhienBan+1' .
                        ' WHERE MaBanGhi=?',
                    [$trang_thai, $mo_ta, $u['id'], chuoi_js($ma)]
                );
                self::ghi(
                    'INSERT INTO ThongBao(MaNguoiDung,TieuDeThongBao,NoiDung,LoaiTaiNguyen,MaTaiNguyen,' .
                        'KhoaThongBao)' .
                        " VALUES (?,?,?,'minute-exceptions',?,?)" .
                        ' ON DUPLICATE KEY UPDATE MaBanGhi=ThongBao.MaBanGhi',
                    [
                        $r['NgoaiLeNguoiXuLy'],
                        'Chủ xưởng đã phản hồi ngoại lệ ' . $r['code'],
                        dau_tien($mo_ta, 'Đồng ý phương án đề xuất.'),
                        chuoi_js($ma),
                        'minute-exception-' . chuoi_js($ma) . '-review-' . $r['version']
                    ]
                );
            } else {
                kiem_trang_thai(['status' => $r['NgoaiLeTrangThai']], ['OPEN', 'REJECTED', 'APPROVED']);
                kiem_chu($b['resolution_note'] ?? null, 'resolution_note', 5000);
                loi(
                    array_key_exists('request_approval', $b) && !is_bool($b['request_approval']),
                    'VALIDATION_ERROR',
                    'Lựa chọn đề xuất không hợp lệ.'
                );
                $gui_duyet = ($b['request_approval'] ?? null) === true;
                // Đã có ý kiến của chủ xưởng thì phải làm đúng phương án đó, không gửi duyệt lại.
                if ($r['NgoaiLeTrangThai'] === 'REJECTED') {
                    loi(
                        $gui_duyet ||
                            cat_trang($b['resolution_note']) !== cat_trang($r['NgoaiLeYKienPheDuyet']),
                        'VALIDATION_ERROR',
                        'Cần thực hiện đúng phương án xử lý của chủ xưởng.'
                    );
                }
                if ($r['NgoaiLeTrangThai'] === 'APPROVED') {
                    loi(
                        $gui_duyet || cat_trang($b['resolution_note']) !== cat_trang($r['NgoaiLeCachXuLy']),
                        'VALIDATION_ERROR',
                        'Cần thực hiện đúng phương án đã được duyệt.'
                    );
                }
                $trang_thai = $gui_duyet ? 'PENDING_APPROVAL' : 'RESOLVED';
                $mo_ta = $b['resolution_note'];
                $xuong = $r['NgoaiLeMaXuong'];
                if ($gui_duyet) {
                    $nguon = self::xuong_nguon($r);
                    loi(
                        !$nguon,
                        'SOURCE_REQUIRED',
                        'Chưa xác định duy nhất xưởng phụ trách từ kế hoạch, yêu cầu nhập hoặc kho nguồn. Kiểm tra nguồn trước khi gửi đề xuất.',
                        409
                    );
                    loi(
                        array_key_exists('workshop_id', $b) && chuoi_js($b['workshop_id']) !== $nguon['id'],
                        'VALIDATION_ERROR',
                        'Người nhận đề xuất phải là chủ xưởng phụ trách nguồn hàng.'
                    );
                    $xuong = $nguon['id'];
                    loi(
                        !self::tat_ca(
                            'SELECT wu.MaNguoiDung' .
                                ' FROM NguoiDungXuong wu' .
                                ' JOIN NguoiDung u ON u.MaBanGhi=wu.MaNguoiDung' .
                                ' JOIN NguoiDungVaiTro ur ON ur.MaNguoiDung=u.MaBanGhi' .
                                ' JOIN VaiTro ro ON ro.MaBanGhi=ur.MaVaiTro' .
                                " WHERE wu.MaXuong=? AND u.TrangThai='ACTIVE' AND ro.Ma='WORKSHOP_OWNER'" .
                                ' AND u.MaBanGhi<>?',
                            [$xuong, $u['id']]
                        ),
                        'VALIDATION_ERROR',
                        'Xưởng chưa có chủ xưởng khác đang hoạt động để phê duyệt.'
                    );
                }
                self::ghi(
                    'UPDATE DotKiemKe' .
                        ' SET NgoaiLeTrangThai=?,NgoaiLeCachXuLy=?,NgoaiLeMaXuong=?,NgoaiLeNguoiXuLy=?,' .
                        'PhienBan=PhienBan+1' .
                        ' WHERE MaBanGhi=?',
                    [$trang_thai, $mo_ta, $xuong, $u['id'], chuoi_js($ma)]
                );
                if ($gui_duyet) {
                    self::ghi(
                        'INSERT INTO ThongBao(MaNguoiDung,TieuDeThongBao,NoiDung,LoaiTaiNguyen,MaTaiNguyen,' .
                            'KhoaThongBao)' .
                            " SELECT DISTINCT u.MaBanGhi,?,?,'minute-exceptions',?,?" .
                            ' FROM NguoiDungXuong wu' .
                            ' JOIN NguoiDung u ON u.MaBanGhi=wu.MaNguoiDung' .
                            ' JOIN NguoiDungVaiTro ur ON ur.MaNguoiDung=u.MaBanGhi' .
                            ' JOIN VaiTro ro ON ro.MaBanGhi=ur.MaVaiTro' .
                            " WHERE wu.MaXuong=? AND u.TrangThai='ACTIVE' AND ro.Ma='WORKSHOP_OWNER'" .
                            ' AND u.MaBanGhi<>?' .
                            ' ON DUPLICATE KEY UPDATE MaBanGhi=ThongBao.MaBanGhi',
                        [
                            'Đề xuất xử lý ngoại lệ ' . $r['code'],
                            $mo_ta,
                            chuoi_js($ma),
                            'minute-exception-' . chuoi_js($ma) . '-proposal-' . $r['version'],
                            $xuong,
                            $u['id']
                        ]
                    );
                }
            }
            self::ghi(
                'INSERT INTO NhatKyHeThong(MaNguoiThucHien,LoaiTaiNguyen,MaTaiNguyen,HanhDong,' .
                    'DuLieuSau,MaYeuCau)' .
                    " VALUES (?,'minute-exceptions',?,?,?,?)",
                [
                    $u['id'],
                    chuoi_js($ma),
                    strtoupper($viec),
                    ma_hoa_json([
                        'status' => $trang_thai,
                        'description' => $mo_ta,
                        'workshop_id' => dau_tien($xuong, $r['NgoaiLeMaXuong'])
                    ]),
                    ma_yeu_cau()
                ]
            );
        });
        return self::chi_tiet($u, $ma);
    }

    /** Danh sách gồm ngoại lệ biên bản ("LOT-…") và đề xuất xử lý ngoại lệ; chủ xưởng chỉ thấy của xưởng mình. */
    public static function danh_sach(array $u, array $q = []): array
    {
        kiem_vai_tro($u, self::VAI_TRO);
        chi_cac_truong($q, ['page', 'per_page', 'q', 'status', 'sort']);
        $p = phan_trang($q);
        $ts = [];
        $chi_xuong = !array_intersect(['DIRECTOR', 'WAREHOUSE_MANAGER'], $u['roles']);
        $ma = $u['workshop_ids'];
        $pham_vi = '';
        $pham_vi_de_xuat = '';
        if ($chi_xuong) {
            $pham_vi = $ma ? ' AND s.NgoaiLeMaXuong IN (' . self::dau_hoi($ma) . ')' : ' AND 1=0';
            array_push($ts, ...$ma);
            $pham_vi_de_xuat = $ma ? ' WHERE p.MaXuong IN (' . self::dau_hoi($ma) . ')' : ' WHERE 1=0';
            array_push($ts, ...$ma);
        }
        $goc =
            " FROM (SELECT CONCAT('LOT-',s.MaBanGhi) AS MaBanGhi,s.MaBanGhi AS sort_id," .
            "CONCAT('NL-',s.Ma) AS Ma,s.NgoaiLeTrangThai AS TrangThai" .
            ' FROM DotKiemKe s' .
            " WHERE s.BienBanTrangThai='SUBMITTED' AND s.NgoaiLeMoTa IS NOT NULL" .
            $pham_vi .
            ' UNION ALL' .
            ' SELECT CAST(p.MaBanGhi AS CHAR) AS MaBanGhi,p.MaBanGhi AS sort_id,p.Ma,p.TrangThai' .
            ' FROM BanDeXuatXuLyNgoaiLe p' .
            $pham_vi_de_xuat .
            ') exceptions WHERE 1=1';
        if (co_gia_tri($q['q'] ?? null)) {
            kiem_chu($q['q'], 'q', 150);
            $goc .= ' AND Ma LIKE ?';
            $ts[] = '%' . $q['q'] . '%';
        }
        if (co_gia_tri($q['status'] ?? null)) {
            $goc .= ' AND TrangThai=?';
            $ts[] = $q['status'];
        }
        $tong = (int) self::mot('SELECT COUNT(*) AS total' . $goc, $ts)['total'];
        $dong = self::tat_ca(
            'SELECT MaBanGhi' . $goc . ' ORDER BY sort_id DESC,MaBanGhi DESC LIMIT ? OFFSET ?',
            array_merge($ts, [$p['per_page'], $p['offset']])
        );
        return [
            'data' => array_map(fn($r) => XuLyNgoaiLeModel::chi_tiet($u, $r['id']), $dong),
            'meta' => array_merge($p, ['total' => $tong, 'total_pages' => (int) ceil($tong / $p['per_page'])])
        ];
    }
}
