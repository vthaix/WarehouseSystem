# Sweet Bakery – Hệ thống quản lý kho (bản PHP)

Hướng dẫn cho các thành viên nhóm: chạy hệ thống trên máy, đọc code theo thứ tự nào, UC của mình nằm ở file nào, hàm nào.

> Bản đang dùng là **PHP thuần, mô hình MVC, không framework**, nằm trong thư mục `php/`.
> Thư mục `app/` là bản Node cũ, chỉ giữ để tham khảo. Giao diện, dữ liệu và chức năng của hai bản giống hệt nhau.

---

## 1. Chạy trên máy

1. Mở XAMPP, bật **MySQL**. Vào phpMyAdmin, tạo một CSDL (ví dụ `warehouse`), chọn **Import** và nạp file `backups/warehouse.sql`. File này đã có sẵn dữ liệu test cho từng test case.
2. Mở file `docker-php/ket_noi_csdl.env` và sửa `DB_NAME`, `DB_USER`, `DB_PASSWORD` cho đúng CSDL vừa tạo. Giữ nguyên `DB_HOST=host.docker.internal`, vì đây là địa chỉ để container nhìn ra MySQL trên máy.
3. Ở thư mục gốc dự án, chạy:
   ```bash
   docker compose up -d --build
   ```
4. Mở http://localhost:3320. Mật khẩu của mọi tài khoản là **`123456`**.

| Tài khoản | Vai trò |
| --- | --- |
| `admin` | Quản trị hệ thống (quản lý tài khoản) |
| `customer`, `customer2` | Khách hàng |
| `planner` | Bộ phận lập kế hoạch |
| `director` | Ban giám đốc |
| `purchaser` | Bộ phận mua hàng |
| `manager` | Quản lý kho |
| `staff`, `staff2` | Nhân viên kho |
| `qc`, `qc2`, `qc3` | Nhân viên QA/QC |
| `stocktaker`, `stocktaker2`, `stocktaker3` | Ban kiểm kê |
| `workshop` (xưởng ahtor), `workshop2` (xưởng edxn), `workshop3` | Chủ xưởng |

Muốn test test case nào, xem bảng tra **[app/docs/DU_LIEU_TEST_MAC_DINH.md](app/docs/DU_LIEU_TEST_MAC_DINH.md)**: test case đó dùng tài khoản nào, vào màn hình nào, chọn bản ghi mã gì. Mỗi bản ghi có nhãn `[UC-xx-TCyyy]` trong ghi chú hoặc tên. Làm xong muốn đưa dữ liệu về ban đầu thì bấm nút **Xóa dữ liệu test** trong app.

Không có Docker thì có thể chép nội dung thư mục `php/` vào `htdocs` của XAMPP. Khi đó sửa thông tin CSDL trực tiếp trong `php/config/cau_hinh.php`, cách làm giống lúc đưa lên InfinityFree (mục 8).

warehouse-mono-app-1	App Express	http://localhost:3000

warehouse-mono-mysql-1	MySQL 8.4 trong container, CSDL 
warehouse_db	chỉ trong Docker

warehouse-mono-adminer-1	Xem CSDL	http://localhost:8080 (server mysql, user warehouse, mk warehouse123)

---

## 2. Bức tranh tổng thể: một thao tác đi qua những đâu

```text
Trình duyệt (HTML + JS trong php/view/tai_nguyen/js)
   │  bấm nút → JS gọi api("/api/v1/...")             (hàm api() trong app.js)
   ▼
php/.htaccess        mọi đường dẫn (trừ CSS/JS/ảnh) chuyển về index.php
   ▼
php/index.php        nạp các file config, tự nạp lớp, gọi ControllerCoSo::xu_ly_yeu_cau()
   ▼
ControllerCoSo       đọc phiên đăng nhập → tìm đường dẫn trong config/tuyen_duong.php
   │                 → kiểm tra đăng nhập, mã chống giả mạo form (CSRF), chống gửi trùng
   ▼
XxxController::ham() kiểm tra vai trò, lấy dữ liệu gửi lên, gọi model
   ▼
XxxModel::ham()      kiểm tra nghiệp vụ, chạy SQL trong giao dịch, ghi nhật ký
   ▼
ControllerCoSo::tra_ve()  trả JSON về trình duyệt → JS vẽ lại bảng / báo "Đã lưu…"
```

- **Trang web** (danh sách, chi tiết, tổng quan) do controller gọi `hien_trang()` để ghép view PHP trong `php/view/` thành HTML.
- **Nút bấm, form** gọi API `/api/v1/...`; API trả về JSON.
- Lỗi nghiệp vụ được báo bằng hàm `loi(...)`. Hàm này ném `LoiNghiepVu`, rồi `xu_ly_yeu_cau()` bắt lại và trả về thông báo lỗi bằng tiếng Việt.

---

## 3. Lộ trình đọc code (đọc theo thứ tự)

### Bước 1 – Cửa vào và cấu hình (khoảng 30 phút)

| File | Đọc gì |
| --- | --- |
| `php/index.php` | Cửa vào duy nhất. Xem `spl_autoload_register`: tên lớp `DonHangModel` được tự tìm ở file `model/don_hang_model.php`. |
| `php/.htaccess` | Cách chuyển đường dẫn về `index.php`; chặn mở trực tiếp `config/`, `model/`… |
| `php/config/cau_hinh.php` | Thông tin kết nối CSDL, bật/tắt nút xóa dữ liệu test, thời gian hết phiên. |
| `php/config/ket_noi_csdl.php` | Hàm `csdl()`: một kết nối PDO dùng chung cho cả yêu cầu. |
| `php/config/tuyen_duong.php` | **Bản đồ của cả hệ thống**: đường dẫn → `Controller@ham`. Muốn biết nút X gọi hàm nào thì tìm ở đây. |

### Bước 2 – Lớp cha của controller và model (khoảng 1 giờ)

**`php/controller/controller_co_so.php`** (lớp `ControllerCoSo`)

| Hàm | Làm gì |
| --- | --- |
| `xu_ly_yeu_cau()` | Xử lý một yêu cầu từ đầu đến cuối; bắt mọi lỗi. |
| `chon_tuyen()`, `chay_neu_khop()` | Tìm đường dẫn khớp trong `tuyen_duong.php` rồi gọi `Lop::ham(...)`; `{id}` trên đường dẫn được truyền vào làm tham số. |
| `nap_nguoi_dung()` | Lấy người đang đăng nhập; controller dùng qua `self::$nguoi_dung`. |
| `kiem_csrf()` | Kiểm tra mã chống giả mạo form. |
| `bat_dau_chong_lap()` | Chống gửi trùng: bấm Lưu 2 lần, hoặc mất mạng rồi bấm lại, chỉ lưu một lần (dựa vào `Idempotency-Key`). |
| `tra_ve()`, `khong_noi_dung()`, `chuyen_trang()`, `hien_trang()` | Trả JSON, trả rỗng, chuyển trang, hiện trang HTML. |
| `bao_loi()` | Trả lỗi dạng JSON (API) hoặc trang lỗi (web). |

Các thuộc tính dùng trong mọi controller: `self::$nguoi_dung` (người đang đăng nhập), `self::$du_lieu` (dữ liệu form/JSON gửi lên), `self::$tham_so` (tham số trên URL, ví dụ `?q=...&page=2`).

**`php/model/model_co_so.php`** (lớp `ModelCoSo`)

| Hàm | Làm gì |
| --- | --- |
| `tat_ca($sql, $tham_so)` | Chạy SELECT, trả về nhiều dòng. |
| `mot($sql, $tham_so)` | Trả về một dòng, hoặc `null`. |
| `ghi($sql, $tham_so)` | INSERT/UPDATE/DELETE; trả mã vừa thêm. |
| `giao_dich(function () {...})` | Chạy cả khối trong **một giao dịch**: lỗi giữa chừng thì hoàn tác hết. |
| `dau_hoi([...])` | Tạo chuỗi `?,?,?` cho `IN (...)`. |
| `doi_kieu()` | Đổi kiểu dữ liệu trả ra: số lớn và số thập phân thành chuỗi, ngày giờ thành dạng `2026-11-28T03:04:05.000Z`, cột JSON thành mảng. |

> **Điểm quan trọng nhất:** SQL viết bằng **tên bảng/cột tiếng Việt** (`DonHang.TrangThai`), nhưng kết quả trả ra mang **tên tiếng Anh** (`status`). Bảng đối chiếu tên nằm trong `php/config/ten_cot_csdl.php`. Lý do: JS trên trình duyệt giữ nguyên từ bản cũ và đọc tên tiếng Anh.
> Ví dụ: `self::mot('SELECT * FROM DonHang WHERE MaBanGhi = ?', [$ma])` trả về `['id' => '5', 'code' => 'DH-...', 'status' => 'SUBMITTED', 'version' => 3, ...]`.

### Bước 3 – Hàm dùng chung (đọc lướt, gặp thì tra lại)

**`php/config/ham_chung.php`**

| Hàm | Dùng để |
| --- | --- |
| `loi($dieu_kien, $ma, $thong_bao, $trang_thai)` | Nếu điều kiện đúng thì dừng và báo lỗi. Dùng ở khắp nơi. |
| `chi_cac_truong($du_lieu, [...])` | Chỉ cho phép các trường đã liệt kê; có trường lạ thì báo lỗi. |
| `kiem_chu()`, `kiem_ngay()`, `so_luong()`, `gia()` | Kiểm tra chữ, ngày, số lượng, giá tiền gửi lên. |
| `kiem_phien_ban($dong, $phien_ban)` | **Chống ghi đè**: hai người cùng sửa một bản ghi thì người lưu sau bị báo "dữ liệu đã thay đổi" (cột `PhienBan`). |
| `kiem_trang_thai($dong, [...])` | Chỉ cho thao tác khi bản ghi đang ở trạng thái cho phép. |
| `xac_nhan_vuot()` | Hỏi "Số lượng vượt mức, có tiếp tục không?" (tham số `confirm_plan_overage`). |
| `phan_trang()` | Đọc `page`, `per_page` để chia trang. |
| `e($gia_tri)` | Chống chèn mã khi in ra HTML trong view. |

**`php/config/phan_quyen.php`**: `kiem_vai_tro($u, ['PLANNER'])` báo lỗi nếu người dùng không có vai trò đó; `co_vai_tro()` chỉ trả đúng/sai. Danh sách vai trò của từng chức năng nằm trong `config/quyen_truy_cap.php`; menu nằm trong `config/dieu_huong.php`.

**`php/config/phien_dang_nhap.php`** (lớp `Phien`): phiên lưu trong bảng `PhienDangNhap`, hết hạn sau 30 phút không thao tác và tối đa 8 giờ.

**`php/config/trinh_bay.php`**: `hien_so()`, `hien_ngay()`, `nhan()` đổi giá trị sang dạng người đọc, ví dụ `1500.5` thành "1.500,5" và `SUBMITTED` thành "Chờ tiếp nhận".

### Bước 4 – Đăng nhập (UC-01), một luồng ngắn để làm quen

`DangNhapController::api_dang_nhap()` → `NguoiDungModel::xac_thuc()`:
- đếm số lần đăng nhập sai (5 lần trong 15 phút thì khóa tạm, bảng `LanThuDangNhap`);
- so mật khẩu bằng `kiem_mat_khau()`; mật khẩu được băm scrypt dạng `muối:kết_quả`, xem hàm `scrypt()`;
- đúng thì ghi `NhatKyHeThong` và tạo phiên mới bằng `Phien::tao_lai()`.

### Bước 5 – Đi theo một UC từ nút bấm đến CSDL (UC-29 Tiếp nhận đơn hàng)

1. **Trình duyệt:** `php/view/tai_nguyen/js/order-receiving.js` mở hộp "Tiếp nhận đơn hàng". Khi bấm xác nhận, hàm `api()` gửi `POST /api/v1/customer-orders/{id}/receive` kèm `{version}`.
2. **Tuyến đường:** trong `config/tuyen_duong.php` có dòng `['POST', '/api/v1/customer-orders/{id}/receive', 'DonHangController@tiep_nhan']`.
3. **Controller:** `DonHangController::tiep_nhan($ma)` kiểm tra vai trò `PLANNER`, rồi gọi model.
4. **Model:** `DonHangModel::tiep_nhan($u, $ma, $b)`:
   - `chi_cac_truong($b, ['version'])`: chỉ nhận trường `version`;
   - `self::giao_dich(...)`: đọc đơn và khóa dòng, chỉ cho tiếp nhận khi trạng thái là `SUBMITTED`;
   - `kiem_phien_ban()`: chặn trường hợp khách vừa sửa đơn;
   - `UPDATE DonHang SET TrangThai='RECEIVED', ... PhienBan=PhienBan+1`;
   - `nhat_ky(...)`: ghi lịch sử thao tác;
   - trả về `chi_tiet()` của đơn sau khi cập nhật.
5. **Trả về:** `tra_ve()` gửi JSON. JS đóng hộp thoại, báo thành công và tải lại danh sách.

Mọi UC khác đều đi đúng 5 bước này. Chỉ cần tìm đường dẫn trong `tuyen_duong.php` rồi đọc tiếp hàm controller và hàm model tương ứng.

### Bước 6 – View (phần giao diện in từ server)

| Thư mục | Nội dung |
| --- | --- |
| `view/bo_cuc/` | Khung trang: `trang.php` (khung chung), `dau_trang.php`, `menu.php`, `cuoi_trang.php`. |
| `view/danh_sach/` | Trang danh sách và trang chi tiết dùng chung cho mọi chức năng (`danh_sach.php`, `chi_tiet.php`, `cac_truong.php`). Dữ liệu chuẩn bị ở `TrangChuController::trang_chuc_nang()` và `chi_tiet()`. |
| `view/trang_chu/tong_quan.php` | Trang tổng quan; số liệu lấy từ `TongQuanModel`. |
| `view/dang_nhap/`, `view/don_hang/dat_hang.php`, `view/kho/tra_cuu.php`, `view/loi/` | Trang đăng nhập, trang đặt hàng, sơ đồ tra cứu kho, trang lỗi. |
| `view/tai_nguyen/` | CSS, JS, ảnh, font. **JS giữ nguyên từ bản cũ**: form, hộp thoại và bảng đều do JS vẽ, sau đó gọi API. |

Các file JS nên biết: `app.js` (hàm `api()`, tải bảng), `forms.js` (dựng form, hàm `options()` lấy dữ liệu cho ô chọn qua `/api/v1/lookup/...`), `workflow-forms.js` (form theo nghiệp vụ). Các file `ucXX-*.js` là phần riêng của từng UC.

---

## 4. UC nào nằm ở file nào

Đường dẫn API viết gọn, đã bỏ phần đầu `/api/v1`. Mỗi file model đều có chú thích ở đầu, ghi rõ dùng bảng nào.

### Trần Văn Thái – UC-29, 06.x, 07.x, 08, 09, 13

> Các file của UC này **không có chú thích trong code**. Giải thích chi tiết từng hàm nằm ở **[app/docs/DOC_CODE_UC_THAI_PHP.md](app/docs/DOC_CODE_UC_THAI_PHP.md)**.

| UC | Đường dẫn | Controller → Model |
| --- | --- | --- |
| UC-29 Tiếp nhận đơn hàng | `POST customer-orders/{id}/receive` | `DonHangController::tiep_nhan` → `DonHangModel::tiep_nhan` |
| UC-06 / 06.1–06.3 Danh mục kho (xem/thêm/xóa/sửa) | `categories` | `DuLieuDanhMucController::danh_sach / them / xoa / sua` → `DanhMucModel::them / xoa / sua` |
| UC-07 / 07.1–07.3 Dữ liệu danh mục: mặt hàng, kho, vị trí, nhà cung cấp | `items`, `warehouses`, `warehouse-locations`, `suppliers` | `DuLieuDanhMucController` → `MatHangModel::them / sua / xoa` (mặt hàng), `DuLieuDanhMucModel::them / sua / xoa` (các loại còn lại) |
| Ghi nhận lô theo đơn mua | `POST lots` | `LoHangController::tao` → `LoHangModel::tao` |
| UC-08 / UC-09 Quản lý nhập / xuất kho (phân công) | `GET stock-requests/{id}/allocations`, `POST .../dispatch`, `POST tasks/{id}/cancelAllocation` | `PhanCongKhoController` → `PhanCongKhoModel::xem_truoc / phan_cong / huy_phan_cong`; thứ tự lấy lô và gợi ý ô cất hàng: `ThuTuLuuKhoModel::so_sanh / goi_y` |
| UC-13 Lập đợt kiểm kê | `GET task-inspection-sources`, `POST tasks` | `LapDotKiemKeController::nguon / tao` → `LapDotKiemKeModel::nguon / tao`; phạm vi lô cần kiểm: `PhamViKiemModel` |

### Vũ Uyên Thy – UC-17, 18, 19, 20, 21, 25.x

| UC | Đường dẫn | Controller → Model |
| --- | --- | --- |
| UC-17 Phê duyệt đề xuất xử lý ngoại lệ | `POST exception-proposals/{id}/review` | `XuLyNgoaiLeController::duyet` → `XuLyNgoaiLeModel::duyet` |
| UC-18 Danh sách hàng tồn kho | `reports/inventory` (+ `/export`) | `BaoCaoKhoController::xem / xuat_csv` → `BaoCaoKhoModel::lay_bao_cao / csv` |
| UC-19 / UC-20 Hồ sơ xuất / nhập kho | `reports/stock-documents`, `stock-documents` (+ `/export`) | `BaoCaoKhoModel::lay_bao_cao`; `KhoController::danh_sach_phieu / xuat_csv` → `PhieuKhoModel::danh_sach / xuat_csv` |
| UC-21 Báo cáo kiểm kê | `reports/stocktakes` (+ `/export`) | `BaoCaoKhoModel::lay_bao_cao / csv` |
| UC-25 / 25.1 / 25.2 Quản lý, sửa, xóa công việc | `tasks`, `PATCH tasks/{id}`, `DELETE tasks/{id}` | `CongViecController::danh_sach / sua / huy` → `CongViecModel::danh_sach / sua / huy` |

### Trương Bảo Huy – UC-31, 14, 23, 24.x, 27

| UC | Đường dẫn | Controller → Model |
| --- | --- | --- |
| UC-31 Phê duyệt kế hoạch sản xuất | `POST production-plans/{id}/review` | `KeHoachSanXuatController::duyet` → `KeHoachSanXuatModel::duyet` |
| UC-14 Xem đơn mua hàng | `purchase-orders` | `DonMuaHangController::danh_sach / chi_tiet` → `DonMuaHangModel` |
| UC-27 Mua hàng | `POST purchase-orders`, `source-imports/...` | `DonMuaHangController::tao` → `DonMuaHangModel::tao`; điền sẵn form từ kế hoạch: `NhapNguonModel::ke_hoach_mua_cho_dat / xem_truoc` |
| UC-23 Lập yêu cầu nhập/xuất | `POST stock-requests`, `stock-request-workflow-sources` | `YeuCauKhoController::tao / nguon_chon_duoc` → `YeuCauKhoModel::tao`; nguồn yêu cầu: `NguonYeuCauKhoModel` |
| UC-24 / 24.1 / 24.2 Quản lý, sửa, xóa yêu cầu | `stock-requests`, `PATCH`, `DELETE stock-requests/{id}` | `YeuCauKhoController::danh_sach / sua / huy` → `YeuCauKhoModel::danh_sach / sua / huy` |

### Trần Quốc Tuấn – UC-04, 05.x, 10, 11.x, 35

| UC | Đường dẫn | Controller → Model |
| --- | --- | --- |
| UC-04 Lập kế hoạch sản xuất | `POST production-plans` | `KeHoachSanXuatController::tao` → `KeHoachSanXuatModel::tao`; định lượng theo công thức: `CongThucSanXuatModel::tinh` |
| UC-04 Lập kế hoạch mua / bán | `POST business-plans` | `KeHoachMuaBanController::tao` → `KeHoachMuaBanModel::tao`; kế hoạch bù từ biên bản: `BienBanKiemKeModel::nguon_bu` |
| UC-05 Sửa / hủy kế hoạch sản xuất | `PATCH production-plans/{id}`, `POST .../cancel` | `KeHoachSanXuatModel::sua / huy` |
| UC-05.1 / 05.2 Sửa / xóa kế hoạch mua-bán | `PATCH / DELETE business-plans/{id}` | `KeHoachMuaBanModel::sua / xoa` |
| UC-10 / UC-11 / 11.01 / 11.02 Nhập kho, xuất kho (ghi phiếu) | `POST stock-documents`, `POST tasks/{id}/postTask` | `KhoController::ghi_so / ghi_so_theo_viec` → `PhieuKhoModel::ghi_so` (cập nhật `TonKho`, `BienDongKho`) |
| UC-35 Báo cáo thành phẩm | `finished-reports` | `BaoCaoController::tao / sua / gui` → `BaoCaoThanhPhamModel::tao / sua / gui` |

### Trần Như Ý – UC-01, 12.x, 15, 28, 34

| UC | Đường dẫn | Controller → Model |
| --- | --- | --- |
| UC-01 Đăng nhập | `POST auth/login` | `DangNhapController::api_dang_nhap` → `NguoiDungModel::xac_thuc` (xem bước 4) |
| UC-12 / 12.1–12.3 Kết quả QC (xem/thêm/sửa/xóa) | `qc-inspections` | `KiemTraQcController::danh_sach / tao / sua / xoa` → `KiemTraQcModel`; đợt kiểm tra: `DotKiemTraQcModel`; thực kiểm theo kế hoạch mua: `ThucKiemKeHoachMuaModel` |
| UC-15 Thực hiện kiểm kê | `POST tasks/{id}/progress`, `PATCH stocktakes/{id}/warehouses/{id}/counts` | `CongViecModel::tien_do` (ghi số đếm của đợt kiểm lô qua `PhamViKiemModel::ghi_so_dem`); `DotKiemKeModel::nhap_so_dem / hoan_tat_phieu` (kiểm đếm cả kho) |
| UC-28 Lập biên bản kiểm kê | `stocktake-minutes` | `DotKiemKeController::lap_bien_ban / sua_bien_ban / gui_bien_ban` → `BienBanDotKiemModel::luu` (đợt kiểm lô), `DotKiemKeModel::ghi_bien_ban` (kiểm đếm kho) |
| UC-34 Báo cáo sản xuất | `production-reports` | `BaoCaoController::tao / sua / gui` → `BaoCaoSanXuatModel::tao / sua / gui`; ảnh đính kèm: `AnhBaoCaoModel` |

### Nguyễn Tiến Dũng – UC-32, 02, 03, 03.1, 22, 16

| UC | Đường dẫn | Controller → Model |
| --- | --- | --- |
| UC-32 Phê duyệt kế hoạch mua / bán | `POST business-plans/{id}/review` | `KeHoachMuaBanController::duyet` → `KeHoachMuaBanModel::duyet` |
| UC-02 Đặt đơn hàng | trang `/customer/orders/create`, `POST customer-orders` | `DonHangController::trang_dat_hang / tao` → `DonHangModel::tao`; view `view/don_hang/dat_hang.php` |
| UC-03 / 03.1 Xem, sửa đơn hàng | `customer-orders`, `PATCH customer-orders/{id}` | `DonHangController::danh_sach / sua` → `DonHangModel::danh_sach / sua` |
| UC-22 Tra cứu kho | trang `/warehouse/lookup`, `warehouse-lookup` | `KhoController::tra_cuu` → `TraCuuKhoModel::so_do`; view `view/kho/tra_cuu.php` |
| UC-16 Xử lý chênh lệch kiểm kê | `exception-proposals`, `POST .../apply`, `stocktake-differences` | `XuLyNgoaiLeController::tao / ap_dung` → `XuLyNgoaiLeModel::tao / ap_dung`; ngoại lệ ghi trong biên bản: `NgoaiLeBienBanModel`; chênh lệch kiểm đếm: `DotKiemKeModel::chenh_lech` |

### Phần dùng chung (không thuộc riêng UC nào)

| Chức năng | File |
| --- | --- |
| Thông báo, việc chờ, số trên menu | `ThongBaoController` → `ThongBaoModel`, `TongQuanModel::viec_cho / huy_hieu` |
| Trang tổng quan, trang danh sách/chi tiết | `TrangChuController::tong_quan / trang_chuc_nang / chi_tiet` |
| Dữ liệu cho các ô chọn trên form | `GET lookup/{loại}` → `DanhSachChonController::lay` → `DanhSachChonModel` |
| Sinh mã chứng từ dễ đọc (`DH-KHACHHANG-12`, `KHSX-...`) | `MaChungTuModel::ma_tiep_theo` |
| Tồn kho khả dụng | `TonKhoModel::kha_dung` |
| Khách trả hàng | `TraHangKhachController` → `TraHangKhachModel`; xử lý hàng cách ly: `XuLyCachLyModel` |
| Quản lý tài khoản (admin) | `TaiKhoanController` → `TaiKhoanModel` |
| Nút "Xóa dữ liệu test" | `DuLieuTestController::dat_lai` → `DuLieuTestModel::dat_lai`, đọc `php/du_lieu/default-data.json` |

---

## 5. Quy ước cần nhớ khi đọc và sửa code

- **Tên tiếng Việt không dấu:** file `don_hang_model.php` chứa lớp `DonHangModel`; hàm viết dạng `tiep_nhan`, `danh_sach`.
- **Controller mỏng, model dày:** controller chỉ kiểm tra vai trò rồi gọi model; mọi quy tắc nghiệp vụ và SQL nằm trong model.
- **Không có trigger và không có view trong CSDL.** Mọi kiểm tra (ví dụ thêm mặt hàng thì tạo dòng `NguyenVatLieu` hoặc `ThanhPham`, đơn mua phải theo kế hoạch đã duyệt…) đều nằm trong model PHP. Vì vậy host free cũng chạy được.
- **Mọi thao tác ghi đều nằm trong `giao_dich()`** và đều kiểm `version` (chống ghi đè) và trạng thái trước khi sửa.
- **Không sửa tay** 3 file `config/dieu_huong.php`, `config/quyen_truy_cap.php`, `config/ten_cot_csdl.php`. Chúng được sinh tự động từ bản Node bằng `node app/scripts/export-php-config.cjs`.
- **Không đặt hàm `public static` trùng tên** với hàm của `ModelCoSo` (`chay`, `ghi`, `mot`, `tat_ca`, `giao_dich`…), vì PHP sẽ báo lỗi.
- **Trong view, sau `?>` PHP tự bỏ một dấu xuống dòng.** Chỗ cần xuống dòng sau thẻ thì phải viết 2 dòng. Tắt tự định dạng file view trong editor, vì định dạng lại có thể làm lệch HTML.
- **Lỗi hệ thống (500)** được ghi vào log của Apache. Xem bằng lệnh `docker logs warehouse-php`.

---

## 6. Sơ đồ thư mục

```text
php/                      ← toàn bộ ứng dụng (thư mục này đưa lên host)
  index.php               cửa vào duy nhất
  .htaccess               chuyển đường dẫn, chặn mở thẳng mã nguồn
  config/                 cấu hình, tuyến đường, hàm dùng chung, phân quyền, phiên đăng nhập
  controller/             26 controller (nhận yêu cầu → gọi model → trả kết quả)
  model/                  51 model (nghiệp vụ + SQL)
  view/                   trang HTML (PHP) + tai_nguyen/ (CSS, JS, ảnh)
  du_lieu/                default-data.json cho nút "Xóa dữ liệu test"; sao_luu/ chứa bản sao lưu tự động
docker-php/               cấu hình container PHP (Dockerfile, docker-compose.yml, ket_noi_csdl.env)
docker-compose.yml        chạy container PHP: docker compose up -d --build
backups/warehouse.sql     CSDL có sẵn dữ liệu test, dùng để nạp vào MySQL
app/                      bản Node cũ (tham khảo) + app/docs/ (tài liệu)
```

---

## 7. Tài liệu kèm theo

| Tài liệu | Nội dung |
| --- | --- |
| [app/docs/DU_LIEU_TEST_MAC_DINH.md](app/docs/DU_LIEU_TEST_MAC_DINH.md) | Test case nào dùng tài khoản nào, màn hình nào, bản ghi mã gì. |
| [app/docs/DOC_CODE_UC_THAI_PHP.md](app/docs/DOC_CODE_UC_THAI_PHP.md) | Giải thích từng hàm của UC-29, 06.x, 07.x, 08, 09, 13. |
| `app/docs/review-20261123/DacTa_UseCase_20261123.docx` | Đặc tả use case. |
| `app/docs/review-20261123/DacTa_TestCase_KetQua_20261123.docx` | Danh sách test case và kết quả. |

---

## 8. Đưa lên InfinityFree (bản free)

Host free **không chạy Docker** và **không đọc file `.env`**. Cách làm:

1. Sửa các giá trị sau dấu `?:` trong `php/config/cau_hinh.php`: MySQL Hostname, tên CSDL `if0_...`, tài khoản `if0_...`, mật khẩu. Nếu trang chạy `https://` thì đặt `'cookie_https' => true`.
2. Nạp `backups/warehouse.sql` vào CSDL trong phpMyAdmin của InfinityFree.
3. Tải **nội dung bên trong** `php/` thẳng vào `htdocs/`, không đặt trong thư mục con. **Không tải** các file trong `du_lieu/sao_luu/`; chỉ cần tạo thư mục `du_lieu/sao_luu/` trống trên host.
