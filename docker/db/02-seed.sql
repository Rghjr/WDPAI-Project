-- AssetFix AI — PostgreSQL 16 Demo Seed Data
-- Hasło dla wszystkich kont demonstracyjnych: AssetFix2026!

CREATE EXTENSION IF NOT EXISTS pgcrypto;

-- ============================================================================
-- 1. ROLE
-- ============================================================================

INSERT INTO roles (name, description) VALUES
    ('ADMIN', 'Menedżer serwisu i dyspozytor — pełny dostęp do maszyn, zgłoszeń i zespołu'),
    ('TECHNICIAN', 'Technik serwisu terenowego — realizacja przypisanych zgłoszeń i diagnostyka'),
    ('REPORTER', 'Zgłaszający awarie — rejestracja i podgląd zgłoszeń usterek');

-- ============================================================================
-- 2. UŻYTKOWNICY (2 ADMIN, 6 TECHNICIAN) — bazy w województwie małopolskim
-- ============================================================================

INSERT INTO users (
    role_id, email, password_hash, first_name, last_name,
    employee_code, phone, base_location, is_active, account_status
) VALUES
    (
        (SELECT id FROM roles WHERE name = 'ADMIN'),
        'admin@assetfix.ai',
        crypt('AssetFix2026!', gen_salt('bf', 10)),
        'Janina',
        'Wiśniewska',
        'MGR-001',
        '+48 600 100 200',
        'Kraków (Centrala)',
        TRUE,
        'ACTIVE'
    ),
    (
        (SELECT id FROM roles WHERE name = 'ADMIN'),
        'tomasz.kaczmarek@assetfix.ai',
        crypt('AssetFix2026!', gen_salt('bf', 10)),
        'Tomasz',
        'Kaczmarek',
        'MGR-002',
        '+48 600 100 205',
        'Kraków (Oddział Południe)',
        TRUE,
        'ACTIVE'
    ),
    (
        (SELECT id FROM roles WHERE name = 'TECHNICIAN'),
        'piotr.kowalski@assetfix.ai',
        crypt('AssetFix2026!', gen_salt('bf', 10)),
        'Piotr',
        'Kowalski',
        'TECH-042',
        '+48 601 234 567',
        'Kraków (Nowa Huta)',
        TRUE,
        'ACTIVE'
    ),
    (
        (SELECT id FROM roles WHERE name = 'TECHNICIAN'),
        'marek.nowak@assetfix.ai',
        crypt('AssetFix2026!', gen_salt('bf', 10)),
        'Marek',
        'Nowak',
        'TECH-043',
        '+48 602 345 678',
        'Skawina (Region Małopolska)',
        TRUE,
        'ACTIVE'
    ),
    (
        (SELECT id FROM roles WHERE name = 'TECHNICIAN'),
        'anna.zielinska@assetfix.ai',
        crypt('AssetFix2026!', gen_salt('bf', 10)),
        'Anna',
        'Zielińska',
        'TECH-044',
        '+48 603 456 789',
        'Kraków (Centrum)',
        TRUE,
        'ACTIVE'
    ),
    (
        (SELECT id FROM roles WHERE name = 'TECHNICIAN'),
        'lukasz.wojcik@assetfix.ai',
        crypt('AssetFix2026!', gen_salt('bf', 10)),
        'Łukasz',
        'Wójcik',
        'TECH-045',
        '+48 604 567 890',
        'Tarnów (Region Małopolska)',
        TRUE,
        'ACTIVE'
    ),
    (
        (SELECT id FROM roles WHERE name = 'TECHNICIAN'),
        'karolina.mazur@assetfix.ai',
        crypt('AssetFix2026!', gen_salt('bf', 10)),
        'Karolina',
        'Mazur',
        'TECH-046',
        '+48 605 678 901',
        'Nowy Sącz (Region Małopolska)',
        TRUE,
        'ACTIVE'
    ),
    (
        (SELECT id FROM roles WHERE name = 'TECHNICIAN'),
        'dawid.lewandowski@assetfix.ai',
        crypt('AssetFix2026!', gen_salt('bf', 10)),
        'Dawid',
        'Lewandowski',
        'TECH-047',
        '+48 606 789 012',
        'Zakopane (Region Małopolska)',
        FALSE,
        'ACTIVE'
    );

-- ============================================================================
-- 3. KLIENCI (LOKALIZACJE W WOJEWÓDZTWIE MAŁOPOLSKIM, NAJWIĘCEJ W KRAKOWIE)
-- ============================================================================

INSERT INTO clients (name, address, city, contact_email, contact_phone, latitude, longitude) VALUES
    (
        'Farma Wiatrowa Ciężkowice Sp. z o.o.',
        'Wieża B-12, Pogórze Ciężkowickie',
        'Ciężkowice',
        'utrzymanie@ciezkowice-wind-demo.pl',
        '+48 14 651 11 00',
        49.785600,
        20.973100
    ),
    (
        'Biurowiec High5ive Kraków Sp. z o.o.',
        'ul. Pawia 21',
        'Kraków',
        'administracja@high5ive-demo.pl',
        '+48 12 350 22 10',
        50.067800,
        19.947200
    ),
    (
        'Huta ArcelorMittal Kraków',
        'ul. Ujastek 1',
        'Kraków',
        'ur@huta-krakow-demo.pl',
        '+48 12 290 23 00',
        50.078900,
        20.055400
    ),
    (
        'Zakład Produkcyjny Skawina Sp. z o.o.',
        'ul. Przemysłowa 15',
        'Skawina',
        'serwis@skawina-demo.pl',
        '+48 12 276 44 55',
        49.975100,
        19.828400
    ),
    (
        'Centrum Logistyczne Niepołomice',
        'ul. Grabska 8',
        'Niepołomice',
        'facility@niepolomice-demo.pl',
        '+48 12 281 90 00',
        50.040200,
        20.217100
    ),
    (
        'Centrum Logistyczne Panattoni Kraków',
        'ul. Magazynowa 8',
        'Kraków',
        'techniczny@panattoni-demo.pl',
        '+48 12 410 55 30',
        50.039200,
        20.068100
    ),
    (
        'Terminal Cargo Kraków-Balice',
        'ul. Kapitana Mieczysława Medweckiego 1',
        'Balice',
        'utrzymanie@balice-cargo-demo.pl',
        '+48 12 639 60 00',
        50.077700,
        19.784800
    ),
    (
        'Galeria Krakowska',
        'ul. Pawia 5',
        'Kraków',
        'utrzymanie@galeria-demo.pl',
        '+48 12 428 12 80',
        50.067200,
        19.945800
    ),
    (
        'Szpital Uniwersytecki Kraków',
        'ul. Jakubowskiego 2',
        'Kraków',
        'techniczny@su-krakow-demo.pl',
        '+48 12 400 10 00',
        50.087100,
        19.987400
    ),
    (
        'Azoty Tarnów Operations',
        'ul. Kwiatkowskiego 8',
        'Tarnów',
        'utrzymanie@azoty-demo.pl',
        '+48 14 637 20 00',
        50.028400,
        20.986200
    );

-- ============================================================================
-- 3a. DODATKOWI UŻYTKOWNICY (REPORTER, PENDING, BLOCKED)
-- ============================================================================

INSERT INTO users (
    role_id, client_id, email, password_hash, first_name, last_name,
    employee_code, phone, base_location, is_active, account_status, requested_role
) VALUES
    (
        (SELECT id FROM roles WHERE name = 'REPORTER'),
        (SELECT id FROM clients WHERE name = 'Farma Wiatrowa Ciężkowice Sp. z o.o.'),
        'reporter@assetfix.ai',
        crypt('AssetFix2026!', gen_salt('bf', 10)),
        'Katarzyna',
        'Kowalczyk',
        NULL,
        '+48 607 890 123',
        'Ciężkowice (Farma Wiatrowa)',
        TRUE,
        'ACTIVE',
        NULL
    ),
    (
        (SELECT id FROM roles WHERE name = 'TECHNICIAN'),
        NULL,
        'pending.user@assetfix.ai',
        crypt('AssetFix2026!', gen_salt('bf', 10)),
        'Michał',
        'Szymański',
        NULL,
        '+48 608 901 234',
        'Kraków',
        FALSE,
        'PENDING',
        'TECHNICIAN'
    ),
    (
        (SELECT id FROM roles WHERE name = 'TECHNICIAN'),
        NULL,
        'blocked.user@assetfix.ai',
        crypt('AssetFix2026!', gen_salt('bf', 10)),
        'Ewa',
        'Kamińska',
        'TECH-048',
        '+48 609 012 345',
        'Kraków (Podgórze)',
        FALSE,
        'BLOCKED',
        NULL
    );

-- ============================================================================
-- 3b. OBECNOŚĆ TECHNIKÓW (WSPÓŁRZĘDNE GPS DO MAPY OPERACYJNEJ)
-- ============================================================================

UPDATE users SET base_latitude = 50.072200, base_longitude = 20.037800, last_latitude = 50.072200, last_longitude = 20.037800, last_seen_at = CURRENT_TIMESTAMP - INTERVAL '4 minutes'
WHERE email = 'piotr.kowalski@assetfix.ai';

UPDATE users SET base_latitude = 49.975100, base_longitude = 19.828400, last_latitude = 49.975100, last_longitude = 19.828400, last_seen_at = CURRENT_TIMESTAMP - INTERVAL '9 minutes'
WHERE email = 'marek.nowak@assetfix.ai';

UPDATE users SET base_latitude = 50.064700, base_longitude = 19.945000, last_latitude = 50.064700, last_longitude = 19.945000, last_seen_at = CURRENT_TIMESTAMP - INTERVAL '12 minutes'
WHERE email = 'anna.zielinska@assetfix.ai';

UPDATE users SET base_latitude = 50.012100, base_longitude = 20.985800, last_latitude = 50.012100, last_longitude = 20.985800, last_seen_at = CURRENT_TIMESTAMP - INTERVAL '7 minutes'
WHERE email = 'lukasz.wojcik@assetfix.ai';

UPDATE users SET base_latitude = 49.621800, base_longitude = 20.697000, last_latitude = 49.621800, last_longitude = 20.697000, last_seen_at = CURRENT_TIMESTAMP - INTERVAL '15 minutes'
WHERE email = 'karolina.mazur@assetfix.ai';

UPDATE users SET base_latitude = 49.299200, base_longitude = 19.949600, last_latitude = 49.299200, last_longitude = 19.949600, last_seen_at = CURRENT_TIMESTAMP - INTERVAL '20 minutes'
WHERE email = 'dawid.lewandowski@assetfix.ai';

-- ============================================================================
-- 4. KATEGORIE MASZYN (6 KATEGORII)
-- ============================================================================

INSERT INTO asset_categories (name, description) VALUES
    ('OZE / Turbiny Wiatrowe', 'Turbiny wiatrowe, przekładnie główne oraz systemy pitch/yaw'),
    ('Dźwigi i Windy Osobowe', 'Dźwigi osobowe i towarowe podlegające dozorowi UDT'),
    ('Sprężarki Przemysłowe', 'Sprężarki śrubowe i tłokowe oraz zbiorniki ciśnieniowe'),
    ('Maszyny Produkcyjne CNC', 'Centra obróbcze CNC, tokarki i prasy hydrauliczne'),
    ('Systemy HVAC i Chłodnictwo', 'Chillery przemysłowe, centrale wentylacyjne i pompy ciepła'),
    ('Wózki Widłowe i UTB', 'Wózki wysokiego składowania, suwnice i podesty ruchome UDT');

-- ============================================================================
-- 5. PARK MASZYNOWY (15 MASZYN, RÓŻNE TERMINY PRZEGLĄDÓW UDT/OKRESOWYCH)
-- ============================================================================

INSERT INTO assets (
    client_id, category_id, assigned_technician_id,
    name, serial_number, status, manufacturer, model, production_year,
    udt_number, location_details, last_inspection_at, next_inspection_at,
    udt_valid_until, operating_hours
) VALUES
    (
        (SELECT id FROM clients WHERE name = 'Farma Wiatrowa Ciężkowice Sp. z o.o.'),
        (SELECT id FROM asset_categories WHERE name = 'OZE / Turbiny Wiatrowe'),
        (SELECT id FROM users WHERE email = 'piotr.kowalski@assetfix.ai'),
        'Turbina Wiatrowa V90 #04',
        'TURB-2024-9004',
        'OUT_OF_SERVICE',
        'Vestas Wind Systems A/S',
        'V90-2.0 MW Pitch Controlled',
        2021,
        'UDT-KRK-7712/2021',
        'Wieża B-12, Gondola górna',
        CURRENT_DATE - INTERVAL '300 days',
        CURRENT_DATE + INTERVAL '3 days',
        CURRENT_DATE + INTERVAL '65 days',
        18420
    ),
    (
        (SELECT id FROM clients WHERE name = 'Biurowiec High5ive Kraków Sp. z o.o.'),
        (SELECT id FROM asset_categories WHERE name = 'Dźwigi i Windy Osobowe'),
        (SELECT id FROM users WHERE email = 'piotr.kowalski@assetfix.ai'),
        'Winda Osobowa KONE B3',
        'ELEV-8832-K3',
        'IN_REPAIR',
        'KONE Corporation',
        'MonoSpace 500 DX',
        2022,
        'UDT-KRK-ELEV-9941',
        'Szyb Pasażerski B3, Piętra -1 do +6',
        CURRENT_DATE - INTERVAL '180 days',
        CURRENT_DATE + INTERVAL '5 days',
        CURRENT_DATE + INTERVAL '185 days',
        9640
    ),
    (
        (SELECT id FROM clients WHERE name = 'Huta ArcelorMittal Kraków'),
        (SELECT id FROM asset_categories WHERE name = 'Sprężarki Przemysłowe'),
        (SELECT id FROM users WHERE email = 'marek.nowak@assetfix.ai'),
        'Sprężarka Śrubowa Atlas Copco GA 75',
        'COMP-AC-7599',
        'OPERATIONAL',
        'Atlas Copco Airpower',
        'GA 75 VSD+ FF',
        2023,
        'UDT-KRK-ZB-3129',
        'Hala Montażowa H-4, Sprężarkownia Centralna',
        CURRENT_DATE - INTERVAL '90 days',
        CURRENT_DATE + INTERVAL '90 days',
        CURRENT_DATE + INTERVAL '450 days',
        12150
    ),
    (
        (SELECT id FROM clients WHERE name = 'Zakład Produkcyjny Skawina Sp. z o.o.'),
        (SELECT id FROM asset_categories WHERE name = 'Maszyny Produkcyjne CNC'),
        (SELECT id FROM users WHERE email = 'marek.nowak@assetfix.ai'),
        'Centrum Obróbcze DMG MORI CMX 1100 V',
        'CNC-DMG-1104',
        'OPERATIONAL',
        'DMG MORI',
        'CMX 1100 V',
        2022,
        NULL,
        'Hala A, Stanowisko 04',
        CURRENT_DATE - INTERVAL '120 days',
        CURRENT_DATE + INTERVAL '60 days',
        NULL,
        7420
    ),
    (
        (SELECT id FROM clients WHERE name = 'Farma Wiatrowa Ciężkowice Sp. z o.o.'),
        (SELECT id FROM asset_categories WHERE name = 'OZE / Turbiny Wiatrowe'),
        (SELECT id FROM users WHERE email = 'piotr.kowalski@assetfix.ai'),
        'Turbina Wiatrowa V90 #07',
        'TURB-2024-9007',
        'OPERATIONAL',
        'Vestas Wind Systems A/S',
        'V90-2.0 MW Pitch Controlled',
        2021,
        'UDT-KRK-7715/2021',
        'Wieża B-15',
        CURRENT_DATE - INTERVAL '200 days',
        CURRENT_DATE + INTERVAL '45 days',
        CURRENT_DATE + INTERVAL '165 days',
        17980
    ),
    (
        (SELECT id FROM clients WHERE name = 'Biurowiec High5ive Kraków Sp. z o.o.'),
        (SELECT id FROM asset_categories WHERE name = 'Dźwigi i Windy Osobowe'),
        (SELECT id FROM users WHERE email = 'anna.zielinska@assetfix.ai'),
        'Dźwig Towarowy OTIS T2',
        'ELEV-4410-OT',
        'OPERATIONAL',
        'OTIS Elevator Company',
        'Gen2 Robust 2500',
        2020,
        'UDT-KRK-ELEV-5502',
        'Szyb Techniczny Zachodni',
        CURRENT_DATE - INTERVAL '330 days',
        CURRENT_DATE + INTERVAL '35 days',
        CURRENT_DATE + INTERVAL '35 days',
        11200
    ),
    (
        (SELECT id FROM clients WHERE name = 'Huta ArcelorMittal Kraków'),
        (SELECT id FROM asset_categories WHERE name = 'Sprężarki Przemysłowe'),
        (SELECT id FROM users WHERE email = 'marek.nowak@assetfix.ai'),
        'Zbiornik Ciśnieniowy Airpol 2000L',
        'TANK-AP-2008',
        'OPERATIONAL',
        'Airpol Sp. z o.o.',
        'ZC-2000/11',
        2023,
        'UDT-KRK-ZB-3130',
        'Hala Montażowa H-4, Sekcja B',
        CURRENT_DATE - INTERVAL '60 days',
        CURRENT_DATE + INTERVAL '300 days',
        CURRENT_DATE + INTERVAL '300 days',
        12150
    ),
    (
        (SELECT id FROM clients WHERE name = 'Zakład Produkcyjny Skawina Sp. z o.o.'),
        (SELECT id FROM asset_categories WHERE name = 'Maszyny Produkcyjne CNC'),
        (SELECT id FROM users WHERE email = 'anna.zielinska@assetfix.ai'),
        'Prasa Hydrauliczna Bystronic Xpert 150',
        'PRESS-BYS-1502',
        'IN_REPAIR',
        'Bystronic',
        'Xpert 150/3100',
        2019,
        'UDT-KRK-PR-1190',
        'Hala B, Linia Gięcia',
        CURRENT_DATE - INTERVAL '150 days',
        CURRENT_DATE + INTERVAL '20 days',
        CURRENT_DATE + INTERVAL '215 days',
        14890
    ),
    (
        (SELECT id FROM clients WHERE name = 'Centrum Logistyczne Niepołomice'),
        (SELECT id FROM asset_categories WHERE name = 'Systemy HVAC i Chłodnictwo'),
        (SELECT id FROM users WHERE email = 'lukasz.wojcik@assetfix.ai'),
        'Chiller Trane Sintesis RTAF 350',
        'HVAC-TRN-3501',
        'IN_REPAIR',
        'Trane',
        'Sintesis RTAF 350',
        2022,
        'UDT-NIP-CH-2201',
        'Dach Hali Produkcyjnej C2',
        CURRENT_DATE - INTERVAL '175 days',
        CURRENT_DATE + INTERVAL '4 days',
        CURRENT_DATE + INTERVAL '190 days',
        16340
    ),
    (
        (SELECT id FROM clients WHERE name = 'Centrum Logistyczne Niepołomice'),
        (SELECT id FROM asset_categories WHERE name = 'Maszyny Produkcyjne CNC'),
        (SELECT id FROM users WHERE email = 'lukasz.wojcik@assetfix.ai'),
        'Tokarka CNC Mazak Quick Turn 250',
        'CNC-MZK-2508',
        'OPERATIONAL',
        'Yamazaki Mazak',
        'Quick Turn 250MSY',
        2023,
        NULL,
        'Hala Narzędziowni N-1',
        CURRENT_DATE - INTERVAL '45 days',
        CURRENT_DATE + INTERVAL '135 days',
        NULL,
        4210
    ),
    (
        (SELECT id FROM clients WHERE name = 'Centrum Logistyczne Panattoni Kraków'),
        (SELECT id FROM asset_categories WHERE name = 'Wózki Widłowe i UTB'),
        (SELECT id FROM users WHERE email = 'anna.zielinska@assetfix.ai'),
        'Wózek Systemowy Jungheinrich EKX 516',
        'UTB-JGH-5160',
        'OPERATIONAL',
        'Jungheinrich AG',
        'EKX 516k',
        2022,
        'UDT-KRK-UTB-8812',
        'Strefa Wysokiego Składowania, Aleja 4',
        CURRENT_DATE - INTERVAL '368 days',
        CURRENT_DATE - INTERVAL '3 days',
        CURRENT_DATE + INTERVAL '10 days',
        6890
    ),
    (
        (SELECT id FROM clients WHERE name = 'Centrum Logistyczne Panattoni Kraków'),
        (SELECT id FROM asset_categories WHERE name = 'Systemy HVAC i Chłodnictwo'),
        (SELECT id FROM users WHERE email = 'anna.zielinska@assetfix.ai'),
        'Centrala Wentylacyjna VTS Ventus N-Type',
        'HVAC-VTS-9022',
        'OPERATIONAL',
        'VTS Group',
        'VS 150 R-F-H',
        2021,
        NULL,
        'Maszynownia Dachowa Sektor A',
        CURRENT_DATE - INTERVAL '95 days',
        CURRENT_DATE + INTERVAL '85 days',
        NULL,
        13400
    ),
    (
        (SELECT id FROM clients WHERE name = 'Terminal Cargo Kraków-Balice'),
        (SELECT id FROM asset_categories WHERE name = 'Wózki Widłowe i UTB'),
        (SELECT id FROM users WHERE email = 'karolina.mazur@assetfix.ai'),
        'Suwnica Bramowa Konecranes RTG #11',
        'UTB-KNC-1109',
        'OUT_OF_SERVICE',
        'Konecranes',
        'Boxhunter RTG 16-wheel',
        2020,
        'UDT-KRK-SUW-4011',
        'Terminal Cargo, Stanowisko RTG',
        CURRENT_DATE - INTERVAL '210 days',
        CURRENT_DATE + INTERVAL '6 days',
        CURRENT_DATE + INTERVAL '155 days',
        21500
    ),
    (
        (SELECT id FROM clients WHERE name = 'Terminal Cargo Kraków-Balice'),
        (SELECT id FROM asset_categories WHERE name = 'Sprężarki Przemysłowe'),
        (SELECT id FROM users WHERE email = 'karolina.mazur@assetfix.ai'),
        'Sprężarka Kaeser CSD 125',
        'COMP-KSR-1254',
        'OPERATIONAL',
        'Kaeser Kompressoren',
        'CSD 125 SFC',
        2024,
        'UDT-KRK-ZB-5102',
        'Warsztat Główny, Stanowisko 2',
        CURRENT_DATE - INTERVAL '30 days',
        CURRENT_DATE + INTERVAL '150 days',
        CURRENT_DATE + INTERVAL '515 days',
        2850
    ),
    (
        (SELECT id FROM clients WHERE name = 'Galeria Krakowska'),
        (SELECT id FROM asset_categories WHERE name = 'Maszyny Produkcyjne CNC'),
        (SELECT id FROM users WHERE email = 'marek.nowak@assetfix.ai'),
        'Wykrawarka Rewolwerowa Trumpf TruPunch 3000',
        'CNC-TRP-3005',
        'OPERATIONAL',
        'TRUMPF GmbH',
        'TruPunch 3000 S11',
        2021,
        NULL,
        'Hala Produkcyjna 2, Linia A',
        CURRENT_DATE - INTERVAL '140 days',
        CURRENT_DATE + INTERVAL '40 days',
        NULL,
        10320
    );

UPDATE assets SET approval_status = 'APPROVED';

-- Jedna maszyna oczekująca na akceptację administratora (approval_status = 'PENDING')
INSERT INTO assets (
    client_id, category_id, assigned_technician_id,
    name, serial_number, status, approval_status, manufacturer, model, production_year,
    udt_number, location_details, last_inspection_at, next_inspection_at,
    udt_valid_until, operating_hours
) VALUES
    (
        (SELECT id FROM clients WHERE name = 'Farma Wiatrowa Ciężkowice Sp. z o.o.'),
        (SELECT id FROM asset_categories WHERE name = 'OZE / Turbiny Wiatrowe'),
        NULL,
        'Turbina Wiatrowa V90 #12',
        'TURB-2026-9012',
        'OPERATIONAL',
        'PENDING',
        'Vestas Wind Systems A/S',
        'V90-2.0 MW Pitch Controlled',
        2024,
        'UDT-KRK-9012/2024',
        'Wieża B-19, Sektor Północny',
        NULL,
        CURRENT_DATE + INTERVAL '180 days',
        CURRENT_DATE + INTERVAL '365 days',
        120
    );

-- ============================================================================
-- 6. ZGŁOSZENIA AWARII
-- ============================================================================

INSERT INTO tickets (
    asset_id, reported_by, assigned_to,
    title, description, priority, status, ai_suggestion, scheduled_for, created_at, closed_at
) VALUES
    (
        (SELECT id FROM assets WHERE serial_number = 'TURB-2024-9004'),
        (SELECT id FROM users WHERE email = 'admin@assetfix.ai'),
        (SELECT id FROM users WHERE email = 'piotr.kowalski@assetfix.ai'),
        'Przegrzanie przekładni głównej i spadek ciśnienia oleju',
        'Niski poziom oleju w przekładni głównej, gwałtowny wzrost temperatury łożyska do 68.4°C oraz podwyższone drgania (2.8 mm/s).',
        'CRITICAL',
        'IN_PROGRESS',
        'Wykryto ryzyko zatarcia łożyska przekładni. Zalecana inspekcja uszczelniacza wału, wymiana filtra oleju oraz dolewka SynthGear 320.',
        CURRENT_TIMESTAMP + INTERVAL '4 hours',
        CURRENT_TIMESTAMP - INTERVAL '2 days',
        NULL
    ),
    (
        (SELECT id FROM assets WHERE serial_number = 'ELEV-8832-K3'),
        (SELECT id FROM users WHERE email = 'admin@assetfix.ai'),
        (SELECT id FROM users WHERE email = 'piotr.kowalski@assetfix.ai'),
        'Zacinające się drzwi kabinowe na 3. piętrze',
        'Czujnik kurtyny świetlnej zgłasza okresowy błąd przy zamykaniu drzwi na 3. piętrze, winda przechodzi w tryb serwisowy.',
        'HIGH',
        'IN_PROGRESS',
        'Prawdopodobne zabrudzenie prowadnicy dolnej lub rozregulowanie enkodera napędu drzwi. Oczyścić próg i skalibrować napęd.',
        CURRENT_TIMESTAMP + INTERVAL '1 day',
        CURRENT_TIMESTAMP - INTERVAL '1 day',
        NULL
    ),
    (
        (SELECT id FROM assets WHERE serial_number = 'PRESS-BYS-1502'),
        (SELECT id FROM users WHERE email = 'admin@assetfix.ai'),
        (SELECT id FROM users WHERE email = 'anna.zielinska@assetfix.ai'),
        'Wyciek z rozdzielacza hydraulicznego osi Y1',
        'Zauważono sączenie oleju hydraulicznego przy bloku zaworowym osi Y1 podczas pracy pod pełnym obciążeniem.',
        'HIGH',
        'OPEN',
        'Sprawdzić stan oringów na zaworze proporcjonalnym Rexroth oraz dokręcenie króćców wysokociśnieniowych.',
        CURRENT_TIMESTAMP + INTERVAL '2 days',
        CURRENT_TIMESTAMP - INTERVAL '12 hours',
        NULL
    ),
    (
        (SELECT id FROM assets WHERE serial_number = 'COMP-AC-7599'),
        (SELECT id FROM users WHERE email = 'marek.nowak@assetfix.ai'),
        (SELECT id FROM users WHERE email = 'marek.nowak@assetfix.ai'),
        'Komunikat o zbliżającej się wymianie separatora oleju',
        'Sterownik Elektronikon wyświetla ostrzeżenie o wzroście różnicy ciśnień na separatorze oleju powyżej 0.8 bar.',
        'MEDIUM',
        'OPEN',
        'Wymienić wkład separatora oraz skontrolować zawór zwrotny odolejacza.',
        CURRENT_TIMESTAMP + INTERVAL '3 days',
        CURRENT_TIMESTAMP - INTERVAL '6 hours',
        NULL
    ),
    (
        (SELECT id FROM assets WHERE serial_number = 'CNC-DMG-1104'),
        (SELECT id FROM users WHERE email = 'admin@assetfix.ai'),
        NULL,
        'Okresowy alarm chłodzenia wrzeciona',
        'Po 4 godzinach ciągłej obróbki pojawia się ostrzeżenie o temperaturze chłodziwa wrzeciona.',
        'LOW',
        'OPEN',
        NULL,
        NULL,
        CURRENT_TIMESTAMP - INTERVAL '3 hours',
        NULL
    ),
    (
        (SELECT id FROM assets WHERE serial_number = 'TURB-2024-9007'),
        (SELECT id FROM users WHERE email = 'piotr.kowalski@assetfix.ai'),
        (SELECT id FROM users WHERE email = 'piotr.kowalski@assetfix.ai'),
        'Kalibracja anemometru ultradźwiękowego',
        'Rozbieżność wskazań kierunku wiatru względem sąsiedniej turbiny #04 o ok. 12 stopni.',
        'LOW',
        'RESOLVED',
        'Wykonano ponowne zerowanie czujnika względem osi gondoli i zweryfikowano przewód sygnałowy.',
        CURRENT_TIMESTAMP - INTERVAL '3 days',
        CURRENT_TIMESTAMP - INTERVAL '5 days',
        NULL
    ),
    (
        (SELECT id FROM assets WHERE serial_number = 'ELEV-4410-OT'),
        (SELECT id FROM users WHERE email = 'admin@assetfix.ai'),
        (SELECT id FROM users WHERE email = 'anna.zielinska@assetfix.ai'),
        'Wymiana oświetlenia awaryjnego w kabinie',
        'Akumulator lampy awaryjnej nie utrzymuje wymaganego czasu podtrzymania 1h podczas testu.',
        'MEDIUM',
        'CLOSED',
        'Wymieniono pakiet akumulatorowy NiMH 12V i przeprowadzono test obciążeniowy.',
        CURRENT_TIMESTAMP - INTERVAL '10 days',
        CURRENT_TIMESTAMP - INTERVAL '12 days',
        CURRENT_TIMESTAMP - INTERVAL '9 days'
    ),
    (
        (SELECT id FROM assets WHERE serial_number = 'TANK-AP-2008'),
        (SELECT id FROM users WHERE email = 'marek.nowak@assetfix.ai'),
        (SELECT id FROM users WHERE email = 'marek.nowak@assetfix.ai'),
        'Przegląd zaworu bezpieczeństwa i odwadniacza kondensatu',
        'Rutynowa kontrola szczelności automatycznego spustu kondensatu oraz manometru kontrolnego.',
        'LOW',
        'CLOSED',
        'Oczyszczono zawór spustowy, manometr wskazuje poprawnie.',
        CURRENT_TIMESTAMP - INTERVAL '15 days',
        CURRENT_TIMESTAMP - INTERVAL '18 days',
        CURRENT_TIMESTAMP - INTERVAL '14 days'
    ),
    (
        (SELECT id FROM assets WHERE serial_number = 'COMP-AC-7599'),
        (SELECT id FROM users WHERE email = 'admin@assetfix.ai'),
        (SELECT id FROM users WHERE email = 'marek.nowak@assetfix.ai'),
        'Czyszczenie chłodnicy końcowej sprężonego powietrza',
        'Zanieczyszczone lamele chłodnicy po sezonie letnim powodowały podniesioną temperaturę na wylocie.',
        'MEDIUM',
        'CLOSED',
        'Przedmuchano chłodnicę sprężonym powietrzem, temperatura spadła o 9°C.',
        CURRENT_TIMESTAMP - INTERVAL '22 days',
        CURRENT_TIMESTAMP - INTERVAL '25 days',
        CURRENT_TIMESTAMP - INTERVAL '21 days'
    ),
    (
        (SELECT id FROM assets WHERE serial_number = 'CNC-DMG-1104'),
        (SELECT id FROM users WHERE email = 'admin@assetfix.ai'),
        (SELECT id FROM users WHERE email = 'piotr.kowalski@assetfix.ai'),
        'Wymiana zgarniacza osłony teleskopowej osi X',
        'Uszkodzona listwa zgarniająca wióry na prowadnicy osi X.',
        'HIGH',
        'RESOLVED',
        'Zamontowano nową listwę zgarniającą DMG-X1100 i przesmarowano prowadnice.',
        CURRENT_TIMESTAMP - INTERVAL '2 days',
        CURRENT_TIMESTAMP - INTERVAL '4 days',
        NULL
    ),
    (
        (SELECT id FROM assets WHERE serial_number = 'UTB-KNC-1109'),
        (SELECT id FROM users WHERE email = 'admin@assetfix.ai'),
        (SELECT id FROM users WHERE email = 'karolina.mazur@assetfix.ai'),
        'Awaria falownika napędu jazdy suwnicy RTG #11',
        'Suwnica zatrzymała się na torze jazdy z kodem błędu F0042 (przeciążenie obwodu DC-link).',
        'CRITICAL',
        'IN_PROGRESS',
        'Sprawdzić rezystor hamowania oraz moduł IGBT falownika głównego; zmierzyć izolację silnika jazdy.',
        CURRENT_TIMESTAMP + INTERVAL '2 hours',
        CURRENT_TIMESTAMP - INTERVAL '8 hours',
        NULL
    ),
    (
        (SELECT id FROM assets WHERE serial_number = 'HVAC-TRN-3501'),
        (SELECT id FROM users WHERE email = 'tomasz.kaczmarek@assetfix.ai'),
        (SELECT id FROM users WHERE email = 'lukasz.wojcik@assetfix.ai'),
        'Spadek wydajności obiegu chłodniczego B w chillerze',
        'Różnica temperatur na parowniku spadła poniżej 2.5 K, podejrzenie nieszczelności na zaworze rozprężnym EEV.',
        'HIGH',
        'IN_PROGRESS',
        'Wykonać próbę azotową układu B, sprawdzić przegrzanie na zaworze EEV oraz odczyt przetwornika ciśnienia ssania.',
        CURRENT_TIMESTAMP + INTERVAL '6 hours',
        CURRENT_TIMESTAMP - INTERVAL '1 day',
        NULL
    ),
    (
        (SELECT id FROM assets WHERE serial_number = 'UTB-JGH-5160'),
        (SELECT id FROM users WHERE email = 'tomasz.kaczmarek@assetfix.ai'),
        (SELECT id FROM users WHERE email = 'anna.zielinska@assetfix.ai'),
        'Przeterminowany przegląd okresowy UDT wózka EKX 516',
        'Wymagane pilne wykonanie przeglądu konserwatorskiego UDT oraz testu hamulca bezpieczeństwa.',
        'HIGH',
        'OPEN',
        'Przeprowadzić pełną checklistę UDT dla wózków systemowych oraz wpis do dziennika konserwacji.',
        CURRENT_TIMESTAMP + INTERVAL '1 day',
        CURRENT_TIMESTAMP - INTERVAL '4 hours',
        NULL
    ),
    (
        (SELECT id FROM assets WHERE serial_number = 'CNC-MZK-2508'),
        (SELECT id FROM users WHERE email = 'lukasz.wojcik@assetfix.ai'),
        (SELECT id FROM users WHERE email = 'lukasz.wojcik@assetfix.ai'),
        'Luz osiowy na głowicy rewolwerowej',
        'Podczas ciężkiego toczenia zgrubnego słyszalne stuki przy indeksowaniu narzędzia nr 6.',
        'MEDIUM',
        'OPEN',
        'Skontrolować docisk sprzęgła zębatego Hirtha oraz ciśnienie odblokowania tarczy rewolwerowej.',
        CURRENT_TIMESTAMP + INTERVAL '4 days',
        CURRENT_TIMESTAMP - INTERVAL '10 hours',
        NULL
    ),
    (
        (SELECT id FROM assets WHERE serial_number = 'HVAC-VTS-9022'),
        (SELECT id FROM users WHERE email = 'tomasz.kaczmarek@assetfix.ai'),
        NULL,
        'Głośna praca wentylatora nawiewnego w centrali',
        'Wibracje obudowy powyżej normy przy 80% wydajności falownika.',
        'MEDIUM',
        'OPEN',
        NULL,
        NULL,
        CURRENT_TIMESTAMP - INTERVAL '5 hours',
        NULL
    ),
    (
        (SELECT id FROM assets WHERE serial_number = 'COMP-KSR-1254'),
        (SELECT id FROM users WHERE email = 'karolina.mazur@assetfix.ai'),
        (SELECT id FROM users WHERE email = 'karolina.mazur@assetfix.ai'),
        'Wymiana filtra powietrza dolotowego po 2500 h',
        'Planowa wymiana filtra powietrza i kontrola naciągu paska napędowego.',
        'LOW',
        'CLOSED',
        'Wymieniono filtr Kaeser 6.4163.0, parametry pracy w normie.',
        CURRENT_TIMESTAMP - INTERVAL '7 days',
        CURRENT_TIMESTAMP - INTERVAL '8 days',
        CURRENT_TIMESTAMP - INTERVAL '6 days'
    ),
    (
        (SELECT id FROM assets WHERE serial_number = 'CNC-TRP-3005'),
        (SELECT id FROM users WHERE email = 'admin@assetfix.ai'),
        (SELECT id FROM users WHERE email = 'marek.nowak@assetfix.ai'),
        'Błąd czujnika krańcowego stołu szczotkowego',
        'Maszyna nie zezwala na start cyklu automatycznego po załadunku arkusza blachy.',
        'HIGH',
        'RESOLVED',
        'Wymieniono indukcyjny czujnik zbliżeniowy Sick IME12 oraz wyregulowano odległość detekcji.',
        CURRENT_TIMESTAMP - INTERVAL '1 day',
        CURRENT_TIMESTAMP - INTERVAL '2 days',
        NULL
    ),
    (
        (SELECT id FROM assets WHERE serial_number = 'TURB-2024-9004'),
        (SELECT id FROM users WHERE email = 'admin@assetfix.ai'),
        (SELECT id FROM users WHERE email = 'piotr.kowalski@assetfix.ai'),
        'Kontrola momentu dokręcenia śrub piasty wirnika',
        'Okresowa weryfikacja kluczem dynamometrycznym po pierwszym roku eksploatacji.',
        'MEDIUM',
        'CLOSED',
        'Wszystkie śruby w specyfikacji 1450 Nm, brak poluzowań.',
        CURRENT_TIMESTAMP - INTERVAL '30 days',
        CURRENT_TIMESTAMP - INTERVAL '33 days',
        CURRENT_TIMESTAMP - INTERVAL '29 days'
    ),
    (
        (SELECT id FROM assets WHERE serial_number = 'ELEV-8832-K3'),
        (SELECT id FROM users WHERE email = 'admin@assetfix.ai'),
        (SELECT id FROM users WHERE email = 'piotr.kowalski@assetfix.ai'),
        'Test łączności alarmowej GSM w kabinie',
        'Comiesięczny test połączenia głosowego z centralą alarmową 24/7.',
        'LOW',
        'CLOSED',
        'Połączenie zestawione poprawnie, jakość sygnału 85%.',
        CURRENT_TIMESTAMP - INTERVAL '19 days',
        CURRENT_TIMESTAMP - INTERVAL '20 days',
        CURRENT_TIMESTAMP - INTERVAL '19 days'
    ),
    (
        (SELECT id FROM assets WHERE serial_number = 'HVAC-TRN-3501'),
        (SELECT id FROM users WHERE email = 'tomasz.kaczmarek@assetfix.ai'),
        (SELECT id FROM users WHERE email = 'lukasz.wojcik@assetfix.ai'),
        'Czyszczenie skraplacza mikrokanałowego przed sezonem',
        'Usunięcie pyłu i osadów z wymiennika ciepła przy użyciu chemii niskopieniącej.',
        'LOW',
        'CLOSED',
        'Wymiennik umyty, spadek ciśnienia skraplania o 1.4 bar.',
        CURRENT_TIMESTAMP - INTERVAL '40 days',
        CURRENT_TIMESTAMP - INTERVAL '42 days',
        CURRENT_TIMESTAMP - INTERVAL '39 days'
    );

-- Dodatkowe firmy, maszyny i zgłoszenia w Krakowie i okolicach
INSERT INTO clients (name, address, city, contact_email, contact_phone, latitude, longitude) VALUES
    (
        'TAURON Dystrybucja Kraków',
        'ul. Dajwór 27',
        'Kraków',
        'utrzymanie@tauron-demo.pl',
        '+48 12 390 10 10',
        50.051200,
        19.961800
    ),
    (
        'Tauron Arena Kraków',
        'ul. Stanisława Lema 7',
        'Kraków',
        'techniczny@arena-demo.pl',
        '+48 12 349 11 00',
        50.067900,
        19.992000
    ),
    (
        'Kampus UJ Kraków',
        'ul. Gronostajowa 7',
        'Kraków',
        'serwis@uj-kampus-demo.pl',
        '+48 12 664 50 00',
        50.028600,
        19.905000
    );

INSERT INTO assets (
    client_id, category_id, assigned_technician_id,
    name, serial_number, status, manufacturer, model, production_year,
    udt_number, location_details, last_inspection_at, next_inspection_at,
    udt_valid_until, operating_hours
) VALUES
    (
        (SELECT id FROM clients WHERE name = 'Szpital Uniwersytecki Kraków'),
        (SELECT id FROM asset_categories WHERE name = 'Dźwigi i Windy Osobowe'),
        (SELECT id FROM users WHERE email = 'anna.zielinska@assetfix.ai'),
        'Winda Szpitalna Schindler 5500',
        'ELEV-SCH-5501',
        'IN_REPAIR',
        'Schindler',
        '5500 AP',
        2019,
        'UDT-KRK-ELEV-2201',
        'Pawilon C, Szyb ewakuacyjny',
        CURRENT_DATE - INTERVAL '160 days',
        CURRENT_DATE + INTERVAL '8 days',
        CURRENT_DATE + INTERVAL '120 days',
        22100
    ),
    (
        (SELECT id FROM clients WHERE name = 'Galeria Krakowska'),
        (SELECT id FROM asset_categories WHERE name = 'Systemy HVAC i Chłodnictwo'),
        (SELECT id FROM users WHERE email = 'piotr.kowalski@assetfix.ai'),
        'Chiller Carrier 30XA 252',
        'HVAC-CAR-0252',
        'OPERATIONAL',
        'Carrier',
        'AquaForce 30XA 252',
        2021,
        NULL,
        'Dach Galerii, maszynownia północna',
        CURRENT_DATE - INTERVAL '80 days',
        CURRENT_DATE + INTERVAL '50 days',
        NULL,
        15420
    ),
    (
        (SELECT id FROM clients WHERE name = 'TAURON Dystrybucja Kraków'),
        (SELECT id FROM asset_categories WHERE name = 'Sprężarki Przemysłowe'),
        (SELECT id FROM users WHERE email = 'piotr.kowalski@assetfix.ai'),
        'Sprężarka Atlas Copco GA 37',
        'COMP-AC-3704',
        'OPERATIONAL',
        'Atlas Copco Airpower',
        'GA 37 VSD+',
        2022,
        'UDT-KRK-ZB-4401',
        'Stacja transformatorowa, hala B',
        CURRENT_DATE - INTERVAL '40 days',
        CURRENT_DATE + INTERVAL '140 days',
        CURRENT_DATE + INTERVAL '400 days',
        6120
    ),
    (
        (SELECT id FROM clients WHERE name = 'Tauron Arena Kraków'),
        (SELECT id FROM asset_categories WHERE name = 'Dźwigi i Windy Osobowe'),
        (SELECT id FROM users WHERE email = 'anna.zielinska@assetfix.ai'),
        'Winda Panoramiczna Arena P1',
        'ELEV-ARN-1001',
        'OPERATIONAL',
        'KONE Corporation',
        'MonoSpace 700',
        2014,
        'UDT-KRK-ELEV-1001',
        'Hol główny, szyb panoramiczny',
        CURRENT_DATE - INTERVAL '200 days',
        CURRENT_DATE + INTERVAL '18 days',
        CURRENT_DATE + INTERVAL '90 days',
        18800
    ),
    (
        (SELECT id FROM clients WHERE name = 'Kampus UJ Kraków'),
        (SELECT id FROM asset_categories WHERE name = 'Systemy HVAC i Chłodnictwo'),
        (SELECT id FROM users WHERE email = 'marek.nowak@assetfix.ai'),
        'Centrala Wentylacyjna Swegon Gold RX',
        'HVAC-SWG-4410',
        'OPERATIONAL',
        'Swegon',
        'GOLD RX 25',
        2020,
        NULL,
        'Budynek D, maszynownia dachowa',
        CURRENT_DATE - INTERVAL '70 days',
        CURRENT_DATE + INTERVAL '110 days',
        NULL,
        9800
    ),
    (
        (SELECT id FROM clients WHERE name = 'Azoty Tarnów Operations'),
        (SELECT id FROM asset_categories WHERE name = 'Maszyny Produkcyjne CNC'),
        (SELECT id FROM users WHERE email = 'lukasz.wojcik@assetfix.ai'),
        'Tokarka CNC Okuma LB3000',
        'CNC-OKU-3001',
        'OPERATIONAL',
        'Okuma',
        'LB3000 EX II',
        2018,
        NULL,
        'Wydział Utrzymania Ruchu, stanowisko 2',
        CURRENT_DATE - INTERVAL '55 days',
        CURRENT_DATE + INTERVAL '75 days',
        NULL,
        13440
    );

UPDATE assets SET approval_status = 'APPROVED' WHERE approval_status = 'PENDING' AND serial_number <> 'TURB-2026-9012';

INSERT INTO tickets (
    asset_id, reported_by, assigned_to,
    title, description, priority, status, ai_suggestion, scheduled_for, created_at, closed_at
) VALUES
    (
        (SELECT id FROM assets WHERE serial_number = 'ELEV-SCH-5501'),
        (SELECT id FROM users WHERE email = 'admin@assetfix.ai'),
        (SELECT id FROM users WHERE email = 'anna.zielinska@assetfix.ai'),
        'Zatrzymanie windy szpitalnej między piętrami',
        'Kabina zatrzymała się między 2. a 3. piętrem pawilonu C, personel zgłasza brak reakcji na wezwanie.',
        'CRITICAL',
        'IN_PROGRESS',
        'Sprawdzić obwód bezpieczeństwa drzwi szybowych oraz enkoder napędu.',
        CURRENT_TIMESTAMP + INTERVAL '5 hours',
        CURRENT_TIMESTAMP - INTERVAL '3 hours',
        NULL
    ),
    (
        (SELECT id FROM assets WHERE serial_number = 'HVAC-CAR-0252'),
        (SELECT id FROM users WHERE email = 'tomasz.kaczmarek@assetfix.ai'),
        (SELECT id FROM users WHERE email = 'piotr.kowalski@assetfix.ai'),
        'Spadek ciśnienia czynnika w chillerze galerii',
        'Sterownik zgłasza alarm niskiego ciśnienia ssania obiegu 1 po nocnym postoju.',
        'HIGH',
        'OPEN',
        'Wykonać próbę szczelności i sprawdzić zawór rozprężny.',
        CURRENT_TIMESTAMP + INTERVAL '3 days',
        CURRENT_TIMESTAMP - INTERVAL '7 hours',
        NULL
    ),
    (
        (SELECT id FROM assets WHERE serial_number = 'COMP-AC-3704'),
        (SELECT id FROM users WHERE email = 'admin@assetfix.ai'),
        NULL,
        'Nadmierne drgania sprężarki na stacji TAURON',
        'Przy pełnym obciążeniu obudowa sprężarki wpada w rezonans, alarm wibracji co kilkanaście minut.',
        'MEDIUM',
        'OPEN',
        NULL,
        NULL,
        CURRENT_TIMESTAMP - INTERVAL '9 hours',
        NULL
    ),
    (
        (SELECT id FROM assets WHERE serial_number = 'ELEV-ARN-1001'),
        (SELECT id FROM users WHERE email = 'admin@assetfix.ai'),
        (SELECT id FROM users WHERE email = 'anna.zielinska@assetfix.ai'),
        'Nierówne poziomowanie kabiny panoramicznej',
        'Kabina zatrzymuje się 3 cm poniżej progu na poziomie 0, ryzyko potknięcia przy wsiadaniu.',
        'HIGH',
        'OPEN',
        'Skalibrować czujniki poziomowania i sprawdzić naciąg lin.',
        CURRENT_TIMESTAMP + INTERVAL '6 days',
        CURRENT_TIMESTAMP - INTERVAL '11 hours',
        NULL
    ),
    (
        (SELECT id FROM assets WHERE serial_number = 'HVAC-SWG-4410'),
        (SELECT id FROM users WHERE email = 'admin@assetfix.ai'),
        (SELECT id FROM users WHERE email = 'marek.nowak@assetfix.ai'),
        'Zatkany filtr nawiewu na kampusie UJ',
        'Różnica ciśnień na filtrze F7 przekroczyła próg serwisowy, spadek wydajności nawiewu.',
        'LOW',
        'OPEN',
        'Wymienić wkłady filtracyjne i sprawdzić presostat.',
        CURRENT_TIMESTAMP + INTERVAL '5 days',
        CURRENT_TIMESTAMP - INTERVAL '14 hours',
        NULL
    ),
    (
        (SELECT id FROM assets WHERE serial_number = 'CNC-OKU-3001'),
        (SELECT id FROM users WHERE email = 'lukasz.wojcik@assetfix.ai'),
        (SELECT id FROM users WHERE email = 'lukasz.wojcik@assetfix.ai'),
        'Wyciek chłodziwa spod osłony wrzeciona',
        'Podczas toczenia wycieka chłodziwo na prowadnice, stół roboczy jest mokry.',
        'MEDIUM',
        'IN_PROGRESS',
        'Wymienić uszczelnienie osłony wrzeciona i oczyścić odpływ.',
        CURRENT_TIMESTAMP + INTERVAL '8 days',
        CURRENT_TIMESTAMP - INTERVAL '1 day',
        NULL
    ),
    (
        (SELECT id FROM assets WHERE serial_number = 'UTB-JGH-5160'),
        (SELECT id FROM users WHERE email = 'tomasz.kaczmarek@assetfix.ai'),
        (SELECT id FROM users WHERE email = 'anna.zielinska@assetfix.ai'),
        'Uszkodzony czujnik wysokości wideł wózka EKX',
        'Wózek przerywa cykl odkładania palety na 3. poziomie regału.',
        'HIGH',
        'RESOLVED',
        'Wymieniono czujnik wysokości SICK i wykonano jazdę próbną.',
        CURRENT_TIMESTAMP - INTERVAL '2 days',
        CURRENT_TIMESTAMP - INTERVAL '3 days',
        NULL
    ),
    (
        (SELECT id FROM assets WHERE serial_number = 'HVAC-VTS-9022'),
        (SELECT id FROM users WHERE email = 'admin@assetfix.ai'),
        (SELECT id FROM users WHERE email = 'piotr.kowalski@assetfix.ai'),
        'Wymiana paska klinowego wentylatora wywiewnego',
        'Pasek wywiewu centrali Panattoni wykazywał pęknięcia i poślizg.',
        'MEDIUM',
        'CLOSED',
        'Zamontowano nowy pasek i wyregulowano naciąg.',
        CURRENT_TIMESTAMP - INTERVAL '16 days',
        CURRENT_TIMESTAMP - INTERVAL '17 days',
        CURRENT_TIMESTAMP - INTERVAL '15 days'
    ),
    (
        (SELECT id FROM assets WHERE serial_number = 'ELEV-8832-K3'),
        (SELECT id FROM users WHERE email = 'admin@assetfix.ai'),
        (SELECT id FROM users WHERE email = 'piotr.kowalski@assetfix.ai'),
        'Kontrola hamulca bezpieczeństwa po przeglądzie',
        'Po interwencji drzwiowej wykonano test chwytaczy i ogranicznika prędkości.',
        'LOW',
        'CLOSED',
        'Hamulec zadziałał w normie, wpis w dzienniku UDT.',
        CURRENT_TIMESTAMP - INTERVAL '26 days',
        CURRENT_TIMESTAMP - INTERVAL '27 days',
        CURRENT_TIMESTAMP - INTERVAL '25 days'
    ),
    (
        (SELECT id FROM assets WHERE serial_number = 'TURB-2024-9007'),
        (SELECT id FROM users WHERE email = 'admin@assetfix.ai'),
        NULL,
        'Alarm komunikacji SCADA turbiny #07',
        'Turbina na farmie w Ciężkowicach chwilowo nie raportuje mocy do systemu nadrzędnego.',
        'MEDIUM',
        'OPEN',
        NULL,
        NULL,
        CURRENT_TIMESTAMP - INTERVAL '2 hours',
        NULL
    );

-- ============================================================================
-- 7. HISTORIA ZGŁOSZEŃ
-- ============================================================================

INSERT INTO ticket_history (ticket_id, changed_by, old_status, new_status, note, created_at)
SELECT
    t.id,
    t.reported_by,
    NULL,
    'OPEN',
    'Rejestracja zgłoszenia w systemie AssetFix AI',
    t.created_at
FROM tickets t;

INSERT INTO ticket_history (ticket_id, changed_by, old_status, new_status, note, created_at)
SELECT
    t.id,
    COALESCE(t.assigned_to, t.reported_by),
    'OPEN',
    'IN_PROGRESS',
    'Technik przyjął zlecenie i rozpoczął diagnostykę w terenie',
    t.created_at + INTERVAL '2 hours'
FROM tickets t
WHERE t.status IN ('IN_PROGRESS', 'RESOLVED', 'CLOSED');

INSERT INTO ticket_history (ticket_id, changed_by, old_status, new_status, note, created_at)
SELECT
    t.id,
    COALESCE(t.assigned_to, t.reported_by),
    'IN_PROGRESS',
    'RESOLVED',
    'Usterka usunięta, maszyna po testach ruchowych',
    t.created_at + INTERVAL '1 day'
FROM tickets t
WHERE t.status IN ('RESOLVED', 'CLOSED');

INSERT INTO ticket_history (ticket_id, changed_by, old_status, new_status, note, created_at)
SELECT
    t.id,
    t.reported_by,
    'RESOLVED',
    'CLOSED',
    'Protokół zaakceptowany, zgłoszenie zamknięte',
    COALESCE(t.closed_at, t.created_at + INTERVAL '2 days')
FROM tickets t
WHERE t.status = 'CLOSED';

-- ============================================================================
-- 8. PRZYKŁADOWE ZDJĘCIA DO ZGŁOSZEŃ (METADANE)
-- ============================================================================

INSERT INTO ticket_photos (ticket_id, uploaded_by, file_path, original_name, mime_type, size_bytes)
VALUES
    (
        (SELECT id FROM tickets WHERE title = 'Przegrzanie przekładni głównej i spadek ciśnienia oleju'),
        (SELECT id FROM users WHERE email = 'piotr.kowalski@assetfix.ai'),
        'storage/uploads/tickets/1/demo-gearbox-temp.jpg',
        'termowizja-przekladnia-v90.jpg',
        'image/jpeg',
        482310
    ),
    (
        (SELECT id FROM tickets WHERE title = 'Przegrzanie przekładni głównej i spadek ciśnienia oleju'),
        (SELECT id FROM users WHERE email = 'piotr.kowalski@assetfix.ai'),
        'storage/uploads/tickets/1/demo-oil-sightglass.png',
        'wziernik-poziom-oleju.png',
        'image/png',
        319420
    ),
    (
        (SELECT id FROM tickets WHERE title = 'Zacinające się drzwi kabinowe na 3. piętrze'),
        (SELECT id FROM users WHERE email = 'piotr.kowalski@assetfix.ai'),
        'storage/uploads/tickets/2/demo-kone-door-track.jpg',
        'prowadnica-drzwi-pietro3.jpg',
        'image/jpeg',
        265100
    ),
    (
        (SELECT id FROM tickets WHERE title = 'Wyciek z rozdzielacza hydraulicznego osi Y1'),
        (SELECT id FROM users WHERE email = 'anna.zielinska@assetfix.ai'),
        'storage/uploads/tickets/3/demo-hydraulic-manifold.jpg',
        'wyciek-rozdzielacz-y1.jpg',
        'image/jpeg',
        541880
    ),
    (
        (SELECT id FROM tickets WHERE title = 'Awaria falownika napędu jazdy suwnicy RTG #11'),
        (SELECT id FROM users WHERE email = 'karolina.mazur@assetfix.ai'),
        'storage/uploads/tickets/11/demo-rtg-inverter-fault.jpg',
        'panel-falownika-blad-f0042.jpg',
        'image/jpeg',
        198450
    ),
    (
        (SELECT id FROM tickets WHERE title = 'Wymiana zgarniacza osłony teleskopowej osi X'),
        (SELECT id FROM users WHERE email = 'piotr.kowalski@assetfix.ai'),
        'storage/uploads/tickets/10/demo-dmg-wiper-after.jpg',
        'oslona-os-x-po-wymianie.jpg',
        'image/jpeg',
        374900
    );

-- ============================================================================
-- 9. LOGI PRZYPOMNIEŃ CRON (SENT I FAILED)
-- ============================================================================

INSERT INTO reminder_logs (asset_id, reminder_for_date, recipient_email, status, error_message) VALUES
    (
        (SELECT id FROM assets WHERE serial_number = 'TURB-2024-9007'),
        CURRENT_DATE + INTERVAL '45 days',
        'admin@assetfix.ai',
        'SENT',
        NULL
    ),
    (
        (SELECT id FROM assets WHERE serial_number = 'ELEV-4410-OT'),
        CURRENT_DATE + INTERVAL '35 days',
        'admin@assetfix.ai',
        'SENT',
        NULL
    ),
    (
        (SELECT id FROM assets WHERE serial_number = 'CNC-TRP-3005'),
        CURRENT_DATE + INTERVAL '40 days',
        'admin@assetfix.ai',
        'SENT',
        NULL
    ),
    (
        (SELECT id FROM assets WHERE serial_number = 'UTB-JGH-5160'),
        CURRENT_DATE - INTERVAL '3 days',
        'tomasz.kaczmarek@assetfix.ai',
        'FAILED',
        'SMTP connection timeout (symulacja błędu dla testów logowania CRON)'
    );

-- ============================================================================
-- 10. TYPY CERTYFIKATÓW I PRZYPISANIA DO PRACOWNIKÓW
-- ============================================================================

INSERT INTO certificate_types (name, issuer, description) VALUES
    (
        'Świadectwo kwalifikacyjne SEP E1',
        'SEP',
        'Eksploatacja instalacji, urządzeń i sieci elektroenergetycznych do 1 kV'
    ),
    (
        'Świadectwo kwalifikacyjne SEP D1',
        'SEP',
        'Dozór instalacji, urządzeń i sieci elektroenergetycznych do 1 kV'
    ),
    (
        'Uprawnienia UDT – konserwator UTB',
        'UDT',
        'Konserwacja dźwigów osobowych, wciągników i żurawi stacjonarnych'
    ),
    (
        'IRATA Level 1 – prace wysokościowe',
        'IRATA',
        'Dostęp linowy i asekuracja na masztach oraz konstrukcjach wysokich'
    ),
    (
        'Certyfikat F-gaz',
        'UDT',
        'Obsługa urządzeń chłodniczych i klimatyzacyjnych zawierających fluorowane gazy cieplarniane'
    );

INSERT INTO user_certificates (
    user_id, certificate_type_id, certificate_number, issued_on, valid_until
) VALUES
    (
        (SELECT id FROM users WHERE email = 'piotr.kowalski@assetfix.ai'),
        (SELECT id FROM certificate_types WHERE name = 'Świadectwo kwalifikacyjne SEP E1'),
        'SEP-KRK-E1-1042',
        DATE '2023-06-15',
        DATE '2028-06-15'
    ),
    (
        (SELECT id FROM users WHERE email = 'piotr.kowalski@assetfix.ai'),
        (SELECT id FROM certificate_types WHERE name = 'IRATA Level 1 – prace wysokościowe'),
        'IR-KRK-77291',
        DATE '2024-11-04',
        DATE '2027-11-04'
    ),
    (
        (SELECT id FROM users WHERE email = 'anna.zielinska@assetfix.ai'),
        (SELECT id FROM certificate_types WHERE name = 'Świadectwo kwalifikacyjne SEP D1'),
        'SEP-KRK-D1-2088',
        DATE '2024-01-20',
        DATE '2029-01-20'
    ),
    (
        (SELECT id FROM users WHERE email = 'anna.zielinska@assetfix.ai'),
        (SELECT id FROM certificate_types WHERE name = 'Uprawnienia UDT – konserwator UTB'),
        'UDT-W-4412',
        DATE '2023-03-10',
        DATE '2028-03-10'
    ),
    (
        (SELECT id FROM users WHERE email = 'marek.nowak@assetfix.ai'),
        (SELECT id FROM certificate_types WHERE name = 'Świadectwo kwalifikacyjne SEP E1'),
        'SEP-KRK-E1-1190',
        DATE '2022-09-01',
        DATE '2027-09-01'
    ),
    (
        (SELECT id FROM users WHERE email = 'marek.nowak@assetfix.ai'),
        (SELECT id FROM certificate_types WHERE name = 'Certyfikat F-gaz'),
        'FGAZ-KRK-3301',
        DATE '2023-04-12',
        DATE '2028-04-12'
    ),
    (
        (SELECT id FROM users WHERE email = 'lukasz.wojcik@assetfix.ai'),
        (SELECT id FROM certificate_types WHERE name = 'Uprawnienia UDT – konserwator UTB'),
        'UDT-W-5508',
        DATE '2021-08-18',
        DATE '2026-08-18'
    ),
    (
        (SELECT id FROM users WHERE email = 'karolina.mazur@assetfix.ai'),
        (SELECT id FROM certificate_types WHERE name = 'Świadectwo kwalifikacyjne SEP E1'),
        'SEP-KRK-E1-2214',
        DATE '2024-02-02',
        DATE '2029-02-02'
    ),
    (
        (SELECT id FROM users WHERE email = 'karolina.mazur@assetfix.ai'),
        (SELECT id FROM certificate_types WHERE name = 'Uprawnienia UDT – konserwator UTB'),
        'UDT-W-6610',
        DATE '2023-12-01',
        DATE '2028-12-01'
    ),
    (
        (SELECT id FROM users WHERE email = 'dawid.lewandowski@assetfix.ai'),
        (SELECT id FROM certificate_types WHERE name = 'Certyfikat F-gaz'),
        'FGAZ-KRK-4419',
        DATE '2022-05-20',
        DATE '2027-05-20'
    );
