<?php
// =============================================================================
// GIỜ BẮT ĐẦU / KẾT THÚC CỦA ĐỢT KIỂM TRA VÀ CÔNG VIỆC
//   Giống src/shared/time-rules.js (range) và src/shared/qc-schedule-dates.js.
// =============================================================================

class LichKiemTraModel extends ModelCoSo
{
    /** Giá trị ngày giờ (chuỗi ISO có múi giờ, hoặc mili giây) → mili giây; không đọc được thì null. */
    public static function mili_giay($v): ?int
    {
        if (is_int($v)) {
            return $v;
        }
        if (!is_string($v) || cat_trang($v) === '') {
            return null;
        }
        try {
            $d = new DateTime($v, new DateTimeZone('UTC'));
        } catch (Throwable $loi) {
            return null;
        }
        return (int) $d->format('U') * 1000 + intdiv((int) $d->format('u'), 1000);
    }

    /** Ngày theo giờ Việt Nam của một thời điểm (giống localDay). */
    public static function ngay_vn($v): string
    {
        $ms = self::mili_giay($v);
        loi($ms === null, 'VALIDATION_ERROR', 'Thời gian bắt đầu không hợp lệ.');
        return gmdate('Y-m-d', intdiv($ms + 7 * 3600000, 1000));
    }

    /** Ngày bắt đầu kiểm tra: không ở quá khứ, không trước ngày nhận lô hàng muộn nhất (giống validateStart). */
    public static function kiem_ngay_bat_dau($bat_dau, array $ngay_nhan): void
    {
        $ngay = self::ngay_vn($bat_dau);
        kiem_ngay($ngay, 'start_at', true);
        $ngay_nhan = array_values(array_filter($ngay_nhan, 'co_gia_tri'));
        sort($ngay_nhan, SORT_STRING);
        $muon_nhat = $ngay_nhan ? end($ngay_nhan) : null;
        loi(
            $muon_nhat !== null && $ngay < $muon_nhat,
            'LOT_RECEIPT_DATE_REQUIRED',
            'Ngày bắt đầu kiểm tra không được trước ngày nhận lô hàng.',
            422,
            ['start_at' => ['Phải từ ngày nhận lô hàng trở đi']]
        );
    }

    /** Khoảng giờ [bắt đầu, kết thúc] tính bằng mili giây: có múi giờ, kết thúc sau bắt đầu, không bắt đầu ở ngày đã qua. */
    public static function khoang($bat_dau, $ket_thuc): array
    {
        $a = NguonYeuCauKhoModel::thoi_diem($bat_dau, 'start_at');
        $b = NguonYeuCauKhoModel::thoi_diem($ket_thuc, 'end_at');
        loi($b <= $a, 'VALIDATION_ERROR', 'Thời gian kết thúc phải sau bắt đầu.');
        loi(self::ngay_vn($a) < hom_nay(), 'VALIDATION_ERROR', 'Ngày bắt đầu không được trong quá khứ.');
        return [$a, $b];
    }
}
