<?php
/**
 * สื่อสารกับ FlashServer.exe (v1.7) ผ่านไฟล์ในโฟลเดอร์ tmp/ctl — ไม่ใช้พอร์ตเพิ่ม
 *
 *   status.json      FlashServer เขียนทุก ~1 วินาที  → Dashboard อ่าน (สถานะ PHP/MariaDB, ความคืบหน้างานติดตั้ง)
 *   cmd/<id>.json    Dashboard เขียนคำสั่ง           → FlashServer อ่านแล้วลบ
 *   res/<id>.json    FlashServer ตอบรับคำสั่ง
 *
 * หมายเหตุ: php -S ทำงานทีละคำขอ จึงห้ามรอนาน — ฟังก์ชันที่นี่รอไม่เกินสองสามวินาทีเท่านั้น
 */

declare(strict_types=1);

const FS_CTL_ACTIONS = ['install', 'addon', 'dashboard.update', 'dashboard.rollback', 'mysql.start', 'mysql.stop', 'php.restart', 'shutdown'];

function fs_ctl_dir(): string { return fs_norm(fs_env('FS_CTL_DIR', fs_paths()['tmp'] . '/ctl')); }

/** สถานะล่าสุดจาก FlashServer (null ถ้าไม่มีไฟล์หรือเก่าเกิน 8 วินาที = FlashServer ปิดอยู่) */
function fs_ctl_status(): ?array
{
    static $r = false;
    if ($r !== false) { return $r; }
    $r = null;
    $f = fs_ctl_dir() . '/status.json';
    if (is_file($f)) {
        $j = json_decode((string)@file_get_contents($f), true);
        if (is_array($j) && abs(time() - (int)($j['ts'] ?? 0)) <= 8) { $r = $j; }
    }
    return $r;
}

/** ส่งคำสั่งให้ FlashServer แล้วรอคำตอบรับไม่เกิน ~2 วินาที */
function fs_ctl_send(string $action, array $args = []): array
{
    if (!in_array($action, FS_CTL_ACTIONS, true)) { return ['ok' => false, 'error' => 'ไม่รู้จักคำสั่ง']; }
    if (fs_ctl_status() === null) { return ['ok' => false, 'error' => 'ไม่ได้รับสัญญาณจาก FlashServer — ต้องเปิด FlashServer.exe (หน้าต่าง Command) ค้างไว้']; }
    $clean = [];
    foreach ($args as $k => $v) { if (is_string($k) && is_scalar($v)) { $clean[$k] = (string)$v; } }
    $id = bin2hex(random_bytes(12));
    $dir = fs_ctl_dir();
    @mkdir($dir . '/cmd', 0777, true);
    $tmp = $dir . '/cmd/' . $id . '.tmp';
    if (@file_put_contents($tmp, json_encode(['id' => $id, 'action' => $action, 'args' => (object)$clean], JSON_UNESCAPED_UNICODE)) === false || !@rename($tmp, $dir . '/cmd/' . $id . '.json')) {
        return ['ok' => false, 'error' => 'เขียนไฟล์คำสั่งไม่ได้'];
    }
    $res = $dir . '/res/' . $id . '.json';
    for ($i = 0; $i < 25; $i++) {
        usleep(100000);
        if (is_file($res)) {
            $j = json_decode((string)@file_get_contents($res), true);
            @unlink($res);
            return is_array($j) ? $j + ['ok' => false] : ['ok' => false, 'error' => 'คำตอบไม่ถูกต้อง'];
        }
    }
    return ['ok' => true, 'pending' => true];
}

/** ที่อยู่เว็บเซิร์ฟเวอร์ที่เปิดโปรเจกต์ของนักเรียน (พอร์ตเดียวกับ Dashboard) */
function fs_web_url(): string
{
    $h = (string)($_SERVER['HTTP_HOST'] ?? '');
    if ($h !== '' && preg_match('/^[A-Za-z0-9.\-\[\]:]+$/', $h)) { return 'http://' . $h; }
    return 'http://127.0.0.1:' . fs_env('FS_PORT', '8080');
}

// ---------------------------------------------------------------- ตรวจเวอร์ชันบน GitHub (ทำฝั่ง PHP ผ่าน raw.githubusercontent.com)

function fs_remote_manifest(): array
{
    $repo = fs_env('FS_DASH_REPO', 'SeksitSSM/FlashServerDashboard');
    $branch = fs_env('FS_DASH_BRANCH', 'main');
    $raw = rtrim(fs_env('FS_RAW_BASE', 'https://raw.githubusercontent.com'), '/');
    [$st, $body, $err] = fs_http('GET', "$raw/$repo/$branch/manifest.json?t=" . time(), ['Cache-Control: no-cache', 'User-Agent: FlashServer-Dashboard'], null, 10);
    if ($err) { return ['ok' => false, 'error' => 'เชื่อมต่อ GitHub ไม่ได้: ' . $err]; }
    if ($st !== 200) { return ['ok' => false, 'error' => $st === 404 ? 'ไม่พบ manifest.json บน GitHub (ตรวจชื่อ repo/branch)' : 'GitHub ตอบกลับ HTTP ' . $st]; }
    $m = json_decode($body, true);
    if (!is_array($m) || !preg_match('/^\d+\.\d+\.\d+$/', (string)($m['version'] ?? ''))) { return ['ok' => false, 'error' => 'manifest.json อ่านไม่ได้']; }
    return ['ok' => true, 'manifest' => $m];
}

function fs_update_check(): array
{
    $local = fs_dash_version();
    $r = fs_remote_manifest();
    $out = ['ok' => false, 'local' => $local, 'launcher' => fs_env('FS_VERSION', '0.0.0'), 'hasBackup' => is_dir(dirname(__DIR__) . '.bak')];
    if (!$r['ok']) { return $out + ['error' => $r['error']]; }
    $m = $r['manifest'];
    $min = (string)($m['min_launcher'] ?? '');
    return [
        'ok' => true, 'remote' => $m['version'], 'released' => (string)($m['released'] ?? ''), 'notes' => (string)($m['notes'] ?? ''),
        'minLauncher' => $min, 'launcherOk' => $min === '' || version_compare($out['launcher'], $min, '>='),
        'updateAvailable' => version_compare((string)$m['version'], $local, '>'),
    ] + $out;
}

/** รายการ Add-on จาก manifest บน GitHub */
function fs_addon_list(): array
{
    $r = fs_remote_manifest();
    if (!$r['ok']) { return ['ok' => false, 'error' => $r['error'], 'addons' => []]; }
    $list = [];
    foreach (($r['manifest']['addons'] ?? []) as $id => $a) {
        if (!is_array($a) || !preg_match('/^[a-z0-9_-]{1,30}$/', (string)$id)) { continue; }
        $target = (string)($a['target'] ?? '');
        $list[] = ['id' => (string)$id, 'title' => (string)($a['title'] ?? $id), 'description' => (string)($a['description'] ?? ''), 'target' => $target,
            'installed' => $target !== '' && is_file(fs_paths()['base'] . '/' . $target . '/index.php')];
    }
    usort($list, fn($a, $b) => strcmp($a['id'], $b['id']));
    return ['ok' => true, 'addons' => $list];
}

// ---------------------------------------------------------------- API

function fs_api_ctl(string $action): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    switch ($action) {
        case 'status':
            $st = fs_ctl_status();
            echo json_encode(['connected' => $st !== null, 'status' => $st], JSON_UNESCAPED_UNICODE);
            return;
        case 'addons':
            echo json_encode(fs_addon_list(), JSON_UNESCAPED_UNICODE);
            return;
        case 'send':
            fs_guard_post();
            $in = json_decode((string)file_get_contents('php://input'), true);
            if (!is_array($in)) { $in = []; }
            $args = is_array($in['args'] ?? null) ? $in['args'] : [];
            echo json_encode(fs_ctl_send((string)($in['action'] ?? ''), $args), JSON_UNESCAPED_UNICODE);
            return;
    }
    http_response_code(404);
    echo '{"error":"not found"}';
}
