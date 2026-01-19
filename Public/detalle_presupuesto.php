<?php
declare(strict_types=1);

use App\Config\Database;
use App\Repository\PresupuestoRepository;

require_once __DIR__ . '/../vendor/autoload.php';

error_reporting(E_ALL);
ini_set('display_errors', '0');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

try {
    if ($id <= 0) {
        throw new InvalidArgumentException('ID inválido');
    }

    $pdo        = Database::getConnection();
    $repository = new PresupuestoRepository($pdo);
    $data       = $repository->obtenerPresupuestoConItems($id);

    $presupuesto = $data['presupuesto'];
    $items       = $data['items'];
} catch (Throwable $e) {
    http_response_code(404);
    $presupuesto = null;
    $items       = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Detalle de presupuesto #<?= htmlspecialchars((string)$id) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
    <link rel="stylesheet" href="css/app.css">
</head>
<body>
<div class="app-shell">
    <header class="app-header">
        <div class="app-header-left">
            <div class="app-logo">
                <img src="img/bands.png" alt="Bands logo">
            </div>
            <div class="app-title-group">
                <h1>iBANDS · Sistema de Presupuestos</h1>
                <h2>Detalle de presupuesto</h2>
                <span class="text-muted-soft">
                    ID #<?= htmlspecialchars((string)$id) ?>
                </span>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="index.php" class="btn btn-outline-secondary btn-sm">
                Volver
            </a>
        </div>
    </header>

    <?php if (!$presupuesto): ?>
        <section class="panel">
            <p>No se encontró el presupuesto solicitado.</p>
        </section>
    <?php else: ?>
        <section class="panel">
            <div class="row mb-3">
                <div class="col-md-4 mb-2">
                    <div class="form-label">Cliente</div>
                    <div><?= htmlspecialchars($presupuesto['cliente']) ?></div>
                </div>
                <div class="col-md-4 mb-2">
                    <div class="form-label">Fecha</div>
                    <div><?= htmlspecialchars($presupuesto['fecha']) ?></div>
                </div>
                <div class="col-md-4 mb-2">
                    <div class="form-label">Moneda</div>
                    <div><?= htmlspecialchars($presupuesto['moneda']) ?></div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-sm table-bordered table-items">
                    <thead>
                    <tr>
                        <th style="width:40px;">#</th>
                        <th>Detalle</th>
                        <th class="text-end" style="width:90px;">Cant.</th>
                        <th class="text-end" style="width:120px;">P. unitario</th>
                        <th class="text-end" style="width:120px;">Subtotal</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($items as $it): ?>
                        <tr>
                            <td class="text-center"><?= (int)$it['orden'] ?></td>
                            <td><?= nl2br(htmlspecialchars($it['detalle'])) ?></td>
                            <td class="text-end"><?= (int)$it['cantidad'] ?></td>
                            <td class="text-end">
                                <?= number_format((float)$it['precio_unitario'], 2, ',', '.') ?>
                            </td>
                            <td class="text-end">
                                <?= number_format((float)$it['subtotal'], 2, ',', '.') ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                    <tr>
                        <td colspan="4" class="text-end">
                            <strong>Total</strong>
                        </td>
                        <td class="text-end">
                            <strong><?= number_format((float)$presupuesto['total'], 2, ',', '.') ?></strong>
                        </td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </section>
    <?php endif; ?>
</div>
</body>
</html>
