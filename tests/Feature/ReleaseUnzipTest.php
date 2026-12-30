<?php

namespace Tests\Feature;

use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;
use ZipArchive;

/** deploy/unzip.php dijalankan apa adanya di folder tiruan server (30 Des 2026: halaman lama yang tertinggal membuat /panel error 500). */
class ReleaseUnzipTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/kira-unzip-'.bin2hex(random_bytes(6));
        $this->put('.env', "DEPLOY_TOKEN=token-uji\n");
        $this->put('public/_unzip.php', file_get_contents(dirname(__DIR__, 2).'/deploy/unzip.php'));
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_code_files_missing_from_the_release_are_removed(): void
    {
        $this->put('app/Filament/Pages/Siswa.php', 'lama');
        $this->put('resources/views/lama/halaman.blade.php', 'lama');
        $this->put('app/Models/User.php', 'lama');
        $this->release(['app/Models/User.php' => 'baru', 'resources/views/baru.blade.php' => 'baru']);

        $this->assertTrue($this->unzip('token-uji')['ok']);

        $this->assertFileDoesNotExist($this->root.'/app/Filament/Pages/Siswa.php');
        $this->assertFileDoesNotExist($this->root.'/resources/views/lama/halaman.blade.php');
        $this->assertStringEqualsFile($this->root.'/app/Models/User.php', 'baru');
        $this->assertFileExists($this->root.'/resources/views/baru.blade.php');
    }

    public function test_server_data_is_never_removed(): void
    {
        $keep = ['storage/app/public/foto.php', 'public/lain.php', 'vendor/paket/a.php', 'app/catatan.txt', 'config/khusus.php'];
        foreach ($keep as $path) {
            $this->put($path, 'data');
        }
        // Rilis tanpa folder config: folder itu tidak disentuh.
        $this->release(['app/Models/User.php' => 'baru']);

        $this->unzip('token-uji');

        foreach (['.env', ...$keep] as $path) {
            $this->assertFileExists($this->root.'/'.$path);
        }
    }

    public function test_nothing_is_touched_without_the_right_token(): void
    {
        $this->put('app/Lama.php', 'lama');
        $this->release(['app/Baru.php' => 'baru']);

        $this->unzip('salah');

        $this->assertFileExists($this->root.'/app/Lama.php');
        $this->assertFileExists($this->root.'/release.zip');
        $this->assertFileDoesNotExist($this->root.'/app/Baru.php');
    }

    private function put(string $path, string $content): void
    {
        (new Filesystem)->ensureDirectoryExists(dirname($this->root.'/'.$path));
        file_put_contents($this->root.'/'.$path, $content);
    }

    /** @param array<string, string> $files */
    private function release(array $files): void
    {
        $zip = new ZipArchive;
        $zip->open($this->root.'/release.zip', ZipArchive::CREATE);
        foreach ($files as $path => $content) {
            $zip->addFromString($path, $content);
        }
        $zip->close();
    }

    private function unzip(string $token): ?array
    {
        $code = '$_SERVER["REQUEST_METHOD"] = "POST"; $_SERVER["HTTP_X_DEPLOY_TOKEN"] = $argv[1]; require $argv[2];';
        $process = new Process([PHP_BINARY, '-r', $code, '--', $token, $this->root.'/public/_unzip.php']);
        $process->mustRun();

        return json_decode($process->getOutput(), true);
    }
}
