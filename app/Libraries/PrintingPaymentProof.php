<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;

class PrintingPaymentProof
{
    public const MAX_BYTES = 5242880;
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png'];

    public function __construct(private string $directory = WRITEPATH . 'printing-payment-proof') {}

    public function inspect(?UploadedFile $file, int $method): ?array
    {
        if ($method === 0 && (!$file || $file->getError() === UPLOAD_ERR_NO_FILE)) return null;
        if ($method === 0 || !$file || !$file->isValid() || $file->getSize() <= 0 || $file->getSize() > self::MAX_BYTES) {
            throw new \DomainException('Bukti Transfer/QRIS wajib berupa JPG/PNG maksimal 5 MB; Tunai tidak memakai bukti.');
        }
        $temp = $file->getTempName();
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($temp);
        $name = $file->getClientName();
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $image = @getimagesize($temp);
        if (!isset(self::TYPES[$mime]) || !$image || ($image['mime'] ?? '') !== $mime
            || $image[0] < 1 || $image[1] < 1 || $image[0] * $image[1] > 16000000
            || strlen($name) > 200 || preg_match('~[\x00-\x1f\x7f/\\\\]~', $name)
            || !in_array($ext, $mime === 'image/jpeg' ? ['jpg', 'jpeg'] : ['png'], true)) {
            throw new \DomainException('Nama, format atau isi bukti tidak valid.');
        }
        // Decode fully, not just the image header. Re-encoding strips trailing data and metadata.
        $data = file_get_contents($temp);
        $decoded = is_string($data) ? @imagecreatefromstring($data) : false;
        if (!$decoded) throw new \DomainException('Gambar bukti tidak dapat dibaca.');
        $hash = hash('sha256', $data);
        return ['image' => $decoded, 'extension' => self::TYPES[$mime], 'hash' => $hash];
    }

    public function save(array $proof): string
    {
        if (!is_dir($this->directory) && !@mkdir($this->directory, 0700, true) && !is_dir($this->directory)) {
            throw new \RuntimeException('Direktori bukti tidak tersedia.');
        }
        $key = bin2hex(random_bytes(32)) . '.' . $proof['extension'];
        $path = $this->directory . DIRECTORY_SEPARATOR . $key;
        $written = $proof['extension'] === 'png' ? @imagepng($proof['image'], $path) : @imagejpeg($proof['image'], $path, 90);
        if (!$written || !is_file($path) || filesize($path) === 0 || filesize($path) > self::MAX_BYTES) {
            if (is_file($path)) $this->remove($key);
            throw new \RuntimeException('Bukti gagal disimpan atau hasil gambar terlalu besar.');
        }
        return $key;
    }

    public function path(string $key): ?string
    {
        if (!preg_match('/\A[a-f0-9]{64}\.(?:jpg|png)\z/', $key)) return null;
        $path = $this->directory . DIRECTORY_SEPARATOR . $key;
        return is_file($path) && !is_link($path) ? $path : null;
    }

    public function remove(string $key): void
    {
        $path = $this->path($key);
        if ($path !== null && !@unlink($path)) log_message('critical', 'Bukti pembayaran gagal dibersihkan: ' . $key);
    }
}