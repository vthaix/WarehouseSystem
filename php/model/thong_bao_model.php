<?php
// =============================================================================
// THÔNG BÁO (bảng ThongBao) — danh sách, chi tiết, đánh dấu đã đọc,
// và số thông báo chưa đọc theo từng chứng từ (để tô đậm dòng có cập nhật mới).
// =============================================================================

class ThongBaoModel extends ModelCoSo
{
    /** Thông báo của người dùng, mới nhất trước; unread_only=true chỉ lấy chưa đọc. */
    public static function danh_sach(array $u, array $q = []): array
    {
        $trang = phan_trang($q);
        $chua_doc = ($q['unread_only'] ?? null) === 'true' ? ' AND NgayDoc IS NULL' : '';
        $tong = (int) self::mot('SELECT COUNT(*) AS total FROM ThongBao WHERE MaNguoiDung = ?' . $chua_doc, [
            $u['id']
        ])['total'];
        $dong = self::tat_ca(
            'SELECT *,TieuDeThongBao AS title FROM ThongBao WHERE MaNguoiDung = ?' .
                $chua_doc .
                ' ORDER BY MaBanGhi DESC LIMIT ? OFFSET ?',
            [$u['id'], $trang['per_page'], $trang['offset']]
        );
        return [
            'data' => array_map([self::class, 'trinh_bay'], $dong),
            'meta' => [
                'page' => $trang['page'],
                'per_page' => $trang['per_page'],
                'total' => $tong,
                'total_pages' => (int) ceil($tong / $trang['per_page'])
            ]
        ];
    }

    public static function lay(array $u, $ma): array
    {
        $dong = self::mot(
            'SELECT *,TieuDeThongBao AS title' . ' FROM ThongBao' . ' WHERE MaBanGhi = ? AND MaNguoiDung = ?',
            [(string) $ma, $u['id']]
        );
        loi(!$dong, 'NOT_FOUND', 'Không tìm thấy thông báo.', 404);
        return self::trinh_bay($dong);
    }

    public static function doc(array $u, $ma): array
    {
        self::lay($u, $ma);
        self::ghi(
            'UPDATE ThongBao' .
                ' SET NgayDoc = COALESCE(NgayDoc, UTC_TIMESTAMP(6))' .
                ' WHERE MaBanGhi = ? AND MaNguoiDung = ?',
            [(string) $ma, $u['id']]
        );
        return self::lay($u, $ma);
    }

    /** Các chứng từ có thông báo chưa đọc, kèm số thông báo. */
    public static function cap_nhat_moi(array $u): array
    {
        $dong = self::tat_ca(
            'SELECT LoaiTaiNguyen,MaTaiNguyen,MAX(NgayTao) AS created_at,COUNT(*) AS total' .
                ' FROM ThongBao' .
                ' WHERE MaNguoiDung=? AND NgayDoc IS NULL' .
                ' GROUP BY LoaiTaiNguyen,MaTaiNguyen',
            [$u['id']]
        );
        return array_map(
            fn($r) => array_merge($r, [
                'resource_id' => (string) $r['resource_id'],
                'total' => (int) $r['total']
            ]),
            $dong
        );
    }

    /** Mở một chứng từ: mọi thông báo của chứng từ đó được tính là đã xem. */
    public static function da_xem(array $u, $du_lieu): array
    {
        chi_cac_truong($du_lieu, ['resource_type', 'resource_id']);
        $loai = $du_lieu['resource_type'] ?? null;
        $ma = $du_lieu['resource_id'] ?? null;
        loi(
            !is_string($loai) ||
                !preg_match('/^([a-z]+-?)+$/', $loai) ||
                !(is_string($ma) || is_int($ma)) ||
                !preg_match('/^\d+$/', (string) $ma),
            'VALIDATION_ERROR',
            'Chứng từ không hợp lệ.'
        );
        self::ghi(
            'UPDATE ThongBao' .
                ' SET NgayDoc=COALESCE(NgayDoc,UTC_TIMESTAMP(6))' .
                ' WHERE MaNguoiDung=? AND LoaiTaiNguyen=? AND MaTaiNguyen=?',
            [$u['id'], $loai, (string) $ma]
        );
        return ['seen' => true];
    }

    private static function trinh_bay(array $r): array
    {
        return array_merge($r, [
            'id' => (string) $r['id'],
            'user_id' => (string) $r['user_id'],
            'actions' => []
        ]);
    }
}
