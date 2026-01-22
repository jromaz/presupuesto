<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Config\Database;
use App\Repository\PresupuestoRepository;

$pdo = Database::getConnection();
$repo = new PresupuestoRepository($pdo);

$busqueda = isset($_GET['q']) ? trim($_GET['q']) : '';
$presupuestos = $repo->listar($busqueda);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Listado de Presupuestos - BandS</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px 0;
        }
        .main-container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .header-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .table-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .btn-action {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }
        .badge-moneda {
            font-size: 0.75rem;
        }
        .logo-header {
            max-height: 50px;
        }
    </style>
</head>
<body>
<div class="main-container">
    <div class="header-card">
        <div class="d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <img src="img/bands.png" alt="BandS Logo" class="logo-header">
                <div>
                    <h3 class="mb-0">Gestión de Presupuestos</h3>
                    <p class="text-muted mb-0">Sistema integral BandS</p>
                </div>
            </div>
            <a href="index.php" class="btn btn-primary">
                <i class="bi bi-plus-circle me-1"></i> Nuevo Presupuesto
            </a>
        </div>
    </div>

    <div class="table-card">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4>Listado de Presupuestos</h4>
            <form method="get" class="d-flex gap-2" style="width: 300px;">
                <input type="text" name="q" class="form-control" placeholder="Buscar por cliente..." 
                       value="<?php echo htmlspecialchars($busqueda); ?>">
                <button type="submit" class="btn btn-secondary">
                    <i class="bi bi-search"></i>
                </button>
                <?php if ($busqueda): ?>
                    <a href="listar_presupuestos.php" class="btn btn-outline-secondary">
                        <i class="bi bi-x-lg"></i>
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <?php if (empty($presupuestos)): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle me-2"></i>
                <?php if ($busqueda): ?>
                    No se encontraron presupuestos que coincidan con "<?php echo htmlspecialchars($busqueda); ?>"
                <?php else: ?>
                    Aún no hay presupuestos registrados. ¡Crea el primero!
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 80px;">ID</th>
                            <th>Cliente</th>
                            <th style="width: 120px;">Fecha</th>
                            <th style="width: 150px;" class="text-end">Total</th>
                            <th style="width: 280px;" class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($presupuestos as $p): ?>
                            <tr>
                                <td>
                                    <span class="badge bg-secondary">#<?php echo (int)$p['id']; ?></span>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($p['cliente']); ?></strong>
                                </td>
                                <td>
                                    <small class="text-muted"><?php echo htmlspecialchars($p['fecha']); ?></small>
                                </td>
                                <td class="text-end">
                                    <strong><?php echo number_format((float)$p['total'], 2, ',', '.'); ?></strong>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a href="ver_presupuesto.php?id=<?php echo (int)$p['id']; ?>" 
                                           class="btn btn-outline-info btn-action" 
                                           title="Ver detalle">
                                            <i class="bi bi-eye"></i> Ver
                                        </a>
                                        <a href="index.php?editar=<?php echo (int)$p['id']; ?>" 
                                           class="btn btn-outline-warning btn-action"
                                           title="Editar">
                                            <i class="bi bi-pencil-square"></i> Editar
                                        </a>
                                        <a href="exportar_pdf.php?id=<?php echo (int)$p['id']; ?>" 
                                           class="btn btn-outline-primary btn-action" 
                                           target="_blank"
                                           title="Descargar PDF">
                                            <i class="bi bi-file-earmark-pdf"></i> PDF
                                        </a>
                                        <button type="button" 
                                                class="btn btn-outline-success btn-action btn-duplicar"
                                                data-id="<?php echo (int)$p['id']; ?>"
                                                title="Duplicar como plantilla">
                                            <i class="bi bi-files"></i> Duplicar
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="mt-3 text-muted">
                <small>Mostrando <?php echo count($presupuestos); ?> presupuesto(s)</small>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Toast para notificaciones -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 11">
    <div id="liveToast" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="toast-header">
            <strong class="me-auto">Notificación</strong>
            <button type="button" class="btn-close" data-bs-dismiss="toast"></button>
        </div>
        <div class="toast-body" id="toastMessage">
            Mensaje
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Detectar automáticamente la ruta base del proyecto
    const currentPath = window.location.pathname;
    const baseDir = currentPath.substring(0, currentPath.lastIndexOf('/') + 1);
    const API_BASE = baseDir;
    
    console.log('🔧 API_BASE configurado:', API_BASE); // Para debug

    // Función para duplicar presupuesto
    document.querySelectorAll('.btn-duplicar').forEach(btn => {
        btn.addEventListener('click', async function() {
            const id = this.dataset.id;
            
            if (!confirm('¿Deseas duplicar este presupuesto como plantilla?')) {
                return;
            }

            this.disabled = true;
            this.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Duplicando...';

            try {
                const response = await fetch('duplicar_presupuesto.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ id_base: parseInt(id) })
                });

                const data = await response.json();

                if (data.success) {
                    showToast('¡Presupuesto duplicado exitosamente!', 'success');
                    setTimeout(() => {
                        window.location.href = 'index.php?editar=' + data.presupuestoId;
                    }, 1000);
                } else {
                    showToast('Error: ' + (data.error || 'No se pudo duplicar'), 'danger');
                    this.disabled = false;
                    this.innerHTML = '<i class="bi bi-files"></i> Duplicar';
                }
            } catch (error) {
                showToast('Error de conexión: ' + error.message, 'danger');
                this.disabled = false;
                this.innerHTML = '<i class="bi bi-files"></i> Duplicar';
            }
        });
    });

    function showToast(message, type = 'info') {
        const toastEl = document.getElementById('liveToast');
        const toastBody = document.getElementById('toastMessage');
        
        toastBody.textContent = message;
        toastEl.classList.remove('bg-success', 'bg-danger', 'bg-info');
        toastEl.classList.add('bg-' + type, 'text-white');
        
        const toast = new bootstrap.Toast(toastEl);
        toast.show();
    }
</script>
</body>
</html>