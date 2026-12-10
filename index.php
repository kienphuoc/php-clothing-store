<?php
// index.php
$page_title = 'Shop Bán Áo - Trang chủ';
require_once __DIR__ . '/partials/header.php'; 
require_once __DIR__ . '/classes/Product.php';

$product = new Product();
$products = $product->getPaged(12, 0); // Get latest 12 products

// Banners from admin (public/uploads/home)
$bannerDir = __DIR__ . '/public/uploads/home/';
$banners = [];

// Prefer product images named "trang chủ 1" and "trang chủ 2" in public/uploads/products/
$prodDir = __DIR__ . '/public/uploads/products/';
$prodCandidates = [
    'trang chủ 1.jpg',
    'trang chủ 2.jpg'
];
foreach ($prodCandidates as $name) {
    if (file_exists($prodDir . $name)) {
        // Add encoded filename to URL path to handle spaces/special chars
        $banners[] = 'public/uploads/products/' . rawurlencode($name);
    }
}

// Allow two static home images (if you later decide to use them)
$staticCandidates = [
    'public/uploads/home/static1.jpg',
    'public/uploads/home/static2.jpg'
];
foreach ($staticCandidates as $s) {
    if (file_exists(__DIR__ . '/' . $s) && count($banners) < 2) {
        $banners[] = $s;
    }
}

// If still no banners, fallback to home1.jpg/home2.* in home folder
if (empty($banners)) {
    for ($i = 1; $i <= 2; $i++) {
        $m = glob($bannerDir . 'home' . $i . '.*');
        if (!empty($m) && file_exists($m[0])) {
            $banners[] = 'public/uploads/home/' . basename($m[0]);
        }
    }
}
?>

<div class="container-fluid bg-light py-5 mb-4">
    <div class="container text-center">
        <h1 class="display-4 fw-bold">Chào mừng đến với Shop Bán Áo!</h1>
        <p class="lead">Khám phá những mẫu áo thời trang, chất lượng cao với giá ưu đãi.</p>
        <a href="sanpham.php" class="btn btn-primary btn-lg mt-3">Mua sắm ngay</a>
    </div>
</div>

<main class="container my-4">
    <!-- Banners -->
    <?php if (!empty($banners)): ?>
        <?php $count = count($banners); ?>
        <?php if ($count === 1): ?>
            <div class="mb-5 text-center">
                <img src="<?php echo htmlspecialchars($banners[0]); ?>" class="img-fluid rounded shadow-sm banner-image" alt="Banner quảng cáo">
            </div>
        <?php else: ?>
            <div id="homeCarousel" class="carousel slide mb-5" data-bs-ride="carousel">
                <div class="carousel-indicators">
                    <?php foreach ($banners as $i => $banner_path): ?>
                        <button type="button" data-bs-target="#homeCarousel" data-bs-slide-to="<?php echo $i; ?>" <?php echo $i === 0 ? 'class="active" aria-current="true"' : ''; ?> aria-label="Slide <?php echo $i+1; ?>"></button>
                    <?php endforeach; ?>
                </div>
                <div class="carousel-inner">
                    <?php foreach ($banners as $i => $banner_path): ?>
                        <div class="carousel-item <?php echo $i === 0 ? 'active' : ''; ?>">
                            <img src="<?php echo htmlspecialchars($banner_path); ?>" class="d-block w-100 rounded shadow-sm carousel-image" alt="Banner quảng cáo">
                        </div>
                    <?php endforeach; ?>
                </div>
                <button class="carousel-control-prev" type="button" data-bs-target="#homeCarousel" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Previous</span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#homeCarousel" data-bs-slide="next">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Next</span>
                </button>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Products grid -->
    <h2 class="text-center mb-4">Sản phẩm nổi bật</h2>
    <div class="products-wrapper">
        <div class="row g-4 justify-content-center">
        <?php if (empty($products)): ?>
            <div class="col-12"><div class="alert alert-info">Hiện chưa có sản phẩm nào.</div></div>
        <?php else: ?>
            <?php foreach ($products as $p): ?>
                <div class="col-6 col-md-4 col-lg-3">
                    <div class="product-card h-100">
                        <?php if (!empty($p['HINHANH_SP'])): ?>
                            <img src="public/uploads/products/<?php echo htmlspecialchars($p['HINHANH_SP']); ?>" alt="<?php echo htmlspecialchars($p['TEN_SP']); ?>" class="w-100">
                        <?php else: ?>
                            <div style="width:100%;height:200px;background:#e0e0e0;display:flex;align-items:center;justify-content:center;color:#999;">Không có ảnh</div>
                        <?php endif; ?>
                        <div class="p-3">
                            <h5 class="card-title"><?php echo htmlspecialchars($p['TEN_SP']); ?></h5>
                            <div class="price mb-3"><?php echo number_format($p['GIA'], 0, ',', '.'); ?> VNĐ</div>
                            <a class="btn btn-success btn-sm w-100" href="chi_tiet_sanpham.php?id=<?php echo urlencode($p['MA_SP']); ?>">Xem chi tiết</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/partials/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var carouselEl = document.getElementById('homeCarousel');
    if (carouselEl) {
        // Initialize carousel with 4s interval and pause on hover
        var carousel = new bootstrap.Carousel(carouselEl, { interval: 4000, pause: 'hover' });
    }
});
</script>
</body>
</html>


