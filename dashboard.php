<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../classes/Database.php';
$db = Database::getInstance()->getConnection();

// Basic stats
$stmt = $db->query('SELECT COUNT(*) as total FROM sp');
$total_products = $stmt->fetch()['total'];

$stmt = $db->query('SELECT COUNT(*) as total FROM hoadon');
$total_orders = $stmt->fetch()['total'];

$stmt = $db->query('SELECT COUNT(*) as total FROM kh');
$total_customers = $stmt->fetch()['total'];

$stmt = $db->query('SELECT SUM(TONGTIEN) as revenue FROM hoadon WHERE TRANGTHAI = "completed"');
$revenue = $stmt->fetch()['revenue'] ?? 0;

$stmt = $db->query('SELECT COUNT(*) as new_orders FROM hoadon WHERE NGAY_MUA >= DATE_SUB(NOW(), INTERVAL 1 DAY)');
$new_orders = $stmt->fetch()['new_orders'];

// Orders by status for donut chart
$statusCounts = [
    'completed' => 0,
    'pending' => 0,
    'canceled' => 0
];
$stmt = $db->query('SELECT TRANGTHAI, COUNT(*) as total FROM hoadon GROUP BY TRANGTHAI');
foreach ($stmt as $row) {
    $status = $row['TRANGTHAI'];
    if (isset($statusCounts[$status])) {
        $statusCounts[$status] = (int)$row['total'];
    }
}
$totalStatus = array_sum($statusCounts);
$pctCompleted = $totalStatus ? round($statusCounts['completed'] / $totalStatus * 100) : 0;
$pctCanceled = $totalStatus ? round($statusCounts['canceled'] / $totalStatus * 100) : 0;
$pctPending = max(0, 100 - $pctCompleted - $pctCanceled);

// Low stock products
$stmt = $db->query('SELECT MA_SP, TEN_SP, SO_LUONG FROM sp WHERE SO_LUONG < 5 ORDER BY SO_LUONG ASC');
$low_stock_products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { background: #f5f6fa; color: #0f172a; font-family: 'Segoe UI', Arial, sans-serif; }
        .dash-wrapper { max-width: 1280px; margin: 0 auto; padding: 20px; }
        .dash-topbar { display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px; }
        .dash-topbar h1 { font-size: 24px; margin: 0; color: #0f172a; }
        .dash-topbar .muted { color: #6b7280; font-size: 14px; }
        .top-actions { display: flex; align-items: center; gap: 12px; }
        .badge-circle { width: 34px; height: 34px; border-radius: 50%; background: #111827; color: #fff; display: grid; place-items: center; font-weight: 700; }
        .input-soft { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 12px 14px; min-width: 240px; box-shadow: 0 10px 25px rgba(17,24,39,0.06); display: flex; align-items: center; gap: 8px; }
        .input-soft input { border: none; flex: 1; outline: none; font-size: 14px; }
        .dash-grid { display: grid; grid-template-columns: 320px 1fr; gap: 20px; }
        .panel { background: #fff; border: 1px solid #e5e7eb; border-radius: 16px; box-shadow: 0 10px 30px rgba(17, 24, 39, 0.06); }
        .panel + .panel { margin-top: 16px; }
        .panel-header { display: flex; align-items: center; justify-content: space-between; padding: 16px 18px; border-bottom: 1px solid #eef1f5; }
        .panel-header h3 { margin: 0; font-size: 16px; color: #111827; }
        .panel-body { padding: 18px; }
        .chip { background: #e5e7eb; padding: 6px 10px; border-radius: 999px; font-size: 12px; color: #374151; }
        .stat-card { padding: 16px 18px; border: 1px solid #eef1f5; border-radius: 12px; margin-bottom: 14px; position: relative; overflow: hidden; }
        .stat-card small { color: #6b7280; }
        .stat-card .value { font-size: 26px; font-weight: 700; margin: 6px 0; }
        .trend { display: inline-flex; align-items: center; gap: 6px; font-weight: 700; }
        .trend.up { color: #16a34a; }
        .trend.down { color: #dc2626; }
        .trend .dot { width: 8px; height: 8px; border-radius: 50%; background: currentColor; }
        .donut-wrapper { display: flex; align-items: center; gap: 14px; }
        .donut { width: 110px; height: 110px; border-radius: 50%; display: grid; place-items: center;
            background: conic-gradient(
                #0ea5e9 0deg <?php echo $pctCompleted; ?>deg,
                #f43f5e <?php echo $pctCompleted; ?>deg <?php echo $pctCompleted + $pctCanceled; ?>deg,
                #22c55e <?php echo $pctCompleted + $pctCanceled; ?>deg 360deg
            );
        }
        .donut::after { content: ''; width: 68px; height: 68px; background: #fff; border-radius: 50%; }
        .legend { list-style: none; padding: 0; margin: 0; }
        .legend li { display: flex; align-items: center; gap: 8px; margin-bottom: 6px; font-size: 14px; color: #374151; }
        .legend span { width: 10px; height: 10px; border-radius: 50%; display: inline-block; }
        .card-bar { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; align-items: center; }
        .btn-primary { background: #2563eb; color: #fff; border: none; border-radius: 12px; padding: 12px 20px; font-weight: 700; box-shadow: 0 10px 20px rgba(37,99,235,0.25); }
        .btn-primary:hover { background: #1d4ed8; }
        .table-clean { width: 100%; border-collapse: collapse; }
        .table-clean th, .table-clean td { padding: 12px 10px; text-align: left; }
        .table-clean thead { background: #f8fafc; color: #6b7280; }
        .table-clean tbody tr { border-bottom: 1px solid #eef1f5; transition: background 0.15s ease; }
        .table-clean tbody tr:hover { background: #f8fafc; }
        .status-dot { width: 10px; height: 10px; border-radius: 50%; display: inline-block; margin-right: 6px; }
        .status-ok { background: #22c55e; }
        .status-warn { background: #f97316; }
        .pill-link { padding: 8px 14px; border-radius: 10px; background: #111827; color: #fff; text-decoration: none; font-weight: 600; }
        .chart-placeholder { height: 220px; border-radius: 14px; background: linear-gradient(180deg, rgba(37,99,235,0.14), rgba(37,99,235,0)); border: 1px dashed #cbd5e1; display: grid; place-items: center; color: #475569; }
        @media (max-width: 1100px) { .dash-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<div class="header">
    <h1>Bảng điều khiển</h1>
    <div>
        <span><?php echo htmlspecialchars($_SESSION['admin_name']); ?></span> |
        <a href="login.php?logout=1">Đăng xuất</a>
    </div>
</div>

<div class="nav">
    <a class="active" href="dashboard.php">Bảng điều khiển</a>
    <a href="products/list.php">Sản phẩm</a>
    <a href="categories.php">Danh mục</a>
    <a href="manufacturers.php">Hãng SX</a>
    <a href="orders/list.php">Đơn hàng</a>
    <a href="customers.php">Khách hàng</a>
    <a href="reviews.php">Đánh giá</a>
</div>

<div class="dash-wrapper">
    <div class="dash-topbar">
        <div>
            <h1>Bảng điều khiển</h1>
            <div class="muted"><?php echo date('D, d M Y, H:i'); ?></div>
        </div>
        <div class="top-actions">
            <div class="input-soft">
                <i class="fas fa-search" style="color:#9ca3af;"></i>
                <input type="text" placeholder="Tìm kiếm nhanh">
            </div>
            <span class="badge-circle"><?php echo strtoupper(substr($_SESSION['admin_name'], 0, 1)); ?></span>
            <a href="login.php?logout=1" class="chip" style="text-decoration:none;">Đăng xuất</a>
        </div>
    </div>

    <div class="dash-grid">
        <div>
            <div class="panel">
                <div class="panel-header">
                    <h3>Hôm nay</h3>
                    <span class="chip">Tổng quan</span>
                </div>
                <div class="panel-body">
                    <div class="stat-card">
                        <small>Doanh thu</small>
                        <div class="value"><?php echo number_format($revenue, 0, ',', '.'); ?> VND</div>
                        <div class="trend down"><span class="dot"></span>-</div>
                        <small>Đã giao thành công</small>
                    </div>
                    <div class="stat-card">
                        <small>Đơn hàng mới 24h</small>
                        <div class="value"><?php echo $new_orders; ?></div>
                        <div class="trend up"><span class="dot"></span>+<?php echo $new_orders; ?></div>
                        <small>Số lượng đơn mới</small>
                    </div>
                    <div class="stat-card">
                        <small>Khách hàng</small>
                        <div class="value"><?php echo $total_customers; ?></div>
                        <div class="trend up"><span class="dot"></span>+<?php echo $total_customers; ?></div>
                        <small>Tổng tài khoản đăng ký</small>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-header">
                    <h3>Tình trạng đơn</h3>
                    <span class="chip">Hôm nay</span>
                </div>
                <div class="panel-body">
                    <div class="donut-wrapper">
                        <div class="donut"></div>
                        <ul class="legend">
                            <li><span style="background:#0ea5e9"></span>Hoàn thành: <?php echo $pctCompleted; ?>%</li>
                            <li><span style="background:#f43f5e"></span>Đã hủy: <?php echo $pctCanceled; ?>%</li>
                            <li><span style="background:#22c55e"></span>Đang xử lý: <?php echo $pctPending; ?>%</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div>
            <div class="panel" style="margin-bottom:16px;">
                <div class="panel-body">
                    <div class="card-bar">
                        <div class="input-soft"><i class="fas fa-filter" style="color:#9ca3af;"></i><input type="text" placeholder="Mã đơn hàng"></div>
                        <div class="input-soft"><i class="far fa-calendar-alt" style="color:#9ca3af;"></i><input type="text" placeholder="Chọn ngày"></div>
                        <div class="input-soft"><i class="far fa-clock" style="color:#9ca3af;"></i><input type="text" placeholder="Khung giờ"></div>
                        <button class="btn-primary" type="button">Lọc</button>
                    </div>
                </div>
            </div>

            <div class="panel" style="margin-bottom:16px;">
                <div class="panel-header">
                    <h3>Sản phẩm sắp hết hàng</h3>
                    <a href="products/list.php" class="chip" style="text-decoration:none;">Xem tất cả</a>
                </div>
                <div class="panel-body">
                    <?php if (empty($low_stock_products)): ?>
                        <p class="muted">Tất cả sản phẩm đều đủ tồn kho.</p>
                    <?php else: ?>
                        <table class="table-clean">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Mã SP</th>
                                    <th>Tên sản phẩm</th>
                                    <th>Tồn kho</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($low_stock_products as $idx => $p): ?>
                                    <tr>
                                        <td><?php echo $idx + 1; ?></td>
                                        <td><?php echo htmlspecialchars($p['MA_SP']); ?></td>
                                        <td><?php echo htmlspecialchars($p['TEN_SP']); ?></td>
                                        <td><span class="status-dot status-warn"></span><?php echo htmlspecialchars($p['SO_LUONG']); ?></td>
                                        <td><a class="pill-link" href="products/edit.php?id=<?php echo urlencode($p['MA_SP']); ?>">Cập nhật</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>

            <div class="panel">
                <div class="panel-header">
                    <h3>Thống kê thu nhập</h3>
                    <span class="chip">6 tháng gần đây</span>
                </div>
                <div class="panel-body">
                    <div class="chart-placeholder">
                        <canvas id="revenueChart" style="width:100%;height:220px;"></canvas>
                        <div id="revenueStatus" class="muted">Đang tải dữ liệu...</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('revenueChart').getContext('2d');
    const statusEl = document.getElementById('revenueStatus');
    let chartInstance = null;

    fetch('api/revenue.php')
        .then(res => res.ok ? res.json() : Promise.reject())
        .then(payload => {
            const labels = payload.labels || [];
            const data = payload.data || [];

            if (!labels.length || !data.length) {
                statusEl.textContent = 'Chưa có dữ liệu doanh thu 6 tháng gần đây.';
                return;
            }

            statusEl.textContent = '';
            chartInstance = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [{
                        label: 'Doanh thu (VND)',
                        data,
                        backgroundColor: 'rgba(37, 99, 235, 0.35)',
                        borderColor: '#2563eb',
                        borderWidth: 1.5
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: true },
                        tooltip: { mode: 'index', intersect: false }
                    },
                    scales: {
                        x: { grid: { display: false } },
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: value => new Intl.NumberFormat('vi-VN').format(value)
                            }
                        }
                    }
                }
            });
        })
        .catch(() => {
            statusEl.textContent = 'Không tải được dữ liệu biểu đồ.';
        });
});
</script>
</body>
</html>
