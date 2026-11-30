<?php
// =============================================================================
// SCRYPT VIẾT BẰNG PHP THUẦN — dùng khi máy chủ không có thư viện sodium.
//   Cho đúng kết quả như crypto.scryptSync của Node (N=16384, r=8, p=1, 64 byte) và như sodium,
//   nên mật khẩu đã lưu vẫn đăng nhập được. Chậm hơn sodium nhiều (vài giây mỗi lần đăng nhập).
//   Thuật toán theo RFC 7914: PBKDF2-HMAC-SHA256 → ROMix (BlockMix với Salsa20/8) → PBKDF2.
// =============================================================================

class MatKhauScryptModel
{
    public static function tinh(
        string $mat_khau,
        string $muoi,
        int $n = 16384,
        int $r = 8,
        int $p = 1,
        int $do_dai = 64
    ): string {
        $khoi = 128 * $r;
        $b = hash_pbkdf2('sha256', $mat_khau, $muoi, 1, $p * $khoi, true);
        $kq = '';
        for ($i = 0; $i < $p; $i++) {
            $kq .= self::ro_mix(substr($b, $i * $khoi, $khoi), $n, $r);
        }
        return hash_pbkdf2('sha256', $mat_khau, $kq, 1, $do_dai, true);
    }

    /** ROMix: ghi N trạng thái liên tiếp, rồi trộn lại theo chỉ số lấy từ chính dữ liệu. Lưu trạng thái dạng chuỗi cho đỡ tốn bộ nhớ. */
    private static function ro_mix(string $b, int $n, int $r): string
    {
        $x = array_values(unpack('V*', $b));
        $v = [];
        for ($i = 0; $i < $n; $i++) {
            $v[$i] = pack('V*', ...$x);
            $x = self::block_mix($x, $r);
        }
        $cuoi = (2 * $r - 1) * 16;
        $mat_na = $n - 1;
        for ($i = 0; $i < $n; $i++) {
            $vj = unpack('V*', $v[$x[$cuoi] & $mat_na]);
            foreach ($x as $k => $w) {
                $x[$k] = $w ^ $vj[$k + 1];
            }
            $x = self::block_mix($x, $r);
        }
        return pack('V*', ...$x);
    }

    /** BlockMix: Salsa20/8 lần lượt trên từng khối 64 byte; khối chẵn xếp trước, khối lẻ xếp sau. */
    private static function block_mix(array $b, int $r): array
    {
        $x = array_slice($b, (2 * $r - 1) * 16, 16);
        $chan = [];
        $le = [];
        for ($i = 0; $i < 2 * $r; $i++) {
            $o = $i * 16;
            for ($k = 0; $k < 16; $k++) {
                $x[$k] ^= $b[$o + $k];
            }
            $x = self::salsa($x);
            if ($i % 2 === 0) {
                array_push($chan, ...$x);
            } else {
                array_push($le, ...$x);
            }
        }
        return array_merge($chan, $le);
    }

    /** Salsa20/8 trên 16 từ 32 bit. */
    private static function salsa(array $in): array
    {
        [$x0, $x1, $x2, $x3, $x4, $x5, $x6, $x7, $x8, $x9, $x10, $x11, $x12, $x13, $x14, $x15] = $in;
        for ($i = 0; $i < 4; $i++) {
            $t = ($x0 + $x12) & 0xffffffff;
            $x4 ^= (($t << 7) | ($t >> 25)) & 0xffffffff;
            $t = ($x4 + $x0) & 0xffffffff;
            $x8 ^= (($t << 9) | ($t >> 23)) & 0xffffffff;
            $t = ($x8 + $x4) & 0xffffffff;
            $x12 ^= (($t << 13) | ($t >> 19)) & 0xffffffff;
            $t = ($x12 + $x8) & 0xffffffff;
            $x0 ^= (($t << 18) | ($t >> 14)) & 0xffffffff;
            $t = ($x5 + $x1) & 0xffffffff;
            $x9 ^= (($t << 7) | ($t >> 25)) & 0xffffffff;
            $t = ($x9 + $x5) & 0xffffffff;
            $x13 ^= (($t << 9) | ($t >> 23)) & 0xffffffff;
            $t = ($x13 + $x9) & 0xffffffff;
            $x1 ^= (($t << 13) | ($t >> 19)) & 0xffffffff;
            $t = ($x1 + $x13) & 0xffffffff;
            $x5 ^= (($t << 18) | ($t >> 14)) & 0xffffffff;
            $t = ($x10 + $x6) & 0xffffffff;
            $x14 ^= (($t << 7) | ($t >> 25)) & 0xffffffff;
            $t = ($x14 + $x10) & 0xffffffff;
            $x2 ^= (($t << 9) | ($t >> 23)) & 0xffffffff;
            $t = ($x2 + $x14) & 0xffffffff;
            $x6 ^= (($t << 13) | ($t >> 19)) & 0xffffffff;
            $t = ($x6 + $x2) & 0xffffffff;
            $x10 ^= (($t << 18) | ($t >> 14)) & 0xffffffff;
            $t = ($x15 + $x11) & 0xffffffff;
            $x3 ^= (($t << 7) | ($t >> 25)) & 0xffffffff;
            $t = ($x3 + $x15) & 0xffffffff;
            $x7 ^= (($t << 9) | ($t >> 23)) & 0xffffffff;
            $t = ($x7 + $x3) & 0xffffffff;
            $x11 ^= (($t << 13) | ($t >> 19)) & 0xffffffff;
            $t = ($x11 + $x7) & 0xffffffff;
            $x15 ^= (($t << 18) | ($t >> 14)) & 0xffffffff;
            $t = ($x0 + $x3) & 0xffffffff;
            $x1 ^= (($t << 7) | ($t >> 25)) & 0xffffffff;
            $t = ($x1 + $x0) & 0xffffffff;
            $x2 ^= (($t << 9) | ($t >> 23)) & 0xffffffff;
            $t = ($x2 + $x1) & 0xffffffff;
            $x3 ^= (($t << 13) | ($t >> 19)) & 0xffffffff;
            $t = ($x3 + $x2) & 0xffffffff;
            $x0 ^= (($t << 18) | ($t >> 14)) & 0xffffffff;
            $t = ($x5 + $x4) & 0xffffffff;
            $x6 ^= (($t << 7) | ($t >> 25)) & 0xffffffff;
            $t = ($x6 + $x5) & 0xffffffff;
            $x7 ^= (($t << 9) | ($t >> 23)) & 0xffffffff;
            $t = ($x7 + $x6) & 0xffffffff;
            $x4 ^= (($t << 13) | ($t >> 19)) & 0xffffffff;
            $t = ($x4 + $x7) & 0xffffffff;
            $x5 ^= (($t << 18) | ($t >> 14)) & 0xffffffff;
            $t = ($x10 + $x9) & 0xffffffff;
            $x11 ^= (($t << 7) | ($t >> 25)) & 0xffffffff;
            $t = ($x11 + $x10) & 0xffffffff;
            $x8 ^= (($t << 9) | ($t >> 23)) & 0xffffffff;
            $t = ($x8 + $x11) & 0xffffffff;
            $x9 ^= (($t << 13) | ($t >> 19)) & 0xffffffff;
            $t = ($x9 + $x8) & 0xffffffff;
            $x10 ^= (($t << 18) | ($t >> 14)) & 0xffffffff;
            $t = ($x15 + $x14) & 0xffffffff;
            $x12 ^= (($t << 7) | ($t >> 25)) & 0xffffffff;
            $t = ($x12 + $x15) & 0xffffffff;
            $x13 ^= (($t << 9) | ($t >> 23)) & 0xffffffff;
            $t = ($x13 + $x12) & 0xffffffff;
            $x14 ^= (($t << 13) | ($t >> 19)) & 0xffffffff;
            $t = ($x14 + $x13) & 0xffffffff;
            $x15 ^= (($t << 18) | ($t >> 14)) & 0xffffffff;
        }
        return [
            ($x0 + $in[0]) & 0xffffffff,
            ($x1 + $in[1]) & 0xffffffff,
            ($x2 + $in[2]) & 0xffffffff,
            ($x3 + $in[3]) & 0xffffffff,
            ($x4 + $in[4]) & 0xffffffff,
            ($x5 + $in[5]) & 0xffffffff,
            ($x6 + $in[6]) & 0xffffffff,
            ($x7 + $in[7]) & 0xffffffff,
            ($x8 + $in[8]) & 0xffffffff,
            ($x9 + $in[9]) & 0xffffffff,
            ($x10 + $in[10]) & 0xffffffff,
            ($x11 + $in[11]) & 0xffffffff,
            ($x12 + $in[12]) & 0xffffffff,
            ($x13 + $in[13]) & 0xffffffff,
            ($x14 + $in[14]) & 0xffffffff,
            ($x15 + $in[15]) & 0xffffffff
        ];
    }
}
