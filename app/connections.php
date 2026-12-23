<?php
/**
 * หน้า "การเชื่อมต่อ / Key" — ตั้งค่า SQLite, MySQL, Supabase, Firebase และตัวแปรอื่น ๆ
 * เก็บเป็นข้อความธรรมดาใน data/connections.json (อยู่นอก www และไม่ถูก push ขึ้น GitHub)
 * แล้วสร้าง data/fs_connect.php ให้โค้ดนักเรียน require ไปใช้
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/templates/fs_connect.php';   // ใช้ fs_http() ร่วมกัน

const FS_CONN_TYPES = ['sqlite', 'mysql', 'supabase', 'firebase', 'custom'];

function fs_conn_file(): string { return fs_paths()['data'] . '/connections.json'; }

function fs_conn_defaults(): array
{
    return [
        'sqlite'   => ['file' => 'app.sqlite'],
        'mysql'    => ['host' => '127.0.0.1', 'port' => (int)fs_env('FS_MYSQL_PORT', '3307'), 'user' => 'root', 'password' => '', 'database' => ''],
        'supabase' => ['url' => '', 'anon_key' => '', 'db_host' => '', 'db_port' => 5432, 'db_name' => 'postgres', 'db_user' => '', 'db_password' => ''],
        'firebase' => ['apiKey' => '', 'authDomain' => '', 'projectId' => '', 'databaseURL' => '', 'storageBucket' => '', 'messagingSenderId' => '', 'appId' => '', 'measurementId' => ''],
        'custom'   => [],
    ];
}

function fs_conn_load(): array
{
    $f = fs_conn_file();
    $j = is_file($f) ? json_decode((string)file_get_contents($f), true) : null;
    $out = fs_conn_defaults();
    if (is_array($j)) {
        foreach ($out as $k => $def) {
            if (isset($j[$k]) && is_array($j[$k])) { $out[$k] = $k === 'custom' ? array_values($j[$k]) : array_merge($def, $j[$k]); }
        }
    }
    return $out;
}

function fs_conn_save(array $all): bool
{
    $dir = fs_paths()['data'];
    if (!is_dir($dir) && !@mkdir($dir, 0775, true)) { return false; }
    $json = json_encode($all, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    $tmp = fs_conn_file() . '.tmp';
    if (@file_put_contents($tmp, $json, LOCK_EX) === false) { return false; }
    return @rename($tmp, fs_conn_file());
}

/** สร้าง/อัปเดต data/fs_connect.php จากแม่แบบ (ทำเมื่อเนื้อหาไม่ตรงกับเวอร์ชันล่าสุดเท่านั้น) */
function fs_conn_sync_helper(): void
{
    $tpl = dirname(__DIR__) . '/templates/fs_connect.php';
    $dst = fs_paths()['data'] . '/fs_connect.php';
    if (!is_file($tpl) || !is_dir(fs_paths()['data'])) { return; }
    $want = str_replace('{{VERSION}}', fs_dash_version(), (string)file_get_contents($tpl));
    if (!is_file($dst) || (string)@file_get_contents($dst) !== $want) { @file_put_contents($dst, $want, LOCK_EX); }
}

/** ปฏิเสธคำขอ POST ที่มาจากเว็บไซต์อื่น */
function fs_guard_post(): void
{
    $bad = ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'cross-site';
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '') {
        $port = parse_url($origin, PHP_URL_PORT);
        $o = (string)parse_url($origin, PHP_URL_HOST) . ($port ? ':' . $port : '');
        if ($o !== (string)($_SERVER['HTTP_HOST'] ?? '')) { $bad = true; }
    }
    if ($bad) { http_response_code(403); header('Content-Type: text/plain; charset=utf-8'); echo 'ปฏิเสธคำขอจากเว็บไซต์อื่น'; exit; }
}

/** ตรวจ JWT ของ Supabase ว่าเป็น service_role หรือไม่ (ห้ามเก็บ) */
function fs_conn_is_secret_key(string $key): bool
{
    if (str_starts_with($key, 'sb_secret_')) { return true; }
    $parts = explode('.', $key);
    if (count($parts) === 3) {
        $payload = json_decode((string)base64_decode(strtr($parts[1], '-_', '+/'), false), true);
        if (is_array($payload) && ($payload['role'] ?? '') === 'service_role') { return true; }
    }
    return false;
}

/** @return array{0:array,1:list<string>} [ค่าที่ทำความสะอาดแล้ว, ข้อผิดพลาด] */
function fs_conn_clean(string $type, array $in): array
{
    $err = [];
    $str = function (string $k, int $max = 500) use ($in, &$err): string {
        $v = trim((string)($in[$k] ?? ''));
        if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $v)) { $err[] = "ช่อง $k มีอักขระควบคุมที่ไม่อนุญาต"; return ''; }
        if (strlen($v) > $max) { $err[] = "ช่อง $k ยาวเกิน $max ตัวอักษร"; return ''; }
        if (stripos($v, 'private_key') !== false || str_contains($v, '-----BEGIN')) {
            $err[] = "ช่อง $k ดูเหมือนเป็น private key / service account — ห้ามเก็บในระบบนี้ ให้ใช้เฉพาะ key สาธารณะ (public)";
            return '';
        }
        return $v;
    };
    $out = [];
    switch ($type) {
        case 'sqlite':
            $f = $str('file', 80);
            if (!preg_match('/^[A-Za-z0-9_.-]{1,80}$/', $f) || !preg_match('/\.(sqlite3?|db)$/i', $f) || str_contains($f, '..')) {
                $err[] = 'ชื่อไฟล์ SQLite ใช้ได้เฉพาะ a-z 0-9 _ . - และต้องลงท้าย .sqlite / .sqlite3 / .db';
            }
            $out = ['file' => $f];
            break;
        case 'mysql':
            $port = (int)($in['port'] ?? 0);
            if ($port < 1 || $port > 65535) { $err[] = 'พอร์ต MySQL ต้องเป็นเลข 1–65535'; }
            $db = $str('database', 64);
            if ($db !== '' && !preg_match('/^[A-Za-z0-9_$-]+$/', $db)) { $err[] = 'ชื่อฐานข้อมูลใช้ได้เฉพาะ a-z 0-9 _ $ -'; }
            $out = ['host' => $str('host', 255) ?: '127.0.0.1', 'port' => $port, 'user' => $str('user', 64) ?: 'root', 'password' => $str('password', 200), 'database' => $db];
            break;
        case 'supabase':
            $url = rtrim($str('url', 200), '/');
            if ($url !== '' && !preg_match('#^https://[A-Za-z0-9.-]+$#', $url)) { $err[] = 'Project URL ต้องขึ้นต้น https:// เช่น https://abcd1234.supabase.co (ไม่ต้องใส่ /rest/v1)'; }
            $key = $str('anon_key', 2000);
            if ($key !== '' && fs_conn_is_secret_key($key)) { $err[] = 'ตรวจพบ key แบบ service_role / secret — ห้ามใช้ ให้ใช้ anon (public) key เท่านั้น เพราะ service_role ข้าม RLS ได้ทุกอย่าง'; $key = ''; }
            $dbPort = (int)($in['db_port'] ?? 5432);
            if ($dbPort < 1 || $dbPort > 65535) { $err[] = 'พอร์ต Postgres ต้องเป็นเลข 1–65535'; }
            $out = ['url' => $url, 'anon_key' => $key, 'db_host' => $str('db_host', 255), 'db_port' => $dbPort, 'db_name' => $str('db_name', 64) ?: 'postgres', 'db_user' => $str('db_user', 100), 'db_password' => $str('db_password', 200)];
            break;
        case 'firebase':
            foreach (array_keys(fs_conn_defaults()['firebase']) as $k) { $out[$k] = $str($k, 300); }
            if ($out['databaseURL'] !== '' && !preg_match('#^https://[A-Za-z0-9._-]+(:\d+)?$#', rtrim($out['databaseURL'], '/'))) { $err[] = 'databaseURL ต้องขึ้นต้น https:// เช่น https://myapp-default-rtdb.firebaseio.com'; }
            $out['databaseURL'] = rtrim($out['databaseURL'], '/');
            break;
        case 'custom':
            $rows = [];
            foreach (preg_split('/\R/', (string)($in['lines'] ?? '')) ?: [] as $n => $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#') { continue; }
                if (!preg_match('/^([A-Za-z_][A-Za-z0-9_]{0,39})\s*=\s*(.*)$/', $line, $m)) { $err[] = 'บรรทัด ' . ($n + 1) . ' ต้องอยู่ในรูป NAME=ค่า (NAME ใช้ a-z 0-9 _ ขึ้นต้นด้วยตัวอักษร)'; continue; }
                if (stripos($m[2], 'private_key') !== false || str_contains($m[2], '-----BEGIN')) { $err[] = 'บรรทัด ' . ($n + 1) . ' ดูเหมือน private key — ห้ามเก็บ'; continue; }
                if (strlen($m[2]) > 1000) { $err[] = 'บรรทัด ' . ($n + 1) . ' ค่ายาวเกิน 1000 ตัวอักษร'; continue; }
                $rows[] = ['name' => $m[1], 'value' => $m[2]];
            }
            if (count($rows) > 50) { $err[] = 'ตั้งได้ไม่เกิน 50 ตัวแปร'; }
            $out = array_slice($rows, 0, 50);
            break;
        default:
            $err[] = 'ไม่รู้จักประเภทการเชื่อมต่อ';
    }
    return [$out, $err];
}

/** ทดสอบการเชื่อมต่อจากค่าที่บันทึกไว้ @return array{ok:bool,message:string} */
function fs_conn_test(string $type): array
{
    $all = fs_conn_load();
    $c = $all[$type] ?? [];
    try {
        switch ($type) {
            case 'sqlite':
                if (!extension_loaded('pdo_sqlite')) { return ['ok' => false, 'message' => 'PHP ยังไม่ได้เปิด extension pdo_sqlite']; }
                $path = fs_paths()['data'] . '/' . basename((string)$c['file']);
                $pdo = new PDO('sqlite:' . $path);
                $v = $pdo->query('select sqlite_version()')->fetchColumn();
                return ['ok' => true, 'message' => "เปิดไฟล์ data/{$c['file']} ได้ (SQLite $v)" . (is_file($path) ? '' : ' — ไฟล์ใหม่ ยังไม่มีตาราง')];
            case 'mysql':
                if (!extension_loaded('pdo_mysql')) { return ['ok' => false, 'message' => 'PHP ยังไม่ได้เปิด extension pdo_mysql']; }
                $dsn = "mysql:host={$c['host']};port={$c['port']};charset=utf8mb4" . ($c['database'] !== '' ? ";dbname={$c['database']}" : '');
                $pdo = new PDO($dsn, (string)$c['user'], (string)$c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]);
                return ['ok' => true, 'message' => 'เชื่อมต่อสำเร็จ — MySQL/MariaDB ' . $pdo->query('select version()')->fetchColumn()];
            case 'supabase':
                if ($c['url'] === '' || $c['anon_key'] === '') { return ['ok' => false, 'message' => 'ยังไม่ได้กรอก Project URL และ anon key']; }
                [$st, , $err] = fs_http('GET', $c['url'] . '/auth/v1/settings', ['apikey: ' . $c['anon_key']], null, 8);
                if ($err) { return ['ok' => false, 'message' => 'เชื่อมต่อเครือข่ายไม่ได้: ' . $err]; }
                if ($st === 200) { return ['ok' => true, 'message' => 'เชื่อมต่อ Supabase สำเร็จ (anon key ใช้ได้)']; }
                return ['ok' => false, 'message' => $st === 401 || $st === 403 ? 'anon key ไม่ถูกต้อง (HTTP ' . $st . ')' : 'Supabase ตอบกลับ HTTP ' . $st . ' — ตรวจ Project URL'];
            case 'firebase':
                foreach (['apiKey', 'projectId', 'appId'] as $k) { if ($c[$k] === '') { return ['ok' => false, 'message' => "ยังไม่ได้กรอก $k"]; } }
                if ($c['databaseURL'] === '') { return ['ok' => true, 'message' => 'ค่า config ครบ (ยังไม่ได้ตั้ง databaseURL จึงไม่ได้ทดสอบเครือข่าย)']; }
                [$st, , $err] = fs_http('GET', $c['databaseURL'] . '/.json?shallow=true', [], null, 8);
                if ($err) { return ['ok' => false, 'message' => 'เชื่อมต่อเครือข่ายไม่ได้: ' . $err]; }
                if ($st === 200) { return ['ok' => true, 'message' => 'เชื่อมต่อ Realtime Database สำเร็จ']; }
                if ($st === 401) { return ['ok' => true, 'message' => 'ติดต่อฐานข้อมูลได้ แต่กฎ (Rules) ไม่อนุญาตให้อ่าน — แก้ Rules ใน Firebase Console ถ้าต้องการให้อ่านได้']; }
                return ['ok' => false, 'message' => $st === 404 ? 'ไม่พบฐานข้อมูลที่ databaseURL นี้' : 'Firebase ตอบกลับ HTTP ' . $st];
        }
    } catch (Throwable $e) {
        return ['ok' => false, 'message' => $e->getMessage()];
    }
    return ['ok' => false, 'message' => 'ไม่รู้จักประเภทการเชื่อมต่อ'];
}

function fs_conn_input(string $name, string $label, $value, string $type = 'text', string $hint = '', string $ph = ''): string
{
    $id = 'f_' . $name . '_' . substr(md5($label . $name), 0, 5);
    $secret = $type === 'password';
    return '<div class="fg"><label for="' . $id . '">' . fs_h($label) . '</label><div class="fg-row">'
        . '<input id="' . $id . '" name="' . fs_h($name) . '" type="' . ($secret ? 'password' : fs_h($type)) . '" value="' . fs_h((string)$value) . '"'
        . ' placeholder="' . fs_h($ph) . '" autocomplete="off" spellcheck="false">'
        . ($secret ? '<button type="button" class="btn btn-sm btn-ghost" data-toggle-secret="' . $id . '">แสดง</button>' : '')
        . '</div>' . ($hint !== '' ? '<small>' . $hint . '</small>' : '') . '</div>';
}

function fs_conn_card(string $type, string $icon, string $title, string $desc, string $fields, array $errors, bool $saved, string $status): string
{
    $h = '<div class="card card-outline conn-card" id="c-' . $type . '"><div class="card-header"><h3 class="card-title">' . fs_icon($icon) . ' ' . fs_h($title) . '</h3>'
       . '<span class="card-tools">' . $status . '</span></div><div class="card-body">'
       . '<p class="muted">' . $desc . '</p>';
    if ($saved) { $h .= '<div class="callout c-success"><p>บันทึกแล้ว ✔ และอัปเดตไฟล์เชื่อมต่อให้แล้ว</p></div>'; }
    foreach ($errors as $e) { $h .= '<div class="callout c-danger"><p>' . fs_h($e) . '</p></div>'; }
    $h .= '<form method="post" action="/connections#c-' . $type . '"><input type="hidden" name="type" value="' . $type . '">' . $fields
        . '<div class="fg-actions"><button class="btn btn-primary" type="submit">บันทึก</button> '
        . '<button class="btn btn-ghost" type="button" data-test="' . $type . '">ทดสอบการเชื่อมต่อ</button> <span class="test-out" id="t-' . $type . '"></span></div></form>'
        . '</div></div>';
    return $h;
}

function fs_page_connections(): void
{
    $errors = []; $savedType = '';
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        fs_guard_post();
        $type = (string)($_POST['type'] ?? '');
        [$clean, $errs] = fs_conn_clean($type, $_POST);
        if (!$errs) {
            $all = fs_conn_load();
            $all[$type] = $clean;
            if (fs_conn_save($all)) { fs_conn_sync_helper(); $savedType = $type; }
            else { $errs[] = 'เขียนไฟล์ data/connections.json ไม่ได้ — ตรวจว่าแฟลชไดรฟ์ไม่ได้ถูกล็อกเขียน'; }
        }
        if ($errs) { $errors[$type] = $errs; }
    }
    fs_conn_sync_helper();
    $c = fs_conn_load();
    $set = fn(bool $on) => $on ? fs_badge('ตั้งค่าแล้ว', 'success') : fs_badge('ยังไม่ได้ตั้ง', 'warning');
    $e = fn(string $t) => $errors[$t] ?? [];
    $s = fn(string $t) => $savedType === $t;
    $note = fn(string $t) => isset($errors[$t]) ? ($_POST + $c[$t]) : $c[$t];   // ถ้าตรวจไม่ผ่านให้คงค่าที่พิมพ์ไว้

    $sq = $note('sqlite'); $my = $note('mysql'); $sb = $note('supabase'); $fb = $note('firebase');
    $customLines = isset($errors['custom']) ? (string)($_POST['lines'] ?? '') : implode("\n", array_map(fn($r) => $r['name'] . '=' . $r['value'], $c['custom']));

    $cards = fs_conn_card('sqlite', 'database', 'SQLite (แนะนำสำหรับเริ่มต้น)',
        'ไฟล์ฐานข้อมูลเก็บในโฟลเดอร์ <code>data</code> บนแฟลชไดรฟ์ ไม่ต้องติดตั้งเซิร์ฟเวอร์ฐานข้อมูล',
        fs_conn_input('file', 'ชื่อไฟล์ฐานข้อมูล', $sq['file'], 'text', 'เช่น app.sqlite — เก็บที่ data/', 'app.sqlite'), $e('sqlite'), $s('sqlite'), $set(true))
    . fs_conn_card('mysql', 'server', 'MySQL / MariaDB',
        'ใช้กับ MariaDB ของ FlashServer (ติดตั้ง/เริ่มได้ที่ Dashboard → เครื่องมือ) หรือเซิร์ฟเวอร์อื่นของวิทยาลัย',
        '<div class="fg-grid">' . fs_conn_input('host', 'Host', $my['host']) . fs_conn_input('port', 'Port', $my['port'], 'number', 'MariaDB ของ FlashServer ใช้พอร์ต ' . fs_h(fs_env('FS_MYSQL_PORT', '3307')))
        . fs_conn_input('user', 'ชื่อผู้ใช้', $my['user']) . fs_conn_input('password', 'รหัสผ่าน', $my['password'], 'password', 'MariaDB ของ FlashServer: root ไม่มีรหัสผ่าน')
        . fs_conn_input('database', 'ชื่อฐานข้อมูล (ไม่บังคับ)', $my['database']) . '</div>', $e('mysql'), $s('mysql'), $set($my['database'] !== '' || $my['password'] !== ''))
    . fs_conn_card('supabase', 'plug', 'Supabase',
        'ใช้ <b>Project URL</b> และ <b>anon (public) key</b> จาก Supabase → Project Settings → API <b>ห้ามใส่ service_role key</b> (ระบบจะปฏิเสธ) ส่วนข้อมูล Postgres ใช้เมื่อติดตั้ง Add-on Supabase',
        '<div class="fg-grid">' . fs_conn_input('url', 'Project URL', $sb['url'], 'text', '', 'https://xxxxxxxx.supabase.co') . fs_conn_input('anon_key', 'anon (public) key', $sb['anon_key'], 'password')
        . fs_conn_input('db_host', 'Postgres host (ไม่บังคับ)', $sb['db_host'], 'text', 'Project Settings → Database → Connection string') . fs_conn_input('db_port', 'Postgres port', $sb['db_port'], 'number')
        . fs_conn_input('db_name', 'Postgres database', $sb['db_name']) . fs_conn_input('db_user', 'Postgres user', $sb['db_user'])
        . fs_conn_input('db_password', 'Postgres password', $sb['db_password'], 'password') . '</div>', $e('supabase'), $s('supabase'), $set($c['supabase']['url'] !== '' && $c['supabase']['anon_key'] !== ''))
    . fs_conn_card('firebase', 'plug', 'Firebase',
        'คัดลอกจาก Firebase Console → Project settings → Your apps → <b>Web app config</b> (เป็น key สาธารณะ ปลอดภัยพอสำหรับฝั่งเบราว์เซอร์ — ความปลอดภัยจริงอยู่ที่ Security Rules) <b>ห้ามใส่ไฟล์ Service Account (JSON)</b>',
        '<div class="fg-grid">' . implode('', array_map(fn($k) => fs_conn_input($k, $k, $fb[$k], 'text', $k === 'databaseURL' ? 'ใช้กับ Realtime Database (ไม่บังคับ)' : ''), array_keys(fs_conn_defaults()['firebase']))) . '</div>',
        $e('firebase'), $s('firebase'), $set($c['firebase']['apiKey'] !== '' && $c['firebase']['projectId'] !== ''))
    . fs_conn_card('custom', 'tool', 'ตัวแปรอื่น ๆ (API key อื่น ๆ)',
        'ใส่ทีละบรรทัดในรูป <code>NAME=ค่า</code> เช่น Line Notify, Google Maps ใช้ใน PHP ด้วย <code>fs_custom(\'NAME\')</code>',
        '<div class="fg"><textarea name="lines" rows="5" spellcheck="false" placeholder="GOOGLE_MAPS_KEY=AIza...">' . fs_h($customLines) . '</textarea></div>', $e('custom'), $s('custom'), $set(count($c['custom']) > 0));

    $dataDir = fs_paths()['data'];
    $usage = <<<'PHP'
<?php
require getenv('FS_DATA_DIR') . '/fs_connect.php';

$pdo = fs_db_sqlite();                         // SQLite ตามที่ตั้งไว้ด้านบน
$rows = $pdo->query('SELECT * FROM students')->fetchAll();

$r = fs_supabase('GET', 'products', null, ['select' => '*', 'limit' => 10]);
if ($r['error']) { echo $r['error']; } else { print_r($r['data']); }

$fb = fs_firebase_config();                    // ส่งต่อให้ JavaScript SDK ด้วย json_encode($fb)
PHP;

    $body = '<div class="callout c-warning"><h4>🔐 อ่านก่อนใส่ Key</h4><p>ค่าทั้งหมดเก็บเป็น <b>ข้อความธรรมดา</b> ที่ <code>' . fs_h($dataDir) . '/connections.json</code> '
        . '(อยู่นอกโฟลเดอร์ www จึงเปิดผ่านเว็บไม่ได้ และไม่ถูกอัปโหลดขึ้น GitHub) · ใช้เฉพาะ key แบบ <b>สาธารณะ</b> (Supabase anon key, Firebase web config) '
        . '· <b>ห้าม</b>ใส่ service_role key หรือไฟล์ service account · อย่าก๊อปโฟลเดอร์ <code>data</code> ให้เพื่อนหรือส่งออกนอกห้องเรียน</p></div>'
        . '<div class="row"><div class="c-12">' . $cards . '</div></div>'
        . '<div class="card"><div class="card-header"><h3 class="card-title">' . fs_icon('tool') . ' วิธีเรียกใช้ในโค้ดของนักเรียน</h3></div><div class="card-body">'
        . '<p>ไฟล์เชื่อมต่อถูกสร้างให้อัตโนมัติที่ <code>data/fs_connect.php</code> — แค่ <code>require</code> แล้วเรียกฟังก์ชัน:</p><pre>' . fs_h($usage) . '</pre></div></div>'
        . <<<'JS'
<style>
.conn-card{margin-bottom:16px}.muted{color:var(--muted);margin:0 0 12px}
.fg{margin-bottom:12px}.fg label{display:block;font-weight:600;margin-bottom:4px}.fg small{display:block;color:var(--muted);margin-top:3px}
.fg input,.fg textarea{width:100%;padding:8px 10px;border:1px solid var(--line);border-radius:6px;background:var(--card);color:var(--text);font:inherit}
.fg textarea{font-family:Consolas,monospace;font-size:13px}.fg-row{display:flex;gap:6px}.fg-row input{flex:1}
.fg-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:0 16px}
.fg-actions{margin-top:6px;display:flex;gap:8px;align-items:center;flex-wrap:wrap}.btn-ghost{background:transparent;border:1px solid var(--line);color:var(--text);cursor:pointer;border-radius:6px;padding:6px 12px;font:inherit}
.test-out{font-size:14px}.test-out.ok{color:var(--success)}.test-out.bad{color:var(--danger)}
</style>
<script>
document.querySelectorAll('[data-toggle-secret]').forEach(function(b){b.addEventListener('click',function(){var i=document.getElementById(b.dataset.toggleSecret);i.type=i.type==='password'?'text':'password';b.textContent=i.type==='password'?'แสดง':'ซ่อน';});});
document.querySelectorAll('[data-test]').forEach(function(b){b.addEventListener('click',function(){
  var out=document.getElementById('t-'+b.dataset.test);out.className='test-out';out.textContent='กำลังทดสอบ… (ทดสอบจากค่าที่บันทึกล่าสุด)';b.disabled=true;
  fetch('/api/connections/test',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'type='+encodeURIComponent(b.dataset.test)})
   .then(function(r){return r.json();}).then(function(j){out.className='test-out '+(j.ok?'ok':'bad');out.textContent=(j.ok?'✔ ':'✘ ')+j.message;})
   .catch(function(){out.className='test-out bad';out.textContent='✘ ทดสอบไม่สำเร็จ';}).finally(function(){b.disabled=false;});});});
</script>
JS;
    fs_layout('connections', 'การเชื่อมต่อ / Key', 'ตั้งค่าฐานข้อมูลและ API ครั้งเดียว ใช้ได้ทุกโปรเจกต์', ['การเชื่อมต่อ'], $body);
}

function fs_api_connection_test(): void
{
    fs_guard_post();
    $type = (string)($_POST['type'] ?? '');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(in_array($type, FS_CONN_TYPES, true) && $type !== 'custom' ? fs_conn_test($type) : ['ok' => false, 'message' => 'ประเภทนี้ไม่มีการทดสอบ'], JSON_UNESCAPED_UNICODE);
}
