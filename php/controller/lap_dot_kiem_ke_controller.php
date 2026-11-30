<?php

class LapDotKiemKeController extends ControllerCoSo
{
    public static function nguon(): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['DIRECTOR']);
        self::tra_ve(LapDotKiemKeModel::nguon(self::$nguoi_dung));
    }

    public static function tao(): void
    {
        kiem_vai_tro(self::$nguoi_dung, ['DIRECTOR']);
        self::tra_ve(LapDotKiemKeModel::tao(self::$nguoi_dung, self::$du_lieu), 201);
    }
}
