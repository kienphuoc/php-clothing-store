<?php
session_start();
$page_title = 'Sản phẩm - Shop Bán Áo';
require_once __DIR__ . '/classes/Product.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Cart.php';

$product = new Product();
$loaisp = isset($_GET['loaisp']) ? trim($_GET['loaisp']) : '';
$timkiem = isset($_GET['timkiem']) ? trim($_GET['timkiem']) : '';

// Pagination for product list
$perpage = isset($_GET['perpage']) && is_numeric($_GET['perpage']) && in_array((int)$_GET['perpage'], [9,12,24]) ? (int)$_GET['perpage'] : 9;
$limit = $perpage;
$page = isset($_GET['page']) && is_numeric($_GET['page']) && $_GET['page'] > 0 ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;
$total = $product->countFiltered($loaisp, $timkiem);
$totalPages = $total > 0 ? (int)ceil($total / $limit) : 1;
$products = $product->getFilteredPaged($limit, $offset, $loaisp, $timkiem);

// Build base params for paging links so filters are preserved
$baseParams = 'perpage=' . $perpage;
if (!empty($loaisp)) { $baseParams .= '&loaisp=' . urlencode($loaisp); }
if (!empty($timkiem)) { $baseParams .= '&timkiem=' . urlencode($timkiem); }

$selectedCategoryName = '';
$pageUrl = 'sanpham.php';
$categories = $product->getCategories();
foreach ($categories as $cat) {
    if ($cat['MA_LOAISP'] === $loaisp) {
        $selectedCategoryName = $cat['TEN_LOAISP'];
        break;
    }
}

$start = $total > 0 ? $offset + 1 : 0;
$end = min($offset + $limit, $total);

$cart = new Cart();
$cartCount = $cart->count_items();

require_once __DIR__ . '/partials/header.php';
?>

<main class="container my-5 product-page">
    <div class="page-hero p-4 p-md-5 mb-4 rounded-4">
        <div class="row align-items-center g-3">
            <div class="col-md-8">
                <p class="text-uppercase small fw-semibold text-primary mb-1">Bộ sưu tập</p>
                <h2 class="hero-title mb-2">Khám phá sản phẩm nổi bật</h2>
                <p class="text-muted mb-0">Tìm kiếm theo từ khóa hoặc lọc theo danh mục để tìm món đồ phù hợp.</p>
            </div>
            <div class="col-md-4 text-md-end">
                <div class="hero-stats">
                    <span class="badge bg-success-subtle text-success fw-semibold">Có <?php echo $total; ?> sản phẩm</span>
                    <div class="small text-muted mt-2">Đang xem <?php echo $start; ?> - <?php echo $end; ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-3">
            <div class="sidebar card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h5 class="mb-0">Danh mục</h5>
                        <a href="<?php echo $pageUrl; ?>?perpage=<?php echo $perpage; ?>" class="small text-decoration-none text-primary">Tất cả</a>
                    </div>
                    <div class="list-group list-group-flush sidebar-list">
                        <?php foreach ($categories as $cat): ?>
                            <a href="<?php echo $pageUrl; ?>?loaisp=<?php echo urlencode($cat['MA_LOAISP']); ?>&perpage=<?php echo $perpage; ?>&page=1" class="list-group-item list-group-item-action <?php echo $cat['MA_LOAISP'] === $loaisp ? 'active' : ''; ?>">
                                <?php echo htmlspecialchars($cat['TEN_LOAISP']); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-9">
            <div class="filters-bar p-3 p-md-4 mb-4 rounded-3 shadow-sm">
                <form method="get" action="<?php echo $pageUrl; ?>" class="d-flex flex-wrap gap-3 align-items-center w-100">
                    <div class="flex-grow-1">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                            <input type="text" class="form-control border-start-0 ps-0" name="timkiem" placeholder="Tìm kiếm sản phẩm..." value="<?php echo htmlspecialchars($timkiem); ?>">
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <label class="small text-muted mb-0">Hiển thị</label>
                        <select name="perpage" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
                            <option value="9" <?php echo $perpage==9 ? 'selected':''; ?>>9</option>
                            <option value="12" <?php echo $perpage==12 ? 'selected':''; ?>>12</option>
                            <option value="24" <?php echo $perpage==24 ? 'selected':''; ?>>24</option>
                        </select>
                    </div>
                    <?php if (!empty($loaisp)): ?><input type="hidden" name="loaisp" value="<?php echo htmlspecialchars($loaisp); ?>"><?php endif; ?>
                </form>

                <?php if (!empty($loaisp) || !empty($timkiem)): ?>
                    <div class="active-filters mt-3 d-flex flex-wrap gap-2 align-items-center">
                        <?php if (!empty($loaisp)): ?>
                            <span class="filter-chip badge bg-primary-subtle text-primary">Danh mục: <?php echo htmlspecialchars($selectedCategoryName ?: $loaisp); ?></span>
                        <?php endif; ?>
                        <?php if (!empty($timkiem)): ?>
                            <span class="filter-chip badge bg-secondary-subtle text-secondary">Từ khóa: <?php echo htmlspecialchars($timkiem); ?></span>
                        <?php endif; ?>
                        <a class="small text-decoration-none text-muted" href="<?php echo $pageUrl; ?>?perpage=<?php echo $perpage; ?>">Xóa lọc</a>
                    </div>
                <?php endif; ?>
            </div>

            <h4 class="mb-4">Danh sách sản phẩm</h4>
            <?php if (empty($products)): ?>
                <div class="alert alert-info">Không tìm thấy sản phẩm nào.</div>
            <?php else: ?>
                <div class="mb-3 small text-muted">Hiển thị <?php echo $start; ?> - <?php echo $end; ?> của <?php echo $total; ?> sản phẩm</div>
                <div class="row g-4 justify-content-center">
                    <?php foreach ($products as $p): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="product-card h-100 d-flex flex-column">
                                <?php if ((int)$p['SO_LUONG'] === 0): ?>
                                    <div class="out-of-stock-badge">Hết hàng</div>
                                <?php endif; ?>
                                <?php if (!empty($p['HINHANH_SP'])): ?>
                                    <img src="public/uploads/products/<?php echo htmlspecialchars($p['HINHANH_SP']); ?>" alt="" class="w-100 product-thumb">
                                <?php else: ?>
                                    <div class="product-placeholder">Không có ảnh</div>
                                <?php endif; ?>
                                <div class="p-3 d-flex flex-column flex-grow-1">
                                    <h5 class="card-title mb-1"><?php echo htmlspecialchars($p['TEN_SP']); ?></h5>
                                    <p class="text-muted small mb-2"><?php echo htmlspecialchars($p['TEN_LOAISP'] ?? 'N/A'); ?></p>
                                    <div class="price mb-3"><?php echo number_format($p['GIA'], 0, ',', '.'); ?> VNĐ</div>
                                    <div class="mt-auto">
                                        <?php if ((int)$p['SO_LUONG'] > 0): ?>
                                            <a href="chi_tiet_sanpham.php?id=<?php echo urlencode($p['MA_SP']); ?>" class="btn btn-success w-100">Chi tiết</a>
                                        <?php else: ?>
                                            <button class="btn btn-secondary w-100" disabled>Hết hàng</button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($totalPages > 1): ?>
                <nav aria-label="Page navigation" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <li class="page-item <?php echo $page <= 1 ? 'disabled':''; ?>">
                            <a class="page-link" href="<?php echo $pageUrl . '?' . $baseParams . '&page=' . max(1,$page-1); ?>" tabindex="-1">Trước</a>
                        </li>
                        <?php
                        $startPage = max(1, $page - 2);
                        $endPage = min($totalPages, $page + 2);
                        if ($startPage > 1) {
                            ?>
                            <li class="page-item"><a class="page-link" href="<?php echo $pageUrl . '?' . $baseParams . '&page=1'; ?>">1</a></li>
                            <?php if ($startPage > 2) { ?>
                                <li class="page-item disabled"><span class="page-link">...</span></li>
                            <?php }
                        }
                        for ($pnum = $startPage; $pnum <= $endPage; $pnum++): ?>
                            <li class="page-item <?php echo $pnum == $page ? 'active' : ''; ?>"><a class="page-link" href="<?php echo $pageUrl . '?' . $baseParams . '&page=' . $pnum; ?>"><?php echo $pnum; ?></a></li>
                        <?php endfor; ?>
                        <?php if ($endPage < $totalPages) {
                            if ($endPage < $totalPages - 1) { ?>
                                <li class="page-item disabled"><span class="page-link">...</span></li>
                            <?php }
                            ?>
                            <li class="page-item"><a class="page-link" href="<?php echo $pageUrl . '?' . $baseParams . '&page=' . $totalPages; ?>"><?php echo $totalPages; ?></a></li>
                        <?php } ?>
                        <li class="page-item <?php echo $page >= $totalPages ? 'disabled':''; ?>">
                            <a class="page-link" href="<?php echo $pageUrl . '?' . $baseParams . '&page=' . min($totalPages,$page+1); ?>">Sau</a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
