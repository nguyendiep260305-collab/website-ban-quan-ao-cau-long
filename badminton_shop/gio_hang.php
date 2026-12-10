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

function dinhDangTien($tien) {
    return number_format($tien, 0, ',', '.') . ' đ';
}

// Lấy thông tin khách hàng
$cauLenh = $ketNoi->prepare(
    "SELECT id FROM khach_hang
     WHERE taiKhoan_id = ?
       AND trangThai = 1"
);

$cauLenh->execute([$_SESSION['taiKhoan_id']]);

$khachHang = $cauLenh->fetch();

if (!$khachHang) {
    exit("Tài khoản khách hàng không hợp lệ!");
}

// Lấy danh sách sản phẩm trong giỏ
$cauLenh = $ketNoi->prepare(
    "SELECT ct.id,
            ct.soLuong,
            bt.id AS bienThe_id,
            bt.mauSac,
            bt.size,
            bt.giaBan,
            bt.hinhAnh AS hinhAnhBienThe,
            (SELECT b.hinhAnh FROM bien_the b
             WHERE b.sanPham_id = bt.sanPham_id
               AND b.mauSac = bt.mauSac
               AND b.trangThai = 1
               AND b.hinhAnh IS NOT NULL
               AND b.hinhAnh <> ''
             ORDER BY b.id LIMIT 1) AS hinhAnhCungMau,
            sp.id AS sanPham_id,
            sp.tenSP,
            sp.hinhAnh,
            th.tenThuongHieu,
            COALESCE(kh.soLuongTon, 0) AS soLuongTon,
            CASE
                WHEN bt.trangThai = 1
                 AND sp.trangThai = 1
                 AND dm.trangThai = 1
                 AND th.trangThai = 1
                THEN 1 ELSE 0
            END AS dangBan
     FROM gio_hang gh
     JOIN chi_tiet_gio_hang ct
        ON gh.id = ct.gioHang_id
     JOIN bien_the bt
        ON ct.bienThe_id = bt.id
     JOIN san_pham sp
        ON bt.sanPham_id = sp.id
     JOIN danh_muc dm
        ON sp.danhMuc_id = dm.id
     JOIN thuong_hieu th
        ON sp.thuongHieu_id = th.id
     LEFT JOIN kho_hang kh
        ON bt.id = kh.bienThe_id
     WHERE gh.khachHang_id = ?
     ORDER BY ct.id DESC"
);

$cauLenh->execute([$khachHang['id']]);

$danhSachGioHang = $cauLenh->fetchAll();

$tongSoLuong = 0;
$tongTien = 0;
$coTheDatHang = !empty($danhSachGioHang);

// Tính tổng tiền và kiểm tra tồn kho
foreach ($danhSachGioHang as $sp) {

    $tongSoLuong += (int)$sp['soLuong'];

    $tongTien += $sp['giaBan'] * $sp['soLuong'];

    if (
        !$sp['dangBan'] ||
        $sp['soLuong'] < 1 ||
        $sp['soLuong'] > $sp['soLuongTon']
    ) {
        $coTheDatHang = false;
    }
}

$thongBao = $_SESSION['thongBaoGioHang'] ?? '';
$loaiThongBao = $_SESSION['loaiThongBaoGioHang']
    ?? 'success';

unset(
    $_SESSION['thongBaoGioHang'],
    $_SESSION['loaiThongBaoGioHang']
);
?>

<!DOCTYPE html>
<html lang="vi">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Giỏ hàng - Badminton Shop</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet">

    <style>

        :root {
            --hong: #8fbaa0;
            --hong-dam: #6f987e;
            --hong-nhat: #f6fbf7;
            --den: #294b36;
        }

        body {
            background: var(--hong-nhat);
            font-family: Arial, sans-serif;
            color: var(--den);
        }

        a {
            text-decoration: none;
        }

        .dau-trang {
            background: var(--hong-dam);
            padding: 20px 0;
        }

        .logo {
            color: white;
            font-size: 26px;
            font-weight: 900;
            font-style: italic;
        }

        .khung {
            background: white;
            border-radius: 18px;
            padding: 25px;
            box-shadow: 0 6px 25px rgba(0,0,0,.05);
        }

        .anh-san-pham {
            width: 100px;
            height: 120px;
            object-fit: contain;
            background: #f6fbf7;
            border-radius: 10px;
        }

        .ten-san-pham {
            font-weight: bold;
            color: #294b36;
        }

        .ten-san-pham:hover {
            color: var(--hong);
        }

        .gia-ban {
            color: var(--hong);
            font-weight: bold;
        }

        .nut-hong {
            background: var(--hong);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 15px;
            font-weight: bold;
            transition: .2s;
        }

        .nut-hong:hover {
            background: var(--hong-dam);
            color: white;
        }

        .nut-hong:disabled {
            background: #aaa;
            cursor: not-allowed;
        }

        .nut-xoa {
            color: var(--hong);
            border: none;
            background: transparent;
            font-size: 20px;
        }

        .nut-xoa:hover {
            color: #dc3545;
        }

        .o-so-luong {
            width: 65px;
            text-align: center;
        }

        .tong-tien {
            color: var(--hong);
            font-size: 28px;
            font-weight: 800;
        }

        .tiep-tuc {
            color: var(--hong-dam);
            font-weight: bold;
        }

        .tom-tat {
            position: sticky;
            top: 20px;
        }

        .chan-trang {
            background: var(--den);
            color: white;
            padding: 35px;
            margin-top: 60px;
        }

        @media (max-width: 768px) {

            .khung {
                padding: 15px;
            }

            .logo {
                font-size: 20px;
            }

            .anh-san-pham {
                width: 75px;
                height: 90px;
            }

            .tong-tien {
                font-size: 23px;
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

        <a href="index.php"
           class="btn btn-outline-light">

            <i class="bi bi-house"></i>

            Trang chủ

        </a>

    </div>

</header>

<main class="container py-4">

    <div class="text-secondary mb-4">

        <a href="index.php" class="text-secondary">
            Trang chủ
        </a>

        / Giỏ hàng

    </div>

    <h1 class="fw-bold mb-2">

        <i class="bi bi-bag-heart text-danger"></i>

        Giỏ hàng của bạn

    </h1>

    <p class="text-secondary mb-4">

        Bạn đang có <?= $tongSoLuong ?> sản phẩm
        trong giỏ hàng.

    </p>

    <?php if ($thongBao !== ''): ?>

        <div class="alert alert-<?=
            $loaiThongBao === 'danger'
                ? 'danger' : 'success'
        ?>">

            <?= hienThi($thongBao) ?>

        </div>

    <?php endif; ?>

    <?php if (empty($danhSachGioHang)): ?>

        <div class="khung text-center py-5">

            <i class="bi bi-cart-x"
               style="font-size: 80px; color: #8fbaa0">
            </i>

            <h3 class="fw-bold mt-3">

                Giỏ hàng đang trống

            </h3>

            <p class="text-secondary">

                Hãy khám phá và lựa chọn
                sản phẩm yêu thích của bạn.

            </p>

            <a href="index.php"
               class="nut-hong d-inline-block mt-3">

                TIẾP TỤC MUA SẮM

            </a>

        </div>

    <?php else: ?>

        <div class="row g-4">

            <!-- Danh sách sản phẩm -->
            <div class="col-lg-8">

                <div class="khung">

                    <h5 class="fw-bold mb-4">

                        Sản phẩm trong giỏ hàng

                    </h5>

                    <?php foreach ($danhSachGioHang as $sp): ?>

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

                        $thanhTien =
                            $sp['giaBan'] * $sp['soLuong'];

                        ?>

                        <div class="border-bottom pb-4 mb-4">

                            <div class="d-flex gap-3">

                                <!-- Ảnh sản phẩm -->
                                <a href="chi_tiet_san_pham.php?id=<?= (int)$sp['sanPham_id'] ?>">

                                    <?php if (
                                        $duongDanAnh !== ''
                                    ): ?>

                                        <img
                                            src="<?= hienThi($duongDanAnh) ?>"
                                            alt="<?= hienThi($sp['tenSP']) ?>"
                                            class="anh-san-pham">

                                    <?php else: ?>

                                        <div class="anh-san-pham
                                                    d-flex align-items-center
                                                    justify-content-center">

                                            <i class="bi bi-image fs-2"></i>

                                        </div>

                                    <?php endif; ?>

                                </a>

                                <!-- Thông tin sản phẩm -->
                                <div class="flex-grow-1">

                                    <small class="text-secondary">

                                        <?= hienThi($sp['tenThuongHieu']) ?>

                                    </small>

                                    <div>

                                        <a class="ten-san-pham"
                                           href="chi_tiet_san_pham.php?id=<?= (int)$sp['sanPham_id'] ?>">

                                            <?= hienThi($sp['tenSP']) ?>

                                        </a>

                                    </div>

                                    <p class="text-secondary small mb-2">

                                        Màu:
                                        <?= hienThi($sp['mauSac']) ?>

                                        | Size:
                                        <?= hienThi($sp['size']) ?>

                                    </p>

                                    <div class="gia-ban mb-2">

                                        <?= dinhDangTien($sp['giaBan']) ?>

                                    </div>

                                    <?php if (!$sp['dangBan']): ?>

                                        <small class="text-danger">

                                            Sản phẩm đã ngừng bán!

                                        </small>

                                    <?php elseif ($sp['soLuongTon'] <= 0): ?>

                                        <small class="text-danger">

                                            Sản phẩm đã hết hàng!

                                        </small>

                                    <?php elseif (
                                        $sp['soLuong'] > $sp['soLuongTon']
                                    ): ?>

                                        <small class="text-danger">

                                            Không đủ hàng.
                                            Kho còn <?= (int)$sp['soLuongTon'] ?> chiếc.

                                        </small>

                                    <?php else: ?>

                                        <small class="text-success">

                                            Còn <?= (int)$sp['soLuongTon'] ?>
                                            chiếc trong kho

                                        </small>

                                    <?php endif; ?>

                                    <!-- Cập nhật số lượng -->
                                    <form method="POST"
                                          action="cap_nhat_gio_hang.php"
                                          class="d-flex flex-wrap gap-2 mt-3">

                                        <input type="hidden"
                                               name="maBaoMat"
                                               value="<?= hienThi($_SESSION['maBaoMat']) ?>">

                                        <input type="hidden"
                                               name="id"
                                               value="<?= (int)$sp['id'] ?>">

                                        <button type="submit"
                                                name="hanhDong"
                                                value="giam"
                                                class="btn btn-outline-secondary"
                                                <?= $sp['soLuong'] <= 1 ? 'disabled' : '' ?>>

                                            −

                                        </button>

                                        <input type="number"
                                               name="soLuong"
                                               min="1"
                                               class="form-control o-so-luong"
                                               value="<?= (int)$sp['soLuong'] ?>">

                                        <button type="submit"
                                                name="hanhDong"
                                                value="tang"
                                                class="btn btn-outline-secondary"
                                                <?= (!$sp['dangBan'] ||
                                                     $sp['soLuong'] >= $sp['soLuongTon'])
                                                     ? 'disabled' : '' ?>>

                                            +

                                        </button>

                                        <button type="submit"
                                                name="hanhDong"
                                                value="capNhat"
                                                class="btn btn-outline-success btn-sm">

                                            Cập nhật

                                        </button>

                                    </form>

                                </div>

                                <!-- Xóa sản phẩm -->
                                <form method="POST"
                                      action="cap_nhat_gio_hang.php"
                                      onsubmit="return confirm('Bạn có muốn xóa sản phẩm này không?')">

                                    <input type="hidden"
                                           name="maBaoMat"
                                           value="<?= hienThi($_SESSION['maBaoMat']) ?>">

                                    <input type="hidden"
                                           name="id"
                                           value="<?= (int)$sp['id'] ?>">

                                    <button type="submit"
                                            name="hanhDong"
                                            value="xoa"
                                            class="nut-xoa"
                                            aria-label="Xóa sản phẩm">

                                        <i class="bi bi-trash3"></i>

                                    </button>

                                </form>

                            </div>

                            <div class="text-end mt-3">

                                Thành tiền:

                                <strong class="gia-ban fs-5">

                                    <?= dinhDangTien($thanhTien) ?>

                                </strong>

                            </div>

                        </div>

                    <?php endforeach; ?>

                    <a href="index.php" class="tiep-tuc">

                        <i class="bi bi-arrow-left"></i>

                        Tiếp tục mua sắm

                    </a>

                </div>

            </div>

            <!-- Tóm tắt đơn hàng -->
            <div class="col-lg-4">

                <div class="khung tom-tat">

                    <h4 class="fw-bold mb-4">

                        Tóm tắt đơn hàng

                    </h4>

                    <div class="d-flex
                                justify-content-between mb-3">

                        <span>Số lượng sản phẩm</span>

                        <strong>

                            <?= $tongSoLuong ?> chiếc

                        </strong>

                    </div>

                    <div class="d-flex
                                justify-content-between mb-3">

                        <span>Tiền hàng</span>

                        <strong>

                            <?= dinhDangTien($tongTien) ?>

                        </strong>

                    </div>

                    <div class="d-flex
                                justify-content-between mb-3">

                        <span>Phí vận chuyển</span>

                        <small class="text-secondary">

                            Tính khi đặt hàng

                        </small>

                    </div>

                    <hr>

                    <div class="d-flex
                                justify-content-between
                                align-items-center mb-4">

                        <strong>Tạm tính</strong>

                        <span class="tong-tien">

                            <?= dinhDangTien($tongTien) ?>

                        </span>

                    </div>

                    <?php if ($coTheDatHang): ?>

                        <a href="dat_hang.php"
                           class="nut-hong d-block text-center">

                            TIẾN HÀNH ĐẶT HÀNG

                            <i class="bi bi-arrow-right"></i>

                        </a>

                    <?php else: ?>

                        <button class="nut-hong w-100"
                                disabled>

                            TIẾN HÀNH ĐẶT HÀNG

                        </button>

                        <p class="text-danger small mt-3">

                            Vui lòng cập nhật hoặc xóa
                            sản phẩm không đủ hàng
                            trước khi đặt hàng.

                        </p>

                    <?php endif; ?>

                    <div class="text-center
                                text-secondary small mt-4">

                        <i class="bi bi-shield-check"></i>

                        Mua sắm an toàn

                    </div>

                </div>

            </div>

        </div>

    <?php endif; ?>

</main>

<footer class="chan-trang text-center">

    <h5 class="fw-bold">BADMINTON SHOP</h5>

    <p class="mb-0">

        Website bán quần áo cầu lông - Nhóm 5

    </p>

</footer>

</body>
</html>
