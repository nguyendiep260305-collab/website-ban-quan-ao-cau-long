
<?php

require_once __DIR__
    . '/cau_hinh/phan_quyen.php';

require_once __DIR__
    . '/cau_hinh/tinh_khuyen_mai.php';

kiemTraQuyen(['KhachHang']);

header('Content-Type: application/json; charset=utf-8');

try {

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new RuntimeException(
            'Phương thức không hợp lệ!'
        );
    }

    // Kiểm tra bảo mật
    $maBaoMat = $_POST['maBaoMat'] ?? '';

    if (
        empty($_SESSION['maBaoMat'])
        || !is_string($maBaoMat)
        || !hash_equals(
            $_SESSION['maBaoMat'],
            $maBaoMat
        )
    ) {
        throw new RuntimeException(
            'Mã bảo mật không hợp lệ!'
        );
    }

    // Lấy mã giảm giá
    $maKhuyenMai = $_POST['maKhuyenMai'] ?? '';

    if (!is_string($maKhuyenMai)) {
        throw new RuntimeException(
            'Mã giảm giá không hợp lệ!'
        );
    }

    $maKhuyenMai = strtoupper(
        trim($maKhuyenMai)
    );

    if (!preg_match(
        '/^[A-Z0-9_-]{3,50}$/',
        $maKhuyenMai
    )) {
        throw new RuntimeException(
            'Vui lòng nhập mã giảm giá hợp lệ!'
        );
    }

    // Lấy giỏ hàng của khách hàng
    $cauLenh = $ketNoi->prepare("
        SELECT
            bt.sanPham_id,
            bt.giaBan,
            ct.soLuong,
            COALESCE(kho.soLuongTon, 0)
                AS soLuongTon,

            CASE
                WHEN bt.trangThai = 1
                AND sp.trangThai = 1
                AND dm.trangThai = 1
                AND th.trangThai = 1
                THEN 1
                ELSE 0
            END AS dangBan

        FROM chi_tiet_gio_hang ct

        JOIN gio_hang gh
            ON ct.gioHang_id = gh.id

        JOIN khach_hang kh
            ON gh.khachHang_id = kh.id

        JOIN bien_the bt
            ON ct.bienThe_id = bt.id

        JOIN san_pham sp
            ON bt.sanPham_id = sp.id

        JOIN danh_muc dm
            ON sp.danhMuc_id = dm.id

        JOIN thuong_hieu th
            ON sp.thuongHieu_id = th.id

        LEFT JOIN kho_hang kho
            ON bt.id = kho.bienThe_id

        WHERE kh.taiKhoan_id = ?
        AND kh.trangThai = 1
    ");

    $cauLenh->execute([
        $_SESSION['taiKhoan_id']
    ]);

    $danhSachSanPham = $cauLenh->fetchAll();

    if (empty($danhSachSanPham)) {
        throw new RuntimeException(
            'Giỏ hàng đang trống!'
        );
    }

    $tienHang = 0;

    foreach ($danhSachSanPham as $sp) {

        if (
            (int)$sp['dangBan'] !== 1
            || (int)$sp['soLuong'] <= 0
            || (int)$sp['soLuong']
                > (int)$sp['soLuongTon']
        ) {
            throw new RuntimeException(
                'Vui lòng kiểm tra lại giỏ hàng!'
            );
        }

        $tienHang +=
            (float)$sp['giaBan']
            * (int)$sp['soLuong'];
    }

    // Tính khuyến mãi
    $ketQua = tinhKhuyenMai(
        $ketNoi,
        $maKhuyenMai,
        $danhSachSanPham
    );

    $tienGiamGia = $ketQua['tienGiamGia'];

    $phiVanChuyen = 30000;

    $tongTien =
        $tienHang
        + $phiVanChuyen
        - $tienGiamGia;

    echo json_encode([
        'thanhCong' => true,

        'thongBao' =>
            'Áp dụng mã giảm giá thành công!',

        'maKhuyenMai' =>
            $ketQua['maKhuyenMai'],

        'tenKhuyenMai' =>
            $ketQua['tenKhuyenMai'],

        'tienHang' => $tienHang,

        'tienGiamGia' => $tienGiamGia,

        'phiVanChuyen' => $phiVanChuyen,

        'tongTien' => $tongTien

    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {

    echo json_encode([

        'thanhCong' => false,

        'thongBao' =>
            $e instanceof RuntimeException
            && !($e instanceof PDOException)
            ? $e->getMessage()
            : 'Có lỗi khi áp dụng mã giảm giá!'

    ], JSON_UNESCAPED_UNICODE);
}
