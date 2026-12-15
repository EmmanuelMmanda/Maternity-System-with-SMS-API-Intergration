<?php
declare(strict_types=1);
// All links work under a subdirectory as well as a dedicated host.
date_default_timezone_set('Africa/Dar_es_Salaam');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','samesite'=>'Lax','path'=>'/']);
session_name('maternity_care');
session_start();
header('Cache-Control: private, no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'; object-src 'none'");
$root=in_array(basename(dirname($_SERVER['SCRIPT_NAME'])),['officers','maternals'],true)?'../':'./';
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function go(string $target, string $msg=''): never {
    if ($msg!=='') $_SESSION['notice']=$msg;
    header("Location: ".$target,true,303);exit;
}
function post(string $name): string {return is_string($_POST[$name]??null)?trim($_POST[$name]):'';}
function denied(int $code, string $message): never {
    global $root;
    http_response_code($code);
    startPage('Unable to continue');
    echo '<section class="box"><h1>'.h($message).'</h1><p><a class="btn" href="'.$root.'index.php">Return to sign in</a></p></section>';
    endPage();exit;
}
function signedIn(string $key): string {
    global $root;
    if (empty($_SESSION[$key])) go($root.($key==='officer'?'admin':'index').'.php','Sign in to continue.');
    return $_SESSION[$key];
}
function token(): string {return '<input type="hidden" name="_csrf" value="'.h($_SESSION['csrf']).'">';}
$_SESSION['csrf']??=bin2hex(random_bytes(32));
$isPost=$_SERVER['REQUEST_METHOD']==='POST';
if($isPost&&!hash_equals($_SESSION['csrf'],post('_csrf')))denied(403,'This form has expired.');
function icon($key,int $size=20):string{
    static $paths=[
       'form'=>'M8 5H5v16h14V5h-3 M9 3h6v4H9zM8 12h8M8 16h5',
       'cal'=>'M3 8h18M7 3v4M17 3v4 M5 5h14q2 0 2 2v12q0 2-2 2H5q-2 0-2-2V7q0-2 2-2M7 13h1M12 13h1M17 13h.2M7 17h1M12 17h1',
       'next'=>'m9 6 6 6-6 6',
       'down'=>'m6 9 6 6 6-6',
       'back'=>'m10 5-7 7 7 7M3 12h18',
       'go'=>'M3 12h18m-7-7 7 7-7 7',
       'time'=>'M12 3a9 9 0 1 0 0 18 9 9 0 1 0 0-18M12 7v5l4 2',
       'msg'=>'M21 16a3 3 0 0 1-3 3H9l-5 3V7a3 3 0 0 1 3-3h11q3 0 3 3zM8 10h9m-9 4h6',
       'check'=>'m5 12 5 5L20 7',
       'person'=>'M8 8a4 4 0 1 0 8 0 4 4 0 1 0-8 0M4 21v-1q0-5 8-5t8 5v1',
       'bell'=>'M5 11q0-6 7-6t7 6v3l2 4H3l2-4zM10 21h4M12 3v2',
       'mother'=>'M7 7a3 3 0 1 1 6 0 3 3 0 1 1-6 0m0 3Q1 12 4 18q2 4 8 4M6 15q2 5 8 4 8-1 6-8M9 15l4-2m3-5a2.8 2.8 0 1 0 0 5.6 2.8 2.8 0 1 0 0-5.6',
       'more'=>'M4 12h1m6 0h1m6 0h1',
       'home'=>'m3 10 9-7 9 7v11h-6v-8H9v8H3z',
       'chart'=>'M4 20V9m6 11V3m6 17v-6m5 6V6',
       'book'=>'M12 6Q6 3 2 4v14q4-1 10 2 6-3 10-2V4q-4-1-10 2v14',
       'plus'=>'M4 12h16M12 4v16',
       'search'=>'M10 3a7 7 0 1 0 0 14 7 7 0 1 0 0-14m5 12 6 6',
    ];
    return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$paths[$key].'"/></svg>';
}
function startPage(string $title,string $role='',string $active=''):void{
    global $root;
    $officer=$role==='officer';
    $folder=$officer?'officers':'maternals';
    $target=$role?$root.$folder.'/home.php':$root.'index.php';
    $menu=['home'=>['home','Overview'],'appointments'=>['cal','Visits']];
    $menu+=$officer?['maternals'=>['person','Patients'],'diagnosis'=>['form','Care records'],'child'=>['mother','Children'],'notifications'=>['msg','Messages'],'report'=>['chart','Reports']]:['diagnosis'=>['form','My records'],'notifications'=>['bell','Messages']];
    $links=function($items)use($root,$folder,$active) {
        foreach($items as $slug=>[$i,$name])echo '<a href="'.$root.$folder.'/'.$slug.'.php" '.($active===$slug?'aria-current="page"':'').'>'.icon($i).'<span>'.$name.'</span></a>';
    };?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?=h($title)?> · Maternity Care</title>
<link rel="stylesheet" href="<?=$root?>css/care.css"><script defer src="<?=$root?>css/care.js"></script>
</head><body class="<?=$role?'member':'entry'?>">
<header><div class="bar"><a class="brand" href="<?=h($target)?>"><?=icon('mother',25)?> Maternity Care</a>
<?php if($role):?><details class="account"><summary><span class="tag"><?=$officer?'Care team':'Patient'?> <?=icon('down',14)?></span></summary>
<div class="pop"><b><?=h($_SESSION[$role])?></b><form action="<?=$root?>includes/logout.php" method="post"><?=token()?><button class="quiet">Sign out</button></form></div></details><?php endif?>
</div></header>
<?php if($role):?><nav aria-label="Clinic"><div class="nav-inner"><?php $links(array_slice($menu,0,4,true));if($officer):?><details class="extra"><summary><?=icon('more')?><span>More</span></summary><div class="pop"><?php $links(array_slice($menu,4,null,true))?></div></details><div class="wide-nav"><?php $links(array_slice($menu,4,null,true))?></div><?php endif?></div></nav><?php endif?>
<main>
<?php if(isset($_SESSION['notice'])):?><div class="notice" role="status"><?=h($_SESSION['notice'])?></div><?php unset($_SESSION['notice']);endif;
}
function endPage():void {echo '</main></body></html>';}
function errorNote($error):void {if($error)echo '<div class="warn" role="alert">'.h($error).'</div>';}
function when($d,$long=false):string{
    $day=DateTimeImmutable::createFromFormat('!Y-m-d',(string)$d);
    return $day&&$day->format('Y-m-d')===$d?$day->format($long?'D, j F Y':'j F Y'):'Date unavailable';
}
function dateOk($d):bool{return when($d)!=='Date unavailable';}
function inputField($label,$key,$type='text',$ico='form',$value='',$extra=''):void{
    $v=($type==='password'?'':(post($key)?:$value));
    echo '<label class="field"><span>'.h($label).'</span><span class="control"><input required name="'.h($key).'" type="'.h($type).'" value="'.h($v).'" '.$extra.'>';
    if($type==='date'||$type==='time')echo '<span class="formatted"></span>';
    echo icon($ico,19).'</span></label>';
}
function choices($label,$name,$opts,$default='',bool $required=true):void{
    echo '<label class="field"><span>'.h($label).'</span><span class="control"><select '.($required?'required':'').' name="'.h($name).'">';
    foreach($opts as $v=>$title)echo '<option value="'.h($v).'" '.((string)(post($name)?:$default)===(string)$v?'selected':'').'>'.h($title).'</option>';
    echo '</select>'.icon('down',19).'</span></label>';
}
function infoRows($rows):void{foreach($rows as $k=>$v)echo '<div class="line"><span>'.h($k).'</span><b>'.h($v).'</b></div>';}
function notice($s):void{echo '<div class="info">'.icon('msg').'<p>'.h($s).'</p></div>';}
function db(){static $db;if(!isset($db)){
    require __DIR__.'/database.php';
    $db=$conn;$db->set_charset('utf8mb4');
}return $db;}
function rows(string $sql,array $params=[]):array{return db()->execute_query($sql,$params)->fetch_all(MYSQLI_ASSOC);}
function change(string $sql,array $params=[]):int{db()->execute_query($sql,$params);return db()->affected_rows;}
function transaction(callable $fn):void{
    db()->begin_transaction();
    try{$fn();db()->commit();}catch(Throwable $e){db()->rollback();throw $e;}
}
function first(string $sql,array $params=[]):?array{return rows($sql,$params)[0]??null;}
function countRows(string $sql,array $params=[]):int{return (int)first('SELECT COUNT(*) AS n FROM '.$sql,$params)['n'];}
const STAGES=['Pre Natal'=>'Antenatal','Post Natal'=>'Postnatal'];
function stageLabel($s){return STAGES[$s]??$s;}
function badge($status){$item=match((string)$status){'1'=>['good','Approved'],'2'=>['bad','Declined'],'0'=>['wait','Pending'],default=>['','Check status']};return '<span class="tag '.$item[0].'">'.$item[1].'</span>';}
set_exception_handler(function(Throwable $e){
    error_log('Maternity Care: '.get_class($e).' at '.basename($e->getFile()).':'.$e->getLine());
    if(!headers_sent())http_response_code(500);
    echo '<p role="alert">The request could not be completed. Check your records before trying again.</p>';
});

