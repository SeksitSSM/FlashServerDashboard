<?php
/** ตัวอย่าง Firebase — ต้องตั้งค่าที่ Dashboard → การเชื่อมต่อ ก่อน */
require getenv('FS_DATA_DIR') . '/fs_connect.php';

$cfg = fs_firebase_config();
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && trim($_POST['text'] ?? '') !== '') {
    $r = fs_firebase_rtdb('POST', 'messages', ['text' => trim($_POST['text']), 'at' => date('c')]);
    $msg = $r['error'] ? 'เพิ่มไม่สำเร็จ: ' . $r['error'] : 'เพิ่มแล้ว ✔';
}
$list = fs_firebase_rtdb('GET', 'messages', null, ['orderBy' => '"$key"', 'limitToLast' => 20]);
?><!doctype html><html lang="th"><meta charset="utf-8"><title>ตัวอย่าง Firebase</title>
<body style="font-family:Segoe UI,Tahoma,sans-serif;max-width:640px;margin:32px auto;padding:0 16px">
<h1>🔥 ตัวอย่าง Firebase</h1>
<p>Realtime Database → Rules (ใช้ทดลองในห้องเรียนเท่านั้น): <code>{"rules":{"messages":{".read":true,".write":true}}}</code></p>
<?php if ($msg): ?><p><b><?= htmlspecialchars($msg) ?></b></p><?php endif; ?>
<form method="post"><input name="text" placeholder="ข้อความ" required> <button>ส่ง</button></form>
<?php if ($list['error']): ?>
  <p style="color:#b00020">⚠️ <?= htmlspecialchars($list['error']) ?></p>
<?php else: ?>
  <ul><?php foreach ((array)$list['data'] as $row): ?><li><?= htmlspecialchars((string)($row['text'] ?? '')) ?></li><?php endforeach; ?></ul>
<?php endif; ?>
<h3>Web SDK (JavaScript)</h3>
<script type="module">
  import { initializeApp } from "https://www.gstatic.com/firebasejs/10.14.1/firebase-app.js";
  const app = initializeApp(<?= json_encode($cfg, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>);
  document.getElementById('sdk').textContent = 'Firebase SDK พร้อมใช้งาน: ' + app.options.projectId;
</script>
<p id="sdk">กำลังโหลด SDK…</p>
</body></html>
