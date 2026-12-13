<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 *
 * Perilaku RoleMiddleware:
 *  - belum login        -> redirect ke route 'login'
 *  - login, peran salah -> abort(403)
 */
class RbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Cegah error "Vite manifest not found" bila aset belum di-build.
        $this->withoutVite();
    }

    public static function halamanTerlindungi(): array
    {
        return [
            'dashboard admin'    => ['/admin/dashboard'],
            'daftar user admin'  => ['/admin/users'],
            'laporan surat'      => ['/admin/laporan-surat'],
            'surat masuk admin'  => ['/admin/surat/masuk'],
            'dashboard pegawai'  => ['/pegawai/dashboard'],
            'daftar surat'       => ['/pegawai/surat'],
            'status surat'       => ['/pegawai/status-surat'],
            'dashboard pimpinan' => ['/pimpinan/dashboard'],
            'disposisi pimpinan' => ['/pimpinan/disposisi'],
            'surat masuk pimpinan' => ['/pimpinan/surat-masuk'],
            'profil'             => ['/profile'],
        ];
    }

    #[DataProvider('halamanTerlindungi')]
    public function test_tamu_diarahkan_ke_login(string $url): void
    {
        $this->get($url)->assertRedirect(route('login'));
    }

    public static function dashboardPerPeran(): array
    {
        return [
            'admin'    => ['admin', '/admin/dashboard'],
            'pegawai'  => ['pegawai', '/pegawai/dashboard'],
            'pimpinan' => ['pimpinan', '/pimpinan/dashboard'],
        ];
    }

    #[DataProvider('dashboardPerPeran')]
    public function test_peran_sendiri_bisa_membuka_dashboardnya(string $role, string $url): void
    {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)->get($url)->assertOk();
    }

    public static function aksesTerlarang(): array
    {
        return [
            // pegawai
            'pegawai -> dashboard admin'       => ['pegawai', 'GET',  '/admin/dashboard'],
            'pegawai -> daftar user'           => ['pegawai', 'GET',  '/admin/users'],
            'pegawai -> buat user'             => ['pegawai', 'POST', '/admin/users'],
            'pegawai -> generate nomor'        => ['pegawai', 'POST', '/admin/surat/1/generate-nomor'],
            'pegawai -> dashboard pimpinan'    => ['pegawai', 'GET',  '/pimpinan/dashboard'],
            'pegawai -> setujui surat'         => ['pegawai', 'POST', '/pimpinan/surat/1/setujui'],
            'pegawai -> tolak surat'           => ['pegawai', 'POST', '/pimpinan/surat/1/tolak'],

            // pimpinan
            'pimpinan -> dashboard admin'      => ['pimpinan', 'GET',  '/admin/dashboard'],
            'pimpinan -> generate nomor'       => ['pimpinan', 'POST', '/admin/surat/1/generate-nomor'],
            'pimpinan -> dashboard pegawai'    => ['pimpinan', 'GET',  '/pegawai/dashboard'],
            'pimpinan -> buat surat pegawai'   => ['pimpinan', 'POST', '/pegawai/surat'],

            // admin
            'admin -> dashboard pegawai'       => ['admin', 'GET',  '/pegawai/dashboard'],
            'admin -> dashboard pimpinan'      => ['admin', 'GET',  '/pimpinan/dashboard'],
            'admin -> setujui surat'           => ['admin', 'POST', '/pimpinan/surat/1/setujui'],
            'admin -> buat surat pegawai'      => ['admin', 'POST', '/pegawai/surat'],
        ];
    }

    #[DataProvider('aksesTerlarang')]
    public function test_peran_yang_salah_ditolak_403(string $role, string $method, string $url): void
    {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)->call($method, $url)->assertForbidden();
    }

    public function test_tamu_tidak_bisa_memanggil_aksi_mutasi(): void
    {
        $this->post('/pimpinan/surat/1/setujui')->assertRedirect(route('login'));
        $this->post('/admin/surat/1/generate-nomor')->assertRedirect(route('login'));
    }
}