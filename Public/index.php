<?php
declare(strict_types=1);

// Modo edición si viene ?editar=ID
$modoEdicion = isset($_GET['editar']) && ctype_digit($_GET['editar']);
$idEditar    = $modoEdicion ? (int)$_GET['editar'] : null;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Bands · Sistema integral de generación de presupuestos</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap 5 (CDN) -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
        crossorigin="anonymous"
    >

    <!-- Bootstrap Icons -->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    <!-- Estilos propios (desde Public/index.php la ruta es css/app.css) -->
    <link rel="stylesheet" href="css/app.css?v=1">

    <!-- Fallback mínimo inline por si el CSS externo no carga -->
    <style>
        body {
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "SF Pro Text",
                         "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background:
                radial-gradient(circle at top left, #eef2ff 0, #f4f4ff 30%, #f9fafb 70%, #ffffff 100%);
            color: #111827;
        }

        .app-shell {
            max-width: 1200px;
            margin: 24px auto 32px auto;
            padding: 0 16px 32px;
        }

        .app-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #ffffff;
            border-radius: 22px;
            padding: 16px 20px;
            margin-bottom: 18px;
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.12);
            border: 1px solid rgba(148, 163, 184, 0.2);
        }

        .app-header-left {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .app-logo img {
            display: block;
            height: 40px;
            width: auto;
            border-radius: 999px;
        }

        .app-title-group h1 {
            margin: 0;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.12em;
            color: #64748b;
        }

        .app-title-group h2 {
            margin: 2px 0 0;
            font-size: 1.15rem;
            font-weight: 600;
            color: #111827;
        }

        .app-header-meta {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 4px;
            font-size: 0.75rem;
            color: #64748b;
        }

        .app-header-meta .badge {
            font-weight: 500;
            letter-spacing: 0.04em;
        }

        .panel {
            background: #ffffff;
            border-radius: 18px;
            padding: 16px 18px;
            margin-bottom: 16px;
            border: 1px solid rgba(148, 163, 184, 0.18);
            box-shadow: 0 14px 30px rgba(15, 23, 42, 0.10);
        }

        .panel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 12px;
        }

        .panel-header-title {
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.11em;
            color: #64748b;
        }

        .panel-subtitle {
            font-size: 0.8rem;
            color: #94a3b8;
        }

        .table-items th,
        .table-items td {
            vertical-align: middle;
            font-size: 0.82rem;
        }

        .table-items textarea.form-control {
            resize: vertical;
        }

        .historial-container {
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            background: #f9fafb;
            max-height: 260px;
            overflow: auto;
        }

        .historial-table thead th {
            position: sticky;
            top: 0;
            z-index: 1;
            background: #f8fafc;
            border-bottom: 1px solid #e5e7eb;
            font-size: 0.75rem;
        }

        .historial-table td {
            font-size: 0.8rem;
        }

        .historial-actions {
            display: inline-flex;
            flex-wrap: wrap;
            gap: 0.25rem;
        }

        .historial-actions .btn {
            padding-inline: 0.5rem;
            font-size: 0.75rem;
        }

        .toast-band {
            position: fixed;
            right: 16px;
            bottom: 16px;
            min-width: 260px;
            max-width: 340px;
            z-index: 9999;
        }

        @media (max-width: 992px) {
            .app-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }

            .app-header-meta {
                align-items: flex-start;
            }

            .historial-container {
                max-height: 200px;
            }
        }

        .item-extra {
            transition: all 0.15s ease;
        }

        .item-extra.collapsed {
            opacity: 0;
            max-height: 0;
            padding-top: 0 !important;
            padding-bottom: 0 !important;
            margin-top: 0 !important;
        }

        .badge-mono {
            font-family: "SF Mono", ui-monospace, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
        }

        /* Estilos para carga de imágenes */
        .item-imagen-preview img {
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            object-fit: cover;
        }

        .item-imagen-loading {
            padding: 10px;
            text-align: center;
            background: #f8f9fa;
            border-radius: 6px;
        }

        .item-remove-image {
            min-width: 40px;
        }
    </style>
</head>
<body>
<div class="app-shell">
    <!-- Header -->
    <header class="app-header mb-3">
        <div class="app-header-left">
            <div class="app-logo">
                <img src="img/bands.png" alt="Bands">
            </div>
            <div class="app-title-group">
                <h1>BANDS</h1>
                <h2>Sistema integral de generación de presupuestos</h2>
            </div>
        </div>
        <div class="app-header-meta">
            <span class="badge text-bg-light border border-secondary-subtle badge-mono">
                v1.1.0 · Presupuestos OF
            </span>
            <?php if ($modoEdicion && $idEditar): ?>
                <span class="badge text-bg-warning-subtle text-warning-emphasis">
                    Modo edición · ID #<?php echo htmlspecialchars((string)$idEditar, ENT_QUOTES, 'UTF-8'); ?>
                </span>
            <?php else: ?>
                <span class="badge text-bg-success-subtle text-success-emphasis">
                    Nuevo presupuesto
                </span>
            <?php endif; ?>
        </div>
    </header>

    <div class="row g-3">
        <div class="col-12 col-lg-8">
            <section class="panel panel-visible" id="panel-form">
                <div class="panel-header mb-2">
                    <div>
                        <div class="panel-header-title">Editor de presupuesto</div>
                        <div class="panel-subtitle">
                            Carga rápida de cliente e ítems. Luego podrás reutilizarlo, editarlo o exportar a PDF.
                        </div>
                    </div>
                </div>

                <form id="formPresupuesto" autocomplete="off">
                    <input type="hidden" id="presupuestoId" value="<?php echo $modoEdicion && $idEditar ? (int)$idEditar : ''; ?>">

                    <div class="row mb-3">
                        <div class="col-12 col-md-6 mb-2">
                            <label for="cliente" class="form-label">Cliente</label>
                            <input type="text" class="form-control" id="cliente" required placeholder="Nombre del cliente o empresa">
                        </div>
                        <div class="col-6 col-md-3 mb-2">
                            <label for="fecha" class="form-label">Fecha</label>
                            <input type="date" class="form-control" id="fecha" required>
                        </div>
                        <div class="col-6 col-md-3 mb-2">
                            <label for="moneda" class="form-label">Moneda</label>
                            <select id="moneda" class="form-select">
                                <option value="ARS">ARS · Peso Argentino</option>
                                <option value="USD">USD · Dólar</option>
                            </select>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="mb-0" style="font-size:0.95rem;">Ítems del presupuesto</h5>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="btnAgregarItem">
                            <i class="bi bi-plus-circle me-1"></i> Agregar ítem
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm table-bordered table-items" id="tablaItems">
                            <thead>
                            <tr>
                                <th style="width:40px;">#</th>
                                <th>Detalle</th>
                                <th style="width:80px;" class="text-end">Cant.</th>
                                <th style="width:120px;" class="text-end">P. unitario</th>
                                <th style="width:120px;" class="text-end">Subtotal</th>
                                <th style="width:40px;"></th>
                            </tr>
                            </thead>
                            <tbody>
                            <!-- Filas dinámicas -->
                            </tbody>
                            <tfoot>
                            <tr>
                                <td colspan="4" class="text-end">
                                    <span class="text-muted">Total</span>
                                </td>
                                <td class="text-end">
                                    <span id="totalSpan">0,00</span>
                                </td>
                                <td></td>
                            </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="mt-3">
                        <div class="row g-2">
                            <div class="col-12 col-lg-6">
                                <label for="nota" class="form-label" style="font-size:0.8rem;">Notas internas / aclaraciones</label>
                                <textarea id="nota" class="form-control" rows="2" placeholder="Información opcional para uso interno o aclaraciones breves."></textarea>
                            </div>
                            <div class="col-12 col-lg-6">
                                <label for="terminos" class="form-label" style="font-size:0.8rem;">Términos y condiciones</label>
                                <textarea id="terminos" class="form-control" rows="2" placeholder="Validez del presupuesto, forma de pago, tiempos de entrega, etc."></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <div class="text-muted" style="font-size:0.8rem;">
                            Los ítems pueden representar impresiones, ploteos, diseños u otros servicios.
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save me-1"></i> Guardar presupuesto
                            </button>
                            <a href="index.php" class="btn btn-outline-secondary">
                                <i class="bi bi-plus-circle-dotted me-1"></i> Nuevo
                            </a>
                            <a href="listar_presupuestos.php" class="btn btn-outline-info">
                                <i class="bi bi-list-ul me-1"></i> Ver todos
                            </a>
                        </div>
                    </div>
                </form>
            </section>
        </div>

        <div class="col-12 col-lg-4">
            <section class="panel">
                <div class="panel-header mb-2">
                    <div>
                        <div class="panel-header-title">Historial</div>
                        <div class="panel-subtitle">Presupuestos recientes, reutilizables y editables.</div>
                    </div>
                </div>

                <div class="mb-2">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text" class="form-control border-start-0" id="busquedaHistorial"
                               placeholder="Buscar por cliente o ID">
                    </div>
                </div>

                <div class="historial-container">
                    <table class="table table-sm mb-0 historial-table" id="tablaHistorial">
                        <thead>
                        <tr>
                            <th style="width:60px;">ID</th>
                            <th>Cliente</th>
                            <th style="width:90px;">Fecha</th>
                            <th style="width:90px;" class="text-end">Total</th>
                            <th style="width:110px;">Acciones</th>
                        </tr>
                        </thead>
                        <tbody>
                        <!-- Filas dinámicas -->
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</div>

<div class="toast-band" id="toastBand" style="display:none;">
    <div class="alert alert-info d-flex align-items-center mb-0" role="alert">
        <span class="me-2" id="toastIcon">ℹ️</span>
        <div id="toastMessage">Mensaje</div>
    </div>
</div>

<script>
    // Detectar automáticamente la ruta base del proyecto
    const currentPath = window.location.pathname;
    const baseDir = currentPath.substring(0, currentPath.lastIndexOf('/') + 1);
    const API_BASE = baseDir;
    
    // Para debug (puedes comentar después)
    console.log('🔧 API_BASE configurado:', API_BASE);

    const tablaItemsBody      = document.querySelector('#tablaItems tbody');
    const totalSpan           = document.getElementById('totalSpan');
    const btnAgregarItem      = document.getElementById('btnAgregarItem');
    const formPresupuesto     = document.getElementById('formPresupuesto');
    const tablaHistorial      = document.getElementById('tablaHistorial');
    const busquedaHistorial   = document.getElementById('busquedaHistorial');
    const presupuestoIdInput  = document.getElementById('presupuestoId');

    // ---------- Toast ----------
    let toastTimeout = null;
    function showToast(message, type = 'info') {
        const toast = document.getElementById('toastBand');
        const msgEl = document.getElementById('toastMessage');
        const iconEl = document.getElementById('toastIcon');

        msgEl.textContent = message;

        let icon = 'ℹ️';
        let alertClass = 'alert-info';
        if (type === 'success') {
            icon = '✅';
            alertClass = 'alert-success';
        } else if (type === 'error') {
            icon = '⚠️';
            alertClass = 'alert-danger';
        } else if (type === 'warning') {
            icon = '⚠️';
            alertClass = 'alert-warning';
        }
        iconEl.textContent = icon;

        const alertDiv = toast.querySelector('.alert');
        alertDiv.className = 'alert d-flex align-items-center mb-0 ' + alertClass;

        toast.style.display = 'block';

        if (toastTimeout) {
            clearTimeout(toastTimeout);
        }
        toastTimeout = setTimeout(() => {
            toast.style.display = 'none';
        }, 3500);
    }

    // ---------- Helpers de filas ----------
    function recalcularTotal() {
        let total = 0;
        tablaItemsBody.querySelectorAll('tr').forEach(row => {
            const subtotalCell = row.querySelector('.item-subtotal');
            const val = subtotalCell ? parseFloat(subtotalCell.dataset.raw || '0') : 0;
            total += isNaN(val) ? 0 : val;
        });

        totalSpan.textContent = total.toLocaleString('es-AR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        return total;
    }

    function crearFilaItem(data = {}) {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td class="text-center align-middle item-orden" data-label="#">#</td>
            <td class="cell-detalle" data-label="Detalle">
                <div class="d-flex flex-column gap-1">
                    <textarea
                        class="form-control form-control-sm item-detalle"
                        rows="2"
                        placeholder="Descripción del ítem"
                    >${(data.detalle || '')}</textarea>

                    <button type="button" class="btn btn-link btn-sm px-0 item-toggle-extra">
                        <span class="me-1">▾</span> Más detalles
                    </button>

                    <div class="item-extra border rounded-3 p-2 bg-light-subtle"
                         style="display:${(data.descripcion || data.imagen_url) ? 'block' : 'none'}; font-size:0.8rem;">
                        
                        <!-- Descripción adicional -->
                        <label class="form-label mb-1" style="font-size:0.75rem;">Descripción adicional</label>
                        <textarea
                            class="form-control form-control-sm mb-2 item-descripcion"
                            rows="2"
                            placeholder="Notas complementarias, especificaciones técnicas, etc."
                        >${(data.descripcion || '')}</textarea>

                        <!-- Subir imagen -->
                        <label class="form-label mb-1" style="font-size:0.75rem;">Imagen del item</label>
                        
                        <div class="d-flex gap-2 mb-2 align-items-start">
                            <input type="file" 
                                   class="form-control form-control-sm item-imagen-file" 
                                   accept="image/*"
                                   style="flex: 1;">
                            <button type="button" class="btn btn-sm btn-outline-danger item-remove-image" 
                                    style="display: ${(data.imagen_url ? 'block' : 'none')};">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                        
                        <!-- Input oculto para guardar la ruta -->
                        <input type="hidden" class="item-imagen-url" value="${(data.imagen_url || '')}">
                        
                        <!-- Preview de imagen -->
                        <div class="item-imagen-preview" style="display: ${(data.imagen_url ? 'block' : 'none')};">
                            <img src="${(data.imagen_url || '')}" 
                                 class="img-thumbnail" 
                                 style="max-width: 150px; max-height: 150px;">
                            <div class="text-muted small mt-1">
                                <i class="bi bi-check-circle text-success"></i> Imagen cargada
                            </div>
                        </div>
                        
                        <!-- Indicador de carga -->
                        <div class="item-imagen-loading" style="display: none;">
                            <div class="spinner-border spinner-border-sm text-primary me-2"></div>
                            <span class="small text-muted">Subiendo imagen...</span>
                        </div>
                    </div>
                </div>
            </td>
            <td data-label="Cant.">
                <input type="number" min="1" step="1"
                       class="form-control form-control-sm text-end item-cantidad"
                       value="${(data.cantidad || 1)}">
            </td>
            <td data-label="P. unitario">
                <input type="number" min="0" step="0.01"
                       class="form-control form-control-sm text-end item-precio"
                       value="${(data.precio_unitario || 0)}">
            </td>
            <td class="text-end item-subtotal" data-label="Subtotal" data-raw="0">0,00</td>
            <td class="text-center" data-label="Acciones">
                <button type="button" class="btn btn-outline-danger btn-sm btnEliminarItem">
                    <i class="bi bi-x-lg"></i>
                </button>
            </td>
        `;

        const btnToggleExtra = row.querySelector('.item-toggle-extra');
        const extraDiv = row.querySelector('.item-extra');
        btnToggleExtra.addEventListener('click', () => {
            if (extraDiv.style.display === 'none' || extraDiv.style.display === '') {
                extraDiv.style.display = 'block';
            } else {
                extraDiv.style.display = 'none';
            }
        });

        const cantidadInput = row.querySelector('.item-cantidad');
        const precioInput   = row.querySelector('.item-precio');
        const subtotalCell  = row.querySelector('.item-subtotal');

        function actualizarSubtotal() {
            const cantidad = parseInt(cantidadInput.value || '0', 10);
            const precio   = parseFloat(precioInput.value || '0');
            const subtotal = (isNaN(cantidad) ? 0 : cantidad) * (isNaN(precio) ? 0 : precio);
            subtotalCell.dataset.raw = String(subtotal);
            subtotalCell.textContent = subtotal.toLocaleString('es-AR', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
            recalcularTotal();
        }

        cantidadInput.addEventListener('input', actualizarSubtotal);
        precioInput.addEventListener('input', actualizarSubtotal);

        const btnEliminar = row.querySelector('.btnEliminarItem');
        btnEliminar.addEventListener('click', () => {
            row.remove();
            renumerarFilas();
            recalcularTotal();
        });

        // ---------- MANEJO DE SUBIDA DE IMAGEN ----------
        const fileInput = row.querySelector('.item-imagen-file');
        const imagenUrlInput = row.querySelector('.item-imagen-url');
        const previewDiv = row.querySelector('.item-imagen-preview');
        const loadingDiv = row.querySelector('.item-imagen-loading');
        const removeBtn = row.querySelector('.item-remove-image');

        fileInput.addEventListener('change', async function() {
            const file = this.files[0];
            if (!file) return;

            // Validar tipo
            if (!file.type.startsWith('image/')) {
                alert('Por favor selecciona una imagen válida');
                this.value = '';
                return;
            }

            // Validar tamaño (5MB)
            if (file.size > 5 * 1024 * 1024) {
                alert('La imagen no debe superar 5MB');
                this.value = '';
                return;
            }

            // Mostrar loading
            previewDiv.style.display = 'none';
            loadingDiv.style.display = 'block';
            removeBtn.style.display = 'none';

            try {
                const formData = new FormData();
                formData.append('imagen', file);

                const response = await fetch(API_BASE + 'upload_item_image.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (!result.success) {
                    throw new Error(result.error || 'Error al subir imagen');
                }

                // Actualizar URL en input oculto
                imagenUrlInput.value = result.url;

                // Mostrar preview
                const img = previewDiv.querySelector('img');
                img.src = result.url;
                previewDiv.style.display = 'block';
                removeBtn.style.display = 'block';
                loadingDiv.style.display = 'none';

                showToast('Imagen subida correctamente', 'success');
            } catch (error) {
                console.error('Error:', error);
                showToast('Error al subir imagen: ' + error.message, 'error');
                loadingDiv.style.display = 'none';
                this.value = '';
            }
        });

        // Eliminar imagen
        removeBtn.addEventListener('click', function() {
            if (confirm('¿Eliminar la imagen de este item?')) {
                imagenUrlInput.value = '';
                fileInput.value = '';
                previewDiv.style.display = 'none';
                this.style.display = 'none';
                showToast('Imagen eliminada', 'info');
            }
        });

        actualizarSubtotal();

        return row;
    }

    function renumerarFilas() {
        tablaItemsBody.querySelectorAll('tr').forEach((row, idx) => {
            const cellOrden = row.querySelector('.item-orden');
            if (cellOrden) {
                cellOrden.textContent = (idx + 1).toString();
            }
        });
    }

    function agregarFilaItem(data = {}) {
        const row = crearFilaItem(data);
        tablaItemsBody.appendChild(row);
        renumerarFilas();
        recalcularTotal();
    }

    // ---------- Historial ----------
    async function cargarHistorial(filtro = '') {
        try {
            const url = new URL(API_BASE + 'obtener_historial.php', window.location.origin);
            if (filtro) {
                url.searchParams.set('q', filtro);
            }

            const resp = await fetch(url.toString(), {
                method: 'GET',
                headers: { 'Accept': 'application/json' }
            });

            const raw = await resp.text();
            let json;
            try {
                json = JSON.parse(raw);
            } catch (e) {
                console.error('Historial JSON inválido:', raw);
                return;
            }

            const tbody = tablaHistorial.querySelector('tbody');
            tbody.innerHTML = '';

            if (!Array.isArray(json) || json.length === 0) {
                const tr = document.createElement('tr');
                const td = document.createElement('td');
                td.colSpan = 5;
                td.className = 'text-center text-muted';
                td.textContent = 'No hay presupuestos registrados aún.';
                tr.appendChild(td);
                tbody.appendChild(tr);
                return;
            }

            json.forEach(row => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${row.id}</td>
                    <td>${row.cliente}</td>
                    <td>${row.fecha}</td>
                    <td class="text-end">${row.total}</td>
                    <td>
                        <div class="historial-actions">
                            <a href="index.php?editar=${row.id}" class="btn btn-outline-secondary btn-sm">
                                <i class="bi bi-pencil-square"></i>
                            </a>
                            <a href="exportar_pdf.php?id=${row.id}" target="_blank" class="btn btn-outline-primary btn-sm">
                                <i class="bi bi-file-earmark-pdf"></i>
                            </a>
                        </div>
                    </td>
                `;
                tbody.appendChild(tr);
            });
        } catch (e) {
            console.error('Error al cargar historial:', e);
        }
    }

    // ---------- Envío del formulario ----------
    formPresupuesto.addEventListener('submit', async (e) => {
        e.preventDefault();

        const cliente = document.getElementById('cliente').value.trim();
        const fecha   = document.getElementById('fecha').value;
        const moneda  = document.getElementById('moneda').value || 'ARS';
        const nota    = (document.getElementById('nota')?.value || '').trim();
        const terminos= (document.getElementById('terminos')?.value || '').trim();

        const items = [];
        tablaItemsBody.querySelectorAll('tr').forEach((row, idx) => {
            const detalleEl   = row.querySelector('.item-detalle');
            const cantidadEl  = row.querySelector('.item-cantidad');
            const precioEl    = row.querySelector('.item-precio');
            const descExtraEl = row.querySelector('.item-descripcion');
            const imagenUrlEl = row.querySelector('.item-imagen-url');

            const detalle   = detalleEl ? detalleEl.value.trim() : '';
            const cantidad  = parseInt((cantidadEl ? cantidadEl.value : '0') || '0', 10);
            const precio    = parseFloat((precioEl ? precioEl.value : '0') || '0');
            const descExtra = descExtraEl ? descExtraEl.value.trim() : '';
            const imagenUrl = imagenUrlEl ? imagenUrlEl.value.trim() : '';

            if (detalle !== '' && cantidad > 0) {
                items.push({
                    orden: idx + 1,
                    cantidad,
                    detalle,
                    descripcion: descExtra,
                    precio_unitario: precio,
                    subtotal: cantidad * precio,
                    imagen_url: imagenUrl
                });
            }
        });

        if (!cliente || !fecha || items.length === 0) {
            showToast('Cliente, fecha e ítems son obligatorios', 'error');
            return;
        }

        const total = items.reduce((acc, it) => acc + (it.subtotal || 0), 0);

        const payload = {
            id: presupuestoIdInput.value ? parseInt(presupuestoIdInput.value, 10) : null,
            cliente,
            fecha,
            moneda,
            nota,
            terminos,
            items,
            total
        };

        const esEdicion = !!payload.id;
        const endpoint  = esEdicion
            ? API_BASE + 'actualizar_presupuesto.php'
            : API_BASE + 'guardar_presupuesto.php';

        try {
            const resp = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json;charset=utf-8',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            });

            const raw = await resp.text();
            let json;
            try {
                json = JSON.parse(raw);
            } catch (e) {
                console.error('Respuesta no JSON del backend:', raw);
                showToast('Respuesta inesperada del servidor', 'error');
                return;
            }

            if (!resp.ok || !json.success) {
                console.error('Error backend:', json);
                showToast(json.error || 'No se pudo guardar el presupuesto', 'error');
                return;
            }

            const nuevoId = json.id || payload.id;
            showToast(esEdicion ? 'Presupuesto actualizado correctamente' : 'Presupuesto generado correctamente', 'success');

            presupuestoIdInput.value = nuevoId;

            // Recargar historial
            cargarHistorial();

            // Si es alta nueva, redirigimos al modo edición del recién creado (para reutilizar / PDF)
            if (!esEdicion && nuevoId) {
                setTimeout(() => {
                    window.location.href = 'index.php?editar=' + nuevoId;
                }, 800);
            }
        } catch (e) {
            console.error('Error en fetch:', e);
            showToast('Error de conexión con el servidor', 'error');
        }
    });

    // ---------- Inicialización ----------
    btnAgregarItem.addEventListener('click', () => agregarFilaItem());
    busquedaHistorial.addEventListener('input', (e) => {
        const q = e.target.value.trim();
        cargarHistorial(q);
    });

    agregarFilaItem();
    cargarHistorial();

    <?php if ($modoEdicion && $idEditar): ?>
    (async function cargarParaEdicion() {
        try {
            const url = new URL(API_BASE + 'cargar_presupuesto.php', window.location.origin);
            url.searchParams.set('id', '<?php echo (int)$idEditar; ?>');

            const resp = await fetch(url.toString(), {
                method: 'GET',
                headers: { 'Accept': 'application/json' }
            });

            const raw = await resp.text();
            let json;
            try {
                json = JSON.parse(raw);
            } catch (e) {
                console.error('JSON inválido al cargar presupuesto:', raw);
                return;
            }

            if (!json.success) {
                showToast(json.error || 'No se pudo cargar el presupuesto', 'error');
                return;
            }

            const p = json.presupuesto;
            const items = json.items || [];

            document.getElementById('cliente').value = p.cliente || '';
            document.getElementById('fecha').value   = p.fecha || '';
            document.getElementById('moneda').value  = p.moneda || 'ARS';

            tablaItemsBody.innerHTML = '';
            if (items.length === 0) {
                agregarFilaItem();
            } else {
                items.forEach(it => agregarFilaItem(it));
            }
            recalcularTotal();
        } catch (e) {
            console.error('Error al cargar presupuesto para edición:', e);
        }
    })();
    <?php endif; ?>
</script>

</body>
</html>