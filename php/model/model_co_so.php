<?php
// =============================================================================
// LỚP CHA CỦA MỌI MODEL: chạy câu SQL và đổi kết quả về đúng dạng bản Node trả ra.
//
// Bản Node đặt tên cột tiếng Anh trong code (status, code…) rồi dịch sang cột tiếng Việt
// của CSDL; dữ liệu trả về lại mang tên tiếng Anh. Ở đây viết SQL bằng tên tiếng Việt,
// còn kết quả đổi ngược sang tên tiếng Anh theo config/ten_cot_csdl.php, để trình duyệt
// (JS giữ nguyên) nhận đúng dữ liệu như cũ.
// Kiểu dữ liệu cũng giống bản Node:
//   BIGINT, DECIMAL  → chuỗi        INT, TINYINT → số
//   DATETIME         → "2026-11-28T03:04:05.123Z"   DATE → "2026-11-28T00:00:00.000Z"
//   JSON             → mảng / đối tượng
// =============================================================================

class ModelCoSo
{
    /** Tên cột tiếng Việt → tên tiếng Anh dùng trong dữ liệu trả về. */
    private static function ten_tieng_anh(): array
    {
        static $ngoc = null;
        if ($ngoc === null) {
            $ten = require __DIR__ . '/../config/ten_cot_csdl.php';
            $ngoc = array_flip($ten['columns']);
        }
        return $ngoc;
    }

    /** Chạy một câu lệnh có tham số (?); trả về PDOStatement đã chạy. */
    protected static function chay(string $sql, array $tham_so = []): PDOStatement
    {
        $lenh = csdl()->prepare($sql);
        foreach (array_values($tham_so) as $i => $v) {
            $kieu =
                is_int($v) || is_bool($v) ? PDO::PARAM_INT : ($v === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $lenh->bindValue($i + 1, is_bool($v) ? (int) $v : $v, $kieu);
        }
        $lenh->execute();
        return $lenh;
    }

    /** Tất cả các dòng kết quả. */
    protected static function tat_ca(string $sql, array $tham_so = []): array
    {
        $lenh = self::chay($sql, $tham_so);
        $cot = [];
        for ($i = 0; $i < $lenh->columnCount(); $i++) {
            $cot[] = $lenh->getColumnMeta($i);
        }
        $ten = self::ten_tieng_anh();
        $ket_qua = [];
        while ($dong = $lenh->fetch(PDO::FETCH_NUM)) {
            $muc = [];
            foreach ($cot as $i => $c) {
                $muc[$ten[$c['name']] ?? $c['name']] = self::doi_kieu($dong[$i], $c);
            }
            $ket_qua[] = $muc;
        }
        return $ket_qua;
    }

    /** Dòng đầu tiên hoặc null. */
    protected static function mot(string $sql, array $tham_so = []): ?array
    {
        return self::tat_ca($sql, $tham_so)[0] ?? null;
    }

    /** INSERT / UPDATE / DELETE: trả về mã vừa thêm (nếu có). */
    protected static function ghi(string $sql, array $tham_so = []): string
    {
        self::chay($sql, $tham_so);
        return csdl()->lastInsertId();
    }

    /** Chạy công việc trong một giao dịch: lỗi ở bất kỳ bước nào thì hoàn tác tất cả. */
    protected static function giao_dich(callable $cong_viec)
    {
        $c = csdl();
        $c->beginTransaction();
        try {
            $ket_qua = $cong_viec();
            $c->commit();
            return $ket_qua;
        } catch (Throwable $loi) {
            if ($c->inTransaction()) {
                $c->rollBack();
            }
            throw $loi;
        }
    }

    /**
     * Chạy công việc đúng một lần cho một khóa Idempotency-Key (giống src/shared/idempotency.js):
     * gửi lại cùng khóa, cùng nội dung thì trả kết quả cũ; cùng khóa khác nội dung thì từ chối.
     * Gọi bên trong giao dịch đang mở.
     */
    protected static function mot_lan(
        array $u,
        string $thao_tac,
        ?string $khoa,
        $du_lieu,
        callable $cong_viec
    ) {
        if ($khoa === null || $khoa === '') {
            return $cong_viec();
        }
        loi(strlen($khoa) < 8 || strlen($khoa) > 100, 'VALIDATION_ERROR', 'Idempotency-Key không hợp lệ.');
        return self::chong_lap(
            $u,
            $thao_tac,
            $khoa,
            hash('sha256', ma_hoa_json($du_lieu ?: doi_tuong_rong())),
            $cong_viec
        );
    }

    /**
     * Phần chung của mot_lan(): $bam là mã băm nội dung đã tính sẵn (duyệt kế hoạch băm cả mã kế hoạch).
     * Gọi bên trong giao dịch đang mở.
     */
    protected static function chong_lap(
        array $u,
        string $thao_tac,
        string $khoa,
        string $bam,
        callable $cong_viec
    ) {
        self::ghi(
            'INSERT INTO YeuCauChongLap (MaNguoiDung,ThaoTac,KhoaChongLap,MaBamYeuCau,MaPhanHoi,' .
                'NoiDungPhanHoi,HetHanLuc)' .
                " VALUES (?,?,?,?,0,'{}',DATE_ADD(UTC_TIMESTAMP(6),INTERVAL 1 DAY))" .
                ' ON DUPLICATE KEY UPDATE MaBanGhi=MaBanGhi',
            [$u['id'], $thao_tac, $khoa, $bam]
        );
        $ban_ghi = self::mot(
            'SELECT MaBanGhi AS ma,MaBamYeuCau AS bam,MaPhanHoi AS trang_thai,' .
                'NoiDungPhanHoi AS noi_dung' .
                ' FROM YeuCauChongLap' .
                ' WHERE MaNguoiDung=? AND ThaoTac=? AND KhoaChongLap=? FOR UPDATE',
            [$u['id'], $thao_tac, $khoa]
        );
        loi($ban_ghi['bam'] !== $bam, 'IDEMPOTENCY_CONFLICT', 'Khóa yêu cầu đã dùng cho nội dung khác.', 409);
        if ((int) $ban_ghi['trang_thai'] === 200) {
            return json_decode($ban_ghi['noi_dung'], true);
        }
        $ket_qua = $cong_viec();
        self::ghi('UPDATE YeuCauChongLap SET MaPhanHoi=200,NoiDungPhanHoi=? WHERE MaBanGhi=?', [
            ma_hoa_json($ket_qua),
            $ban_ghi['ma']
        ]);
        return $ket_qua;
    }

    /**
     * Giao dịch; lỗi trùng khóa (1062) hoặc còn dữ liệu tham chiếu (1451) của MySQL
     * đổi thành câu báo cho người dùng (409), như bản Node bắt ER_DUP_ENTRY / ER_ROW_IS_REFERENCED_2.
     */
    protected static function giao_dich_bao_loi(
        callable $cong_viec,
        ?string $bao_trung,
        ?string $bao_dang_dung = null
    ) {
        try {
            return self::giao_dich($cong_viec);
        } catch (PDOException $loi) {
            $ma = $loi->errorInfo[1] ?? null;
            if ($ma === 1062 && $bao_trung !== null) {
                throw new LoiNghiepVu(409, 'DUPLICATE', $bao_trung);
            }
            if ($ma === 1451 && $bao_dang_dung !== null) {
                throw new LoiNghiepVu(409, 'IN_USE', $bao_dang_dung);
            }
            throw $loi;
        }
    }

    /** "?,?,?" cho mệnh đề IN với n phần tử. */
    protected static function dau_hoi(array $danh_sach): string
    {
        return implode(',', array_fill(0, count($danh_sach), '?'));
    }

    /** Đổi giá trị một ô về kiểu giống thư viện mysql2 của bản Node. */
    private static function doi_kieu($v, array $cot)
    {
        if ($v === null) {
            return null;
        }
        switch ($cot['native_type'] ?? '') {
            case 'LONGLONG':
            case 'NEWDECIMAL':
                return (string) $v;
            case 'LONG':
            case 'TINY':
            case 'SHORT':
            case 'INT24':
            case 'YEAR':
                return (int) $v;
            case 'DOUBLE':
            case 'FLOAT':
                return (float) $v;
            case 'DATETIME':
            case 'TIMESTAMP':
                return self::ngay_gio($v);
            case 'DATE':
                return $v . 'T00:00:00.000Z';
        }
        // Thư viện PDO không báo kiểu JSON: nhận ra theo tên các cột JSON của CSDL.
        if (in_array($cot['name'], self::COT_JSON, true)) {
            return json_decode($v, true);
        }
        if (($cot['pdo_type'] ?? null) === PDO::PARAM_INT) {
            return (int) $v;
        }
        return $v;
    }

    /** Các cột kiểu JSON trong CSDL. */
    private const COT_JSON = [
        'BangGiaUocLuong',
        'DuLieuSau',
        'DuLieuTruoc',
        'BienBanDuLieu',
        'BangGiaNCC',
        'DuLieu',
        'NoiDungPhanHoi'
    ];

    /** "2026-11-28 03:04:05.123456" (UTC) → "2026-11-28T03:04:05.123Z". */
    public static function ngay_gio(string $v): string
    {
        $phan_giay = '000';
        if (preg_match('/\.(\d+)$/', $v, $m)) {
            $phan_giay = substr(str_pad($m[1], 3, '0'), 0, 3);
        }
        return substr($v, 0, 10) . 'T' . substr($v, 11, 8) . '.' . $phan_giay . 'Z';
    }
}
