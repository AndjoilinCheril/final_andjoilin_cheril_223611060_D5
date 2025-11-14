<?php
namespace Src\Controllers;
use Src\Helpers\Response;
class UploadController extends BaseController
{
    public function store()
    {
        // Pastikan request bukan JSON
        if ((($_SERVER['CONTENT_TYPE'] ?? '') && str_contains($_SERVER['CONTENT_TYPE'],
         'application/json'))) {
            return $this->error(415, 'Use multipart/form-data for upload');
        }

        // Pastikan file ada
        if (empty($_FILES['file'])) {
            return $this->error(422, 'file is required');
        }

        $f = $_FILES['file'];

        // Cek error upload
        if ($f['error'] !== UPLOAD_ERR_OK) {
            return $this->error(400, 'Upload error');
        }

        // Batas ukuran file (2MB)
        if ($f['size'] > 2 * 1024 * 1024) {
            return $this->error(422, 'Max 2MB');
        }

        // Validasi mime type
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($f['tmp_name']);

        $allowed = [
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            'application/pdf' => 'pdf'
        ];

        if (!isset($allowed[$mime])) {
            return $this->error(422, 'Invalid mime type');
        }

        // Buat nama file acak
        $name = bin2hex(random_bytes(8)) . '.' . $allowed[$mime];

        // Path tujuan
        $uploadDir = __DIR__ . '/../../../uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $dest = $uploadDir . $name;

        // Pindahkan file
        if (!move_uploaded_file($f['tmp_name'], $dest)) {
            return $this->error(500, 'Save failed');
        }

        // Respons sukses
        return $this->ok([
            'message' => 'Upload success',
            'filename' => $name,
            'path' => "/uploads/$name"
        ], 201);
    }
}
