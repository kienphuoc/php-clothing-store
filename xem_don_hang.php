<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/classes/Order.php';

$orderId = $_GET['id'] ?? null;
if (!$orderId) {
    header('Location: tai_khoan.php');
    exit;
}

$order = new Order();
$orderData = $order->getOrderDetails($orderId, $_SESSION['user_id']);

if (!$orderData) {
    header('Location: tai_khoan.php');
    exit;
}

$page_title = 'Chi tiet don hang #' . htmlspecialchars($orderId);
require_once __DIR__ . '/partials/header.php';
?>

<div class="container my-5">
    <h2 class="mb-4">Chi ti&#7871;t &#273;&#417;n h&#224;ng #<?php echo htmlspecialchars($orderId); ?></h2>
    <div class="card shadow-sm mb-4">
        <div class="card-header">Th&#244;ng tin &#273;&#417;n h&#224;ng</div>
        <div class="card-body">
            <p><strong>Ng&#224;y &#273;&#7863;t:</strong> <?php echo date('d/m/Y H:i', strtotime($orderData['NGAY_MUA'])); ?></p>
            <p><strong>T&#7893;ng ti&#7873;n:</strong> <?php echo number_format($orderData['TONGTIEN'], 0, ',', '.'); ?> VND</p>
            <p><strong>Tr&#7841;ng th&#225;i:</strong> <?php echo htmlspecialchars($orderData['TRANGTHAI']); ?></p>
            <p><strong>&#272;&#7883;a ch&#7881; giao h&#224;ng:</strong> <?php echo htmlspecialchars($orderData['DIACHI'] ?? ''); ?></p>
            <p><strong>S&#7889; &#273;i&#7879;n tho&#7841;i:</strong> <?php echo htmlspecialchars($orderData['SDT'] ?? ''); ?></p>
        </div>
    </div>

    <h4 class="mb-3">C&#225;c s&#7843;n ph&#7849;m</h4>
    <div class="table-responsive">
        <table class="table table-bordered align-middle bg-white">
            <thead class="table-light">
                <tr>
                    <th>S&#7843;n ph&#7849;m</th>
                    <th>Size</th>
                    <th>S&#7889; l&#432;&#7907;ng</th>
                    <th>&#272;&#417;n gi&#225;</th>
                    <th>Th&#224;nh ti&#7873;n</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orderData['details'] as $item): ?>
                    <?php
                        $qty = (int)($item['SO_LUONG'] ?? $item['SOLUONG'] ?? 0);
                        $price = (float)($item['GIA'] ?? 0);
                        $lineTotal = $qty * $price;
                        $size = $item['SIZE'] ?? ($item['size'] ?? '');
                    ?>
                    <tr>
                        <td>
                            <?php if (!empty($item['HINHANH_SP'])): ?>
                                <img src="public/uploads/products/<?php echo htmlspecialchars($item['HINHANH_SP']); ?>" alt="" width="50" class="me-2">
                            <?php endif; ?>
                            <?php echo htmlspecialchars($item['TEN_SP'] ?? ''); ?>
                        </td>
                        <td><?php echo htmlspecialchars($size); ?></td>
                        <td><?php echo $qty; ?></td>
                        <td><?php echo number_format($price, 0, ',', '.'); ?> VND</td>
                        <td><?php echo number_format($lineTotal, 0, ',', '.'); ?> VND</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <a href="tai_khoan.php?tab=orders" class="btn btn-secondary mt-3">Quay l&#7841;i t&#224;i kho&#7843;n</a>
</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
