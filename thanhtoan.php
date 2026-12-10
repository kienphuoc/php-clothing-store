<?php
session_start();
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Cart.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$cart = new Cart();
$cartCount = $cart->count_items();
$items = $cart->get_items();
$total = $cart->get_total();
$paymentRef = 'PAY-' . $_SESSION['user_id'] . '-' . time();

if (empty($items)) {
    header('Location: giohang.php');
    exit;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $diachi = trim($_POST['diachi'] ?? '');
    $sdt = trim($_POST['sdt'] ?? '');
    $ghichu = trim($_POST['ghichu'] ?? '');

    if (!$diachi || !$sdt) {
        $errors[] = 'Vui lòng nhập địa chỉ và số điện thoại.';
    } else {
        $pdo = Database::getInstance()->getConnection();

        try {
            $pdo->beginTransaction();

            // Tạo hóa đơn
            $stmt = $pdo->prepare('INSERT INTO hoadon (MA_KH, TONGTIEN, TRANGTHAI, NGAY_MUA) VALUES (:ma_kh, :tongtien, :trangthai, NOW())');
            $stmt->execute([
                'ma_kh' => $_SESSION['user_id'],
                'tongtien' => $total,
                'trangthai' => 'new'
            ]);

            $ma_hd = $pdo->lastInsertId();

            // Thêm chi tiết hóa đơn (bao gồm SIZE)
            $stmt = $pdo->prepare('INSERT INTO ct_hoadon (MA_HD, MA_SP, SOLUONG, GIA, SIZE) VALUES (:ma_hd, :ma_sp, :soluong, :gia, :size)');
            foreach ($items as $item) {
                $stmt->execute([
                    'ma_hd' => $ma_hd,
                    'ma_sp' => $item['MA_SP'],
                    'soluong' => $item['SOLUONG'],
                    'gia' => $item['GIA']
                    ,'size' => !empty($item['SIZE']) ? $item['SIZE'] : null
                ]);
            }

            // Cập nhật thông tin khách hàng
            $stmt = $pdo->prepare('UPDATE kh SET DIACHI = :diachi, SDT = :sdt WHERE MA_KH = :ma_kh');
            $stmt->execute([
                'diachi' => $diachi,
                'sdt' => $sdt,
                'ma_kh' => $_SESSION['user_id']
            ]);

            $pdo->commit();

            $cart->clear();
            header('Location: xac_nhan_don.php?ma_hd=' . $ma_hd);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Lỗi tạo đơn hàng: ' . $e->getMessage();
        }
    }
}

// Lấy thông tin khách hàng
$pdo = Database::getInstance()->getConnection();
$stmt = $pdo->prepare('SELECT * FROM kh WHERE MA_KH = :ma_kh');
$stmt->execute(['ma_kh' => $_SESSION['user_id']]);
$kh = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <?php $base = dirname($_SERVER['SCRIPT_NAME']); if ($base === '/' || $base === '\\') { $basePath = '/'; } else { $parts = explode('/', trim($base, '/')); $parts = array_map('rawurlencode', $parts); $basePath = '/' . implode('/', $parts) . '/'; } ?>
    <base href="<?php echo htmlspecialchars($basePath); ?>">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Thanh toán</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { background: #f8f9fa; }
        .navbar { background: #2c3e50 !important; }
        .navbar-brand { font-weight: bold; font-size: 20px; }
        .navbar a { color: #fff !important; }
        .summary-card { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .footer { background: #2c3e50; color: #fff; padding: 20px 0; margin-top: 50px; text-align: center; }
        .qr-box { background: #f1f5f9; border: 1px dashed #ced4da; border-radius: 8px; padding: 14px; text-align: center; }
        .qr-img { max-width: 260px; width: 100%; height: auto; border-radius: 8px; }
    </style>
</head>
<body>
<nav class="navbar navbar-dark">
    <div class="container-fluid d-flex align-items-center justify-content-between">
        <a class="navbar-brand" href="index.php">🛍️ Shop Bán Áo</a>
        <ul class="navbar-nav d-flex flex-row main-nav" style="gap:1rem; list-style:none; margin:0;">
            <li class="nav-item"><a class="nav-link" href="index.php">Trang chủ</a></li>
            <li class="nav-item"><a class="nav-link" href="sanpham.php">Sản phẩm</a></li>
            <li class="nav-item"><a class="nav-link" href="about.php">Giới thiệu</a></li>
        </ul>
        <ul class="navbar-nav d-flex flex-row align-items-center" style="gap:.75rem; list-style:none; margin:0;">
            <li class="nav-item"><a class="nav-link position-relative" href="giohang.php" title="Giỏ hàng"><i class="bi bi-cart fs-5"></i><?php if ($cartCount > 0): ?><span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?php echo $cartCount; ?></span><?php endif; ?></a></li>
            <li class="nav-item"><span class="nav-link"><?php echo htmlspecialchars($_SESSION['user_name']); ?></span></li>
            <li class="nav-item"><a class="nav-link" href="logout_customer.php">Đăng xuất</a></li>
        </ul>
    </div>
</nav>

<div class="container my-5">
    <a href="giohang.php" class="btn btn-outline-secondary mb-4">← Quay lại giỏ hàng</a>

    <div class="row">
        <div class="col-md-7">
            <div class="summary-card">
                <h4>Thông tin giao hàng</h4>
                <?php if ($errors): ?>
                    <div class="alert alert-danger">✗ <?php echo htmlspecialchars(implode('<br>', $errors)); ?></div>
                <?php endif; ?>
                <form method="post" action="">
                    <div class="mb-3">
                        <label for="diachi" class="form-label">Địa chỉ <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="diachi" name="diachi" value="<?php echo isset($diachi) ? htmlspecialchars($diachi) : (isset($kh['DIACHI']) ? htmlspecialchars($kh['DIACHI']) : ''); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="sdt" class="form-label">Số điện thoại <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="sdt" name="sdt" value="<?php echo isset($sdt) ? htmlspecialchars($sdt) : (isset($kh['SDT']) ? htmlspecialchars($kh['SDT']) : ''); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="ghichu" class="form-label">Ghi chú (tùy chọn)</label>
                        <textarea class="form-control" id="ghichu" name="ghichu" rows="3"><?php echo isset($ghichu) ? htmlspecialchars($ghichu) : ''; ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-success btn-lg w-100">Xác nhận đơn hàng</button>
                </form>
            </div>
        </div>

        <div class="col-md-5">
            <div class="summary-card" style="position: sticky; top: 20px;">
                <h4>Tóm tắt đơn hàng</h4>
                <div class="table-responsive">
                    <table class="table table-sm table-borderless">
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                        <td><?php echo htmlspecialchars($item['TEN_SP']); ?> <span class="badge bg-secondary">x<?php echo $item['SOLUONG']; ?></span>
                                            <?php if (!empty($item['SIZE'])): ?>
                                                <div class="small text-muted">Size: <?php echo htmlspecialchars($item['SIZE']); ?></div>
                                            <?php endif; ?>
                                        </td>
                                    <td class="text-end"><?php echo number_format($item['THANHTIEN'], 0, ',', '.'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr style="border-top: 2px solid #dee2e6; font-weight: bold;">
                                <td class="pt-3">Tổng cộng</td>
                                <td class="text-end pt-3" style="color: #dc3545; font-size: 18px;"><?php echo number_format($total, 0, ',', '.'); ?> VNĐ</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="summary-card mt-3">
                <h5 class="mb-3">Thanh toan QR (MoMo/ZaloPay/VNPAY)</h5>
                <p class="small text-muted mb-2">Quet ma QR de thanh toan so tien tuong ung. Noi dung chuyen khoan: <strong><?php echo htmlspecialchars($paymentRef); ?></strong></p>
                <div class="qr-box mb-2">
                    <canvas id="qr-pay" width="240" height="240" aria-label="QR code thanh toan"></canvas>
                </div>
                <ul class="small text-muted" style="padding-left: 18px; margin-bottom: 0;">
                    <li>So tien: <strong><?php echo number_format($total, 0, ',', '.'); ?> VND</strong></li>
                    <li>Noi dung: <strong><?php echo htmlspecialchars($paymentRef); ?></strong></li>
                    <li>Chon MoMo/ZaloPay/VNPAY -> Quet ma QR -> Kiem tra so tien va noi dung truoc khi xac nhan.</li>
                </ul>
            </div>

            <div class="summary-card mt-3">
                <h5 class="mb-3">QR ngan hang VCB (static)</h5>
                <p class="small text-muted mb-2">Quet ma VietQR cua tai khoan VCB. Vui long nhap so tien: <strong><?php echo number_format($total, 0, ',', '.'); ?> VND</strong> va noi dung: <strong><?php echo htmlspecialchars($paymentRef); ?></strong>.</p>
                <div class="qr-box mb-2">
                    <?php
                        $vcbPath = 'public/uploads/qr/vcb.png';
                        if (!is_file($vcbPath)) { $vcbPath = 'public/uploads/qr/vcb.jpg'; }
                    ?>
                    <?php if (is_file($vcbPath)): ?>
                        <img src="<?php echo htmlspecialchars($vcbPath); ?>" alt="QR ngan hang VCB" class="qr-img">
                    <?php else: ?>
                        <em>Chua tim thay anh QR tai <?php echo htmlspecialchars($vcbPath); ?>. Vui long tai len de hien thi.</em>
                    <?php endif; ?>
                </div>
                <ul class="small text-muted" style="padding-left: 18px; margin-bottom: 0;">
                    <li>Thanh toán minh họa. Không chuyển tiền thật.</li>

                    <li>Nhap dung so tien va noi dung de de doi soat don: <strong><?php echo htmlspecialchars($paymentRef); ?></strong> <button type="button" class="btn btn-outline-secondary btn-sm ms-2" onclick="copyText('<?php echo addslashes($paymentRef); ?>')">Copy noi dung</button></li>
                </ul>
            </div>
        </div>
    </div>
</div>

<footer class="footer">
    <div class="container">
        <div class="row mt-5 pt-4">
            <div class="col-md-3 mb-4">
                <h6 class="fw-bold mb-3">ĐỊA CHỈ</h6>
                <p class="small">180 Cao Lỗ, Phường 3, Quận 8, Thành phố Hồ Chí Minh</p>
            </div>
            <div class="col-md-3 mb-4">
                <h6 class="fw-bold mb-3">CHÍNH SÁCH & DỊCH VỤ</h6>
                <ul class="list-unstyled small">
                    <li><a href="#" class="text-white text-decoration-none">Vận chuyển</a></li>
                    <li><a href="#" class="text-white text-decoration-none">Thanh toán</a></li>
                    <li><a href="#" class="text-white text-decoration-none">Đổi trả</a></li>
                </ul>
            </div>
            <div class="col-md-3 mb-4">
                <h6 class="fw-bold mb-3">LIÊN HỆ</h6>
                <ul class="list-unstyled small">
                    <li>SĐT: 000 000 0000</li>
                    <li>Facebook: <a href="#" class="text-white text-decoration-none">Shopquanao</a></li>
                    <li>Instagram: <a href="#" class="text-white text-decoration-none">_shopquanao_</a></li>
                    <li>Gmail: <a href="#" class="text-white text-decoration-none">store@example.com</a></li>
                </ul>
            </div>
            <div class="col-md-3 mb-4 text-center">
                <h6 class="fw-bold">Shop Bán Áo</h6>
                <p class="small mt-2">Cung cấp quần áo chất lượng cao với giá cạnh tranh</p>
            </div>
        </div>
        <hr class="bg-white">
        <div class="text-center py-3">
            <p class="mb-0 small">&copy; 2025 Shop Bán Áo. Tất cả quyền được bảo lưu.</p>
        </div>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/qrious@4.0.2/dist/qrious.min.js"></script>
<script>
    (function () {
        var qrCanvas = document.getElementById('qr-pay');
        if (!qrCanvas || !window.QRious) return;
        var payload = [
            'PAYMENT',
            'AMOUNT=<?php echo (int)$total; ?>',
            'CURRENCY=VND',
            'REF=<?php echo htmlspecialchars($paymentRef); ?>',
            'DESC=ShopBanAo'
        ].join('|');
        new QRious({ element: qrCanvas, value: payload, size: 240 });
    })();
    function copyText(text) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text);
            return;
        }
        var temp = document.createElement('textarea');
        temp.value = text;
        document.body.appendChild(temp);
        temp.select();
        document.execCommand('copy');
        document.body.removeChild(temp);
    }
</script>
</body>
</html>

