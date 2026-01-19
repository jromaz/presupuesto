<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

// No mostramos errores en pantalla para no romper el JSON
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

    $cliente = trim((string)($data['cliente'] ?? ''));
    $fecha   = (string)($data['fecha'] ?? '');
    $moneda  = (string)($data['moneda'] ?? 'ARS');
    $items   = $data['items'] ?? [];
    $total   = (float)($data['total'] ?? 0);
    $pais    = 'Argentina';

    if ($cliente === '' || $fecha === '' || !is_array($items) || count($items) === 0) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error'   => 'Datos obligatorios faltantes (cliente, fecha, ítems)',
        ]);
        exit;
    }

    /** @var PDO $pdo */
    $pdo = Database::getConnection();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->beginTransaction();

    // Cabecera en presupuestos
    $sqlPres = "
        INSERT INTO presupuestos
            (cliente, fecha, fecha_caducidad, moneda, pais, total)
        VALUES
            (:cliente, :fecha, NULL, :moneda, :pais, :total)
    ";

    $stmtPres = $pdo->prepare($sqlPres);
    $stmtPres->execute([
        ':cliente' => $cliente,
        ':fecha'   => $fecha,
        ':moneda'  => $moneda,
        ':pais'    => $pais,
        ':total'   => $total,
    ]);

    $idPresupuesto = (int)$pdo->lastInsertId();

    // Ítems en items_presupuesto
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
            ':presupuesto_id' => $idPresupuesto,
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
        'id'      => $idPresupuesto,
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
