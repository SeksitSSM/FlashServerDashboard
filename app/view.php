<?php
/**
 * FlashServer Dashboard — ส่วนแสดงผล (โครงหน้า + หน้าต่าง ๆ)
 */

declare(strict_types=1);

/* ---------------------------------------------------------------- ไอคอน (SVG ฝังในโค้ด ไม่ต้องโหลดไฟล์) */

function fs_icon(string $name, string $extra = ''): string
{
    static $p = [
        'dashboard' => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'folder'    => '<path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>',
        'database'  => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/>',
        'trend'     => '<polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/>',
        'server'    => '<rect x="2" y="2" width="20" height="8" rx="2"/><rect x="2" y="14" width="20" height="8" rx="2"/><line x1="6" y1="6" x2="6.01" y2="6"/><line x1="6" y1="18" x2="6.01" y2="18"/>',
        'tool'      => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
        'plug'      => '<path d="M12 22v-5"/><path d="M9 8V2"/><path d="M15 8V2"/><path d="M18 8v5a4 4 0 0 1-4 4h-4a4 4 0 0 1-4-4V8Z"/>',
        'download'  => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
        'power'     => '<path d="M18.36 6.64a9 9 0 1 1-12.73 0"/><line x1="12" y1="2" x2="12" y2="12"/>',
        'menu'      => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'sun'       => '<circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>',
        'refresh'   => '<polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/>',
        'check'     => '<polyline points="20 6 9 17 4 12"/>',
        'alert'     => '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        'x'         => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
        'info'      => '<line x1="12" y1="16" x2="12" y2="11"/><line x1="12" y1="8" x2="12.01" y2="8"/>',
        'code'      => '<polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/>',
        'external'  => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>',
        'file'      => '<path d="M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><polyline points="13 2 13 9 20 9"/>',
        'clock'     => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'layers'    => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
        'heart'     => '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
    ];
    if ($name === 'moon') {
        $path = '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>';
    } else {
        $path = $p[$name] ?? '';
    }
    return '<svg class="ic ' . $extra . '" viewBox="0 0 24 24" aria-hidden="true">' . $path . '</svg>';
}

/* ---------------------------------------------------------------- ชิ้นส่วน UI */

function fs_chip(string $status): string
{
    $icon = ['ok' => 'check', 'error' => 'x', 'warn' => 'alert', 'info' => 'info'][$status] ?? 'info';
    $title = ['ok' => 'พร้อม', 'error' => 'ต้องแก้ไข', 'warn' => 'ควรตรวจสอบ', 'info' => 'ข้อมูล'][$status] ?? '';
    return '<span class="chip ' . $status . '" title="' . $title . '">' . fs_icon($icon) . '</span>';
}

function fs_badge(string $text, string $cls = 'secondary'): string
{
    return '<span class="badge bg-' . $cls . '">' . fs_h($text) . '</span>';
}

function fs_progress(?int $v, bool $label = true): string
{
    if ($v === null) { return '<span class="muted">—</span>'; }
    $cls = $v >= 80 ? 's' : ($v >= 50 ? '' : ($v >= 25 ? 'w' : 'd'));
    return '<div class="prog-row"><div class="progress"><div class="progress-bar ' . $cls . '" style="width:' . $v . '%"></div></div>'
        . ($label ? '<span>' . $v . '%</span>' : '') . '</div>';
}

function fs_type_badge(string $t): string
{
    return ['project' => fs_badge('โปรเจกต์', 'primary'), 'example' => fs_badge('ตัวอย่าง', 'info'), 'tool' => fs_badge('เครื่องมือ', 'secondary')][$t] ?? '';
}

/** ป้ายฐานข้อมูล: ชนิด + ชื่อ สีตามสถานะ */
function fs_db_badge(array $d): string
{
    $cls = ['ok' => 'success', 'missing' => ($d['type'] === 'mysql' ? 'danger' : 'secondary'), 'service_off' => 'danger',
            'error' => 'danger', 'unknown' => 'warning', 'memory' => 'secondary'][$d['status']] ?? 'secondary';
    $type = $d['type'] === 'mysql' ? 'MySQL' : 'SQLite';
    $name = $d['name'] ?: '?';
    return '<span class="badge bg-' . $cls . '" title="' . fs_h($d['detail']) . '">' . $type . ' · ' . fs_h($name) . '</span>';
}

function fs_db_status_text(array $d): array
{
    return [
        'ok' => ['ok', 'เชื่อมต่อได้'], 'missing' => [$d['type'] === 'mysql' ? 'error' : 'info', $d['type'] === 'mysql' ? 'ไม่พบฐานข้อมูล' : 'ยังไม่สร้างไฟล์'],
        'service_off' => ['error', 'MySQL ไม่ทำงาน'], 'error' => ['error', 'ผิดพลาด'], 'unknown' => ['warn', 'ไม่ทราบ'], 'memory' => ['info', 'ในหน่วยความจำ'],
    ][$d['status']] ?? ['info', '-'];
}

function fs_rel_path(?string $path): string
{
    if (!$path) { return '-'; }
    $paths = fs_paths();
    $path = fs_norm($path);
    foreach (['data' => 'data/', 'www' => 'www/'] as $k => $prefix) {
        if (str_starts_with($path, $paths[$k] . '/')) { return $prefix . substr($path, strlen($paths[$k]) + 1); }
    }
    return $path;
}

function fs_open_link(array $p): string
{
    return '<a class="btn btn-sm" href="' . fs_h($p['url']) . '" target="_blank" rel="noopener">' . fs_icon('external') . ' เปิด</a>';
}

/* ---------------------------------------------------------------- โครงหน้า */

function fs_layout(string $active, string $title, string $sub, array $crumbs, string $body, array $data = []): void
{
    $all = fs_collect();
    $S = $all['summary'];
    $projects = array_filter($all['projects'], fn($p) => $p['type'] !== 'tool');
    $tools = array_filter($all['projects'], fn($p) => $p['type'] === 'tool');
    $issueCount = $S['svc_error'];

    $menu = [
        ['dashboard', '/', 'ภาพรวม', 'dashboard', ''],
        ['projects', '/projects', 'โปรเจกต์', 'folder', fs_badge((string)count($projects), 'info')],
        ['databases', '/databases', 'ฐานข้อมูล', 'database', ''],
        ['services', '/services', 'ตรวจสอบ Service', 'server', $issueCount ? fs_badge((string)$issueCount, 'danger') : fs_badge('พร้อม', 'success')],
        ['progress', '/progress', 'ความคืบหน้า', 'trend', ''],
        ['connections', '/connections', 'การเชื่อมต่อ / Key', 'plug', ''],
        ['tools', '/tools', 'เครื่องมือ / ติดตั้ง', 'tool', ''],
        ['update', '/update', 'อัปเดต Dashboard', 'download', ''],
    ];

    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    ?>
<!doctype html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= fs_h($title) ?> · FlashServer</title>
<script>try{var t=localStorage.getItem('fs-theme')||(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light');document.documentElement.setAttribute('data-theme',t)}catch(e){}</script>
<link rel="stylesheet" href="/assets/dashboard.css">
</head>
<body>
<div class="wrapper">
  <aside class="sidebar" id="sidebar">
    <a class="brand" href="/"><span class="brand-logo">FS</span><b>Flash<strong>Server</strong></b></a>
    <div class="side-panel">
      <span class="dot"></span>ออนไลน์ · พอร์ต <?= fs_h(fs_env('FS_PORT', (string)($_SERVER['SERVER_PORT'] ?? ''))) ?><br>
      <small>PHP <?= fs_h(PHP_VERSION) ?> · <?= fs_h(date_default_timezone_get()) ?></small>
    </div>
    <ul class="nav">
      <li class="nav-header">เมนูหลัก</li>
      <?php foreach ($menu as [$key, $href, $label, $ic, $badge]): ?>
        <li><a href="<?= $href ?>" class="<?= $key === $active ? 'active' : '' ?>"><?= fs_icon($ic) ?><span><?= $label ?></span><?= $badge ?></a></li>
      <?php endforeach; ?>
      <li class="nav-header">เครื่องมือ</li>
      <?php foreach ($tools as $t): ?>
        <li><a href="<?= fs_h($t['url']) ?>" target="_blank" rel="noopener"><?= fs_icon('tool') ?><span><?= fs_h($t['title']) ?></span><?= fs_icon('external') ?></a></li>
      <?php endforeach; ?>
      <?php if (!$tools): ?><li><span class="nav-header" style="display:block;text-transform:none;letter-spacing:0">ยังไม่มีเครื่องมือ</span></li><?php endif; ?>
    </ul>
    <div class="side-foot">FlashServer <?= fs_h(fs_env('FS_VERSION', '?')) ?> · Dashboard <?= fs_h(fs_dash_version()) ?><br>ใช้งานได้ทุกเครื่อง ไม่ต้องติดตั้ง</div>
  </aside>
  <div class="sidebar-backdrop"></div>

  <div class="main">
    <header class="topbar">
      <button class="icon-btn" data-act="menu" title="ซ่อน/แสดงเมนู"><?= fs_icon('menu') ?></button>
      <a class="top-link <?= $active === 'dashboard' ? 'active' : '' ?>" href="/"><?= fs_icon('dashboard') ?><span>ภาพรวม</span></a>
      <a class="top-link <?= $active === 'projects' ? 'active' : '' ?>" href="/projects"><?= fs_icon('folder') ?><span>โปรเจกต์</span></a>
      <div class="sp"></div>
      <a class="top-link" href="<?= fs_h($_SERVER['REQUEST_URI'] ?? '/') ?>" title="โหลดข้อมูลใหม่"><?= fs_icon('refresh') ?><span>รีเฟรช</span></a>
      <button class="icon-btn" data-act="theme" title="สลับโหมดสว่าง/มืด"><?= fs_icon('moon') ?></button>
      <a class="top-link btn-stop" href="/tools" title="ติดตั้ง MariaDB/phpMyAdmin, เริ่ม/หยุด Service, ปิดโปรแกรม"><?= fs_icon('power') ?><span>เครื่องมือ</span></a>
    </header>

    <section class="content-header">
      <h1><?= fs_h($title) ?><?php if ($sub !== ''): ?><small><?= fs_h($sub) ?></small><?php endif; ?></h1>
      <ol class="breadcrumb">
        <li><a href="/">หน้าแรก</a></li>
        <?php foreach ($crumbs as $c): ?><li><?= $c ?></li><?php endforeach; ?>
      </ol>
    </section>

    <section class="content"><?= $body ?></section>

    <footer class="footer">ข้อมูลสแกนเมื่อ <?= fs_h(fs_thai_date($all['generated'], true)) ?> · ตรวจจากโค้ดในโฟลเดอร์ www (เป็นการประมาณจากรูปแบบโค้ดที่พบบ่อย) · กด "รีเฟรช" เพื่ออัปเดต</footer>
  </div>
</div>
<script src="/assets/chart.umd.js"></script>
<script>window.FS_DATA = <?= json_encode($data + ['charts' => $all['charts']], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<script src="/assets/app.js"></script>
</body>
</html>
<?php
}

/** เก็บผลลัพธ์ของ callback เป็นข้อความ */
function fs_capture(callable $fn): string
{
    ob_start();
    $fn();
    return (string)ob_get_clean();
}

/* ---------------------------------------------------------------- หน้า: ภาพรวม */

function fs_page_overview(): void
{
    $all = fs_collect(); $S = $all['summary'];
    $projects = array_filter($all['projects'], fn($p) => $p['type'] !== 'tool');
    $mine = array_filter($all['projects'], fn($p) => $p['type'] === 'project');
    $recent = $mine ?: $projects;   // ถ้ายังไม่มีโปรเจกต์ของนักเรียน แสดงตัวอย่างแทน
    uasort($recent, fn($a, $b) => $b['last'] <=> $a['last']);
    $recent = array_slice($recent, 0, 6, true);
    $bad = array_filter($all['services'], fn($s) => in_array($s['status'], ['error', 'warn'], true));
    $issueTotal = $S['svc_error'] + $S['proj_errors'];

    $body = fs_capture(function () use ($all, $S, $projects, $mine, $recent, $bad, $issueTotal) { ?>
<div class="row">
  <div class="c-3"><a class="small-box bg-info" href="/projects"><div class="inner"><h3><?= $S['projects'] ?><?php if ($S['examples']): ?><small> + <?= $S['examples'] ?> ตัวอย่าง</small><?php endif; ?></h3><p>โปรเจกต์ของคุณ</p></div><?= fs_icon('folder', 'big-ic') ?><span class="foot">ดูรายการโปรเจกต์ →</span></a></div>
  <div class="c-3"><a class="small-box bg-orange" href="/databases"><div class="inner"><h3><?= $S['with_db'] ?><small> / <?= $S['projects'] ?></small></h3><p>โปรเจกต์ที่เชื่อมฐานข้อมูล</p></div><?= fs_icon('database', 'big-ic') ?><span class="foot">ดูว่าต่อฐานข้อมูลชุดไหน →</span></a></div>
  <div class="c-3"><a class="small-box <?= $issueTotal ? 'bg-danger' : 'bg-success' ?>" href="/services"><div class="inner"><h3><?= $issueTotal ?></h3><p><?= $issueTotal ? 'รายการที่ต้องแก้ไข' : 'ทุกอย่างพร้อมพัฒนางาน' ?></p></div><?= fs_icon($issueTotal ? 'alert' : 'check', 'big-ic') ?><span class="foot">ตรวจสอบ Service →</span></a></div>
  <div class="c-3"><a class="small-box bg-warning" href="/progress"><div class="inner"><h3><?= number_format($S['loc']) ?><small> บรรทัด</small></h3><p>โค้ดทั้งหมด · <?= number_format($S['files']) ?> ไฟล์</p></div><?= fs_icon('code', 'big-ic') ?><span class="foot">ดูความคืบหน้า →</span></a></div>
</div>

<div class="row">
  <div class="c-8">
    <div class="card card-outline">
      <div class="card-header"><h3 class="card-title"><?= fs_icon('trend') ?> กิจกรรมการแก้ไขไฟล์ <?= FS_DAYS ?> วันล่าสุด</h3><span class="card-tools">ไฟล์ที่แก้ไขต่อวัน · คลิกชื่อโปรเจกต์ใต้กราฟเพื่อซ่อน/แสดง</span></div>
      <div class="card-body"><div class="chart-box"><canvas id="chActivity"></canvas></div></div>
    </div>
  </div>
  <div class="c-4">
    <div class="card card-outline o-orange">
      <div class="card-header"><h3 class="card-title"><?= fs_icon('database') ?> ฐานข้อมูลที่ใช้</h3></div>
      <div class="card-body"><div class="chart-box"><canvas id="chDbTypes"></canvas></div></div>
    </div>
  </div>
</div>

<div class="row">
  <div class="c-7">
    <div class="card card-outline o-info">
      <div class="card-header"><h3 class="card-title"><?= fs_icon('folder') ?> โปรเจกต์ที่แก้ไขล่าสุด</h3><a class="card-tools" href="/projects">ดูทั้งหมด</a></div>
      <div class="card-body p0 table-wrap">
        <table class="table">
          <thead><tr><th>โปรเจกต์</th><th>ฐานข้อมูล</th><th style="width:150px">ความคืบหน้า</th><th>แก้ไขล่าสุด</th></tr></thead>
          <tbody>
          <?php foreach ($recent as $p): ?>
            <tr>
              <td><a href="/project?name=<?= fs_h(rawurlencode($p['name'])) ?>"><b><?= fs_h($p['title']) ?></b></a><small><?= fs_h($p['name']) ?>/</small></td>
              <td><div class="badges"><?php foreach ($p['dbs'] as $d) { echo fs_db_badge($d); } if (!$p['dbs']) { echo '<span class="muted">—</span>'; } ?></div></td>
              <td><?= fs_progress($p['progress'] ?? $p['health']) ?><small><?= $p['progress'] !== null ? 'ที่ระบุเอง' : ($p['health'] !== null ? 'ความพร้อมอัตโนมัติ' : '') ?></small></td>
              <td class="nw"><?= fs_h(fs_ago($p['last'])) ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$recent): ?><tr><td colspan="4" class="empty">ยังไม่มีโปรเจกต์ — สร้างโฟลเดอร์ใหม่ใน <code>www</code> แล้วใส่ <code>index.php</code></td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="c-5">
    <div class="card card-outline <?= $bad ? 'o-danger' : 'o-success' ?>">
      <div class="card-header"><h3 class="card-title"><?= fs_icon('server') ?> ตรวจสอบ Service</h3><a class="card-tools" href="/services">รายละเอียด</a></div>
      <div class="card-body">
        <?php if (!$bad): ?>
          <div class="callout c-success" style="margin:0"><h4><?= fs_icon('check') ?> ครบถ้วน</h4><p>PHP, ส่วนขยาย และพื้นที่เก็บข้อมูลที่โปรเจกต์ต้องใช้พร้อมทั้งหมด</p></div>
        <?php else: foreach (array_slice($bad, 0, 6) as $s): ?>
          <div class="issue"><?= fs_chip($s['status']) ?><div class="tx"><b><?= fs_h($s['label']) ?></b>
            <small><?= fs_h($s['detail']) ?></small>
            <?php if ($s['needed_by']): ?><small>ใช้โดย: <?= fs_h(implode(', ', $s['needed_by'])) ?></small><?php endif; ?>
            <?php if ($s['fix']): ?><span class="fixline"><?= fs_h($s['fix']) ?></span><?php endif; ?></div></div>
        <?php endforeach; if (count($bad) > 6): ?><div class="muted" style="padding-top:8px">และอีก <?= count($bad) - 6 ?> รายการ</div><?php endif; endif; ?>
      </div>
    </div>
  </div>
</div>

<?php
    $projIssues = [];
    foreach ($mine as $p) { foreach ($p['issues'] as $i) { if (in_array($i[0], ['error', 'warn'], true)) { $projIssues[] = [$p, $i]; } } }
    if ($projIssues): ?>
<div class="card card-outline o-warning">
  <div class="card-header"><h3 class="card-title"><?= fs_icon('alert') ?> ปัญหาที่พบในโปรเจกต์ (<?= count($projIssues) ?>)</h3></div>
  <div class="card-body">
    <?php foreach (array_slice($projIssues, 0, 8) as [$p, $i]): ?>
      <div class="issue"><?= fs_chip($i[0]) ?><div class="tx"><a href="/project?name=<?= fs_h(rawurlencode($p['name'])) ?>"><b><?= fs_h($p['title']) ?></b></a><small><?= fs_h($i[1]) ?></small></div></div>
    <?php endforeach; ?>
    <?php if (count($projIssues) > 8): ?><div class="muted" style="padding-top:8px">และอีก <?= count($projIssues) - 8 ?> รายการ — ดูในหน้าของแต่ละโปรเจกต์</div><?php endif; ?>
  </div>
</div>
<?php endif;
    });
    fs_layout('dashboard', 'ภาพรวม', 'สถานะการพัฒนางานของคุณ', [], $body);
}

/* ---------------------------------------------------------------- หน้า: รายการโปรเจกต์ */

function fs_page_projects(): void
{
    $all = fs_collect();
    $projects = array_filter($all['projects'], fn($p) => $p['type'] !== 'tool');
    $tools = array_filter($all['projects'], fn($p) => $p['type'] === 'tool');

    $body = fs_capture(function () use ($projects, $tools) { ?>
<div class="card card-outline">
  <div class="card-header"><h3 class="card-title"><?= fs_icon('folder') ?> โปรเจกต์ทั้งหมด (<?= count($projects) ?>)</h3><span class="card-tools">โฟลเดอร์ใน <code>www</code> — 1 โฟลเดอร์ = 1 โปรเจกต์</span></div>
  <div class="card-body p0 table-wrap">
    <table class="table">
      <thead><tr><th>โปรเจกต์</th><th>ประเภท</th><th>เชื่อมฐานข้อมูล</th><th class="num">ไฟล์</th><th class="num">บรรทัดโค้ด</th><th>แก้ไขล่าสุด</th><th style="width:140px">ความพร้อม</th><th>ปัญหา</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($projects as $p):
        $e = count(array_filter($p['issues'], fn($i) => $i[0] === 'error'));
        $w = count(array_filter($p['issues'], fn($i) => $i[0] === 'warn')); ?>
        <tr>
          <td><a href="/project?name=<?= fs_h(rawurlencode($p['name'])) ?>"><b><?= fs_h($p['title']) ?></b></a><small><?= fs_h($p['name']) ?>/<?= $p['description'] !== '' ? ' · ' . fs_h($p['description']) : '' ?></small></td>
          <td><?= fs_type_badge($p['type']) ?></td>
          <td><div class="badges"><?php foreach ($p['dbs'] as $d) { echo fs_db_badge($d); } if (!$p['dbs']) { echo '<span class="muted">ไม่ใช้</span>'; } ?></div></td>
          <td class="num"><?= $p['files'] ?></td>
          <td class="num"><?= number_format($p['loc']) ?></td>
          <td class="nw"><?= fs_h(fs_ago($p['last'])) ?></td>
          <td><?= fs_progress($p['health']) ?></td>
          <td class="nw"><?= $e ? fs_badge($e . ' ผิดพลาด', 'danger') : '' ?> <?= $w ? fs_badge($w . ' เตือน', 'warning') : '' ?><?= (!$e && !$w) ? '<span class="txt-ok">' . fs_icon('check') . '</span>' : '' ?></td>
          <td class="nw"><?= $p['has_index'] ? fs_open_link($p) : '' ?> <a class="btn btn-sm" href="/project?name=<?= fs_h(rawurlencode($p['name'])) ?>">รายละเอียด</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$projects): ?><tr><td colspan="9" class="empty">ยังไม่มีโปรเจกต์ — สร้างโฟลเดอร์ใหม่ใน <code>www</code> เช่น <code>www\shop\index.php</code></td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="card-footer muted">"ความพร้อม" = เปอร์เซ็นต์ของรายการตรวจที่ผ่าน (มีหน้า index, ต่อฐานข้อมูลได้, PHP extension ครบ)</div>
</div>

<?php if ($tools): ?>
<div class="card card-outline o-info">
  <div class="card-header"><h3 class="card-title"><?= fs_icon('tool') ?> เครื่องมือที่ติดตั้งไว้</h3></div>
  <div class="card-body p0 table-wrap"><table class="table"><tbody>
    <?php foreach ($tools as $t): ?><tr><td><b><?= fs_h($t['title']) ?></b><small><?= fs_h($t['name']) ?>/</small></td><td><?= fs_open_link($t) ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
</div>
<?php endif; ?>
<?php });
    fs_layout('projects', 'โปรเจกต์', 'รายการและสถานะ', ['โปรเจกต์'], $body);
}

/* ---------------------------------------------------------------- หน้า: รายละเอียดโปรเจกต์ */

function fs_page_project(string $name): bool
{
    $all = fs_collect();
    if (!isset($all['projects'][$name]) || $all['projects'][$name]['type'] === 'tool') { return false; }
    $p = $all['projects'][$name];
    $ch = $all['charts'];
    $idx = null;
    foreach ($ch['cumulative'] as $i => $s) { if ($s['key'] === $name) { $idx = $i; } }
    $data = ['project' => [
        'labels' => $ch['labels'], 'activity' => $idx !== null ? $ch['activity'][$idx]['data'] : [],
        'cumulative' => $idx !== null ? $ch['cumulative'][$idx]['data'] : [], 'by_lang' => $p['loc_by_lang'],
    ]];

    // รายการสิ่งที่โปรเจกต์ต้องการ
    $reqs = [];
    $reqs[] = ['หน้าเริ่มต้น (index.php / index.html)', $p['has_index'] ? 'ok' : 'warn', $p['has_index'] ? 'พบแล้ว' : 'ยังไม่มี', $p['has_index'] ? '' : 'สร้างไฟล์ index.php ในโฟลเดอร์ www\\' . $p['name']];
    foreach ($p['ext_needed'] as $e => $where) {
        $ok = extension_loaded($e);
        $reqs[] = ['PHP extension: ' . $e, $ok ? 'ok' : 'error', $ok ? 'เปิดใช้งานแล้ว' : 'ยังไม่ได้เปิด', $ok ? '' : fs_extension_fix($e), 'ใช้ใน ' . implode(', ', array_slice($where, 0, 3))];
    }
    if ($p['needs_mysql']) {
        $my = $all['mysql'];
        $ok = $my['running'];
        $reqs[] = ['MySQL / MariaDB service', $ok ? 'ok' : 'error', $ok ? 'ทำงานอยู่ที่พอร์ต ' . $my['port'] : ($my['enabled'] ? 'ไม่ทำงาน' : 'ปิดอยู่'),
            $ok ? '' : ($my['enabled'] ? 'ดูข้อความผิดพลาดในหน้าต่างสีดำของ FlashServer' : 'ตั้ง Enabled=1 ในส่วน [mysql] ของ launcher.ini (ต้องมี MariaDB ที่ runtime\\mariadb)')];
    }
    foreach ($p['dbs'] as $d) {
        if ($d['type'] === 'sqlite' && $d['status'] !== 'memory') {
            [$st, $txt] = fs_db_status_text($d);
            $reqs[] = ['ไฟล์ SQLite: ' . ($d['name'] ?: '?'), $d['status'] === 'ok' ? 'ok' : $st, $d['status'] === 'ok' ? 'พบไฟล์ (' . fs_bytes((int)$d['size']) . ')' : $txt, $d['status'] === 'missing' ? 'เปิดหน้าเว็บของโปรเจกต์หนึ่งครั้ง โค้ดจะสร้างไฟล์ในโฟลเดอร์ data ให้' : ''];
        }
        if ($d['type'] === 'mysql' && $d['name']) {
            [$st, $txt] = fs_db_status_text($d);
            $reqs[] = ['ฐานข้อมูล MySQL: ' . $d['name'], $st, $txt . ($d['status'] === 'ok' ? ' (' . $d['detail'] . ')' : ''), $d['status'] === 'missing' ? 'เปิด phpMyAdmin แล้วสร้างฐานข้อมูลชื่อ ' . $d['name'] : ''];
        }
    }

    $body = fs_capture(function () use ($p, $reqs, $name) { ?>
<div class="row">
  <div class="c-3"><div class="info-box"><div class="i bg-info"><?= fs_icon('file') ?></div><div class="t"><span>ไฟล์</span><b><?= number_format($p['files']) ?></b></div></div></div>
  <div class="c-3"><div class="info-box"><div class="i bg-purple"><?= fs_icon('code') ?></div><div class="t"><span>บรรทัดโค้ด</span><b><?= number_format($p['loc']) ?></b></div></div></div>
  <div class="c-3"><div class="info-box"><div class="i bg-warning"><?= fs_icon('clock') ?></div><div class="t"><span>แก้ไขล่าสุด</span><b><?= fs_h(fs_ago($p['last'])) ?></b></div></div></div>
  <div class="c-3"><div class="info-box"><div class="i <?= ($p['health'] ?? 100) >= 80 ? 'bg-success' : 'bg-danger' ?>"><?= fs_icon('heart') ?></div><div class="t"><span>ความพร้อมของระบบ</span><b><?= $p['health'] === null ? '—' : $p['health'] . '%' ?></b></div></div></div>
</div>

<div class="row">
  <div class="c-5">
    <div class="card card-outline">
      <div class="card-header"><h3 class="card-title"><?= fs_icon('folder') ?> ข้อมูลโปรเจกต์</h3><?= $p['has_index'] ? fs_open_link($p) : '' ?></div>
      <div class="card-body">
        <dl class="kv">
          <dt>ชื่อ</dt><dd><b><?= fs_h($p['title']) ?></b> <?= fs_type_badge($p['type']) ?></dd>
          <dt>โฟลเดอร์</dt><dd><code>www/<?= fs_h($p['name']) ?>/</code></dd>
          <?php if ($p['description'] !== ''): ?><dt>รายละเอียด</dt><dd><?= fs_h($p['description']) ?></dd><?php endif; ?>
          <?php if ($p['owner'] !== ''): ?><dt>ผู้พัฒนา</dt><dd><?= fs_h($p['owner']) ?></dd><?php endif; ?>
          <?php if ($p['status'] !== ''): ?><dt>สถานะ</dt><dd><?= fs_h($p['status']) ?></dd><?php endif; ?>
          <?php if ($p['due'] !== ''): ?><dt>กำหนดส่ง</dt><dd><?= fs_h($p['due']) ?></dd><?php endif; ?>
          <dt>ความคืบหน้า</dt><dd><?= $p['progress'] !== null ? fs_progress($p['progress']) : '<span class="muted">ยังไม่ได้ระบุ (ใส่ใน project.json)</span>' ?></dd>
          <dt>ขนาดรวม</dt><dd><?= fs_h(fs_bytes($p['size'])) ?></dd>
          <dt>เริ่มแก้ไขไฟล์</dt><dd><?= $p['first'] ? fs_h(fs_thai_date($p['first'])) : '-' ?></dd>
          <dt>แก้ไขล่าสุด</dt><dd><?= $p['last'] ? fs_h(fs_thai_date($p['last'], true)) : '-' ?></dd>
        </dl>
      </div>
    </div>

    <div class="card card-outline o-orange">
      <div class="card-header"><h3 class="card-title"><?= fs_icon('database') ?> ฐานข้อมูลที่เชื่อมต่อ</h3></div>
      <div class="card-body p0">
        <?php if (!$p['dbs']): ?><div class="empty">ไม่พบการเชื่อมต่อฐานข้อมูลในโค้ด</div><?php endif; ?>
        <?php foreach ($p['dbs'] as $d): [$st, $txt] = fs_db_status_text($d); ?>
          <div class="issue" style="padding:12px 18px"><?= fs_chip($st) ?><div class="tx">
            <b><?= $d['type'] === 'mysql' ? 'MySQL' : 'SQLite' ?> · <?= fs_h($d['name'] ?: 'ไม่ทราบชื่อ') ?></b> <?= fs_badge($txt, ['ok' => 'success', 'error' => 'danger', 'warn' => 'warning', 'info' => 'secondary'][$st]) ?>
            <small><?= fs_h($d['detail']) ?></small>
            <?php if ($d['location']): ?><small><code><?= fs_h(fs_rel_path($d['location'])) ?></code> · <?= fs_h(fs_bytes((int)$d['size'])) ?></small><?php endif; ?>
            <small>ตรวจพบใน: <?= fs_h(implode(', ', $d['files'])) ?><?= !empty($d['api']) ? ' (' . fs_h($d['api']) . ')' : '' ?></small>
            <?php if (!empty($d['tables'])): ?><div class="chips-inline"><?php foreach ($d['tables'] as $t => $n) { echo '<span class="badge soft">' . fs_h($t) . ' · ' . number_format($n) . ' แถว</span>'; } ?></div><?php endif; ?>
          </div></div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="c-7">
    <div class="card card-outline o-success">
      <div class="card-header"><h3 class="card-title"><?= fs_icon('server') ?> สิ่งที่โปรเจกต์ต้องใช้</h3></div>
      <div class="card-body p0 table-wrap">
        <table class="table"><tbody>
          <?php foreach ($reqs as $r): ?>
            <tr><td style="width:40px"><?= fs_chip($r[1]) ?></td>
              <td><b><?= fs_h($r[0]) ?></b><?php if (!empty($r[4])): ?><small><?= fs_h($r[4]) ?></small><?php endif; ?>
                <?php if ($r[3] !== ''): ?><span class="fixline"><?= fs_h($r[3]) ?></span><?php endif; ?></td>
              <td class="nw txt-<?= $r[1] ?>"><?= fs_h($r[2]) ?></td></tr>
          <?php endforeach; ?>
        </tbody></table>
      </div>
    </div>

    <?php $iss = array_filter($p['issues'], fn($i) => $i[0] !== 'info'); if ($iss): ?>
    <div class="card card-outline o-danger">
      <div class="card-header"><h3 class="card-title"><?= fs_icon('alert') ?> ปัญหาที่ต้องแก้ไข (<?= count($iss) ?>)</h3></div>
      <div class="card-body"><?php foreach ($iss as $i): ?><div class="issue"><?= fs_chip($i[0]) ?><div class="tx"><?= fs_h($i[1]) ?></div></div><?php endforeach; ?></div>
    </div>
    <?php endif; ?>

    <div class="row" style="gap:0 16px">
      <div class="c-6"><div class="card"><div class="card-header"><h3 class="card-title">สัดส่วนโค้ด</h3></div><div class="card-body"><div class="chart-box short"><canvas id="chPrLang"></canvas></div></div></div></div>
      <div class="c-6"><div class="card"><div class="card-header"><h3 class="card-title">โค้ดสะสม (<?= FS_DAYS ?> วัน)</h3></div><div class="card-body"><div class="chart-box short"><canvas id="chPrCum"></canvas></div></div></div></div>
    </div>
    <div class="card"><div class="card-header"><h3 class="card-title"><?= fs_icon('trend') ?> กิจกรรมการแก้ไขไฟล์ (<?= FS_DAYS ?> วัน)</h3></div><div class="card-body"><div class="chart-box short"><canvas id="chPrActivity"></canvas></div></div></div>

    <div class="card">
      <div class="card-header"><h3 class="card-title"><?= fs_icon('file') ?> ไฟล์ที่แก้ไขล่าสุด</h3></div>
      <div class="card-body p0 table-wrap"><table class="table"><tbody>
        <?php foreach ($p['recent'] as [$rel, $mt, $sz]): ?><tr><td><code><?= fs_h($rel) ?></code></td><td class="num"><?= fs_h(fs_bytes($sz)) ?></td><td class="nw"><?= fs_h(fs_ago($mt)) ?></td></tr><?php endforeach; ?>
        <?php if (!$p['recent']): ?><tr><td class="empty">ยังไม่มีไฟล์</td></tr><?php endif; ?>
      </tbody></table></div>
    </div>
  </div>
</div>

<?php if (!is_file(fs_paths()['www'] . '/' . $name . '/project.json')): ?>
<div class="callout c-info"><h4><?= fs_icon('info') ?> บันทึกความคืบหน้าของโปรเจกต์นี้</h4>
  <p>สร้างไฟล์ <code>www\<?= fs_h($name) ?>\project.json</code> เพื่อให้ Dashboard แสดงชื่อ ผู้พัฒนา และความคืบหน้า:</p>
  <pre style="margin-top:8px">{
  "title": "ร้านค้าออนไลน์",
  "description": "ระบบสั่งซื้อสินค้า",
  "owner": "ชื่อนักเรียน",
  "progress": 40,
  "status": "กำลังพัฒนา",
  "due": "2569-01-31"
}</pre></div>
<?php endif; ?>
<?php });
    fs_layout('projects', $p['title'], $p['name'] . '/', ['<a href="/projects">โปรเจกต์</a>', fs_h($p['title'])], $body, $data);
    return true;
}

/* ---------------------------------------------------------------- หน้า: ฐานข้อมูล */

function fs_page_databases(): void
{
    $all = fs_collect();
    $projects = array_filter($all['projects'], fn($p) => $p['type'] !== 'tool');
    $my = $all['mysql'];
    $sysDbs = ['information_schema', 'performance_schema', 'mysql', 'sys', 'phpmyadmin'];

    $body = fs_capture(function () use ($all, $projects, $my, $sysDbs) { ?>
<div class="card card-outline o-orange">
  <div class="card-header"><h3 class="card-title"><?= fs_icon('database') ?> โปรเจกต์เชื่อมต่อฐานข้อมูลชุดไหน</h3><span class="card-tools">ตรวจจากโค้ด PDO / mysqli / SQLite3 ในโปรเจกต์</span></div>
  <div class="card-body p0 table-wrap">
    <table class="table">
      <thead><tr><th style="min-width:170px">โปรเจกต์</th><th>ชนิด</th><th>ฐานข้อมูล / ไฟล์</th><th>ตาราง</th><th>สถานะ</th></tr></thead>
      <tbody>
      <?php $n = 0; foreach ($projects as $p): foreach ($p['dbs'] as $d): $n++; [$st, $txt] = fs_db_status_text($d); ?>
        <tr>
          <td><a href="/project?name=<?= fs_h(rawurlencode($p['name'])) ?>"><b><?= fs_h($p['title']) ?></b></a><small><?= fs_h($p['name']) ?>/ <?= $p['type'] === 'example' ? '· ตัวอย่าง' : '' ?></small></td>
          <td><?= $d['type'] === 'mysql' ? fs_badge('MySQL', 'orange') : fs_badge('SQLite', 'info') ?></td>
          <td><b><?= fs_h($d['name'] ?: 'ไม่ทราบ') ?></b>
            <small><?= $d['type'] === 'mysql' ? ($my['port'] ? 'เซิร์ฟเวอร์ 127.0.0.1:' . (int)$my['port'] : 'เซิร์ฟเวอร์ MySQL (ยังไม่ได้เปิด)') : ($d['location'] ? fs_h(fs_rel_path($d['location'])) . ' · ' . fs_h(fs_bytes((int)$d['size'])) : '—') ?></small>
            <small>ตรวจพบใน <?= fs_h(implode(', ', $d['files'])) ?></small></td>
          <td><?php if (!empty($d['tables'])) { echo '<div class="chips-inline" style="margin:0">'; foreach ($d['tables'] as $t => $c) { echo '<span class="badge soft">' . fs_h($t) . ' · ' . number_format($c) . '</span>'; } echo '</div>'; }
                    elseif (isset($d['table_count'])) { echo $d['table_count'] . ' ตาราง'; } else { echo '<span class="muted">—</span>'; } ?></td>
          <td><div style="display:flex;gap:8px;align-items:flex-start"><?= fs_chip($st) ?><div><b class="txt-<?= $st ?>"><?= fs_h($txt) ?></b><small><?= fs_h($d['detail']) ?></small></div></div></td>
        </tr>
      <?php endforeach; endforeach; ?>
      <?php if (!$n): ?><tr><td colspan="5" class="empty">ยังไม่พบโปรเจกต์ที่เชื่อมต่อฐานข้อมูล</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="row">
  <div class="c-6">
    <div class="card card-outline o-info">
      <div class="card-header"><h3 class="card-title"><?= fs_icon('database') ?> ไฟล์ SQLite ในโฟลเดอร์ data (<?= count($all['dbfiles']) ?>)</h3><a class="card-tools" href="<?= fs_h(fs_web_url()) ?>/sqlite-admin/" target="_blank">เปิด SQLite Admin</a></div>
      <div class="card-body p0 table-wrap">
        <table class="table"><thead><tr><th>ไฟล์</th><th class="num">ขนาด</th><th>ตาราง</th><th>ใช้โดย</th></tr></thead><tbody>
        <?php foreach ($all['dbfiles'] as $f): ?>
          <tr><td><b><?= fs_h($f['name']) ?></b><small><?= fs_h(fs_ago($f['mtime'])) ?></small></td>
            <td class="num"><?= fs_h(fs_bytes($f['size'])) ?></td>
            <td><?php if ($f['error']) { echo '<span class="txt-error">' . fs_h($f['error']) . '</span>'; } else { echo count($f['tables']) . ' ตาราง'; foreach ($f['tables'] as $t => $c) { echo '<small>' . fs_h($t) . ' · ' . number_format($c) . ' แถว</small>'; } } ?></td>
            <td><div class="badges"><?php foreach ($f['used_by'] as $u) { echo fs_badge($u, 'primary'); } if (!$f['used_by']) { echo '<span class="muted">ไม่มีโปรเจกต์ที่ใช้</span>'; } ?></div></td></tr>
        <?php endforeach; ?>
        <?php if (!$all['dbfiles']): ?><tr><td colspan="4" class="empty">ยังไม่มีไฟล์ฐานข้อมูล (จะถูกสร้างเมื่อโปรเจกต์ที่ใช้ SQLite ทำงานครั้งแรก)</td></tr><?php endif; ?>
        </tbody></table>
      </div>
    </div>
  </div>
  <div class="c-6">
    <div class="card card-outline o-orange">
      <div class="card-header"><h3 class="card-title"><?= fs_icon('server') ?> MySQL / MariaDB</h3>
        <?= $my['running'] ? fs_badge('ทำงานอยู่', 'success') : ($my['enabled'] ? fs_badge('ไม่ทำงาน', 'danger') : fs_badge('ปิดอยู่', 'secondary')) ?></div>
      <div class="card-body p0">
        <?php if ($my['running']): ?>
          <div style="padding:12px 18px" class="muted">127.0.0.1:<?= (int)$my['port'] ?> · เวอร์ชัน <?= fs_h((string)$my['version']) ?> · user <code>root</code> (ไม่มีรหัสผ่าน)</div>
          <div class="table-wrap"><table class="table"><thead><tr><th>ฐานข้อมูล</th><th class="num">ตาราง</th><th>ใช้โดย</th></tr></thead><tbody>
          <?php foreach ($my['databases'] as $db): $sys = in_array($db, $sysDbs, true); $by = $all['mysql_use'][$db] ?? []; ?>
            <tr><td><b><?= fs_h($db) ?></b> <?= $sys ? fs_badge('ระบบ', 'secondary') : '' ?></td><td class="num"><?= (int)($my['tables'][$db] ?? 0) ?></td>
              <td><div class="badges"><?php foreach ($by as $u) { echo fs_badge($u, 'primary'); } if (!$by && !$sys) { echo '<span class="muted">ไม่มีโปรเจกต์ที่ใช้</span>'; } ?></div></td></tr>
          <?php endforeach; ?>
          </tbody></table></div>
          <?php $missing = array_diff(array_keys($all['mysql_use']), $my['databases']); if ($missing): ?>
            <div class="card-footer txt-error">โปรเจกต์อ้างถึงฐานข้อมูลที่ยังไม่มีใน MySQL: <b><?= fs_h(implode(', ', $missing)) ?></b> — สร้างใน phpMyAdmin</div>
          <?php endif; ?>
        <?php elseif ($my['enabled']): ?>
          <div class="empty"><b class="txt-error">MySQL เปิดใช้ใน launcher.ini แต่ไม่ทำงาน</b><br><?= fs_h((string)$my['error']) ?></div>
        <?php else: ?>
          <div class="empty">MySQL ปิดอยู่ (ไม่จำเป็นถ้าใช้ SQLite)<br><small>เปิดใช้โดยตั้ง <code>Enabled=1</code> ในส่วน <code>[mysql]</code> ของ launcher.ini</small></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php });
    fs_layout('databases', 'ฐานข้อมูล', 'แต่ละโปรเจกต์เชื่อมต่อชุดไหน', ['ฐานข้อมูล'], $body);
}

/* ---------------------------------------------------------------- หน้า: ตรวจสอบ Service */

function fs_page_services(): void
{
    $all = fs_collect(); $S = $all['summary'];
    $groups = [];
    foreach ($all['services'] as $s) { $groups[$s['group']][] = $s; }
    $err = $S['svc_error']; $warn = $S['svc_warn'];

    $body = fs_capture(function () use ($groups, $err, $warn) { ?>
<?php if ($err): ?>
  <div class="callout c-danger"><h4><?= fs_icon('x') ?> ยังไม่พร้อมสำหรับบางโปรเจกต์ — ขาด <?= $err ?> รายการ</h4><p>รายการสีแดงด้านล่างมีโปรเจกต์ที่ต้องใช้ แต่ยังไม่พร้อม ให้ทำตามช่อง "วิธีแก้" แล้วกดรีเฟรช</p></div>
<?php elseif ($warn): ?>
  <div class="callout c-warning"><h4><?= fs_icon('alert') ?> พร้อมใช้งาน แต่มี <?= $warn ?> รายการที่ควรตรวจสอบ</h4><p>ยังไม่กระทบโปรเจกต์ที่มีอยู่ แต่ควรแก้ก่อนเริ่มโปรเจกต์ใหม่</p></div>
<?php else: ?>
  <div class="callout c-success"><h4><?= fs_icon('check') ?> ทุก Service ที่โปรเจกต์ต้องใช้พร้อมแล้ว</h4><p>รายการสีเทา/ฟ้าคือสิ่งที่ยังไม่ได้ใช้ ไม่จำเป็นต้องแก้</p></div>
<?php endif; ?>

<?php foreach ($groups as $g => $rows):
    $worst = 'ok';
    foreach ($rows as $r) { if ($r['status'] === 'error') { $worst = 'error'; break; } if ($r['status'] === 'warn') { $worst = 'warn'; } }
    $o = ['ok' => 'o-success', 'warn' => 'o-warning', 'error' => 'o-danger'][$worst]; ?>
<div class="card card-outline <?= $o ?>">
  <div class="card-header"><h3 class="card-title"><?= fs_icon('server') ?> <?= fs_h($g) ?></h3><?= fs_chip($worst) ?></div>
  <div class="card-body p0 table-wrap">
    <table class="table"><tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td style="width:40px"><?= fs_chip($r['status']) ?></td>
        <td><b><?= fs_h($r['label']) ?></b><small><?= fs_h($r['detail']) ?></small>
          <?php if ($r['fix'] && $r['status'] !== 'ok'): ?><span class="fixline"><?= fs_h($r['fix']) ?></span><?php endif; ?></td>
        <td><div class="badges"><?php foreach ($r['needed_by'] as $u) { echo '<a href="/project?name=' . fs_h(rawurlencode($u)) . '">' . fs_badge($u, $r['status'] === 'error' ? 'danger' : 'primary') . '</a>'; } ?></div></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table>
  </div>
</div>
<?php endforeach; ?>
<?php });
    fs_layout('services', 'ตรวจสอบ Service', 'ขาดอะไรสำหรับพัฒนางาน', ['ตรวจสอบ Service'], $body);
}

/* ---------------------------------------------------------------- หน้า: ความคืบหน้า */

function fs_page_progress(): void
{
    $all = fs_collect();
    $projects = array_filter($all['projects'], fn($p) => $p['type'] === 'project');
    $cut = date('Y-m-d', strtotime('-' . (FS_DAYS - 1) . ' day'));

    $body = fs_capture(function () use ($projects, $cut) { ?>
<div class="row">
  <div class="c-6"><div class="card card-outline"><div class="card-header"><h3 class="card-title"><?= fs_icon('trend') ?> กิจกรรมการแก้ไขไฟล์ (<?= FS_DAYS ?> วัน)</h3></div><div class="card-body"><div class="chart-box"><canvas id="chActivity"></canvas></div></div></div></div>
  <div class="c-6"><div class="card card-outline o-success"><div class="card-header"><h3 class="card-title"><?= fs_icon('code') ?> โค้ดสะสม (บรรทัด)</h3><span class="card-tools">นับตามวันที่แก้ไขไฟล์ล่าสุด</span></div><div class="card-body"><div class="chart-box"><canvas id="chCumulative"></canvas></div></div></div></div>
</div>
<div class="row">
  <div class="c-6"><div class="card card-outline o-purple"><div class="card-header"><h3 class="card-title"><?= fs_icon('layers') ?> ปริมาณโค้ดแยกภาษา</h3></div><div class="card-body"><div class="chart-box"><canvas id="chLoc"></canvas></div></div></div></div>
  <div class="c-6"><div class="card card-outline o-info"><div class="card-header"><h3 class="card-title"><?= fs_icon('heart') ?> ความคืบหน้า เทียบกับความพร้อมของระบบ</h3></div><div class="card-body"><div class="chart-box"><canvas id="chProgress"></canvas></div></div></div></div>
</div>

<div class="card card-outline o-warning">
  <div class="card-header"><h3 class="card-title"><?= fs_icon('folder') ?> สรุปความคืบหน้าของแต่ละโปรเจกต์</h3></div>
  <div class="card-body p0 table-wrap">
    <table class="table">
      <thead><tr><th>โปรเจกต์</th><th>สถานะ</th><th style="width:160px">ความคืบหน้า</th><th>กำหนดส่ง</th><th class="num">บรรทัดโค้ด</th><th class="num">วันที่มีการแก้ไข (<?= FS_DAYS ?> วัน)</th><th>ช่วงเวลาพัฒนา</th><th>แก้ไขล่าสุด</th></tr></thead>
      <tbody>
      <?php foreach ($projects as $p):
        $active = count(array_filter(array_keys($p['activity']), fn($d) => $d >= $cut)); ?>
        <tr>
          <td><a href="/project?name=<?= fs_h(rawurlencode($p['name'])) ?>"><b><?= fs_h($p['title']) ?></b></a><small><?= $p['owner'] !== '' ? fs_h($p['owner']) : fs_h($p['name']) . '/' ?></small></td>
          <td><?= $p['status'] !== '' ? fs_badge($p['status'], 'info') : '<span class="muted">—</span>' ?></td>
          <td><?= $p['progress'] !== null ? fs_progress($p['progress']) : '<span class="muted">ยังไม่ได้ระบุ</span>' ?></td>
          <td class="nw"><?= $p['due'] !== '' ? fs_h($p['due']) : '<span class="muted">—</span>' ?></td>
          <td class="num"><?= number_format($p['loc']) ?></td>
          <td class="num"><?= $active ?> วัน</td>
          <td class="nw"><?= $p['first'] ? fs_h(fs_thai_date($p['first'])) . ' – ' . fs_h(fs_thai_date($p['last'])) : '—' ?></td>
          <td class="nw"><?= fs_h(fs_ago($p['last'])) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$projects): ?><tr><td colspan="8" class="empty">ยังไม่มีโปรเจกต์ของคุณ — สร้างโฟลเดอร์ใหม่ใน <code>www</code> (โปรเจกต์ตัวอย่างไม่นับรวมในหน้านี้)</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="card-footer muted">
    ข้อมูลกิจกรรมและโค้ดสะสมมาจากวันที่แก้ไขไฟล์ (ไม่ต้องตั้งค่าอะไร) · "ความคืบหน้า" ผู้พัฒนาระบุเองใน <code>project.json</code> เช่น
    <code>{"progress": 60, "status": "กำลังพัฒนา", "due": "2569-01-31"}</code>
  </div>
</div>
<?php });
    fs_layout('progress', 'ความคืบหน้า', 'การพัฒนางานของแต่ละโปรเจกต์', ['ความคืบหน้า'], $body);
}
