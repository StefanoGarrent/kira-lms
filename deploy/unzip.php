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
$extracted = $zip->extractTo($root);
$zip->close();

if (! $extracted) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'gagal membongkar release.zip']);
    exit;
}

@unlink($zipPath);

// Cache kompilasi rilis lama dibuang; Laravel membuatnya ulang.
foreach (glob($root.'/bootstrap/cache/*.php') ?: [] as $cached) {
    @unlink($cached);
}

@unlink(__FILE__);

echo json_encode(['ok' => true, 'files' => $files]);
