<?php

/**
 * Pembongkar rilis sekali pakai (tidak memakai Laravel, supaya bisa jalan di deploy pertama).
 *
 * GitHub Actions mengunggah release.zip ke akar folder aplikasi dan file ini ke public/_unzip.php,
 * lalu memanggilnya dengan header X-Deploy-Token. Token dibaca dari .env server.
 * Tanpa token yang cocok, file ini membalas 404. Setelah berhasil, zip dan file ini dihapus.
 */

declare(strict_types=1);

header('Content-Type: application/json');

$root = dirname(__DIR__);

$expected = '';
$envFile = $root.'/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        if (preg_match('/^\s*DEPLOY_TOKEN\s*=\s*(.*)$/', $line, $m)) {
            $expected = trim(trim($m[1]), "\"'");
        }
    }
}

$given = (string) ($_SERVER['HTTP_X_DEPLOY_TOKEN'] ?? '');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || $expected === '' || ! hash_equals($expected, $given)) {
    http_response_code(404);
    exit;
}

@set_time_limit(0);
ignore_user_abort(true);

$zipPath = $root.'/release.zip';
$zip = new ZipArchive();

if ($zip->open($zipPath) !== true) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'release.zip tidak ditemukan atau rusak']);
    exit;
}

$files = $zip->numFiles;
$released = [];
for ($i = 0; $i < $files; $i++) {
    $released[$zip->getNameIndex($i)] = true;
}
$extracted = $zip->extractTo($root);
$zip->close();

if (! $extracted) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'gagal membongkar release.zip']);
    exit;
}

@unlink($zipPath);

// File PHP yang sudah tidak ada di rilis ini dihapus. Zip hanya menimpa, jadi tanpa langkah ini halaman yang
// sudah dihapus dari kode tetap ditemukan Filament (30 Des 2026: Siswa.php lama membuat /panel error 500).
// Hanya folder kode yang memang ada di rilis; .env, storage, public, dan vendor tidak disentuh.
$removed = 0;
foreach (['app', 'config', 'database', 'resources', 'routes'] as $folder) {
    $inRelease = array_filter(array_keys($released), fn (string $name): bool => str_starts_with($name, $folder.'/') && str_ends_with($name, '.php'));
    if ($inRelease === [] || ! is_dir($root.'/'.$folder)) {
        continue;
    }

    $found = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$folder, FilesystemIterator::SKIP_DOTS));
    foreach (iterator_to_array($found, false) as $file) {
        $name = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
        if ($file->isFile() && str_ends_with($name, '.php') && ! isset($released[$name]) && @unlink($file->getPathname())) {
            $removed++;
        }
    }
}

// Cache kompilasi rilis lama dibuang; Laravel membuatnya ulang.
foreach (glob($root.'/bootstrap/cache/*.php') ?: [] as $cached) {
    @unlink($cached);
}

@unlink(__FILE__);

echo json_encode(['ok' => true, 'files' => $files, 'removed' => $removed]);
