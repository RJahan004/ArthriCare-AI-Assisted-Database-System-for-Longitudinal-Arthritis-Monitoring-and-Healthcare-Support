<?php
require_once __DIR__ . '/api/bootstrap.php';
require_method('GET');
$patientId = require_patient();
$stmt = $conn->prepare('SELECT patient_id, nid, full_name, date_of_birth, email, phone, gender, created_at FROM PATIENT WHERE patient_id = ? LIMIT 1');
$stmt->bind_param('i', $patientId); $stmt->execute();
$patient = $stmt->get_result()->fetch_assoc();
if (!$patient) { $_SESSION = []; session_destroy(); json_out(['success'=>false,'message'=>'Patient account not found.'], 404); }
json_out(['success'=>true,'patient'=>$patient]);
