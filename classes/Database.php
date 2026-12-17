<?php

final class Database
{
    private static ?self $instance = null;
    private mysqli $connection;

    private function __construct($host, $username, $password, $database, $port)
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $this->connection = new mysqli($host, $username, $password, $database, $port);
        $this->connection->set_charset('utf8mb4');
    }

    private function __clone() {}

    public static function getInstance($host, $username, $password, $database, $port): self
    {
        if (self::$instance === null) {
            self::$instance = new self($host, $username, $password, $database, $port);
        }
        return self::$instance;
    }

    public static function execute(mysqli $connection, string $sql, array $parameters = []): mysqli_result|bool
    {
        if (!$parameters) {
            return $connection->query($sql);
        }

        $statement = $connection->prepare($sql);
        try {
            $types = '';
            foreach ($parameters as $value) {
                $types .= is_int($value) ? 'i' : (is_float($value) ? 'd' : 's');
            }
            $statement->bind_param($types, ...$parameters);
            $statement->execute();
            return $statement->field_count ? $statement->get_result() : true;
        } finally {
            $statement->close();
        }
    }

    public function getConnection(): mysqli
    {
        return $this->connection;
    }
}
