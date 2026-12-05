
<?php
require_once __DIR__ . '/cau_hinh/phan_quyen.php';

kiemTraQuyen(['KhachHang']);


// Chỉ chấp nhận POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: gio_hang.php");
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

$id = filter_input(
    INPUT_POST,
    'id',
    FILTER_VALIDATE_INT
);

$hanhDong = $_POST['hanhDong'] ?? '';

if (
    !$id ||
    $id < 1 ||
    !in_array(
        $hanhDong,
        ['tang', 'giam', 'capNhat', 'xoa'],
        true
    )
) {
    exit("Dữ liệu không hợp lệ!");
}

try {

    $ketNoi->beginTransaction();

    // Lấy và khóa giỏ hàng của khách hiện tại
    $cauLenh = $ketNoi->prepare(
        "SELECT gh.id
         FROM gio_hang gh
         JOIN khach_hang kh
            ON gh.khachHang_id = kh.id
         WHERE kh.taiKhoan_id = ?
           AND kh.trangThai = 1
         FOR UPDATE"
    );

    $cauLenh->execute([
        $_SESSION['taiKhoan_id']
    ]);

    $gioHang = $cauLenh->fetch();

    if (!$gioHang) {

        throw new RuntimeException(
            "Giỏ hàng không tồn tại!"
        );

    }

    // Kiểm tra sản phẩm thuộc đúng giỏ hàng
    $cauLenh = $ketNoi->prepare(
        "SELECT ct.*,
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
         WHERE ct.id = ?
           AND ct.gioHang_id = ?
         FOR UPDATE"
    );

    $cauLenh->execute([
        $id,
        $gioHang['id']
    ]);

    $sanPham = $cauLenh->fetch();

    if (!$sanPham) {

        throw new RuntimeException(
            "Sản phẩm không có trong giỏ hàng của bạn!"
        );

    }

    // Xóa sản phẩm
    if ($hanhDong === 'xoa') {

        $cauLenh = $ketNoi->prepare(
            "DELETE FROM chi_tiet_gio_hang
             WHERE id = ?
               AND gioHang_id = ?"
        );

        $cauLenh->execute([
            $id,
            $gioHang['id']
        ]);

        $thongBao =
            "Đã xóa sản phẩm khỏi giỏ hàng!";

    } else {

        $soLuongCu = (int)$sanPham['soLuong'];

        // Xử lý tăng giảm số lượng
        if ($hanhDong === 'tang') {

            $soLuongMoi = $soLuongCu + 1;

        } elseif ($hanhDong === 'giam') {

            $soLuongMoi = max(1, $soLuongCu - 1);

        } else {

            $soLuongMoi = filter_input(
                INPUT_POST,
                'soLuong',
                FILTER_VALIDATE_INT
            );

        }

        if (!$soLuongMoi || $soLuongMoi < 1) {

            throw new RuntimeException(
                "Số lượng phải là số nguyên lớn hơn 0!"
            );

        }

        if (!$sanPham['dangBan']) {

            throw new RuntimeException(
                "Sản phẩm đã ngừng bán. Vui lòng xóa khỏi giỏ!"
            );

        }

        if ($soLuongMoi > $sanPham['soLuongTon']) {

            throw new RuntimeException(
                "Không đủ tồn kho! Hiện chỉ còn "
                . $sanPham['soLuongTon']
                . " sản phẩm."
            );

        }

        // Cập nhật số lượng
        $cauLenh = $ketNoi->prepare(
            "UPDATE chi_tiet_gio_hang
             SET soLuong = ?
             WHERE id = ?
               AND gioHang_id = ?"
        );

        $cauLenh->execute([
            $soLuongMoi,
            $id,
            $gioHang['id']
        ]);

        $thongBao =
            "Cập nhật giỏ hàng thành công!";

    }

    $ketNoi->commit();

    $_SESSION['thongBaoGioHang'] = $thongBao;

    $_SESSION['loaiThongBaoGioHang'] = 'success';

} catch (Throwable $e) {

    if ($ketNoi->inTransaction()) {

        $ketNoi->rollBack();

    }

    error_log($e->getMessage());

    if (
        $e instanceof RuntimeException &&
        !($e instanceof PDOException)
    ) {

        $_SESSION['thongBaoGioHang'] =
            $e->getMessage();

    } else {

        $_SESSION['thongBaoGioHang'] =
            "Cập nhật giỏ hàng thất bại!";

    }

    $_SESSION['loaiThongBaoGioHang'] = 'danger';

}

header("Location: gio_hang.php");
exit();
