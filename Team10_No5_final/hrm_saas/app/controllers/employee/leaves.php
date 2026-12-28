<?php
require_once dirname(__DIR__,2).'/services/attendance_leave.php';
$me=tv3Guard('employee');$cid=companyId();$eid=employeeId();$company=tv3Company($cid);$emp=tv3Employee($cid,$eid);$quota=tv3Quota($emp,$company);$today=date('Y-m-d');$errors=[];$success=flash('tv3_success');
$mode=tv3Get('mode','list');$firstYear=min((int)date('Y'),(int)substr(tv3HireDate($emp),0,4));$year=(int)tv3Get('year',date('Y'));if($year<$firstYear||$year>(int)date('Y'))$year=(int)date('Y');
$draftKey='tv3_leave_'.$cid.'_'.$eid;$step='input';$v=['leave_type'=>'','start_date'=>'','end_date'=>'','half_day'=>'0','reason'=>''];
if($mode==='create' && isset($_SESSION[$draftKey])) $v=$_SESSION[$draftKey]['data'];
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
    $op=postValue('operation');
    try {
        if($op==='cancel') {
            $id=(int)postValue('id');$wasApproved=tv3Transaction(function(PDO $pdo) use($cid,$eid,$id,$today) {
                tv3Employee($cid,$eid,true);$l=one('SELECT * FROM leaves WHERE company_id=? AND employee_id=? AND id=? FOR UPDATE',[$cid,$eid,$id]);
                if(!$l||!($l['status']==='pending'||($l['status']==='approved'&&$l['start_date']>$today))) throw new InvalidArgumentException('Không tìm thấy đơn có thể hủy.');
                $s=$pdo->prepare("UPDATE leaves SET status='cancelled' WHERE company_id=? AND employee_id=? AND id=? AND (status='pending' OR (status='approved' AND start_date>?))");$s->execute([$cid,$eid,$id,$today]);if($s->rowCount()!==1) throw new InvalidArgumentException('Đơn không còn có thể hủy.');return $l['status']==='approved';
            });$mail=!$wasApproved||tv3Mail(tv3HrEmail($cid),'[HRM] Hủy đơn nghỉ đã duyệt',tv3Name($emp).' đã hủy đơn #'.$id.'.');tv3Success('Đã hủy đơn.'.($mail?'':' Không gửi được email báo HR.'),'employee/leaves',['year'=>$year]);
        }
        $mode='create';
        if($op==='confirm') { $v=[];foreach(['leave_type','start_date','end_date','half_day','reason'] as $key)$v[$key]=trim(postValue($key));$v=tv3ValidateLeave($v,$cid,$eid,$emp,$company);$_SESSION[$draftKey]=['data'=>$v,'token'=>bin2hex(random_bytes(32))];$step='confirm'; }
        elseif($op==='back') { if(isset($_SESSION[$draftKey])) $v=$_SESSION[$draftKey]['data'];$step='input'; }
        elseif($op==='submit') {
            $draft=$_SESSION[$draftKey]??null;if(!$draft||!hash_equals($draft['token'],postValue('draft_token'))) throw new InvalidArgumentException('Phiên xác nhận đã hết hạn. Vui lòng nhập lại.');$v=$draft['data'];
            $v=tv3Transaction(function(PDO $pdo) use($cid,$eid,$v) { $emp=tv3Employee($cid,$eid,true);$c=tv3Company($cid);$v=tv3ValidateLeave($v,$cid,$eid,$emp,$c);$pdo->prepare("INSERT INTO leaves (company_id,employee_id,leave_type,start_date,end_date,half_day,days,reason,status) VALUES (?,?,?,?,?,?,?,?,'pending')")->execute([$cid,$eid,$v['leave_type'],$v['start_date'],$v['end_date'],$v['half_day'],$v['days'],$v['reason']]);return $v; });
            unset($_SESSION[$draftKey]);$mail=tv3Mail(tv3HrEmail($cid),'[HRM] Đơn nghỉ phép mới',tv3Name($emp).' — '.TV3_TYPES[$v['leave_type']].' — '.tv3Period($v).' — '.tv3Num($v['days'])." ngày\nLý do: ".$v['reason']."\n".rtrim(config('APP_URL'),'/').'/'.tv3Url('hr/leaves'));flash('tv3_done','Bạn đã đăng ký thành công đơn nghỉ.'.($mail?'':' Không gửi được email báo HR.'));tv3Redirect('employee/leaves',['mode'=>'done']);
        } else throw new InvalidArgumentException('Thao tác không hợp lệ.');
    } catch(Throwable $ex) { $errors[]=tv3Error($ex);if(tv3Ajax())tv3Json(['ok'=>false,'message'=>end($errors)],422); }
}
if($mode==='done') { $done=flash('tv3_done');if(!$done)tv3Redirect('employee/leaves');$step='done'; }
$balance=tv3Balance($cid,$eid,$mode==='list'?$year:(int)date('Y'),$quota);
if($mode==='list') { $leaves=many('SELECT l.*,u.name reviewer FROM leaves l LEFT JOIN users u ON u.id=l.approved_by AND u.company_id=l.company_id WHERE l.company_id=? AND l.employee_id=? AND l.start_date>=? AND l.start_date<? ORDER BY l.created_at DESC,l.id DESC',[$cid,$eid,$year.'-01-01',($year+1).'-01-01']);tv3Render('employee/leave_list','Đơn của tôi',get_defined_vars()); }
else tv3Render('employee/leave_create','Tạo đơn nghỉ phép',get_defined_vars());
