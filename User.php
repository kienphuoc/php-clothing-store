<?php
require_once __DIR__ . '/Database.php';

class User
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
    }

    public function findByEmail($email)
    {
        $stmt = $this->pdo->prepare('SELECT * FROM kh WHERE EMAIL = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        return $stmt->fetch();
    }

    public function create(array $data)
    {
        $sql = 'INSERT INTO kh (TEN_KH, EMAIL, MATKHAU, DIACHI, SDT) VALUES (:ten, :email, :pass, :diachi, :sdt)';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            'ten' => $data['TEN_KH'],
            'email' => $data['EMAIL'],
            'pass' => $data['MATKHAU'],
            'diachi' => $data['DIACHI'] ?? '',
            'sdt' => $data['SDT'] ?? ''
        ]);
    }

    public function register(array $data)
    {
        // If a user exists, return false
        if ($this->findByEmail($data['EMAIL'])) {
            return false;
        }

        // NOTE: Do not hash automatically — store the password as provided.
        // (Application currently supports either stored hashed passwords or plaintext.)
        return $this->create($data);
    }

    public function login($email, $password)
    {
        $user = $this->findByEmail($email);
        if (!$user) {
            return false;
        }

        $stored = $user['MATKHAU'];

        // Accept either a hashed password or plaintext match. Do NOT modify DB.
        if (password_verify($password, $stored) || $stored === $password) {
            return $user;
        }

        return false;
    }

    public function getById($id)
    {
        $stmt = $this->pdo->prepare('SELECT * FROM kh WHERE MA_KH = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function getAll()
    {
        $stmt = $this->pdo->query('SELECT * FROM kh ORDER BY TEN_KH');
        return $stmt->fetchAll();
    }

    public function update($id, array $data)
    {
        $fields = [];
        $params = ['id' => $id];

        if (isset($data['TEN_KH'])) {
            $fields[] = 'TEN_KH = :ten_kh';
            $params['ten_kh'] = $data['TEN_KH'];
        }
        if (isset($data['EMAIL'])) {
            $fields[] = 'EMAIL = :email';
            $params['email'] = $data['EMAIL'];
        }
        if (array_key_exists('DIACHI', $data)) {
            $fields[] = 'DIACHI = :diachi';
            $params['diachi'] = $data['DIACHI'];
        }
        if (array_key_exists('SDT', $data)) {
            $fields[] = 'SDT = :sdt';
            $params['sdt'] = $data['SDT'];
        }
        if (isset($data['MAT_KHAU']) || isset($data['MATKHAU'])) {
            $fields[] = 'MATKHAU = :mat_khau';
            // Accept both keys, prefer MAT_KHAU from new form
            $params['mat_khau'] = $data['MAT_KHAU'] ?? $data['MATKHAU'];
        }

        if (empty($fields)) {
            return false;
        }

        $sql = 'UPDATE kh SET ' . implode(', ', $fields) . ' WHERE MA_KH = :id';
        $stmt = $this->pdo->prepare($sql);
        
        try {
            return $stmt->execute($params);
        } catch (PDOException $e) {
            // Check for duplicate email
            if ($e->errorInfo[1] == 1062) {
                return false;
            }
            throw $e;
        }
    }

    public function delete($id)
    {
        $stmt = $this->pdo->prepare('DELETE FROM kh WHERE MA_KH = :id');
        return $stmt->execute(['id' => $id]);
    }
}
