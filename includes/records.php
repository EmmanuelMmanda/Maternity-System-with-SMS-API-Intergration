<?php
require __DIR__.'/care.php';
$patient=$mode==='my';
$role=$patient?'maternal':'officer';$self=signedIn($role);
$record=$mode==='record';$child=$mode==='child';$entry=$record||$child;
$names=[];$error='';$user=$self;
if(!$patient){
    $list=rows($child?"SELECT m.username,m.fullname FROM maternals m WHERE EXISTS (SELECT 1 FROM diagnosis d WHERE d.maternal_uname=m.username AND d.stage='Post Natal') ORDER BY m.fullname":"SELECT username,fullname FROM maternals ORDER BY fullname");
    foreach($list as $v)$names[$v['username']]=$v['fullname'].' · '.$v['username'];
    $user=post('maternal')?:post('name')?:post('mname')?:($_GET['patient']??'');
    if(!is_string($user)||!isset($names[$user]))$user='';
}
$groups=['O+','O-','A+','A-','B+','B-','AB+','AB-'];
if($isPost&&$entry){
    $birth=post('date');$weight=post('weight');$blood=post('blood');
    if(!$user||!in_array($blood,$groups,true)||!is_numeric($weight)||(float)$weight<=0||!post('remarks'))$error='Check the patient, blood group, weight and notes.';
    elseif($record&&isset(STAGES[post('stage')])){
        change('INSERT INTO diagnosis (maternal_uname,blood_group,weight,stage,remarks) VALUES (?,?,?,?,?)',[$user,$blood,$weight,post('stage'),post('remarks')]);
        go('maternals.php?patient='.rawurlencode($user),'Care record saved.');
    }
    elseif($child&&post('cname')&&dateOk($birth)&&$birth<=date('Y-m-d')&&in_array(post('gender'),['Male','Female'],true)&&in_array(post('vaccine'),['Yes','NO'],true)){
        change('INSERT INTO child (child_name,maternal_uname,blood_group,weight,gender,birthdate,vaccinated,remarks) VALUES (?,?,?,?,?,?,?,?)',[post('cname'),$user,$blood,$weight,post('gender'),$birth,post('vaccine'),post('remarks')]);
        go('maternals.php?patient='.rawurlencode($user),'Child record saved.');
    }else $error='Complete the record before saving.';
}
$title=match($mode){'my'=>'My records','patients'=>'Patients','child'=>'Add child record','record'=>'Add care record'};
startPage($title,$role,match($mode){'patients'=>'maternals','child'=>'child',default=>'diagnosis'});?>
<section class="box narrow"><h1><?=$title?></h1><?php errorNote($error);?>
<?php if(!$patient):?>
<?php if(!$names):?><p class="empty"><?=$child?'No patients with a postnatal care record.':'No patients yet.'?></p><?php if($child):?><a class="quiet" href="diagnosis.php">Add a care record</a><?php endif?>
<?php else:?><form method="post" class="top-space"><?=token()?><?php
choices('Patient',$child?'mname':($entry?'name':'maternal'),[''=>'Choose a patient']+$names,$user);
if($entry){
    if($child){inputField('Child’s name','cname','text','person','','maxlength="80"');inputField('Date of birth','date','date','cal','','max="'.date('Y-m-d').'"');
        choices('Gender','gender',[''=>'Select','Male'=>'Male','Female'=>'Female']);choices('Vaccinated','vaccine',[''=>'Select','Yes'=>'Yes','NO'=>'No']);
    }else choices('Stage','stage',[''=>'Select']+STAGES);
    echo '<div class="cols">';
    choices('Blood group','blood',[''=>'Select']+array_combine($groups,$groups));
    inputField('Weight (kg)','weight','number','form','','min="0.01" step="0.01"');echo '</div>';?>
    <label class="field"><span>Notes</span><textarea required name="remarks" maxlength="200"><?=h(post('remarks'))?></textarea></label>
<?php }?><button class="btn"><?=$entry?'Save record':'View records'?> <?=icon('go',17)?></button></form><?php endif;endif;
if(!$entry&&$user){
    $info=first('SELECT fullname, phone, email, address, birth_date FROM maternals WHERE username=?',[$user]);
    $history=rows('SELECT stage, blood_group, weight, remarks FROM diagnosis WHERE maternal_uname=? ORDER BY id DESC',[$user]);
    $kids=rows('SELECT child_name, birthdate, blood_group, weight, gender, vaccinated, remarks FROM child WHERE maternal_uname=? ORDER BY id DESC',[$user]);?>
    <div class="stack top-space"><h2><?=h($info['fullname'])?></h2>
    <details class="card"><summary>Contact and personal details <?=icon('down',16)?></summary><?php infoRows(['Born'=>when($info['birth_date']),'Phone'=>$info['phone'],'Email'=>$info['email'],'Address'=>$info['address']]);?></details>
    <h2>Care records</h2><?php if(!$history)echo '<p class="muted">No care records yet.</p>';
    foreach($history as $r):?><div class="card"><?php infoRows(['Stage'=>stageLabel($r['stage']),'Blood group'=>$r['blood_group'],'Weight (kg)'=>$r['weight'],'Notes'=>$r['remarks']]);?></div><?php endforeach;?>
    <?php if(!$patient):?><a class="quiet" href="diagnosis.php?patient=<?=rawurlencode($user)?>"><?=icon('plus',17)?> Add care record</a><?php endif?>
    <h2>Children</h2><?php if(!$kids)echo '<p class="muted">No linked child records.</p>';
    foreach($kids as $k):?><details class="card"><summary><?=h($k['child_name'])?> <?=icon('down',16)?></summary><?php infoRows(['Born'=>when($k['birthdate']),'Gender'=>$k['gender'],'Weight (kg)'=>$k['weight'],'Blood group'=>$k['blood_group'],'Vaccinated'=>$k['vaccinated'],'Notes'=>$k['remarks']]);?></details><?php endforeach;?>
    <?php if(!$patient&&in_array('Post Natal',array_column($history,'stage'),true)):?><a class="quiet" href="child.php?patient=<?=rawurlencode($user)?>"><?=icon('plus',17)?>Add child record</a><?php endif?>
    </div>
<?php }?></section><?php endPage();
