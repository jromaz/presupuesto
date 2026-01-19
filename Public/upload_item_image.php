<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

try {
    if (!isset($_FILES['imagen']) || $_FILES['imagen']['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('No se recibió la imagen o hubo un error en la subida.');
    }

    $tmpPath = $_FILES['imagen']['tmp_name'];

    // Validación simple de tipo MIME
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    $mime = mime_content_type($tmpPath);
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Formato de imagen no permitido.');
    }

    $ext = $allowed[$mime];

    // Carpeta destino dentro de Public
    $uploadDir = __DIR__ . '/uploads/items';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
        throw new RuntimeException('No se pudo crear el directorio de subida.');
    }

    $filename = bin2hex(random_bytes(8)) . '.' . $ext;
    $destPath = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($tmpPath, $destPath)) {
        throw new RuntimeException('No se pudo mover el archivo subido.');
    }

    // URL relativa desde index.php (que está en Public/)
    $url = 'uploads/items/' . $filename;

    echo json_encode([
        'success' => true,
        'url'     => $url,
    ]);
} catch (Throwable $e) {
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
