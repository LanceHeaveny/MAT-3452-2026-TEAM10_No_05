<?php
require_once dirname(__DIR__,2).'/services/attendance_leave.php';
$me=tv3Guard('user');$cid=companyId();$company=tv3Company($cid);$errors=[];$success=flash('tv3_success');
$statuses=$_GET['status']??['pending'];$statuses=is_array($statuses)?array_values(array_intersect(array_keys(TV3_STATUS),array_filter($statuses,'is_string'))):[];
$type=tv3Get('type');$department=tv3Get('department');$keyword=trim(tv3Get('keyword'));$from=tv3Get('from');$to=tv3Get('to');$size=tv3Get('size')==='20'?20:10;$p=max(1,(int)tv3Get('p','1'));
$filters=['status'=>$statuses?:[''],'type'=>$type,'department'=>$department,'keyword'=>$keyword,'from'=>$from,'to'=>$to,'size'=>$size,'p'=>$p];
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
    try { $id=(int)postValue('id');$decision=postValue('decision');$note=trim(postValue('review_note'));
        if(!in_array($decision,['approved','rejected'],true)||($decision==='rejected'&&($note===''||tv3Len($note)>255))) throw new InvalidArgumentException('Hãy nhập lý do từ chối, tối đa 255 ký tự.');
        $initial=one('SELECT employee_id FROM leaves WHERE company_id=? AND id=?',[$cid,$id]); if(!$initial) throw new InvalidArgumentException('Không tìm thấy đơn nghỉ.');
        [$leave,$emp]=tv3Transaction(function(PDO $pdo) use($cid,$id,$decision,$note,$me,$company,$initial) {
            $emp=tv3Employee($cid,(int)$initial['employee_id'],true);$company=tv3Company($cid);
            $leave=one('SELECT * FROM leaves WHERE company_id=? AND id=? AND employee_id=? FOR UPDATE',[$cid,$id,$emp['id']]);
            if(!$leave||$leave['status']!=='pending') throw new InvalidArgumentException('Đơn không còn ở trạng thái chờ duyệt.');
            if($decision==='approved'&&$leave['leave_type']==='annual') { $b=tv3Balance($cid,(int)$emp['id'],(int)substr($leave['start_date'],0,4),tv3Quota($emp,$company),$id);if((float)$leave['days']>$b['remaining']) throw new InvalidArgumentException('Nhân viên không đủ ngày phép năm.'); }
            $stmt=$pdo->prepare("UPDATE leaves SET status=?,review_note=?,reviewed_at=NOW(),approved_by=? WHERE id=? AND company_id=? AND employee_id=? AND status='pending'");$stmt->execute([$decision,$decision==='rejected'?$note:null,$me['id'],$id,$cid,$emp['id']]);if($stmt->rowCount()!==1) throw new InvalidArgumentException('Đơn không còn ở trạng thái chờ duyệt.');return [$leave,$emp];
        });
        $label=TV3_STATUS[$decision];$mail=tv3Mail($emp['email']??$emp['work_email'],'[HRM] '.$label.' đơn nghỉ phép',TV3_TYPES[$leave['leave_type']].' '.tv3Period($leave).' — '.$label.($decision==='rejected'?"\nLý do: $note":''));
        tv3Success('Đã xử lý đơn: '.$label.'.'.($mail?'':' Không gửi được email, vui lòng thông báo lại.'),'hr/leaves',$filters);
    } catch(Throwable $ex) { $errors[]=tv3Error($ex);if(tv3Ajax()) tv3Json(['ok'=>false,'message'=>end($errors)],422); }
}
$where='l.company_id=?';$params=[$cid];
if($statuses) { $where.=' AND l.status IN ('.implode(',',array_fill(0,count($statuses),'?')).')';array_push($params,...$statuses); }
if(isset(TV3_TYPES[$type])) { $where.=' AND l.leave_type=?';$params[]=$type; }
if($department!=='') { $where.=' AND e.department_id=?';$params[]=(int)$department; }
if($keyword!=='') { $where.=" AND (COALESCE(e.code,e.employee_code) LIKE ? OR COALESCE(e.name,CONCAT(e.last_name,' ',e.first_name)) LIKE ?)";array_push($params,'%'.$keyword.'%','%'.$keyword.'%'); }
if(($from!==''&&!tv3Date($from))||($to!==''&&!tv3Date($to))||($from!==''&&$to!==''&&$from>$to)) $errors[]='Từ ngày phải trước hoặc bằng Đến ngày và hợp lệ.';
else { if($from!=='') { $where.=' AND l.end_date>=?';$params[]=$from; } if($to!=='') { $where.=' AND l.start_date<=?';$params[]=$to; } }
$join=' FROM leaves l JOIN employees e ON e.id=l.employee_id AND e.company_id=l.company_id LEFT JOIN departments d ON d.id=e.department_id AND d.company_id=e.company_id WHERE '.$where;
$total=(int)one('SELECT COUNT(*) n'.$join,$params)['n'];$pages=max(1,(int)ceil($total/$size));$p=min($p,$pages);$filters['p']=$p;
$leaves=many('SELECT l.*,e.employee_code,e.code,e.name,e.first_name,e.last_name,e.leave_days_per_year,d.name department_name'.$join.' ORDER BY l.created_at,l.id LIMIT '.$size.' OFFSET '.(($p-1)*$size),$params);
foreach($leaves as &$l) { if($l['leave_type']==='annual') $l['remaining']=tv3Balance($cid,(int)$l['employee_id'],(int)substr($l['start_date'],0,4),tv3Quota($l,$company),(int)$l['id'])['remaining']; }unset($l);
$departments=many('SELECT id,name FROM departments WHERE company_id=? ORDER BY name',[$cid]);
tv3Render('hr/leave_approve','Duyệt đơn nghỉ phép',get_defined_vars());
