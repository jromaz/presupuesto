<?php
declare(strict_types=1);

// Public/ver_presupuesto.php
require __DIR__ . '/../vendor/autoload.php';

use App\Config\Database;
use App\Repository\PresupuestoRepository;

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    http_response_code(400);
    echo "ID inválido";
    exit;
}

$pdo       = Database::getConnection();
$repo      = new PresupuestoRepository($pdo);
$detalle   = $repo->obtenerDetalleCompleto($id);

if (!$detalle) {
    http_response_code(404);
    echo "Presupuesto no encontrado";
    exit;
}

$pres = $detalle['presupuesto'];
$items = $detalle['items'];
$impuestos = $detalle['impuestos'];

// Totales
$totalItems = array_sum(array_column($items, 'subtotal'));
$totalImpuestos = array_sum(array_column($impuestos, 'monto'));
$totalGeneral = $totalItems + $totalImpuestos;

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Presupuesto #<?php echo htmlspecialchars((string)$pres['id']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print {
                display: none !important;
            }
        }
        body {
            padding: 20px;
            background-color: #f8f9fa;
        }
        .presupuesto-header {
            border-bottom: 1px solid #dee2e6;
            margin-bottom: 20px;
            padding-bottom: 10px;
        }
        .presupuesto-logo {
            max-height: 60px;
        }
        .tabla-items th, .tabla-items td {
            vertical-align: middle;
        }
        .mini-img {
            max-width: 60px;
            max-height: 60px;
        }
    </style>
</head>
<body>
<div class="container bg-white p-4 shadow-sm rounded">
    <div class="d-flex justify-content-between align-items-center presupuesto-header">
        <div>
            <h4 class="mb-1">Presupuesto #<?php echo htmlspecialchars((string)$pres['id']); ?></h4>
            <p class="mb-0 text-muted">
                Fecha: <?php echo htmlspecialchars((string)$pres['fecha']); ?>
                <?php if (!empty($pres['fecha_caducidad'])): ?>
                    · Válido hasta: <?php echo htmlspecialchars((string)$pres['fecha_caducidad']); ?>
                <?php endif; ?>
            </p>
            <p class="mb-0 text-muted">
                Moneda: <?php echo htmlspecialchars((string)$pres['moneda']); ?> · País: <?php echo htmlspecialchars((string)$pres['pais']); ?>
            </p>
        </div>
        <div class="text-end">
            <!-- Ajustá la ruta del logo según dónde lo tengas -->
            <img src="img/bands.png" alt="Logo" class="presupuesto-logo">
            <div class="small text-muted">BandS · Negocios y soluciones inteligentes</div>
        </div>
    </div>

    <div class="mb-4">
        <h5>Datos del cliente</h5>
        <p class="mb-1"><strong>Cliente:</strong> <?php echo htmlspecialchars((string)$pres['cliente']); ?></p>
        <!-- Si más adelante querés sumar más datos del cliente, los cargamos desde la tabla clientes -->
    </div>

    <div class="mb-3">
        <h5>Detalle del presupuesto</h5>
        <table class="table table-sm table-bordered tabla-items">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Detalle</th>
                    <th class="text-end">Cant.</th>
                    <th class="text-end">P. Unitario</th>
                    <th class="text-end">Subtotal</th>
                    <th>Imagen</th>
                    <th>Obs.</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><?php echo (int)$item['orden']; ?></td>
                    <td><?php echo htmlspecialchars((string)$item['detalle']); ?></td>
                    <td class="text-end"><?php echo (int)$item['cantidad']; ?></td>
                    <td class="text-end"><?php echo number_format((float)$item['precio_unitario'], 2, ',', '.'); ?></td>
                    <td class="text-end"><?php echo number_format((float)$item['subtotal'], 2, ',', '.'); ?></td>
                    <td>
                        <?php if (!empty($item['imagen_url'])): ?>
                            <img src="<?php echo htmlspecialchars((string)$item['imagen_url']); ?>" class="mini-img" alt="">
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars((string)($item['observaciones'] ?? '')); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if (!empty($impuestos)): ?>
        <div class="mb-3">
            <h6>Impuestos</h6>
            <table class="table table-sm table-bordered">
                <thead class="table-light">
                    <tr>
                        <th>Nombre</th>
                        <th class="text-end">% </th>
                        <th class="text-end">Monto</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($impuestos as $imp): ?>
                    <tr>
                        <td><?php echo htmlspecialchars((string)$imp['nombre']); ?></td>
                        <td class="text-end"><?php echo number_format((float)$imp['porcentaje'], 2, ',', '.'); ?></td>
                        <td class="text-end"><?php echo number_format((float)$imp['monto'], 2, ',', '.'); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <div class="mb-3">
        <div class="row">
            <div class="col-md-6">
                <?php if (!empty($pres['nota'])): ?>
                    <p><strong>Notas:</strong><br><?php echo nl2br(htmlspecialchars((string)$pres['nota'])); ?></p>
                <?php endif; ?>
                <?php if (!empty($pres['terminos'])): ?>
                    <p><strong>Términos y condiciones:</strong><br><?php echo nl2br(htmlspecialchars((string)$pres['terminos'])); ?></p>
                <?php endif; ?>
            </div>
            <div class="col-md-6 text-end">
                <p class="mb-1"><strong>Total ítems:</strong> <?php echo number_format($totalItems, 2, ',', '.'); ?></p>
                <p class="mb-1"><strong>Total impuestos:</strong> <?php echo number_format($totalImpuestos, 2, ',', '.'); ?></p>
                <h4 class="mt-2">Total: <?php echo number_format($totalGeneral, 2, ',', '.'); ?></h4>
            </div>
        </div>
    </div>

    <div class="no-print mt-4 d-flex justify-content-between">
        <a href="index.php" class="btn btn-outline-secondary">Volver</a>
        <div>
            <button class="btn btn-outline-primary me-2" onclick="window.print();">Imprimir</button>
            <a href="exportar_pdf.php?id=<?php echo (int)$pres['id']; ?>" class="btn btn-success" target="_blank">
                Descargar PDF
            </a>
        </div>
    </div>
</div>
</body>
</html>
