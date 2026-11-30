<?php
// =============================================================================
// ẢNH DANH MỤC / MẶT HÀNG
//   Ảnh mặt hàng có sẵn: /images/items/… (view/tai_nguyen/images/items).
//   Ảnh danh mục do quản lý kho tải lên: /images/categories/<mã>.png, lưu ở view/anh_tai_len/danh_muc,
//   chỉ người đã đăng nhập mới xem được (giống src/config/category-images.js, item-images.js).
// =============================================================================

class AnhDanhMucModel extends ModelCoSo
{
    public static function thu_muc(): string
    {
        return __DIR__ . '/../view/anh_tai_len/danh_muc';
    }

    public static function ten_hop_le($ten): bool
    {
        return is_string($ten) && preg_match('/^[a-f0-9-]{36}\.(png|jpg|webp)$/', $ten) === 1;
    }

    /** Đường dẫn ảnh gửi kèm danh mục / mặt hàng phải là ảnh có thật. */
    public static function kiem_duong_dan($gia_tri, string $loai)
    {
        if ($gia_tri === null || $gia_tri === '') {
            return null;
        }
        $la_anh_hang = is_string($gia_tri) && str_starts_with($gia_tri, '/images/items/');
        if (
            $la_anh_hang ||
            ($loai === 'items' && !(is_string($gia_tri) && str_starts_with($gia_tri, '/images/categories/')))
        ) {
            loi(
                !is_string($gia_tri) ||
                    !preg_match('/^\/images\/items\/[a-z0-9-]+\.(jpg|jpeg|png|webp)$/', $gia_tri),
                'VALIDATION_ERROR',
                'Chọn ảnh mặt hàng hợp lệ.'
            );
            loi(
                !is_file(__DIR__ . '/../view/tai_nguyen/images/items/' . basename($gia_tri)),
                'VALIDATION_ERROR',
                'Không tìm thấy ảnh mặt hàng.'
            );
            return $gia_tri;
        }
        loi(
            !is_string($gia_tri) || !str_starts_with($gia_tri, '/images/categories/'),
            'VALIDATION_ERROR',
            'Chọn ảnh danh mục đã tải lên.'
        );
        $ten = substr($gia_tri, strlen('/images/categories/'));
        loi(
            !self::ten_hop_le($ten) || !is_file(self::thu_muc() . '/' . $ten),
            'VALIDATION_ERROR',
            'Ảnh không tồn tại hoặc đường dẫn không hợp lệ.'
        );
        return $gia_tri;
    }

    /** Lưu ảnh tải lên (PNG, JPEG, WebP tối đa 5 MB, gửi dạng data URL); trả về đường dẫn ảnh. */
    public static function luu($b): array
    {
        [$byte, $duoi] = self::giai_ma($b);
        $ten = uuid() . '.' . $duoi;
        if (!is_dir(self::thu_muc())) {
            mkdir(self::thu_muc(), 0775, true);
        }
        file_put_contents(self::thu_muc() . '/' . $ten, $byte, LOCK_EX);
        return ['image_path' => '/images/categories/' . $ten];
    }

    /** Kiểm tra ảnh gửi dạng data URL (giống images.decode); trả về [nội dung, đuôi tệp png/jpg/webp]. */
    public static function giai_ma($b): array
    {
        chi_cac_truong($b, ['data_url']);
        loi(!is_string($b['data_url'] ?? null), 'VALIDATION_ERROR', 'Chọn một ảnh để tải lên.');
        $khop = preg_match(
            '/^data:image\/(png|jpeg|webp);base64,([A-Za-z0-9+\/]+={0,2})$/',
            $b['data_url'],
            $m
        );
        loi(
            !$khop || strlen($m[2]) > 6990510,
            'VALIDATION_ERROR',
            'Chỉ nhận ảnh PNG, JPEG hoặc WebP tối đa 5 MB.'
        );
        $byte = base64_decode($m[2], true);
        loi(
            $byte === false ||
                $byte === '' ||
                strlen($byte) > 5 * 1024 * 1024 ||
                base64_encode($byte) !== $m[2],
            'VALIDATION_ERROR',
            'Dữ liệu ảnh không hợp lệ hoặc vượt 5 MB.'
        );
        $kieu = $m[1];
        $dung = match ($kieu) {
            'png' => strlen($byte) >= 24 && substr($byte, 0, 8) === "\x89PNG\r\n\x1a\n",
            'jpeg' => strlen($byte) >= 4 &&
                ord($byte[0]) === 255 &&
                ord($byte[1]) === 216 &&
                ord($byte[-2]) === 255 &&
                ord($byte[-1]) === 217,
            default => strlen($byte) >= 16 &&
                substr($byte, 0, 4) === 'RIFF' &&
                substr($byte, 8, 4) === 'WEBP' &&
                unpack('V', substr($byte, 4, 4))[1] === strlen($byte) - 8
        };
        loi(!$dung, 'VALIDATION_ERROR', 'Nội dung file không khớp định dạng ảnh.');
        return [$byte, $kieu === 'jpeg' ? 'jpg' : $kieu];
    }
}