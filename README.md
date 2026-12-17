# 🚀 FlashServer Dashboard

### Portable PHP Development Server & Project Management Dashboard

<p align="center">
  ⚡ Lightweight · 🖥️ Portable · 🌐 Multi-platform · 📊 Dashboard
</p>

---

## 🇹🇭 ภาษาไทย

### 📌 เกี่ยวกับโปรเจกต์

**FlashServer** คือเว็บเซิร์ฟเวอร์จำลองแบบพกพา ออกแบบมาสำหรับการพัฒนาเว็บไซต์และการเรียนการสอน โดยสามารถทำงานผ่าน Flash Drive หรือโฟลเดอร์โปรแกรมได้โดยไม่ต้องติดตั้งเว็บเซิร์ฟเวอร์แบบเต็มรูปแบบ

มาพร้อม Dashboard สำหรับตรวจสอบสถานะเซิร์ฟเวอร์ วิเคราะห์โปรเจกต์ และติดตามองค์ประกอบที่จำเป็นต่อการทำงานของเว็บไซต์

### ✨ คุณสมบัติเด่น

- 🚀 Portable Web Server สำหรับ PHP
- 🖥️ Dashboard แสดงภาพรวมของระบบ
- 📂 Project Scanner ตรวจสอบโปรเจกต์ใน Workspace
- 📊 วิเคราะห์ภาษาและขนาดของ Source Code
- 🗄️ รองรับ SQLite และ MariaDB
- 🔍 ตรวจสอบ PHP Extensions ที่จำเป็น
- 📈 แสดงข้อมูลและสถิติการพัฒนาโปรเจกต์
- 🔄 อัปเดตข้อมูล Dashboard โดยไม่ต้องโหลดหน้าใหม่
- 🌙 รองรับ Dark Mode
- 🔐 จำกัดการเข้าถึงหน้า Dashboard สำหรับเครื่อง Local
- 🌐 รองรับ Windows, macOS และ Linux

### 🧩 เทคโนโลยี

| เทคโนโลยี | หน้าที่ |
|---|---|
| Go | FlashServer Core |
| PHP | Web Server และ Dashboard |
| SQLite | Embedded Database |
| MariaDB | Relational Database |
| JavaScript | Dashboard Interaction |
| HTML / CSS | User Interface |

### 📁 โครงสร้างโปรเจกต์

```text
FlashServerDashboard/
│
├── FlashServer/
│   ├── bin/
│   ├── config/
│   ├── data/
│   ├── runtime/
│   ├── system/
│   │   ├── router.php
│   │   └── dashboard/
│   │       ├── view.php
│   │       └── scan.php
│   ├── www/
│   ├── launcher.ini
│   ├── FlashServer.exe
│   ├── FlashServer.command
│   └── README-TH.txt
│
├── source/
│   ├── main.go
│   ├── config.go
│   ├── mysql.go
│   ├── proc_windows.go
│   ├── proc_linux.go
│   └── proc_unix.go
│
└── README.md
```

### ⚙️ การใช้งาน

1. ดาวน์โหลดแพ็กเกจ FlashServer
2. แตกไฟล์ลงในโฟลเดอร์ที่ต้องการ
3. เตรียม PHP Runtime ตามระบบปฏิบัติการ
4. เปิด FlashServer
5. เข้าใช้งาน Dashboard ผ่านเบราว์เซอร์

ค่าเริ่มต้น:

- Host: `127.0.0.1`
- Port: `8080`
- Dashboard: `http://127.0.0.1:8080/`
- Server Dashboard: `http://127.0.0.1:8080/__fs/`

### 📥 ดาวน์โหลด

สามารถติดตามแพ็กเกจสำหรับดาวน์โหลดได้จากส่วน Releases ของ Repository

🔗 https://github.com/SeksitSSM/FlashServerDashboard/releases

---

## 🇬🇧 English

### 📌 About

**FlashServer** is a portable PHP development server designed for web development, education, and classroom environments.

It includes an integrated Dashboard that provides server monitoring, project scanning, database inspection, PHP extension analysis, and project activity statistics.

### ✨ Key Features

- 🚀 Portable PHP Development Server
- 🖥️ Integrated Management Dashboard
- 📂 Automatic Project Scanner
- 📊 Source Code Statistics
- 🗄️ SQLite and MariaDB Support
- 🔍 PHP Extension Detection
- 📈 Project Activity Monitoring
- 🔄 Asynchronous Dashboard Data Refresh
- 🌙 Dark Mode Support
- 🔐 Localhost Dashboard Protection
- 🌐 Windows, macOS, and Linux Support

### 🧩 Technology Stack

| Technology | Purpose |
|---|---|
| Go | Core Server |
| PHP | Web Runtime and Dashboard |
| SQLite | Embedded Database |
| MariaDB | Database Server |
| JavaScript | Interactive Dashboard |
| HTML / CSS | User Interface |

### ⚙️ Getting Started

1. Download the FlashServer package.
2. Extract the archive.
3. Prepare the required PHP runtime.
4. Launch FlashServer.
5. Open the Dashboard in your browser.

**Default Configuration**

- Host: `127.0.0.1`
- Port: `8080`
- Dashboard: `http://127.0.0.1:8080/`
- Server Management: `http://127.0.0.1:8080/__fs/`

### 📥 Downloads

Visit the Releases section to access available downloadable packages.

🔗 https://github.com/SeksitSSM/FlashServerDashboard/releases

---

## 📜 License

Please refer to the repository license and third-party component licenses before redistribution.

## 👨‍💻 Author

**SeksitSSM**

GitHub: https://github.com/SeksitSSM

---

<p align="center">
  ❤️ Built for Developers, Students, and Educators.
  <br>
  ⚡ FlashServer — Develop Anywhere, Anytime.
</p>
