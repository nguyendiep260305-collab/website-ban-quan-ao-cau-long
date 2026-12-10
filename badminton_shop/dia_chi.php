
<?php
require_once __DIR__ . '/cau_hinh/phan_quyen.php';

kiemTraQuyen(['KhachHang']);

if (empty($_SESSION['maBaoMat'])) {
    $_SESSION['maBaoMat'] = bin2hex(random_bytes(32));
}

function hienThi($giaTri) {
    return htmlspecialchars(
        (string)$giaTri,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Lấy thông tin khách hàng
$cauLenh = $ketNoi->prepare(
    "SELECT * FROM khach_hang
     WHERE taiKhoan_id = ?
       AND trangThai = 1"
);

$cauLenh->execute([$_SESSION['taiKhoan_id']]);

$khachHang = $cauLenh->fetch();

if (!$khachHang) {
    exit("Khách hàng không hợp lệ!");
}

// Lấy danh sách địa chỉ
$cauLenh = $ketNoi->prepare(
    "SELECT * FROM dia_chi
     WHERE khachHang_id = ?
     ORDER BY macDinh DESC, id DESC"
);

$cauLenh->execute([$khachHang['id']]);

$danhSachDiaChi = $cauLenh->fetchAll();

// Dữ liệu mặc định của biểu mẫu
$diaChiSua = [
    'id' => 0,
    'tenNguoiNhan' => $khachHang['hoTen'],
    'sdt' => $khachHang['sdt'],
    'tinhThanh' => '',
    'phuongXa' => '',
    'diaChiChiTiet' => '',
    'macDinh' => empty($danhSachDiaChi) ? 1 : 0
];

// Kiểm tra chế độ chỉnh sửa
$idSua = filter_input(
    INPUT_GET,
    'sua',
    FILTER_VALIDATE_INT
);

if ($idSua && $idSua > 0) {

    $cauLenh = $ketNoi->prepare(
        "SELECT * FROM dia_chi
         WHERE id = ?
           AND khachHang_id = ?"
    );

    $cauLenh->execute([
        $idSua,
        $khachHang['id']
    ]);

    $ketQua = $cauLenh->fetch();

    if (!$ketQua) {
        exit("Địa chỉ không tồn tại!");
    }

    $diaChiSua = $ketQua;
}

$thongBao = $_SESSION['thongBaoDiaChi'] ?? '';

$loaiThongBao =
    $_SESSION['loaiThongBaoDiaChi'] ?? 'success';

unset(
    $_SESSION['thongBaoDiaChi'],
    $_SESSION['loaiThongBaoDiaChi']
);
?>

<!DOCTYPE html>
<html lang="vi">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Địa chỉ nhận hàng - Badminton Shop</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <style>

        body {
            background: #f6fbf7;
            color: #294b36;
            font-family: Arial, sans-serif;
        }

        .dau-trang {
            background: #6f987e;
            padding: 20px 0;
        }

        .logo {
            color: white;
            font-size: 25px;
            font-weight: 900;
            font-style: italic;
            text-decoration: none;
        }

        .khung {
            background: white;
            padding: 25px;
            border-radius: 18px;
            box-shadow: 0 6px 25px rgba(0,0,0,.05);
        }

        .the-dia-chi {
            border: 1px solid #dcebe0;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
        }

        .dia-chi-mac-dinh {
            border: 2px solid #8fbaa0;
            background: #f6fbf7;
        }

        .nut-hong {
            background: #8fbaa0;
            color: white;
            border: none;
            padding: 14px;
            border-radius: 10px;
            font-weight: bold;
        }

        .nut-hong:hover {
            background: #6f987e;
            color: white;
        }

        .form-control {
            border-radius: 9px;
            padding: 12px;
        }

        .form-control:focus {
            border-color: #8fbaa0;
            box-shadow: 0 0 0 3px #e6f2e9;
        }

        .form-check-input:checked {
            background-color: #8fbaa0;
            border-color: #8fbaa0;
        }

        .chu-hong {
            color: #8fbaa0;
        }

        footer {
            background: #294b36;
            color: white;
            padding: 30px;
            margin-top: 60px;
        }

        @media (max-width: 768px) {

            .khung {
                padding: 15px;
            }

            .logo {
                font-size: 18px;
            }

        }

    </style>

</head>

<body>

<header class="dau-trang">

    <div class="container d-flex
                justify-content-between align-items-center">

        <a href="index.php" class="logo">

            BADMINTON SHOP

        </a>

        <a href="gio_hang.php"
           class="btn btn-outline-light">

            <i class="bi bi-cart3"></i>

            Giỏ hàng

        </a>

    </div>

</header>

<main class="container py-5">

    <div class="text-secondary mb-3">

        Trang chủ / Địa chỉ nhận hàng

    </div>

    <h1 class="fw-bold mb-4">

        <i class="bi bi-geo-alt-fill chu-hong"></i>

        Địa chỉ của tôi

    </h1>

    <?php if ($thongBao !== ''): ?>

        <div class="alert alert-<?=
            $loaiThongBao === 'danger'
                ? 'danger' : 'success'
        ?>">

            <?= hienThi($thongBao) ?>

        </div>

    <?php endif; ?>

    <div class="row g-4">

        <!-- Danh sách địa chỉ -->
        <div class="col-lg-7">

            <div class="khung">

                <h4 class="fw-bold mb-4">

                    Địa chỉ đã lưu

                </h4>

                <?php if (empty($danhSachDiaChi)): ?>

                    <div class="text-center py-5">

                        <i class="bi bi-geo-alt
                                  display-3 chu-hong"></i>

                        <h5 class="mt-3">

                            Bạn chưa có địa chỉ nhận hàng

                        </h5>

                        <p class="text-secondary">

                            Hãy thêm địa chỉ mới để mua hàng.

                        </p>

                    </div>

                <?php endif; ?>

                <?php foreach ($danhSachDiaChi as $dc): ?>

                    <div class="the-dia-chi <?=
                        $dc['macDinh']
                            ? 'dia-chi-mac-dinh' : ''
                    ?>">

                        <div class="d-flex
                                    justify-content-between
                                    align-items-center mb-3">

                            <strong>

                                <i class="bi bi-person chu-hong"></i>

                                <?= hienThi($dc['tenNguoiNhan']) ?>

                            </strong>

                            <?php if ($dc['macDinh']): ?>

                                <span class="badge bg-success">

                                    Mặc định

                                </span>

                            <?php endif; ?>

                        </div>

                        <p class="mb-2">

                            <i class="bi bi-telephone"></i>

                            <?= hienThi($dc['sdt']) ?>

                        </p>

                        <p class="text-secondary">

                            <i class="bi bi-geo-alt"></i>

                            <?= hienThi($dc['diaChiChiTiet']) ?>,

                            <?= hienThi($dc['phuongXa']) ?>,

                            <?= hienThi($dc['tinhThanh']) ?>

                        </p>

                        <hr>

                        <div class="d-flex flex-wrap gap-2">

                            <a href="dia_chi.php?sua=<?= (int)$dc['id'] ?>#bieuMau"
                               class="btn btn-outline-secondary btn-sm">

                                <i class="bi bi-pencil"></i>

                                Chỉnh sửa

                            </a>

                            <?php if (!$dc['macDinh']): ?>

                                <form method="POST"
                                      action="xu_ly_dia_chi.php">

                                    <input type="hidden"
                                           name="maBaoMat"
                                           value="<?= hienThi($_SESSION['maBaoMat']) ?>">

                                    <input type="hidden"
                                           name="id"
                                           value="<?= (int)$dc['id'] ?>">

                                    <button name="hanhDong"
                                            value="macDinh"
                                            class="btn btn-outline-success btn-sm">

                                        Đặt mặc định

                                    </button>

                                </form>

                            <?php endif; ?>

                            <form method="POST"
                                  action="xu_ly_dia_chi.php"
                                  onsubmit="return confirm('Bạn muốn xóa địa chỉ này?')">

                                <input type="hidden"
                                       name="maBaoMat"
                                       value="<?= hienThi($_SESSION['maBaoMat']) ?>">

                                <input type="hidden"
                                       name="id"
                                       value="<?= (int)$dc['id'] ?>">

                                <button name="hanhDong"
                                        value="xoa"
                                        class="btn btn-outline-danger btn-sm">

                                    <i class="bi bi-trash"></i>

                                    Xóa

                                </button>

                            </form>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        </div>

        <!-- Biểu mẫu địa chỉ -->
        <div class="col-lg-5" id="bieuMau">

            <div class="khung">

                <h4 class="fw-bold mb-4">

                    <?= $diaChiSua['id']
                        ? 'Chỉnh sửa địa chỉ'
                        : 'Thêm địa chỉ mới' ?>

                </h4>

                <form method="POST"
                      action="xu_ly_dia_chi.php">

                    <input type="hidden"
                           name="maBaoMat"
                           value="<?= hienThi($_SESSION['maBaoMat']) ?>">

                    <input type="hidden"
                           name="id"
                           value="<?= (int)$diaChiSua['id'] ?>">

                    <input type="hidden"
                           name="hanhDong"
                           value="luu">

                    <div class="mb-3">

                        <label class="form-label fw-bold">

                            Họ tên người nhận

                        </label>

                        <input type="text"
                               name="tenNguoiNhan"
                               class="form-control"
                               maxlength="100"
                               value="<?= hienThi($diaChiSua['tenNguoiNhan']) ?>"
                               required>

                    </div>

                    <div class="mb-3">

                        <label class="form-label fw-bold">

                            Số điện thoại

                        </label>

                        <input type="tel"
                               name="sdt"
                               class="form-control"
                               pattern="0[0-9]{9}"
                               maxlength="10"
                               value="<?= hienThi($diaChiSua['sdt']) ?>"
                               required>

                    </div>

                    <div class="mb-3">

                        <label class="form-label fw-bold">

                            Tỉnh / Thành phố

                        </label>

                        <input type="text"
                               name="tinhThanh"
                               class="form-control"
                               maxlength="100"
                               placeholder="Ví dụ: Thái Nguyên"
                               value="<?= hienThi($diaChiSua['tinhThanh']) ?>"
                               required>

                    </div>

                    <div class="mb-3">

                        <label class="form-label fw-bold">

                            Phường / Xã

                        </label>

                        <input type="text"
                               name="phuongXa"
                               class="form-control"
                               maxlength="100"
                               value="<?= hienThi($diaChiSua['phuongXa']) ?>"
                               required>

                    </div>

                    <div class="mb-3">

                        <label class="form-label fw-bold">

                            Địa chỉ chi tiết

                        </label>

                        <textarea name="diaChiChiTiet"
                                  class="form-control"
                                  rows="3"
                                  maxlength="255"
                                  placeholder="Số nhà, tên đường..."
                                  required><?= hienThi($diaChiSua['diaChiChiTiet']) ?></textarea>

                    </div>

                    <div class="form-check mb-4">

                        <input type="checkbox"
                               name="macDinh"
                               value="1"
                               id="macDinh"
                               class="form-check-input"
                               <?= $diaChiSua['macDinh']
                                   ? 'checked' : '' ?>>

                        <label for="macDinh"
                               class="form-check-label">

                            Đặt làm địa chỉ mặc định

                        </label>

                    </div>

                    <button type="submit"
                            class="nut-hong w-100">

                        <i class="bi bi-check-circle"></i>

                        LƯU ĐỊA CHỈ

                    </button>

                    <?php if ($diaChiSua['id']): ?>

                        <a href="dia_chi.php"
                           class="btn btn-light w-100 mt-2">

                            Hủy chỉnh sửa

                        </a>

                    <?php endif; ?>

                </form>

            </div>

        </div>

    </div>

</main>

<footer class="text-center">

    <h5 class="fw-bold">BADMINTON SHOP</h5>

    <p class="mb-0">

        Website bán quần áo cầu lông - Nhóm 5

    </p>

</footer>

</body>
</html>
