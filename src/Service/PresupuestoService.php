<?php
// src/Service/PresupuestoService.php

namespace App\Service;

use App\Repository\ClienteRepository;
use App\Repository\PresupuestoRepository;

class PresupuestoService
{
    public function __construct(
        private ClienteRepository $clienteRepo,
        private PresupuestoRepository $presupuestoRepo
    ) {}

    /**
     * Entrada principal desde procesar.php
     */
    public function crearDesdePayload(array $payload): int
    {
        // Si cliente viene como array -> forma nueva
        if (isset($payload['cliente']) && is_array($payload['cliente'])) {
            return $this->crearDesdePayloadNuevo($payload);
        }

        // Si cliente viene como string -> forma vieja (tu index.php actual)
        return $this->crearDesdePayloadViejo($payload);
    }

    /**
     * NUEVA FUNCIÓN: Duplicar un presupuesto existente
     * Crea una copia exacta con nueva fecha
     */
    public function duplicar(int $idBase): int
    {
        // Obtener el presupuesto original completo
        $detalle = $this->presupuestoRepo->obtenerDetalleCompleto($idBase);
        
        if (!$detalle) {
            throw new \InvalidArgumentException('Presupuesto base no encontrado.');
        }

        $presBase = $detalle['presupuesto'];
        $itemsBase = $detalle['items'];
        $impuestosBase = $detalle['impuestos'];

        // Crear nuevo cliente basado en el original
        $clienteId = $this->clienteRepo->crear([
            'nombre'           => $presBase['cliente'],
            'cuit_cuil'        => $presBase['cuit_cuil'] ?? null,
            'condicion_iva'    => $presBase['condicion_iva'] ?? null,
            'domicilio_fiscal' => $presBase['domicilio_fiscal'] ?? null,
            'telefono'         => $presBase['telefono'] ?? null,
            'email'            => $presBase['email'] ?? null,
            'pais'             => $presBase['pais'] ?? 'Argentina',
        ]);

        // Preparar datos del nuevo presupuesto
        $nuevoPresupuesto = [
            'cliente'         => $presBase['cliente'],
            'cliente_id'      => $clienteId,
            'fecha'           => date('Y-m-d'), // Fecha actual
            'fecha_caducidad' => null,
            'moneda'          => $presBase['moneda'],
            'pais'            => $presBase['pais'],
            'total'           => $presBase['total'],
            'impuestos_total' => $presBase['impuestos_total'],
            'nota'            => $presBase['nota'],
            'terminos'        => $presBase['terminos'],
        ];

        // Copiar items
        $nuevosItems = [];
        foreach ($itemsBase as $item) {
            $nuevosItems[] = [
                'orden'          => (int)$item['orden'],
                'cantidad'       => (int)$item['cantidad'],
                'detalle'        => $item['detalle'],
                'precio_unitario'=> (float)$item['precio_unitario'],
                'subtotal'       => (float)$item['subtotal'],
                'imagen_url'     => $item['imagen_url'],
                'observaciones'  => $item['observaciones'],
            ];
        }

        // Copiar impuestos
        $nuevosImpuestos = [];
        foreach ($impuestosBase as $imp) {
            $nuevosImpuestos[] = [
                'nombre'     => $imp['nombre'],
                'porcentaje' => (float)$imp['porcentaje'],
                'monto'      => (float)$imp['monto'],
            ];
        }

        // Crear el nuevo presupuesto
        return $this->presupuestoRepo->crearConItemsEImpuestos(
            $nuevoPresupuesto,
            $nuevosItems,
            $nuevosImpuestos
        );
    }

    /**
     * Forma "vieja" (la que usa hoy tu index.php):
     * {
     *   cliente: "Nombre",
     *   fecha: "YYYY-MM-DD",
     *   moneda: "ARS",
     *   pais: "Argentina",
     *   total: 1234.56,
     *   items: [...]
     * }
     */
    private function crearDesdePayloadViejo(array $payload): int
    {
        $clienteNombre = trim($payload['cliente'] ?? '');
        if ($clienteNombre === '') {
            throw new \InvalidArgumentException('El nombre del cliente es obligatorio.');
        }

        $fecha  = $payload['fecha']  ?? date('Y-m-d');
        $moneda = $payload['moneda'] ?? 'ARS';
        $pais   = $payload['pais']   ?? 'Argentina';

        $items = $payload['items'] ?? [];
        if (empty($items) || !is_array($items)) {
            throw new \InvalidArgumentException('El presupuesto debe tener al menos un ítem.');
        }

        // Alta automática de cliente "simple"
        $clienteId = $this->clienteRepo->crear([
            'nombre'           => $clienteNombre,
            'cuit_cuil'        => null,
            'condicion_iva'    => null,
            'domicilio_fiscal' => null,
            'telefono'         => null,
            'email'            => null,
            'pais'             => $pais,
        ]);

        $itemsNormalizados = [];
        foreach ($items as $idx => $item) {
            $cantidad = (int)($item['cantidad'] ?? 0);
            $precio   = (float)($item['precio_unitario'] ?? 0);

            if ($cantidad <= 0) {
                continue;
            }

            $subtotal = $item['subtotal'] ?? $cantidad * $precio;

            $itemsNormalizados[] = [
                'orden'          => $item['orden'] ?? ($idx + 1),
                'cantidad'       => $cantidad,
                'detalle'        => $item['detalle'] ?? '',
                'precio_unitario'=> $precio,
                'subtotal'       => $subtotal,
                'imagen_url'     => $item['imagen_url'] ?? null,
                'observaciones'  => $item['observaciones'] ?? null,
            ];
        }

        if (empty($itemsNormalizados)) {
            throw new \InvalidArgumentException('El presupuesto debe tener al menos un ítem válido.');
        }

        $totalItems      = array_sum(array_column($itemsNormalizados, 'subtotal'));
        $impuestos       = [];      // aún no se envían desde este front
        $totalImpuestos  = 0;
        $totalCalculado  = $totalItems + $totalImpuestos;
        $totalFinal      = $payload['total'] ?? $totalCalculado;

        $presupuesto = [
            'cliente'         => $clienteNombre,
            'cliente_id'      => $clienteId,
            'fecha'           => $fecha,
            'fecha_caducidad' => null,
            'moneda'          => $moneda,
            'pais'            => $pais,
            'total'           => $totalFinal,
            'impuestos_total' => $totalImpuestos,
            'nota'            => $payload['nota'] ?? null,
            'terminos'        => $payload['terminos'] ?? null,
        ];

        return $this->presupuestoRepo->crearConItemsEImpuestos(
            $presupuesto,
            $itemsNormalizados,
            $impuestos
        );
    }

    /**
     * Forma "nueva" (cliente / presupuesto / items / impuestos).
     * La dejamos lista para cuando actualicemos el front.
     */
    private function crearDesdePayloadNuevo(array $payload): int
    {
        $clienteData = $payload['cliente'] ?? null;
        if (!$clienteData || empty($clienteData['nombre'])) {
            throw new \InvalidArgumentException('El cliente es obligatorio.');
        }

        $clienteId = $clienteData['id'] ?? null;
        if (!$clienteId) {
            $clienteId = $this->clienteRepo->crear($clienteData);
        }

        $items = $payload['items'] ?? [];
        if (empty($items)) {
            throw new \InvalidArgumentException('El presupuesto debe tener al menos un ítem.');
        }

        $itemsNormalizados = [];
        $orden = 1;
        foreach ($items as $item) {
            $cantidad       = (int)($item['cantidad'] ?? 0);
            $precioUnitario = (float)($item['precio_unitario'] ?? 0);

            if ($cantidad <= 0) {
                continue;
            }

            $subtotal = $item['subtotal'] ?? $cantidad * $precioUnitario;

            $itemsNormalizados[] = [
                'orden'          => $item['orden'] ?? $orden,
                'cantidad'       => $cantidad,
                'detalle'        => $item['detalle'] ?? '',
                'precio_unitario'=> $precioUnitario,
                'subtotal'       => $subtotal,
                'imagen_url'     => $item['imagen_url'] ?? null,
                'observaciones'  => $item['observaciones'] ?? null,
            ];

            $orden++;
        }

        if (empty($itemsNormalizados)) {
            throw new \InvalidArgumentException('El presupuesto debe tener al menos un ítem válido.');
        }

        $totalItems             = array_sum(array_column($itemsNormalizados, 'subtotal'));
        $impuestos              = $payload['impuestos'] ?? [];
        $impuestosNormalizados  = [];
        $totalImpuestos         = 0;

        foreach ($impuestos as $imp) {
            $monto = (float)($imp['monto'] ?? 0);
            $totalImpuestos += $monto;

            $impuestosNormalizados[] = [
                'nombre'     => $imp['nombre'] ?? 'Impuesto',
                'porcentaje' => (float)($imp['porcentaje'] ?? 0),
                'monto'      => $monto,
            ];
        }

        $presData   = $payload['presupuesto'] ?? [];
        $totalFinal = $totalItems + $totalImpuestos;

        $presupuesto = [
            'cliente'         => $clienteData['nombre'],
            'cliente_id'      => $clienteId,
            'fecha'           => $presData['fecha'] ?? date('Y-m-d'),
            'fecha_caducidad' => $presData['fecha_caducidad'] ?? null,
            'moneda'          => $presData['moneda'] ?? 'ARS',
            'pais'            => $presData['pais'] ?? ($clienteData['pais'] ?? 'Argentina'),
            'total'           => $totalFinal,
            'impuestos_total' => $totalImpuestos,
            'nota'            => $presData['nota'] ?? null,
            'terminos'        => $presData['terminos'] ?? null,
        ];

        return $this->presupuestoRepo->crearConItemsEImpuestos(
            $presupuesto,
            $itemsNormalizados,
            $impuestosNormalizados
        );
    }

    /**
     * Para cargar un presupuesto en la UI y reutilizarlo.
     * Devuelve un formato simple que ya espera tu JS:
     * {
     *   presupuesto: { id, cliente, fecha, moneda, total },
     *   items: [ ... ]
     * }
     */
    public function obtenerDetalleSimple(int $id): ?array
    {
        $detalle = $this->presupuestoRepo->obtenerDetalleCompleto($id);
        if (!$detalle) {
            return null;
        }

        $p = $detalle['presupuesto'];

        return [
            'presupuesto' => [
                'id'      => (int)$p['id'],
                'cliente' => $p['cliente'],
                'fecha'   => $p['fecha'],
                'moneda'  => $p['moneda'],
                'total'   => (float)$p['total'],
            ],
            'items' => array_map(static function (array $it): array {
                return [
                    'id'             => (int)$it['id'],
                    'detalle'        => $it['detalle'],
                    'cantidad'       => (int)$it['cantidad'],
                    'precio_unitario'=> (float)$it['precio_unitario'],
                    'subtotal'       => (float)$it['subtotal'],
                ];
            }, $detalle['items']),
        ];
    }
}