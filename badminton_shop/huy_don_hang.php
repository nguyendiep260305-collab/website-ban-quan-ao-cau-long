
<?php
require_once __DIR__ . '/cau_hinh/phan_quyen.php';

kiemTraQuyen(['KhachHang']);

// Kiểm tra phương thức gửi dữ liệu
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Phương thức không hợp lệ!');
}

// Kiểm tra mã bảo mật
$maBaoMat = $_POST['maBaoMat'] ?? '';

if (
    empty($_SESSION['maBaoMat'])
    || !is_string($maBaoMat)
    || !hash_equals($_SESSION['maBaoMat'], $maBaoMat)
) {
    http_response_code(403);
    exit('Mã bảo mật không hợp lệ!');
}

// Nhận dữ liệu
$id = filter_input(
    INPUT_POST,
    'id',
    FILTER_VALIDATE_INT
);

$lyDoHuy = $_POST['lyDoHuy'] ?? '';

if (!$id || $id <= 0) {
    exit('Mã đơn hàng không hợp lệ!');
}

try {

    if (!is_string($lyDoHuy)) {
        throw new RuntimeException(
            'Lý do hủy không hợp lệ!'
        );
    }

    $lyDoHuy = trim($lyDoHuy);

    if (
        $lyDoHuy === ''
        || mb_strlen($lyDoHuy) > 500
    ) {
        throw new RuntimeException(
            'Vui lòng nhập lý do hủy từ 1 đến 500 ký tự!'
        );
    }

    $ketNoi->beginTransaction();

    // Kiểm tra tài khoản khách hàng
    $cauLenh = $ketNoi->prepare("
        SELECT id
        FROM khach_hang
        WHERE taiKhoan_id = ?
        AND trangThai = 1
        FOR UPDATE
    ");

    $cauLenh->execute([
        $_SESSION['taiKhoan_id']
    ]);

    $khachHang = $cauLenh->fetch();

    if (!$khachHang) {
        throw new RuntimeException(
            'Không tìm thấy thông tin khách hàng!'
        );
    }

    // Kiểm tra quyền sở hữu đơn hàng
    $cauLenh = $ketNoi->prepare("
        SELECT *
        FROM don_hang
        WHERE id = ?
        AND khachHang_id = ?
        FOR UPDATE
    ");

    $cauLenh->execute([
        $id,
        $khachHang['id']
    ]);

    $donHang = $cauLenh->fetch();

    if (!$donHang) {
        throw new RuntimeException(
            'Không tìm thấy đơn hàng của bạn!'
        );
    }

    // Chỉ cho hủy đơn chờ xác nhận
    if ($donHang['trangThai'] !== 'ChoXacNhan') {
        throw new RuntimeException(
            'Đơn hàng không còn được phép hủy!'
        );
    }

    // Kiểm tra thanh toán
    $cauLenh = $ketNoi->prepare("
        SELECT *
        FROM thanh_toan
        WHERE donHang_id = ?
        FOR UPDATE
    ");

    $cauLenh->execute([$id]);
    $danhSachThanhToan = $cauLenh->fetchAll();

    if (empty($danhSachThanhToan)) {
        throw new RuntimeException(
            'Không tìm thấy thông tin thanh toán!'
        );
    }

    foreach ($danhSachThanhToan as $thanhToan) {

        if ($thanhToan['trangThai'] !== 'ChuaThanhToan') {
            throw new RuntimeException(
                'Đơn hàng cần xử lý thanh toán. Vui lòng liên hệ cửa hàng!'
            );
        }
    }

    // Kiểm tra vận chuyển
    $cauLenh = $ketNoi->prepare("
        SELECT *
        FROM van_chuyen
        WHERE donHang_id = ?
        FOR UPDATE
    ");

    $cauLenh->execute([$id]);
    $vanChuyen = $cauLenh->fetch();

    if (
        !$vanChuyen
        || $vanChuyen['trangThai'] !== 'ChoGiaoHang'
    ) {
        throw new RuntimeException(
            'Đơn hàng không còn được phép hủy!'
        );
    }

    // Lấy danh sách sản phẩm
    $cauLenh = $ketNoi->prepare("
        SELECT
            bienThe_id,
            SUM(soLuong) AS soLuong
        FROM chi_tiet_don_hang
        WHERE donHang_id = ?
        GROUP BY bienThe_id
        ORDER BY bienThe_id ASC
    ");

    $cauLenh->execute([$id]);
    $danhSachSanPham = $cauLenh->fetchAll();

    if (empty($danhSachSanPham)) {
        throw new RuntimeException(
            'Đơn hàng không có sản phẩm!'
        );
    }

    // Hoàn lại tồn kho
    foreach ($danhSachSanPham as $sp) {

        $bienThe_id = (int)$sp['bienThe_id'];
        $soLuong = (int)$sp['soLuong'];

        if ($soLuong <= 0) {
            throw new RuntimeException(
                'Số lượng sản phẩm không hợp lệ!'
            );
        }

        // Kiểm tra lịch sử xuất và hoàn kho
        $cauLenh = $ketNoi->prepare("
            SELECT
                COALESCE(SUM(
                    CASE
                        WHEN loaiGiaoDich = 'Xuat'
                        THEN soLuong
                        ELSE 0
                    END
                ), 0) AS daXuat,

                COALESCE(SUM(
                    CASE
                        WHEN loaiGiaoDich = 'HoanHang'
                        THEN soLuong
                        ELSE 0
                    END
                ), 0) AS daHoan

            FROM lich_su_kho
            WHERE donHang_id = ?
            AND bienThe_id = ?
        ");

        $cauLenh->execute([
            $id,
            $bienThe_id
        ]);

        $lichSu = $cauLenh->fetch();

        if (
            (int)$lichSu['daXuat'] !== $soLuong
            || (int)$lichSu['daHoan'] !== 0
        ) {
            throw new RuntimeException(
                'Lịch sử xuất kho không hợp lệ!'
            );
        }

        // Khóa dòng tồn kho
        $cauLenh = $ketNoi->prepare("
            SELECT *
            FROM kho_hang
            WHERE bienThe_id = ?
            FOR UPDATE
        ");

        $cauLenh->execute([$bienThe_id]);
        $khoHang = $cauLenh->fetch();

        if (!$khoHang) {
            throw new RuntimeException(
                'Không tìm thấy sản phẩm trong kho!'
            );
        }

        $tonTruoc = (int)$khoHang['soLuongTon'];
        $tonSau = $tonTruoc + $soLuong;

        // Cộng trả tồn kho
        $cauLenh = $ketNoi->prepare("
            UPDATE kho_hang
            SET soLuongTon = ?
            WHERE id = ?
        ");

        $cauLenh->execute([
            $tonSau,
            $khoHang['id']
        ]);

        if ($cauLenh->rowCount() !== 1) {
            throw new RuntimeException(
                'Không thể hoàn lại tồn kho!'
            );
        }

        // Lưu lịch sử kho
        $cauLenh = $ketNoi->prepare("
            INSERT INTO lich_su_kho (
                bienThe_id,
                taiKhoan_id,
                donHang_id,
                loaiGiaoDich,
                soLuong,
                tonTruoc,
                tonSau,
                ngayGiaoDich,
                ghiChu
            )
            VALUES (
                ?, ?, ?, 'HoanHang',
                ?, ?, ?, NOW(), ?
            )
        ");

        $cauLenh->execute([
            $bienThe_id,
            $_SESSION['taiKhoan_id'],
            $id,
            $soLuong,
            $tonTruoc,
            $tonSau,
            'Khách hàng hủy đơn ' . $donHang['maDonHang']
        ]);
    }

    // Hủy vận chuyển
    $cauLenh = $ketNoi->prepare("
        UPDATE van_chuyen
        SET trangThai = 'DaHuy'
        WHERE donHang_id = ?
        AND trangThai = 'ChoGiaoHang'
    ");

    $cauLenh->execute([$id]);

    if ($cauLenh->rowCount() !== 1) {
        throw new RuntimeException(
            'Không thể hủy vận chuyển!'
        );
    }

    // Cập nhật trạng thái đơn hàng
    $cauLenh = $ketNoi->prepare("
        UPDATE don_hang
        SET
            trangThai = 'DaHuy',
            lyDoHuy = ?
        WHERE id = ?
        AND khachHang_id = ?
        AND trangThai = 'ChoXacNhan'
    ");

    $cauLenh->execute([
        $lyDoHuy,
        $id,
        $khachHang['id']
    ]);

    if ($cauLenh->rowCount() !== 1) {
        throw new RuntimeException(
            'Không thể hủy đơn hàng!'
        );
    }

    $ketNoi->commit();

    $_SESSION['thongBaoHuyDon'] =
        'Bạn đã hủy đơn hàng thành công!';

    $_SESSION['loaiThongBaoHuyDon'] = 'success';

} catch (Throwable $e) {

    if ($ketNoi->inTransaction()) {
        $ketNoi->rollBack();
    }

    $_SESSION['thongBaoHuyDon'] =
        $e instanceof RuntimeException
        && !($e instanceof PDOException)
        ? $e->getMessage()
        : 'Có lỗi xảy ra khi hủy đơn hàng!';

    $_SESSION['loaiThongBaoHuyDon'] = 'danger';
}

header('Location: don_hang_cua_toi.php');

exit();
