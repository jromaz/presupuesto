<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

ini_set('display_errors', '0');
error_reporting(E_ALL);

require __DIR__ . '/../vendor/autoload.php';

use App\Config\Database;

try {
    if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'ID inválido']);
        exit;
    }

    $id = (int)$_GET['id'];

    /** @var PDO $pdo */
    $pdo = Database::getConnection();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Cabecera
    $sqlPres = "
        SELECT
            id,
            cliente,
            fecha,
            moneda,
            pais,
            total
        FROM presupuestos
        WHERE id = :id
        LIMIT 1
    ";
    $stmtPres = $pdo->prepare($sqlPres);
    $stmtPres->execute([':id' => $id]);
    $pres = $stmtPres->fetch(PDO::FETCH_ASSOC);

    if (!$pres) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Presupuesto no encontrado']);
        exit;
    }

    // Ítems
    $sqlItems = "
        SELECT
            id,
            orden,
            cantidad,
            detalle,
            precio_unitario,
            subtotal,
            imagen_url,
            observaciones
        FROM items_presupuesto
        WHERE presupuesto_id = :id
        ORDER BY orden ASC, id ASC
    ";
    $stmtItems = $pdo->prepare($sqlItems);
    $stmtItems->execute([':id' => $id]);
    $rows = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

    $items = [];
    foreach ($rows as $r) {
        $items[] = [
            'orden'           => (int)$r['orden'],
            'cantidad'        => (int)$r['cantidad'],
            'detalle'         => $r['detalle'],
            'precio_unitario' => (float)$r['precio_unitario'],
            'subtotal'        => (float)$r['subtotal'],
            'descripcion'     => $r['observaciones'] ?? '',
            'imagen_url'      => $r['imagen_url'] ?? '',
        ];
    }

    echo json_encode([
        'success'     => true,
        'presupuesto' => [
            'id'      => (int)$pres['id'],
            'cliente' => $pres['cliente'],
            'fecha'   => $pres['fecha'],
            'moneda'  => $pres['moneda'],
            'pais'    => $pres['pais'],
            'nota'    => '',
            'terminos'=> '',
            'total'   => (float)$pres['total'],
        ],
        'items'       => $items,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
