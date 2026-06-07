# E. PENGUJIAN PENETRATION TESTING

---

## Scope & Target

- **URL Target**: http://tubeste.test
- **Tools**: Burp Suite Community, OWASP ZAP, Postman
- **Metode**: Black-box & Grey-box testing

---

## 1. Payment Manipulation Testing (Burp Suite)

**Langkah:**
1. Buka Burp Suite → Proxy → Intercept ON
2. Login sebagai Distributor (dis01 / P@ssw0rd123!)
3. Isi form pembayaran kontrak DK01 → Submit
4. Di Burp Intercept, tangkap POST ke `/controllers/payment_process.php`
5. Ubah `amount=425000000` menjadi `amount=1`
6. Forward request

**Request Asli:**
```
POST /controllers/payment_process.php HTTP/1.1
csrf_token=abc&contract_id=1&amount=425000000&payment_method=transfer
```

**Request Dimanipulasi:**
```
amount=1
```

**Hasil Diharapkan:**
```json
{"error": "Nominal pembayaran tidak valid (maks 50%: Rp 425.000.000)"}
```
HTTP 400 + Audit log: PAYMENT_AMOUNT_TAMPER / failure

---

## 2. Business Logic Flaws Testing

### Test A: Bayar Kontrak Draft

1. Di DB: `UPDATE contracts SET status='draft' WHERE id=1`
2. Akses: `GET /views/payments/form.php?contract_id=1`

**Hasil:** Redirect + flash error "Kontrak belum aktif"

### Test B: Double Payment (Postman)

Kirim 2x request POST identik dengan `idempotency_key` sama.

**Request ke-2 Hasil:**
```json
{"error": "Pembayaran sudah pernah diproses (duplicate request)"}
```

---

## 3. IDOR Testing

### Test: Supplier Akses Kontrak Lain

1. Login sebagai `sup01` (DK01)
2. Akses: `GET /views/contracts/show.php?id=2` (DK02 milik SUP02)

**Hasil:** HTTP 403, Audit log: VIEW_CONTRACT / failure / IDOR_OR_NOT_FOUND

### Fuzzing dengan Burp Intruder

Target: `GET /views/contracts/show.php?id=§1§`
Payload: Numbers 1-20

Expected: hanya id=1 return HTTP 200, sisanya 403.

---

## 4. SSRF Testing

Jika ada fitur callback URL:
```
callback_url: http://localhost/admin
callback_url: http://192.168.1.1/
callback_url: http://169.254.169.254/meta-data/
```

**Hasil:** `Security::validateUrl()` → false → blocked

---

## 5. XSS Testing

### Stored XSS (Admin form):
```
title: <script>alert('XSS')</script>
```
**Hasil:** Output di-encode → `&lt;script&gt;alert...&lt;/script&gt;`

### Reflected XSS:
```
GET /views/contracts/index.php?search=<img src=x onerror=alert(1)>
```
**Hasil:** Tidak ada eksekusi (JS filter pakai textContent, bukan innerHTML)

### OWASP ZAP:
Active Scan → Alert tab → verifikasi CSP header di semua response.

---

## 6. SQL Injection Testing

### Manual via Login Form (Burp):

Payload di `username`:
```
' OR '1'='1
' OR 1=1--
admin'--
' UNION SELECT 1,table_name,3 FROM information_schema.tables--
```

**Hasil:** Login gagal, tidak ada SQL error exposed.
Karena 100% Prepared Statement + `PDO::ATTR_EMULATE_PREPARES=false`

### OWASP ZAP Automated Scan:

Active Scan → SQL Injection → Expected: 0 findings.

---

## 7. Authentication & Session Testing

### Brute Force (Burp Intruder):

POST /login.php dengan password berbeda-beda.
- Request 1-5: error "Username atau password salah"
- Request 6+: "Terlalu banyak percobaan. Coba lagi dalam 15 menit"

### Session Fixation:

Session ID sebelum login HARUS BERBEDA setelah login.
(`session_regenerate_id(true)` di `SessionManager::setUser()`)

### Session Timeout:

Tunggu 31 menit atau set `_last_activity` ke masa lalu.
Refresh → Redirect ke `/login.php?err=timeout`

### Session Hijacking:

Coba `document.cookie` di console browser.
**Hasil:** Cookie tidak tersedia (HttpOnly=true)

---

## 8. File Upload Security Testing

### Upload PHP Shell:

Upload file `shell.php` / `shell.php.jpg` / `shell.phtml`
**Hasil:** Blocked oleh ekstensi + MIME type check (finfo)

### MIME Bypass via Burp:

Ubah `Content-Type: application/pdf` untuk file PHP.
**Hasil:** Server cek `finfo_file()` dari konten → blocked

### Path Traversal Filename:
```
filename: ../../config/database.php
```
**Hasil:** `basename()` menghapus direktori, kemudian di-rename acak.

### Direct URL File Access:
```
GET /private/uploads/1/abc123.pdf
```
**Hasil:** HTTP 403 (.htaccess deny all)

---

## 9. API Security Testing (Postman)

### Test Unauthenticated:
```
GET /views/contracts/index.php (tanpa session)
Expected: Redirect ke /login.php
```

### Test CSRF Missing:
```
POST /controllers/payment_process.php
Body: contract_id=1&amount=100000 (tanpa csrf_token)
Expected: HTTP 403 "Invalid CSRF token"
```

### Test Rate Limiting:
```
POST /login.php x6 dengan password salah
Expected: Response ke-6 = lockout message
```

---

## 10. Cryptography Testing

### Verifikasi bcrypt di DB:
```sql
SELECT LEFT(password_hash, 7) FROM users LIMIT 1;
-- Expected: $2y$12$ (bcrypt cost=12)
-- BUKAN: 5f4dcc3b (MD5) atau sha1 hash
```

### Cookie Security (Browser DevTools):
- `HttpOnly: true`
- `SameSite: Strict`
- `Secure: true` (jika HTTPS)

### TLS Check (produksi):
```bash
testssl.sh https://contractmgmt.id
# Target: TLS 1.2+, no weak ciphers, HSTS enabled
```
