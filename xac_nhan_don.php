<?php
session_start();
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Cart.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$cart = new Cart();
$cart_items = $cart->get_items();

if (empty($cart_items)) {
    header('Location: sanpham.php'); // Redirect if cart is empty
    exit;
}

$pdo = Database::getInstance()->getConnection();
$total_price = 0;
foreach ($cart_items as $item) {
    $total_price += $item['GIA'] * $item['SO_LUONG'];
}

// Tam dung dia chi mau (thuc te lay tu form thanh toan)
// Khi trien khai that, dia chi lay tu form thanhtoan.php
$shipping_address = $_SESSION['user_address'] ?? '180 Cao Lỗ, Phường 4, Quận 8, TP.HCM';

try {
    $pdo->beginTransaction();

    // 1. Insert into `donhang` table
    $order_stmt = $pdo->prepare('
        INSERT INTO donhang (MA_KH, TONG_TIEN, DIA_CHI_GIAO) 
        VALUES (:ma_kh, :tong_tien, :dia_chi_giao)
    ');
    $order_stmt->execute([
        'ma_kh' => $_SESSION['user_id'],
        'tong_tien' => $total_price,
        'dia_chi_giao' => $shipping_address
    ]);
    $order_id = $pdo->lastInsertId();

    // 2. Insert into `chitietdonhang` table and update stock
    $detail_stmt = $pdo->prepare('
        INSERT INTO chitietdonhang (MA_DH, MA_SP, SO_LUONG, GIA, SIZE) 
        VALUES (:ma_dh, :ma_sp, :so_luong, :gia, :size)
    ');
    $update_stock_stmt = $pdo->prepare('
        UPDATE sp SET SO_LUONG = SO_LUONG - :so_luong WHERE MA_SP = :ma_sp
    ');

    foreach ($cart_items as $item) {
        $detail_stmt->execute([
            'ma_dh' => $order_id,
            'ma_sp' => $item['MA_SP'],
            'so_luong' => $item['SO_LUONG'],
            'gia' => $item['GIA'],
            'size' => $item['SIZE']
        ]);
        $update_stock_stmt->execute([
            'so_luong' => $item['SO_LUONG'],
            'ma_sp' => $item['MA_SP']
        ]);
    }

    $pdo->commit();

    // 3. Clear the cart
    $cart->clear();

} catch (Exception $e) {
    $pdo->rollBack();
    // Thuc te nen log loi va hien thong bao than thien
    die("Lỗi đặt hàng: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <title>Xác nhận đơn hàng</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container my-5 text-center">
        <div class="alert alert-success">
            <h3>✓ Đặt hàng thành công!</h3>
            <p>Cảm ơn bạn đã đặt hàng. Mã đơn hàng của bạn là <strong>#<?php echo $order_id; ?></strong>.</p>
        </div>
        <a href="sanpham.php" class="btn btn-primary">Tiếp tục mua sắm</a>
        <a href="tai_khoan.php" class="btn btn-secondary">Xem lịch sử đơn hàng</a>
    </div>
</body>
</html>
