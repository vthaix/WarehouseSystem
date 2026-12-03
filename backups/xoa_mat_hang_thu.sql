-- Xóa 18 mặt hàng thử do bộ dữ liệu test tự tạo (tên bắt đầu bằng "[UC-", mã TP-006 … TP-023)
-- và danh mục "[UC-06.2] Đang có mặt hàng, không xóa được" (chỉ chứa mặt hàng thử nên không còn ý nghĩa).
-- Các mặt hàng này không có trong đơn hàng, lô, kế hoạch, phiếu nào. Chạy trong phpMyAdmin: chọn CSDL → tab SQL → dán → Go.
START TRANSACTION;

DELETE FROM ThanhPham     WHERE MaMatHang IN (SELECT MaBanGhi FROM MatHang WHERE Ten LIKE '[UC-%');
DELETE FROM NguyenVatLieu WHERE MaMatHang IN (SELECT MaBanGhi FROM MatHang WHERE Ten LIKE '[UC-%');
DELETE FROM NhatKyHeThong WHERE LoaiTaiNguyen = 'items' AND MaTaiNguyen IN (SELECT MaBanGhi FROM MatHang WHERE Ten LIKE '[UC-%');
DELETE FROM MatHang       WHERE Ten LIKE '[UC-%';

DELETE FROM NhatKyHeThong WHERE LoaiTaiNguyen = 'categories' AND MaTaiNguyen IN (SELECT MaBanGhi FROM LoaiHang WHERE Ten = '[UC-06.2] Đang có mặt hàng, không xóa được');
DELETE FROM LoaiHang      WHERE Ten = '[UC-06.2] Đang có mặt hàng, không xóa được'
  AND NOT EXISTS (SELECT 1 FROM MatHang m WHERE m.MaLoaiHang = LoaiHang.MaBanGhi)
  AND NOT EXISTS (SELECT 1 FROM ViTriKho v WHERE v.MaLoaiHangPhuTrach = LoaiHang.MaBanGhi);

COMMIT;
