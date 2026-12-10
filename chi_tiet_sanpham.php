<?php
session_start();
require_once __DIR__ . '/classes/Product.php';
require_once __DIR__ . '/classes/Cart.php';
require_once __DIR__ . '/classes/Review.php';

$id = $_GET['id'] ?? '';
if (!$id) {
    header('Location: sanpham.php');
    exit;
}

$product = new Product();
$sp = $product->getById($id);

if (!$sp) {
    header('Location: sanpham.php');
    exit;
}
$page_title = htmlspecialchars($sp['TEN_SP']) . ' - Shop Bán Áo';
require_once __DIR__ . '/partials/header.php';

$review = new Review();
$review_summary = $review->getReviewSummary($id);
$reviews = $review->getReviewsByProductId($id);

$errors = [];
$success_message = '';

        $size = trim($_POST['size'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Phân biệt giữa hành động 'Thêm vào giỏ hàng' và 'Gửi đánh giá'
    if (isset($_POST['add_to_cart'])) {
        $soluong = (int)($_POST['soluong'] ?? 1);
        if ($soluong <= 0) {
            $errors[] = 'Số lượng phải lớn hơn 0.';
        } elseif ($soluong > $sp['SO_LUONG']) {
            $errors[] = 'Số lượng yêu cầu vượt quá số lượng tồn kho.';
        } else {
            $cart = new Cart();
                    if ($cart->add_item($id, $soluong, $size)) {
                header('Location: giohang.php');
                exit;
            } else {
                $errors[] = 'Không thể thêm vào giỏ hàng (có thể do hết hàng hoặc lỗi).';
            }
        }
    } elseif (isset($_POST['submit_review'])) {
        if (!isset($_SESSION['user_id'])) {
            $errors[] = 'Bạn cần đăng nhập để đánh giá sản phẩm.';
        } else {
            $rating = (int)($_POST['rating'] ?? 0);
            $comment = trim($_POST['comment'] ?? '');

            if ($rating < 1 || $rating > 5) {
                $errors[] = 'Vui lòng chọn số sao đánh giá.';
            } else {
                $review_data = [
                    'MA_SP' => $id,
                    'MA_KH' => $_SESSION['user_id'],
                    'DIEM_DANH_GIA' => $rating,
                    'BINH_LUAN' => $comment
                ];

                if ($review->create($review_data)) {
                    $success_message = 'Cảm ơn bạn đã gửi đánh giá!';
                    // Tải lại dữ liệu đánh giá để hiển thị ngay lập tức
                    $review_summary = $review->getReviewSummary($id);
                    $reviews = $review->getReviewsByProductId($id);
                } else {
                    $errors[] = 'Bạn đã đánh giá sản phẩm này rồi.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <?php $base = dirname($_SERVER['SCRIPT_NAME']); if ($base === '/' || $base === '\\') { $basePath = '/'; } else { $parts = explode('/', trim($base, '/')); $parts = array_map('rawurlencode', $parts); $basePath = '/' . implode('/', $parts) . '/'; } ?>
    <base href="<?php echo htmlspecialchars($basePath); ?>">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?php echo htmlspecialchars($sp['TEN_SP']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
    <style>
        body { background: #f8f9fa; }
        .navbar { background: #2c3e50 !important; }
        .navbar-brand { font-weight: bold; font-size: 20px; }
        .navbar a { color: #fff !important; }
        .price { color: #dc3545; font-size: 28px; font-weight: bold; margin: 20px 0; }
        .product-image { max-height: 400px; object-fit: cover; border-radius: 8px; }
        .footer { background: #2c3e50; color: #fff; padding: 20px 0; margin-top: 50px; text-align: center; }
    </style>
</head>
<body>
<nav class="navbar navbar-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="index.php">🛍️ Shop Bán Áo</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link" href="index.php">Trang chủ</a></li>
                <li class="nav-item"><a class="nav-link" href="sanpham.php">Sản phẩm</a></li>
                <li class="nav-item"><a class="nav-link" href="about.php">Giới thiệu</a></li>
            </ul>
            <ul class="navbar-nav d-flex flex-row align-items-center" style="gap:.75rem;">
                <li class="nav-item"><a class="nav-link position-relative" href="giohang.php" title="Giỏ hàng"><i class="bi bi-cart fs-5"></i><?php $cart = new Cart(); $cartCount = $cart->count_items(); if ($cartCount > 0): ?><span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?php echo $cartCount; ?></span><?php endif; ?></a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                            <li><a class="dropdown-item" href="tai_khoan.php">Tài Khoản Của Tôi</a></li>
                            <li><a class="dropdown-item" href="tai_khoan.php#orders">Đơn Mua</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout_customer.php">Đăng xuất</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="login.php">Đăng nhập</a></li>
                    <li class="nav-item"><a class="nav-link" href="register.php">Đăng ký</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<div class="container my-5">
    <a href="sanpham.php" class="btn btn-outline-secondary mb-4">← Quay lại sản phẩm</a>

    <div class="row">
        <div class="col-md-5">
            <?php if (!empty($sp['HINHANH_SP'])): ?>
                <img src="public/uploads/products/<?php echo htmlspecialchars($sp['HINHANH_SP']); ?>" alt="" class="product-image w-100">
            <?php else: ?>
                <div style="width:100%;height:400px;background:#e0e0e0;border-radius:8px;display:flex;align-items:center;justify-content:center;color:#999;font-size:18px;">Không có ảnh</div>
            <?php endif; ?>
        </div>

        <div class="col-md-7">
            <h2><?php echo htmlspecialchars($sp['TEN_SP']); ?></h2>
            <div class="mt-4">
                <p><strong>Mã SP:</strong> <?php echo htmlspecialchars($sp['MA_SP']); ?></p>
                <p><strong>Danh mục:</strong> <?php echo htmlspecialchars($sp['TEN_LOAISP'] ?? 'N/A'); ?></p>
                <p><strong>Hãng:</strong> <?php echo htmlspecialchars($sp['TEN_HANGSX'] ?? 'N/A'); ?></p>
                <p><strong>Tồn kho:</strong> <?php echo (int)$sp['SO_LUONG']; ?></p>
            </div>

            <div class="mt-4">
                <h4>Mô tả sản phẩm</h4>
                <p><?php echo !empty($sp['MOTA_SP']) ? nl2br(htmlspecialchars($sp['MOTA_SP'])) : 'Sản phẩm này chưa có mô tả.'; ?></p>
            </div>

            <div class="price">
                <?php echo number_format($sp['GIA'], 0, ',', '.'); ?> VNĐ
            </div>

            <div id="alert-container"></div>
            <?php if ($errors): ?>
                <div class="alert alert-danger">✗ <?php echo htmlspecialchars(implode('<br>', $errors)); ?></div>
            <?php endif; ?>
            <?php if ($success_message): ?>
                <div class="alert alert-success">✓ <?php echo htmlspecialchars($success_message); ?></div>
            <?php endif; ?>

            <form method="post" action="add_to_cart_ajax.php" id="add-to-cart-form">
                <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($sp['MA_SP']); ?>">
                <?php if ((int)$sp['SO_LUONG'] > 0): ?>
                    <div class="mb-3">
                        <label for="soluong" class="form-label">Số lượng</label>
                        <input type="number" class="form-control" id="soluong" name="soluong" value="1" min="1" max="<?php echo (int)$sp['SO_LUONG']; ?>" required style="max-width: 150px;">
                    </div>
                    <?php if (!empty($sp['AVAILABLE_SIZES'])): ?>
                        <?php $available_sizes = array_map('trim', explode(',', $sp['AVAILABLE_SIZES'])); ?>
                        <div class="mb-3">
                            <label for="size" class="form-label">Kích cỡ</label>
                            <select class="form-select" id="size" name="size" required style="max-width: 180px;">
                                <?php foreach ($available_sizes as $sz): ?>
                                    <option value="<?php echo htmlspecialchars($sz); ?>"><?php echo htmlspecialchars($sz); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <button type="submit" name="add_to_cart" class="btn btn-success btn-lg">Thêm vào giỏ hàng</button>
                <?php else: ?>
                    <div class="alert alert-warning">Sản phẩm này đã hết hàng.</div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <div class="row mt-5">
        <div class="col">
            <h3 class="mb-4">Đánh giá sản phẩm</h3>

            <?php if ($review_summary): ?>
                <div class="mb-3">
                    <strong>Tổng quan:</strong>
                    <div class="rating">
                        <?php
                        $average_rating = $review_summary['avg_rating'] ?? 0;
                        for ($i = 1; $i <= 5; $i++):
                            $star_class = ($i <= $average_rating) ? 'text-warning' : 'text-muted';
                        ?>
                            <i class="bi bi-star-fill <?php echo $star_class; ?>"></i>
                        <?php endfor; ?>
                        <span class="ms-2"><?php echo number_format($average_rating, 1); ?> / 5</span>
                        <span class="ms-2">(<?php echo (int)($review_summary['total_reviews'] ?? 0); ?> đánh giá)</span>
                    </div>
                </div>
            <?php endif; ?>

            <div class="mb-4">
                <h5>Gửi đánh giá của bạn</h5>
                <form method="post" action="">
                    <div class="mb-3">
                        <label for="rating" class="form-label">Chọn số sao</label>
                        <select class="form-select" id="rating" name="rating" required>
                            <option value="">-- Chọn số sao --</option>
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <option value="<?php echo $i; ?>"><?php echo $i; ?> Sao</option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="comment" class="form-label">Bình luận</label>
                        <textarea class="form-control" id="comment" name="comment" rows="3" maxlength="500"></textarea>
                    </div>
                    <button type="submit" name="submit_review" class="btn btn-primary">Gửi đánh giá</button>
                </form>
            </div>

            <h5 class="mb-3">Các đánh giá khác</h5>
            <?php if ($reviews): ?>
                <div class="list-group">
                    <?php foreach ($reviews as $r): ?>
                        <div class="list-group-item">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <strong><?php echo htmlspecialchars($r['TEN_KH']); ?></strong>
                                    <div class="rating">
                                        <?php
                                        $rating = $r['DIEM_DANH_GIA'] ?? 0;
                                        for ($i = 1; $i <= 5; $i++):
                                            $star_class = ($i <= $rating) ? 'text-warning' : 'text-muted';
                                        ?>
                                            <i class="bi bi-star-fill <?php echo $star_class; ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                <small class="text-muted"><?php echo date('d/m/Y', strtotime($r['NGAY_DANH_GIA'])); ?></small>
                            </div>
                            <p class="mb-1"><?php echo htmlspecialchars($r['BINH_LUAN']); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-info">Chưa có đánh giá nào cho sản phẩm này.</div>
            <?php endif; ?>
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
<script>
    document.getElementById('add-to-cart-form').addEventListener('submit', function(e) {
        e.preventDefault();

        const form = e.target;
        const formData = new FormData(form);
        const alertContainer = document.getElementById('alert-container');

        fetch(form.action, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            let alertClass = data.success ? 'alert-success' : 'alert-danger';
            alertContainer.innerHTML = `<div class="alert ${alertClass}">${data.message}</div>`;

            if (data.success) {
                const cartCountBadge = document.querySelector('.main-nav .badge');
                const cartLink = document.querySelector('a[href="giohang.php"]');
                let cartCountSpan = cartLink.querySelector('.badge');
                
                if (data.cartCount > 0) {
                    if (!cartCountSpan) {
                        cartCountSpan = document.createElement('span');
                        cartCountSpan.className = 'position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger';
                        cartLink.appendChild(cartCountSpan);
                    }
                    cartCountSpan.textContent = data.cartCount;
                } else {
                    if (cartCountSpan) {
                        cartCountSpan.remove();
                    }
                }
            }
        })
        .catch(error => {
            alertContainer.innerHTML = `<div class="alert alert-danger">Có lỗi xảy ra khi gửi yêu cầu.</div>`;
            console.error('Error:', error);
        });
    });
</script>
</div>

<div class="footer">
    <p>&copy; 2025 Cửa hàng bán áo quần.</p>
</div>
</body>
</html>
