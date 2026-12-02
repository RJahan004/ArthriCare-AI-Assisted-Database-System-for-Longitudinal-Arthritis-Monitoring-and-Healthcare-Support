
<?php
require_once __DIR__ . '/api/bootstrap.php';

$patientId = require_patient();

$method = $_SERVER['REQUEST_METHOD'] ?? '';
$kind = (string)($_GET['kind'] ?? '');
$action = (string)($_GET['action'] ?? ($method === 'GET' ? 'list' : 'create'));

$map = [
    'symptoms' => [
        'table' => 'PATIENT_SYMPTOM',
        'pk_candidates' => ['patient_symptom_id'],
        'date' => 'recorded_date'
    ],
    'joints' => [
        'table' => 'AFFECTED_JOINT',
        'pk_candidates' => ['affected_joint_id'],
        'date' => 'recorded_date'
    ],
    'meds' => [
        'table' => 'MEDICATION_HISTORY',
        'pk_candidates' => ['medication_history_id'],
        'date' => 'start_date'
    ],
    'medical' => [
        'table' => 'MEDICAL_HISTORY',
        'pk_candidates' => ['history_id', 'medical_history_id'],
        'date' => 'recorded_date'
    ],
    'visits' => [
        'table' => 'CLINICAL_VISIT',
        'pk_candidates' => ['visit_id'],
        'date' => 'visit_date'
    ],
    'imaging' => [
        'table' => 'IMAGING_STUDY',
        'pk_candidates' => ['imaging_id', 'imaging_study_id'],
        'date' => 'study_date'
    ],
    'summary' => [
        'table' => 'MONITORING_SUMMARY',
        'pk_candidates' => ['summary_id', 'monitoring_summary_id'],
        'date' => 'generated_at'
    ],
    'location' => [
        'table' => 'PATIENT_LOCATION',
        'pk_candidates' => ['location_id', 'patient_location_id'],
        'date' => 'updated_at'
    ]
];

if (!isset($map[$kind])) {
    json_out([
        'success' => false,
        'message' => 'Unknown record category.'
    ], 400);
}

$config = $map[$kind];
$table = $config['table'];

try {
    $cols = table_columns($conn, $table);
} catch (Throwable $e) {
    error_log('Record API table error: ' . $e->getMessage());

    json_out([
        'success' => false,
        'message' => 'The configured database table is unavailable.'
    ], 500);
}

/* =====================================================
   HELPERS
===================================================== */

function find_column(array $cols, array $candidates): ?string
{
    foreach ($candidates as $candidate) {
        if (has_col($cols, $candidate)) {
            return $candidate;
        }
    }

    return null;
}

function get_record_pk(array $cols, array $candidates): string
{
    $pk = find_column($cols, $candidates);

    if ($pk === null) {
        throw new RuntimeException('Record primary key was not found.');
    }

    return $pk;
}

function ownership_where(array $cols, int $patientId): array
{
    if (has_col($cols, 'patient_id')) {
        return [
            '`patient_id` = ?',
            'i',
            [$patientId]
        ];
    }

    if (has_col($cols, 'visit_id')) {
        return [
            '`visit_id` IN (
                SELECT visit_id
                FROM CLINICAL_VISIT
                WHERE patient_id = ?
            )',
            'i',
            [$patientId]
        ];
    }

    return ['1 = 0', '', []];
}

function reference_id(
    mysqli $conn,
    string $table,
    string $idColumn,
    string $nameColumn,
    string $name
): int {
    $name = trim($name);

    if ($name === '') {
        throw new RuntimeException('A reference name is required.');
    }

    $stmt = $conn->prepare(
        "SELECT `$idColumn`
         FROM `$table`
         WHERE `$nameColumn` = ?
         LIMIT 1"
    );

    $stmt->bind_param('s', $name);
    $stmt->execute();

    $found = $stmt->get_result()->fetch_assoc();

    if ($found) {
        return (int)$found[$idColumn];
    }

    if ($table === 'SYMPTOM') {
        $stmt = $conn->prepare(
            'INSERT INTO SYMPTOM (symptom_name, description)
             VALUES (?, ?)'
        );

        $description =
            'Standard symptom label used by the ArthriCare patient record interface.';

        $stmt->bind_param('ss', $name, $description);

    } elseif ($table === 'JOINT') {
        $stmt = $conn->prepare(
            'INSERT INTO JOINT (joint_name, body_region)
             VALUES (?, ?)'
        );

        $region = 'Not specified';

        $stmt->bind_param('ss', $name, $region);

    } else {
        $stmt = $conn->prepare(
            'INSERT INTO MEDICATION
             (medication_name, medication_type, description)
             VALUES (?, ?, ?)'
        );

        $type = 'Not specified';
        $description =
            'Medication reference created from patient-entered history.';

        $stmt->bind_param('sss', $name, $type, $description);
    }

    $stmt->execute();

    return (int)$conn->insert_id;
}

function create_patient_visit_for_record(
    mysqli $conn,
    int $patientId,
    string $date,
    string $kind
): int {
    $visitCols = table_columns($conn, 'CLINICAL_VISIT');

    $noteColumn = has_col($visitCols, 'patient_notes')
        ? 'patient_notes'
        : (has_col($visitCols, 'physician_notes')
            ? 'physician_notes'
            : null);

    $visitType = 'Patient-entered record';
    $note = 'Automatically created to link a patient-entered ' .
        $kind . ' record.';

    if ($noteColumn !== null) {
        $sql = 'INSERT INTO CLINICAL_VISIT
                (patient_id, visit_date, visit_type, `' .
                $noteColumn . '`)
                VALUES (?, ?, ?, ?)';

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            'isss',
            $patientId,
            $date,
            $visitType,
            $note
        );
    } else {
        $stmt = $conn->prepare(
            'INSERT INTO CLINICAL_VISIT
             (patient_id, visit_date, visit_type)
             VALUES (?, ?, ?)'
        );

        $stmt->bind_param(
            'iss',
            $patientId,
            $date,
            $visitType
        );
    }

    $stmt->execute();

    return (int)$conn->insert_id;
}

function valid_record_date(string $date): bool
{
    $parsed = DateTime::createFromFormat('!Y-m-d', $date);

    return $parsed !== false &&
        $parsed->format('Y-m-d') === $date;
}

function insert_record(
    mysqli $conn,
    string $table,
    array $fields
): int {
    $names = array_keys($fields);

    if (!$names) {
        throw new RuntimeException('No record fields were supplied.');
    }

    $quotedNames = array_map(
        fn($name) => '`' . $name . '`',
        $names
    );

    $placeholders = implode(
        ',',
        array_fill(0, count($names), '?')
    );

    $sql = 'INSERT INTO `' . $table . '` (' .
        implode(',', $quotedNames) .
        ') VALUES (' . $placeholders . ')';

    $stmt = $conn->prepare($sql);

    $types = '';
    $values = [];

    foreach ($fields as $value) {
        $values[] = $value;

        if (is_int($value)) {
            $types .= 'i';
        } elseif (is_float($value)) {
            $types .= 'd';
        } else {
            $types .= 's';
        }
    }

    $stmt->bind_param($types, ...$values);
    $stmt->execute();

    return (int)$conn->insert_id;
}

/* =====================================================
   GET — LIST RECORDS
===================================================== */

if ($method === 'GET' && $action === 'list') {

    if ($kind === 'location') {
        $stmt = $conn->prepare(
            'SELECT *,
                    location_id AS id
             FROM PATIENT_LOCATION
             WHERE patient_id = ?
             LIMIT 1'
        );

        $stmt->bind_param('i', $patientId);
        $stmt->execute();

        $item = $stmt->get_result()->fetch_assoc();

        json_out([
            'success' => true,
            'records' => $item ? [$item] : []
        ]);
    }

    $pk = get_record_pk(
        $cols,
        $config['pk_candidates']
    );

    [$where, $types, $params] = ownership_where(
        $cols,
        $patientId
    );

    $select = [
        't.*',
        "t.`$pk` AS id"
    ];

    $joins = [];

    if (
        $kind === 'symptoms' &&
        has_col($cols, 'symptom_id')
    ) {
        $select[] = 's.symptom_name AS symptom_name';

        $joins[] = '
            LEFT JOIN SYMPTOM s
                ON s.symptom_id = t.symptom_id
        ';
    }

    if (
        $kind === 'joints' &&
        has_col($cols, 'joint_id')
    ) {
        $select[] = 'j.joint_name AS joint_name';

        $joins[] = '
            LEFT JOIN JOINT j
                ON j.joint_id = t.joint_id
        ';
    }

    if (
        $kind === 'meds' &&
        has_col($cols, 'medication_id')
    ) {
        $select[] = 'm.medication_name AS medication_name';

        $joins[] = '
            LEFT JOIN MEDICATION m
                ON m.medication_id = t.medication_id
        ';
    }

    if ($kind === 'visits') {
        if (has_col($cols, 'patient_notes')) {
            $select[] = 't.patient_notes AS physician_notes';
        } elseif (has_col($cols, 'physician_notes')) {
            $select[] = 't.physician_notes AS physician_notes';
        }
    }

    $dateColumn = $config['date'];

    if (!has_col($cols, $dateColumn)) {
        json_out([
            'success' => false,
            'message' => 'The configured date column was not found.'
        ], 500);
    }

    /*
     * FIX:
     * Do not use str_replace() to add the table alias.
     * It was corrupting the closing backticks in the
     * ownership condition and producing invalid SQL.
     */
    $sql = 'SELECT ' . implode(', ', $select) .
        ' FROM `' . $table . '` t ' .
        implode(' ', $joins) .
        ' WHERE ' . $where .
        ' ORDER BY t.`' . $dateColumn . '` DESC';

    $stmt = $conn->prepare($sql);

    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();

    $records = $stmt->get_result()->fetch_all(
        MYSQLI_ASSOC
    );

    json_out([
        'success' => true,
        'records' => $records
    ]);
}

/* =====================================================
   DELETE — REMOVE A PATIENT-OWNED RECORD
===================================================== */

if ($method === 'DELETE') {

    require_method('DELETE');

    if ($kind === 'location') {
        json_out([
            'success' => false,
            'message' => 'Location records are updated rather than deleted here.'
        ], 405);
    }

    $pk = get_record_pk(
        $cols,
        $config['pk_candidates']
    );

    $id = (int)($_GET['id'] ?? 0);

    if ($id < 1) {
        json_out([
            'success' => false,
            'message' => 'A valid record ID is required.'
        ], 422);
    }

    [$where, $types, $params] = ownership_where(
        $cols,
        $patientId
    );

    $sql = 'DELETE FROM `' . $table .
        '` WHERE `' . $pk . '` = ? AND ' . $where;

    $stmt = $conn->prepare($sql);

    $types = 'i' . $types;
    array_unshift($params, $id);

    $stmt->bind_param($types, ...$params);
    $stmt->execute();

    if ($stmt->affected_rows < 1) {
        json_out([
            'success' => false,
            'message' => 'Record not found or access denied.'
        ], 404);
    }

    json_out([
        'success' => true,
        'message' => 'Record deleted from MySQL.'
    ]);
}

/* =====================================================
   POST — CREATE RECORD
===================================================== */

if ($method !== 'POST' || $action !== 'create') {
    json_out([
        'success' => false,
        'message' => 'Unsupported request.'
    ], 405);
}

$d = request_json();

$date = trim((string)(
    $d['recorded_date'] ??
    $d['start_date'] ??
    $d['visit_date'] ??
    $d['study_date'] ??
    date('Y-m-d')
));

if (!valid_record_date($date)) {
    json_out([
        'success' => false,
        'message' => 'Please provide a valid date.'
    ], 422);
}

try {

    /* SYMPTOMS */

    if ($kind === 'symptoms') {
        $name = trim((string)($d['symptom_name'] ?? ''));

        $severity = filter_var(
            $d['severity_level'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $name === '' ||
            $severity === false ||
            $severity < 0 ||
            $severity > 10
        ) {
            json_out([
                'success' => false,
                'message' => 'Enter a symptom and a whole-number severity from 0 to 10.'
            ], 422);
        }

        $symptomId = reference_id(
            $conn,
            'SYMPTOM',
            'symptom_id',
            'symptom_name',
            $name
        );

        $fields = [
            'symptom_id' => $symptomId,
            'recorded_date' => $date,
            'severity_level' => $severity,
            'notes' => trim((string)($d['notes'] ?? ''))
        ];
    }

    /* AFFECTED JOINTS */

    elseif ($kind === 'joints') {
        $name = trim((string)($d['joint_name'] ?? ''));

        if ($name === '') {
            json_out([
                'success' => false,
                'message' => 'Select a joint.'
            ], 422);
        }

        $jointId = reference_id(
            $conn,
            'JOINT',
            'joint_id',
            'joint_name',
            $name
        );

        $fields = [
            'joint_id' => $jointId,
            'recorded_date' => $date,
            'laterality' => trim(
                (string)($d['laterality'] ?? 'Not specified')
            ),
            'notes' => trim((string)($d['notes'] ?? ''))
        ];
    }

    /* MEDICATION HISTORY */

    elseif ($kind === 'meds') {
        $name = trim((string)($d['medication_name'] ?? ''));

        $endDate = trim((string)($d['end_date'] ?? ''));

        if ($name === '') {
            json_out([
                'success' => false,
                'message' => 'Enter a medication name.'
            ], 422);
        }

        if ($endDate !== '') {
            if (
                !valid_record_date($endDate) ||
                $endDate < $date
            ) {
                json_out([
                    'success' => false,
                    'message' => 'Enter a valid end date that is not before the start date.'
                ], 422);
            }
        }

        $medicationId = reference_id(
            $conn,
            'MEDICATION',
            'medication_id',
            'medication_name',
            $name
        );

        $fields = [
            'medication_id' => $medicationId,
            'start_date' => $date,
            'end_date' => $endDate !== '' ? $endDate : null,
            'dosage' => trim((string)($d['dosage'] ?? '')),
            'frequency' => trim((string)($d['frequency'] ?? '')),
            'prescribed_by' => trim((string)($d['prescribed_by'] ?? '')),
            'status' => trim((string)($d['status'] ?? 'Recorded'))
        ];
    }

    /* MEDICAL HISTORY */

    elseif ($kind === 'medical') {
        $fields = [
            'history_type' => trim(
                (string)($d['history_type'] ?? 'Other')
            ),
            'description' => trim(
                (string)($d['description'] ?? '')
            ),
            'recorded_date' => $date
        ];
    }

    /* CLINICAL VISITS */

    elseif ($kind === 'visits') {
        $fields = [
            'visit_date' => $date,
            'visit_type' => trim(
                (string)($d['visit_type'] ?? 'Other')
            )
        ];

        if (has_col($cols, 'patient_notes')) {
            $fields['patient_notes'] = trim(
                (string)($d['physician_notes'] ?? '')
            );
        } elseif (has_col($cols, 'physician_notes')) {
            $fields['physician_notes'] = trim(
                (string)($d['physician_notes'] ?? '')
            );
        }
    }

    /* IMAGING STUDIES */

    elseif ($kind === 'imaging') {
        $fields = [
            'imaging_type' => trim(
                (string)($d['imaging_type'] ?? 'Other')
            ),
            'dicom_path' => trim(
                (string)($d['dicom_path'] ?? '')
            ),
            'study_date' => $date,
            'laterality' => trim(
                (string)($d['laterality'] ?? 'Not specified')
            )
        ];
    }

    /* MONITORING SUMMARY */

    elseif ($kind === 'summary') {
        $periodStart = trim(
            (string)($d['period_start'] ?? $date)
        );

        $periodEnd = trim(
            (string)($d['period_end'] ?? $date)
        );

        if (
            !valid_record_date($periodStart) ||
            !valid_record_date($periodEnd) ||
            $periodEnd < $periodStart
        ) {
            json_out([
                'success' => false,
                'message' => 'The summary period dates are invalid.'
            ], 422);
        }

        $fields = [
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'generated_at' => date('Y-m-d H:i:s'),
            'summary_text' => trim(
                (string)($d['summary_text'] ?? '')
            )
        ];
    }

    /* PATIENT LOCATION */

    elseif ($kind === 'location') {
        $address = trim((string)($d['address'] ?? ''));
        $subDistrict = trim((string)($d['sub_district'] ?? ''));
        $district = trim((string)($d['district'] ?? ''));
        $country = 'Bangladesh';
        if ($address === '' || mb_strlen($address) > 300 || $subDistrict === '' || mb_strlen($subDistrict) > 120 || $district === '') {
            json_out(['success'=>false,'message'=>'Enter house address, sub-district, and district.'],422);
        }
        $stmt = $conn->prepare(
            'INSERT INTO PATIENT_LOCATION (patient_id, address, sub_district, district, country, updated_at)
             VALUES (?, ?, ?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE address=VALUES(address), sub_district=VALUES(sub_district), district=VALUES(district), country=VALUES(country), updated_at=NOW()'
        );
        $stmt->bind_param('issss', $patientId, $address, $subDistrict, $district, $country);
        $stmt->execute();
        json_out(['success'=>true,'message'=>'Location saved to MySQL.']);
    }

    else {
        json_out([
            'success' => false,
            'message' => 'Unsupported record category.'
        ], 400);
    }

    /* APPLY PATIENT OWNERSHIP */

    if (has_col($cols, 'patient_id')) {
        $fields['patient_id'] = $patientId;

    } elseif (has_col($cols, 'visit_id')) {
        if (
            in_array(
                $kind,
                ['symptoms', 'joints', 'medical', 'meds', 'imaging'],
                true
            )
        ) {
            $fields['visit_id'] =
                create_patient_visit_for_record(
                    $conn,
                    $patientId,
                    $date,
                    $kind
                );
        }
    }

    /* KEEP ONLY COLUMNS THAT EXIST */

    $fields = array_filter(
        $fields,
        fn($value, $key) => has_col($cols, $key),
        ARRAY_FILTER_USE_BOTH
    );

    if (!$fields) {
        json_out([
            'success' => false,
            'message' => 'No compatible columns were found for this record type.'
        ], 500);
    }

    $newId = insert_record(
        $conn,
        $table,
        $fields
    );

    json_out([
        'success' => true,
        'message' => 'Record saved to MySQL.',
        'id' => $newId
    ]);

} catch (mysqli_sql_exception $e) {
    error_log(
        'Record API SQL error [' . $kind . ']: ' .
        $e->getMessage()
    );

    json_out([
        'success' => false,
        'message' => 'The record could not be saved. Check the database columns and foreign-key relationships.'
    ], 500);

} catch (Throwable $e) {
    error_log(
        'Record API error [' . $kind . ']: ' .
        $e->getMessage()
    );

    json_out([
        'success' => false,
        'message' => 'The record could not be processed.'
    ], 500);
}
