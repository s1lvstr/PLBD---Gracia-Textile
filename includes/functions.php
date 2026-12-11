<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function rupiah($value): string
{
    return 'Rp ' . number_format((float) $value, 0, ',', '.');
}

function admin_logged_in(): bool
{
    return isset($_SESSION['admin_id'])
        && ($_SESSION['admin_role'] ?? '') === 'admin';
}

function user_logged_in(): bool
{
    return isset($_SESSION['user_id'])
        && ($_SESSION['user_role'] ?? '') === 'pelanggan';
}

function require_user(string $redirectTo = 'login.php'): void
{
    if (!user_logged_in()) {
        $_SESSION['login_redirect'] = $_SERVER['REQUEST_URI'] ?? 'index.php';
        header('Location: ' . $redirectTo);
        exit;
    }
}

function require_admin(): void
{
    if (!admin_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }

    $value = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);

    return $value;
}

function store_uploaded_image(array $file, string $folder): string
{
    $allowedFolders = ['products', 'categories'];

    if (!in_array($folder, $allowedFolders, true)) {
        throw new InvalidArgumentException('Folder gambar tidak valid.');
    }

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Gambar gagal diunggah. Silakan coba kembali.');
    }

    $temporaryPath = $file['tmp_name'] ?? '';
    $fileSize = is_file($temporaryPath) ? filesize($temporaryPath) : false;

    if ($fileSize === false || $fileSize === 0 || $fileSize > 5 * 1024 * 1024) {
        throw new RuntimeException('Ukuran gambar harus lebih dari 0 dan maksimal 5 MB.');
    }

    $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($extensions[$mimeType])) {
        throw new RuntimeException('Format gambar harus JPG, PNG, atau WebP.');
    }

    $relativeDirectory = 'uploads/' . $folder;
    $absoluteDirectory = dirname(__DIR__) . DIRECTORY_SEPARATOR
        . str_replace('/', DIRECTORY_SEPARATOR, $relativeDirectory);

    if (!is_dir($absoluteDirectory)
        && !mkdir($absoluteDirectory, 0755, true)
        && !is_dir($absoluteDirectory)
    ) {
        throw new RuntimeException('Folder penyimpanan gambar tidak dapat dibuat.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
    $absolutePath = $absoluteDirectory . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($temporaryPath, $absolutePath)) {
        throw new RuntimeException('Gambar tidak dapat disimpan ke server.');
    }

    return $relativeDirectory . '/' . $filename;
}

function delete_uploaded_image(?string $relativePath): void
{
    if ($relativePath === null || $relativePath === '') {
        return;
    }

    if (!preg_match(
        '/\Auploads\/(products|categories)\/[a-f0-9]{32}\.(jpg|png|webp)\z/',
        $relativePath
    )) {
        error_log('Gambar unggahan tidak dihapus karena path tidak valid.');
        return;
    }

    $absolutePath = dirname(__DIR__) . DIRECTORY_SEPARATOR
        . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);

    if (is_file($absolutePath) && !unlink($absolutePath)) {
        error_log('Gagal menghapus gambar unggahan: ' . $absolutePath);
    }
}
