<?php
require_once __DIR__ . '/Database.php';

class Order
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
    }

    // Lay tat ca don hang cua mot khach hang (bang hoadon + ct_hoadon)
    public function getOrdersByCustomerId($customerId)
    {
        $sql = '
            SELECT hd.MA_HD, hd.MA_KH, hd.TONGTIEN, hd.NGAY_MUA, hd.TRANGTHAI,
                   GROUP_CONCAT(CONCAT(sp.TEN_SP, " x", cthd.SOLUONG) SEPARATOR ", ") AS SAN_PHAM
            FROM hoadon hd
            LEFT JOIN ct_hoadon cthd ON hd.MA_HD = cthd.MA_HD
            LEFT JOIN sp ON cthd.MA_SP = sp.MA_SP
            WHERE hd.MA_KH = :customer_id
            GROUP BY hd.MA_HD
            ORDER BY hd.NGAY_MUA DESC
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['customer_id' => $customerId]);
        return $stmt->fetchAll();
    }

    // Lay chi tiet don hang, dam bao dung khach hang
    public function getOrderDetails($orderId, $customerId)
    {
        $orderStmt = $this->pdo->prepare('
            SELECT hd.*, kh.TEN_KH, kh.DIACHI, kh.SDT
            FROM hoadon hd
            JOIN kh ON kh.MA_KH = hd.MA_KH
            WHERE hd.MA_HD = :order_id AND hd.MA_KH = :customer_id
        ');
        $orderStmt->execute(['order_id' => $orderId, 'customer_id' => $customerId]);
        $order = $orderStmt->fetch();

        if (!$order) {
            return null;
        }

        $detailsStmt = $this->pdo->prepare('
            SELECT cthd.*, sp.TEN_SP, sp.HINHANH_SP
            FROM ct_hoadon cthd
            JOIN sp ON cthd.MA_SP = sp.MA_SP
            WHERE cthd.MA_HD = :order_id
        ');
        $detailsStmt->execute(['order_id' => $orderId]);
        $order['details'] = $detailsStmt->fetchAll();

        return $order;
    }
}

