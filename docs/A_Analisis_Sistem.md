# A. ANALISIS SISTEM
## Manajemen Kontrak Supplier & Distributor

---

## 1. Identifikasi Kebutuhan Sistem

### Kebutuhan Fungsional

| Kode | Kebutuhan | Prioritas |
|------|-----------|-----------|
| F-01 | Sistem login dengan autentikasi username/password | Tinggi |
| F-02 | Role-based access: Admin, Supplier, Distributor | Tinggi |
| F-03 | Admin dapat melihat semua 15 kontrak (DK01–DK15) | Tinggi |
| F-04 | Supplier hanya melihat kontrak miliknya sendiri | Tinggi |
| F-05 | Distributor hanya melihat kontrak miliknya sendiri | Tinggi |
| F-06 | Upload dokumen kontrak (PDF/gambar) oleh Admin atau Supplier | Sedang |
| F-07 | Download dokumen kontrak oleh pihak yang terafiliasi | Sedang |
| F-08 | Pembayaran kontrak oleh Distributor | Sedang |
| F-09 | Verifikasi pembayaran oleh Admin | Sedang |
| F-10 | Audit log seluruh aktivitas sistem | Tinggi |
| F-11 | Dashboard statistik sesuai peran | Rendah |

### Kebutuhan Non-Fungsional (Keamanan)

| Kode | Kebutuhan | Referensi |
|------|-----------|-----------|
| NF-01 | Password di-hash menggunakan bcrypt (cost=12) | OWASP A02 |
| NF-02 | Semua query menggunakan Prepared Statement | OWASP A03 |
| NF-03 | Validasi input server-side untuk semua form | OWASP A03 |
| NF-04 | CSRF token pada setiap form POST | OWASP A01 |
| NF-05 | Dokumen kontrak tidak dapat diakses via URL publik | OWASP A01 |
| NF-06 | Session timeout 30 menit inaktivitas | OWASP A07 |
| NF-07 | Rate limiting: 5 kali salah login = lockout 15 menit | OWASP A07 |
| NF-08 | Validasi MIME type file upload di server | OWASP A04 |
| NF-09 | Content Security Policy (CSP) header | OWASP A05 |
| NF-10 | Audit log setiap akses kontrak dan pembayaran | OWASP A09 |

---

## 2. Use Case Diagram (Tekstual)

```
┌─────────────────────────────────────────────────────────────┐
│                    SISTEM KONTRAK                           │
│                                                             │
│  ┌──────────┐    ┌──────────────────────────────────────┐  │
│  │          │───▶│ UC-01: Login                         │  │
│  │          │    └──────────────────────────────────────┘  │
│  │          │    ┌──────────────────────────────────────┐  │
│  │  ADMIN   │───▶│ UC-02: Lihat Semua Kontrak (DK01-15) │  │
│  │          │    └──────────────────────────────────────┘  │
│  │          │    ┌──────────────────────────────────────┐  │
│  │          │───▶│ UC-03: Upload Dokumen Kontrak        │  │
│  │          │    └──────────────────────────────────────┘  │
│  │          │    ┌──────────────────────────────────────┐  │
│  │          │───▶│ UC-04: Verifikasi Pembayaran         │  │
│  └──────────┘    └──────────────────────────────────────┘  │
│                                                             │
│  ┌──────────┐    ┌──────────────────────────────────────┐  │
│  │          │───▶│ UC-01: Login                         │  │
│  │ SUPPLIER │    └──────────────────────────────────────┘  │
│  │ (x15)   │    ┌──────────────────────────────────────┐  │
│  │          │───▶│ UC-05: Lihat Kontrak Sendiri         │  │
│  │          │    └──────────────────────────────────────┘  │
│  │          │    ┌──────────────────────────────────────┐  │
│  │          │───▶│ UC-06: Upload Dokumen (kontrak milik)│  │
│  └──────────┘    └──────────────────────────────────────┘  │
│                                                             │
│  ┌──────────┐    ┌──────────────────────────────────────┐  │
│  │DISTRIBUT.│───▶│ UC-01: Login                         │  │
│  │ (x15)   │    └──────────────────────────────────────┘  │
│  │          │    ┌──────────────────────────────────────┐  │
│  │          │───▶│ UC-07: Lihat Kontrak Sendiri         │  │
│  │          │    └──────────────────────────────────────┘  │
│  │          │    ┌──────────────────────────────────────┐  │
│  │          │───▶│ UC-08: Download Dokumen              │  │
│  │          │    └──────────────────────────────────────┘  │
│  │          │    ┌──────────────────────────────────────┐  │
│  │          │───▶│ UC-09: Bayar Kontrak                 │  │
│  └──────────┘    └──────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────┘
```

---

## 3. Activity Diagram — Proses Login

```
[Mulai]
   │
   ▼
[User buka halaman login]
   │
   ▼
[Masukkan username & password]
   │
   ▼
[Sistem cek rate limit (IP)]
   │
   ├── [Melebihi limit] ──▶ [Tampilkan pesan lockout] ──▶ [Selesai]
   │
   ▼
[Cari user di database]
   │
   ├── [Tidak ditemukan / password salah]
   │      │
   │      ▼
   │   [Increment failed_attempts]
   │      │
   │      ├── [>= 5 kali] ──▶ [Lock akun 15 menit]
   │      ▼
   │   [Tampilkan error] ──▶ [Selesai]
   │
   ▼
[Verifikasi bcrypt hash]
   │
   ├── [Tidak cocok] ──▶ (lihat atas)
   │
   ▼
[Reset failed_attempts]
   │
   ▼
[Buat session baru (regenerate ID)]
   │
   ▼
[Simpan user info ke session]
   │
   ▼
[Catat LOGIN ke audit_log]
   │
   ▼
[Redirect ke Dashboard]
   │
   ▼
[Selesai]
```

---

## 4. Activity Diagram — Akses Kontrak

```
[Mulai]
   │
   ▼
[User request halaman kontrak]
   │
   ▼
[Cek session aktif?]
   │
   ├── [Tidak] ──▶ [Redirect ke Login]
   │
   ▼
[Ambil role & ID dari session]
   │
   ▼
[Query kontrak dengan filter role]
   │
   ├── [Admin] ──▶ SELECT semua kontrak
   ├── [Supplier] ──▶ SELECT WHERE supplier_id = session.supplier_id
   └── [Distributor] ──▶ SELECT WHERE distributor_id = session.distributor_id
   │
   ▼
[Tampilkan hasil]
   │
   ▼
[Catat VIEW_CONTRACT ke audit_log]
   │
   ▼
[Selesai]
```

---

## 5. Sequence Diagram — Upload Dokumen

```
Browser          login.php      ContractController    Database     FileSystem
   │                │                  │                 │              │
   │──POST /upload──▶│                  │                 │              │
   │                │──verifyCsrf()────▶│                 │              │
   │                │                  │──checkOwnership─▶│              │
   │                │                  │◀──contract data──│              │
   │                │                  │                  │              │
   │                │                  │──validateFile()  │              │
   │                │                  │  (mime, ext, size│              │
   │                │                  │──renameFile()    │              │
   │                │                  │──move_uploaded──▶│              │
   │                │                  │  _file()         │──save file──▶│
   │                │                  │──hash_file()     │              │
   │                │                  │──INSERT file_────▶│              │
   │                │                  │  uploads         │              │
   │                │                  │──AuditLog.write()▶│              │
   │◀──{success:true}│◀─────────────────│                  │              │
```

---

## 6. Sequence Diagram — Pembayaran

```
Browser        PaymentController    Database
   │                 │                 │
   │──POST payment───▶│                 │
   │                 │──verifyCsrf()   │
   │                 │──getContract()──▶│
   │                 │◀──contract data──│
   │                 │                 │
   │                 │ [status !== active] ──▶ 400 Error
   │                 │                 │
   │                 │──validateAmount()│  ← Validasi di SERVER
   │                 │  (max 50% value) │
   │                 │                 │
   │                 │──checkIdempotency▶│  ← Anti duplikat
   │                 │◀──exists? false──│
   │                 │                 │
   │                 │──INSERT payment──▶│
   │                 │──AuditLog.write──▶│
   │◀──{success,code}│                  │
```

---

## 7. Data Flow Diagram (DFD) Level 0

```
                    ┌─────────────────────┐
 SUPPLIER  ─────────│                     │──────── ADMIN
 DISTRIBUTOR ───────│   SISTEM KONTRAK    │──────── AUDIT REPORTS
                    │                     │
                    └─────────────────────┘
                             │
                             ▼
                    ┌─────────────────────┐
                    │      DATABASE       │
                    │  (MySQL/MariaDB)    │
                    └─────────────────────┘
```

## DFD Level 1

```
  [Supplier/Distributor]──login──▶[1.0 Autentikasi]──session──▶[Session Store]
                                          │
                                          ▼
  [Supplier] ──────────────────▶[2.0 Manajemen Kontrak]◀──────── [Admin]
  [Distributor] ───────────────▶         │
                                   ┌─────┴─────┐
                                   ▼           ▼
                           [3.0 Upload]  [4.0 Download]
                           [Dokumen]     [Dokumen]
                                │              │
                                ▼              ▼
                        [File Storage]   [File Storage]
                        (private/)       (private/)

  [Distributor] ──────────────▶[5.0 Pembayaran]──▶[DB: payments]
  [Admin] ─────────────────────▶[6.0 Verifikasi]──▶[DB: payments]

  [Semua aksi] ──────────────▶[7.0 Audit Log]──▶[DB: audit_logs]
```

---

## 8. Threat Modeling (STRIDE)

| Ancaman | Komponen | Deskripsi | Mitigasi |
|---------|----------|-----------|----------|
| **Spoofing** | Login | Penyerang berpura-pura sebagai user lain | bcrypt password, rate limiting, session fingerprinting |
| **Tampering** | Payment Form | Manipulasi nominal pembayaran via Burp Suite | Validasi amount di server dari DB, bukan dari POST |
| **Repudiation** | Semua aksi | User menyangkal telah melakukan aksi | Audit log komprehensif di `audit_logs` |
| **Info Disclosure** | File Upload | Akses langsung file via URL | `.htaccess` deny all, download via PHP controller |
| **Info Disclosure** | Kontrak | Supplier melihat kontrak supplier lain (IDOR) | Filter query berdasarkan session role & ID |
| **Denial of Service** | Login | Brute force | Rate limiting + account lockout |
| **Elevation of Privilege** | RBAC | Distributor mengakses fitur admin | `SessionManager::requireRole()` di setiap endpoint |
| **SSRF** | URL Input | Request ke internal network | URL validation + allowlist domain + blocklist private IP |
| **SQL Injection** | Semua DB query | Injeksi SQL via input form | 100% Prepared Statement + PDO::ATTR_EMULATE_PREPARES=false |
| **XSS** | Output | Injeksi script di tampilan | `htmlspecialchars()` di semua output, CSP header |
