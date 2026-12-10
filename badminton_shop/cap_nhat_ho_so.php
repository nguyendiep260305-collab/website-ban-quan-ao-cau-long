<?php
require_once __DIR__ . '/cau_hinh/phan_quyen.php';

kiemTraQuyen(['KhachHang']);

date_default_timezone_set('Asia/Ho_Chi_Minh');

// Hàm thông báo và quay lại hồ sơ
function quayLai($thongBao, $loai = 'danger') {

    $_SESSION['thongBaoHoSo'] = $thongBao;
    $_SESSION['loaiThongBaoHoSo'] = $loai;

    header('Location: tai_khoan_cua_toi.php');
    exit();
}

// Kiểm tra phương thức gửi
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    quayLai('Yêu cầu không hợp lệ!');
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
    quayLai('Mã bảo mật không hợp lệ!');
}

// Lấy dữ liệu từ biểu mẫu
$duLieu = [];

foreach (['hoTen', 'email', 'sdt', 'ngaySinh'] as $truong) {

    $giaTri = $_POST[$truong] ?? '';

    if (!is_string($giaTri)) {
        quayLai('Dữ liệu không hợp lệ!');
    }

    $duLieu[$truong] = trim($giaTri);
}

$hoTen = $duLieu['hoTen'];
$email = $duLieu['email'];
$sdt = $duLieu['sdt'];
$ngaySinh = $duLieu['ngaySinh'];

$taiKhoan_id = (int)$_SESSION['taiKhoan_id'];

// ==============================
// KIỂM TRA THÔNG TIN
// ==============================

if ($hoTen === '' || $email === '' || $sdt === '') {

    quayLai('Vui lòng nhập đầy đủ thông tin!');
}

// Kiểm tra họ tên
if (mb_strlen($hoTen) > 100) {

    quayLai('Họ tên không được vượt quá 100 ký tự!');
}

// Kiểm tra email
if (
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    strlen($email) > 100
) {

    quayLai('Email không hợp lệ!');
}

// Kiểm tra số điện thoại
if (!preg_match('/^0[0-9]{9}$/', $sdt)) {

    quayLai('Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0!');
}

// Kiểm tra ngày sinh
if ($ngaySinh !== '') {

    $ngay = DateTime::createFromFormat(
        '!Y-m-d',
        $ngaySinh
    );

    if (
        !$ngay ||
        $ngay->format('Y-m-d') !== $ngaySinh ||
        $ngaySinh > date('Y-m-d') ||
        $ngaySinh < '1900-01-01'
    ) {

        quayLai('Ngày sinh không hợp lệ!');
    }

} else {

    $ngaySinh = null;
}

// ==============================
// CẬP NHẬT CƠ SỞ DỮ LIỆU
// ==============================

try {

    $ketNoi->beginTransaction();

    // Lấy hồ sơ của khách hàng đang đăng nhập
    $cauLenh = $ketNoi->prepare("
        SELECT id
        FROM khach_hang
        WHERE taiKhoan_id = ?
        AND trangThai = 1
        FOR UPDATE
    ");

    $cauLenh->execute([$taiKhoan_id]);

    $khachHang = $cauLenh->fetch();

    if (!$khachHang) {

        $ketNoi->rollBack();

        quayLai('Không tìm thấy thông tin khách hàng!');
    }

    $khachHang_id = (int)$khachHang['id'];

    // Kiểm tra email đã được người khác sử dụng
    $cauLenh = $ketNoi->prepare("
        SELECT id
        FROM khach_hang
        WHERE email = ?
        AND id != ?
        LIMIT 1
    ");

    $cauLenh->execute([
        $email,
        $khachHang_id
    ]);

    if ($cauLenh->fetch()) {

        $ketNoi->rollBack();

        quayLai('Email này đã được tài khoản khác sử dụng!');
    }

    // Cập nhật hồ sơ cá nhân
    $cauLenh = $ketNoi->prepare("
        UPDATE khach_hang
        SET
            hoTen = ?,
            email = ?,
            sdt = ?,
            ngaySinh = ?
        WHERE id = ?
        AND taiKhoan_id = ?
        AND trangThai = 1
    ");

    $cauLenh->execute([
        $hoTen,
        $email,
        $sdt,
        $ngaySinh,
        $khachHang_id,
        $taiKhoan_id
    ]);

    $ketNoi->commit();

    quayLai(
        'Cập nhật thông tin cá nhân thành công!',
        'success'
    );

} catch (PDOException $e) {

    if ($ketNoi->inTransaction()) {

        $ketNoi->rollBack();
    }

    if (($e->errorInfo[1] ?? 0) == 1062) {

        quayLai('Email đã được sử dụng!');
    }

    error_log($e->getMessage());

    quayLai('Có lỗi xảy ra khi cập nhật thông tin!');

} catch (Throwable $e) {

    if ($ketNoi->inTransaction()) {

        $ketNoi->rollBack();
    }

    error_log($e->getMessage());

    quayLai('Có lỗi xảy ra. Vui lòng thử lại!');
}