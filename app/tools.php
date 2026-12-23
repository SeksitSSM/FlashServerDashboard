<?php
/**
 * หน้า "เครื่องมือ / ติดตั้ง" — ติดตั้ง MariaDB และ phpMyAdmin, เริ่ม/หยุด MariaDB, ติดตั้ง Add-on, รีสตาร์ท PHP, ปิดโปรแกรม
 * (FlashServer.exe เป็นผู้ทำงานจริง Dashboard ส่งคำสั่งผ่านไฟล์ใน tmp/ctl — ดู app/ctl.php)
 */

declare(strict_types=1);

/** Add-on มาตรฐาน 2 ตัว แสดงเสมอ (ไม่ต้องรอ GitHub) · รายการอื่นที่เพิ่มใน manifest จะโหลดมาต่อท้ายด้วย JS */
function fs_tools_addons(): array
{
    return [
        'supabase' => ['Supabase', 'ตัวอย่างโปรเจกต์เชื่อม Supabase (REST) + เปิด pdo_pgsql สำหรับต่อ PostgreSQL ตรง', 'www/addon-supabase'],
        'firebase' => ['Firebase', 'ตัวอย่างโปรเจกต์เชื่อม Firebase (Web SDK + Realtime Database REST)', 'www/addon-firebase'],
    ];
}

function fs_tools_addon_rows(): string
{
    $out = '';
    foreach (fs_tools_addons() as $id => [$title, $desc, $target]) {
        $inst = is_file(fs_paths()['base'] . '/' . $target . '/index.php');
        $out .= '<div class="ad-row" data-addon-row="' . fs_h($id) . '"><div><b>' . fs_h($title) . '</b>' . ($inst ? ' ' . fs_badge('ติดตั้งแล้ว', 'success') : '')
            . '<div class="muted">' . fs_h($desc) . ($inst ? ' · เปิดที่ <a href="/' . fs_h(basename($target)) . '/" target="_blank" rel="noopener">/' . fs_h(basename($target)) . '/</a>' : ' · จะติดตั้งที่ ' . fs_h($target)) . '</div></div>'
            . '<button class="btn ' . ($inst ? 'btn-ghost' : 'btn-primary') . '" data-do="addon" data-addon="' . fs_h($id) . '">' . ($inst ? 'ติดตั้งซ้ำ' : '⬇️ ติดตั้ง') . '</button></div>';
    }
    return $out;
}

function fs_page_tools(): void
{
    $st = fs_ctl_status();
    $win = DIRECTORY_SEPARATOR === '\\';
    $body = '';
    if ($st === null) {
        $body .= '<div class="callout c-warning"><h4>' . fs_icon('alert') . ' ไม่ได้รับสัญญาณจาก FlashServer</h4><p>ปุ่มติดตั้ง/สั่งงานจะใช้ไม่ได้ — ต้องเปิดหน้าต่าง Command ของ FlashServer (FlashServer.exe / .command / .sh) ค้างไว้</p></div>';
    }
    $body .= '<div id="t-msg"></div>'
        . '<div class="progress" id="t-prog" style="display:none;margin:0 0 14px"><div class="progress-bar" id="t-bar" style="width:0"></div></div>'
        . '<div class="row">'
        // ระบบ
        . '<div class="c-6"><div class="card card-outline"><div class="card-header"><h3 class="card-title">' . fs_icon('server') . ' เว็บเซิร์ฟเวอร์ (PHP)</h3></div><div class="card-body">'
        . '<table class="table"><tbody>'
        . '<tr><td>PHP</td><td><b id="s-php">' . fs_h($st['phpVersion'] ?? PHP_VERSION) . '</b></td></tr>'
        . '<tr><td>พอร์ต</td><td><b>' . fs_h((string)($st['port'] ?? fs_env('FS_PORT', '8080'))) . '</b> <span class="muted">(Dashboard, เว็บของนักเรียน และ phpMyAdmin ใช้พอร์ตเดียวกัน)</span></td></tr>'
        . '<tr><td>FlashServer</td><td><b>' . fs_h(fs_env('FS_VERSION', '?')) . '</b></td></tr>'
        . '</tbody></table>'
        . '<p style="margin-top:12px"><button class="btn btn-ghost" data-do="php.restart">🔄 รีสตาร์ท PHP</button> '
        . '<button class="btn btn-ghost" data-do="shutdown" data-confirm="ปิด FlashServer และหยุดเซิร์ฟเวอร์ทั้งหมด?\nหน้านี้จะใช้งานไม่ได้อีกจนกว่าจะเปิดโปรแกรมใหม่">⏻ ปิดโปรแกรม</button></p>'
        . '<p class="muted" style="margin-top:8px">รีสตาร์ท PHP เมื่อเปิด extension ใหม่ (เช่นหลังติดตั้ง Add-on) · หน้านี้จะหลุดครู่หนึ่งแล้วโหลดใหม่เอง</p>'
        . '</div></div></div>'
        // MariaDB
        . '<div class="c-6"><div class="card card-outline"><div class="card-header"><h3 class="card-title">' . fs_icon('database') . ' MariaDB (MySQL)</h3></div><div class="card-body">'
        . '<p id="db-state" class="muted">กำลังตรวจ…</p>'
        . '<p style="margin-top:10px"><button class="btn btn-primary" data-do="install" data-component="mariadb" id="db-install">⬇️ ติดตั้ง MariaDB</button> '
        . '<button class="btn btn-primary" data-do="mysql.start" id="db-start" style="display:none">▶️ เริ่ม</button> '
        . '<button class="btn btn-ghost" data-do="mysql.stop" id="db-stop" style="display:none">⏹ หยุด</button></p>'
        . '<p class="muted" style="margin-top:8px">' . ($win ? 'ดาวน์โหลดประมาณ 80 MB ครั้งเดียว เก็บไว้ในแฟลชไดรฟ์ (runtime\\mariadb) — ไม่จำเป็นถ้าใช้ SQLite' : 'ปุ่มติดตั้งอัตโนมัติรองรับ Windows · บน Linux/macOS ให้ติดตั้ง mariadb-server ด้วยตัวจัดการแพ็กเกจของระบบ (เช่น <code>apt install mariadb-server</code> / <code>brew install mariadb</code>) — ถ้ารันอยู่แล้ว FlashServer จะใช้ตัวนั้น') . '</p>'
        . '</div></div>'
        // phpMyAdmin
        . '<div class="card card-outline"><div class="card-header"><h3 class="card-title">' . fs_icon('tool') . ' phpMyAdmin</h3></div><div class="card-body">'
        . '<p id="pma-state" class="muted">กำลังตรวจ…</p>'
        . '<p style="margin-top:10px"><button class="btn btn-primary" data-do="install" data-component="phpmyadmin" id="pma-install">⬇️ ติดตั้ง phpMyAdmin</button> '
        . '<a class="btn btn-primary" id="pma-open" href="/phpmyadmin/" target="_blank" rel="noopener" style="display:none">เปิด phpMyAdmin</a></p>'
        . '<p class="muted" style="margin-top:8px">ต้องเริ่ม MariaDB ก่อนจึงจะเข้าใช้งานได้ (ผู้ใช้ root ไม่มีรหัสผ่าน)</p>'
        . '</div></div></div></div>'
        // Add-on
        . '<div class="card card-outline"><div class="card-header"><h3 class="card-title">' . fs_icon('plug') . ' Add-on (ตัวอย่างโค้ดเชื่อมต่อ Supabase / Firebase)</h3></div><div class="card-body">'
        . '<div id="addons">' . fs_tools_addon_rows() . '</div><div id="addons-extra" class="muted"></div></div></div>'
        . <<<'JS'
<style>.btn-ghost{background:transparent;border:1px solid var(--line);color:var(--text);cursor:pointer;border-radius:6px;padding:6px 12px;font:inherit}.muted{color:var(--muted)}.btn:disabled{opacity:.55;cursor:not-allowed}.ad-row{display:flex;gap:12px;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--line);flex-wrap:wrap}.ad-row:last-child{border:0}</style>
<script>
(function(){
var $=function(i){return document.getElementById(i)},msg=$('t-msg');
var connected=false,last=null,sent=false,wasDown=false,base='';
function show(cls,t){msg.innerHTML='<div class="callout '+cls+'"><p></p></div>';msg.querySelector('p').textContent=t;}
function send(action,args,okText){
  return fetch('/api/ctl/send',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:action,args:args||{}})})
   .then(function(r){return r.json()}).then(function(j){
     if(j.ok===false){show('c-danger',j.error||'สั่งงานไม่สำเร็จ');return j;}
     sent=true;base=JSON.stringify(last||{});show('c-info',okText||'ส่งคำสั่งแล้ว…');return j;});
}
document.addEventListener('click',function(ev){
  var b=ev.target.closest('[data-do]');if(!b||b.disabled)return;
  var a=b.getAttribute('data-do');
  if(b.getAttribute('data-confirm')&&!confirm(b.getAttribute('data-confirm')))return;
  var args={};if(b.getAttribute('data-component'))args.component=b.getAttribute('data-component');if(b.getAttribute('data-addon'))args.id=b.getAttribute('data-addon');
  if(a==='shutdown'){send(a,args,'กำลังปิดโปรแกรม…').then(function(j){if(j.ok!==false)show('c-success','ปิด FlashServer แล้ว — ปิดหน้านี้ได้เลย');});return;}
  if(a==='php.restart'){wasDown=true;}
  send(a,args,a==='install'||a==='addon'?'เริ่มติดตั้งแล้ว…':'ส่งคำสั่งแล้ว…');
});
function render(st){
  var m=st.mysql||{},p=st.phpmyadmin||{};
    $('db-state').textContent=m.running?('ทำงานอยู่ที่ 127.0.0.1:'+m.port+' · ผู้ใช้ root ไม่มีรหัสผ่าน'):(m.installed?'ติดตั้งแล้ว — ยังไม่ทำงาน':'ยังไม่ได้ติดตั้ง');
  $('db-install').style.display=m.installed?'none':'';
  $('db-start').style.display=(m.installed&&!m.running)?'':'none';
  $('db-stop').style.display=(m.running&&!m.isSystem)?'':'none';
  $('pma-state').textContent=p.installed?'ติดตั้งแล้ว (www/phpmyadmin)':'ยังไม่ได้ติดตั้ง';
  $('pma-install').style.display=p.installed?'none':'';
  $('pma-open').style.display=p.installed?'':'none';
}
function tick(){
  fetch('/api/ctl/status').then(function(r){return r.json()}).then(function(j){
    var st=j.status;
    if(!st){document.querySelectorAll('[data-do]').forEach(function(x){x.disabled=true;x.title='ต้องเปิด FlashServer ค้างไว้';});setTimeout(tick,1500);return;}
    render(st);
    var pr=st.progress||{},b=pr.status==='downloading'||pr.status==='extracting'||pr.status==='working';
    document.querySelectorAll('[data-do]').forEach(function(x){x.disabled=b;x.title='';});
    $('t-prog').style.display=b?'':'none';$('t-bar').style.width=(pr.percent||0)+'%';
    if(b){show('c-info',pr.message||'กำลังทำงาน…');}
    else if(sent&&(pr.status==='done'||pr.status==='error')&&JSON.stringify(pr)!==base){
      sent=false;
      if(pr.status==='done'){show('c-success',pr.message||'เสร็จแล้ว');setTimeout(function(){location.reload();},1300);}
      else{show('c-danger',pr.message||'ไม่สำเร็จ');}
    }
    last=pr;setTimeout(tick,1000);
  }).catch(function(){ if(wasDown){setTimeout(function(){location.reload();},1500);} setTimeout(tick,1500);});
}
function loadAddons(){
  var known={supabase:1,firebase:1};
  fetch('/api/ctl/addons').then(function(r){return r.json()}).then(function(j){
    var box=$('addons-extra');box.textContent='';
    if(!j.ok){box.textContent='โหลดรายการ Add-on เพิ่มเติมจาก GitHub ไม่ได้ (ต้องต่ออินเทอร์เน็ต) — Supabase และ Firebase ติดตั้งได้ตามปกติเมื่อออนไลน์';return;}
    j.addons.forEach(function(a){
      if(known[a.id])return;
      var row=document.createElement('div');row.className='ad-row';
      var t=document.createElement('div');var h=document.createElement('b');h.textContent=a.title;t.appendChild(h);
      var d=document.createElement('div');d.className='muted';d.textContent=a.description+(a.installed?' · ติดตั้งแล้วที่ '+a.target:'');t.appendChild(d);
      var btn=document.createElement('button');btn.className='btn btn-ghost';btn.setAttribute('data-do','addon');btn.setAttribute('data-addon',a.id);btn.textContent=a.installed?'ติดตั้งซ้ำ':'ติดตั้ง';
      row.appendChild(t);row.appendChild(btn);box.appendChild(row);
    });
  }).catch(function(){});
}
tick();loadAddons();
})();
</script>
JS;
    fs_layout('tools', 'เครื่องมือ / ติดตั้ง', 'MariaDB · phpMyAdmin · Add-on', ['เครื่องมือ'], $body);
}
