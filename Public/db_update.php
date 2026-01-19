<?php
declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Config\Database;
use PDO;
use PDOException;

$pdo = Database::getConnection();

try {
    $stmt   = $pdo->query("SHOW COLUMNS FROM items_presupuesto LIKE 'observaciones'");
    $exists = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$exists) {
        $pdo->exec("ALTER TABLE items_presupuesto ADD COLUMN observaciones TEXT DEFAULT NULL");
        echo "✅ Columna 'observaciones' agregada exitosamente.";
    } else {
        echo "ℹ️ La columna 'observaciones' ya existe.";
    }
} catch (PDOException $e) {
    error_log('db_update.php: ' . $e->getMessage());
    echo "❌ Error al actualizar la base de datos.";
}
