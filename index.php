<?php
/**
 * FlashServer Dashboard — ตัวรับคำขอทั้งหมด (ใช้เป็น router ของ php -S)
 * FlashServer v1.7 เสิร์ฟผ่าน PHP Web Server (พอร์ต 8080) ที่ /Dashboard/ — front router ของ launcher เรียกไฟล์นี้
 */

declare(strict_types=1);

$uri = rawurldecode((string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'));
$uri = '/' . ltrim(str_replace('\\', '/', $uri), '/');

if (str_contains($uri, '..')) { http_response_code(400); echo 'Bad request'; return true; }

// ---- ทำงานได้ 2 แบบ: (1) เสิร์ฟผ่าน PHP Web Server ที่ /Dashboard/...  (2) เสิร์ฟเป็นรากของตัวเอง (ใช้ทดสอบ)
// ถ้า URL ขึ้นต้นด้วย /Dashboard จะตัดส่วนนำหน้าออกเพื่อหาเส้นทาง แล้วเติมกลับให้ลิงก์ทุกอันในหน้าเว็บ
$prefix = '';
if (preg_match('#^/Dashboard(?=/|$)#i', $uri, $pm)) {
    $prefix = $pm[0];
    $uri = substr($uri, strlen($prefix));
    $uri = $uri === '' || $uri === false ? '/' : $uri;
}
define('FS_BASE_PATH', $prefix);
if ($prefix !== '') {
    $skip = preg_quote(ltrim($prefix, '/'), '#');
    ob_start(static function (string $html) use ($prefix, $skip): string {
        // href="/x"  src="/x"  action="/x"  fetch('/x')  location.href='/x'  →  ใส่ prefix (ข้ามลิงก์ที่มี prefix แล้ว และ //host)
        return (string)preg_replace('#((?:href|src|action)=|fetch\(|location\.href=)(["\'])/(?!/|' . $skip . '(?:[/"\'?\#]))#i', '$1$2' . $prefix . '/', $html);
    });
}

require_once __DIR__ . '/app/dashboard.php';
require_once __DIR__ . '/app/connections.php';
require_once __DIR__ . '/app/ctl.php';
require_once __DIR__ . '/app/update.php';
require_once __DIR__ . '/app/tools.php';

try { fs_conn_sync_helper(); } catch (Throwable $e) { /* ไม่ให้หน้าล่มเพราะเขียนไฟล์ช่วยไม่ได้ */ }

$route = rtrim($uri, '/') === '' ? '/' : rtrim($uri, '/');
switch ($route) {
    case '/connections':
        fs_page_connections();
        return true;
    case '/update':
        fs_page_update();
        return true;
    case '/tools':
        fs_page_tools();
        return true;
    case '/api/ctl/status':
    case '/api/ctl/addons':
    case '/api/ctl/send':
        fs_api_ctl(substr($route, strlen('/api/ctl/')));
        return true;
    case '/api/connections/test':
        fs_api_connection_test();
        return true;
    case '/api/update/check':
    case '/api/update/progress':
    case '/api/update/start':
    case '/api/update/rollback':
        fs_api_update(substr($route, strlen('/api/update/')));
        return true;
}

if (fs_dashboard_dispatch($uri)) { return true; }

http_response_code(404);
fs_layout('dashboard', 'ไม่พบหน้านี้', '', ['404'], '<div class="callout c-danger"><h4>ไม่พบหน้า ' . fs_h($uri) . '</h4><p><a href="/">← กลับหน้าแรก</a></p></div>');
return true;
