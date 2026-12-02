<?php
require_once __DIR__ . '/api/bootstrap.php';
require_method('GET'); require_patient();
$type=strtolower(trim((string)($_GET['type']??'hospitals')));
$terms=['hospitals'=>'hospitals','clinics'=>'clinics'];
if(!isset($terms[$type])) json_out(['success'=>false,'message'=>'Choose hospitals or clinics.'],400);
$districts=['Bagerhat','Bandarban','Barguna','Barishal','Bhola','Bogura','Brahmanbaria','Chandpur','Chattogram','Chuadanga','Cox’s Bazar','Cumilla','Dhaka','Dinajpur','Faridpur','Feni','Gaibandha','Gazipur','Gopalganj','Habiganj','Jamalpur','Jashore','Jhalokathi','Jhenaidah','Joypurhat','Khagrachhari','Khulna','Kishoreganj','Kurigram','Kushtia','Lakshmipur','Lalmonirhat','Madaripur','Magura','Manikganj','Meherpur','Moulvibazar','Munshiganj','Mymensingh','Naogaon','Narail','Narayanganj','Narsingdi','Natore','Netrokona','Nilphamari','Noakhali','Pabna','Panchagarh','Patuakhali','Pirojpur','Rajbari','Rajshahi','Rangamati','Rangpur','Satkhira','Shariatpur','Sherpur','Sirajganj','Sunamganj','Sylhet','Tangail','Thakurgaon'];
$address=trim((string)($_GET['address']??'')); $sub=trim((string)($_GET['sub_district']??'')); $district=trim((string)($_GET['district']??''));
if($address===''||$sub===''||$district==='') {
  $s=$conn->prepare('SELECT address,sub_district,district FROM PATIENT_LOCATION WHERE patient_id=? LIMIT 1');$pid=(int)$_SESSION['patient_id'];$s->bind_param('i',$pid);$s->execute();$saved=$s->get_result()->fetch_assoc()?:[];
  $address=$address?:trim((string)($saved['address']??''));$sub=$sub?:trim((string)($saved['sub_district']??''));$district=$district?:trim((string)($saved['district']??''));
}
$valid=null;foreach($districts as $item)if(mb_strtolower($item)===mb_strtolower($district)){$valid=$item;break;}
if($address===''||mb_strlen($address)>300)json_out(['success'=>false,'message'=>'Enter a valid house address (maximum 300 characters).'],400);
if($sub===''||mb_strlen($sub)>120)json_out(['success'=>false,'message'=>'Enter your sub-district (Upazila/Thana).'],400);
if(!$valid)json_out(['success'=>false,'message'=>'Select a valid district in Bangladesh.'],400);
$query=$terms[$type].' near '.$address.', '.$sub.', '.$valid.', Bangladesh';
$url='https://www.google.com/maps/search/?api=1&query='.rawurlencode($query);
json_out(['success'=>true,'address'=>$address,'sub_district'=>$sub,'district'=>$valid,'country'=>'Bangladesh','search_type'=>$type,'search_url'=>$url,'notice'=>'Google Maps opens outside ArthriCare. Verify provider details, services, and appointment availability directly with the facility.']);
