<?php

namespace Tests\Concerns;

use App\Models\Surat;
use App\Models\SuratPenandatangan;
use App\Models\User;

/**
 * Helper untuk menyiapkan data surat dan rantai penandatangan di tes.
 */
trait MembuatSurat
{
    protected function buatAdmin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    protected function buatPegawai(string $nama = 'A'): User
    {
        return User::factory()->create(['role' => 'pegawai', 'name' => "Pegawai {$nama}"]);
    }

    /**
     * Pimpinan dengan jabatan dan bagian yang unik. Pakai kata yang tidak saling
     * mengandung (Perencanaan, Pelatihan, Penempatan, Pengawasan), karena SIDORA
     * mencocokkan jabatan dengan str_contains().
     */
    protected function buatPimpinan(string $nama): User
    {
        return User::factory()->create([
            'role'     => 'pimpinan',
            'name'     => "Pimpinan {$nama}",
            'position' => "Kepala Bidang {$nama}",
            'bagian'   => "Bidang {$nama}",
        ]);
    }

    /**
     * Buat surat keluar beserta rantai penandatangan pimpinan (urutan 1, 2, ...).
     * Bila $status = 'menunggu', surat langsung ditujukan ke pimpinan pertama.
     *
     * @param  User[]  $pimpinans
     */
    protected function buatSuratDenganRantai(User $pembuat, array $pimpinans, string $status = 'draft'): Surat
    {
        $pimpinans = array_values($pimpinans);

        $surat = Surat::factory()->create([
            'user_id' => $pembuat->id,
            'jenis'   => 'keluar',
            'status'  => $status,
        ]);

        foreach ($pimpinans as $i => $p) {
            SuratPenandatangan::create([
                'surat_id' => $surat->id,
                'user_id'  => $p->id,
                'peran'    => 'pimpinan',
                'urutan'   => $i + 1,
                'jabatan'  => $p->position,
                'nama'     => $p->name,
                'nip'      => $p->nip,
                'status'   => 'menunggu',
            ]);
        }

        if ($status === 'menunggu' && $pimpinans) {
            $surat->forceFill(['disposisi_user_id' => $pimpinans[0]->id])->save();
        }

        return $surat->fresh();
    }

    protected function dataSuratValid(array $override = []): array
    {
        return array_merge([
            'jenis'    => 'keluar',
            'judul'    => 'Undangan Rapat Koordinasi',
            'isi'      => '<p>Isi surat.</p>',
            'sifat'    => 'Biasa',
            'lampiran' => '-',
            'tujuan'   => 'Kepala Dinas',
            // Dipakai oleh update() saat daftar penandatangan tidak dikirim
            'penandatangan_jabatan' => 'Kepala Dinas',
            'penandatangan_nama'    => 'Nama Pejabat',
            'penandatangan_nip'     => '198001012005011001',
        ], $override);
    }
}