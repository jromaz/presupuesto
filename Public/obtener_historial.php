<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

ini_set('display_errors', '0');
error_reporting(E_ALL);

require __DIR__ . '/../vendor/autoload.php';

use App\Config\Database;

try {
    /** @var PDO $pdo */
    $pdo = Database::getConnection();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $q = isset($_GET['q']) ? trim((string)$_GET['q']) : '';

    $sql = "
        SELECT
            id,
            cliente,
            fecha,
            total
        FROM presupuestos
    ";

    $params = [];
    if ($q !== '') {
        $sql .= " WHERE cliente LIKE :q OR id = :idExacto";
        $params[':q']        = '%' . $q . '%';
        $params[':idExacto'] = ctype_digit($q) ? (int)$q : 0;
    }

    $sql .= " ORDER BY fecha DESC, id DESC LIMIT 50";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $out = [];
    foreach ($rows as $r) {
        $out[] = [
            'id'      => (int)$r['id'],
            'cliente' => $r['cliente'],
            'fecha'   => $r['fecha'],
            'total'   => number_format((float)$r['total'], 2, ',', '.'),
        ];
    }

    echo json_encode($out);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
