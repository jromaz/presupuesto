<?php
declare(strict_types=1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../vendor/autoload.php';

use App\Config\Database;
use PDO;
use Throwable;

$cliente = isset($_GET['cliente']) ? trim((string)$_GET['cliente']) : '';

if (mb_strlen($cliente) < 2) {
    echo json_encode([]);
    exit;
}

try {
    $pdo = Database::getConnection();

    $sql = "SELECT DISTINCT
                ip.detalle,
                ip.precio_unitario,
                p.moneda
            FROM items_presupuesto ip
            INNER JOIN presupuestos p ON ip.presupuesto_id = p.id
            WHERE p.cliente LIKE :cliente
            ORDER BY p.created_at DESC, ip.detalle ASC
            LIMIT 100";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':cliente', '%' . $cliente . '%', PDO::PARAM_STR);
    $stmt->execute();

    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($items);
} catch (Throwable $e) {
    error_log('Error buscar_items_cliente.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Error al buscar items']);
}
