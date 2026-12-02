<?php
require_once __DIR__ . '/api/bootstrap.php';
require_method('POST');
$d = request_json();
$fullName = trim((string)($d['full_name'] ?? ''));
$nid = trim((string)($d['nid'] ?? $d['patient_id'] ?? ''));
$dob = trim((string)($d['date_of_birth'] ?? ''));
$email = strtolower(trim((string)($d['email'] ?? '')));
$phone = trim((string)($d['phone'] ?? ''));
$gender = trim((string)($d['gender'] ?? 'Prefer not to say'));
$password = (string)($d['password'] ?? '');
if ($fullName === '' || $nid === '' || $dob === '' || $email === '' || $password === '') json_out(['success'=>false,'message'=>'Complete all required fields.'], 422);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) json_out(['success'=>false,'message'=>'Enter a valid email address.'], 422);
if (strlen($password) < 8) json_out(['success'=>false,'message'=>'Password must contain at least 8 characters.'], 422);
$date = DateTime::createFromFormat('!Y-m-d', $dob);
if (!$date || $date->format('Y-m-d') !== $dob) json_out(['success'=>false,'message'=>'Enter a valid date of birth.'], 422);
if (!in_array($gender, ['Prefer not to say','Female','Male','Other'], true)) $gender = 'Prefer not to say';

$allowed = ['Osteoarthritis', 'Rheumatoid Arthritis'];
$diseaseItems = [];
foreach ($allowed as $name) {
    $item = $d['diseases'][$name] ?? null;
    if (!$item || empty($item['selected'])) continue;
    $diagnosisDate = trim((string)($item['diagnosis_date'] ?? ''));
    $source = trim((string)($item['diagnosis_source'] ?? ''));
    $parsed = DateTime::createFromFormat('!Y-m-d', $diagnosisDate);
    if (!$parsed || $parsed->format('Y-m-d') !== $diagnosisDate || $diagnosisDate > date('Y-m-d')) json_out(['success'=>false,'message'=>'Enter a valid diagnosis date that is not in the future for '.$name.'.'], 422);
    if ($source === '' || mb_strlen($source) > 150) json_out(['success'=>false,'message'=>'Enter the diagnosis source for '.$name.' (maximum 150 characters).'], 422);
    $diseaseItems[] = ['name'=>$name,'date'=>$diagnosisDate,'source'=>$source];
}

try {
    $conn->begin_transaction();
    $check = $conn->prepare('SELECT patient_id FROM PATIENT WHERE email = ? OR nid = ? LIMIT 1');
    $check->bind_param('ss', $email, $nid); $check->execute();
    if ($check->get_result()->num_rows) { $conn->rollback(); json_out(['success'=>false,'message'=>'This email or NID is already registered.'], 409); }
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare('INSERT INTO PATIENT (nid, full_name, date_of_birth, email, phone, gender, password_hash, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())');
    $stmt->bind_param('sssssss', $nid, $fullName, $dob, $email, $phone, $gender, $hash); $stmt->execute();
    $patientId = (int)$conn->insert_id;
    foreach ($diseaseItems as $item) {
        $name = $item['name'];
        $find = $conn->prepare('SELECT disease_id FROM DISEASE WHERE disease_name = ? LIMIT 1');
        $find->bind_param('s', $name); $find->execute();
        $row = $find->get_result()->fetch_assoc();
        if ($row) $diseaseId = (int)$row['disease_id'];
        else {
            $description = $name === 'Osteoarthritis' ? 'Degenerative joint disease reference used by ArthriCare.' : 'Inflammatory autoimmune joint disease reference used by ArthriCare.';
            $add = $conn->prepare('INSERT INTO DISEASE (disease_name, description) VALUES (?, ?)');
            $add->bind_param('ss', $name, $description); $add->execute(); $diseaseId = (int)$conn->insert_id;
        }
        $status = 'Patient-reported diagnosis';
        $addPatient = $conn->prepare('INSERT INTO PATIENT_DISEASE (patient_id, disease_id, diagnosis_date, disease_status, diagnosis_source) VALUES (?, ?, ?, ?, ?)');
        $addPatient->bind_param('iisss', $patientId, $diseaseId, $item['date'], $status, $item['source']); $addPatient->execute();
    }
    $conn->commit();
    json_out(['success'=>true,'message'=>'Patient registered successfully.','patient_id'=>$patientId]);
} catch (Throwable $e) {
    try { $conn->rollback(); } catch (Throwable $ignored) {}
    error_log('Registration error: '.$e->getMessage());
    json_out(['success'=>false,'message'=>'Registration could not be completed. Check that the PATIENT and PATIENT_DISEASE table columns match the project schema.'], 500);
}
