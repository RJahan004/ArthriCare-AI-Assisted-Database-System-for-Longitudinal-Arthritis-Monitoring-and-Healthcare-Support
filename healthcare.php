<?php
require_once __DIR__ . '/api/bootstrap.php';
$patientId = require_patient();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET','POST'], true)) { header('Allow: GET, POST'); json_out(['success'=>false,'message'=>'Method not allowed.'],405); }
$districts = ['Bagerhat','Bandarban','Barguna','Barishal','Bhola','Bogura','Brahmanbaria','Chandpur','Chattogram','Chuadanga','Cox’s Bazar','Cumilla','Dhaka','Dinajpur','Faridpur','Feni','Gaibandha','Gazipur','Gopalganj','Habiganj','Jamalpur','Jashore','Jhalokathi','Jhenaidah','Joypurhat','Khagrachhari','Khulna','Kishoreganj','Kurigram','Kushtia','Lakshmipur','Lalmonirhat','Madaripur','Magura','Manikganj','Meherpur','Moulvibazar','Munshiganj','Mymensingh','Naogaon','Narail','Narayanganj','Narsingdi','Natore','Netrokona','Nilphamari','Noakhali','Pabna','Panchagarh','Patuakhali','Pirojpur','Rajbari','Rajshahi','Rangamati','Rangpur','Satkhira','Shariatpur','Sherpur','Sirajganj','Sunamganj','Sylhet','Tangail','Thakurgaon'];
try {
    $cols = table_columns($conn, 'PATIENT_LOCATION');
    foreach (['patient_id','address','sub_district','district','country'] as $required) if (!has_col($cols,$required)) json_out(['success'=>false,'message'=>'PATIENT_LOCATION is missing required column: '.$required.'. Apply the supplied database migration first.'],500);
    if ($method === 'GET') {
        $s=$conn->prepare('SELECT * FROM PATIENT_LOCATION WHERE patient_id=? LIMIT 1'); $s->bind_param('i',$patientId); $s->execute(); $row=$s->get_result()->fetch_assoc();
        json_out(['success'=>true,'location'=>$row ?: null,'country'=>'Bangladesh']);
    }
    $d=request_json(); $address=trim((string)($d['address']??'')); $sub=trim((string)($d['sub_district']??'')); $district=trim((string)($d['district']??''));
    $valid=null; foreach($districts as $item) if(mb_strtolower($item)===mb_strtolower($district)) {$valid=$item;break;}
    if($address==='' || mb_strlen($address)>300) json_out(['success'=>false,'message'=>'Enter your house address (maximum 300 characters).'],400);
    if($sub==='' || mb_strlen($sub)>120) json_out(['success'=>false,'message'=>'Enter your sub-district (Upazila/Thana).'],400);
    if(!$valid) json_out(['success'=>false,'message'=>'Select a valid district in Bangladesh.'],400);
    $country='Bangladesh'; $s=$conn->prepare('SELECT patient_id FROM PATIENT_LOCATION WHERE patient_id=? LIMIT 1'); $s->bind_param('i',$patientId); $s->execute(); $exists=$s->get_result()->fetch_assoc();
    if($exists) {
        $s=$conn->prepare('UPDATE PATIENT_LOCATION SET address=?, sub_district=?, district=?, country=? WHERE patient_id=?'); $s->bind_param('ssssi',$address,$sub,$valid,$country,$patientId); $s->execute();
    } else {
        $fields=['patient_id','address','sub_district','district','country']; $values=[$patientId,$address,$sub,$valid,$country]; $types='issss';
        if(has_col($cols,'updated_at')) {$fields[]='updated_at';$values[]=date('Y-m-d H:i:s');$types.='s';}
        $sql='INSERT INTO PATIENT_LOCATION (`'.implode('`,`',$fields).'`) VALUES ('.implode(',',array_fill(0,count($fields),'?')).')';
        $s=$conn->prepare($sql);$refs=[];foreach($values as $i=>&$v)$refs[$i]=&$v;unset($v);array_unshift($refs,$types);call_user_func_array([$s,'bind_param'],$refs);$s->execute();
    }
    $s=$conn->prepare('SELECT * FROM PATIENT_LOCATION WHERE patient_id=? LIMIT 1');$s->bind_param('i',$patientId);$s->execute();$saved=$s->get_result()->fetch_assoc();
    json_out(['success'=>true,'message'=>'Bangladesh location saved to MySQL.','location'=>$saved,'country'=>'Bangladesh']);
} catch(Throwable $e) {error_log('ArthriCare location error: '.$e->getMessage());json_out(['success'=>false,'message'=>'Location could not be saved. Check the database migration and PHP error log.'],500);}
