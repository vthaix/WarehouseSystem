# Code PHP các UC của Trần Văn Thái

Bản PHP (thư mục `php/`) làm đúng như bản Node. Các file thuộc UC của Thái không có chú thích trong code; phần giải thích nằm ở đây.
Mỗi mục ghi file PHP, file Node tương ứng (xem giải thích từng dòng trong `DOC_CODE_UC_THAI.md`) và việc từng hàm làm.

## Quy ước chung của bản PHP

- **Controller** (`php/controller/…_controller.php`): kiểm tra vai trò như `role([...])` của Node rồi gọi model, trả kết quả bằng `self::tra_ve(...)`.
- **Model** (`php/model/…_model.php`): viết SQL bằng tên bảng / cột tiếng Việt. Kết quả đọc ra được đổi về tên tiếng Anh (`id`, `status`, `workshop_id`…) như dữ liệu bản Node trả về.
- **Hàm dùng chung** (`php/config/ham_chung.php`):
  - `loi(điều kiện, mã, câu báo, mã HTTP)` giống `C.fail`
  - `so_luong("12.5")` giống `C.qty`, `thap_phan(12500)` giống `C.decimal`
  - `kiem_phien_ban`, `kiem_trang_thai` giống `C.version`, `C.state`
  - `chuoi_js`, `co_gia_tri`, `dau_tien` cho ra kết quả như `String(x)`, `if (x)`, `a || b` của JavaScript
- **Giao dịch**: `self::giao_dich(function () {...})` giống `transaction(pool, work)`; lỗi ở bước nào cũng hoàn tác toàn bộ.
- **Chống gửi trùng**: `self::chong_lap(người dùng, thao tác, khóa, mã băm, công việc)` giống phần `idempotency_records` của Node (cùng khóa, cùng nội dung thì trả lại kết quả cũ).

---

# UC-06 Quản lý danh mục kho — `php/model/danh_muc_model.php`

Tương ứng `src/modules/catalog/uc06-danh-muc.js`. Phần đọc / kiểm tra dữ liệu gửi lên dùng chung `DuLieuDanhMucModel` (giống `CatalogWriteService`, `catalog-input.js`).

| Hàm | Việc làm |
|---|---|
| `them(người dùng, dữ liệu)` | Đọc và kiểm tra dữ liệu thêm; mặc định đang hoạt động; tên không trùng; chưa có mã thì cấp mã `DM-…` tiếp theo; thêm dòng `LoaiHang`; ghi nhật ký `CREATE`. Trả mã danh mục mới. |
| `sua(người dùng, mã, dữ liệu)` | Khóa dòng, kiểm tra phiên bản; đổi nhóm (nguyên vật liệu / thành phẩm) thì gọi `kiem_doi_nhom`; tên không trùng danh mục khác; lưu thay đổi; ghi nhật ký `UPDATE` (dữ liệu trước và sau). |
| `xoa(người dùng, mã, dữ liệu)` | Khóa dòng, kiểm tra phiên bản; gọi `kiem_chua_dung`; xóa; ghi nhật ký `DELETE`. |
| `kiem_doi_nhom` | Không cho đổi nhóm nếu danh mục đang chứa mặt hàng thuộc nhóm khác (409 `IN_USE`). |
| `kiem_chua_dung` | Không cho xóa nếu còn mặt hàng thuộc danh mục, hoặc danh mục đang gắn cho một khu trong kho (409 `IN_USE`). |

# UC-07 Quản lý mặt hàng — `php/model/mat_hang_model.php`

Tương ứng `src/modules/catalog/uc07-mat-hang.js`.

| Hàm / hằng | Việc làm |
|---|---|
| `NOI_DA_DUNG` | Các bảng cho biết mặt hàng "đã phát sinh": lô / tồn kho, yêu cầu nhập xuất, đơn hàng, đơn mua, kế hoạch mua bán, kế hoạch sản xuất, báo cáo sản xuất. |
| `them` | Đọc dữ liệu; mặc định đang hoạt động, không phải hàng mẫu, chưa công bố; kiểm tra hàng mẫu (`kiem_hang_mau`), danh mục cùng nhóm (`kiem_danh_muc`), đơn vị tính (`kiem_don_vi`), tên không trùng; cấp mã `NVL-…` / `TP-…`; thêm `MatHang`. **Thay trigger cũ `TaoChiTietMatHang`:** thêm ngay dòng `NguyenVatLieu` (hoặc `ThanhPham`) cùng mã; lưu tiêu chuẩn nhập / hạn dùng mặc định (`luu_truong_rieng`); ghi nhật ký. |
| `sua` | Như thêm nhưng trên mặt hàng có sẵn: khóa dòng, phiên bản; đã phát sinh thì không đổi danh mục / đơn vị (`kiem_doi_danh_muc_don_vi`); loại mặt hàng giữ nguyên vì dữ liệu sửa không nhận trường loại, chỉ dùng loại đang lưu (thay trigger cũ `GiuLoaiMatHang`). |
| `xoa` | Khóa dòng, phiên bản; đã phát sinh ở đâu thì báo nơi đó và không xóa. |
| `tach_truong_rieng` | Tách `material_quality_standard` và `default_shelf_life_days` ra khỏi dữ liệu `MatHang` (hai trường này nằm ở bảng `NguyenVatLieu` / `ThanhPham`). |
| `luu_truong_rieng` | Chỉ nguyên vật liệu có tiêu chuẩn nhập, chỉ thành phẩm có hạn dùng mặc định; ghi vào đúng bảng. |

---

# UC-08 Quản lý nhập kho và UC-09 Quản lý xuất kho

## `php/controller/phan_cong_kho_controller.php`

Tương ứng phần đường dẫn trong `src/shared/ModuleRoutes.js`.

| Đường dẫn | Hàm | Ai được gọi |
|---|---|---|
| `GET /api/v1/stock-requests/{mã}/allocations` | `xem_truoc` | Quản lý kho, nhân viên kho |
| `POST /api/v1/stock-requests/{mã}/dispatch` | `phan_cong` | Quản lý kho |
| `POST /api/v1/tasks/{mã công việc}/cancelAllocation` | `huy_phan_cong` | Quản lý kho |

## `php/model/phan_cong_kho_model.php`

Gộp `src/modules/warehouse/uc08-09-xem-truoc.js`, `uc08-09-phan-cong-kho.js`, `uc08-09-kiem-tra.js` và `src/shared/warehouse-allocation-plan.js`.
Thứ tự lấy lô và gợi ý ô cất hàng (giống `src/shared/storage-queue.js`) nằm ở `ThuTuLuuKhoModel` (`php/model/thu_tu_luu_kho_model.php`).

### Xem trước phân công — `xem_truoc(người dùng, mã yêu cầu, tham số)`

1. Chỉ nhận tham số `task_id` (nếu có phải là mã hợp lệ).
2. Đọc yêu cầu (`YeuCauKhoModel::doc`): đề nghị mua thì báo không ghi phiếu kho; quản lý kho phải là người phụ trách yêu cầu.
3. Đọc chi tiết yêu cầu (`YeuCauKhoModel::chi_tiet`), các ô của kho, danh mục của từng mặt hàng.
4. `lo_cua_nguon`: lô đã có kết quả QC đạt, còn hạn, đúng nguồn của yêu cầu:

   | Yêu cầu | Lô nguồn |
   |---|---|
   | đợt nhập thủ công | lô của đợt nhập đó |
   | nhập nguyên vật liệu | lô của đơn mua |
   | nhập thành phẩm | lô của báo cáo thành phẩm |
   | xuất bán | lô thuộc báo cáo thành phẩm của kế hoạch bán |

   Sau đó lô được xếp theo `ThuTuLuuKhoModel::so_sanh`: hạn dùng sớm trước, cùng hạn thì lô nhập kho trước.
5. Mỗi lô được gợi ý ô cất (`ThuTuLuuKhoModel::goi_y`) trong các ô cùng danh mục hoặc ô dùng chung. Kết quả có ô gợi ý, các ô cùng mức và câu giải thích.
6. Tồn từng lô ở từng ô: lượng đang có, lượng đang giữ chỗ cho việc xuất chưa xong, lượng còn dùng được.
7. Các phần đã phân công: quản lý thấy tất cả, nhân viên chỉ thấy phần của mình. Có `task_id` thì chỉ lấy phần của công việc đó.
8. Kho có đang khóa kiểm kê không (`frozen`).
9. Mỗi dòng yêu cầu kèm lô, ô, tồn được phép chọn:
   - quản lý: mọi lô cùng mặt hàng, mọi ô hợp khu (khi nhập, ô có danh mục phụ trách phải đúng danh mục của mặt hàng);
   - nhân viên: chỉ những lô, ô đã được giao cho mình.

### Phân công — `phan_cong(người dùng, mã yêu cầu, dữ liệu, khóa chống trùng)`

1. `kiem_dau_vao`:
   - chỉ các trường `version`, `start_at`, `end_at`, `allocations`, `allocation_mode`;
   - `allocation_mode` chỉ được là `REPLACE_PENDING`;
   - có phiên bản;
   - khung giờ (`khung_gio`): không gửi giờ thì làm ngay (bắt đầu bây giờ, kết thúc sau 1 giờ); có giờ thì phải hợp lệ, có múi giờ, kết thúc sau bắt đầu, không bắt đầu ở ngày đã qua;
   - 1–200 dòng, khóa chống trùng hợp lệ;
   - mỗi dòng có nhân viên, dòng yêu cầu, lô, ô hợp lệ, nhóm `AVAILABLE`, số lượng > 0, không trùng.
2. Chống gửi trùng với thao tác `stock-dispatch` (băm cả mã yêu cầu và nội dung).
3. Khóa yêu cầu và kho. Kho đang kiểm kê thì dừng. Phải là quản lý phụ trách, đúng phiên bản, yêu cầu còn chờ hoặc đang xử lý một phần, không phải đề nghị mua.
4. Xuất / nhập theo sản xuất: phải có báo cáo nguồn (hoặc theo kế hoạch / đợt nhập thủ công); kiểm tra lại nguồn (`NguonYeuCauKhoModel::nap`).
5. Xuất bán: kế hoạch bán phải đủ điều kiện giao (`NguonYeuCauKhoModel::san_sang_ban`), đã duyệt và có báo cáo thành phẩm nguồn.
6. Đã có phân công mà đã tới giờ thực hiện thì không sửa được.
7. `allocation_mode = REPLACE_PENDING`:
   - phân công gửi lên giống hệt phần còn đang chờ (`khong_doi`, so theo nhân viên + dòng + lô + ô + nhóm và lượng còn lại): chỉ cập nhật giờ (`xac_nhan_lai`);
   - khác: hủy các công việc còn phần chưa làm (`huy_phan_dang_cho`) rồi phân công lại.
8. Người được giao phải là nhân viên kho đang hoạt động. Có giờ cụ thể thì không được trùng lịch công việc khác của họ (`lich_trung`).
9. `kiem_dong` kiểm tra từng dòng:
   - lô thuộc nguồn bán (khi xuất bán);
   - lô / ô thuộc đúng kho, đúng mặt hàng, lô đã đạt QC;
   - khi nhập, ô đúng khu của mặt hàng;
   - lô chưa hết hạn;
   - lô thuộc đơn mua / kế hoạch / đợt nhập / báo cáo nguồn;
   - không vượt lượng còn phải làm của dòng yêu cầu;
   - xuất: không vượt tồn trừ phần đã giữ chỗ; nhập: không vượt lượng QC đạt trừ phần đã nhập và đã giao.
10. `tao_viec`: mỗi nhân viên một công việc:
    - mã `CV-NHAP-…` / `CV-XUAT-…`;
    - làm ngay thì trạng thái "đang làm", có giờ thì "đã lên lịch";
    - các dòng phân công của người đó;
    - thông báo cho nhân viên vị trí lấy / nhập hàng (ví dụ "Bột mì: 56 kg tại Kho A › Khu bột › A-01").
11. Tăng phiên bản yêu cầu, ghi nhật ký `DISPATCH`. Trả về mã yêu cầu, phiên bản mới và các công việc.

### Hủy phân công — `huy_phan_cong(người dùng, mã công việc, dữ liệu)`

Tìm yêu cầu của công việc. Phải là quản lý phụ trách. Khóa kho và công việc. Đúng phiên bản; công việc còn "đã lên lịch" hoặc "đang làm".
Hủy công việc, tăng phiên bản yêu cầu, ghi nhật ký `RELEASE_RESERVATION`. Phần giữ chỗ được trả lại tự động vì công việc đã hủy.

---

# UC-13 Lập đợt kiểm kê

Ban giám đốc lập một công việc giao cho nhân viên Ban kiểm kê và / hoặc QA/QC. Nếu chọn loại kiểm tra (thành phẩm hoặc nguyên vật liệu), hệ thống lập luôn một đợt kiểm tra lô gắn với công việc đó.

## `php/controller/lap_dot_kiem_ke_controller.php`

| Đường dẫn | Hàm | Ai được gọi |
|---|---|---|
| `GET /api/v1/task-inspection-sources` | `nguon` | Ban giám đốc |
| `POST /api/v1/tasks` | `tao` | Ban giám đốc |

Xem, sửa, hủy công việc (UC-25) nằm ở `CongViecController` / `CongViecModel`, không thuộc UC-13.

## `php/model/lap_dot_kiem_ke_model.php`

Tương ứng `src/modules/tasks/uc13-lap-dot-kiem-ke.js` cùng phần UC-13 trích từ `TaskService.js`: nguồn để chọn, kiểm tra thông tin chung, tạo công việc, thông báo.

### Nguồn để chọn — `nguon(người dùng)`

Đọc tối đa 1.000 phần lô đang chờ QC và chưa nằm trong đợt kiểm tra nào còn hiệu lực (`NguonDotKiemModel::lo_cho_kiem`). Kết quả chia làm hai nhóm.

**Thành phẩm** (`nhom_thanh_pham`):

- mỗi lô hàng (đầu lô) là một nhóm;
- mỗi báo cáo thành phẩm đã gửi là một "phần" trong nhóm;
- phần chỉ chọn được (`available`) khi mọi lô của phần còn đang chờ kiểm;
- ngày nhận dự kiến của phần là ngày muộn nhất của các lô trong phần.

**Nguyên vật liệu** (`nhom_nguyen_lieu`):

- `PO:<mã đơn mua>`: lô của đơn mua lập trực tiếp (không theo kế hoạch);
- `PLAN:<mã kế hoạch>`: kế hoạch mua đã duyệt hoặc đang thực hiện. Danh sách lô đã nhận của kế hoạch nằm ở `eligible_lots`. Kế hoạch chưa có lô vẫn chọn được, để lập đợt dự kiến.

### Kiểm tra thông tin chung — `kiem_tra_chung(dữ liệu, mã công việc đang sửa, giữ giờ bắt đầu)`

Dùng khi lập công việc và khi sửa công việc (UC-25.1).

1. Phải có tiêu đề (tối đa 200 ký tự). Mô tả tối đa 5.000 ký tự. Mức ưu tiên là thấp, bình thường hoặc cao.
2. Kiểm tra giờ bằng `LichKiemTraModel::khoang`:
   - có múi giờ;
   - kết thúc sau bắt đầu;
   - không bắt đầu ở ngày đã qua.
3. Khi sửa mà giữ nguyên giờ bắt đầu, giờ kết thúc mới phải sau thời điểm hiện tại.
4. Người được giao: 1–50 người, không trùng, mã hợp lệ.
5. Khóa lịch của từng người (`GET_LOCK`, như Node). Hai Ban giám đốc giao việc cùng lúc cho cùng một người thì người sau phải chờ. Khóa được nhả sau giao dịch (`giao_dich_lich`).
6. Người được giao phải đang hoạt động và thuộc Ban kiểm kê hoặc QA/QC.
7. Không được trùng giờ với công việc đang chờ hoặc đang làm của họ. Khi sửa thì bỏ qua chính công việc đó.

Hàm trả giờ bắt đầu, giờ kết thúc và danh sách người đã sắp xếp theo mã.

### Lập công việc — `tao(người dùng, dữ liệu)`

1. Chỉ nhận các trường của form:
   - tiêu đề, mô tả, ưu tiên, giờ, người được giao;
   - loại kiểm tra, lô hàng, báo cáo thành phẩm, nguồn nguyên vật liệu, phần lô nguyên vật liệu, địa điểm, người lập biên bản.
2. Trong một giao dịch có khóa lịch:
   1. `kiem_tra_chung`.
   2. Có loại kiểm tra thì gọi `tao_dot` (xem bên dưới).
   3. Thêm công việc (`them_cong_viec`): mã `CV-…` theo tiêu đề, trạng thái "đã lên lịch".
   4. Có đợt thì gắn đợt vào công việc, loại công việc là kiểm tra lô.
   5. Ghi người được giao và nhật ký `CREATE`.
   6. Báo "Công việc mới" cho từng người. Có đợt thì báo thêm cho người lập biên bản chung.

### Lập đợt kiểm tra — `tao_dot`

1. Loại kiểm tra phải là thành phẩm hoặc nguyên vật liệu.
2. Chọn người lập biên bản (`chon_nguoi_lap`): người được chọn trên form, hoặc người duy nhất được giao. Người đó phải nằm trong danh sách được giao.
3. Đọc lại nguồn rồi chọn phần lô:
   - **Thành phẩm** (`chon_lo_thanh_pham`): lô hàng phải có trong nguồn; có 1–100 báo cáo, không trùng; mỗi báo cáo phải là phần chọn được của lô đó.
   - **Nguyên vật liệu** (`chon_lo_nguyen_lieu`): nguồn phải có. Gửi kèm phần lô thì phải thuộc nguồn, không trùng, không rỗng khi nguồn đã có lô (`kiem_lo_nguyen_lieu`). Nguồn kế hoạch mua thì đợt lập theo kế hoạch.
4. Lập lịch kiểm tra qua `DotKiemTraQcModel::tao`, chạy trong cùng giao dịch:
   - ngày dự kiến là ngày bắt đầu theo giờ Việt Nam;
   - địa điểm mặc định "Khu kiểm tra lô hàng";
   - ghi chú lấy từ mô tả.
5. `PhamViKiemModel::dong_bo`: đợt có kiểm đếm số lượng nếu có người Ban kiểm kê; có kiểm chất lượng nếu có người QA/QC.
6. Lưu người lập biên bản vào đợt.

## `php/model/pham_vi_kiem_model.php`

Tương ứng `src/modules/tasks/inspection-scope.js`.

| Hàm | Việc làm |
|---|---|
| `suy_ra(người được giao)` | Có người Ban kiểm kê thì đợt kiểm đếm số lượng; có người QA/QC thì đợt kiểm chất lượng. |
| `dong_bo(mã đợt, người được giao)` | Ghi hai phạm vi trên vào đợt (`KiemSoLuong`, `KiemChatLuong`). |
| `hoan_tat(mã đợt)` | Đợt hoàn tất khi mọi lô đã có số đếm (nếu kiểm đếm) và đã có kết quả QC (nếu kiểm chất lượng). Khi đó đợt và công việc kiểm tra chuyển "hoàn tất", và người lập biên bản nhận thông báo lập biên bản chung. Gọi sau mỗi lần ghi số đếm hoặc ghi / xóa kết quả QC. |
| `ghi_so_dem(người dùng, công việc, dữ liệu)` | Nhân viên Ban kiểm kê ghi số đếm cho đợt. Điều kiện: công việc có thao tác "ghi số lượng kiểm đếm", có 1–100 dòng, đợt đang diễn ra. Phải nhập đủ mọi lô chưa đếm trong một lần, không trùng, số lượng hợp lệ, lô chưa có số đếm. Lưu số đếm, người đếm và thời điểm, tăng phiên bản công việc, rồi gọi `hoan_tat`. |
