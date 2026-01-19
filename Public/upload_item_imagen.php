<?php
declare(strict_types=1);

/**
 * Endpoint para subir imágenes de ítems.
 * Siempre responde en JSON:
 *  - Éxito: { "success": true, "url": "uploads/items/..." }
 *  - Error: { "success": false, "error": "mensaje" }
 */

header('Content-Type: application/json; charset=utf-8');

// Muy importante: evitar que warnings o notices rompan el JSON
ini_set('display_errors', '0');
error_reporting(E_ALL);

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode([
            'success' => false,
            'error'   => 'Método no permitido',
        ]);
        exit;
    }

    if (!isset($_FILES['imagen']) || !is_array($_FILES['imagen'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error'   => 'No se recibió archivo',
        ]);
        exit;
    }

    $file = $_FILES['imagen'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error'   => 'Error al subir archivo (código ' . $file['error'] . ')',
        ]);
        exit;
    }

    // Validar mimetype con fileinfo (si no está la extensión, lanzamos excepción controlada)
    if (!function_exists('finfo_open')) {
        throw new RuntimeException('La extensión PHP fileinfo no está habilitada (finfo_open no existe).');
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    if (!$finfo) {
        throw new RuntimeException('No se pudo inicializar fileinfo.');
    }

    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    if (!in_array($mime, $allowed, true)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error'   => 'Formato de imagen no permitido (' . $mime . ')',
        ]);
        exit;
    }

    // Carpeta destino: Public/uploads/items
    $baseDir = __DIR__ . '/uploads/items';
    if (!is_dir($baseDir)) {
        if (!mkdir($baseDir, 0775, true) && !is_dir($baseDir)) {
            throw new RuntimeException('No se pudo crear el directorio de destino para las imágenes.');
        }
    }

    $extMap = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    $ext      = $extMap[$mime] ?? 'bin';
    $basename = 'item_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destPath = $baseDir . '/' . $basename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        throw new RuntimeException('No se pudo mover el archivo subido al directorio destino.');
    }

    // Ruta pública relativa a Public/
    $publicUrl = 'uploads/items/' . $basename;

    echo json_encode([
        'success' => true,
        'url'     => $publicUrl,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
