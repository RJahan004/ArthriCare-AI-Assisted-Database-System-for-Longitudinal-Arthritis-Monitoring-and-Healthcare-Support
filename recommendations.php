
<?php
require_once __DIR__ . '/api/bootstrap.php';

require_method('GET');

$patientId = require_patient();

try {
    $sql = "
        SELECT
            sr.recommendation_id,
            sr.interaction_id,
            sr.article_id,
            sr.created_at,
            sr.recommendation_text,
            sr.recommendation_type,
            sr.physician_consultation_advised,
            ka.question AS article_question,
            ka.source AS article_source
        FROM SUPPORT_RECOMMENDATION sr
        INNER JOIN AI_INTERACTION ai
            ON sr.interaction_id = ai.interaction_id
        LEFT JOIN KNOWLEDGE_ARTICLE ka
            ON sr.article_id = ka.article_id
        WHERE ai.patient_id = ?
        ORDER BY
            sr.created_at DESC,
            sr.recommendation_id DESC
        LIMIT 100
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $patientId);
    $stmt->execute();

    $result = $stmt->get_result();
    $records = [];

    while ($row = $result->fetch_assoc()) {
        $row['physician_consultation_advised'] =
            (bool) $row['physician_consultation_advised'];

        $records[] = $row;
    }

    $stmt->close();

    json_out([
        'success' => true,
        'records' => $records
    ]);

} catch (Throwable $e) {
    error_log('Recommendations error: ' . $e->getMessage());

    json_out([
        'success' => false,
        'message' => 'Unable to retrieve support recommendations.'
    ], 500);
}
