
<?php
require_once __DIR__ . '/cau_hinh/phan_quyen.php';

kiemTraQuyen(['KhachHang']);

function hienThi($giaTri) {
    return htmlspecialchars(
        (string)$giaTri,
        ENT_QUOTES,
        'UTF-8'
    );
}

function dinhDangTien($tien) {
    return number_format($tien, 0, ',', '.') . ' đ';
}

$id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {
    header("Location: index.php");
    exit();
}

// Chỉ cho khách xem đơn hàng của chính mình
$cauLenh = $ketNoi->prepare(
    "SELECT dh.*,
            pt.tenPhuongThuc,
            tt.trangThai AS trangThaiThanhToan
     FROM don_hang dh
     JOIN khach_hang kh
        ON dh.khachHang_id = kh.id
     JOIN thanh_toan tt
        ON dh.id = tt.donHang_id
     JOIN phuong_thuc_thanh_toan pt
        ON tt.phuongThuc_id = pt.id
     WHERE dh.id = ?
       AND kh.taiKhoan_id = ?
       AND kh.trangThai = 1
     LIMIT 1"
);

$cauLenh->execute([
    $id,
    $_SESSION['taiKhoan_id']
]);

$donHang = $cauLenh->fetch();

if (!$donHang) {
    http_response_code(404);
    exit("Không tìm thấy đơn hàng!");
}

// Lấy chi tiết đơn hàng
$cauLenh = $ketNoi->prepare(
    "SELECT ct.*,
            CASE WHEN bt.mauSac = ct.mauSac THEN bt.hinhAnh END AS hinhAnhBienThe,
            (SELECT b.hinhAnh FROM bien_the b
             WHERE b.sanPham_id = bt.sanPham_id
               AND b.mauSac = ct.mauSac
               AND b.trangThai = 1
               AND b.hinhAnh IS NOT NULL
               AND b.hinhAnh <> ''
             ORDER BY b.id LIMIT 1) AS hinhAnhCungMau,
            sp.hinhAnh AS hinhAnhSanPham
     FROM chi_tiet_don_hang ct
     LEFT JOIN bien_the bt ON ct.bienThe_id = bt.id
     LEFT JOIN san_pham sp ON bt.sanPham_id = sp.id
     WHERE ct.donHang_id = ?
     ORDER BY ct.id ASC"
);



$danhSachSanPham = $cauLenh->fetchAll();

$danhSachTrangThai = [
    'ChoXacNhan' => 'Chờ xác nhận',
    'DaXacNhan' => 'Đã xác nhận',
    'DangGiao' => 'Đang giao hàng',
    'HoanThanh' => 'Hoàn thành',
    'DaHuy' => 'Đã hủy'
];

$trangThai = $danhSachTrangThai[
    $donHang['trangThai']
] ?? $donHang['trangThai'];
?>

<!DOCTYPE html>
<html lang="vi">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Đặt hàng thành công - Badminton Shop</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <style>

        body {
            background: #f6fbf7;
            font-family: Arial, sans-serif;
            color: #294b36;
        }

        .dau-trang {
            background: #6f987e;
            padding: 22px;
            text-align: center;
        }

        .logo {
            color: white;
            font-size: 26px;
            font-weight: 900;
            font-style: italic;
            text-decoration: none;
        }

        .khung-thanh-cong {
            max-width: 850px;
            margin: 45px auto;
            background: white;
            border-radius: 25px;
            padding: 35px;
            box-shadow: 0 10px 40px rgba(111,152,126,.12);
        }

        .bieu-tuong {
            width: 100px;
            height: 100px;
            margin: 0 auto 20px;
            border-radius: 50%;
            background: #e6f2e9;
            color: #8fbaa0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 65px;
            animation: hienRa .5s ease;
        }

        @keyframes hienRa {
            from {
                transform: scale(.5);
                opacity: 0;
            }
            to {
                transform: scale(1);
                opacity: 1;
            }
        }

        .chu-xanh {
            color: #8fbaa0;
        }

        .thong-tin {
            background: #f6fbf7;
            padding: 22px;
            border-radius: 15px;
            margin-top: 25px;
        }

        .text-secondary {
            color: #526b5a !important;
        }

        .anh-san-pham {
            width: 75px;
            height: 90px;
            object-fit: contain;
            background: #f6fbf7;
            border-radius: 10px;
            flex-shrink: 0;
        }

        .tong-tien {
            font-size: 28px;
            font-weight: 900;
            color: #8fbaa0;
        }

        .nut-xanh {
            display: block;
            background: #8fbaa0;
            color: white;
            padding: 15px;
            border-radius: 10px;
            font-weight: bold;
            text-decoration: none;
            text-align: center;
        }

        .nut-xanh:hover {
            background: #6f987e;
            color: white;
        }

        .btn-outline-success {
            color: #6f987e;
            border-color: #8fbaa0;
        }

        .btn-outline-success:hover,
        .btn-outline-success:focus {
            background: #6f987e;
            border-color: #6f987e;
            color: white;
        }

        footer {
            background: #294b36;
            color: white;
            padding: 30px;
            text-align: center;
        }

        @media (max-width: 768px) {

            .khung-thanh-cong {
                padding: 20px;
                margin: 25px auto;
            }

            .logo {
                font-size: 20px;
            }

            .tong-tien {
                font-size: 23px;
            }

        }

    </style>

</head>

<body>

<header class="dau-trang">

    <a href="index.php" class="logo">

        BADMINTON SHOP

    </a>

</header>

<main class="container">

    <div class="khung-thanh-cong">

        <div class="text-center">

            <div class="bieu-tuong">

                <i class="bi bi-check-circle-fill"></i>

            </div>

            <h1 class="fw-bold chu-xanh">

                Đặt hàng thành công!

            </h1>

            <p class="text-secondary">

                Cảm ơn bạn đã tin tưởng và mua sắm
                tại Badminton Shop.

            </p>

        </div>

        <!-- Thông tin đơn hàng -->
        <div class="thong-tin">

            <h5 class="fw-bold mb-4">

                Thông tin đơn hàng

            </h5>

            <div class="d-flex justify-content-between
                        flex-wrap gap-2 mb-3">

                <span>Mã đơn hàng</span>

                <strong>

                    <?= hienThi($donHang['maDonHang']) ?>

                </strong>

            </div>

            <div class="d-flex justify-content-between
                        flex-wrap gap-2 mb-3">

                <span>Ngày đặt hàng</span>

                <strong>

                    <?= date(
                        'd/m/Y H:i',
                        strtotime($donHang['ngayDat'])
                    ) ?>

                </strong>

            </div>

            <div class="d-flex justify-content-between
                        mb-3">

                <span>Trạng thái</span>

                <strong class="text-warning">

                    <?= hienThi($trangThai) ?>

                </strong>

            </div>

            <div class="d-flex justify-content-between
                        flex-wrap gap-2">

                <span>Thanh toán</span>

                <strong>

                    <?= $donHang['tenPhuongThuc'] === 'COD'
                        ? 'Khi nhận hàng (COD)'
                        : 'Chuyển khoản ngân hàng' ?>

                </strong>

            </div>

        </div>

        <!-- Địa chỉ nhận hàng -->
        <div class="thong-tin">

            <h5 class="fw-bold mb-3">

                <i class="bi bi-geo-alt-fill chu-xanh"></i>

                Thông tin nhận hàng

            </h5>

            <p class="mb-2">

                <strong>Người nhận:</strong>

                <?= hienThi($donHang['tenNguoiNhan']) ?>

            </p>

            <p class="mb-2">

                <strong>Số điện thoại:</strong>

                <?= hienThi($donHang['sdtNhanHang']) ?>

            </p>

            <p class="mb-0">

                <strong>Địa chỉ:</strong>

                <?= hienThi($donHang['diaChiNhanHang']) ?>

            </p>

        </div>

        <!-- Danh sách sản phẩm -->
        <div class="mt-4">

            <h5 class="fw-bold mb-3">

                Sản phẩm đã đặt

            </h5>

            <div class="table-responsive">

                <table class="table align-middle">

                    <thead class="table-light">

                        <tr>

                            <th>Sản phẩm</th>

                            <th>Số lượng</th>

                            <th>Thành tiền</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach (
                            $danhSachSanPham as $sp
                        ): ?>

                            <tr>

                                <td>
                                    <?php
                                    $duongDanAnh = '';
                                    foreach ([
                                        ['hinh_anh/bien_the/', $sp['hinhAnhBienThe']],
                                        ['hinh_anh/bien_the/', $sp['hinhAnhCungMau']],
                                        ['hinh_anh/san_pham/', $sp['hinhAnhSanPham']]
                                    ] as [$thuMuc, $tenAnh]) {
                                        if (empty($tenAnh)) continue;
                                        $tenAnh = basename($tenAnh);
                                        if (is_file(__DIR__ . '/' . $thuMuc . $tenAnh)) {
                                            $duongDanAnh = $thuMuc . rawurlencode($tenAnh);
                                            break;
                                        }
                                    }
                                    ?>
                                    <div class="d-flex align-items-center gap-3">
                                        <?php if ($duongDanAnh !== ''): ?>
                                            <img src="<?= hienThi($duongDanAnh) ?>"
                                                 alt="<?= hienThi($sp['tenSanPham']) ?>"
                                                 class="anh-san-pham">
                                        <?php else: ?>
                                            <div class="anh-san-pham d-flex align-items-center justify-content-center">
                                                <i class="bi bi-image fs-2"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div>
                                    <strong>

                                        <?= hienThi($sp['tenSanPham']) ?>

                                    </strong>

                                    <div class="small text-secondary">

                                        Màu:
                                        <?= hienThi($sp['mauSac']) ?>

                                        | Size:
                                        <?= hienThi($sp['size']) ?>

                                    </div>

                                        </div>
                                    </div>
                                </td>

                                <td>

                                    <?= (int)$sp['soLuong'] ?>

                                </td>

                                <td class="fw-bold chu-xanh">

                                    <?= dinhDangTien($sp['thanhTien']) ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </div>

        <!-- Tổng tiền -->
        <div class="thong-tin">

            <div class="d-flex justify-content-between mb-3">

                <span>Tiền hàng</span>

                <strong>

                    <?= dinhDangTien($donHang['tienHang']) ?>

                </strong>

            </div>

            <div class="d-flex justify-content-between mb-3">

                <span>Phí vận chuyển</span>

                <strong>

                    <?= dinhDangTien($donHang['phiVanChuyen']) ?>

                </strong>

            </div>
                <?php if (!empty($donHang['maKhuyenMai'])): ?>

    <div class="d-flex justify-content-between mb-3">

        <span>Mã khuyến mãi</span>

        <strong style="color: #8fbaa0;">
            <?= htmlspecialchars($donHang['maKhuyenMai'], ENT_QUOTES, 'UTF-8') ?>
        </strong>

    </div>

<?php endif; ?>
            <div class="d-flex justify-content-between mb-3">

                <span>Giảm giá</span>

                <strong>

                    -<?= dinhDangTien($donHang['tienGiamGia']) ?>

                </strong>

            </div>

            <hr>

            <div class="d-flex justify-content-between
                        align-items-center flex-wrap">

                <strong>Tổng thanh toán</strong>

                <span class="tong-tien">

                    <?= dinhDangTien($donHang['tongTien']) ?>

                </span>

            </div>

        </div>

        <?php if (
            $donHang['tenPhuongThuc'] === 'ChuyenKhoan' &&
            $donHang['trangThaiThanhToan'] === 'ChuaThanhToan'
        ): ?>

            <div class="alert alert-warning mt-4">

                Đơn hàng đã được tạo nhưng chưa thanh toán.
                Chức năng chuyển khoản đang được hoàn thiện.

            </div>

        <?php endif; ?>
        

        
<?php if (
    $donHang['tenPhuongThuc'] === 'ChuyenKhoan' &&
    $donHang['trangThaiThanhToan'] === 'ChuaThanhToan' &&
    $donHang['trangThai'] === 'ChoXacNhan'
): ?>

    <a href="thanh_toan_qr.php?id=<?= $id ?>"
       class="nut-xanh mt-4">

        <i class="bi bi-qr-code"></i>

        THANH TOÁN BẰNG MÃ QR

    </a>

<?php endif; ?>


   <a href="don_hang_cua_toi.php"
   class="nut-xanh mt-4">

    <i class="bi bi-receipt"></i>

    XEM ĐƠN HÀNG CỦA TÔI

</a>

    <a href="index.php"
   class="btn btn-outline-success w-100 mt-3">

    <i class="bi bi-bag-heart"></i>

    TIẾP TỤC MUA SẮM

</a>

    </div>

</main>

<footer>

    <h5 class="fw-bold">BADMINTON SHOP</h5>

    <p class="mb-0">

        Website bán quần áo cầu lông - Nhóm 5

    </p>

</footer>

</body>
</html>
