<?php
declare(strict_types=1);

namespace App\Services;

use PDO;
use InvalidArgumentException;

class PresupuestoService
{
    /** @var PDO */
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Valida que el payload tenga los datos básicos para crear/actualizar un presupuesto.
     *
     * @param array $data
     * @throws InvalidArgumentException
     */
    public function validarPayload(array $data): void
    {
        $cliente = trim((string)($data['cliente'] ?? ''));
        $fecha   = (string)($data['fecha'] ?? '');
        $items   = $data['items'] ?? [];

        if ($cliente === '') {
            throw new InvalidArgumentException('El cliente es obligatorio');
        }

        if ($fecha === '') {
            throw new InvalidArgumentException('La fecha es obligatoria');
        }

        if (!is_array($items) || count($items) === 0) {
            throw new InvalidArgumentException('Debe existir al menos un ítem');
        }
    }
}
