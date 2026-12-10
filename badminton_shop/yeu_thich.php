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

// Lấy danh sách sản phẩm yêu thích
$cauLenh = $ketNoi->prepare(
    "SELECT sp.id, sp.tenSP, sp.hinhAnh,
            th.tenThuongHieu, yt.ngayThem,
            (
                SELECT MIN(bt.giaBan)
                FROM bien_the bt
                WHERE bt.sanPham_id = sp.id
                  AND bt.trangThai = 1
            ) AS giaBan,
            (
                SELECT COALESCE(SUM(kh.soLuongTon), 0)
                FROM bien_the bt
                JOIN kho_hang kh
                    ON bt.id = kh.bienThe_id
                WHERE bt.sanPham_id = sp.id
                  AND bt.trangThai = 1
            ) AS soLuongTon,
            CASE
                WHEN sp.trangThai = 1
                 AND dm.trangThai = 1
                 AND th.trangThai = 1
                THEN 1 ELSE 0
            END AS dangBan
     FROM yeu_thich yt
     JOIN khach_hang k
        ON yt.khachHang_id = k.id
     JOIN san_pham sp
        ON yt.sanPham_id = sp.id
     JOIN thuong_hieu th
        ON sp.thuongHieu_id = th.id
     JOIN danh_muc dm
        ON sp.danhMuc_id = dm.id
     WHERE k.taiKhoan_id = ?
       AND k.trangThai = 1
     ORDER BY yt.ngayThem DESC, yt.id DESC"
);

$cauLenh->execute([
    $_SESSION['taiKhoan_id']
]);

$danhSachYeuThich = $cauLenh->fetchAll();
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Sản phẩm yêu thích - Badminton Shop</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet">

    <style>

        body {
            background: #f6fbf7;
            font-family: Arial, sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        header {
            background: #294b36;
            color: white;
            padding: 20px;
            text-align: center;
        }

        header a {
            color: white;
            text-decoration: none;
            font-size: 25px;
            font-weight: bold;
            font-style: italic;
        }

        main {
            flex: 1;
        }

        .tieu-de {
            color: #8fbaa0;
            font-weight: bold;
        }

        .the-san-pham {
            position: relative;
            background: white;
            border: 1px solid #dcebe0;
            border-radius: 16px;
            overflow: hidden;
            height: 100%;
            transition: 0.3s;
        }

        .the-san-pham:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px #294b3620;
        }

        .anh-san-pham {
            width: 100%;
            height: 250px;
            object-fit: contain;
            padding: 15px;
            background: #f6fbf7;
        }

        .nut-xoa {
            position: absolute;
            top: 12px;
            right: 12px;
            width: 42px;
            height: 42px;
            border: none;
            border-radius: 50%;
            background: #8fbaa0;
            color: white;
            font-size: 19px;
            z-index: 2;
        }

        .nut-xoa:hover {
            background: #294b36;
        }

        .gia-ban {
            color: #6f987e;
            font-size: 23px;
            font-weight: bold;
        }

        .nut-hong {
            background: #8fbaa0;
            color: white;
            border: none;
            border-radius: 9px;
            padding: 12px;
            font-weight: bold;
            text-decoration: none;
            display: block;
            text-align: center;
        }

        .nut-hong:hover {
            background: #294b36;
            color: white;
        }

        .danh-sach-trong {
            background: white;
            border-radius: 20px;
            padding: 60px 20px;
            text-align: center;
        }

        .danh-sach-trong i {
            font-size: 75px;
            color: #6f987e;
        }

        footer {
            background: #294b36;
            color: white;
            padding: 25px;
            text-align: center;
        }

    </style>

</head>

<body>

<header>
    <a href="index.php">
        BADMINTON SHOP
    </a>
</header>

<main class="container py-5">

    <a href="index.php"
       class="text-decoration-none text-secondary">

        <i class="bi bi-arrow-left"></i>
        Quay về trang chủ

    </a>

    <div class="text-center my-4">

        <h2 class="tieu-de">

            <i class="bi bi-heart-fill"></i>

            SẢN PHẨM YÊU THÍCH

        </h2>

        <p class="text-secondary">

            Bạn có
            <strong id="soLuongYeuThich">
                <?= count($danhSachYeuThich) ?>
            </strong>
            sản phẩm yêu thích

        </p>

    </div>

    <div id="thongBao"></div>

    <?php if (empty($danhSachYeuThich)): ?>

        <div class="danh-sach-trong">

            <i class="bi bi-heart"></i>

            <h4 class="mt-3">
                Chưa có sản phẩm yêu thích
            </h4>

            <p class="text-secondary">

                Hãy lưu lại những sản phẩm
                mà bạn yêu thích nhé!

            </p>

            <a href="index.php"
               class="nut-hong d-inline-block px-4">

                TIẾP TỤC MUA SẮM

            </a>

        </div>

    <?php else: ?>

        <div class="row g-4">

            <?php foreach ($danhSachYeuThich as $sp): ?>

                <?php
                $duongDanAnh = 'hinh_anh/san_pham/'
                    . basename((string)$sp['hinhAnh']);
                ?>

                <div class="col-12 col-sm-6 col-lg-3">

                    <div class="the-san-pham d-flex flex-column">

                        <button type="button"
                                class="nut-xoa"
                                data-san-pham="<?= (int)$sp['id'] ?>"
                                aria-label="Bỏ yêu thích"
                                title="Bỏ yêu thích">

                            <i class="bi bi-heart-fill"></i>

                        </button>

                        <?php if (
                            !empty($sp['hinhAnh']) &&
                            is_file(__DIR__ . '/' . $duongDanAnh)
                        ): ?>

                            <img
                                src="<?= hienThi($duongDanAnh) ?>"
                                class="anh-san-pham"
                                alt="<?= hienThi($sp['tenSP']) ?>">

                        <?php else: ?>

                            <div class="anh-san-pham d-flex
                                        align-items-center
                                        justify-content-center">

                                <i class="bi bi-image fs-1
                                          text-secondary"></i>

                            </div>

                        <?php endif; ?>

                        <div class="p-3 d-flex flex-column flex-grow-1">

                            <small class="text-secondary fw-bold">

                                <?= hienThi($sp['tenThuongHieu']) ?>

                            </small>

                            <h5 class="fw-bold mt-2">

                                <?= hienThi($sp['tenSP']) ?>

                            </h5>

                            <div class="gia-ban mt-3">

                                <?php if ($sp['giaBan'] !== null): ?>

                                    <?= number_format(
                                        $sp['giaBan'], 0, ',', '.'
                                    ) ?> đ

                                <?php else: ?>

                                    Chưa có giá

                                <?php endif; ?>

                            </div>

                            <div class="my-2">

                                <?php if (!$sp['dangBan']): ?>

                                    <small class="text-danger">
                                        Ngừng kinh doanh
                                    </small>

                                <?php elseif ($sp['soLuongTon'] > 0): ?>

                                    <small class="text-success">

                                        <i class="bi bi-check-circle-fill"></i>
                                        Còn hàng

                                    </small>

                                <?php else: ?>

                                    <small class="text-danger">

                                        <i class="bi bi-x-circle-fill"></i>
                                        Hết hàng

                                    </small>

                                <?php endif; ?>

                            </div>

                            <div class="mt-auto">

                                <?php if ($sp['dangBan']): ?>

                                    <a
                                        href="chi_tiet_san_pham.php?id=<?= (int)$sp['id'] ?>"
                                        class="nut-hong mt-3">

                                        <i class="bi bi-bag"></i>
                                        Xem chi tiết

                                    </a>

                                <?php else: ?>

                                    <button class="btn btn-secondary w-100 mt-3"
                                            disabled>

                                        Không còn kinh doanh

                                    </button>

                                <?php endif; ?>

                            </div>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</main>

<footer>

    <h5 class="fw-bold">
        BADMINTON SHOP
    </h5>

    <p class="mb-0">
        Website bán quần áo cầu lông - Nhóm 5
    </p>

</footer>

<script>

document.querySelectorAll('.nut-xoa').forEach(function(nut) {

    nut.addEventListener('click', async function() {

        if (!confirm('Bạn muốn bỏ sản phẩm này khỏi yêu thích?')) {
            return;
        }

        const duLieu = new FormData();

        duLieu.append(
            'sanPham_id',
            this.dataset.sanPham
        );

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

                window.location.reload();

            } else {

                alert(ketQua.thongBao);

            }

        } catch (loi) {

            alert('Có lỗi xảy ra! Vui lòng thử lại.');

        } finally {

            this.disabled = false;

        }

    });

});

</script>

</body>

</html>