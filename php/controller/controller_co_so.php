<?php
// =============================================================================
// LỚP CHA CỦA MỌI CONTROLLER: nhận yêu cầu, chọn tuyến đường, trả JSON / trang HTML.
// Giữ đúng hành vi của bản Node (src/shared/create-mysql-app.js và các middleware).
// =============================================================================

class ControllerCoSo
{
    /** Người dùng đang đăng nhập (null nếu chưa). */
    protected static ?array $nguoi_dung = null;
    /** Dữ liệu gửi lên (JSON hoặc form). */
    protected static array $du_lieu = [];
    /** Tham số trên đường dẫn (?page=…). */
    protected static array $tham_so = [];
    protected static string $duong_dan = '/';
    protected static string $phuong_thuc = 'GET';
    /** Chống tạo trùng khi gửi lại cùng Idempotency-Key (chỉ POST của API). */
    private static ?array $chong_lap = null;

    // ======================================================== xử lý một yêu cầu

    public static function xu_ly_yeu_cau(): void
    {
        self::$phuong_thuc = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        self::$duong_dan = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        self::$tham_so = $_GET;
        self::header_bao_mat();
        try {
            if (self::$duong_dan === '/health') {
                self::json_tho([
                    'status' => 'ok',
                    'storage' => 'mysql',
                    'stage' => 'monolith',
                    'test_instance' => getenv('ACCEPTANCE_MONOLITH') === 'true',
                    'view_engine' => 'php'
                ]);
                return;
            }
            self::doc_du_lieu_gui_len();
            Phien::bat_dau();
            Phien::don_dep();
            self::nap_nguoi_dung();
            // Đợt kiểm kê đã tới giờ mà Ban giám đốc chưa bấm "Bắt đầu" thì tự bắt đầu.
            if (self::$nguoi_dung) {
                TuBatDauDotModel::kiem_tra();
            }
            self::chon_tuyen();
        } catch (LoiNghiepVu $loi) {
            self::bao_loi($loi->trang_thai, $loi->ma, $loi->getMessage(), $loi->cac_truong);
        } catch (Throwable $loi) {
            error_log('[' . ma_yeu_cau() . '] ' . $loi);
            self::ghi_nhat_ky_loi($loi);
            self::bao_loi(500, 'INTERNAL_ERROR', 'Có lỗi hệ thống. Vui lòng thử lại.');
        } finally {
            self::nha_khoa_chong_lap();
        }
    }

    /**
     * Ghi lỗi hệ thống vào du_lieu/nhat_ky_loi.txt (thư mục du_lieu bị .htaccess chặn truy cập từ web).
     * Dùng khi host không cho xem nhật ký lỗi của PHP (ví dụ InfinityFree): mở tệp bằng File Manager để đọc.
     * Tệp quá 500 KB thì chỉ giữ nửa sau. Ghi lỗi mà hỏng thì bỏ qua, không làm lỗi thêm.
     */
    private static function ghi_nhat_ky_loi(Throwable $loi): void
    {
        try {
            $tep = __DIR__ . '/../du_lieu/nhat_ky_loi.txt';
            if (is_file($tep) && filesize($tep) > 500000) {
                file_put_contents($tep, substr((string) file_get_contents($tep), -250000));
            }
            $dong =
                gmdate('Y-m-d H:i:s') . ' UTC [' . ma_yeu_cau() . '] ' .
                self::$phuong_thuc . ' ' . self::$duong_dan .
                ' (người dùng: ' . (self::$nguoi_dung['username'] ?? 'chưa đăng nhập') . ")\n" .
                get_class($loi) . ': ' . $loi->getMessage() . "\n" .
                '  tại ' . $loi->getFile() . ':' . $loi->getLine() . "\n" .
                implode("\n", array_slice(explode("\n", $loi->getTraceAsString()), 0, 8)) . "\n\n";
            file_put_contents($tep, $dong, FILE_APPEND | LOCK_EX);
        } catch (Throwable) {
        }
    }

    private static function chon_tuyen(): void
    {
        $tuyen = require __DIR__ . '/../config/tuyen_duong.php';
        $d = self::$duong_dan;
        $la_api = str_starts_with($d . '/', '/api/');

        if (str_starts_with($d, '/api/v1/auth/') && self::chay_neu_khop($tuyen['api_xac_thuc'])) {
            return;
        }
        if (self::chay_neu_khop($tuyen['truoc_api'])) {
            return;
        }
        if (str_starts_with($d . '/', '/api/v1/')) {
            // Mọi API khác: kiểm tra form, bắt buộc đăng nhập, chống gửi trùng.
            self::kiem_csrf();
            loi(!self::$nguoi_dung, 'UNAUTHENTICATED', 'Vui lòng đăng nhập.', 401);
            if (self::bat_dau_chong_lap()) {
                return;
            }
            if (self::chay_neu_khop($tuyen['api'])) {
                return;
            }
        }
        loi($la_api, 'NOT_FOUND', 'API không tồn tại.', 404);

        // Trang web: luôn có mã chống giả mạo form, không lưu bộ nhớ đệm.
        Phien::ma_csrf();
        header('Cache-Control: no-store');
        if (self::chay_neu_khop($tuyen['web'])) {
            return;
        }
        if (self::$phuong_thuc === 'GET' && TrangChuController::la_trang_chuc_nang($d)) {
            self::can_dang_nhap_web() && TrangChuController::trang_chuc_nang($d);
            return;
        }
        throw new LoiNghiepVu(404, 'NOT_FOUND', 'Không tìm thấy trang.');
    }

    /** Tìm tuyến khớp phương thức + đường dẫn; khớp thì kiểm tra điều kiện rồi gọi controller. */
    private static function chay_neu_khop(array $danh_sach): bool
    {
        foreach ($danh_sach as $t) {
            [$phuong_thuc, $mau, $dich] = $t;
            $dieu_kien = $t[3] ?? [];
            if ($phuong_thuc !== self::$phuong_thuc) {
                continue;
            }
            $bieu_thuc = '#^' . str_replace('\{id\}', '([^/]+)', preg_quote($mau, '#')) . '$#';
            if (!preg_match($bieu_thuc, self::$duong_dan, $khop)) {
                continue;
            }
            $la_api = str_starts_with(self::$duong_dan, '/api/');
            if (!empty($dieu_kien['csrf'])) {
                self::kiem_csrf();
            }
            if (!empty($dieu_kien['dang_nhap'])) {
                if ($la_api) {
                    loi(!self::$nguoi_dung, 'UNAUTHENTICATED', 'Vui lòng đăng nhập.', 401);
                } elseif (!self::can_dang_nhap_web()) {
                    return true;
                }
            }
            // "Lop@ham:gia_tri": gia_tri là tham số cố định truyền trước các phần {id} của đường dẫn.
            [$lop, $ham] = explode('@', $dich);
            [$ham, $co_dinh] = array_pad(explode(':', $ham, 2), 2, null);
            $lop::$ham(
                ...array_merge(
                    $co_dinh !== null ? [$co_dinh] : [],
                    array_map('rawurldecode', array_slice($khop, 1))
                )
            );
            return true;
        }
        return false;
    }

    /** Trang web cần đăng nhập: chưa đăng nhập thì chuyển về /login. */
    private static function can_dang_nhap_web(): bool
    {
        if (self::$nguoi_dung) {
            return true;
        }
        self::chuyen_trang('/login');
        return false;
    }

    // ============================================== phiên, người dùng, chống giả mạo

    /** Nạp người dùng của phiên (giống sessionUser): quá 8 giờ hoặc bị khóa thì hủy phiên. */
    private static function nap_nguoi_dung(): void
    {
        $ma = Phien::lay('user_id');
        if (!$ma) {
            return;
        }
        if (bay_gio_ms() - (int) (Phien::lay('born') ?? 0) > (int) cau_hinh('phien_toi_da_ms')) {
            Phien::huy();
            throw new LoiNghiepVu(401, 'UNAUTHENTICATED', 'Phiên đã hết hạn.');
        }
        $u = NguoiDungModel::lay((string) $ma);
        $phien_ban = Phien::lay('session_version');
        if (
            $u['status'] === 'LOCKED' ||
            ($phien_ban !== null && (int) $u['session_version'] !== (int) $phien_ban)
        ) {
            Phien::huy();
            throw new LoiNghiepVu(401, 'UNAUTHENTICATED', 'Phiên đăng nhập không còn hiệu lực.');
        }
        self::$nguoi_dung = $u;
    }

    /** Mã chống giả mạo form (giống csrf middleware). */
    protected static function kiem_csrf(): void
    {
        if (in_array(self::$phuong_thuc, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return;
        }
        $gui_len = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? (self::$du_lieu['_csrf'] ?? null);
        $dang_dang_nhap = str_starts_with(self::$duong_dan, '/api/v1/auth/');
        // Mất phiên khi đang gửi form: báo đăng nhập lại thay vì báo lỗi form.
        loi(
            !$dang_dang_nhap && !self::$nguoi_dung && !Phien::lay('user_id'),
            'UNAUTHENTICATED',
            'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.',
            401
        );
        loi(
            !Phien::lay('csrf') || $gui_len !== Phien::lay('csrf'),
            'CSRF_INVALID',
            'Phiên form đã hết hạn. Vui lòng tải lại.',
            403
        );
    }

    private static function doc_du_lieu_gui_len(): void
    {
        $loai = $_SERVER['CONTENT_TYPE'] ?? '';
        if (str_contains($loai, 'application/json')) {
            $chu = file_get_contents('php://input');
            if ($chu === '') {
                return;
            }
            $du_lieu = json_decode($chu, true);
            loi(
                json_last_error() !== JSON_ERROR_NONE,
                'INVALID_JSON',
                'Dữ liệu gửi lên không phải JSON hợp lệ.',
                400
            );
            self::$du_lieu = is_array($du_lieu) ? $du_lieu : [];
        } else {
            self::$du_lieu = $_POST;
        }
    }

    // ================================================ chống tạo trùng (Idempotency-Key)
    // Người dùng bấm Lưu, máy chủ đã ghi xong nhưng mạng ngắt; bấm Lưu lại với cùng khóa
    // thì trả lại đúng kết quả cũ thay vì tạo chứng từ thứ hai (giống idempotency.middleware.js).

    /** true nếu đã trả lời luôn (khóa đã dùng); false nếu cần xử lý bình thường. */
    private static function bat_dau_chong_lap(): bool
    {
        $khoa = $_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? null;
        if (self::$phuong_thuc !== 'POST' || !$khoa) {
            return false;
        }
        loi(strlen($khoa) < 8 || strlen($khoa) > 100, 'VALIDATION_ERROR', 'Idempotency-Key không hợp lệ.');
        $thao_tac = substr('http:' . self::$duong_dan, 0, 100);
        $bam = hash('sha256', ma_hoa_json(self::$du_lieu ?: doi_tuong_rong()));
        $ten_khoa =
            'idem:' . substr(hash('sha256', self::$nguoi_dung['id'] . ':' . $thao_tac . ':' . $khoa), 0, 56);
        $lenh = csdl()->prepare('SELECT GET_LOCK(?,15)');
        $lenh->execute([$ten_khoa]);
        loi(
            (int) $lenh->fetchColumn() !== 1,
            'IN_PROGRESS',
            'Yêu cầu trước đó đang được xử lý. Vui lòng kiểm tra lại sau giây lát.',
            409
        );
        self::$chong_lap = [
            'khoa_csdl' => $ten_khoa,
            'thao_tac' => $thao_tac,
            'khoa' => $khoa,
            'bam' => $bam
        ];
        $lenh = csdl()->prepare(
            'SELECT MaBamYeuCau,MaPhanHoi,NoiDungPhanHoi' .
                ' FROM YeuCauChongLap' .
                ' WHERE MaNguoiDung=? AND ThaoTac=? AND KhoaChongLap=?'
        );
        $lenh->execute([self::$nguoi_dung['id'], $thao_tac, $khoa]);
        $da_luu = $lenh->fetch();
        if (!$da_luu) {
            return false;
        }
        self::nha_khoa_chong_lap();
        loi(
            $da_luu['MaBamYeuCau'] !== $bam,
            'IDEMPOTENCY_CONFLICT',
            'Khóa yêu cầu đã dùng cho nội dung khác.',
            409
        );
        Phien::luu();
        http_response_code((int) $da_luu['MaPhanHoi']);
        header('Idempotent-Replay: true');
        header('Content-Type: application/json; charset=utf-8');
        echo ma_hoa_json(json_decode($da_luu['NoiDungPhanHoi'], true));
        return true;
    }

    private static function luu_chong_lap(int $trang_thai, string $noi_dung): void
    {
        if (!self::$chong_lap || $trang_thai < 200 || $trang_thai >= 300) {
            return;
        }
        csdl()
            ->prepare(
                'INSERT INTO YeuCauChongLap (MaNguoiDung,ThaoTac,KhoaChongLap,MaBamYeuCau,MaPhanHoi,' .
                    'NoiDungPhanHoi,HetHanLuc)' .
                    ' VALUES (?,?,?,?,?,?,DATE_ADD(UTC_TIMESTAMP(6),INTERVAL 1 DAY))' .
                    ' ON DUPLICATE KEY UPDATE MaBanGhi=MaBanGhi'
            )
            ->execute([
                self::$nguoi_dung['id'],
                self::$chong_lap['thao_tac'],
                self::$chong_lap['khoa'],
                self::$chong_lap['bam'],
                $trang_thai,
                $noi_dung
            ]);
    }

    private static function nha_khoa_chong_lap(): void
    {
        if (!self::$chong_lap) {
            return;
        }
        try {
            csdl()
                ->prepare('SELECT RELEASE_LOCK(?)')
                ->execute([self::$chong_lap['khoa_csdl']]);
        } catch (Throwable $loi) {
        }
        self::$chong_lap = null;
    }

    // =================================================================== trả kết quả

    /** {"data": …, "meta": {…, "request_id": …}} (giống ok() của bản Node). */
    protected static function tra_ve($du_lieu, int $trang_thai = 200, array $meta = []): void
    {
        $noi_dung = ma_hoa_json([
            'data' => $du_lieu,
            'meta' => array_merge($meta, ['request_id' => ma_yeu_cau()])
        ]);
        self::luu_chong_lap($trang_thai, $noi_dung);
        Phien::luu();
        http_response_code($trang_thai);
        header('Content-Type: application/json; charset=utf-8');
        echo $noi_dung;
    }

    /** Trả JSON nguyên dạng (không bọc data/meta). */
    private static function json_tho(array $du_lieu, int $trang_thai = 200): void
    {
        http_response_code($trang_thai);
        header('Content-Type: application/json; charset=utf-8');
        echo ma_hoa_json($du_lieu);
    }

    /** Không có nội dung (204). */
    protected static function khong_noi_dung(): void
    {
        Phien::luu();
        http_response_code(204);
    }

    protected static function chuyen_trang(string $dia_chi, int $trang_thai = 302): void
    {
        Phien::luu();
        http_response_code($trang_thai);
        header('Location: ' . $dia_chi);
        header('Content-Type: text/plain; charset=utf-8');
        echo ($trang_thai === 303 ? 'See Other' : 'Found') . '. Redirecting to ' . $dia_chi;
    }

    /**
     * Hiện một trang: view/bo_cuc/trang.php bọc view/$view.php.
     * $bien: các biến dùng trong view (giống tham số res.render của bản Node).
     */
    protected static function hien_trang(string $view, array $bien, int $trang_thai = 200): void
    {
        $bien['view'] = $view;
        $bien['xoa_du_lieu_test'] = (bool) cau_hinh('xoa_du_lieu_test');
        $html = self::doc_view('bo_cuc/trang', $bien);
        Phien::luu();
        http_response_code($trang_thai);
        header('Content-Type: text/html; charset=utf-8');
        echo $html;
    }

    /** Chạy một tệp view với các biến, trả về HTML. */
    public static function doc_view(string $__tep, array $__bien): string
    {
        extract($__bien);
        ob_start();
        require __DIR__ . '/../view/' . $__tep . '.php';
        return ob_get_clean();
    }

    /** Báo lỗi: API trả JSON, trang web hiện trang lỗi (giống error.middleware.js). */
    private static function bao_loi(
        int $trang_thai,
        string $ma,
        string $thong_bao,
        array $cac_truong = []
    ): void {
        if (headers_sent()) {
            return;
        }
        while (ob_get_level()) {
            ob_end_clean();
        }
        Phien::luu();
        http_response_code($trang_thai);
        if (!str_starts_with(self::$duong_dan, '/api/')) {
            header('Content-Type: text/html; charset=utf-8');
            echo self::doc_view('loi/loi', [
                'tieu_de' => 'Không thể thực hiện',
                'trang_thai' => $trang_thai,
                'thong_bao' => $thong_bao,
                'ma_ho_tro' => ma_yeu_cau()
            ]);
            return;
        }
        header('Content-Type: application/json; charset=utf-8');
        echo ma_hoa_json([
            'error' => ['code' => $ma, 'message' => $thong_bao, 'fields' => $cac_truong ?: doi_tuong_rong()],
            'meta' => ['request_id' => ma_yeu_cau()]
        ]);
    }

    /** Các header bảo mật giống thư viện helmet của bản Node. */
    private static function header_bao_mat(): void
    {
        header(
            "Content-Security-Policy: default-src 'self';base-uri 'self';font-src 'self' https: data:;form-action 'self';frame-ancestors 'self';img-src 'self' data:;object-src 'none';script-src 'self';script-src-attr 'none';style-src 'self' https: 'unsafe-inline'"
        );
        header('Cross-Origin-Opener-Policy: same-origin');
        header('Cross-Origin-Resource-Policy: same-origin');
        header('Origin-Agent-Cluster: ?1');
        header('Referrer-Policy: no-referrer');
        header('X-Content-Type-Options: nosniff');
        header('X-DNS-Prefetch-Control: off');
        header('X-Download-Options: noopen');
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Permitted-Cross-Domain-Policies: none');
        header('X-XSS-Protection: 0');
        header('X-Request-Id: ' . ma_yeu_cau());
        header_remove('X-Powered-By');
    }
}