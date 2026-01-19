<?php
declare(strict_types=1);

// Public/exportar_pdf.php
//
// Exporta un presupuesto a PDF con:
// - Logo de la empresa (si hay GD y archivo disponible)
// - Imágenes por ítem (si hay GD y archivo disponible)
// - QR (en SVG, NO requiere GD)
// - Vencimiento
// - Bloque de firma digital (opcional, si hay imagen)
// - Links para compartir por WhatsApp o email
//
// En entornos SIN extension=gd:
// - El PDF se genera igual, pero sin imágenes (logo / ítems / firma).
//
// Requisitos composer:
//   composer require dompdf/dompdf chillerlan/php-qrcode
//

require __DIR__ . '/../vendor/autoload.php';

use App\Config\Database;
use App\Repository\PresupuestoRepository;
use Dompdf\Dompdf;
use Dompdf\Options;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

// ---------------------------------------------------------------------
// 1. Helper compat str_starts_with (por si PHP < 8)
// ---------------------------------------------------------------------
if (!function_exists('str_starts_with')) {
    function str_starts_with(string $haystack, string $needle): bool {
        return $needle !== '' && strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}

// ---------------------------------------------------------------------
// 2. Obtener ID de presupuesto
// ---------------------------------------------------------------------
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    http_response_code(400);
    echo 'ID inválido';
    exit;
}

// ---------------------------------------------------------------------
// 3. Traer datos desde BD
// ---------------------------------------------------------------------
$pdo     = Database::getConnection();
$repo    = new PresupuestoRepository($pdo);
$detalle = $repo->obtenerDetalleCompleto($id);

if (!$detalle) {
    http_response_code(404);
    echo 'Presupuesto no encontrado';
    exit;
}

$pres      = $detalle['presupuesto'];
$items     = $detalle['items'];
$impuestos = $detalle['impuestos'];

$totalItems     = array_sum(array_column($items, 'subtotal'));
$totalImpuestos = array_sum(array_column($impuestos, 'monto'));
$totalGeneral   = $totalItems + $totalImpuestos;

// ---------------------------------------------------------------------
// 4. Configuración de URLs públicas y branding
// ---------------------------------------------------------------------
//
// Ajustá esta URL a tu entorno de producción real.
//
$publicBaseUrl   = 'https://bands.com.ar/presupuestos';
$presupuestoUrl  = $publicBaseUrl . '/ver_presupuesto.php?id=' . $id;

$waText = rawurlencode(
    "Hola, te envío el presupuesto #{$id}.\nPodés verlo aquí: {$presupuestoUrl}"
);
$waLink = 'https://wa.me/?text=' . $waText;

$mailSubject = rawurlencode('Presupuesto #' . $id);
$mailBody    = rawurlencode(
    "Hola, te envío el presupuesto #{$id}.\nPodés verlo aquí: {$presupuestoUrl}"
);
$mailLink = 'mailto:?subject=' . $mailSubject . '&body=' . $mailBody;

// ---------------------------------------------------------------------
// 5. Manejo de imágenes (logo, ítems, firma)
// ---------------------------------------------------------------------

$gdAvailable = extension_loaded('gd');

/**
 * Convierte una imagen local en data URI base64.
 * Si NO hay GD disponible, devolvemos null para evitar que Dompdf use imágenes.
 */
function imageToDataUri(string $path, bool $gdAvailable): ?string
{
    if (!$gdAvailable) {
        return null;
    }

    if (!is_file($path)) {
        return null;
    }

    $info = pathinfo($path);
    $ext  = strtolower($info['extension'] ?? 'png');

    $mime = match ($ext) {
        'jpg', 'jpeg' => 'image/jpeg',
        'gif'         => 'image/gif',
        'png'         => 'image/png',
        'webp'        => 'image/webp',
        default       => 'image/png',
    };

    $data = @file_get_contents($path);
    if ($data === false) {
        return null;
    }

    return 'data:' . $mime . ';base64,' . base64_encode($data);
}

// Logo
$logoData = null;
if ($gdAvailable) {
    $logoPath = __DIR__ . '/img/bands.png';
    $logoData = imageToDataUri($logoPath, $gdAvailable);
}

// Firma digital (opcional)
$firmaData = null;
if ($gdAvailable) {
    $firmaPath = __DIR__ . '/img/firma_digital.png'; // si no existe, no rompe
    $firmaData = imageToDataUri($firmaPath, $gdAvailable);
}

// Imágenes de ítems
$itemImages = [];
foreach ($items as $idx => $item) {
    $itemImages[$idx] = null; // default sin imagen

    if (!$gdAvailable) {
        continue;
    }

    $url = trim((string)($item['imagen_url'] ?? ''));
    if ($url === '') {
        continue;
    }

    if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
        // Imágenes remotas: Dompdf intentará cargarlas directamente
        $itemImages[$idx] = $url;
        continue;
    }

    // Imagen local relativa a Public/
    $localPath = __DIR__ . '/' . ltrim($url, '/');
    $itemImages[$idx] = imageToDataUri($localPath, $gdAvailable);
}

// ---------------------------------------------------------------------
// 6. Generar QR como SVG (NO requiere GD)
// ---------------------------------------------------------------------
$qrOptions = new QROptions([
    'outputType' => QRCode::OUTPUT_MARKUP_SVG, // SVG inline
    'eccLevel'   => QRCode::ECC_L,
    'scale'      => 3,
    'imageBase64' => false,
]);

$qrSvg = (new QRCode($qrOptions))->render($presupuestoUrl);

// ---------------------------------------------------------------------
// 7. HTML para Dompdf (estética + QR + vencimiento + firma)
// ---------------------------------------------------------------------

ob_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        @page {
            margin: 28px 28px 32px 28px;
        }
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 11px;
            color: #111827;
        }
        h1,h2,h3,h4,h5 {
            margin: 0 0 4px 0;
            padding: 0;
        }
        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 9px;
            font-weight: 600;
            background: #e5edff;
            color: #1d4ed8;
        }
        .text-muted {
            color: #6b7280;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .mt-1 { margin-top: 4px; }
        .mt-2 { margin-top: 8px; }
        .mt-3 { margin-top: 12px; }
        .mt-4 { margin-top: 16px; }
        .mb-1 { margin-bottom: 4px; }
        .mb-2 { margin-bottom: 8px; }
        .mb-3 { margin-bottom: 12px; }
        .mb-4 { margin-bottom: 16px; }
        .px-2 { padding-left: 8px; padding-right: 8px; }

        table {
            border-collapse: collapse;
            width: 100%;
        }
        th, td {
            border: 1px solid #d1d5db;
            padding: 4px 6px;
        }
        th {
            background: #f3f4f6;
            font-weight: 600;
        }
        .table-clean td {
            border: none;
        }
        .header-table {
            border: none;
        }
        .header-table td {
            border: none;
            vertical-align: top;
        }
        .header-left {
            padding-right: 8px;
        }
        .logo {
            max-height: 38px;
        }
        .pill-status {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 9px;
            font-weight: 600;
            border: 1px solid #d1fae5;
            background: #ecfdf5;
            color: #15803d;
        }

        .section-title {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #6b7280;
            margin-bottom: 4px;
        }

        .item-img {
            max-width: 40px;
            max-height: 40px;
        }

        .qr-box {
            border-radius: 8px;
            border: 1px dashed #cbd5f5;
            padding: 6px;
            text-align: center;
            font-size: 9px;
        }
        .qr-svg-wrapper {
            width: 80px;
            height: 80px;
            margin: 0 auto 4px auto;
        }
        .qr-svg-wrapper svg {
            width: 100%;
            height: 100%;
        }

        .signature-block {
            border-top: 1px solid #d1d5db;
            margin-top: 18px;
            padding-top: 8px;
            font-size: 10px;
        }
        .signature-img {
            max-height: 40px;
        }

        .links-row a {
            color: #2563eb;
            text-decoration: none;
            font-size: 10px;
            margin-right: 12px;
        }
        .links-row a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<!-- ENCABEZADO -->
<table class="header-table">
    <tr>
        <td class="header-left" width="65%">
            <h2>Presupuesto #<?php echo htmlspecialchars((string)$pres['id']); ?></h2>
            <div class="mb-2 text-muted">
                Fecha: <?php echo htmlspecialchars((string)$pres['fecha']); ?>
                <?php if (!empty($pres['fecha_caducidad'])): ?>
                    · Válido hasta: <?php echo htmlspecialchars((string)$pres['fecha_caducidad']); ?>
                <?php endif; ?>
            </div>
            <div class="mb-1">
                <span class="badge">Moneda: <?php echo htmlspecialchars((string)$pres['moneda']); ?></span>
                &nbsp;
                <span class="badge">País: <?php echo htmlspecialchars((string)$pres['pais']); ?></span>
            </div>
            <div class="mt-1 text-muted">
                Emitido por: BandS · Negocios y soluciones inteligentes
            </div>
        </td>
        <td width="35%" class="text-right">
            <?php if ($logoData): ?>
                <img src="<?php echo $logoData; ?>" alt="Logo" class="logo"><br>
            <?php else: ?>
                <strong>BandS</strong><br>
            <?php endif; ?>
            <span class="pill-status mt-2">Documento generado digitalmente</span>
        </td>
    </tr>
</table>

<!-- CLIENTE + QR -->
<table class="table-clean mt-3">
    <tr>
        <td width="60%">
            <div class="section-title">Datos del cliente</div>
            <table class="table-clean">
                <tr>
                    <td><strong>Nombre / Razón social:</strong></td>
                    <td><?php echo htmlspecialchars((string)$pres['cliente']); ?></td>
                </tr>
                <!-- Aquí, cuando sumes más datos del cliente en la tabla clientes, los agregamos -->
            </table>
        </td>
        <td width="40%">
            <div class="section-title">Validación / acceso rápido</div>
            <div class="qr-box">
                <div class="qr-svg-wrapper">
                    <?php echo $qrSvg; ?>
                </div>
                Escaneá para ver este presupuesto online.<br>
                <span class="text-muted"><?php echo htmlspecialchars($presupuestoUrl); ?></span>
            </div>
        </td>
    </tr>
</table>

<!-- DETALLE DE ÍTEMS -->
<div class="section-title mt-3">Detalle del presupuesto</div>
<table>
    <thead>
    <tr>
        <th style="width: 5%;">#</th>
        <th style="width: 35%;">Detalle</th>
        <th style="width: 10%; text-align: right;">Cant.</th>
        <th style="width: 15%; text-align: right;">P. unitario</th>
        <th style="width: 15%; text-align: right;">Subtotal</th>
        <th style="width: 20%;">Imagen</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($items as $idx => $item): ?>
        <tr>
            <td class="text-center"><?php echo (int)$item['orden']; ?></td>
            <td><?php echo htmlspecialchars((string)$item['detalle']); ?></td>
            <td class="text-right"><?php echo (int)$item['cantidad']; ?></td>
            <td class="text-right"><?php echo number_format((float)$item['precio_unitario'], 2, ',', '.'); ?></td>
            <td class="text-right"><?php echo number_format((float)$item['subtotal'], 2, ',', '.'); ?></td>
            <td class="text-center">
                <?php if (!empty($itemImages[$idx])): ?>
                    <img src="<?php echo $itemImages[$idx]; ?>" class="item-img" alt="">
                <?php else: ?>
                    <span class="text-muted">Sin imagen</span>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<!-- IMPUESTOS (si hay) -->
<?php if (!empty($impuestos)): ?>
    <div class="section-title mt-3">Impuestos</div>
    <table>
        <thead>
        <tr>
            <th>Nombre</th>
            <th style="width: 15%; text-align: right;">%</th>
            <th style="width: 20%; text-align: right;">Monto</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($impuestos as $imp): ?>
            <tr>
                <td><?php echo htmlspecialchars((string)$imp['nombre']); ?></td>
                <td class="text-right"><?php echo number_format((float)$imp['porcentaje'], 2, ',', '.'); ?></td>
                <td class="text-right"><?php echo number_format((float)$imp['monto'], 2, ',', '.'); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<!-- TOTALES -->
<div class="section-title mt-3">Totales</div>
<table>
    <tr>
        <td class="text-right"><strong>Total ítems:</strong></td>
        <td style="width: 30%;" class="text-right"><?php echo number_format($totalItems, 2, ',', '.'); ?></td>
    </tr>
    <tr>
        <td class="text-right"><strong>Total impuestos:</strong></td>
        <td class="text-right"><?php echo number_format($totalImpuestos, 2, ',', '.'); ?></td>
    </tr>
    <tr>
        <td class="text-right"><strong>Total general:</strong></td>
        <td class="text-right"><strong><?php echo number_format($totalGeneral, 2, ',', '.'); ?></strong></td>
    </tr>
</table>

<!-- NOTAS Y TÉRMINOS -->
<?php if (!empty($pres['nota']) || !empty($pres['terminos'])): ?>
    <div class="section-title mt-3">Notas y condiciones</div>
    <table>
        <tbody>
        <?php if (!empty($pres['nota'])): ?>
            <tr>
                <td style="width: 20%;"><strong>Notas internas / aclaraciones:</strong></td>
                <td><?php echo nl2br(htmlspecialchars((string)$pres['nota'])); ?></td>
            </tr>
        <?php endif; ?>
        <?php if (!empty($pres['terminos'])): ?>
            <tr>
                <td><strong>Términos y condiciones comerciales:</strong></td>
                <td><?php echo nl2br(htmlspecialchars((string)$pres['terminos'])); ?></td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
<?php endif; ?>

<!-- BLOQUE DE VENCIMIENTO + FIRMA + ENLACES -->
<div class="signature-block">
    <table class="table-clean" style="width: 100%;">
        <tr>
            <td style="width: 55%; vertical-align: top;">
                <div class="mb-1">
                    <strong>Vencimiento del presupuesto:</strong>
                    <?php
                    if (!empty($pres['fecha_caducidad'])) {
                        echo htmlspecialchars((string)$pres['fecha_caducidad']);
                    } else {
                        echo 'Vigencia estándar: 15 días corridos desde la fecha de emisión.';
                    }
                    ?>
                </div>
                <div class="text-muted mb-2">
                    Los valores y condiciones pueden variar pasado el plazo de vigencia indicado.
                </div>
                <div class="links-row">
                    <a href="<?php echo $waLink; ?>">Enviar por WhatsApp</a>
                    <a href="<?php echo $mailLink; ?>">Enviar por correo</a>
                </div>
            </td>
            <td style="width: 45%; text-right; vertical-align: top;">
                <?php if ($firmaData): ?>
                    <div class="text-right mb-1">
                        <img src="<?php echo $firmaData; ?>" alt="Firma digital" class="signature-img"><br>
                    </div>
                <?php endif; ?>
                <div class="text-right">
                    <strong>BandS · Dirección</strong><br>
                    Representante legal<br>
                    <span class="text-muted">
                        Documento firmado digitalmente el <?php echo date('d/m/Y H:i'); ?>.
                    </span>
                </div>
            </td>
        </tr>
    </table>
</div>

</body>
</html>
<?php
$html = ob_get_clean();

// ---------------------------------------------------------------------
// 8. Configuración y render Dompdf
// ---------------------------------------------------------------------
$options = new Options();
$options->set('isRemoteEnabled', true);
$options->set('chroot', realpath(__DIR__ . '/..'));

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$filename = 'presupuesto_' . $id . '.pdf';
$dompdf->stream($filename, ['Attachment' => true]);
