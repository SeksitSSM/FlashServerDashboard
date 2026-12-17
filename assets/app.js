/* FlashServer Dashboard — สคริปต์หน้าเว็บ (ธีม, แถบข้าง, กราฟ) */
(function () {
  'use strict';
  var root = document.documentElement;
  var D = window.FS_DATA || {};
  var PAL = ['#007bff', '#28a745', '#fd7e14', '#6f42c1', '#17a2b8', '#dc3545', '#e83e8c', '#20c997', '#ffc107', '#6c757d'];
  var LANG_COLORS = { PHP: '#6f42c1', HTML: '#fd7e14', CSS: '#17a2b8', JavaScript: '#ffc107', SQL: '#28a745' };
  var DB_COLORS = { 'SQLite': '#17a2b8', 'MySQL': '#fd7e14', 'ไม่ใช้ฐานข้อมูล': '#adb5bd' };

  /* ---------- ธีม ---------- */
  function store(k, v) { try { if (v === undefined) { return localStorage.getItem(k); } localStorage.setItem(k, v); } catch (e) { return null; } }
  function applyTheme(t) { root.setAttribute('data-theme', t); }
  var saved = store('fs-theme');
  applyTheme(saved || (window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'));

  /* ---------- แถบข้าง ---------- */
  var mq = window.matchMedia('(max-width: 991px)');
  function isMobile() { return mq.matches; }
  if (!isMobile() && store('fs-side') === 'collapsed') { document.body.classList.add('sidebar-collapsed'); }
  function toggleSide() {
    if (isMobile()) { document.body.classList.toggle('sidebar-open'); return; }
    var c = document.body.classList.toggle('sidebar-collapsed');
    store('fs-side', c ? 'collapsed' : 'open');
    setTimeout(function () { charts.forEach(function (c) { c.resize(); }); }, 300);
  }
  document.addEventListener('click', function (e) {
    var t = e.target.closest ? e.target.closest('[data-act]') : null;
    if (t && t.getAttribute('data-act') === 'menu') { toggleSide(); }
    else if (t && t.getAttribute('data-act') === 'theme') {
      var n = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      applyTheme(n); store('fs-theme', n); build();
    } else if (e.target.classList && e.target.classList.contains('sidebar-backdrop')) { document.body.classList.remove('sidebar-open'); }
  });
  var stop = document.getElementById('stopForm');
  if (stop) { stop.addEventListener('submit', function (e) { if (!confirm('หยุดเซิร์ฟเวอร์ใช่หรือไม่?\n(หลังหยุดแล้วจะเปิดหน้าเว็บไม่ได้จนกว่าจะเปิด FlashServer ใหม่)')) { e.preventDefault(); } }); }

  /* ---------- กราฟ ---------- */
  var charts = [];
  function css(v) { return getComputedStyle(root).getPropertyValue(v).trim(); }
  function empty(id, msg) {
    var el = document.getElementById(id); if (!el) { return; }
    var box = el.parentNode; box.innerHTML = '<div class="empty">' + msg + '</div>';
  }
  function make(id, cfg) {
    var el = document.getElementById(id); if (!el || !window.Chart) { return; }
    charts.push(new Chart(el, cfg));
  }
  function anyData(series) {
    return (series || []).some(function (s) { return (s.data || []).some(function (v) { return v > 0; }); });
  }
  function lineDatasets(series) {
    // ซ่อนโปรเจกต์ที่ไม่มีข้อมูลเลย (เส้นแบนที่ศูนย์ทั้งเส้นทำให้กราฟรก) โดยคงสีเดิมของแต่ละโปรเจกต์
    return series.map(function (s, i) { s._i = i; return s; }).filter(function (s) { return (s.data || []).some(function (v) { return v > 0; }); }).map(function (s) {
      var i = s._i;
      var c = PAL[i % PAL.length];
      return { label: s.name, data: s.data, borderColor: c, backgroundColor: c + '22', cubicInterpolationMode: 'monotone', tension: .35, pointRadius: 2, pointHoverRadius: 5, borderWidth: 2, fill: false };
    });
  }
  function baseOpts(extra) {
    var o = {
      responsive: true, maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, usePointStyle: true } } },
      scales: {
        x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 10 } },
        y: { beginAtZero: true, ticks: { precision: 0 } }
      }
    };
    if (extra) { for (var k in extra) { o[k] = extra[k]; } }
    return o;
  }

  function build() {
    charts.forEach(function (c) { c.destroy(); }); charts = [];
    if (!window.Chart) { return; }
    Chart.defaults.font.family = '"Segoe UI","Sarabun","Noto Sans Thai",Tahoma,sans-serif';
    Chart.defaults.color = css('--muted'); Chart.defaults.borderColor = css('--line');
    var C = D.charts || {};

    // กิจกรรมการแก้ไขไฟล์ต่อวัน (ทุกโปรเจกต์)
    if (document.getElementById('chActivity')) {
      if (!anyData(C.activity)) { empty('chActivity', 'ยังไม่มีการแก้ไขไฟล์ใน 30 วันที่ผ่านมา'); }
      else { make('chActivity', { type: 'line', data: { labels: C.labels, datasets: lineDatasets(C.activity) }, options: baseOpts() }); }
    }
    // โค้ดสะสม
    if (document.getElementById('chCumulative')) {
      if (!anyData(C.cumulative)) { empty('chCumulative', 'ยังไม่มีโค้ด'); }
      else { make('chCumulative', { type: 'line', data: { labels: C.labels, datasets: lineDatasets(C.cumulative) }, options: baseOpts() }); }
    }
    // สัดส่วนชนิดฐานข้อมูล
    if (document.getElementById('chDbTypes')) {
      var keys = Object.keys(C.db_types || {}), vals = keys.map(function (k) { return C.db_types[k]; });
      if (!vals.some(function (v) { return v > 0; })) { empty('chDbTypes', 'ยังไม่มีโปรเจกต์'); }
      else {
        make('chDbTypes', { type: 'doughnut', data: { labels: keys, datasets: [{ data: vals, backgroundColor: keys.map(function (k) { return DB_COLORS[k] || '#6c757d'; }), borderColor: css('--card'), borderWidth: 2 }] },
          options: { responsive: true, maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, usePointStyle: true } } } } });
      }
    }
    // บรรทัดโค้ดแยกภาษา ต่อโปรเจกต์ (stacked)
    if (document.getElementById('chLoc')) {
      var L = C.loc || [], langs = C.langs || [];
      if (!L.some(function (p) { return langs.some(function (g) { return p.by_lang[g] > 0; }); })) { empty('chLoc', 'ยังไม่มีโค้ด'); }
      else {
        make('chLoc', { type: 'bar', data: { labels: L.map(function (p) { return p.name; }),
            datasets: langs.map(function (g) { return { label: g, data: L.map(function (p) { return p.by_lang[g]; }), backgroundColor: LANG_COLORS[g], borderRadius: 2 }; }) },
          options: baseOpts({ scales: { x: { stacked: true, grid: { display: false } }, y: { stacked: true, beginAtZero: true, title: { display: true, text: 'บรรทัดโค้ด' } } } }) });
      }
    }
    // ความคืบหน้า vs ความพร้อม
    if (document.getElementById('chProgress')) {
      var P = C.loc || [];
      if (!P.length) { empty('chProgress', 'ยังไม่มีโปรเจกต์'); }
      else {
        make('chProgress', { type: 'bar', data: { labels: P.map(function (p) { return p.name; }), datasets: [
            { label: 'ความคืบหน้า (ตามที่ระบุใน project.json)', data: P.map(function (p) { return p.progress; }), backgroundColor: '#007bff', borderRadius: 3 },
            { label: 'ความพร้อมของระบบ (ตรวจอัตโนมัติ)', data: P.map(function (p) { return p.health; }), backgroundColor: '#28a745', borderRadius: 3 } ] },
          options: baseOpts({ indexAxis: 'y', scales: { x: { min: 0, max: 100, ticks: { callback: function (v) { return v + '%'; } } }, y: { grid: { display: false } } },
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, usePointStyle: true } }, tooltip: { callbacks: { label: function (c) { return c.dataset.label.split(' (')[0] + ': ' + (c.raw === null ? 'ไม่ได้ระบุ' : c.raw + '%'); } } } } }) });
      }
    }

    // ---- หน้ารายละเอียดโปรเจกต์ ----
    var PR = D.project;
    if (PR) {
      if (document.getElementById('chPrLang')) {
        var lk = Object.keys(PR.by_lang).filter(function (k) { return PR.by_lang[k] > 0; });
        if (!lk.length) { empty('chPrLang', 'ยังไม่มีโค้ด'); }
        else { make('chPrLang', { type: 'doughnut', data: { labels: lk, datasets: [{ data: lk.map(function (k) { return PR.by_lang[k]; }), backgroundColor: lk.map(function (k) { return LANG_COLORS[k]; }), borderColor: css('--card'), borderWidth: 2 }] },
          options: { responsive: true, maintainAspectRatio: false, cutout: '60%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, usePointStyle: true } } } } }); }
      }
      if (document.getElementById('chPrActivity')) {
        if (!PR.activity.some(function (v) { return v > 0; })) { empty('chPrActivity', 'ยังไม่มีการแก้ไขไฟล์ใน 30 วันที่ผ่านมา'); }
        else { make('chPrActivity', { type: 'bar', data: { labels: PR.labels, datasets: [{ label: 'ไฟล์ที่แก้ไข', data: PR.activity, backgroundColor: '#007bff', borderRadius: 3 }] },
          options: baseOpts({ plugins: { legend: { display: false } } }) }); }
      }
      if (document.getElementById('chPrCum')) {
        if (!PR.cumulative.some(function (v) { return v > 0; })) { empty('chPrCum', 'ยังไม่มีโค้ด'); }
        else { make('chPrCum', { type: 'line', data: { labels: PR.labels, datasets: [{ label: 'บรรทัดโค้ดสะสม', data: PR.cumulative, borderColor: '#28a745', backgroundColor: '#28a74533', fill: true, cubicInterpolationMode: 'monotone', tension: .35, pointRadius: 2, borderWidth: 2 }] },
          options: baseOpts({ plugins: { legend: { display: false } } }) }); }
      }
    }
  }

  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', build); } else { build(); }
})();
