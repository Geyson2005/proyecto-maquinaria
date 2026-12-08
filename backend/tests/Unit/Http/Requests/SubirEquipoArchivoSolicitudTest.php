<?php

namespace Tests\Unit\Http\Requests;

use App\Http\Requests\Equipment\SubirArchivoEquipoSolicitud;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ValidaReglasSolicitudes;
use Tests\TestCase;

#[CoversClass(SubirArchivoEquipoSolicitud::class)]
class SubirEquipoArchivoSolicitudTest extends TestCase
{
    use ValidaReglasSolicitudes;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'maquinaria.archivos.max_kb' => 5120,
            'maquinaria.archivos.mimes' => ['jpg', 'jpeg', 'png', 'webp', 'pdf'],
        ]);
    }

    #[DataProvider('archivos')]
    public function test_ca067_ca068_valida_el_formato_y_el_tamano_del_adjunto(string $nombre, int $kb, string $mime, array $esperados): void
    {
        $datos = ['file' => UploadedFile::fake()->create($nombre, $kb, $mime)];

        $this->assertEqualsCanonicalizing($esperados, $this->camposInvalidos(SubirArchivoEquipoSolicitud::class, $datos));
    }

    public static function archivos(): array
    {
        return [
            'fotografía jpg' => ['foto.jpg', 200, 'image/jpeg', []],
            'fotografía png' => ['foto.png', 200, 'image/png', []],
            'fotografía webp' => ['foto.webp', 200, 'image/webp', []],
            'documento pdf' => ['manual.pdf', 300, 'application/pdf', []],
            'justo en el límite de tamaño' => ['limite.pdf', 5120, 'application/pdf', []],
            'supera el tamaño máximo' => ['grande.pdf', 6000, 'application/pdf', ['file']],
            'ejecutable' => ['virus.exe', 100, 'application/x-msdownload', ['file']],
            'texto plano' => ['notas.txt', 10, 'text/plain', ['file']],
        ];
    }

    public function test_ca068_el_archivo_es_obligatorio(): void
    {
        $this->assertEqualsCanonicalizing(['file'], $this->camposInvalidos(SubirArchivoEquipoSolicitud::class, []));
    }
}
