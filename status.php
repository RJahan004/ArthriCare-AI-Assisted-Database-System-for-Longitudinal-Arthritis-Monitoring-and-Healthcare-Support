<?php
require_once __DIR__ . '/bootstrap.php'; require_method('GET'); $patientId=require_patient(); require_once __DIR__.'/service_config.php';
$c=arthricare_config();
json_out(['success'=>true,'api'=>'connected','database'=>'connected','authentication'=>'authenticated','services'=>['gemini'=>arthricare_key_ready($c['gemini_api_key']??''),'google_places'=>arthricare_key_ready($c['google_maps_server_key']??''),'google_maps_display'=>arthricare_key_ready($c['google_maps_browser_key']??'')]]);
