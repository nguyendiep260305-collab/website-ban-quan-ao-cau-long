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

// Nhận mã đơn hàng
$donHang_id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$donHang_id || $donHang_id < 1) {
    exit("Đơn hàng không hợp lệ!");
}

// Kiểm tra đơn hàng thuộc khách hàng
$cauLenh = $ketNoi->prepare(
    "SELECT dh.*
     FROM don_hang dh
     JOIN khach_hang kh
        ON dh.khachHang_id = kh.id
     WHERE dh.id = ?
       AND kh.taiKhoan_id = ?
       AND kh.trangThai = 1
       AND dh.trangThai = 'HoanThanh'"
);

$cauLenh->execute([
    $donHang_id,
    $_SESSION['taiKhoan_id']
]);

$donHang = $cauLenh->fetch();

if (!$donHang) {
    exit("Bạn không thể đánh giá đơn hàng này!");
}

// Lấy danh sách sản phẩm trong đơn hàng
$cauLenh = $ketNoi->prepare(
    "SELECT
        sp.id AS sanPham_id,
        sp.tenSP,
        sp.hinhAnh,
        GROUP_CONCAT(
            DISTINCT CONCAT(ct.mauSac, ' - ', ct.size)
            SEPARATOR ', '
        ) AS phanLoai
     FROM chi_tiet_don_hang ct
     JOIN bien_the bt
        ON ct.bienThe_id = bt.id
     JOIN san_pham sp
        ON bt.sanPham_id = sp.id
     WHERE ct.donHang_id = ?
     GROUP BY
        sp.id,
        sp.tenSP,
        sp.hinhAnh"
);

$cauLenh->execute([$donHang_id]);
$danhSachSanPham = $cauLenh->fetchAll();

// Lấy toàn bộ đánh giá của khách hàng cho các sản phẩm trong đơn
$danhSachDanhGiaTheoSP = [];
if (!empty($danhSachSanPham)) {
    $sanPhamIds = array_map(
        static fn($item) => (int)$item['sanPham_id'],
        $danhSachSanPham
    );
    $placeholders = implode(',', array_fill(0, count($sanPhamIds), '?'));

    $stmtDanhGia = $ketNoi->prepare(
        "SELECT id, sanPham_id, soSao, noiDung, ngayDanhGia
         FROM danh_gia
         WHERE khachHang_id = ?
           AND trangThai = 1
           AND sanPham_id IN ($placeholders)
         ORDER BY id DESC"
    );

    $stmtDanhGia->execute(array_merge([(int)$donHang['khachHang_id']], $sanPhamIds));

    foreach ($stmtDanhGia->fetchAll() as $dg) {
        $danhSachDanhGiaTheoSP[(int)$dg['sanPham_id']][] = $dg;
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Đánh giá sản phẩm - Badminton Shop</title>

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
        }

        .tieu-de {
            background: #6f987e;
            color: white;
            padding: 22px;
            text-align: center;
        }

        .khung-danh-gia {
            max-width: 850px;
            margin: 35px auto;
        }

        .phieu-danh-gia {
            background: white;
            border: 1px solid #dcebe0;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 3px 15px #00000008;
        }

        .anh-san-pham {
            width: 90px;
            height: 90px;
            object-fit: contain;
            border: 1px solid #dcebe0;
            border-radius: 8px;
        }

        .nut-sao {
            background: transparent;
            border: none;
            color: #ccc;
            font-size: 30px;
            padding: 3px;
            cursor: pointer;
        }

        .nut-sao.da-chon {
            color: #ffb400;
        }

        .nut-gui {
            background: #8fbaa0;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 12px 25px;
            font-weight: bold;
        }

        .nut-gui:hover {
            background: #6f987e;
        }

        .nut-gui:disabled {
            opacity: 0.6;
        }

        .the-danh-gia {
            background: #f9fcfa;
            border: 1px solid #dcebe0;
            border-radius: 10px;
            padding: 15px 18px;
            margin-bottom: 12px;
        }

        .modal-xac-nhan .modal-content {
            border: 1px solid #dcebe0;
            border-radius: 16px;
            box-shadow: 0 12px 32px rgba(41, 75, 54, 0.14);
            overflow: hidden;
        }

        .icon-xoa-lon {
            width: 58px;
            height: 58px;
            border-radius: 50%;
            background: #fdecec;
            color: #dc3545;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            margin: 0 auto 14px;
        }

        textarea {
            resize: vertical;
        }

        .form-control:focus {
            border-color: #8fbaa0;
            box-shadow: 0 0 0 .25rem rgba(143, 186, 160, .2);
        }

    </style>

</head>

<body>

<header class="tieu-de">

    <h4 class="mb-0 fw-bold fst-italic">
        BADMINTON SHOP
    </h4>

</header>

<main class="container">

    <div class="khung-danh-gia">

        <a href="don_hang_cua_toi.php"
           class="text-decoration-none text-secondary">

            <i class="bi bi-arrow-left"></i>
            Quay về đơn hàng của tôi

        </a>

        <h2 class="text-center fw-bold mt-4"
            style="color: #8fbaa0;">

            ĐÁNH GIÁ SẢN PHẨM

        </h2>

        <p class="text-center text-secondary mb-4">

            Mã đơn hàng:
            <?= hienThi($donHang['maDonHang']) ?>

        </p>

        <?php foreach ($danhSachSanPham as $sp): ?>

            <?php
            $spId = (int)$sp['sanPham_id'];
            $cacDanhGia = $danhSachDanhGiaTheoSP[$spId] ?? [];
            ?>

            <div class="phieu-danh-gia"
                 data-san-pham-id="<?= $spId ?>">

                <div class="d-flex align-items-center gap-3">

                    <?php
                    $duongDanAnh = 'hinh_anh/san_pham/'
                        . basename($sp['hinhAnh'] ?? '');
                    ?>

                    <?php if (
                        !empty($sp['hinhAnh']) &&
                        is_file(__DIR__ . '/' . $duongDanAnh)
                    ): ?>

                        <img
                            src="<?= hienThi($duongDanAnh) ?>"
                            class="anh-san-pham"
                            alt="<?= hienThi($sp['tenSP']) ?>">

                    <?php endif; ?>

                    <div>

                        <h5 class="fw-bold">

                            <?= hienThi($sp['tenSP']) ?>

                        </h5>

                        <div class="text-secondary small">

                            Phân loại:
                            <?= hienThi($sp['phanLoai']) ?>

                        </div>

                    </div>

                </div>

                <hr>

                <div class="danh-sach-danh-gia-da-gui">

                    <?php foreach ($cacDanhGia as $dg): ?>

                        <div class="the-danh-gia"
                             data-danh-gia-id="<?= (int)$dg['id'] ?>">

                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">

                                <div class="text-warning fs-5">
                                    <?= str_repeat('★', (int)$dg['soSao']) ?>
                                    <?= str_repeat('☆', 5 - (int)$dg['soSao']) ?>
                                </div>

                                <small class="text-muted">
                                    <?= !empty($dg['ngayDanhGia']) ? hienThi(date('d/m/Y H:i', strtotime($dg['ngayDanhGia']))) : '' ?>
                                </small>

                            </div>

                            <p class="mt-2 mb-3 hien-thi-noi-dung">
                                <?= nl2br(hienThi($dg['noiDung'])) ?>
                            </p>

                            <button type="button" class="btn btn-outline-danger btn-sm nut-xoa-danh-gia">
                                <i class="bi bi-trash"></i> Xóa đánh giá
                            </button>

                        </div>

                    <?php endforeach; ?>

                </div>

                <form class="form-danh-gia mt-3">

                    <input type="hidden"
                           name="maBaoMat"
                           value="<?= hienThi($_SESSION['maBaoMat']) ?>">

                    <input type="hidden"
                           name="hanhDong"
                           value="luu">

                    <input type="hidden"
                           name="sanPham_id"
                           value="<?= $spId ?>">

                    <input type="hidden"
                           name="soSao"
                           value="0">

                    <div class="d-flex align-items-center
                                flex-wrap gap-3 mb-3">

                        <span class="fw-bold">
                            Chất lượng sản phẩm
                        </span>

                        <div class="danh-sach-sao">

                            <?php for ($i = 1; $i <= 5; $i++): ?>

                                <button
                                    type="button"
                                    class="nut-sao"
                                    data-sao="<?= $i ?>"
                                    aria-label="<?= $i ?> sao"
                                    aria-pressed="false">

                                    <i class="bi bi-star"></i>

                                </button>

                            <?php endfor; ?>

                        </div>

                        <span class="mo-ta-sao fw-bold"
                              style="color: #ff9800;">

                            Chọn số sao

                        </span>

                    </div>

                    <label class="form-label fw-bold">

                        Nhận xét của bạn (không bắt buộc)

                    </label>

                    <textarea
                        name="noiDung"
                        class="form-control"
                        rows="4"
                        maxlength="1000"
                        placeholder="Bạn có thể chia sẻ cảm nhận, hoặc bỏ qua phần này..."></textarea>

                    <div class="text-end text-secondary small mt-2">

                        <span class="dem-ky-tu">0</span>/1000

                    </div>

                    <div class="thong-bao mt-3"></div>

                    <div class="text-end mt-3">

                        <button type="submit"
                                class="nut-gui"
                                disabled>

                            <i class="bi bi-send"></i>
                            Gửi đánh giá

                        </button>

                    </div>

                </form>

            </div>

        <?php endforeach; ?>

        <?php if (empty($danhSachSanPham)): ?>

            <div class="alert alert-info">
                Không có sản phẩm để đánh giá.
            </div>

        <?php endif; ?>

    </div>

</main>

<!-- Modal xác nhận xóa đánh giá -->
<div class="modal fade modal-xac-nhan"
     id="modalXacNhanXoaDanhGia"
     tabindex="-1"
     aria-labelledby="tieuDeModalXoa"
     aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 420px;">
        <div class="modal-content text-center p-4">
            <div class="icon-xoa-lon">
                <i class="bi bi-trash3-fill"></i>
            </div>
            <h5 class="fw-bold mb-2" id="tieuDeModalXoa" style="color: #294b36;">
                Xóa đánh giá này?
            </h5>
            <p class="text-secondary small mb-4">
                Bạn có chắc chắn muốn xóa đánh giá này không? Sau khi xóa, đánh giá sẽ biến mất và bạn có thể đánh giá lại ngay.
            </p>
            <div class="d-flex justify-content-center gap-2">
                <button type="button"
                        class="btn btn-light border px-4 rounded-3"
                        data-bs-dismiss="modal">
                    Hủy
                </button>
                <button type="button"
                        id="nutXacNhanXoaModal"
                        class="btn btn-danger px-4 rounded-3 fw-bold">
                    <i class="bi bi-trash"></i> Xóa đánh giá
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>

const moTaSao = {
    1: 'Rất tệ',
    2: 'Không hài lòng',
    3: 'Bình thường',
    4: 'Hài lòng',
    5: 'Tuyệt vời'
};

const maBaoMat = <?= json_encode($_SESSION['maBaoMat'], JSON_UNESCAPED_UNICODE) ?>;

const modalEl = document.getElementById('modalXacNhanXoaDanhGia');
const modalXoa = new bootstrap.Modal(modalEl);
const nutXacNhanXoaModal = document.getElementById('nutXacNhanXoaModal');

let mucDangChoXoa = null;

function datLaiTrangThaiSao(form, soSao) {
    const cacNutSao = form.querySelectorAll('.nut-sao');
    const oSoSao = form.querySelector('[name="soSao"]');
    const moTa = form.querySelector('.mo-ta-sao');
    const nutGui = form.querySelector('.nut-gui');

    oSoSao.value = soSao;
    nutGui.disabled = soSao === 0;
    moTa.textContent = soSao > 0 ? moTaSao[soSao] : 'Chọn số sao';

    cacNutSao.forEach(function(nutSao) {
        const giaTri = Number(nutSao.dataset.sao);
        const daChon = soSao > 0 && giaTri <= soSao;

        nutSao.classList.toggle('da-chon', daChon);
        nutSao.setAttribute('aria-pressed', String(giaTri === soSao));
        nutSao.querySelector('i').className = daChon
            ? 'bi bi-star-fill'
            : 'bi bi-star';
    });
}

function quayLaiFormDanhGia(form, thongBaoText) {
    const noiDung = form.querySelector('[name="noiDung"]');
    const demKyTu = form.querySelector('.dem-ky-tu');
    const thongBao = form.querySelector('.thong-bao');
    const nutSaoDau = form.querySelector('.nut-sao');

    form.hidden = false;
    noiDung.value = '';
    demKyTu.textContent = '0';
    datLaiTrangThaiSao(form, 0);

    if (thongBao && thongBaoText) {
        thongBao.className = 'alert alert-success mt-3';
        thongBao.textContent = thongBaoText;
    }

    form.scrollIntoView({ behavior: 'smooth', block: 'center' });
    if (nutSaoDau) {
        setTimeout(function() {
            nutSaoDau.focus();
        }, 250);
    }
}

nutXacNhanXoaModal.addEventListener('click', async function() {
    if (!mucDangChoXoa) return;

    const { theDanhGia, phieu, form, nutXoa } = mucDangChoXoa;
    const sanPhamId = phieu.dataset.sanPhamId;
    const danhGiaId = theDanhGia.dataset.danhGiaId;
    const thongBao = form.querySelector('.thong-bao');

    nutXacNhanXoaModal.disabled = true;
    nutXacNhanXoaModal.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Đang xóa...';
    nutXoa.disabled = true;

    try {
        const duLieu = new FormData();
        duLieu.append('maBaoMat', maBaoMat);
        duLieu.append('hanhDong', 'xoa');
        duLieu.append('sanPham_id', sanPhamId);
        duLieu.append('danhGia_id', danhGiaId);

        const phanHoi = await fetch('xu_ly_danh_gia.php', {
            method: 'POST',
            body: duLieu
        });

        const ketQua = await phanHoi.json();

        if (ketQua.thanhCong) {
            // Xóa hẳn khối đánh giá này khỏi giao diện
            theDanhGia.remove();
            mucDangChoXoa = null;
            modalXoa.hide();

            // Quay lại form đánh giá bên dưới
            quayLaiFormDanhGia(
                form,
                (ketQua.thongBao || 'Đã xóa đánh giá!') + ' Bạn có thể đánh giá lại ngay bên dưới.'
            );
        } else {
            thongBao.className = 'alert alert-danger mt-3';
            thongBao.textContent = ketQua.thongBao || 'Không thể xóa đánh giá!';
            nutXoa.disabled = false;
            modalXoa.hide();
        }
    } catch (loi) {
        thongBao.className = 'alert alert-danger mt-3';
        thongBao.textContent = 'Không thể xóa đánh giá. Vui lòng thử lại!';
        nutXoa.disabled = false;
        modalXoa.hide();
    } finally {
        nutXacNhanXoaModal.disabled = false;
        nutXacNhanXoaModal.innerHTML = '<i class="bi bi-trash"></i> Xóa đánh giá';
    }
});

function ganSuKienNutXoa(theDanhGia, phieu, form) {
    const nutXoa = theDanhGia.querySelector('.nut-xoa-danh-gia');
    if (!nutXoa) return;

    nutXoa.addEventListener('click', function() {
        mucDangChoXoa = { theDanhGia, phieu, form, nutXoa };
        modalXoa.show();
    });
}

document.querySelectorAll('.phieu-danh-gia').forEach(function(phieu) {
    phieu.querySelectorAll('.the-danh-gia').forEach(function(theDanhGia) {
        ganSuKienNutXoa(theDanhGia, phieu, phieu.querySelector('.form-danh-gia'));
    });
});

document.querySelectorAll('.form-danh-gia').forEach(function(form) {
    const cacNutSao = form.querySelectorAll('.nut-sao');
    const oSoSao = form.querySelector('[name="soSao"]');
    const noiDung = form.querySelector('[name="noiDung"]');
    const demKyTu = form.querySelector('.dem-ky-tu');
    const thongBao = form.querySelector('.thong-bao');
    const nutGui = form.querySelector('.nut-gui');

    nutGui.disabled = Number(oSoSao.value) === 0;
    demKyTu.textContent = noiDung.value.length;

    cacNutSao.forEach(function(nut) {
        nut.addEventListener('click', function() {
            const soSao = Number(this.dataset.sao);
            datLaiTrangThaiSao(form, soSao);
        });
    });

    noiDung.addEventListener('input', function() {
        demKyTu.textContent = this.value.length;
    });

    form.addEventListener('submit', async function(e) {
        e.preventDefault();

        nutGui.disabled = true;
        nutGui.innerHTML = '<i class="bi bi-hourglass-split"></i> Đang gửi đánh giá...';

        try {
            const phanHoi = await fetch(
                'xu_ly_danh_gia.php',
                {
                    method: 'POST',
                    body: new FormData(form)
                }
            );

            const ketQua = await phanHoi.json();

            if (ketQua.thanhCong) {
                const phieu = form.closest('.phieu-danh-gia');
                const danhSachDaGui = phieu.querySelector('.danh-sach-danh-gia-da-gui');
                const soSao = Number(oSoSao.value);
                const noiDungDaNhap = noiDung.value.trim();

                const theMoi = document.createElement('div');
                theMoi.className = 'the-danh-gia';
                theMoi.dataset.danhGiaId = ketQua.danhGia_id || '';
                theMoi.innerHTML = `
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="text-warning fs-5 hien-thi-sao"></div>
                        <small class="text-muted hien-thi-ngay"></small>
                    </div>
                    <p class="mt-2 mb-3 hien-thi-noi-dung"></p>
                    <button type="button" class="btn btn-outline-danger btn-sm nut-xoa-danh-gia">
                        <i class="bi bi-trash"></i> Xóa đánh giá
                    </button>
                `;

                theMoi.querySelector('.hien-thi-sao').textContent =
                    '★'.repeat(soSao) + '☆'.repeat(5 - soSao);
                theMoi.querySelector('.hien-thi-ngay').textContent =
                    ketQua.ngayDanhGia || '';
                theMoi.querySelector('.hien-thi-noi-dung').textContent =
                    noiDungDaNhap;

                danhSachDaGui.prepend(theMoi);
                ganSuKienNutXoa(theMoi, phieu, form);

                noiDung.value = '';
                demKyTu.textContent = '0';
                datLaiTrangThaiSao(form, 0);

                thongBao.className = 'alert alert-success mt-3';
                thongBao.textContent = ketQua.thongBao || 'Đánh giá sản phẩm thành công!';
            } else {
                thongBao.className = 'alert alert-danger mt-3';
                thongBao.textContent = ketQua.thongBao;
                nutGui.disabled = Number(oSoSao.value) === 0;
            }
        } catch (loi) {
            thongBao.className = 'alert alert-danger mt-3';
            thongBao.textContent = 'Không thể gửi đánh giá. Vui lòng thử lại!';
            nutGui.disabled = Number(oSoSao.value) === 0;
        } finally {
            nutGui.innerHTML = '<i class="bi bi-send"></i> Gửi đánh giá';
        }
    });
});

</script>

</body>
</html>
