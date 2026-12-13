<?php

namespace Tests\Feature;

use App\Models\Surat;
use App\Models\SuratPenandatangan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatSurat;
use Tests\TestCase;

/**
 * S-05 sampai S-09: ajukan, setujui berjenjang, dan tolak.
 * Hanya jalur normal. Kasus penyalahgunaan ada di KeamananSuratTest.
 */
class AlurPersetujuanTest extends TestCase
{
    use RefreshDatabase, MembuatSurat;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_ajukan_mengubah_draft_menjadi_menunggu_dan_menunjuk_pimpinan_pertama(): void
    {
        $pegawai = $this->buatPegawai();
        $p1 = $this->buatPimpinan('Perencanaan');
        $p2 = $this->buatPimpinan('Pelatihan');
        $surat = $this->buatSuratDenganRantai($pegawai, [$p1, $p2]);

        $this->actingAs($pegawai)
            ->post(route('pegawai.surat.ajukan'), ['ids' => [$surat->id]])
            ->assertRedirect(route('pegawai.surat.status'));

        $surat->refresh();
        $this->assertSame('menunggu', $surat->status);
        $this->assertEquals($p1->id, $surat->disposisi_user_id);
    }

    public function test_ajukan_mencocokkan_pimpinan_dari_jabatan_bila_user_id_kosong(): void
    {
        $pegawai = $this->buatPegawai();
        $p1 = $this->buatPimpinan('Perencanaan');

        $surat = Surat::factory()->create(['user_id' => $pegawai->id, 'status' => 'draft']);
        SuratPenandatangan::create([
            'surat_id' => $surat->id,
            'user_id'  => null,
            'peran'    => 'pimpinan',
            'urutan'   => 1,
            'jabatan'  => 'Kepala Bidang Perencanaan',
            'nama'     => 'Pejabat',
            'status'   => 'menunggu',
        ]);

        $this->actingAs($pegawai)->post(route('pegawai.surat.ajukan'), ['ids' => [$surat->id]]);

        $this->assertEquals($p1->id, $surat->fresh()->disposisi_user_id);
    }

    public function test_ajukan_mengabaikan_surat_milik_orang_lain(): void
    {
        $pemilik = $this->buatPegawai('A');
        $lain = $this->buatPegawai('B');
        $p1 = $this->buatPimpinan('Perencanaan');
        $surat = $this->buatSuratDenganRantai($pemilik, [$p1]);

        $this->actingAs($lain)->post(route('pegawai.surat.ajukan'), ['ids' => [$surat->id]]);

        $this->assertSame('draft', $surat->fresh()->status);
    }

    public function test_ajukan_mewajibkan_ids(): void
    {
        $pegawai = $this->buatPegawai();

        $this->actingAs($pegawai)
            ->post(route('pegawai.surat.ajukan'), [])
            ->assertSessionHasErrors('ids');
    }

    public function test_persetujuan_pertama_meneruskan_surat_ke_pimpinan_berikutnya(): void
    {
        $pegawai = $this->buatPegawai();
        $p1 = $this->buatPimpinan('Perencanaan');
        $p2 = $this->buatPimpinan('Pelatihan');
        $surat = $this->buatSuratDenganRantai($pegawai, [$p1, $p2], 'menunggu');

        $this->actingAs($p1)
            ->post(route('pimpinan.surat.setujui', $surat->id))
            ->assertRedirect(route('pimpinan.dashboard'));

        $surat->refresh();
        $this->assertSame('menunggu', $surat->status);
        $this->assertEquals($p2->id, $surat->disposisi_user_id);
        $this->assertEquals($p1->id, $surat->pengirim_id);

        $this->assertDatabaseHas('surat_penandatangan', [
            'surat_id' => $surat->id, 'user_id' => $p1->id, 'status' => 'ditandatangani',
        ]);
        $this->assertDatabaseHas('surat_penandatangan', [
            'surat_id' => $surat->id, 'user_id' => $p2->id, 'status' => 'menunggu',
        ]);
    }

    public function test_pimpinan_terakhir_menyetujui_surat_menjadi_disetujui_dan_ke_admin(): void
    {
        $pegawai = $this->buatPegawai();
        $p1 = $this->buatPimpinan('Perencanaan');
        $p2 = $this->buatPimpinan('Pelatihan');
        $surat = $this->buatSuratDenganRantai($pegawai, [$p1, $p2], 'menunggu');

        $this->actingAs($p1)->post(route('pimpinan.surat.setujui', $surat->id));
        $this->actingAs($p2)->post(route('pimpinan.surat.setujui', $surat->id));

        $surat->refresh();
        $this->assertSame('disetujui', $surat->status);
        $this->assertTrue((bool) $surat->perlu_disposisi_admin);
        $this->assertNotNull($surat->signed_at);
        $this->assertNull($surat->disposisi_user_id);
    }

    public function test_surat_dengan_satu_pimpinan_langsung_disetujui(): void
    {
        $pegawai = $this->buatPegawai();
        $p1 = $this->buatPimpinan('Perencanaan');
        $surat = $this->buatSuratDenganRantai($pegawai, [$p1], 'menunggu');

        $this->actingAs($p1)->post(route('pimpinan.surat.setujui', $surat->id));

        $this->assertSame('disetujui', $surat->fresh()->status);
    }

    public function test_catatan_disposisi_tersimpan_saat_menyetujui(): void
    {
        $pegawai = $this->buatPegawai();
        $p1 = $this->buatPimpinan('Perencanaan');
        $surat = $this->buatSuratDenganRantai($pegawai, [$p1], 'menunggu');

        $this->actingAs($p1)->post(route('pimpinan.surat.setujui', $surat->id), [
            'disposisi' => 'Segera ditindaklanjuti',
        ]);

        $this->assertSame('Segera ditindaklanjuti', $surat->fresh()->disposisi);
    }

    public function test_penolakan_tanpa_alasan_ditolak_validasi(): void
    {
        $pegawai = $this->buatPegawai();
        $p1 = $this->buatPimpinan('Perencanaan');
        $surat = $this->buatSuratDenganRantai($pegawai, [$p1], 'menunggu');

        $this->actingAs($p1)
            ->post(route('pimpinan.surat.tolak', $surat->id), ['alasan_penolakan' => ''])
            ->assertSessionHasErrors('alasan_penolakan');

        $this->assertSame('menunggu', $surat->fresh()->status);
    }

    public function test_alasan_penolakan_lebih_dari_255_karakter_ditolak(): void
    {
        $pegawai = $this->buatPegawai();
        $p1 = $this->buatPimpinan('Perencanaan');
        $surat = $this->buatSuratDenganRantai($pegawai, [$p1], 'menunggu');

        $this->actingAs($p1)
            ->post(route('pimpinan.surat.tolak', $surat->id), ['alasan_penolakan' => str_repeat('a', 256)])
            ->assertSessionHasErrors('alasan_penolakan');
    }

    public function test_penolakan_dengan_alasan_mengubah_status_dan_menyimpan_catatan(): void
    {
        $pegawai = $this->buatPegawai();
        $p1 = $this->buatPimpinan('Perencanaan');
        $surat = $this->buatSuratDenganRantai($pegawai, [$p1], 'menunggu');

        $this->actingAs($p1)->post(route('pimpinan.surat.tolak', $surat->id), [
            'alasan_penolakan' => 'Perbaiki lampiran',
        ]);

        $surat->refresh();
        $this->assertSame('ditolak', $surat->status);
        $this->assertSame('Perbaiki lampiran', $surat->alasan_penolakan);
        $this->assertNull($surat->disposisi_user_id);
        $this->assertEquals($p1->id, $surat->pengirim_id);

        $this->assertDatabaseHas('surat_penandatangan', [
            'surat_id' => $surat->id, 'user_id' => $p1->id,
            'status' => 'ditolak', 'catatan' => 'Perbaiki lampiran',
        ]);
    }

    public function test_pimpinan_kedua_menolak_setelah_pimpinan_pertama_menyetujui(): void
    {
        $pegawai = $this->buatPegawai();
        $p1 = $this->buatPimpinan('Perencanaan');
        $p2 = $this->buatPimpinan('Pelatihan');
        $surat = $this->buatSuratDenganRantai($pegawai, [$p1, $p2], 'menunggu');

        $this->actingAs($p1)->post(route('pimpinan.surat.setujui', $surat->id));
        $this->actingAs($p2)->post(route('pimpinan.surat.tolak', $surat->id), ['alasan_penolakan' => 'Revisi']);

        $this->assertSame('ditolak', $surat->fresh()->status);
        // Tanda tangan pimpinan pertama tetap tercatat
        $this->assertDatabaseHas('surat_penandatangan', [
            'surat_id' => $surat->id, 'user_id' => $p1->id, 'status' => 'ditandatangani',
        ]);
    }
}