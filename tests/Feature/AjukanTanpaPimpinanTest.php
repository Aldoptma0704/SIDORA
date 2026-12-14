<?php

namespace Tests\Feature;

use App\Models\Surat;
use App\Models\SuratPenandatangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatSurat;
use Tests\TestCase;

/**
 * Surat yang hanya ditandatangani pembuatnya sendiri tidak punya pimpinan yang perlu
 * menyetujui. Aturannya: langsung 'disetujui' dan diteruskan ke Admin untuk penomoran.
 * Surat tanpa penandatangan sama sekali tidak boleh diajukan.
 */
class AjukanTanpaPimpinanTest extends TestCase
{
    use MembuatSurat, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function suratTtdSendiri(User $pembuat): Surat
    {
        $surat = Surat::factory()->create(['user_id' => $pembuat->id, 'jenis' => 'keluar', 'status' => 'draft']);

        SuratPenandatangan::create([
            'surat_id' => $surat->id,
            'user_id' => $pembuat->id,
            'peran' => 'pembuat',
            'urutan' => 1,
            'jabatan' => $pembuat->position,
            'nama' => $pembuat->name,
            'status' => 'ditandatangani',
            'signed_at' => now(),
        ]);

        return $surat;
    }

    public function test_pegawai_surat_ttd_sendiri_langsung_disetujui_dan_ke_admin(): void
    {
        $pegawai = $this->buatPegawai();
        $surat = $this->suratTtdSendiri($pegawai);

        $this->actingAs($pegawai)
            ->post(route('pegawai.surat.ajukan'), ['ids' => [$surat->id]])
            ->assertRedirect(route('pegawai.surat.status'));

        $surat->refresh();
        $this->assertSame('disetujui', $surat->status);
        $this->assertTrue((bool) $surat->perlu_disposisi_admin);
        $this->assertNull($surat->disposisi_user_id);
        $this->assertNotNull($surat->signed_at);
    }

    public function test_surat_ttd_sendiri_yang_diajukan_bisa_diberi_nomor_admin(): void
    {
        $pegawai = $this->buatPegawai();
        $admin = $this->buatAdmin();
        $surat = $this->suratTtdSendiri($pegawai);

        $this->actingAs($pegawai)->post(route('pegawai.surat.ajukan'), ['ids' => [$surat->id]]);

        $this->actingAs($admin)->post(route('admin.surat.generate-nomor', $surat->id), [
            'kode_klasifikasi' => '000',
            'nomor_urut' => '1',
            'kode_unit' => 'X',
            'bulan' => '1',
            'tahun' => 2026,
        ]);

        $this->assertSame('000/0001/X/01/2026', $surat->fresh()->nomor_surat);
    }

    public function test_pegawai_surat_tanpa_penandatangan_tidak_bisa_diajukan(): void
    {
        $pegawai = $this->buatPegawai();
        $surat = $this->buatSuratDenganRantai($pegawai, []);

        $this->actingAs($pegawai)
            ->post(route('pegawai.surat.ajukan'), ['ids' => [$surat->id]])
            ->assertSessionHas('error');

        $this->assertSame('draft', $surat->fresh()->status);
    }

    public function test_pimpinan_surat_balasan_ttd_sendiri_langsung_disetujui(): void
    {
        $pimpinan = $this->buatPimpinan('Perencanaan');
        $surat = $this->suratTtdSendiri($pimpinan);

        $this->actingAs($pimpinan)
            ->post(route('pimpinan.surat.ajukan'), ['ids' => [$surat->id]])
            ->assertRedirect(route('pimpinan.status-surat'));

        $surat->refresh();
        $this->assertSame('disetujui', $surat->status);
        $this->assertTrue((bool) $surat->perlu_disposisi_admin);
    }

    public function test_pimpinan_surat_tanpa_penandatangan_tidak_bisa_diajukan(): void
    {
        $pimpinan = $this->buatPimpinan('Perencanaan');
        $surat = $this->buatSuratDenganRantai($pimpinan, []);

        $this->actingAs($pimpinan)
            ->post(route('pimpinan.surat.ajukan'), ['ids' => [$surat->id]])
            ->assertSessionHas('error');

        $this->assertSame('draft', $surat->fresh()->status);
    }
}
