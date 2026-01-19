<?php
// Public/presupuesto_detalle.php

require __DIR__ . '/../bootstrap.php';

use App\Repository\ClienteRepository;
use App\Repository\PresupuestoRepository;
use App\Service\PresupuestoService;

header('Content-Type: application/json; charset=utf-8');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Método no permitido']);
        exit;
    }

    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'ID inválido']);
        exit;
    }

    $clienteRepo      = new ClienteRepository($pdo);
    $presupuestoRepo  = new PresupuestoRepository($pdo);
    $service          = new PresupuestoService($clienteRepo, $presupuestoRepo);

    $payload = $service->obtenerPayloadParaEdicion($id);

    if (!$payload) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Presupuesto no encontrado']);
        exit;
    }

    echo json_encode([
        'success' => true,
        'data'    => $payload,
    ]);
} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => 'Error interno del servidor',
        'debug'   => $e->getMessage(),
    ]);
}
