// Public/js/presupuestos.js

// Estado en memoria
let currentItems = [];
let currentImpuestos = [];

// ===============================
// Helpers de DOM
// ===============================
function $(selector) {
    return document.querySelector(selector);
}

function toNumber(value, defaultValue = 0) {
    const n = parseFloat(value);
    return isNaN(n) ? defaultValue : n;
}

// ===============================
// Gestión de Ítems
// ===============================
function addItem(detalle, cantidad, precioUnitario, imagenUrl = null, observaciones = null) {
    const orden = currentItems.length + 1;
    const qty = toNumber(cantidad, 0);
    const unit = toNumber(precioUnitario, 0);
    const subtotal = qty * unit;

    currentItems.push({
        orden,
        cantidad: qty,
        detalle: detalle || '',
        precio_unitario: unit,
        subtotal,
        imagen_url: imagenUrl,
        observaciones
    });

    renderItemsTable();
    recalculateTotals();
}

function removeItem(index) {
    currentItems.splice(index, 1);
    // Recalcular orden
    currentItems = currentItems.map((item, i) => ({
        ...item,
        orden: i + 1
    }));
    renderItemsTable();
    recalculateTotals();
}

function renderItemsTable() {
    const tbody = $('#items_tbody');
    if (!tbody) return;

    tbody.innerHTML = '';

    currentItems.forEach((item, index) => {
        const tr = document.createElement('tr');

        tr.innerHTML = `
            <td>${item.orden}</td>
            <td>${item.detalle}</td>
            <td class="text-end">${item.cantidad}</td>
            <td class="text-end">${item.precio_unitario.toFixed(2)}</td>
            <td class="text-end">${item.subtotal.toFixed(2)}</td>
            <td>
                ${item.imagen_url ? `<img src="${item.imagen_url}" alt="" style="max-width:60px; max-height:60px;">` : '-'}
            </td>
            <td>${item.observaciones ? item.observaciones : ''}</td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger" data-index="${index}">
                    Eliminar
                </button>
            </td>
        `;

        tbody.appendChild(tr);
    });

    // Evento de eliminación
    tbody.querySelectorAll('button[data-index]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            const idx = parseInt(e.currentTarget.getAttribute('data-index'), 10);
            removeItem(idx);
        });
    });
}

// ===============================
// Gestión de Impuestos
// ===============================
function addImpuesto(nombre, porcentaje) {
    const porc = toNumber(porcentaje, 0);

    // El monto se calcula sobre los items, así que lo recalculamos cada vez
    const totalItems = calculateTotalItems();
    const monto = totalItems * (porc / 100);

    currentImpuestos.push({
        nombre: nombre || 'Impuesto',
        porcentaje: porc,
        monto
    });

    renderImpuestosTable();
    recalculateTotals();
}

function removeImpuesto(index) {
    currentImpuestos.splice(index, 1);
    renderImpuestosTable();
    recalculateTotals();
}

function renderImpuestosTable() {
    const tbody = $('#impuestos_tbody');
    if (!tbody) return;

    tbody.innerHTML = '';

    currentImpuestos.forEach((imp, index) => {
        const tr = document.createElement('tr');

        tr.innerHTML = `
            <td>${imp.nombre}</td>
            <td class="text-end">${imp.porcentaje.toFixed(2)}%</td>
            <td class="text-end">${imp.monto.toFixed(2)}</td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger" data-index="${index}">
                    Eliminar
                </button>
            </td>
        `;

        tbody.appendChild(tr);
    });

    // Eventos de eliminación
    tbody.querySelectorAll('button[data-index]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            const idx = parseInt(e.currentTarget.getAttribute('data-index'), 10);
            removeImpuesto(idx);
        });
    });
}

// ===============================
// Cálculo de totales
// ===============================
function calculateTotalItems() {
    return currentItems.reduce((acc, item) => acc + item.subtotal, 0);
}

function calculateTotalImpuestos() {
    return currentImpuestos.reduce((acc, imp) => acc + imp.monto, 0);
}

function recalculateTotals() {
    const totalItems = calculateTotalItems();

    // Recalcular montos de impuestos según subtotal
    currentImpuestos = currentImpuestos.map(imp => {
        const monto = totalItems * (imp.porcentaje / 100);
        return { ...imp, monto };
    });

    const totalImpuestos = calculateTotalImpuestos();
    const totalGeneral = totalItems + totalImpuestos;

    const totalItemsEl = $('#total_items');
    const totalImpEl = $('#total_impuestos');
    const totalGenEl = $('#total_general');

    if (totalItemsEl) totalItemsEl.textContent = totalItems.toFixed(2);
    if (totalImpEl) totalImpEl.textContent = totalImpuestos.toFixed(2);
    if (totalGenEl) totalGenEl.textContent = totalGeneral.toFixed(2);

    renderImpuestosTable(); // para refrescar montos recalculados
}

// ===============================
// Pestaña "Cálculo de materiales"
// ===============================
function calcMaterialToItem() {
    const metros = toNumber($('#calc_metros')?.value, 0);
    const precioMetro = toNumber($('#calc_precio_metro')?.value, 0);
    const detalleBase = $('#calc_detalle')?.value || 'Material';

    if (metros <= 0 || precioMetro <= 0) {
        alert('Por favor, complete metros y precio por metro con valores válidos.');
        return;
    }

    const subtotal = metros * precioMetro;
    const detalle = `${detalleBase} (${metros} m²)`;

    // Lo agregamos como un ítem con cantidad 1
    addItem(detalle, 1, subtotal);

    // Opcional: limpiar campos de cálculo
    if ($('#calc_metros')) $('#calc_metros').value = '';
    if ($('#calc_precio_metro')) $('#calc_precio_metro').value = '';
}

// ===============================
// Construcción del payload
// ===============================
function buildPayload() {
    const clienteId = $('#cliente_id') ? toNumber($('#cliente_id').value, null) : null;

    const cliente = {
        id: clienteId || null,
        nombre: $('#cliente_nombre')?.value || '',
        cuit_cuil: $('#cliente_cuit')?.value || null,
        condicion_iva: $('#cliente_condicion_iva')?.value || null,
        domicilio_fiscal: $('#cliente_domicilio')?.value || null,
        telefono: $('#cliente_telefono')?.value || null,
        email: $('#cliente_email')?.value || null,
        pais: $('#cliente_pais')?.value || 'Argentina'
    };

    const presupuesto = {
        fecha: $('#pres_fecha')?.value || null,
        fecha_caducidad: $('#pres_fecha_caducidad')?.value || null,
        moneda: $('#pres_moneda')?.value || 'ARS',
        pais: $('#pres_pais')?.value || cliente.pais,
        nota: $('#pres_nota')?.value || null,
        terminos: $('#pres_terminos')?.value || null
    };

    // currentItems y currentImpuestos vienen del estado
    return {
        cliente,
        presupuesto,
        items: currentItems,
        impuestos: currentImpuestos
    };
}

// ===============================
// Envío del presupuesto al backend
// ===============================
async function submitPresupuesto() {
    try {
        const payload = buildPayload();

        if (!payload.cliente.nombre) {
            alert('El nombre del cliente es obligatorio.');
            return;
        }

        if (!payload.items || payload.items.length === 0) {
            alert('Debe agregar al menos un ítem al presupuesto.');
            return;
        }

        const endpoint = 'procesar.php';

        console.log('DEBUG:: submit presupuesto');
        console.log('DEBUG:: payload a enviar:', payload);
        console.log('DEBUG:: endpoint:', endpoint);

        const response = await fetch(endpoint, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(payload)
        });

        const text = await response.text();
        console.log('DEBUG:: status respuesta:', response.status);
        console.log('DEBUG:: body bruto respuesta:', text);

        let data;
        try {
            data = JSON.parse(text);
        } catch (e) {
            console.error('Error parseando JSON de respuesta:', e);
            alert('Respuesta no válida del servidor.');
            return;
        }

        if (!response.ok || !data.success) {
            console.error('Error backend:', data);
            alert(data.error || 'No se pudo guardar el presupuesto.');
            return;
        }

        alert(`Presupuesto guardado correctamente. ID: ${data.presupuestoId}`);
        // Opcional: limpiar formulario o redirigir
    } catch (error) {
        console.error('Error en submitPresupuesto:', error);
        alert('Ocurrió un error inesperado al guardar el presupuesto.');
    }
}

// ===============================
// Reutilizar presupuesto existente
// ===============================
async function loadPresupuestoForReuse(id) {
    try {
        const endpoint = `presupuesto_detalle.php?id=${encodeURIComponent(id)}`;
        const response = await fetch(endpoint);
        const text = await response.text();

        console.log('DEBUG:: respuesta detalle presupuesto:', text);

        const data = JSON.parse(text);

        if (!response.ok || !data.success) {
            alert(data.error || 'No se pudo obtener el presupuesto.');
            return;
        }

        const payload = data.data;

        // Rellenar cliente
        if (payload.cliente) {
            if ($('#cliente_id')) $('#cliente_id').value = payload.cliente.id || '';
            if ($('#cliente_nombre')) $('#cliente_nombre').value = payload.cliente.nombre || '';
            if ($('#cliente_cuit')) $('#cliente_cuit').value = payload.cliente.cuit_cuil || '';
            if ($('#cliente_condicion_iva')) $('#cliente_condicion_iva').value = payload.cliente.condicion_iva || '';
            if ($('#cliente_domicilio')) $('#cliente_domicilio').value = payload.cliente.domicilio_fiscal || '';
            if ($('#cliente_telefono')) $('#cliente_telefono').value = payload.cliente.telefono || '';
            if ($('#cliente_email')) $('#cliente_email').value = payload.cliente.email || '';
            if ($('#cliente_pais')) $('#cliente_pais').value = payload.cliente.pais || 'Argentina';
        }

        // Rellenar cabecera de presupuesto
        if (payload.presupuesto) {
            if ($('#pres_fecha')) $('#pres_fecha').value = payload.presupuesto.fecha || '';
            if ($('#pres_fecha_caducidad')) $('#pres_fecha_caducidad').value = payload.presupuesto.fecha_caducidad || '';
            if ($('#pres_moneda')) $('#pres_moneda').value = payload.presupuesto.moneda || 'ARS';
            if ($('#pres_pais')) $('#pres_pais').value = payload.presupuesto.pais || (payload.cliente?.pais || 'Argentina');
            if ($('#pres_nota')) $('#pres_nota').value = payload.presupuesto.nota || '';
            if ($('#pres_terminos')) $('#pres_terminos').value = payload.presupuesto.terminos || '';
        }

        // Rellenar items
        currentItems = (payload.items || []).map((item, idx) => ({
            orden: item.orden || idx + 1,
            cantidad: toNumber(item.cantidad, 0),
            detalle: item.detalle || '',
            precio_unitario: toNumber(item.precio_unitario, 0),
            subtotal: toNumber(item.subtotal, 0),
            imagen_url: item.imagen_url || null,
            observaciones: item.observaciones || null
        }));
        renderItemsTable();

        // Rellenar impuestos
        currentImpuestos = (payload.impuestos || []).map(imp => ({
            nombre: imp.nombre || 'Impuesto',
            porcentaje: toNumber(imp.porcentaje, 0),
            monto: toNumber(imp.monto, 0)
        }));
        renderImpuestosTable();

        recalculateTotals();

        // Importante: al guardar, el backend crea SIEMPRE un nuevo presupuesto,
        // por lo que NO sobrescribimos el ID original.
    } catch (error) {
        console.error('Error en loadPresupuestoForReuse:', error);
        alert('Ocurrió un error al cargar el presupuesto para reutilizar.');
    }
}

// ===============================
// Inicialización de eventos
// ===============================
document.addEventListener('DOMContentLoaded', () => {
    // Botón para agregar ítem manual
    const btnAddItem = $('#btn_agregar_item');
    if (btnAddItem) {
        btnAddItem.addEventListener('click', () => {
            const detalle = $('#item_detalle')?.value;
            const cantidad = $('#item_cantidad')?.value;
            const precioUnitario = $('#item_precio_unitario')?.value;
            const imagenUrl = $('#item_imagen_url')?.value;
            const observaciones = $('#item_observaciones')?.value;

            addItem(detalle, cantidad, precioUnitario, imagenUrl, observaciones);

            // Opcional: limpiar campos
            if ($('#item_detalle')) $('#item_detalle').value = '';
            if ($('#item_cantidad')) $('#item_cantidad').value = '';
            if ($('#item_precio_unitario')) $('#item_precio_unitario').value = '';
            if ($('#item_imagen_url')) $('#item_imagen_url').value = '';
            if ($('#item_observaciones')) $('#item_observaciones').value = '';
        });
    }

    // Botón para agregar ítem desde cálculo de materiales
    const btnCalcAdd = $('#btn_calc_agregar_item');
    if (btnCalcAdd) {
        btnCalcAdd.addEventListener('click', calcMaterialToItem);
    }

    // Botón para agregar impuesto
    const btnAddImp = $('#btn_agregar_impuesto');
    if (btnAddImp) {
        btnAddImp.addEventListener('click', () => {
            const nombre = $('#impuesto_nombre')?.value || 'IVA';
            const porcentaje = $('#impuesto_porcentaje')?.value || '21';

            addImpuesto(nombre, porcentaje);
        });
    }

    // Botón principal de guardar presupuesto
    const btnGuardar = $('#btn_guardar_presupuesto');
    if (btnGuardar) {
        btnGuardar.addEventListener('click', (e) => {
            e.preventDefault();
            submitPresupuesto();
        });
    }

    // Si en algún flujo tenés un botón para reutilizar un presupuesto desde la misma vista,
    // podés engancharlo aquí. Ejemplo:
    // const btnReutilizar = $('#btn_reutilizar_presupuesto');
    // if (btnReutilizar) {
    //     btnReutilizar.addEventListener('click', () => {
    //         const idBase = prompt('Ingrese el ID del presupuesto a reutilizar:');
    //         if (idBase) {
    //             loadPresupuestoForReuse(parseInt(idBase, 10));
    //         }
    //     });
    // }
});
