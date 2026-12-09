<?php
/*
 * Ligação à base de dados (MySQL / MariaDB).
 * Os dados de acesso estão em includes/config.php.
 */
require_once __DIR__ . '/includes/config.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $con = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    $con->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    $detalhe = MODO_DEBUG ? ' (' . htmlspecialchars($e->getMessage()) . ')' : '';
    exit('Não foi possível ligar à base de dados.' . $detalhe);
}
