<?php
// Class Database (berdasarkan config.php dari dosen, dengan perbaikan keamanan)
date_default_timezone_set('Asia/Jakarta');
define('BASE_URL', '/kost-pintar'); // samakan dengan nilai di config/database.php lama

class Database
{
    private $db;
    private $servername = "localhost";
    private $username = "root";
    private $password = "";
    private $dbname = "kost_pintar";
    private $port = "3306";

    public function __construct()
    {
        try {
            $this->db = new PDO(
                "mysql:host=$this->servername;port=$this->port;dbname=$this->dbname;charset=utf8mb4",
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        } catch (PDOException $e) {
            die('Koneksi database gagal.');
        }
    }

    // Nama tabel/kolom tidak bisa di-bind, jadi divalidasi dulu
    private function ident($name)
    {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
            throw new InvalidArgumentException('Nama tabel/kolom tidak valid.');
        }
        return '`' . $name . '`';
    }

    // Susun "kolom = ? AND kolom = ?" beserta nilainya
    private function where($where)
    {
        if (!$where) {
            throw new InvalidArgumentException('Kondisi WHERE tidak boleh kosong.');
        }
        $parts = [];
        $params = [];
        foreach ($where as $key => $value) {
            $parts[] = $this->ident($key) . ' = ?';
            $params[] = $value;
        }
        return [implode(' AND ', $parts), $params];
    }

    public function show($tabel)
    {
        return $this->db->query('SELECT * FROM ' . $this->ident($tabel))->fetchAll();
    }

    public function getWhere($tabel, $where)
    {
        [$cond, $params] = $this->where($where);
        $query = $this->db->prepare('SELECT * FROM ' . $this->ident($tabel) . ' WHERE ' . $cond);
        $query->execute($params);
        return $query->fetchAll();
    }

    public function get($tabel, $where)
    {
        [$cond, $params] = $this->where($where);
        $query = $this->db->prepare('SELECT * FROM ' . $this->ident($tabel) . ' WHERE ' . $cond . ' LIMIT 1');
        $query->execute($params);
        return $query->fetch();
    }

    public function countWhere($tabel, $where)
    {
        [$cond, $params] = $this->where($where);
        $query = $this->db->prepare('SELECT COUNT(*) FROM ' . $this->ident($tabel) . ' WHERE ' . $cond);
        $query->execute($params);
        return (int)$query->fetchColumn();
    }

    public function del($tabel, $where)
    {
        [$cond, $params] = $this->where($where);
        $query = $this->db->prepare('DELETE FROM ' . $this->ident($tabel) . ' WHERE ' . $cond);
        $query->execute($params);
        return $query->rowCount();
    }

    public function insert($table, $data = [])
    {
        try {
            $columns = implode(',', array_map(fn($c) => $this->ident($c), array_keys($data)));
            $holders = implode(',', array_fill(0, count($data), '?'));
            $statement = $this->db->prepare('INSERT INTO ' . $this->ident($table) . " ($columns) VALUES ($holders)");
            $statement->execute(array_values($data));
            return 1;
        } catch (PDOException $e) {
            return 0;
        }
    }

    public function save($tabel, $setvals = [], $condition = [])
    {
        try {
            $sets = [];
            $params = [];
            foreach ($setvals as $key => $value) {
                $sets[] = $this->ident($key) . ' = ?';
                $params[] = $value;
            }
            [$cond, $condParams] = $this->where($condition);
            $stmt = $this->db->prepare(
                'UPDATE ' . $this->ident($tabel) . ' SET ' . implode(', ', $sets) . ' WHERE ' . $cond
            );
            $stmt->execute(array_merge($params, $condParams));
            return 1;
        } catch (PDOException $e) {
            return 0;
        }
    }

    // Query bebas (JOIN, subquery, dll). Nilai dari user dikirim lewat $params.
    public function sql($sql, $params = [])
    {
        $query = $this->db->prepare($sql);
        $query->execute($params);
        return $query->columnCount() > 0 ? $query->fetchAll() : $query->rowCount();
    }

    // ---- Method tambahan untuk transaksi ----
    public function begin()         { return $this->db->beginTransaction(); }
    public function commit()        { return $this->db->commit(); }
    public function rollBack()      { return $this->db->rollBack(); }
    public function inTransaction() { return $this->db->inTransaction(); }
    public function lastId()        { return $this->db->lastInsertId(); }
    public function getPdo()        { return $this->db; }
}

$db  = new Database();
$pdo = $db->getPdo(); // sementara: supaya file yang belum dimigrasi tetap jalan