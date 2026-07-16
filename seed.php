<?php
/**
 * seed.php — M&M Agriventures Sample Data Seeder
 * ================================================
 * Endesha faili hili MARA MOJA kwenye browser:
 *   http://localhost/mm_agriventures/seed.php
 *
 * Itafanya:
 *   1. Kuunda watumiaji wenye passwords sahihi
 *   2. Kuingiza data zote za mfano (farm, cattle, pigs, fedha, n.k.)
 *
 * MUHIMU: FUTA faili hili baada ya kutumia!
 * ================================================
 */

require_once __DIR__ . '/config.php';

$pdo = getDB();
$errors = [];
$log    = [];

function run(PDO $pdo, string $sql, array $params = [], string $note = ''): void {
    global $log, $errors;
    try {
        $pdo->prepare($sql)->execute($params);
        if ($note) $log[] = "✓ $note";
    } catch (PDOException $e) {
        $errors[] = "✗ $note — " . $e->getMessage();
    }
}

$pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

// ============================================================
// 1. USERS (passwords hashed by PHP — guaranteed to work)
// ============================================================
$pdo->exec("TRUNCATE TABLE users");
$users = [
    ['admin',   'Admin@2026',   'John Mwakalinga',  'Admin'],
    ['manager', 'Manager@2026', 'Halima Juma',       'Manager'],
    ['cashier', 'Cashier@2026', 'Peter Mushi',       'Cashier'],
    ['lawi',    'Owner@2026',   'Lawi Nehemiah',     'Admin'],
];
foreach ($users as [$u, $p, $name, $role]) {
    run($pdo,
        "INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES (?,?,?,?,1)",
        [$u, password_hash($p, PASSWORD_DEFAULT), $name, $role],
        "User: $u / $p ($role)"
    );
}

// ============================================================
// 2. FARM SETTINGS
// ============================================================
$pdo->exec("TRUNCATE TABLE farm_settings");
$settings = [
    ['farm_name','M&M Agriventures'],['farm_location','Morogoro, Tanzania'],
    ['owner_name','John Mwakalinga'],['phone_1','+255 754 123 456'],
    ['phone_2','+255 715 987 654'],['veterinarian','Dr. Amani Shirima'],
    ['vet_phone','+255 765 222 333'],['extension_officer','Bw. Said Hamisi'],
    ['bank_name','CRDB Bank'],['bank_account','0150 234567 00'],['financial_year','2026'],
];
foreach ($settings as [$k,$v]) run($pdo,"INSERT INTO farm_settings (setting_key,setting_value) VALUES (?,?)",[$k,$v]);
$log[]="✓ Farm settings (11)";

// ============================================================
// 3. INVESTMENTS
// ============================================================
$pdo->exec("TRUNCATE TABLE investments");
$investments = [
    ['2025-01-15','Ununuzi wa ardhi - ekari 5','Land',20000000,'Bw. Hassan Salim'],
    ['2025-02-01','Uzio wa shamba (perimeter fence)','Fence',3500000,'ABC Hardware Morogoro'],
    ['2025-03-10','Ujenzi wa banda la nguruwe','Construction',6000000,'Fundi Rajabu'],
    ['2025-04-05','Mfumo wa maji ya jua (solar pump)','Solar/Water',4200000,'SolarTech Tanzania'],
    ['2025-05-20','Mashine ya kusaga chakula','Machinery',3500000,'Farm Equipment Ltd'],
    ['2025-06-01',"Ng'ombe 4 wa maziwa na Madume 1",'Animals',8000000,'Iringa Dairy Farm'],
    ['2025-07-15','Nguruwe 10 (Sows) na Madume 2','Animals',5500000,'Mtwara Piggery'],
    ['2025-08-10',"Ujenzi wa banda la ng'ombe",'Construction',4500000,'Fundi Rajabu'],
    ['2025-09-01','Pikipiki ya shamba','Vehicles',4800000,'Royal Honda Dar'],
    ['2025-10-15','Vifaa vya shamba (feeders, drinkers)','Equipment',950000,'Agrivet Supplies'],
    ['2025-11-01','Jenereta 5KVA','Equipment',2800000,'Power Solutions TZ'],
    ['2025-12-01','Chakula cha awali (stock ya kwanza)','Feed Stock',1800000,'Tanzania Feeds Ltd'],
];
foreach ($investments as $r) run($pdo,"INSERT INTO investments (item_date,item_name,category,amount,source_supplier) VALUES (?,?,?,?,?)",$r);
$log[]="✓ Investments (".count($investments).")";

// ============================================================
// 4. CATTLE
// ============================================================
$pdo->exec("TRUNCATE TABLE cattle");
$cattle=[
    ['Cow','Friesian','T-001','Pregnant','Up to date'],
    ['Cow','Jersey','T-002','Open','Up to date'],
    ['Cow','Friesian','T-003','Pregnant','Up to date'],
    ['Cow','Ayrshire','T-004','Open','Due'],
    ['Bull','Friesian','T-005','Unknown','Up to date'],
    ['Calf','Friesian','T-006','Unknown','Up to date'],
    ['Calf','Jersey','T-007','Unknown','Due'],
    ['Heifer','Friesian','T-008','Unknown','Up to date'],
];
foreach ($cattle as $r) run($pdo,"INSERT INTO cattle (category,breed,tag_number,pregnancy_status,vaccination_status) VALUES (?,?,?,?,?)",$r);
$log[]="✓ Cattle (".count($cattle).")";

// ============================================================
// 5. PIGS
// ============================================================
$pdo->exec("TRUNCATE TABLE pigs");
$pigs=[
    ['Large White','E-101','Pregnant'],['Landrace','E-102','Lactating'],
    ['Large White','E-103','Dry Sow'],['Large White x Landrace','E-104','Pregnant'],
    ['Landrace','E-105','Dry Sow'],['Large White','E-106','Pregnant'],
    ['Duroc','E-107','Dry Sow'],['Large White','E-108','Lactating'],
    ['Landrace','E-109','Dry Sow'],['Large White','E-110','Grower'],
    ['Large White','E-201','Boar'],['Landrace','E-202','Boar'],
    ['Large White','E-301','Finisher'],['Large White','E-302','Finisher'],
    ['Landrace','E-303','Finisher'],
];
foreach ($pigs as $r) run($pdo,"INSERT INTO pigs (breed,ear_tag,status) VALUES (?,?,?)",$r);
$log[]="✓ Pigs (".count($pigs).")";

// ============================================================
// 6. PIGLETS
// ============================================================
$pdo->exec("TRUNCATE TABLE piglets");
$piglets=[
    [2,'E-201','2026-01-20',1.4,'Male','White','Up to date',6.2,'Alive'],
    [2,'E-201','2026-01-20',1.3,'Female','White','Up to date',5.8,'Alive'],
    [2,'E-201','2026-01-20',1.5,'Male','White','Up to date',6.5,'Alive'],
    [2,'E-201','2026-01-20',1.2,'Female','White','Due',5.4,'Alive'],
    [2,'E-201','2026-01-20',1.4,'Male','White/Black','Up to date',6.0,'Alive'],
    [8,'E-202','2026-02-05',1.3,'Female','White','Up to date',4.8,'Alive'],
    [8,'E-202','2026-02-05',1.5,'Male','White','Due',5.2,'Alive'],
    [8,'E-202','2026-02-05',1.1,'Female','White','Up to date',4.5,'Alive'],
];
foreach ($piglets as $r) run($pdo,"INSERT INTO piglets (mother_id,father_tag,birth_date,birth_weight,gender,color,vaccination_status,current_weight,status) VALUES (?,?,?,?,?,?,?,?,?)",$r);
$log[]="✓ Piglets (".count($piglets).")";

// ============================================================
// 7. BREEDING
// ============================================================
$pdo->exec("TRUNCATE TABLE breeding");
$breeding=[
    [1,11,'Large White','2025-12-01','2026-03-25','Confirmed','Kwanza kuzaa'],
    [3,11,'Large White','2025-12-10','2026-04-03','Confirmed',''],
    [4,12,'Large White x Landrace','2026-01-05','2026-04-29','Confirmed','Second litter'],
    [6,11,'Large White','2026-01-15','2026-05-09','Pending',''],
    [7,12,'Duroc x Landrace','2026-02-01','2026-05-26','Not Confirmed',''],
];
foreach ($breeding as $r) run($pdo,"INSERT INTO breeding (sow_id,boar_id,breed,service_date,expected_farrowing_date,confirmation_status,remarks) VALUES (?,?,?,?,?,?,?)",$r);
$log[]="✓ Breeding (".count($breeding).")";

// ============================================================
// 8. FARROWING
// ============================================================
$pdo->exec("TRUNCATE TABLE farrowing");
$farrowing=[
    [2,'2026-01-20',9,1,0,1,1.36,0,0,'2026-02-17'],
    [8,'2026-02-05',8,0,0,0,1.30,0,0,'2026-03-05'],
];
foreach ($farrowing as $r) run($pdo,"INSERT INTO farrowing (sow_id,farrowing_date,live_born,stillborn,mummified,weak_piglets,avg_birth_weight,fostered,deaths,weaning_date) VALUES (?,?,?,?,?,?,?,?,?,?)",$r);
$log[]="✓ Farrowing (".count($farrowing).")";

// ============================================================
// 9. CATTLE HEALTH
// ============================================================
$pdo->exec("TRUNCATE TABLE cattle_health");
$health=[
    [1,'2025-12-01','Vaccination','FMD Vaccine','FMD-Vac 250ml','Dr. Amani Shirima',35000,0,'2026-06-01'],
    [2,'2025-12-01','Vaccination','FMD Vaccine','FMD-Vac 250ml','Dr. Amani Shirima',35000,0,'2026-06-01'],
    [3,'2025-12-01','Vaccination','FMD Vaccine','FMD-Vac 250ml','Dr. Amani Shirima',35000,0,'2026-06-01'],
    [4,'2025-12-01','Vaccination','FMD Vaccine','FMD-Vac 250ml','Dr. Amani Shirima',35000,0,'2026-06-01'],
    [5,'2025-12-01','Vaccination','FMD Vaccine','FMD-Vac 250ml','Dr. Amani Shirima',35000,0,'2026-06-01'],
    [3,'2026-01-10','Treatment','Tick infestation','Acaricide Spray','Dr. Amani Shirima',18000,3,null],
    [4,'2026-01-20','Vaccination','Lumpy Skin Disease','LSD-Vac','Dr. Amani Shirima',30000,0,'2026-07-20'],
    [1,'2026-02-10','Vaccination','Brucellosis','Brucella Vac','Dr. Amani Shirima',25000,0,'2027-02-10'],
];
foreach ($health as $r) run($pdo,"INSERT INTO cattle_health (cattle_id,event_date,event_type,description,medicine,veterinarian,cost,withdrawal_days,next_due_date) VALUES (?,?,?,?,?,?,?,?,?)",$r);
$log[]="✓ Cattle Health (".count($health).")";

// ============================================================
// 10. CALVING
// ============================================================
$pdo->exec("TRUNCATE TABLE calving");
$calving=[
    [2,'2025-11-15','2025-11-16','Female',32.5,'Alive','Hakuna'],
    [3,'2026-03-20',null,'Unknown',0,'Alive',''],
    [1,'2026-04-10',null,'Unknown',0,'Alive',''],
];
foreach ($calving as $r) run($pdo,"INSERT INTO calving (cow_id,expected_calving_date,actual_calving_date,calf_gender,birth_weight,alive,complications) VALUES (?,?,?,?,?,?,?)",$r);
$log[]="✓ Calving (".count($calving).")";

// ============================================================
// 11. MILK PRODUCTION
// ============================================================
$pdo->exec("TRUNCATE TABLE milk_production");
$milk=[
    [1,'2026-02-10',12.0,10.0,18.0,4.0,1200],[2,'2026-02-10',9.0,8.0,14.0,3.0,1200],
    [3,'2026-02-10',11.0,9.5,17.0,3.5,1200],[4,'2026-02-10',8.5,7.0,13.0,2.5,1200],
    [1,'2026-02-11',12.5,10.5,19.0,4.0,1200],[2,'2026-02-11',9.5,8.5,15.0,3.0,1200],
    [3,'2026-02-11',11.5,9.0,17.5,3.0,1200],[4,'2026-02-11',8.0,7.5,13.0,2.5,1200],
    [1,'2026-02-12',13.0,11.0,20.0,4.0,1200],[2,'2026-02-12',9.0,8.0,14.5,2.5,1200],
];
foreach ($milk as $r) run($pdo,"INSERT INTO milk_production (cattle_id,prod_date,morning_litres,evening_litres,sold_litres,consumed_litres,price_per_litre) VALUES (?,?,?,?,?,?,?)",$r);
$log[]="✓ Milk Production (".count($milk).")";

// ============================================================
// 12. FEED STOCK
// ============================================================
$pdo->exec("TRUNCATE TABLE feed_stock");
$feeds=[
    ['Dairy Meal',850,200],['Pig Grower Meal',420,200],
    ['Pig Finisher Meal',380,200],['Sow & Weaner Meal',290,200],
    ['Maize Bran',1200,300],['Hay/Forage',600,150],
    ['Mineral Supplement',85,100],
];
foreach ($feeds as $r) run($pdo,"INSERT INTO feed_stock (feed_type,remaining_kg,min_stock_alert) VALUES (?,?,?)",$r);
$log[]="✓ Feed Stock (".count($feeds).")";

// ============================================================
// 13. MEDICINES
// ============================================================
$pdo->exec("TRUNCATE TABLE medicines");
$meds=[
    ['FMD Vaccine','Vet Pharma Tanzania','2025-11-01','2026-11-01',250000,15],
    ['Oxytetracycline','AgroVet Supplies','2025-12-01','2026-06-01',90000,8],
    ['Acaricide Spray','AgroVet Supplies','2025-10-15','2026-04-15',60000,20],
    ['LSD Vaccine','Vet Pharma Tanzania','2025-12-20','2026-12-20',180000,6],
    ['Brucella Vaccine','Vet Pharma Tanzania','2026-01-10','2027-01-10',120000,4],
    ['Ivermectin','AgroVet Supplies','2025-09-01','2026-03-01',45000,12],
    ['Vitamins Complex','AgroVet Supplies','2026-01-01','2027-01-01',38000,30],
];
foreach ($meds as $r) run($pdo,"INSERT INTO medicines (medicine_name,supplier,purchase_date,expiry_date,cost,animals_treated) VALUES (?,?,?,?,?,?)",$r);
$log[]="✓ Medicines (".count($meds).")";

// ============================================================
// 14. EMPLOYEES
// ============================================================
$pdo->exec("TRUNCATE TABLE employees");
$emps=[
    ['Juma Hassani','Farm Manager','+255 712 345 678',600000,1],
    ['Mariam Said','Pig Attendant','+255 754 222 111',280000,1],
    ['Peter Mushi','Cattle Attendant','+255 765 333 222',280000,1],
    ['Asha Rajabu','General Labourer','+255 678 444 333',220000,1],
    ['Hamisi Omar','Night Guard','+255 712 555 444',200000,1],
    ['Fatuma Ally','Milk Handler','+255 754 666 555',240000,1],
];
foreach ($emps as $r) run($pdo,"INSERT INTO employees (full_name,position,phone,monthly_salary,is_active) VALUES (?,?,?,?,?)",$r);
$log[]="✓ Employees (".count($emps).")";

// ============================================================
// 15. PAYROLL
// ============================================================
$pdo->exec("TRUNCATE TABLE payroll");
$payroll=[
    [1,'January 2026',600000,50000,0,60000,490000],[2,'January 2026',280000,0,0,28000,252000],
    [3,'January 2026',280000,20000,0,28000,232000],[4,'January 2026',220000,0,0,22000,198000],
    [5,'January 2026',200000,0,0,20000,180000],[6,'January 2026',240000,0,0,24000,216000],
    [1,'February 2026',600000,0,0,60000,540000],[2,'February 2026',280000,0,0,28000,252000],
    [3,'February 2026',280000,0,0,28000,252000],[4,'February 2026',220000,20000,0,22000,178000],
    [5,'February 2026',200000,0,0,20000,180000],[6,'February 2026',240000,0,0,24000,216000],
];
foreach ($payroll as $r) run($pdo,"INSERT INTO payroll (employee_id,pay_month,gross_salary,advance,other_deductions,nssf_deduction,net_salary) VALUES (?,?,?,?,?,?,?)",$r);
$log[]="✓ Payroll (".count($payroll).")";

// ============================================================
// 16. CASHBOOK
// ============================================================
$pdo->exec("TRUNCATE TABLE cashbook");
$cb=[
    ['2026-01-05','Mauzo ya nguruwe 3 (finisher)','Pig Sales','Income','Cash',1500000,0],
    ['2026-01-06',"Ununuzi wa chakula cha nguruwe",'Feed','Expense','Bank',0,450000],
    ['2026-01-08','Mafuta ya pikipiki','Fuel','Expense','Mobile Money',0,80000],
    ['2026-01-10','Mauzo ya maziwa - wiki 1','Milk Sales','Income','Cash',320000,0],
    ['2026-01-12',"Chanjo ya FMD - ng'ombe 5",'Veterinary','Expense','Cash',0,175000],
    ['2026-01-15','Mauzo ya watoto wa nguruwe 5','Piglet Sales','Income','Bank',750000,0],
    ['2026-01-18','Mishahara ya Januari','Salaries','Expense','Bank',0,1568000],
    ['2026-01-20','Mauzo ya samadi - magunia 10','Manure Sales','Income','Cash',60000,0],
    ['2026-01-22','Huduma ya jenereta','Repairs','Expense','Cash',0,120000],
    ['2026-01-25','Mauzo ya maziwa - wiki 2','Milk Sales','Income','Cash',340000,0],
    ['2026-01-28','Umeme wa shamba - Januari','Electricity','Expense','Bank',0,95000],
    ['2026-01-30','Mauzo ya nguruwe 2 (finisher)','Pig Sales','Income','Bank',1300000,0],
    ['2026-02-03','Ununuzi wa dawa za mifugo','Veterinary','Expense','Cash',0,233000],
    ['2026-02-05','Mauzo ya maziwa - wiki 1 Feb','Milk Sales','Income','Cash',360000,0],
    ['2026-02-08',"Chakula cha ng'ombe (dairy meal)",'Feed','Expense','Bank',0,340000],
    ['2026-02-10','Mauzo ya maziwa - wiki 2 Feb','Milk Sales','Income','Mobile Money',375000,0],
    ['2026-02-12','Mafuta na usafiri','Transport','Expense','Cash',0,65000],
    ['2026-02-15','Mauzo ya nguruwe 4 (grower)','Pig Sales','Income','Cash',1200000,0],
    ['2026-02-18','Mishahara ya Februari','Salaries','Expense','Bank',0,1618000],
    ['2026-02-20','Mauzo ya maziwa - wiki 3 Feb','Milk Sales','Income','Cash',390000,0],
    ['2026-02-22','Ukarabati wa banda','Repairs','Expense','Cash',0,180000],
    ['2026-02-25','Mauzo ya watoto wa nguruwe 3','Piglet Sales','Income','Bank',450000,0],
    ['2026-02-28','Umeme wa shamba - Februari','Electricity','Expense','Bank',0,95000],
    ['2026-03-01','Mauzo ya maziwa - wiki 1 Mar','Milk Sales','Income','Cash',410000,0],
    ['2026-03-05','Chakula kipya cha nguruwe','Feed','Expense','Bank',0,520000],
    ['2026-03-10','Mauzo ya samadi - magunia 15','Manure Sales','Income','Cash',90000,0],
];
foreach ($cb as $r) run($pdo,"INSERT INTO cashbook (txn_date,description,account_name,txn_type,payment_method,amount_in,amount_out) VALUES (?,?,?,?,?,?,?)",$r);
$log[]="✓ Cashbook (".count($cb).")";

// ============================================================
// 17. SALES
// ============================================================
$pdo->exec("TRUNCATE TABLE sales");
$sales=[
    ['2026-01-05','Pig Sales','Nguruwe wakubwa 3',3,500000,'Machapisho Butchery'],
    ['2026-01-10','Milk Sales','Maziwa wiki 1 Januari',267,1200,'Mteja wa Eneo'],
    ['2026-01-15','Piglet Sales','Watoto wa nguruwe 5',5,150000,'Mzee Kessy'],
    ['2026-01-20','Manure Sales','Samadi - magunia 10',10,6000,'Mkulima jirani'],
    ['2026-01-25','Milk Sales','Maziwa wiki 2 Januari',283,1200,'Mteja wa Eneo'],
    ['2026-01-30','Pig Sales','Nguruwe wakubwa 2',2,650000,'Sekela Butcher'],
    ['2026-02-05','Milk Sales','Maziwa wiki 1 Februari',300,1200,'Mteja wa Eneo'],
    ['2026-02-10','Milk Sales','Maziwa wiki 2 Februari',312,1200,'Mteja wa Eneo'],
    ['2026-02-15','Pig Sales','Nguruwe (grower) 4',4,300000,'Mzee Hamisi'],
    ['2026-02-20','Milk Sales','Maziwa wiki 3 Februari',325,1200,'Mteja wa Eneo'],
    ['2026-02-25','Piglet Sales','Watoto wa nguruwe 3',3,150000,'Bwana Musa'],
    ['2026-03-01','Milk Sales','Maziwa wiki 1 Machi',341,1200,'Mteja wa Eneo'],
    ['2026-03-10','Manure Sales','Samadi - magunia 15',15,6000,'Mkulima jirani'],
];
foreach ($sales as $r) run($pdo,"INSERT INTO sales (sale_date,category,description,quantity,unit_price,buyer) VALUES (?,?,?,?,?,?)",$r);
$log[]="✓ Sales (".count($sales).")";

// ============================================================
// 18. EXPENSES
// ============================================================
$pdo->exec("TRUNCATE TABLE expenses");
$exp=[
    ['2026-01-06','Feed','Chakula cha nguruwe - Pig Grower',450000,'Bank'],
    ['2026-01-08','Fuel','Mafuta ya pikipiki',80000,'Mobile Money'],
    ['2026-01-12','Veterinary','Chanjo ya FMD na LSD',175000,'Cash'],
    ['2026-01-18','Salaries','Mishahara ya Januari',1568000,'Bank'],
    ['2026-01-22','Repairs','Huduma ya jenereta',120000,'Cash'],
    ['2026-01-28','Electricity','Umeme wa shamba',95000,'Bank'],
    ['2026-02-03','Veterinary','Dawa za mifugo',233000,'Cash'],
    ['2026-02-08','Feed',"Dairy Meal - ng'ombe",340000,'Bank'],
    ['2026-02-12','Transport','Usafiri wa mauzo',65000,'Cash'],
    ['2026-02-18','Salaries','Mishahara ya Februari',1618000,'Bank'],
    ['2026-02-22','Repairs','Ukarabati wa banda la nguruwe',180000,'Cash'],
    ['2026-02-28','Electricity','Umeme wa shamba',95000,'Bank'],
    ['2026-03-05','Feed','Chakula kipya - Pig Finisher Meal',520000,'Bank'],
    ['2026-03-08','Security','Malipo ya ulinzi - Machi',200000,'Mobile Money'],
    ['2026-03-10','Fuel','Mafuta ya pikipiki',75000,'Cash'],
];
foreach ($exp as $r) run($pdo,"INSERT INTO expenses (expense_date,category,description,amount,payment_method) VALUES (?,?,?,?,?)",$r);
$log[]="✓ Expenses (".count($exp).")";

// ============================================================
// 19. BANK REGISTER
// ============================================================
$pdo->exec("TRUNCATE TABLE bank_register");
$bank=[
    ['2025-12-01','Mtaji wa kuanzisha shamba',5000000,0,0,'Fedha za kuanzisha'],
    ['2026-01-06','Malipo ya chakula cha nguruwe',0,450000,0,'Tanzania Feeds Ltd'],
    ['2026-01-15','Mapato ya mauzo ya watoto',750000,0,0,'Mzee Kessy'],
    ['2026-01-18','Mishahara ya Januari',0,1568000,0,'Wafanyakazi 6'],
    ['2026-01-28','Umeme wa shamba',0,95000,0,'TANESCO'],
    ['2026-01-30','Mauzo ya nguruwe',1300000,0,0,'Sekela Butcher'],
    ['2026-02-08',"Dairy Meal - chakula cha ng'ombe",0,340000,0,'Morogoro Feeds'],
    ['2026-02-18','Mishahara ya Februari',0,1618000,0,'Wafanyakazi 6'],
    ['2026-02-25','Mauzo ya watoto wa nguruwe',450000,0,0,'Bwana Musa'],
    ['2026-02-28','Umeme wa shamba',0,95000,0,'TANESCO'],
    ['2026-03-05','Pig Finisher Meal',0,520000,0,'Tanzania Feeds Ltd'],
];
foreach ($bank as $r) run($pdo,"INSERT INTO bank_register (txn_date,description,deposit,withdrawal,transfer,notes) VALUES (?,?,?,?,?,?)",$r);
$log[]="✓ Bank Register (".count($bank).")";

// ============================================================
// 20. MOBILE MONEY
// ============================================================
$pdo->exec("TRUNCATE TABLE mobile_money");
$mm=[
    ['2026-01-08','M-Pesa','Malipo ya mafuta ya pikipiki',0,80000],
    ['2026-01-10','Airtel Money','Mteja - malipo ya maziwa',120000,0],
    ['2026-01-20','M-Pesa','Mteja - samadi',60000,0],
    ['2026-02-10','M-Pesa','Malipo ya maziwa wiki 2',375000,0],
    ['2026-02-12','Airtel Money','Mafuta na usafiri',0,65000],
    ['2026-03-08','M-Pesa','Malipo ya ulinzi',0,200000],
    ['2026-03-10','M-Pesa','Mauzo ya samadi',90000,0],
];
foreach ($mm as $r) run($pdo,"INSERT INTO mobile_money (txn_date,provider,description,money_in,money_out) VALUES (?,?,?,?,?)",$r);
$log[]="✓ Mobile Money (".count($mm).")";

// ============================================================
// 21. DEBTS
// ============================================================
$pdo->exec("TRUNCATE TABLE debts");
$debts=[
    ["Mkopo wa benki - ununuzi wa jenereta",'CRDB Bank',1200000,'2026-06-30',0,null],
    ["Mkopo wa ununuzi wa ng'ombe",'NMB Bank',2500000,'2026-12-31',0,null],
    ['Mkopo wa mbolea na mbegu','TADB',800000,'2026-04-30',0,null],
    ['Deni la vifaa vya shamba','ABC Hardware',350000,'2026-03-31',0,null],
    ["Mkopo wa ujenzi - banda la ng'ombe",'Fundi Rajabu',900000,'2025-12-31',1,'2026-01-15'],
];
foreach ($debts as $r) run($pdo,"INSERT INTO debts (description,creditor,amount,due_date,is_settled,settled_date) VALUES (?,?,?,?,?,?)",$r);
$log[]="✓ Debts (".count($debts).")";

// ============================================================
// 22. FEED CONSUMPTION
// ============================================================
$pdo->exec("TRUNCATE TABLE feed_consumption");
$fc=[
    ['2026-01-06','Pigs','Pig Grower Meal',80,12,'Chakula cha asubuhi na jioni'],
    ['2026-01-07','Cattle','Dairy Meal',60,4,"Kulisha ng'ombe wa maziwa"],
    ['2026-01-08','Piglets','Sow & Weaner Meal',20,9,'Watoto wanaoanza kula'],
    ['2026-01-09','Pigs','Pig Finisher Meal',70,10,'Finisher pigs'],
    ['2026-01-10','Cattle','Maize Bran',40,4,'Nyongeza ya chakula'],
    ['2026-02-05','Pigs','Pig Grower Meal',85,13,'Chakula cha siku'],
    ['2026-02-06','Cattle','Dairy Meal',65,4,"Kulisha ng'ombe wa maziwa"],
    ['2026-02-07','Piglets','Sow & Weaner Meal',25,17,'Watoto wapya kutoka farrowing'],
    ['2026-03-01','Pigs','Pig Finisher Meal',75,10,'Finisher - karibu kuuzwa'],
    ['2026-03-02','Cattle','Dairy Meal',60,4,'Chakula cha asubuhi'],
];
foreach ($fc as $r) run($pdo,"INSERT INTO feed_consumption (cons_date,animal_group,feed_type,quantity_kg,number_of_animals,notes) VALUES (?,?,?,?,?,?)",$r);
$log[]="✓ Feed Consumption (".count($fc).")";

// ============================================================
// 23. GROWTH
// ============================================================
$pdo->exec("TRUNCATE TABLE growth");
$growth=[
    ['Pig',11,'2026-01-01',210,65,'Uzito wa mwanzo wa mwaka'],
    ['Pig',11,'2026-02-01',219,0,'Ongezeko la kawaida'],
    ['Pig',12,'2026-01-01',185,58,'Uzito wa mwanzo wa mwaka'],
    ['Pig',12,'2026-02-01',192,0,'Ongezeko la kawaida'],
    ['Pig',13,'2026-01-01',55,80,'Finisher - karibu kuuzwa'],
    ['Pig',13,'2026-02-01',75,0,'Ongezeko kubwa'],
    ['Pig',14,'2026-01-01',52,80,'Finisher group'],
    ['Pig',14,'2026-02-01',72,0,'Ongezeko kubwa'],
    ['Cattle',1,'2026-01-01',415,0,'Uzito wa mwanzo wa mwaka'],
    ['Cattle',1,'2026-02-01',422,0,'Uzito - mwezi 2'],
    ['Cattle',5,'2026-01-01',640,0,"Ng'ombe Madume - healthy"],
];
foreach ($growth as $r) run($pdo,"INSERT INTO growth (animal_type,animal_id,weigh_date,weight_kg,feed_used_kg,notes) VALUES (?,?,?,?,?,?)",$r);
$log[]="✓ Growth (".count($growth).")";

// ============================================================
// 24. WEANING
// ============================================================
$pdo->exec("TRUNCATE TABLE weaning");
$weaning=[
    [1,'2026-01-20','2026-02-17',28,6.5,'Weaner Pen A'],
    [2,'2026-01-20','2026-02-17',28,6.0,'Weaner Pen A'],
    [3,'2026-01-20','2026-02-17',28,6.8,'Weaner Pen A'],
    [4,'2026-01-20','2026-02-17',28,5.8,'Weaner Pen A'],
    [5,'2026-01-20','2026-02-17',28,6.3,'Weaner Pen A'],
];
foreach ($weaning as $r) run($pdo,"INSERT INTO weaning (piglet_id,birth_date,weaning_date,age_at_weaning,weaning_weight,transferred_to) VALUES (?,?,?,?,?,?)",$r);
$log[]="✓ Weaning (".count($weaning).")";

// ============================================================
// 25. INVOICES
// ============================================================
$pdo->exec("TRUNCATE TABLE invoice_items");
$pdo->exec("TRUNCATE TABLE invoices");
run($pdo,"INSERT INTO invoices (id,invoice_no,invoice_date,customer_name,customer_phone,payment_method,total_amount,created_by) VALUES (1,'RC-0001','2026-01-15','Mzee Kessy','+255 754 111 222','Cash',750000,'Peter Mushi')",[]);
run($pdo,"INSERT INTO invoices (id,invoice_no,invoice_date,customer_name,customer_phone,payment_method,total_amount,created_by) VALUES (2,'RC-0002','2026-01-30','Sekela Butcher','+255 715 333 444','Bank',1300000,'Peter Mushi')",[]);
run($pdo,"INSERT INTO invoices (id,invoice_no,invoice_date,customer_name,customer_phone,payment_method,total_amount,created_by) VALUES (3,'RC-0003','2026-02-15','Mzee Hamisi','+255 712 555 666','Cash',1200000,'Peter Mushi')",[]);
run($pdo,"INSERT INTO invoice_items (invoice_id,description,quantity,unit_price) VALUES (1,'Watoto wa nguruwe (weaned piglets)',5,150000)",[]);
run($pdo,"INSERT INTO invoice_items (invoice_id,description,quantity,unit_price) VALUES (2,'Nguruwe wakubwa (finisher)',2,650000)",[]);
run($pdo,"INSERT INTO invoice_items (invoice_id,description,quantity,unit_price) VALUES (3,'Nguruwe (grower) hatua ya pili',4,300000)",[]);
$log[]="✓ Invoices (3) na Items (3)";

$pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

$totalTables = count($log);
$totalErrors = count($errors);
?>
<!DOCTYPE html><html lang="sw">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Seed Data — M&M Agriventures</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:Arial,sans-serif;background:#f0f4f8;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
.card{background:#fff;border-radius:16px;box-shadow:0 4px 28px rgba(0,0,0,.12);padding:36px 32px;max-width:620px;width:100%}
h1{color:#1F4E78;font-size:22px;margin-bottom:6px}
.sub{color:#595959;font-size:13px;margin-bottom:22px}
.success-banner{background:#EAF7ED;border-left:4px solid #2E7D32;color:#1d6b2c;padding:14px 16px;border-radius:9px;margin-bottom:20px;font-weight:600}
.error-banner{background:#FDEDEE;border-left:4px solid #C00000;color:#8a0000;padding:14px 16px;border-radius:9px;margin-bottom:20px}
.log-wrap{max-height:240px;overflow-y:auto;background:#f8fafc;border-radius:9px;padding:14px;margin-bottom:20px;font-size:13px;line-height:1.9;border:1px solid #e0e7ef}
.log-wrap .ok{color:#1d6b2c}
.log-wrap .err{color:#8a0000}
table{width:100%;border-collapse:collapse;margin-bottom:20px}
th{background:#1F4E78;color:#fff;padding:10px 12px;text-align:left;font-size:12.5px}
td{padding:10px 12px;border-bottom:1px solid #eee;font-size:13.5px}
tr:nth-child(even) td{background:#f7f9fc}
code{background:#f0f4f8;padding:2px 8px;border-radius:5px;font-size:13px;font-weight:700;color:#1F4E78}
.badge{display:inline-block;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:700}
.Admin{background:#1F4E78;color:#fff}.Manager{background:#2E7D32;color:#fff}.Cashier{background:#ED7D31;color:#fff}
.warn{background:#FFF6E0;border-left:4px solid #BF8F00;color:#7a5b00;padding:14px 16px;border-radius:9px;margin-bottom:20px;font-size:13.5px}
.btn{display:inline-block;padding:12px 28px;background:#1F4E78;color:#fff;border-radius:9px;font-weight:700;font-size:14px;text-decoration:none}
.btn:hover{background:#16395a}
</style>
</head>
<body>
<div class="card">
  <h1>&#127807; Seed Data — <?= $totalErrors===0 ? 'Imekamilika!' : 'Makosa Yalitokea' ?></h1>
  <p class="sub">M&M Agriventures Farm Management System</p>

  <?php if ($totalErrors===0): ?>
    <div class="success-banner">&#9989; Data zote (<?=$totalTables?> jedwali) zimeingizwa kwa mafanikio!</div>
  <?php else: ?>
    <div class="error-banner">&#9888; Makosa <?=$totalErrors?> yalitokea. Angalia orodha hapa chini.</div>
  <?php endif; ?>

  <div class="log-wrap">
    <?php foreach ($log as $l): ?><div class="ok"><?=htmlspecialchars($l)?></div><?php endforeach; ?>
    <?php foreach ($errors as $e): ?><div class="err"><?=htmlspecialchars($e)?></div><?php endforeach; ?>
  </div>

  <h2 style="font-size:15px;color:#1F4E78;margin-bottom:12px;">&#128274; Akaunti za Kuingia</h2>
  <table>
    <thead><tr><th>Username</th><th>Password</th><th>Jina</th><th>Role</th></tr></thead>
    <tbody>
      <?php foreach ($users as [$u,$p,$name,$role]): ?>
        <tr><td><code><?=htmlspecialchars($u)?></code></td><td><code><?=htmlspecialchars($p)?></code></td><td><?=htmlspecialchars($name)?></td><td><span class="badge <?=htmlspecialchars($role)?>"><?=htmlspecialchars($role)?></span></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <div class="warn">&#9888; <b>MUHIMU:</b> Nakili passwords hapo juu, kisha <b>FUTA faili hili</b> (seed.php) mara moja kutoka htdocs kwa usalama.</div>

  <a href="login.php" class="btn">&#8594; Ingia Sasa (Login)</a>
</div>
</body>
</html>
