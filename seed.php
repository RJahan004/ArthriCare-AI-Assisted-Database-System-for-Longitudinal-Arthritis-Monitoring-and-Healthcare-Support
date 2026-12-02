<?php
// Local-only, repeat-safe fictional demo data seeder for ArthriCare.
$remote = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($remote, ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('This demo seeder is available only from the local computer.');
}
require_once __DIR__ . '/db_connect.php';

function seed_ref(mysqli $db, string $table, string $nameColumn, string $name, array $extra): int {
    $pkMap = ['DISEASE'=>'disease_id', 'SYMPTOM'=>'symptom_id', 'JOINT'=>'joint_id', 'MEDICATION'=>'medication_id'];
    if (!isset($pkMap[$table])) throw new RuntimeException('Unsupported seed reference table.');
    $pk = $pkMap[$table];
    $stmt = $db->prepare("SELECT `{$pk}` AS id FROM `{$table}` WHERE `{$nameColumn}` = ? LIMIT 1");
    $stmt->bind_param('s', $name); $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if ($row) return (int)$row['id'];
    $fields = array_merge([$nameColumn => $name], $extra);
    $cols = array_keys($fields);
    $sql = 'INSERT INTO `' . $table . '` (`' . implode('`,`', $cols) . '`) VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
    $stmt = $db->prepare($sql);
    $types = str_repeat('s', count($fields));
    $values = array_values($fields);
    $stmt->bind_param($types, ...$values); $stmt->execute();
    return (int)$db->insert_id;
}

function seed_patient(mysqli $db, array $p): array {
    $find = $db->prepare('SELECT patient_id, nid, email, full_name FROM PATIENT WHERE nid = ? OR email = ? LIMIT 1');
    $find->bind_param('ss', $p['nid'], $p['email']); $find->execute();
    $existing = $find->get_result()->fetch_assoc();
    if ($existing) {
        $patientId = (int)$existing['patient_id'];
        // Update only the display name when BOTH demo identifiers match. Preserve all existing records and credentials.
        if ($existing['nid'] === $p['nid'] && $existing['email'] === $p['email']) {
            if ($existing['full_name'] !== $p['full_name']) {
                $rename = $db->prepare('UPDATE PATIENT SET full_name = ? WHERE patient_id = ?');
                $rename->bind_param('si', $p['full_name'], $patientId); $rename->execute();
                return ['name'=>$p['full_name'], 'patient_id'=>$patientId, 'status'=>'Name updated; existing demo data and password preserved'];
            }
            return ['name'=>$p['full_name'], 'patient_id'=>$patientId, 'status'=>'Already exists; demo data and password preserved'];
        }
        return ['name'=>$existing['full_name'], 'patient_id'=>$patientId, 'status'=>'Identifier conflict; left unchanged'];
    }

    $db->begin_transaction();
    try {
        $hash = password_hash($p['password'], PASSWORD_DEFAULT);
        $stmt = $db->prepare('INSERT INTO PATIENT (nid, full_name, date_of_birth, email, phone, gender, password_hash, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())');
        $stmt->bind_param('sssssss', $p['nid'], $p['full_name'], $p['dob'], $p['email'], $p['phone'], $p['gender'], $hash); $stmt->execute();
        $patientId = (int)$db->insert_id;

        $diseaseRows = [['name'=>$p['disease'], 'description'=>$p['disease_description'], 'date'=>$p['diagnosis_date']]];
        if (!empty($p['additional_diseases'])) $diseaseRows = array_merge($diseaseRows, $p['additional_diseases']);
        $status = 'Fictional demo diagnosis';
        $source = 'Fictional demonstration data';
        foreach ($diseaseRows as $dx) {
            $diseaseId = seed_ref($db, 'DISEASE', 'disease_name', $dx['name'], ['description'=>$dx['description']]);
            $stmt = $db->prepare('INSERT INTO PATIENT_DISEASE (patient_id, disease_id, diagnosis_date, disease_status, diagnosis_source) VALUES (?, ?, ?, ?, ?)');
            $stmt->bind_param('iisss', $patientId, $diseaseId, $dx['date'], $status, $source); $stmt->execute();
        }

        $visitIds = [];
        foreach ($p['visits'] as $v) {
            $stmt = $db->prepare('INSERT INTO CLINICAL_VISIT (patient_id, visit_date, visit_type, patient_notes) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('isss', $patientId, $v['date'], $v['type'], $v['notes']); $stmt->execute();
            $visitIds[] = (int)$db->insert_id;
        }

        foreach ($p['symptoms'] as $sym) {
            $symptomId = seed_ref($db, 'SYMPTOM', 'symptom_name', $sym['name'], ['description'=>'Fictional symptom label for local ArthriCare demonstration only.']);
            $visitId = $visitIds[0] ?? null;
            $stmt = $db->prepare('INSERT INTO PATIENT_SYMPTOM (patient_id, symptom_id, visit_id, recorded_date, severity_level, notes) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('iiisis', $patientId, $symptomId, $visitId, $sym['date'], $sym['severity'], $sym['notes']); $stmt->execute();
        }

        foreach ($p['joints'] as $joint) {
            $jointId = seed_ref($db, 'JOINT', 'joint_name', $joint['name'], ['body_region'=>$joint['region']]);
            $visitId = $visitIds[0] ?? null;
            $stmt = $db->prepare('INSERT INTO AFFECTED_JOINT (patient_id, joint_id, visit_id, recorded_date, laterality, notes) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('iiisss', $patientId, $jointId, $visitId, $joint['date'], $joint['side'], $joint['notes']); $stmt->execute();
        }

        foreach ($p['medications'] as $med) {
            $medId = seed_ref($db, 'MEDICATION', 'medication_name', $med['name'], ['medication_type'=>'Demonstration only', 'description'=>'Fictional placeholder medication record. Not a treatment recommendation.']);
            $stmt = $db->prepare('INSERT INTO MEDICATION_HISTORY (patient_id, medication_id, start_date, end_date, dosage, frequency, prescribed_by, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $endDate = $med['end'] !== '' ? $med['end'] : null;
            $stmt->bind_param('iissssss', $patientId, $medId, $med['start'], $endDate, $med['dosage'], $med['frequency'], $med['prescriber'], $med['status']); $stmt->execute();
        }

        foreach ($p['medical'] as $m) {
            $stmt = $db->prepare('INSERT INTO MEDICAL_HISTORY (patient_id, visit_id, history_type, description, recorded_date) VALUES (?, NULL, ?, ?, ?)');
            $stmt->bind_param('isss', $patientId, $m['type'], $m['description'], $m['date']); $stmt->execute();
        }

        $loc = $p['location']; $country = 'Bangladesh';
        $stmt = $db->prepare('INSERT INTO PATIENT_LOCATION (patient_id, address, sub_district, district, country, updated_at) VALUES (?, ?, ?, ?, ?, NOW())');
        $stmt->bind_param('issss', $patientId, $loc['address'], $loc['sub_district'], $loc['district'], $country); $stmt->execute();

        $start = $p['summary_start']; $end = $p['summary_end']; $generated = date('Y-m-d H:i:s'); $summary = 'Fictional demonstration summary. Contains sample patient-entered records only and is not a clinical assessment.';
        $stmt = $db->prepare('INSERT INTO MONITORING_SUMMARY (patient_id, period_start, period_end, generated_at, summary_text) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('issss', $patientId, $start, $end, $generated, $summary); $stmt->execute();

        $db->commit();
        return ['name'=>$p['full_name'], 'patient_id'=>$patientId, 'status'=>'Created'];
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}

$patients = [
    [
        'nid'=>'990000000001','full_name'=>'Faria Rahman','dob'=>'1978-04-12','email'=>'demo.oa@arthricare.local','phone'=>'+8801000000001','gender'=>'Female','password'=>'ArthriDemo!2026A',
        'disease'=>'Osteoarthritis','disease_description'=>'Osteoarthritis reference for the ArthriCare demo.','diagnosis_date'=>'2024-02-12',
        'visits'=>[['date'=>'2026-10-12','type'=>'Follow-up','notes'=>'Fictional demo visit record: patient reviewed previously recorded knee symptoms.'],['date'=>'2026-11-12','type'=>'Follow-up','notes'=>'Fictional demo visit record: patient reviewed symptom history.']],
        'symptoms'=>[['name'=>'Pain','date'=>'2026-10-12','severity'=>5,'notes'=>'Fictional demo entry.'],['name'=>'Stiffness','date'=>'2026-11-12','severity'=>4,'notes'=>'Fictional demo entry.']],
        'joints'=>[['name'=>'Knee','region'=>'Lower limb','date'=>'2026-10-12','side'=>'Both','notes'=>'Fictional demo affected-joint record.']],
        'medications'=>[['name'=>'Demo medication A','start'=>'2026-10-01','end'=>'2026-10-20','dosage'=>'Demo entry only','frequency'=>'Not specified','prescriber'=>'Fictional demo record','status'=>'Historical demo entry']],
        'medical'=>[['type'=>'Medical history','description'=>'Fictional example of a prior musculoskeletal history entry.','date'=>'2026-09-01']],
        'location'=>['address'=>'Demo address, Dhanmondi','sub_district'=>'Dhanmondi','district'=>'Dhaka'],'summary_start'=>'2026-10-01','summary_end'=>'2026-11-12'
    ],
    [
        'nid'=>'990000000002','full_name'=>'Farhan Ahmed','dob'=>'1985-09-23','email'=>'demo.ra@arthricare.local','phone'=>'+8801000000002','gender'=>'Male','password'=>'ArthriDemo!2026B',
        'disease'=>'Rheumatoid Arthritis','disease_description'=>'Rheumatoid arthritis reference for the ArthriCare demo.','diagnosis_date'=>'2023-07-18',
        'visits'=>[['date'=>'2026-09-20','type'=>'Follow-up','notes'=>'Fictional demo visit record: patient reviewed recorded hand and wrist symptoms.'],['date'=>'2026-11-05','type'=>'Review','notes'=>'Fictional demo visit record: patient reviewed longitudinal records.']],
        'symptoms'=>[['name'=>'Swelling','date'=>'2026-09-20','severity'=>6,'notes'=>'Fictional demo entry.'],['name'=>'Fatigue','date'=>'2026-11-05','severity'=>3,'notes'=>'Fictional demo entry.']],
        'joints'=>[['name'=>'Wrist','region'=>'Upper limb','date'=>'2026-09-20','side'=>'Left','notes'=>'Fictional demo affected-joint record.'],['name'=>'Hand','region'=>'Upper limb','date'=>'2026-11-05','side'=>'Both','notes'=>'Fictional demo affected-joint record.']],
        'medications'=>[['name'=>'Demo medication B','start'=>'2026-08-01','end'=>'','dosage'=>'Demo entry only','frequency'=>'Not specified','prescriber'=>'Fictional demo record','status'=>'Current demo entry']],
        'medical'=>[['type'=>'Medical history','description'=>'Fictional example of a general medical-history entry.','date'=>'2026-08-10']],
        'location'=>['address'=>'Demo address, Panchlaish','sub_district'=>'Panchlaish','district'=>'Chattogram'],'summary_start'=>'2026-09-01','summary_end'=>'2026-11-05'
    ],
    [
        'nid'=>'990000000003','full_name'=>'Nusrat Jahan','dob'=>'1991-01-30','email'=>'demo.both@arthricare.local','phone'=>'+8801000000003','gender'=>'Female','password'=>'ArthriDemo!2026C',
        'disease'=>'Osteoarthritis','disease_description'=>'Osteoarthritis reference for the ArthriCare demo.','diagnosis_date'=>'2022-11-03',
        'additional_diseases'=>[['name'=>'Rheumatoid Arthritis','description'=>'Rheumatoid arthritis reference for the ArthriCare demo.','date'=>'2023-04-14']],
        'visits'=>[['date'=>'2026-10-02','type'=>'Follow-up','notes'=>'Fictional demo visit record: patient reviewed knee and hand records.']],
        'symptoms'=>[['name'=>'Pain','date'=>'2026-10-02','severity'=>7,'notes'=>'Fictional demo entry.'],['name'=>'Stiffness','date'=>'2026-11-15','severity'=>5,'notes'=>'Fictional demo entry.']],
        'joints'=>[['name'=>'Knee','region'=>'Lower limb','date'=>'2026-10-02','side'=>'Right','notes'=>'Fictional demo affected-joint record.'],['name'=>'Hand','region'=>'Upper limb','date'=>'2026-11-15','side'=>'Left','notes'=>'Fictional demo affected-joint record.']],
        'medications'=>[['name'=>'Demo medication C','start'=>'2026-09-01','end'=>'','dosage'=>'Demo entry only','frequency'=>'Not specified','prescriber'=>'Fictional demo record','status'=>'Current demo entry']],
        'medical'=>[['type'=>'Medical history','description'=>'Fictional example of a prior joint-related history entry.','date'=>'2026-07-21']],
        'location'=>['address'=>'Demo address, Rajshahi Sadar','sub_district'=>'Rajshahi Sadar','district'=>'Rajshahi'],'summary_start'=>'2026-10-01','summary_end'=>'2026-11-15'
    ]
];

$results = [];
$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        foreach ($patients as $p) $results[] = seed_patient($conn, $p);
    } catch (Throwable $e) {
        error_log('ArthriCare seed error: '.$e->getMessage());
        $error = 'Seeding stopped because a database operation failed. Check the PHP error log and confirm the database matches the supplied ArthriCare SQL schema.';
    }
}
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ArthriCare Demo Seeder</title>
<style>body{font:15px/1.6 Arial,sans-serif;background:#fff8f2;color:#3c2b22;margin:0;padding:32px}.wrap{max-width:820px;margin:auto;background:#fff;padding:28px;border:1px solid #f0dfd2;border-radius:16px}h1{color:#a84318}button{background:#c45a24;color:#fff;border:0;border-radius:8px;padding:12px 18px;font-weight:700;cursor:pointer}.warn{background:#fff0e5;padding:14px;border-radius:8px}.error{color:#a22}.credentials{width:100%;border-collapse:collapse}.credentials td,.credentials th{border-bottom:1px solid #eee;padding:9px;text-align:left;font-size:13px}code{background:#f6eee8;padding:2px 5px;border-radius:4px}</style></head>
<body><main class="wrap"><h1>ArthriCare — Demo Data Seeder</h1><p class="warn"><strong>Local demonstration only.</strong> This creates three fictional patient accounts and sample records. It does not represent real patients, clinical measurements, or treatment advice. Existing matching demo accounts keep their records and passwords; the first demo account name is updated to Faria Rahman when both demo identifiers match. Run only against a backed-up local demo database.</p>
<?php if ($error): ?><p class="error"><?=htmlspecialchars($error, ENT_QUOTES, 'UTF-8')?></p><?php endif; ?>
<?php if ($results): ?><h2>Seeding results</h2><table class="credentials"><tr><th>Patient</th><th>Patient ID</th><th>Status</th></tr><?php foreach($results as $r): ?><tr><td><?=htmlspecialchars($r['name'])?></td><td><?=htmlspecialchars((string)$r['patient_id'])?></td><td><?=htmlspecialchars($r['status'])?></td></tr><?php endforeach; ?></table>
<h2>Demo login credentials</h2><table class="credentials"><tr><th>Patient</th><th>Email</th><th>Password</th></tr><?php $createdNames = array_column(array_filter($results, fn($r) => $r['status'] === 'Created'), 'name'); foreach($patients as $p): if (in_array($p['full_name'], $createdNames, true)): ?><tr><td><?=htmlspecialchars($p['full_name'])?></td><td><code><?=htmlspecialchars($p['email'])?></code></td><td><code><?=htmlspecialchars($p['password'])?></code></td></tr><?php endif; endforeach; ?></table><?php if (!$createdNames): ?><p>No passwords are shown for accounts that already existed; their existing passwords are preserved.</p><?php endif; ?><p>Keep this page local and remove <code>seed.php</code> from any publicly hosted copy after the demonstration.</p>
<?php else: ?><p>Press the button once to create the three demo accounts and their sample records. Re-running is safe for these exact demo identifiers; existing sample records and passwords are preserved, while the first demo account name is corrected to Faria Rahman.</p><form method="post"><button type="submit">Create three demo patients</button></form><?php endif; ?></main></body></html>
