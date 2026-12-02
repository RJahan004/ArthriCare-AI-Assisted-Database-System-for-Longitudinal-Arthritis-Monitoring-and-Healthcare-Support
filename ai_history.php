
<?php
require_once __DIR__ . '/api/bootstrap.php';

require_method('GET');

$patientId = require_patient();

try {
    $sql = "
        SELECT
            ai.interaction_id,
            ai.interaction_date,
            ai.user_question,
            ai.ai_response,
            m.model_name
        FROM AI_INTERACTION ai
        INNER JOIN AI_MODEL m
            ON ai.model_id = m.model_id
        WHERE ai.patient_id = ?
        ORDER BY
            ai.interaction_date DESC,
            ai.interaction_id DESC
        LIMIT 100
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $patientId);
    $stmt->execute();

    $result = $stmt->get_result();
    $records = [];

    while ($row = $result->fetch_assoc()) {
        $records[] = $row;
    }

    $stmt->close();

    json_out([
        'success' => true,
        'records' => $records
    ]);

} catch (Throwable $e) {
    error_log('AI history error: ' . $e->getMessage());

    json_out([
        'success' => false,
        'message' => 'Unable to retrieve AI support history.'
    ], 500);
}
