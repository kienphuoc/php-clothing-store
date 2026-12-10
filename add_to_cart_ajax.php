<?php
session_start();
require_once __DIR__ . '/classes/Product.php';
require_once __DIR__ . '/classes/Cart.php';

header('Content-Type: application/json');

$response = [
    'success' => false,
    'message' => 'Đã có lỗi xảy ra.',
    'cartCount' => 0
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['product_id'] ?? '';
    $soluong = (int)($_POST['soluong'] ?? 1);
    $size = trim($_POST['size'] ?? '');

    if (!$id) {
        $response['message'] = 'Không tìm thấy sản phẩm.';
        echo json_encode($response);
        exit;
    }
    
    $product = new Product();
    $sp = $product->getById($id);

    if (!$sp) {
        $response['message'] = 'Sản phẩm không hợp lệ.';
        echo json_encode($response);
        exit;
    }

    if ($soluong <= 0) {
        $response['message'] = 'Số lượng phải lớn hơn 0.';
    } elseif ($soluong > $sp['SO_LUONG']) {
        $response['message'] = 'Số lượng yêu cầu vượt quá số lượng tồn kho.';
    } else {
        $cart = new Cart();
        if ($cart->add_item($id, $soluong, $size)) {
            $response['success'] = true;
            $response['message'] = 'Thêm vào giỏ hàng thành công!';
            $response['cartCount'] = $cart->count_items();
        } else {
            $response['message'] = 'Không thể thêm vào giỏ hàng (có thể do hết hàng hoặc lỗi).';
        }
    }
}

echo json_encode($response);
