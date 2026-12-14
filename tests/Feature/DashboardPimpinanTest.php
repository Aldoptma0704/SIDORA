<?php

namespace Tests\Feature;

use App\Models\Surat;
use App\Models\SuratPenandatangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatSurat;
use Tests\TestCase;

/**
 * Angka-angka di dashboard pimpinan harus menghitung data milik pimpinan itu saja.
 */
class DashboardPimpinanTest extends TestCase
{
    use MembuatSurat, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function tandatangani(User $pimpinan, Surat $surat, string $peran = 'pimpinan'): void
    {
        SuratPenandatangan::create([
            'surat_id' => $surat->id,
            'user_id' => $pimpinan->id,
            'peran' => $peran,
            'urutan' => 1,
            'jabatan' => $pimpinan->position,
            'nama' => $pimpinan->name,
            'status' => 'ditandatangani',
            'signed_at' => now(),
        ]);
    }

    public function test_jumlah_disetujui_hanya_menghitung_surat_yang_ditandatangani_pimpinan_ini(): void
    {
        $pegawai = $this->buatPegawai();
        $p1 = $this->buatPimpinan('Perencanaan');
        $p2 = $this->buatPimpinan('Pelatihan');

        $a = Surat::factory()->disetujui()->create(['user_id' => $pegawai->id]);
        $b = Surat::factory()->disetujui()->create(['user_id' => $pegawai->id]);
        $c = Surat::factory()->disetujui()->create(['user_id' => $pegawai->id]);
        $this->tandatangani($p1, $a);
        $this->tandatangani($p2, $b);
        $this->tandatangani($p2, $c);

        $this->actingAs($p1)->get(route('pimpinan.dashboard'))
            ->assertOk()
            ->assertViewHas('countDisetujui', 1);

        $this->actingAs($p2)->get(route('pimpinan.dashboard'))
            ->assertViewHas('countDisetujui', 2);
    }

    public function test_jumlah_disetujui_nol_walau_surat_lain_sudah_disetujui(): void
    {
        $p1 = $this->buatPimpinan('Perencanaan');
        Surat::factory()->disetujui()->count(3)->create();

        $this->actingAs($p1)->get(route('pimpinan.dashboard'))
            ->assertViewHas('countDisetujui', 0);
    }

    public function test_tanda_tangan_pembuat_tidak_dihitung_sebagai_persetujuan(): void
    {
        $p1 = $this->buatPimpinan('Perencanaan');
        $surat = Surat::factory()->disetujui()->create(['user_id' => $p1->id]);
        $this->tandatangani($p1, $surat, 'pembuat');

        $this->actingAs($p1)->get(route('pimpinan.dashboard'))
            ->assertViewHas('countDisetujui', 0);
    }

    public function test_jumlah_menunggu_hanya_surat_yang_ditujukan_ke_pimpinan_ini(): void
    {
        $pegawai = $this->buatPegawai();
        $p1 = $this->buatPimpinan('Perencanaan');
        $p2 = $this->buatPimpinan('Pelatihan');
        $this->buatSuratDenganRantai($pegawai, [$p1], 'menunggu');
        $this->buatSuratDenganRantai($pegawai, [$p2], 'menunggu');

        $this->actingAs($p1)->get(route('pimpinan.dashboard'))
            ->assertViewHas('countMenunggu', 1);
    }

    public function test_jumlah_surat_masuk_hanya_yang_untuk_atau_diunggah_pimpinan_ini(): void
    {
        $p1 = $this->buatPimpinan('Perencanaan');
        $p2 = $this->buatPimpinan('Pelatihan');

        Surat::factory()->masuk()->create(['disposisi_user_id' => $p1->id, 'status' => 'dikirim']);
        Surat::factory()->masuk()->create(['user_id' => $p1->id]);
        Surat::factory()->masuk()->create(['disposisi_user_id' => $p2->id, 'status' => 'dikirim']);

        $this->actingAs($p1)->get(route('pimpinan.dashboard'))
            ->assertViewHas('countSuratMasuk', 2);
    }
}
