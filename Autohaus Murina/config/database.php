<?php
function db(): PDO
{
    static $pdo;
    if ($pdo === null) {
        $socket = getenv('MURINA_DB_SOCKET') ?: '/opt/lampp/var/mysql/mysql.sock';
        $username = getenv('MURINA_DB_USER') ?: 'root';
        $password = getenv('MURINA_DB_PASSWORD');
        $pdo = new PDO(
            "mysql:unix_socket=$socket;dbname=autohaus_murina_v3;charset=utf8mb4",
            $username,
            $password === false ? '' : $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }
    return $pdo;
}

function sql(string $statement, array $parameters = []): PDOStatement
{
    $query = db()->prepare($statement);
    $query->execute($parameters);
    return $query;
}

function database_error_is(PDOException $error, int $code): bool
{
    return (int) ($error->errorInfo[1] ?? 0) === $code;
}
