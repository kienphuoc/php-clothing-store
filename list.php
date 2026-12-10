<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../../classes/Product.php';

$product = new Product();

$search = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 15;
$offset = ($page - 1) * $limit;

$totalRows = $product->countFiltered('', $search);
$products = $product->getFilteredPaged($limit, $offset, '', $search);
$totalPages = max(1, (int)ceil($totalRows / $limit));
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Danh sách sản phẩm</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        img { max-width: 80px; height: auto; }
    </style>
</head>
<body>
<div class="header">
    <h1>Quản lý Sản phẩm</h1>
    <div>
        <span><?php echo htmlspecialchars($_SESSION['admin_name']); ?></span> |
        <a href="../login.php?logout=1" style="color:#fff;text-decoration:none">Đăng xuất</a>
    </div>
</div>

<div class="nav">
    <a href="../dashboard.php">Bảng điều khiển</a>
    <a class="active" href="list.php">Sản phẩm</a>
    <a href="../categories.php">Danh mục</a>
    <a href="../manufacturers.php">Hãng SX</a>
    <a href="../orders/list.php">Đơn hàng</a>
    <a href="../customers.php">Khách hàng</a>
    <a href="../reviews.php">Đánh giá</a>
</div>

<div class="container">
    <div class="flex-between">
        <h2>Danh sách sản phẩm</h2>
        <a href="add.php" class="btn btn-primary">Thêm sản phẩm mới</a>
    </div>

    <form method="get" class="filter" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
        <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Tìm theo mã hoặc tên..." style="flex:1; min-width:240px;">
        <button type="submit" class="btn btn-secondary">Tìm kiếm</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>STT</th>
                <th>Mã SP</th>
                <th>Tên sản phẩm</th>
                <th>Danh mục</th>
                <th>Hãng SX</th>
                <th>Giá</th>
                <th>Số lượng</th>
                <th>Hình ảnh</th>
                <th>Hành động</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($products)): ?>
                <tr>
                    <td colspan="9" style="text-align: center; padding: 30px;">Không có sản phẩm nào</td>
                </tr>
            <?php else: ?>
                <?php $stt = $offset + 1; ?>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td><?php echo $stt++; ?></td>
                        <td><?php echo htmlspecialchars($p['MA_SP']); ?></td>
                        <td><?php echo htmlspecialchars($p['TEN_SP']); ?></td>
                        <td><?php echo htmlspecialchars($p['TEN_LOAISP'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($p['TEN_HANGSX'] ?? 'N/A'); ?></td>
                        <td><?php echo number_format($p['GIA'], 0, ',', '.'); ?> VND</td>
                        <td><?php echo htmlspecialchars($p['SO_LUONG']); ?></td>
                        <td>
                            <?php if (!empty($p['HINHANH_SP'])): ?>
                                <img src="../../public/uploads/products/<?php echo htmlspecialchars($p['HINHANH_SP']); ?>" alt="">
                            <?php else: ?>
                                <em>Không có ảnh</em>
                            <?php endif; ?>
                        </td>
                        <td class="actions">
                            <a href="edit.php?id=<?php echo urlencode($p['MA_SP']); ?>" class="btn btn-warning" style="font-size:12px">Sửa</a>
                            <a href="delete.php?id=<?php echo urlencode($p['MA_SP']); ?>" class="btn btn-danger" style="font-size:12px" onclick="return confirm('Xác nhận xóa?')">Xóa</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <?php if ($totalPages > 1): ?>
        <div style="margin-top: 16px; display:flex; gap:8px; flex-wrap:wrap;">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <?php $link = '?page=' . $i . '&q=' . urlencode($search); ?>
                <a href="<?php echo $link; ?>" class="btn <?php echo $i === $page ? 'btn-primary' : 'btn-secondary'; ?>" style="padding:8px 12px;"><?php echo $i; ?></a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
