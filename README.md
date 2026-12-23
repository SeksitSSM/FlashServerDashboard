<div align="center">

# ⚡ FlashServer Dashboard

**แดชบอร์ดจัดการโปรเจกต์เว็บสำหรับห้องเรียน · พกไปได้ทั้งแฟลชไดรฟ์ · ไม่ต้องติดตั้งอะไรในเครื่อง**
**A classroom web-project dashboard · runs from a flash drive · nothing to install on the PC**

![Version](https://img.shields.io/badge/dashboard-2.1.0-2563eb?style=for-the-badge)
![Launcher](https://img.shields.io/badge/FlashServer-%E2%89%A5%201.7.0-16a34a?style=for-the-badge)
![PHP](https://img.shields.io/badge/PHP-8.x-777bb4?style=for-the-badge&logo=php&logoColor=white)
![Offline](https://img.shields.io/badge/works-offline-f59e0b?style=for-the-badge)

**🌐 ภาษา / Language:** [🇹🇭 ไทย](#-ภาษาไทย) · [🇬🇧 English](#-english)

</div>

---

# 🇹🇭 ภาษาไทย

## 📖 สารบัญ
- [โปรเจกต์นี้คืออะไร](#-โปรเจกต์นี้คืออะไร)
- [ฟีเจอร์เด่น](#-ฟีเจอร์เด่น)
- [ภาพรวมการทำงาน](#-ภาพรวมการทำงาน)
- [เริ่มใช้งานเร็ว ๆ](#-เริ่มใช้งานเร็ว-ๆ)
- [หน้าต่าง ๆ ใน Dashboard](#-หน้าต่าง-ๆ-ใน-dashboard)
- [ตั้งค่า Key และการเชื่อมต่อฐานข้อมูล](#-ตั้งค่า-key-และการเชื่อมต่อฐานข้อมูล)
- [Add-on: Supabase และ Firebase](#-add-on-supabase-และ-firebase)
- [การอัปเดตและย้อนกลับ](#-การอัปเดตและย้อนกลับ)
- [ความปลอดภัย](#-ความปลอดภัย--อ่านก่อนใช้)
- [สำหรับผู้ดูแล repo: วิธีออกเวอร์ชันใหม่](#-สำหรับผู้ดูแล-repo-วิธีออกเวอร์ชันใหม่)
- [แก้ปัญหาที่พบบ่อย](#-แก้ปัญหาที่พบบ่อย)

## 🎯 โปรเจกต์นี้คืออะไร

**FlashServer Dashboard** คือหน้าเว็บควบคุมกลางของชุด **FlashServer** (เว็บเซิร์ฟเวอร์พกพา PHP + SQLite/MariaDB) ที่ออกแบบให้ **ครู** ใช้สอนเขียนเว็บ และให้ **นักเรียน** เก็บงานไว้ในแฟลชไดรฟ์แล้วเปิดใช้ได้ทุกเครื่องในโรงเรียน โดย **ไม่ต้องติดตั้งโปรแกรมจำลองเซิร์ฟเวอร์** 🎒

> 💡 repo นี้เก็บเฉพาะ **หน้า Dashboard** เท่านั้น ส่วนโปรแกรม `FlashServer.exe` จะแจกเป็นเวอร์ชันให้ดาวน์โหลดแยกต่างหาก ส่วน PHP / MariaDB / phpMyAdmin ให้ตัวโปรแกรมดาวน์โหลดจากเว็บของผู้พัฒนาแต่ละตัวเอง

## ✨ ฟีเจอร์เด่น

| | ฟีเจอร์ | รายละเอียด |
|---|---|---|
| 📁 | **โปรเจกต์** | สแกนโฟลเดอร์ `www` แสดงจำนวนไฟล์ บรรทัดโค้ด ภาษาที่ใช้ และกิจกรรมล่าสุดของแต่ละโปรเจกต์ |
| 🗄️ | **ฐานข้อมูล** | ตรวจจากโค้ดว่าแต่ละโปรเจกต์เชื่อม SQLite / MySQL / อะไรอยู่ และเชื่อมถูกพอร์ตหรือไม่ |
| 🩺 | **ตรวจสอบ Service** | บอกว่าขาดอะไรสำหรับพัฒนางาน (PHP extension, MariaDB ยังไม่เริ่ม, แฟลชไดรฟ์ถูกล็อกเขียน, พื้นที่เหลือน้อย ฯลฯ) พร้อมวิธีแก้ |
| 📈 | **ความคืบหน้า** | กราฟแสดงการพัฒนางานของแต่ละโปรเจกต์ย้อนหลัง 30 วัน |
| 🔑 | **การเชื่อมต่อ / Key** | ตั้งค่า SQLite · MySQL · Supabase · Firebase · API key อื่น ๆ ที่หน้าเดียว แล้วสร้าง **ไฟล์เชื่อมต่อ** ให้โค้ดนักเรียน `require` ไปใช้ได้เลย |
| 🔄 | **อัปเดตจาก GitHub** | กดปุ่มเดียวดึง Dashboard เวอร์ชันใหม่ ตรวจ SHA-256 ทุกไฟล์ และย้อนกลับได้ |
| 📴 | **ใช้ออฟไลน์ได้** | โหลดครั้งแรกแล้วไม่ต้องต่ออินเทอร์เน็ตอีก (ไม่ใช้ CDN) · มีโหมดสว่าง/มืด · รองรับมือถือ |

## 🧭 ภาพรวมการทำงาน

```
   🌍 GitHub (repo นี้)                 💾 แฟลชไดรฟ์ของนักเรียน
 ┌──────────────────────┐   ปุ่มอัปเดต   ┌──────────────────────────────────┐
 │ manifest.json        │ ────────────▶ │ FlashServer.exe  ← แจกแยกเป็นเวอร์ชัน │
 │ index.php, app/ ...  │  (ตรวจ SHA-256)│ dashboard/       ← มาจาก repo นี้   │
 └──────────────────────┘               │ www/             ← งานนักเรียน 🧑‍💻  │
                                         │ data/            ← ฐานข้อมูล + Key 🔐│
                                         │ runtime/         ← PHP, MariaDB      │
                                         └──────────────────────────────────┘
```

เมื่อเปิด FlashServer ใช้แค่ **2 พอร์ต** (v1.7):

| พอร์ต | Service | หน้าที่ |
|---|---|---|
| `8080` | 🐘 PHP Web Server | เสิร์ฟงานนักเรียนในโฟลเดอร์ `www`, **📊 Dashboard (repo นี้) ที่ `/Dashboard/`** และ 🗄️ phpMyAdmin ที่ `/phpmyadmin/` ✨ |
| `3307` | 🐬 MariaDB | ฐานข้อมูล MySQL (ไม่บังคับ — ติดตั้งจากหน้า *เครื่องมือ* ใน Dashboard) |

> 🧭 ไม่มีหน้า Control Panel แยกอีกแล้ว: Dashboard ส่งคำสั่งให้ `FlashServer` ผ่านไฟล์ในโฟลเดอร์ `tmp/ctl/` (ไม่ใช้พอร์ตเพิ่ม) และสถานะการทำงานดูได้ที่หน้าต่าง Command เหมือนเดิม

> 📌 โฟลเดอร์งานของนักเรียนที่ตั้งชื่อว่า `Dashboard` จะถูกบังด้วยตัว Dashboard — ให้ตั้งชื่ออื่น

## 🚀 เริ่มใช้งานเร็ว ๆ

1. 💾 วางโฟลเดอร์ FlashServer ไว้บนแฟลชไดรฟ์ แล้วเปิดตามระบบปฏิบัติการ (หน้าต่างสีดำต้องเปิดค้างไว้ระหว่างใช้งาน):

   | ระบบ | ไฟล์ที่เปิด | วิธีเปิด |
   |---|---|---|
   | 🪟 Windows | `FlashServer.exe` | ดับเบิลคลิก |
   | 🍎 macOS | `FlashServer.command` | ดับเบิลคลิก (ครั้งแรกคลิกขวา → Open) |
   | 🐧 Linux | `FlashServer.sh` | เปิด Terminal แล้วพิมพ์ `./FlashServer.sh` |

   > ครั้งแรกต้องต่ออินเทอร์เน็ต: FlashServer จะ **ติดตั้ง PHP เวอร์ชันล่าสุดให้เอง** แล้ว **ดึง Dashboard จาก repo นี้อัตโนมัติ** ลงโฟลเดอร์ `dashboard/` (ครั้งต่อไปใช้ออฟไลน์ได้)
2. 🌐 เมื่อพร้อม เบราว์เซอร์จะเปิด **Dashboard** ที่ `http://127.0.0.1:8080/Dashboard/` เอง
3. 🐬 ต้องการ MariaDB / phpMyAdmin? ไปที่เมนู **เครื่องมือ / ติดตั้ง** ใน Dashboard แล้วกดติดตั้ง (ไม่จำเป็นถ้าใช้ SQLite)
4. 🧑‍💻 สร้างโฟลเดอร์โปรเจกต์ใน `www/` เช่น `www/shop/index.php` แล้วเปิดที่ `http://127.0.0.1:8080/shop/`

> 📝 อยากให้ Dashboard รู้ชื่อโปรเจกต์ ความคืบหน้า และผู้จัดทำ? ใส่ไฟล์ `project.json` ในโฟลเดอร์โปรเจกต์:
> ```json
> { "title": "ร้านขายของออนไลน์", "owner": "สมชาย ใจดี", "progress": 60, "status": "กำลังทำหน้าตะกร้า", "due": "2026-12-25", "description": "ระบบร้านค้าด้วย PHP + SQLite" }
> ```
> ฟิลด์ `type` ใช้ได้ 3 แบบ: `project` (งานนักเรียน — ค่าเริ่มต้น), `example` (ตัวอย่าง), `tool` (เครื่องมือ)

## 🧩 หน้าต่าง ๆ ใน Dashboard

| เมนู | ใช้ทำอะไร |
|---|---|
| 🏠 ภาพรวม | สรุปจำนวนโปรเจกต์ สถานะ Service กราฟรวม |
| 📁 โปรเจกต์ | รายการงาน + หน้ารายละเอียดรายโปรเจกต์ (ไฟล์, ภาษา, ปัญหาที่พบในโค้ด) |
| 🗄️ ฐานข้อมูล | แต่ละโปรเจกต์เชื่อมฐานข้อมูลชุดไหน, ไฟล์ SQLite ใน `data/`, ฐานข้อมูลใน MariaDB |
| 🩺 ตรวจสอบ Service | รายการสิ่งที่ขาด + วิธีแก้ |
| 📈 ความคืบหน้า | กราฟการพัฒนางาน |
| 🔑 การเชื่อมต่อ / Key | ตั้งค่าฐานข้อมูลและ API |
| ⬇️ อัปเดต Dashboard | ตรวจ/อัปเดต/ย้อนกลับเวอร์ชัน |

## 🔑 ตั้งค่า Key และการเชื่อมต่อฐานข้อมูล

ไปที่ **📊 Dashboard → การเชื่อมต่อ / Key** แล้วกรอกค่าเพียงครั้งเดียว ทุกโปรเจกต์ใช้ร่วมกันได้ ปุ่ม **ทดสอบการเชื่อมต่อ** ใช้เช็กว่าค่าถูกต้องหรือไม่ ✅

Dashboard จะสร้างไฟล์ `data/fs_connect.php` ให้อัตโนมัติ — โค้ดนักเรียนเรียกใช้แบบนี้:

```php
<?php
require getenv('FS_DATA_DIR') . '/fs_connect.php';

// 🗄️ SQLite (ไฟล์เก็บใน data/)
$pdo  = fs_db_sqlite('app.sqlite');
$rows = $pdo->query('SELECT * FROM students')->fetchAll();

// 🐬 MySQL / MariaDB
$pdo = fs_db_mysql('my_database');

// ⚡ Supabase (REST — ใช้ anon key)
$r = fs_supabase('GET', 'products', null, ['select' => '*', 'limit' => 10]);
if ($r['error']) { echo $r['error']; } else { print_r($r['data']); }

// 🔥 Firebase Realtime Database (REST)
$r = fs_firebase_rtdb('GET', 'messages');

// 🔥 Firebase Web config → ส่งให้ JavaScript SDK
$cfg = fs_firebase_config();   // <script> const firebaseConfig = <?= json_encode($cfg) ?>; </script>

// 🔧 ตัวแปรอื่น ๆ ที่ตั้งเอง
$token = fs_custom('LINE_NOTIFY_TOKEN');
```

| ฟังก์ชัน | ทำอะไร |
|---|---|
| `fs_db_sqlite($file)` | คืน `PDO` ของไฟล์ SQLite ใน `data/` |
| `fs_db_mysql($db)` | คืน `PDO` ของ MySQL/MariaDB ตามค่าที่ตั้ง (พอร์ตถูกต้องให้เอง) |
| `fs_supabase($method, $path, $body, $query)` | เรียก Supabase REST → `['status','data','error']` |
| `fs_db_supabase_pg()` | ต่อ PostgreSQL ของ Supabase ตรง ๆ (ต้องติดตั้ง Add-on Supabase) |
| `fs_firebase_rtdb($method, $path, $body, $query)` | เรียก Realtime Database ผ่าน REST |
| `fs_firebase_config()` | ค่า Web config สำหรับ JavaScript SDK |
| `fs_custom($name)` | อ่านตัวแปรที่ตั้งเองในหน้า Dashboard |

## 🧩 Add-on: Supabase และ Firebase

ที่ **Dashboard → เครื่องมือ / ติดตั้ง → Add-on** กดติดตั้งได้ตามต้องการ (ต้องต่ออินเทอร์เน็ต):

- ⚡ **Supabase** — ติดตั้งโปรเจกต์ตัวอย่างที่ `www/addon-supabase/` และเปิด extension `pdo_pgsql` ให้ (เฉพาะ Windows ที่มีไฟล์ในโฟลเดอร์ PHP)
- 🔥 **Firebase** — ติดตั้งโปรเจกต์ตัวอย่างที่ `www/addon-firebase/` (Web SDK + Realtime Database)

ขั้นตอนใช้งาน: 1️⃣ สร้างโปรเจกต์ที่ Supabase/Firebase → 2️⃣ คัดลอก **public key** มาใส่ที่หน้า *การเชื่อมต่อ / Key* → 3️⃣ กด *ทดสอบ* → 4️⃣ เปิดโปรเจกต์ตัวอย่างที่ `http://127.0.0.1:8080/addon-supabase/`

> ⚠️ Add-on ติดตั้งแค่ **ตัวอย่างและตัวช่วย** การเชื่อมต่อจริงใช้ REST API ผ่านอินเทอร์เน็ตของโรงเรียน ถ้าเครือข่ายบล็อกโดเมน `*.supabase.co` หรือ `*.firebaseio.com` จะเชื่อมไม่ได้

## 🔄 การอัปเดตและย้อนกลับ

- 🖱️ **ทำที่ไหนก็ได้:** หน้า *อัปเดต Dashboard* ในเมนูด้านซ้าย
- 🔐 ดาวน์โหลดทุกไฟล์ลงโฟลเดอร์ชั่วคราวก่อน → ตรวจ **SHA-256 + ขนาด** → ผ่านครบจึงสลับโฟลเดอร์ (ผิดไฟล์เดียวยกเลิกทั้งชุด)
- 🛟 เก็บเวอร์ชันเดิมไว้ที่ `dashboard.bak` กด **ย้อนกลับ** ได้ทันที
- 🧱 **ไม่แตะ** `www/` (งานนักเรียน) และ `data/` (ฐานข้อมูล + Key) เด็ดขาด
- 📴 ออฟไลน์หรือโดนบล็อก GitHub → อัปเดตล้มเหลวอย่างปลอดภัย Dashboard เดิมยังใช้ได้
- 🏷️ ทุกเวอร์ชันระบุ `min_launcher` — ถ้า `FlashServer.exe` เก่าเกินไปจะไม่อัปเดตและแจ้งให้โหลด exe ใหม่
- ℹ️ `FlashServer.exe` **ไม่อัปเดตจากปุ่มนี้** ให้ดาวน์โหลดเวอร์ชันใหม่มาแทนด้วยตัวเอง
- 🌐 ตรวจเวอร์ชันผ่าน `raw.githubusercontent.com` (ไม่ใช้ `api.github.com` เพราะจำกัด 60 ครั้ง/ชั่วโมง/IP ซึ่งโรงเรียนใช้ IP ร่วมกันหมด)

## 🔐 ความปลอดภัย — อ่านก่อนใช้

> repo นี้เป็น **public** ใครก็เปิดดูได้ — ห้าม commit Key ใด ๆ ลงที่นี่

- 📂 Key และการตั้งค่าทั้งหมดเก็บเป็น **ข้อความธรรมดา** ที่ `data/connections.json` บนแฟลชไดรฟ์ (ตัดสินใจเก็บแบบนี้เพราะใช้เฉพาะในห้องเรียน) อยู่ **นอก `www`** จึงเปิดผ่านเว็บไม่ได้ และ `.gitignore` กันโฟลเดอร์ `data/` ไว้แล้ว
- ✅ ใช้ได้เฉพาะ key **สาธารณะ**: Supabase **anon key**, Firebase **Web config**
- ⛔ **ห้าม** ใส่ Supabase `service_role` / `sb_secret_…` หรือไฟล์ Firebase **service account (JSON)** — ระบบจะปฏิเสธเมื่อตรวจพบ
- 🛡️ ความปลอดภัยจริงของข้อมูลอยู่ที่ **RLS** ของ Supabase และ **Security Rules** ของ Firebase ไม่ใช่การซ่อน key
- 💾 อย่าคัดลอกโฟลเดอร์ `data/` ให้เพื่อน/ส่งออกนอกห้องเรียน เพราะมี key อยู่ข้างใน
- 🧑‍💻 Dashboard อยู่ origin เดียวกับงานนักเรียน (`:8080`) — โค้ด PHP ของนักเรียนอ่าน `data/connections.json` ได้อยู่แล้วตามธรรมชาติ จึงอย่าเก็บ key ที่ไม่อยากให้ผู้ใช้เครื่องนี้เห็น
- 🏠 เซิร์ฟเวอร์ผูกกับ `127.0.0.1` เท่านั้น (เครื่องอื่นในเครือข่ายเข้าไม่ได้) และคำสั่งสำคัญ (ติดตั้ง/อัปเดต/ปิดโปรแกรม) ปฏิเสธคำขอที่มาจากเว็บไซต์อื่น · FlashServer รับเฉพาะคำสั่งที่กำหนดไว้ล่วงหน้า ไม่รันคำสั่งที่ส่งมาตรง ๆ
- 🔒 หน้าตั้งค่าบันทึกเฉพาะคำขอจากหน้า Dashboard เอง (ตรวจ `Origin`)

## 🛠️ สำหรับผู้ดูแล repo: วิธีออกเวอร์ชันใหม่

โครงสร้าง repo:

```
FlashServerDashboard/
├── 📄 index.php            ตัวรับคำขอทั้งหมด (router)
├── 📂 app/                 lib.php · view.php · dashboard.php · connections.php · update.php
├── 📂 assets/              CSS · JS · Chart.js (รวมมาให้ ไม่ใช้ CDN)
├── 📂 templates/           fs_connect.php (แม่แบบไฟล์เชื่อมต่อของนักเรียน)
├── 📂 addons/              supabase/ · firebase/  (แต่ละตัวมี addon.json)
├── 📂 tools/               gen-manifest.php
├── 🏷️ VERSION              เลขเวอร์ชัน x.y.z (แก้ที่นี่ที่เดียว)
├── 📋 manifest.json        สร้างอัตโนมัติ — รายการไฟล์ + SHA-256
└── 🚫 .gitignore           กัน data/, *.sqlite, .env, key ต่าง ๆ
```

ขั้นตอนออกเวอร์ชันใหม่:

1. ✏️ แก้ไฟล์ตามต้องการ
2. 🏷️ เพิ่มเลขใน `VERSION` (เช่น `2.0.1`) · ถ้าต้องการ exe ใหม่ ให้แก้ `min_launcher` ใน `tools/gen-manifest.php`
3. 📋 รัน `php tools/gen-manifest.php` (ใช้ PHP ใน `runtime/php/` ของ FlashServer ได้)
4. ⬆️ `git add . && git commit -m "v2.0.1" && git push`
5. ⏱️ รอประมาณ 5 นาที (แคชของ GitHub raw) แล้วทดสอบกดอัปเดตที่เครื่องหนึ่ง

> ⚠️ **ลืมรันขั้นตอนที่ 3 ไม่ได้!** ถ้า `manifest.json` ไม่ตรงกับไฟล์จริง ปุ่มอัปเดตของนักเรียนจะล้มเหลว (SHA-256 ไม่ตรง) — ปลอดภัยแต่อัปเดตไม่ผ่าน

ตั้งค่าที่ฝั่ง `FlashServer.exe` (ไฟล์ `launcher.ini`, ส่วน `[dashboard]`):

| คีย์ | ค่าเริ่มต้น | ความหมาย |
|---|---|---|
| `Repo` | `SeksitSSM/FlashServerDashboard` | repo ต้นทาง (`owner/repo`) |
| `Branch` | `main` | branch ที่ใช้ |
| `Dir` | `dashboard` | โฟลเดอร์ติดตั้งบนแฟลชไดรฟ์ |
| `RawBase` | `https://raw.githubusercontent.com` | ที่อยู่ไฟล์ดิบ (ใช้ชี้ไปเซิร์ฟเวอร์กระจกของโรงเรียนได้) |

## 🩹 แก้ปัญหาที่พบบ่อย

| อาการ | วิธีแก้ |
|---|---|
| 😵 ปุ่มติดตั้ง/อัปเดตใช้ไม่ได้ ("ไม่ได้รับสัญญาณจาก FlashServer") | ต้องเปิด `FlashServer` (หน้าต่างสีดำ) ค้างไว้ |
| 📴 ตรวจอัปเดตแล้วขึ้น error | ตรวจอินเทอร์เน็ต/โรงเรียนบล็อก `raw.githubusercontent.com` หรือไม่ — Dashboard เดิมยังใช้ได้ปกติ |
| 🔐 อัปเดตแล้ว "SHA-256 ไม่ตรง" | ผู้ดูแลลืมรัน `php tools/gen-manifest.php` ก่อน push |
| ⬆️ อัปเดตแล้ว "ต้องใช้ FlashServer.exe เวอร์ชัน … ขึ้นไป" | ดาวน์โหลด `FlashServer.exe` เวอร์ชันใหม่ |
| 🐬 โปรเจกต์ต่อ MySQL ไม่ได้ | กดเริ่ม MariaDB ที่ Dashboard → เครื่องมือ · ใน PDO ต้องใส่ `port=` (ใช้ `fs_db_mysql()` จะใส่ให้เอง) |
| 🔌 `fs_db_supabase_pg()` ขึ้นว่าไม่มี `pdo_pgsql` | ติดตั้ง Add-on Supabase แล้วหยุด/เริ่ม PHP ใหม่ |
| 🔒 บันทึกการตั้งค่าไม่ได้ | แฟลชไดรฟ์อาจถูกล็อกเขียน (write-protect) |

---

# 🇬🇧 English

## 📖 Table of contents
- [What is this?](#-what-is-this)
- [Highlights](#-highlights)
- [How it fits together](#-how-it-fits-together)
- [Quick start](#-quick-start)
- [Dashboard pages](#-dashboard-pages)
- [Keys & database connections](#-keys--database-connections)
- [Add-ons: Supabase & Firebase](#-add-ons-supabase--firebase)
- [Updating & rolling back](#-updating--rolling-back)
- [Security](#-security--please-read)
- [For maintainers: cutting a release](#-for-maintainers-cutting-a-release)
- [Troubleshooting](#-troubleshooting)

## 🎯 What is this?

**FlashServer Dashboard** is the control page of **FlashServer**, a portable web server (PHP + SQLite/MariaDB). It is built for **teachers** who teach web development and **students** who keep their work on a flash drive and run it on any school PC — **with no server emulator to install** 🎒

> 💡 This repo contains **only the Dashboard**. `FlashServer.exe` is released separately as downloadable versions, and PHP / MariaDB / phpMyAdmin are downloaded by the program straight from each vendor's website.

## ✨ Highlights

| | Feature | Details |
|---|---|---|
| 📁 | **Projects** | Scans `www` and shows files, lines of code, languages and recent activity per project |
| 🗄️ | **Databases** | Detects from the code which database each project uses (SQLite / MySQL …) and whether the port is right |
| 🩺 | **Service check** | Tells you what is missing (PHP extensions, MariaDB not started, write-protected drive, low disk space …) with a fix |
| 📈 | **Progress** | 30-day charts of each project's development |
| 🔑 | **Connections / Keys** | Configure SQLite · MySQL · Supabase · Firebase · other API keys in one place and get a **connection file** that student code can simply `require` |
| 🔄 | **Update from GitHub** | One click pulls a new Dashboard, verifies every file's SHA-256, and can roll back |
| 📴 | **Works offline** | After the first download no internet is needed (no CDN) · light/dark theme · mobile friendly |

## 🧭 How it fits together

```
   🌍 GitHub (this repo)                💾 Student's flash drive
 ┌──────────────────────┐  update button ┌───────────────────────────────────┐
 │ manifest.json        │ ─────────────▶ │ FlashServer.exe  ← released separately │
 │ index.php, app/ ...  │ (SHA-256 check)│ dashboard/       ← comes from this repo │
 └──────────────────────┘                │ www/             ← student projects 🧑‍💻 │
                                          │ data/            ← databases + keys 🔐  │
                                          │ runtime/         ← PHP, MariaDB        │
                                          └───────────────────────────────────┘
```

Starting FlashServer uses just **two ports** (v1.7):

| Port | Service | Role |
|---|---|---|
| `8080` | 🐘 PHP Web Server | Serves student work from `www`, **the 📊 Dashboard (this repo) at `/Dashboard/`** and 🗄️ phpMyAdmin at `/phpmyadmin/` ✨ |
| `3307` | 🐬 MariaDB | MySQL database (optional — install it from the Dashboard's *Tools* page) |

> 🧭 There is no separate Control Panel any more: the Dashboard sends commands to `FlashServer` through files in `tmp/ctl/` (no extra port), and the status log stays in the Command window as before.

> 📌 A student folder named `Dashboard` would be shadowed by the Dashboard — pick another name.

## 🚀 Quick start

1. 💾 Put the FlashServer folder on the flash drive and start it for your OS (keep the black console window open while working):

   | OS | File to open | How |
   |---|---|---|
   | 🪟 Windows | `FlashServer.exe` | Double-click |
   | 🍎 macOS | `FlashServer.command` | Double-click (first time: right-click → Open) |
   | 🐧 Linux | `FlashServer.sh` | Open a terminal and run `./FlashServer.sh` |

   > First run needs internet: FlashServer **installs the latest PHP by itself**, then **fetches the Dashboard from this repo** into `dashboard/` (offline afterwards).
2. 🌐 When ready, the browser opens the **Dashboard** at `http://127.0.0.1:8080/Dashboard/`.
3. 🐬 Want MariaDB / phpMyAdmin? Open **Tools / Install** in the Dashboard and click install (not needed if you use SQLite).
4. 🧑‍💻 Create a project folder in `www/`, e.g. `www/shop/index.php`, and open `http://127.0.0.1:8080/shop/`.

> 📝 Want the Dashboard to show a project's title, progress and owner? Add a `project.json` to the project folder:
> ```json
> { "title": "Online shop", "owner": "Somchai", "progress": 60, "status": "Building the cart page", "due": "2026-12-25", "description": "PHP + SQLite shop" }
> ```
> `type` can be `project` (student work — default), `example`, or `tool`.

## 🧩 Dashboard pages

| Menu | Purpose |
|---|---|
| 🏠 Overview | Project counts, service status, summary charts |
| 📁 Projects | Project list + per-project detail (files, languages, issues found in code) |
| 🗄️ Databases | Which database each project connects to, SQLite files in `data/`, MariaDB databases |
| 🩺 Service check | What is missing + how to fix it |
| 📈 Progress | Development charts |
| 🔑 Connections / Keys | Database and API settings |
| ⬇️ Update Dashboard | Check / update / roll back |

## 🔑 Keys & database connections

Open **📊 Dashboard → Connections / Keys** and enter the values once — every project can share them. The **Test connection** button checks that they work ✅

The Dashboard automatically generates `data/fs_connect.php`. Student code uses it like this:

```php
<?php
require getenv('FS_DATA_DIR') . '/fs_connect.php';

// 🗄️ SQLite (file lives in data/)
$pdo  = fs_db_sqlite('app.sqlite');
$rows = $pdo->query('SELECT * FROM students')->fetchAll();

// 🐬 MySQL / MariaDB
$pdo = fs_db_mysql('my_database');

// ⚡ Supabase (REST — uses the anon key)
$r = fs_supabase('GET', 'products', null, ['select' => '*', 'limit' => 10]);
if ($r['error']) { echo $r['error']; } else { print_r($r['data']); }

// 🔥 Firebase Realtime Database (REST)
$r = fs_firebase_rtdb('GET', 'messages');

// 🔥 Firebase Web config → hand to the JavaScript SDK
$cfg = fs_firebase_config();   // <script> const firebaseConfig = <?= json_encode($cfg) ?>; </script>

// 🔧 Your own variables
$token = fs_custom('LINE_NOTIFY_TOKEN');
```

| Function | What it does |
|---|---|
| `fs_db_sqlite($file)` | Returns a `PDO` for a SQLite file in `data/` |
| `fs_db_mysql($db)` | Returns a `PDO` for MySQL/MariaDB using your settings (correct port filled in) |
| `fs_supabase($method, $path, $body, $query)` | Calls Supabase REST → `['status','data','error']` |
| `fs_db_supabase_pg()` | Direct PostgreSQL connection to Supabase (needs the Supabase add-on) |
| `fs_firebase_rtdb($method, $path, $body, $query)` | Calls the Realtime Database over REST |
| `fs_firebase_config()` | Web config for the JavaScript SDK |
| `fs_custom($name)` | Reads a variable you set in the Dashboard |

## 🧩 Add-ons: Supabase & Firebase

In **Dashboard → Tools / Install → Add-ons**, install whatever you need (internet required):

- ⚡ **Supabase** — installs a demo project at `www/addon-supabase/` and enables the `pdo_pgsql` extension (Windows only, when the DLL exists in the PHP folder)
- 🔥 **Firebase** — installs a demo project at `www/addon-firebase/` (Web SDK + Realtime Database)

Workflow: 1️⃣ create a project on Supabase/Firebase → 2️⃣ paste the **public keys** into *Connections / Keys* → 3️⃣ press *Test* → 4️⃣ open the demo at `http://127.0.0.1:8080/addon-supabase/`

> ⚠️ Add-ons only install **demos and helpers**; the real connection goes over your school's internet. If the network blocks `*.supabase.co` or `*.firebaseio.com`, it cannot connect.

## 🔄 Updating & rolling back

- 🖱️ **From anywhere:** the *Update Dashboard* page in the left menu
- 🔐 Every file is downloaded to a temp folder first → **SHA-256 + size** are verified → only then is the folder swapped (one bad file cancels the whole update)
- 🛟 The previous version is kept as `dashboard.bak` — click **Roll back** any time
- 🧱 **Never touches** `www/` (student work) or `data/` (databases + keys)
- 📴 Offline or GitHub blocked → the update fails safely and the current Dashboard keeps working
- 🏷️ Each release declares `min_launcher` — if `FlashServer.exe` is too old, the update is refused and you are told to download a new exe
- ℹ️ `FlashServer.exe` is **not** updated by this button; download a new release by hand
- 🌐 Versions are checked through `raw.githubusercontent.com` (not `api.github.com`, whose 60 requests/hour/IP limit would be hit by a school's shared IP)

## 🔐 Security — please read

> This repo is **public** — never commit any key here.

- 📂 Keys and settings are stored as **plain text** in `data/connections.json` on the flash drive (a deliberate choice for classroom-only use). The file is **outside `www`**, so it cannot be fetched over the web, and `.gitignore` excludes `data/`.
- ✅ Use **public** keys only: Supabase **anon key**, Firebase **Web config**
- ⛔ **Never** enter a Supabase `service_role` / `sb_secret_…` key or a Firebase **service-account JSON** — the Dashboard rejects them when detected
- 🛡️ Real data protection comes from Supabase **RLS** and Firebase **Security Rules**, not from hiding keys
- 💾 Don't copy the `data/` folder to friends or take it out of the classroom — it contains your keys
- 🧑‍💻 The Dashboard shares an origin with student work (`:8080`) — student PHP can read `data/connections.json` anyway, so don't store keys you don't want users of this machine to see
- 🏠 Servers bind to `127.0.0.1` only (other machines on the network cannot reach them), and the important actions (install/update/shutdown) reject requests coming from other websites · FlashServer only accepts a fixed list of commands, never arbitrary ones
- 🔒 The settings page only accepts requests from the Dashboard itself (`Origin` check)

## 🛠️ For maintainers: cutting a release

Repo layout:

```
FlashServerDashboard/
├── 📄 index.php            front controller (router)
├── 📂 app/                 lib.php · view.php · dashboard.php · connections.php · update.php
├── 📂 assets/              CSS · JS · Chart.js (bundled, no CDN)
├── 📂 templates/           fs_connect.php (student connection-file template)
├── 📂 addons/              supabase/ · firebase/  (each has an addon.json)
├── 📂 tools/               gen-manifest.php
├── 🏷️ VERSION              version number x.y.z (edit only here)
├── 📋 manifest.json        generated — file list + SHA-256
└── 🚫 .gitignore           blocks data/, *.sqlite, .env, keys
```

Release steps:

1. ✏️ Make your changes
2. 🏷️ Bump `VERSION` (e.g. `2.0.1`) · if a newer exe is required, edit `min_launcher` in `tools/gen-manifest.php`
3. 📋 Run `php tools/gen-manifest.php` (FlashServer's own `runtime/php/` works)
4. ⬆️ `git add . && git commit -m "v2.0.1" && git push`
5. ⏱️ Wait ~5 minutes (GitHub raw cache), then test the update on one machine

> ⚠️ **Never skip step 3!** If `manifest.json` doesn't match the real files, students' update fails (SHA-256 mismatch) — safe, but the update won't go through.

Settings on the `FlashServer.exe` side (`launcher.ini`, `[dashboard]` section):

| Key | Default | Meaning |
|---|---|---|
| `Repo` | `SeksitSSM/FlashServerDashboard` | Source repo (`owner/repo`) |
| `Branch` | `main` | Branch to use |
| `Dir` | `dashboard` | Install folder on the flash drive |
| `RawBase` | `https://raw.githubusercontent.com` | Raw-file host (point it at a school mirror if needed) |

## 🩹 Troubleshooting

| Symptom | Fix |
|---|---|
| 😵 Install/update buttons say "no signal from FlashServer" | Keep `FlashServer` (the black window) running |
| 📴 Update check shows an error | Check the internet / whether the school blocks `raw.githubusercontent.com` — the current Dashboard keeps working |
| 🔐 Update fails with "SHA-256 mismatch" | The maintainer forgot to run `php tools/gen-manifest.php` before pushing |
| ⬆️ "Requires FlashServer.exe version … or newer" | Download a newer `FlashServer.exe` |
| 🐬 A project can't reach MySQL | Start MariaDB in Dashboard → Tools · PDO DSNs need `port=` (`fs_db_mysql()` adds it for you) |
| 🔌 `fs_db_supabase_pg()` says `pdo_pgsql` is missing | Install the Supabase add-on, then stop/start PHP |
| 🔒 Settings won't save | The flash drive may be write-protected |

---

<div align="center">

Made with ❤️ for the classroom · สร้างด้วยใจเพื่อห้องเรียน 🎓

</div>
