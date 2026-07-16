<?php
/**
 * setup.php
 * ENDESHA FAILI HILI MARA MOJA TU baada ya ku-import db.sql, kisha LIFUTE.
 * Kazi yake: kuunda watumiaji wa awali (Admin/Manager/Cashier) na data
 * chache za mfano ili Dashboard ionekane "hai" wakati wa kuonyesha mteja.
 */

require_once __DIR__ . '/config.php';

$pdo = getDB();

$alreadySetup = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
if ($alreadySetup > 0) {
    die('Setup tayari imeshafanyika (kuna users kwenye database). Kwa usalama, futa faili hili (setup.php) sasa.');
}

/* ---------- 1. Default Users ---------- */
$users = [
    ['admin',   'admin123',   'Msimamizi Mkuu',  'Admin'],
    ['manager', 'manager123', 'Meneja wa Shamba', 'Manager'],
    ['cashier', 'cashier123', 'Mhasibu/Cashier',  'Cashier'],
];
$stmt = $pdo->prepare("INSERT INTO users (username, password_hash, full_name, role) VALUES (?, ?, ?, ?)");
foreach ($users as [$u, $p, $name, $role]) {
    $stmt->execute([$u, password_hash($p, PASSWORD_DEFAULT), $name, $role]);
}

/* ---------- 2. Sample seed data (hiari - kwa demo) ---------- */
$pdo->exec("INSERT INTO investments (item_date, item_name, category, amount, source_supplier) VALUES
    ('2025-03-01','Ardhi ya shamba - ekari 5','Land',20000000,'Muuzaji binafsi'),
    ('2025-06-01','Ujenzi wa banda la nguruwe','Construction',6000000,'Fundi wa eneo')");

$pdo->exec("INSERT INTO cashbook (txn_date, description, account_name, txn_type, payment_method, amount_in, amount_out) VALUES
    ('2026-01-05','Mauzo ya nguruwe 3','Pig Sales','Income','Cash',1500000,0),
    ('2026-01-06','Kununua chakula cha nguruwe','Feed','Expense','Bank',0,450000)");

$pdo->exec("INSERT INTO sales (sale_date, category, description, quantity, unit_price, buyer) VALUES
    (CURDATE(),'Milk Sales','Mauzo ya maziwa ya leo',20,1600,'Mteja wa eneo'),
    (CURDATE(),'Piglet Sales','Watoto wa nguruwe 3',3,150000,'Mzee Kessy')");

$pdo->exec("INSERT INTO expenses (expense_date, category, description, amount, payment_method) VALUES
    (CURDATE(),'Veterinary','Chanjo ya FMD',150000,'Cash'),
    (CURDATE(),'Fuel','Mafuta ya pikipiki',80000,'Mobile Money')");

$pdo->exec("INSERT INTO cattle (category, breed, tag_number, pregnancy_status, vaccination_status) VALUES
    ('Cow','Friesian','T-001','Pregnant','Up to date'),
    ('Cow','Jersey','T-002','Open','Up to date'),
    ('Bull','Friesian','T-003','Unknown','Due'),
    ('Calf','Friesian','T-004','Unknown','Up to date')");

$pdo->exec("INSERT INTO pigs (breed, ear_tag, status) VALUES
    ('Large White','E-101','Pregnant'),
    ('Landrace','E-102','Lactating'),
    ('Large White','E-201','Boar')");

$pdo->exec("INSERT INTO piglets (status) VALUES ('Alive'), ('Alive'), ('Alive')");

$pdo->exec("INSERT INTO feed_stock (feed_type, remaining_kg, min_stock_alert) VALUES
    ('Dairy Meal', 1340, 200),
    ('Pig Grower Meal', 150, 200),
    ('Maize Bran', 1800, 200)");

$pdo->exec("INSERT INTO employees (full_name, position, phone, monthly_salary) VALUES
    ('Juma Hassani','Farm Manager','+255712345678',600000),
    ('Mariam Said','Pig Attendant','+255754222111',280000)");

$pdo->exec("INSERT INTO cattle_health (cattle_id, event_type, description, next_due_date) VALUES
    (1,'Vaccination','FMD Vaccine', DATE_ADD(CURDATE(), INTERVAL 10 DAY))");

$pdo->exec("INSERT INTO breeding (sow_id, service_date, expected_farrowing_date) VALUES
    (2, DATE_SUB(CURDATE(), INTERVAL 100 DAY), DATE_ADD(CURDATE(), INTERVAL 10 DAY))");

$pdo->exec("INSERT INTO calving (cow_id, expected_calving_date) VALUES
    (1, DATE_ADD(CURDATE(), INTERVAL 7 DAY))");

$pdo->exec("INSERT INTO debts (description, amount, is_settled) VALUES
    ('Mkopo wa benki - ununuzi wa jenereta', 1200000, 0)");

// Phase 3 sample data
$pdo->exec("INSERT INTO medicines (medicine_name, supplier, purchase_date, expiry_date, cost, animals_treated) VALUES
    ('FMD Vaccine','Vet Pharma Tanzania','2025-11-01','2026-11-01',250000,15),
    ('Oxytetracycline','AgroVet Supplies','2025-12-01','2026-03-01',90000,8),
    ('Acaricide Spray','AgroVet Supplies','2025-10-15','2026-01-15',60000,20)");

$pdo->exec("INSERT INTO employees (full_name, position, phone, monthly_salary, is_active) VALUES
    ('Juma Hassani','Farm Manager','+255712345678',600000,1),
    ('Mariam Said','Pig Attendant','+255754222111',280000,1),
    ('Peter Mushi','Cattle Attendant','+255765333222',280000,1)");

echo "<h2 style='font-family:Arial'>Setup imekamilika kwa mafanikio</h2>";
echo "<p style='font-family:Arial'>Watumiaji wameundwa: admin/admin123, manager/manager123, cashier/cashier123.</p>";
echo "<p style='font-family:Arial;color:red'><b>MUHIMU: Futa faili hili (setup.php) sasa kwa usalama, kisha nenda <a href='login.php'>login.php</a>.</b></p>";
