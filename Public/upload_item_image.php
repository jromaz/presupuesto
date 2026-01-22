<?php
declare(strict_types=1);

// Public/upload_item_image.php
// Maneja la subida de imágenes de items

header('Content-Type: application/json; charset=utf-8');

// Configuración
define('UPLOAD_DIR', __DIR__ . '/uploads/items/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'webp']);

try {
    // Verificar método
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Método no permitido');
    }

    // Verificar que se envió un archivo
    if (!isset($_FILES['imagen']) || $_FILES['imagen']['error'] === UPLOAD_ERR_NO_FILE) {
        throw new Exception('No se recibió ningún archivo');
    }

    $file = $_FILES['imagen'];

    // Verificar errores de upload
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errorMessages = [
            UPLOAD_ERR_INI_SIZE   => 'El archivo excede el tamaño máximo permitido por PHP',
            UPLOAD_ERR_FORM_SIZE  => 'El archivo excede el tamaño máximo del formulario',
            UPLOAD_ERR_PARTIAL    => 'El archivo se subió parcialmente',
            UPLOAD_ERR_NO_TMP_DIR => 'Falta carpeta temporal',
            UPLOAD_ERR_CANT_WRITE => 'Error al escribir en disco',
            UPLOAD_ERR_EXTENSION  => 'Extensión de PHP detuvo la subida',
        ];
        
        $errorMsg = $errorMessages[$file['error']] ?? 'Error desconocido al subir archivo';
        throw new Exception($errorMsg);
    }

    // Verificar tamaño
    if ($file['size'] > MAX_FILE_SIZE) {
        throw new Exception('El archivo excede el tamaño máximo de ' . (MAX_FILE_SIZE / 1024 / 1024) . 'MB');
    }

    // Verificar tipo MIME
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, ALLOWED_TYPES, true)) {
        throw new Exception('Tipo de archivo no permitido. Solo se aceptan imágenes JPG, PNG, GIF y WEBP');
    }

    // Verificar extensión
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, ALLOWED_EXTENSIONS, true)) {
        throw new Exception('Extensión de archivo no permitida');
    }

    // Crear directorio si no existe
    if (!is_dir(UPLOAD_DIR)) {
        if (!mkdir(UPLOAD_DIR, 0755, true)) {
            throw new Exception('No se pudo crear el directorio de uploads');
        }
    }

    // Generar nombre único para el archivo
    $uniqueId = uniqid('img_', true);
    $newFileName = $uniqueId . '.' . $extension;
    $targetPath = UPLOAD_DIR . $newFileName;

    // Mover archivo
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        throw new Exception('Error al mover el archivo al directorio de destino');
    }

    // Opcional: Redimensionar imagen si es muy grande
    // redimensionarImagen($targetPath, 800, 800);

    // Ruta relativa para guardar en BD
    $relativePath = 'uploads/items/' . $newFileName;

    echo json_encode([
        'success'  => true,
        'message'  => 'Imagen subida correctamente',
        'filename' => $newFileName,
        'path'     => $relativePath,
        'url'      => $relativePath, // Para usar en el frontend
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}

/**
 * Función opcional para redimensionar imágenes grandes
 * Requiere extensión GD
 */
function redimensionarImagen(string $filePath, int $maxWidth, int $maxHeight): void
{
    if (!extension_loaded('gd')) {
        return; // Si no hay GD, no redimensionar
    }

    $info = getimagesize($filePath);
    if ($info === false) {
        return;
    }

    [$width, $height, $type] = $info;

    // Si la imagen ya es pequeña, no hacer nada
    if ($width <= $maxWidth && $height <= $maxHeight) {
        return;
    }

    // Calcular nuevas dimensiones manteniendo aspect ratio
    $ratio = min($maxWidth / $width, $maxHeight / $height);
    $newWidth = (int)($width * $ratio);
    $newHeight = (int)($height * $ratio);

    // Crear imagen desde archivo según tipo
    $source = match ($type) {
        IMAGETYPE_JPEG => imagecreatefromjpeg($filePath),
        IMAGETYPE_PNG  => imagecreatefrompng($filePath),
        IMAGETYPE_GIF  => imagecreatefromgif($filePath),
        IMAGETYPE_WEBP => imagecreatefromwebp($filePath),
        default        => null,
    };

    if ($source === null) {
        return;
    }

    // Crear imagen redimensionada
    $destination = imagecreatetruecolor($newWidth, $newHeight);

    // Preservar transparencia para PNG y GIF
    if ($type === IMAGETYPE_PNG || $type === IMAGETYPE_GIF) {
        imagealphablending($destination, false);
        imagesavealpha($destination, true);
        $transparent = imagecolorallocatealpha($destination, 0, 0, 0, 127);
        imagefilledrectangle($destination, 0, 0, $newWidth, $newHeight, $transparent);
    }

    // Redimensionar
    imagecopyresampled(
        $destination, $source,
        0, 0, 0, 0,
        $newWidth, $newHeight,
        $width, $height
    );

    // Guardar según tipo
    match ($type) {
        IMAGETYPE_JPEG => imagejpeg($destination, $filePath, 85),
        IMAGETYPE_PNG  => imagepng($destination, $filePath, 8),
        IMAGETYPE_GIF  => imagegif($destination, $filePath),
        IMAGETYPE_WEBP => imagewebp($destination, $filePath, 85),
    };

    // Liberar memoria
    imagedestroy($source);
    imagedestroy($destination);
}