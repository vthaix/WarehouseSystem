# Sweet Bakery – Hệ thống quản lý kho

Hướng dẫn cho các thành viên nhóm: chạy hệ thống trên máy, đọc code theo thứ tự nào, UC của mình nằm ở file nào, hàm nào.

> Ứng dụng viết bằng **Node.js + Express**, nằm trong thư mục `app/`. Chạy bằng Docker, gồm 3 container: ứng dụng, MySQL 8.4 và Adminer để xem CSDL.

---

## 1. Chạy trên máy

Cần cài **Docker Desktop**. Không cần XAMPP và không cần cài MySQL.

1. Pull code mới nhất, rồi vào thư mục `app/`:
   ```bash
   cd app
   docker compose up -d --build
   ```
   Lần đầu mất khoảng 1–2 phút vì Docker phải tải image và nạp dữ liệu.
2. Mở **http://localhost:3000**. Mật khẩu của mọi tài khoản là **`123456`**.
3. Muốn xem hoặc sửa trực tiếp CSDL thì mở Adminer ở **http://localhost:8080**: hệ quản trị **MySQL**, server `mysql`, tài khoản `warehouse`, mật khẩu `warehouse123`, CSDL `warehouse_db`.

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

### Lệnh hay dùng (chạy trong `app/`)

| Lệnh | Làm gì |
| --- | --- |
| `docker compose ps` | Xem trạng thái; container `app` phải là `healthy`. |
| `docker compose logs -f app` | Xem log, bao gồm cả lỗi 500. |
| `docker compose up -d --build` | Chạy lại sau khi sửa code (bắt buộc có `--build`). |
| `docker compose down` | Tắt, **giữ** dữ liệu. |
| `docker compose down -v` | Tắt và **xóa** dữ liệu MySQL. Lần `up` sau sẽ nạp lại dữ liệu chung của nhóm. |
| `APP_PORT=3001 docker compose up -d` | Đổi cổng khi 3000 đang bị chiếm. |

### Dữ liệu chung của nhóm

Dữ liệu nằm trong file **`app/database/init/warehouse.sql`**. MySQL **chỉ nạp file này khi CSDL còn trống**, tức là lần chạy đầu tiên hoặc sau `down -v`.

- **Nhận dữ liệu mới sau khi pull:** chạy `docker compose down -v` rồi `docker compose up -d --build`. Dữ liệu cũ trên máy sẽ bị xóa.
- **Chia sẻ dữ liệu bạn vừa sửa (trong app hoặc Adminer):** xuất lại file rồi commit:
  ```bash
  docker compose exec -T mysql sh -c 'D="mysqldump -uwarehouse -pwarehouse123 --single-transaction --routines --triggers --no-tablespaces --set-gtid-purged=OFF"; $D --ignore-table=warehouse_db.PhienDangNhap warehouse_db; $D --no-data --skip-triggers warehouse_db PhienDangNhap' > database/init/warehouse.sql
  ```
  Bảng `PhienDangNhap` chỉ xuất cấu trúc để phiên đăng nhập của bạn không bị đưa lên Git.

Sau khi nạp dữ liệu, bước `migrate` tự chạy những migration mới trong `app/database/monolith/` mà CSDL chưa có.

---

## 2. Bức tranh tổng thể: một thao tác đi qua những đâu

```text
Trình duyệt (HTML từ EJS + JS trong app/public/js)
   │  bấm nút → JS gọi api("/api/v1/...")              (hàm api() trong public/js/app.js)
   ▼
src/server.js, src/app.js        khởi động Express, gắn middleware (phiên, CSRF, log)
   ▼
src/shared/ModuleRoutes.js       bản đồ đường dẫn /api/v1/... → service nào, hàm nào
   │                             role([...]) chặn sai vai trò trước khi gọi service
   ▼
src/modules/<nhóm>/XxxService.js kiểm tra dữ liệu và nghiệp vụ, chạy SQL trong giao dịch, ghi audit_logs
   ▼
src/config/vietnamese-sql.js     đổi tên bảng/cột tiếng Anh trong SQL sang tên tiếng Việt thật trong CSDL
   ▼
ModuleRoutes: ok(req, res, ...)  trả JSON → JS vẽ lại bảng / báo "Đã lưu…"
```

- **Trang web** (đăng nhập, danh sách, chi tiết, tổng quan) là view EJS trong `src/views/`, được khai báo đường dẫn ở `src/shared/FoundationWebRoutes.js`. Bảng, form và hộp thoại do JS trong `public/js/` vẽ, sau đó gọi API.
- **Nút bấm, form** gọi API `/api/v1/...`; API trả về JSON.
- **Lỗi nghiệp vụ** được báo bằng `C.fail(điều_kiện, mã, thông_báo)`. Hàm này ném lỗi, middleware bắt lại và trả thông báo tiếng Việt cho trình duyệt.

---

## 3. Lộ trình đọc code (đọc theo thứ tự)

### Bước 1 – Cửa vào và cấu hình

| File | Đọc gì |
| --- | --- |
| `app/src/server.js`, `app/src/shared/create-mysql-app.js` | Khởi động ứng dụng, kết nối MySQL, gắn các nhóm route. |
| `app/src/shared/runtime.js` | Tạo các service (`runtime.orders`, `runtime.productionPlans`…) mà route gọi tới. |
| `app/src/config/database.js` | Kết nối MySQL dùng chung (`getPool()`). |
| `app/src/shared/ModuleRoutes.js` | **Bản đồ của cả hệ thống**: đường dẫn → `runtime.xxx.ham()`. Muốn biết nút X gọi hàm nào thì tìm đường dẫn ở đây. |

### Bước 2 – Hàm dùng chung (đọc lướt, gặp thì tra lại)

**`app/src/services/domain/core.js`** (thường được đặt tên là `C`)

| Hàm | Dùng để |
| --- | --- |
| `C.fail(điều_kiện, mã, thông_báo, http)` | Nếu điều kiện đúng thì dừng và báo lỗi. Dùng ở khắp nơi. |
| `C.fields(body, [...])` | Chỉ cho phép các trường đã liệt kê; có trường lạ thì báo lỗi. |
| `C.text()`, `C.date()`, `C.qty()` | Kiểm tra chữ, ngày, số lượng gửi lên. |
| `C.version(dòng, phiên_bản)` | **Chống ghi đè**: hai người cùng sửa một bản ghi thì người lưu sau bị báo "dữ liệu đã thay đổi" (cột `PhienBan`). |
| `C.state(dòng, [...])` | Chỉ cho thao tác khi bản ghi đang ở trạng thái cho phép. |

**`app/src/services/domain/policy.js`** (`P`): `P.role(user, ['PLANNER'])` báo lỗi nếu người dùng không có vai trò đó; `P.read[...]`, `P.create[...]` là danh sách vai trò của từng chức năng.

**`app/src/shared/planning-confirmation.js`**: hỏi "Số lượng vượt mức, có tiếp tục không?" (tham số `confirm_plan_overage`).

> **Điểm quan trọng nhất:** SQL trong service viết bằng **tên tiếng Anh** (`customer_orders.status`), còn CSDL thật dùng **tên tiếng Việt** (`DonHang.TrangThai`). `src/config/vietnamese-sql.js` tự đổi tên khi chạy, theo bảng đối chiếu `app/database/adminer/identifiers.json`. Kết quả trả về vẫn mang tên tiếng Anh. Vì vậy khi xem dữ liệu trong Adminer thì tra tên tiếng Việt trong file đó.

### Bước 3 – Đăng nhập (UC-01), một luồng ngắn để làm quen

`POST /api/v1/auth/login` → `app/src/modules/auth/AuthService.js` → hàm `authenticate()`:
- đếm số lần đăng nhập sai (bảng `LanThuDangNhap`), quá số lần thì khóa tạm;
- so mật khẩu đã băm scrypt;
- đúng thì tạo phiên mới; phiên lưu trong bảng `PhienDangNhap` (`src/shared/MySqlSessionStore.js`).

### Bước 4 – Đi theo một UC từ nút bấm đến CSDL (UC-29 Tiếp nhận đơn hàng)

1. **Trình duyệt:** `public/js/order-receiving.js` mở hộp "Tiếp nhận đơn hàng". Khi bấm xác nhận, hàm `api()` gửi `POST /api/v1/customer-orders/{id}/receive` kèm `{version}`.
2. **Route:** trong `src/shared/ModuleRoutes.js`, đường dẫn này gọi `runtime.orders.receive(...)`.
3. **Service:** `src/modules/customer-orders/OrderService.js` → `receive()` chuyển sang `uc29-tiep-nhan-don.js`:
   - chỉ nhận trường `version`;
   - mở giao dịch, đọc đơn và khóa dòng, chỉ cho tiếp nhận khi trạng thái là `SUBMITTED`;
   - kiểm `version` để chặn trường hợp khách vừa sửa đơn;
   - cập nhật trạng thái `RECEIVED`, tăng `version`, ghi `audit_logs`;
   - trả về chi tiết đơn sau khi cập nhật.
4. **Trả về:** route gửi JSON. JS đóng hộp thoại, báo thành công và tải lại danh sách.

Mọi UC khác đều đi đúng các bước này. Chỉ cần tìm đường dẫn trong `ModuleRoutes.js` rồi đọc tiếp hàm service tương ứng.

---

## 4. UC nào nằm ở file nào

Đường dẫn API viết gọn, đã bỏ phần đầu `/api/v1`. Service nằm trong `app/src/modules/`.

### Trần Văn Thái – UC-29, 06.x, 07.x, 08, 09, 13

> Giải thích chi tiết từng hàm nằm ở **[app/docs/DOC_CODE_UC_THAI.md](app/docs/DOC_CODE_UC_THAI.md)**.

| UC | Đường dẫn | Service → file xử lý |
| --- | --- | --- |
| UC-29 Tiếp nhận đơn hàng | `POST customer-orders/{id}/receive` | `customer-orders/OrderService.receive` → `uc29-tiep-nhan-don.js` |
| UC-06 / 06.1–06.3 Danh mục kho (xem/thêm/xóa/sửa) | `categories` | `catalog/CatalogWriteService` → `uc06-danh-muc.js` |
| UC-07 / 07.1–07.3 Mặt hàng, kho, vị trí, nhà cung cấp | `items`, `warehouses`, `warehouse-locations`, `suppliers` | `catalog/CatalogWriteService` → `uc07-mat-hang.js` (mặt hàng), `catalog-input.js`, `catalog-store.js` |
| Ghi nhận lô theo đơn mua | `POST lots` | `catalog/CatalogWriteService.createLot` |
| UC-08 / UC-09 Quản lý nhập / xuất kho (phân công) | `GET stock-requests/{id}/allocations`, `POST .../dispatch`, `POST tasks/{id}/cancelAllocation` | `warehouse/WarehouseFlowService` → `uc08-09-xem-truoc.js`, `uc08-09-phan-cong-kho.js`, `uc08-09-kiem-tra.js` |
| UC-13 Lập đợt kiểm kê | `GET task-inspection-sources`, `POST tasks` | `tasks/TaskService` → `uc13-lap-dot-kiem-ke.js`, `inspection-scope.js` |

### Vũ Uyên Thy – UC-17, 18, 19, 20, 21, 25.x

| UC | Đường dẫn | Service → hàm |
| --- | --- | --- |
| UC-17 Phê duyệt đề xuất xử lý ngoại lệ | `POST exception-proposals/{id}/review` | `exceptions/ExceptionService.review` |
| UC-18 Danh sách hàng tồn kho | `reports/inventory` (+ xuất CSV) | `reporting/ReportService.inventory / csv` |
| UC-19 / UC-20 Hồ sơ xuất / nhập kho | `reports/stock-documents`, `stock-documents` (+ `/export`) | `reporting/ReportService.stockDocuments`; `warehouse/WarehouseFlowService.documents` |
| UC-21 Báo cáo kiểm kê | `reports/stocktakes` (+ xuất CSV) | `reporting/ReportService.stocktakes / csv` |
| UC-25 / 25.1 / 25.2 Quản lý, sửa, xóa công việc | `tasks`, `PATCH tasks/{id}`, `DELETE tasks/{id}` | `tasks/TaskService.list / update / remove` |

### Trương Bảo Huy – UC-31, 14, 23, 24.x, 27

| UC | Đường dẫn | Service → hàm |
| --- | --- | --- |
| UC-31 Phê duyệt kế hoạch sản xuất | `POST production-plans/{id}/review` | `production/ProductionPlanService.review` |
| UC-14 Xem đơn mua hàng | `purchase-orders` | `purchasing/PurchaseOrderService.list / get` |
| UC-27 Mua hàng | `POST purchase-orders`, `source-imports/...` | `purchasing/PurchaseOrderService.create`; điền sẵn form từ kế hoạch: `src/shared/SourceImportService.js` |
| UC-23 Lập yêu cầu nhập/xuất | `POST stock-requests`, `stock-request-workflow-sources` | `stock-requests/StockRequestService.create / workflowSources`; nguồn yêu cầu: `request-sources.js` |
| UC-24 / 24.1 / 24.2 Quản lý, sửa, xóa yêu cầu | `stock-requests`, `PATCH`, `DELETE stock-requests/{id}` | `stock-requests/StockRequestService.list / update / remove` |

### Trần Quốc Tuấn – UC-04, 05.x, 10, 11.x, 35

| UC | Đường dẫn | Service → hàm |
| --- | --- | --- |
| UC-04 Lập kế hoạch sản xuất | `POST production-plans` | `production/ProductionPlanService.create`; định lượng theo công thức: `src/shared/production-recipes.js` |
| UC-04 Lập kế hoạch mua / bán | `POST business-plans` | `business-plans/BusinessPlanService.create`; kế hoạch bù từ biên bản: `src/shared/minute-compensations.js` |
| UC-05 Sửa / hủy kế hoạch sản xuất | `PATCH production-plans/{id}`, `POST .../cancel` | `production/ProductionPlanService.update / cancel` |
| UC-05.1 / 05.2 Sửa / xóa kế hoạch mua-bán | `PATCH / DELETE business-plans/{id}` | `business-plans/BusinessPlanService.update / remove` |
| UC-10 / UC-11 / 11.01 / 11.02 Nhập kho, xuất kho (ghi phiếu) | `POST stock-documents`, `POST tasks/{id}/postTask` | `warehouse/WarehouseFlowService.post` (cập nhật `TonKho`, `BienDongKho`) |
| UC-35 Báo cáo thành phẩm | `finished-reports` | `production/FinishedReportService` |

### Trần Như Ý – UC-01, 12.x, 15, 28, 34

| UC | Đường dẫn | Service → hàm |
| --- | --- | --- |
| UC-01 Đăng nhập | `POST auth/login` | `auth/AuthService.authenticate` (xem bước 3) |
| UC-12 / 12.1–12.3 Kết quả QC (xem/thêm/sửa/xóa) | `qc-inspections` | `quality/QualityService.list / create / update / remove`; đợt kiểm tra: `QualityCampaignService`; thực kiểm theo kế hoạch mua: `purchase-plan-check.js` |
| UC-15 Thực hiện kiểm kê | `POST tasks/{id}/progress`, `PATCH stocktakes/{id}/warehouses/{id}/counts` | `tasks/TaskService.progress`; `stocktakes/StocktakeService.counts / complete` |
| UC-28 Lập biên bản kiểm kê | `stocktake-minutes` | `stocktakes/StocktakeService.minuteWrite`; biên bản đợt kiểm lô: `inspection-minutes.js` |
| UC-34 Báo cáo sản xuất | `production-reports` | `production/ProductionReportService.create / update / submit`; ảnh đính kèm: `src/shared/ProductionReportImageRoutes.js` |

### Nguyễn Tiến Dũng – UC-32, 02, 03, 03.1, 22, 16

| UC | Đường dẫn | Service → hàm |
| --- | --- | --- |
| UC-32 Phê duyệt kế hoạch mua / bán | `POST business-plans/{id}/review` | `business-plans/BusinessPlanService.review` |
| UC-02 Đặt đơn hàng | trang `/customer/orders/create`, `POST customer-orders` | `customer-orders/OrderService.create`; giao diện `public/js/customer-order.js` |
| UC-03 / 03.1 Xem, sửa đơn hàng | `customer-orders`, `PATCH customer-orders/{id}` | `customer-orders/OrderService.list / update` |
| UC-22 Tra cứu kho | trang `/warehouse/lookup`, `warehouse-lookup` | `reporting/ReportService.warehouseLookup` → `warehouse-lookup.js` |
| UC-16 Xử lý chênh lệch kiểm kê | `exception-proposals`, `POST .../apply`, `stocktake-differences` | `exceptions/ExceptionService.create / apply`; ngoại lệ trong biên bản: `minute-exceptions.js`; chênh lệch kiểm đếm: `stocktakes/StocktakeService.differences` |

### Phần dùng chung (không thuộc riêng UC nào)

| Chức năng | File |
| --- | --- |
| Thông báo, việc chờ, số trên menu | `notifications/NotificationService.js`, `pending-work.js`, `function-badges.js` |
| Dữ liệu cho các ô chọn trên form | `GET lookup/{loại}` trong `src/shared/ModuleRoutes.js` |
| Sinh mã chứng từ dễ đọc (`DH-KHACHHANG-12`, `KHSX-...`) | `src/shared/record-code.js`, `readable-codes.js` |
| Tồn kho khả dụng | `src/shared/available-stock.js` |
| Khách trả hàng | `returns/CustomerReturnService.js`; xử lý hàng cách ly: `exceptions/quarantine.js` |
| Quản lý tài khoản (admin) | `auth/AccountService.js` |
| Nút "Xóa dữ liệu test" | `src/shared/TestResetRoutes.js` → `reset-monolith.js` → `default-data.js`, đọc `app/database/seeders/default-data.json` |

---

## 5. Quy ước cần nhớ khi đọc và sửa code

- **Route mỏng, service dày:** route chỉ kiểm vai trò rồi gọi service; mọi quy tắc nghiệp vụ và SQL nằm trong service.
- **Mọi thao tác ghi đều chạy trong giao dịch** (`beginTransaction` … `commit`, lỗi thì `rollback`), đều kiểm `version` (chống ghi đè) và trạng thái trước khi sửa.
- **Thao tác duyệt có chống gửi trùng** bằng header `Idempotency-Key` (bảng `YeuCauChongLap`): bấm 2 lần hoặc mất mạng rồi bấm lại thì chỉ lưu một lần.
- **Đổi cấu trúc CSDL thì thêm migration mới** trong `app/database/monolith/` (đánh số tiếp theo), **không sửa migration cũ**, vì app kiểm mã băm của từng file đã chạy. Migration phải chạy được cả trên CSDL đã có sẵn thay đổi, nên kiểm tra trước khi `ALTER`. Thêm tên và mã băm migration vào mục `migrations` của `app/database/seeders/default-data.json`, vì unit test kiểm tra việc này.
- **Sửa code xong phải build lại:** `docker compose up -d --build`.
- **Chạy unit test:** `cd app && npm install && npm test`.

---

## 6. Sơ đồ thư mục

```text
app/                        ← toàn bộ ứng dụng
  src/
    server.js, app.js       khởi động Express
    modules/                service theo nhóm nghiệp vụ (customer-orders, production, warehouse, quality…)
    shared/                 route API (ModuleRoutes.js), route trang, migration, tiện ích dùng chung
    config/                 kết nối MySQL, đổi tên cột tiếng Việt, cấu hình
    services/domain/        hàm kiểm tra dùng chung (core.js), phân quyền (policy.js)
    views/                  trang EJS
  public/                   CSS, JS trình duyệt, ảnh
  database/
    init/warehouse.sql      dữ liệu chung của nhóm, nạp khi CSDL trống
    monolith/               migration
    seeders/                dữ liệu demo, default-data.json cho nút "Xóa dữ liệu test"
  tests/                    unit test
  docs/                     tài liệu
  Dockerfile, docker-compose.yml
docker-compose.yml          (ở gốc) chạy cùng bộ container như app/docker-compose.yml
backups/                    các bản sao lưu cũ
archive/                    bản microservice cũ, chỉ để tham khảo
```

---

## 7. Tài liệu kèm theo

| Tài liệu | Nội dung |
| --- | --- |
| [app/docs/DU_LIEU_TEST_MAC_DINH.md](app/docs/DU_LIEU_TEST_MAC_DINH.md) | Test case nào dùng tài khoản nào, màn hình nào, bản ghi mã gì. |
| [app/docs/DOC_CODE_UC_THAI.md](app/docs/DOC_CODE_UC_THAI.md) | Giải thích từng hàm của UC-29, 06.x, 07.x, 08, 09, 13. |
| [app/docs/API.md](app/docs/API.md) | Danh sách API. |
| [app/docs/DATABASE.md](app/docs/DATABASE.md) | Cấu trúc CSDL. |
| `app/docs/review-20261123/DacTa_UseCase_20261123.docx` | Đặc tả use case. |
| `app/docs/review-20261123/DacTa_TestCase_KetQua_20261123.docx` | Danh sách test case và kết quả. |
