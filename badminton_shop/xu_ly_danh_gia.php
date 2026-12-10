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

    $hanhDong = is_string($_POST['hanhDong'] ?? null)
        ? trim($_POST['hanhDong'])
        : 'luu';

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
        "SELECT id
         FROM khach_hang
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

    // Xử lý xóa đánh giá
    if ($hanhDong === 'xoa') {
        $cauLenh = $ketNoi->prepare(
            "SELECT id
             FROM danh_gia
             WHERE khachHang_id = ?
               AND sanPham_id = ?
             LIMIT 1
             FOR UPDATE"
        );

        $cauLenh->execute([
            $khachHang_id,
            $sanPham_id
        ]);

        $danhGiaHienTai = $cauLenh->fetch();

        if (!$danhGiaHienTai) {
            throw new RuntimeException(
                "Không tìm thấy đánh giá để xóa!"
            );
        }

        $cauLenh = $ketNoi->prepare(
            "DELETE FROM danh_gia
             WHERE id = ?
               AND khachHang_id = ?
               AND sanPham_id = ?"
        );

        $cauLenh->execute([
            $danhGiaHienTai['id'],
            $khachHang_id,
            $sanPham_id
        ]);

        $ketNoi->commit();

        echo json_encode([
            'thanhCong' => true,
            'thongBao' => "Xóa đánh giá thành công!"
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    // Nhận và kiểm tra dữ liệu lưu / cập nhật đánh giá
    $soSao = filter_input(
        INPUT_POST,
        'soSao',
        FILTER_VALIDATE_INT
    );

    $noiDung = is_string($_POST['noiDung'] ?? null)
        ? trim($_POST['noiDung'])
        : '';

    if (!$soSao || $soSao < 1 || $soSao > 5) {
        throw new RuntimeException(
            "Vui lòng chọn từ 1 đến 5 sao!"
        );
    }

    if (mb_strlen($noiDung, 'UTF-8') > 1000) {
        throw new RuntimeException(
            "Nội dung không được vượt quá 1000 ký tự!"
        );
    }

    // Kiểm tra khách hàng đã mua sản phẩm
    $cauLenh = $ketNoi->prepare(
        "SELECT dh.id
         FROM don_hang dh
         JOIN chi_tiet_don_hang ct
            ON dh.id = ct.donHang_id
         JOIN bien_the bt
            ON ct.bienThe_id = bt.id
         WHERE dh.khachHang_id = ?
           AND bt.sanPham_id = ?
           AND dh.trangThai = 'HoanThanh'
         LIMIT 1"
    );

    $cauLenh->execute([
        $khachHang_id,
        $sanPham_id
    ]);

    if (!$cauLenh->fetch()) {
        throw new RuntimeException(
            "Bạn chỉ được đánh giá sản phẩm đã mua và nhận hàng thành công!"
        );
    }

    // Tìm đánh giá cũ: nếu đã có thì cập nhật, chưa có thì thêm mới.
    $cauLenh = $ketNoi->prepare(
        "SELECT id
         FROM danh_gia
         WHERE khachHang_id = ?
           AND sanPham_id = ?
         LIMIT 1"
    );

    $cauLenh->execute([
        $khachHang_id,
        $sanPham_id
    ]);

    $danhGiaCu = $cauLenh->fetch();

    if ($danhGiaCu) {
        $cauLenh = $ketNoi->prepare(
            "UPDATE danh_gia
             SET soSao = ?,
                 noiDung = ?,
                 ngayDanhGia = NOW(),
                 trangThai = 1
             WHERE id = ?
               AND khachHang_id = ?
               AND sanPham_id = ?"
        );

        $cauLenh->execute([
            $soSao,
            $noiDung,
            $danhGiaCu['id'],
            $khachHang_id,
            $sanPham_id
        ]);

        $thongBaoThanhCong = "Cập nhật đánh giá thành công!";
    } else {
        $cauLenh = $ketNoi->prepare(
            "INSERT INTO danh_gia
                (
                    khachHang_id,
                    sanPham_id,
                    soSao,
                    noiDung,
                    ngayDanhGia,
                    trangThai
                )
             VALUES (?, ?, ?, ?, NOW(), 1)"
        );

        $cauLenh->execute([
            $khachHang_id,
            $sanPham_id,
            $soSao,
            $noiDung
        ]);

        $thongBaoThanhCong = "Đánh giá sản phẩm thành công!";
    }

    $ketNoi->commit();

    echo json_encode([
        'thanhCong' => true,
        'thongBao' => $thongBaoThanhCong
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