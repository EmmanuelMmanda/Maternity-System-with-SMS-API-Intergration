<?php
require __DIR__.'/care.php';
$register=$mode==='register';$team=$mode==='officer';$error='';
if($isPost){
    $name=post('username');$secret=$_POST[$register?'password1':'password']??'';
    if(!is_string($secret)||str_contains($secret,chr(0))||$secret===''||$name==='')$error='Enter your username and password.';
    elseif($register){
        $birth=post('birth_date');
        if(!preg_match('/^[\pL\pN_.-]{3,40}$/uD',$name))$error='Use 3 to 40 letters, numbers, dots, dashes or underscores.';
        elseif(!dateOk($birth)||$birth>date('Y-m-d')||!post('fullname')||!post('address')||!filter_var(post('email'),FILTER_VALIDATE_EMAIL)||!preg_match('/^\+?[0-9]{8,15}$/D',post('phone')))$error='Check your name, date of birth and contact details.';
        elseif(strlen($secret)<10||strlen($secret)>72||$secret!==($_POST['password2']??''))$error='Enter matching passwords of 10 to 72 characters.';
        elseif(first('SELECT username FROM maternals WHERE username=?',[$name]))$error='Choose another username.';
        else{
            change('INSERT INTO maternals (fullname,username,password,email,phone,address,birth_date) VALUES (?,?,?,?,?,?,?)',[post('fullname'),$name,password_hash($secret,PASSWORD_DEFAULT),post('email'),post('phone'),post('address'),$birth]);
            go('index.php','Account created. Sign in to request a visit.');
        }
    }else{
        $row=first($team?'SELECT username,password FROM medical_officer WHERE username=?':'SELECT username,password FROM maternals WHERE username=?',[$name]);
        $hash=(string)($row['password']??'');
        // Read legacy accounts without creating any new MD5 password entries.
        $verified=$row&&(password_verify($secret,$hash)||(strlen($hash)===32&&hash_equals($hash,md5($secret))));
        if($verified){
            session_regenerate_id(true);$_SESSION=[$mode=>$row['username']];
            go(($team?'officers':'maternals').'/'.'appointments.php');
        }
        $error='Check your username and password.';
    }
}
startPage($register?'Create account':'Sign in');?>
<section class="box">
<div class="heading kicker"><span class="tag"><?=icon($team?'form':'person',16)?> <?=$team?'Care team':'Patient'?></span>
<?php if(!$register):?><a class="quiet" href="<?=$team?'index':'admin'?>.php"><?=$team?'Patient sign-in':'Care team sign-in'?> <?=icon('next',15)?></a><?php endif?></div>
<h1><?=$register?'Create account':'Sign in'?></h1><p class="sub"><?=$register?'Patient details':($team?'Review visit requests and care records.':'Request a visit or check its status.')?></p>
<?php errorNote($error);?>
<form method="post"><?=token()?>
<?php if($register){inputField('Full name','fullname','text','person','','autocomplete="name" maxlength="90"');inputField('Date of birth','birth_date','date','cal','','max="'.date('Y-m-d').'"');inputField('Phone number','phone','tel','msg','','autocomplete="tel"');inputField('Email','email','email','msg','','autocomplete="email"');inputField('Address','address','text','home','','maxlength="90"');}
inputField('Username','username','text','person','','autocomplete="username" maxlength="40"');
inputField('Password',$register?'password1':'password','password','form','','autocomplete="'.($register?'new':'current').'-password"');
if($register)inputField('Repeat password','password2','password','form','','autocomplete="new-password"');?>
<button class="btn" name="<?=$register?'register':'login'?>"><?=$register?'Create account':'Sign in'?> <?=icon('go',18)?></button>
</form><?php if(!$team):?><a class="quiet center" href="<?=$register?'index':'register'?>.php"><?=$register?'Return to sign in':'Create a patient account'?></a><?php endif?></section><?php endPage();
