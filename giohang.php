<?php
session_start();
require_once __DIR__ . '/classes/Cart.php';

$cart = new Cart();
$cartCount = $cart->count_items();
$items = $cart->get_items();
$total = $cart->get_total();

function parse_item_key(string $key): array
{
    $parts = explode('|', $key, 2) + ['', ''];
    return [$parts[0], $parts[1]];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawAction = $_POST['action'] ?? '';
    [$action, $actionKey] = explode('|', $rawAction, 2) + [$rawAction, ''];

    if ($action === 'update' && !empty($_POST['soluong']) && is_array($_POST['soluong'])) {
        foreach ($_POST['soluong'] as $key => $soluong) {
            $quantity = max(1, (int)$soluong);
            [$ma_sp, $size] = parse_item_key((string)$key);
            if ($ma_sp !== '') {
                $cart->update_item($ma_sp, $quantity, $size);
            }
        }
        header('Location: giohang.php');
        exit;
    }

    $removeKey = $actionKey !== '' ? $actionKey : ($_POST['key'] ?? '');
    if ($action === 'remove' && $removeKey !== '') {
        [$ma_sp, $size] = parse_item_key((string)$removeKey);
        if ($ma_sp !== '') {
            $cart->remove_item($ma_sp, $size);
        }
        header('Location: giohang.php');
        exit;
    }
}

$page_title = 'Gio hang cua ban';
require_once __DIR__ . '/partials/header.php';
?>

<style>
.cart-page { background: #f5f6fa; padding: 48px 0; }
.cart-shell { max-width: 1200px; margin: 0 auto; }
.cart-title { font-size: 32px; font-weight: 700; letter-spacing: 0.8px; text-transform: uppercase; margin-bottom: 28px; color: #111; }
.cart-layout { display: grid; grid-template-columns: 2fr 1fr; gap: 28px; align-items: start; }
.cart-card { background: #fff; border: 1px solid #e6e7eb; border-radius: 14px; box-shadow: 0 8px 30px rgba(17, 24, 39, 0.06); }
.cart-header { display: grid; grid-template-columns: 1.2fr 0.7fr 0.6fr 0.3fr; padding: 16px 20px; border-bottom: 1px solid #eef0f4; color: #6b7280; font-weight: 600; font-size: 14px; }
.cart-items { display: flex; flex-direction: column; gap: 12px; padding: 14px 20px 20px; }
.cart-item { display: grid; grid-template-columns: 1.2fr 0.7fr 0.6fr 0.3fr; align-items: center; padding: 16px; border: 1px solid #eef0f4; border-radius: 12px; background: #fafbff; transition: border-color 0.2s ease, box-shadow 0.2s ease; }
.cart-item:hover { border-color: #dfe3ec; box-shadow: 0 12px 24px rgba(17, 24, 39, 0.05); }
.cart-product { display: flex; gap: 16px; align-items: center; }
.cart-thumb { width: 96px; height: 96px; object-fit: cover; border-radius: 12px; background: #f0f2f7; border: 1px solid #e5e7eb; }
.cart-info h5 { margin: 0 0 6px; font-size: 16px; font-weight: 600; color: #1f2937; }
.cart-info .muted { color: #6b7280; font-size: 13px; }
.price { font-weight: 700; color: #111827; }
.qty-control { display: inline-flex; align-items: center; gap: 8px; border: 1px solid #d1d5db; border-radius: 999px; padding: 6px 10px; background: #fff; box-shadow: inset 0 1px 0 rgba(255,255,255,0.9); }
.qty-btn { width: 28px; height: 28px; border: none; background: #f3f4f6; border-radius: 50%; color: #111827; font-weight: 700; display: grid; place-items: center; }
.qty-btn:hover { background: #e5e7eb; }
.qty-input { width: 48px; text-align: center; border: none; background: transparent; font-weight: 600; }
.qty-input:focus { outline: none; }
.cart-actions { text-align: center; }
.remove-btn { border: none; background: #fee2e2; color: #b91c1c; width: 36px; height: 36px; border-radius: 10px; display: grid; place-items: center; }
.remove-btn:hover { background: #fecaca; }
.summary-card { background: #fff; border: 1px solid #e6e7eb; border-radius: 14px; padding: 22px; box-shadow: 0 8px 30px rgba(17, 24, 39, 0.06); }
.summary-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; color: #4b5563; }
.summary-total { font-size: 20px; font-weight: 700; color: #111827; }
.checkout-btn { width: 100%; border-radius: 999px; padding: 14px 0; background: #111827; color: #fff; border: none; font-weight: 700; letter-spacing: 0.5px; }
.checkout-btn:hover { background: #0f172a; }
.continue-btn { margin-top: 18px; border-radius: 999px; padding: 14px 24px; font-weight: 700; border: 1px solid #d1d5db; background: #fff; color: #111827; }
.continue-btn:hover { background: #f3f4f6; }
.empty-box { background: #fff; border: 1px dashed #d1d5db; border-radius: 14px; padding: 40px; text-align: center; color: #6b7280; }
@media (max-width: 960px) {
    .cart-layout { grid-template-columns: 1fr; }
    .cart-header, .cart-item { grid-template-columns: 1fr; row-gap: 12px; }
    .cart-header { display: none; }
    .cart-item { align-items: start; }
    .cart-product { justify-content: flex-start; }
    .cart-columns { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; width: 100%; }
    .cart-columns > div { text-align: left; }
    .cart-actions { text-align: left; }
}
</style>

<main class="cart-page">
    <div class="cart-shell">
        <h1 class="cart-title">Gio hang</h1>

        <?php if (empty($items)): ?>
            <div class="empty-box">
                <h5>Gio hang cua ban dang trong</h5>
                <p class="mb-3">Them san pham vao de tiep tuc mua sam.</p>
                <a href="sanpham.php" class="btn btn-dark rounded-pill px-4">Tiep tuc mua sam</a>
            </div>
        <?php else: ?>
            <div class="cart-layout">
                <form method="post" action="" id="cart-form" class="cart-card">
                    <input type="hidden" name="action" id="cart-action" value="update">
                    <div class="cart-header">
                        <div>San pham</div>
                        <div>So luong</div>
                        <div>Thanh tien</div>
                        <div class="text-center">Xoa</div>
                    </div>
                    <div class="cart-items">
                        <?php foreach ($items as $item): ?>
                            <?php $key = $item['MA_SP'] . '|' . ($item['SIZE'] ?? ''); ?>
                            <div class="cart-item">
                                <div class="cart-product">
                                    <?php if (!empty($item['HINHANH_SP'])): ?>
                                        <img src="public/uploads/products/<?php echo htmlspecialchars($item['HINHANH_SP']); ?>" alt="" class="cart-thumb">
                                    <?php else: ?>
                                        <div class="cart-thumb d-flex align-items-center justify-content-center text-muted small">No image</div>
                                    <?php endif; ?>
                                    <div class="cart-info">
                                        <h5><?php echo htmlspecialchars($item['TEN_SP']); ?></h5>
                                        <?php if (!empty($item['SIZE'])): ?>
                                            <div class="muted">Size: <?php echo htmlspecialchars($item['SIZE']); ?></div>
                                        <?php endif; ?>
                                        <div class="muted">Gia: <span class="price"><?php echo number_format($item['GIA'], 0, ',', '.'); ?> VND</span></div>
                                        <div class="muted">Ton kho: <?php echo $item['TONKHO']; ?></div>
                                    </div>
                                </div>

                                <div class="cart-columns">
                                    <div>
                                        <div class="qty-control">
                                            <button class="qty-btn quantity-btn" type="button" data-action="decrement" data-key="<?php echo htmlspecialchars($key); ?>">-</button>
                                            <input
                                                type="number"
                                                class="qty-input quantity-input"
                                                name="soluong[<?php echo htmlspecialchars($key); ?>]"
                                                value="<?php echo $item['SOLUONG']; ?>"
                                                min="1"
                                                max="<?php echo $item['TONKHO']; ?>"
                                                data-key="<?php echo htmlspecialchars($key); ?>"
                                            >
                                            <button class="qty-btn quantity-btn" type="button" data-action="increment" data-key="<?php echo htmlspecialchars($key); ?>">+</button>
                                        </div>
                                    </div>
                                </div>

                                <div class="price"><?php echo number_format($item['THANHTIEN'], 0, ',', '.'); ?> VND</div>

                                <div class="cart-actions">
                                    <button
                                        type="submit"
                                        name="action"
                                        value="remove|<?php echo htmlspecialchars($key); ?>"
                                        class="remove-btn delete-item"
                                        data-key="<?php echo htmlspecialchars($key); ?>"
                                        title="Xoa"
                                    >
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="d-flex justify-content-between align-items-center px-4 pb-4">
                        <a href="sanpham.php" class="continue-btn">Tiep tuc mua sam</a>
                        <button type="submit" name="action" value="update" class="btn btn-outline-dark rounded-pill px-4">Cap nhat gio hang</button>
                    </div>
                </form>

                <div class="summary-card">
                    <div class="summary-row">
                        <span>Tong tien</span>
                        <span class="summary-total"><?php echo number_format($total, 0, ',', '.'); ?> VND</span>
                    </div>
                    <button class="checkout-btn" onclick="window.location.href='thanhtoan.php'">Thanh toan</button>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/partials/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('cart-form');
    const actionField = document.getElementById('cart-action');

    const submitForUpdate = () => {
        actionField.value = 'update';
        form.submit();
    };

    document.querySelectorAll('.quantity-btn').forEach(button => {
        button.addEventListener('click', function() {
            const key = this.dataset.key;
            const input = document.querySelector(`input[name='soluong[${key}]']`);
            if (!input) return;

            const max = parseInt(input.max, 10);
            const min = parseInt(input.min, 10);
            let currentValue = parseInt(input.value, 10);

            if (Number.isNaN(currentValue)) currentValue = min;

            if (this.dataset.action === 'increment' && currentValue < max) {
                input.value = currentValue + 1;
            } else if (this.dataset.action === 'decrement' && currentValue > min) {
                input.value = currentValue - 1;
            }

            submitForUpdate();
        });
    });

    document.querySelectorAll('.quantity-input').forEach(input => {
        input.addEventListener('change', function() {
            const max = parseInt(this.max, 10);
            const min = parseInt(this.min, 10);
            let value = parseInt(this.value, 10);

            if (Number.isNaN(value)) value = min;
            value = Math.min(Math.max(value, min), max);

            this.value = value;
            submitForUpdate();
        });
    });

    document.querySelectorAll('.delete-item').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            if (confirm('Ban co chac muon xoa san pham nay khoi gio hang?')) {
                const key = this.dataset.key;
                actionField.value = `remove|${key}`;
                form.submit();
            }
        });
    });
});
</script>
