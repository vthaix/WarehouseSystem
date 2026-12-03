-- Xóa 18 danh mục thử do bộ dữ liệu test tự tạo (tên bắt đầu bằng "[UC-").
-- Chỉ xóa danh mục không còn mặt hàng hay vị trí kho nào dùng (nếu còn mặt hàng thử thì chạy xoa_mat_hang_thu.sql trước).
-- Chạy trong phpMyAdmin: chọn CSDL → tab SQL → dán → Go.
START TRANSACTION;

DELETE FROM NhatKyHeThong
WHERE LoaiTaiNguyen = 'categories'
  AND MaTaiNguyen IN (SELECT MaBanGhi FROM LoaiHang WHERE Ten LIKE '[UC-%');

DELETE FROM LoaiHang
WHERE Ten LIKE '[UC-%'
  AND NOT EXISTS (SELECT 1 FROM MatHang m WHERE m.MaLoaiHang = LoaiHang.MaBanGhi)
  AND NOT EXISTS (SELECT 1 FROM ViTriKho v WHERE v.MaLoaiHangPhuTrach = LoaiHang.MaBanGhi);

COMMIT;
