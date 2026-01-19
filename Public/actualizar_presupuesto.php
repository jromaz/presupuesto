<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

ini_set('display_errors', '0');
error_reporting(E_ALL);

require __DIR__ . '/../vendor/autoload.php';

use App\Config\Database;

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Método no permitido']);
        exit;
    }

    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Body vacío']);
        exit;
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'JSON inválido']);
        exit;
    }

    $id      = isset($data['id']) ? (int)$data['id'] : 0;
    $cliente = trim((string)($data['cliente'] ?? ''));
    $fecha   = (string)($data['fecha'] ?? '');
    $moneda  = (string)($data['moneda'] ?? 'ARS');
    $items   = $data['items'] ?? [];
    $total   = (float)($data['total'] ?? 0);

    if ($id <= 0 || $cliente === '' || $fecha === '' || !is_array($items) || count($items) === 0) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error'   => 'Datos obligatorios faltantes (id, cliente, fecha, ítems)',
        ]);
        exit;
    }

    /** @var PDO $pdo */
    $pdo = Database::getConnection();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->beginTransaction();

    // Verificar que exista
    $chk = $pdo->prepare('SELECT id FROM presupuestos WHERE id = :id LIMIT 1');
    $chk->execute([':id' => $id]);
    if (!$chk->fetchColumn()) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Presupuesto no encontrado']);
        exit;
    }

    // UPDATE cabecera
    $sqlUpdate = "
        UPDATE presupuestos
        SET cliente = :cliente,
            fecha   = :fecha,
            moneda  = :moneda,
            total   = :total
        WHERE id    = :id
    ";
    $pdo->prepare($sqlUpdate)->execute([
        ':cliente' => $cliente,
        ':fecha'   => $fecha,
        ':moneda'  => $moneda,
        ':total'   => $total,
        ':id'      => $id,
    ]);

    // Borrar ítems previos
    $pdo->prepare('DELETE FROM items_presupuesto WHERE presupuesto_id = :id')
        ->execute([':id' => $id]);

    // Insertar ítems de nuevo
    $sqlItem = "
        INSERT INTO items_presupuesto
            (presupuesto_id, orden, cantidad, detalle, precio_unitario, subtotal, imagen_url, observaciones)
        VALUES
            (:presupuesto_id, :orden, :cantidad, :detalle, :precio_unitario, :subtotal, :imagen_url, :observaciones)
    ";
    $stmtItem = $pdo->prepare($sqlItem);

    foreach ($items as $item) {
        $orden       = (int)($item['orden'] ?? 0);
        $detalle     = trim((string)($item['detalle'] ?? ''));
        $cantidad    = (int)($item['cantidad'] ?? 0);
        $precioUnit  = (float)($item['precio_unitario'] ?? 0);
        $subtotal    = (float)($item['subtotal'] ?? ($cantidad * $precioUnit));
        $imagenUrl   = trim((string)($item['imagen_url'] ?? ''));
        $descripcion = trim((string)($item['descripcion'] ?? ''));

        if ($detalle === '' || $cantidad <= 0) {
            continue;
        }

        $stmtItem->execute([
            ':presupuesto_id' => $id,
            ':orden'          => $orden,
            ':cantidad'       => $cantidad,
            ':detalle'        => $detalle,
            ':precio_unitario'=> $precioUnit,
            ':subtotal'       => $subtotal,
            ':imagen_url'     => $imagenUrl !== '' ? $imagenUrl : null,
            ':observaciones'  => $descripcion !== '' ? $descripcion : null,
        ]);
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'id'      => $id,
    ]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
