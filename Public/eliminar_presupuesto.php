<?php
declare(strict_types=1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../vendor/autoload.php';

use App\Config\Database;
use PDO;
use Throwable;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!is_array($data) || empty($data['id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'ID inválido']);
    exit;
}

$id = (int)$data['id'];

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'ID inválido']);
    exit;
}

try {
    $pdo = Database::getConnection();

    $stmt = $pdo->prepare("DELETE FROM presupuestos WHERE id = :id");
    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() === 0) {
        echo json_encode(['success' => false, 'message' => 'Presupuesto no encontrado']);
        return;
    }

    echo json_encode(['success' => true]);
} catch (Throwable $e) {
    error_log('Error eliminar_presupuesto.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Error al eliminar el presupuesto']);
}
