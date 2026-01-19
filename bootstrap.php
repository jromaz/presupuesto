<?php
// bootstrap.php

// Mostrar errores SOLO en desarrollo
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Autoload de Composer
require __DIR__ . '/vendor/autoload.php';

use App\Config\Database;

// Conexión PDO global para los scripts que requieran este archivo
$pdo = Database::getConnection();
