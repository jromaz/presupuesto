<?php
// src/Repository/PresupuestoRepository.php

namespace App\Repository;

use PDO;
use PDOException;

class PresupuestoRepository
{
    public function __construct(
        private PDO $db
    ) {}

    /**
     * Crea un presupuesto con items e impuestos en una transacción.
     */
    public function crearConItemsEImpuestos(
        array $presupuesto,
        array $items,
        array $impuestos
    ): int {
        try {
            $this->db->beginTransaction();

            $sqlPres = "
                INSERT INTO presupuestos (
                    cliente,
                    cliente_id,
                    fecha,
                    fecha_caducidad,
                    moneda,
                    pais,
                    total,
                    impuestos_total,
                    nota,
                    terminos
                ) VALUES (
                    :cliente,
                    :cliente_id,
                    :fecha,
                    :fecha_caducidad,
                    :moneda,
                    :pais,
                    :total,
                    :impuestos_total,
                    :nota,
                    :terminos
                )
            ";

            $stmtPres = $this->db->prepare($sqlPres);
            $stmtPres->bindValue(':cliente',         $presupuesto['cliente']);
            $stmtPres->bindValue(':cliente_id',      $presupuesto['cliente_id']);
            $stmtPres->bindValue(':fecha',           $presupuesto['fecha']);
            $stmtPres->bindValue(':fecha_caducidad', $presupuesto['fecha_caducidad']);
            $stmtPres->bindValue(':moneda',          $presupuesto['moneda']);
            $stmtPres->bindValue(':pais',            $presupuesto['pais']);
            $stmtPres->bindValue(':total',           $presupuesto['total']);
            $stmtPres->bindValue(':impuestos_total', $presupuesto['impuestos_total']);
            $stmtPres->bindValue(':nota',            $presupuesto['nota']);
            $stmtPres->bindValue(':terminos',        $presupuesto['terminos']);

            $stmtPres->execute();
            $presupuestoId = (int)$this->db->lastInsertId();

            // Items
            $sqlItem = "
                INSERT INTO items_presupuesto (
                    presupuesto_id,
                    orden,
                    cantidad,
                    detalle,
                    precio_unitario,
                    subtotal,
                    imagen_url,
                    observaciones
                ) VALUES (
                    :presupuesto_id,
                    :orden,
                    :cantidad,
                    :detalle,
                    :precio_unitario,
                    :subtotal,
                    :imagen_url,
                    :observaciones
                )
            ";

            $stmtItem = $this->db->prepare($sqlItem);

            foreach ($items as $item) {
                $stmtItem->bindValue(':presupuesto_id', $presupuestoId);
                $stmtItem->bindValue(':orden',          $item['orden']);
                $stmtItem->bindValue(':cantidad',       $item['cantidad']);
                $stmtItem->bindValue(':detalle',        $item['detalle']);
                $stmtItem->bindValue(':precio_unitario',$item['precio_unitario']);
                $stmtItem->bindValue(':subtotal',       $item['subtotal']);
                $stmtItem->bindValue(':imagen_url',     $item['imagen_url'] ?? null);
                $stmtItem->bindValue(':observaciones',  $item['observaciones'] ?? null);

                $stmtItem->execute();
            }

            // Impuestos
            if (!empty($impuestos)) {
                $sqlImp = "
                    INSERT INTO impuestos_presupuesto (
                        presupuesto_id,
                        nombre,
                        porcentaje,
                        monto
                    ) VALUES (
                        :presupuesto_id,
                        :nombre,
                        :porcentaje,
                        :monto
                    )
                ";

                $stmtImp = $this->db->prepare($sqlImp);

                foreach ($impuestos as $imp) {
                    $stmtImp->bindValue(':presupuesto_id', $presupuestoId);
                    $stmtImp->bindValue(':nombre',         $imp['nombre']);
                    $stmtImp->bindValue(':porcentaje',     $imp['porcentaje']);
                    $stmtImp->bindValue(':monto',          $imp['monto']);
                    $stmtImp->execute();
                }
            }

            $this->db->commit();

            return $presupuestoId;
        } catch (PDOException $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Para historial: lista simple de presupuestos.
     * Soporta filtro por cliente (q).
     */
    public function listar(string $busqueda = ''): array
    {
        $sql = "
            SELECT id, cliente, fecha, total
            FROM presupuestos
        ";

        $params = [];
        if ($busqueda !== '') {
            $sql .= " WHERE cliente LIKE :q ";
            $params[':q'] = '%' . $busqueda . '%';
        }

        $sql .= " ORDER BY created_at DESC LIMIT 100";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Devuelve cabecera + cliente + items + impuestos.
     */
    public function obtenerDetalleCompleto(int $id): ?array
    {
        // Cabecera + cliente
        $sqlPres = "
            SELECT 
                p.*,
                c.id         AS cliente_id_real,
                c.nombre     AS cliente_nombre,
                c.cuit_cuil,
                c.condicion_iva,
                c.domicilio_fiscal,
                c.telefono,
                c.email,
                c.pais       AS cliente_pais
            FROM presupuestos p
            LEFT JOIN clientes c ON p.cliente_id = c.id
            WHERE p.id = :id
        ";

        $stmtPres = $this->db->prepare($sqlPres);
        $stmtPres->bindValue(':id', $id, PDO::PARAM_INT);
        $stmtPres->execute();

        $presupuesto = $stmtPres->fetch();
        if (!$presupuesto) {
            return null;
        }

        // Items
        $sqlItems = "
            SELECT 
                id,
                presupuesto_id,
                orden,
                cantidad,
                detalle,
                precio_unitario,
                subtotal,
                imagen_url,
                observaciones
            FROM items_presupuesto
            WHERE presupuesto_id = :id
            ORDER BY orden ASC
        ";

        $stmtItems = $this->db->prepare($sqlItems);
        $stmtItems->bindValue(':id', $id, PDO::PARAM_INT);
        $stmtItems->execute();

        $items = $stmtItems->fetchAll();

        // Impuestos
        $sqlImp = "
            SELECT
                id,
                presupuesto_id,
                nombre,
                porcentaje,
                monto
            FROM impuestos_presupuesto
            WHERE presupuesto_id = :id
        ";

        $stmtImp = $this->db->prepare($sqlImp);
        $stmtImp->bindValue(':id', $id, PDO::PARAM_INT);
        $stmtImp->execute();

        $impuestos = $stmtImp->fetchAll();

        return [
            'presupuesto' => $presupuesto,
            'items'       => $items,
            'impuestos'   => $impuestos,
        ];
    }
}
