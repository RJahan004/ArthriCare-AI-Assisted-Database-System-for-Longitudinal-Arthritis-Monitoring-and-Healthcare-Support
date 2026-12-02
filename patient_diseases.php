<?php
require_once __DIR__ . '/api/bootstrap.php';
$patientId = require_patient();
$allowed = ['Osteoarthritis', 'Rheumatoid Arthritis'];

function disease_payload(array $items, array $allowed): array {
    $out = [];
    foreach ($allowed as $name) {
        $item = $items[$name] ?? null;
        if (!$item || empty($item['selected'])) continue;
        $date = trim((string)($item['diagnosis_date'] ?? ''));
        $source = trim((string)($item['diagnosis_source'] ?? ''));
        $parsed = DateTime::createFromFormat('!Y-m-d', $date);
        if (!$parsed || $parsed->format('Y-m-d') !== $date || $date > date('Y-m-d')) {
            json_out(['success'=>false,'message'=>'Enter a valid diagnosis date that is not in the future for '.$name.'.'], 422);
        }
        if ($source === '' || mb_strlen($source) > 150) {
            json_out(['success'=>false,'message'=>'Enter the diagnosis source (maximum 150 characters) for '.$name.'.'], 422);
        }
        $out[] = ['name'=>$name,'date'=>$date,'source'=>$source];
    }
    return $out;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
    $stmt = $conn->prepare('SELECT d.disease_name, pd.diagnosis_date, pd.disease_status, pd.diagnosis_source FROM PATIENT_DISEASE pd INNER JOIN DISEASE d ON d.disease_id = pd.disease_id WHERE pd.patient_id = ? ORDER BY d.disease_name');
    $stmt->bind_param('i', $patientId); $stmt->execute();
    json_out(['success'=>true,'diseases'=>$stmt->get_result()->fetch_all(MYSQLI_ASSOC)]);
}
require_method('POST');
$data = request_json();
$items = disease_payload(is_array($data['diseases'] ?? null) ? $data['diseases'] : [], $allowed);
try {
    $conn->begin_transaction();
    $stmt = $conn->prepare("DELETE pd FROM PATIENT_DISEASE pd INNER JOIN DISEASE d ON d.disease_id = pd.disease_id WHERE pd.patient_id = ? AND d.disease_name IN ('Osteoarthritis','Rheumatoid Arthritis')");
    $stmt->bind_param('i', $patientId); $stmt->execute();
    foreach ($items as $item) {
        $name = $item['name'];
        $find = $conn->prepare('SELECT disease_id FROM DISEASE WHERE disease_name = ? LIMIT 1');
        $find->bind_param('s', $name); $find->execute();
        $row = $find->get_result()->fetch_assoc();
        if ($row) $diseaseId = (int)$row['disease_id'];
        else {
            $description = $name === 'Osteoarthritis' ? 'Degenerative joint disease reference used by ArthriCare.' : 'Inflammatory autoimmune joint disease reference used by ArthriCare.';
            $add = $conn->prepare('INSERT INTO DISEASE (disease_name, description) VALUES (?, ?)');
            $add->bind_param('ss', $name, $description); $add->execute();
            $diseaseId = (int)$conn->insert_id;
        }
        $status = 'Patient-reported diagnosis';
        $addPatient = $conn->prepare('INSERT INTO PATIENT_DISEASE (patient_id, disease_id, diagnosis_date, disease_status, diagnosis_source) VALUES (?, ?, ?, ?, ?)');
        $addPatient->bind_param('iisss', $patientId, $diseaseId, $item['date'], $status, $item['source']);
        $addPatient->execute();
    }
    $conn->commit();
    json_out(['success'=>true,'message'=>'Arthritis information saved.']);
} catch (Throwable $e) {
    try { $conn->rollback(); } catch (Throwable $ignored) {}
    error_log('Patient disease save error: '.$e->getMessage());
    json_out(['success'=>false,'message'=>'Unable to save arthritis information.'], 500);
}
