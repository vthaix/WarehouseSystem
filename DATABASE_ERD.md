# Mô hình quan hệ CSDL – Sweet Bakery (WarehouseSystem)

CSDL MySQL 8 (utf8mb4, InnoDB) gồm **62 bảng** và **150 khóa ngoại**, sinh tự động từ tệp `warehouse.sql`. Sơ đồ dùng Mermaid `erDiagram`, GitHub tự hiển thị khi xem tệp này.

**Ký hiệu:** `PK` khóa chính · `FK` khóa ngoại · `UK` duy nhất. Nhãn trên đường nối là cột khóa ngoại. `||--o{` một – nhiều (FK bắt buộc), `|o--o{` một – nhiều (FK cho phép NULL), `--o|` một – một.

## Mục lục

- [1. Sơ đồ tổng quát](#1-sơ-đồ-tổng-quát)
- [2. Người dùng, phân quyền và hệ thống](#2-người-dùng-phân-quyền-và-hệ-thống)
- [3. Danh mục hàng hóa, kho và lô hàng](#3-danh-mục-hàng-hóa-kho-và-lô-hàng)
- [4. Đơn hàng của khách và kế hoạch](#4-đơn-hàng-của-khách-và-kế-hoạch)
- [5. Mua hàng và báo cáo sản xuất](#5-mua-hàng-và-báo-cáo-sản-xuất)
- [6. Yêu cầu nhập/xuất, công việc và phân công kho](#6-yêu-cầu-nhậpxuất-công-việc-và-phân-công-kho)
- [7. Phiếu nhập/xuất kho](#7-phiếu-nhậpxuất-kho)
- [8. Tồn kho, biến động kho và hàng trả về](#8-tồn-kho-biến-động-kho-và-hàng-trả-về)
- [9. Kiểm tra chất lượng QC/AC](#9-kiểm-tra-chất-lượng-qcac)
- [10. Kiểm kê và xử lý ngoại lệ](#10-kiểm-kê-và-xử-lý-ngoại-lệ)
- [11. Danh sách bảng](#11-danh-sách-bảng)

## 1. Sơ đồ tổng quát

Toàn bộ 62 bảng và tất cả quan hệ (chỉ hiện cột khóa để sơ đồ gọn; đầy đủ cột xem ở các nhóm bên dưới).

```mermaid
%%{init: {'theme': 'neutral'}}%%
erDiagram
    BanBaoCaoSanXuat {
        bigint_unsigned MaBanGhi PK
        varchar(40) Ma UK
        bigint_unsigned MaKeHoachSanXuat FK
        bigint_unsigned MaNguoiTao FK
        bigint_unsigned MaThanhPhamCu UK
    }
    BanDeXuatXuLyNgoaiLe {
        bigint_unsigned MaBanGhi PK
        varchar(40) Ma UK
        bigint_unsigned MaChiTietKiemTraChatLuong FK
        bigint_unsigned MaChiTietKiemKe FK
        bigint_unsigned MaXuong FK
        bigint_unsigned MaNguoiTao FK
        bigint_unsigned MaNguoiDuyet FK
    }
    BienDongKho {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaChiTietLo FK
        bigint_unsigned MaViTriKho FK
        bigint_unsigned MaChiTietPhieuKho FK
        bigint_unsigned MaDeXuatXuLy FK
        bigint_unsigned MaChiTietKiemKe FK
        bigint_unsigned MaNguoiTao FK
        varchar(150) KhoaNghiepVu UK
    }
    BoDemMaNghiepVu {
        varchar(140) Nhom PK
    }
    BoPhan {
        bigint_unsigned MaBanGhi PK
        varchar(40) Ma UK
    }
    ChiTietBaoCaoSanXuat {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaBaoCaoSanXuat FK
        bigint_unsigned MaMatHang FK
    }
    ChiTietDonHang {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaDonHang FK
        bigint_unsigned MaMatHang FK
    }
    ChiTietDonMuaHang {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaDonMuaHang FK
        bigint_unsigned MaChiTietKeHoachKinhDoanh FK
        bigint_unsigned MaMatHang FK
        bigint_unsigned MaNhaCungCap FK
    }
    ChiTietKeHoachMuaBan {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaKeHoachKinhDoanh FK
        bigint_unsigned MaMatHang FK
    }
    ChiTietKeHoachSanXuat {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaKeHoachSanXuat FK
        bigint_unsigned MaMatHang FK
        bigint_unsigned MaNguyenLieuCu UK
    }
    ChiTietKetQuaKiemTraQCAC {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaPhieuKiemTraChatLuong FK
        bigint_unsigned MaChiTietLo FK, UK
    }
    ChiTietLo {
        bigint_unsigned MaBanGhi PK
        varchar(50) Ma UK
        bigint_unsigned MaMatHang FK
        bigint_unsigned MaChiTietDonMuaHang FK
        bigint_unsigned MaKeHoachSanXuat FK
        bigint_unsigned MaLoHang FK
        bigint_unsigned MaYeuCauNhapThanhPham FK
    }
    ChiTietLoBaoCaoSanXuat {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaBaoCaoThanhPham FK
        bigint_unsigned MaChiTietLo FK, UK
        bigint_unsigned MaChiTietBaoCao FK
    }
    ChiTietLoTraVe {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaLoHang FK
        bigint_unsigned MaChiTietLoGoc FK
        bigint_unsigned MaDeXuatXuLy FK, UK
        bigint_unsigned MaChiTietKiemTraChatLuong FK, UK
        bigint_unsigned MaChiTietPhieuXuat FK
        bigint_unsigned MaChiTietLoNhan FK, UK
        bigint_unsigned MaViTriNhan FK
    }
    ChiTietPhieuKho {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaPhieuKho FK
        bigint_unsigned MaChiTietYeuCauKho FK
        bigint_unsigned MaChiTietLo FK
        bigint_unsigned MaViTriKho FK
        bigint_unsigned MaPhanCongKho FK
        bigint_unsigned MaChiTietTraVe FK
    }
    ChiTietPhieuKiemKe {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaKhoKiemKe FK
        bigint_unsigned MaChiTietLo FK
        bigint_unsigned MaViTriKho FK
        bigint_unsigned MaNguoiDem FK
    }
    ChiTietPhieuYeuCauNhapXuat {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaYeuCauKho FK
        bigint_unsigned MaMatHang FK
    }
    ChungTuBuQC {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaKetQuaKiemTra FK
        bigint_unsigned MaNguoiTao FK
    }
    CongViec {
        bigint_unsigned MaBanGhi PK
        varchar(40) Ma UK
        bigint_unsigned MaDotKiemKe FK
        bigint_unsigned MaDonMuaHang FK
        bigint_unsigned MaNguoiTao FK
        bigint_unsigned MaYeuCauKho FK
        bigint_unsigned MaNguoiPhuTrach FK
    }
    DonHang {
        bigint_unsigned MaBanGhi PK
        varchar(40) Ma UK
        bigint_unsigned MaKhachHang FK
        bigint_unsigned MaNguoiTiepNhan FK
        bigint_unsigned MaNguoiDuyet FK
    }
    DonMuaHang {
        bigint_unsigned MaBanGhi PK
        varchar(40) Ma UK
        bigint_unsigned MaKeHoachKinhDoanh FK, UK
        bigint_unsigned MaNhaCungCap FK
        bigint_unsigned MaNguoiTao FK
        bigint_unsigned MaBaoCaoSanXuat FK
    }
    DonViTinh {
        bigint_unsigned MaBanGhi PK
        varchar(20) Ma UK
    }
    DotKiemKe {
        bigint_unsigned MaBanGhi PK
        varchar(40) Ma UK
        bigint_unsigned MaNguoiTao FK
        bigint_unsigned MaKeHoachMuaQC FK
        bigint_unsigned MaKeHoachSanXuatQC FK
    }
    KeHoachMuaBan {
        bigint_unsigned MaBanGhi PK
        varchar(40) Ma UK
        bigint_unsigned MaNhaCungCap FK
        bigint_unsigned MaKhachHang FK
        bigint_unsigned MaDonHang FK
        bigint_unsigned MaNguoiTao FK
        bigint_unsigned MaNguoiDuyet FK
        bigint_unsigned MaYeuCauNguon FK
        bigint_unsigned MaKeHoachSanXuat FK
        bigint_unsigned MaBaoCaoSanXuat FK
        bigint_unsigned MaBaoCaoThanhPham FK
        bigint_unsigned MaBienBanBu FK
    }
    KeHoachSanXuat {
        bigint_unsigned MaBanGhi PK
        varchar(40) Ma UK
        bigint_unsigned MaDonHang FK
        bigint_unsigned MaXuong FK
        bigint_unsigned MaNguoiTao FK
        bigint_unsigned MaBienBanBu FK
    }
    KetQuaKiemTraQCAC {
        bigint_unsigned MaBanGhi PK
        varchar(40) Ma UK
        bigint_unsigned MaNguoiKiemTra FK
        bigint_unsigned MaLichKiemTra FK
    }
    KetQuaXuLyNgoaiLe {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaDeXuatXuLy FK
        bigint_unsigned MaNguoiDuyet FK
    }
    KhachHang {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaNguoiDung FK, UK
        varchar(40) Ma UK
    }
    Kho {
        bigint_unsigned MaBanGhi PK
        varchar(40) Ma UK
        bigint_unsigned MaXuong FK
    }
    LanThuDangNhap {
        char(64) KhoaLanThu PK
    }
    LichSuCSDL {
        varchar(150) Ten PK
    }
    LichSuDoiMa {
        varchar(80) BangDuLieu PK
        bigint_unsigned MaBanGhiNguon PK
        varchar(100) MaCu PK
    }
    LoHang {
        bigint_unsigned MaBanGhi PK
        varchar(50) Ma UK
        bigint_unsigned MaNguoiNhanTra FK
        bigint_unsigned MaKhoNhanTra FK
        bigint_unsigned MaNguoiLapTra FK
        bigint_unsigned MaKeHoachNhapThanhPham FK, UK
    }
    LoLichKiemTra {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaLichKiemTra FK
        bigint_unsigned MaChiTietLo FK
    }
    LoaiHang {
        bigint_unsigned MaBanGhi PK
        varchar(40) Ma UK
        varchar(150) Ten UK
    }
    MatHang {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaLoaiHang FK
        bigint_unsigned MaDonViTinh FK
        varchar(40) Ma UK
    }
    NguoiDung {
        bigint_unsigned MaBanGhi PK
        varchar(80) TenDangNhap UK
        varchar(254) ThuDienTu UK
    }
    NguoiDungVaiTro {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaNguoiDung FK
        bigint_unsigned MaVaiTro FK
    }
    NguoiDungXuong {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaXuong FK
        bigint_unsigned MaNguoiDung FK
    }
    NguyenVatLieu {
        bigint_unsigned MaMatHang PK, FK
    }
    NhaCungCap {
        bigint_unsigned MaBanGhi PK
        varchar(40) Ma UK
    }
    NhanVien {
        bigint_unsigned MaNguoiDung PK, FK
        varchar(40) MaNhanVien UK
        bigint_unsigned MaBoPhan FK
    }
    NhatKyHeThong {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaNguoiThucHien FK
    }
    PhanBoXuLy {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaDeXuatXuLy FK
        bigint_unsigned MaViTriKho FK
    }
    PhanCongCongViec {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaCongViec FK
        bigint_unsigned MaNguoiDung FK
    }
    PhanCongKetLuanKiemKe {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaPhieuKiemKe FK
        bigint_unsigned MaNguoiDung FK
    }
    PhanCongKho {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaYeuCauKho FK
        bigint_unsigned MaCongViec FK
        bigint_unsigned MaChiTietYeuCauKho FK
        bigint_unsigned MaNguoiDung FK
        bigint_unsigned MaChiTietLo FK
        bigint_unsigned MaViTriKho FK
    }
    PhanCongKiemKe {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaKhoKiemKe FK
        bigint_unsigned MaNguoiDung FK
    }
    PhanCongLichKiemTra {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaLichKiemTra FK
        bigint_unsigned MaNguoiDung FK
    }
    PhienDangNhap {
        varchar(128) MaPhien PK
    }
    PhieuKho {
        bigint_unsigned MaBanGhi PK
        varchar(40) Ma UK
        bigint_unsigned MaYeuCauKho FK
        bigint_unsigned MaKho FK
        bigint_unsigned MaNguoiGhiSo FK
        varchar(100) KhoaChongLap UK
        bigint_unsigned MaCongViec FK
        bigint_unsigned MaLoTraVe FK, UK
    }
    PhieuKiemKe {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaDotKiemKe FK
        bigint_unsigned MaKho FK
    }
    PhieuYeuCauNhapXuat {
        bigint_unsigned MaBanGhi PK
        varchar(40) Ma UK
        bigint_unsigned MaDonMuaHang FK
        bigint_unsigned MaKeHoachKinhDoanh FK
        bigint_unsigned MaKeHoachSanXuat FK
        bigint_unsigned MaXuong FK
        bigint_unsigned MaKho FK
        bigint_unsigned MaNguoiTao FK
        bigint_unsigned MaBaoCaoSanXuat FK
        bigint_unsigned MaNguoiPhuTrach FK
    }
    TaiKiemChatLuong {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaDeXuatXuLy FK
        bigint_unsigned MaNguoiKiemTra FK
    }
    ThanhPham {
        bigint_unsigned MaMatHang PK, FK
    }
    ThongBao {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaNguoiDung FK
    }
    ThucKiemKeHoachMua {
        bigint_unsigned MaDot PK, FK
        bigint_unsigned MaDongDonMua PK, FK
        bigint_unsigned MaLo FK
    }
    TonKho {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaChiTietLo FK
        bigint_unsigned MaViTriKho FK
    }
    VaiTro {
        bigint_unsigned MaBanGhi PK
        varchar(40) Ma UK
    }
    ViTriKho {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaKho FK
        bigint_unsigned MaLoaiHangPhuTrach FK
    }
    Xuong {
        bigint_unsigned MaBanGhi PK
        varchar(40) Ma UK
    }
    YeuCauChongLap {
        bigint_unsigned MaBanGhi PK
        bigint_unsigned MaNguoiDung FK
    }
    KeHoachSanXuat ||--o{ BanBaoCaoSanXuat : "MaKeHoachSanXuat"
    NguoiDung ||--o{ BanBaoCaoSanXuat : "MaNguoiTao"
    Xuong |o--o{ BanDeXuatXuLyNgoaiLe : "MaXuong"
    ChiTietPhieuKiemKe |o--o{ BanDeXuatXuLyNgoaiLe : "MaChiTietKiemKe"
    ChiTietKetQuaKiemTraQCAC |o--o{ BanDeXuatXuLyNgoaiLe : "MaChiTietKiemTraChatLuong"
    NguoiDung |o--o{ BanDeXuatXuLyNgoaiLe : "MaNguoiDuyet"
    NguoiDung ||--o{ BanDeXuatXuLyNgoaiLe : "MaNguoiTao"
    ChiTietPhieuKiemKe |o--o{ BienDongKho : "MaChiTietKiemKe"
    ChiTietPhieuKho |o--o{ BienDongKho : "MaChiTietPhieuKho"
    BanDeXuatXuLyNgoaiLe |o--o{ BienDongKho : "MaDeXuatXuLy"
    ChiTietLo ||--o{ BienDongKho : "MaChiTietLo"
    NguoiDung ||--o{ BienDongKho : "MaNguoiTao"
    ViTriKho ||--o{ BienDongKho : "MaViTriKho"
    BanBaoCaoSanXuat ||--o{ ChiTietBaoCaoSanXuat : "MaBaoCaoSanXuat"
    MatHang ||--o{ ChiTietBaoCaoSanXuat : "MaMatHang"
    DonHang ||--o{ ChiTietDonHang : "MaDonHang"
    MatHang ||--o{ ChiTietDonHang : "MaMatHang"
    NhaCungCap |o--o{ ChiTietDonMuaHang : "MaNhaCungCap"
    ChiTietKeHoachMuaBan |o--o{ ChiTietDonMuaHang : "MaChiTietKeHoachKinhDoanh"
    DonMuaHang ||--o{ ChiTietDonMuaHang : "MaDonMuaHang"
    MatHang ||--o{ ChiTietDonMuaHang : "MaMatHang"
    KeHoachMuaBan ||--o{ ChiTietKeHoachMuaBan : "MaKeHoachKinhDoanh"
    MatHang ||--o{ ChiTietKeHoachMuaBan : "MaMatHang"
    KeHoachSanXuat ||--o{ ChiTietKeHoachSanXuat : "MaKeHoachSanXuat"
    MatHang ||--o{ ChiTietKeHoachSanXuat : "MaMatHang"
    ChiTietLo ||--o| ChiTietKetQuaKiemTraQCAC : "MaChiTietLo"
    KetQuaKiemTraQCAC ||--o{ ChiTietKetQuaKiemTraQCAC : "MaPhieuKiemTraChatLuong"
    LoHang |o--o{ ChiTietLo : "MaLoHang"
    PhieuYeuCauNhapXuat |o--o{ ChiTietLo : "MaYeuCauNhapThanhPham"
    ChiTietDonMuaHang |o--o{ ChiTietLo : "MaChiTietDonMuaHang"
    KeHoachSanXuat |o--o{ ChiTietLo : "MaKeHoachSanXuat"
    MatHang ||--o{ ChiTietLo : "MaMatHang"
    ChiTietBaoCaoSanXuat |o--o{ ChiTietLoBaoCaoSanXuat : "MaChiTietBaoCao"
    BanBaoCaoSanXuat ||--o{ ChiTietLoBaoCaoSanXuat : "MaBaoCaoThanhPham"
    ChiTietLo ||--o| ChiTietLoBaoCaoSanXuat : "MaChiTietLo"
    BanDeXuatXuLyNgoaiLe |o--o| ChiTietLoTraVe : "MaDeXuatXuLy"
    ChiTietLo ||--o{ ChiTietLoTraVe : "MaChiTietLoGoc"
    LoHang ||--o{ ChiTietLoTraVe : "MaLoHang"
    ChiTietLo |o--o| ChiTietLoTraVe : "MaChiTietLoNhan"
    ChiTietPhieuKho |o--o{ ChiTietLoTraVe : "MaChiTietPhieuXuat"
    ViTriKho |o--o{ ChiTietLoTraVe : "MaViTriNhan"
    ChiTietKetQuaKiemTraQCAC |o--o| ChiTietLoTraVe : "MaChiTietKiemTraChatLuong"
    ChiTietLoTraVe |o--o{ ChiTietPhieuKho : "MaChiTietTraVe"
    ChiTietPhieuYeuCauNhapXuat |o--o{ ChiTietPhieuKho : "MaChiTietYeuCauKho"
    ChiTietLo ||--o{ ChiTietPhieuKho : "MaChiTietLo"
    PhieuKho ||--o{ ChiTietPhieuKho : "MaPhieuKho"
    ViTriKho ||--o{ ChiTietPhieuKho : "MaViTriKho"
    PhanCongKho |o--o{ ChiTietPhieuKho : "MaPhanCongKho"
    PhieuKiemKe ||--o{ ChiTietPhieuKiemKe : "MaKhoKiemKe"
    ChiTietLo ||--o{ ChiTietPhieuKiemKe : "MaChiTietLo"
    NguoiDung |o--o{ ChiTietPhieuKiemKe : "MaNguoiDem"
    ViTriKho ||--o{ ChiTietPhieuKiemKe : "MaViTriKho"
    MatHang ||--o{ ChiTietPhieuYeuCauNhapXuat : "MaMatHang"
    PhieuYeuCauNhapXuat ||--o{ ChiTietPhieuYeuCauNhapXuat : "MaYeuCauKho"
    KetQuaKiemTraQCAC ||--o{ ChungTuBuQC : "MaKetQuaKiemTra"
    NguoiDung ||--o{ ChungTuBuQC : "MaNguoiTao"
    DonMuaHang |o--o{ CongViec : "MaDonMuaHang"
    DotKiemKe |o--o{ CongViec : "MaDotKiemKe"
    NguoiDung ||--o{ CongViec : "MaNguoiTao"
    NguoiDung |o--o{ CongViec : "MaNguoiPhuTrach"
    PhieuYeuCauNhapXuat |o--o{ CongViec : "MaYeuCauKho"
    KhachHang ||--o{ DonHang : "MaKhachHang"
    NguoiDung |o--o{ DonHang : "MaNguoiDuyet"
    NguoiDung |o--o{ DonHang : "MaNguoiTiepNhan"
    BanBaoCaoSanXuat |o--o{ DonMuaHang : "MaBaoCaoSanXuat"
    KeHoachMuaBan |o--o| DonMuaHang : "MaKeHoachKinhDoanh"
    NguoiDung ||--o{ DonMuaHang : "MaNguoiTao"
    NhaCungCap |o--o{ DonMuaHang : "MaNhaCungCap"
    KeHoachMuaBan |o--o{ DotKiemKe : "MaKeHoachMuaQC"
    KeHoachSanXuat |o--o{ DotKiemKe : "MaKeHoachSanXuatQC"
    NguoiDung ||--o{ DotKiemKe : "MaNguoiTao"
    BanBaoCaoSanXuat |o--o{ KeHoachMuaBan : "MaBaoCaoSanXuat"
    BanBaoCaoSanXuat |o--o{ KeHoachMuaBan : "MaBaoCaoThanhPham"
    DotKiemKe |o--o{ KeHoachMuaBan : "MaBienBanBu"
    DonHang |o--o{ KeHoachMuaBan : "MaDonHang"
    KhachHang |o--o{ KeHoachMuaBan : "MaKhachHang"
    NguoiDung |o--o{ KeHoachMuaBan : "MaNguoiDuyet"
    NguoiDung ||--o{ KeHoachMuaBan : "MaNguoiTao"
    NhaCungCap |o--o{ KeHoachMuaBan : "MaNhaCungCap"
    PhieuYeuCauNhapXuat |o--o{ KeHoachMuaBan : "MaYeuCauNguon"
    KeHoachSanXuat |o--o{ KeHoachMuaBan : "MaKeHoachSanXuat"
    DotKiemKe |o--o{ KeHoachSanXuat : "MaBienBanBu"
    DonHang ||--o{ KeHoachSanXuat : "MaDonHang"
    NguoiDung ||--o{ KeHoachSanXuat : "MaNguoiTao"
    Xuong ||--o{ KeHoachSanXuat : "MaXuong"
    DotKiemKe |o--o{ KetQuaKiemTraQCAC : "MaLichKiemTra"
    NguoiDung ||--o{ KetQuaKiemTraQCAC : "MaNguoiKiemTra"
    BanDeXuatXuLyNgoaiLe ||--o{ KetQuaXuLyNgoaiLe : "MaDeXuatXuLy"
    NguoiDung ||--o{ KetQuaXuLyNgoaiLe : "MaNguoiDuyet"
    NguoiDung ||--o| KhachHang : "MaNguoiDung"
    Xuong |o--o{ Kho : "MaXuong"
    KeHoachSanXuat |o--o| LoHang : "MaKeHoachNhapThanhPham"
    Kho |o--o{ LoHang : "MaKhoNhanTra"
    NguoiDung |o--o{ LoHang : "MaNguoiLapTra"
    NguoiDung |o--o{ LoHang : "MaNguoiNhanTra"
    DotKiemKe ||--o{ LoLichKiemTra : "MaLichKiemTra"
    ChiTietLo ||--o{ LoLichKiemTra : "MaChiTietLo"
    DonViTinh ||--o{ MatHang : "MaDonViTinh"
    LoaiHang ||--o{ MatHang : "MaLoaiHang"
    NguoiDung ||--o{ NguoiDungVaiTro : "MaNguoiDung"
    VaiTro ||--o{ NguoiDungVaiTro : "MaVaiTro"
    NguoiDung ||--o{ NguoiDungXuong : "MaNguoiDung"
    Xuong ||--o{ NguoiDungXuong : "MaXuong"
    MatHang ||--o| NguyenVatLieu : "MaMatHang"
    BoPhan |o--o{ NhanVien : "MaBoPhan"
    NguoiDung ||--o| NhanVien : "MaNguoiDung"
    NguoiDung |o--o{ NhatKyHeThong : "MaNguoiThucHien"
    BanDeXuatXuLyNgoaiLe ||--o{ PhanBoXuLy : "MaDeXuatXuLy"
    ViTriKho ||--o{ PhanBoXuLy : "MaViTriKho"
    CongViec ||--o{ PhanCongCongViec : "MaCongViec"
    NguoiDung ||--o{ PhanCongCongViec : "MaNguoiDung"
    NguoiDung ||--o{ PhanCongKetLuanKiemKe : "MaNguoiDung"
    PhieuKiemKe ||--o{ PhanCongKetLuanKiemKe : "MaPhieuKiemKe"
    CongViec ||--o{ PhanCongKho : "MaCongViec"
    ChiTietPhieuYeuCauNhapXuat ||--o{ PhanCongKho : "MaChiTietYeuCauKho"
    ChiTietLo ||--o{ PhanCongKho : "MaChiTietLo"
    NguoiDung ||--o{ PhanCongKho : "MaNguoiDung"
    ViTriKho ||--o{ PhanCongKho : "MaViTriKho"
    PhieuYeuCauNhapXuat ||--o{ PhanCongKho : "MaYeuCauKho"
    PhieuKiemKe ||--o{ PhanCongKiemKe : "MaKhoKiemKe"
    NguoiDung ||--o{ PhanCongKiemKe : "MaNguoiDung"
    DotKiemKe ||--o{ PhanCongLichKiemTra : "MaLichKiemTra"
    NguoiDung ||--o{ PhanCongLichKiemTra : "MaNguoiDung"
    LoHang |o--o| PhieuKho : "MaLoTraVe"
    CongViec |o--o{ PhieuKho : "MaCongViec"
    Kho ||--o{ PhieuKho : "MaKho"
    NguoiDung ||--o{ PhieuKho : "MaNguoiGhiSo"
    PhieuYeuCauNhapXuat |o--o{ PhieuKho : "MaYeuCauKho"
    DotKiemKe ||--o{ PhieuKiemKe : "MaDotKiemKe"
    Kho ||--o{ PhieuKiemKe : "MaKho"
    BanBaoCaoSanXuat |o--o{ PhieuYeuCauNhapXuat : "MaBaoCaoSanXuat"
    DonMuaHang |o--o{ PhieuYeuCauNhapXuat : "MaDonMuaHang"
    KeHoachMuaBan |o--o{ PhieuYeuCauNhapXuat : "MaKeHoachKinhDoanh"
    KeHoachSanXuat |o--o{ PhieuYeuCauNhapXuat : "MaKeHoachSanXuat"
    Kho ||--o{ PhieuYeuCauNhapXuat : "MaKho"
    NguoiDung ||--o{ PhieuYeuCauNhapXuat : "MaNguoiTao"
    Xuong ||--o{ PhieuYeuCauNhapXuat : "MaXuong"
    NguoiDung |o--o{ PhieuYeuCauNhapXuat : "MaNguoiPhuTrach"
    BanDeXuatXuLyNgoaiLe ||--o{ TaiKiemChatLuong : "MaDeXuatXuLy"
    NguoiDung ||--o{ TaiKiemChatLuong : "MaNguoiKiemTra"
    MatHang ||--o| ThanhPham : "MaMatHang"
    NguoiDung ||--o{ ThongBao : "MaNguoiDung"
    DotKiemKe ||--o{ ThucKiemKeHoachMua : "MaDot"
    ChiTietDonMuaHang ||--o{ ThucKiemKeHoachMua : "MaDongDonMua"
    ChiTietLo |o--o{ ThucKiemKeHoachMua : "MaLo"
    ChiTietLo ||--o{ TonKho : "MaChiTietLo"
    ViTriKho ||--o{ TonKho : "MaViTriKho"
    LoaiHang |o--o{ ViTriKho : "MaLoaiHangPhuTrach"
    Kho ||--o{ ViTriKho : "MaKho"
    NguoiDung ||--o{ YeuCauChongLap : "MaNguoiDung"
```

## 2. Người dùng, phân quyền và hệ thống

Bảng trong nhóm: `NguoiDung`, `VaiTro`, `NguoiDungVaiTro`, `NhanVien`, `BoPhan`, `KhachHang`, `NguoiDungXuong`, `Xuong`, `ThongBao`, `NhatKyHeThong`, `YeuCauChongLap`, `PhienDangNhap`, `LanThuDangNhap`.

```mermaid
%%{init: {'theme': 'neutral'}}%%
erDiagram
    NguoiDung {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(80) TenDangNhap UK "Tên đăng nhập, không trùng"
        varchar(255) MatKhauBam "Mật khẩu đã băm (scrypt, dạng muối:kết quả)"
        varchar(150) HoTen "Họ tên"
        varchar(254) ThuDienTu UK "Thư điện tử"
        varchar(20) TrangThai "Trạng thái của bản ghi"
        int SoLanDangNhapSai "Số lần đăng nhập sai liên tiếp"
        datetime(6) KhoaDen "Khóa tài khoản đến thời điểm"
        int PhienBanPhien "Phiên bản phiên đăng nhập (đổi khi cần hủy các phiên cũ)"
        int PhienBan "Số phiên bản, tăng mỗi lần sửa để chống ghi đè đồng thời"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        tinyint(1) DaXoa "Đã xóa mềm (1) hay chưa (0)"
    }
    VaiTro {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(40) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        varchar(100) Ten "Tên"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
    }
    NguoiDungVaiTro {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaNguoiDung FK "-> NguoiDung"
        bigint_unsigned MaVaiTro FK "-> VaiTro"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
    }
    NhanVien {
        bigint_unsigned MaNguoiDung PK, FK "-> NguoiDung"
        varchar(40) MaNhanVien UK "Mã nhân viên"
        bigint_unsigned MaBoPhan FK "-> BoPhan"
        varchar(150) ChucVu "Chức vụ"
    }
    BoPhan {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(40) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        varchar(150) Ten "Tên"
        text MoTa "Mô tả"
    }
    KhachHang {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaNguoiDung FK, UK "-> NguoiDung"
        varchar(40) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        varchar(150) Ten "Tên"
        varchar(150) TenNguoiNhan "Tên người nhận"
        varchar(20) SoDienTho "Số điện thoại"
        varchar(500) DiaChi "Địa chỉ"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
    }
    NguoiDungXuong {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaXuong FK "-> Xuong"
        bigint_unsigned MaNguoiDung FK "-> NguoiDung"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
    }
    Xuong {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(40) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        varchar(150) Ten "Tên"
        varchar(500) DiaChi "Địa chỉ"
        tinyint(1) ConHoatDong "Còn hoạt động hay không (1: có, 0: ngừng)"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
    }
    ThongBao {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaNguoiDung FK "-> NguoiDung"
        varchar(200) TieuDeThongBao "Tiêu đề thông báo"
        text NoiDung "Nội dung"
        varchar(50) LoaiTaiNguyen "Loại đối tượng liên quan"
        bigint_unsigned MaTaiNguyen "Mã đối tượng liên quan"
        datetime(6) NgayDoc "Thời điểm đã đọc"
        varchar(150) KhoaThongBao "Khóa chống tạo trùng thông báo"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
    }
    NhatKyHeThong {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaNguoiThucHien FK "-> NguoiDung"
        varchar(50) LoaiTaiNguyen "Loại đối tượng liên quan"
        bigint_unsigned MaTaiNguyen "Mã đối tượng liên quan"
        varchar(50) HanhDong "Hành động / thao tác"
        json DuLieuTruoc "Dữ liệu trước khi thay đổi (JSON)"
        json DuLieuSau "Dữ liệu sau khi thay đổi (JSON)"
        varchar(50) MaYeuCau "Mã yêu cầu HTTP sinh ra thao tác"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
    }
    YeuCauChongLap {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaNguoiDung FK "-> NguoiDung"
        varchar(100) ThaoTac "Thao tác được gọi"
        varchar(100) KhoaChongLap "Khóa chống gửi trùng"
        char(64) MaBamYeuCau "Mã băm nội dung yêu cầu"
        smallint MaPhanHoi "Mã trạng thái HTTP phản hồi"
        json NoiDungPhanHoi "Nội dung phản hồi đã lưu"
        datetime(6) HetHanLuc "Thời điểm hết hạn"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
    }
    PhienDangNhap {
        varchar(128) MaPhien PK "Mã phiên (khóa chính)"
        bigint_unsigned HetHanLuc "Thời điểm hết hạn"
        json DuLieu "Dữ liệu phiên (JSON)"
    }
    LanThuDangNhap {
        char(64) KhoaLanThu PK "Khóa đếm lần thử (theo tài khoản / địa chỉ IP)"
        bigint_unsigned BatDauCuaSo "Thời điểm bắt đầu khung đếm"
        int_unsigned SoLan "Số lần thử"
    }
    NguoiDung ||--o{ NguoiDungVaiTro : "MaNguoiDung"
    VaiTro ||--o{ NguoiDungVaiTro : "MaVaiTro"
    BoPhan |o--o{ NhanVien : "MaBoPhan"
    NguoiDung ||--o| NhanVien : "MaNguoiDung"
    NguoiDung ||--o| KhachHang : "MaNguoiDung"
    NguoiDung ||--o{ NguoiDungXuong : "MaNguoiDung"
    Xuong ||--o{ NguoiDungXuong : "MaXuong"
    NguoiDung ||--o{ ThongBao : "MaNguoiDung"
    NguoiDung |o--o{ NhatKyHeThong : "MaNguoiThucHien"
    NguoiDung ||--o{ YeuCauChongLap : "MaNguoiDung"
```

## 3. Danh mục hàng hóa, kho và lô hàng

Bảng trong nhóm: `LoaiHang`, `MatHang`, `DonViTinh`, `NguyenVatLieu`, `ThanhPham`, `NhaCungCap`, `Xuong`, `Kho`, `ViTriKho`, `ChiTietLo`, `LoHang`.

```mermaid
%%{init: {'theme': 'neutral'}}%%
erDiagram
    LoaiHang {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(40) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        varchar(150) Ten UK "Tên"
        text MoTa "Mô tả"
        tinyint(1) ConHoatDong "Còn hoạt động hay không (1: có, 0: ngừng)"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        varchar(255) DuongDanAnh "Đường dẫn ảnh"
        varchar(20) LoaiDanhMuc "Loại danh mục (nguyên vật liệu / thành phẩm)"
        int PhienBan "Số phiên bản, tăng mỗi lần sửa để chống ghi đè đồng thời"
    }
    MatHang {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaLoaiHang FK "-> LoaiHang"
        bigint_unsigned MaDonViTinh FK "-> DonViTinh"
        varchar(40) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        varchar(150) Ten "Tên"
        varchar(20) Loai "Loại"
        text MoTa "Mô tả"
        decimal(19,4) DonGiaThamKhao "Đơn giá tham khảo"
        tinyint(1) LaHangMau "Là hàng mẫu hiển thị cho khách (1/0)"
        varchar(500) DuongDanAnh "Đường dẫn ảnh"
        tinyint(1) DaCongBo "Đã công bố cho khách đặt (1/0)"
        tinyint(1) ConHoatDong "Còn hoạt động hay không (1: có, 0: ngừng)"
        int PhienBan "Số phiên bản, tăng mỗi lần sửa để chống ghi đè đồng thời"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
    }
    DonViTinh {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(20) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        varchar(80) Ten "Tên"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
    }
    NguyenVatLieu {
        bigint_unsigned MaMatHang PK, FK "-> MatHang"
        varchar(1000) TieuChuanNhap "Tiêu chuẩn nhập kho"
        json BangGiaNCC "Bảng giá theo nhà cung cấp (JSON)"
    }
    ThanhPham {
        bigint_unsigned MaMatHang PK, FK "-> MatHang"
        int_unsigned HanSuDungMacDinhNgay "Hạn sử dụng mặc định (ngày)"
    }
    NhaCungCap {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(40) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        varchar(150) Ten "Tên"
        varchar(20) SoDienTho "Số điện thoại"
        varchar(254) ThuDienTu "Thư điện tử"
        varchar(500) DiaChi "Địa chỉ"
        varchar(30) MaSoThue "Mã số thuế"
        tinyint(1) ConHoatDong "Còn hoạt động hay không (1: có, 0: ngừng)"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
    }
    Xuong {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(40) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        varchar(150) Ten "Tên"
        varchar(500) DiaChi "Địa chỉ"
        tinyint(1) ConHoatDong "Còn hoạt động hay không (1: có, 0: ngừng)"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
    }
    Kho {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(40) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        varchar(150) Ten "Tên"
        varchar(500) DiaChi "Địa chỉ"
        tinyint(1) ConHoatDong "Còn hoạt động hay không (1: có, 0: ngừng)"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        bigint_unsigned MaXuong FK "-> Xuong"
        varchar(24) LoaiKho "Loại kho (nguyên vật liệu, thành phẩm, cách ly...)"
    }
    ViTriKho {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaKho FK "-> Kho"
        varchar(40) Ma "Mã nghiệp vụ dễ đọc, không trùng"
        varchar(150) Ten "Tên"
        tinyint(1) ConHoatDong "Còn hoạt động hay không (1: có, 0: ngừng)"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        varchar(120) TenKhu "Tên khu trong kho"
        bigint_unsigned MaLoaiHangPhuTrach FK "-> LoaiHang"
        int DoSau "Độ sâu ô (số tầng / hàng xếp)"
    }
    ChiTietLo {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(50) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        bigint_unsigned MaMatHang FK "-> MatHang"
        bigint_unsigned MaChiTietDonMuaHang FK "-> ChiTietDonMuaHang"
        bigint_unsigned MaKeHoachSanXuat FK "-> KeHoachSanXuat"
        date NgaySanXuat "Ngày sản xuất"
        date HanSuDung "Hạn sử dụng"
        decimal(18,3) SoLuongNhan "Số lượng nhận vào lô"
        varchar(20) TrangThaiKiemTra "Trạng thái kiểm tra chất lượng của lô"
        int PhienBan "Số phiên bản, tăng mỗi lần sửa để chống ghi đè đồng thời"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        bigint_unsigned MaLoHang FK "-> LoHang"
        bigint_unsigned MaYeuCauNhapThanhPham FK "-> PhieuYeuCauNhapXuat"
    }
    LoHang {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(50) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        varchar(24) LoaiLo "Loại lô (nhập / trả về)"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        text GhiChu "Ghi chú"
        varchar(20) HuongTra "Hướng trả (khách trả / trả nhà cung cấp)"
        varchar(20) TrangThaiTra "Trạng thái xử lý trả hàng"
        int PhienBanTra "Phiên bản bản ghi trả hàng"
        bigint_unsigned MaNguoiNhanTra FK "-> NguoiDung"
        bigint_unsigned MaKhoNhanTra FK "-> Kho"
        bigint_unsigned MaNguoiLapTra FK "-> NguoiDung"
        bigint_unsigned MaKeHoachNhapThanhPham FK, UK "-> KeHoachSanXuat"
    }
    DonViTinh ||--o{ MatHang : "MaDonViTinh"
    LoaiHang ||--o{ MatHang : "MaLoaiHang"
    MatHang ||--o| NguyenVatLieu : "MaMatHang"
    MatHang ||--o| ThanhPham : "MaMatHang"
    Xuong |o--o{ Kho : "MaXuong"
    LoaiHang |o--o{ ViTriKho : "MaLoaiHangPhuTrach"
    Kho ||--o{ ViTriKho : "MaKho"
    LoHang |o--o{ ChiTietLo : "MaLoHang"
    MatHang ||--o{ ChiTietLo : "MaMatHang"
    Kho |o--o{ LoHang : "MaKhoNhanTra"
```

## 4. Đơn hàng của khách và kế hoạch

Bảng trong nhóm: `KhachHang`, `DonHang`, `ChiTietDonHang`, `KeHoachMuaBan`, `ChiTietKeHoachMuaBan`, `KeHoachSanXuat`, `ChiTietKeHoachSanXuat`, `MatHang`.

```mermaid
%%{init: {'theme': 'neutral'}}%%
erDiagram
    KhachHang {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaNguoiDung FK, UK "-> NguoiDung"
        varchar(40) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        varchar(150) Ten "Tên"
        varchar(150) TenNguoiNhan "Tên người nhận"
        varchar(20) SoDienTho "Số điện thoại"
        varchar(500) DiaChi "Địa chỉ"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
    }
    DonHang {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(40) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        bigint_unsigned MaKhachHang FK "-> KhachHang"
        varchar(150) TenNguoiNhan "Tên người nhận"
        varchar(20) SoDienThoaiNguoiNhan "Số điện thoại người nhận"
        varchar(500) DiaChiGiaoHang "Địa chỉ giao hàng đầy đủ"
        int MaTinhThanhGiao "Mã tỉnh/thành giao hàng"
        int MaPhuongXaGiao "Mã phường/xã giao hàng"
        varchar(300) SoNhaTenDuongGiao "Số nhà, tên đường giao hàng"
        date NgayGiaoChamNhat "Hạn giao hàng (chậm nhất)"
        text GhiChu "Ghi chú"
        varchar(30) TrangThai "Trạng thái của bản ghi"
        bigint_unsigned MaNguoiTiepNhan FK "-> NguoiDung"
        datetime(6) NgayTiepNhan "Thời điểm tiếp nhận đơn"
        bigint_unsigned MaNguoiDuyet FK "-> NguoiDung"
        datetime(6) NgayDuyet "Thời điểm duyệt"
        text LyDoTuChoi "Lý do từ chối"
        decimal(19,4) TongTienBaoGia "Tổng tiền báo giá của đơn"
        int PhienBan "Số phiên bản, tăng mỗi lần sửa để chống ghi đè đồng thời"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
    }
    ChiTietDonHang {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaDonHang FK "-> DonHang"
        bigint_unsigned MaMatHang FK "-> MatHang"
        decimal(18,3) SoLuong "Số lượng"
        decimal(19,4) DonGia "Đơn giá"
        text GhiChu "Ghi chú"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
    }
    KeHoachMuaBan {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(40) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        varchar(10) Kieu "Kiểu / loại chứng từ"
        bigint_unsigned MaNhaCungCap FK "-> NhaCungCap"
        bigint_unsigned MaKhachHang FK "-> KhachHang"
        bigint_unsigned MaDonHang FK "-> DonHang"
        date NgayDuKien "Ngày dự kiến"
        text GhiChu "Ghi chú"
        varchar(30) TrangThai "Trạng thái của bản ghi"
        bigint_unsigned MaNguoiTao FK "-> NguoiDung"
        bigint_unsigned MaNguoiDuyet FK "-> NguoiDung"
        datetime(6) NgayDuyet "Thời điểm duyệt"
        text LyDoTuChoi "Lý do từ chối"
        decimal(19,4) TongTien "Tổng tiền"
        int PhienBan "Số phiên bản, tăng mỗi lần sửa để chống ghi đè đồng thời"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        bigint_unsigned MaYeuCauNguon FK "-> PhieuYeuCauNhapXuat"
        bigint_unsigned MaKeHoachSanXuat FK "-> KeHoachSanXuat"
        bigint_unsigned MaBaoCaoSanXuat FK "-> BanBaoCaoSanXuat"
        bigint_unsigned MaBaoCaoThanhPham FK "-> BanBaoCaoSanXuat"
        bigint_unsigned MaBienBanBu FK "-> DotKiemKe"
    }
    ChiTietKeHoachMuaBan {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaKeHoachKinhDoanh FK "-> KeHoachMuaBan"
        bigint_unsigned MaMatHang FK "-> MatHang"
        decimal(18,3) SoLuong "Số lượng"
        decimal(19,4) DonGia "Đơn giá"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        json BangGiaUocLuong "Bảng giá ước lượng tại lúc lập (JSON)"
    }
    KeHoachSanXuat {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(40) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        bigint_unsigned MaDonHang FK "-> DonHang"
        bigint_unsigned MaXuong FK "-> Xuong"
        bigint_unsigned MaNguoiTao FK "-> NguoiDung"
        date NgayBatDau "Ngày bắt đầu"
        date NgayKetThuc "Ngày kết thúc"
        varchar(30) TrangThai "Trạng thái của bản ghi"
        int PhienBan "Số phiên bản, tăng mỗi lần sửa để chống ghi đè đồng thời"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        text GhiChu "Ghi chú"
        bigint_unsigned MaBienBanBu FK "-> DotKiemKe"
    }
    ChiTietKeHoachSanXuat {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaKeHoachSanXuat FK "-> KeHoachSanXuat"
        bigint_unsigned MaMatHang FK "-> MatHang"
        decimal(18,3) SoLuong "Số lượng"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        varchar(24) LoaiChiTiet "Loại dòng chi tiết"
        decimal(18,3) SoLuongCan "Số lượng cần"
        decimal(18,3) SoLuongConThieu "Số lượng còn thiếu"
        bigint_unsigned MaNguyenLieuCu UK
        decimal(18,3) SoLuongGoc "Số lượng gốc theo công thức"
        decimal(5,2) TyLeDuPhong "Tỷ lệ dự phòng hao hụt"
    }
    MatHang {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaLoaiHang FK "-> LoaiHang"
        bigint_unsigned MaDonViTinh FK "-> DonViTinh"
        varchar(40) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        varchar(150) Ten "Tên"
        varchar(20) Loai "Loại"
        text MoTa "Mô tả"
        decimal(19,4) DonGiaThamKhao "Đơn giá tham khảo"
        tinyint(1) LaHangMau "Là hàng mẫu hiển thị cho khách (1/0)"
        varchar(500) DuongDanAnh "Đường dẫn ảnh"
        tinyint(1) DaCongBo "Đã công bố cho khách đặt (1/0)"
        tinyint(1) ConHoatDong "Còn hoạt động hay không (1: có, 0: ngừng)"
        int PhienBan "Số phiên bản, tăng mỗi lần sửa để chống ghi đè đồng thời"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
    }
    KhachHang ||--o{ DonHang : "MaKhachHang"
    DonHang ||--o{ ChiTietDonHang : "MaDonHang"
    MatHang ||--o{ ChiTietDonHang : "MaMatHang"
    DonHang |o--o{ KeHoachMuaBan : "MaDonHang"
    KhachHang |o--o{ KeHoachMuaBan : "MaKhachHang"
    KeHoachSanXuat |o--o{ KeHoachMuaBan : "MaKeHoachSanXuat"
    KeHoachMuaBan ||--o{ ChiTietKeHoachMuaBan : "MaKeHoachKinhDoanh"
    MatHang ||--o{ ChiTietKeHoachMuaBan : "MaMatHang"
    DonHang ||--o{ KeHoachSanXuat : "MaDonHang"
    KeHoachSanXuat ||--o{ ChiTietKeHoachSanXuat : "MaKeHoachSanXuat"
    MatHang ||--o{ ChiTietKeHoachSanXuat : "MaMatHang"
```

## 5. Mua hàng và báo cáo sản xuất

Bảng trong nhóm: `KeHoachMuaBan`, `ChiTietKeHoachMuaBan`, `DonMuaHang`, `ChiTietDonMuaHang`, `NhaCungCap`, `KeHoachSanXuat`, `BanBaoCaoSanXuat`, `ChiTietBaoCaoSanXuat`, `ChiTietLoBaoCaoSanXuat`, `ChiTietLo`.

```mermaid
%%{init: {'theme': 'neutral'}}%%
erDiagram
    KeHoachMuaBan {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(40) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        varchar(10) Kieu "Kiểu / loại chứng từ"
        bigint_unsigned MaNhaCungCap FK "-> NhaCungCap"
        bigint_unsigned MaKhachHang FK "-> KhachHang"
        bigint_unsigned MaDonHang FK "-> DonHang"
        date NgayDuKien "Ngày dự kiến"
        text GhiChu "Ghi chú"
        varchar(30) TrangThai "Trạng thái của bản ghi"
        bigint_unsigned MaNguoiTao FK "-> NguoiDung"
        bigint_unsigned MaNguoiDuyet FK "-> NguoiDung"
        datetime(6) NgayDuyet "Thời điểm duyệt"
        text LyDoTuChoi "Lý do từ chối"
        decimal(19,4) TongTien "Tổng tiền"
        int PhienBan "Số phiên bản, tăng mỗi lần sửa để chống ghi đè đồng thời"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        bigint_unsigned MaYeuCauNguon FK "-> PhieuYeuCauNhapXuat"
        bigint_unsigned MaKeHoachSanXuat FK "-> KeHoachSanXuat"
        bigint_unsigned MaBaoCaoSanXuat FK "-> BanBaoCaoSanXuat"
        bigint_unsigned MaBaoCaoThanhPham FK "-> BanBaoCaoSanXuat"
        bigint_unsigned MaBienBanBu FK "-> DotKiemKe"
    }
    ChiTietKeHoachMuaBan {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaKeHoachKinhDoanh FK "-> KeHoachMuaBan"
        bigint_unsigned MaMatHang FK "-> MatHang"
        decimal(18,3) SoLuong "Số lượng"
        decimal(19,4) DonGia "Đơn giá"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        json BangGiaUocLuong "Bảng giá ước lượng tại lúc lập (JSON)"
    }
    DonMuaHang {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(40) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        bigint_unsigned MaKeHoachKinhDoanh FK, UK "-> KeHoachMuaBan"
        bigint_unsigned MaNhaCungCap FK "-> NhaCungCap"
        bigint_unsigned MaNguoiTao FK "-> NguoiDung"
        date NgayGiaoDuKien "Ngày giao dự kiến"
        text DieuKhoanGiaoHang "Điều khoản giao hàng"
        varchar(30) TrangThai "Trạng thái của bản ghi"
        decimal(19,4) TongTien "Tổng tiền"
        int PhienBan "Số phiên bản, tăng mỗi lần sửa để chống ghi đè đồng thời"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        bigint_unsigned MaBaoCaoSanXuat FK "-> BanBaoCaoSanXuat"
        varchar(20) LoaiNguonDonMua "Nguồn lập đơn mua (theo kế hoạch / theo báo cáo)"
    }
    ChiTietDonMuaHang {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaDonMuaHang FK "-> DonMuaHang"
        bigint_unsigned MaChiTietKeHoachKinhDoanh FK "-> ChiTietKeHoachMuaBan"
        bigint_unsigned MaMatHang FK "-> MatHang"
        decimal(18,3) SoLuong "Số lượng"
        decimal(19,4) DonGia "Đơn giá"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        bigint_unsigned MaNhaCungCap FK "-> NhaCungCap"
        int SoNgayHanDung "Số ngày hạn dùng"
    }
    NhaCungCap {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(40) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        varchar(150) Ten "Tên"
        varchar(20) SoDienTho "Số điện thoại"
        varchar(254) ThuDienTu "Thư điện tử"
        varchar(500) DiaChi "Địa chỉ"
        varchar(30) MaSoThue "Mã số thuế"
        tinyint(1) ConHoatDong "Còn hoạt động hay không (1: có, 0: ngừng)"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
    }
    KeHoachSanXuat {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(40) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        bigint_unsigned MaDonHang FK "-> DonHang"
        bigint_unsigned MaXuong FK "-> Xuong"
        bigint_unsigned MaNguoiTao FK "-> NguoiDung"
        date NgayBatDau "Ngày bắt đầu"
        date NgayKetThuc "Ngày kết thúc"
        varchar(30) TrangThai "Trạng thái của bản ghi"
        int PhienBan "Số phiên bản, tăng mỗi lần sửa để chống ghi đè đồng thời"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        text GhiChu "Ghi chú"
        bigint_unsigned MaBienBanBu FK "-> DotKiemKe"
    }
    BanBaoCaoSanXuat {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(40) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        bigint_unsigned MaKeHoachSanXuat FK "-> KeHoachSanXuat"
        bigint_unsigned MaNguoiTao FK "-> NguoiDung"
        text GhiChu "Ghi chú"
        varchar(20) TrangThai "Trạng thái của bản ghi"
        datetime(6) NgayGui "Thời điểm gửi"
        int PhienBan "Số phiên bản, tăng mỗi lần sửa để chống ghi đè đồng thời"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        varchar(20) LoaiBaoCao "Loại báo cáo (sản xuất / thành phẩm)"
        date NgayHoanThanh "Ngày hoàn thành"
        bigint_unsigned MaThanhPhamCu UK
        varchar(20) MucDichBaoCao "Mục đích báo cáo (nhu cầu, tiến độ, sự cố)"
        decimal(5,2) PhanTramTienDo "Phần trăm tiến độ (0–100)"
        tinyint(1) GuiBoPhanLapKeHoach "Có gửi Bộ phận lập kế hoạch (1/0)"
        tinyint(1) XacNhanHoanTat "Xác nhận hoàn tất toàn bộ kế hoạch"
        varchar(20) KieuThanhPham "Kiểu báo cáo thành phẩm (từng phần / cuối)"
    }
    ChiTietBaoCaoSanXuat {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaBaoCaoSanXuat FK "-> BanBaoCaoSanXuat"
        bigint_unsigned MaMatHang FK "-> MatHang"
        decimal(18,3) SoLuongHienCo "Số lượng hiện có"
        decimal(18,3) SoLuongCan "Số lượng cần"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        varchar(24) LoaiChiTiet "Loại dòng chi tiết"
        decimal(18,3) SoLuong "Số lượng"
        decimal(18,3) SoLuongSuDung "Số lượng đã sử dụng"
    }
    ChiTietLoBaoCaoSanXuat {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaBaoCaoThanhPham FK "-> BanBaoCaoSanXuat"
        bigint_unsigned MaChiTietLo FK, UK "-> ChiTietLo"
        decimal(18,3) SoLuong "Số lượng"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        bigint_unsigned MaChiTietBaoCao FK "-> ChiTietBaoCaoSanXuat"
    }
    ChiTietLo {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(50) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        bigint_unsigned MaMatHang FK "-> MatHang"
        bigint_unsigned MaChiTietDonMuaHang FK "-> ChiTietDonMuaHang"
        bigint_unsigned MaKeHoachSanXuat FK "-> KeHoachSanXuat"
        date NgaySanXuat "Ngày sản xuất"
        date HanSuDung "Hạn sử dụng"
        decimal(18,3) SoLuongNhan "Số lượng nhận vào lô"
        varchar(20) TrangThaiKiemTra "Trạng thái kiểm tra chất lượng của lô"
        int PhienBan "Số phiên bản, tăng mỗi lần sửa để chống ghi đè đồng thời"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        bigint_unsigned MaLoHang FK "-> LoHang"
        bigint_unsigned MaYeuCauNhapThanhPham FK "-> PhieuYeuCauNhapXuat"
    }
    BanBaoCaoSanXuat |o--o{ KeHoachMuaBan : "MaBaoCaoSanXuat"
    BanBaoCaoSanXuat |o--o{ KeHoachMuaBan : "MaBaoCaoThanhPham"
    NhaCungCap |o--o{ KeHoachMuaBan : "MaNhaCungCap"
    KeHoachSanXuat |o--o{ KeHoachMuaBan : "MaKeHoachSanXuat"
    KeHoachMuaBan ||--o{ ChiTietKeHoachMuaBan : "MaKeHoachKinhDoanh"
    BanBaoCaoSanXuat |o--o{ DonMuaHang : "MaBaoCaoSanXuat"
    KeHoachMuaBan |o--o| DonMuaHang : "MaKeHoachKinhDoanh"
    NhaCungCap |o--o{ DonMuaHang : "MaNhaCungCap"
    NhaCungCap |o--o{ ChiTietDonMuaHang : "MaNhaCungCap"
    ChiTietKeHoachMuaBan |o--o{ ChiTietDonMuaHang : "MaChiTietKeHoachKinhDoanh"
    DonMuaHang ||--o{ ChiTietDonMuaHang : "MaDonMuaHang"
    KeHoachSanXuat ||--o{ BanBaoCaoSanXuat : "MaKeHoachSanXuat"
    BanBaoCaoSanXuat ||--o{ ChiTietBaoCaoSanXuat : "MaBaoCaoSanXuat"
    ChiTietBaoCaoSanXuat |o--o{ ChiTietLoBaoCaoSanXuat : "MaChiTietBaoCao"
    BanBaoCaoSanXuat ||--o{ ChiTietLoBaoCaoSanXuat : "MaBaoCaoThanhPham"
    ChiTietLo ||--o| ChiTietLoBaoCaoSanXuat : "MaChiTietLo"
    ChiTietDonMuaHang |o--o{ ChiTietLo : "MaChiTietDonMuaHang"
    KeHoachSanXuat |o--o{ ChiTietLo : "MaKeHoachSanXuat"
```

## 6. Yêu cầu nhập/xuất, công việc và phân công kho

Bảng trong nhóm: `PhieuYeuCauNhapXuat`, `ChiTietPhieuYeuCauNhapXuat`, `CongViec`, `PhanCongCongViec`, `PhanCongKho`, `ChiTietLo`, `ViTriKho`, `Kho`.

```mermaid
%%{init: {'theme': 'neutral'}}%%
erDiagram
    PhieuYeuCauNhapXuat {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(40) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        varchar(20) Kieu "Kiểu / loại chứng từ"
        varchar(30) PhuongThuc "Phương thức yêu cầu (nhập / xuất)"
        bigint_unsigned MaDonMuaHang FK "-> DonMuaHang"
        bigint_unsigned MaKeHoachKinhDoanh FK "-> KeHoachMuaBan"
        bigint_unsigned MaKeHoachSanXuat FK "-> KeHoachSanXuat"
        bigint_unsigned MaXuong FK "-> Xuong"
        bigint_unsigned MaKho FK "-> Kho"
        bigint_unsigned MaNguoiTao FK "-> NguoiDung"
        date NgayYeuCau "Ngày yêu cầu"
        varchar(30) TrangThai "Trạng thái của bản ghi"
        text GhiChu "Ghi chú"
        int PhienBan "Số phiên bản, tăng mỗi lần sửa để chống ghi đè đồng thời"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        bigint_unsigned MaBaoCaoSanXuat FK "-> BanBaoCaoSanXuat"
        bigint_unsigned MaNguoiPhuTrach FK "-> NguoiDung"
        varchar(20) LoaiNguonSanXuat "Nguồn tạo yêu cầu từ sản xuất"
        datetime(6) ThoiDiemThucHien "Thời điểm đề nghị thực hiện"
    }
    ChiTietPhieuYeuCauNhapXuat {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaYeuCauKho FK "-> PhieuYeuCauNhapXuat"
        bigint_unsigned MaMatHang FK "-> MatHang"
        decimal(18,3) SoLuong "Số lượng"
        text GhiChu "Ghi chú"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
    }
    CongViec {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(40) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        varchar(200) TieuDe "Tiêu đề công việc"
        text MoTa "Mô tả"
        datetime(6) BatDauLuc "Thời điểm bắt đầu"
        datetime(6) KetThucLuc "Thời điểm kết thúc"
        varchar(20) MucDoUuTien "Mức độ ưu tiên"
        varchar(20) TrangThai "Trạng thái của bản ghi"
        bigint_unsigned MaDotKiemKe FK "-> DotKiemKe"
        bigint_unsigned MaDonMuaHang FK "-> DonMuaHang"
        bigint_unsigned MaNguoiTao FK "-> NguoiDung"
        int PhienBan "Số phiên bản, tăng mỗi lần sửa để chống ghi đè đồng thời"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        bigint_unsigned MaYeuCauKho FK "-> PhieuYeuCauNhapXuat"
        varchar(30) LoaiCongViec "Loại công việc"
        bigint_unsigned MaNguoiPhuTrach FK "-> NguoiDung"
    }
    PhanCongCongViec {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaCongViec FK "-> CongViec"
        bigint_unsigned MaNguoiDung FK "-> NguoiDung"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
    }
    PhanCongKho {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaYeuCauKho FK "-> PhieuYeuCauNhapXuat"
        bigint_unsigned MaCongViec FK "-> CongViec"
        bigint_unsigned MaChiTietYeuCauKho FK "-> ChiTietPhieuYeuCauNhapXuat"
        bigint_unsigned MaNguoiDung FK "-> NguoiDung"
        bigint_unsigned MaChiTietLo FK "-> ChiTietLo"
        bigint_unsigned MaViTriKho FK "-> ViTriKho"
        varchar(20) NhomChatLuong "Nhóm chất lượng của hàng (khả dụng, cách ly, lỗi...)"
        decimal(18,3) SoLuong "Số lượng"
        decimal(18,3) SoLuongDaGhi "Số lượng đã ghi phiếu"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
    }
    ChiTietLo {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(50) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        bigint_unsigned MaMatHang FK "-> MatHang"
        bigint_unsigned MaChiTietDonMuaHang FK "-> ChiTietDonMuaHang"
        bigint_unsigned MaKeHoachSanXuat FK "-> KeHoachSanXuat"
        date NgaySanXuat "Ngày sản xuất"
        date HanSuDung "Hạn sử dụng"
        decimal(18,3) SoLuongNhan "Số lượng nhận vào lô"
        varchar(20) TrangThaiKiemTra "Trạng thái kiểm tra chất lượng của lô"
        int PhienBan "Số phiên bản, tăng mỗi lần sửa để chống ghi đè đồng thời"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        bigint_unsigned MaLoHang FK "-> LoHang"
        bigint_unsigned MaYeuCauNhapThanhPham FK "-> PhieuYeuCauNhapXuat"
    }
    ViTriKho {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaKho FK "-> Kho"
        varchar(40) Ma "Mã nghiệp vụ dễ đọc, không trùng"
        varchar(150) Ten "Tên"
        tinyint(1) ConHoatDong "Còn hoạt động hay không (1: có, 0: ngừng)"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        varchar(120) TenKhu "Tên khu trong kho"
        bigint_unsigned MaLoaiHangPhuTrach FK "-> LoaiHang"
        int DoSau "Độ sâu ô (số tầng / hàng xếp)"
    }
    Kho {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(40) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        varchar(150) Ten "Tên"
        varchar(500) DiaChi "Địa chỉ"
        tinyint(1) ConHoatDong "Còn hoạt động hay không (1: có, 0: ngừng)"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        bigint_unsigned MaXuong FK "-> Xuong"
        varchar(24) LoaiKho "Loại kho (nguyên vật liệu, thành phẩm, cách ly...)"
    }
    Kho ||--o{ PhieuYeuCauNhapXuat : "MaKho"
    PhieuYeuCauNhapXuat ||--o{ ChiTietPhieuYeuCauNhapXuat : "MaYeuCauKho"
    PhieuYeuCauNhapXuat |o--o{ CongViec : "MaYeuCauKho"
    CongViec ||--o{ PhanCongCongViec : "MaCongViec"
    CongViec ||--o{ PhanCongKho : "MaCongViec"
    ChiTietPhieuYeuCauNhapXuat ||--o{ PhanCongKho : "MaChiTietYeuCauKho"
    ChiTietLo ||--o{ PhanCongKho : "MaChiTietLo"
    ViTriKho ||--o{ PhanCongKho : "MaViTriKho"
    PhieuYeuCauNhapXuat ||--o{ PhanCongKho : "MaYeuCauKho"
    PhieuYeuCauNhapXuat |o--o{ ChiTietLo : "MaYeuCauNhapThanhPham"
    Kho ||--o{ ViTriKho : "MaKho"
```

## 7. Phiếu nhập/xuất kho

Bảng trong nhóm: `PhieuKho`, `ChiTietPhieuKho`, `PhieuYeuCauNhapXuat`, `CongViec`, `PhanCongKho`, `ChiTietLo`, `ViTriKho`.

```mermaid
%%{init: {'theme': 'neutral'}}%%
erDiagram
    PhieuKho {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(40) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        varchar(10) Kieu "Kiểu / loại chứng từ"
        bigint_unsigned MaYeuCauKho FK "-> PhieuYeuCauNhapXuat"
        bigint_unsigned MaKho FK "-> Kho"
        bigint_unsigned MaNguoiGhiSo FK "-> NguoiDung"
        datetime(6) NgayGhiSo "Thời điểm ghi sổ"
        varchar(20) TrangThai "Trạng thái của bản ghi"
        text GhiChu "Ghi chú"
        varchar(100) KhoaChongLap UK "Khóa chống gửi trùng"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        bigint_unsigned MaCongViec FK "-> CongViec"
        bigint_unsigned MaLoTraVe FK, UK "-> LoHang"
    }
    ChiTietPhieuKho {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaPhieuKho FK "-> PhieuKho"
        bigint_unsigned MaChiTietYeuCauKho FK "-> ChiTietPhieuYeuCauNhapXuat"
        bigint_unsigned MaChiTietLo FK "-> ChiTietLo"
        bigint_unsigned MaViTriKho FK "-> ViTriKho"
        varchar(20) NhomChatLuong "Nhóm chất lượng của hàng (khả dụng, cách ly, lỗi...)"
        decimal(18,3) SoLuong "Số lượng"
        text LyDoChenhLech "Lý do chênh lệch so với yêu cầu"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        bigint_unsigned MaPhanCongKho FK "-> PhanCongKho"
        bigint_unsigned MaChiTietTraVe FK "-> ChiTietLoTraVe"
    }
    PhieuYeuCauNhapXuat {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(40) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        varchar(20) Kieu "Kiểu / loại chứng từ"
        varchar(30) PhuongThuc "Phương thức yêu cầu (nhập / xuất)"
        bigint_unsigned MaDonMuaHang FK "-> DonMuaHang"
        bigint_unsigned MaKeHoachKinhDoanh FK "-> KeHoachMuaBan"
        bigint_unsigned MaKeHoachSanXuat FK "-> KeHoachSanXuat"
        bigint_unsigned MaXuong FK "-> Xuong"
        bigint_unsigned MaKho FK "-> Kho"
        bigint_unsigned MaNguoiTao FK "-> NguoiDung"
        date NgayYeuCau "Ngày yêu cầu"
        varchar(30) TrangThai "Trạng thái của bản ghi"
        text GhiChu "Ghi chú"
        int PhienBan "Số phiên bản, tăng mỗi lần sửa để chống ghi đè đồng thời"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        bigint_unsigned MaBaoCaoSanXuat FK "-> BanBaoCaoSanXuat"
        bigint_unsigned MaNguoiPhuTrach FK "-> NguoiDung"
        varchar(20) LoaiNguonSanXuat "Nguồn tạo yêu cầu từ sản xuất"
        datetime(6) ThoiDiemThucHien "Thời điểm đề nghị thực hiện"
    }
    CongViec {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(40) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        varchar(200) TieuDe "Tiêu đề công việc"
        text MoTa "Mô tả"
        datetime(6) BatDauLuc "Thời điểm bắt đầu"
        datetime(6) KetThucLuc "Thời điểm kết thúc"
        varchar(20) MucDoUuTien "Mức độ ưu tiên"
        varchar(20) TrangThai "Trạng thái của bản ghi"
        bigint_unsigned MaDotKiemKe FK "-> DotKiemKe"
        bigint_unsigned MaDonMuaHang FK "-> DonMuaHang"
        bigint_unsigned MaNguoiTao FK "-> NguoiDung"
        int PhienBan "Số phiên bản, tăng mỗi lần sửa để chống ghi đè đồng thời"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        bigint_unsigned MaYeuCauKho FK "-> PhieuYeuCauNhapXuat"
        varchar(30) LoaiCongViec "Loại công việc"
        bigint_unsigned MaNguoiPhuTrach FK "-> NguoiDung"
    }
    PhanCongKho {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaYeuCauKho FK "-> PhieuYeuCauNhapXuat"
        bigint_unsigned MaCongViec FK "-> CongViec"
        bigint_unsigned MaChiTietYeuCauKho FK "-> ChiTietPhieuYeuCauNhapXuat"
        bigint_unsigned MaNguoiDung FK "-> NguoiDung"
        bigint_unsigned MaChiTietLo FK "-> ChiTietLo"
        bigint_unsigned MaViTriKho FK "-> ViTriKho"
        varchar(20) NhomChatLuong "Nhóm chất lượng của hàng (khả dụng, cách ly, lỗi...)"
        decimal(18,3) SoLuong "Số lượng"
        decimal(18,3) SoLuongDaGhi "Số lượng đã ghi phiếu"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
    }
    ChiTietLo {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(50) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        bigint_unsigned MaMatHang FK "-> MatHang"
        bigint_unsigned MaChiTietDonMuaHang FK "-> ChiTietDonMuaHang"
        bigint_unsigned MaKeHoachSanXuat FK "-> KeHoachSanXuat"
        date NgaySanXuat "Ngày sản xuất"
        date HanSuDung "Hạn sử dụng"
        decimal(18,3) SoLuongNhan "Số lượng nhận vào lô"
        varchar(20) TrangThaiKiemTra "Trạng thái kiểm tra chất lượng của lô"
        int PhienBan "Số phiên bản, tăng mỗi lần sửa để chống ghi đè đồng thời"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        bigint_unsigned MaLoHang FK "-> LoHang"
        bigint_unsigned MaYeuCauNhapThanhPham FK "-> PhieuYeuCauNhapXuat"
    }
    ViTriKho {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaKho FK "-> Kho"
        varchar(40) Ma "Mã nghiệp vụ dễ đọc, không trùng"
        varchar(150) Ten "Tên"
        tinyint(1) ConHoatDong "Còn hoạt động hay không (1: có, 0: ngừng)"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        varchar(120) TenKhu "Tên khu trong kho"
        bigint_unsigned MaLoaiHangPhuTrach FK "-> LoaiHang"
        int DoSau "Độ sâu ô (số tầng / hàng xếp)"
    }
    CongViec |o--o{ PhieuKho : "MaCongViec"
    PhieuYeuCauNhapXuat |o--o{ PhieuKho : "MaYeuCauKho"
    ChiTietLo ||--o{ ChiTietPhieuKho : "MaChiTietLo"
    PhieuKho ||--o{ ChiTietPhieuKho : "MaPhieuKho"
    ViTriKho ||--o{ ChiTietPhieuKho : "MaViTriKho"
    PhanCongKho |o--o{ ChiTietPhieuKho : "MaPhanCongKho"
    PhieuYeuCauNhapXuat |o--o{ CongViec : "MaYeuCauKho"
    CongViec ||--o{ PhanCongKho : "MaCongViec"
    ChiTietLo ||--o{ PhanCongKho : "MaChiTietLo"
    ViTriKho ||--o{ PhanCongKho : "MaViTriKho"
    PhieuYeuCauNhapXuat ||--o{ PhanCongKho : "MaYeuCauKho"
    PhieuYeuCauNhapXuat |o--o{ ChiTietLo : "MaYeuCauNhapThanhPham"
```

## 8. Tồn kho, biến động kho và hàng trả về

Bảng trong nhóm: `TonKho`, `BienDongKho`, `LoHang`, `ChiTietLoTraVe`, `ChiTietLo`, `ChiTietPhieuKho`, `ViTriKho`.

```mermaid
%%{init: {'theme': 'neutral'}}%%
erDiagram
    TonKho {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaChiTietLo FK "-> ChiTietLo"
        bigint_unsigned MaViTriKho FK "-> ViTriKho"
        varchar(20) NhomChatLuong "Nhóm chất lượng của hàng (khả dụng, cách ly, lỗi...)"
        decimal(18,3) SoLuong "Số lượng"
        int PhienBan "Số phiên bản, tăng mỗi lần sửa để chống ghi đè đồng thời"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
    }
    BienDongKho {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaChiTietLo FK "-> ChiTietLo"
        bigint_unsigned MaViTriKho FK "-> ViTriKho"
        varchar(20) NhomChatLuong "Nhóm chất lượng của hàng (khả dụng, cách ly, lỗi...)"
        decimal(18,3) BienDongSoLuong "Số lượng tăng (+) / giảm (−)"
        bigint_unsigned MaChiTietPhieuKho FK "-> ChiTietPhieuKho"
        bigint_unsigned MaDeXuatXuLy FK "-> BanDeXuatXuLyNgoaiLe"
        bigint_unsigned MaChiTietKiemKe FK "-> ChiTietPhieuKiemKe"
        datetime(6) NgayGhiSo "Thời điểm ghi sổ"
        bigint_unsigned MaNguoiTao FK "-> NguoiDung"
        varchar(150) KhoaNghiepVu UK "Khóa nghiệp vụ chống ghi trùng"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
    }
    LoHang {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(50) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        varchar(24) LoaiLo "Loại lô (nhập / trả về)"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        text GhiChu "Ghi chú"
        varchar(20) HuongTra "Hướng trả (khách trả / trả nhà cung cấp)"
        varchar(20) TrangThaiTra "Trạng thái xử lý trả hàng"
        int PhienBanTra "Phiên bản bản ghi trả hàng"
        bigint_unsigned MaNguoiNhanTra FK "-> NguoiDung"
        bigint_unsigned MaKhoNhanTra FK "-> Kho"
        bigint_unsigned MaNguoiLapTra FK "-> NguoiDung"
        bigint_unsigned MaKeHoachNhapThanhPham FK, UK "-> KeHoachSanXuat"
    }
    ChiTietLoTraVe {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaLoHang FK "-> LoHang"
        bigint_unsigned MaChiTietLoGoc FK "-> ChiTietLo"
        decimal(18,3) SoLuong "Số lượng"
        bigint_unsigned MaDeXuatXuLy FK, UK "-> BanDeXuatXuLyNgoaiLe"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        bigint_unsigned MaChiTietKiemTraChatLuong FK, UK "-> ChiTietKetQuaKiemTraQCAC"
        bigint_unsigned MaChiTietPhieuXuat FK "-> ChiTietPhieuKho"
        bigint_unsigned MaChiTietLoNhan FK, UK "-> ChiTietLo"
        bigint_unsigned MaViTriNhan FK "-> ViTriKho"
    }
    ChiTietLo {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(50) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        bigint_unsigned MaMatHang FK "-> MatHang"
        bigint_unsigned MaChiTietDonMuaHang FK "-> ChiTietDonMuaHang"
        bigint_unsigned MaKeHoachSanXuat FK "-> KeHoachSanXuat"
        date NgaySanXuat "Ngày sản xuất"
        date HanSuDung "Hạn sử dụng"
        decimal(18,3) SoLuongNhan "Số lượng nhận vào lô"
        varchar(20) TrangThaiKiemTra "Trạng thái kiểm tra chất lượng của lô"
        int PhienBan "Số phiên bản, tăng mỗi lần sửa để chống ghi đè đồng thời"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        bigint_unsigned MaLoHang FK "-> LoHang"
        bigint_unsigned MaYeuCauNhapThanhPham FK "-> PhieuYeuCauNhapXuat"
    }
    ChiTietPhieuKho {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaPhieuKho FK "-> PhieuKho"
        bigint_unsigned MaChiTietYeuCauKho FK "-> ChiTietPhieuYeuCauNhapXuat"
        bigint_unsigned MaChiTietLo FK "-> ChiTietLo"
        bigint_unsigned MaViTriKho FK "-> ViTriKho"
        varchar(20) NhomChatLuong "Nhóm chất lượng của hàng (khả dụng, cách ly, lỗi...)"
        decimal(18,3) SoLuong "Số lượng"
        text LyDoChenhLech "Lý do chênh lệch so với yêu cầu"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        bigint_unsigned MaPhanCongKho FK "-> PhanCongKho"
        bigint_unsigned MaChiTietTraVe FK "-> ChiTietLoTraVe"
    }
    ViTriKho {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaKho FK "-> Kho"
        varchar(40) Ma "Mã nghiệp vụ dễ đọc, không trùng"
        varchar(150) Ten "Tên"
        tinyint(1) ConHoatDong "Còn hoạt động hay không (1: có, 0: ngừng)"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        varchar(120) TenKhu "Tên khu trong kho"
        bigint_unsigned MaLoaiHangPhuTrach FK "-> LoaiHang"
        int DoSau "Độ sâu ô (số tầng / hàng xếp)"
    }
    ChiTietLo ||--o{ TonKho : "MaChiTietLo"
    ViTriKho ||--o{ TonKho : "MaViTriKho"
    ChiTietPhieuKho |o--o{ BienDongKho : "MaChiTietPhieuKho"
    ChiTietLo ||--o{ BienDongKho : "MaChiTietLo"
    ViTriKho ||--o{ BienDongKho : "MaViTriKho"
    ChiTietLo ||--o{ ChiTietLoTraVe : "MaChiTietLoGoc"
    LoHang ||--o{ ChiTietLoTraVe : "MaLoHang"
    ChiTietLo |o--o| ChiTietLoTraVe : "MaChiTietLoNhan"
    ChiTietPhieuKho |o--o{ ChiTietLoTraVe : "MaChiTietPhieuXuat"
    ViTriKho |o--o{ ChiTietLoTraVe : "MaViTriNhan"
    LoHang |o--o{ ChiTietLo : "MaLoHang"
    ChiTietLoTraVe |o--o{ ChiTietPhieuKho : "MaChiTietTraVe"
    ChiTietLo ||--o{ ChiTietPhieuKho : "MaChiTietLo"
    ViTriKho ||--o{ ChiTietPhieuKho : "MaViTriKho"
```

## 9. Kiểm tra chất lượng QC/AC

Bảng trong nhóm: `DotKiemKe`, `PhanCongLichKiemTra`, `LoLichKiemTra`, `KetQuaKiemTraQCAC`, `ChiTietKetQuaKiemTraQCAC`, `ChungTuBuQC`, `ThucKiemKeHoachMua`, `ChiTietLo`.

```mermaid
%%{init: {'theme': 'neutral'}}%%
erDiagram
    DotKiemKe {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(40) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        bigint_unsigned MaNguoiTao FK "-> NguoiDung"
        date NgayDuKien "Ngày dự kiến"
        datetime(6) BatDauLuc "Thời điểm bắt đầu"
        datetime(6) KetThucLuc "Thời điểm kết thúc"
        varchar(20) LoaiMatHang "Loại mặt hàng được kiểm (nguyên vật liệu / thành phẩm)"
        varchar(30) TrangThai "Trạng thái của bản ghi"
        text GhiChu "Ghi chú"
        int PhienBan "Số phiên bản, tăng mỗi lần sửa để chống ghi đè đồng thời"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        varchar(20) LoaiDot "Loại đợt (kiểm kê kho / kiểm tra lô)"
        varchar(20) LoaiKiemTra "Loại kiểm tra"
        varchar(500) DiaDiem "Địa điểm"
        bigint_unsigned MaKeHoachMuaQC FK "-> KeHoachMuaBan"
        bigint_unsigned MaKeHoachSanXuatQC FK "-> KeHoachSanXuat"
        tinyint(1) KiemSoLuong "Có kiểm số lượng hay không"
        tinyint(1) KiemChatLuong "Có kiểm chất lượng hay không"
        text BienBanKetLuan "Nội dung kết luận của biên bản"
        varchar(20) BienBanTrangThai "Trạng thái biên bản"
        bigint_unsigned BienBanNguoiLap "Người lập biên bản"
        datetime(6) BienBanNgayGui "Thời điểm gửi biên bản"
        json BienBanDuLieu "Dữ liệu chi tiết biên bản (JSON)"
        text NgoaiLeMoTa "Mô tả ngoại lệ ghi trong biên bản"
        varchar(24) NgoaiLeTrangThai "Trạng thái xử lý ngoại lệ"
        text NgoaiLeCachXuLy "Cách xử lý ngoại lệ"
        bigint_unsigned NgoaiLeMaXuong "Xưởng liên quan ngoại lệ"
        bigint_unsigned NgoaiLeNguoiXuLy "Người xử lý ngoại lệ"
        text NgoaiLeYKienPheDuyet "Ý kiến phê duyệt ngoại lệ"
        bigint_unsigned NgoaiLeNguoiDuyet "Người duyệt ngoại lệ"
        bigint_unsigned NguoiLapBienBanDuocChon "Người được chọn lập biên bản"
        tinyint KiemTheoKeHoach
    }
    PhanCongLichKiemTra {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaLichKiemTra FK "-> DotKiemKe"
        bigint_unsigned MaNguoiDung FK "-> NguoiDung"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
    }
    LoLichKiemTra {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaLichKiemTra FK "-> DotKiemKe"
        bigint_unsigned MaChiTietLo FK "-> ChiTietLo"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        decimal(18,3) SoLuongDem "Số lượng đếm được"
        bigint_unsigned NguoiDem "Người đếm"
        datetime(6) ThoiDiemDem "Thời điểm đếm"
    }
    KetQuaKiemTraQCAC {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(40) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        bigint_unsigned MaNguoiKiemTra FK "-> NguoiDung"
        datetime(6) NgayKiemTra "Ngày kiểm tra"
        text GhiChu "Ghi chú"
        varchar(20) TrangThai "Trạng thái của bản ghi"
        int PhienBan "Số phiên bản, tăng mỗi lần sửa để chống ghi đè đồng thời"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        bigint_unsigned MaLichKiemTra FK "-> DotKiemKe"
    }
    ChiTietKetQuaKiemTraQCAC {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaPhieuKiemTraChatLuong FK "-> KetQuaKiemTraQCAC"
        bigint_unsigned MaChiTietLo FK, UK "-> ChiTietLo"
        decimal(18,3) SoLuongKiemTra "Số lượng kiểm tra"
        decimal(18,3) SoLuongDat "Số lượng đạt"
        decimal(18,3) SoLuongLoi "Số lượng lỗi"
        text Loi "Mô tả lỗi"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
    }
    ChungTuBuQC {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaKetQuaKiemTra FK "-> KetQuaKiemTraQCAC"
        int PhienBanGoc "Phiên bản gốc của kết quả QC"
        bigint_unsigned MaNguoiTao FK "-> NguoiDung"
        text LyDo "Lý do"
        json DuLieuTruoc "Dữ liệu trước khi thay đổi (JSON)"
        json DuLieuSau "Dữ liệu sau khi thay đổi (JSON)"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
    }
    ThucKiemKeHoachMua {
        bigint_unsigned MaDot PK, FK "-> DotKiemKe"
        bigint_unsigned MaDongDonMua PK, FK "-> ChiTietDonMuaHang"
        decimal(18,3) SoDem "Số đếm"
        decimal(18,3) ThucNhan "Số thực nhận"
        decimal(18,3) SoDat "Số đạt"
        decimal(18,3) SoLoi "Số lỗi"
        varchar(5000) MoTaLoi "Mô tả lỗi"
        bigint_unsigned NguoiDem "Người đếm"
        bigint_unsigned NguoiQC "Người kiểm QC"
        datetime(6) NgayDem "Thời điểm đếm"
        datetime(6) NgayQC "Thời điểm kiểm QC"
        bigint_unsigned MaLo FK "-> ChiTietLo"
        date NgaySanXuat "Ngày sản xuất"
        date HanSuDung "Hạn sử dụng"
        int SoNgayHanDung "Số ngày hạn dùng"
    }
    ChiTietLo {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(50) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        bigint_unsigned MaMatHang FK "-> MatHang"
        bigint_unsigned MaChiTietDonMuaHang FK "-> ChiTietDonMuaHang"
        bigint_unsigned MaKeHoachSanXuat FK "-> KeHoachSanXuat"
        date NgaySanXuat "Ngày sản xuất"
        date HanSuDung "Hạn sử dụng"
        decimal(18,3) SoLuongNhan "Số lượng nhận vào lô"
        varchar(20) TrangThaiKiemTra "Trạng thái kiểm tra chất lượng của lô"
        int PhienBan "Số phiên bản, tăng mỗi lần sửa để chống ghi đè đồng thời"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        bigint_unsigned MaLoHang FK "-> LoHang"
        bigint_unsigned MaYeuCauNhapThanhPham FK "-> PhieuYeuCauNhapXuat"
    }
    DotKiemKe ||--o{ PhanCongLichKiemTra : "MaLichKiemTra"
    DotKiemKe ||--o{ LoLichKiemTra : "MaLichKiemTra"
    ChiTietLo ||--o{ LoLichKiemTra : "MaChiTietLo"
    DotKiemKe |o--o{ KetQuaKiemTraQCAC : "MaLichKiemTra"
    ChiTietLo ||--o| ChiTietKetQuaKiemTraQCAC : "MaChiTietLo"
    KetQuaKiemTraQCAC ||--o{ ChiTietKetQuaKiemTraQCAC : "MaPhieuKiemTraChatLuong"
    KetQuaKiemTraQCAC ||--o{ ChungTuBuQC : "MaKetQuaKiemTra"
    DotKiemKe ||--o{ ThucKiemKeHoachMua : "MaDot"
    ChiTietLo |o--o{ ThucKiemKeHoachMua : "MaLo"
```

## 10. Kiểm kê và xử lý ngoại lệ

Bảng trong nhóm: `DotKiemKe`, `PhieuKiemKe`, `ChiTietPhieuKiemKe`, `PhanCongKiemKe`, `PhanCongKetLuanKiemKe`, `BanDeXuatXuLyNgoaiLe`, `KetQuaXuLyNgoaiLe`, `PhanBoXuLy`, `TaiKiemChatLuong`, `ChiTietKetQuaKiemTraQCAC`.

```mermaid
%%{init: {'theme': 'neutral'}}%%
erDiagram
    DotKiemKe {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(40) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        bigint_unsigned MaNguoiTao FK "-> NguoiDung"
        date NgayDuKien "Ngày dự kiến"
        datetime(6) BatDauLuc "Thời điểm bắt đầu"
        datetime(6) KetThucLuc "Thời điểm kết thúc"
        varchar(20) LoaiMatHang "Loại mặt hàng được kiểm (nguyên vật liệu / thành phẩm)"
        varchar(30) TrangThai "Trạng thái của bản ghi"
        text GhiChu "Ghi chú"
        int PhienBan "Số phiên bản, tăng mỗi lần sửa để chống ghi đè đồng thời"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        varchar(20) LoaiDot "Loại đợt (kiểm kê kho / kiểm tra lô)"
        varchar(20) LoaiKiemTra "Loại kiểm tra"
        varchar(500) DiaDiem "Địa điểm"
        bigint_unsigned MaKeHoachMuaQC FK "-> KeHoachMuaBan"
        bigint_unsigned MaKeHoachSanXuatQC FK "-> KeHoachSanXuat"
        tinyint(1) KiemSoLuong "Có kiểm số lượng hay không"
        tinyint(1) KiemChatLuong "Có kiểm chất lượng hay không"
        text BienBanKetLuan "Nội dung kết luận của biên bản"
        varchar(20) BienBanTrangThai "Trạng thái biên bản"
        bigint_unsigned BienBanNguoiLap "Người lập biên bản"
        datetime(6) BienBanNgayGui "Thời điểm gửi biên bản"
        json BienBanDuLieu "Dữ liệu chi tiết biên bản (JSON)"
        text NgoaiLeMoTa "Mô tả ngoại lệ ghi trong biên bản"
        varchar(24) NgoaiLeTrangThai "Trạng thái xử lý ngoại lệ"
        text NgoaiLeCachXuLy "Cách xử lý ngoại lệ"
        bigint_unsigned NgoaiLeMaXuong "Xưởng liên quan ngoại lệ"
        bigint_unsigned NgoaiLeNguoiXuLy "Người xử lý ngoại lệ"
        text NgoaiLeYKienPheDuyet "Ý kiến phê duyệt ngoại lệ"
        bigint_unsigned NgoaiLeNguoiDuyet "Người duyệt ngoại lệ"
        bigint_unsigned NguoiLapBienBanDuocChon "Người được chọn lập biên bản"
        tinyint KiemTheoKeHoach
    }
    PhieuKiemKe {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaDotKiemKe FK "-> DotKiemKe"
        bigint_unsigned MaKho FK "-> Kho"
        varchar(20) TrangThai "Trạng thái của bản ghi"
        datetime(6) NgayChotSo "Thời điểm chốt số liệu hệ thống"
        datetime(6) NgayHoanTat "Thời điểm hoàn tất"
        int PhienBan "Số phiên bản, tăng mỗi lần sửa để chống ghi đè đồng thời"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
        text NhanXet "Nhận xét"
        varchar(20) TrangThaiBienBan "Trạng thái biên bản"
        datetime(6) NgayGui "Thời điểm gửi"
        bigint_unsigned MaNguoiTao
    }
    ChiTietPhieuKiemKe {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaKhoKiemKe FK "-> PhieuKiemKe"
        bigint_unsigned MaChiTietLo FK "-> ChiTietLo"
        bigint_unsigned MaViTriKho FK "-> ViTriKho"
        varchar(20) NhomChatLuong "Nhóm chất lượng của hàng (khả dụng, cách ly, lỗi...)"
        decimal(18,3) SoLuongHeThong "Số lượng theo hệ thống"
        decimal(18,3) SoLuongThucTe "Số lượng thực tế đếm được"
        bigint_unsigned MaNguoiDem FK "-> NguoiDung"
        datetime(6) NgayDem "Thời điểm đếm"
        text NguyenNhan "Nguyên nhân chênh lệch"
        varchar(30) TrangThaiXuLy "Trạng thái xử lý chênh lệch"
        int PhienBan "Số phiên bản, tăng mỗi lần sửa để chống ghi đè đồng thời"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
    }
    PhanCongKiemKe {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaKhoKiemKe FK "-> PhieuKiemKe"
        bigint_unsigned MaNguoiDung FK "-> NguoiDung"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
    }
    PhanCongKetLuanKiemKe {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaPhieuKiemKe FK "-> PhieuKiemKe"
        bigint_unsigned MaNguoiDung FK "-> NguoiDung"
    }
    BanDeXuatXuLyNgoaiLe {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        varchar(40) Ma UK "Mã nghiệp vụ dễ đọc, không trùng"
        varchar(30) Kieu "Kiểu / loại chứng từ"
        bigint_unsigned MaChiTietKiemTraChatLuong FK "-> ChiTietKetQuaKiemTraQCAC"
        bigint_unsigned MaChiTietKiemKe FK "-> ChiTietPhieuKiemKe"
        bigint_unsigned MaXuong FK "-> Xuong"
        bigint_unsigned MaNguoiTao FK "-> NguoiDung"
        varchar(30) HanhDong "Hành động / thao tác"
        decimal(18,3) SoLuong "Số lượng"
        text LyDo "Lý do"
        text GhiChuXuLy "Ghi chú phương án xử lý"
        varchar(30) TrangThai "Trạng thái của bản ghi"
        bigint_unsigned MaNguoiDuyet FK "-> NguoiDung"
        datetime(6) NgayDuyet "Thời điểm duyệt"
        text LyDoTuChoi "Lý do từ chối"
        datetime(6) NgayApDung "Thời điểm áp dụng"
        int PhienBan "Số phiên bản, tăng mỗi lần sửa để chống ghi đè đồng thời"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
    }
    KetQuaXuLyNgoaiLe {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaDeXuatXuLy FK "-> BanDeXuatXuLyNgoaiLe"
        int PhienBanDeXuat "Phiên bản đề xuất tại lúc xử lý"
        varchar(20) QuyetDinh "Quyết định (duyệt / từ chối)"
        bigint_unsigned MaNguoiDuyet FK "-> NguoiDung"
        text LyDo "Lý do"
        datetime(6) NgayDuyet "Thời điểm duyệt"
    }
    PhanBoXuLy {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaDeXuatXuLy FK "-> BanDeXuatXuLyNgoaiLe"
        bigint_unsigned MaViTriKho FK "-> ViTriKho"
        decimal(18,3) SoLuong "Số lượng"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
    }
    TaiKiemChatLuong {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaDeXuatXuLy FK "-> BanDeXuatXuLyNgoaiLe"
        int PhienBanDeXuat "Phiên bản đề xuất tại lúc xử lý"
        bigint_unsigned MaNguoiKiemTra FK "-> NguoiDung"
        decimal(18,3) SoLuong "Số lượng"
        varchar(20) KetLuan "Kết luận"
        text GhiChu "Ghi chú"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
    }
    ChiTietKetQuaKiemTraQCAC {
        bigint_unsigned MaBanGhi PK "Khóa chính, mã định danh bản ghi (tự tăng)"
        bigint_unsigned MaPhieuKiemTraChatLuong FK "-> KetQuaKiemTraQCAC"
        bigint_unsigned MaChiTietLo FK, UK "-> ChiTietLo"
        decimal(18,3) SoLuongKiemTra "Số lượng kiểm tra"
        decimal(18,3) SoLuongDat "Số lượng đạt"
        decimal(18,3) SoLuongLoi "Số lượng lỗi"
        text Loi "Mô tả lỗi"
        datetime(6) NgayTao "Thời điểm tạo bản ghi"
        datetime(6) NgayCapNhat "Thời điểm cập nhật gần nhất"
    }
    DotKiemKe ||--o{ PhieuKiemKe : "MaDotKiemKe"
    PhieuKiemKe ||--o{ ChiTietPhieuKiemKe : "MaKhoKiemKe"
    PhieuKiemKe ||--o{ PhanCongKiemKe : "MaKhoKiemKe"
    PhieuKiemKe ||--o{ PhanCongKetLuanKiemKe : "MaPhieuKiemKe"
    ChiTietPhieuKiemKe |o--o{ BanDeXuatXuLyNgoaiLe : "MaChiTietKiemKe"
    ChiTietKetQuaKiemTraQCAC |o--o{ BanDeXuatXuLyNgoaiLe : "MaChiTietKiemTraChatLuong"
    BanDeXuatXuLyNgoaiLe ||--o{ KetQuaXuLyNgoaiLe : "MaDeXuatXuLy"
    BanDeXuatXuLyNgoaiLe ||--o{ PhanBoXuLy : "MaDeXuatXuLy"
    BanDeXuatXuLyNgoaiLe ||--o{ TaiKiemChatLuong : "MaDeXuatXuLy"
```

## 11. Danh sách bảng

| STT | Bảng | Mô tả | Số cột |
|---:|---|---|---:|
| 1 | `BanBaoCaoSanXuat` | Báo cáo sản xuất / báo cáo thành phẩm do chủ xưởng lập theo kế hoạch sản xuất | 18 |
| 2 | `BanDeXuatXuLyNgoaiLe` | Đề xuất xử lý ngoại lệ (hàng lỗi QC, chênh lệch kiểm kê) chờ Ban giám đốc phê duyệt | 19 |
| 3 | `BienDongKho` | Sổ biến động tồn kho: mỗi lần tăng/giảm số lượng của một lô tại một vị trí | 13 |
| 4 | `BoDemMaNghiepVu` | Bộ đếm số thứ tự dùng để sinh mã chứng từ dễ đọc | 2 |
| 5 | `BoPhan` | Danh sách bộ phận trong doanh nghiệp | 4 |
| 6 | `ChiTietBaoCaoSanXuat` | Các dòng mặt hàng (nhu cầu/sử dụng/thành phẩm) trong báo cáo sản xuất | 10 |
| 7 | `ChiTietDonHang` | Các dòng mặt hàng trong đơn đặt hàng của khách | 8 |
| 8 | `ChiTietDonMuaHang` | Các dòng nguyên vật liệu trong đơn mua hàng | 10 |
| 9 | `ChiTietKeHoachMuaBan` | Các dòng mặt hàng trong kế hoạch mua / bán | 8 |
| 10 | `ChiTietKeHoachSanXuat` | Các dòng thành phẩm và nguyên vật liệu cần cho kế hoạch sản xuất | 12 |
| 11 | `ChiTietKetQuaKiemTraQCAC` | Kết quả kiểm tra QC/AC theo từng lô: số kiểm, số đạt, số lỗi | 9 |
| 12 | `ChiTietLo` | Lô hàng cụ thể của một mặt hàng (ngày sản xuất, hạn dùng, trạng thái QC) | 14 |
| 13 | `ChiTietLoBaoCaoSanXuat` | Liên kết báo cáo thành phẩm với các lô thành phẩm được tạo ra | 7 |
| 14 | `ChiTietLoTraVe` | Các dòng lô hàng khách trả về hoặc trả nhà cung cấp | 10 |
| 15 | `ChiTietPhieuKho` | Các dòng của phiếu nhập/xuất kho: lô, vị trí, số lượng thực ghi | 12 |
| 16 | `ChiTietPhieuKiemKe` | Các dòng kiểm đếm: số lượng hệ thống và số lượng thực tế theo lô, vị trí | 14 |
| 17 | `ChiTietPhieuYeuCauNhapXuat` | Các dòng mặt hàng trong yêu cầu nhập/xuất kho | 7 |
| 18 | `ChungTuBuQC` | Chứng từ điều chỉnh (bù) kết quả QC, lưu dữ liệu trước và sau khi sửa | 8 |
| 19 | `CongViec` | Công việc được giao (nhập kho, xuất kho, kiểm kê, kiểm tra lô...) | 17 |
| 20 | `DonHang` | Đơn đặt hàng của khách hàng | 21 |
| 21 | `DonMuaHang` | Đơn mua nguyên vật liệu gửi nhà cung cấp | 14 |
| 22 | `DonViTinh` | Danh mục đơn vị tính (cái, kg, hộp...) | 5 |
| 23 | `DotKiemKe` | Đợt kiểm kê / đợt kiểm tra lô do Ban giám đốc lập, kèm biên bản kết luận | 33 |
| 24 | `KeHoachMuaBan` | Kế hoạch mua nguyên vật liệu hoặc kế hoạch bán (giao hàng cho khách) | 22 |
| 25 | `KeHoachSanXuat` | Kế hoạch sản xuất giao cho xưởng | 13 |
| 26 | `KetQuaKiemTraQCAC` | Phiếu kết quả kiểm tra chất lượng QC/AC | 10 |
| 27 | `KetQuaXuLyNgoaiLe` | Lịch sử quyết định phê duyệt / từ chối đề xuất xử lý ngoại lệ | 7 |
| 28 | `KhachHang` | Thông tin khách hàng gắn với tài khoản người dùng | 9 |
| 29 | `Kho` | Danh mục kho (kho nguyên vật liệu, kho thành phẩm, kho cách ly...) | 9 |
| 30 | `LanThuDangNhap` | Đếm số lần đăng nhập sai trong một khoảng thời gian để khóa tạm | 3 |
| 31 | `LichSuCSDL` | Lịch sử các tệp cập nhật cấu trúc CSDL đã áp dụng | 3 |
| 32 | `LichSuDoiMa` | Lịch sử đổi mã chứng từ sang dạng dễ đọc | 5 |
| 33 | `LoHang` | Nhóm lô hàng (lô nhập, lô trả về) và trạng thái xử lý trả hàng | 12 |
| 34 | `LoLichKiemTra` | Các lô thuộc một đợt kiểm tra và số đếm thực tế | 8 |
| 35 | `LoaiHang` | Danh mục kho (nhóm nguyên vật liệu / thành phẩm) | 10 |
| 36 | `MatHang` | Mặt hàng: nguyên vật liệu, thành phẩm, hàng mẫu | 15 |
| 37 | `NguoiDung` | Tài khoản đăng nhập hệ thống | 13 |
| 38 | `NguoiDungVaiTro` | Gán vai trò (quyền) cho tài khoản | 5 |
| 39 | `NguoiDungXuong` | Gán chủ xưởng / người dùng với xưởng phụ trách | 5 |
| 40 | `NguyenVatLieu` | Thông tin riêng của mặt hàng loại nguyên vật liệu | 3 |
| 41 | `NhaCungCap` | Danh mục nhà cung cấp | 10 |
| 42 | `NhanVien` | Thông tin nhân viên nội bộ gắn với tài khoản | 4 |
| 43 | `NhatKyHeThong` | Nhật ký thao tác trên hệ thống (ai, làm gì, dữ liệu trước/sau) | 10 |
| 44 | `PhanBoXuLy` | Phân bổ số lượng xử lý ngoại lệ theo từng vị trí kho | 6 |
| 45 | `PhanCongCongViec` | Người được phân công thực hiện công việc | 5 |
| 46 | `PhanCongKetLuanKiemKe` | Người được chọn lập biên bản kết luận kiểm kê | 3 |
| 47 | `PhanCongKho` | Phân công nhân viên kho lấy/cất hàng theo lô và vị trí cho yêu cầu nhập/xuất | 12 |
| 48 | `PhanCongKiemKe` | Nhân viên được phân công kiểm đếm một kho trong đợt kiểm kê | 5 |
| 49 | `PhanCongLichKiemTra` | Nhân viên được phân công cho một đợt kiểm tra lô | 5 |
| 50 | `PhienDangNhap` | Phiên đăng nhập đang hoạt động | 3 |
| 51 | `PhieuKho` | Phiếu nhập kho / xuất kho đã ghi sổ | 14 |
| 52 | `PhieuKiemKe` | Phiếu kiểm kê của một kho trong đợt kiểm kê | 13 |
| 53 | `PhieuYeuCauNhapXuat` | Yêu cầu nhập/xuất kho do chủ xưởng lập | 20 |
| 54 | `TaiKiemChatLuong` | Kết quả tái kiểm chất lượng cho đề xuất xử lý ngoại lệ | 8 |
| 55 | `ThanhPham` | Thông tin riêng của mặt hàng loại thành phẩm | 2 |
| 56 | `ThongBao` | Thông báo gửi đến người dùng | 10 |
| 57 | `ThucKiemKeHoachMua` | Số đếm và kết quả QC thực tế khi nhận hàng theo kế hoạch mua | 15 |
| 58 | `TonKho` | Tồn kho hiện tại theo lô, vị trí và nhóm chất lượng | 8 |
| 59 | `VaiTro` | Danh mục vai trò (khách hàng, quản lý kho, giám đốc...) | 5 |
| 60 | `ViTriKho` | Vị trí lưu trữ (kệ, ô) trong kho | 10 |
| 61 | `Xuong` | Danh mục xưởng sản xuất | 7 |
| 62 | `YeuCauChongLap` | Lưu yêu cầu đã xử lý để chống gửi trùng (Idempotency-Key) | 10 |
