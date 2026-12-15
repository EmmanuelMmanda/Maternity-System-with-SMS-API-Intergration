<?php
// Only a configured, explicitly enabled installation can request an SMS.
// This integration never marks a provider acknowledgement as phone delivery.
function smsEnabled():bool{
    return !defined('CARE_SANDBOX') && getenv('CARE_SMS_ENABLED')==='1' && getenv('BEEM_KEY') && getenv('BEEM_SECRET') && getenv('BEEM_SENDER') && function_exists('curl_init');
}
function sendDetails(string $phone,string $message):string{
    if(!smsEnabled())return 'SMS is off.';
    $number=preg_replace('/[^0-9]/','',$phone);
    if(strlen($number)===10 && $number[0]==='0')$number='255'.substr($number,1);
    if(!preg_match('/^[1-9][0-9]{7,14}$/D',$number))return 'No SMS requested. Check the phone number.';
    try{
        $request=curl_init('https://apisms.beem.africa/v1/send');
        curl_setopt_array($request,[
            CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>8,CURLOPT_CONNECTTIMEOUT=>3,
            CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_SSL_VERIFYPEER=>true,
            CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Basic '.base64_encode(getenv('BEEM_KEY').':'.getenv('BEEM_SECRET'))],
            CURLOPT_POSTFIELDS=>json_encode(['source_addr'=>getenv('BEEM_SENDER'),'encoding'=>0,'schedule_time'=>'','message'=>$message,'recipients'=>[['recipient_id'=>1,'dest_addr'=>$number]]],JSON_THROW_ON_ERROR)
        ]);
        $result=curl_exec($request);
        $code=curl_getinfo($request,CURLINFO_HTTP_CODE);
        if($result && $code>=200 && $code<300 && (json_decode($result,true)['successful']??false)===true)return 'SMS request accepted. Delivery is not confirmed.';
    }catch(Throwable $e){}
    return 'SMS not confirmed. Check the provider before retrying.';
}
