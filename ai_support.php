<?php
require_once __DIR__ . '/api/bootstrap.php';
require_once __DIR__ . '/api/service_config.php';
require_method('POST');
$patientId = require_patient();
$d = request_json();
$q = trim((string)($d['question'] ?? ''));
if ($q === '' || mb_strlen($q) > 3000) json_out(['success'=>false,'message'=>'Enter a question up to 3,000 characters.'], 400);
$cfg = arthricare_config();
$key = $cfg['groq_api_key'] ?? '';
$model = $cfg['groq_model'] ?? 'openai/gpt-oss-20b';
if (!arthricare_key_ready($key)) json_out(['success'=>false,'message'=>'Groq API key is not configured. Add it to config/local.php.'], 503);
$transactionStarted = false;
try {
    $context = 'No personal health-record context was requested.';
    if (!empty($d['include_records'])) {
        $parts = [];
        if (has_col(table_columns($conn, 'MONITORING_SUMMARY'), 'patient_id')) {
            $s = $conn->prepare('SELECT period_start, period_end, summary_text, generated_at FROM MONITORING_SUMMARY WHERE patient_id=? ORDER BY generated_at DESC LIMIT 3');
            $s->bind_param('i', $patientId); $s->execute(); $rs = $s->get_result();
            while ($r = $rs->fetch_assoc()) $parts[] = 'Monitoring summary: ' . json_encode($r, JSON_UNESCAPED_UNICODE);
        }
        $context = $parts ? implode("\n", $parts) : 'No saved monitoring summaries were available.';
    }
    $system = 'You are ArthriCare, an educational information assistant for people asking about osteoarthritis (OA) and rheumatoid arthritis (RA). Answer clearly and in plain language. You may explain general health information, symptom concepts, longitudinal records, and non-pharmacological support such as discussing suitable activity, pacing, assistive devices, and self-management with a clinician. Do not diagnose, estimate disease probability, prescribe or recommend medicines, change doses, or replace a clinician. For urgent or rapidly worsening symptoms, advise prompt medical assessment. Encourage consultation with a qualified physician for personal decisions. If asked about a condition outside OA/RA, explain that this system is designed for OA and RA and recommend professional advice. Never claim that you examined the patient. Treat supplied records as patient-entered context, not verified clinical facts.';
    $userContent = "Relevant patient context (may be incomplete and self-reported):\n" . $context . "\n\nQuestion:\n" . $q;
    $api = http_json_request(
        'https://api.groq.com/openai/v1/chat/completions',
        ['Content-Type: application/json', 'Authorization: Bearer ' . $key],
        ['model'=>$model, 'messages'=>[['role'=>'system','content'=>$system],['role'=>'user','content'=>$userContent]], 'temperature'=>0.35, 'max_completion_tokens'=>900]
    );
    if ($api['status'] < 200 || $api['status'] >= 300) {
        error_log('Groq API error HTTP ' . $api['status'] . ': ' . json_encode($api['data']));
        $message = 'Groq could not answer. Check your API key, selected model, free-tier limits, and network connection.';
        if ($api['status'] === 429) $message = 'Groq free-tier rate limit reached. Wait for the limit to reset and try again.';
        if ($api['status'] === 401 || $api['status'] === 403) $message = 'Groq API authentication or project access failed. Check your key in config/local.php.';
        if ($api['status'] === 404) $message = 'The configured Groq model was not found. Choose an active model in Groq Console and update config/local.php.';
        json_out(['success'=>false,'message'=>$message], 502);
    }
    $response = trim((string)($api['data']['choices'][0]['message']['content'] ?? ''));
    if ($response === '') json_out(['success'=>false,'message'=>'Groq returned an empty response. Please try again.'], 502);

    $modelName = 'Groq Educational Support'; $version = $model; $modelType = 'Generative AI informational support'; $release = date('Y-m-d');
    $s = $conn->prepare('SELECT model_id FROM AI_MODEL WHERE model_name=? AND model_version=? LIMIT 1');
    $s->bind_param('ss', $modelName, $version); $s->execute(); $m = $s->get_result()->fetch_assoc();
    if ($m) $modelId = (int)$m['model_id'];
    else { $s=$conn->prepare('INSERT INTO AI_MODEL (model_name,model_version,model_type,release_date) VALUES (?,?,?,?)'); $s->bind_param('ssss',$modelName,$version,$modelType,$release); $s->execute(); $modelId=(int)$conn->insert_id; }

    $conn->begin_transaction(); $transactionStarted = true; $visitId = null; $dt = date('Y-m-d H:i:s');
    $s=$conn->prepare('INSERT INTO AI_INTERACTION (patient_id,model_id,visit_id,interaction_date,user_question,ai_response) VALUES (?,?,?,?,?,?)');
    $s->bind_param('iiisss',$patientId,$modelId,$visitId,$dt,$q,$response); $s->execute(); $interactionId=(int)$conn->insert_id;
    $articleId=null; $recommendation='This response is for general education only. Discuss personal symptoms, records, and care decisions with a qualified physician.'; $rtype='Groq educational information'; $advised=1;
    $s=$conn->prepare('INSERT INTO SUPPORT_RECOMMENDATION (interaction_id,article_id,created_at,recommendation_text,recommendation_type,physician_consultation_advised) VALUES (?,?,?,?,?,?)');
    $s->bind_param('iisssi',$interactionId,$articleId,$dt,$recommendation,$rtype,$advised); $s->execute(); $conn->commit(); $transactionStarted=false;
    json_out(['success'=>true,'interaction_id'=>$interactionId,'response'=>$response,'source'=>'Groq API','recommendation'=>$recommendation,'physician_consultation_advised'=>true]);
} catch (Throwable $e) {
    if ($transactionStarted) { try {$conn->rollback();} catch (Throwable $ignored) {} }
    error_log('ArthriCare Groq error: ' . $e->getMessage());
    json_out(['success'=>false,'message'=>'AI support could not complete the request. Check the PHP error log and Groq API configuration.'],500);
}
