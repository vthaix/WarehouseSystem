# Mô hình quan hệ CSDL – Sweet Bakery (WarehouseSystem)

CSDL gồm 62 bảng. Mỗi khung là một bảng: tên bảng ở trên, bên dưới là các thuộc tính; `PK` là khóa chính, `FK` là khóa ngoại. Mũi tên đi từ bảng chứa khóa ngoại tới bảng được tham chiếu, nhãn trên mũi tên là tên cột khóa ngoại.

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

Toàn bộ 62 bảng và các quan hệ; để gọn, sơ đồ này chỉ ghi các cột PK/FK. Đầy đủ thuộc tính xem ở các nhóm bên dưới.

```mermaid
%%{init: {'theme': 'neutral', 'class': {'hideEmptyMembersBox': true}}}%%
classDiagram
    direction TB
    class BanBaoCaoSanXuat {
        MaBanGhi PK
        MaKeHoachSanXuat FK
        MaNguoiTao FK
    }
    class BanDeXuatXuLyNgoaiLe {
        MaBanGhi PK
        MaChiTietKiemTraChatLuong FK
        MaChiTietKiemKe FK
        MaXuong FK
        MaNguoiTao FK
        MaNguoiDuyet FK
    }
    class BienDongKho {
        MaBanGhi PK
        MaChiTietLo FK
        MaViTriKho FK
        MaChiTietPhieuKho FK
        MaDeXuatXuLy FK
        MaChiTietKiemKe FK
        MaNguoiTao FK
    }
    class BoDemMaNghiepVu {
        Nhom PK
    }
    class BoPhan {
        MaBanGhi PK
    }
    class ChiTietBaoCaoSanXuat {
        MaBanGhi PK
        MaBaoCaoSanXuat FK
        MaMatHang FK
    }
    class ChiTietDonHang {
        MaBanGhi PK
        MaDonHang FK
        MaMatHang FK
    }
    class ChiTietDonMuaHang {
        MaBanGhi PK
        MaDonMuaHang FK
        MaChiTietKeHoachKinhDoanh FK
        MaMatHang FK
        MaNhaCungCap FK
    }
    class ChiTietKeHoachMuaBan {
        MaBanGhi PK
        MaKeHoachKinhDoanh FK
        MaMatHang FK
    }
    class ChiTietKeHoachSanXuat {
        MaBanGhi PK
        MaKeHoachSanXuat FK
        MaMatHang FK
    }
    class ChiTietKetQuaKiemTraQCAC {
        MaBanGhi PK
        MaPhieuKiemTraChatLuong FK
        MaChiTietLo FK
    }
    class ChiTietLo {
        MaBanGhi PK
        MaMatHang FK
        MaChiTietDonMuaHang FK
        MaKeHoachSanXuat FK
        MaLoHang FK
        MaYeuCauNhapThanhPham FK
    }
    class ChiTietLoBaoCaoSanXuat {
        MaBanGhi PK
        MaBaoCaoThanhPham FK
        MaChiTietLo FK
        MaChiTietBaoCao FK
    }
    class ChiTietLoTraVe {
        MaBanGhi PK
        MaLoHang FK
        MaChiTietLoGoc FK
        MaDeXuatXuLy FK
        MaChiTietKiemTraChatLuong FK
        MaChiTietPhieuXuat FK
        MaChiTietLoNhan FK
        MaViTriNhan FK
    }
    class ChiTietPhieuKho {
        MaBanGhi PK
        MaPhieuKho FK
        MaChiTietYeuCauKho FK
        MaChiTietLo FK
        MaViTriKho FK
        MaPhanCongKho FK
        MaChiTietTraVe FK
    }
    class ChiTietPhieuKiemKe {
        MaBanGhi PK
        MaKhoKiemKe FK
        MaChiTietLo FK
        MaViTriKho FK
        MaNguoiDem FK
    }
    class ChiTietPhieuYeuCauNhapXuat {
        MaBanGhi PK
        MaYeuCauKho FK
        MaMatHang FK
    }
    class ChungTuBuQC {
        MaBanGhi PK
        MaKetQuaKiemTra FK
        MaNguoiTao FK
    }
    class CongViec {
        MaBanGhi PK
        MaDotKiemKe FK
        MaDonMuaHang FK
        MaNguoiTao FK
        MaYeuCauKho FK
        MaNguoiPhuTrach FK
    }
    class DonHang {
        MaBanGhi PK
        MaKhachHang FK
        MaNguoiTiepNhan FK
        MaNguoiDuyet FK
    }
    class DonMuaHang {
        MaBanGhi PK
        MaKeHoachKinhDoanh FK
        MaNhaCungCap FK
        MaNguoiTao FK
        MaBaoCaoSanXuat FK
    }
    class DonViTinh {
        MaBanGhi PK
    }
    class DotKiemKe {
        MaBanGhi PK
        MaNguoiTao FK
        MaKeHoachMuaQC FK
        MaKeHoachSanXuatQC FK
    }
    class KeHoachMuaBan {
        MaBanGhi PK
        MaNhaCungCap FK
        MaKhachHang FK
        MaDonHang FK
        MaNguoiTao FK
        MaNguoiDuyet FK
        MaYeuCauNguon FK
        MaKeHoachSanXuat FK
        MaBaoCaoSanXuat FK
        MaBaoCaoThanhPham FK
        MaBienBanBu FK
    }
    class KeHoachSanXuat {
        MaBanGhi PK
        MaDonHang FK
        MaXuong FK
        MaNguoiTao FK
        MaBienBanBu FK
    }
    class KetQuaKiemTraQCAC {
        MaBanGhi PK
        MaNguoiKiemTra FK
        MaLichKiemTra FK
    }
    class KetQuaXuLyNgoaiLe {
        MaBanGhi PK
        MaDeXuatXuLy FK
        MaNguoiDuyet FK
    }
    class KhachHang {
        MaBanGhi PK
        MaNguoiDung FK
    }
    class Kho {
        MaBanGhi PK
        MaXuong FK
    }
    class LanThuDangNhap {
        KhoaLanThu PK
    }
    class LichSuCSDL {
        Ten PK
    }
    class LichSuDoiMa {
        BangDuLieu PK
        MaBanGhiNguon PK
        MaCu PK
    }
    class LoHang {
        MaBanGhi PK
        MaNguoiNhanTra FK
        MaKhoNhanTra FK
        MaNguoiLapTra FK
        MaKeHoachNhapThanhPham FK
    }
    class LoLichKiemTra {
        MaBanGhi PK
        MaLichKiemTra FK
        MaChiTietLo FK
    }
    class LoaiHang {
        MaBanGhi PK
    }
    class MatHang {
        MaBanGhi PK
        MaLoaiHang FK
        MaDonViTinh FK
    }
    class NguoiDung {
        MaBanGhi PK
    }
    class NguoiDungVaiTro {
        MaBanGhi PK
        MaNguoiDung FK
        MaVaiTro FK
    }
    class NguoiDungXuong {
        MaBanGhi PK
        MaXuong FK
        MaNguoiDung FK
    }
    class NguyenVatLieu {
        MaMatHang PK/FK
    }
    class NhaCungCap {
        MaBanGhi PK
    }
    class NhanVien {
        MaNguoiDung PK/FK
        MaBoPhan FK
    }
    class NhatKyHeThong {
        MaBanGhi PK
        MaNguoiThucHien FK
    }
    class PhanBoXuLy {
        MaBanGhi PK
        MaDeXuatXuLy FK
        MaViTriKho FK
    }
    class PhanCongCongViec {
        MaBanGhi PK
        MaCongViec FK
        MaNguoiDung FK
    }
    class PhanCongKetLuanKiemKe {
        MaBanGhi PK
        MaPhieuKiemKe FK
        MaNguoiDung FK
    }
    class PhanCongKho {
        MaBanGhi PK
        MaYeuCauKho FK
        MaCongViec FK
        MaChiTietYeuCauKho FK
        MaNguoiDung FK
        MaChiTietLo FK
        MaViTriKho FK
    }
    class PhanCongKiemKe {
        MaBanGhi PK
        MaKhoKiemKe FK
        MaNguoiDung FK
    }
    class PhanCongLichKiemTra {
        MaBanGhi PK
        MaLichKiemTra FK
        MaNguoiDung FK
    }
    class PhienDangNhap {
        MaPhien PK
    }
    class PhieuKho {
        MaBanGhi PK
        MaYeuCauKho FK
        MaKho FK
        MaNguoiGhiSo FK
        MaCongViec FK
        MaLoTraVe FK
    }
    class PhieuKiemKe {
        MaBanGhi PK
        MaDotKiemKe FK
        MaKho FK
    }
    class PhieuYeuCauNhapXuat {
        MaBanGhi PK
        MaDonMuaHang FK
        MaKeHoachKinhDoanh FK
        MaKeHoachSanXuat FK
        MaXuong FK
        MaKho FK
        MaNguoiTao FK
        MaBaoCaoSanXuat FK
        MaNguoiPhuTrach FK
    }
    class TaiKiemChatLuong {
        MaBanGhi PK
        MaDeXuatXuLy FK
        MaNguoiKiemTra FK
    }
    class ThanhPham {
        MaMatHang PK/FK
    }
    class ThongBao {
        MaBanGhi PK
        MaNguoiDung FK
    }
    class ThucKiemKeHoachMua {
        MaDot PK/FK
        MaDongDonMua PK/FK
        MaLo FK
    }
    class TonKho {
        MaBanGhi PK
        MaChiTietLo FK
        MaViTriKho FK
    }
    class VaiTro {
        MaBanGhi PK
    }
    class ViTriKho {
        MaBanGhi PK
        MaKho FK
        MaLoaiHangPhuTrach FK
    }
    class Xuong {
        MaBanGhi PK
    }
    class YeuCauChongLap {
        MaBanGhi PK
        MaNguoiDung FK
    }
    KeHoachSanXuat "1" <-- "n" BanBaoCaoSanXuat : MaKeHoachSanXuat
    NguoiDung "1" <-- "n" BanBaoCaoSanXuat : MaNguoiTao
    Xuong "1" <-- "n" BanDeXuatXuLyNgoaiLe : MaXuong
    ChiTietPhieuKiemKe "1" <-- "n" BanDeXuatXuLyNgoaiLe : MaChiTietKiemKe
    ChiTietKetQuaKiemTraQCAC "1" <-- "n" BanDeXuatXuLyNgoaiLe : MaChiTietKiemTraChatLuong
    NguoiDung "1" <-- "n" BanDeXuatXuLyNgoaiLe : MaNguoiDuyet
    NguoiDung "1" <-- "n" BanDeXuatXuLyNgoaiLe : MaNguoiTao
    ChiTietPhieuKiemKe "1" <-- "n" BienDongKho : MaChiTietKiemKe
    ChiTietPhieuKho "1" <-- "n" BienDongKho : MaChiTietPhieuKho
    BanDeXuatXuLyNgoaiLe "1" <-- "n" BienDongKho : MaDeXuatXuLy
    ChiTietLo "1" <-- "n" BienDongKho : MaChiTietLo
    NguoiDung "1" <-- "n" BienDongKho : MaNguoiTao
    ViTriKho "1" <-- "n" BienDongKho : MaViTriKho
    BanBaoCaoSanXuat "1" <-- "n" ChiTietBaoCaoSanXuat : MaBaoCaoSanXuat
    MatHang "1" <-- "n" ChiTietBaoCaoSanXuat : MaMatHang
    DonHang "1" <-- "n" ChiTietDonHang : MaDonHang
    MatHang "1" <-- "n" ChiTietDonHang : MaMatHang
    NhaCungCap "1" <-- "n" ChiTietDonMuaHang : MaNhaCungCap
    ChiTietKeHoachMuaBan "1" <-- "n" ChiTietDonMuaHang : MaChiTietKeHoachKinhDoanh
    DonMuaHang "1" <-- "n" ChiTietDonMuaHang : MaDonMuaHang
    MatHang "1" <-- "n" ChiTietDonMuaHang : MaMatHang
    KeHoachMuaBan "1" <-- "n" ChiTietKeHoachMuaBan : MaKeHoachKinhDoanh
    MatHang "1" <-- "n" ChiTietKeHoachMuaBan : MaMatHang
    KeHoachSanXuat "1" <-- "n" ChiTietKeHoachSanXuat : MaKeHoachSanXuat
    MatHang "1" <-- "n" ChiTietKeHoachSanXuat : MaMatHang
    ChiTietLo "1" <-- "n" ChiTietKetQuaKiemTraQCAC : MaChiTietLo
    KetQuaKiemTraQCAC "1" <-- "n" ChiTietKetQuaKiemTraQCAC : MaPhieuKiemTraChatLuong
    LoHang "1" <-- "n" ChiTietLo : MaLoHang
    PhieuYeuCauNhapXuat "1" <-- "n" ChiTietLo : MaYeuCauNhapThanhPham
    ChiTietDonMuaHang "1" <-- "n" ChiTietLo : MaChiTietDonMuaHang
    KeHoachSanXuat "1" <-- "n" ChiTietLo : MaKeHoachSanXuat
    MatHang "1" <-- "n" ChiTietLo : MaMatHang
    ChiTietBaoCaoSanXuat "1" <-- "n" ChiTietLoBaoCaoSanXuat : MaChiTietBaoCao
    BanBaoCaoSanXuat "1" <-- "n" ChiTietLoBaoCaoSanXuat : MaBaoCaoThanhPham
    ChiTietLo "1" <-- "n" ChiTietLoBaoCaoSanXuat : MaChiTietLo
    BanDeXuatXuLyNgoaiLe "1" <-- "n" ChiTietLoTraVe : MaDeXuatXuLy
    ChiTietLo "1" <-- "n" ChiTietLoTraVe : MaChiTietLoGoc
    LoHang "1" <-- "n" ChiTietLoTraVe : MaLoHang
    ChiTietLo "1" <-- "n" ChiTietLoTraVe : MaChiTietLoNhan
    ChiTietPhieuKho "1" <-- "n" ChiTietLoTraVe : MaChiTietPhieuXuat
    ViTriKho "1" <-- "n" ChiTietLoTraVe : MaViTriNhan
    ChiTietKetQuaKiemTraQCAC "1" <-- "n" ChiTietLoTraVe : MaChiTietKiemTraChatLuong
    ChiTietLoTraVe "1" <-- "n" ChiTietPhieuKho : MaChiTietTraVe
    ChiTietPhieuYeuCauNhapXuat "1" <-- "n" ChiTietPhieuKho : MaChiTietYeuCauKho
    ChiTietLo "1" <-- "n" ChiTietPhieuKho : MaChiTietLo
    PhieuKho "1" <-- "n" ChiTietPhieuKho : MaPhieuKho
    ViTriKho "1" <-- "n" ChiTietPhieuKho : MaViTriKho
    PhanCongKho "1" <-- "n" ChiTietPhieuKho : MaPhanCongKho
    PhieuKiemKe "1" <-- "n" ChiTietPhieuKiemKe : MaKhoKiemKe
    ChiTietLo "1" <-- "n" ChiTietPhieuKiemKe : MaChiTietLo
    NguoiDung "1" <-- "n" ChiTietPhieuKiemKe : MaNguoiDem
    ViTriKho "1" <-- "n" ChiTietPhieuKiemKe : MaViTriKho
    MatHang "1" <-- "n" ChiTietPhieuYeuCauNhapXuat : MaMatHang
    PhieuYeuCauNhapXuat "1" <-- "n" ChiTietPhieuYeuCauNhapXuat : MaYeuCauKho
    KetQuaKiemTraQCAC "1" <-- "n" ChungTuBuQC : MaKetQuaKiemTra
    NguoiDung "1" <-- "n" ChungTuBuQC : MaNguoiTao
    DonMuaHang "1" <-- "n" CongViec : MaDonMuaHang
    DotKiemKe "1" <-- "n" CongViec : MaDotKiemKe
    NguoiDung "1" <-- "n" CongViec : MaNguoiTao
    NguoiDung "1" <-- "n" CongViec : MaNguoiPhuTrach
    PhieuYeuCauNhapXuat "1" <-- "n" CongViec : MaYeuCauKho
    KhachHang "1" <-- "n" DonHang : MaKhachHang
    NguoiDung "1" <-- "n" DonHang : MaNguoiDuyet
    NguoiDung "1" <-- "n" DonHang : MaNguoiTiepNhan
    BanBaoCaoSanXuat "1" <-- "n" DonMuaHang : MaBaoCaoSanXuat
    KeHoachMuaBan "1" <-- "n" DonMuaHang : MaKeHoachKinhDoanh
    NguoiDung "1" <-- "n" DonMuaHang : MaNguoiTao
    NhaCungCap "1" <-- "n" DonMuaHang : MaNhaCungCap
    KeHoachMuaBan "1" <-- "n" DotKiemKe : MaKeHoachMuaQC
    KeHoachSanXuat "1" <-- "n" DotKiemKe : MaKeHoachSanXuatQC
    NguoiDung "1" <-- "n" DotKiemKe : MaNguoiTao
    BanBaoCaoSanXuat "1" <-- "n" KeHoachMuaBan : MaBaoCaoSanXuat
    BanBaoCaoSanXuat "1" <-- "n" KeHoachMuaBan : MaBaoCaoThanhPham
    DotKiemKe "1" <-- "n" KeHoachMuaBan : MaBienBanBu
    DonHang "1" <-- "n" KeHoachMuaBan : MaDonHang
    KhachHang "1" <-- "n" KeHoachMuaBan : MaKhachHang
    NguoiDung "1" <-- "n" KeHoachMuaBan : MaNguoiDuyet
    NguoiDung "1" <-- "n" KeHoachMuaBan : MaNguoiTao
    NhaCungCap "1" <-- "n" KeHoachMuaBan : MaNhaCungCap
    PhieuYeuCauNhapXuat "1" <-- "n" KeHoachMuaBan : MaYeuCauNguon
    KeHoachSanXuat "1" <-- "n" KeHoachMuaBan : MaKeHoachSanXuat
    DotKiemKe "1" <-- "n" KeHoachSanXuat : MaBienBanBu
    DonHang "1" <-- "n" KeHoachSanXuat : MaDonHang
    NguoiDung "1" <-- "n" KeHoachSanXuat : MaNguoiTao
    Xuong "1" <-- "n" KeHoachSanXuat : MaXuong
    DotKiemKe "1" <-- "n" KetQuaKiemTraQCAC : MaLichKiemTra
    NguoiDung "1" <-- "n" KetQuaKiemTraQCAC : MaNguoiKiemTra
    BanDeXuatXuLyNgoaiLe "1" <-- "n" KetQuaXuLyNgoaiLe : MaDeXuatXuLy
    NguoiDung "1" <-- "n" KetQuaXuLyNgoaiLe : MaNguoiDuyet
    NguoiDung "1" <-- "n" KhachHang : MaNguoiDung
    Xuong "1" <-- "n" Kho : MaXuong
    KeHoachSanXuat "1" <-- "n" LoHang : MaKeHoachNhapThanhPham
    Kho "1" <-- "n" LoHang : MaKhoNhanTra
    NguoiDung "1" <-- "n" LoHang : MaNguoiLapTra
    NguoiDung "1" <-- "n" LoHang : MaNguoiNhanTra
    DotKiemKe "1" <-- "n" LoLichKiemTra : MaLichKiemTra
    ChiTietLo "1" <-- "n" LoLichKiemTra : MaChiTietLo
    DonViTinh "1" <-- "n" MatHang : MaDonViTinh
    LoaiHang "1" <-- "n" MatHang : MaLoaiHang
    NguoiDung "1" <-- "n" NguoiDungVaiTro : MaNguoiDung
    VaiTro "1" <-- "n" NguoiDungVaiTro : MaVaiTro
    NguoiDung "1" <-- "n" NguoiDungXuong : MaNguoiDung
    Xuong "1" <-- "n" NguoiDungXuong : MaXuong
    MatHang "1" <-- "n" NguyenVatLieu : MaMatHang
    BoPhan "1" <-- "n" NhanVien : MaBoPhan
    NguoiDung "1" <-- "n" NhanVien : MaNguoiDung
    NguoiDung "1" <-- "n" NhatKyHeThong : MaNguoiThucHien
    BanDeXuatXuLyNgoaiLe "1" <-- "n" PhanBoXuLy : MaDeXuatXuLy
    ViTriKho "1" <-- "n" PhanBoXuLy : MaViTriKho
    CongViec "1" <-- "n" PhanCongCongViec : MaCongViec
    NguoiDung "1" <-- "n" PhanCongCongViec : MaNguoiDung
    NguoiDung "1" <-- "n" PhanCongKetLuanKiemKe : MaNguoiDung
    PhieuKiemKe "1" <-- "n" PhanCongKetLuanKiemKe : MaPhieuKiemKe
    CongViec "1" <-- "n" PhanCongKho : MaCongViec
    ChiTietPhieuYeuCauNhapXuat "1" <-- "n" PhanCongKho : MaChiTietYeuCauKho
    ChiTietLo "1" <-- "n" PhanCongKho : MaChiTietLo
    NguoiDung "1" <-- "n" PhanCongKho : MaNguoiDung
    ViTriKho "1" <-- "n" PhanCongKho : MaViTriKho
    PhieuYeuCauNhapXuat "1" <-- "n" PhanCongKho : MaYeuCauKho
    PhieuKiemKe "1" <-- "n" PhanCongKiemKe : MaKhoKiemKe
    NguoiDung "1" <-- "n" PhanCongKiemKe : MaNguoiDung
    DotKiemKe "1" <-- "n" PhanCongLichKiemTra : MaLichKiemTra
    NguoiDung "1" <-- "n" PhanCongLichKiemTra : MaNguoiDung
    LoHang "1" <-- "n" PhieuKho : MaLoTraVe
    CongViec "1" <-- "n" PhieuKho : MaCongViec
    Kho "1" <-- "n" PhieuKho : MaKho
    NguoiDung "1" <-- "n" PhieuKho : MaNguoiGhiSo
    PhieuYeuCauNhapXuat "1" <-- "n" PhieuKho : MaYeuCauKho
    DotKiemKe "1" <-- "n" PhieuKiemKe : MaDotKiemKe
    Kho "1" <-- "n" PhieuKiemKe : MaKho
    BanBaoCaoSanXuat "1" <-- "n" PhieuYeuCauNhapXuat : MaBaoCaoSanXuat
    DonMuaHang "1" <-- "n" PhieuYeuCauNhapXuat : MaDonMuaHang
    KeHoachMuaBan "1" <-- "n" PhieuYeuCauNhapXuat : MaKeHoachKinhDoanh
    KeHoachSanXuat "1" <-- "n" PhieuYeuCauNhapXuat : MaKeHoachSanXuat
    Kho "1" <-- "n" PhieuYeuCauNhapXuat : MaKho
    NguoiDung "1" <-- "n" PhieuYeuCauNhapXuat : MaNguoiTao
    Xuong "1" <-- "n" PhieuYeuCauNhapXuat : MaXuong
    NguoiDung "1" <-- "n" PhieuYeuCauNhapXuat : MaNguoiPhuTrach
    BanDeXuatXuLyNgoaiLe "1" <-- "n" TaiKiemChatLuong : MaDeXuatXuLy
    NguoiDung "1" <-- "n" TaiKiemChatLuong : MaNguoiKiemTra
    MatHang "1" <-- "n" ThanhPham : MaMatHang
    NguoiDung "1" <-- "n" ThongBao : MaNguoiDung
    DotKiemKe "1" <-- "n" ThucKiemKeHoachMua : MaDot
    ChiTietDonMuaHang "1" <-- "n" ThucKiemKeHoachMua : MaDongDonMua
    ChiTietLo "1" <-- "n" ThucKiemKeHoachMua : MaLo
    ChiTietLo "1" <-- "n" TonKho : MaChiTietLo
    ViTriKho "1" <-- "n" TonKho : MaViTriKho
    LoaiHang "1" <-- "n" ViTriKho : MaLoaiHangPhuTrach
    Kho "1" <-- "n" ViTriKho : MaKho
    NguoiDung "1" <-- "n" YeuCauChongLap : MaNguoiDung
```

## 2. Người dùng, phân quyền và hệ thống

```mermaid
%%{init: {'theme': 'neutral', 'class': {'hideEmptyMembersBox': true}}}%%
classDiagram
    direction TB
    class NguoiDung {
        MaBanGhi PK
        TenDangNhap
        MatKhauBam
        HoTen
        ThuDienTu
        TrangThai
        SoLanDangNhapSai
        KhoaDen
        PhienBanPhien
        PhienBan
        NgayTao
        NgayCapNhat
        DaXoa
    }
    class VaiTro {
        MaBanGhi PK
        Ma
        Ten
        NgayTao
        NgayCapNhat
    }
    class NguoiDungVaiTro {
        MaBanGhi PK
        MaNguoiDung FK
        MaVaiTro FK
        NgayTao
        NgayCapNhat
    }
    class NhanVien {
        MaNguoiDung PK/FK
        MaNhanVien
        MaBoPhan FK
        ChucVu
    }
    class BoPhan {
        MaBanGhi PK
        Ma
        Ten
        MoTa
    }
    class KhachHang {
        MaBanGhi PK
        MaNguoiDung FK
        Ma
        Ten
        TenNguoiNhan
        SoDienTho
        DiaChi
        NgayTao
        NgayCapNhat
    }
    class NguoiDungXuong {
        MaBanGhi PK
        MaXuong FK
        MaNguoiDung FK
        NgayTao
        NgayCapNhat
    }
    class Xuong {
        MaBanGhi PK
        Ma
        Ten
        DiaChi
        ConHoatDong
        NgayTao
        NgayCapNhat
    }
    class ThongBao {
        MaBanGhi PK
        MaNguoiDung FK
        TieuDeThongBao
        NoiDung
        LoaiTaiNguyen
        MaTaiNguyen
        NgayDoc
        KhoaThongBao
        NgayTao
        NgayCapNhat
    }
    class NhatKyHeThong {
        MaBanGhi PK
        MaNguoiThucHien FK
        LoaiTaiNguyen
        MaTaiNguyen
        HanhDong
        DuLieuTruoc
        DuLieuSau
        MaYeuCau
        NgayTao
        NgayCapNhat
    }
    class YeuCauChongLap {
        MaBanGhi PK
        MaNguoiDung FK
        ThaoTac
        KhoaChongLap
        MaBamYeuCau
        MaPhanHoi
        NoiDungPhanHoi
        HetHanLuc
        NgayTao
        NgayCapNhat
    }
    class PhienDangNhap {
        MaPhien PK
        HetHanLuc
        DuLieu
    }
    class LanThuDangNhap {
        KhoaLanThu PK
        BatDauCuaSo
        SoLan
    }
    NguoiDung "1" <-- "n" NguoiDungVaiTro : MaNguoiDung
    VaiTro "1" <-- "n" NguoiDungVaiTro : MaVaiTro
    BoPhan "1" <-- "n" NhanVien : MaBoPhan
    NguoiDung "1" <-- "n" NhanVien : MaNguoiDung
    NguoiDung "1" <-- "n" KhachHang : MaNguoiDung
    NguoiDung "1" <-- "n" NguoiDungXuong : MaNguoiDung
    Xuong "1" <-- "n" NguoiDungXuong : MaXuong
    NguoiDung "1" <-- "n" ThongBao : MaNguoiDung
    NguoiDung "1" <-- "n" NhatKyHeThong : MaNguoiThucHien
    NguoiDung "1" <-- "n" YeuCauChongLap : MaNguoiDung
```

## 3. Danh mục hàng hóa, kho và lô hàng

```mermaid
%%{init: {'theme': 'neutral', 'class': {'hideEmptyMembersBox': true}}}%%
classDiagram
    direction TB
    class LoaiHang {
        MaBanGhi PK
        Ma
        Ten
        MoTa
        ConHoatDong
        NgayTao
        NgayCapNhat
        DuongDanAnh
        LoaiDanhMuc
        PhienBan
    }
    class MatHang {
        MaBanGhi PK
        MaLoaiHang FK
        MaDonViTinh FK
        Ma
        Ten
        Loai
        MoTa
        DonGiaThamKhao
        LaHangMau
        DuongDanAnh
        DaCongBo
        ConHoatDong
        PhienBan
        NgayTao
        NgayCapNhat
    }
    class DonViTinh {
        MaBanGhi PK
        Ma
        Ten
        NgayTao
        NgayCapNhat
    }
    class NguyenVatLieu {
        MaMatHang PK/FK
        TieuChuanNhap
        BangGiaNCC
    }
    class ThanhPham {
        MaMatHang PK/FK
        HanSuDungMacDinhNgay
    }
    class NhaCungCap {
        MaBanGhi PK
        Ma
        Ten
        SoDienTho
        ThuDienTu
        DiaChi
        MaSoThue
        ConHoatDong
        NgayTao
        NgayCapNhat
    }
    class Xuong {
        MaBanGhi PK
        Ma
        Ten
        DiaChi
        ConHoatDong
        NgayTao
        NgayCapNhat
    }
    class Kho {
        MaBanGhi PK
        Ma
        Ten
        DiaChi
        ConHoatDong
        NgayTao
        NgayCapNhat
        MaXuong FK
        LoaiKho
    }
    class ViTriKho {
        MaBanGhi PK
        MaKho FK
        Ma
        Ten
        ConHoatDong
        NgayTao
        NgayCapNhat
        TenKhu
        MaLoaiHangPhuTrach FK
        DoSau
    }
    class ChiTietLo {
        MaBanGhi PK
        Ma
        MaMatHang FK
        MaChiTietDonMuaHang FK
        MaKeHoachSanXuat FK
        NgaySanXuat
        HanSuDung
        SoLuongNhan
        TrangThaiKiemTra
        PhienBan
        NgayTao
        NgayCapNhat
        MaLoHang FK
        MaYeuCauNhapThanhPham FK
    }
    class LoHang {
        MaBanGhi PK
        Ma
        LoaiLo
        NgayTao
        GhiChu
        HuongTra
        TrangThaiTra
        PhienBanTra
        MaNguoiNhanTra FK
        MaKhoNhanTra FK
        MaNguoiLapTra FK
        MaKeHoachNhapThanhPham FK
    }
    DonViTinh "1" <-- "n" MatHang : MaDonViTinh
    LoaiHang "1" <-- "n" MatHang : MaLoaiHang
    MatHang "1" <-- "n" NguyenVatLieu : MaMatHang
    MatHang "1" <-- "n" ThanhPham : MaMatHang
    Xuong "1" <-- "n" Kho : MaXuong
    LoaiHang "1" <-- "n" ViTriKho : MaLoaiHangPhuTrach
    Kho "1" <-- "n" ViTriKho : MaKho
    LoHang "1" <-- "n" ChiTietLo : MaLoHang
    MatHang "1" <-- "n" ChiTietLo : MaMatHang
    Kho "1" <-- "n" LoHang : MaKhoNhanTra
```

## 4. Đơn hàng của khách và kế hoạch

```mermaid
%%{init: {'theme': 'neutral', 'class': {'hideEmptyMembersBox': true}}}%%
classDiagram
    direction TB
    class KhachHang {
        MaBanGhi PK
        MaNguoiDung FK
        Ma
        Ten
        TenNguoiNhan
        SoDienTho
        DiaChi
        NgayTao
        NgayCapNhat
    }
    class DonHang {
        MaBanGhi PK
        Ma
        MaKhachHang FK
        TenNguoiNhan
        SoDienThoaiNguoiNhan
        DiaChiGiaoHang
        MaTinhThanhGiao
        MaPhuongXaGiao
        SoNhaTenDuongGiao
        NgayGiaoChamNhat
        GhiChu
        TrangThai
        MaNguoiTiepNhan FK
        NgayTiepNhan
        MaNguoiDuyet FK
        NgayDuyet
        LyDoTuChoi
        TongTienBaoGia
        PhienBan
        NgayTao
        NgayCapNhat
    }
    class ChiTietDonHang {
        MaBanGhi PK
        MaDonHang FK
        MaMatHang FK
        SoLuong
        DonGia
        GhiChu
        NgayTao
        NgayCapNhat
    }
    class KeHoachMuaBan {
        MaBanGhi PK
        Ma
        Kieu
        MaNhaCungCap FK
        MaKhachHang FK
        MaDonHang FK
        NgayDuKien
        GhiChu
        TrangThai
        MaNguoiTao FK
        MaNguoiDuyet FK
        NgayDuyet
        LyDoTuChoi
        TongTien
        PhienBan
        NgayTao
        NgayCapNhat
        MaYeuCauNguon FK
        MaKeHoachSanXuat FK
        MaBaoCaoSanXuat FK
        MaBaoCaoThanhPham FK
        MaBienBanBu FK
    }
    class ChiTietKeHoachMuaBan {
        MaBanGhi PK
        MaKeHoachKinhDoanh FK
        MaMatHang FK
        SoLuong
        DonGia
        NgayTao
        NgayCapNhat
        BangGiaUocLuong
    }
    class KeHoachSanXuat {
        MaBanGhi PK
        Ma
        MaDonHang FK
        MaXuong FK
        MaNguoiTao FK
        NgayBatDau
        NgayKetThuc
        TrangThai
        PhienBan
        NgayTao
        NgayCapNhat
        GhiChu
        MaBienBanBu FK
    }
    class ChiTietKeHoachSanXuat {
        MaBanGhi PK
        MaKeHoachSanXuat FK
        MaMatHang FK
        SoLuong
        NgayTao
        NgayCapNhat
        LoaiChiTiet
        SoLuongCan
        SoLuongConThieu
        MaNguyenLieuCu
        SoLuongGoc
        TyLeDuPhong
    }
    class MatHang {
        MaBanGhi PK
        MaLoaiHang FK
        MaDonViTinh FK
        Ma
        Ten
        Loai
        MoTa
        DonGiaThamKhao
        LaHangMau
        DuongDanAnh
        DaCongBo
        ConHoatDong
        PhienBan
        NgayTao
        NgayCapNhat
    }
    KhachHang "1" <-- "n" DonHang : MaKhachHang
    DonHang "1" <-- "n" ChiTietDonHang : MaDonHang
    MatHang "1" <-- "n" ChiTietDonHang : MaMatHang
    DonHang "1" <-- "n" KeHoachMuaBan : MaDonHang
    KhachHang "1" <-- "n" KeHoachMuaBan : MaKhachHang
    KeHoachSanXuat "1" <-- "n" KeHoachMuaBan : MaKeHoachSanXuat
    KeHoachMuaBan "1" <-- "n" ChiTietKeHoachMuaBan : MaKeHoachKinhDoanh
    MatHang "1" <-- "n" ChiTietKeHoachMuaBan : MaMatHang
    DonHang "1" <-- "n" KeHoachSanXuat : MaDonHang
    KeHoachSanXuat "1" <-- "n" ChiTietKeHoachSanXuat : MaKeHoachSanXuat
    MatHang "1" <-- "n" ChiTietKeHoachSanXuat : MaMatHang
```

## 5. Mua hàng và báo cáo sản xuất

```mermaid
%%{init: {'theme': 'neutral', 'class': {'hideEmptyMembersBox': true}}}%%
classDiagram
    direction TB
    class KeHoachMuaBan {
        MaBanGhi PK
        Ma
        Kieu
        MaNhaCungCap FK
        MaKhachHang FK
        MaDonHang FK
        NgayDuKien
        GhiChu
        TrangThai
        MaNguoiTao FK
        MaNguoiDuyet FK
        NgayDuyet
        LyDoTuChoi
        TongTien
        PhienBan
        NgayTao
        NgayCapNhat
        MaYeuCauNguon FK
        MaKeHoachSanXuat FK
        MaBaoCaoSanXuat FK
        MaBaoCaoThanhPham FK
        MaBienBanBu FK
    }
    class ChiTietKeHoachMuaBan {
        MaBanGhi PK
        MaKeHoachKinhDoanh FK
        MaMatHang FK
        SoLuong
        DonGia
        NgayTao
        NgayCapNhat
        BangGiaUocLuong
    }
    class DonMuaHang {
        MaBanGhi PK
        Ma
        MaKeHoachKinhDoanh FK
        MaNhaCungCap FK
        MaNguoiTao FK
        NgayGiaoDuKien
        DieuKhoanGiaoHang
        TrangThai
        TongTien
        PhienBan
        NgayTao
        NgayCapNhat
        MaBaoCaoSanXuat FK
        LoaiNguonDonMua
    }
    class ChiTietDonMuaHang {
        MaBanGhi PK
        MaDonMuaHang FK
        MaChiTietKeHoachKinhDoanh FK
        MaMatHang FK
        SoLuong
        DonGia
        NgayTao
        NgayCapNhat
        MaNhaCungCap FK
        SoNgayHanDung
    }
    class NhaCungCap {
        MaBanGhi PK
        Ma
        Ten
        SoDienTho
        ThuDienTu
        DiaChi
        MaSoThue
        ConHoatDong
        NgayTao
        NgayCapNhat
    }
    class KeHoachSanXuat {
        MaBanGhi PK
        Ma
        MaDonHang FK
        MaXuong FK
        MaNguoiTao FK
        NgayBatDau
        NgayKetThuc
        TrangThai
        PhienBan
        NgayTao
        NgayCapNhat
        GhiChu
        MaBienBanBu FK
    }
    class BanBaoCaoSanXuat {
        MaBanGhi PK
        Ma
        MaKeHoachSanXuat FK
        MaNguoiTao FK
        GhiChu
        TrangThai
        NgayGui
        PhienBan
        NgayTao
        NgayCapNhat
        LoaiBaoCao
        NgayHoanThanh
        MaThanhPhamCu
        MucDichBaoCao
        PhanTramTienDo
        GuiBoPhanLapKeHoach
        XacNhanHoanTat
        KieuThanhPham
    }
    class ChiTietBaoCaoSanXuat {
        MaBanGhi PK
        MaBaoCaoSanXuat FK
        MaMatHang FK
        SoLuongHienCo
        SoLuongCan
        NgayTao
        NgayCapNhat
        LoaiChiTiet
        SoLuong
        SoLuongSuDung
    }
    class ChiTietLoBaoCaoSanXuat {
        MaBanGhi PK
        MaBaoCaoThanhPham FK
        MaChiTietLo FK
        SoLuong
        NgayTao
        NgayCapNhat
        MaChiTietBaoCao FK
    }
    class ChiTietLo {
        MaBanGhi PK
        Ma
        MaMatHang FK
        MaChiTietDonMuaHang FK
        MaKeHoachSanXuat FK
        NgaySanXuat
        HanSuDung
        SoLuongNhan
        TrangThaiKiemTra
        PhienBan
        NgayTao
        NgayCapNhat
        MaLoHang FK
        MaYeuCauNhapThanhPham FK
    }
    BanBaoCaoSanXuat "1" <-- "n" KeHoachMuaBan : MaBaoCaoSanXuat
    BanBaoCaoSanXuat "1" <-- "n" KeHoachMuaBan : MaBaoCaoThanhPham
    NhaCungCap "1" <-- "n" KeHoachMuaBan : MaNhaCungCap
    KeHoachSanXuat "1" <-- "n" KeHoachMuaBan : MaKeHoachSanXuat
    KeHoachMuaBan "1" <-- "n" ChiTietKeHoachMuaBan : MaKeHoachKinhDoanh
    BanBaoCaoSanXuat "1" <-- "n" DonMuaHang : MaBaoCaoSanXuat
    KeHoachMuaBan "1" <-- "n" DonMuaHang : MaKeHoachKinhDoanh
    NhaCungCap "1" <-- "n" DonMuaHang : MaNhaCungCap
    NhaCungCap "1" <-- "n" ChiTietDonMuaHang : MaNhaCungCap
    ChiTietKeHoachMuaBan "1" <-- "n" ChiTietDonMuaHang : MaChiTietKeHoachKinhDoanh
    DonMuaHang "1" <-- "n" ChiTietDonMuaHang : MaDonMuaHang
    KeHoachSanXuat "1" <-- "n" BanBaoCaoSanXuat : MaKeHoachSanXuat
    BanBaoCaoSanXuat "1" <-- "n" ChiTietBaoCaoSanXuat : MaBaoCaoSanXuat
    ChiTietBaoCaoSanXuat "1" <-- "n" ChiTietLoBaoCaoSanXuat : MaChiTietBaoCao
    BanBaoCaoSanXuat "1" <-- "n" ChiTietLoBaoCaoSanXuat : MaBaoCaoThanhPham
    ChiTietLo "1" <-- "n" ChiTietLoBaoCaoSanXuat : MaChiTietLo
    ChiTietDonMuaHang "1" <-- "n" ChiTietLo : MaChiTietDonMuaHang
    KeHoachSanXuat "1" <-- "n" ChiTietLo : MaKeHoachSanXuat
```

## 6. Yêu cầu nhập/xuất, công việc và phân công kho

```mermaid
%%{init: {'theme': 'neutral', 'class': {'hideEmptyMembersBox': true}}}%%
classDiagram
    direction TB
    class PhieuYeuCauNhapXuat {
        MaBanGhi PK
        Ma
        Kieu
        PhuongThuc
        MaDonMuaHang FK
        MaKeHoachKinhDoanh FK
        MaKeHoachSanXuat FK
        MaXuong FK
        MaKho FK
        MaNguoiTao FK
        NgayYeuCau
        TrangThai
        GhiChu
        PhienBan
        NgayTao
        NgayCapNhat
        MaBaoCaoSanXuat FK
        MaNguoiPhuTrach FK
        LoaiNguonSanXuat
        ThoiDiemThucHien
    }
    class ChiTietPhieuYeuCauNhapXuat {
        MaBanGhi PK
        MaYeuCauKho FK
        MaMatHang FK
        SoLuong
        GhiChu
        NgayTao
        NgayCapNhat
    }
    class CongViec {
        MaBanGhi PK
        Ma
        TieuDe
        MoTa
        BatDauLuc
        KetThucLuc
        MucDoUuTien
        TrangThai
        MaDotKiemKe FK
        MaDonMuaHang FK
        MaNguoiTao FK
        PhienBan
        NgayTao
        NgayCapNhat
        MaYeuCauKho FK
        LoaiCongViec
        MaNguoiPhuTrach FK
    }
    class PhanCongCongViec {
        MaBanGhi PK
        MaCongViec FK
        MaNguoiDung FK
        NgayTao
        NgayCapNhat
    }
    class PhanCongKho {
        MaBanGhi PK
        MaYeuCauKho FK
        MaCongViec FK
        MaChiTietYeuCauKho FK
        MaNguoiDung FK
        MaChiTietLo FK
        MaViTriKho FK
        NhomChatLuong
        SoLuong
        SoLuongDaGhi
        NgayTao
        NgayCapNhat
    }
    class ChiTietLo {
        MaBanGhi PK
        Ma
        MaMatHang FK
        MaChiTietDonMuaHang FK
        MaKeHoachSanXuat FK
        NgaySanXuat
        HanSuDung
        SoLuongNhan
        TrangThaiKiemTra
        PhienBan
        NgayTao
        NgayCapNhat
        MaLoHang FK
        MaYeuCauNhapThanhPham FK
    }
    class ViTriKho {
        MaBanGhi PK
        MaKho FK
        Ma
        Ten
        ConHoatDong
        NgayTao
        NgayCapNhat
        TenKhu
        MaLoaiHangPhuTrach FK
        DoSau
    }
    class Kho {
        MaBanGhi PK
        Ma
        Ten
        DiaChi
        ConHoatDong
        NgayTao
        NgayCapNhat
        MaXuong FK
        LoaiKho
    }
    Kho "1" <-- "n" PhieuYeuCauNhapXuat : MaKho
    PhieuYeuCauNhapXuat "1" <-- "n" ChiTietPhieuYeuCauNhapXuat : MaYeuCauKho
    PhieuYeuCauNhapXuat "1" <-- "n" CongViec : MaYeuCauKho
    CongViec "1" <-- "n" PhanCongCongViec : MaCongViec
    CongViec "1" <-- "n" PhanCongKho : MaCongViec
    ChiTietPhieuYeuCauNhapXuat "1" <-- "n" PhanCongKho : MaChiTietYeuCauKho
    ChiTietLo "1" <-- "n" PhanCongKho : MaChiTietLo
    ViTriKho "1" <-- "n" PhanCongKho : MaViTriKho
    PhieuYeuCauNhapXuat "1" <-- "n" PhanCongKho : MaYeuCauKho
    PhieuYeuCauNhapXuat "1" <-- "n" ChiTietLo : MaYeuCauNhapThanhPham
    Kho "1" <-- "n" ViTriKho : MaKho
```

## 7. Phiếu nhập/xuất kho

```mermaid
%%{init: {'theme': 'neutral', 'class': {'hideEmptyMembersBox': true}}}%%
classDiagram
    direction TB
    class PhieuKho {
        MaBanGhi PK
        Ma
        Kieu
        MaYeuCauKho FK
        MaKho FK
        MaNguoiGhiSo FK
        NgayGhiSo
        TrangThai
        GhiChu
        KhoaChongLap
        NgayTao
        NgayCapNhat
        MaCongViec FK
        MaLoTraVe FK
    }
    class ChiTietPhieuKho {
        MaBanGhi PK
        MaPhieuKho FK
        MaChiTietYeuCauKho FK
        MaChiTietLo FK
        MaViTriKho FK
        NhomChatLuong
        SoLuong
        LyDoChenhLech
        NgayTao
        NgayCapNhat
        MaPhanCongKho FK
        MaChiTietTraVe FK
    }
    class PhieuYeuCauNhapXuat {
        MaBanGhi PK
        Ma
        Kieu
        PhuongThuc
        MaDonMuaHang FK
        MaKeHoachKinhDoanh FK
        MaKeHoachSanXuat FK
        MaXuong FK
        MaKho FK
        MaNguoiTao FK
        NgayYeuCau
        TrangThai
        GhiChu
        PhienBan
        NgayTao
        NgayCapNhat
        MaBaoCaoSanXuat FK
        MaNguoiPhuTrach FK
        LoaiNguonSanXuat
        ThoiDiemThucHien
    }
    class CongViec {
        MaBanGhi PK
        Ma
        TieuDe
        MoTa
        BatDauLuc
        KetThucLuc
        MucDoUuTien
        TrangThai
        MaDotKiemKe FK
        MaDonMuaHang FK
        MaNguoiTao FK
        PhienBan
        NgayTao
        NgayCapNhat
        MaYeuCauKho FK
        LoaiCongViec
        MaNguoiPhuTrach FK
    }
    class PhanCongKho {
        MaBanGhi PK
        MaYeuCauKho FK
        MaCongViec FK
        MaChiTietYeuCauKho FK
        MaNguoiDung FK
        MaChiTietLo FK
        MaViTriKho FK
        NhomChatLuong
        SoLuong
        SoLuongDaGhi
        NgayTao
        NgayCapNhat
    }
    class ChiTietLo {
        MaBanGhi PK
        Ma
        MaMatHang FK
        MaChiTietDonMuaHang FK
        MaKeHoachSanXuat FK
        NgaySanXuat
        HanSuDung
        SoLuongNhan
        TrangThaiKiemTra
        PhienBan
        NgayTao
        NgayCapNhat
        MaLoHang FK
        MaYeuCauNhapThanhPham FK
    }
    class ViTriKho {
        MaBanGhi PK
        MaKho FK
        Ma
        Ten
        ConHoatDong
        NgayTao
        NgayCapNhat
        TenKhu
        MaLoaiHangPhuTrach FK
        DoSau
    }
    CongViec "1" <-- "n" PhieuKho : MaCongViec
    PhieuYeuCauNhapXuat "1" <-- "n" PhieuKho : MaYeuCauKho
    ChiTietLo "1" <-- "n" ChiTietPhieuKho : MaChiTietLo
    PhieuKho "1" <-- "n" ChiTietPhieuKho : MaPhieuKho
    ViTriKho "1" <-- "n" ChiTietPhieuKho : MaViTriKho
    PhanCongKho "1" <-- "n" ChiTietPhieuKho : MaPhanCongKho
    PhieuYeuCauNhapXuat "1" <-- "n" CongViec : MaYeuCauKho
    CongViec "1" <-- "n" PhanCongKho : MaCongViec
    ChiTietLo "1" <-- "n" PhanCongKho : MaChiTietLo
    ViTriKho "1" <-- "n" PhanCongKho : MaViTriKho
    PhieuYeuCauNhapXuat "1" <-- "n" PhanCongKho : MaYeuCauKho
    PhieuYeuCauNhapXuat "1" <-- "n" ChiTietLo : MaYeuCauNhapThanhPham
```

## 8. Tồn kho, biến động kho và hàng trả về

```mermaid
%%{init: {'theme': 'neutral', 'class': {'hideEmptyMembersBox': true}}}%%
classDiagram
    direction TB
    class TonKho {
        MaBanGhi PK
        MaChiTietLo FK
        MaViTriKho FK
        NhomChatLuong
        SoLuong
        PhienBan
        NgayTao
        NgayCapNhat
    }
    class BienDongKho {
        MaBanGhi PK
        MaChiTietLo FK
        MaViTriKho FK
        NhomChatLuong
        BienDongSoLuong
        MaChiTietPhieuKho FK
        MaDeXuatXuLy FK
        MaChiTietKiemKe FK
        NgayGhiSo
        MaNguoiTao FK
        KhoaNghiepVu
        NgayTao
        NgayCapNhat
    }
    class LoHang {
        MaBanGhi PK
        Ma
        LoaiLo
        NgayTao
        GhiChu
        HuongTra
        TrangThaiTra
        PhienBanTra
        MaNguoiNhanTra FK
        MaKhoNhanTra FK
        MaNguoiLapTra FK
        MaKeHoachNhapThanhPham FK
    }
    class ChiTietLoTraVe {
        MaBanGhi PK
        MaLoHang FK
        MaChiTietLoGoc FK
        SoLuong
        MaDeXuatXuLy FK
        NgayTao
        MaChiTietKiemTraChatLuong FK
        MaChiTietPhieuXuat FK
        MaChiTietLoNhan FK
        MaViTriNhan FK
    }
    class ChiTietLo {
        MaBanGhi PK
        Ma
        MaMatHang FK
        MaChiTietDonMuaHang FK
        MaKeHoachSanXuat FK
        NgaySanXuat
        HanSuDung
        SoLuongNhan
        TrangThaiKiemTra
        PhienBan
        NgayTao
        NgayCapNhat
        MaLoHang FK
        MaYeuCauNhapThanhPham FK
    }
    class ChiTietPhieuKho {
        MaBanGhi PK
        MaPhieuKho FK
        MaChiTietYeuCauKho FK
        MaChiTietLo FK
        MaViTriKho FK
        NhomChatLuong
        SoLuong
        LyDoChenhLech
        NgayTao
        NgayCapNhat
        MaPhanCongKho FK
        MaChiTietTraVe FK
    }
    class ViTriKho {
        MaBanGhi PK
        MaKho FK
        Ma
        Ten
        ConHoatDong
        NgayTao
        NgayCapNhat
        TenKhu
        MaLoaiHangPhuTrach FK
        DoSau
    }
    ChiTietLo "1" <-- "n" TonKho : MaChiTietLo
    ViTriKho "1" <-- "n" TonKho : MaViTriKho
    ChiTietPhieuKho "1" <-- "n" BienDongKho : MaChiTietPhieuKho
    ChiTietLo "1" <-- "n" BienDongKho : MaChiTietLo
    ViTriKho "1" <-- "n" BienDongKho : MaViTriKho
    ChiTietLo "1" <-- "n" ChiTietLoTraVe : MaChiTietLoGoc
    LoHang "1" <-- "n" ChiTietLoTraVe : MaLoHang
    ChiTietLo "1" <-- "n" ChiTietLoTraVe : MaChiTietLoNhan
    ChiTietPhieuKho "1" <-- "n" ChiTietLoTraVe : MaChiTietPhieuXuat
    ViTriKho "1" <-- "n" ChiTietLoTraVe : MaViTriNhan
    LoHang "1" <-- "n" ChiTietLo : MaLoHang
    ChiTietLoTraVe "1" <-- "n" ChiTietPhieuKho : MaChiTietTraVe
    ChiTietLo "1" <-- "n" ChiTietPhieuKho : MaChiTietLo
    ViTriKho "1" <-- "n" ChiTietPhieuKho : MaViTriKho
```

## 9. Kiểm tra chất lượng QC/AC

```mermaid
%%{init: {'theme': 'neutral', 'class': {'hideEmptyMembersBox': true}}}%%
classDiagram
    direction TB
    class DotKiemKe {
        MaBanGhi PK
        Ma
        MaNguoiTao FK
        NgayDuKien
        BatDauLuc
        KetThucLuc
        LoaiMatHang
        TrangThai
        GhiChu
        PhienBan
        NgayTao
        NgayCapNhat
        LoaiDot
        LoaiKiemTra
        DiaDiem
        MaKeHoachMuaQC FK
        MaKeHoachSanXuatQC FK
        KiemSoLuong
        KiemChatLuong
        BienBanKetLuan
        BienBanTrangThai
        BienBanNguoiLap
        BienBanNgayGui
        BienBanDuLieu
        NgoaiLeMoTa
        NgoaiLeTrangThai
        NgoaiLeCachXuLy
        NgoaiLeMaXuong
        NgoaiLeNguoiXuLy
        NgoaiLeYKienPheDuyet
        NgoaiLeNguoiDuyet
        NguoiLapBienBanDuocChon
        KiemTheoKeHoach
    }
    class PhanCongLichKiemTra {
        MaBanGhi PK
        MaLichKiemTra FK
        MaNguoiDung FK
        NgayTao
        NgayCapNhat
    }
    class LoLichKiemTra {
        MaBanGhi PK
        MaLichKiemTra FK
        MaChiTietLo FK
        NgayTao
        NgayCapNhat
        SoLuongDem
        NguoiDem
        ThoiDiemDem
    }
    class KetQuaKiemTraQCAC {
        MaBanGhi PK
        Ma
        MaNguoiKiemTra FK
        NgayKiemTra
        GhiChu
        TrangThai
        PhienBan
        NgayTao
        NgayCapNhat
        MaLichKiemTra FK
    }
    class ChiTietKetQuaKiemTraQCAC {
        MaBanGhi PK
        MaPhieuKiemTraChatLuong FK
        MaChiTietLo FK
        SoLuongKiemTra
        SoLuongDat
        SoLuongLoi
        Loi
        NgayTao
        NgayCapNhat
    }
    class ChungTuBuQC {
        MaBanGhi PK
        MaKetQuaKiemTra FK
        PhienBanGoc
        MaNguoiTao FK
        LyDo
        DuLieuTruoc
        DuLieuSau
        NgayTao
    }
    class ThucKiemKeHoachMua {
        MaDot PK/FK
        MaDongDonMua PK/FK
        SoDem
        ThucNhan
        SoDat
        SoLoi
        MoTaLoi
        NguoiDem
        NguoiQC
        NgayDem
        NgayQC
        MaLo FK
        NgaySanXuat
        HanSuDung
        SoNgayHanDung
    }
    class ChiTietLo {
        MaBanGhi PK
        Ma
        MaMatHang FK
        MaChiTietDonMuaHang FK
        MaKeHoachSanXuat FK
        NgaySanXuat
        HanSuDung
        SoLuongNhan
        TrangThaiKiemTra
        PhienBan
        NgayTao
        NgayCapNhat
        MaLoHang FK
        MaYeuCauNhapThanhPham FK
    }
    DotKiemKe "1" <-- "n" PhanCongLichKiemTra : MaLichKiemTra
    DotKiemKe "1" <-- "n" LoLichKiemTra : MaLichKiemTra
    ChiTietLo "1" <-- "n" LoLichKiemTra : MaChiTietLo
    DotKiemKe "1" <-- "n" KetQuaKiemTraQCAC : MaLichKiemTra
    ChiTietLo "1" <-- "n" ChiTietKetQuaKiemTraQCAC : MaChiTietLo
    KetQuaKiemTraQCAC "1" <-- "n" ChiTietKetQuaKiemTraQCAC : MaPhieuKiemTraChatLuong
    KetQuaKiemTraQCAC "1" <-- "n" ChungTuBuQC : MaKetQuaKiemTra
    DotKiemKe "1" <-- "n" ThucKiemKeHoachMua : MaDot
    ChiTietLo "1" <-- "n" ThucKiemKeHoachMua : MaLo
```

## 10. Kiểm kê và xử lý ngoại lệ

```mermaid
%%{init: {'theme': 'neutral', 'class': {'hideEmptyMembersBox': true}}}%%
classDiagram
    direction TB
    class DotKiemKe {
        MaBanGhi PK
        Ma
        MaNguoiTao FK
        NgayDuKien
        BatDauLuc
        KetThucLuc
        LoaiMatHang
        TrangThai
        GhiChu
        PhienBan
        NgayTao
        NgayCapNhat
        LoaiDot
        LoaiKiemTra
        DiaDiem
        MaKeHoachMuaQC FK
        MaKeHoachSanXuatQC FK
        KiemSoLuong
        KiemChatLuong
        BienBanKetLuan
        BienBanTrangThai
        BienBanNguoiLap
        BienBanNgayGui
        BienBanDuLieu
        NgoaiLeMoTa
        NgoaiLeTrangThai
        NgoaiLeCachXuLy
        NgoaiLeMaXuong
        NgoaiLeNguoiXuLy
        NgoaiLeYKienPheDuyet
        NgoaiLeNguoiDuyet
        NguoiLapBienBanDuocChon
        KiemTheoKeHoach
    }
    class PhieuKiemKe {
        MaBanGhi PK
        MaDotKiemKe FK
        MaKho FK
        TrangThai
        NgayChotSo
        NgayHoanTat
        PhienBan
        NgayTao
        NgayCapNhat
        NhanXet
        TrangThaiBienBan
        NgayGui
        MaNguoiTao
    }
    class ChiTietPhieuKiemKe {
        MaBanGhi PK
        MaKhoKiemKe FK
        MaChiTietLo FK
        MaViTriKho FK
        NhomChatLuong
        SoLuongHeThong
        SoLuongThucTe
        MaNguoiDem FK
        NgayDem
        NguyenNhan
        TrangThaiXuLy
        PhienBan
        NgayTao
        NgayCapNhat
    }
    class PhanCongKiemKe {
        MaBanGhi PK
        MaKhoKiemKe FK
        MaNguoiDung FK
        NgayTao
        NgayCapNhat
    }
    class PhanCongKetLuanKiemKe {
        MaBanGhi PK
        MaPhieuKiemKe FK
        MaNguoiDung FK
    }
    class BanDeXuatXuLyNgoaiLe {
        MaBanGhi PK
        Ma
        Kieu
        MaChiTietKiemTraChatLuong FK
        MaChiTietKiemKe FK
        MaXuong FK
        MaNguoiTao FK
        HanhDong
        SoLuong
        LyDo
        GhiChuXuLy
        TrangThai
        MaNguoiDuyet FK
        NgayDuyet
        LyDoTuChoi
        NgayApDung
        PhienBan
        NgayTao
        NgayCapNhat
    }
    class KetQuaXuLyNgoaiLe {
        MaBanGhi PK
        MaDeXuatXuLy FK
        PhienBanDeXuat
        QuyetDinh
        MaNguoiDuyet FK
        LyDo
        NgayDuyet
    }
    class PhanBoXuLy {
        MaBanGhi PK
        MaDeXuatXuLy FK
        MaViTriKho FK
        SoLuong
        NgayTao
        NgayCapNhat
    }
    class TaiKiemChatLuong {
        MaBanGhi PK
        MaDeXuatXuLy FK
        PhienBanDeXuat
        MaNguoiKiemTra FK
        SoLuong
        KetLuan
        GhiChu
        NgayTao
    }
    class ChiTietKetQuaKiemTraQCAC {
        MaBanGhi PK
        MaPhieuKiemTraChatLuong FK
        MaChiTietLo FK
        SoLuongKiemTra
        SoLuongDat
        SoLuongLoi
        Loi
        NgayTao
        NgayCapNhat
    }
    DotKiemKe "1" <-- "n" PhieuKiemKe : MaDotKiemKe
    PhieuKiemKe "1" <-- "n" ChiTietPhieuKiemKe : MaKhoKiemKe
    PhieuKiemKe "1" <-- "n" PhanCongKiemKe : MaKhoKiemKe
    PhieuKiemKe "1" <-- "n" PhanCongKetLuanKiemKe : MaPhieuKiemKe
    ChiTietPhieuKiemKe "1" <-- "n" BanDeXuatXuLyNgoaiLe : MaChiTietKiemKe
    ChiTietKetQuaKiemTraQCAC "1" <-- "n" BanDeXuatXuLyNgoaiLe : MaChiTietKiemTraChatLuong
    BanDeXuatXuLyNgoaiLe "1" <-- "n" KetQuaXuLyNgoaiLe : MaDeXuatXuLy
    BanDeXuatXuLyNgoaiLe "1" <-- "n" PhanBoXuLy : MaDeXuatXuLy
    BanDeXuatXuLyNgoaiLe "1" <-- "n" TaiKiemChatLuong : MaDeXuatXuLy
```

## 11. Danh sách bảng

| STT | Bảng | Mô tả |
|---:|---|---|
| 1 | BanBaoCaoSanXuat | Báo cáo sản xuất / báo cáo thành phẩm do chủ xưởng lập theo kế hoạch sản xuất |
| 2 | BanDeXuatXuLyNgoaiLe | Đề xuất xử lý ngoại lệ (hàng lỗi QC, chênh lệch kiểm kê) chờ Ban giám đốc phê duyệt |
| 3 | BienDongKho | Sổ biến động tồn kho: mỗi lần tăng/giảm số lượng của một lô tại một vị trí |
| 4 | BoDemMaNghiepVu | Bộ đếm số thứ tự dùng để sinh mã chứng từ dễ đọc |
| 5 | BoPhan | Danh sách bộ phận trong doanh nghiệp |
| 6 | ChiTietBaoCaoSanXuat | Các dòng mặt hàng (nhu cầu/sử dụng/thành phẩm) trong báo cáo sản xuất |
| 7 | ChiTietDonHang | Các dòng mặt hàng trong đơn đặt hàng của khách |
| 8 | ChiTietDonMuaHang | Các dòng nguyên vật liệu trong đơn mua hàng |
| 9 | ChiTietKeHoachMuaBan | Các dòng mặt hàng trong kế hoạch mua / bán |
| 10 | ChiTietKeHoachSanXuat | Các dòng thành phẩm và nguyên vật liệu cần cho kế hoạch sản xuất |
| 11 | ChiTietKetQuaKiemTraQCAC | Kết quả kiểm tra QC/AC theo từng lô: số kiểm, số đạt, số lỗi |
| 12 | ChiTietLo | Lô hàng cụ thể của một mặt hàng (ngày sản xuất, hạn dùng, trạng thái QC) |
| 13 | ChiTietLoBaoCaoSanXuat | Liên kết báo cáo thành phẩm với các lô thành phẩm được tạo ra |
| 14 | ChiTietLoTraVe | Các dòng lô hàng khách trả về hoặc trả nhà cung cấp |
| 15 | ChiTietPhieuKho | Các dòng của phiếu nhập/xuất kho: lô, vị trí, số lượng thực ghi |
| 16 | ChiTietPhieuKiemKe | Các dòng kiểm đếm: số lượng hệ thống và số lượng thực tế theo lô, vị trí |
| 17 | ChiTietPhieuYeuCauNhapXuat | Các dòng mặt hàng trong yêu cầu nhập/xuất kho |
| 18 | ChungTuBuQC | Chứng từ điều chỉnh (bù) kết quả QC, lưu dữ liệu trước và sau khi sửa |
| 19 | CongViec | Công việc được giao (nhập kho, xuất kho, kiểm kê, kiểm tra lô...) |
| 20 | DonHang | Đơn đặt hàng của khách hàng |
| 21 | DonMuaHang | Đơn mua nguyên vật liệu gửi nhà cung cấp |
| 22 | DonViTinh | Danh mục đơn vị tính (cái, kg, hộp...) |
| 23 | DotKiemKe | Đợt kiểm kê / đợt kiểm tra lô do Ban giám đốc lập, kèm biên bản kết luận |
| 24 | KeHoachMuaBan | Kế hoạch mua nguyên vật liệu hoặc kế hoạch bán (giao hàng cho khách) |
| 25 | KeHoachSanXuat | Kế hoạch sản xuất giao cho xưởng |
| 26 | KetQuaKiemTraQCAC | Phiếu kết quả kiểm tra chất lượng QC/AC |
| 27 | KetQuaXuLyNgoaiLe | Lịch sử quyết định phê duyệt / từ chối đề xuất xử lý ngoại lệ |
| 28 | KhachHang | Thông tin khách hàng gắn với tài khoản người dùng |
| 29 | Kho | Danh mục kho (kho nguyên vật liệu, kho thành phẩm, kho cách ly...) |
| 30 | LanThuDangNhap | Đếm số lần đăng nhập sai trong một khoảng thời gian để khóa tạm |
| 31 | LichSuCSDL | Lịch sử các tệp cập nhật cấu trúc CSDL đã áp dụng |
| 32 | LichSuDoiMa | Lịch sử đổi mã chứng từ sang dạng dễ đọc |
| 33 | LoHang | Nhóm lô hàng (lô nhập, lô trả về) và trạng thái xử lý trả hàng |
| 34 | LoLichKiemTra | Các lô thuộc một đợt kiểm tra và số đếm thực tế |
| 35 | LoaiHang | Danh mục kho (nhóm nguyên vật liệu / thành phẩm) |
| 36 | MatHang | Mặt hàng: nguyên vật liệu, thành phẩm, hàng mẫu |
| 37 | NguoiDung | Tài khoản đăng nhập hệ thống |
| 38 | NguoiDungVaiTro | Gán vai trò (quyền) cho tài khoản |
| 39 | NguoiDungXuong | Gán chủ xưởng / người dùng với xưởng phụ trách |
| 40 | NguyenVatLieu | Thông tin riêng của mặt hàng loại nguyên vật liệu |
| 41 | NhaCungCap | Danh mục nhà cung cấp |
| 42 | NhanVien | Thông tin nhân viên nội bộ gắn với tài khoản |
| 43 | NhatKyHeThong | Nhật ký thao tác trên hệ thống (ai, làm gì, dữ liệu trước/sau) |
| 44 | PhanBoXuLy | Phân bổ số lượng xử lý ngoại lệ theo từng vị trí kho |
| 45 | PhanCongCongViec | Người được phân công thực hiện công việc |
| 46 | PhanCongKetLuanKiemKe | Người được chọn lập biên bản kết luận kiểm kê |
| 47 | PhanCongKho | Phân công nhân viên kho lấy/cất hàng theo lô và vị trí cho yêu cầu nhập/xuất |
| 48 | PhanCongKiemKe | Nhân viên được phân công kiểm đếm một kho trong đợt kiểm kê |
| 49 | PhanCongLichKiemTra | Nhân viên được phân công cho một đợt kiểm tra lô |
| 50 | PhienDangNhap | Phiên đăng nhập đang hoạt động |
| 51 | PhieuKho | Phiếu nhập kho / xuất kho đã ghi sổ |
| 52 | PhieuKiemKe | Phiếu kiểm kê của một kho trong đợt kiểm kê |
| 53 | PhieuYeuCauNhapXuat | Yêu cầu nhập/xuất kho do chủ xưởng lập |
| 54 | TaiKiemChatLuong | Kết quả tái kiểm chất lượng cho đề xuất xử lý ngoại lệ |
| 55 | ThanhPham | Thông tin riêng của mặt hàng loại thành phẩm |
| 56 | ThongBao | Thông báo gửi đến người dùng |
| 57 | ThucKiemKeHoachMua | Số đếm và kết quả QC thực tế khi nhận hàng theo kế hoạch mua |
| 58 | TonKho | Tồn kho hiện tại theo lô, vị trí và nhóm chất lượng |
| 59 | VaiTro | Danh mục vai trò (khách hàng, quản lý kho, giám đốc...) |
| 60 | ViTriKho | Vị trí lưu trữ (kệ, ô) trong kho |
| 61 | Xuong | Danh mục xưởng sản xuất |
| 62 | YeuCauChongLap | Lưu yêu cầu đã xử lý để chống gửi trùng (Idempotency-Key) |
