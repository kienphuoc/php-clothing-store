<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/classes/User.php';
require_once __DIR__ . '/classes/Order.php';

$user = new User();
$order = new Order();

$userInfo = $user->getById($_SESSION['user_id']);
$orders = $order->getOrdersByCustomerId($_SESSION['user_id']);

$errors = [];
$success_message = '';
$activeTab = $_GET['tab'] ?? 'profile';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_profile') {
    $newName = trim($_POST['name'] ?? '');
    $newEmail = trim($_POST['email'] ?? '');
    $newAddress = trim($_POST['diachi'] ?? '');
    $newPhone = trim($_POST['sdt'] ?? '');

    if ($newName === '' || $newEmail === '' || $newAddress === '' || $newPhone === '') {
        $errors[] = 'Tên, email, địa chỉ và số điện thoại không được để trống.';
    } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Địa chỉ email không hợp lệ.';
    } else {
        $updateData = [
            'TEN_KH' => $newName,
            'EMAIL' => $newEmail,
            'DIACHI' => $newAddress,
            'SDT' => $newPhone
        ];

        if (!empty($_POST['password'])) {
            $newPassword = $_POST['password'];
            if (strlen($newPassword) < 6) {
                $errors[] = 'Mật khẩu phải có ít nhất 6 ký tự.';
            } else {
                $updateData['MAT_KHAU'] = password_hash($newPassword, PASSWORD_DEFAULT);
            }
        }

        // Xu ly anh dai dien
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/public/uploads/avatars';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0755, true);
            }
            $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
            $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $mime = mime_content_type($_FILES['avatar']['tmp_name']);
            $allowedMime = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

            if (in_array($ext, $allowedExt, true) && in_array($mime, $allowedMime, true)) {
                $safeName = 'avt_' . $_SESSION['user_id'] . '_' . time() . '.' . $ext;
                $target = $uploadDir . '/' . $safeName;
                if (move_uploaded_file($_FILES['avatar']['tmp_name'], $target)) {
                    $_SESSION['user_avatar'] = $safeName;
                } else {
                    $errors[] = 'Tải ảnh đại diện thất bại.';
                }
            } else {
                $errors[] = 'Ảnh đại diện không hợp lệ (jpg, png, gif, webp).';
            }
        }

        if (empty($errors)) {
            if ($user->update($_SESSION['user_id'], $updateData)) {
                $success_message = 'Cập nhật thông tin thành công!';
                $_SESSION['user_name'] = $newName;
                $userInfo = $user->getById($_SESSION['user_id']);
            } else {
                $errors[] = 'Cập nhật thất bại. Email có thể đã tồn tại.';
            }
        }
    }
    $activeTab = 'profile';
}

$avatarPath = '';
if (!empty($_SESSION['user_avatar'])) {
    $avatarPath = 'public/uploads/avatars/' . $_SESSION['user_avatar'];
} elseif (!empty($userInfo['AVATAR'])) {
    $avatarPath = 'public/uploads/avatars/' . $userInfo['AVATAR'];
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Tài khoản của tôi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        body { background: linear-gradient(120deg, #f5f7fb, #eef2f7); }
        .account-shell { max-width: 1100px; margin: 40px auto; }
        .account-card { background: #fff; border: 1px solid #e8ecf3; border-radius: 18px; box-shadow: 0 14px 40px rgba(17, 24, 39, 0.08); padding: 22px; }
        .tabs { display: flex; gap: 10px; margin-bottom: 18px; }
        .tab-btn { border: 1px solid #d8deeb; background: #f6f8fc; border-radius: 12px; padding: 12px 16px; font-weight: 700; color: #1f2937; cursor: pointer; transition: all 0.2s ease; }
        .tab-btn.active { background: linear-gradient(90deg, #2563eb, #1d4ed8); color: #fff; border-color: transparent; box-shadow: 0 10px 24px rgba(37,99,235,0.25); }
        .section-title { font-size: 20px; font-weight: 700; color: #0f172a; margin-bottom: 16px; }
        .pill { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 999px; background: #eef2ff; color: #312e81; font-weight: 600; }
        .avatar-wrap { display: flex; gap: 14px; align-items: center; }
        .avatar { width: 86px; height: 86px; border-radius: 50%; object-fit: cover; border: 3px solid #e5e7eb; background: #f8fafc; }
        .upload-label { cursor: pointer; font-weight: 700; color: #2563eb; }
        .orders-grid { display: grid; gap: 14px; }
        .order-card { border: 1px solid #e5e7eb; border-radius: 14px; padding: 14px 16px; background: #fff; box-shadow: 0 8px 24px rgba(15,23,42,0.05); display: grid; grid-template-columns: 1.2fr 1fr 1fr 0.8fr auto; gap: 8px; align-items: center; }
        .badge-status { padding: 6px 10px; border-radius: 10px; font-weight: 700; font-size: 13px; }
        .st-new { background: #e0f2fe; color: #0369a1; }
        .st-pending { background: #fff7ed; color: #9a3412; }
        .st-completed { background: #dcfce7; color: #166534; }
        .st-canceled { background: #fee2e2; color: #b91c1c; }
        .empty-box { border: 1px dashed #cbd5e1; border-radius: 14px; padding: 26px; text-align: center; color: #475569; background: #fff; }
        @media (max-width: 900px) { .order-card { grid-template-columns: 1fr 1fr; row-gap: 10px; } }
    </style>
</head>
<body>
<?php include __DIR__ . '/partials/header.php'; ?>

<div class="account-shell">
    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $error): ?>
                <p class="mb-0"><?php echo htmlspecialchars($error); ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($success_message): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
    <?php endif; ?>

    <div class="tabs">
        <button class="tab-btn <?php echo $activeTab === 'profile' ? 'active' : ''; ?>" data-tab="profile">Tài khoản của tôi</button>
        <button class="tab-btn <?php echo $activeTab === 'orders' ? 'active' : ''; ?>" data-tab="orders">Đơn mua</button>
    </div>

    <div class="account-card">
        <div class="<?php echo $activeTab === 'profile' ? '' : 'd-none'; ?>" id="tab-profile">
            <div class="section-title d-flex justify-content-between align-items-center">
                <span>Thông tin cá nhân</span>
                <span class="pill">Cập nhật hồ sơ</span>
            </div>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update_profile">
                <div class="mb-3 avatar-wrap">
                    <img src="<?php echo $avatarPath ?: 'https://ui-avatars.com/api/?background=2563eb&color=fff&name=' . urlencode($userInfo['TEN_KH']); ?>" alt="avatar" class="avatar">
                    <div>
                        <div class="upload-label">Ảnh đại diện</div>
                        <input type="file" name="avatar" accept="image/*" class="form-control" style="max-width: 280px;">
                        <small class="text-muted">PNG/JPG/GIF/WebP, không lớn hơn 2MB.</small>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="name" class="form-label">Tên</label>
                    <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($userInfo['TEN_KH']); ?>" required>
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($userInfo['EMAIL']); ?>" required>
                </div>
                <div class="mb-3">
                    <label for="diachi" class="form-label">Địa chỉ</label>
                    <input type="text" class="form-control" id="diachi" name="diachi" value="<?php echo htmlspecialchars($userInfo['DIACHI'] ?? ''); ?>" required>
                </div>
                <div class="mb-3">
                    <label for="sdt" class="form-label">Số điện thoại</label>
                    <input type="text" class="form-control" id="sdt" name="sdt" value="<?php echo htmlspecialchars($userInfo['SDT'] ?? ''); ?>" required>
                </div>
                <div class="mb-4">
                    <label for="password" class="form-label">Mật khẩu mới (để trống nếu không đổi)</label>
                    <input type="password" class="form-control" id="password" name="password">
                </div>
                <button type="submit" class="btn btn-primary px-4">Lưu thay đổi</button>
            </form>
        </div>

        <div class="<?php echo $activeTab === 'orders' ? '' : 'd-none'; ?>" id="tab-orders">
            <div class="section-title d-flex justify-content-between align-items-center">
                <span>Đơn mua</span>
                <span class="pill">Đã đặt <?php echo count($orders); ?> đơn</span>
            </div>
            <?php if (empty($orders)): ?>
                <div class="empty-box">Bạn chưa có đơn hàng nào.</div>
            <?php else: ?>
                <div class="orders-grid">
                    <?php foreach ($orders as $ord): ?>
                        <?php
                            $status = strtolower($ord['TRANGTHAI'] ?? '');
                            $class = match ($status) {
                                'new' => 'st-new',
                                'pending' => 'st-pending',
                                'completed' => 'st-completed',
                                'canceled' => 'st-canceled',
                                default => 'st-pending'
                            };
                        ?>
                        <div class="order-card">
                            <div>
                                <div class="fw-bold text-dark">Mã đơn: <?php echo htmlspecialchars($ord['MA_HD']); ?></div>
                                <div class="text-muted small">Đặt ngày: <?php echo date('d/m/Y H:i', strtotime($ord['NGAY_MUA'])); ?></div>
                            </div>
                            <div class="text-muted">Tổng tiền: <strong><?php echo number_format($ord['TONGTIEN'], 0, ',', '.'); ?> VND</strong></div>
                            <div><span class="badge-status <?php echo $class; ?>"><?php echo htmlspecialchars($ord['TRANGTHAI']); ?></span></div>
                            <div class="text-muted">Sản phẩm: <?php echo htmlspecialchars($ord['SAN_PHAM'] ?? ''); ?></div>
                            <div><a class="btn btn-outline-primary btn-sm" href="xem_don_hang.php?id=<?php echo $ord['MA_HD']; ?>">Xem chi tiết</a></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const tab = btn.dataset.tab;
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.toggle('active', b === btn));
            document.getElementById('tab-profile').classList.toggle('d-none', tab !== 'profile');
            document.getElementById('tab-orders').classList.toggle('d-none', tab !== 'orders');
            const url = new URL(window.location.href);
            url.searchParams.set('tab', tab);
            window.history.replaceState({}, '', url);
        });
    });
});
</script>
</body>
</html>
