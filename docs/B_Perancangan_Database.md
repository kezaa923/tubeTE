# B. PERANCANGAN DATABASE

---

## 1. ERD (Entity Relationship Diagram) — Tekstual

```
┌──────────────┐       ┌──────────────┐
│    roles     │       │    users     │
├──────────────┤       ├──────────────┤
│ PK id        │◀──────│ FK role_id   │
│    name      │  N:1  │ PK id        │
│    description│       │    username  │
└──────────────┘       │    email     │
                       │    password_hash│
                       │    full_name │
                       │    is_active │
                       │    failed_attempts│
                       │    locked_until│
                       │    last_login │
                       └──────┬───────┘
                              │ 1:1
              ┌───────────────┼───────────────┐
              ▼               │               ▼
       ┌─────────────┐        │       ┌──────────────────┐
       │  suppliers  │        │       │   distributors   │
       ├─────────────┤        │       ├──────────────────┤
       │ PK id       │        │       │ PK id            │
       │ FK user_id  │        │       │ FK user_id       │
       │ supplier_code│       │       │ distributor_code  │
       │ company_name│        │       │ company_name     │
       │ address     │        │       │ address          │
       │ phone       │        │       │ phone            │
       │ npwp        │        │       │ npwp             │
       │ bank_account│        │       │ bank_account     │
       └──────┬──────┘        │       └────────┬─────────┘
              │ 1:N           │                │ 1:N
              │               │                │
              └───────▶┌──────┴──────┐◀────────┘
                        │  contracts  │
                        ├─────────────┤
                        │ PK id       │
                        │ contract_number│
                        │ FK supplier_id│
                        │ FK distributor_id│
                        │ FK created_by│
                        │ title       │
                        │ description │
                        │ value       │
                        │ start_date  │
                        │ end_date    │
                        │ status      │
                        │ signed_at   │
                        └──────┬──────┘
                               │ 1:N
                 ┌─────────────┼──────────────┐
                 ▼             │              ▼
          ┌────────────┐       │       ┌─────────────┐
          │file_uploads│       │       │  payments   │
          ├────────────┤       │       ├─────────────┤
          │ PK id      │       │       │ PK id       │
          │ FK contract_id│    │       │ FK contract_id│
          │ FK uploaded_by│    │       │ FK paid_by  │
          │ original_name│     │       │ FK verified_by│
          │ stored_name│       │       │ payment_code│
          │ file_path  │       │       │ amount      │
          │ mime_type  │       │       │ payment_method│
          │ file_size  │       │       │ reference_no│
          │ checksum_sha256│   │       │ status      │
          └────────────┘       │       │ paid_at     │
                               │       │ idempotency_key│
                               │       └─────────────┘
                               │
              ┌────────────────┴──────────────────┐
              ▼                                   ▼
       ┌────────────┐                    ┌──────────────┐
       │  sessions  │                    │  audit_logs  │
       ├────────────┤                    ├──────────────┤
       │ PK id (str)│                    │ PK id (BIGINT)│
       │ FK user_id │                    │ FK user_id   │
       │ ip_address │                    │ action       │
       │ user_agent │                    │ module       │
       │ payload    │                    │ target_id    │
       │ last_activity│                  │ ip_address   │
       └────────────┘                    │ status       │
                                         │ detail (JSON)│
                                         └──────────────┘
```

---

## 2. Relasi Antar Tabel

| Tabel Induk | Tabel Anak | Relasi | FK |
|-------------|-----------|--------|-----|
| roles | users | 1:N | users.role_id → roles.id |
| users | suppliers | 1:1 | suppliers.user_id → users.id |
| users | distributors | 1:1 | distributors.user_id → users.id |
| users | contracts | 1:N (created_by) | contracts.created_by → users.id |
| suppliers | contracts | 1:N | contracts.supplier_id → suppliers.id |
| distributors | contracts | 1:N | contracts.distributor_id → distributors.id |
| contracts | file_uploads | 1:N | file_uploads.contract_id → contracts.id |
| contracts | payments | 1:N | payments.contract_id → contracts.id |
| users | payments | 1:N (paid_by) | payments.paid_by → users.id |
| users | payments | 1:N (verified_by) | payments.verified_by → users.id |
| users | sessions | 1:N | sessions.user_id → users.id |
| users | audit_logs | 1:N | audit_logs.user_id → users.id |

---

## 3. Normalisasi Database

### 1NF (First Normal Form)
- Semua tabel memiliki kolom atomik (tidak ada repeating group)
- Setiap tabel memiliki Primary Key unik
- Tidak ada multi-value attribute

### 2NF (Second Normal Form)
- Semua kolom bergantung penuh pada Primary Key
- Tidak ada partial dependency
- Contoh: `company_name` dipindah ke tabel `suppliers`/`distributors`, tidak di tabel `contracts`

### 3NF (Third Normal Form)
- Tidak ada transitive dependency
- `role_name` dipisah ke tabel `roles`, bukan disimpan langsung di `users`
- `supplier_code` di tabel `suppliers`, bukan duplikasi di `contracts`

---

## 4. Struktur Tabel Lengkap

### Tabel: roles
| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id | TINYINT UNSIGNED PK | Auto increment |
| name | VARCHAR(20) UNIQUE | admin, supplier, distributor |
| description | VARCHAR(100) | Deskripsi peran |
| created_at | TIMESTAMP | Waktu dibuat |

### Tabel: users
| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id | INT UNSIGNED PK | Auto increment |
| role_id | TINYINT FK | → roles.id |
| username | VARCHAR(50) UNIQUE | Username login |
| email | VARCHAR(100) UNIQUE | Email unik |
| password_hash | VARCHAR(255) | bcrypt hash cost=12 |
| full_name | VARCHAR(100) | Nama lengkap |
| is_active | TINYINT(1) | 1=aktif, 0=nonaktif |
| failed_attempts | TINYINT | Hitungan gagal login |
| locked_until | DATETIME | Waktu lockout |
| last_login | DATETIME | Login terakhir |

### Tabel: suppliers
| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id | INT UNSIGNED PK | |
| user_id | INT UNSIGNED FK UNIQUE | → users.id, 1:1 |
| supplier_code | VARCHAR(10) UNIQUE | SUP01..SUP15 |
| company_name | VARCHAR(150) | Nama perusahaan |
| address | TEXT | Alamat |
| phone | VARCHAR(20) | Telepon |
| npwp | VARCHAR(25) | NPWP |
| bank_account | VARCHAR(30) | Rekening bank |

### Tabel: distributors
| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id | INT UNSIGNED PK | |
| user_id | INT UNSIGNED FK UNIQUE | → users.id, 1:1 |
| distributor_code | VARCHAR(10) UNIQUE | DIS01..DIS15 |
| company_name | VARCHAR(150) | |
| address | TEXT | |
| phone | VARCHAR(20) | |
| npwp | VARCHAR(25) | |
| bank_account | VARCHAR(30) | |

### Tabel: contracts
| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id | INT UNSIGNED PK | |
| contract_number | VARCHAR(10) UNIQUE | DK01..DK15 |
| supplier_id | INT UNSIGNED FK | → suppliers.id |
| distributor_id | INT UNSIGNED FK | → distributors.id |
| created_by | INT UNSIGNED FK | → users.id |
| title | VARCHAR(200) | Judul kontrak |
| description | TEXT | Deskripsi |
| value | DECIMAL(18,2) | Nilai kontrak Rupiah |
| start_date | DATE | Tanggal mulai |
| end_date | DATE | Tanggal selesai |
| status | ENUM | draft/active/completed/terminated |
| signed_at | DATETIME | Waktu penandatanganan |

### Tabel: file_uploads
| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id | INT UNSIGNED PK | |
| contract_id | INT UNSIGNED FK | → contracts.id |
| uploaded_by | INT UNSIGNED FK | → users.id |
| original_name | VARCHAR(255) | Nama file asli |
| stored_name | VARCHAR(255) | Nama acak di server |
| file_path | VARCHAR(500) | Path relatif dari private/ |
| mime_type | VARCHAR(100) | MIME type real |
| file_size | INT UNSIGNED | Ukuran bytes |
| checksum_sha256 | VARCHAR(64) | Hash integritas |
| is_active | TINYINT(1) | Soft delete |

### Tabel: payments
| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id | INT UNSIGNED PK | |
| contract_id | INT UNSIGNED FK | → contracts.id |
| paid_by | INT UNSIGNED FK | → users.id |
| payment_code | VARCHAR(20) UNIQUE | PAY-xxxxxxxx |
| amount | DECIMAL(18,2) | Nominal pembayaran |
| payment_method | ENUM | transfer/virtual_account/e_wallet |
| reference_no | VARCHAR(100) | Nomor referensi bank |
| status | ENUM | pending/verified/rejected |
| paid_at | DATETIME | Waktu pembayaran |
| verified_at | DATETIME | Waktu verifikasi |
| verified_by | INT UNSIGNED FK | → users.id |
| idempotency_key | VARCHAR(64) UNIQUE | Anti double payment |

### Tabel: sessions
| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id | VARCHAR(128) PK | Session ID PHP |
| user_id | INT UNSIGNED FK | → users.id |
| ip_address | VARCHAR(45) | IP user |
| user_agent | VARCHAR(300) | Browser info |
| payload | TEXT | Data session terenkripsi |
| last_activity | INT UNSIGNED | Unix timestamp |

### Tabel: audit_logs
| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id | BIGINT UNSIGNED PK | Auto increment |
| user_id | INT UNSIGNED FK NULL | → users.id |
| action | VARCHAR(100) | LOGIN, VIEW_CONTRACT, dll |
| module | VARCHAR(50) | auth, contract, file, payment |
| target_id | INT UNSIGNED NULL | ID record yang diakses |
| ip_address | VARCHAR(45) | IP address |
| user_agent | VARCHAR(300) | Browser info |
| request_uri | VARCHAR(500) | URI yang diakses |
| status | ENUM | success/failure/warning |
| detail | TEXT | JSON detail tambahan |

---

## 5. Mapping Kontrak DK01–DK15

| Kontrak | Supplier | Distributor | Nilai (Rp) |
|---------|----------|-------------|-----------|
| DK01 | SUP01 - PT Maju Bersama Sejahtera | DIS01 - PT Distribusi Nusantara Satu | 850.000.000 |
| DK02 | SUP02 - CV Karya Abadi Nusantara | DIS02 - CV Makmur Jaya Distribusi | 1.200.000.000 |
| DK03 | SUP03 - PT Sumber Makmur Indonesia | DIS03 - PT Nusantara Retail Group | 650.000.000 |
| DK04 | SUP04 - UD Mandiri Jaya Perkasa | DIS04 - UD Prima Distribusi | 480.000.000 |
| DK05 | SUP05 - PT Anugrah Teknologi | DIS05 - PT Quantum Logistik | 920.000.000 |
| DK06 | SUP06 - CV Berkah Usaha Bersama | DIS06 - CV Rajawali Distribusi | 320.000.000 |
| DK07 | SUP07 - PT Citra Digital Solusi | DIS07 - PT Sahabat Niaga Bersama | 750.000.000 |
| DK08 | SUP08 - UD Delta Perdagangan | DIS08 - UD Tekad Maju Distribusi | 1.100.000.000 |
| DK09 | SUP09 - PT Ekasari Multi Niaga | DIS09 - PT Usaha Mitra Prima | 590.000.000 |
| DK10 | SUP10 - CV Fajar Utama Abadi | DIS10 - CV Visi Distribusi Utama | 1.450.000.000 |
| DK11 | SUP11 - PT Global Mitra Sentosa | DIS11 - PT Wahana Distribusi Nusantara | 430.000.000 |
| DK12 | SUP12 - UD Hikmah Perdana | DIS12 - UD Xindo Distribusi Mandiri | 670.000.000 |
| DK13 | SUP13 - PT Inovasi Teknindo | DIS13 - PT Yudha Sakti Distribusi | 980.000.000 |
| DK14 | SUP14 - CV Jaya Makmur Sejati | DIS14 - CV Zahra Mitra Distribusi | 540.000.000 |
| DK15 | SUP15 - PT Karya Cipta Mandiri | DIS15 - PT Artha Niaga Distribusi | 1.300.000.000 |
