<?php
class FileUploader
{
    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];
    private const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp'];
    private const MAX_SIZE_BYTES = 2097152; // 2 MB

    private string $targetDir;
    private string $relativeDir;
    private array $errors = [];

    public function __construct(string $relativeDir = 'uploads/menu')
    {
        $this->relativeDir = trim(str_replace('\\', '/', $relativeDir), '/');
        $this->targetDir = ROOT_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $this->relativeDir);
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function uploadImage(array $file): ?string
    {
        $this->errors = [];

        if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $this->errors[] = 'Gagal mengunggah file gambar (kode error: ' . (int)$file['error'] . ').';
            return null;
        }

        $tmpPath = (string)($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            $this->errors[] = 'Sumber file upload tidak valid.';
            return null;
        }

        $size = (int)($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_SIZE_BYTES) {
            $this->errors[] = 'Ukuran gambar maksimal 2 MB.';
            return null;
        }

        $ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
            $this->errors[] = 'Format gambar harus JPG, JPEG, PNG, atau WEBP.';
            return null;
        }

        $imageInfo = @getimagesize($tmpPath);
        if ($imageInfo === false || !in_array($imageInfo['mime'] ?? '', self::ALLOWED_MIMES, true)) {
            $this->errors[] = 'File yang diunggah bukan gambar yang valid.';
            return null;
        }

        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = finfo_file($finfo, $tmpPath);
                finfo_close($finfo);
                if (!in_array($mime, self::ALLOWED_MIMES, true)) {
                    $this->errors[] = 'Tipe MIME file gambar tidak diizinkan.';
                    return null;
                }
            }
        }

        if (!is_dir($this->targetDir) && !mkdir($this->targetDir, 0755, true) && !is_dir($this->targetDir)) {
            $this->errors[] = 'Direktori penyimpanan gambar gagal dibuat.';
            return null;
        }

        $filename = 'menu_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $destination = $this->targetDir . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($tmpPath, $destination)) {
            $this->errors[] = 'Gagal memindahkan file gambar ke server.';
            return null;
        }

        return $this->relativeDir . '/' . $filename;
    }

    public function deleteFile(?string $relativePath): void
    {
        if (empty($relativePath)) {
            return;
        }

        $normalized = ltrim(str_replace('\\', '/', $relativePath), '/');
        if (strpos($normalized, $this->relativeDir . '/') !== 0) {
            return;
        }

        $fullPath = ROOT_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
        $realTargetDir = realpath($this->targetDir);
        $realFile = realpath($fullPath);

        if ($realTargetDir !== false && $realFile !== false && strpos($realFile, $realTargetDir) === 0 && is_file($realFile)) {
            @unlink($realFile);
        }
    }
}
