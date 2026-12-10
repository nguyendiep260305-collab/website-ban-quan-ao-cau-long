<?php
require_once __DIR__ . '/cau_hinh/phan_quyen.php';

kiemTraQuyen(['KhachHang']);

header('Content-Type: application/json; charset=utf-8');

try {

    // Kiểm tra phương thức gửi dữ liệu
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new RuntimeException(
            "Yêu cầu không hợp lệ!"
        );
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
        throw new RuntimeException(
            "Mã bảo mật không hợp lệ!"
        );
    }

    // Nhận mã sản phẩm
    $sanPham_id = filter_input(
        INPUT_POST,
        'sanPham_id',
        FILTER_VALIDATE_INT
    );

    if (!$sanPham_id || $sanPham_id < 1) {
        throw new RuntimeException(
            "Sản phẩm không hợp lệ!"
        );
    }

    $ketNoi->beginTransaction();

    // Lấy thông tin khách hàng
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

    // Kiểm tra đã yêu thích hay chưa
    $cauLenh = $ketNoi->prepare(
        "SELECT id FROM yeu_thich
         WHERE khachHang_id = ?
           AND sanPham_id = ?"
    );

    $cauLenh->execute([
        $khachHang_id,
        $sanPham_id
    ]);

    $yeuThich = $cauLenh->fetch();

    if ($yeuThich) {

        // Bỏ yêu thích
        $cauLenh = $ketNoi->prepare(
            "DELETE FROM yeu_thich
             WHERE khachHang_id = ?
               AND sanPham_id = ?"
        );

        $cauLenh->execute([
            $khachHang_id,
            $sanPham_id
        ]);

        $daYeuThich = false;

        $thongBao =
            "Đã bỏ sản phẩm yêu thích!";

    } else {

        // Kiểm tra sản phẩm đang bán
        $cauLenh = $ketNoi->prepare(
            "SELECT sp.id FROM san_pham sp
             JOIN danh_muc dm
                ON sp.danhMuc_id = dm.id
             JOIN thuong_hieu th
                ON sp.thuongHieu_id = th.id
             WHERE sp.id = ?
               AND sp.trangThai = 1
               AND dm.trangThai = 1
               AND th.trangThai = 1"
        );

        $cauLenh->execute([$sanPham_id]);

        if (!$cauLenh->fetch()) {
            throw new RuntimeException(
                "Sản phẩm không còn được bán!"
            );
        }

        // Thêm sản phẩm yêu thích
        $cauLenh = $ketNoi->prepare(
            "INSERT INTO yeu_thich
                (khachHang_id,
                 sanPham_id,
                 ngayThem)
             VALUES (?, ?, NOW())"
        );

        $cauLenh->execute([
            $khachHang_id,
            $sanPham_id
        ]);

        $daYeuThich = true;

        $thongBao =
            "Đã thêm sản phẩm vào yêu thích!";

    }

    $ketNoi->commit();

    echo json_encode([
        'thanhCong' => true,
        'daYeuThich' => $daYeuThich,
        'thongBao' => $thongBao
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {

    if ($ketNoi->inTransaction()) {
        $ketNoi->rollBack();
    }

    error_log($e->getMessage());

    echo json_encode([
        'thanhCong' => false,
        'thongBao' =>
            ($e instanceof RuntimeException &&
             !($e instanceof PDOException))
            ? $e->getMessage()
            : "Có lỗi xảy ra! Vui lòng thử lại."
    ], JSON_UNESCAPED_UNICODE);

}