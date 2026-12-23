<?php
/**
 * สร้าง manifest.json (รายการไฟล์ + SHA-256) ของ Dashboard
 * ใช้ทุกครั้งก่อน git push:   php tools/gen-manifest.php
 * (ใช้ PHP ตัวเดียวกับที่อยู่ใน runtime/php ของ FlashServer ก็ได้)
 *
 * Generates manifest.json (file list + SHA-256). Run before every git push.
 * เลขเวอร์ชันอ่านจากไฟล์ VERSION · ค่าอื่นแก้ที่ตัวแปร $meta ด้านล่าง
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$meta = [
    'name'         => 'FlashServer Dashboard',
    'repo'         => 'SeksitSSM/FlashServerDashboard',
    'min_launcher' => '1.7.0',     // เวอร์ชัน FlashServer ต่ำสุดที่ Dashboard นี้ทำงานด้วยได้ (v1.7 = สื่อสารผ่านไฟล์ tmp/ctl ไม่มี Control Panel)
    'notes'        => 'ตรวจอัปเดตโดยข้ามแคชของ GitHub (เห็นเวอร์ชันใหม่ทันที) · หน้าเครื่องมือแสดงปุ่มติดตั้ง MariaDB และ Add-on Supabase/Firebase เสมอ',
];

// ไฟล์/โฟลเดอร์ที่ไม่ส่งลงเครื่องผู้ใช้
$skipTop = ['.git', '.github', '.gitignore', 'tools', 'addons', 'README.md', 'LICENSE', 'VERSION', 'manifest.json', 'data', 'tmp'];

function fs_scan(string $dir, string $root, array $skipTop = []): array
{
    $out = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if (!$f->isFile()) { continue; }
        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($root) + 1));
        if ($skipTop && in_array(explode('/', $rel)[0], $skipTop, true)) { continue; }
        if (preg_match('#(^|/)\.#', $rel)) { continue; }          // ไฟล์ซ่อน
        $out[] = ['path' => $rel, 'sha256' => hash_file('sha256', $f->getPathname()), 'size' => $f->getSize()];
    }
    usort($out, fn($a, $b) => strcmp($a['path'], $b['path']));
    return $out;
}

$version = trim((string)file_get_contents($root . '/VERSION'));
if (!preg_match('/^\d+\.\d+\.\d+$/', $version)) { fwrite(STDERR, "VERSION ต้องเป็นรูปแบบ x.y.z\n"); exit(1); }

$addons = [];
foreach (glob($root . '/addons/*', GLOB_ONLYDIR) ?: [] as $d) {
    $id = basename($d);
    $a = json_decode((string)@file_get_contents($d . '/addon.json'), true);
    if (!is_array($a)) { fwrite(STDERR, "ข้าม addons/$id (ไม่มี addon.json)\n"); continue; }
    $files = array_values(array_filter(fs_scan($d, $root), fn($f) => $f['path'] !== "addons/$id/addon.json"));
    $addons[$id] = $a + ['files' => $files];
}

$manifest = ['name' => $meta['name'], 'version' => $version, 'released' => date('Y-m-d'), 'min_launcher' => $meta['min_launcher'],
    'repo' => $meta['repo'], 'notes' => $meta['notes'], 'files' => fs_scan($root, $root, $skipTop), 'addons' => $addons];

file_put_contents($root . '/manifest.json', json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n");
echo "manifest.json: v$version · " . count($manifest['files']) . " ไฟล์ · " . count($addons) . " add-on\n";
