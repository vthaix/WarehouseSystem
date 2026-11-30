<?php
// =============================================================================
// ẢNH ĐÍNH KÈM BÁO CÁO SẢN XUẤT (giống src/config/production-report-images.js)
//   Chủ xưởng tải ảnh lên → lưu ở view/anh_tai_len/bao_cao_san_xuat/<mã>.png kèm <mã>.png.json ghi người tải.
//   Ghi chú báo cáo chứa đường dẫn /images/production-reports/<mã>.png; tối đa 6 ảnh, chỉ dùng ảnh của chính mình
//   (hoặc ảnh đã có sẵn trong báo cáo). Xem ảnh qua /api/v1/production-reports/<báo cáo>/images/<mã> (phải xem được báo cáo).
// =============================================================================

class AnhBaoCaoModel extends ModelCoSo
{
    public static function thu_muc(): string
    {
        return __DIR__ . '/../view/anh_tai_len/bao_cao_san_xuat';
    }

    /** Tên các ảnh nhắc tới trong ghi chú. */
    public static function lien_ket($ghi_chu): array
    {
        preg_match_all(
            '/\/images\/production-reports\/([a-f0-9-]{36}\.(?:png|jpg|webp))/',
            is_string($ghi_chu) ? $ghi_chu : '',
            $m
        );
        return $m[1];
    }

    /** Ảnh trong ghi chú phải tồn tại và thuộc người lập báo cáo (hoặc đã có trong ghi chú cũ). */
    public static function kiem(array $u, $ghi_chu, $cu = ''): void
    {
        $ten = array_values(array_unique(self::lien_ket($ghi_chu)));
        loi(count($ten) > 6, 'VALIDATION_ERROR', 'Tối đa 6 ảnh trong một báo cáo.');
        foreach ($ten as $t) {
            loi(
                !AnhDanhMucModel::ten_hop_le($t) || !is_file(self::thu_muc() . '/' . $t),
                'VALIDATION_ERROR',
                'Ảnh báo cáo không tồn tại.'
            );
            loi(
                !is_file(self::thu_muc() . '/' . $t . '.json'),
                'VALIDATION_ERROR',
                'Ảnh báo cáo không hợp lệ.'
            );
            $thong_tin = json_decode(file_get_contents(self::thu_muc() . '/' . $t . '.json'), true);
            loi(
                chuoi_js($thong_tin['uploader_id'] ?? null) !== (string) $u['id'] &&
                    !in_array($t, self::lien_ket($cu), true),
                'FORBIDDEN',
                'Ảnh không thuộc người lập báo cáo.',
                403
            );
        }
    }

    /** Lưu ảnh tải lên; trả về đường dẫn để chèn vào ghi chú. */
    public static function luu(array $u, $b): array
    {
        [$byte, $duoi] = AnhDanhMucModel::giai_ma($b);
        $ten = uuid() . '.' . $duoi;
        if (!is_dir(self::thu_muc())) {
            mkdir(self::thu_muc(), 0775, true);
        }
        file_put_contents(self::thu_muc() . '/' . $ten, $byte, LOCK_EX);
        file_put_contents(
            self::thu_muc() . '/' . $ten . '.json',
            ma_hoa_json(['uploader_id' => $u['id']]),
            LOCK_EX
        );
        return ['image_path' => '/images/production-reports/' . $ten];
    }
}
