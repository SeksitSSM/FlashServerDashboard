<?php
/**
 * FlashServer Dashboard — ส่วนสแกนข้อมูล (ไม่มีการแสดงผลในไฟล์นี้)
 *
 *   fs_collect()  รวมข้อมูลทั้งหมดที่หน้า Dashboard ใช้:
 *     - projects  : โปรเจกต์ใน www (ไฟล์, จำนวนบรรทัด, กิจกรรม, ฐานข้อมูลที่ใช้, extension ที่ต้องการ, ปัญหา)
 *     - services  : ผลตรวจสอบ Service/เครื่องมือที่ใช้พัฒนางาน
 *     - dbfiles   : ไฟล์ฐานข้อมูล SQLite ใน data และโปรเจกต์ที่ใช้
 *     - mysql     : สถานะ MySQL/MariaDB และฐานข้อมูลที่มี
 *     - charts    : ข้อมูลสำหรับวาดกราฟ
 *
 * การตรวจจับฐานข้อมูลใช้การอ่านโค้ด PHP ของโปรเจกต์ (regex) จึงเป็น "การประมาณ"
 * ที่แม่นยำกับรูปแบบที่นักเรียนเขียนกันทั่วไป (PDO / mysqli / SQLite3)
 */

declare(strict_types=1);

const FS_TOOL_DIRS    = ['phpmyadmin', 'sqlite-admin', 'adminer'];
const FS_SKIP_DIRS    = ['node_modules', 'vendor', '.git', '.svn', '.idea', '.vscode', '__pycache__'];
const FS_LOC_EXT      = ['php' => 'PHP', 'inc' => 'PHP', 'html' => 'HTML', 'htm' => 'HTML', 'css' => 'CSS', 'js' => 'JavaScript', 'sql' => 'SQL'];
const FS_LANGS        = ['PHP', 'HTML', 'CSS', 'JavaScript', 'SQL'];
const FS_MAX_FILES    = 4000;     // จำกัดจำนวนไฟล์ที่สแกนต่อโปรเจกต์
const FS_MAX_READ     = 1048576;  // อ่านเนื้อหาไฟล์โค้ดไม่เกิน 1 MB ต่อไฟล์
const FS_DAYS         = 30;       // จำนวนวันย้อนหลังของกราฟ

/* ---------------------------------------------------------------- ตัวช่วยทั่วไป */

if (!function_exists('fs_h')) {
    function fs_h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}

function fs_env(string $key, string $default = ''): string
{
    $v = getenv($key);
    return ($v === false || $v === '') ? $default : (string)$v;
}

function fs_norm(string $p): string { return rtrim(str_replace('\\', '/', $p), '/'); }

/** พาธสำคัญของ FlashServer (มาจากตัวแปรที่ launcher ตั้งให้ ถ้าไม่มีจะเดาจากตำแหน่งไฟล์) */
function fs_paths(): array
{
    static $p = null;
    if ($p !== null) { return $p; }
    $base = fs_norm(fs_env('FS_BASE', dirname(__DIR__, 3)));
    return $p = [
        'base' => $base,
        'www'  => fs_norm(fs_env('FS_DOC_ROOT', $base . '/www')),
        'data' => fs_norm(fs_env('FS_DATA_DIR', $base . '/data')),
        'tmp'  => fs_norm(fs_env('FS_TMP_DIR', $base . '/tmp')),
        'php'  => fs_norm(dirname(PHP_BINARY)),
    ];
}

/** ที่อยู่ Control Panel ของ launcher (พอร์ต 8080 เป็นค่าเริ่มต้น) */
function fs_control_url(): string
{
    return rtrim(fs_env('FS_CONTROL_URL', 'http://127.0.0.1:8080'), '/');
}

/** อ่านสถานะ Service จาก Control Panel (ไม่เกิน 1 วินาที) คืน null ถ้าติดต่อไม่ได้ */
function fs_control_status(): ?array
{
    static $r = false;
    if ($r !== false) { return $r; }
    $r = null;
    $ctx = stream_context_create(['http' => ['timeout' => 1.0, 'ignore_errors' => true]]);
    $raw = @file_get_contents(fs_control_url() . '/api/status', false, $ctx);
    if ($raw !== false) {
        $j = json_decode($raw, true);
        if (is_array($j)) { $r = $j; }
    }
    return $r;
}

/** ที่อยู่เว็บเซิร์ฟเวอร์ที่เปิดโปรเจกต์ของนักเรียน (ไม่มีเครื่องหมาย / ท้าย) */
function fs_web_url(): string
{
    static $u = null;
    if ($u !== null) { return $u; }
    $st = fs_control_status();
    if ($st && !empty($st['phpUrl'])) { return $u = rtrim((string)$st['phpUrl'], '/'); }
    return $u = 'http://127.0.0.1:' . fs_env('FS_WEB_PORT', '8081');
}

/** ข้อมูล manifest.json ของ Dashboard ที่ติดตั้งอยู่ (เวอร์ชัน, min_launcher ฯลฯ) */
function fs_dash_manifest(): array
{
    static $m = null;
    if ($m !== null) { return $m; }
    $f = dirname(__DIR__) . '/manifest.json';
    $j = is_file($f) ? json_decode((string)file_get_contents($f), true) : null;
    return $m = is_array($j) ? $j : [];
}

function fs_dash_version(): string { return (string)(fs_dash_manifest()['version'] ?? '0.0.0'); }

function fs_bytes(int $n): string
{
    if ($n < 1024) { return $n . ' B'; }
    if ($n < 1048576) { return number_format($n / 1024, 1) . ' KB'; }
    if ($n < 1073741824) { return number_format($n / 1048576, 1) . ' MB'; }
    return number_format($n / 1073741824, 2) . ' GB';
}

function fs_thai_date(int $ts, bool $time = false): string
{
    static $m = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    $s = (int)date('j', $ts) . ' ' . $m[(int)date('n', $ts) - 1] . ' ' . ((int)date('Y', $ts) + 543);
    return $time ? $s . ' ' . date('H:i', $ts) : $s;
}

function fs_thai_short(string $ymd): string
{
    static $m = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    $t = strtotime($ymd);
    return (int)date('j', $t) . ' ' . $m[(int)date('n', $t) - 1];
}

function fs_ago(int $ts): string
{
    if ($ts <= 0) { return '-'; }
    $d = time() - $ts;
    if ($d < 60) { return 'เมื่อสักครู่'; }
    if ($d < 3600) { return floor($d / 60) . ' นาทีที่แล้ว'; }
    if ($d < 86400) { return floor($d / 3600) . ' ชั่วโมงที่แล้ว'; }
    if ($d < 86400 * 60) { return floor($d / 86400) . ' วันที่แล้ว'; }
    return fs_thai_date($ts);
}

/* ---------------------------------------------------------------- ตรวจจับฐานข้อมูลจากโค้ด */

/** แยกอาร์กิวเมนต์ของฟังก์ชันที่คั่นด้วย , โดยไม่ตัดตรงเครื่องหมาย , ที่อยู่ในข้อความหรือวงเล็บ */
function fs_split_args(string $s): array
{
    $out = []; $cur = ''; $depth = 0; $q = '';
    for ($i = 0, $n = strlen($s); $i < $n; $i++) {
        $c = $s[$i];
        if ($q !== '') {
            $cur .= $c;
            if ($c === '\\' && $i + 1 < $n) { $cur .= $s[++$i]; continue; }
            if ($c === $q) { $q = ''; }
            continue;
        }
        if ($c === '"' || $c === "'") { $q = $c; $cur .= $c; continue; }
        if ($c === '(' || $c === '[') { $depth++; }
        if ($c === ')' || $c === ']') { $depth--; }
        if ($c === ',' && $depth === 0) { $out[] = trim($cur); $cur = ''; continue; }
        $cur .= $c;
    }
    if (trim($cur) !== '') { $out[] = trim($cur); }
    return $out;
}

/** แปลงนิพจน์ (ข้อความ/ตัวแปร/ค่าคงที่) เป็นค่าจริงเท่าที่หาได้ คืน null ถ้าไม่ทราบ, 'env' ถ้ามาจาก FS_MYSQL_PORT */
function fs_resolve_value(?string $expr, string $allCode): ?string
{
    if ($expr === null) { return null; }
    $expr = trim($expr);
    if ($expr === '') { return null; }
    if (stripos($expr, 'FS_MYSQL_PORT') !== false) { return 'env'; }
    if (preg_match('/^([\'"])(.*)\1$/s', $expr, $m)) { return $m[2]; }
    if (preg_match('/^\d+$/', $expr)) { return $expr; }
    if (preg_match('/^\$(\w+)$/', $expr, $m)) {
        if (preg_match('/\$' . $m[1] . '\s*=\s*([\'"])(.*?)\1\s*;/s', $allCode, $mm)) { return $mm[2]; }
        if (preg_match('/\$' . $m[1] . '\s*=\s*(\d+)\s*;/', $allCode, $mm)) { return $mm[1]; }
        return null;
    }
    if (preg_match('/^[A-Z_][A-Z0-9_]*$/', $expr)) {
        if (preg_match('/define\s*\(\s*[\'"]' . $expr . '[\'"]\s*,\s*([\'"])(.*?)\1/s', $allCode, $mm)) { return $mm[2]; }
        if (preg_match('/\bconst\s+' . $expr . '\s*=\s*([\'"])(.*?)\1/s', $allCode, $mm)) { return $mm[2]; }
    }
    return null;
}

/** ตัดคอมเมนต์ PHP ออก (กันโค้ดที่ถูกคอมเมนต์ไว้ถูกนับว่าใช้งานจริง) ใช้ tokenizer ถ้ามี */
function fs_strip_comments(string $code): string
{
    if (!function_exists('token_get_all')) { return $code; }
    $out = '';
    foreach (token_get_all($code) as $t) {
        if (is_array($t)) {
            if ($t[0] === T_COMMENT || $t[0] === T_DOC_COMMENT) { $out .= str_repeat("\n", substr_count($t[1], "\n")); continue; }
            $out .= $t[1];
        } else { $out .= $t; }
    }
    return $out;
}

/** ค่าใน DSN อาจเป็นตัวแปร เช่น host=$host หรือ {$host} ให้แปลงเป็นค่าจริงถ้าหาได้ */
function fs_resolve_dsn_value(?string $v, string $allCode): ?string
{
    if ($v === null || $v === '') { return null; }
    if (preg_match('/^\{?\$(\w+)\}?$/', $v)) { return fs_resolve_value(trim($v, '{}'), $allCode); }
    if (str_contains($v, '$')) { return null; }
    return $v;
}

/** หาชื่อไฟล์ SQLite จากข้อความหลัง "sqlite:" หรือ new SQLite3( */
function fs_sqlite_name(string $win): ?string
{
    if (stripos($win, ':memory:') !== false) { return ':memory:'; }
    if (preg_match('~([\w\-. /\\\\${}]*?[\w\-.]+\.(?:db|sqlite3?|sdb))\b~i', $win, $m)) {
        return basename(str_replace('\\', '/', trim($m[1])));
    }
    return null;
}

/**
 * วิเคราะห์โค้ด PHP ทั้งหมดของโปรเจกต์ → ฐานข้อมูลที่ใช้ + extension ที่ต้องการ
 * @param array<string,string> $files  [พาธสัมพัทธ์ => เนื้อหา]
 */
function fs_analyze_code(array $files): array
{
    $files = array_map('fs_strip_comments', $files);
    $all = implode("\n", $files);
    $dbs = [];
    $add = function (array $d, string $file) use (&$dbs) {
        $key = $d['type'] . '|' . ($d['name'] ?? '?');
        if (!isset($dbs[$key])) { $d['files'] = []; $dbs[$key] = $d; }
        $dbs[$key]['files'][$file] = true;
        foreach (['host', 'user', 'port'] as $k) {
            if (($dbs[$key][$k] ?? null) === null && ($d[$k] ?? null) !== null) { $dbs[$key][$k] = $d[$k]; }
        }
    };

    foreach ($files as $rel => $c) {
        // ---- SQLite (PDO) ----
        if (preg_match_all('/sqlite:/i', $c, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[0] as [, $off]) {
                $win = preg_split('/[;\n]/', substr($c, $off + 7, 240), 2)[0];
                $add(['type' => 'sqlite', 'name' => fs_sqlite_name($win)], $rel);
            }
        }
        // ---- SQLite3 class ----
        if (preg_match_all('/new\s+SQLite3\s*\(/i', $c, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[0] as [$t, $off]) {
                $win = preg_split('/[;\n]/', substr($c, $off + strlen($t), 240), 2)[0];
                $add(['type' => 'sqlite', 'name' => fs_sqlite_name($win)], $rel);
            }
        }
        // ---- MySQL (PDO DSN) ----
        if (preg_match_all('/[\'"]mysql:([^\'"]*)/i', $c, $m)) {
            foreach ($m[1] as $dsn) {
                $kv = [];
                foreach (explode(';', $dsn) as $part) {
                    if (str_contains($part, '=')) { [$k, $v] = explode('=', $part, 2); $kv[strtolower(trim($k))] = trim($v); }
                }
                $port = fs_resolve_dsn_value($kv['port'] ?? null, $all);
                if ($port !== null && $port !== 'env' && !ctype_digit($port)) { $port = null; }
                if (isset($kv['port']) && stripos($kv['port'], 'FS_MYSQL_PORT') !== false) { $port = 'env'; }
                $add(['type' => 'mysql', 'api' => 'PDO',
                      'name' => fs_resolve_dsn_value($kv['dbname'] ?? ($kv['database'] ?? null), $all),
                      'host' => fs_resolve_dsn_value($kv['host'] ?? null, $all), 'port' => $port], $rel);
            }
        }
        // ---- MySQL (mysqli) ----
        if (preg_match_all('/(?:new\s+mysqli|mysqli_connect)\s*\(([^;]*)\)\s*;/is', $c, $m)) {
            foreach ($m[1] as $argStr) {
                $a = fs_split_args($argStr);
                $add([
                    'type' => 'mysql', 'api' => 'mysqli',
                    'host' => fs_resolve_value($a[0] ?? null, $all),
                    'user' => fs_resolve_value($a[1] ?? null, $all),
                    'name' => fs_resolve_value($a[3] ?? null, $all),
                    'port' => fs_resolve_value($a[4] ?? null, $all),
                ], $rel);
            }
        }
        // mysqli_select_db($link, 'x') / ->select_db('x')
        if (preg_match_all('/(?:mysqli_select_db\s*\([^,]+,|->select_db\s*\()\s*([\'"])(.*?)\1/i', $c, $m)) {
            foreach ($m[2] as $name) { $add(['type' => 'mysql', 'name' => $name, 'api' => 'mysqli'], $rel); }
        }
    }

    // ถ้าพบ MySQL แต่ไม่ทราบชื่อฐานข้อมูล ลองหาจากตัวแปร/ค่าคงที่ที่ตั้งชื่อแบบที่พบบ่อย
    $guess = null;
    if (preg_match('/define\s*\(\s*[\'"]DB_(?:NAME|DATABASE)[\'"]\s*,\s*([\'"])(.*?)\1/i', $all, $mm)
        || preg_match('/\$(?:db_?name|dbname|database|db_database|dbase)\s*=\s*([\'"])(.*?)\1\s*;/i', $all, $mm)) {
        $guess = $mm[2];
    }
    foreach ($dbs as $k => $d) {
        if ($d['type'] === 'mysql' && ($d['name'] === null || $d['name'] === '')) {
            // ถ้ามีรายการเดียวกันที่รู้ชื่ออยู่แล้ว ให้ตัดรายการที่ไม่ทราบชื่อทิ้ง
            $known = array_filter($dbs, fn($x) => $x['type'] === 'mysql' && !empty($x['name']));
            if ($known) { unset($dbs[$k]); continue; }
            $dbs[$k]['name'] = $guess;
        }
        if ($d['type'] === 'sqlite' && $d['name'] === null) {
            $known = array_filter($dbs, fn($x) => $x['type'] === 'sqlite' && !empty($x['name']));
            if ($known) { unset($dbs[$k]); continue; }
            if (preg_match('/([\'"])([^\'"\n]*\.(?:db|sqlite3?|sdb))\1/i', $all, $mm)) {
                $dbs[$k]['name'] = basename(str_replace('\\', '/', $mm[2]));
            }
        }
    }
    foreach ($dbs as &$d) { $d['files'] = array_keys($d['files']); }
    unset($d);

    // ---- extension ที่โค้ดต้องใช้ ----
    static $patterns = [
        'pdo_sqlite' => '/sqlite:/i',
        'sqlite3'    => '/\bnew\s+SQLite3\b/i',
        'mysqli'     => '/\bmysqli_\w+\s*\(|\bnew\s+mysqli\b|\bmysqli::/i',
        'pdo_mysql'  => '/[\'"]mysql:/i',
        'curl'       => '/\bcurl_(?:init|setopt|exec|close)\s*\(/i',
        'gd'         => '/\b(?:imagecreate\w*|imagepng|imagejpeg|imagegif|imagestring|imagecolorallocate)\s*\(/i',
        'mbstring'   => '/\bmb_\w+\s*\(/i',
        'zip'        => '/\bZipArchive\b|\bzip_open\s*\(/i',
        'openssl'    => '/\bopenssl_\w+\s*\(/i',
        'fileinfo'   => '/\bfinfo_\w+\s*\(|\bnew\s+finfo\b|\bmime_content_type\s*\(/i',
        'exif'       => '/\bexif_\w+\s*\(/i',
        'intl'       => '/\bNumberFormatter\b|\bIntlDateFormatter\b/',
    ];
    $ext = [];
    foreach ($files as $rel => $c) {
        foreach ($patterns as $e => $re) {
            if (preg_match($re, $c)) { $ext[$e][$rel] = true; }
        }
    }
    foreach ($ext as $e => $list) { $ext[$e] = array_keys($list); }

    return ['dbs' => array_values($dbs), 'ext' => $ext];
}

/* ---------------------------------------------------------------- ตรวจสอบสถานะฐานข้อมูล */

function fs_sqlite_inspect(string $path): array
{
    $info = ['tables' => [], 'error' => null];
    try {
        $opts = defined('PDO::SQLITE_ATTR_OPEN_FLAGS') && defined('PDO::SQLITE_OPEN_READONLY')
            ? [PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READONLY] : [];
        $pdo = new PDO('sqlite:' . $path, null, null, $opts);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $names = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name LIMIT 40")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($names as $t) {
            $q = '"' . str_replace('"', '""', (string)$t) . '"';
            $info['tables'][$t] = (int)$pdo->query("SELECT COUNT(*) FROM $q")->fetchColumn();
        }
    } catch (Throwable $e) {
        $info['error'] = $e->getMessage();
    }
    return $info;
}

function fs_mysql_probe(): array
{
    static $r = null;
    if ($r !== null) { return $r; }
    $port = fs_env('FS_MYSQL_PORT');
    $r = ['enabled' => $port !== '', 'port' => $port !== '' ? (int)$port : null, 'running' => false,
          'version' => null, 'databases' => [], 'tables' => [], 'error' => null];
    if (!$r['enabled']) { return $r; }

    $sock = @fsockopen('127.0.0.1', $r['port'], $eno, $estr, 1.0);
    if (!$sock) { $r['error'] = 'ไม่มีโปรแกรมรับการเชื่อมต่อที่พอร์ต ' . $r['port']; return $r; }
    fclose($sock);
    $r['running'] = true;

    if (!function_exists('mysqli_init')) { $r['error'] = 'PHP ยังไม่ได้เปิด extension mysqli จึงอ่านรายละเอียดไม่ได้'; return $r; }
    mysqli_report(MYSQLI_REPORT_OFF);
    $m = mysqli_init();
    $m->options(MYSQLI_OPT_CONNECT_TIMEOUT, 2);
    if (!@$m->real_connect('127.0.0.1', 'root', '', '', $r['port'])) {
        $r['error'] = 'ล็อกอิน root (ไม่มีรหัสผ่าน) ไม่ได้: ' . $m->connect_error;
        return $r;
    }
    $r['version'] = $m->server_info;
    if ($res = $m->query('SHOW DATABASES')) { while ($row = $res->fetch_row()) { $r['databases'][] = $row[0]; } }
    if ($res = $m->query('SELECT table_schema, COUNT(*) FROM information_schema.tables GROUP BY table_schema')) {
        while ($row = $res->fetch_row()) { $r['tables'][$row[0]] = (int)$row[1]; }
    }
    $m->close();
    return $r;
}

/** เติมสถานะจริงให้ฐานข้อมูลที่ตรวจพบในโค้ด */
function fs_resolve_db(array $d, string $projectDir): array
{
    $paths = fs_paths();
    $d['status'] = 'unknown'; $d['detail'] = ''; $d['location'] = null; $d['size'] = null; $d['tables'] = null;

    if ($d['type'] === 'sqlite') {
        $name = $d['name'];
        if ($name === null || $name === '') { $d['status'] = 'unknown'; $d['detail'] = 'อ่านชื่อไฟล์จากโค้ดไม่ได้'; return $d; }
        if ($name === ':memory:') { $d['status'] = 'memory'; $d['detail'] = 'ฐานข้อมูลในหน่วยความจำ (ข้อมูลหายเมื่อปิดหน้า)'; return $d; }
        foreach ([$paths['data'] . '/' . $name, $projectDir . '/' . $name] as $cand) {
            if (is_file($cand)) {
                $d['location'] = $cand; $d['size'] = (int)filesize($cand);
                $i = fs_sqlite_inspect($cand);
                if ($i['error'] !== null) { $d['status'] = 'error'; $d['detail'] = 'เปิดไฟล์ไม่ได้: ' . $i['error']; }
                else { $d['status'] = 'ok'; $d['tables'] = $i['tables']; $d['detail'] = count($i['tables']) . ' ตาราง'; }
                return $d;
            }
        }
        $d['status'] = 'missing';
        $d['detail'] = 'ยังไม่พบไฟล์ — จะถูกสร้างเมื่อเปิดโปรเจกต์ครั้งแรก (ถ้าโค้ดสร้างให้)';
        return $d;
    }

    // MySQL
    $my = fs_mysql_probe();
    if (!$my['enabled']) { $d['status'] = 'service_off'; $d['detail'] = 'MariaDB ยังไม่ได้เริ่ม (กดเริ่มที่ Control Panel)'; return $d; }
    if (!$my['running']) { $d['status'] = 'service_off'; $d['detail'] = 'MySQL ไม่ทำงาน: ' . $my['error']; return $d; }
    if ($d['name'] === null || $d['name'] === '') { $d['status'] = 'unknown'; $d['detail'] = 'อ่านชื่อฐานข้อมูลจากโค้ดไม่ได้'; return $d; }
    if (in_array($d['name'], $my['databases'], true)) {
        $d['status'] = 'ok'; $d['tables'] = null;
        $n = $my['tables'][$d['name']] ?? 0;
        $d['detail'] = $n . ' ตาราง';
        $d['table_count'] = $n;
    } else {
        $d['status'] = 'missing'; $d['detail'] = 'MySQL ทำงานอยู่ แต่ยังไม่มีฐานข้อมูลชื่อ "' . $d['name'] . '" (สร้างใน phpMyAdmin)';
    }
    return $d;
}

/* ---------------------------------------------------------------- สแกนโปรเจกต์ */

function fs_extension_fix(string $ext): string
{
    $php = fs_paths()['php'];
    $dll = $php . '/ext/php_' . $ext . '.dll';
    if (DIRECTORY_SEPARATOR === '\\' && !is_file($dll)) {
        return "ไม่พบไฟล์ ext\\php_{$ext}.dll ในโฟลเดอร์ PHP — ตรวจว่าแตก PHP แบบเต็มชุด";
    }
    return "เพิ่ม {$ext} ที่ Extensions= ในส่วน [php] ของ launcher.ini แล้วเปิด FlashServer ใหม่";
}

function fs_scan_project(string $dir, string $name): array
{
    $meta = [];
    if (is_file($dir . '/project.json')) {
        $j = json_decode((string)@file_get_contents($dir . '/project.json'), true);
        if (is_array($j)) { $meta = $j; }
    }
    $isTool = in_array(strtolower($name), FS_TOOL_DIRS, true);
    $type = (string)($meta['type'] ?? ($isTool ? 'tool' : 'project'));
    if (!in_array($type, ['project', 'example', 'tool'], true)) { $type = 'project'; }

    $p = [
        'name' => $name, 'title' => (string)($meta['title'] ?? $name), 'description' => (string)($meta['description'] ?? ''),
        'owner' => (string)($meta['owner'] ?? ''), 'due' => (string)($meta['due'] ?? ''), 'status' => (string)($meta['status'] ?? ''),
        'type' => $type, 'progress' => isset($meta['progress']) ? max(0, min(100, (int)$meta['progress'])) : null,
        'url' => fs_web_url() . '/' . rawurlencode($name) . '/', 'has_index' => false,
        'files' => 0, 'size' => 0, 'loc' => 0, 'loc_by_lang' => array_fill_keys(FS_LANGS, 0),
        'last' => 0, 'first' => 0, 'activity' => [], 'daily_loc' => [], 'recent' => [],
        'dbs' => [], 'ext_needed' => [], 'issues' => [], 'checks' => [], 'health' => null, 'needs_mysql' => false,
    ];
    foreach (['index.php', 'index.html', 'index.htm'] as $idx) {
        if (is_file("$dir/$idx")) { $p['has_index'] = true; break; }
    }
    if ($type === 'tool') { return $p; }   // เครื่องมือ (เช่น phpMyAdmin) ไม่สแกนเนื้อใน

    $it = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        function (SplFileInfo $f): bool {
            $n = $f->getFilename();
            if ($n !== '' && $n[0] === '.') { return false; }
            return !($f->isDir() && in_array(strtolower($n), FS_SKIP_DIRS, true));
        }
    ));

    $phpCode = [];
    $recent = [];
    $first = PHP_INT_MAX;
    $base = strlen($dir) + 1;
    foreach ($it as $f) {
        /** @var SplFileInfo $f */
        if (!$f->isFile()) { continue; }
        if ($p['files'] >= FS_MAX_FILES) { $p['issues'][] = ['warn', 'ไฟล์มากกว่า ' . FS_MAX_FILES . ' ไฟล์ สแกนเพียงบางส่วน']; break; }
        $rel = str_replace('\\', '/', substr($f->getPathname(), $base));
        $ext = strtolower($f->getExtension());
        $mt = (int)$f->getMTime(); $sz = (int)$f->getSize();
        $p['files']++; $p['size'] += $sz;
        $p['last'] = max($p['last'], $mt); $first = min($first, $mt);
        $day = date('Y-m-d', $mt);
        $p['activity'][$day] = ($p['activity'][$day] ?? 0) + 1;
        $recent[] = [$rel, $mt, $sz];

        if (isset(FS_LOC_EXT[$ext]) && $sz <= FS_MAX_READ) {
            $c = (string)@file_get_contents($f->getPathname());
            $loc = (int)preg_match_all('/^\h*\S/m', $c);
            $lang = FS_LOC_EXT[$ext];
            $p['loc'] += $loc; $p['loc_by_lang'][$lang] += $loc;
            $p['daily_loc'][$day] = ($p['daily_loc'][$day] ?? 0) + $loc;
            if (($ext === 'php' || $ext === 'inc') && array_sum(array_map('strlen', $phpCode)) < 3 * FS_MAX_READ) { $phpCode[$rel] = $c; }
        }
    }
    $p['first'] = $first === PHP_INT_MAX ? 0 : $first;
    usort($recent, fn($a, $b) => $b[1] <=> $a[1]);
    $p['recent'] = array_slice($recent, 0, 8);

    // ---- วิเคราะห์โค้ด ----
    $an = fs_analyze_code($phpCode);
    foreach ($an['dbs'] as $d) { $p['dbs'][] = fs_resolve_db($d, $dir); }
    $p['ext_needed'] = $an['ext'];
    foreach ($p['dbs'] as $d) { if ($d['type'] === 'mysql') { $p['needs_mysql'] = true; } }

    // ---- สรุปปัญหา + checklist ความพร้อม ----
    $checks = [];
    $checks['index'] = $p['has_index'];
    if (!$p['has_index']) { $p['issues'][] = ['warn', 'ไม่มีไฟล์ index.php / index.html — เปิดโปรเจกต์แล้วจะเห็นเป็นรายการไฟล์']; }
    if ($p['files'] === 0) { $p['issues'][] = ['info', 'โฟลเดอร์ว่าง — ยังไม่ได้เริ่มเขียนโค้ด']; }

    if ($p['dbs']) {
        $dbOk = true;
        foreach ($p['dbs'] as $d) {
            if ($d['status'] === 'service_off') { $dbOk = false; $p['issues'][] = ['error', 'ฐานข้อมูล MySQL' . ($d['name'] ? ' "' . $d['name'] . '"' : '') . ': ' . $d['detail']]; }
            elseif ($d['status'] === 'missing' && $d['type'] === 'mysql') { $dbOk = false; $p['issues'][] = ['error', $d['detail']]; }
            elseif ($d['status'] === 'error') { $dbOk = false; $p['issues'][] = ['error', 'ฐานข้อมูล ' . $d['name'] . ': ' . $d['detail']]; }
            elseif ($d['status'] === 'missing') { $p['issues'][] = ['info', 'ไฟล์ฐานข้อมูล ' . $d['name'] . ' ยังไม่ถูกสร้าง (เปิดหน้าเว็บของโปรเจกต์เพื่อให้โค้ดสร้าง)']; }
            elseif ($d['status'] === 'unknown') { $p['issues'][] = ['warn', 'ตรวจพบการใช้ ' . strtoupper($d['type']) . ' แต่' . $d['detail']]; }
            // พอร์ต MySQL: โค้ดระบุพอร์ตที่ไม่ตรงกับ MariaDB ของ FlashServer
            if ($d['type'] === 'mysql') {
                $myPort = fs_env('FS_MYSQL_PORT');
                $port = $d['port'] ?? null;
                if ($port !== null && $port !== 'env' && $myPort !== '' && (string)$port !== $myPort) {
                    $p['issues'][] = ['error', "โค้ดเชื่อมต่อ MySQL ที่พอร์ต {$port} แต่ MariaDB ของ FlashServer ใช้พอร์ต {$myPort} — ใช้ getenv('FS_MYSQL_PORT') แทนการเขียนเลขพอร์ตตรง ๆ"];
                    $dbOk = false;
                }
                if (($d['api'] ?? '') === 'PDO' && $port === null && $myPort !== '' && $myPort !== '3306') {
                    $p['issues'][] = ['error', "DSN ของ PDO ไม่ได้ระบุ port= จึงจะเชื่อมต่อพอร์ต 3306 แต่ MariaDB ของ FlashServer ใช้พอร์ต {$myPort} — เพิ่ม \";port=\" . getenv('FS_MYSQL_PORT')\" ต่อท้าย DSN"];
                    $dbOk = false;
                }
                if (($d['host'] ?? null) !== null && !in_array(strtolower((string)$d['host']), ['127.0.0.1', 'localhost', '::1'], true)) {
                    $p['issues'][] = ['warn', 'โค้ดเชื่อมต่อ MySQL ที่โฮสต์ "' . $d['host'] . '" ซึ่งไม่ใช่เครื่องนี้'];
                }
            }
        }
        $checks['db'] = $dbOk;
    }

    $missingExt = [];
    foreach ($p['ext_needed'] as $e => $where) { if (!extension_loaded($e)) { $missingExt[] = $e; } }
    if ($p['ext_needed']) { $checks['ext'] = !$missingExt; }
    foreach ($missingExt as $e) {
        $p['issues'][] = ['error', "โค้ดใช้ฟังก์ชันของ extension {$e} แต่ PHP ยังไม่ได้เปิด — " . fs_extension_fix($e)];
    }

    $p['checks'] = $checks;
    $p['health'] = $checks ? (int)round(100 * count(array_filter($checks)) / count($checks)) : null;
    return $p;
}

function fs_projects(): array
{
    static $cache = null;
    if ($cache !== null) { return $cache; }
    $www = fs_paths()['www'];
    $out = [];
    foreach (@scandir($www) ?: [] as $n) {
        if ($n === '' || $n[0] === '.' || !is_dir($www . '/' . $n)) { continue; }
        $out[$n] = fs_scan_project($www . '/' . $n, $n);
    }
    // เครื่องมือไว้ท้ายสุด
    uasort($out, fn($a, $b) => [$a['type'] === 'tool', $a['type'] === 'example', strtolower($a['name'])]
        <=> [$b['type'] === 'tool', $b['type'] === 'example', strtolower($b['name'])]);
    return $cache = $out;
}

/* ---------------------------------------------------------------- ตรวจสอบ Service */

/**
 * @return list<array{group:string,label:string,status:string,detail:string,fix:string,needed_by:list<string>}>
 * status: ok | warn | error | info
 */
function fs_services(array $projects): array
{
    $paths = fs_paths();
    $my = fs_mysql_probe();
    $rows = [];
    $add = function (string $group, string $label, string $status, string $detail, string $fix = '', array $by = []) use (&$rows) {
        $rows[] = ['group' => $group, 'label' => $label, 'status' => $status, 'detail' => $detail, 'fix' => $fix, 'needed_by' => $by];
    };

    // ใครต้องการอะไร
    $needExt = []; $needMysql = []; $needSqlite = [];
    foreach ($projects as $p) {
        if ($p['type'] === 'tool') { continue; }
        foreach ($p['ext_needed'] as $e => $_) { $needExt[$e][] = $p['name']; }
        foreach ($p['dbs'] as $d) {
            if ($d['type'] === 'mysql') { $needMysql[$p['name']] = true; }
            if ($d['type'] === 'sqlite') { $needSqlite[$p['name']] = true; }
        }
    }
    $needMysql = array_keys($needMysql); $needSqlite = array_keys($needSqlite);

    // ---- แกนหลัก ----
    $g = 'เว็บเซิร์ฟเวอร์ / PHP';
    $cst = fs_control_status();
    if ($cst === null)           { $add($g, 'เว็บเซิร์ฟเวอร์ (PHP built-in)', 'warn', 'ติดต่อ Control Panel ไม่ได้ จึงตรวจสถานะไม่ได้', 'เปิด FlashServer.exe ค้างไว้ระหว่างใช้งาน'); }
    elseif (!empty($cst['phpRunning'])) { $add($g, 'เว็บเซิร์ฟเวอร์ (PHP built-in)', 'ok', 'ทำงานอยู่ที่พอร์ต ' . (int)$cst['phpPort']); }
    else                         { $add($g, 'เว็บเซิร์ฟเวอร์ (PHP built-in)', 'error', 'ยังไม่ได้เริ่ม — เปิดโปรเจกต์ของนักเรียนไม่ได้', 'กดปุ่ม "เริ่มทำงาน" ที่หน้า Control Panel'); }
    $add($g, 'PHP ' . PHP_VERSION, version_compare(PHP_VERSION, '8.1.0', '>=') ? 'ok' : 'warn',
        version_compare(PHP_VERSION, '8.1.0', '>=') ? 'รองรับโค้ดตัวอย่างทั้งหมด' : 'แนะนำ PHP 8.1 ขึ้นไป',
        version_compare(PHP_VERSION, '8.1.0', '>=') ? '' : 'ดาวน์โหลด PHP 8.x ใหม่ไปวางที่ runtime\\php');
    $ini = php_ini_loaded_file();
    $add($g, 'ไฟล์ php.ini', $ini ? 'ok' : 'warn', $ini ?: 'ไม่ได้โหลด php.ini', $ini ? '' : 'ตรวจว่า config\\php.ini.tpl ยังอยู่');

    // ---- Extension ----
    $g = 'PHP Extension';
    $core = [
        'pdo_sqlite' => ['PDO SQLite', 'เชื่อมต่อฐานข้อมูล SQLite ด้วย PDO', true],
        'sqlite3'    => ['SQLite3', 'เชื่อมต่อ SQLite ด้วยคลาส SQLite3', false],
        'mysqli'     => ['MySQLi', 'เชื่อมต่อ MySQL ด้วย mysqli', false],
        'pdo_mysql'  => ['PDO MySQL', 'เชื่อมต่อ MySQL ด้วย PDO', false],
        'mbstring'   => ['mbstring', 'จัดการข้อความหลายไบต์ (ภาษาไทย)', true],
        'curl'       => ['cURL', 'เรียก API ภายนอก', false],
        'gd'         => ['GD', 'สร้าง/ย่อรูปภาพ', false],
        'zip'        => ['Zip', 'บีบอัด/แตกไฟล์ zip', false],
        'openssl'    => ['OpenSSL', 'เข้ารหัส / HTTPS', false],
        'fileinfo'   => ['Fileinfo', 'ตรวจชนิดไฟล์ที่อัปโหลด', false],
        'exif'       => ['EXIF', 'อ่านข้อมูลในรูปถ่าย', false],
    ];
    foreach ($core as $e => [$label, $why, $recommended]) {
        $loaded = extension_loaded($e);
        $by = $needExt[$e] ?? [];
        if ($loaded) { $add($g, $label . ' (' . $e . ')', 'ok', $why, '', $by); continue; }
        if ($by)              { $add($g, $label . ' (' . $e . ')', 'error', 'ยังไม่ได้เปิด แต่มีโปรเจกต์ที่ต้องใช้', fs_extension_fix($e), $by); }
        elseif ($recommended) { $add($g, $label . ' (' . $e . ')', 'warn', 'ยังไม่ได้เปิด — ' . $why, fs_extension_fix($e)); }
        else                  { $add($g, $label . ' (' . $e . ')', 'info', 'ไม่ได้เปิด (ยังไม่มีโปรเจกต์ที่ใช้) — ' . $why, fs_extension_fix($e)); }
    }

    // ---- พื้นที่เก็บข้อมูล ----
    $g = 'พื้นที่จัดเก็บ (แฟลชไดรฟ์)';
    foreach ([['โฟลเดอร์งาน (www)', $paths['www']], ['โฟลเดอร์ข้อมูล (data)', $paths['data']], ['โฟลเดอร์ชั่วคราว (tmp)', $paths['tmp']]] as [$label, $dir]) {
        $w = is_dir($dir) && is_writable($dir);
        $add($g, $label, $w ? 'ok' : 'error', $w ? 'เขียนไฟล์ได้' : 'เขียนไฟล์ไม่ได้',
            $w ? '' : 'แฟลชไดรฟ์อาจถูกล็อกเขียน (write-protect) หรือโฟลเดอร์ไม่มีสิทธิ์เขียน');
    }
    $free = @disk_free_space($paths['data']);
    if ($free !== false) {
        $add($g, 'พื้นที่ว่างในแฟลชไดรฟ์', $free < 50 * 1048576 ? 'warn' : 'ok', fs_bytes((int)$free) . ' ว่าง',
            $free < 50 * 1048576 ? 'พื้นที่เหลือน้อย ฐานข้อมูลและไฟล์อัปโหลดอาจบันทึกไม่ได้' : '');
    }

    // ---- ฐานข้อมูล ----
    $g = 'ฐานข้อมูล';
    $sqliteVer = null;
    if (extension_loaded('pdo_sqlite')) {
        try { $sqliteVer = (string)(new PDO('sqlite::memory:'))->query('select sqlite_version()')->fetchColumn(); } catch (Throwable $e) {}
    }
    $add($g, 'SQLite', $sqliteVer ? 'ok' : ($needSqlite ? 'error' : 'warn'),
        $sqliteVer ? 'เวอร์ชัน ' . $sqliteVer . ' · ไฟล์ฐานข้อมูลเก็บในโฟลเดอร์ data' : 'ใช้งานไม่ได้เพราะยังไม่ได้เปิด pdo_sqlite',
        $sqliteVer ? '' : fs_extension_fix('pdo_sqlite'), $needSqlite);

    $exe = DIRECTORY_SEPARATOR === '\\' ? '.exe' : '';
    $myBin = fs_paths()['base'] . '/runtime/mariadb/bin';
    $binFound = is_file("$myBin/mariadbd$exe") || is_file("$myBin/mysqld$exe");
    if ($my['running']) {
        $add($g, 'MySQL / MariaDB', 'ok', 'ทำงานอยู่ที่ 127.0.0.1:' . $my['port'] . ' · เวอร์ชัน ' . $my['version'] . ' · user root (ไม่มีรหัสผ่าน)', '', $needMysql);
    } else {
        $add($g, 'MySQL / MariaDB', $needMysql ? 'error' : 'info',
            ($needMysql ? 'ยังไม่ทำงาน แต่มีโปรเจกต์ที่ใช้ MySQL' : 'ยังไม่ทำงาน (ไม่จำเป็นถ้าใช้ SQLite)') . ($my['error'] ? ' — ' . $my['error'] : ''),
            $binFound ? 'กดปุ่ม "เริ่มทำงาน" ของ MariaDB ที่หน้า Control Panel'
                      : 'กดปุ่ม "ดาวน์โหลด MariaDB" ที่หน้า Control Panel แล้วเริ่มทำงาน', $needMysql);
    }
    $add($g, 'โปรแกรม MariaDB (runtime\\mariadb)', $binFound ? 'ok' : ($needMysql ? 'error' : 'info'),
        $binFound ? 'พบไฟล์ mariadbd/mysqld' : 'ยังไม่ได้ติดตั้ง', $binFound ? '' : 'ดาวน์โหลด MariaDB แบบ ZIP แล้วแตกไว้ที่ runtime\\mariadb\\', $needMysql);

    // ---- เครื่องมือจัดการฐานข้อมูล ----
    $g = 'เครื่องมือช่วยพัฒนา';
    $www = $paths['www'];
    $pma = is_file("$www/phpmyadmin/index.php");
    $pmaCfg = is_file("$www/phpmyadmin/config.inc.php");
    $add($g, 'phpMyAdmin', $pma ? ($pmaCfg ? 'ok' : 'warn') : 'info',
        $pma ? ($pmaCfg ? 'ติดตั้งแล้วและมี config.inc.php' : 'ติดตั้งแล้วแต่ยังไม่มี config.inc.php') : 'ยังไม่ได้ติดตั้ง (ใช้เฉพาะเมื่อใช้ MySQL)',
        $pma ? ($pmaCfg ? '' : 'คัดลอก config\\phpmyadmin-config.inc.php ไปเป็น www\\phpmyadmin\\config.inc.php')
             : 'กดปุ่ม "ติดตั้ง phpMyAdmin" ที่หน้า Control Panel');
    $sa = is_file("$www/sqlite-admin/index.php");
    $add($g, 'SQLite Admin', $sa ? 'ok' : 'info', $sa ? 'พร้อมใช้ที่ /sqlite-admin/' : 'ไม่พบโฟลเดอร์ www\\sqlite-admin', $sa ? '' : 'คัดลอกจากแพ็กเกจ FlashServer เดิม');

    return $rows;
}

/* ---------------------------------------------------------------- รวมข้อมูลทั้งหมด */

function fs_collect(): array
{
    static $all = null;
    if ($all !== null) { return $all; }

    $projects = fs_projects();
    $services = fs_services($projects);
    $my = fs_mysql_probe();
    $paths = fs_paths();

    // ---- ไฟล์ SQLite ทั้งหมดใน data + โปรเจกต์ที่ใช้ ----
    $dbfiles = [];
    foreach (glob($paths['data'] . '/*.{db,sqlite,sqlite3,sdb}', GLOB_BRACE) ?: [] as $f) {
        $i = fs_sqlite_inspect($f);
        $dbfiles[basename($f)] = ['name' => basename($f), 'size' => (int)filesize($f), 'mtime' => (int)filemtime($f),
            'tables' => $i['tables'], 'error' => $i['error'], 'used_by' => []];
    }
    $mysqlUse = [];
    foreach ($projects as $p) {
        foreach ($p['dbs'] as $d) {
            if ($d['type'] === 'sqlite' && isset($d['name']) && isset($dbfiles[$d['name']])) { $dbfiles[$d['name']]['used_by'][] = $p['name']; }
            if ($d['type'] === 'mysql' && !empty($d['name'])) { $mysqlUse[$d['name']][] = $p['name']; }
        }
    }

    // ---- ข้อมูลกราฟ ----
    $days = [];
    for ($i = FS_DAYS - 1; $i >= 0; $i--) { $days[] = date('Y-m-d', strtotime("-$i day")); }
    $labels = array_map('fs_thai_short', $days);
    $series = [];       // กิจกรรมต่อวัน
    $cumulative = [];   // โค้ดสะสม
    $locStack = [];
    foreach ($projects as $p) {
        if ($p['type'] !== 'project') { continue; }
        $act = []; $cum = [];
        $running = 0;
        foreach ($p['daily_loc'] as $d => $n) { if ($d < $days[0]) { $running += $n; } }
        foreach ($days as $d) {
            $act[] = $p['activity'][$d] ?? 0;
            $running += $p['daily_loc'][$d] ?? 0;
            $cum[] = $running;
        }
        $series[] = ['name' => $p['title'], 'key' => $p['name'], 'data' => $act];
        $cumulative[] = ['name' => $p['title'], 'key' => $p['name'], 'data' => $cum];
        $locStack[] = ['name' => $p['title'], 'key' => $p['name'], 'by_lang' => $p['loc_by_lang'], 'progress' => $p['progress'], 'health' => $p['health']];
    }

    $dbTypes = ['SQLite' => 0, 'MySQL' => 0, 'ไม่ใช้ฐานข้อมูล' => 0];
    $counted = 0; $withDb = 0; $loc = 0; $files = 0;
    foreach ($projects as $p) {
        if ($p['type'] !== 'project') { continue; }
        $counted++; $loc += $p['loc']; $files += $p['files'];
        $t = array_unique(array_column($p['dbs'], 'type'));
        if (!$t) { $dbTypes['ไม่ใช้ฐานข้อมูล']++; continue; }
        $withDb++;
        if (in_array('sqlite', $t, true)) { $dbTypes['SQLite']++; }
        if (in_array('mysql', $t, true)) { $dbTypes['MySQL']++; }
    }

    $svcErr = count(array_filter($services, fn($s) => $s['status'] === 'error'));
    $svcWarn = count(array_filter($services, fn($s) => $s['status'] === 'warn'));
    $projIssues = 0;
    foreach ($projects as $p) { if ($p['type'] !== 'project') { continue; } foreach ($p['issues'] as $i) { if ($i[0] === 'error') { $projIssues++; } } }

    return $all = [
        'projects' => $projects, 'services' => $services, 'mysql' => $my, 'dbfiles' => $dbfiles, 'mysql_use' => $mysqlUse,
        'summary' => ['projects' => $counted, 'examples' => count(array_filter($projects, fn($p) => $p['type'] === 'example')), 'with_db' => $withDb, 'loc' => $loc, 'files' => $files,
                      'svc_error' => $svcErr, 'svc_warn' => $svcWarn, 'proj_errors' => $projIssues],
        'charts' => ['labels' => $labels, 'activity' => $series, 'cumulative' => $cumulative, 'loc' => $locStack,
                     'db_types' => $dbTypes, 'langs' => FS_LANGS],
        'generated' => time(),
    ];
}
