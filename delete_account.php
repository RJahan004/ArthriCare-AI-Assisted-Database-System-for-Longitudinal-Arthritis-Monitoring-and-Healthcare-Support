<?php
require_once __DIR__ . '/api/bootstrap.php';
require_method('POST');
$patientId = require_patient();
$data = request_json();
$password = (string)($data['password'] ?? '');
if ($password === '') json_out(['success'=>false,'message'=>'Enter your password to confirm account deletion.'], 422);

try {
    $conn->begin_transaction();
    $stmt = $conn->prepare('SELECT password_hash FROM PATIENT WHERE patient_id = ? FOR UPDATE');
    $stmt->bind_param('i', $patientId);
    $stmt->execute();
    $patient = $stmt->get_result()->fetch_assoc();
    if (!$patient || !password_verify($password, $patient['password_hash'])) {
        $conn->rollback();
        json_out(['success'=>false,'message'=>'The password is incorrect. No data was deleted.'], 401);
    }

    // Remove dependent AI recommendations before their interactions.
    $stmt = $conn->prepare('DELETE sr FROM SUPPORT_RECOMMENDATION sr INNER JOIN AI_INTERACTION ai ON ai.interaction_id = sr.interaction_id WHERE ai.patient_id = ?');
    $stmt->bind_param('i', $patientId); $stmt->execute();
    $stmt = $conn->prepare('DELETE FROM AI_INTERACTION WHERE patient_id = ?');
    $stmt->bind_param('i', $patientId); $stmt->execute();

    // Remove imaging-dependent measurements before imaging studies.
    $stmt = $conn->prepare('DELETE ka FROM KNEE_ALIGNMENT ka INNER JOIN IMAGING_STUDY im ON im.imaging_id = ka.imaging_id WHERE im.patient_id = ?');
    $stmt->bind_param('i', $patientId); $stmt->execute();
    $stmt = $conn->prepare('DELETE FROM IMAGING_STUDY WHERE patient_id = ?');
    $stmt->bind_param('i', $patientId); $stmt->execute();

    foreach (['PATIENT_SYMPTOM','AFFECTED_JOINT','MEDICAL_HISTORY','MEDICATION_HISTORY','MONITORING_SUMMARY','PATIENT_LOCATION','PATIENT_DISEASE'] as $table) {
        $stmt = $conn->prepare("DELETE FROM `$table` WHERE patient_id = ?");
        $stmt->bind_param('i', $patientId); $stmt->execute();
    }

    // Knowledge articles are shared reference content. Preserve any source record they use.
    $stmt = $conn->prepare('UPDATE SOURCE_RECORD SET patient_id = NULL WHERE patient_id = ? AND source_record_id IN (SELECT source_record_id FROM KNOWLEDGE_ARTICLE WHERE source_record_id IS NOT NULL UNION SELECT source_record_id FROM IMAGING_STUDY WHERE source_record_id IS NOT NULL)');
    $stmt->bind_param('i', $patientId); $stmt->execute();
    $stmt = $conn->prepare('DELETE FROM SOURCE_RECORD WHERE patient_id = ?');
    $stmt->bind_param('i', $patientId); $stmt->execute();

    // Child records that reference visits have now been removed.
    $stmt = $conn->prepare('DELETE FROM CLINICAL_VISIT WHERE patient_id = ?');
    $stmt->bind_param('i', $patientId); $stmt->execute();
    $stmt = $conn->prepare('DELETE FROM PATIENT WHERE patient_id = ?');
    $stmt->bind_param('i', $patientId); $stmt->execute();
    if ($stmt->affected_rows !== 1) throw new RuntimeException('Patient account could not be deleted.');

    $conn->commit();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    json_out(['success'=>true,'message'=>'Your account and its patient-owned records have been deleted.']);
} catch (Throwable $e) {
    try { $conn->rollback(); } catch (Throwable $ignored) {}
    error_log('Account deletion error: '.$e->getMessage());
    json_out(['success'=>false,'message'=>'Account deletion failed. No partial deletion was committed.'], 500);
}
