<?php
require_once __DIR__ . '/cau_hinh/phan_quyen.php';
require_once __DIR__ . "/cau_hinh/tinh_khuyen_mai.php";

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
    "SELECT * FROM khach_hang
     WHERE taiKhoan_id = ?
       AND trangThai = 1"
);

$cauLenh->execute([$_SESSION['taiKhoan_id']]);

$khachHang = $cauLenh->fetch();

if (!$khachHang) {
    exit("Khách hàng không hợp lệ!");
}

$khachHang_id = (int)$khachHang['id'];

// Lấy danh sách địa chỉ
$cauLenh = $ketNoi->prepare(
    "SELECT * FROM dia_chi
     WHERE khachHang_id = ?
     ORDER BY macDinh DESC, id DESC"
);

$cauLenh->execute([$khachHang_id]);

$danhSachDiaChi = $cauLenh->fetchAll();

// Lấy sản phẩm trong giỏ hàng
$cauLenh = $ketNoi->prepare(
    "SELECT ct.id,
            ct.soLuong,
            bt.id AS bienThe_id,
            bt.sanPham_id,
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

$cauLenh->execute([$khachHang_id]);

$danhSachSanPham = $cauLenh->fetchAll();

// Nếu giỏ hàng trống thì quay lại
if (empty($danhSachSanPham)) {

    $_SESSION['thongBaoGioHang'] =
        "Giỏ hàng của bạn đang trống!";

    $_SESSION['loaiThongBaoGioHang'] = 'danger';

    header("Location: gio_hang.php");
    exit();
}

// Tính tiền hàng
$tienHang = 0;
$tongSoLuong = 0;

foreach ($danhSachSanPham as $sp) {

    if (
        !$sp['dangBan'] ||
        $sp['soLuong'] < 1 ||
        $sp['soLuong'] > $sp['soLuongTon']
    ) {

        $_SESSION['thongBaoGioHang'] =
            "Có sản phẩm không đủ hàng hoặc đã ngừng bán!";

        $_SESSION['loaiThongBaoGioHang'] = 'danger';

        header("Location: gio_hang.php");
        exit();

    }

    $tienHang += $sp['giaBan'] * $sp['soLuong'];

    $tongSoLuong += (int)$sp['soLuong'];

}

// Phí vận chuyển tạm thời
$phiVanChuyen = 30000;

// Chưa áp dụng khuyến mãi
$tienGiamGia = 0;
// Lấy danh sách voucher đang có hiệu lực
$cauLenhKhuyenMai = $ketNoi->query("
    SELECT *
    FROM khuyen_mai
    WHERE trangThai = 1
    AND ngayBatDau <= NOW()
    AND ngayKetThuc >= NOW()
    ORDER BY ngayKetThuc ASC
");

$danhSachKhuyenMai = $cauLenhKhuyenMai->fetchAll();

// Kiểm tra điều kiện sử dụng từng voucher
foreach ($danhSachKhuyenMai as $viTri => $voucher) {

    $danhSachKhuyenMai[$viTri]['duDieuKien'] = false;
    $danhSachKhuyenMai[$viTri]['tienDuocGiam'] = 0;

    try {

        $ketQua = tinhKhuyenMai(
            $ketNoi,
            $voucher['maKhuyenMai'],
            $danhSachSanPham
        );

        $danhSachKhuyenMai[$viTri]['duDieuKien'] = true;

        $danhSachKhuyenMai[$viTri]['tienDuocGiam'] =
            $ketQua['tienGiamGia'];

        $danhSachKhuyenMai[$viTri]['thongBao'] =
            'Đủ điều kiện áp dụng';

    } catch (PDOException $loi) {

        error_log($loi->getMessage());

        $danhSachKhuyenMai[$viTri]['thongBao'] =
            'Chưa thể kiểm tra voucher';

    } catch (RuntimeException $loi) {

        if ($tienHang < $voucher['donToiThieu']) {

            $tienConThieu =
                $voucher['donToiThieu'] - $tienHang;

            $danhSachKhuyenMai[$viTri]['thongBao'] =
                'Mua thêm ' . dinhDangTien($tienConThieu)
                . ' để sử dụng';

        } else {

            $danhSachKhuyenMai[$viTri]['thongBao'] =
                $loi->getMessage();

        }
    }
}


$tongTien = $tienHang
    + $phiVanChuyen
    - $tienGiamGia;

// Lấy phương thức thanh toán
$cauLenh = $ketNoi->query(
    "SELECT *
     FROM phuong_thuc_thanh_toan
     WHERE trangThai = 1
     ORDER BY id ASC"
);

$danhSachThanhToan = $cauLenh->fetchAll();

$coTheDatHang =
    !empty($danhSachDiaChi) &&
    !empty($danhSachThanhToan);

$thongBao = $_SESSION['thongBaoDatHang'] ?? '';

unset($_SESSION['thongBaoDatHang']);
?>

<!DOCTYPE html>
<html lang="vi">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Đặt hàng - Badminton Shop</title>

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
            --den: #294b36;
        }

        body {
            background: var(--xanh-nhat);
            color: var(--den);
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
            font-size: 26px;
            font-weight: 900;
            font-style: italic;
        }

        .khung {
            background: white;
            border-radius: 18px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 6px 25px rgba(0,0,0,.05);
        }

        .chu-hong {
            color: var(--xanh);
        }

        .tien-trinh {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
            gap: 18px;
            margin-bottom: 35px;
        }

        .buoc {
            font-weight: bold;
            color: #999;
        }

        .buoc-hoan-thanh {
            color: #198754;
        }

        .buoc-hien-tai {
            color: var(--xanh);
        }

        .lua-chon {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            border: 1px solid #dcebe0;
            border-radius: 12px;
            padding: 18px;
            margin-bottom: 12px;
            cursor: pointer;
            transition: .2s;
        }

        .lua-chon:hover {
            border-color: var(--xanh);
            background: #f6fbf7;
        }

        .lua-chon:has(input:checked) {
            border-color: var(--xanh);
            background: #e6f2e9;
        }

        .form-check-input:checked {
            background-color: var(--xanh);
            border-color: var(--xanh);
        }

        .anh-san-pham {
            width: 90px;
            height: 105px;
            object-fit: contain;
            border-radius: 10px;
            background: #f6fbf7;
        }

        .nut-hong {
            background: var(--xanh);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 16px;
            font-weight: bold;
            transition: .2s;
        }

        .nut-hong:hover {
            background: var(--xanh-dam);
        }

        .nut-hong:disabled {
            background: #aaa;
            cursor: not-allowed;
        }

        .tong-tien {
            color: var(--xanh);
            font-size: 28px;
            font-weight: 900;
        }

        .tom-tat {
            position: sticky;
            top: 20px;
        }

        .form-control:focus {
            border-color: var(--xanh);
            box-shadow: 0 0 0 3px rgba(143, 186, 160, 0.2);
        }

        footer {
            background: var(--den);
            color: white;
            padding: 35px;
            margin-top: 50px;
        }

        @media (max-width: 768px) {

            .khung {
                padding: 16px;
            }

            .logo {
                font-size: 19px;
            }

            .tong-tien {
                font-size: 23px;
            }

            .tien-trinh {
                gap: 8px;
                font-size: 12px;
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

<main class="container py-5">

    <!-- Tiến trình mua hàng -->
    <div class="tien-trinh">

        <span class="buoc buoc-hoan-thanh">

            <i class="bi bi-check-circle-fill"></i>

            Giỏ hàng

        </span>

        <i class="bi bi-chevron-right"></i>

        <span class="buoc buoc-hien-tai">

            2. Đặt hàng

        </span>

        <i class="bi bi-chevron-right"></i>

        <span class="buoc">

            3. Hoàn tất

        </span>

    </div>

    <h1 class="fw-bold mb-4">

        Thông tin đặt hàng

    </h1>

    <?php if ($thongBao !== ''): ?>

        <div class="alert alert-danger">

            <?= hienThi($thongBao) ?>

        </div>

    <?php endif; ?>

    <form method="POST"
          action="xu_ly_dat_hang.php"
          id="formDatHang">

        <input type="hidden"
               name="maBaoMat"
               value="<?= hienThi($_SESSION['maBaoMat']) ?>">

        <div class="row g-4">

            <div class="col-lg-8">

                <!-- Địa chỉ nhận hàng -->
                <section class="khung">

                    <div class="d-flex
                                justify-content-between
                                align-items-center mb-4">

                        <h5 class="fw-bold mb-0">

                            <i class="bi bi-geo-alt-fill chu-hong"></i>

                            Địa chỉ nhận hàng

                        </h5>

                        <a href="dia_chi.php"
                           class="btn btn-outline-danger btn-sm">

                            Quản lý địa chỉ

                        </a>

                    </div>

                    <?php if (empty($danhSachDiaChi)): ?>

                        <div class="alert alert-warning">

                            Bạn chưa có địa chỉ nhận hàng.

                        </div>

                        <a href="dia_chi.php"
                           class="btn btn-danger">

                            <i class="bi bi-plus-lg"></i>

                            Thêm địa chỉ mới

                        </a>

                    <?php else: ?>

                        <?php foreach (
                            $danhSachDiaChi as $i => $dc
                        ): ?>

                            <label class="lua-chon">

                                <input type="radio"
                                       class="form-check-input"
                                       name="diaChi_id"
                                       value="<?= (int)$dc['id'] ?>"
                                       <?= $i === 0 ? 'checked' : '' ?>
                                       required>

                                <div>

                                    <strong>

                                        <?= hienThi($dc['tenNguoiNhan']) ?>

                                        |

                                        <?= hienThi($dc['sdt']) ?>

                                    </strong>

                                    <?php if ($dc['macDinh']): ?>

                                        <span class="badge bg-success">

                                            Mặc định

                                        </span>

                                    <?php endif; ?>

                                    <p class="text-secondary
                                              mb-0 mt-2">

                                        <?= hienThi($dc['diaChiChiTiet']) ?>,

                                        <?= hienThi($dc['phuongXa']) ?>,

                                        <?= hienThi($dc['tinhThanh']) ?>

                                    </p>

                                </div>

                            </label>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </section>

                <!-- Danh sách sản phẩm -->
                <section class="khung">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-bag-heart chu-hong"></i>

                        Sản phẩm đặt mua

                    </h5>

                    <?php foreach ($danhSachSanPham as $sp): ?>

                        <?php

                        $duongDanAnh = '';
                        // Ưu tiên ảnh biến thể, ảnh cùng màu, rồi ảnh gốc.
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

                        <div class="d-flex gap-3
                                    border-bottom pb-3 mb-3">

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

                            <div class="flex-grow-1">

                                <small class="text-secondary">

                                    <?= hienThi($sp['tenThuongHieu']) ?>

                                </small>

                                <h6 class="fw-bold mt-1">

                                    <?= hienThi($sp['tenSP']) ?>

                                </h6>

                                <p class="small text-secondary mb-2">

                                    Màu:
                                    <?= hienThi($sp['mauSac']) ?>

                                    | Size:
                                    <?= hienThi($sp['size']) ?>

                                </p>

                                <div>

                                    <?= dinhDangTien($sp['giaBan']) ?>

                                    × <?= (int)$sp['soLuong'] ?>

                                </div>

                                <div class="fw-bold chu-hong">

                                    <?= dinhDangTien($thanhTien) ?>

                                </div>

                            </div>

                        </div>

                    <?php endforeach; ?>

                    <a href="gio_hang.php"
                       class="chu-hong">

                        <i class="bi bi-pencil"></i>

                        Chỉnh sửa giỏ hàng

                    </a>

                </section>

                <!-- Phương thức thanh toán -->
                <section class="khung">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-credit-card chu-hong"></i>

                        Phương thức thanh toán

                    </h5>

                    <?php if (empty($danhSachThanhToan)): ?>

                        <div class="alert alert-warning">

                            Chưa có phương thức thanh toán.

                        </div>

                    <?php endif; ?>

                    <?php foreach (
                        $danhSachThanhToan as $i => $pt
                    ): ?>

                        <label class="lua-chon">

                            <input type="radio"
                                   class="form-check-input"
                                   name="phuongThuc_id"
                                   value="<?= (int)$pt['id'] ?>"
                                   <?= $i === 0 ? 'checked' : '' ?>
                                   required>

                            <div>

                                <strong>

                                    <?php

                                    if ($pt['tenPhuongThuc'] === 'COD') {

                                        echo 'Thanh toán khi nhận hàng (COD)';

                                    } elseif (
                                        $pt['tenPhuongThuc'] === 'ChuyenKhoan'
                                    ) {

                                        echo 'Chuyển khoản ngân hàng';

                                    } else {

                                        echo hienThi($pt['tenPhuongThuc']);

                                    }

                                    ?>

                                </strong>

                                <p class="text-secondary
                                          small mt-2 mb-0">

                                    <?= hienThi($pt['moTa'] ?? '') ?>

                                </p>

                            </div>

                        </label>

                    <?php endforeach; ?>

                </section>

                <!-- Ghi chú -->
                <section class="khung">

                    <h5 class="fw-bold mb-3">

                        <i class="bi bi-chat-left-text chu-hong"></i>

                        Ghi chú đơn hàng

                    </h5>

                    <textarea name="ghiChu"
                              class="form-control"
                              rows="3"
                              maxlength="255"
                              placeholder="Ví dụ: Giao hàng vào buổi chiều..."></textarea>

                </section>

            </div>

            <!-- Chi tiết thanh toán -->
            <div class="col-lg-4">

                <section class="khung tom-tat">

                    <h4 class="fw-bold mb-4">

                        Chi tiết thanh toán

                    </h4>

<!-- Danh sách voucher gợi ý -->
<div class="mb-4">

    <h6 class="fw-bold mb-3" style="color: #8fbaa0;">
        <i class="bi bi-gift"></i>
        Voucher dành cho bạn
    </h6>

    <?php if (!empty($danhSachKhuyenMai)): ?>

        <?php foreach ($danhSachKhuyenMai as $voucher): ?>

           <div class="d-flex align-items-center gap-2 p-2 mb-2"
     style="background: <?= $voucher['duDieuKien'] ? '#f6fbf7' : '#f2f2f2' ?>;
            border: 1px dashed <?= $voucher['duDieuKien'] ? '#8fbaa0' : '#bdbdbd' ?>;
            border-radius: 10px;">

                <div class="text-white text-center p-2"
      style="background: <?= $voucher['duDieuKien'] ? '#8fbaa0' : '#999999' ?>;
            border-radius: 8px;
            min-width: 75px;">

                    <div class="fw-bold">

                        <?php if ($voucher['loaiGiam'] === 'PhanTram'): ?>

                            <?= (float)$voucher['giaTriGiam'] ?>%

                        <?php else: ?>

                            <?= dinhDangTien($voucher['giaTriGiam']) ?>

                        <?php endif; ?>

                    </div>

                    <small>GIẢM GIÁ</small>

                </div>

                <div class="flex-grow-1">

                    <div class="fw-bold">
                        <?= hienThi($voucher['maKhuyenMai']) ?>
                    </div>

                    <small class="d-block">
                        Đơn từ
                        <?= dinhDangTien($voucher['donToiThieu']) ?>
                    </small>

                    <?php if ($voucher['giamToiDa'] !== null): ?>

                        <small class="d-block">
                            Giảm tối đa
                            <?= dinhDangTien($voucher['giamToiDa']) ?>
                        </small>

                    <?php endif; ?>

                    <small class="text-muted">
                        HSD:
                        <?= date('d/m/Y', strtotime($voucher['ngayKetThuc'])) ?>
                    </small>
                    <?php if ($voucher['duDieuKien']): ?>

    <small class="d-block text-success fw-bold mt-1">
        <i class="bi bi-check-circle"></i>
        Đủ điều kiện áp dụng
    </small>

    <small class="d-block fw-bold"
           style="color: #8fbaa0;">
        Tiết kiệm
        <?= dinhDangTien($voucher['tienDuocGiam']) ?>
    </small>

<?php else: ?>

    <small class="d-block text-danger mt-1">
        <?= hienThi($voucher['thongBao']) ?>
    </small>

<?php endif; ?>

                </div>

                <button type="button"
                        class="btn btn-sm text-white"
                        style="background: <?= $voucher['duDieuKien'] ? '#8fbaa0' : '#999999' ?>;"
                        data-ma="<?= hienThi($voucher['maKhuyenMai']) ?>"
                        <?= !$voucher['duDieuKien'] ? 'disabled' : '' ?>
                        onclick="document.getElementById('oMaKhuyenMai').value = this.dataset.ma; document.getElementById('nutApDung').click();">
                    Chọn
                </button>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <small class="text-muted">
            Hiện chưa có voucher khả dụng.
        </small>

    <?php endif; ?>

</div>

                      <!-- Nhập mã giảm giá -->
<div class="mb-4">

    <label class="form-label fw-bold">
        <i class="bi bi-ticket-perforated"
           style="color: #8fbaa0"></i>
        Mã giảm giá
    </label>

    <div class="input-group">

        <input type="text"
               id="oMaKhuyenMai"
               class="form-control text-uppercase"
               placeholder="Nhập mã giảm giá..."
               maxlength="50">

        <button type="button"
                id="nutApDung"
                class="btn text-white"
                style="background: #8fbaa0">

            Áp dụng

        </button>

    </div>

    <input type="hidden"
           name="maKhuyenMai"
           id="maKhuyenMai"
           value="">

    <div id="thongBaoKhuyenMai"
         class="small mt-2"></div>

    <button type="button"
            id="nutBoMa"
            class="btn btn-outline-danger btn-sm mt-2 d-none">

        Bỏ mã giảm giá

    </button>

</div>

<hr>
                    <div class="d-flex
                                justify-content-between mb-3">

                        <span>Số lượng</span>

                        <strong>

                            <?= $tongSoLuong ?> chiếc

                        </strong>

                    </div>

                    <div class="d-flex
                                justify-content-between mb-3">

                        <span>Tiền hàng</span>

                        <strong>

                            <?= dinhDangTien($tienHang) ?>

                        </strong>

                    </div>

                    <div class="d-flex
                                justify-content-between mb-3">

                        <span>Phí vận chuyển</span>

                        <strong>

                            <?= dinhDangTien($phiVanChuyen) ?>

                        </strong>

                    </div>

                    <div class="d-flex
                                justify-content-between mb-3">

                        <span>Giảm giá</span>

                        <strong class="text-success" id="hienThiGiamGia">

                            -<?= dinhDangTien($tienGiamGia) ?>

                        </strong>

                    </div>

                    <hr>

                    <div class="mb-4">

                        <span>Tổng thanh toán</span>

                        <div class="tong-tien" id="hienThiTongTien">

                            <?= dinhDangTien($tongTien) ?>

                        </div>

                    </div>

                    <button type="submit"
                            id="nutDatHang"
                            class="nut-hong w-100"
                            <?= !$coTheDatHang ? 'disabled' : '' ?>>

                        <i class="bi bi-bag-check"></i>

                        XÁC NHẬN ĐẶT HÀNG

                    </button>

                    <?php if (!$coTheDatHang): ?>

                        <p class="text-danger small mt-3">

                            Vui lòng bổ sung địa chỉ
                            và phương thức thanh toán.

                        </p>

                    <?php endif; ?>

                    <div class="text-center
                                text-secondary small mt-4">

                        <i class="bi bi-shield-check"></i>

                        Thông tin mua hàng được bảo mật

                    </div>

                </section>

            </div>

        </div>

    </form>

</main>

<footer class="text-center">

    <h5 class="fw-bold">BADMINTON SHOP</h5>

    <p class="mb-0">

        Website bán quần áo cầu lông - Nhóm 5

    </p>

</footer>

<script>

const formDatHang =
    document.getElementById('formDatHang');

const nutDatHang =
    document.getElementById('nutDatHang');

formDatHang.addEventListener('submit', function(e) {

    if (!confirm('Bạn có chắc chắn muốn đặt hàng không?')) {

        e.preventDefault();
        return;

    }

    // Tạm khóa nút để hạn chế gửi nhiều lần
    nutDatHang.disabled = true;

    nutDatHang.textContent = 'ĐANG XỬ LÝ...';

});

</script>
<script>
document.getElementById('nutApDung')
    .addEventListener('click', async function() {

    const oMa = document.getElementById('oMaKhuyenMai');
    const thongBao = document.getElementById('thongBaoKhuyenMai');
    const maAn = document.getElementById('maKhuyenMai');
    const nutBoMa = document.getElementById('nutBoMa');

    const ma = oMa.value.trim().toUpperCase();

    maAn.value = '';
    document.getElementById('hienThiGiamGia').textContent =
    '-0 đ';

document.getElementById('hienThiTongTien').textContent =
    Number(<?= json_encode((float)$tienHang + (float)$phiVanChuyen) ?>)
    .toLocaleString('vi-VN') + ' đ';
    nutBoMa.classList.add('d-none');

    if (ma === '') {
        thongBao.className = 'small mt-2 text-danger';
        thongBao.textContent = 'Vui lòng nhập mã giảm giá!';
        return;
    }

    const duLieu = new FormData();

    duLieu.append('maKhuyenMai', ma);

    duLieu.append(
        'maBaoMat',
        <?= json_encode($_SESSION['maBaoMat']) ?>
    );

    this.disabled = true;
    this.textContent = 'Đang kiểm tra...';
    oMa.disabled = true;

    try {

        const phanHoi = await fetch(
            'ap_dung_khuyen_mai.php',
            {
                method: 'POST',
                body: duLieu
            }
        );

        const ketQua = await phanHoi.json();

        if (ketQua.thanhCong) {

            maAn.value = ketQua.maKhuyenMai;
            document.getElementById('hienThiGiamGia').textContent =
    '-' + Number(ketQua.tienGiamGia).toLocaleString('vi-VN') + ' đ';

document.getElementById('hienThiTongTien').textContent =
    Number(ketQua.tongTien).toLocaleString('vi-VN') + ' đ';

            thongBao.className = 'small mt-2 text-success';

            thongBao.textContent =
                'Áp dụng thành công! Giảm '
                + Number(ketQua.tienGiamGia)
                    .toLocaleString('vi-VN')
                + ' đ';

            nutBoMa.classList.remove('d-none');

        } else {

            thongBao.className = 'small mt-2 text-danger';
            thongBao.textContent = ketQua.thongBao;

        }

    } catch (loi) {

        thongBao.className = 'small mt-2 text-danger';

        thongBao.textContent =
            'Không thể kiểm tra mã giảm giá!';

        console.error(loi);

    } finally {

        this.disabled = false;
        this.textContent = 'Áp dụng';
        oMa.disabled = false;

    }
});

document.getElementById('nutBoMa')
    .addEventListener('click', function() {

    document.getElementById('oMaKhuyenMai').value = '';
    document.getElementById('maKhuyenMai').value = '';
    document.getElementById('thongBaoKhuyenMai').textContent = '';
        document.getElementById('hienThiGiamGia').textContent = '0 đ';

document.getElementById('hienThiTongTien').textContent =
    <?= json_encode(dinhDangTien($tienHang + $phiVanChuyen)) ?>;
    this.classList.add('d-none');
});

document.getElementById('oMaKhuyenMai')
    .addEventListener('input', function() {

    document.getElementById('maKhuyenMai').value = '';
    document.getElementById('thongBaoKhuyenMai').textContent = '';
           document.getElementById('hienThiGiamGia').textContent = '0 đ';

document.getElementById('hienThiTongTien').textContent =
    <?= json_encode(dinhDangTien($tienHang + $phiVanChuyen)) ?>;
    document.getElementById('nutBoMa')
        .classList.add('d-none');
});
</script>
</body>
</html>
