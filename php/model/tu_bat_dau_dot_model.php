<?php
// =============================================================================
// TỰ BẮT ĐẦU ĐỢT KIỂM TRA LÔ KHI ĐẾN GIỜ (tránh trường hợp Ban giám đốc quên bấm "Bắt đầu").
//   Đợt kiểm tra lô (UC-13, LoaiDot = QUALITY_CHECK) đang "Đã lên lịch" (PLANNED) mà đã tới
//   giờ bắt đầu (BatDauLuc) thì hệ thống tự bắt đầu, giống hệt khi Ban giám đốc bấm nút:
//   gọi DotKiemTraQcModel::thao_tac_dot(..., 'start') → đợt và công việc chuyển "Đang thực hiện".
//   Người thực hiện ghi trong nhật ký là người lập đợt (Ban giám đốc).
//   Không tự bắt đầu đợt kiểm kê cả kho (LoaiDot = COUNT) vì bắt đầu loại đó sẽ khóa kho.
//   Host không chạy được cron nên việc kiểm tra chạy kèm mỗi yêu cầu của người đã đăng nhập,
//   tối đa 1 lần / 30 giây. Đợt chưa đủ điều kiện bắt đầu (chưa có lô thực tế, chưa tới ngày
//   nhận hàng của kế hoạch…) thì bỏ qua, giữ "Đã lên lịch" để Ban giám đốc xử lý như cũ.
//   Mọi lỗi ở đây chỉ ghi log, không làm hỏng trang người dùng đang mở.
// =============================================================================

class TuBatDauDotModel extends ModelCoSo
{
    private const CACH_GIAY = 30;
    private const TOI_DA_MOI_LAN = 20;

    public static function kiem_tra(): void
    {
        try {
            $tep = dirname(__DIR__) . '/du_lieu/tu_bat_dau_dot.txt';
            if (is_file($tep) && time() - filemtime($tep) < self::CACH_GIAY) {
                return;
            }
            @touch($tep);

            // Hai người mở trang cùng lúc thì chỉ một người chạy.
            $khoa = self::mot("SELECT GET_LOCK('warehouse:tu-bat-dau-dot',0) AS duoc_khoa");
            if ((int) ($khoa['duoc_khoa'] ?? 0) !== 1) {
                return;
            }
            try {
                $ds = self::tat_ca(
                    'SELECT MaBanGhi AS ma_dot, MaNguoiTao AS nguoi_lap, PhienBan AS phien_ban_dot' .
                        ' FROM DotKiemKe' .
                        " WHERE LoaiDot='QUALITY_CHECK' AND TrangThai='PLANNED'" .
                        ' AND BatDauLuc IS NOT NULL AND BatDauLuc <= UTC_TIMESTAMP(6)' .
                        ' ORDER BY MaBanGhi' .
                        ' LIMIT ' . self::TOI_DA_MOI_LAN
                );
                foreach ($ds as $d) {
                    self::bat_dau_mot_dot($d);
                }
            } finally {
                self::mot("SELECT RELEASE_LOCK('warehouse:tu-bat-dau-dot') AS nha_khoa");
            }
        } catch (Throwable $loi) {
            error_log('[tu-bat-dau-dot] ' . $loi->getMessage());
        }
    }

    /** Bắt đầu một đợt bằng đúng hàm mà nút "Bắt đầu" của Ban giám đốc gọi. */
    private static function bat_dau_mot_dot(array $d): void
    {
        try {
            $nguoi_lap = NguoiDungModel::lay((string) $d['nguoi_lap']);
            DotKiemTraQcModel::thao_tac_dot(
                $nguoi_lap,
                (string) $d['ma_dot'],
                ['version' => (int) $d['phien_ban_dot']],
                'start'
            );
        } catch (Throwable $loi) {
            // Chưa đủ điều kiện bắt đầu: giữ nguyên "Đã lên lịch".
            error_log('[tu-bat-dau-dot] Đợt ' . $d['ma_dot'] . ': ' . $loi->getMessage());
        }
    }
}