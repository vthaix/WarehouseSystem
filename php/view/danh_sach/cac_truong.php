<?php
// Hiện mọi trường của một bản ghi (giống resources/fields.ejs): trường thường thành danh sách
// "tên – giá trị", trường con (dòng chi tiết…) lặp lại cùng cách hiện.
if (!function_exists('hien_cac_truong')) {
    function hien_cac_truong($gia_tri): void
    {
        $ten = dieu_huong('fields');
        $la_doi_tuong = fn($v) => is_array($v);
        echo "\n";
        if (is_array($gia_tri) && array_is_list($gia_tri)) {
            foreach ($gia_tri as $i => $muc) {
                echo '<div class="panel content"><h3>Dòng ', $i + 1, '</h3>';
                if ($la_doi_tuong($muc)) {
                    hien_cac_truong($muc);
                } else {
                    echo '<p>', e(hien_thi($muc)), '</p>';
                }
                echo '</div>';
            }
            echo "\n\n";
            return;
        }
        echo '<dl>';
        foreach ($gia_tri as $k => $v) {
            $k = (string) $k;
            if (
                $k === 'actions' ||
                $k === 'id' ||
                $k === 'version' ||
                str_ends_with($k, '_id') ||
                $k === 'created_by' ||
                empty($ten[$k]) ||
                $la_doi_tuong($v)
            ) {
                continue;
            }
            echo '<dt>', e($ten[$k]), '</dt><dd>';
            if ($k === 'image_path' && $v) {
                echo '<img class="category-detail-image" src="', e($v), '" alt="Ảnh danh mục">';
            } else {
                echo e($k === 'status' ? (nhan($v) ?? $v) : hien_thi($v, $k, $gia_tri));
            }
            echo '</dd>';
        }
        echo "</dl>\n";
        foreach ($gia_tri as $k => $v) {
            $k = (string) $k;
            if ($k === 'actions' || empty($ten[$k]) || !$la_doi_tuong($v)) {
                continue;
            }
            echo '<h2>', e($ten[$k]), '</h2>';
            if ($k === 'roles') {
                echo '<p>', e(hien_thi($v, $k)), '</p>';
            } else {
                hien_cac_truong($v);
            }
        }
        echo "\n\n";
    }
}