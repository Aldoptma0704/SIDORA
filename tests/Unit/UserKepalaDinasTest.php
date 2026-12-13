<?php

namespace Tests\Unit;

use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserKepalaDinasTest extends TestCase
{
    public static function kasus(): array
    {
        return [
            'position kepala dinas'            => ['pimpinan', null, 'Kepala Dinas Tenaga Kerja', true],
            'bagian kepala dinas'              => ['pimpinan', 'Kepala Dinas', null, true],
            'singkatan kadis'                  => ['pimpinan', null, 'Kadis Disnaker', true],
            'huruf besar semua'                => ['pimpinan', null, 'KEPALA DINAS', true],
            'kepala bidang bukan kepala dinas' => ['pimpinan', 'Bidang Perencanaan', 'Kepala Bidang Perencanaan', false],
            'position dan bagian kosong'       => ['pimpinan', null, null, false],
            'pegawai berjabatan kepala dinas'  => ['pegawai', null, 'Kepala Dinas', false],
            'admin berjabatan kepala dinas'    => ['admin', 'Kepala Dinas', 'Kepala Dinas', false],
        ];
    }

    #[DataProvider('kasus')]
    public function test_is_kepala_dinas(string $role, ?string $bagian, ?string $position, bool $expected): void
    {
        $user = new User([
            'role'     => $role,
            'bagian'   => $bagian,
            'position' => $position,
        ]);

        $this->assertSame($expected, $user->isKepalaDinas());
    }
}