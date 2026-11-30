<?php
// =============================================================================
// ĐỌC DỮ LIỆU DANH MỤC (UC-06, UC-07): danh mục, đơn vị, mặt hàng, kho, vị trí, nhà cung cấp, lô.
//   Giống src/modules/catalog/CatalogRepository.js (phần đọc). Phần thêm / sửa / xóa viết ở đợt 3.
// =============================================================================

class DuLieuDanhMucModel extends ModelCoSo
{
    private const BANG = [
        'categories' => 'LoaiHang',
        'warehouses' => 'Kho',
        'warehouse-locations' => 'ViTriKho',
        'suppliers' => 'NhaCungCap',
        'units' => 'DonViTinh',
        'items' => 'MatHang',
        'lots' => 'ChiTietLo'
    ];
    private const COT_DANH_SACH = [
        'items' =>
            't.*,u.Ten AS unit,n.TieuChuanNhap AS material_quality_standard,f.HanSuDungMacDinhNgay AS default_shelf_life_days',
        'lots' => 't.*,i.Ten AS item_name,h.Ma AS lot_header_code'
    ];
    private const NOI_BANG = [
        'items' =>
            ' JOIN DonViTinh u ON u.MaBanGhi = t.MaDonViTinh' .
            ' LEFT JOIN NguyenVatLieu n ON n.MaMatHang=t.MaBanGhi' .
            ' LEFT JOIN ThanhPham f ON f.MaMatHang=t.MaBanGhi',
        'lots' => ' JOIN MatHang i ON i.MaBanGhi=t.MaMatHang' . ' LEFT JOIN LoHang h ON h.MaBanGhi=t.MaLoHang'
    ];
    private const CHI_TIET = [
        'items' =>
            'SELECT t.*,u.Ten AS unit,c.Ten AS category_name,' .
            'n.TieuChuanNhap AS material_quality_standard,' .
            'f.HanSuDungMacDinhNgay AS default_shelf_life_days' .
            ' FROM MatHang t' .
            ' JOIN DonViTinh u ON u.MaBanGhi=t.MaDonViTinh' .
            ' JOIN LoaiHang c ON c.MaBanGhi=t.MaLoaiHang' .
            ' LEFT JOIN NguyenVatLieu n ON n.MaMatHang=t.MaBanGhi' .
            ' LEFT JOIN ThanhPham f ON f.MaMatHang=t.MaBanGhi' .
            ' WHERE t.MaBanGhi=?',
        'lots' =>
            'SELECT t.*,i.Ten AS item_name,h.Ma AS lot_header_code,u.Ten AS unit,' .
            's.Ten AS supplier_name,w.Ten AS workshop_name' .
            ' FROM ChiTietLo t' .
            ' JOIN MatHang i ON i.MaBanGhi=t.MaMatHang' .
            ' JOIN DonViTinh u ON u.MaBanGhi=i.MaDonViTinh' .
            ' LEFT JOIN LoHang h ON h.MaBanGhi=t.MaLoHang' .
            ' LEFT JOIN ChiTietDonMuaHang pl ON pl.MaBanGhi=t.MaChiTietDonMuaHang' .
            ' LEFT JOIN DonMuaHang po ON po.MaBanGhi=pl.MaDonMuaHang' .
            ' LEFT JOIN NhaCungCap s ON s.MaBanGhi=COALESCE(pl.MaNhaCungCap,po.MaNhaCungCap)' .
            ' LEFT JOIN KeHoachSanXuat pp ON pp.MaBanGhi=t.MaKeHoachSanXuat' .
            ' LEFT JOIN Xuong w ON w.MaBanGhi=pp.MaXuong' .
            ' WHERE t.MaBanGhi=?',
        'warehouses' =>
            'SELECT t.*,(SELECT Ten' .
            ' FROM Xuong' .
            ' WHERE MaBanGhi=t.MaXuong) AS workshop_name' .
            ' FROM Kho t' .
            ' WHERE t.MaBanGhi=?',
        'warehouse-locations' =>
            'SELECT t.*,(SELECT Ten' .
            ' FROM Kho' .
            ' WHERE MaBanGhi=t.MaKho) AS warehouse_name,(SELECT Ten' .
            ' FROM LoaiHang' .
            ' WHERE MaBanGhi=t.MaLoaiHangPhuTrach) AS category_name' .
            ' FROM ViTriKho t' .
            ' WHERE t.MaBanGhi=?'
    ];

    public static function ho_tro(string $loai): bool
    {
        return isset(self::BANG[$loai]);
    }

    /** Danh sách có lọc và phân trang (giống CatalogRepository.list). */
    public static function danh_sach(string $loai, array $q = []): array
    {
        loi(!self::ho_tro($loai), 'NOT_IMPLEMENTED', 'Chức năng chưa được triển khai với MySQL.', 501);
        $trang = phan_trang($q);
        [$loc, $tham_so] = self::bo_loc($loai, $q);
        $bang = self::BANG[$loai];
        $tong = (int) self::mot("SELECT COUNT(*) AS total FROM $bang t$loc", $tham_so)['total'];
        $dong = self::tat_ca(
            'SELECT ' .
                (self::COT_DANH_SACH[$loai] ?? 't.*') .
                " FROM $bang t" .
                (self::NOI_BANG[$loai] ?? '') .
                $loc .
                ' ORDER BY t.MaBanGhi DESC LIMIT ? OFFSET ?',
            [...$tham_so, $trang['per_page'], $trang['offset']]
        );
        $du_lieu = array_map([self::class, 'chuan_hoa'], $dong);
        if ($loai === 'suppliers') {
            $du_lieu = self::kem_hang_cung_cap($du_lieu);
        }
        return [
            'data' => $du_lieu,
            'meta' => [
                'page' => $trang['page'],
                'per_page' => $trang['per_page'],
                'total' => $tong,
                'total_pages' => (int) ceil($tong / $trang['per_page'])
            ]
        ];
    }

    public static function lay(string $loai, $ma): array
    {
        loi(!self::ho_tro($loai), 'NOT_IMPLEMENTED', 'Chức năng chưa được triển khai với MySQL.', 501);
        loi(!preg_match('/^\d+$/', (string) $ma), 'NOT_FOUND', 'Không tìm thấy dữ liệu.', 404);
        $dong = self::mot(
            self::CHI_TIET[$loai] ?? 'SELECT * FROM ' . self::BANG[$loai] . ' WHERE MaBanGhi = ?',
            [(string) $ma]
        );
        loi(!$dong, 'NOT_FOUND', 'Không tìm thấy dữ liệu.', 404);
        $dong = self::chuan_hoa($dong);
        return $loai === 'suppliers' ? self::kem_hang_cung_cap([$dong])[0] : $dong;
    }

    private static function bo_loc(string $loai, array $q): array
    {
        $dk = [];
        $ts = [];
        if (in_array($loai, ['items', 'categories'], true) && ($q['include_inactive'] ?? null) !== 'true') {
            $dk[] = 't.ConHoatDong=1';
        }
        if ($loai === 'categories' && !empty($q['kind'])) {
            loi(
                !in_array($q['kind'], ['MATERIAL', 'FINISHED_PRODUCT'], true),
                'VALIDATION_ERROR',
                'Nhóm danh mục không hợp lệ.'
            );
            $dk[] = 't.LoaiDanhMuc=?';
            $ts[] = $q['kind'];
        }
        if ($loai === 'items' && !empty($q['category_id'])) {
            loi(!la_ma($q['category_id']), 'VALIDATION_ERROR', 'Danh mục không hợp lệ.');
            $dk[] = 't.MaLoaiHang=?';
            $ts[] = (string) $q['category_id'];
        }
        if ($loai === 'lots' && !empty($q['lot_header_id'])) {
            loi(!la_ma($q['lot_header_id']), 'VALIDATION_ERROR', 'Lô tổng không hợp lệ.');
            $dk[] = 't.MaLoHang=?';
            $ts[] = (string) $q['lot_header_id'];
        }
        if (!empty($q['q'])) {
            kiem_chu($q['q'], 'q', 150);
            $chu = '%' . $q['q'] . '%';
            if ($loai === 'lots') {
                $dk[] = 't.Ma LIKE ?';
                $ts[] = $chu;
            } else {
                $dk[] = '(t.Ma LIKE ? OR t.Ten LIKE ?)';
                array_push($ts, $chu, $chu);
            }
        }
        if ($loai === 'items' && !empty($q['kind'])) {
            loi(
                !in_array($q['kind'], ['MATERIAL', 'FINISHED_PRODUCT'], true),
                'VALIDATION_ERROR',
                'Loại mặt hàng không hợp lệ.'
            );
            $dk[] = 't.Loai = ?';
            $ts[] = $q['kind'];
        }
        if (!empty($q['sampleOnly'])) {
            $dk[] =
                "t.Loai = 'FINISHED_PRODUCT' AND t.LaHangMau = 1 AND t.DaCongBo = 1 AND t.ConHoatDong = 1";
        }
        return [$dk ? ' WHERE ' . implode(' AND ', $dk) : '', $ts];
    }

    /** Nhà cung cấp kèm danh sách nguyên vật liệu đang cung cấp (theo bảng giá NCC). */
    private static function kem_hang_cung_cap(array $nha_cung_cap): array
    {
        $vat_lieu = self::tat_ca(
            'SELECT i.MaBanGhi,i.Ten,n.BangGiaNCC' .
                ' FROM MatHang i' .
                ' JOIN NguyenVatLieu n ON n.MaMatHang=i.MaBanGhi' .
                ' WHERE i.ConHoatDong=1'
        );
        return array_map(function ($ncc) use ($vat_lieu) {
            $ncc['supplied_items'] = [];
            foreach ($vat_lieu as $v) {
                foreach ($v['BangGiaNCC'] ?? [] as $gia) {
                    if ((string) $gia['supplier_id'] === (string) $ncc['id']) {
                        $ncc['supplied_items'][] = ['id' => (string) $v['id'], 'name' => $v['name']];
                        break;
                    }
                }
            }
            return $ncc;
        }, $nha_cung_cap);
    }

    /** Mã số → chuỗi, cờ is_… → đúng/sai, bỏ bảng giá NCC, LoaiDanhMuc → catalog_kind (giống normalize). */
    private static function chuan_hoa(array $r): array
    {
        $kq = array_merge($r, ['actions' => []]);
        unset($kq['BangGiaNCC']);
        if (array_key_exists('LoaiDanhMuc', $kq)) {
            $kq['catalog_kind'] = $kq['LoaiDanhMuc'];
            unset($kq['LoaiDanhMuc']);
        }
        foreach ($kq as $k => $v) {
            $k = (string) $k;
            if ($k === 'id' || str_ends_with($k, '_id')) {
                $kq[$k] = $v === null ? null : (string) $v;
            }
            if (str_starts_with($k, 'is_')) {
                $kq[$k] = (bool) $v;
            }
        }
        return $kq;
    }

    // ================================================================ ghi dữ liệu
    // Thêm / sửa / xóa kho, vị trí lưu kho, nhà cung cấp (danh mục và mặt hàng ở danh_muc_model, mat_hang_model).
    // Giống CatalogWriteService.js + catalog-input.js + catalog-store.js của bản Node.

    /** Trường được gửi khi thêm / sửa và trường bắt buộc của từng loại dữ liệu. */
    public const TRUONG = [
        'categories' => [
            'label' => 'danh mục',
            'create' => ['code', 'name', 'catalog_kind', 'description', 'image_path', 'is_active'],
            'edit' => ['version', 'name', 'catalog_kind', 'description', 'image_path', 'is_active'],
            'required' => ['name', 'catalog_kind'],
            'auto_code' => true
        ],
        'items' => [
            'label' => 'mặt hàng',
            'create' => [
                'code',
                'name',
                'kind',
                'category_id',
                'unit_id',
                'reference_price',
                'description',
                'image_path',
                'material_quality_standard',
                'default_shelf_life_days',
                'is_sample',
                'is_published',
                'is_active'
            ],
            'edit' => [
                'version',
                'name',
                'category_id',
                'unit_id',
                'reference_price',
                'description',
                'image_path',
                'material_quality_standard',
                'default_shelf_life_days',
                'is_sample',
                'is_published',
                'is_active'
            ],
            'required' => ['name', 'kind', 'category_id', 'unit_id', 'reference_price'],
            'auto_code' => true
        ],
        'warehouses' => [
            'label' => 'kho',
            'create' => ['code', 'name', 'address', 'is_active'],
            'edit' => ['name', 'address', 'is_active'],
            'required' => ['code', 'name']
        ],
        'warehouse-locations' => [
            'label' => 'vị trí kho',
            'create' => [
                'warehouse_id',
                'code',
                'name',
                'zone_name',
                'zone_category_id',
                'depth',
                'is_active'
            ],
            'edit' => ['name', 'zone_name', 'zone_category_id', 'depth', 'is_active'],
            'required' => ['warehouse_id', 'code', 'name']
        ],
        'suppliers' => [
            'label' => 'nhà cung cấp',
            'create' => ['code', 'name', 'phone', 'email', 'address', 'tax_code', 'is_active'],
            'edit' => ['name', 'phone', 'email', 'address', 'tax_code', 'is_active'],
            'required' => ['code', 'name']
        ]
    ];
    private const TEN_TRUONG = [
        'code' => 'Mã',
        'name' => 'Tên',
        'description' => 'Mô tả',
        'catalog_kind' => 'Nhóm danh mục',
        'kind' => 'Loại mặt hàng',
        'category_id' => 'Danh mục',
        'unit_id' => 'Đơn vị tính',
        'reference_price' => 'Giá tham khảo',
        'warehouse_id' => 'Kho',
        'address' => 'Địa chỉ',
        'phone' => 'Số điện thoại',
        'email' => 'Email',
        'tax_code' => 'Mã số thuế',
        'zone_name' => 'Tên khu',
        'material_quality_standard' => 'Tiêu chuẩn nhập',
        'default_shelf_life_days' => 'Hạn sử dụng mặc định'
    ];
    private const DO_DAI_TOI_DA = [
        'code' => 40,
        'name' => 150,
        'address' => 500,
        'phone' => 20,
        'email' => 254,
        'tax_code' => 30,
        'zone_name' => 120
    ];
    private const CHU_KHONG_BAT_BUOC = ['description', 'address', 'phone', 'email', 'tax_code'];

    public static function co_phien_ban(string $loai): bool
    {
        return in_array('version', self::TRUONG[$loai]['edit'], true);
    }

    private static function trong($v): bool
    {
        return $v === null || (is_string($v) && trim($v) === '');
    }

    private static function sai(bool $dieu_kien, string $thong_bao): void
    {
        loi($dieu_kien, 'VALIDATION_ERROR', $thong_bao);
    }

    /** Đọc và kiểm tra dữ liệu gửi lên; trả về [cột tiếng Anh => giá trị] (giống readInput). */
    public static function doc_du_lieu(string $loai, $b, string $che_do): array
    {
        chi_cac_truong($b, self::TRUONG[$loai][$che_do]);
        if ($che_do === 'create') {
            $thieu = array_filter(self::TRUONG[$loai]['required'], fn($k) => self::trong($b[$k] ?? null));
            self::sai(
                (bool) $thieu,
                'Vui lòng nhập đầy đủ thông tin: ' .
                    implode(', ', array_map(fn($k) => self::TEN_TRUONG[$k] ?? $k, $thieu)) .
                    '.'
            );
        } else {
            self::sai(!array_diff(array_keys($b), ['version']), 'Không có nội dung cần sửa.');
        }
        $gia_tri = [];
        foreach ($b as $k => $v) {
            if ($k === 'version') {
                continue;
            }
            if ($k === 'code' && !empty(self::TRUONG[$loai]['auto_code']) && self::trong($v)) {
                continue;
            }
            $gia_tri[$k === 'catalog_kind' ? 'LoaiDanhMuc' : $k] = self::doc_truong($k, $v, $loai);
        }
        return $gia_tri;
    }

    private static function doc_truong(string $k, $v, string $loai)
    {
        switch ($k) {
            case 'catalog_kind':
            case 'kind':
                self::sai(
                    !in_array($v, ['MATERIAL', 'FINISHED_PRODUCT'], true),
                    'Chọn nhóm Nguyên vật liệu hoặc Thành phẩm.'
                );
                return $v;
            case 'category_id':
            case 'unit_id':
            case 'warehouse_id':
                self::sai(!la_ma($v), (self::TEN_TRUONG[$k] ?? $k) . ' không hợp lệ.');
                return (string) $v;
            case 'zone_category_id':
                if (self::trong($v)) {
                    return null;
                }
                self::sai(!la_ma($v), 'Nhóm hàng của khu không hợp lệ.');
                return (string) $v;
            case 'depth':
                $sau = is_numeric($v) ? $v + 0 : null;
                self::sai(!is_int($sau) || $sau < 1 || $sau > 100, 'Độ sâu vị trí phải từ 1 đến 100.');
                return $sau;
            case 'reference_price':
                $chu = is_int($v) || is_float($v) ? (string) $v : $v;
                self::sai(
                    !is_string($chu) || !preg_match('/^-?\d+(\.\d+)?$/', trim($chu)),
                    'Giá tham khảo phải là số. Vui lòng nhập lại.'
                );
                self::sai(
                    str_starts_with(trim($chu), '-'),
                    'Giá tham khảo không được nhỏ hơn 0. Vui lòng nhập lại.'
                );
                return tien(gia(trim($chu)));
            case 'default_shelf_life_days':
                self::sai(
                    $v !== null && (!is_int($v) || $v < 1 || $v > 36500),
                    'Hạn sử dụng mặc định phải là số ngày từ 1 đến 36500.'
                );
                return $v;
            case 'material_quality_standard':
                if (self::trong($v)) {
                    return null;
                }
                self::sai(!is_string($v) || do_dai($v) > 1000, 'Tiêu chuẩn nhập không hợp lệ hoặc quá dài.');
                return trim($v);
            case 'image_path':
                return AnhDanhMucModel::kiem_duong_dan($v, $loai);
            case 'is_active':
            case 'is_sample':
            case 'is_published':
                self::sai(!is_bool($v), $k . ' phải là true hoặc false.');
                return $v ? 1 : 0;
        }
        $nhan = self::TEN_TRUONG[$k] ?? $k;
        self::sai(
            !in_array($k, self::CHU_KHONG_BAT_BUOC, true) && self::trong($v),
            'Vui lòng nhập đầy đủ thông tin: ' . $nhan . '.'
        );
        self::sai(
            $v !== null && (!is_string($v) || do_dai($v) > (self::DO_DAI_TOI_DA[$k] ?? 5000)),
            $nhan . ' không hợp lệ hoặc quá dài.'
        );
        self::sai(
            $k === 'email' && $v && !preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/', $v),
            'Email không hợp lệ.'
        );
        return $v ? trim($v) : null;
    }

    /** Lỗi trùng mã / đang được dùng của MySQL → thông báo dễ hiểu (giống catalog-store transaction). */
    public static function giao_dich_danh_muc(callable $cong_viec)
    {
        try {
            return self::giao_dich($cong_viec);
        } catch (PDOException $loi) {
            if (($loi->errorInfo[1] ?? null) === 1062) {
                throw new LoiNghiepVu(409, 'DUPLICATE', 'Mã hoặc tên đã tồn tại.');
            }
            if (($loi->errorInfo[1] ?? null) === 1451) {
                throw new LoiNghiepVu(409, 'IN_USE', 'Không thể xóa vì dữ liệu đang được sử dụng.');
            }
            throw $loi;
        }
    }

    /** Tên cột tiếng Việt của một trường tiếng Anh. */
    public static function cot(string $truong): string
    {
        static $ten = null;
        $ten ??= (require __DIR__ . '/../config/ten_cot_csdl.php')['columns'];
        return $ten[$truong] ?? $truong;
    }

    public static function khoa_dong(string $loai, $ma): array
    {
        $dong = self::mot('SELECT * FROM ' . self::BANG[$loai] . ' WHERE MaBanGhi=? FOR UPDATE', [
            (string) $ma
        ]);
        loi(
            !$dong,
            'NOT_FOUND',
            'Không tìm thấy ' . self::TRUONG[$loai]['label'] . '. Vui lòng tải lại danh sách.',
            404
        );
        return $dong;
    }

    public static function them_dong(string $loai, array $gia_tri): string
    {
        $cot = array_map([self::class, 'cot'], array_keys($gia_tri));
        return self::ghi(
            'INSERT INTO ' .
                self::BANG[$loai] .
                ' (' .
                implode(',', $cot) .
                ') VALUES (' .
                self::dau_hoi($cot) .
                ')',
            array_values($gia_tri)
        );
    }

    public static function sua_dong(string $loai, $ma, array $gia_tri): void
    {
        $gan = array_map(fn($k) => self::cot($k) . '=?', array_keys($gia_tri));
        if (self::co_phien_ban($loai)) {
            $gan[] = 'PhienBan=PhienBan+1';
        }
        if (!$gan) {
            return;
        }
        self::ghi('UPDATE ' . self::BANG[$loai] . ' SET ' . implode(',', $gan) . ' WHERE MaBanGhi=?', [
            ...array_values($gia_tri),
            (string) $ma
        ]);
    }

    public static function xoa_dong(string $loai, $ma): void
    {
        self::ghi('DELETE FROM ' . self::BANG[$loai] . ' WHERE MaBanGhi=?', [(string) $ma]);
    }

    /** Tên đã có ở bản ghi khác thì báo trùng. */
    public static function kiem_ten_chua_dung(string $loai, ?string $ten, $tru_ma = 0): void
    {
        if (!$ten) {
            return;
        }
        $trung = self::mot(
            'SELECT MaBanGhi FROM ' . self::BANG[$loai] . ' WHERE Ten=? AND MaBanGhi<>? LIMIT 1',
            [$ten, (string) $tru_ma]
        );
        loi(
            (bool) $trung,
            'DUPLICATE',
            'Tên ' . self::TRUONG[$loai]['label'] . ' đã tồn tại. Vui lòng nhập tên khác.',
            409
        );
    }

    /** Mã tự sinh: DM-001, NVL-012, TP-003… */
    public static function ma_tiep_theo(string $loai, string $tien_to): string
    {
        $so = [0];
        foreach (
            self::tat_ca('SELECT Ma FROM ' . self::BANG[$loai] . ' WHERE Ma LIKE ?', [$tien_to . '-%'])
            as $r
        ) {
            $duoi = substr($r['code'], strlen($tien_to) + 1);
            if (preg_match('/^\d+$/', $duoi)) {
                $so[] = (int) $duoi;
            }
        }
        return $tien_to . '-' . str_pad((string) (max($so) + 1), 3, '0', STR_PAD_LEFT);
    }

    public static function nhat_ky(array $u, string $loai, $ma, string $hanh_dong, $truoc, $sau): void
    {
        self::ghi(
            'INSERT INTO NhatKyHeThong (MaNguoiThucHien,LoaiTaiNguyen,MaTaiNguyen,HanhDong,' .
                'DuLieuTruoc,DuLieuSau,MaYeuCau)' .
                ' VALUES (?,?,?,?,?,?,?)',
            [
                $u['id'],
                $loai,
                (string) $ma,
                $hanh_dong,
                $truoc ? ma_hoa_json($truoc) : null,
                $sau ? ma_hoa_json($sau) : null,
                ma_yeu_cau()
            ]
        );
    }

    public static function them(array $u, string $loai, $b): string
    {
        $gia_tri = self::doc_du_lieu($loai, $b, 'create');
        $gia_tri['is_active'] ??= 1;
        return self::giao_dich_danh_muc(function () use ($u, $loai, $gia_tri) {
            if ($loai === 'warehouse-locations') {
                loi(
                    !self::mot('SELECT MaBanGhi FROM Kho WHERE MaBanGhi=? AND ConHoatDong=1', [
                        $gia_tri['warehouse_id']
                    ]),
                    'VALIDATION_ERROR',
                    'Kho không tồn tại hoặc đã ngừng hoạt động.'
                );
            }
            $ma = self::them_dong($loai, $gia_tri);
            self::nhat_ky($u, $loai, $ma, 'CREATE', null, $gia_tri);
            return $ma;
        });
    }

    public static function sua(array $u, string $loai, $ma, $b): void
    {
        $thay_doi = self::doc_du_lieu($loai, $b, 'edit');
        self::giao_dich_danh_muc(function () use ($u, $loai, $ma, $thay_doi) {
            $hien_tai = self::khoa_dong($loai, $ma);
            self::sua_dong($loai, $ma, $thay_doi);
            self::nhat_ky($u, $loai, $ma, 'UPDATE', $hien_tai, $thay_doi);
        });
    }

    public static function xoa(array $u, string $loai, $ma): void
    {
        self::giao_dich_danh_muc(function () use ($u, $loai, $ma) {
            $hien_tai = self::khoa_dong($loai, $ma);
            self::xoa_dong($loai, $ma);
            self::nhat_ky($u, $loai, $ma, 'DELETE', $hien_tai, null);
        });
    }
}
