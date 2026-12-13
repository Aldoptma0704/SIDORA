<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migration Keamanan (Security Hardening)
 *
 * Tujuan:
 * 1. Menambah INDEX pada kolom yang sering di-query untuk mencegah serangan DoS via slow query
 * 2. Menambah Foreign Key Constraint pada tabel `disposis` yang sebelumnya tidak ada
 *    — tanpa FK, hacker/bug bisa membuat record disposisi yang merujuk surat/user yang tidak ada
 * 3. Memastikan integritas referensial database (mencegah orphan records)
 */
return new class extends Migration
{
    public function up(): void
    {
        // ========== INDEX pada tabel surats ==========
        // Index mencegah full-table-scan yang bisa memperlambat sistem jika ada banyak request serentak
        Schema::table('surats', function (Blueprint $table) {
            // Index untuk query filter berdasarkan status surat (pending/disetujui/ditolak)
            if (! $this->hasIndex('surats', 'surats_status_index')) {
                $table->index('status', 'surats_status_index');
            }
            // Index untuk query filter berdasarkan jenis surat (masuk/keluar)
            if (! $this->hasIndex('surats', 'surats_jenis_index')) {
                $table->index('jenis', 'surats_jenis_index');
            }
            // Index untuk query disposisi — sering diquery di dashboard pimpinan
            if (! $this->hasIndex('surats', 'surats_disposisi_user_id_index')) {
                $table->index('disposisi_user_id', 'surats_disposisi_user_id_index');
            }
        });

        // ========== FOREIGN KEY CONSTRAINT pada tabel disposis ==========
        // Sebelumnya tabel ini hanya pakai unsignedBigInteger tanpa FK — berbahaya!
        // Dengan FK: database secara otomatis menolak record yang merujuk surat/user yang tidak ada
        Schema::table('disposis', function (Blueprint $table) {
            // Cek apakah FK sudah ada sebelum menambahkan (agar migration aman dijalankan ulang)
            if (! $this->hasForeignKey('disposis', 'disposis_surat_id_foreign')) {
                $table->foreign('surat_id')
                    ->references('id')
                    ->on('surats')
                    ->onDelete('cascade');   // Hapus disposisi jika suratnya dihapus
            }

            if (! $this->hasForeignKey('disposis', 'disposis_pimpinan_id_foreign')) {
                $table->foreign('pimpinan_id')
                    ->references('id')
                    ->on('users')
                    ->onDelete('cascade');   // Hapus disposisi jika user pimpinan dihapus
            }
        });
    }

    public function down(): void
    {
        Schema::table('disposis', function (Blueprint $table) {
            $table->dropForeign(['surat_id']);
            $table->dropForeign(['pimpinan_id']);
        });

        Schema::table('surats', function (Blueprint $table) {
            $table->dropIndex('surats_status_index');
            $table->dropIndex('surats_jenis_index');
            $table->dropIndex('surats_disposisi_user_id_index');
        });
    }

    /**
     * Helper: cek apakah index sudah ada (mencegah error duplikat)
     */
    private function hasIndex(string $table, string $indexName): bool
    {
        $indexes = DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName]);

        return count($indexes) > 0;
    }

    /**
     * Helper: cek apakah foreign key sudah ada
     */
    private function hasForeignKey(string $table, string $fkName): bool
    {
        $fks = DB::select(
            "SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
             WHERE TABLE_SCHEMA = DATABASE()
             AND TABLE_NAME = ?
             AND CONSTRAINT_TYPE = 'FOREIGN KEY'
             AND CONSTRAINT_NAME = ?",
            [$table, $fkName]
        );

        return count($fks) > 0;
    }
};
