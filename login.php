<?php
require_once __DIR__ . '/api/bootstrap.php';
require_method('POST');
$d = request_json();
$email = strtolower(trim((string)($d['email'] ?? '')));
$password = (string)($d['password'] ?? '');
if ($email === '' || $password === '') json_out(['success'=>false,'message'=>'Enter your email and password.'], 422);
try {
    $stmt = $conn->prepare('SELECT patient_id, nid, full_name, date_of_birth, email, phone, gender, password_hash FROM PATIENT WHERE email = ? LIMIT 1');
    $stmt->bind_param('s', $email); $stmt->execute();
    $patient = $stmt->get_result()->fetch_assoc();
    if (!$patient || !password_verify($password, $patient['password_hash'])) json_out(['success'=>false,'message'=>'Incorrect email or password.'], 401);
    session_regenerate_id(true);
    $_SESSION['patient_id'] = (int)$patient['patient_id'];
    $_SESSION['patient_email'] = $patient['email'];
    unset($patient['password_hash']);
    json_out(['success'=>true,'message'=>'Login successful.','patient'=>$patient]);
} catch (mysqli_sql_exception $e) {
    error_log('Login error: '.$e->getMessage());
    json_out(['success'=>false,'message'=>'Login could not be completed. Check the PATIENT table structure.'], 500);
}
