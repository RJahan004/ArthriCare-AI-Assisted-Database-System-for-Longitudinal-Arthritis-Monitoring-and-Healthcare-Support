<?php
function arthricare_config(): array {
    $path = __DIR__ . '/../config/local.php';
    if (!is_file($path)) return [];
    $config = require $path;
    return is_array($config) ? $config : [];
}
function arthricare_key_ready($value): bool {
    return is_string($value) && trim($value) !== '' && strpos($value, 'PASTE_') === false;
}
function http_json_request(string $url, array $headers = [], ?array $body = null): array {
    if (!function_exists('curl_init')) throw new RuntimeException('PHP cURL extension is not enabled.');
    $ch = curl_init($url);
    $opts = [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 12, CURLOPT_TIMEOUT => 35, CURLOPT_HTTPHEADER => $headers, CURLOPT_SSL_VERIFYPEER => true];
    if ($body !== null) { $opts[CURLOPT_POST] = true; $opts[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE); }
    curl_setopt_array($ch, $opts);
    $raw = curl_exec($ch); $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch); curl_close($ch);
    if ($raw === false) throw new RuntimeException('External service request failed: ' . $err);
    $data = json_decode($raw, true);
    if (!is_array($data)) throw new RuntimeException('External service returned invalid JSON.');
    return ['status'=>$status, 'data'=>$data];
}
