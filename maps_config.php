<?php
require_once __DIR__ . '/bootstrap.php';
require_method('GET');
require_patient();
require_once __DIR__ . '/service_config.php';
$c = arthricare_config();
$key = $c['google_maps_browser_key'] ?? '';
json_out(['success'=>true, 'configured'=>arthricare_key_ready($key), 'browser_key'=>arthricare_key_ready($key) ? $key : null]);
