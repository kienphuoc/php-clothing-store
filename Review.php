<?php
require_once __DIR__ . '/Database.php';

class Review
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
    }

    /**
     * Lấy tất cả đánh giá cho một sản phẩm cụ thể
     */
    public function getReviewsByProductId($productId)
    {
        $stmt = $this->pdo->prepare('
            SELECT dg.*, kh.TEN_KH 
            FROM danhgia dg
            JOIN kh ON dg.MA_KH = kh.MA_KH
            WHERE dg.MA_SP = :product_id
            ORDER BY dg.NGAY_DANH_GIA DESC
        ');
        $stmt->execute(['product_id' => $productId]);
        return $stmt->fetchAll();
    }

    /**
     * Lấy thông tin thống kê đánh giá (điểm trung bình và tổng số lượt)
     */
    public function getReviewSummary($productId)
    {
        $stmt = $this->pdo->prepare('
            SELECT 
                COUNT(*) as total_reviews, 
                AVG(DIEM_DANH_GIA) as avg_rating
            FROM danhgia 
            WHERE MA_SP = :product_id
        ');
        $stmt->execute(['product_id' => $productId]);
        $summary = $stmt->fetch();

        // Đảm bảo avg_rating không phải là null nếu chưa có đánh giá
        $summary['avg_rating'] = $summary['avg_rating'] ?? 0;
        
        return $summary;
    }

    /**
     * Tạo một đánh giá mới
     */
    public function create(array $data)
    {
        // Kiểm tra xem người dùng đã đánh giá sản phẩm này chưa
        $stmt_check = $this->pdo->prepare('SELECT COUNT(*) FROM danhgia WHERE MA_SP = :ma_sp AND MA_KH = :ma_kh');
        $stmt_check->execute(['ma_sp' => $data['MA_SP'], 'ma_kh' => $data['MA_KH']]);
        if ($stmt_check->fetchColumn() > 0) {
            // Người dùng đã đánh giá rồi, không cho tạo mới
            return false; 
        }

        $sql = '
            INSERT INTO danhgia (MA_SP, MA_KH, DIEM_DANH_GIA, BINH_LUAN)
            VALUES (:ma_sp, :ma_kh, :diem_danh_gia, :binh_luan)
        ';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            'ma_sp' => $data['MA_SP'],
            'ma_kh' => $data['MA_KH'],
            'diem_danh_gia' => $data['DIEM_DANH_GIA'],
            'binh_luan' => $data['BINH_LUAN']
        ]);
    }

    /**
     * Lấy tất cả đánh giá (dành cho trang admin)
     */
    public function getAll()
    {
        $stmt = $this->pdo->query('
            SELECT dg.*, sp.TEN_SP, kh.TEN_KH
            FROM danhgia dg
            JOIN sp ON dg.MA_SP = sp.MA_SP
            JOIN kh ON dg.MA_KH = kh.MA_KH
            ORDER BY dg.NGAY_DANH_GIA DESC
        ');
        return $stmt->fetchAll();
    }

    /**
     * Xóa một đánh giá (dành cho trang admin)
     */
    public function delete($reviewId)
    {
        $stmt = $this->pdo->prepare('DELETE FROM danhgia WHERE MA_DG = :review_id');
        return $stmt->execute(['review_id' => $reviewId]);
    }
}
