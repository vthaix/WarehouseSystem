<?php
// =============================================================================
// NGUỒN CỦA YÊU CẦU NHẬP/XUẤT KHO (UC-23) — giống src/modules/stock-requests/request-sources.js,
// request-workflow.js và sale-readiness.js của bản Node.
//
// Mục đích (purpose) của yêu cầu cho biết hàng lấy theo chứng từ nào, tối đa bao nhiêu:
//   PURCHASE_RECEIPT   Nhập nguyên vật liệu   theo đơn mua hàng          (không vượt lượng QC đạt)
//   PRODUCTION_ISSUE   Xuất nguyên vật liệu   theo báo cáo nhu cầu, hoặc theo KHSX (chế độ PLAN)
//   PRODUCTION_RECEIPT Nhập thành phẩm        theo báo cáo thành phẩm, hoặc chủ xưởng tự nhập (MANUAL)
//   SALE_ISSUE         Xuất thành phẩm bán    theo kế hoạch bán (đã hoàn tất sản xuất, tới ngày giao)
//   MATERIAL_PURCHASE  Đề nghị mua nguyên vật liệu (không qua kho): phần thiếu = cần dùng - đang có
// =============================================================================

class NguonYeuCauKhoModel extends ModelCoSo
{
    /** Mỗi nguồn: loại (IN/OUT/PROCUREMENT), trường lưu mã nguồn, trạng thái nguồn cho phép. */
    public const MUC_DICH = [
        'PURCHASE_RECEIPT' => [
            'type' => 'IN',
            'field' => 'purchase_order_id',
            'states' => ['PENDING', 'PARTIALLY_RECEIVED']
        ],
        'SALE_ISSUE' => [
            'type' => 'OUT',
            'field' => 'business_plan_id',
            'states' => ['APPROVED', 'IN_PROGRESS']
        ],
        'PRODUCTION_ISSUE' => ['type' => 'OUT', 'field' => 'production_report_id', 'states' => ['SUBMITTED']],
        'PRODUCTION_RECEIPT' => [
            'type' => 'IN',
            'field' => 'production_report_id',
            'states' => ['SUBMITTED']
        ],
        'MATERIAL_PURCHASE' => [
            'type' => 'PROCUREMENT',
            'field' => 'production_report_id',
            'states' => ['SUBMITTED']
        ]
    ];
    /** Xuất nguyên vật liệu theo định mức của KHSX đã duyệt. */
    private const XUAT_THEO_KH = [
        'type' => 'OUT',
        'field' => 'production_plan_id',
        'states' => ['APPROVED', 'IN_PROGRESS'],
        'nguon' => 'PLAN'
    ];
    /** Chủ xưởng tự nhập thành phẩm từng phần. */
    private const NHAP_THU_CONG = [
        'type' => 'IN',
        'field' => 'production_plan_id',
        'states' => ['APPROVED', 'IN_PROGRESS', 'COMPLETED'],
        'nguon' => 'MANUAL'
    ];
    /** Tiền tố mã yêu cầu, ví dụ YC-NHAP-NVL-AHTOR-001. */
    public const TIEN_TO = [
        'PURCHASE_RECEIPT' => 'YC-NHAP-NVL',
        'PRODUCTION_ISSUE' => 'YC-XUAT-NVL',
        'PRODUCTION_RECEIPT' => 'YC-NHAP-TP',
        'SALE_ISSUE' => 'YC-XUAT-TP',
        'MATERIAL_PURCHASE' => 'YC-MUA-NVL'
    ];
    /** Trường mã nguồn → cột trên PhieuYeuCauNhapXuat. */
    public const COT_NGUON = [
        'purchase_order_id' => 'MaDonMuaHang',
        'business_plan_id' => 'MaKeHoachKinhDoanh',
        'production_plan_id' => 'MaKeHoachSanXuat',
        'production_report_id' => 'MaBaoCaoSanXuat'
    ];

    public static function dinh_nghia($muc_dich, $che_do = 'REPORT'): ?array
    {
        if ($muc_dich === 'PRODUCTION_RECEIPT' && $che_do === 'MANUAL') {
            return self::NHAP_THU_CONG;
        }
        if ($muc_dich === 'PRODUCTION_ISSUE' && $che_do === 'PLAN') {
            return self::XUAT_THEO_KH;
        }
        return is_string($muc_dich) ? self::MUC_DICH[$muc_dich] ?? null : null;
    }

    /** Dòng chứng từ nguồn (khóa) theo mục đích. */
    private static function doc_nguon($muc_dich, array $dn, $ma): ?array
    {
        if (isset($dn['nguon'])) {
            return self::mot('SELECT * FROM KeHoachSanXuat WHERE MaBanGhi=? FOR UPDATE', [$ma]);
        }
        return match ($muc_dich) {
            'PURCHASE_RECEIPT' => self::mot('SELECT * FROM DonMuaHang WHERE MaBanGhi=? FOR UPDATE', [$ma]),
            'SALE_ISSUE' => self::mot('SELECT * FROM KeHoachMuaBan WHERE MaBanGhi=? FOR UPDATE', [$ma]),
            'PRODUCTION_RECEIPT' => self::mot(
                'SELECT ' .
                    BaoCaoThanhPhamModel::COT .
                    ' FROM BanBaoCaoSanXuat r' .
                    " WHERE r.LoaiBaoCao='THANH_PHAM' AND r.MaBanGhi=? FOR UPDATE",
                [$ma]
            ),
            default => self::mot(
                'SELECT ' .
                    BaoCaoSanXuatModel::COT .
                    " FROM BanBaoCaoSanXuat r WHERE r.LoaiBaoCao='SAN_XUAT' AND r.MaBanGhi=? FOR UPDATE",
                [$ma]
            )
        };
    }

    /**
     * Khóa và kiểm tra chứng từ nguồn rồi tính lượng tối đa còn được yêu cầu cho từng mặt hàng.
     * Trả về ['definition' => …, 'source' => dòng nguồn, 'limits' => [mã mặt hàng => lượng (1/1000)]].
     */
    public static function nap($muc_dich, $ma, $ma_xuong, $che_do = 'REPORT'): array
    {
        $dn = self::dinh_nghia($muc_dich, $che_do);
        loi(!$dn || !la_ma($ma), 'VALIDATION_ERROR', 'Nguồn yêu cầu không hợp lệ.');
        $nguon = self::doc_nguon($muc_dich, $dn, chuoi_js($ma));
        loi(
            !$nguon || !in_array($nguon['status'], $dn['states'], true),
            'INVALID_STATE',
            'Nguồn chưa sẵn sàng hoặc đã hoàn tất.',
            409
        );
        loi(
            in_array($muc_dich, ['PRODUCTION_ISSUE', 'MATERIAL_PURCHASE'], true) &&
                $che_do !== 'PLAN' &&
                ($nguon['report_purpose'] ?? null) !== 'NHU_CAU',
            'INVALID_STATE',
            'Báo cáo tiến độ/sự cố không phải nguồn nhu cầu nguyên vật liệu.',
            409
        );
        if (isset($dn['nguon'])) {
            $nguon['production_plan_id'] = $nguon['id'];
        }
        $xuong = self::xuong_cua_nguon($muc_dich, $nguon);
        loi(
            co_gia_tri($xuong) && chuoi_js($xuong) !== chuoi_js($ma_xuong),
            'VALIDATION_ERROR',
            'Xưởng không khớp nguồn.'
        );
        if ($muc_dich === 'SALE_ISSUE') {
            loi($nguon['type'] !== 'SALE', 'VALIDATION_ERROR', 'Kế hoạch phải là kế hoạch bán.');
            self::san_sang_ban($nguon['id'], $ma_xuong);
        }
        return [
            'definition' => $dn,
            'source' => $nguon,
            'limits' => self::gioi_han($muc_dich, $che_do, $dn, $nguon, chuoi_js($ma))
        ];
    }

    private static function xuong_cua_nguon($muc_dich, array $nguon)
    {
        if (in_array($muc_dich, ['PRODUCTION_ISSUE', 'PRODUCTION_RECEIPT', 'MATERIAL_PURCHASE'], true)) {
            return self::mot('SELECT p.MaXuong FROM KeHoachSanXuat p WHERE p.MaBanGhi=? FOR UPDATE', [
                chuoi_js($nguon['production_plan_id'] ?? null)
            ])['workshop_id'] ?? null;
        }
        if ($muc_dich === 'PURCHASE_RECEIPT') {
            $r = self::mot(
                'SELECT COALESCE(ps.MaXuong,r.MaXuong,s.MaXuong) AS MaXuong' .
                    ' FROM KeHoachMuaBan p' .
                    ' LEFT JOIN BanBaoCaoSanXuat pr ON pr.MaBanGhi=p.MaBaoCaoSanXuat' .
                    " AND pr.LoaiBaoCao='SAN_XUAT'" .
                    ' LEFT JOIN KeHoachSanXuat ps ON ps.MaBanGhi=pr.MaKeHoachSanXuat' .
                    ' LEFT JOIN PhieuYeuCauNhapXuat r ON r.MaBanGhi=p.MaYeuCauNguon' .
                    ' LEFT JOIN KeHoachSanXuat s ON s.MaBanGhi=p.MaKeHoachSanXuat' .
                    ' WHERE p.MaBanGhi=?',
                [$nguon['business_plan_id'] === null ? null : (string) $nguon['business_plan_id']]
            );
            return dau_tien($r['workshop_id'] ?? null, null);
        }
        return null;
    }

    /** Lượng tối đa theo mặt hàng (giống limitsOf()). */
    private static function gioi_han($muc_dich, $che_do, array $dn, array $nguon, string $ma): array
    {
        $che_do_nguon = $dn['nguon'] ?? null;
        $dong = match (true) {
            $che_do_nguon === 'PLAN' => self::tat_ca(
                'SELECT MaMatHang,SoLuongCan AS SoLuong' .
                    ' FROM ChiTietKeHoachSanXuat' .
                    " WHERE LoaiChiTiet='NGUYEN_VAT_LIEU' AND MaKeHoachSanXuat=?",
                [$ma]
            ),
            $che_do_nguon === 'MANUAL' => self::tat_ca(
                'SELECT MaMatHang,SoLuong AS SoLuong' .
                    ' FROM ChiTietKeHoachSanXuat' .
                    " WHERE LoaiChiTiet='THANH_PHAM' AND MaKeHoachSanXuat=?",
                [$ma]
            ),
            $muc_dich === 'PURCHASE_RECEIPT' => self::tat_ca(
                'SELECT MaMatHang,SoLuong AS SoLuong FROM ChiTietDonMuaHang WHERE MaDonMuaHang=?',
                [$ma]
            ),
            $muc_dich === 'SALE_ISSUE' => self::tat_ca(
                'SELECT MaMatHang,SoLuong AS SoLuong' .
                    ' FROM ChiTietKeHoachMuaBan' .
                    ' WHERE MaKeHoachKinhDoanh=?',
                [$ma]
            ),
            $muc_dich === 'PRODUCTION_RECEIPT' => self::tat_ca(
                'SELECT MaMatHang,SoLuong AS SoLuong' .
                    ' FROM ChiTietBaoCaoSanXuat' .
                    " WHERE MaBaoCaoSanXuat=? AND LoaiChiTiet='THANH_PHAM'",
                [$ma]
            ),
            $muc_dich === 'MATERIAL_PURCHASE' => self::tat_ca(
                'SELECT MaMatHang,SoLuongCan AS SoLuong,SoLuongHienCo' .
                    ' FROM ChiTietBaoCaoSanXuat' .
                    " WHERE LoaiChiTiet='NHU_CAU' AND MaBaoCaoSanXuat=?",
                [$ma]
            ),
            default => self::tat_ca(
                'SELECT MaMatHang,SoLuongCan AS SoLuong' .
                    ' FROM ChiTietBaoCaoSanXuat' .
                    " WHERE LoaiChiTiet='NHU_CAU' AND MaBaoCaoSanXuat=?",
                [$ma]
            )
        };
        $toi_da = [];
        foreach ($dong as $l) {
            $toi_da[(string) $l['item_id']] =
                $muc_dich === 'MATERIAL_PURCHASE'
                    ? so_luong(chuoi_js($l['quantity'])) - so_luong(chuoi_js($l['available_quantity']), false)
                    : so_luong(chuoi_js($l['quantity']));
        }
        if (
            $muc_dich === 'PURCHASE_RECEIPT' ||
            ($muc_dich === 'PRODUCTION_RECEIPT' && ($nguon['KieuThanhPham'] ?? null) === 'PART')
        ) {
            $ghi_nhan =
                'JOIN ChiTietKetQuaKiemTraQCAC q ON q.MaChiTietLo=l.MaBanGhi' .
                ' JOIN KetQuaKiemTraQCAC qi ON qi.MaBanGhi=q.MaPhieuKiemTraChatLuong' .
                " AND qi.TrangThai='RECORDED'";
            $dat = [];
            foreach (
                self::tat_ca(
                    $muc_dich === 'PURCHASE_RECEIPT'
                        ? 'SELECT l.MaMatHang,SUM(q.SoLuongDat) AS SoLuong FROM ChiTietLo l ' .
                            $ghi_nhan .
                            ' JOIN ChiTietDonMuaHang p ON p.MaBanGhi=l.MaChiTietDonMuaHang' .
                            ' WHERE p.MaDonMuaHang=?' .
                            ' GROUP BY l.MaMatHang'
                        : 'SELECT l.MaMatHang,SUM(q.SoLuongDat) AS SoLuong' .
                            ' FROM ChiTietLoBaoCaoSanXuat o' .
                            ' JOIN ChiTietLo l ON l.MaBanGhi=o.MaChiTietLo ' .
                            $ghi_nhan .
                            ' WHERE o.MaBaoCaoThanhPham=? GROUP BY l.MaMatHang',
                    [$ma]
                )
                as $r
            ) {
                $dat[(string) $r['item_id']] = so_luong((string) $r['quantity'], false);
            }
            foreach ($toi_da as $k => $sl) {
                $toi_da[$k] = min($dat[$k] ?? 0, $sl);
            }
        }
        if ($che_do_nguon === 'PLAN') {
            $da_bao = self::tat_ca(
                'SELECT l.MaMatHang,l.SoLuongCan' .
                    ' FROM ChiTietBaoCaoSanXuat l' .
                    " JOIN BanBaoCaoSanXuat r ON r.MaBanGhi=l.MaBaoCaoSanXuat AND r.LoaiBaoCao='SAN_XUAT'" .
                    " WHERE l.LoaiChiTiet='NHU_CAU' AND r.MaKeHoachSanXuat=? AND r.TrangThai='SUBMITTED'",
                [$ma]
            );
            if ($da_bao) {
                $can = [];
                foreach ($da_bao as $l) {
                    $can[(string) $l['item_id']] = so_luong((string) $l['required_quantity']);
                }
                foreach ($toi_da as $k => $sl) {
                    $toi_da[$k] = array_key_exists($k, $can) ? min($can[$k], $sl) : 0;
                }
            }
        }
        return $toi_da;
    }

    /**
     * Kế hoạch bán đủ điều kiện xuất: đã gửi báo cáo tổng kết (hoàn tất sản xuất), KHSX đã xong,
     * đã tới ngày giao của đơn khách và thuộc đúng xưởng (giống saleReadiness()).
     */
    public static function san_sang_ban($ma_kh_ban, $ma_xuong): array
    {
        $r = self::mot(
            "SELECT r.TrangThai AS report_status,CASE WHEN r.KieuThanhPham='PART'" .
                ' AND EXISTS(SELECT 1' .
                ' FROM BanBaoCaoSanXuat final' .
                " WHERE final.LoaiBaoCao='THANH_PHAM' AND final.MaKeHoachSanXuat=r.MaKeHoachSanXuat" .
                ' AND final.XacNhanHoanTat=1' .
                " AND final.TrangThai='SUBMITTED') THEN 1 ELSE r.XacNhanHoanTat END AS production_completed," .
                'p.TrangThai AS production_status,p.MaXuong,o.NgayGiaoChamNhat' .
                ' FROM KeHoachMuaBan b' .
                ' JOIN BanBaoCaoSanXuat r ON r.MaBanGhi=b.MaBaoCaoThanhPham' .
                " AND r.LoaiBaoCao='THANH_PHAM'" .
                ' JOIN KeHoachSanXuat p ON p.MaBanGhi=r.MaKeHoachSanXuat' .
                ' JOIN DonHang o ON o.MaBanGhi=b.MaDonHang' .
                " WHERE b.MaBanGhi=? AND b.Kieu='SALE' AND b.TrangThai IN ('APPROVED','IN_PROGRESS')" .
                ' AND p.MaDonHang=o.MaBanGhi FOR UPDATE',
            [chuoi_js($ma_kh_ban)]
        );
        self::kiem_san_sang_ban($r);
        loi(
            chuoi_js($r['workshop_id']) !== chuoi_js($ma_xuong),
            'FORBIDDEN',
            'Kế hoạch bán không thuộc xưởng nhận yêu cầu.',
            403
        );
        return $r;
    }

    public static function kiem_san_sang_ban(?array $r): void
    {
        loi(
            !$r ||
                $r['report_status'] !== 'SUBMITTED' ||
                (int) $r['production_completed'] !== 1 ||
                $r['production_status'] !== 'COMPLETED',
            'PRODUCTION_NOT_COMPLETED',
            'Chỉ xuất thành phẩm sau khi hoàn tất sản xuất và gửi báo cáo tổng kết.',
            409
        );
        $ngay = (string) (phan_ngay($r['latest_delivery_date']) ?? '');
        $hop_le = preg_match('/^\d{4}-\d{2}-\d{2}$/', $ngay) === 1;
        loi(
            !$hop_le || $ngay > hom_nay(),
            'DELIVERY_NOT_DUE',
            'Chưa đến ngày giao hàng của đơn khách' .
                ($hop_le ? ' (' . implode('/', array_reverse(explode('-', $ngay))) . ')' : '') .
                '. Chỉ xuất từ ngày giao đã ghi trên đơn.',
            409
        );
    }

    // ------------------------------------------------- ngày giờ thực hiện (request-workflow)

    /**
     * "2026-12-01T08:00:00+07:00" → mili giây (giống time-rules.timestamp): ngày giờ hợp lệ, có múi giờ, không ở tương lai…
     * (ngày phần đầu không được sau hôm nay theo C.date mặc định).
     */
    public static function thoi_diem($v, string $truong): int
    {
        $khop =
            is_string($v) &&
            preg_match(
                '/^(\d{4}-\d{2}-\d{2})T(\d{2}):(\d{2})(?::(\d{2})(?:\.(\d{1,6}))?)?(Z|[+-]\d{2}:\d{2})$/',
                $v,
                $m
            );
        loi(!$khop, 'VALIDATION_ERROR', 'Ngày giờ phải hợp lệ và có múi giờ.', 422, [
            $truong => ['Kiểm tra ngày giờ']
        ]);
        kiem_ngay($m[1], $truong);
        $lech = $m[6] === 'Z' ? '00:00' : substr($m[6], 1);
        [$gio_lech, $phut_lech] = array_map('intval', explode(':', $lech));
        loi(
            (int) $m[2] > 23 ||
                (int) $m[3] > 59 ||
                (int) ($m[4] ?? 0) > 59 ||
                $gio_lech > 14 ||
                $phut_lech > 59 ||
                ($gio_lech === 14 && $phut_lech !== 0),
            'VALIDATION_ERROR',
            'Ngày giờ không hợp lệ.',
            422,
            [$truong => ['Kiểm tra ngày giờ']]
        );
        $giay = gmmktime(
            (int) $m[2],
            (int) $m[3],
            (int) ($m[4] ?? 0),
            (int) substr($m[1], 5, 2),
            (int) substr($m[1], 8, 2),
            (int) substr($m[1], 0, 4)
        );
        $dau = $m[6] === 'Z' ? 0 : ($m[6][0] === '-' ? -1 : 1);
        return ($giay - $dau * ($gio_lech * 3600 + $phut_lech * 60)) * 1000 +
            (int) substr(str_pad($m[5] ?? '', 3, '0'), 0, 3);
    }

    /**
     * Ngày giờ thực hiện yêu cầu (mili giây). Có requested_at thì dùng giờ đó (phải có múi giờ);
     * chỉ đổi ngày thì lấy 8:00 sáng giờ Việt Nam; không đổi thì giữ giờ cũ. Phải cùng ngày yêu cầu, không ở quá khứ.
     */
    public static function ngay_gio_thuc_hien(array $b, ?array $hien_co = null): int
    {
        $ngay = dau_tien(
            $b['requested_date'] ?? null,
            $hien_co ? phan_ngay($hien_co['requested_date']) : null
        );
        $chu = dau_tien(
            $b['requested_at'] ?? null,
            co_gia_tri($b['requested_date'] ?? null)
                ? $ngay . 'T08:00:00+07:00'
                : dau_tien($hien_co['ThoiDiemThucHien'] ?? null, chuoi_js($ngay) . 'T08:00:00+07:00')
        );
        $ms = self::thoi_diem($chu, 'requested_at');
        $co_mui_gio =
            is_string($b['requested_at'] ?? null) && preg_match('/(Z|[+-]\d\d:\d\d)$/', $b['requested_at']);
        loi(
            array_key_exists('requested_at', $b) && !$co_mui_gio,
            'VALIDATION_ERROR',
            'Ngày giờ thực hiện không hợp lệ.'
        );
        $ngay_vn = gmdate('Y-m-d', intdiv($ms + 7 * 3600000, 1000));
        loi($ngay_vn !== chuoi_js($ngay), 'VALIDATION_ERROR', 'Ngày giờ thực hiện phải cùng ngày yêu cầu.');
        kiem_ngay($ngay_vn, 'requested_at', true);
        return $ms;
    }

    /** Mili giây → giá trị ghi vào cột DATETIME (UTC, như thư viện mysql2 ghi đối tượng Date). */
    public static function cot_ngay_gio(int $ms): string
    {
        return gmdate('Y-m-d H:i:s', intdiv($ms, 1000)) .
            '.' .
            str_pad((string) ($ms % 1000), 3, '0', STR_PAD_LEFT);
    }

    // ------------------------------------------------------- lựa chọn trên form (options/resolve)

    /** Cột id / *_id đổi sang chuỗi. */
    private static function chuan_ma(array $dong): array
    {
        return array_map(function ($r) {
            foreach ($r as $k => $v) {
                if (($k === 'id' || str_ends_with($k, '_id')) && $v !== null) {
                    $r[$k] = (string) $v;
                }
            }
            return $r;
        }, $dong);
    }

    /** Nguồn chủ xưởng chọn được trên form yêu cầu, trong các xưởng của mình (stock-request-workflow-sources). */
    public static function lua_chon(array $u): array
    {
        kiem_vai_tro($u, ['WORKSHOP_OWNER']);
        $ma = array_map('strval', $u['workshop_ids'] ?? []);
        if (!$ma) {
            return [
                'workshops' => [],
                'purchase_plans' => [],
                'production_plans' => [],
                'finished_reports' => [],
                'sale_plans' => []
            ];
        }
        $o = self::dau_hoi($ma);
        $xuong_mua = 'COALESCE(ps.MaXuong,r.MaXuong,s.MaXuong)';
        $don_truc_tiep = self::tat_ca(
            'SELECT MaBanGhi,Ma' .
                ' FROM DonMuaHang' .
                " WHERE MaKeHoachKinhDoanh IS NULL AND TrangThai IN ('PENDING','PARTIALLY_RECEIVED')" .
                ' ORDER BY MaBanGhi DESC' .
                ' LIMIT 100'
        );
        return [
            'workshops' => self::chuan_ma(
                self::tat_ca(
                    'SELECT MaBanGhi,Ma,Ten' .
                        ' FROM Xuong' .
                        " WHERE ConHoatDong=1 AND MaBanGhi IN ($o) ORDER BY Ten",
                    $ma
                )
            ),
            'purchase_plans' => array_merge(
                self::chuan_ma(
                    self::tat_ca(
                        "SELECT b.MaBanGhi,b.Ma,p.MaBanGhi AS MaDonMuaHang,p.Ma AS purchase_order_code,$xuong_mua AS MaXuong" .
                            ' FROM KeHoachMuaBan b' .
                            ' JOIN DonMuaHang p ON p.MaKeHoachKinhDoanh=b.MaBanGhi' .
                            ' LEFT JOIN BanBaoCaoSanXuat pr ON pr.MaBanGhi=b.MaBaoCaoSanXuat' .
                            " AND pr.LoaiBaoCao='SAN_XUAT'" .
                            ' LEFT JOIN KeHoachSanXuat ps ON ps.MaBanGhi=pr.MaKeHoachSanXuat' .
                            ' LEFT JOIN PhieuYeuCauNhapXuat r ON r.MaBanGhi=b.MaYeuCauNguon' .
                            ' LEFT JOIN KeHoachSanXuat s ON s.MaBanGhi=b.MaKeHoachSanXuat' .
                            " WHERE b.Kieu='PURCHASE' AND b.TrangThai IN ('APPROVED','IN_PROGRESS','COMPLETED')" .
                            " AND p.TrangThai IN ('PENDING','PARTIALLY_RECEIVED') AND ($xuong_mua IS NULL OR $xuong_mua IN ($o)) ORDER BY b.MaBanGhi DESC LIMIT 200",
                        $ma
                    )
                ),
                array_map(
                    fn($d) => [
                        'id' => 'ORDER:' . $d['id'],
                        'code' => 'Đơn mua trực tiếp · ' . $d['code'],
                        'purchase_order_id' => (string) $d['id'],
                        'workshop_id' => null
                    ],
                    $don_truc_tiep
                )
            ),
            'production_plans' => self::chuan_ma(
                self::tat_ca(
                    'SELECT MaBanGhi,Ma,MaXuong,TrangThai' .
                        ' FROM KeHoachSanXuat' .
                        " WHERE MaXuong IN ($o) AND TrangThai IN ('APPROVED','IN_PROGRESS','COMPLETED') ORDER BY MaBanGhi DESC LIMIT 200",
                    $ma
                )
            ),
            'finished_reports' => self::chuan_ma(
                self::tat_ca(
                    'SELECT r.MaBanGhi,r.Ma,r.MaKeHoachSanXuat,p.MaXuong' .
                        ' FROM BanBaoCaoSanXuat r' .
                        ' JOIN KeHoachSanXuat p ON p.MaBanGhi=r.MaKeHoachSanXuat' .
                        " WHERE r.LoaiBaoCao='THANH_PHAM' AND p.MaXuong IN ($o) AND r.TrangThai='SUBMITTED' ORDER BY r.MaBanGhi DESC LIMIT 200",
                    $ma
                )
            ),
            'sale_plans' => self::chuan_ma(
                self::tat_ca(
                    'SELECT b.MaBanGhi,b.Ma,r.MaKeHoachSanXuat,p.MaXuong' .
                        ' FROM KeHoachMuaBan b' .
                        ' JOIN BanBaoCaoSanXuat r ON r.MaBanGhi=b.MaBaoCaoThanhPham' .
                        " AND r.LoaiBaoCao='THANH_PHAM'" .
                        ' JOIN KeHoachSanXuat p ON p.MaBanGhi=r.MaKeHoachSanXuat' .
                        " WHERE b.Kieu='SALE' AND b.TrangThai IN ('APPROVED','IN_PROGRESS') AND p.MaXuong IN ($o) ORDER BY b.MaBanGhi DESC LIMIT 200",
                    $ma
                )
            )
        ];
    }

    /** Đổi lựa chọn trên form (workflow_source_id) thành trường nguồn cụ thể của yêu cầu (giống resolve()). */
    public static function quy_doi(array $u, $muc_dich, $ma_nguon, $ma_xuong, $ma_kh_ban): array
    {
        kiem_vai_tro($u, ['WORKSHOP_OWNER']);
        $don_truc_tiep =
            $muc_dich === 'PURCHASE_RECEIPT' && preg_match('/^ORDER:[1-9]\d*$/', chuoi_js($ma_nguon));
        loi(
            (!la_ma($ma_nguon) && !$don_truc_tiep) ||
                !la_ma($ma_xuong) ||
                !in_array(chuoi_js($ma_xuong), array_map('strval', $u['workshop_ids'] ?? []), true),
            'FORBIDDEN',
            'Nguồn hoặc xưởng không hợp lệ.',
            403
        );
        $co_the = self::lua_chon($u);
        $xuong = chuoi_js($ma_xuong);
        $tim = function (array $ds, callable $dk) {
            foreach ($ds as $r) {
                if ($dk($r)) {
                    return $r;
                }
            }
            return null;
        };
        if ($muc_dich === 'PURCHASE_RECEIPT') {
            $kh = $tim($co_the['purchase_plans'], fn($p) => $p['id'] === chuoi_js($ma_nguon));
            loi(
                !$kh || (co_gia_tri($kh['workshop_id']) && $kh['workshop_id'] !== $xuong),
                'NOT_FOUND',
                'Kế hoạch mua chưa có đơn mua hợp lệ hoặc không thuộc xưởng.',
                404
            );
            return ['purchase_order_id' => $kh['purchase_order_id'], 'production_source_mode' => 'REPORT'];
        }
        if ($muc_dich === 'PRODUCTION_RECEIPT') {
            $bc = $tim(
                $co_the['finished_reports'],
                fn($r) => $r['id'] === chuoi_js($ma_nguon) && $r['workshop_id'] === $xuong
            );
            loi(!$bc, 'NOT_FOUND', 'Không tìm thấy báo cáo thành phẩm đã gửi của xưởng.', 404);
            return ['production_report_id' => $bc['id'], 'production_source_mode' => 'REPORT'];
        }
        $kh = $tim(
            $co_the['production_plans'],
            fn($p) => $p['id'] === chuoi_js($ma_nguon) && $p['workshop_id'] === $xuong
        );
        loi(!$kh, 'NOT_FOUND', 'Không tìm thấy KHSX thuộc xưởng.', 404);
        if ($muc_dich === 'PRODUCTION_ISSUE') {
            loi(
                $kh['status'] === 'COMPLETED',
                'INVALID_STATE',
                'KHSX đã hoàn tất, không xuất thêm nguyên vật liệu.',
                409
            );
            return ['production_plan_id' => $kh['id'], 'production_source_mode' => 'PLAN'];
        }
        loi($muc_dich !== 'SALE_ISSUE', 'VALIDATION_ERROR', 'Chọn đúng một trong bốn nhánh nhập/xuất.');
        $ban = array_values(
            array_filter($co_the['sale_plans'], fn($s) => $s['production_plan_id'] === $kh['id'])
        );
        $chon = co_gia_tri($ma_kh_ban)
            ? $tim($ban, fn($s) => $s['id'] === chuoi_js($ma_kh_ban))
            : (count($ban) === 1
                ? $ban[0]
                : null);
        loi(
            !$chon,
            'SOURCE_REQUIRED',
            $ban
                ? 'KHSX có nhiều kế hoạch bán: chọn kế hoạch bán cần giao.'
                : 'KHSX chưa có kế hoạch bán đã duyệt liên quan.',
            409
        );
        return ['business_plan_id' => $chon['id'], 'production_source_mode' => 'REPORT'];
    }

    /** Lô hàng của nguồn nhập (đơn mua hoặc báo cáo thành phẩm) kèm kết quả QC, để quản lý kho chọn khi phân công. */
    public static function lo_nguon(array $r): array
    {
        if (($r['purpose'] ?? null) === 'PURCHASE_RECEIPT') {
            $pham_vi =
                'l.MaChiTietDonMuaHang IN (SELECT MaBanGhi' .
                ' FROM ChiTietDonMuaHang' .
                ' WHERE MaDonMuaHang=?)';
            $tham_so = [($r['purchase_order_id'] ?? null) === null ? null : (string) $r['purchase_order_id']];
        } elseif (
            ($r['purpose'] ?? null) === 'PRODUCTION_RECEIPT' &&
            ($r['production_source_mode'] ?? null) !== 'MANUAL'
        ) {
            $pham_vi =
                'l.MaBanGhi IN (SELECT MaChiTietLo' .
                ' FROM ChiTietLoBaoCaoSanXuat' .
                ' WHERE MaBaoCaoThanhPham=?)';
            $tham_so = [
                ($r['production_report_id'] ?? null) === null ? null : (string) $r['production_report_id']
            ];
        } else {
            return [];
        }
        return array_map(
            fn($x) => array_merge($x, [
                'lot_id' => (string) $x['lot_id'],
                'item_id' => (string) $x['item_id']
            ]),
            self::tat_ca(
                'SELECT l.MaBanGhi AS MaChiTietLo,h.Ma AS lot_header_code,l.Ma AS lot_code,' .
                    'l.MaMatHang,i.Ten AS item_name,u.Ten AS unit,l.SoLuongNhan,l.TrangThaiKiemTra,' .
                    'q.SoLuongDat,q.SoLuongLoi' .
                    ' FROM ChiTietLo l' .
                    ' JOIN MatHang i ON i.MaBanGhi=l.MaMatHang' .
                    ' JOIN DonViTinh u ON u.MaBanGhi=i.MaDonViTinh' .
                    ' LEFT JOIN LoHang h ON h.MaBanGhi=l.MaLoHang' .
                    ' LEFT JOIN ChiTietKetQuaKiemTraQCAC q ON q.MaChiTietLo=l.MaBanGhi' .
                    ' WHERE ' .
                    $pham_vi .
                    ' ORDER BY l.MaBanGhi',
                $tham_so
            )
        );
    }
}
