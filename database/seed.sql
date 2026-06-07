    -- ============================================================
    -- SEED DATA - Manajemen Kontrak Supplier & Distributor
    -- Jalankan setelah schema.sql
    -- ============================================================

    USE `contract_mgmt`;

    -- ============================================================
    -- ROLES
    -- ============================================================
    INSERT INTO `roles` (`id`, `name`, `description`) VALUES
    (1, 'admin',       'Administrator sistem, akses penuh'),
    (2, 'supplier',    'Supplier/pemasok, akses kontrak milik sendiri'),
    (3, 'distributor', 'Distributor, akses kontrak milik sendiri');

    -- ============================================================
    -- USERS (password semua: P@ssw0rd123!)
    -- Hash: bcrypt cost 10 (untuk kompatibilitas luas)
    -- Test hash dengan: password_verify('P@ssw0rd123!', hash)
    -- ============================================================
    INSERT INTO `users` (`id`, `role_id`, `username`, `email`, `password_hash`, `full_name`, `is_active`) VALUES
    -- Admin (password: P@ssw0rd123!)
    (1,  1, 'admin',    'admin@contractmgmt.id',
    '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Administrator Sistem', 1),
    

    -- Suppliers (user_id 2..16) - password: P@ssw0rd123!
    (2,  2, 'sup01', 'sup01@contractmgmt.id', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Ahmad Fauzi',         1),
    (3,  2, 'sup02', 'sup02@contractmgmt.id', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Budi Santoso',        1),
    (4,  2, 'sup03', 'sup03@contractmgmt.id', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Cahya Dewi',          1),
    (5,  2, 'sup04', 'sup04@contractmgmt.id', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Dedi Kurniawan',      1),
    (6,  2, 'sup05', 'sup05@contractmgmt.id', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Eka Pratiwi',         1),
    (7,  2, 'sup06', 'sup06@contractmgmt.id', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Fajar Hidayat',       1),
    (8,  2, 'sup07', 'sup07@contractmgmt.id', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Gita Rahayu',         1),
    (9,  2, 'sup08', 'sup08@contractmgmt.id', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Hendra Wijaya',       1),
    (10, 2, 'sup09', 'sup09@contractmgmt.id', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Indah Permata',       1),
    (11, 2, 'sup10', 'sup10@contractmgmt.id', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Joko Susilo',         1),
    (12, 2, 'sup11', 'sup11@contractmgmt.id', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Kartika Sari',        1),
    (13, 2, 'sup12', 'sup12@contractmgmt.id', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Luthfi Akbar',        1),
    (14, 2, 'sup13', 'sup13@contractmgmt.id', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Mega Wulandari',      1),
    (15, 2, 'sup14', 'sup14@contractmgmt.id', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Nanda Putra',         1),
    (16, 2, 'sup15', 'sup15@contractmgmt.id', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Oktavia Lestari',     1),

    -- Distributors (user_id 17..31) - password: P@ssw0rd123!
    (17, 3, 'dis01', 'dis01@contractmgmt.id', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Putra Mandiri',       1),
    (18, 3, 'dis02', 'dis02@contractmgmt.id', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Qori Amelia',         1),
    (19, 3, 'dis03', 'dis03@contractmgmt.id', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Rudi Hermawan',       1),
    (20, 3, 'dis04', 'dis04@contractmgmt.id', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Sari Indriati',       1),
    (21, 3, 'dis05', 'dis05@contractmgmt.id', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Teguh Prabowo',       1),
    (22, 3, 'dis06', 'dis06@contractmgmt.id', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Ulfah Nurdiana',      1),
    (23, 3, 'dis07', 'dis07@contractmgmt.id', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Vina Oktaviani',      1),
    (24, 3, 'dis08', 'dis08@contractmgmt.id', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Wahyu Setiawan',      1),
    (25, 3, 'dis09', 'dis09@contractmgmt.id', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Xena Pratama',        1),
    (26, 3, 'dis10', 'dis10@contractmgmt.id', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Yudi Fitriyanto',     1),
    (27, 3, 'dis11', 'dis11@contractmgmt.id', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Zahra Kusuma',        1),
    (28, 3, 'dis12', 'dis12@contractmgmt.id', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Ardi Nugroho',        1),
    (29, 3, 'dis13', 'dis13@contractmgmt.id', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Bella Safitri',       1),
    (30, 3, 'dis14', 'dis14@contractmgmt.id', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Candra Darmawan',     1),
    (31, 3, 'dis15', 'dis15@contractmgmt.id', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Diana Anggraini',     1);

    -- ============================================================
    -- SUPPLIERS (supplier_id 1..15 => user_id 2..16)
    -- ============================================================
    INSERT INTO `suppliers` (`id`, `user_id`, `supplier_code`, `company_name`, `address`, `phone`, `npwp`, `bank_account`) VALUES
    (1,  2,  'SUP01', 'PT Maju Bersama Sejahtera',   'Jl. Sudirman No.1, Jakarta Pusat',    '021-5550001', '01.234.567.8-901.000', 'BCA-1234567801'),
    (2,  3,  'SUP02', 'CV Karya Abadi Nusantara',    'Jl. Gatot Subroto No.2, Jakarta Sel', '021-5550002', '01.234.567.8-902.000', 'BNI-1234567802'),
    (3,  4,  'SUP03', 'PT Sumber Makmur Indonesia',  'Jl. Pemuda No.3, Surabaya',           '031-5550003', '01.234.567.8-903.000', 'BRI-1234567803'),
    (4,  5,  'SUP04', 'UD Mandiri Jaya Perkasa',     'Jl. Diponegoro No.4, Bandung',        '022-5550004', '01.234.567.8-904.000', 'Mandiri-1234567804'),
    (5,  6,  'SUP05', 'PT Anugrah Teknologi',        'Jl. Ahmad Yani No.5, Medan',          '061-5550005', '01.234.567.8-905.000', 'BCA-1234567805'),
    (6,  7,  'SUP06', 'CV Berkah Usaha Bersama',     'Jl. Malioboro No.6, Yogyakarta',      '0274-555006', '01.234.567.8-906.000', 'BNI-1234567806'),
    (7,  8,  'SUP07', 'PT Citra Digital Solusi',     'Jl. Pahlawan No.7, Semarang',         '024-5550007', '01.234.567.8-907.000', 'BRI-1234567807'),
    (8,  9,  'SUP08', 'UD Delta Perdagangan',        'Jl. Asia Afrika No.8, Bandung',       '022-5550008', '01.234.567.8-908.000', 'Mandiri-1234567808'),
    (9,  10, 'SUP09', 'PT Ekasari Multi Niaga',      'Jl. Veteran No.9, Makassar',          '0411-555009', '01.234.567.8-909.000', 'BCA-1234567809'),
    (10, 11, 'SUP10', 'CV Fajar Utama Abadi',        'Jl. Raya Darmo No.10, Surabaya',      '031-5550010', '01.234.567.8-910.000', 'BNI-1234567810'),
    (11, 12, 'SUP11', 'PT Global Mitra Sentosa',     'Jl. Khatib Sulaiman No.11, Padang',   '0751-555011', '01.234.567.8-911.000', 'BRI-1234567811'),
    (12, 13, 'SUP12', 'UD Hikmah Perdana',           'Jl. Gubernur Suryo No.12, Surabaya',  '031-5550012', '01.234.567.8-912.000', 'Mandiri-1234567812'),
    (13, 14, 'SUP13', 'PT Inovasi Teknindo',         'Jl. RE Martadinata No.13, Bandung',   '022-5550013', '01.234.567.8-913.000', 'BCA-1234567813'),
    (14, 15, 'SUP14', 'CV Jaya Makmur Sejati',       'Jl. Sam Ratulangi No.14, Manado',     '0431-555014', '01.234.567.8-914.000', 'BNI-1234567814'),
    (15, 16, 'SUP15', 'PT Karya Cipta Mandiri',      'Jl. Hasanuddin No.15, Jakarta Sel',   '021-5550015', '01.234.567.8-915.000', 'BRI-1234567815');

    -- ============================================================
    -- DISTRIBUTORS (distributor_id 1..15 => user_id 17..31)
    -- ============================================================
    INSERT INTO `distributors` (`id`, `user_id`, `distributor_code`, `company_name`, `address`, `phone`, `npwp`, `bank_account`) VALUES
    (1,  17, 'DIS01', 'PT Distribusi Nusantara Satu',   'Jl. Hayam Wuruk No.1, Jakarta Barat',  '021-6660001', '02.345.678.9-001.000', 'BCA-9876543201'),
    (2,  18, 'DIS02', 'CV Makmur Jaya Distribusi',      'Jl. Mangga Besar No.2, Jakarta Barat', '021-6660002', '02.345.678.9-002.000', 'BNI-9876543202'),
    (3,  19, 'DIS03', 'PT Nusantara Retail Group',      'Jl. Urip Sumohardjo No.3, Surabaya',   '031-6660003', '02.345.678.9-003.000', 'BRI-9876543203'),
    (4,  20, 'DIS04', 'UD Prima Distribusi',            'Jl. Kebonjati No.4, Bandung',          '022-6660004', '02.345.678.9-004.000', 'Mandiri-9876543204'),
    (5,  21, 'DIS05', 'PT Quantum Logistik',            'Jl. Sisingamangaraja No.5, Medan',     '061-6660005', '02.345.678.9-005.000', 'BCA-9876543205'),
    (6,  22, 'DIS06', 'CV Rajawali Distribusi',         'Jl. Brigjen Katamso No.6, Yogyakarta', '0274-666006', '02.345.678.9-006.000', 'BNI-9876543206'),
    (7,  23, 'DIS07', 'PT Sahabat Niaga Bersama',       'Jl. Pandanaran No.7, Semarang',        '024-6660007', '02.345.678.9-007.000', 'BRI-9876543207'),
    (8,  24, 'DIS08', 'UD Tekad Maju Distribusi',       'Jl. Lengkong No.8, Bandung',           '022-6660008', '02.345.678.9-008.000', 'Mandiri-9876543208'),
    (9,  25, 'DIS09', 'PT Usaha Mitra Prima',           'Jl. Cokroaminoto No.9, Makassar',      '0411-666009', '02.345.678.9-009.000', 'BCA-9876543209'),
    (10, 26, 'DIS10', 'CV Visi Distribusi Utama',       'Jl. Embong Malang No.10, Surabaya',    '031-6660010', '02.345.678.9-010.000', 'BNI-9876543210'),
    (11, 27, 'DIS11', 'PT Wahana Distribusi Nusantara', 'Jl. Imam Bonjol No.11, Padang',        '0751-666011', '02.345.678.9-011.000', 'BRI-9876543211'),
    (12, 28, 'DIS12', 'UD Xindo Distribusi Mandiri',    'Jl. Pemuda No.12, Surabaya',           '031-6660012', '02.345.678.9-012.000', 'Mandiri-9876543212'),
    (13, 29, 'DIS13', 'PT Yudha Sakti Distribusi',      'Jl. Buahbatu No.13, Bandung',          '022-6660013', '02.345.678.9-013.000', 'BCA-9876543213'),
    (14, 30, 'DIS14', 'CV Zahra Mitra Distribusi',      'Jl. Babe Palar No.14, Manado',         '0431-666014', '02.345.678.9-014.000', 'BNI-9876543214'),
    (15, 31, 'DIS15', 'PT Artha Niaga Distribusi',      'Jl. TB Simatupang No.15, Jakarta Sel', '021-6660015', '02.345.678.9-015.000', 'BRI-9876543215');

    -- ============================================================
    -- CONTRACTS (DK01 .. DK15)
    -- created_by = 1 (admin)
    -- ============================================================
    INSERT INTO `contracts` (`id`, `contract_number`, `supplier_id`, `distributor_id`, `title`, `description`, `value`, `start_date`, `end_date`, `status`, `signed_at`, `created_by`) VALUES
    (1,  'DK01', 1,  1,  'Kontrak Distribusi Elektronik 2025',        'Distribusi produk elektronik wilayah Jakarta',        850000000.00,  '2025-01-01', '2025-12-31', 'active',    '2025-01-01 08:00:00', 1),
    (2,  'DK02', 2,  2,  'Kontrak Distribusi Bahan Bangunan 2025',    'Distribusi material bangunan wilayah Jabodetabek',    1200000000.00, '2025-01-15', '2025-12-31', 'active',    '2025-01-15 09:00:00', 1),
    (3,  'DK03', 3,  3,  'Kontrak Pasokan Sembako 2025',             'Pasokan bahan pokok distribusi Surabaya',             650000000.00,  '2025-02-01', '2025-12-31', 'active',    '2025-02-01 08:30:00', 1),
    (4,  'DK04', 4,  4,  'Kontrak Distribusi Tekstil 2025',          'Distribusi produk tekstil wilayah Bandung',           480000000.00,  '2025-02-15', '2025-12-31', 'active',    '2025-02-15 10:00:00', 1),
    (5,  'DK05', 5,  5,  'Kontrak Pasokan Teknologi 2025',           'Distribusi perangkat IT wilayah Sumatera Utara',      920000000.00,  '2025-03-01', '2025-12-31', 'active',    '2025-03-01 08:00:00', 1),
    (6,  'DK06', 6,  6,  'Kontrak Distribusi Kerajinan 2025',        'Distribusi produk kerajinan wilayah DIY',             320000000.00,  '2025-03-15', '2025-12-31', 'active',    '2025-03-15 09:00:00', 1),
    (7,  'DK07', 7,  7,  'Kontrak Distribusi Software 2025',         'Distribusi lisensi software wilayah Jawa Tengah',     750000000.00,  '2025-04-01', '2025-12-31', 'active',    '2025-04-01 08:00:00', 1),
    (8,  'DK08', 8,  8,  'Kontrak Distribusi Farmasi 2025',          'Distribusi produk farmasi wilayah Jawa Barat',        1100000000.00, '2025-04-15', '2025-12-31', 'active',    '2025-04-15 10:00:00', 1),
    (9,  'DK09', 9,  9,  'Kontrak Distribusi Makanan 2025',          'Distribusi produk makanan olahan Sulawesi',           590000000.00,  '2025-05-01', '2025-12-31', 'active',    '2025-05-01 08:00:00', 1),
    (10, 'DK10', 10, 10, 'Kontrak Distribusi Otomotif 2025',         'Distribusi sparepart otomotif wilayah Jawa Timur',    1450000000.00, '2025-05-15', '2025-12-31', 'active',    '2025-05-15 09:30:00', 1),
    (11, 'DK11', 11, 11, 'Kontrak Distribusi Agrikultur 2025',       'Distribusi produk pertanian Sumatera Barat',          430000000.00,  '2025-06-01', '2025-12-31', 'active',    '2025-06-01 08:00:00', 1),
    (12, 'DK12', 12, 12, 'Kontrak Distribusi Perikanan 2025',        'Distribusi produk perikanan wilayah Jawa Timur',      670000000.00,  '2025-06-15', '2025-12-31', 'active',    '2025-06-15 10:00:00', 1),
    (13, 'DK13', 13, 13, 'Kontrak Distribusi Alat Kesehatan 2025',   'Distribusi alat medis wilayah Jawa Barat',            980000000.00,  '2025-07-01', '2025-12-31', 'active',    '2025-07-01 08:00:00', 1),
    (14, 'DK14', 14, 14, 'Kontrak Distribusi Minuman 2025',          'Distribusi produk minuman wilayah Sulawesi Utara',    540000000.00,  '2025-07-15', '2025-12-31', 'active',    '2025-07-15 09:00:00', 1),
    (15, 'DK15', 15, 15, 'Kontrak Distribusi Logistik 2025',         'Layanan distribusi logistik wilayah Jakarta Selatan', 1300000000.00, '2025-08-01', '2025-12-31', 'active',    '2025-08-01 08:00:00', 1);

    -- ============================================================
    -- PAYMENTS (sample 5 pembayaran)
    -- ============================================================
    INSERT INTO `payments` (`id`, `contract_id`, `paid_by`, `payment_code`, `amount`, `payment_method`, `reference_no`, `status`, `paid_at`, `verified_at`, `verified_by`, `idempotency_key`) VALUES
    (1, 1,  17, 'PAY-2025010001', 425000000.00, 'transfer',       'REF-BCA-20250110-001', 'verified', '2025-01-10 10:00:00', '2025-01-11 09:00:00', 1, SHA2('contract_1_dis01_425000000_20250110',256)),
    (2, 2,  18, 'PAY-2025020001', 600000000.00, 'virtual_account','REF-BNI-20250215-001', 'verified', '2025-02-15 11:00:00', '2025-02-16 10:00:00', 1, SHA2('contract_2_dis02_600000000_20250215',256)),
    (3, 3,  19, 'PAY-2025030001', 325000000.00, 'transfer',       'REF-BRI-20250310-001', 'verified', '2025-03-10 09:30:00', '2025-03-11 08:30:00', 1, SHA2('contract_3_dis03_325000000_20250310',256)),
    (4, 4,  20, 'PAY-2025040001', 240000000.00, 'e_wallet',       'REF-OVO-20250412-001', 'pending',  '2025-04-12 14:00:00', NULL,                  NULL, SHA2('contract_4_dis04_240000000_20250412',256)),
    (5, 5,  21, 'PAY-2025050001', 460000000.00, 'transfer',       'REF-BCA-20250505-001', 'verified', '2025-05-05 08:00:00', '2025-05-06 09:00:00', 1, SHA2('contract_5_dis05_460000000_20250505',256));

    -- ============================================================
    -- AUDIT LOGS (sample entries)
    -- ============================================================
    INSERT INTO `audit_logs` (`user_id`, `action`, `module`, `target_id`, `ip_address`, `status`, `detail`) VALUES
    (1,  'LOGIN',         'auth',     NULL, '127.0.0.1', 'success', '{"method":"password"}'),
    (2,  'LOGIN',         'auth',     NULL, '192.168.1.10', 'success', '{"method":"password"}'),
    (2,  'VIEW_CONTRACT', 'contract', 1,    '192.168.1.10', 'success', '{"contract_number":"DK01"}'),
    (17, 'LOGIN',         'auth',     NULL, '192.168.1.20', 'success', '{"method":"password"}'),
    (17, 'VIEW_CONTRACT', 'contract', 1,    '192.168.1.20', 'success', '{"contract_number":"DK01"}'),
    (17, 'DOWNLOAD',      'contract', 1,    '192.168.1.20', 'success', '{"contract_number":"DK01"}'),
    (3,  'VIEW_CONTRACT', 'contract', 1,    '192.168.1.11', 'failure', '{"reason":"IDOR_ATTEMPT","contract_number":"DK01"}'),
    (1,  'UPLOAD',        'contract', 1,    '127.0.0.1', 'success', '{"filename":"DK01_contract.pdf","size":204800}');
