<?php
require_once __DIR__ . '/Database.php';

class Product
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
    }

    public function getAll()
    {
        $stmt = $this->pdo->query('
            SELECT sp.*, loaisp.TEN_LOAISP, hangsx.TEN_HANGSX, sp.AVAILABLE_SIZES, sp.MOTA_SP
            FROM sp
            LEFT JOIN loaisp ON sp.MA_LOAISP = loaisp.MA_LOAISP
            LEFT JOIN hangsx ON sp.MA_HANGSX = hangsx.MA_HANGSX
            ORDER BY sp.MA_SP DESC
        ');
        return $stmt->fetchAll();
    }

    // Get paginated products
    public function getPaged($limit, $offset)
    {
        $stmt = $this->pdo->prepare('
            SELECT sp.*, loaisp.TEN_LOAISP, hangsx.TEN_HANGSX, sp.AVAILABLE_SIZES, sp.MOTA_SP
            FROM sp
            LEFT JOIN loaisp ON sp.MA_LOAISP = loaisp.MA_LOAISP
            LEFT JOIN hangsx ON sp.MA_HANGSX = hangsx.MA_HANGSX
            ORDER BY sp.MA_SP DESC
            LIMIT :limit OFFSET :offset
        ');
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countAll()
    {
        $stmt = $this->pdo->query('SELECT COUNT(*) as c FROM sp');
        $row = $stmt->fetch();
        return (int)($row['c'] ?? 0);
    }

    public function getById($id)
    {
        $stmt = $this->pdo->prepare('
            SELECT sp.*, loaisp.TEN_LOAISP, hangsx.TEN_HANGSX, sp.AVAILABLE_SIZES, sp.MOTA_SP
            FROM sp
            LEFT JOIN loaisp ON sp.MA_LOAISP = loaisp.MA_LOAISP
            LEFT JOIN hangsx ON sp.MA_HANGSX = hangsx.MA_HANGSX
            WHERE sp.MA_SP = :id LIMIT 1
        ');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function create(array $data)
    {
        $sql = '
            INSERT INTO sp (MA_SP, TEN_SP, MA_LOAISP, MA_HANGSX, GIA, HINHANH_SP, SO_LUONG, AVAILABLE_SIZES, MOTA_SP)
            VALUES (:ma_sp, :ten_sp, :ma_loaisp, :ma_hangsx, :gia, :hinhanh, :so_luong, :available_sizes, :mota_sp)
        ';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            'ma_sp' => $data['MA_SP'],
            'ten_sp' => $data['TEN_SP'],
            'ma_loaisp' => $data['MA_LOAISP'] ?: null,
            'ma_hangsx' => $data['MA_HANGSX'] ?: null,
            'gia' => $data['GIA'],
            'hinhanh' => $data['HINHANH_SP'] ?? '',
            'so_luong' => $data['SO_LUONG'] ?? 0,
            'available_sizes' => $data['AVAILABLE_SIZES'] ?? 'M,L',
            'mota_sp' => $data['MOTA_SP'] ?? null
        ]);
    }

    public function update($id, array $data)
    {
        $sql = '
            UPDATE sp 
            SET TEN_SP = :ten_sp, MA_LOAISP = :ma_loaisp, MA_HANGSX = :ma_hangsx, GIA = :gia, SO_LUONG = :so_luong, AVAILABLE_SIZES = :available_sizes, MOTA_SP = :mota_sp
        ';
        $params = [
            'ten_sp' => $data['TEN_SP'],
            'ma_loaisp' => $data['MA_LOAISP'] ?: null,
            'ma_hangsx' => $data['MA_HANGSX'] ?: null,
            'gia' => $data['GIA'],
            'so_luong' => $data['SO_LUONG'] ?? 0,
            'available_sizes' => $data['AVAILABLE_SIZES'] ?? 'M,L',
            'mota_sp' => $data['MOTA_SP'] ?? null,
            'id' => $id
        ];

        if (isset($data['HINHANH_SP']) && !empty($data['HINHANH_SP'])) {
            $sql .= ', HINHANH_SP = :hinhanh';
            $params['hinhanh'] = $data['HINHANH_SP'];
        }

        $sql .= ' WHERE MA_SP = :id';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    public function delete($id)
    {
        $stmt = $this->pdo->prepare('DELETE FROM sp WHERE MA_SP = :id');
        return $stmt->execute(['id' => $id]);
    }

    public function getCategories()
    {
        $stmt = $this->pdo->query('SELECT * FROM loaisp ORDER BY TEN_LOAISP');
        return $stmt->fetchAll();
    }

    public function getManufacturers()
    {
        $stmt = $this->pdo->query('SELECT * FROM hangsx ORDER BY TEN_HANGSX');
        return $stmt->fetchAll();
    }

    // Filtered paged products (supports category and search)
    public function getFilteredPaged($limit, $offset, $loaisp = '', $timkiem = '')
    {
        $sql = '
            SELECT sp.*, loaisp.TEN_LOAISP, hangsx.TEN_HANGSX, sp.AVAILABLE_SIZES, sp.MOTA_SP
            FROM sp
            LEFT JOIN loaisp ON sp.MA_LOAISP = loaisp.MA_LOAISP
            LEFT JOIN hangsx ON sp.MA_HANGSX = hangsx.MA_HANGSX
            WHERE 1=1
        ';
        $params = [];
        if ($loaisp) {
            $sql .= ' AND sp.MA_LOAISP = :loaisp';
            $params['loaisp'] = $loaisp;
        }
        if ($timkiem) {
            $sql .= ' AND (sp.TEN_SP LIKE :timkiem_ten OR sp.MA_SP LIKE :timkiem_ma)';
            $params['timkiem_ten'] = '%' . $timkiem . '%';
            $params['timkiem_ma'] = '%' . $timkiem . '%';
        }
        $sql .= ' ORDER BY sp.MA_SP DESC LIMIT :limit OFFSET :offset';
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) { $stmt->bindValue(':' . $k, $v); }
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countFiltered($loaisp = '', $timkiem = '')
    {
        $sql = 'SELECT COUNT(*) as c FROM sp WHERE 1=1';
        $params = [];
        if ($loaisp) { $sql .= ' AND MA_LOAISP = :loaisp'; $params['loaisp'] = $loaisp; }
        if ($timkiem) {
            $sql .= ' AND (TEN_SP LIKE :timkiem_ten OR MA_SP LIKE :timkiem_ma)';
            $params['timkiem_ten'] = '%' . $timkiem . '%';
            $params['timkiem_ma'] = '%' . $timkiem . '%';
        }
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) { $stmt->bindValue(':' . $k, $v); }
        $stmt->execute();
        $row = $stmt->fetch();
        return (int)($row['c'] ?? 0);
    }
}
