<?php

if (isset($pdo) && $pdo instanceof PDO) {
    return;
}

$host = '127.0.0.1';
$db   = 'bdcownect';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host={$host};dbname={$db};charset={$charset}";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    if (php_sapi_name() === 'cli') {
        fwrite(STDERR, "Database connection error. Check server logs.\n");
    } else {
        http_response_code(500);
        echo "Erro de conexão com o banco de dados.";
    }
    exit;
}

?>