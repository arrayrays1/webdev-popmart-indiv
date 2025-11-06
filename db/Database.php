<?php
class Database {
    private static $instance = null;
    private $pdo;

    private function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public static function bootstrap(PDO $pdo) {
        if (self::$instance === null) {
            self::$instance = new self($pdo);
        }
        return self::$instance;
    }

    public static function instance() {
        return self::$instance;
    }

    public function pdo() {
        return $this->pdo;
    }
}
?>
