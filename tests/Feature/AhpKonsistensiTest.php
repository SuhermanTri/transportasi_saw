<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AhpController;
use App\Models\Kriteria;
use App\Models\PerbandinganKriteria;
use App\Services\AhpService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Uji penolakan bobot AHP bila CR > 0,10 (BB-06 dan BB-07).
 * Memakai SQLite in-memory dengan dua tabel yang dibutuhkan AhpService saja.
 */
class AhpKonsistensiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('kriteria', function (Blueprint $t) {
            $t->increments('id_kriteria');
            $t->string('nama_kriteria');
            $t->string('jenis');
            $t->float('bobot')->nullable();
        });
        Schema::create('perbandingan_kriteria', function (Blueprint $t) {
            $t->increments('id_perbandingan');
            $t->unsignedInteger('kriteria1');
            $t->unsignedInteger('kriteria2');
            $t->float('nilai');
        });

        foreach (['Jabatan', 'Urgensi', 'Gage Kendaraan'] as $nama) {
            Kriteria::create(['nama_kriteria' => $nama, 'jenis' => 'benefit']);
        }
    }

    private function isiMatriks(float $a12, float $a13, float $a23): void
    {
        foreach ([[1, 2, $a12], [1, 3, $a13], [2, 3, $a23]] as [$k1, $k2, $v]) {
            PerbandinganKriteria::updateOrCreate(['kriteria1' => $k1, 'kriteria2' => $k2], ['nilai' => $v]);
        }
    }

    private function bobot(): array
    {
        return Kriteria::orderBy('id_kriteria')->pluck('bobot')->map(fn ($b) => round((float) $b, 4))->all();
    }

    public function test_bb06_matriks_konsisten_bobot_disimpan(): void
    {
        $this->isiMatriks(3, 5, 3);
        $ahp   = app(AhpService::class);
        $hasil = $ahp->hitung();

        $this->assertSame([null, null, null], Kriteria::orderBy('id_kriteria')->pluck('bobot')->all(), 'hitung() tidak boleh menyimpan');
        $this->assertEqualsWithDelta(0.0477, $hasil['cr'], 0.0001);
        $this->assertTrue($ahp->simpanBobot($hasil));
        $this->assertSame([0.6333, 0.2605, 0.1062], $this->bobot());
    }

    public function test_bb07_matriks_tidak_konsisten_ditolak_bobot_lama_tetap(): void
    {
        $ahp = app(AhpService::class);
        $this->isiMatriks(3, 5, 3);
        $ahp->simpanBobot($ahp->hitung());

        $this->isiMatriks(5, 1 / 3, 5);
        $hasil = $ahp->hitung();

        $this->assertEqualsWithDelta(2.1627, $hasil['cr'], 0.0001);
        $this->assertFalse($hasil['consistent']);
        $this->assertFalse($ahp->simpanBobot($hasil));
        $this->assertSame([0.6333, 0.2605, 0.1062], $this->bobot(), 'bobot lama harus tetap');
    }

    public function test_bb07_tombol_hitung_menampilkan_pesan_penolakan(): void
    {
        $ahp = app(AhpService::class);
        $this->isiMatriks(3, 5, 3);
        $ahp->simpanBobot($ahp->hitung());
        $this->isiMatriks(5, 1 / 3, 5);

        $resp = app(AhpController::class)->hitung();

        $this->assertStringContainsString('tidak konsisten (CR = 2,1627 > 0,10)', session('error'));
        $this->assertNull(session('success'));
        $this->assertSame([0.6333, 0.2605, 0.1062], $this->bobot());
        $this->assertTrue($resp->isRedirect());
    }

    public function test_batas_cr_tepat_di_bawah_0_10_tetap_disimpan(): void
    {
        // Matriks 1; 3; 3 (contoh proposal) → CR = 0
        $this->isiMatriks(1, 3, 3);
        $ahp = app(AhpService::class);
        $this->assertTrue($ahp->simpanBobot($ahp->hitung()));
        $this->assertSame([0.4286, 0.4286, 0.1429], $this->bobot());
    }
}
