<?php
require_once __DIR__ . '/cau_hinh/phan_quyen.php';

kiemTraQuyen(['KhachHang']);
if (empty($_SESSION['maBaoMat'])) {
    $_SESSION['maBaoMat'] =
        bin2hex(random_bytes(32));
}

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

// Danh sách trạng thái đơn hàng
$danhSachTrangThai = [
    'ChoXacNhan' => 'Chờ xác nhận',
    'DaXacNhan' => 'Đã xác nhận',
    'DangGiao' => 'Đang giao hàng',
    'HoanThanh' => 'Hoàn thành',
    'DaHuy' => 'Đã hủy'
];

$mauTrangThai = [
    'ChoXacNhan' => 'warning',
    'DaXacNhan' => 'primary',
    'DangGiao' => 'info',
    'HoanThanh' => 'success',
    'DaHuy' => 'danger'
];

// Trạng thái thanh toán
$danhSachTrangThaiTT = [
    'ChuaThanhToan' => 'Chưa thanh toán',
    'DaThanhToan' => 'Đã thanh toán',
    'DaHoanTien' => 'Đã hoàn tiền'
];

// Lấy thông tin khách hàng
$cauLenh = $ketNoi->prepare(
    "SELECT id, hoTen
     FROM khach_hang
     WHERE taiKhoan_id = ?
       AND trangThai = 1"
);

$cauLenh->execute([
    $_SESSION['taiKhoan_id']
]);

$khachHang = $cauLenh->fetch();

if (!$khachHang) {
    exit("Khách hàng không hợp lệ!");
}

// Nhận dữ liệu tìm kiếm
$tuKhoa = is_string($_GET['tuKhoa'] ?? null)
    ? trim($_GET['tuKhoa'])
    : '';

$trangThai = is_string($_GET['trangThai'] ?? null)
    ? $_GET['trangThai']
    : '';

if (!array_key_exists(
    $trangThai,
    $danhSachTrangThai
)) {
    $trangThai = '';
}

// Lấy danh sách đơn hàng của khách
$sql = "SELECT dh.*,
               tt.trangThai AS trangThaiThanhToan,
               pt.tenPhuongThuc
        FROM don_hang dh
        LEFT JOIN thanh_toan tt
            ON tt.id = (
                SELECT MAX(tt2.id)
                FROM thanh_toan tt2
                WHERE tt2.donHang_id = dh.id
            )
        LEFT JOIN phuong_thuc_thanh_toan pt
            ON tt.phuongThuc_id = pt.id
        WHERE dh.khachHang_id = ?";

$thamSo = [$khachHang['id']];

if ($tuKhoa !== '') {

    $sql .= " AND dh.maDonHang LIKE ?";

    $thamSo[] = '%' . $tuKhoa . '%';

}

if ($trangThai !== '') {

    $sql .= " AND dh.trangThai = ?";

    $thamSo[] = $trangThai;

}

$sql .= " ORDER BY dh.id DESC";

$cauLenh = $ketNoi->prepare($sql);

$cauLenh->execute($thamSo);

$danhSachDonHang = $cauLenh->fetchAll();

// Lấy sản phẩm trong từng đơn hàng
$lenhChiTiet = $ketNoi->prepare(
    "SELECT ct.*,
            sp.hinhAnh,
            CASE WHEN bt.mauSac COLLATE utf8mb4_unicode_ci = ct.mauSac COLLATE utf8mb4_unicode_ci THEN bt.hinhAnh ELSE NULL END AS hinhAnhBienThe,
            (SELECT b.hinhAnh FROM bien_the b
             WHERE b.sanPham_id = bt.sanPham_id
               AND b.mauSac COLLATE utf8mb4_unicode_ci = ct.mauSac COLLATE utf8mb4_unicode_ci
               AND b.trangThai = 1
               AND b.hinhAnh IS NOT NULL
               AND b.hinhAnh <> ''
             ORDER BY b.id LIMIT 1) AS hinhAnhCungMau
     FROM chi_tiet_don_hang ct
     LEFT JOIN bien_the bt
        ON ct.bienThe_id = bt.id
     LEFT JOIN san_pham sp
        ON bt.sanPham_id = sp.id
     WHERE ct.donHang_id = ?
     ORDER BY ct.id ASC"
);

foreach ($danhSachDonHang as &$dh) {

    $lenhChiTiet->execute([$dh['id']]);

    $dh['sanPham'] = $lenhChiTiet->fetchAll();

}

unset($dh);
?>

<!DOCTYPE html>
<html lang="vi">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Đơn hàng của tôi - Badminton Shop</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet">

    <style>

        :root {
            --xanh: #8fbaa0;
            --xanh-dam: #6f987e;
            --xanh-nhat: #f6fbf7;
        }

        body {
            background: var(--xanh-nhat);
            color: #294b36;
            font-family: Arial, sans-serif;
        }

        a {
            text-decoration: none;
        }

        .dau-trang {
            background: var(--xanh-dam);
            padding: 20px 0;
        }

        .logo {
            color: white;
            font-size: 25px;
            font-weight: 900;
            font-style: italic;
        }

        .khung {
            background: white;
            border-radius: 16px;
            padding: 22px;
            margin-bottom: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,.05);
        }

        .chu-hong {
            color: var(--xanh);
        }

        .bo-loc {
            display: flex;
            gap: 10px;
            overflow-x: auto;
            padding-bottom: 5px;
        }

        .nut-loc {
            white-space: nowrap;
            padding: 12px 18px;
            color: #526b5a;
            background: #f6fbf7;
            border-radius: 8px;
            font-weight: bold;
            font-size: 14px;
        }

        .nut-loc:hover,
        .nut-loc.dang-chon {
            background: var(--xanh);
            color: white;
        }

        .anh-san-pham {
            width: 90px;
            height: 105px;
            object-fit: contain;
            background: #f6fbf7;
            border-radius: 10px;
        }

        .nut-hong {
            display: inline-block;
            background: var(--xanh);
            color: white;
            border: none;
            padding: 11px 20px;
            border-radius: 8px;
            font-weight: bold;
        }

        .nut-hong:hover {
            background: var(--xanh-dam);
            color: white;
        }

        .nut-vien {
            display: inline-block;
            border: 1px solid var(--xanh);
            color: var(--xanh);
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: bold;
        }

        .nut-vien:hover {
            background: #e6f2e9;
            color: var(--xanh-dam);
        }

        .tong-tien {
            font-size: 25px;
            font-weight: 900;
            color: var(--xanh);
        }

        .chan-trang {
            background: #294b36;
            color: white;
            padding: 30px;
            margin-top: 50px;
        }

        @media (max-width: 768px) {

            .khung {
                padding: 15px;
            }

            .logo {
                font-size: 18px;
            }

            .anh-san-pham {
                width: 70px;
                height: 85px;
            }

            .tong-tien {
                font-size: 21px;
            }

        }

    </style>

</head>

<body>

<header class="dau-trang">

    <div class="container d-flex
                justify-content-between
                align-items-center">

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

<main class="container py-4"
      style="max-width: 1100px">
        <?php if (isset($_SESSION['thongBaoHuyDon'])): ?>

    <div class="alert alert-<?=
        hienThi($_SESSION['loaiThongBaoHuyDon'] ?? 'info')
    ?> alert-dismissible fade show">

        <?= hienThi($_SESSION['thongBaoHuyDon']) ?>

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert">
        </button>

    </div>

    <?php
    unset($_SESSION['thongBaoHuyDon']);
    unset($_SESSION['loaiThongBaoHuyDon']);
    ?>

<?php endif; ?>
    <p class="text-secondary">

        <a href="index.php" class="text-secondary">

            Trang chủ

        </a>

        / Đơn hàng của tôi

    </p>

    <h1 class="fw-bold mb-2">

        <i class="bi bi-bag-check chu-hong"></i>

        Đơn hàng của tôi

    </h1>

    <p class="text-secondary mb-4">

        Xin chào, <?= hienThi($khachHang['hoTen']) ?>!

        Theo dõi các đơn hàng của bạn tại đây.

    </p>

    <!-- Tìm kiếm và lọc đơn hàng -->
    <div class="khung">

        <div class="bo-loc mb-4">

            <a href="?<?= hienThi(http_build_query([
                'tuKhoa' => $tuKhoa
            ])) ?>"
               class="nut-loc <?=
                   $trangThai === ''
                       ? 'dang-chon' : ''
               ?>">

                Tất cả

            </a>

            <?php foreach (
                $danhSachTrangThai as $ma => $ten
            ): ?>

                <a href="?<?= hienThi(http_build_query([
                    'trangThai' => $ma,
                    'tuKhoa' => $tuKhoa
                ])) ?>"
                   class="nut-loc <?=
                       $trangThai === $ma
                           ? 'dang-chon' : ''
                   ?>">

                    <?= hienThi($ten) ?>

                </a>

            <?php endforeach; ?>

        </div>

        <form method="GET" class="d-flex gap-2">

            <input type="hidden"
                   name="trangThai"
                   value="<?= hienThi($trangThai) ?>">

            <input type="text"
                   name="tuKhoa"
                   class="form-control"
                   placeholder="Nhập mã đơn hàng..."
                   value="<?= hienThi($tuKhoa) ?>">

            <button class="nut-hong" type="submit">

                <i class="bi bi-search"></i>

                Tìm kiếm

            </button>

        </form>

    </div>

    <!-- Không có đơn hàng -->
    <?php if (empty($danhSachDonHang)): ?>

        <div class="khung text-center py-5">

            <i class="bi bi-bag-x chu-hong"
               style="font-size: 75px"></i>

            <h4 class="fw-bold mt-3">

                Không có đơn hàng

            </h4>

            <p class="text-secondary">

                Chưa tìm thấy đơn hàng phù hợp.

            </p>

            <a href="index.php"
               class="nut-hong mt-2">

                Tiếp tục mua sắm

            </a>

        </div>

    <?php endif; ?>

    <!-- Danh sách đơn hàng -->
    <?php foreach ($danhSachDonHang as $dh): ?>

        <div class="khung">

            <div class="d-flex
                        justify-content-between
                        align-items-center
                        flex-wrap gap-2">

                <div>

                    <h5 class="fw-bold mb-1">

                        <i class="bi bi-receipt chu-hong"></i>

                        <?= hienThi($dh['maDonHang']) ?>

                    </h5>

                    <small class="text-secondary">

                        Ngày đặt:

                        <?= date(
                            'd/m/Y H:i',
                            strtotime($dh['ngayDat'])
                        ) ?>

                    </small>

                </div>

                <span class="badge bg-<?=
                    $mauTrangThai[$dh['trangThai']]
                        ?? 'secondary'
                ?> p-2">

                    <?= hienThi(
                        $danhSachTrangThai[$dh['trangThai']]
                            ?? $dh['trangThai']
                    ) ?>

                </span>

            </div>

            <hr>

            <!-- Sản phẩm đã đặt -->
            <?php foreach ($dh['sanPham'] as $sp): ?>

                <?php

                $duongDanAnh = '';
                // Uu tien anh bien the, anh cung mau, roi anh goc.
                foreach ([
                    ['hinh_anh/bien_the/', $sp['hinhAnhBienThe']],
                    ['hinh_anh/bien_the/', $sp['hinhAnhCungMau']],
                    ['hinh_anh/san_pham/', $sp['hinhAnh']]
                ] as [$thuMuc, $tenAnh]) {
                    if (empty($tenAnh)) continue;
                    $tenAnh = basename($tenAnh);
                    if (is_file(__DIR__ . '/' . $thuMuc . $tenAnh)) {
                        $duongDanAnh = $thuMuc . rawurlencode($tenAnh);
                        break;
                    }
                }

                ?>

                <div class="d-flex gap-3
                            border-bottom pb-3 mb-3">

                    <?php if (
                        $duongDanAnh !== ''
                    ): ?>

                        <img
                            src="<?= hienThi($duongDanAnh) ?>"
                            alt="<?= hienThi($sp['tenSanPham']) ?>"
                            class="anh-san-pham">

                    <?php else: ?>

                        <div class="anh-san-pham
                                    d-flex align-items-center
                                    justify-content-center">

                            <i class="bi bi-image fs-2"></i>

                        </div>

                    <?php endif; ?>

                    <div class="flex-grow-1">

                        <h6 class="fw-bold">

                            <?= hienThi($sp['tenSanPham']) ?>

                        </h6>

                        <p class="text-secondary
                                  small mb-1">

                            Màu:
                            <?= hienThi($sp['mauSac']) ?>

                            | Size:
                            <?= hienThi($sp['size']) ?>

                        </p>

                        <p class="small mb-1">

                            Số lượng:
                            <?= (int)$sp['soLuong'] ?>

                        </p>

                        <small>

                            Đơn giá:
                            <?= dinhDangTien($sp['donGia']) ?>

                        </small>

                        <div class="chu-hong fw-bold mt-1">

                            <?= dinhDangTien($sp['thanhTien']) ?>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

            <!-- Thông tin thanh toán -->
            <div class="d-flex
                        justify-content-between
                        flex-wrap gap-2 mb-2">

                <span class="text-secondary">

                    Phương thức thanh toán

                </span>

                <strong>

                    <?php

                    if ($dh['tenPhuongThuc'] === 'COD') {

                        echo 'Thanh toán khi nhận hàng';

                    } elseif (
                        $dh['tenPhuongThuc'] === 'ChuyenKhoan'
                    ) {

                        echo 'Chuyển khoản ngân hàng';

                    } else {

                        echo hienThi(
                            $dh['tenPhuongThuc']
                                ?? 'Chưa có thông tin'
                        );

                    }

                    ?>

                </strong>

            </div>

            <div class="d-flex
                        justify-content-between
                        flex-wrap gap-2 mb-3">

                <span class="text-secondary">

                    Trạng thái thanh toán

                </span>

                <strong class="<?=
                    $dh['trangThaiThanhToan'] === 'DaThanhToan'
                        ? 'text-success'
                        : 'text-warning'
                ?>">

                    <?= hienThi(
                        $danhSachTrangThaiTT[
                            $dh['trangThaiThanhToan'] ?? ''
                        ] ?? (
                            $dh['trangThaiThanhToan']
                                ?? 'Chưa có thông tin'
                        )
                    ) ?>

                </strong>

            </div>

            <div class="d-flex
                        justify-content-between
                        align-items-center mb-3">

                <strong>Tổng tiền đơn hàng</strong>

                <span class="tong-tien">

                    <?= dinhDangTien($dh['tongTien']) ?>

                </span>

            </div>

            <!-- Các nút thao tác -->
            <div class="d-flex
                        justify-content-end
                        flex-wrap gap-2">

                <a href="dat_hang_thanh_cong.php?id=<?= (int)$dh['id'] ?>"
                   class="nut-vien">

                    <i class="bi bi-eye"></i>

                    Xem chi tiết

                </a>
                   <?php if ($dh['trangThai'] === 'HoanThanh'): ?>

    <a href="danh_gia.php?id=<?= (int)$dh['id'] ?>"
       class="btn text-white"
       style="background: #8fbaa0;">

        <i class="bi bi-star"></i>
        Đánh giá

    </a>

<?php endif; ?>
<!-- Khách hàng hủy đơn hàng -->

<?php if (
    $dh['trangThai'] === 'ChoXacNhan'
    && $dh['trangThaiThanhToan'] === 'ChuaThanhToan'
): ?>

    <button type="button"
            class="btn btn-outline-danger"
            data-bs-toggle="modal"
            data-bs-target="#huyDon<?= (int)$dh['id'] ?>">

        <i class="bi bi-x-circle"></i>
        Hủy đơn hàng

    </button>

    <!-- Hộp thoại hủy đơn -->

    <div class="modal fade"
         id="huyDon<?= (int)$dh['id'] ?>"
         tabindex="-1"
         aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <form method="POST"
                      action="huy_don_hang.php">

                    <div class="modal-header">

                        <h5 class="modal-title text-danger">

                            <i class="bi bi-x-circle"></i>
                            Hủy đơn hàng

                        </h5>

                        <button type="button"
                                class="btn-close"
                                data-bs-dismiss="modal">
                        </button>

                    </div>

                    <div class="modal-body">

                        <input type="hidden"
                               name="id"
                               value="<?= (int)$dh['id'] ?>">

                        <input type="hidden"
                               name="maBaoMat"
                               value="<?= hienThi($_SESSION['maBaoMat']) ?>">

                        <p>
                            Bạn có chắc chắn muốn hủy
                            đơn hàng này không?
                        </p>

                        <div class="alert alert-warning">

                            Đơn hàng sau khi hủy
                            sẽ không thể khôi phục.
                            Nếu bạn đã chuyển khoản,
                            vui lòng liên hệ cửa hàng
                            trước khi hủy.

                        </div>

                        <label class="form-label fw-bold">

                            Lý do hủy đơn hàng

                        </label>

                        <textarea name="lyDoHuy"
                                  class="form-control"
                                  rows="4"
                                  maxlength="500"
                                  placeholder="Nhập lý do hủy đơn hàng..."
                                  required></textarea>

                    </div>

                    <div class="modal-footer">

                        <button type="button"
                                class="btn btn-secondary"
                                data-bs-dismiss="modal">

                            Quay lại

                        </button>

                        <button type="submit"
                                class="btn btn-danger">

                            Xác nhận hủy đơn

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

<?php endif; ?>

                <?php if (
                    $dh['tenPhuongThuc'] === 'ChuyenKhoan' &&
                    $dh['trangThaiThanhToan'] === 'ChuaThanhToan' &&
                    $dh['trangThai'] === 'ChoXacNhan'
                ): ?>

                    <a href="thanh_toan_qr.php?id=<?= (int)$dh['id'] ?>"
                       class="nut-hong">

                        <i class="bi bi-qr-code"></i>

                        Thanh toán QR

                    </a>

                <?php endif; ?>

            </div>

        </div>

    <?php endforeach; ?>

</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<footer class="chan-trang text-center">

    <h5 class="fw-bold">BADMINTON SHOP</h5>

    <p class="mb-0">

        Website bán quần áo cầu lông - Nhóm 5

    </p>

</footer>

</body>
</html>
