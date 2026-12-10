
<?php
session_start();
require_once __DIR__ . '/cau_hinh/ket_noi.php';

$thongBao = "";

if (empty($_SESSION['maBaoMat'])) {
    $_SESSION['maBaoMat'] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $tenDangNhap = trim($_POST['tenDangNhap'] ?? '');
    $matKhau = $_POST['matKhau'] ?? '';

    if (!hash_equals($_SESSION['maBaoMat'], $_POST['maBaoMat'] ?? '')) {
        $thongBao = "Yêu cầu không hợp lệ!";
    } elseif ($tenDangNhap === "" || $matKhau === "") {
        $thongBao = "Vui lòng nhập đầy đủ thông tin!";
    } else {
        $cauLenh = $ketNoi->prepare(
            "SELECT tk.*, vt.tenVaiTro
             FROM tai_khoan tk
             INNER JOIN vai_tro vt ON tk.vaiTro_id = vt.id
             WHERE tk.tenDangNhap = ?"
        );

        $cauLenh->execute([$tenDangNhap]);
        $taiKhoan = $cauLenh->fetch();

        if (!$taiKhoan || !password_verify($matKhau, $taiKhoan['matKhau'])) {
            $thongBao = "Sai tên đăng nhập hoặc mật khẩu!";
        } elseif ($taiKhoan['trangThai'] != 1) {
            $thongBao = "Tài khoản đã bị khóa!";
        } else {
            session_regenerate_id(true);

            $_SESSION['taiKhoan_id'] = $taiKhoan['id'];
            $_SESSION['tenDangNhap'] = $taiKhoan['tenDangNhap'];
            $_SESSION['vaiTro'] = $taiKhoan['tenVaiTro'];
            $_SESSION['phienBanDangNhap'] = (int)$taiKhoan['phienBanDangNhap'];

            if (
                $_SESSION['vaiTro'] === 'Admin' ||
                $_SESSION['vaiTro'] === 'NhanVien'
            ) {
                header("Location: quan_tri/index.php");
            } else {
                header("Location: index.php");
            }
            exit();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Đăng nhập - Badminton Shop</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Be Vietnam Pro', sans-serif;
            min-height: 100vh;
            margin: 0;
            background:
                radial-gradient(circle at 10% 20%, #d1fae5, transparent 35%),
                radial-gradient(circle at 90% 80%, #bbf7d0, transparent 35%),
                #f0fdf4;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 25px;
        }

        .login-wrapper {
            width: 100%;
            max-width: 1000px;
            min-height: 570px;
            background: white;
            border-radius: 25px;
            overflow: hidden;
            display: grid;
            grid-template-columns: 1fr 1fr;
            box-shadow: 0 25px 70px rgba(15, 70, 45, 0.15);
            animation: hienLen 0.7s ease;
        }

        @keyframes hienLen {
            from {
                opacity: 0;
                transform: translateY(25px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .banner {
            background:
                linear-gradient(145deg, rgba(5, 35, 25, .78), rgba(13, 80, 48, .55)),
                url('https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?auto=format&fit=crop&w=1200&q=85');

            background-size: cover;
            background-position: center;
            color: white;
            padding: 45px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 23px;
            font-weight: 800;
            letter-spacing: 1px;
        }

        .brand-icon {
            width: 48px;
            height: 48px;
            background: #a3e635;
            color: #14532d;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 14px;
            font-size: 23px;
        }

        .banner-content h1 {
            font-size: 39px;
            font-weight: 800;
            line-height: 1.3;
            margin-bottom: 18px;
        }

        .banner-content h1 span {
            color: #a3e635;
        }

        .banner-content p {
            color: #dcfce7;
            line-height: 1.8;
        }

        .banner-footer {
            color: #d1fae5;
            font-size: 12px;
        }

        .login-form {
            padding: 55px 48px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .login-title {
            font-size: 29px;
            font-weight: 800;
            color: #14532d;
            margin-bottom: 8px;
        }

        .login-subtitle {
            color: #94a3b8;
            font-size: 14px;
            margin-bottom: 35px;
        }

        .form-label {
            color: #334155;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 9px;
        }

        .input-group-custom {
            height: 52px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            display: flex;
            align-items: center;
            padding: 0 15px;
            margin-bottom: 22px;
            transition: .3s;
            background: #f8fafc;
        }

        .input-group-custom:focus-within {
            border-color: #16a34a;
            background: white;
            box-shadow: 0 0 0 4px rgba(22, 163, 74, .1);
        }

        .input-group-custom i {
            color: #94a3b8;
            width: 22px;
        }

        .input-group-custom input {
            border: none;
            outline: none;
            background: transparent;
            width: 100%;
            height: 100%;
            padding-left: 8px;
            color: #1e293b;
            font-size: 13px;
        }

        .input-group-custom input::placeholder {
            color: #a1a1aa;
        }

        .show-password {
            cursor: pointer;
            color: #94a3b8;
        }

        .show-password:hover {
            color: #16a34a;
        }

        .remember {
            font-size: 13px;
            color: #64748b;
            margin-top: -8px;
            margin-bottom: 25px;
        }

        .form-check-input:checked {
            background-color: #16a34a;
            border-color: #16a34a;
        }

        .btn-login {
            height: 52px;
            border: none;
            border-radius: 12px;
            background: linear-gradient(135deg, #16a34a, #15803d);
            color: white;
            font-weight: 700;
            letter-spacing: .5px;
            transition: .3s;
            box-shadow: 0 8px 20px rgba(22, 163, 74, .2);
        }

        .btn-login:hover {
            background: linear-gradient(135deg, #15803d, #166534);
            transform: translateY(-2px);
            box-shadow: 0 12px 25px rgba(22, 163, 74, .3);
        }

        .register {
            text-align: center;
            font-size: 13px;
            color: #64748b;
            margin-top: 25px;
        }

        .register a {
            color: #16a34a;
            text-decoration: none;
            font-weight: 700;
        }

        .register a:hover {
            text-decoration: underline;
        }

        .back-home {
            text-align: center;
            margin-top: 20px;
        }

        .back-home a {
            color: #64748b;
            text-decoration: none;
            font-size: 13px;
            transition: .3s;
        }

        .back-home a:hover {
            color: #16a34a;
        }

        .alert {
            font-size: 13px;
            border-radius: 10px;
        }

        @media (max-width: 768px) {
            body {
                padding: 15px;
            }

            .login-wrapper {
                grid-template-columns: 1fr;
                max-width: 450px;
            }

            .banner {
                min-height: 210px;
                padding: 25px;
            }

            .banner-content h1 {
                font-size: 25px;
                margin-top: 35px;
            }

            .banner-footer {
                margin-top: 20px;
            }

            .login-form {
                padding: 35px 25px;
            }
        }
    </style>
</head>

<body>

<div class="login-wrapper">

    <!-- BANNER -->
    <div class="banner">

        <div class="brand">
            <div class="brand-icon">
                <i class="fa-solid fa-table-tennis-paddle-ball"></i>
            </div>
            BADMINTON SHOP
        </div>

        <div class="banner-content">
            <h1>
                CHINH PHỤC<br>
                MỌI <span>TRẬN ĐẤU</span>
            </h1>

            <p>
                Trang bị tốt – Phong độ đỉnh cao.<br>
                Đồng hành cùng bạn trên mọi sân cầu.
            </p>
        </div>

        <div class="banner-footer">
            <i class="fa-solid fa-shield-halved"></i>
            Chất lượng tạo nên sự khác biệt.
        </div>

    </div>

    <!-- LOGIN -->
    <div class="login-form">

        <h2 class="login-title">Chào mừng trở lại!</h2>

        <p class="login-subtitle">
            Đăng nhập để tiếp tục mua sắm tại Badminton Shop.
        </p>

        <?php if ($thongBao !== ""): ?>
            <div class="alert alert-danger">
                <i class="fa-solid fa-circle-exclamation"></i>
                <?php echo htmlspecialchars($thongBao); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <input type="hidden" name="maBaoMat"
                value="<?php echo htmlspecialchars($_SESSION['maBaoMat']); ?>">

            <label class="form-label">Tên đăng nhập</label>

            <div class="input-group-custom">
                <i class="fa-solid fa-user"></i>

                <input
                    type="text"
                    name="tenDangNhap"
                    placeholder="Nhập tên đăng nhập"
                    value="<?php echo htmlspecialchars($_POST['tenDangNhap'] ?? ''); ?>"
                    required>
            </div>

            <label class="form-label">Mật khẩu</label>

            <div class="input-group-custom">
                <i class="fa-solid fa-lock"></i>

                <input
                    type="password"
                    name="matKhau"
                    id="matKhau"
                    placeholder="Nhập mật khẩu"
                    required>

                <i class="fa-solid fa-eye show-password"
                   id="iconMatKhau"
                   onclick="doiHienThiMatKhau()"></i>
            </div>

            <div class="form-check remember">
                <input
                    type="checkbox"
                    class="form-check-input"
                    id="hienMatKhau"
                    onchange="doiHienThiMatKhau()">

                <label class="form-check-label" for="hienMatKhau">
                    Hiện mật khẩu
                </label>
            </div>

            <button type="submit" class="btn-login w-100">
                <i class="fa-solid fa-right-to-bracket me-2"></i>
                ĐĂNG NHẬP
            </button>

            <div class="register">
                Chưa có tài khoản?
                <a href="dang_ky.php">Đăng ký ngay</a>
            </div>

            <div class="back-home">
                <a href="index.php">
                    <i class="fa-solid fa-arrow-left me-1"></i>
                    Quay về trang chủ
                </a>
            </div>

        </form>

    </div>

</div>

<script>
    function doiHienThiMatKhau() {
        const matKhau = document.getElementById("matKhau");
        const hien = document.getElementById("hienMatKhau").checked;
        const icon = document.getElementById("iconMatKhau");

        matKhau.type = hien ? "text" : "password";

        icon.className = hien
            ? "fa-solid fa-eye-slash show-password"
            : "fa-solid fa-eye show-password";
    }
</script>

</body>
</html>
