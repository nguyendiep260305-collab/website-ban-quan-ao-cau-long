
<?php
require_once __DIR__ . '/cau_hinh/phan_quyen.php';

kiemTraPhienDangNhap();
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

// Lấy ID sản phẩm
$id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {
    exit("Sản phẩm không hợp lệ!");
}

// Lấy thông tin sản phẩm
$cauLenh = $ketNoi->prepare(
    "SELECT sp.*,
            dm.tenDanhMuc,
            th.tenThuongHieu
     FROM san_pham sp
     JOIN danh_muc dm
        ON sp.danhMuc_id = dm.id
     JOIN thuong_hieu th
        ON sp.thuongHieu_id = th.id
     WHERE sp.id = ?
       AND sp.trangThai = 1
       AND dm.trangThai = 1
       AND th.trangThai = 1"
);

$cauLenh->execute([$id]);

$sanPham = $cauLenh->fetch();

if (!$sanPham) {
    http_response_code(404);
    exit("Sản phẩm không tồn tại!");
}

// Lấy biến thể và tồn kho
$cauLenh = $ketNoi->prepare(
    "SELECT bt.id,
            bt.mauSac,
            bt.size,
            bt.giaBan,
            bt.hinhAnh,
            COALESCE(kh.soLuongTon, 0) AS soLuongTon
     FROM bien_the bt
     LEFT JOIN kho_hang kh
        ON bt.id = kh.bienThe_id
     WHERE bt.sanPham_id = ?
       AND bt.trangThai = 1
     ORDER BY bt.id"
);

$cauLenh->execute([$id]);

$danhSachBienThe = $cauLenh->fetchAll();

$danhSachMau = array_unique(
    array_column($danhSachBienThe, 'mauSac')
);

// Chỉ sử dụng ảnh thực sự tồn tại trong thư mục.
function layDuongDanAnh($thuMuc, $tenAnh) {
    $tenAnh = basename((string)$tenAnh);
    if ($tenAnh === '' || !is_file(__DIR__ . '/' . $thuMuc . $tenAnh)) {
        return '';
    }
    return $thuMuc . rawurlencode($tenAnh);
}

$duongDanAnh = layDuongDanAnh('hinh_anh/san_pham/', $sanPham['hinhAnh'] ?? '');
foreach ($danhSachBienThe as &$bt) {
    $bt['duongDanAnh'] = layDuongDanAnh('hinh_anh/bien_the/', $bt['hinhAnh'] ?? '');
}
unset($bt);
?>

<!DOCTYPE html>
<html lang="vi">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>
        <?= hienThi($sanPham['tenSP']) ?>
    </title>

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
            color: #294b36;
        }

        .dau-trang {
            background: #6f987e;
            padding: 18px 0;
        }

        .khung-san-pham {
            background: white;
            border-radius: 20px;
            padding: 35px;
            box-shadow: 0 8px 30px rgba(0,0,0,.06);
        }

        .anh-san-pham {
            width: 100%;
            height: 480px;
            object-fit: contain;
            border-radius: 15px;
            background: #f6fbf7;
        }

        .thuong-hieu {
            color: #6f987e;
            letter-spacing: 3px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .gia-ban {
            color: #8fbaa0;
            font-size: 34px;
            font-weight: bold;
        }

        .nut-hong {
            background: #8fbaa0;
            color: white;
            border: none;
            padding: 15px;
            border-radius: 10px;
            font-weight: bold;
        }

        .nut-hong:hover {
            background: #6f987e;
            color: white;
        }

        .nut-hong:disabled {
            background: #aaa;
            color: white;
        }

        .khung-mo-ta {
            background: white;
            border-radius: 15px;
            padding: 30px;
        }

        .chan-trang {
            background: #294b36;
            color: white;
            padding: 30px;
            margin-top: 50px;
        }

        @media (max-width: 768px) {

            .khung-san-pham {
                padding: 18px;
            }

            .anh-san-pham {
                height: 320px;
            }

        }


        .btn-danger {
            background-color: #8fbaa0;
            border-color: #8fbaa0;
            color: #294b36;
        }

        .btn-danger:hover,
        .btn-danger:focus {
            background-color: #6f987e;
            border-color: #6f987e;
            color: #fff;
        }

        .btn-outline-danger {
            color: #6f987e;
            border-color: #8fbaa0;
        }

        .btn-outline-danger:hover,
        .btn-outline-danger:focus {
            background-color: #e6f2e9;
            border-color: #6f987e;
            color: #294b36;
        }

        .text-danger,
        .bi.text-danger {
            color: #6f987e !important;
        }

        .form-select:focus,
        .form-control:focus {
            border-color: #8fbaa0;
            box-shadow: 0 0 0 .25rem rgba(143, 186, 160, .2);
        }

        .table {
            --bs-table-color: #294b36;
        }

    </style>

</head>

<body>

<header class="dau-trang">

    <div class="container d-flex
                justify-content-between
                align-items-center">

        <a href="index.php"
           class="text-white text-decoration-none
                  fs-3 fw-bold">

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

<?php if (!empty($_SESSION['thongBaoGioHang'])): ?>

    <div class="alert alert-success">

        <i class="bi bi-check-circle-fill"></i>

        <?= hienThi($_SESSION['thongBaoGioHang']) ?>

    </div>

    <?php unset($_SESSION['thongBaoGioHang']); ?>

<?php endif; ?>


    <!-- Đường dẫn điều hướng -->
    <div class="mb-4 text-secondary">

        <a href="index.php"
           class="text-decoration-none text-secondary">

            Trang chủ

        </a>

        /

        <?= hienThi($sanPham['tenDanhMuc']) ?>

        /

        <?= hienThi($sanPham['tenSP']) ?>

    </div>

    <div class="khung-san-pham">

        <div class="row g-5">

            <!-- Hình ảnh sản phẩm -->
            <div class="col-lg-6">

                <img id="anhSanPham"
                     <?php if ($duongDanAnh !== ''): ?>
                         src="<?= hienThi($duongDanAnh) ?>"
                     <?php else: ?>hidden<?php endif; ?>
                     alt="<?= hienThi($sanPham['tenSP']) ?>"
                     class="anh-san-pham">
                <div id="khongCoAnh" class="bg-light rounded text-center py-5"
                     <?= $duongDanAnh !== '' ? 'hidden' : '' ?>>
                    <i class="bi bi-image fs-1"></i>
                    <p>Chưa có hình ảnh</p>
                </div>
                <p id="chuThichAnh" class="text-center text-secondary mt-2" aria-live="polite"></p>

            </div>

            <!-- Thông tin sản phẩm -->
            <div class="col-lg-6">

                <div class="thuong-hieu">

                    <?= hienThi(
                        $sanPham['tenThuongHieu']
                    ) ?>

                </div>

                <h1 class="fw-bold mt-3">

                    <?= hienThi($sanPham['tenSP']) ?>

                </h1>

                <p class="text-secondary">

                    Mã sản phẩm: SP<?= (int)$sanPham['id'] ?>

                </p>

                <div class="gia-ban"
                     id="giaBan">

                    Chọn màu và size

                </div>

                <hr>

                <form method="POST"
                      action="them_gio_hang.php"
                      id="formMuaHang">

                    <input type="hidden"
                           name="maBaoMat"
                           value="<?= hienThi($_SESSION['maBaoMat']) ?>">

                    <input type="hidden"
                           name="bienThe_id"
                           id="bienThe_id">

                    <!-- Chọn màu sắc -->
                    <div class="mb-4">

                        <label class="form-label fw-bold">

                            Màu sắc

                        </label>

                        <select id="mauSac"
                                class="form-select"
                                required>

                            <option value="">

                                -- Chọn màu sắc --

                            </option>

                            <?php foreach ($danhSachMau as $mau): ?>

                                <option value="<?= hienThi($mau) ?>">

                                    <?= hienThi($mau) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <!-- Chọn size -->
                    <div class="mb-4">

                        <label class="form-label fw-bold">

                            Kích thước

                        </label>

                        <select id="size"
                                class="form-select"
                                required disabled>

                            <option value="">

                                -- Chọn size --

                            </option>

                        </select>

                    </div>

                    <!-- Tồn kho -->
                    <div id="thongBaoTonKho"
                         class="mb-3 text-secondary">

                        Vui lòng chọn màu sắc và size.

                    </div>

                    <!-- Số lượng -->
                    <label class="form-label fw-bold">

                        Số lượng

                    </label>

                    <div class="input-group mb-4"
                         style="max-width: 170px">

                        <button type="button"
                                class="btn btn-outline-secondary"
                                id="giam">

                            −

                        </button>

                        <input type="number"
                               name="soLuong"
                               id="soLuong"
                               class="form-control text-center"
                               value="1"
                               min="1"
                               required
                               disabled>

                        <button type="button"
                                class="btn btn-outline-secondary"
                                id="tang">

                            +

                        </button>

                    </div>

                    <div class="mb-3">

                        Tạm tính:

                        <strong id="tamTinh"
                                class="text-danger">

                            0 đ

                        </strong>

                    </div>

                    <button type="submit"
                            class="nut-hong w-100"
                            id="nutThemGio"
                            disabled>

                        <i class="bi bi-cart-plus"></i>

                        THÊM VÀO GIỎ HÀNG

                    </button>

                </form>

                <div class="row mt-4 text-center">

                    <div class="col-4">

                        <i class="bi bi-truck fs-3 text-danger"></i>

                        <p class="small">Giao hàng</p>

                    </div>

                    <div class="col-4">

                        <i class="bi bi-shield-check fs-3 text-danger"></i>

                        <p class="small">Mua hàng an tâm</p>

                    </div>

                    <div class="col-4">

                        <i class="bi bi-headset fs-3 text-danger"></i>

                        <p class="small">Hỗ trợ khách hàng</p>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- Mô tả sản phẩm -->
    <section class="khung-mo-ta mt-4">

        <h4 class="fw-bold mb-3">

            MÔ TẢ SẢN PHẨM

        </h4>

        <p>

            <?= nl2br(hienThi(
                $sanPham['moTa']
                ?: 'Chưa có mô tả sản phẩm.'
            )) ?>

        </p>

        <table class="table">

            <tr>

                <th>Thương hiệu</th>

                <td>

                    <?= hienThi(
                        $sanPham['tenThuongHieu']
                    ) ?>

                </td>

            </tr>

            <tr>

                <th>Danh mục</th>

                <td>

                    <?= hienThi(
                        $sanPham['tenDanhMuc']
                    ) ?>

                </td>

            </tr>

        </table>

    </section>
<?php
// Lấy danh sách đánh giá sản phẩm
$cauLenh = $ketNoi->prepare(
    "SELECT dg.*, kh.hoTen
     FROM danh_gia dg
     JOIN khach_hang kh
        ON dg.khachHang_id = kh.id
     WHERE dg.sanPham_id = ?
       AND dg.trangThai = 1
     ORDER BY dg.ngayDanhGia DESC"
);

$cauLenh->execute([
    $sanPham['id']
]);

$danhSachDanhGia = $cauLenh->fetchAll();

$tongDanhGia = count($danhSachDanhGia);

$tongSoSao = 0;

$thongKeSao = [
    1 => 0,
    2 => 0,
    3 => 0,
    4 => 0,
    5 => 0
];

foreach ($danhSachDanhGia as $dg) {

    $sao = (int)$dg['soSao'];

    if ($sao >= 1 && $sao <= 5) {
        $tongSoSao += $sao;
        $thongKeSao[$sao]++;
    }

}

$diemTrungBinh = $tongDanhGia > 0
    ? $tongSoSao / $tongDanhGia
    : 0;
?>

<!-- ĐÁNH GIÁ SẢN PHẨM -->
<section class="bg-white rounded-4 shadow-sm p-4 mt-4 mb-4"
         id="danh-gia">

    <h4 class="fw-bold mb-4">
        ĐÁNH GIÁ SẢN PHẨM
    </h4>

    <div class="row align-items-center p-4 rounded-3 mx-0"
         style="background: #e6f2e9; border: 1px solid #dcebe0;">

        <!-- Điểm trung bình -->
        <div class="col-md-3 text-center mb-3 mb-md-0"
             style="color: #8fbaa0;">

            <div>
                <span class="display-5 fw-bold">
                    <?= number_format($diemTrungBinh, 1) ?>
                </span>

                <span class="fs-5">/ 5</span>
            </div>

            <div class="fs-3">
                <?= str_repeat('★', (int)round($diemTrungBinh)) ?>
                <?= str_repeat('☆', 5 - (int)round($diemTrungBinh)) ?>
            </div>

            <div class="text-secondary">
                <?= $tongDanhGia ?> lượt đánh giá
            </div>

        </div>

        <!-- Bộ lọc đánh giá -->
        <div class="col-md-9">

            <div class="d-flex flex-wrap gap-2">

                <button type="button"
                        class="btn btn-danger nut-loc-danh-gia"
                        data-sao="0">

                    Tất cả (<?= $tongDanhGia ?>)

                </button>

                <?php for ($i = 5; $i >= 1; $i--): ?>

                    <button type="button"
                            class="btn btn-outline-danger nut-loc-danh-gia"
                            data-sao="<?= $i ?>">

                        <?= $i ?> sao
                        (<?= $thongKeSao[$i] ?>)

                    </button>

                <?php endfor; ?>

            </div>

        </div>

    </div>

    <!-- Danh sách nhận xét -->
    <div class="mt-4">

        <?php foreach ($danhSachDanhGia as $dg): ?>

            <div class="phieu-danh-gia border-bottom py-4"
                 data-sao="<?= (int)$dg['soSao'] ?>">

                <div class="d-flex gap-3">

                    <div class="rounded-circle bg-light d-flex align-items-center justify-content-center"
                         style="width: 48px; height: 48px; flex-shrink: 0;">

                        <i class="bi bi-person fs-4"></i>

                    </div>

                    <div class="flex-grow-1">

                        <div class="fw-bold">
                            <?= hienThi($dg['hoTen']) ?>
                        </div>

                        <div style="color: #ffb400;"
                             class="fs-5">

                            <?= str_repeat('★', (int)$dg['soSao']) ?>
                            <?= str_repeat('☆', 5 - (int)$dg['soSao']) ?>

                        </div>

                        <div class="small text-success mb-2">

                            <i class="bi bi-patch-check-fill"></i>
                            Đã mua hàng

                        </div>

                        <div class="small text-secondary mb-3">

                            <?= date(
                                'd/m/Y H:i',
                                strtotime($dg['ngayDanhGia'])
                            ) ?>

                        </div>

                        <p class="mb-0">

                            <?= nl2br(hienThi($dg['noiDung'])) ?>

                        </p>

                    </div>

                </div>

            </div>

        <?php endforeach; ?>

        <div id="khongCoDanhGia"
             class="text-center text-secondary py-5"
             <?= $tongDanhGia > 0 ? 'hidden' : '' ?>>

            <i class="bi bi-chat-square-text display-5"></i>

            <p class="mt-3 mb-0">
                Chưa có đánh giá phù hợp.
            </p>

        </div>

    </div>

</section>

<script>
document.querySelectorAll('.nut-loc-danh-gia')
    .forEach(function(nut) {

        nut.addEventListener('click', function() {

            const sao = Number(this.dataset.sao);

            document.querySelectorAll('.nut-loc-danh-gia')
                .forEach(function(n) {

                    n.classList.remove('btn-danger');
                    n.classList.add('btn-outline-danger');

                });

            this.classList.remove('btn-outline-danger');
            this.classList.add('btn-danger');

            let soLuongHienThi = 0;

            document.querySelectorAll('.phieu-danh-gia')
                .forEach(function(phieu) {

                    const hien =
                        sao === 0 ||
                        Number(phieu.dataset.sao) === sao;

                    phieu.hidden = !hien;

                    if (hien) {
                        soLuongHienThi++;
                    }

                });

            document.getElementById(
                'khongCoDanhGia'
            ).hidden = soLuongHienThi > 0;

        });

    });
</script>
</main>

<footer class="chan-trang text-center">

    <h5>BADMINTON SHOP</h5>

    <p class="mb-0">Website bán quần áo cầu lông - Nhóm 5</p>

</footer>

<script>

// Dữ liệu biến thể lấy từ PHP
const danhSachBienThe = <?= json_encode(
    $danhSachBienThe,
    JSON_UNESCAPED_UNICODE |
    JSON_HEX_TAG |
    JSON_HEX_AMP |
    JSON_HEX_APOS |
    JSON_HEX_QUOT |
    JSON_INVALID_UTF8_SUBSTITUTE
) ?>;

const mauSac = document.getElementById('mauSac');
const size = document.getElementById('size');
const soLuong = document.getElementById('soLuong');
const giaBan = document.getElementById('giaBan');
const tamTinh = document.getElementById('tamTinh');
const thongBao = document.getElementById('thongBaoTonKho');
const nutThemGio = document.getElementById('nutThemGio');
const bienThe_id = document.getElementById('bienThe_id');

const anhGoc = <?= json_encode($duongDanAnh, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
const anhSanPham = document.getElementById('anhSanPham');
const khongCoAnh = document.getElementById('khongCoAnh');
const chuThichAnh = document.getElementById('chuThichAnh');

function capNhatAnh() {
    const cungMau = danhSachBienThe.find(bt =>
        bt.mauSac === mauSac.value && bt.duongDanAnh
    );
    const anhRieng = bienTheDangChon?.duongDanAnh || cungMau?.duongDanAnh || '';
    const anh = anhRieng || anhGoc;
    if (anh) {
        anhSanPham.src = anh;
        anhSanPham.hidden = false;
        khongCoAnh.hidden = true;
    } else {
        anhSanPham.removeAttribute('src');
        anhSanPham.hidden = true;
        khongCoAnh.hidden = false;
    }
    chuThichAnh.textContent = mauSac.value
        ? (anhRieng ? 'Màu: ' + mauSac.value : 'Chưa có ảnh riêng cho màu này')
        : '';
}

let bienTheDangChon = null;

function dinhDangTien(tien) {

    return Number(tien).toLocaleString('vi-VN') + ' đ';

}

// Khi khách chọn màu
mauSac.addEventListener('change', function () {

    size.innerHTML =
        '<option value="">-- Chọn size --</option>';

    const danhSachSize = danhSachBienThe.filter(
        bt => bt.mauSac === mauSac.value
    );

    danhSachSize.forEach(function (bt) {

        const option = document.createElement('option');

        option.value = bt.id;

        option.textContent = bt.size +
            (Number(bt.soLuongTon) <= 0
                ? ' - Hết hàng'
                : '');

        size.appendChild(option);

    });

    size.disabled = !mauSac.value;

    capNhatBienThe();

});

// Khi khách chọn size
size.addEventListener('change', capNhatBienThe);

function capNhatBienThe() {

    bienTheDangChon = danhSachBienThe.find(
        bt => String(bt.id) === size.value
    ) || null;

    capNhatAnh();

    soLuong.value = 1;

    bienThe_id.value = '';

    nutThemGio.disabled = true;

    soLuong.disabled = true;

    if (!bienTheDangChon) {

        giaBan.textContent = 'Chọn màu và size';

        thongBao.textContent =
            'Vui lòng chọn màu sắc và size.';

        thongBao.className = 'mb-3 text-secondary';

        tamTinh.textContent = '0 đ';

        return;

    }

    giaBan.textContent =
        dinhDangTien(bienTheDangChon.giaBan);

    const tonKho = Number(
        bienTheDangChon.soLuongTon
    );

    if (tonKho <= 0) {

        thongBao.textContent = 'Sản phẩm đã hết hàng!';

        thongBao.className = 'mb-3 text-danger';

        tamTinh.textContent = '0 đ';

        return;

    }

    thongBao.textContent =
        'Còn ' + tonKho + ' sản phẩm trong kho';

    thongBao.className = 'mb-3 text-success';

    bienThe_id.value = bienTheDangChon.id;

    soLuong.max = tonKho;

    soLuong.disabled = false;

    nutThemGio.disabled = false;

    capNhatTamTinh();

}

function capNhatTamTinh() {

    if (!bienTheDangChon || soLuong.disabled) {

        return;

    }

    let sl = Math.floor(Number(soLuong.value));

    if (!Number.isFinite(sl) || sl < 1) {

        sl = 1;

    }

    const tonKho = Number(
        bienTheDangChon.soLuongTon
    );

    sl = Math.min(sl, tonKho);

    soLuong.value = sl;

    tamTinh.textContent = dinhDangTien(
        sl * Number(bienTheDangChon.giaBan)
    );

}

document.getElementById('tang')
    .addEventListener('click', function () {

        if (!soLuong.disabled) {

            soLuong.value = Number(soLuong.value) + 1;

            capNhatTamTinh();

        }

    });

document.getElementById('giam')
    .addEventListener('click', function () {

        if (!soLuong.disabled) {

            soLuong.value = Number(soLuong.value) - 1;

            capNhatTamTinh();

        }

    });

soLuong.addEventListener('change', capNhatTamTinh);

document.getElementById('formMuaHang')
    .addEventListener('submit', function (e) {

        capNhatTamTinh();

        if (!bienTheDangChon || nutThemGio.disabled) {

            e.preventDefault();

            alert('Vui lòng chọn sản phẩm còn hàng!');

        }

    });

</script>

</body>
</html>
