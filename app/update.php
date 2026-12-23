<?php
/**
 * หน้า "อัปเดต Dashboard" — ตรวจเวอร์ชันใหม่บน GitHub (ฝั่ง PHP) แล้วสั่ง FlashServer.exe ให้อัปเดตผ่านไฟล์คำสั่ง
 * (FlashServer เป็นผู้ดาวน์โหลด ตรวจ SHA-256 และสลับโฟลเดอร์ ส่วน Dashboard นี้แค่สั่งและแสดงผล)
 */

declare(strict_types=1);

function fs_api_update(string $action): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    if ($action === 'check')         { $r = fs_update_check(); }
    elseif ($action === 'progress')  { $st = fs_ctl_status(); $r = ['connected' => $st !== null, 'progress' => $st['progress'] ?? null, 'error' => $st['lastError'] ?? null]; }
    elseif ($action === 'start' || $action === 'rollback') {
        fs_guard_post();
        $r = fs_ctl_send($action === 'start' ? 'dashboard.update' : 'dashboard.rollback');
    } else { http_response_code(404); $r = ['error' => 'not found']; }
    echo json_encode($r, JSON_UNESCAPED_UNICODE);
}

function fs_page_update(): void
{
    $m = fs_dash_manifest();
    $ver = fs_dash_version();
    $repo = (string)($m['repo'] ?? 'SeksitSSM/FlashServerDashboard');
    $body = '<div class="row"><div class="c-12"><div class="card card-outline"><div class="card-header"><h3 class="card-title">' . fs_icon('download') . ' เวอร์ชันของ Dashboard</h3></div><div class="card-body">'
        . '<table class="table"><tbody>'
        . '<tr><td>เวอร์ชันที่ติดตั้งอยู่</td><td><b>' . fs_h($ver) . '</b>' . (!empty($m['released']) ? ' <span class="muted">(ออกเมื่อ ' . fs_h((string)$m['released']) . ')</span>' : '') . '</td></tr>'
        . '<tr><td>FlashServer (launcher)</td><td><b>' . fs_h(fs_env('FS_VERSION', '?')) . '</b></td></tr>'
        . '<tr><td>ต้นทาง</td><td><a href="https://github.com/' . fs_h($repo) . '" target="_blank" rel="noopener">github.com/' . fs_h($repo) . '</a></td></tr>'
        . '<tr><td>เวอร์ชันล่าสุดบน GitHub</td><td id="u-remote" class="muted">ยังไม่ได้ตรวจ</td></tr>'
        . '</tbody></table>'
        . '<div id="u-msg"></div>'
        . '<p style="margin-top:12px"><button class="btn btn-primary" id="u-check">🔍 ตรวจสอบอัปเดต</button> '
        . '<button class="btn btn-ghost" id="u-go" style="display:none">⬇️ อัปเดตเดี๋ยวนี้</button> '
        . '<button class="btn btn-ghost" id="u-back">↩️ ย้อนกลับเวอร์ชันก่อนหน้า</button></p>'
        . '<div class="progress" id="u-prog" style="display:none;margin-top:10px"><div class="progress-bar" id="u-bar" style="width:0"></div></div>'
        . '</div></div>'
        . '<div class="callout c-info"><h4>ℹ️ การอัปเดตทำอะไรบ้าง</h4><p>ดาวน์โหลดไฟล์ Dashboard ใหม่จาก GitHub ตรวจ SHA-256 ทุกไฟล์ แล้วสลับโฟลเดอร์ <code>dashboard</code> '
        . '(เก็บของเก่าไว้ย้อนกลับได้) · <b>ไม่แตะ</b>โฟลเดอร์ <code>www</code> (งานนักเรียน) และ <code>data</code> (ฐานข้อมูล, key) · ถ้าไม่มีอินเทอร์เน็ต Dashboard เดิมยังใช้งานได้ตามปกติ · '
        . 'ตัวโปรแกรม <code>FlashServer.exe/.command/.sh</code> ไม่อัปเดตจากปุ่มนี้ ต้องดาวน์โหลดเวอร์ชันใหม่ด้วยตัวเอง</p></div></div></div>'
        . <<<'JS'
<style>.btn-ghost{background:transparent;border:1px solid var(--line);color:var(--text);cursor:pointer;border-radius:6px;padding:6px 12px;font:inherit}.muted{color:var(--muted)}</style>
<script>
(function(){
var $=function(i){return document.getElementById(i)},msg=$('u-msg');
function show(cls,t){msg.innerHTML='<div class="callout '+cls+'"><p></p></div>';msg.querySelector('p').textContent=t;}
function post(u){return fetch(u,{method:'POST'}).then(function(r){return r.json()});}
$('u-check').onclick=function(){var b=this;b.disabled=true;show('c-info','กำลังตรวจสอบกับ GitHub…');
 fetch('/api/update/check').then(function(r){return r.json()}).then(function(j){
  if(j.error){show('c-danger','ตรวจสอบไม่สำเร็จ: '+j.error+' (Dashboard เดิมยังใช้งานได้)');$('u-remote').textContent='—';return;}
  $('u-remote').textContent=j.remote+(j.released?' ('+j.released+')':'');
  if(!j.launcherOk){show('c-warning','มี Dashboard '+j.remote+' แต่ต้องใช้ FlashServer.exe เวอร์ชัน '+j.minLauncher+' ขึ้นไป — ดาวน์โหลด exe ใหม่ก่อน');}
  else if(j.updateAvailable){show('c-success','มีเวอร์ชันใหม่ '+j.remote+(j.notes?' — '+j.notes:''));$('u-go').style.display='';}
  else{show('c-success','เป็นเวอร์ชันล่าสุดแล้ว ✔');}
 }).catch(function(){show('c-danger','ตรวจสอบไม่สำเร็จ');}).finally(function(){b.disabled=false;});};
function poll(){fetch('/api/update/progress').then(function(r){return r.json()}).then(function(j){
  var p=j.progress;if(p&&p.component==='dashboard'){$('u-prog').style.display='';$('u-bar').style.width=p.percent+'%';
   if(p.status==='done'){show('c-success',p.message+' — กำลังโหลดหน้าใหม่…');setTimeout(function(){location.href='/update';},1500);return;}
   if(p.status==='error'){show('c-danger',p.message);return;}
   show('c-info',p.message);}
  setTimeout(poll,1000);}).catch(function(){setTimeout(poll,1500);});}
$('u-go').onclick=function(){if(!confirm('อัปเดต Dashboard ตอนนี้?\nหน้านี้จะหยุดไปครู่หนึ่งแล้วโหลดใหม่เอง'))return;this.disabled=true;
 post('/api/update/start').then(function(j){if(j.ok===false){show('c-danger',j.error||'เริ่มอัปเดตไม่ได้');return;}poll();});};
$('u-back').onclick=function(){if(!confirm('ย้อนกลับไปใช้ Dashboard เวอร์ชันก่อนหน้า?'))return;
 post('/api/update/rollback').then(function(j){if(j.ok===false){show('c-danger',j.error||'ย้อนกลับไม่ได้');return;}poll();});};
})();
</script>
JS;
    fs_layout('update', 'อัปเดต Dashboard', 'ดึงเวอร์ชันใหม่จาก GitHub', ['อัปเดต'], $body);
}
