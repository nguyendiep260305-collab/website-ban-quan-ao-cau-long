<?php
require_once __DIR__ . '/cau_hinh/phan_quyen.php';

kiemTraQuyen(['KhachHang']);

if (empty($_SESSION['maBaoMat'])) {
    $_SESSION['maBaoMat'] = bin2hex(random_bytes(32));
}

function hienThi($giaTri) {
    return htmlspecialchars((string)$giaTri, ENT_QUOTES, 'UTF-8');
}

// Lấy thông tin khách hàng
$cauLenh = $ketNoi->prepare("
    SELECT
        kh.*,
        tk.tenDangNhap
    FROM khach_hang kh
    JOIN tai_khoan tk ON kh.taiKhoan_id = tk.id
    WHERE kh.taiKhoan_id = ?
    AND kh.trangThai = 1
");

$cauLenh->execute([$_SESSION['taiKhoan_id']]);

$khachHang = $cauLenh->fetch();

if (!$khachHang) {
    exit('Không tìm thấy thông tin khách hàng!');
}

$thongBao = $_SESSION['thongBaoHoSo'] ?? '';
$loaiThongBao = $_SESSION['loaiThongBaoHoSo'] ?? 'success';

unset(
    $_SESSION['thongBaoHoSo'],
    $_SESSION['loaiThongBaoHoSo']
);
?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Tài khoản của tôi - Badminton Shop</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
          rel="stylesheet">

    <style>

        body {
            background: #f6fbf7;
            font-family: Arial, sans-serif;
            color: #294b36;
        }

        .thanh-dau {
            background: linear-gradient(135deg, #6f987e, #8fbaa0);
            padding: 20px 0;
            color: white;
        }

        .logo {
            font-size: 25px;
            font-weight: bold;
            color: white;
            text-decoration: none;
        }

        .khung-menu {
            background: #ffffff;
            border: 1px solid #dcebe0;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 4px 15px #00000008;
        }

        .anh-dai-dien {
            width: 75px;
            height: 75px;
            background: #e6f2e9;
            color: #6f987e;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            flex-shrink: 0;
        }

        .menu-tai-khoan a,
        .nut-dang-xuat {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 13px;
            color: #444;
            text-decoration: none;
            border-radius: 8px;
            margin-bottom: 5px;
            transition: 0.2s;
        }

        .menu-tai-khoan a:hover,
        .menu-tai-khoan a.dang-chon,
        .nut-dang-xuat:hover {
            background: #e6f2e9;
            color: #6f987e;
        }

        .menu-tai-khoan i {
            font-size: 19px;
        }

        .nut-dang-xuat {
            width: 100%;
            border: none;
            background: transparent;
            text-align: left;
        }

        .khung-ho-so {
            background: #ffffff;
            border: 1px solid #dcebe0;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 15px #00000008;
        }

        .tieu-de {
            font-size: 25px;
            font-weight: bold;
            color: #294b36;
        }

        .form-control {
            min-height: 45px;
            border-radius: 8px;
        }

        .form-control:focus {
            border-color: #6f987e;
            box-shadow: 0 0 0 3px rgba(143, 186, 160, 0.2);
        }

        .nut-hong {
            background: #8fbaa0;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-weight: bold;
        }

        .nut-hong:hover {
            background: #6f987e;
            color: white;
        }

        .nhan-thong-tin {
            font-weight: 600;
            color: #555;
        }

        @media(max-width: 768px) {

            .khung-ho-so {
                padding: 20px;
            }

            .logo {
                font-size: 19px;
            }
        }

    </style>

</head>

<body>

<header class="thanh-dau">

    <div class="container d-flex
                justify-content-between
                align-items-center flex-wrap gap-3">

        <a href="index.php" class="logo">

            <i class="bi bi-bag-heart-fill"></i>
            BADMINTON SHOP

        </a>

        <div class="d-flex gap-3">

            <a href="index.php"
               class="text-white text-decoration-none">

                <i class="bi bi-house-door"></i>
                Trang chủ

            </a>

            <a href="gio_hang.php"
               class="text-white text-decoration-none">

                <i class="bi bi-cart3"></i>
                Giỏ hàng

            </a>

        </div>

    </div>

</header>

<main class="container py-4">

    <div class="text-muted mb-4">

        <a href="index.php"
           class="text-decoration-none text-secondary">

            Trang chủ

        </a>

        <i class="bi bi-chevron-right"></i>

        Tài khoản của tôi

    </div>

    <div class="row g-4">

        <!-- MENU BÊN TRÁI -->

        <div class="col-lg-3">

            <div class="khung-menu">

                <div class="d-flex align-items-center gap-3">

                    <div class="anh-dai-dien">

                        <i class="bi bi-person-fill"></i>

                    </div>

                    <div class="overflow-hidden">

                        <div class="fw-bold text-break">

                            <?= hienThi($khachHang['hoTen']) ?>

                        </div>

                        <small class="text-muted">

                            <i class="bi bi-pencil"></i>
                            Sửa hồ sơ

                        </small>

                    </div>

                </div>

                <hr>

                <div class="menu-tai-khoan">

                    <a href="tai_khoan_cua_toi.php"
                       class="dang-chon">

                        <i class="bi bi-person-circle"></i>
                        Hồ sơ cá nhân

                    </a>

                    <a href="dia_chi.php">

                        <i class="bi bi-geo-alt"></i>
                        Địa chỉ nhận hàng

                    </a>

                    <a href="doi_mat_khau.php">

                        <i class="bi bi-shield-lock"></i>
                        Đổi mật khẩu

                    </a>

                    <a href="don_hang_cua_toi.php">

                        <i class="bi bi-receipt"></i>
                        Đơn mua

                    </a>

                    <a href="yeu_thich.php">

                        <i class="bi bi-heart"></i>
                        Sản phẩm yêu thích

                    </a>

                    <a href="gio_hang.php">

                        <i class="bi bi-cart3"></i>
                        Giỏ hàng

                    </a>

                    <hr>

                    <form action="dang_xuat.php" method="POST">

                        <input type="hidden"
                               name="maBaoMat"
                               value="<?= hienThi($_SESSION['maBaoMat']) ?>">

                        <button type="submit"
                                class="nut-dang-xuat text-danger">

                            <i class="bi bi-box-arrow-right"></i>
                            Đăng xuất

                        </button>

                    </form>

                </div>

            </div>

        </div>

        <!-- HỒ SƠ CÁ NHÂN -->

        <div class="col-lg-9">

            <div class="khung-ho-so">

                <h3 class="tieu-de">

                    Hồ sơ của tôi

                </h3>

                <p class="text-muted">

                    Quản lý thông tin hồ sơ để bảo mật tài khoản

                </p>

                <hr class="mb-4">

                <?php if ($thongBao !== ''): ?>

                    <div class="alert alert-<?= hienThi($loaiThongBao) ?>">

                        <?= hienThi($thongBao) ?>

                    </div>

                <?php endif; ?>

                <form action="cap_nhat_ho_so.php"
                      method="POST">

                    <input type="hidden"
                           name="maBaoMat"
                           value="<?= hienThi($_SESSION['maBaoMat']) ?>">

                    <div class="row mb-4 align-items-center">

                        <label class="col-md-3 nhan-thong-tin">

                            Tên đăng nhập

                        </label>

                        <div class="col-md-8">

                            <input type="text"
                                   class="form-control bg-light"
                                   value="<?= hienThi($khachHang['tenDangNhap']) ?>"
                                   readonly>

                            <small class="text-muted">

                                Không thể thay đổi tên đăng nhập.

                            </small>

                        </div>

                    </div>

                    <div class="row mb-4 align-items-center">

                        <label for="hoTen"
                               class="col-md-3 nhan-thong-tin">

                            Họ và tên

                        </label>

                        <div class="col-md-8">

                            <input type="text"
                                   id="hoTen"
                                   name="hoTen"
                                   class="form-control"
                                   maxlength="100"
                                   value="<?= hienThi($khachHang['hoTen']) ?>"
                                   required>

                        </div>

                    </div>

                    <div class="row mb-4 align-items-center">

                        <label for="email"
                               class="col-md-3 nhan-thong-tin">

                            Email

                        </label>

                        <div class="col-md-8">

                            <input type="email"
                                   id="email"
                                   name="email"
                                   class="form-control"
                                   maxlength="100"
                                   value="<?= hienThi($khachHang['email']) ?>"
                                   required>

                        </div>

                    </div>

                    <div class="row mb-4 align-items-center">

                        <label for="sdt"
                               class="col-md-3 nhan-thong-tin">

                            Số điện thoại

                        </label>

                        <div class="col-md-8">

                            <input type="tel"
                                   id="sdt"
                                   name="sdt"
                                   class="form-control"
                                   pattern="0[0-9]{9}"
                                   maxlength="10"
                                   value="<?= hienThi($khachHang['sdt']) ?>"
                                   required>

                        </div>

                    </div>

                    <div class="row mb-4 align-items-center">

                        <label for="ngaySinh"
                               class="col-md-3 nhan-thong-tin">

                            Ngày sinh

                        </label>

                        <div class="col-md-8">

                            <input type="date"
                                   id="ngaySinh"
                                   name="ngaySinh"
                                   class="form-control"
                                   max="<?= date('Y-m-d') ?>"
                                   value="<?= hienThi($khachHang['ngaySinh'] ?? '') ?>">

                        </div>

                    </div>

                    <div class="row">

                        <div class="offset-md-3 col-md-8">

                            <button type="submit"
                                    class="nut-hong">

                                <i class="bi bi-check-circle"></i>
                                Lưu thay đổi

                            </button>

                        </div>

                    </div>

                </form>

            </div>

        </div>

    </div>

</main>

<footer class="text-center text-muted py-4">

    © <?= date('Y') ?> Badminton Shop

</footer>

</body>
</html>