
<?php
require_once __DIR__ . '/cau_hinh/ket_noi.php';

session_start();

if (empty($_SESSION['maBaoMat'])) {
    $_SESSION['maBaoMat'] = bin2hex(random_bytes(32));
}

$thongBao = "";
$thanhCong = false;

$hoTen = "";
$tenDangNhap = "";
$email = "";
$sdt = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $hoTen = trim($_POST['hoTen'] ?? '');
    $tenDangNhap = trim($_POST['tenDangNhap'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $sdt = trim($_POST['sdt'] ?? '');
    $matKhau = $_POST['matKhau'] ?? '';
    $xacNhanMatKhau = $_POST['xacNhanMatKhau'] ?? '';

    // Kiểm tra mã bảo mật
    if (!hash_equals($_SESSION['maBaoMat'], $_POST['maBaoMat'] ?? '')) {
        $thongBao = "Yêu cầu không hợp lệ!";

    } elseif (
        $hoTen === "" ||
        $tenDangNhap === "" ||
        $email === "" ||
        $sdt === "" ||
        $matKhau === "" ||
        $xacNhanMatKhau === ""
    ) {
        $thongBao = "Vui lòng nhập đầy đủ thông tin!";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $thongBao = "Email không hợp lệ!";

    } elseif (!preg_match('/^0[0-9]{9}$/', $sdt)) {
        $thongBao = "Số điện thoại phải có 10 chữ số!";

    } elseif (strlen($matKhau) < 8 || strlen($matKhau) > 72) {
        $thongBao = "Mật khẩu phải từ 8 đến 72 byte!";

    } elseif ($matKhau !== $xacNhanMatKhau) {
        $thongBao = "Mật khẩu xác nhận không khớp!";

    } else {

        try {
            // Kiểm tra tên đăng nhập
            $kiemTra = $ketNoi->prepare(
                "SELECT id FROM tai_khoan WHERE tenDangNhap = ?"
            );
            $kiemTra->execute([$tenDangNhap]);

            // Kiểm tra email
            $kiemTraEmail = $ketNoi->prepare(
                "SELECT id FROM khach_hang WHERE email = ?"
            );
            $kiemTraEmail->execute([$email]);

            if ($kiemTra->fetch()) {
                $thongBao = "Tên đăng nhập đã tồn tại!";

            } elseif ($kiemTraEmail->fetch()) {
                $thongBao = "Email đã được sử dụng!";

            } else {

                $ketNoi->beginTransaction();

                // Lấy vai trò khách hàng
                $cauLenh = $ketNoi->prepare(
                    "SELECT id FROM vai_tro WHERE tenVaiTro = ?"
                );

                $cauLenh->execute(['KhachHang']);
                $vaiTro = $cauLenh->fetchColumn();

                if (!$vaiTro) {
                    throw new Exception("Không tìm thấy vai trò khách hàng!");
                }

                // Mã hóa mật khẩu
                $matKhauMaHoa = password_hash(
                    $matKhau,
                    PASSWORD_DEFAULT
                );

                // Thêm tài khoản
                $themTaiKhoan = $ketNoi->prepare(
                    "INSERT INTO tai_khoan
                    (tenDangNhap, matKhau, vaiTro_id, trangThai)
                    VALUES (?, ?, ?, 1)"
                );

                $themTaiKhoan->execute([
                    $tenDangNhap,
                    $matKhauMaHoa,
                    $vaiTro
                ]);

                $taiKhoanId = $ketNoi->lastInsertId();

                // Thêm thông tin khách hàng
                $themKhachHang = $ketNoi->prepare(
                    "INSERT INTO khach_hang
                    (taiKhoan_id, hoTen, sdt, email, trangThai)
                    VALUES (?, ?, ?, ?, 1)"
                );

                $themKhachHang->execute([
                    $taiKhoanId,
                    $hoTen,
                    $sdt,
                    $email
                ]);

                $ketNoi->commit();

                $thanhCong = true;
                $thongBao = "Đăng ký tài khoản thành công!";

                // Xóa mã bảo mật cũ và tạo mã mới
                $_SESSION['maBaoMat'] = bin2hex(random_bytes(32));
            }
        } catch (Exception $e) {

            if ($ketNoi->inTransaction()) {
                $ketNoi->rollBack();
            }

            $thongBao = "Đăng ký thất bại. Vui lòng thử lại!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Đăng ký - Badminton Shop</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    min-height: 100vh;
    font-family: Arial, sans-serif;

    background:
        radial-gradient(circle at 10% 20%, #126444, transparent 35%),
        radial-gradient(circle at 90% 80%, #104c34, transparent 35%),
        #041b14;

    color: white;
}

/* HEADER */

.navbar {
    height: 75px;
    padding: 0 5%;
    background: rgba(0, 0, 0, 0.3);
    border-bottom: 1px solid rgba(181,255,92,.35);
}

.logo {
    color: white;
    font-size: 25px;
    font-weight: 900;
    text-decoration: none;
    font-style: italic;
}

.logo span {
    color: #b5ff35;
}

.logo i {
    color: #b5ff35;
    margin-right: 8px;
}

.home-btn {
    color: white;
    border: 2px solid #b5ff35;
    padding: 10px 22px;
    border-radius: 30px;
    text-decoration: none;
    transition: .3s;
}

.home-btn:hover {
    background: #b5ff35;
    color: #061b12;
}

/* MAIN */

.main {
    min-height: calc(100vh - 75px);
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 35px 20px;
}

.register-container {
    width: 1200px;
    max-width: 100%;
    min-height: 730px;

    display: grid;
    grid-template-columns: 1fr 1fr;

    border: 1px solid rgba(181,255,92,.35);
    border-radius: 25px;
    overflow: hidden;

    background: rgba(255,255,255,.04);

    box-shadow: 0 20px 70px rgba(0,0,0,.5);
}

/* BÊN TRÁI */

.left-panel {
    padding: 50px 40px;

    display: flex;
    flex-direction: column;
    justify-content: center;

    background:
        linear-gradient(
            180deg,
            rgba(0,25,17,.12),
            rgba(0,25,17,.94)
        ),
        url('https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?w=1200')
        center / cover;
}

.left-panel .small-title {
    color: #b5ff35;
    font-weight: bold;
    letter-spacing: 3px;
    font-size: 13px;
}

.left-panel h1 {
    font-size: 49px;
    font-weight: 900;
    line-height: 1.15;
    margin: 25px 0;
    font-style: italic;
}

.left-panel h1 span {
    color: #b5ff35;
}

.left-panel p {
    color: #e0eee5;
    line-height: 1.8;
    font-size: 16px;
}

.slogan {
    margin-top: 35px;
    padding: 20px;

    border-left: 4px solid #b5ff35;
    background: rgba(0,0,0,.3);

    color: #b5ff35;
    font-size: 17px;
    font-weight: bold;
}

/* BÊN PHẢI */

.right-panel {
    padding: 40px 42px;
    background: rgba(5, 35, 25, .88);
}

.form-heading {
    display: flex;
    align-items: center;
    gap: 18px;
    margin-bottom: 25px;
}

.form-heading i {
    font-size: 50px;
    color: #b5ff35;
}

.form-heading h2 {
    color: white;
    font-size: 30px;
    font-weight: 900;
    margin: 0;
}

.form-heading p {
    color: #b5c9bc;
    margin: 5px 0 0;
}

/* INPUT */

.form-label {
    font-weight: bold;
    font-size: 14px;
    color: #f0f7f1;
    margin-bottom: 7px;
}

.input-group {
    background: rgba(255,255,255,.07);
    border: 1px solid #678575;
    border-radius: 13px;
    overflow: hidden;
    margin-bottom: 15px;
    transition: .3s;
}

.input-group:focus-within {
    border-color: #b5ff35;
    box-shadow: 0 0 12px rgba(181,255,53,.18);
}

.input-group-text {
    background: transparent;
    border: none;
    color: white;
    padding-left: 17px;
    font-size: 19px;
}

.form-control {
    background: transparent !important;
    color: white !important;
    border: none !important;
    height: 48px;
    box-shadow: none !important;
}

.form-control::placeholder {
    color: #a8b9af;
}

.eye-btn {
    border: none;
    background: transparent;
    color: #b5ff35;
    padding: 0 17px;
    font-size: 18px;
}

/* CHECKBOX */

.form-check {
    margin: 5px 0 20px;
}

.form-check-input {
    background-color: transparent;
    border-color: #b5ff35;
}

.form-check-input:checked {
    background-color: #b5ff35;
    border-color: #b5ff35;
}

.form-check-label {
    color: white;
}

/* BUTTON */

.btn-register {
    width: 100%;
    height: 55px;

    border: none;
    border-radius: 12px;

    background: linear-gradient(90deg, #a4f52e, #c9ff51);

    color: #092014;
    font-size: 17px;
    font-weight: 900;
    letter-spacing: 1px;

    transition: .3s;
}

.btn-register:hover {
    background: white;
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(181,255,53,.25);
}

/* LOGIN */

.login-text {
    text-align: center;
    margin-top: 23px;
    color: #d1ded5;
}

.login-text a {
    color: #b5ff35;
    font-weight: bold;
    text-decoration: none;
}

.login-text a:hover {
    text-decoration: underline;
}

.back-home {
    display: block;
    width: 230px;
    margin: 22px auto 0;

    padding: 11px;
    text-align: center;

    border: 1px solid #91b4a0;
    border-radius: 30px;

    color: white;
    text-decoration: none;
    transition: .3s;
}

.back-home:hover {
    background: #b5ff35;
    color: #092014;
}

/* THÀNH CÔNG */

.success-box {
    text-align: center;
    padding: 90px 10px;
}

.success-box .success-icon {
    font-size: 85px;
    color: #b5ff35;
}

.success-box h2 {
    font-weight: 900;
    color: #b5ff35;
    margin-top: 20px;
}

.success-box p {
    color: #d1ded5;
    line-height: 1.8;
}

.btn-login {
    display: block;
    background: linear-gradient(90deg, #a4f52e, #c9ff51);
    color: #092014;
    padding: 16px;
    border-radius: 12px;
    font-weight: 900;
    text-decoration: none;
    margin-top: 30px;
}

.btn-login:hover {
    background: white;
    color: #092014;
}

/* MOBILE */

@media(max-width: 850px) {

    .register-container {
        grid-template-columns: 1fr;
    }

    .left-panel {
        min-height: 350px;
    }

    .left-panel h1 {
        font-size: 38px;
    }

    .right-panel {
        padding: 35px 25px;
    }
}

@media(max-width: 480px) {

    .navbar {
        padding: 0 15px;
    }

    .logo {
        font-size: 18px;
    }

    .home-btn {
        padding: 8px 12px;
        font-size: 13px;
    }

    .left-panel h1 {
        font-size: 32px;
    }

    .form-heading h2 {
        font-size: 24px;
    }
}

</style>
</head>

<body>

<!-- HEADER -->

<nav class="navbar">
    <div class="container-fluid d-flex justify-content-between align-items-center">

        <a href="index.php" class="logo">
            <i class="bi bi-dribbble"></i>
            BADMINTON <span>SHOP</span>
        </a>

        <a href="index.php" class="home-btn">
            <i class="bi bi-house-fill"></i>
            Trang chủ
        </a>

    </div>
</nav>

<!-- NỘI DUNG -->

<div class="main">

<div class="register-container">

    <!-- CỘT TRÁI -->

    <div class="left-panel">

        <div class="small-title">
            WELCOME TO BADMINTON SHOP
        </div>

        <h1>
            CHINH PHỤC<br>
            <span>ĐAM MÊ</span><br>
            CẦU LÔNG
        </h1>

        <p>
            Đồng hành cùng bạn trên mọi sân đấu.
            Khám phá những sản phẩm cầu lông chất lượng
            và trải nghiệm mua sắm tuyệt vời.
        </p>

        <div class="slogan">
            <i class="bi bi-trophy-fill"></i>
            Năng lượng mỗi ngày – Bứt phá mọi giới hạn!
        </div>

    </div>

    <!-- CỘT PHẢI -->

    <div class="right-panel">

        <?php if ($thanhCong): ?>

            <div class="success-box">

                <i class="bi bi-check-circle-fill success-icon"></i>

                <h2>ĐĂNG KÝ THÀNH CÔNG!</h2>

                <p>
                    Chúc mừng bạn đã trở thành thành viên
                    của Badminton Shop.
                    Hãy đăng nhập để bắt đầu mua sắm.
                </p>

                <a href="dang_nhap.php" class="btn-login">
                    <i class="bi bi-box-arrow-in-right"></i>
                    ĐĂNG NHẬP NGAY
                </a>

                <a href="index.php" class="back-home">
                    <i class="bi bi-house-fill"></i>
                    Quay về trang chủ
                </a>

            </div>

        <?php else: ?>

            <div class="form-heading">

                <i class="bi bi-person-fill-add"></i>

                <div>
                    <h2>TẠO TÀI KHOẢN</h2>
                    <p>Đăng ký ngay để bắt đầu mua sắm!</p>
                </div>

            </div>

            <?php if ($thongBao !== ""): ?>

                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <?php echo htmlspecialchars($thongBao); ?>
                </div>

            <?php endif; ?>

            <form method="POST">

                <input type="hidden"
                       name="maBaoMat"
                       value="<?php echo htmlspecialchars($_SESSION['maBaoMat']); ?>">

                <!-- HỌ TÊN -->

                <label class="form-label">Họ và tên</label>

                <div class="input-group">
                    <span class="input-group-text">
                        <i class="bi bi-person-fill"></i>
                    </span>

                    <input type="text"
                           name="hoTen"
                           class="form-control"
                           placeholder="Nhập họ và tên"
                           maxlength="100"
                           value="<?php echo htmlspecialchars($hoTen); ?>"
                           required>
                </div>

                <!-- TÊN ĐĂNG NHẬP -->

                <label class="form-label">Tên đăng nhập</label>

                <div class="input-group">
                    <span class="input-group-text">
                        <i class="bi bi-person-badge-fill"></i>
                    </span>

                    <input type="text"
                           name="tenDangNhap"
                           class="form-control"
                           placeholder="Nhập tên đăng nhập"
                           maxlength="100"
                           value="<?php echo htmlspecialchars($tenDangNhap); ?>"
                           required>
                </div>

                <!-- EMAIL -->

                <label class="form-label">Email</label>

                <div class="input-group">
                    <span class="input-group-text">
                        <i class="bi bi-envelope-fill"></i>
                    </span>

                    <input type="email"
                           name="email"
                           class="form-control"
                           placeholder="example@gmail.com"
                           maxlength="100"
                           value="<?php echo htmlspecialchars($email); ?>"
                           required>
                </div>

                <!-- SỐ ĐIỆN THOẠI -->

                <label class="form-label">Số điện thoại</label>

                <div class="input-group">
                    <span class="input-group-text">
                        <i class="bi bi-telephone-fill"></i>
                    </span>

                    <input type="tel"
                           name="sdt"
                           class="form-control"
                           placeholder="Nhập số điện thoại"
                           maxlength="10"
                           value="<?php echo htmlspecialchars($sdt); ?>"
                           required>
                </div>

                <!-- MẬT KHẨU -->

                <label class="form-label">Mật khẩu</label>

                <div class="input-group">

                    <span class="input-group-text">
                        <i class="bi bi-lock-fill"></i>
                    </span>

                    <input type="password"
                           name="matKhau"
                           id="matKhau"
                           class="form-control"
                           placeholder="Tối thiểu 8 ký tự"
                           minlength="8"
                           maxlength="72"
                           required>

                    <button type="button"
                            class="eye-btn"
                            onclick="togglePassword('matKhau', this)">
                        <i class="bi bi-eye-fill"></i>
                    </button>

                </div>

                <!-- XÁC NHẬN MẬT KHẨU -->

                <label class="form-label">Xác nhận mật khẩu</label>

                <div class="input-group">

                    <span class="input-group-text">
                        <i class="bi bi-shield-lock-fill"></i>
                    </span>

                    <input type="password"
                           name="xacNhanMatKhau"
                           id="xacNhanMatKhau"
                           class="form-control"
                           placeholder="Nhập lại mật khẩu"
                           required>

                    <button type="button"
                            class="eye-btn"
                            onclick="togglePassword('xacNhanMatKhau', this)">
                        <i class="bi bi-eye-fill"></i>
                    </button>

                </div>

                <!-- HIỆN MẬT KHẨU -->

                <div class="form-check">

                    <input type="checkbox"
                           class="form-check-input"
                           id="hienMatKhau"
                           onchange="toggleAllPassword(this)">

                    <label class="form-check-label"
                           for="hienMatKhau">
                        Hiện mật khẩu
                    </label>

                </div>

                <!-- NÚT ĐĂNG KÝ -->

                <button type="submit" class="btn-register">

                    <i class="bi bi-person-plus-fill"></i>
                    ĐĂNG KÝ NGAY
                    <i class="bi bi-arrow-right"></i>

                </button>

                <!-- ĐĂNG NHẬP -->

                <div class="login-text">
                    Bạn đã có tài khoản?
                    <a href="dang_nhap.php">
                        Đăng nhập ngay
                    </a>
                </div>

                <!-- TRANG CHỦ -->

                <a href="index.php" class="back-home">
                    <i class="bi bi-house-fill"></i>
                    Quay về trang chủ
                </a>

            </form>

        <?php endif; ?>

    </div>

</div>

</div>

<script>

// Hiện / ẩn từng mật khẩu
function togglePassword(id, button) {

    const input = document.getElementById(id);
    const icon = button.querySelector('i');

    if (input.type === "password") {
        input.type = "text";
        icon.classList.replace("bi-eye-fill", "bi-eye-slash-fill");
    } else {
        input.type = "password";
        icon.classList.replace("bi-eye-slash-fill", "bi-eye-fill");
    }
}

// Hiện / ẩn cả hai mật khẩu
function toggleAllPassword(checkbox) {

    const kieu = checkbox.checked ? "text" : "password";

    document.getElementById("matKhau").type = kieu;

    document.getElementById("xacNhanMatKhau").type = kieu;

    document.querySelectorAll(".eye-btn i").forEach(icon => {
        icon.classList.toggle("bi-eye-fill", !checkbox.checked);
        icon.classList.toggle("bi-eye-slash-fill", checkbox.checked);
    });
}

</script>

</body>
</html>
