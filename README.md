# Nama Modul
Performance and Bottleneck Tracking System

# Latar Belakang pembuatan modul
Salah satu modul pada proses manajemen Human Resources (HR) di PT Kabayan saat ini masih bersifat reaktif, manual, dan lambat dalam merespons penumpukan pekerja (bottleneck), sehingga menghambat proses pengambilan keputusan oleh manajemen. Untuk mengatasi tantangan tersebut, dikembangkan sebuah sistem HRIS cerdas berbasis PHP Laravel yang dilengkapi dengan fitur perintah suara (voice command) dan otomatisasi alur kerja menggunakan n8n guna mewujudkan sistem pemantauan kinerja yang proaktif dan efisien.

# Permasalahan yang ada 
- Bottleneck Lambat Terdeteksi  
Pimpinan kesulitan mengidentifikasi divisi atau karyawan yang mengalami hambatan kerja secara dini, di mana penumpukan pekerjaan baru diketahui setelah masalah membesar dan proyek terlambat. 

- Monitoring Bersifat Reaktif  
Pengingat tugas yang melewati batas waktu (overdue) masih bergantung sepenuhnya pada pengecekan manual oleh staf HR tanpa adanya sistem terintegrasi yang berjalan otomatis. 

- Navigasi Dasbor Kompleks  
Pimpinan membutuhkan waktu lama untuk membuka dasbor bertingkat atau harus 
meminta staf HR menyusun laporan fisik karena belum tersedianya akses informasi ringkas secara instan. 

- Alur Penanganan Manual yang Panjang 
Proses pengecekan daftar tugas satu persatu, pengiriman pengingat chat, hingga pembuatan surat teguran dan konversi dokumen PDF masih dilakukan secara manual oleh staf HR. 

# Solusi yang akan dibuat
- Integrasi Voice Command (Web Speech API) 
Memungkinkan pimpinan memanggil laporan hambatan secara instan melalui suara tanpa API berbayar, di mana browser mengubah ucapan menjadi parameter query untuk merender grafik (Chart.js) secara real-time. 

- Otomatisasi Latar Belakang dengan n8n 
Memanfaatkan n8n Community Edition (self-hosted Docker) yang aktif setiap pukul 08:00 untuk memindai tugas secara berkala dan menjalankan eskalasi berjenjang (notifikasi Telegram untuk overdue 1–2 hari serta laporan PDF via email untuk overdue ≥3 hari). 

- Transformasi Menjadi Early Warning System 
Mengubah sistem pemantauan dari reaktif menjadi proaktif 24/7 untuk memantau tingkat penyelesaian tugas dan mendeteksi potensi keterlambatan lebih cepat.

# Rencana teknologi yang akan dipakai
- Laravel
- Web Speech API
- Chart.js
- RBAC
- n8n self hosted via docker
- webhook, schedule trigger, IF Node
- Mysql
- SMTP email node + HTML-to-PDF Generator

# Skema Database
1. Tabel users (bawaan Laravel, ditambah kolom RBAC)
    - id - bigint unsigned
    - name - varchar(255)
    - email - varchar(255)
    - email_verified_at - timestamp
    - password - varchar(255)
    - role - enum(director, hr_hod, staff) -- RBAC: director = L1 Full Access, hr_hod = L2 Lead Access, staff = L3 Staff Access
    - employee_id - bigint unsigned, nullable, FK ke employees.id (relasi akun login ke data karyawan untuk scoping data)
    - remember_token - varchar(100)
    - created_at - timestamp
    - updated_at - timestamp

    > Catatan autentikasi: kolom `nik` **tidak ada** pada tabel `users`, hanya
    > ada di `employees.nik`. Form login menerima NIK pegawai ATAU email;
    > jika input bukan format email, `LoginController` akan mencari
    > `employees.nik` lalu me-resolve email akun login melalui relasi
    > `employees -> users` sebelum memanggil `Auth::attempt()`.

2. Tabel departments (standarisasi penamaan divisi)
    - id - bigint unsigned
    - name - varchar(50), unique -- nama divisi yang sudah distandarkan, dipakai untuk dropdown
    - manager_employee_id - bigint unsigned, nullable, FK ke employees.id -- manager/kepala divisi
    - created_at - timestamp
    - updated_at - timestamp

3. Tabel employees
    - id - bigint unsigned
    - nik - varchar(30)
    - name - varchar(100)
    - department - varchar(50) -- kolom lama (free text), dipertahankan sementara untuk backward compatibility
    - department_id - bigint unsigned, nullable, FK ke departments.id -- menggantikan `department` secara bertahap, disinkronkan otomatis via model event `Employee::booted()` setiap kolom `department` diubah
    - position - varchar(50)
    - email - varchar(100)
    - telegram_chat_id - varchar(50)
    - status - enum(active,inactive)
    - created_at - timestamp
    - updated_at - timestamp

4. Tabel tasks
    - id - bigint unsigned
    - task_code - varchar(30), unique -- kode unik tugas, contoh: PRJ-2026-081
    - title - varchar(150)
    - project_name - varchar(150) -- nama proyek terkait tugas, contoh: Portal Core Redesign
    - description - text
    - employee_id - bigint unsigned, FK ke employees.id
    - assigned_by - bigint unsigned, nullable, FK ke employees.id -- karyawan/atasan yang memberikan tugas
    - assigned_date - date
    - due_date - date
    - completion_date - date -- diindeks tersendiri untuk mempercepat laporan Evaluasi Kinerja/KPI
    - status - enum(pending, in_progress, completed, overdue) -- diindeks bersama due_date untuk mempercepat scan cron n8n jam 08:00, serta diindeks bersama employee_id untuk dashboard staff
    - priority - enum(low, medium, high, urgent), default medium
    - created_at - timestamp
    - updated_at - timestamp

5. Tabel task_blockers (hambatan tugas, terpisah dari riwayat notifikasi)
    - id - bigint unsigned
    - task_id - bigint unsigned, FK ke tasks.id
    - reported_by - bigint unsigned, nullable, FK ke employees.id
    - blocker_category - enum(resource, dependency, technical, approval, external, other)
    - reason - text -- alasan/detail hambatan
    - action_plan - text, nullable -- rencana tindak lanjut
    - status - enum(open, in_progress, resolved)
    - resolved_at - timestamp, nullable
    - created_at - timestamp
    - updated_at - timestamp

6. Tabel kpi_targets (menu Evaluasi Kinerja)
    - id - bigint unsigned
    - employee_id - bigint unsigned, FK ke employees.id
    - period_label - varchar(20) -- contoh: 2026-Q4
    - period_start - date
    - period_end - date
    - kpi_name - varchar(150)
    - weight - decimal(5,2) -- bobot KPI dalam persen
    - target_value - decimal(10,2), nullable
    - achieved_value - decimal(10,2), nullable
    - score - decimal(5,2), nullable -- (capaian/target) * bobot
    - created_at - timestamp
    - updated_at - timestamp

7. Tabel performance_reviews (menu Evaluasi Kinerja)
    - id - bigint unsigned
    - employee_id - bigint unsigned, FK ke employees.id
    - reviewer_id - bigint unsigned, nullable, FK ke users.id -- atasan yang melakukan review
    - period_label - varchar(20)
    - period_start - date
    - period_end - date
    - overall_score - decimal(5,2), nullable
    - review_notes - text, nullable
    - status - enum(draft, submitted, acknowledged)
    - reviewed_at - timestamp, nullable
    - created_at - timestamp
    - updated_at - timestamp

8. Tabel escalation_settings (menu Pengaturan)
    - id - bigint unsigned
    - warning_threshold_days - tinyint unsigned, default 1 -- ambang hari overdue untuk peringatan Telegram
    - critical_threshold_days - tinyint unsigned, default 3 -- ambang hari overdue untuk eskalasi kritis (PDF+Email)
    - cron_schedule - varchar(50), default "0 8 * * *" -- jadwal cron n8n
    - telegram_enabled - boolean, default true
    - email_enabled - boolean, default true
    - telegram_message_template - text, nullable
    - email_message_template - text, nullable
    - updated_by - bigint unsigned, nullable, FK ke users.id
    - created_at - timestamp
    - updated_at - timestamp

9. Tabel report_exports (opsional, audit trail ekspor laporan)
    - id - bigint unsigned
    - user_id - bigint unsigned, nullable, FK ke users.id
    - export_type - enum(csv, excel, pdf)
    - filters - json, nullable
    - file_path - varchar(255), nullable
    - exported_at - timestamp

10. Tabel bottleneck_logs
    - id - bigint unsigned
    - task_id - bigint unsigned, FK ke tasks.id
    - escalation_level - enum(telegram_warning, email_critical, resolved) -- diselaraskan dengan 2 jalur eskalasi n8n: telegram_warning (overdue 1-2 hari) dan email_critical (overdue >=3 hari, surat PDF via email)
    - channel_used - varchar(30)
    - message_payload - text
    - delivery_status - enum(pending, sent, failed), default pending
    - sent_at - timestamp, nullable
    - error_message - text, nullable
    - created_at - timestamp

11. Tabel voice_query_logs (audit trail fitur Voice Command)
    - id - bigint unsigned
    - user_id - bigint unsigned, nullable, FK ke users.id -- pengguna yang mengucapkan perintah
    - raw_transcript - text -- hasil Speech-to-Text mentah dari browser
    - parsed_intent - varchar(100), nullable -- intent/kata kunci hasil parsing n8n, contoh: overdue_this_week
    - query_params - json, nullable -- parameter hasil parsing n8n untuk query (periode, divisi, dll)
    - result_count - int unsigned, nullable -- jumlah hasil yang dikembalikan ke dashboard
    - execution_ms - int unsigned, nullable -- durasi eksekusi (Laravel -> n8n -> response) dalam milidetik, untuk evaluasi latency
    - status - enum(success, failed), default success -- status hasil eksekusi perintah suara
    - error_message - varchar(255), nullable
    - created_at - timestamp

# Contoh alur beberapa fitur yang ada pada sistem
1. fitur voice command
    - karyawan/manager menginput task di web
    - sistem menyimpan task ke database
    - HR membuka task di web
    - HR menekan tombol mikrofon dan memberikan instruksi lisan
    - sistem mengkonversi suara menjadi text kemudian mengirim text ke webhook n8n
    - n8n memproses pola kata kunci
    - n8n mengeksekusi query sql secara otomatis ke database
    - sistem menerima response dan merender grafik/tabel

2. fitur bottleneck tracking otomatis (cron job - schedule trigger jam 08:00)
    - n8n memindai database (cek task in progress)
    - ada task yang melewati deadline?
        Jika tidak ada:
        - Selesai
        Jika ada:
        - apakah telat lebih dari 3 hari?
            Jika tidak:
            - n8n mengirim pesan pengingat via telegram
            Jika iya:
            - n8n memicu html-to-pdf untuk membuat surat teguran
            - n8n akan mengirimkan surat ke email yang bersangkutan
            - sistem menyimpan status log pengiriman ke database
            - Selesai

# Implementasi Voice Command (Laravel sebagai proxy ke n8n)

Alur teknis yang diimplementasikan:

```
[Browser] Web Speech API -> transcript
    -> fetch POST /voice-query (session + CSRF Laravel)
[Laravel] VoiceQueryController@store
    -> Http::post(N8N_VOICE_WEBHOOK_URL, { transcript, user_id, role, department })
    -> simpan audit trail ke voice_query_logs
    -> balas JSON ke browser
[Browser] render ulang tabel/Chart.js dari hasil JSON
```

Alasan memilih Laravel sebagai proxy (bukan browser memanggil webhook n8n secara langsung):
tidak perlu setting CORS di n8n, webhook tidak terekspos ke publik, dan audit log
`voice_query_logs` konsisten tercatat dari satu tempat terpusat.

**Kontrak request** (Laravel -> n8n webhook):
```json
{
  "transcript": "tampilkan tugas overdue minggu ini",
  "user_id": 1,
  "role": "director",
  "department": "Direksi"
}
```

**Kontrak response yang diharapkan** (n8n -> Laravel):
```json
{
  "parsed_intent": "overdue_this_week",
  "query_params": { "period": "this_week" },
  "results": [
    { "task_code": "PRJ-2026-001", "title": "Contoh tugas", "status": "overdue" }
  ]
}
```
`result_count` dihitung otomatis oleh Laravel dari panjang array `results` sebelum disimpan ke `voice_query_logs`.

**Catatan penting soal webhook n8n:**
URL `http://localhost:5678/webhook-test/hr-voice-report` adalah *Test Webhook URL* —
hanya aktif satu kali setiap kali tombol **"Listen for test event"** ditekan di editor
workflow n8n. Untuk pemakaian normal/berkelanjutan, **Activate** workflow-nya di n8n,
lalu ganti nilai `N8N_VOICE_WEBHOOK_URL` di `.env` ke Production URL
(`http://localhost:5678/webhook/hr-voice-report`, tanpa `-test`).

**Akses fitur**: hanya role `director` dan `hr_hod` yang dapat memanggil `/voice-query`
(middleware `role:director,hr_hod`), sesuai konteks fitur ini untuk pimpinan/HR.