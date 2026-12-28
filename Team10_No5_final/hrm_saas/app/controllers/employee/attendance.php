<?php
require_once dirname(__DIR__,2).'/services/attendance_leave.php';
$me=tv3Guard('employee');$cid=companyId();$eid=employeeId();$company=tv3Company($cid);$emp=tv3Employee($cid,$eid);$today=date('Y-m-d');$errors=[];$success=flash('tv3_success');
$month=tv3Get('month',date('Y-m'));try { [$from,$to]=tv3Month($month); } catch(InvalidArgumentException $ex) { $errors[]=$ex->getMessage();$month=date('Y-m');[$from,$to]=tv3Month($month); }
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
    try { $op=postValue('operation'); if(!in_array($op,['check_in','check_out'],true)) throw new InvalidArgumentException('Thao tác không hợp lệ.');
        tv3Transaction(function(PDO $pdo) use($cid,$eid,$op,$company) {
            tv3Employee($cid,$eid,true);$now=date('Y-m-d H:i:s');$date=substr($now,0,10);$ip=tv3Ip();
            $a=one('SELECT * FROM attendances WHERE company_id=? AND employee_id=? AND work_date=? FOR UPDATE',[$cid,$eid,$date]);
            if($op==='check_in') { if($a) throw new InvalidArgumentException('Bạn đã check-in hôm nay lúc '.tv3Time($a['check_in']).'.'); $m=tv3Metrics($date,$now,null,$company);$pdo->prepare('INSERT INTO attendances (company_id,employee_id,work_date,check_in,check_in_ip,late_minutes,note,updated_at) VALUES (?,?,?,?,?,?,?,NOW())')->execute([$cid,$eid,$date,$now,$ip,$m['late_minutes'],tv3Working($date,$company)?null:'Ngoài ngày làm việc']); }
            else { if(!$a) throw new InvalidArgumentException('Bạn chưa check-in hôm nay.'); if($now<$a['check_in']) throw new InvalidArgumentException('Giờ ra không được trước giờ vào.'); $m=tv3Metrics($date,$a['check_in'],$now,$company);$pdo->prepare('UPDATE attendances SET check_out=?,check_out_ip=?,early_minutes=?,work_minutes=?,updated_at=NOW() WHERE company_id=? AND employee_id=? AND work_date=?')->execute([$now,$ip,$m['early_minutes'],$m['work_minutes'],$cid,$eid,$date]); }
        }); tv3Success($op==='check_in'?'Đã check-in.':'Đã cập nhật giờ check-out.','employee/attendance',['month'=>$month]);
    } catch(Throwable $ex) { $errors[]=tv3Error($ex);if(tv3Ajax()) tv3Json(['ok'=>false,'message'=>end($errors)],422); }
}
$todayRecord=one('SELECT * FROM attendances WHERE company_id=? AND employee_id=? AND work_date=?',[$cid,$eid,$today]);
$todayLeaves=many("SELECT * FROM leaves WHERE company_id=? AND employee_id=? AND status='approved' AND start_date<=? AND end_date>=?",[$cid,$eid,$today,$today]);
$records=many('SELECT * FROM attendances WHERE company_id=? AND employee_id=? AND work_date BETWEEN ? AND ?',[$cid,$eid,$from,$to]);
$approved=many("SELECT * FROM leaves WHERE company_id=? AND employee_id=? AND status='approved' AND start_date<=? AND end_date>=?",[$cid,$eid,$to,$from]);
[$ai,$li]=tv3Index($records,$approved,$company,$from,$to);$rows=[];$tot=[];
foreach(tv3Range($from,min($to,$today)) as $date) { $a=$ai[$eid][$date]??null;$cell=tv3Cell($date,$a,$li[$eid][$date]??[],$company,$emp);$rows[]=['date'=>$date,'attendance'=>$a,'cell'=>$cell];tv3AddTotals($tot,$cell); }
$balance=tv3Balance($cid,$eid,(int)date('Y'),tv3Quota($emp,$company));$serverTime=date(DATE_ATOM);
tv3Render('employee/attendance','Chấm công',get_defined_vars());
