<?php
require_once __DIR__ . '/cau_hinh/phan_quyen.php';

kiemTraQuyen(['KhachHang']);

if (empty($_SESSION['maBaoMat'])) {
    $_SESSION['maBaoMat'] = bin2hex(random_bytes(32));
}

function hienThi($giaTri) {
    return htmlspecialchars((string)$giaTri, ENT_QUOTES, 'UTF-8');
}

$loi = '';
$thanhCong = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $matKhauCu = $_POST['matKhauCu'] ?? '';
    $matKhauMoi = $_POST['matKhauMoi'] ?? '';
    $xacNhanMatKhau = $_POST['xacNhanMatKhau'] ?? '';

    if (
        !is_string($_POST['maBaoMat'] ?? null) ||
        !hash_equals(
            $_SESSION['maBaoMat'],
            $_POST['maBaoMat']
        )
    ) {

        $loi = 'Mã bảo mật không hợp lệ!';

    } elseif (
        !is_string($matKhauCu) ||
        !is_string($matKhauMoi) ||
        !is_string($xacNhanMatKhau)
    ) {

        $loi = 'Dữ liệu không hợp lệ!';

    } elseif (
        $matKhauCu === '' ||
        $matKhauMoi === '' ||
        $xacNhanMatKhau === ''
    ) {

        $loi = 'Vui lòng nhập đầy đủ thông tin!';

    } elseif (
        strlen($matKhauMoi) < 8 ||
        strlen($matKhauMoi) > 72
    ) {

        $loi = 'Mật khẩu mới phải có độ dài từ 8 đến 72 byte!';

    } elseif ($matKhauMoi !== $xacNhanMatKhau) {

        $loi = 'Xác nhận mật khẩu mới không khớp!';

    } else {

        try {

            $ketNoi->beginTransaction();

            // Lấy tài khoản đang đăng nhập
            $cauLenh = $ketNoi->prepare("
                SELECT tk.*
                FROM tai_khoan tk
                JOIN vai_tro vt
                    ON tk.vaiTro_id = vt.id
                WHERE tk.id = ?
                AND tk.trangThai = 1
                AND vt.tenVaiTro = 'KhachHang'
                FOR UPDATE
            ");

            $cauLenh->execute([
                $_SESSION['taiKhoan_id']
            ]);

            $taiKhoan = $cauLenh->fetch();

            if (
                !$taiKhoan ||
                (int)$taiKhoan['phienBanDangNhap'] !==
                (int)$_SESSION['phienBanDangNhap']
            ) {

                throw new RuntimeException(
                    'Phiên đăng nhập không còn hợp lệ!'
                );
            }

            // Kiểm tra mật khẩu hiện tại
            if (!password_verify(
                $matKhauCu,
                $taiKhoan['matKhau']
            )) {

                throw new RuntimeException(
                    'Mật khẩu hiện tại không chính xác!'
                );
            }

            // Không cho dùng lại mật khẩu hiện tại
            if (password_verify(
                $matKhauMoi,
                $taiKhoan['matKhau']
            )) {

                throw new RuntimeException(
                    'Mật khẩu mới phải khác mật khẩu hiện tại!'
                );
            }

            // Mã hóa mật khẩu mới
            $matKhauMaHoa = password_hash(
                $matKhauMoi,
                PASSWORD_DEFAULT
            );

            // Cập nhật mật khẩu và thu hồi phiên cũ
            $cauLenh = $ketNoi->prepare("
                UPDATE tai_khoan
                SET matKhau = ?,
                    phienBanDangNhap =
                    phienBanDangNhap + 1
                WHERE id = ?
            ");

            $cauLenh->execute([
                $matKhauMaHoa,
                $_SESSION['taiKhoan_id']
            ]);

            $ketNoi->commit();

            // Xóa phiên đăng nhập hiện tại
            $_SESSION = [];

            if (ini_get('session.use_cookies')) {

                $thamSo = session_get_cookie_params();

                setcookie(
                    session_name(),
                    '',
                    time() - 42000,
                    $thamSo['path'],
                    $thamSo['domain'],
                    $thamSo['secure'],
                    $thamSo['httponly']
                );
            }

            session_destroy();

            $thanhCong = true;

        } catch (PDOException $e) {

            if ($ketNoi->inTransaction()) {
                $ketNoi->rollBack();
            }

            error_log($e->getMessage());

            $loi = 'Có lỗi xảy ra khi đổi mật khẩu!';

        } catch (RuntimeException $e) {

            if ($ketNoi->inTransaction()) {
                $ketNoi->rollBack();
            }

            $loi = $e->getMessage();

        } catch (Throwable $e) {

            if ($ketNoi->inTransaction()) {
                $ketNoi->rollBack();
            }

            error_log($e->getMessage());

            $loi = 'Có lỗi xảy ra. Vui lòng thử lại!';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Đổi mật khẩu - Badminton Shop</title>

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
            background: linear-gradient(
                135deg, #6f987e, #8fbaa0
            );
            color: white;
            padding: 20px 0;
        }

        .logo {
            color: white;
            font-size: 25px;
            font-weight: bold;
            text-decoration: none;
        }

        .khung-doi-mat-khau {
            background: white;
            max-width: 650px;
            margin: 45px auto;
            padding: 35px;
            border-radius: 18px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.06);
        }

        .bieu-tuong-khoa {
            width: 85px;
            height: 85px;
            border-radius: 50%;
            background: #e6f2e9;
            color: #8fbaa0;
            font-size: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }

        .tieu-de {
            color: #6f987e;
            font-weight: bold;
        }

        .form-control {
            min-height: 48px;
        }

        .form-control:focus {
            border-color: #8fbaa0;
            box-shadow: 0 0 0 3px #8fbaa01a;
        }

        .nut-hong {
            background: #8fbaa0;
            color: white;
            border: none;
            padding: 13px;
            border-radius: 8px;
            font-weight: bold;
        }

        .nut-hong:hover {
            background: #6f987e;
            color: white;
        }

        .nut-hien-mat-khau {
            border: 1px solid #dee2e6;
            background: white;
            color: #718777;
        }

        .ghi-chu {
            background: #f6fbf7;
            border-radius: 10px;
            padding: 15px;
            font-size: 14px;
        }

        @media(max-width: 768px) {

            .khung-doi-mat-khau {
                padding: 22px;
                margin: 25px auto;
            }

            .logo {
                font-size: 20px;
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

        <a href="index.php"
           class="text-white text-decoration-none">

            <i class="bi bi-house-door"></i>
            Trang chủ

        </a>

    </div>

</header>

<main class="container">

    <div class="khung-doi-mat-khau">

        <?php if ($thanhCong): ?>

            <div class="text-center">

                <i class="bi bi-check-circle-fill
                          text-success"
                   style="font-size: 75px"></i>

                <h3 class="text-success fw-bold mt-3">

                    Đổi mật khẩu thành công!

                </h3>

                <p class="text-muted">

                    Mật khẩu của bạn đã được cập nhật.
                    Vui lòng đăng nhập lại bằng mật khẩu mới.

                </p>

                <a href="dang_nhap.php"
                   class="btn nut-hong w-100">

                    Đăng nhập lại

                </a>

            </div>

        <?php else: ?>

            <div class="bieu-tuong-khoa">

                <i class="bi bi-shield-lock-fill"></i>

            </div>

            <h3 class="tieu-de text-center">

                Đổi mật khẩu

            </h3>

            <p class="text-muted text-center">

                Bảo vệ tài khoản của bạn bằng mật khẩu an toàn

            </p>

            <hr class="my-4">

            <?php if ($loi !== ''): ?>

                <div class="alert alert-danger">

                    <i class="bi bi-exclamation-circle"></i>

                    <?= hienThi($loi) ?>

                </div>

            <?php endif; ?>

            <form method="POST">

                <input type="hidden"
                       name="maBaoMat"
                       value="<?= hienThi($_SESSION['maBaoMat']) ?>">

                <div class="mb-4">

                    <label class="form-label fw-bold"
                           for="matKhauCu">

                        Mật khẩu hiện tại

                    </label>

                    <div class="input-group">

                        <input type="password"
                               name="matKhauCu"
                               id="matKhauCu"
                               class="form-control"
                               placeholder="Nhập mật khẩu hiện tại"
                               autocomplete="current-password"
                               required>

                        <button type="button"
                                class="btn nut-hien-mat-khau"
                                onclick="hienMatKhau('matKhauCu', this)"
                                aria-label="Hiện mật khẩu">

                            <i class="bi bi-eye"></i>

                        </button>

                    </div>

                </div>

                <div class="mb-4">

                    <label class="form-label fw-bold"
                           for="matKhauMoi">

                        Mật khẩu mới

                    </label>

                    <div class="input-group">

                        <input type="password"
                               name="matKhauMoi"
                               id="matKhauMoi"
                               class="form-control"
                               placeholder="Nhập mật khẩu mới"
                               autocomplete="new-password"
                               minlength="8"
                               maxlength="72"
                               required>

                        <button type="button"
                                class="btn nut-hien-mat-khau"
                                onclick="hienMatKhau('matKhauMoi', this)"
                                aria-label="Hiện mật khẩu">

                            <i class="bi bi-eye"></i>

                        </button>

                    </div>

                </div>

                <div class="mb-4">

                    <label class="form-label fw-bold"
                           for="xacNhanMatKhau">

                        Xác nhận mật khẩu mới

                    </label>

                    <div class="input-group">

                        <input type="password"
                               name="xacNhanMatKhau"
                               id="xacNhanMatKhau"
                               class="form-control"
                               placeholder="Nhập lại mật khẩu mới"
                               autocomplete="new-password"
                               required>

                        <button type="button"
                                class="btn nut-hien-mat-khau"
                                onclick="hienMatKhau('xacNhanMatKhau', this)"
                                aria-label="Hiện mật khẩu">

                            <i class="bi bi-eye"></i>

                        </button>

                    </div>

                </div>

                <div class="ghi-chu mb-4">

                    <strong class="text-danger">

                        <i class="bi bi-info-circle"></i>
                        Lưu ý bảo mật

                    </strong>

                    <ul class="mb-0 mt-2">

                        <li>Mật khẩu mới tối thiểu 8 ký tự.</li>

                        <li>Nên kết hợp chữ, số và ký tự đặc biệt.</li>

                        <li>Không sử dụng lại mật khẩu hiện tại.</li>

                        <li>
                            Sau khi đổi mật khẩu,
                            bạn cần đăng nhập lại.
                        </li>

                    </ul>

                </div>

                <button type="submit"
                        class="btn nut-hong w-100">

                    <i class="bi bi-shield-check"></i>
                    Xác nhận đổi mật khẩu

                </button>

                <a href="tai_khoan_cua_toi.php"
                   class="btn btn-outline-secondary
                          w-100 mt-3">

                    <i class="bi bi-arrow-left"></i>
                    Quay lại hồ sơ cá nhân

                </a>

            </form>

        <?php endif; ?>

    </div>

</main>

<footer class="text-center text-muted py-4">

    © <?= date('Y') ?> Badminton Shop

</footer>

<script>

function hienMatKhau(id, nut) {

    const oMatKhau = document.getElementById(id);
    const bieuTuong = nut.querySelector('i');

    if (oMatKhau.type === 'password') {

        oMatKhau.type = 'text';

        bieuTuong.className = 'bi bi-eye-slash';

        nut.setAttribute('aria-label', 'Ẩn mật khẩu');

    } else {

        oMatKhau.type = 'password';

        bieuTuong.className = 'bi bi-eye';

        nut.setAttribute('aria-label', 'Hiện mật khẩu');
    }
}

</script>

</body>
</html>