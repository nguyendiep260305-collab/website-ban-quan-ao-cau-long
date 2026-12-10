
<?php
require_once __DIR__ . '/cau_hinh/phan_quyen.php';

kiemTraPhienDangNhap();

if (empty($_SESSION['maBaoMat'])) {
    $_SESSION['maBaoMat'] = bin2hex(random_bytes(32));
}

$daDangNhap = isset($_SESSION['taiKhoan_id']);
// Lấy danh sách sản phẩm yêu thích
$danhSachYeuThich = [];

if (
    $daDangNhap &&
    ($_SESSION['vaiTro'] ?? '') === 'KhachHang'
) {

    $cauLenh = $ketNoi->prepare(
        "SELECT yt.sanPham_id
         FROM yeu_thich yt
         JOIN khach_hang kh
            ON yt.khachHang_id = kh.id
         JOIN tai_khoan tk
            ON kh.taiKhoan_id = tk.id
         WHERE kh.taiKhoan_id = ?
           AND kh.trangThai = 1
           AND tk.trangThai = 1"
    );

    $cauLenh->execute([
        $_SESSION['taiKhoan_id']
    ]);

    $danhSachYeuThich = array_map(
        'intval',
        $cauLenh->fetchAll(PDO::FETCH_COLUMN)
    );

}

// Hàm hiển thị dữ liệu an toàn
function hienThi($giaTri) {
    return htmlspecialchars(
        (string)$giaTri,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Lấy danh mục sản phẩm
$danhSachDanhMuc = $ketNoi->query(
    "SELECT *
     FROM danh_muc
     WHERE trangThai = 1
     ORDER BY thuTuHienThi, id"
)->fetchAll();

// Lấy thông tin tìm kiếm
$tuKhoa = is_string($_GET['tuKhoa'] ?? null)
    ? trim($_GET['tuKhoa'])
    : '';

$danhMuc_id = filter_input(
    INPUT_GET,
    'danhMuc_id',
    FILTER_VALIDATE_INT
);

// Lấy sản phẩm và tồn kho từ MySQL
$sql = "SELECT sp.*,
               dm.tenDanhMuc,
               th.tenThuongHieu,
               MIN(bt.giaBan) AS giaThapNhat,
               MAX(bt.giaBan) AS giaCaoNhat,
               COALESCE(SUM(kh.soLuongTon), 0)
                   AS tongTonKho
        FROM san_pham sp
        JOIN danh_muc dm
            ON sp.danhMuc_id = dm.id
        JOIN thuong_hieu th
            ON sp.thuongHieu_id = th.id
        LEFT JOIN bien_the bt
            ON sp.id = bt.sanPham_id
            AND bt.trangThai = 1
        LEFT JOIN kho_hang kh
            ON bt.id = kh.bienThe_id
        WHERE sp.trangThai = 1
          AND dm.trangThai = 1
          AND th.trangThai = 1";

$thamSo = [];

// Tìm kiếm theo tên sản phẩm hoặc thương hiệu
if ($tuKhoa !== '') {

    $sql .= " AND (
        sp.tenSP LIKE ?
        OR th.tenThuongHieu LIKE ?
    )";

    $thamSo[] = "%$tuKhoa%";
    $thamSo[] = "%$tuKhoa%";
}

// Lọc theo danh mục
if ($danhMuc_id && $danhMuc_id > 0) {

    $sql .= " AND sp.danhMuc_id = ?";

    $thamSo[] = $danhMuc_id;
}

$sql .= " GROUP BY sp.id,
                   sp.tenSP,
                   sp.moTa,
                   sp.hinhAnh,
                   sp.trangThai,
                   sp.danhMuc_id,
                   sp.thuongHieu_id,
                   dm.tenDanhMuc,
                   th.tenThuongHieu
          ORDER BY sp.id DESC";

$cauLenh = $ketNoi->prepare($sql);

$cauLenh->execute($thamSo);

$danhSachSanPham = $cauLenh->fetchAll();
?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Badminton Shop - Quần áo cầu lông</title>

    <!-- Bootstrap CSS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet">

    <!-- CSS riêng -->
    <link rel="stylesheet" href="giao_dien/trang_chu.css?v=20261205">
</head>

<body>

<!-- Thanh trên cùng -->
<div class="thanh-tren">

    <div class="container">

        <div class="d-flex justify-content-between
                    align-items-center flex-wrap gap-2">

            <span>

                <i class="bi bi-shop"></i>

                BADMINTON SHOP - NHÓM 5

            </span>

            <div>

                <?php if ($daDangNhap): ?>

                    Xin chào,

                    <strong>

                        <?= hienThi($_SESSION['tenDangNhap']) ?>

                    </strong>
                       <?php if (($_SESSION['vaiTro'] ?? '') === 'KhachHang'): ?>

    <a href="tai_khoan_cua_toi.php"
       class="text-white text-decoration-none ms-3">

        <i class="bi bi-person-circle"></i>
        Tài khoản của tôi

    </a>

<?php endif; ?>
                    <?php if (in_array(
                        $_SESSION['vaiTro'] ?? '',
                        ['Admin', 'NhanVien'],
                        true
                    )): ?>

                        <a href="quan_tri/index.php">

                            Quản trị

                        </a>

                    <?php endif; ?>

                    <form method="POST"
                          action="dang_xuat.php"
                          class="d-inline">

                        <input type="hidden"
                               name="maBaoMat"
                               value="<?= hienThi($_SESSION['maBaoMat']) ?>">

                        <button type="submit"
                                class="btn btn-sm btn-outline-light ms-2">

                            Đăng xuất

                        </button>

                    </form>

                <?php else: ?>

                    <a href="dang_nhap.php">

                        <i class="bi bi-person"></i>

                        Đăng nhập

                    </a>

                    <a href="dang_ky.php">

                        Đăng ký

                    </a>

                <?php endif; ?>

            </div>

        </div>

    </div>

</div>

<!-- Header -->
<header class="dau-trang">

    <div class="container">

        <div class="row align-items-center g-3">

            <div class="col-md-3">

                <a href="index.php">

                    <div class="logo">

                        BADMINTON

                    </div>

                    <div class="logo-phu">

                        SPORT SHOP

                    </div>

                </a>

            </div>

            <div class="col-md-7">

                <form method="GET"
                      action="index.php#san-pham">

                    <div class="input-group o-tim-kiem">

                        <input type="text"
                               name="tuKhoa"
                               class="form-control"
                               placeholder="Bạn muốn tìm sản phẩm gì?"
                               value="<?= hienThi($tuKhoa) ?>">

                        <button type="submit"
                                class="nut-tim-kiem">

                            <i class="bi bi-search"></i>

                        </button>

                    </div>

                </form>

            </div>

<div class="col-md-2 d-flex align-items-center justify-content-end gap-4">

    <a href="yeu_thich.php"
       class="d-flex flex-column align-items-center text-decoration-none text-nowrap"
       style="color: #8fbaa0;">

<div class="position-relative">

    <i class="bi bi-heart fs-3"></i>

    <span id="soLuongYeuThich"
          class="position-absolute top-0 start-100 translate-middle badge rounded-pill"
          style="background: #8fbaa0; font-size: 11px;">

        <?= count($danhSachYeuThich) ?>

    </span>

</div>        <span class="fw-bold">Yêu thích</span>

    </a>

    <a href="gio_hang.php"
       class="d-flex flex-column align-items-center text-decoration-none text-nowrap"
       style="color: #8fbaa0;">

        <i class="bi bi-cart3 fs-3"></i>
        <span class="fw-bold">Giỏ hàng</span>

    </a>

</div>

        </div>

    </div>

</header>

<!-- Menu -->
<nav class="menu-chinh">

    <div class="container">

        <div class="d-flex flex-wrap">

            <a href="index.php">

                <i class="bi bi-house-door"></i>

                Trang chủ

            </a>

            <?php foreach ($danhSachDanhMuc as $dm): ?>

                <a href="index.php?danhMuc_id=<?= (int)$dm['id'] ?>#san-pham">

                    <?= hienThi($dm['tenDanhMuc']) ?>

                </a>

            <?php endforeach; ?>

        </div>

    </div>

</nav>


<!-- Banner tự động chuyển ảnh -->
<section class="banner-moi">

    <div id="bannerTrangChu"
         class="carousel slide"
         data-bs-ride="carousel"
         data-bs-interval="5000">

        <!-- Nút chấm tròn -->
        <div class="carousel-indicators">

            <button type="button"
                    data-bs-target="#bannerTrangChu"
                    data-bs-slide-to="0"
                    class="active"
                    aria-current="true"
                    aria-label="Banner 1">
            </button>

            <button type="button"
                    data-bs-target="#bannerTrangChu"
                    data-bs-slide-to="1"
                    aria-label="Banner 2">
            </button>

            <button type="button"
                    data-bs-target="#bannerTrangChu"
                    data-bs-slide-to="2"
                    aria-label="Banner 3">
            </button>

        </div>

        <!-- Danh sách ảnh -->
        <div class="carousel-inner">

            <div class="carousel-item active">

                <a href="#san-pham">

                  <img src="hinh_anh/banner/banner_moi.jpg"
     class="anh-banner"
     alt="Bộ sưu tập cầu lông">

                </a>

            </div>

            <div class="carousel-item">

                <a href="#san-pham">

                    <img src="hinh_anh/banner/banner2.jpg"
                         class="anh-banner"
                         alt="Thời trang cầu lông">

                </a>

            </div>

            <div class="carousel-item">

                <a href="#san-pham">

                    <img src="hinh_anh/banner/banner3.jpg"
                         class="anh-banner"
                         alt="Trang phục thể thao">

                </a>

            </div>

        </div>

        <!-- Nút chuyển ảnh bên trái -->
        <button class="carousel-control-prev"
                type="button"
                data-bs-target="#bannerTrangChu"
                data-bs-slide="prev">

            <span class="carousel-control-prev-icon"
                  aria-hidden="true"></span>

            <span class="visually-hidden">Ảnh trước</span>

        </button>

        <!-- Nút chuyển ảnh bên phải -->
        <button class="carousel-control-next"
                type="button"
                data-bs-target="#bannerTrangChu"
                data-bs-slide="next">

            <span class="carousel-control-next-icon"
                  aria-hidden="true"></span>

            <span class="visually-hidden">Ảnh tiếp theo</span>

        </button>

    </div>

</section>



<!-- Thông tin dịch vụ -->
<section class="chinh-sach">

    <div class="container">

        <div class="row text-center g-3">

            <div class="col-4">

                <i class="bi bi-truck"></i>

                <h6 class="mt-2 fw-bold">

                    Giao hàng toàn quốc

                </h6>

            </div>

            <div class="col-4">

                <i class="bi bi-shield-check"></i>

                <h6 class="mt-2 fw-bold">

                    Mua hàng an tâm

                </h6>

            </div>

            <div class="col-4">

                <i class="bi bi-headset"></i>

                <h6 class="mt-2 fw-bold">

                    Hỗ trợ khách hàng

                </h6>

            </div>

        </div>

    </div>

</section>


<!-- Danh mục sản phẩm -->
<section class="khu-danh-muc">

    <div class="container">

        <div class="tieu-de-danh-muc">

            <span>BADMINTON COLLECTION</span>

            <h2>DANH MỤC SẢN PHẨM</h2>

            <p>Khám phá phong cách cầu lông của bạn</p>

        </div>

        <?php

    $anhDanhMuc = [
    1 => 'ao.jpg',
    2 => 'giay.jpg',
    3 => 'balo.jpg',
    4 => 'vot.jpg'
];
        ?>

        <div class="row g-4 justify-content-center">

            <?php foreach ($danhSachDanhMuc as $dm): ?>

                <?php

                $tenDanhMuc = $dm['tenDanhMuc'];

                $tenAnh = $anhDanhMuc[(int)$dm['id']] ?? '';

                $duongDanAnh = 'hinh_anh/danh_muc/' . $tenAnh;

                ?>

                <div class="col-6 col-md-3">

                    <a href="index.php?danhMuc_id=<?= (int)$dm['id'] ?>#san-pham"
                       class="the-danh-muc-moi">

                        <div class="khung-anh-danh-muc">

                            <?php if (
                                $tenAnh !== '' &&
                                is_file(__DIR__ . '/' . $duongDanAnh)
                            ): ?>

                                <img src="<?= hienThi($duongDanAnh) ?>"
                                     alt="<?= hienThi($tenDanhMuc) ?>">

                            <?php else: ?>

                                <i class="bi bi-grid"></i>

                            <?php endif; ?>

                        </div>

                        <div class="noi-dung-danh-muc">

                            <h5>
                                <?= hienThi($tenDanhMuc) ?>
                            </h5>

                            <span>
                                Khám phá ngay
                                <i class="bi bi-arrow-right"></i>
                            </span>

                        </div>

                    </a>

                </div>

            <?php endforeach; ?>

        </div>

    </div>

</section>


<!-- Danh sách sản phẩm -->
<?php

$coBoLoc = ($tuKhoa !== '' || $danhMuc_id);

$danhSachMoiNhat = $coBoLoc
    ? $danhSachSanPham
    : array_slice($danhSachSanPham, 0, 8);

$danhSachNoiBat = array_values(
    array_filter(
        array_slice($danhSachSanPham, 8),
        function ($sp) {
            return $sp['tongTonKho'] > 0
                && $sp['giaThapNhat'] !== null;
        }
    )
);

$danhSachNoiBat = array_slice($danhSachNoiBat, 0, 4);
function hienThiTheSanPham($sp, $nhan) {
    global $danhSachYeuThich;

$daYeuThich = in_array(
    (int)$sp['id'],
    $danhSachYeuThich,
    true
);

    $duongDanAnh = 'hinh_anh/san_pham/'
        . basename($sp['hinhAnh'] ?? '');

    ?>

    <div class="col-6 col-md-4 col-lg-3">

        <div class="the-san-pham-moi">

            <div class="khung-anh-san-pham">

                <?php if ($nhan !== ''): ?>

                    <span class="nhan-san-pham">
                        <?= hienThi($nhan) ?>
                    </span>

                <?php endif; ?>
              <button type="button"
    class="nut-yeu-thich <?= $daYeuThich ? 'da-yeu-thich' : '' ?>"
    data-san-pham="<?= (int)$sp['id'] ?>"
    aria-label="Yêu thích sản phẩm"
    aria-pressed="<?= $daYeuThich ? 'true' : 'false' ?>"
    title="<?= $daYeuThich ? 'Bỏ yêu thích' : 'Thêm vào yêu thích' ?>">

    <i class="bi <?= $daYeuThich ? 'bi-heart-fill' : 'bi-heart' ?>"></i>

</button>
                <a href="chi_tiet_san_pham.php?id=<?= (int)$sp['id'] ?>">

                    <?php if (
                        !empty($sp['hinhAnh']) &&
                        is_file(__DIR__ . '/' . $duongDanAnh)
                    ): ?>

                        <img src="<?= hienThi($duongDanAnh) ?>"
                             alt="<?= hienThi($sp['tenSP']) ?>"
                             loading="lazy">

                    <?php else: ?>

                        <div class="anh-thay-the">

                            <i class="bi bi-image"></i>

                        </div>

                    <?php endif; ?>

                </a>

            </div>

            <div class="noi-dung-san-pham">

                <div class="thuong-hieu-moi">

                    <?= hienThi($sp['tenThuongHieu']) ?>

                </div>

                <a class="ten-san-pham-moi"
                   href="chi_tiet_san_pham.php?id=<?= (int)$sp['id'] ?>">

                    <?= hienThi($sp['tenSP']) ?>

                </a>

                <div class="gia-san-pham-moi">

                    <?php if ($sp['giaThapNhat'] !== null): ?>

                        <?php if (
                            $sp['giaThapNhat'] !=
                            $sp['giaCaoNhat']
                        ): ?>

                            <small>Từ</small>

                        <?php endif; ?>

                        <?= number_format(
                            $sp['giaThapNhat'],
                            0,
                            ',',
                            '.'
                        ) ?> đ

                    <?php else: ?>

                        Chưa có giá

                    <?php endif; ?>

                </div>

                <div class="trang-thai-san-pham">

                    <?php if ($sp['tongTonKho'] > 0): ?>

                        <span class="text-success">

                            <i class="bi bi-check-circle-fill"></i>
                            Còn hàng

                        </span>

                    <?php else: ?>

                        <span class="text-danger">

                            <i class="bi bi-x-circle-fill"></i>
                            Hết hàng

                        </span>

                    <?php endif; ?>

                </div>

                <a href="chi_tiet_san_pham.php?id=<?= (int)$sp['id'] ?>"
                   class="nut-chi-tiet-moi">

                    <i class="bi bi-bag"></i>

                    Xem chi tiết

                </a>

            </div>

        </div>

    </div>

    <?php
}

?>

<!-- Sản phẩm mới nhất -->
<section class="khu-san-pham" id="san-pham">

    <div class="container">

        <div class="tieu-de-danh-muc">

            <span>BADMINTON COLLECTION</span>

            <h2>

                <?php if ($tuKhoa !== ''): ?>

                    KẾT QUẢ TÌM KIẾM

                <?php elseif ($danhMuc_id): ?>

                    SẢN PHẨM THEO DANH MỤC

                <?php else: ?>

                    SẢN PHẨM MỚI NHẤT

                <?php endif; ?>

            </h2>

            <p>
                Tự tin thể hiện phong cách trên sân đấu
            </p>

        </div>

        <?php if ($coBoLoc): ?>

            <div class="mb-4">

                Tìm thấy

                <strong>
                    <?= count($danhSachSanPham) ?>
                </strong>

                sản phẩm.

                <a href="index.php#san-pham"
                   class="btn btn-sm btn-outline-danger ms-2">

                    Xóa bộ lọc

                </a>

            </div>

        <?php endif; ?>

        <div class="row g-4">

           <?php foreach ($danhSachMoiNhat as $sp): ?>

                <?php hienThiTheSanPham(
                    $sp,
                    $coBoLoc ? '' : 'NEW'
                ); ?>

            <?php endforeach; ?>

            <?php if (empty($danhSachSanPham)): ?>

                <div class="col-12">

                    <div class="text-center py-5">

                        <i class="bi bi-search fs-1"></i>

                        <h5 class="mt-3">
                            Không tìm thấy sản phẩm!
                        </h5>

                        <a href="index.php#san-pham"
                           class="btn btn-outline-danger mt-3">

                            Xem tất cả sản phẩm

                        </a>

                    </div>

                </div>

            <?php endif; ?>

        </div>

    </div>

</section>

<!-- Sản phẩm nổi bật -->
<?php if (!$coBoLoc && !empty($danhSachNoiBat)): ?>

<section class="khu-san-pham-noi-bat">

    <div class="container">

        <div class="tieu-de-danh-muc">

            <span>FEATURED COLLECTION</span>

            <h2>SẢN PHẨM NỔI BẬT</h2>

            <p>
                Khám phá những thiết kế được cửa hàng giới thiệu
            </p>

        </div>

<div class="row g-4 justify-content-center">
            <?php foreach ($danhSachNoiBat as $sp): ?>

                <?php hienThiTheSanPham($sp, 'HOT'); ?>

            <?php endforeach; ?>

        </div>

    </div>

</section>

<?php endif; ?>

<!-- Thương hiệu nổi bật -->
<section class="khu-thuong-hieu">

    <div class="container">

        <div class="tieu-de-danh-muc">

            <span>OUR BRANDS</span>

            <h2>THƯƠNG HIỆU NỔI BẬT</h2>

            <p>
                Khám phá các thương hiệu cầu lông hàng đầu
            </p>

        </div>

        <?php

        $cacThuongHieu = [
            ['ten' => 'Yonex', 'anh' => 'yonex.png'],
            ['ten' => 'Victor', 'anh' => 'victor.png'],
            ['ten' => 'Li-Ning', 'anh' => 'lining.png']
        ];

        ?>

        <div class="row g-4 justify-content-center">

            <?php foreach ($cacThuongHieu as $th): ?>

                <div class="col-6 col-md-4">

                    <a href="index.php?tuKhoa=<?= urlencode($th['ten']) ?>#san-pham"
                       class="the-thuong-hieu">

                        <?php
                        $anhTH = 'hinh_anh/thuong_hieu/'
                            . $th['anh'];
                        ?>

                        <?php if (
                            is_file(__DIR__ . '/' . $anhTH)
                        ): ?>

                            <img src="<?= hienThi($anhTH) ?>"
                                 alt="<?= hienThi($th['ten']) ?>">

                        <?php endif; ?>

                        <h5>
                            <?= hienThi($th['ten']) ?>
                        </h5>

                        <span>
                            Khám phá ngay
                            <i class="bi bi-arrow-right"></i>
                        </span>

                    </a>

                </div>

            <?php endforeach; ?>

        </div>

    </div>

</section>



</section>


<!-- Footer -->
<footer class="chan-trang-moi">

    <div class="container">

        <div class="row g-4">

            <!-- Giới thiệu cửa hàng -->
            <div class="col-12 col-md-6 col-lg-3">

                <h4 class="logo-footer">
                    BADMINTON SHOP
                </h4>

                <p>
                    Thời trang cầu lông chất lượng,
                    giúp bạn tự tin thể hiện phong cách
                    trên sân đấu.
                </p>

                <p>Đồ án website bán quần áo cầu lông - Nhóm 5</p>

            </div>

            <!-- Danh mục -->
            <div class="col-6 col-md-6 col-lg-3">

                <h5>DANH MỤC</h5>

                <?php foreach ($danhSachDanhMuc as $dm): ?>

                    <a href="index.php?danhMuc_id=<?= (int)$dm['id'] ?>#san-pham">

                        <?= hienThi($dm['tenDanhMuc']) ?>

                    </a>

                <?php endforeach; ?>

            </div>

            <!-- Hỗ trợ khách hàng -->
            <div class="col-6 col-md-6 col-lg-3">

                <h5>HỖ TRỢ KHÁCH HÀNG</h5>

                <a href="dang_nhap.php">
                    Đăng nhập tài khoản
                </a>

                <a href="dang_ky.php">
                    Đăng ký thành viên
                </a>

                <a href="gio_hang.php">
                    Giỏ hàng của bạn
                </a>

                <a href="don_hang_cua_toi.php">
                    Đơn hàng của tôi
                </a>

            </div>

            <!-- Liên hệ -->
            <div class="col-12 col-md-6 col-lg-3">

                <h5>THÔNG TIN LIÊN HỆ</h5>

                <p>
                    <i class="bi bi-geo-alt"></i>
                    Địa chỉ: Đang cập nhật
                </p>

                <p>
                    <i class="bi bi-telephone"></i>
                    Hotline: Đang cập nhật
                </p>

                <p>
                    <i class="bi bi-envelope"></i>
                    Email: Đang cập nhật
                </p>

                <h5 class="mt-4">
                    THANH TOÁN
                </h5>

                <div class="thanh-toan-footer">

                    <span>
                        <i class="bi bi-cash"></i>
                        COD
                    </span>

                    <span>
                        <i class="bi bi-qr-code"></i>
                        VietQR
                    </span>

                </div>

            </div>

        </div>

        <div class="ban-quyen">

            &copy; <?= date('Y') ?>
            Badminton Shop - Nhóm 5.
            All rights reserved.

        </div>

    </div>

</footer>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('.nut-yeu-thich').forEach(function(nut) {

    nut.addEventListener('click', async function(event) {

        event.preventDefault();
        event.stopPropagation();

        const daDangNhap = <?= json_encode($daDangNhap) ?>;

        if (!daDangNhap) {
            alert('Vui lòng đăng nhập để yêu thích sản phẩm!');
            window.location.href = 'dang_nhap.php';
            return;
        }

        const vaiTro = <?= json_encode($_SESSION['vaiTro'] ?? '') ?>;

        if (vaiTro !== 'KhachHang') {
            alert('Vui lòng sử dụng tài khoản khách hàng!');
            return;
        }

        const sanPham_id = this.dataset.sanPham;

        const duLieu = new FormData();

        duLieu.append('sanPham_id', sanPham_id);

        duLieu.append(
            'maBaoMat',
            <?= json_encode($_SESSION['maBaoMat']) ?>
        );

        this.disabled = true;

        try {

            const phanHoi = await fetch(
                'xu_ly_yeu_thich.php',
                {
                    method: 'POST',
                    body: duLieu
                }
            );

            const ketQua = await phanHoi.json();

            if (ketQua.thanhCong) {
                 const oSoLuong = document.getElementById('soLuongYeuThich');

if (oSoLuong) {
    let soLuong = Number(oSoLuong.textContent.trim()) || 0;

    soLuong += ketQua.daYeuThich ? 1 : -1;

    oSoLuong.textContent = Math.max(0, soLuong);
}
                this.classList.toggle(
                    'da-yeu-thich',
                    ketQua.daYeuThich
                );

                this.querySelector('i').className =
                    ketQua.daYeuThich
                    ? 'bi bi-heart-fill'
                    : 'bi bi-heart';

                this.setAttribute(
                    'aria-pressed',
                    String(ketQua.daYeuThich)
                );

                this.title = ketQua.daYeuThich
                    ? 'Bỏ yêu thích'
                    : 'Thêm vào yêu thích';

                alert(ketQua.thongBao);

            } else {

                alert(ketQua.thongBao);

            }

        } catch (loi) {

            console.error(loi);

            alert('Không thể xử lý yêu thích. Vui lòng thử lại!');

        } finally {

            this.disabled = false;

        }

    });

});
</script>
</body>
</html>
