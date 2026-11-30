<?php
// =============================================================================
// NÚT "XÓA DỮ LIỆU TEST" — giống src/shared/reset-monolith.js và default-data.js.
//   Sao lưu toàn bộ CSDL ra tệp SQL → xóa dữ liệu → nạp lại bộ dữ liệu mặc định
//   (du_lieu/default-data.json, chép từ app/database/seeders/default-data.json của bản Node).
//   Ngày tháng trong bộ mặc định được dời để ngày sinh dữ liệu thành hôm qua; mật khẩu mọi tài khoản
//   đặt lại thành mật khẩu mẫu. Bấm lại cùng một lần (cùng mã yêu cầu) thì trả kết quả cũ.
// =============================================================================

class DuLieuTestModel extends ModelCoSo
{
    /** Các bảng không xóa: lịch sử migration của máy đang chạy. */
    private const GIU_LAI = ['LichSuCSDL'];
    private const MOT_DAY = 86400000;

    private static function thu_muc(): string
    {
        return dirname(__DIR__) . '/du_lieu';
    }

    private static function ten(string $v): string
    {
        if (!preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $v)) {
            throw new RuntimeException('Tên bảng / cột không hợp lệ');
        }
        return '`' . $v . '`';
    }

    /** Chạy câu lệnh trực tiếp, không đổi tên cột kết quả (đọc cấu trúc CSDL). */
    private static function tho(string $sql, array $ts = []): array
    {
        return self::chay($sql, $ts)->fetchAll(PDO::FETCH_ASSOC);
    }

    // ------------------------------------------------------------------- dời ngày

    /** Số ngày cộng thêm để ngày sinh dữ liệu trở thành HÔM QUA. */
    private static function so_ngay_doi(string $ngay_goc): int
    {
        return (int) round(
            ((strtotime(hom_nay() . ' UTC') - strtotime($ngay_goc . ' UTC')) * 1000) / self::MOT_DAY
        ) - 1;
    }

    /** "2026-11-25" hoặc "2026-11-25 08:00:00" cộng N ngày, giữ nguyên phần giờ. */
    private static function doi_ngay(string $v, int $n): string
    {
        return gmdate('Y-m-d', strtotime(substr($v, 0, 10) . ' UTC') + $n * 86400) . substr($v, 10);
    }

    /** Dời các ngày nằm trong đoạn chữ / JSON (2026-11-25… và 25/11/2026). */
    private static function doi_chu(string $s, int $n): string
    {
        $s = preg_replace_callback(
            '/\b20\d\d-\d\d-\d\d(?!\d|-)/',
            function ($m) use ($n) {
                [$y, $t, $d] = array_map('intval', explode('-', $m[0]));
                return checkdate($t, $d, $y) ? self::doi_ngay($m[0], $n) : $m[0];
            },
            $s
        );
        return preg_replace_callback(
            '/\b(\d\d)\/(\d\d)\/(20\d\d)\b/',
            function ($m) use ($n) {
                if (!checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
                    return $m[0];
                }
                return implode(
                    '/',
                    array_reverse(explode('-', self::doi_ngay($m[3] . '-' . $m[2] . '-' . $m[1], $n)))
                );
            },
            $s
        );
    }

    // -------------------------------------------------------------------- sao lưu

    /** Ghi toàn bộ bảng của CSDL ra tệp SQL nạp lại được (CSDL bản PHP không có view / trigger). */
    private static function sao_luu(string $tep, array $bang): void
    {
        $f = fopen($tep, 'x');
        if (!$f) {
            throw new RuntimeException('Không tạo được tệp sao lưu');
        }
        @chmod($tep, 0600);
        try {
            fwrite($f, "-- Backup before development reset\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n");
            foreach ($bang as $b) {
                fwrite($f, self::tho('SHOW CREATE TABLE ' . self::ten($b))[0]['Create Table'] . ";\n");
                $cot = array_column(
                    array_filter(
                        self::tho(
                            'SELECT COLUMN_NAME name,EXTRA extra' .
                                ' FROM information_schema.COLUMNS' .
                                ' WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?' .
                                ' ORDER BY ORDINAL_POSITION',
                            [$b]
                        ),
                        fn($c) => !preg_match('/GENERATED/', $c['extra']) ||
                            preg_match('/DEFAULT_GENERATED/', $c['extra'])
                    ),
                    'name'
                );
                $ds = implode(',', array_map(fn($x) => self::ten($x), $cot));
                $lenh = csdl()->query('SELECT ' . $ds . ' FROM ' . self::ten($b));
                while ($r = $lenh->fetch(PDO::FETCH_NUM)) {
                    fwrite(
                        $f,
                        'INSERT INTO ' .
                            self::ten($b) .
                            ' (' .
                            $ds .
                            ') VALUES (' .
                            implode(
                                ',',
                                array_map(fn($v) => $v === null ? 'NULL' : csdl()->quote((string) $v), $r)
                            ) .
                            ");\n"
                    );
                }
            }
            fwrite($f, "SET FOREIGN_KEY_CHECKS=1;\n");
            fflush($f);
        } finally {
            fclose($f);
        }
    }

    // ------------------------------------------------------------------- khôi phục

    /** Cấu trúc CSDL thật: bảng → (cột → kiểu dữ liệu). */
    private static function cau_truc(): array
    {
        $kq = [];
        foreach (
            self::tho(
                'SELECT c.TABLE_NAME t,c.COLUMN_NAME f,c.DATA_TYPE type' .
                    ' FROM information_schema.COLUMNS c' .
                    ' JOIN information_schema.TABLES b ON b.TABLE_SCHEMA=c.TABLE_SCHEMA' .
                    " AND b.TABLE_NAME=c.TABLE_NAME AND b.TABLE_TYPE='BASE TABLE'" .
                    ' WHERE c.TABLE_SCHEMA=DATABASE()'
            )
            as $r
        ) {
            $kq[$r['t']][$r['f']] = $r['type'];
        }
        return $kq;
    }

    /** Dừng trước khi xóa nếu bộ dữ liệu không khớp phiên bản / cấu trúc CSDL. */
    private static function kiem_khop(array $du_lieu, array $cau_truc): void
    {
        $da_chay = [];
        foreach (self::tho('SELECT Ten,MaBam FROM LichSuCSDL') as $m) {
            $da_chay[$m['Ten']] = $m['MaBam'];
        }
        $thieu = array_map(
            fn($m) => $m['Ten'],
            array_filter($du_lieu['migrations'], fn($m) => ($da_chay[$m['Ten']] ?? null) !== $m['MaBam'])
        );
        $sai = fn($dk, $tb) => loi(
            $dk,
            'DEFAULT_DATA_MISMATCH',
            $tb . '. Dữ liệu hiện tại chưa bị xóa.',
            409
        );
        $sai((bool) $thieu, 'CSDL chưa đúng phiên bản của bộ dữ liệu mặc định: ' . implode(', ', $thieu));
        foreach ($du_lieu['tables'] as $bang => $t) {
            $sai(!isset($cau_truc[$bang]), 'Bộ dữ liệu mặc định không khớp CSDL: thiếu bảng ' . $bang);
            $la = array_values(array_filter($t['columns'], fn($c) => !isset($cau_truc[$bang][$c])));
            $sai(
                (bool) $la,
                'Bộ dữ liệu mặc định không khớp CSDL: bảng ' . $bang . ' thiếu cột ' . implode(', ', $la)
            );
        }
    }

    /** Các dòng của một bảng sau khi dời ngày và đặt mật khẩu mẫu. */
    private static function dong(string $bang, array $t, array $kieu, int $n, string $mat_khau): array
    {
        $doi = array_map(function ($cot) use ($bang, $kieu, $n, $mat_khau) {
            $k = $kieu[$cot] ?? '';
            if ($bang === 'NguoiDung' && $cot === 'MatKhauBam') {
                return fn($v) => $mat_khau;
            }
            if (in_array($k, ['date', 'datetime', 'timestamp'], true)) {
                return fn($v) => self::doi_ngay($v, $n);
            }
            if (
                $k === 'json' ||
                ($bang === 'ThongBao' && in_array($k, ['varchar', 'text', 'longtext'], true))
            ) {
                return fn($v) => self::doi_chu($v, $n);
            }
            return null;
        }, $t['columns']);
        return array_map(
            fn($r) => array_map(
                fn($v, $i) => $doi[$i] && $v !== null ? $doi[$i]($v) : $v,
                $r,
                array_keys($r)
            ),
            $t['rows']
        );
    }

    /** Thêm nhiều dòng, mỗi lần 200 dòng. */
    private static function them(string $bang, array $cot, array $dong): void
    {
        $ds = implode(',', array_map(fn($x) => self::ten($x), $cot));
        foreach (array_chunk($dong, 200) as $phan) {
            $dau_hoi = implode(',', array_fill(0, count($phan), '(' . self::dau_hoi($cot) . ')'));
            self::chay(
                'INSERT INTO ' . self::ten($bang) . ' (' . $ds . ') VALUES ' . $dau_hoi,
                array_merge(...array_map('array_values', $phan))
            );
        }
    }

    /** Thay toàn bộ dữ liệu bằng bộ mặc định (người gọi mở giao dịch, đã tắt kiểm tra khóa ngoại). */
    private static function khoi_phuc(array $du_lieu): int
    {
        $cau_truc = self::cau_truc();
        self::kiem_khop($du_lieu, $cau_truc);
        $n = self::so_ngay_doi($du_lieu['base_date']);
        $mat_khau = NguoiDungModel::bam_mat_khau((string) cau_hinh('mat_khau_mau'));
        $dong_cua = fn($b) => self::dong($b, $du_lieu['tables'][$b], $cau_truc[$b], $n, $mat_khau);
        $them = fn($b, $dong = null) => self::them(
            $b,
            $du_lieu['tables'][$b]['columns'],
            $dong ?? $dong_cua($b)
        );
        $xoa = array_values(
            array_filter(array_keys($cau_truc), fn($b) => !in_array($b, self::GIU_LAI, true))
        );
        foreach ($xoa as $b) {
            self::chay('DELETE FROM ' . self::ten($b));
        }
        // Cùng thứ tự nạp như bản Node (bản Node cần thứ tự này vì trigger của MatHang và DonMuaHang).
        $them('MatHang');
        foreach (['NguyenVatLieu', 'ThanhPham'] as $b) {
            self::chay('DELETE FROM ' . self::ten($b));
            $them($b);
        }
        $ke_hoach = $dong_cua('KeHoachMuaBan');
        $vt = array_search('TrangThai', $du_lieu['tables']['KeHoachMuaBan']['columns'], true);
        $them('KeHoachMuaBan', array_map(fn($r) => array_replace($r, [$vt => 'APPROVED']), $ke_hoach));
        $them('DonMuaHang');
        self::chay('DELETE FROM KeHoachMuaBan');
        $them('KeHoachMuaBan', $ke_hoach);
        foreach (array_keys($du_lieu['tables']) as $b) {
            if (
                !in_array($b, ['MatHang', 'NguyenVatLieu', 'ThanhPham', 'KeHoachMuaBan', 'DonMuaHang'], true)
            ) {
                $them($b);
            }
        }
        // Đánh dấu dữ liệu mẫu ban đầu đã có, để lần chạy sau không nạp chồng lên.
        foreach ($du_lieu['markers'] as $m) {
            self::chay('INSERT IGNORE INTO LichSuCSDL(Ten,MaBam) VALUES (?,?)', [$m['Ten'], $m['MaBam']]);
        }
        return count($xoa);
    }

    /** Mã tự tăng của bản ghi mới tiếp nối bộ mặc định (MySQL tự đặt về giá trị lớn nhất + 1). */
    private static function dat_lai_ma(array $du_lieu): void
    {
        self::chay('SET SESSION lock_wait_timeout=5');
        foreach (
            self::tho(
                'SELECT TABLE_NAME t' .
                    ' FROM information_schema.COLUMNS' .
                    " WHERE TABLE_SCHEMA=DATABASE() AND EXTRA='auto_increment'"
            )
            as $r
        ) {
            if (isset($du_lieu['tables'][$r['t']])) {
                csdl()->exec('ALTER TABLE ' . self::ten($r['t']) . ' AUTO_INCREMENT=1');
            }
        }
    }

    /** Sao lưu → khôi phục bộ mặc định; trả về đường dẫn tệp sao lưu, số bảng đã xóa và câu báo. */
    public static function dat_lai(array $u, string $khoa): array
    {
        $khoa_csdl = self::tho("SELECT GET_LOCK('warehouse:test-reset',0) n")[0]['n'];
        loi((int) $khoa_csdl !== 1, 'TEST_RESET_RUNNING', 'Đang có yêu cầu xóa dữ liệu test.', 409);
        try {
            $thu_muc = self::thu_muc() . '/sao_luu';
            if (!is_dir($thu_muc)) {
                mkdir($thu_muc, 0700, true);
            }
            $bien_nhan = $thu_muc . '/reset-' . $khoa . '.json';
            if (is_file($bien_nhan)) {
                $cu = json_decode(file_get_contents($bien_nhan), true);
                if ($cu['actor'] !== chuoi_js($u['id'])) {
                    throw new RuntimeException('Reset key belongs to another account');
                }
                return $cu['result'];
            }
            $bang = array_column(
                self::tho(
                    'SELECT TABLE_NAME name' .
                        ' FROM information_schema.TABLES' .
                        " WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE'" .
                        ' ORDER BY TABLE_NAME'
                ),
                'name'
            );
            $tep = $thu_muc . '/reset-' . $khoa . '.sql';
            self::sao_luu($tep, $bang);
            $du_lieu = json_decode(file_get_contents(self::thu_muc() . '/default-data.json'), true);
            csdl()->exec('SET FOREIGN_KEY_CHECKS=0');
            try {
                $so_bang = self::giao_dich(fn() => self::khoi_phuc($du_lieu));
            } finally {
                csdl()->exec('SET FOREIGN_KEY_CHECKS=1');
            }
            self::dat_lai_ma($du_lieu);
            $kq = [
                'backup' => $tep,
                'cleared_tables' => $so_bang,
                'message' =>
                    'Đã khôi phục bộ dữ liệu test mặc định (gồm cả tài khoản và danh mục). Vui lòng đăng nhập lại.'
            ];
            file_put_contents($bien_nhan, ma_hoa_json(['actor' => chuoi_js($u['id']), 'result' => $kq]));
            @chmod($bien_nhan, 0600);
            return $kq;
        } finally {
            self::tho("SELECT RELEASE_LOCK('warehouse:test-reset') n");
        }
    }
}
