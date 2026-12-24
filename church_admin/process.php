<?php
declare(strict_types=1);
require_once '../config/config.php';
require_once __DIR__.'/common.php';
require_once __DIR__.'/install.php';
ce_require_admin(); ce_install($conn);
function ce_ids(string $field): array { $v=$_POST[$field]??[];if(!is_array($v))$v=[];return array_values(array_unique(array_filter(array_map('intval',$v),fn($x)=>$x>0))); }
function ce_save_map(mysqli $conn,string $table,string $fk,int $id,array $ids): void { $s=$conn->prepare("DELETE FROM `$table` WHERE `$fk`=?");$s->bind_param('i',$id);$s->execute();$s->close();if(!$ids)return;$s=$conn->prepare("INSERT INTO `$table`(`$fk`,department_id) VALUES(?,?)");foreach($ids as $did){$s->bind_param('ii',$id,$did);$s->execute();}$s->close(); }
/** Uploaded file saved under assets/uploads/$folder; null when none was chosen. */
function ce_upload_file(string $field,string $folder,array $extensions,int $maxBytes): ?string {
    $file=$_FILES[$field]??null;
    if(!is_array($file)||(int)$file['error']===UPLOAD_ERR_NO_FILE)return null;
    if((int)$file['error']!==UPLOAD_ERR_OK)throw new RuntimeException('Upload failed for the '.str_replace('_',' ',$field).'. It may be too large.');
    if((int)$file['size']>$maxBytes)throw new RuntimeException('The uploaded file is too large.');
    $extension=strtolower(pathinfo((string)$file['name'],PATHINFO_EXTENSION));
    if(!in_array($extension,$extensions,true))throw new RuntimeException('That file type is not supported.');
    $directory=dirname(__DIR__).'/assets/uploads/'.$folder;
    if(!is_dir($directory)&&!mkdir($directory,0775,true)&&!is_dir($directory))throw new RuntimeException('Could not create the upload folder.');
    $name=date('YmdHis').'_'.bin2hex(random_bytes(6)).'.'.$extension;
    if(!move_uploaded_file((string)$file['tmp_name'],$directory.'/'.$name))throw new RuntimeException('Could not save the uploaded file.');
    return 'assets/uploads/'.$folder.'/'.$name;
}
/** Church service with its summary (theme, readings, lessons and recommendations), which members read. */
function ce_save_service(mysqli $conn): void {
    $id=(int)($_POST['id']??0);
    $text=fn(string $key): string=>trim((string)($_POST[$key]??''));
    $date=$text('service_date');
    if($text('service_title')===''||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date))throw new RuntimeException('Service title and date are required.');
    foreach(['live_link','recording_url'] as $key){
        if($text($key)!==''&&!preg_match('~^https?://~i',$text($key)))throw new RuntimeException('Links must start with http:// or https://.');
    }
    $status=in_array($text('status'),['Draft','Published','Completed','Cancelled'],true)?$text('status'):'Published';
    $audience=$text('audience')==='Selected Departments'?'Selected Departments':'All Members';
    $departments=$audience==='Selected Departments'?ce_ids('department_ids'):[];
    if($audience==='Selected Departments'&&!$departments)throw new RuntimeException('Select at least one department.');

    $values=['service_title'=>$text('service_title'),'service_date'=>$date,'service_time'=>$text('service_time')?:null,'service_type'=>$text('service_type')?:'Sunday Service',
        'preacher'=>$text('preacher'),'theme'=>$text('theme'),'readings'=>$text('readings'),'lessons_learnt'=>$text('lessons_learnt'),'recommendations'=>$text('recommendations'),
        'audience'=>$audience,'live_platform'=>$text('live_platform'),'live_link'=>$text('live_link'),'is_live'=>isset($_POST['is_live'])?'1':'0','status'=>$status];
    $recording=ce_upload_file('recording_file','services',['mp4','webm','mov','m4v','mp3','m4a'],300*1024*1024);
    $thumbnail=ce_upload_file('thumbnail','services',['jpg','jpeg','png','webp'],5*1024*1024);
    if($recording!==null){$values['recording_type']='upload';$values['recording_path']=$recording;}
    elseif($text('recording_url')!==''){$values['recording_type']='external';$values['recording_path']=$text('recording_url');}
    if($thumbnail!==null)$values['thumbnail_path']=$thumbnail;

    if($id>0){
        $sql='UPDATE church_services SET '.implode(',',array_map(fn($c)=>"`$c`=?",array_keys($values))).' WHERE id=?';
        $params=array_values($values);$params[]=$id;
    }else{
        $values['created_by']=ce_user_id();
        $sql='INSERT INTO church_services(`'.implode('`,`',array_keys($values)).'`) VALUES('.implode(',',array_fill(0,count($values),'?')).')';
        $params=array_values($values);
    }
    $statement=$conn->prepare($sql);
    if(!$statement)throw new RuntimeException($conn->error);
    $statement->bind_param(str_repeat('s',count($params)),...$params);
    if(!$statement->execute())throw new RuntimeException($statement->error);
    if($id===0)$id=(int)$statement->insert_id;
    $statement->close();
    ce_save_map($conn,'church_service_departments','service_id',$id,$departments);
}
try{
ce_verify_csrf();$action=(string)($_POST['action']??'');
if($action==='save_theme'){
$id=(int)($_POST['id']??0);$year=(int)($_POST['theme_year']??date('Y'));$en=trim((string)($_POST['english_theme']??''));$lname=trim((string)($_POST['local_language_name']??'Local Language'));$local=trim((string)($_POST['local_theme']??''));$scripture=trim((string)($_POST['scripture_reference']??''));$ex=trim((string)($_POST['explanation']??''));$active=isset($_POST['is_active'])?1:0;$aud=(string)($_POST['audience']??'All Members');$aud=$aud==='Selected Departments'?'Selected Departments':'All Members';$deps=$aud==='Selected Departments'?ce_ids('department_ids'):[];if($en===''||$local==='')throw new RuntimeException('English and local-language themes are required.');if($year<2000||$year>2100)throw new RuntimeException('Enter a valid theme year.');if($aud==='Selected Departments'&&!$deps)throw new RuntimeException('Select at least one department.');
if($id>0){$s=$conn->prepare('UPDATE church_annual_themes SET theme_year=?,english_theme=?,local_language_name=?,local_theme=?,scripture_reference=?,explanation=?,audience=?,is_active=? WHERE id=?');$s->bind_param('issssssii',$year,$en,$lname,$local,$scripture,$ex,$aud,$active,$id);}else{$uid=ce_user_id();$s=$conn->prepare('INSERT INTO church_annual_themes(theme_year,english_theme,local_language_name,local_theme,scripture_reference,explanation,audience,is_active,created_by) VALUES(?,?,?,?,?,?,?,?,?)');$s->bind_param('issssssii',$year,$en,$lname,$local,$scripture,$ex,$aud,$active,$uid);}if(!$s->execute())throw new RuntimeException($s->error);if($id===0)$id=$s->insert_id;$s->close();ce_save_map($conn,'church_theme_departments','theme_id',$id,$deps);ce_flash('success','Annual theme saved successfully.');
}elseif($action==='delete_theme'){$id=(int)($_POST['id']??0);if($id<1)throw new RuntimeException('Invalid theme.');ce_save_map($conn,'church_theme_departments','theme_id',$id,[]);$s=$conn->prepare('DELETE FROM church_annual_themes WHERE id=?');$s->bind_param('i',$id);$s->execute();$s->close();ce_flash('success','Annual theme deleted.');
}elseif($action==='save_harvest'){
$id=(int)($_POST['id']??0);$year=(int)($_POST['harvest_year']??date('Y'));$name=trim((string)($_POST['harvest_name']??''));$category=(string)($_POST['harvest_category']??'General');if(!in_array($category,['Zone','Sunday School','General'],true))$category='General';$zoneId=(int)($_POST['zone_id']??0);$zone='';if($category!=='Zone')$zoneId=0;$target=max(0,(float)($_POST['target_amount']??0));$collected=max(0,(float)($_POST['amount_collected']??0));$date=trim((string)($_POST['harvest_date']??''));$notes=trim((string)($_POST['notes']??''));$status=(string)($_POST['status']??'Open');if(!in_array($status,['Planning','Open','Completed','Cancelled'],true))$status='Open';$aud=(string)($_POST['audience']??'All Members');$aud=$aud==='Selected Departments'?'Selected Departments':'All Members';$deps=$aud==='Selected Departments'?ce_ids('department_ids'):[];if($name==='')throw new RuntimeException('Harvest name is required.');if($year<2000||$year>2100)throw new RuntimeException('Enter a valid harvest year.');if($category==='Zone'){
    if($zoneId<1)throw new RuntimeException('Select a church zone for a Zone harvest.');
    $zs=$conn->prepare('SELECT zone_name FROM church_zones WHERE id=? LIMIT 1');
    if(!$zs)throw new RuntimeException('Unable to validate the selected church zone.');
    $zs->bind_param('i',$zoneId);$zs->execute();$zr=$zs->get_result()->fetch_assoc();$zs->close();
    if(!$zr)throw new RuntimeException('The selected church zone is invalid.');
    $zone=trim((string)$zr['zone_name']);
}if($aud==='Selected Departments'&&!$deps)throw new RuntimeException('Select at least one department.');
if($id>0){$s=$conn->prepare("UPDATE church_harvests SET harvest_year=?,harvest_name=?,harvest_category=?,zone_id=NULLIF(?,0),zone_name=NULLIF(?,''),target_amount=?,amount_collected=?,harvest_date=NULLIF(?,''),notes=?,audience=?,status=? WHERE id=?");$s->bind_param('issisddssssi',$year,$name,$category,$zoneId,$zone,$target,$collected,$date,$notes,$aud,$status,$id);}else{$uid=ce_user_id();$s=$conn->prepare("INSERT INTO church_harvests(harvest_year,harvest_name,harvest_category,zone_id,zone_name,target_amount,amount_collected,harvest_date,notes,audience,status,created_by) VALUES(?,?,?,NULLIF(?,0),NULLIF(?,''),?,?,NULLIF(?,''),?,?,?,?)");$s->bind_param('issisddssssi',$year,$name,$category,$zoneId,$zone,$target,$collected,$date,$notes,$aud,$status,$uid);}if(!$s->execute())throw new RuntimeException($s->error);if($id===0)$id=$s->insert_id;$s->close();ce_save_map($conn,'church_harvest_departments','harvest_id',$id,$deps);ce_flash('success','Harvest saved successfully.');
}elseif($action==='delete_harvest'){$id=(int)($_POST['id']??0);if($id<1)throw new RuntimeException('Invalid harvest.');ce_save_map($conn,'church_harvest_departments','harvest_id',$id,[]);$s=$conn->prepare('DELETE FROM church_harvests WHERE id=?');$s->bind_param('i',$id);$s->execute();$s->close();ce_flash('success','Harvest deleted.');
}elseif($action==='save_service'){ce_save_service($conn);ce_flash('success','Church service saved successfully.');
}elseif($action==='delete_service'){$id=(int)($_POST['id']??0);if($id<1)throw new RuntimeException('Invalid service.');ce_save_map($conn,'church_service_departments','service_id',$id,[]);$s=$conn->prepare('DELETE FROM church_services WHERE id=?');$s->bind_param('i',$id);$s->execute();$s->close();ce_flash('success','Church service deleted.');
}else throw new RuntimeException('Invalid action.');
}catch(Throwable $e){ce_flash('danger',$e->getMessage());}
ce_redirect((string)($_POST['return_to']??'../harvests/'));
