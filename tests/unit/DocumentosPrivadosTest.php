<?php

use App\Libraries\DocumentosPrivados;
use CodeIgniter\HTTP\Response;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Client documents are found in writable/ (new) or public/ (not yet moved),
 * never outside their folders, and a .docx is downloaded instead of opened.
 *
 * @internal
 */
final class DocumentosPrivadosTest extends CIUnitTestCase
{
    private array $creados = [];

    protected function tearDown(): void
    {
        foreach ($this->creados as $f) {
            @unlink($f);
        }
        parent::tearDown();
    }

    private function crear(string $base, string $relativo): void
    {
        if (! is_dir(dirname($base . $relativo))) {
            mkdir(dirname($base . $relativo), 0755, true);
        }
        file_put_contents($base . $relativo, 'x');
        $this->creados[] = $base . $relativo;
    }

    public function testEncuentraNuevosYViejos(): void
    {
        $this->crear(WRITEPATH, 'uploads/client_documents/prueba_nueva.pdf');
        $this->crear(FCPATH, 'uploads/documents/prueba_vieja.pdf');

        $this->assertSame(WRITEPATH . 'uploads/client_documents/prueba_nueva.pdf', DocumentosPrivados::ruta('uploads/client_documents/prueba_nueva.pdf'));
        $this->assertSame(FCPATH . 'uploads/documents/prueba_vieja.pdf', DocumentosPrivados::ruta('uploads/documents/prueba_vieja.pdf'));
    }

    public function testNoSaleDeSusCarpetas(): void
    {
        foreach (['../.env', 'uploads/documents/../../.env', 'uploads/real_estate_photos/a.jpg', 'uploads/documents/', '', null] as $malo) {
            $this->assertNull(DocumentosPrivados::ruta($malo), (string) $malo);
        }
    }

    public function testWordSeDescargaYPdfSeAbre(): void
    {
        $this->crear(WRITEPATH, 'uploads/documents/prueba.docx');
        $this->crear(WRITEPATH, 'uploads/documents/prueba.pdf');

        $docx = DocumentosPrivados::entregar('uploads/documents/prueba.docx', new Response(config('App')));
        $this->assertStringStartsWith('attachment;', $docx->getHeaderLine('Content-Disposition'));

        $pdf = DocumentosPrivados::entregar('uploads/documents/prueba.pdf', new Response(config('App')));
        $this->assertStringStartsWith('application/pdf', $pdf->getHeaderLine('Content-Type'));
        $this->assertStringStartsWith('inline;', $pdf->getHeaderLine('Content-Disposition'));
    }
}
