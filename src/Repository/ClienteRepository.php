<?php
// src/Repository/ClienteRepository.php

namespace App\Repository;

use PDO;

class ClienteRepository
{
    public function __construct(
        private PDO $db
    ) {}

    public function crear(array $data): int
    {
        $sql = "
            INSERT INTO clientes (
                nombre,
                cuit_cuil,
                condicion_iva,
                domicilio_fiscal,
                telefono,
                email,
                pais
            ) VALUES (
                :nombre,
                :cuit_cuil,
                :condicion_iva,
                :domicilio_fiscal,
                :telefono,
                :email,
                :pais
            )
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':nombre',           $data['nombre']);
        $stmt->bindValue(':cuit_cuil',        $data['cuit_cuil'] ?? null);
        $stmt->bindValue(':condicion_iva',    $data['condicion_iva'] ?? null);
        $stmt->bindValue(':domicilio_fiscal', $data['domicilio_fiscal'] ?? null);
        $stmt->bindValue(':telefono',         $data['telefono'] ?? null);
        $stmt->bindValue(':email',            $data['email'] ?? null);
        $stmt->bindValue(':pais',             $data['pais'] ?? 'Argentina');

        $stmt->execute();

        return (int)$this->db->lastInsertId();
    }

    public function obtenerPorId(int $id): ?array
    {
        $sql = "SELECT * FROM clientes WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();

        return $row ?: null;
    }
}
