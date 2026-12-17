<?php
/**
 * FlashServer Dashboard — ตัวรับคำขอทั้งหมด (ใช้เป็น router ของ php -S)
 * launcher เริ่มด้วย:  php -S 127.0.0.1:8082 -t dashboard dashboard/index.php
 */

declare(strict_types=1);

$uri = rawurldecode((string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'));
$uri = '/' . ltrim(str_replace('\\', '/', $uri), '/');

if (str_contains($uri, '..')) { http_response_code(400); echo 'Bad request'; return true; }

require_once __DIR__ . '/app/dashboard.php';
require_once __DIR__ . '/app/connections.php';
require_once __DIR__ . '/app/update.php';

try { fs_conn_sync_helper(); } catch (Throwable $e) { /* ไม่ให้หน้าล่มเพราะเขียนไฟล์ช่วยไม่ได้ */ }

$route = rtrim($uri, '/') === '' ? '/' : rtrim($uri, '/');
switch ($route) {
    case '/connections':
        fs_page_connections();
        return true;
    case '/update':
        fs_page_update();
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
