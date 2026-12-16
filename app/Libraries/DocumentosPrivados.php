<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Client and property documents (INE, comprobantes, escrituras) live in writable/uploads,
 * outside the web root, and are only served to logged-in users through a controller.
 *
 * The stored path keeps its old form ("uploads/documents/abc.pdf"); files uploaded before
 * this change may still sit in public/uploads/ until they are moved, so they are found there too.
 */
class DocumentosPrivados
{
    /** Folders under uploads/ that hold private documents. */
    public const CARPETAS = ['documents', 'client_documents'];

    /** Moves an upload into writable/uploads/<carpeta> and returns the path to store. */
    public static function guardar(UploadedFile $file, string $carpeta): string
    {
        $dir = WRITEPATH . 'uploads/' . $carpeta . '/';
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $nombre = $file->getRandomName();
        $file->move($dir, $nombre);

        return 'uploads/' . $carpeta . '/' . $nombre;
    }

    /** Absolute path of a stored document, or null if the path is not one of ours or the file is gone. */
    public static function ruta(?string $guardado): ?string
    {
        $guardado = (string) $guardado;
        $partes   = explode('/', $guardado);
        if (count($partes) !== 3 || $partes[0] !== 'uploads' || ! in_array($partes[1], self::CARPETAS, true)
            || ! preg_match('/^[\w.\-]+$/', $partes[2])) {
            return null;
        }
        foreach ([WRITEPATH, FCPATH] as $base) {
            if (is_file($base . $guardado)) {
                return $base . $guardado;
            }
        }

        return null;
    }

    public static function borrar(?string $guardado): void
    {
        $ruta = self::ruta($guardado);
        if ($ruta !== null) {
            @unlink($ruta);
        }
    }

    /** Sends the file to the browser: PDFs and images open, the rest is downloaded. */
    public static function entregar(?string $guardado, ResponseInterface $response): ResponseInterface
    {
        $ruta = self::ruta($guardado);
        if ($ruta === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('El archivo ya no existe.');
        }
        $ext  = strtolower(pathinfo($ruta, PATHINFO_EXTENSION));
        $tipo = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'][$ext] ?? null;

        return $response
            ->setHeader('Content-Type', $tipo ?? 'application/octet-stream')
            ->setHeader('Content-Disposition', ($tipo ? 'inline' : 'attachment') . '; filename="' . basename($ruta) . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody((string) file_get_contents($ruta));
    }
}
