<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\BackupCheck;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BackupCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_backup_refuses_non_mysql_connection(): void
    {
        config(['database.default' => 'sqlite']);

        $this->artisan('db:backup')
            ->expectsOutputToContain('MySQL only')
            ->assertExitCode(1);
    }

    private function dump(string $name, string $sql): string
    {
        $dir = storage_path('app/backups');
        @mkdir($dir, 0750, true);
        $path = $dir.'/'.$name;
        file_put_contents($path, gzencode($sql));

        return $path;
    }

    private function goodSql(): string
    {
        return "-- MySQL dump\nCREATE TABLE `a` (id int);\nINSERT INTO a VALUES (1);\nCREATE TABLE `b` (id int);\n".implode("\n", array_map(fn () => '-- '.bin2hex(random_bytes(40)), range(1, 12)))."\n-- Dump completed on 2026-11-29\n";
    }

    public function test_inspect_accepts_complete_dump_and_rejects_bad_ones(): void
    {
        $good = $this->dump('db-2099-01-01_0000.sql.gz', $this->goodSql());
        $cut = $this->dump('db-2099-01-01_0001.sql.gz', str_replace('-- Dump completed on 2026-11-29', '', $this->goodSql()));
        $none = $this->dump('db-2099-01-01_0002.sql.gz', str_repeat("-- nothing here\n", 40));
        $junk = storage_path('app/backups/db-2099-01-01_0003.sql.gz');
        file_put_contents($junk, str_repeat('not gzip data ', 40));

        try {
            $r = BackupCheck::inspect($good);
            $this->assertTrue($r['ok']);
            $this->assertSame(2, $r['tables']);
            $this->assertFalse(BackupCheck::inspect($cut)['ok']);
            $this->assertFalse(BackupCheck::inspect($none)['ok']);
            $this->assertFalse(BackupCheck::inspect($junk)['ok']);
            $this->assertFalse(BackupCheck::inspect('/no/such/file')['ok']);
        } finally {
            @unlink($good); @unlink($cut); @unlink($none); @unlink($junk);
        }
    }

    public function test_verify_command_reports_result(): void
    {
        $good = $this->dump('db-2099-02-01_0000.sql.gz', $this->goodSql());
        try {
            $this->artisan('db:backup-verify', ['--file' => 'db-2099-02-01_0000.sql.gz'])
                ->expectsOutputToContain('Theek hai')->assertExitCode(0);
            $this->artisan('db:backup-verify', ['--file' => 'db-2099-02-01_9999.sql.gz'])->assertExitCode(1);
        } finally {
            @unlink($good);
        }
    }

    public function test_backups_page_lists_files_and_is_admin_only(): void
    {
        $good = $this->dump('db-2099-03-01_0000.sql.gz', $this->goodSql());
        $admin = User::forceCreate(['name' => 'A', 'email' => 'a@example.test', 'password' => bcrypt('x'), 'role' => 'admin', 'is_active' => 1]);
        $teacher = User::forceCreate(['name' => 'T', 'email' => 't@example.test', 'password' => bcrypt('x'), 'role' => 'teacher', 'is_active' => 1]);
        try {
            $this->get('/admin/backups')->assertRedirect('/login');
            $this->actingAs($teacher)->get('/admin/backups')->assertForbidden();
            $this->actingAs($admin)->get('/admin/backups')->assertOk()
                ->assertSee('db-2099-03-01_0000.sql.gz')->assertSee('2 tables')->assertSee('Restore kaise karein');
            $this->actingAs($admin)->get('/admin/backups/db-2099-03-01_0000.sql.gz')->assertOk();
            $this->actingAs($admin)->get('/admin/backups/db-2099-03-01_9999.sql.gz')->assertNotFound();
            $this->actingAs($admin)->get('/admin/backups/..%2F.env')->assertNotFound();
        } finally {
            @unlink($good);
        }
    }
}
