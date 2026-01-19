<?php
declare(strict_types=1);

// Public/procesar.php

require __DIR__ . '/../vendor/autoload.php';

use App\Config\Database;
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
    $payload = json_decode($rawBody, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'JSON inválido']);
        exit;
    }

    $pdo           = Database::getConnection();
    $clienteRepo   = new ClienteRepository($pdo);
    $presuRepo     = new PresupuestoRepository($pdo);
    $service       = new PresupuestoService($clienteRepo, $presuRepo);

    $nuevoId = $service->crearDesdePayload($payload);

    echo json_encode([
        'success'       => true,
        'message'       => 'Presupuesto guardado correctamente',
        'presupuestoId' => $nuevoId,
    ]);
} catch (\InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => 'Error interno del servidor',
        'debug'   => $e->getMessage(), // ocultar en producción
    ]);
}
