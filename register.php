<?php
session_start();
require_once __DIR__ . '/classes/User.php';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['ten_kh'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $diachi = trim($_POST['diachi'] ?? '');
    $sdt = trim($_POST['sdt'] ?? '');

    if (!$name || !$email || !$password) {
        $errors[] = 'Vui lòng nhập tên, email và mật khẩu.';
    } elseif (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors[] = 'Mật khẩu phải dài ít nhất 8 ký tự, có ít nhất một chữ hoa và một chữ số.';
    } elseif ($sdt && (!preg_match('/^[0-9]{10}$/', $sdt))) {
        $errors[] = 'Số điện thoại phải gồm 10 chữ số.';
    } else {
        $user = new User();
        $ok = $user->register([
            'TEN_KH' => $name,
            'EMAIL' => $email,
            'MATKHAU' => $password,
            'DIACHI' => $diachi,
            'SDT' => $sdt
        ]);

        if ($ok) {
            header('Location: login.php?registered=1');
            exit;
        } else {
            $errors[] = 'Email đã tồn tại.';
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
    <title>Đăng ký</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        :root {
            --bg1: #dbeafe;
            --bg2: #e9d5ff;
            --bg3: #c7d2fe;
            --card: rgba(255,255,255,0.9);
            --primary: #16a34a;
            --primary-2: #10b981;
            --text: #0f172a;
        }
        * { box-sizing: border-box; }
        body {
            min-height: 100vh;
            margin: 0;
            font-family: 'Segoe UI', Arial, sans-serif;
            color: var(--text);
            background: radial-gradient(circle at 15% 20%, #bbf7d0 0, transparent 22%),
                        radial-gradient(circle at 85% 15%, #ede9fe 0, transparent 24%),
                        radial-gradient(circle at 70% 80%, #fef3c7 0, transparent 18%),
                        linear-gradient(135deg, var(--bg1), var(--bg2), var(--bg3));
            background-size: 120% 120%;
            animation: gradientShift 18s ease infinite;
        }
        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        .floating { position: absolute; inset: 0; pointer-events: none; overflow: hidden; }
        .bubble {
            position: absolute;
            width: 230px; height: 230px; border-radius: 50%;
            filter: blur(36px); opacity: 0.3;
            animation: float 16s ease-in-out infinite;
        }
        .bubble.b1 { background: #a7f3d0; top: -30px; left: 10%; animation-delay: -2s; }
        .bubble.b2 { background: #c4b5fd; bottom: 6%; right: 8%; animation-delay: -7s; width:260px; height:260px; }
        .bubble.b3 { background: #fde68a; bottom: 24%; left: 6%; animation-delay: -10s; width:180px; height:180px; }
        @keyframes float { 0%,100% { transform: translateY(0) scale(1); } 50% { transform: translateY(-18px) scale(1.04); } }
        .nav-lite { display: flex; align-items: center; justify-content: space-between; padding: 18px 24px; gap: 12px; }
        .brand { display: flex; align-items: center; gap: 10px; font-weight: 800; color: var(--text); text-decoration: none; letter-spacing: 0.3px; }
        .brand-badge { width: 34px; height: 34px; border-radius: 12px; background: linear-gradient(135deg, #16a34a, #10b981); display: grid; place-items: center; color: #fff; font-weight: 800; font-size: 16px; box-shadow: 0 10px 30px rgba(16,185,129,0.35); }
        .nav-links { display: flex; gap: 14px; align-items: center; flex-wrap: wrap; }
        .nav-links a { text-decoration: none; font-weight: 600; color: #334155; padding: 8px 10px; border-radius: 10px; transition: 0.2s; }
        .nav-links a:hover { background: rgba(255,255,255,0.7); }
        .auth-btn { padding: 10px 14px; border-radius: 12px; text-decoration: none; font-weight: 700; color: #fff; background: linear-gradient(120deg, var(--primary), var(--primary-2)); box-shadow: 0 12px 28px rgba(16,185,129,0.35); transition: transform 0.15s ease, box-shadow 0.2s ease; }
        .auth-btn:hover { transform: translateY(-2px); box-shadow: 0 16px 32px rgba(16,185,129,0.4); }
        .hero { display: flex; align-items: center; justify-content: center; padding: 32px 18px 60px; position: relative; }
        .glass { max-width: 520px; width: 100%; background: var(--card); border: 1px solid rgba(255,255,255,0.7); box-shadow: 0 24px 60px rgba(15,23,42,0.15); border-radius: 18px; padding: 28px 26px 30px; backdrop-filter: blur(10px); position: relative; overflow: hidden; animation: fadeUp 0.35s ease; }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
        .glass::before { content: ''; position: absolute; inset: 0; background: radial-gradient(circle at 15% 25%, rgba(16,185,129,0.12), transparent 40%), radial-gradient(circle at 80% 0%, rgba(52,211,153,0.08), transparent 45%); pointer-events: none; }
        .form-title { position: relative; z-index: 1; }
        .form-title h2 { font-weight: 800; font-size: 24px; margin-bottom: 6px; color: #111827; }
        .form-title p { color: #475569; margin: 0; }
        .floating-label { font-weight: 700; color: #1f2937; font-size: 14px; }
        .form-control { border-radius: 12px; border: 1px solid #e2e8f0; padding: 12px 14px; font-size: 14px; background: rgba(255,255,255,0.94); transition: border-color 0.2s ease, box-shadow 0.2s ease, transform 0.1s ease; }
        .form-control:focus { border-color: var(--primary); box-shadow: 0 0 0 4px rgba(16,185,129,0.15); transform: translateY(-1px); }
        .btn-reg { border: none; border-radius: 12px; font-weight: 800; padding: 12px 14px; background: linear-gradient(120deg, var(--primary), var(--primary-2)); color: #fff; box-shadow: 0 16px 32px rgba(16,185,129,0.35); transition: transform 0.15s ease, box-shadow 0.2s ease; }
        .btn-reg:hover { transform: translateY(-2px); box-shadow: 0 20px 38px rgba(16,185,129,0.4); }
        .btn-reg:active { transform: translateY(0); }
        .helper { text-align: center; margin-top: 12px; font-weight: 600; color: #475569; }
        .helper a { text-decoration: none; color: var(--primary); font-weight: 800; }
        .alert { border-radius: 12px; border: none; box-shadow: 0 14px 34px rgba(248,113,113,0.18); }
        footer { text-align: center; padding: 18px 0 30px; color: #334155; font-weight: 600; }
        .badge-step { display: inline-flex; align-items: center; gap: 6px; padding: 6px 10px; border-radius: 999px; background: rgba(16,185,129,0.12); color: #0f766e; font-weight: 700; font-size: 13px; }
    </style>
</head>
<body>
<div class="floating">
    <div class="bubble b1"></div>
    <div class="bubble b2"></div>
    <div class="bubble b3"></div>
</div>

<header class="nav-lite">
    <a class="brand" href="index.php">
        <span class="brand-badge">SB</span>
        <span>Shop Bán Áo</span>
    </a>
    <div class="nav-links">
        <a href="index.php">Trang chủ</a>
        <a href="sanpham.php">Sản phẩm</a>
        <a href="about.php">Giới thiệu</a>
        <a class="auth-btn" href="login.php">Đăng nhập</a>
    </div>
</header>

<main class="hero">
    <div class="glass">
        <div class="form-title d-flex justify-content-between align-items-start flex-wrap gap-2">
            <div>
                <h2>Tạo tài khoản mới</h2>
                <p>Tham gia cộng đồng mua sắm, nhận ưu đãi mỗi tuần.</p>
            </div>
            <span class="badge-step"><i class="bi bi-stars"></i>Miễn phí & nhanh chóng</span>
        </div>

        <?php if ($errors): ?>
            <div class="alert alert-danger mt-3" role="alert">
                <?php echo htmlspecialchars(implode('<br>', $errors)); ?>
            </div>
        <?php endif; ?>

        <form method="post" action="" class="mt-3 position-relative" style="z-index:1;">
            <div class="mb-3">
                <label for="ten_kh" class="floating-label">Tên</label>
                <input type="text" class="form-control" id="ten_kh" name="ten_kh" value="<?php echo isset($name) ? htmlspecialchars($name) : ''; ?>" required>
            </div>
            <div class="mb-3">
                <label for="email" class="floating-label">Email</label>
                <input type="email" class="form-control" id="email" name="email" value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" required>
            </div>
            <div class="mb-3">
                <label for="password" class="floating-label">Mật khẩu</label>
                <input type="password" class="form-control" id="password" name="password" required pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}" title="Tối thiểu 8 ký tự, có chữ hoa, chữ thường và số.">
            </div>
            <div class="mb-3">
                <label for="diachi" class="floating-label">Địa chỉ</label>
                <input type="text" class="form-control" id="diachi" name="diachi" value="<?php echo isset($diachi) ? htmlspecialchars($diachi) : ''; ?>">
            </div>
            <div class="mb-4">
                <label for="sdt" class="floating-label">Số điện thoại</label>
                <input type="text" class="form-control" id="sdt" name="sdt" value="<?php echo isset($sdt) ? htmlspecialchars($sdt) : ''; ?>" pattern="[0-9]{10}" title="Số điện thoại gồm 10 chữ số">
            </div>
            <button type="submit" class="btn-reg w-100">Đăng ký</button>
            <div class="helper">Đã có tài khoản? <a href="login.php">Đăng nhập ngay</a></div>
        </form>
    </div>
</main>

<footer>
    <div>© 2025 Shop Bán Áo · Ưu đãi riêng dành cho thành viên mới</div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
