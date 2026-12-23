<?php
/**
 * FlashServer Dashboard — ตัวจัดเส้นทาง (เรียกจาก system/router.php)
 *
 *   /                  ภาพรวม (เมื่อโฟลเดอร์ www ไม่มี index.php/index.html ของตัวเอง)
 *   /             ภาพรวม (เข้าได้เสมอ)
 *   /projects     รายการโปรเจกต์
 *   /project?name=ชื่อโฟลเดอร์
 *   /databases    แต่ละโปรเจกต์เชื่อมต่อฐานข้อมูลชุดไหน
 *   /services     ตรวจสอบ Service ที่ขาด
 *   /progress     กราฟความคืบหน้า
 *   /api/status   สรุปสถานะเป็น JSON
 *   /assets/*     ไฟล์ CSS/JS ของ Dashboard
 */

declare(strict_types=1);

require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/view.php';

/** ส่งไฟล์ใน assets (อนุญาตเฉพาะชื่อไฟล์ที่มีอยู่จริงในโฟลเดอร์ assets) */
function fs_serve_asset(string $file): bool
{
    $dir = dirname(__DIR__) . '/assets';
    if (preg_match('#^fonts/(noto-sans-thai-(?:latin|thai)-\d{3}-normal\.woff2)$#', $file, $fm) && is_file($dir . '/fonts/' . $fm[1])) {
        header('Content-Type: font/woff2');
        header('Cache-Control: public, max-age=31536000, immutable');
        readfile($dir . '/fonts/' . $fm[1]);
        return true;
    }
    $file = basename($file);
    if ($file === '' || $file[0] === '.' || !is_file($dir . '/' . $file)) { return false; }
    static $types = ['css' => 'text/css; charset=utf-8', 'js' => 'application/javascript; charset=utf-8', 'md' => 'text/plain; charset=utf-8'];
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    if (!isset($types[$ext])) { return false; }
    header('Content-Type: ' . $types[$ext]);
    header('Cache-Control: public, max-age=300');
    readfile($dir . '/' . $file);
    return true;
}

/** @return bool true ถ้า Dashboard จัดการคำขอนี้แล้ว */
function fs_dashboard_dispatch(string $uri): bool
{
    if (str_starts_with($uri, '/assets/')) {
        if (!fs_serve_asset(substr($uri, strlen('/assets/')))) { http_response_code(404); echo 'Not found'; }
        return true;
    }

    $uri = rtrim($uri, '/') === '' ? '/' : rtrim($uri, '/');
    switch ($uri) {
        case '/':
            fs_page_overview();
            return true;
        case '/projects':
            fs_page_projects();
            return true;
        case '/project':
            if (!fs_page_project((string)($_GET['name'] ?? ''))) {
                http_response_code(404);
                fs_layout('projects', 'ไม่พบโปรเจกต์', '', ['<a href="/projects">โปรเจกต์</a>', 'ไม่พบ'],
                    '<div class="callout c-danger"><h4>ไม่พบโปรเจกต์ชื่อนี้</h4><p><a href="/projects">← กลับรายการโปรเจกต์</a></p></div>');
            }
            return true;
        case '/databases':
            fs_page_databases();
            return true;
        case '/services':
            fs_page_services();
            return true;
        case '/progress':
            fs_page_progress();
            return true;
        case '/api/status':
            $all = fs_collect();
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['summary' => $all['summary'], 'mysql' => ['enabled' => $all['mysql']['enabled'], 'running' => $all['mysql']['running'], 'port' => $all['mysql']['port']],
                'services' => array_map(fn($s) => ['label' => $s['label'], 'status' => $s['status']], $all['services']),
                'generated' => $all['generated']], JSON_UNESCAPED_UNICODE);
            return true;
    }
    return false;
}
