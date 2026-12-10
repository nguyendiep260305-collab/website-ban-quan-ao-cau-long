
<?php
require_once __DIR__ . '/cau_hinh/phan_quyen.php';

// Chỉ cho phép khách hàng có phiên hợp lệ
kiemTraQuyen(['KhachHang']);  
// Kiểm tra phương thức gửi dữ liệu
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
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

// Kiểm tra đăng nhập
if (empty($_SESSION['taiKhoan_id'])) {

    header("Location: dang_nhap.php");
    exit();

}

// Lấy dữ liệu khách hàng
$cauLenh = $ketNoi->prepare(
    "SELECT kh.id
     FROM khach_hang kh
     JOIN tai_khoan tk
        ON kh.taiKhoan_id = tk.id
     JOIN vai_tro vt
        ON tk.vaiTro_id = vt.id
     WHERE tk.id = ?
       AND tk.trangThai = 1
       AND kh.trangThai = 1
       AND vt.tenVaiTro = 'KhachHang'"
);

$cauLenh->execute([
    $_SESSION['taiKhoan_id']
]);

$khachHang = $cauLenh->fetch();

if (!$khachHang) {

    exit("Chỉ tài khoản khách hàng đang hoạt động mới được mua hàng!");

}

$khachHang_id = (int)$khachHang['id'];

// Lấy biến thể sản phẩm
$bienThe_id = filter_input(
    INPUT_POST,
    'bienThe_id',
    FILTER_VALIDATE_INT
);

// Lấy số lượng mua
$soLuong = filter_input(
    INPUT_POST,
    'soLuong',
    FILTER_VALIDATE_INT
);

// Kiểm tra dữ liệu
if (
    !$bienThe_id ||
    $bienThe_id < 1 ||
    !$soLuong ||
    $soLuong < 1
) {

    exit("Thông tin sản phẩm không hợp lệ!");

}

$sanPham_id = 0;

try {

    // Bắt đầu giao dịch
    $ketNoi->beginTransaction();

    // Tạo giỏ hàng nếu khách chưa có
    $cauLenh = $ketNoi->prepare(
        "INSERT INTO gio_hang
            (khachHang_id, ngayTao)
         VALUES (?, NOW())
         ON DUPLICATE KEY UPDATE id = id"
    );

    $cauLenh->execute([$khachHang_id]);

    // Lấy và khóa giỏ hàng
    $cauLenh = $ketNoi->prepare(
        "SELECT id
         FROM gio_hang
         WHERE khachHang_id = ?
         FOR UPDATE"
    );

    $cauLenh->execute([$khachHang_id]);

    $gioHang = $cauLenh->fetch();

    $gioHang_id = (int)$gioHang['id'];

    // Kiểm tra biến thể và tồn kho thực tế
    $cauLenh = $ketNoi->prepare(
        "SELECT bt.id,
                bt.sanPham_id,
                bt.giaBan,
                sp.tenSP,
                kh.soLuongTon
         FROM bien_the bt
         JOIN san_pham sp
            ON bt.sanPham_id = sp.id
         JOIN danh_muc dm
            ON sp.danhMuc_id = dm.id
         JOIN thuong_hieu th
            ON sp.thuongHieu_id = th.id
         JOIN kho_hang kh
            ON bt.id = kh.bienThe_id
         WHERE bt.id = ?
           AND bt.trangThai = 1
           AND sp.trangThai = 1
           AND dm.trangThai = 1
           AND th.trangThai = 1
         FOR UPDATE"
    );

    $cauLenh->execute([$bienThe_id]);

    $bienThe = $cauLenh->fetch();

    if (!$bienThe) {

        throw new RuntimeException(
            "Sản phẩm không tồn tại hoặc đã ngừng bán!"
        );

    }

    $sanPham_id = (int)$bienThe['sanPham_id'];

    $soLuongTon = (int)$bienThe['soLuongTon'];

    if ($soLuongTon <= 0) {

        throw new RuntimeException(
            "Sản phẩm đã hết hàng!"
        );

    }

    // Kiểm tra sản phẩm đã có trong giỏ chưa
    $cauLenh = $ketNoi->prepare(
        "SELECT id, soLuong
         FROM chi_tiet_gio_hang
         WHERE gioHang_id = ?
           AND bienThe_id = ?
         FOR UPDATE"
    );

    $cauLenh->execute([
        $gioHang_id,
        $bienThe_id
    ]);

    $chiTietGioHang = $cauLenh->fetch();

    $soLuongCu = $chiTietGioHang
        ? (int)$chiTietGioHang['soLuong']
        : 0;

    $soLuongMoi = $soLuongCu + $soLuong;

    // Kiểm tra tổng số lượng trong giỏ
    if ($soLuongMoi > $soLuongTon) {

        throw new RuntimeException(
            "Không đủ hàng! Kho hiện còn "
            . $soLuongTon
            . " sản phẩm. Giỏ hàng của bạn đã có "
            . $soLuongCu
            . " sản phẩm thuộc biến thể này."
        );

    }

    if ($chiTietGioHang) {

        // Sản phẩm đã có: cộng dồn số lượng
        $cauLenh = $ketNoi->prepare(
            "UPDATE chi_tiet_gio_hang
             SET soLuong = ?
             WHERE id = ?"
        );

        $cauLenh->execute([
            $soLuongMoi,
            $chiTietGioHang['id']
        ]);

    } else {

        // Sản phẩm chưa có: thêm mới
        $cauLenh = $ketNoi->prepare(
            "INSERT INTO chi_tiet_gio_hang
                (gioHang_id, bienThe_id, soLuong)
             VALUES (?, ?, ?)"
        );

        $cauLenh->execute([
            $gioHang_id,
            $bienThe_id,
            $soLuong
        ]);

    }

    // Hoàn tất giao dịch
    $ketNoi->commit();

    $_SESSION['thongBaoGioHang'] =
        "Thêm sản phẩm vào giỏ hàng thành công!";

    // Tạm thời quay về chi tiết sản phẩm
   $_SESSION['loaiThongBaoGioHang'] = 'success';

header("Location: gio_hang.php");

    exit();

} catch (Throwable $e) {

    // Hoàn tác nếu xảy ra lỗi
    if ($ketNoi->inTransaction()) {

        $ketNoi->rollBack();

    }

    error_log($e->getMessage());

    if (
        $e instanceof RuntimeException &&
        !($e instanceof PDOException)
    ) {

        $thongBao = $e->getMessage();

    } else {

        $thongBao = "Thêm giỏ hàng thất bại!";

    }

    echo htmlspecialchars(
        $thongBao,
        ENT_QUOTES,
        'UTF-8'
    );

    echo '<br><br>';

    if ($sanPham_id > 0) {

        echo '<a href="chi_tiet_san_pham.php?id='
            . $sanPham_id
            . '">Quay lại sản phẩm</a>';

    } else {

        echo '<a href="index.php">
                Quay về trang chủ
              </a>';

    }

}
