
<?php
require_once __DIR__ . '/cau_hinh/phan_quyen.php';
require_once __DIR__ . '/cau_hinh/tinh_khuyen_mai.php';
kiemTraQuyen(['KhachHang']);

// Chỉ chấp nhận phương thức POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dat_hang.php");
    exit();
}

// Kiểm tra mã bảo mật
if (
    empty($_SESSION['maBaoMat']) ||
    !is_string($_POST['maBaoMat'] ?? null) ||
    !hash_equals(
        $_SESSION['maBaoMat'],
        $_POST['maBaoMat']
    )
) {
    exit("Yêu cầu không hợp lệ!");
}

// Nhận dữ liệu từ trang đặt hàng
$diaChi_id = filter_input(
    INPUT_POST,
    'diaChi_id',
    FILTER_VALIDATE_INT
);

$phuongThuc_id = filter_input(
    INPUT_POST,
    'phuongThuc_id',
    FILTER_VALIDATE_INT
);

$ghiChu = is_string($_POST['ghiChu'] ?? null)
    ? trim($_POST['ghiChu'])
    : '';
    // Nhận mã giảm giá
$maKhuyenMai = is_string($_POST['maKhuyenMai'] ?? null)
    ? strtoupper(trim($_POST['maKhuyenMai']))
    : '';

if (
    !$diaChi_id ||
    $diaChi_id < 1 ||
    !$phuongThuc_id ||
    $phuongThuc_id < 1 ||
    mb_strlen($ghiChu) > 255
) {
    $_SESSION['thongBaoDatHang'] =
        "Thông tin đặt hàng không hợp lệ!";

    header("Location: dat_hang.php");
    exit();
}

try {

    // Bắt đầu Transaction
    $ketNoi->beginTransaction();

    // 1. Kiểm tra khách hàng
    $cauLenh = $ketNoi->prepare(
        "SELECT id FROM khach_hang
         WHERE taiKhoan_id = ?
           AND trangThai = 1
         FOR UPDATE"
    );

    $cauLenh->execute([
        $_SESSION['taiKhoan_id']
    ]);

    $khachHang = $cauLenh->fetch();

    if (!$khachHang) {
        throw new RuntimeException(
            "Khách hàng không hợp lệ!"
        );
    }

    $khachHang_id = (int)$khachHang['id'];

    // 2. Kiểm tra địa chỉ nhận hàng
    $cauLenh = $ketNoi->prepare(
        "SELECT * FROM dia_chi
         WHERE id = ?
           AND khachHang_id = ?
         FOR UPDATE"
    );

    $cauLenh->execute([
        $diaChi_id,
        $khachHang_id
    ]);

    $diaChi = $cauLenh->fetch();

    if (!$diaChi) {
        throw new RuntimeException(
            "Địa chỉ nhận hàng không hợp lệ!"
        );
    }

    $diaChiNhanHang =
        $diaChi['diaChiChiTiet'] . ', '
        . $diaChi['phuongXa'] . ', '
        . $diaChi['tinhThanh'];

    // 3. Kiểm tra phương thức thanh toán
    $cauLenh = $ketNoi->prepare(
        "SELECT * FROM phuong_thuc_thanh_toan
         WHERE id = ?
           AND trangThai = 1
           AND tenPhuongThuc IN ('COD', 'ChuyenKhoan')
         FOR UPDATE"
    );

    $cauLenh->execute([$phuongThuc_id]);

    $phuongThuc = $cauLenh->fetch();

    if (!$phuongThuc) {
        throw new RuntimeException(
            "Phương thức thanh toán không hợp lệ!"
        );
    }

    // 4. Lấy và khóa giỏ hàng
    $cauLenh = $ketNoi->prepare(
        "SELECT id FROM gio_hang
         WHERE khachHang_id = ?
         FOR UPDATE"
    );

    $cauLenh->execute([$khachHang_id]);

    $gioHang = $cauLenh->fetch();

    if (!$gioHang) {
        throw new RuntimeException(
            "Giỏ hàng không tồn tại!"
        );
    }

    $gioHang_id = (int)$gioHang['id'];

    // 5. Lấy sản phẩm và khóa tồn kho
    $cauLenh = $ketNoi->prepare(
        "SELECT ct.id AS chiTiet_id,
                ct.bienThe_id,
                bt.sanPham_id,
                ct.soLuong,
                bt.mauSac,
                bt.size,
                bt.giaBan,
                sp.tenSP,
                COALESCE(kh.soLuongTon, 0) AS soLuongTon,
                CASE
                    WHEN bt.trangThai = 1
                     AND sp.trangThai = 1
                     AND dm.trangThai = 1
                     AND th.trangThai = 1
                    THEN 1 ELSE 0
                END AS dangBan
         FROM chi_tiet_gio_hang ct
         JOIN bien_the bt
            ON ct.bienThe_id = bt.id
         JOIN san_pham sp
            ON bt.sanPham_id = sp.id
         JOIN danh_muc dm
            ON sp.danhMuc_id = dm.id
         JOIN thuong_hieu th
            ON sp.thuongHieu_id = th.id
         LEFT JOIN kho_hang kh
            ON bt.id = kh.bienThe_id
         WHERE ct.gioHang_id = ?
         ORDER BY ct.bienThe_id ASC
         FOR UPDATE"
    );

    $cauLenh->execute([$gioHang_id]);

    $danhSachSanPham = $cauLenh->fetchAll();

    if (empty($danhSachSanPham)) {
        throw new RuntimeException(
            "Giỏ hàng đang trống!"
        );
    }

    // 6. Kiểm tra tồn kho và tính tiền
    $tienHang = 0;

    foreach ($danhSachSanPham as $sp) {

        $soLuong = (int)$sp['soLuong'];

        if (!$sp['dangBan']) {
            throw new RuntimeException(
                $sp['tenSP'] . " đã ngừng bán!"
            );
        }

        if ($soLuong < 1 || $sp['giaBan'] <= 0) {
            throw new RuntimeException(
                "Dữ liệu sản phẩm không hợp lệ!"
            );
        }

        if ($soLuong > $sp['soLuongTon']) {

            throw new RuntimeException(
                $sp['tenSP']
                . " màu " . $sp['mauSac']
                . " size " . $sp['size']
                . " không đủ tồn kho!"
            );

        }

        $tienHang += $sp['giaBan'] * $soLuong;

    }

   // Tính lại tiền trên máy chủ
$phiVanChuyen = 30000;
$tienGiamGia = 0;

// Kiểm tra và tính khuyến mãi
if ($maKhuyenMai !== '') {

    $ketQuaKhuyenMai = tinhKhuyenMai(
        $ketNoi,
        $maKhuyenMai,
        $danhSachSanPham,
        true
    );

    $tienGiamGia = $ketQuaKhuyenMai['tienGiamGia'];

}

// Tính tổng tiền sau giảm giá
$tongTien = $tienHang
    + $phiVanChuyen
    - $tienGiamGia;

    // 7. Tạo mã đơn hàng
    $maDonHang = 'DH'
        . date('YmdHis')
        . strtoupper(bin2hex(random_bytes(3)));

    /// 8. Lưu đơn hàng
$cauLenh = $ketNoi->prepare(
    "INSERT INTO don_hang
        (maDonHang,
         khachHang_id,
         diaChi_id,
         tenNguoiNhan,
         sdtNhanHang,
         diaChiNhanHang,
         ngayDat,
         tienHang,
         phiVanChuyen,
         tienGiamGia,
         maKhuyenMai,
         tongTien,
         trangThai,
         ghiChu)
     VALUES
        (?, ?, ?, ?, ?, ?, NOW(),
         ?, ?, ?, ?, ?, 'ChoXacNhan', ?)"
);

$cauLenh->execute([
    $maDonHang,
    $khachHang_id,
    $diaChi_id,
    $diaChi['tenNguoiNhan'],
    $diaChi['sdt'],
    $diaChiNhanHang,
    $tienHang,
    $phiVanChuyen,
    $tienGiamGia,
    $ketQuaKhuyenMai['maKhuyenMai'] ?? null,
    $tongTien,
    $ghiChu
]);

    $donHang_id = (int)$ketNoi->lastInsertId();

    // Chuẩn bị câu lệnh lưu chi tiết đơn hàng
    $lenhChiTiet = $ketNoi->prepare(
        "INSERT INTO chi_tiet_don_hang
            (donHang_id,
             bienThe_id,
             tenSanPham,
             mauSac,
             size,
             soLuong,
             donGia,
             thanhTien)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    );

    // Chuẩn bị câu lệnh trừ kho
    $lenhTruKho = $ketNoi->prepare(
        "UPDATE kho_hang
         SET soLuongTon = soLuongTon - ?
         WHERE bienThe_id = ?
           AND soLuongTon >= ?"
    );

    // Chuẩn bị câu lệnh ghi lịch sử kho
    $lenhLichSu = $ketNoi->prepare(
        "INSERT INTO lich_su_kho
            (bienThe_id,
             taiKhoan_id,
             donHang_id,
             loaiGiaoDich,
             soLuong,
             tonTruoc,
             tonSau,
             ngayGiaoDich,
             ghiChu)
         VALUES
            (?, ?, ?, 'Xuat', ?, ?, ?, NOW(), ?)"
    );

    // 9. Lưu từng sản phẩm và tự động trừ kho
    foreach ($danhSachSanPham as $sp) {

        $bienThe_id = (int)$sp['bienThe_id'];

        $soLuong = (int)$sp['soLuong'];

        $donGia = $sp['giaBan'];

        $thanhTien = $donGia * $soLuong;

        $tonTruoc = (int)$sp['soLuongTon'];

        $tonSau = $tonTruoc - $soLuong;

        // Lưu chi tiết đơn hàng
        $lenhChiTiet->execute([
            $donHang_id,
            $bienThe_id,
            $sp['tenSP'],
            $sp['mauSac'],
            $sp['size'],
            $soLuong,
            $donGia,
            $thanhTien
        ]);

        // TỰ ĐỘNG TRỪ KHO
        $lenhTruKho->execute([
            $soLuong,
            $bienThe_id,
            $soLuong
        ]);

        if ($lenhTruKho->rowCount() !== 1) {

            throw new RuntimeException(
                "Không đủ tồn kho để đặt hàng!"
            );

        }

        // Ghi lịch sử xuất kho
        $lenhLichSu->execute([
            $bienThe_id,
            $_SESSION['taiKhoan_id'],
            $donHang_id,
            $soLuong,
            $tonTruoc,
            $tonSau,
            "Xuất kho cho đơn hàng " . $maDonHang
        ]);

    }

    // 10. Tạo thông tin thanh toán
    $cauLenh = $ketNoi->prepare(
        "INSERT INTO thanh_toan
            (donHang_id,
             phuongThuc_id,
             soTien,
             trangThai)
         VALUES
            (?, ?, ?, 'ChuaThanhToan')"
    );

    $cauLenh->execute([
        $donHang_id,
        $phuongThuc_id,
        $tongTien
    ]);

    // 11. Tạo thông tin vận chuyển
    $cauLenh = $ketNoi->prepare(
        "INSERT INTO van_chuyen
            (donHang_id,
             phiVanChuyen,
             trangThai)
         VALUES
            (?, ?, 'ChoGiaoHang')"
    );

    $cauLenh->execute([
        $donHang_id,
        $phiVanChuyen
    ]);

    // 12. Xóa sản phẩm đã mua khỏi giỏ hàng
    $cauLenh = $ketNoi->prepare(
        "DELETE FROM chi_tiet_gio_hang
         WHERE gioHang_id = ?"
    );

    $cauLenh->execute([$gioHang_id]);

    // 13. Xác nhận toàn bộ giao dịch
    $ketNoi->commit();

    // Chuyển hướng theo phương thức thanh toán
if ($phuongThuc['tenPhuongThuc'] === 'ChuyenKhoan') {

    header(
        "Location: thanh_toan_qr.php?id="
        . $donHang_id
    );

} else {

    header(
        "Location: dat_hang_thanh_cong.php?id="
        . $donHang_id
    );

}

exit();

} catch (Throwable $e) {

    // Nếu lỗi thì hoàn tác toàn bộ
    if ($ketNoi->inTransaction()) {

        $ketNoi->rollBack();

    }

    error_log($e->getMessage());

    $_SESSION['thongBaoDatHang'] =
        ($e instanceof RuntimeException &&
         !($e instanceof PDOException))
        ? $e->getMessage()
        : "Đặt hàng thất bại! Vui lòng thử lại.";

    header("Location: dat_hang.php");
    exit();

}
