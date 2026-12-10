<?php
require_once __DIR__ . '/Database.php';

class Cart
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
    }

    public function add_item($ma_sp, $soluong, $size = '')
    {
        $stmt = $this->pdo->prepare('SELECT SO_LUONG, AVAILABLE_SIZES FROM sp WHERE MA_SP = :ma_sp');
        $stmt->execute(['ma_sp' => $ma_sp]);
        $product = $stmt->fetch();

        // Kiem tra size nguoi dung chon co nam trong AVAILABLE_SIZES
        if ($size && !empty($product['AVAILABLE_SIZES'])) {
            $available = array_map('trim', explode(',', $product['AVAILABLE_SIZES']));
            if (!in_array($size, $available)) {
                return false; // size khong hop le
            }
        }

        if (!$product || $product['SO_LUONG'] < $soluong) {
            return false; // Không đủ hàng
        }

        // Tao key gop (MA_SP|SIZE) de phan biet theo size
        $key = $ma_sp . '|' . $size;

        // Tinh tong so luong san pham (cac size) dang co trong gio
        $totalInCart = 0;
        foreach ($_SESSION['cart'] as $k => $q) {
            if (strpos($k, $ma_sp . '|') === 0) {
                $totalInCart += $q;
            }
        }
        if ($product['SO_LUONG'] < $totalInCart + $soluong) {
            return false; // vuot ton kho
        }

        if (isset($_SESSION['cart'][$key])) {
            $_SESSION['cart'][$key] += $soluong;
        } else {
            $_SESSION['cart'][$key] = $soluong;
        }
        return true;
    }

    public function remove_item($ma_sp, $size = '')
    {
        $key = $ma_sp . '|' . $size;
        unset($_SESSION['cart'][$key]);
    }

    public function update_item($ma_sp, $soluong, $size = '')
    {
        if ($soluong <= 0) {
            $this->remove_item($ma_sp, $size);
            return;
        }

        $stmt = $this->pdo->prepare('SELECT SO_LUONG FROM sp WHERE MA_SP = :ma_sp');
        $stmt->execute(['ma_sp' => $ma_sp]);
        $product = $stmt->fetch();

        // Khi cap nhat, dam bao tong cac size khong vuot ton kho
        $key = $ma_sp . '|' . $size;
        $otherTotal = 0;
        foreach ($_SESSION['cart'] as $k => $q) {
            if (strpos($k, $ma_sp . '|') === 0 && $k !== $key) {
                $otherTotal += $q;
            }
        }
        if ($product && $product['SO_LUONG'] >= $otherTotal + $soluong) {
            $_SESSION['cart'][$key] = $soluong;
        } elseif ($product) {
            $_SESSION['cart'][$key] = max(0, $product['SO_LUONG'] - $otherTotal);
        }
    }

    public function get_items()
    {
        $items = [];
        foreach ($_SESSION['cart'] as $key => $soluong) {
            list($ma_sp, $size) = explode('|', $key, 2) + ['', ''];
            $stmt = $this->pdo->prepare('SELECT * FROM sp WHERE MA_SP = :ma_sp');
            $stmt->execute(['ma_sp' => $ma_sp]);
            $sp = $stmt->fetch();
            if ($sp) {
                $items[] = [
                    'MA_SP' => $sp['MA_SP'],
                    'TEN_SP' => $sp['TEN_SP'],
                    'GIA' => $sp['GIA'],
                    'SOLUONG' => $soluong,
                    'SIZE' => $size,
                    'TONKHO' => $sp['SO_LUONG'],
                    'THANHTIEN' => $sp['GIA'] * $soluong,
                    'HINHANH_SP' => $sp['HINHANH_SP']
                ];
            }
        }
        return $items;
    }

    public function get_total()
    {
        $total = 0;
        $items = $this->get_items();
        foreach ($items as $item) {
            $total += $item['THANHTIEN'];
        }
        return $total;
    }

    public function clear()
    {
        $_SESSION['cart'] = [];
    }

    public function count_items()
    {
        return count($_SESSION['cart']);
    }
}
