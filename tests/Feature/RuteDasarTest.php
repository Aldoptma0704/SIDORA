<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Rute dasar: pengalihan root, /home, urutan rute bulk-destroy, dan rute /storage.
 */
class RuteDasarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_root_mengarahkan_tamu_ke_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public static function peran(): array
    {
        return [['admin'], ['pegawai'], ['pimpinan']];
    }

    #[DataProvider('peran')]
    public function test_root_mengarahkan_user_ke_dashboard_perannya(string $role): void
    {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)->get('/')->assertRedirect("/{$role}/dashboard");
    }

    public function test_home_untuk_tamu_tidak_error(): void
    {
        $this->get('/home')->assertRedirect();
    }

    public function test_bulk_destroy_user_dengan_method_post_menuju_action_yang_benar(): void
    {
        $route = app('router')->getRoutes()->match(
            Request::create('/admin/users/bulk-destroy', 'POST')
        );

        $this->assertSame('bulkDestroy', $route->getActionMethod());
    }

    public function test_bulk_destroy_user_dengan_method_delete_menuju_action_yang_benar(): void
    {
        $route = app('router')->getRoutes()->match(
            Request::create('/admin/users/bulk-destroy', 'DELETE')
        );

        $this->assertSame('bulkDestroy', $route->getActionMethod());
    }

    public static function pathBerbahaya(): array
    {
        return [
            'traversal ke .env'      => ['..%2F.env'],
            'traversal ganda'        => ['..%2F..%2Fconfig%2Fapp.php'],
            'traversal dengan folder' => ['signatures%2F..%2F..%2F..%2F.env'],
            'null byte'              => ['file.txt%00.php'],
        ];
    }

    #[DataProvider('pathBerbahaya')]
    public function test_rute_storage_menolak_path_berbahaya(string $path): void
    {
        $status = $this->get('/storage/' . $path)->status();

        $this->assertContains($status, [403, 404]);
    }

    public function test_rute_storage_melayani_file_yang_ada(): void
    {
        $user = User::factory()->create();
        $dir  = storage_path('app/public/_phpunit');

        File::ensureDirectoryExists($dir);
        file_put_contents($dir . '/halo.txt', 'halo');

        try {
            $this->actingAs($user)->get('/storage/_phpunit/halo.txt')->assertOk();
        } finally {
            File::deleteDirectory($dir);
        }
    }

    public function test_rute_storage_mengembalikan_404_untuk_file_yang_tidak_ada(): void
    {
        $this->get('/storage/tidak-ada/file.png')->assertNotFound();
    }
}