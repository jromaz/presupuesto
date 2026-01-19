<?php
// Public/duplicar_presupuesto.php

require __DIR__ . '/../bootstrap.php';

use App\Repository\ClienteRepository;
use App\Repository\PresupuestoRepository;
use App\Service\PresupuestoService;

header('Content-Type: application/json; charset=utf-8');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Método no permitido']);
        exit;
    }

    $rawBody = file_get_contents('php://input');
    $data    = json_decode($rawBody, true);
    $idBase  = (int)($data['id_base'] ?? 0);

    if ($idBase <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'ID base inválido']);
        exit;
    }

    $clienteRepo      = new ClienteRepository($pdo);
    $presupuestoRepo  = new PresupuestoRepository($pdo);
    $service          = new PresupuestoService($clienteRepo, $presupuestoRepo);

    $nuevoId = $service->duplicar($idBase);

    echo json_encode([
        'success'       => true,
        'message'       => 'Presupuesto duplicado correctamente',
        'presupuestoId' => $nuevoId,
    ]);
} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => 'Error interno del servidor',
        'debug'   => $e->getMessage(),
    ]);
}
