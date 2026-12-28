<?php
require_once dirname(__DIR__,2).'/services/attendance_leave.php';
$me=tv3Guard('user'); $cid=companyId(); $company=tv3Company($cid); $errors=[]; $success=flash('tv3_success');
$month=tv3Get('month',date('Y-m')); try { [$from,$to]=tv3Month($month); } catch(InvalidArgumentException $ex) { $errors[]=$ex->getMessage(); $month=date('Y-m'); [$from,$to]=tv3Month($month); }
$department=tv3Get('department'); $keyword=trim(tv3Get('keyword')); $p=max(1,(int)tv3Get('p','1'));
$filters=['month'=>$month,'department'=>$department,'keyword'=>$keyword,'p'=>$p];
if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
    try {
        if(postValue('operation')!=='edit') throw new InvalidArgumentException('Thao tác không hợp lệ.');
        $eid=(int)postValue('employee_id'); $date=postValue('work_date'); $in=postValue('check_in'); $out=postValue('check_out'); $reason=trim(postValue('edited_reason'));
        if(!tv3Date($date)||$date>date('Y-m-d')) throw new InvalidArgumentException('Không thể sửa công ngày này.');
        if($reason===''||tv3Len($reason)>255) throw new InvalidArgumentException('Hãy nhập lý do sửa công, tối đa 255 ký tự.');
        $validTime=static fn($t)=>preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/D',$t);
        if(!$validTime($in)||($out!==''&&(!$validTime($out)||strtotime($date.' '.$out)<=strtotime($date.' '.$in)))) throw new InvalidArgumentException('Giờ vào hợp lệ là bắt buộc; giờ ra phải sau giờ vào.');
        $in=$date.' '.$in.(strlen($in)===5?':00':''); $out=$out===''?null:$date.' '.$out.(strlen($out)===5?':00':'');
        if($in>date('Y-m-d H:i:s')||($out&&$out>date('Y-m-d H:i:s'))) throw new InvalidArgumentException('Không nhập giờ trong tương lai.');
        tv3Transaction(function(PDO $pdo) use($cid,$eid,$date,$in,$out,$reason,$me,$company) {
            $emp=tv3Employee($cid,$eid,true);
            if(!tv3EmploymentPeriod($date,$date,$emp)) throw new InvalidArgumentException('Không thể sửa công ngày này.');
            $m=tv3Metrics($date,$in,$out,$company);
            $old=one('SELECT id FROM attendances WHERE company_id=? AND employee_id=? AND work_date=? FOR UPDATE',[$cid,$eid,$date]);
            if($old) $pdo->prepare('UPDATE attendances SET check_in=?,check_out=?,late_minutes=?,early_minutes=?,work_minutes=?,edited_by=?,edited_reason=?,edited_at=NOW(),updated_at=NOW() WHERE company_id=? AND employee_id=? AND work_date=?')->execute([$in,$out,...array_values($m),$me['id'],$reason,$cid,$eid,$date]);
            else $pdo->prepare('INSERT INTO attendances (company_id,employee_id,work_date,check_in,check_out,late_minutes,early_minutes,work_minutes,edited_by,edited_reason,edited_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,NOW(),NOW())')->execute([$cid,$eid,$date,$in,$out,...array_values($m),$me['id'],$reason]);
        });
        tv3Success('Đã cập nhật bản ghi chấm công.','hr/attendances',$filters);
    } catch(Throwable $ex) { $errors[]=tv3Error($ex); if(tv3Ajax()) tv3Json(['ok'=>false,'message'=>end($errors)],422); }
}
$departments=many('SELECT id,name FROM departments WHERE company_id=? ORDER BY name',[$cid]);
$where='e.company_id=? AND COALESCE(e.hired_at,e.hire_date)<=? AND (e.resignation_date IS NULL OR e.resignation_date>=?)'; $params=[$cid,$to,$from];
if($department!=='') { $where.=' AND e.department_id=?';$params[]=(int)$department; }
if($keyword!=='') { $where.=" AND (COALESCE(e.code,e.employee_code) LIKE ? OR COALESCE(e.name,CONCAT(e.last_name,' ',e.first_name)) LIKE ?)";array_push($params,'%'.$keyword.'%','%'.$keyword.'%'); }
$total=(int)one('SELECT COUNT(*) n FROM employees e WHERE '.$where,$params)['n']; $pages=max(1,(int)ceil($total/20)); $p=min($p,$pages); $filters['p']=$p;
$export=tv3Get('export')==='csv'; $sql='SELECT e.*,d.name department_name FROM employees e LEFT JOIN departments d ON d.id=e.department_id AND d.company_id=e.company_id WHERE '.$where.' ORDER BY d.name,COALESCE(e.code,e.employee_code),e.id';
$employees=many($sql.($export?'':' LIMIT 20 OFFSET '.(($p-1)*20)),$params);
$dates=iterator_to_array(tv3Range($from,$to)); $records=[];$approved=[];
if($employees) { $ids=array_column($employees,'id');$q=implode(',',array_fill(0,count($ids),'?')); $records=many("SELECT * FROM attendances WHERE company_id=? AND work_date BETWEEN ? AND ? AND employee_id IN ($q)",[$cid,$from,$to,...$ids]); $approved=many("SELECT * FROM leaves WHERE company_id=? AND status='approved' AND start_date<=? AND end_date>=? AND employee_id IN ($q)",[$cid,$to,$from,...$ids]); }
[$attendanceIndex,$leaveIndex]=tv3Index($records,$approved,$company,$from,$to); $rows=[];
foreach($employees as $emp) { $id=(int)$emp['id'];$cells=[];$tot=[]; foreach($dates as $date) { $a=$attendanceIndex[$id][$date]??null; $l=$leaveIndex[$id][$date]??[]; $cell=tv3Cell($date,$a,$l,$company,$emp); $cell['attendance']=$a;$cell['leaves']=$l;$cells[$date]=$cell;tv3AddTotals($tot,$cell); } $rows[]=['employee'=>$emp,'cells'=>$cells,'tot'=>$tot]; }
if($export) { header('Content-Type: text/csv; charset=UTF-8');header('Content-Disposition: attachment; filename="attendance_'.$month.'.csv"');$fp=fopen('php://output','w');fwrite($fp,"\xEF\xBB\xBF");fputcsv($fp,['Mã','Họ và tên','Phòng ban',...array_map(fn($d)=>substr($d,-2),$dates),'Công','Muộn','Sớm','Phép','KL','Vắng'],',','"','');foreach($rows as $r) { $emp=$r['employee'];$t=$r['tot']; fputcsv($fp,[tv3CsvSafe(tv3Code($emp)),tv3CsvSafe(tv3Name($emp)),tv3CsvSafe($emp['department_name']??''),...array_column($r['cells'],'symbol'),$t['work'],$t['late'],$t['early'],$t['paid'],$t['unpaid'],$t['absent']],',','"',''); } fclose($fp);exit; }
tv3Render('hr/attendance_month','Bảng công tháng',get_defined_vars());
