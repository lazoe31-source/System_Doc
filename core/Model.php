<?php
class Model {
    protected $db;
    protected $stmt;

    public function __construct() {
        try {
            $this->db = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch (PDOException $e) {
            die("Error de conexión: " . $e->getMessage());
        }
    }

    protected function query($sql) {
        $this->stmt = $this->db->prepare($sql);
        return $this;
    }

    protected function bind($param, $value, $type = null) {
        if (is_null($type)) {
            switch (true) {
                case is_int($value): $type = PDO::PARAM_INT; break;
                case is_bool($value): $type = PDO::PARAM_BOOL; break;
                case is_null($value): $type = PDO::PARAM_NULL; break;
                default: $type = PDO::PARAM_STR;
            }
        }
        $this->stmt->bindValue($param, $value, $type);
        return $this;
    }

    protected function execute() {
        return $this->stmt->execute();
    }

    protected function resultSet() {
        $this->execute();
        return $this->stmt->fetchAll();
    }

    protected function single() {
        $this->execute();
        return $this->stmt->fetch();
    }

    protected function rowCount() {
        return $this->stmt->rowCount();
    }

    protected function lastInsertId() {
        return $this->db->lastInsertId();
    }
}
?>