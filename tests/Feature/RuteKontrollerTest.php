<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Setiap rute yang menunjuk ke controller harus menunjuk ke method yang benar-benar ada.
 * Tes ini menangkap rute "yatim" yang baru ketahuan saat diklik pengguna (error 500).
 */
class RuteKontrollerTest extends TestCase
{
    public function test_semua_rute_menunjuk_ke_method_controller_yang_ada(): void
    {
        $rusak = [];

        foreach (app('router')->getRoutes() as $route) {
            $uses = $route->getAction('uses');

            if (! is_string($uses) || ! str_contains($uses, '@')) {
                continue; // closure
            }

            [$class, $method] = explode('@', $uses);

            if (! class_exists($class) || ! method_exists($class, $method)) {
                $rusak[] = $route->methods()[0].' /'.ltrim($route->uri(), '/').'  ->  '.$uses;
            }
        }

        $this->assertSame(
            [],
            $rusak,
            "Rute menunjuk ke method yang tidak ada:\n".implode("\n", $rusak)
        );
    }
}
