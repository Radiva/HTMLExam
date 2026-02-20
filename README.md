<div align="center">

# 🖥️ ExamHTML

**Sistem Ujian Praktik HTML Berbasis Web**
**Web-Based HTML Practical Exam System**

[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?style=flat-square&logo=php&logoColor=white)](https://php.net)
[![License](https://img.shields.io/badge/License-MIT-green?style=flat-square)](LICENSE)

[🇮🇩 Bahasa Indonesia](#-bahasa-indonesia) • [🇬🇧 English](#-english)

</div>

---

# 🇮🇩 Bahasa Indonesia

Sistem ujian praktik HTML berbasis web untuk kebutuhan pembelajaran pemrograman di sekolah. Siswa mengerjakan soal langsung di browser, guru mengelola semua kebutuhan ujian dari satu panel.

## 👨‍🎓 Fitur Siswa

- Login dengan NIS dan tanggal lahir
- Masuk sesi ujian menggunakan token dari guru
- Memilih 1 dari 3 soal yang tersedia dalam waktu 60 detik
- Editor kode dengan beberapa file sekaligus (HTML, CSS, JS)
- Preview hasil langsung di samping editor — termasuk preview file yang sedang diedit
- Navigasi antar halaman berfungsi di dalam preview
- Daftar gambar tersedia dari server — salin URL dengan satu klik
- Kode tersimpan otomatis ke server setiap 10 detik
- Jika halaman di-refresh, ujian otomatis dilanjutkan dari posisi terakhir dengan timer yang tetap berjalan
- Saat waktu habis, jawaban langsung dikumpulkan otomatis tanpa konfirmasi
- Hasil ujian beserta rincian nilai per kriteria ditampilkan setelah submit

## 👩‍🏫 Fitur Guru

- **Kelola Soal** — tambah, edit, hapus soal; atur file, gambar, dan kriteria penilaian
- **Kelola Sesi** — buat sesi ujian dengan token unik, atur durasi, kelas, dan jadwal; pilih mode ujian atau latihan
- **Kelola Gambar** — upload gambar ke server lokal untuk digunakan siswa dalam soal, tanpa bergantung situs luar
- **Review Submission** — lihat kode dan preview jawaban siswa, nilai otomatis per kriteria, unduh file sebagai ZIP
- **Dashboard** — ringkasan statistik dan daftar submission terbaru

## ⚙️ Penilaian Otomatis

Sistem menilai jawaban siswa secara otomatis berdasarkan kriteria yang ditentukan guru, dengan dua mode:

- **Exists** — mengecek apakah tag tertentu ada dalam kode
- **Count** — mengecek jumlah tag (minimal/maksimal)

Lebih dari 30 tag HTML didukung, mencakup struktur halaman, heading, paragraf, gambar, form, tabel, list, link, dan CSS.

## 🚀 Instalasi

**Prasyarat:** PHP 7.4+, web server Apache/Nginx (atau XAMPP/Laragon untuk lokal)

**1. Download atau clone repositori ini**
```bash
git clone https://github.com/username/examhtml.git
```

**2. Letakkan folder di direktori web server**
- XAMPP → `C:/xampp/htdocs/examhtml`
- Laragon → `C:/laragon/www/examhtml`
- Linux/VPS → `/var/www/html/examhtml`

**3. Beri akses tulis pada folder berikut**
```bash
chmod 755 data/ uploads/ assets/images/
```

**4. Buka di browser**
```
http://localhost/examhtml
```

**5. Login pertama kali**

| Role | Username | Password |
|------|----------|----------|
| Guru | `guru` | `guru123` |

> Segera ganti password default melalui file `data/teachers.json` setelah login pertama.

**6. Daftarkan siswa** di `data/students.json` dengan mengisi NIS, nama, kelas, dan tanggal lahir, lalu buat sesi ujian pertama melalui menu **Sesi** di dashboard guru.

---

# 🇬🇧 English

A web-based HTML practical exam system for programming courses at school. Students complete assignments directly in the browser; teachers manage everything from a single admin panel.

## 👨‍🎓 Student Features

- Log in with student ID (NIS) and date of birth
- Enter an exam session using a token from the teacher
- Choose 1 of 3 available questions within a 60-second countdown
- Multi-file code editor (HTML, CSS, JS)
- Live preview next to the editor — including preview of the file currently being edited
- Page-to-page navigation works inside the preview
- Available image list from the server — copy URL in one click
- Code is auto-saved to the server every 10 seconds
- If the page is refreshed, the exam resumes automatically from where it was left off with the timer still running
- When time runs out, the submission is sent automatically without any confirmation prompt
- Score and per-criteria breakdown shown after submitting

## 👩‍🏫 Teacher Features

- **Manage Questions** — create, edit, delete questions; configure files, images, and grading criteria
- **Manage Sessions** — create sessions with a unique token, set duration, class access, schedule; choose exam or practice mode
- **Manage Images** — upload images to the local server for students to use in their answers, no external image hosting needed
- **Review Submissions** — view student code and preview, auto-graded score per criterion, download files as ZIP
- **Dashboard** — summary statistics and recent submission list

## ⚙️ Auto Grading

Answers are graded automatically based on criteria set by the teacher, using two modes:

- **Exists** — checks whether a specific tag is present in the code
- **Count** — checks the number of occurrences (minimum / maximum)

30+ HTML tags are supported, covering page structure, headings, paragraphs, images, forms, tables, lists, links, and CSS.

## 🚀 Installation

**Requirements:** PHP 7.4+, Apache/Nginx web server (or XAMPP/Laragon for local use)

**1. Download or clone this repository**
```bash
git clone https://github.com/username/examhtml.git
```

**2. Place the folder inside your web server directory**
- XAMPP → `C:/xampp/htdocs/examhtml`
- Laragon → `C:/laragon/www/examhtml`
- Linux/VPS → `/var/www/html/examhtml`

**3. Grant write access to the following folders**
```bash
chmod 755 data/ uploads/ assets/images/
```

**4. Open in browser**
```
http://localhost/examhtml
```

**5. First login**

| Role | Username | Password |
|------|----------|----------|
| Teacher | `guru` | `guru123` |

> Change the default password immediately via `data/teachers.json` after the first login.

**6. Register students** in `data/students.json` with each student's ID, name, class, and date of birth, then create the first exam session from the **Sesi** menu in the teacher dashboard.

---

<div align="center">
Made with ❤️ for vocational education
</div>