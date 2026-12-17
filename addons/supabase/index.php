<?php
/** ตัวอย่าง Supabase — ต้องตั้งค่าที่ Dashboard → การเชื่อมต่อ ก่อน */
require getenv('FS_DATA_DIR') . '/fs_connect.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && trim($_POST['title'] ?? '') !== '') {
    $r = fs_supabase('POST', 'todos', ['title' => trim($_POST['title'])]);
    $msg = $r['error'] ? 'เพิ่มไม่สำเร็จ: ' . $r['error'] : 'เพิ่มแล้ว ✔';
}
$list = fs_supabase('GET', 'todos', null, ['select' => '*', 'order' => 'id.desc', 'limit' => 20]);
?><!doctype html><html lang="th"><meta charset="utf-8"><title>ตัวอย่าง Supabase</title>
<body style="font-family:Segoe UI,Tahoma,sans-serif;max-width:640px;margin:32px auto;padding:0 16px">
<h1>⚡ ตัวอย่าง Supabase</h1>
<p>สร้างตารางใน Supabase → SQL Editor:</p>
<pre style="background:#f1f3f5;padding:10px;border-radius:6px">create table todos (id bigint generated always as identity primary key, title text not null);
alter table todos enable row level security;
create policy "demo read"   on todos for select using (true);
create policy "demo insert" on todos for insert with check (true);</pre>
<?php if ($msg): ?><p><b><?= htmlspecialchars($msg) ?></b></p><?php endif; ?>
<form method="post"><input name="title" placeholder="งานที่ต้องทำ" required> <button>เพิ่ม</button></form>
<?php if ($list['error']): ?>
  <p style="color:#b00020">⚠️ <?= htmlspecialchars($list['error']) ?></p>
<?php else: ?>
  <ul><?php foreach ($list['data'] as $row): ?><li><?= htmlspecialchars((string)$row['title']) ?></li><?php endforeach; ?></ul>
<?php endif; ?>
</body></html>
