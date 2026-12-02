<?php
// Shared API helpers. Include this from API endpoints.
if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require_once __DIR__ . '/../db_connect.php';

function json_out(array $data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function require_method(string $method): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== $method) {
        header('Allow: ' . $method);
        json_out(['success' => false, 'message' => 'Method not allowed.'], 405);
    }
}
function request_json(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '[]', true);
    if (!is_array($data)) json_out(['success' => false, 'message' => 'Invalid JSON request.'], 400);
    return $data;
}
function require_patient(): int {
    if (empty($_SESSION['patient_id'])) json_out(['success' => false, 'message' => 'Your session has expired. Please log in again.'], 401);
    return (int)$_SESSION['patient_id'];
}
function table_columns(mysqli $conn, string $table): array {
    $allowed = [
        'PATIENT','PATIENT_LOCATION','PATIENT_SYMPTOM','AFFECTED_JOINT','SYMPTOM','JOINT',
        'MEDICATION','MEDICATION_HISTORY','MEDICAL_HISTORY','CLINICAL_VISIT','IMAGING_STUDY','MONITORING_SUMMARY'
    ];
    if (!in_array($table, $allowed, true)) throw new RuntimeException('Unsupported table.');
    $result = $conn->query('SHOW COLUMNS FROM `' . $table . '`');
    $cols = [];
    while ($row = $result->fetch_assoc()) $cols[$row['Field']] = true;
    return $cols;
}
function has_col(array $cols, string $name): bool { return isset($cols[$name]); }
function create_patient_visit(mysqli $conn, int $patientId, string $date, string $kind): int {
    $visitCols = table_columns($conn, 'CLINICAL_VISIT');
    $noteColumn = has_col($visitCols, 'patient_notes') ? 'patient_notes' : (has_col($visitCols, 'physician_notes') ? 'physician_notes' : null);
    $type = 'Patient-entered record';
    $note = 'Automatically created to link a patient-entered ' . $kind . ' record.';
    if ($noteColumn !== null) {
        $sql = 'INSERT INTO CLINICAL_VISIT (patient_id, visit_date, visit_type, `' . $noteColumn . '`) VALUES (?, ?, ?, ?)';
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('isss', $patientId, $date, $type, $note);
    } else {
        $stmt = $conn->prepare('INSERT INTO CLINICAL_VISIT (patient_id, visit_date, visit_type) VALUES (?, ?, ?)');
        $stmt->bind_param('iss', $patientId, $date, $type);
    }
    $stmt->execute();
    return (int)$conn->insert_id;
}
