<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/common/auth.php';
require_once dirname(__DIR__).'/common/helper.php';
require_once dirname(__DIR__).'/common/mail.php';

const TV3_TYPES = ['annual'=>'Phép năm','sick'=>'Nghỉ ốm','unpaid'=>'Nghỉ không lương','other'=>'Việc riêng có lương'];
const TV3_STATUS = ['pending'=>'Chờ duyệt','approved'=>'Đã duyệt','rejected'=>'Từ chối','cancelled'=>'Đã hủy'];
const TV3_HALF = [0=>'Cả ngày',1=>'Sáng',2=>'Chiều'];
function tv3Get(string $key, string $default=''): string { return is_string($_GET[$key] ?? null) ? $_GET[$key] : $default; }
function tv3Len(string $s): int { return preg_match_all('/./us',$s) ?: strlen($s); }
function tv3Date(string $s): bool { $d=DateTimeImmutable::createFromFormat('!Y-m-d',$s); return $d && $d->format('Y-m-d')===$s; }
function tv3Ajax(): bool { return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')==='XMLHttpRequest'; }
function tv3Json(array $data,int $status=200): never { http_response_code($status); header('Content-Type: application/json; charset=UTF-8'); echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE); exit; }
function tv3Guard(string $role): array {
    if (session_status()!==PHP_SESSION_ACTIVE) startSession();
    $me=currentAccount();
    if (!$me || $me['role']!==$role) { if (tv3Ajax()) tv3Json(['ok'=>false,'message'=>'Không có quyền truy cập.'],403); go('login'); }
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET')==='POST') checkCsrf();
    return $me;
}
function tv3Url(string $route,array $params=[]): string { return url($route).($params?'&'.http_build_query($params):''); }
function tv3Redirect(string $route,array $params=[]): never { redirect(tv3Url($route,$params)); }
function tv3Success(string $message,string $route,array $params=[]): never {
    flash('tv3_success',$message);
    if (tv3Ajax()) tv3Json(['ok'=>true,'message'=>$message,'url'=>tv3Url($route,$params)]);
    tv3Redirect($route,$params);
}
function tv3Error(Throwable $ex): string {
    if ($ex instanceof InvalidArgumentException) return $ex->getMessage();
    error_log('TV3: '.$ex->getMessage()); return 'Không thể thực hiện thao tác. Vui lòng thử lại.';
}
function tv3Company(int $cid): array { return one('SELECT * FROM companies WHERE id=?',[$cid]) ?? throw new InvalidArgumentException('Không tìm thấy công ty.'); }
function tv3Employee(int $cid,int $eid,bool $lock=false): array {
    return one('SELECT * FROM employees WHERE company_id=? AND id=?'.($lock?' FOR UPDATE':''),[$cid,$eid]) ?? throw new InvalidArgumentException('Không tìm thấy nhân viên.');
}
function tv3HireDate(array $emp): string { return (string)($emp['hired_at'] ?: $emp['hire_date']); }
function tv3EmploymentPeriod(string $from,string $to,array $emp): bool {
    return $from>=tv3HireDate($emp)&&(!$emp['resignation_date']||$to<=$emp['resignation_date']);
}
function tv3Transaction(callable $fn): mixed { $pdo=db(); $pdo->beginTransaction(); try { $r=$fn($pdo); $pdo->commit(); return $r; } catch(Throwable $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $ex; } }
function tv3Weekdays(array $c): array { return array_map('intval',explode(',',$c['working_days'])); }
function tv3Working(string $date,array $c): bool { return in_array((int)(new DateTimeImmutable($date))->format('N'),tv3Weekdays($c),true); }
function tv3Range(string $from,string $to): Generator { for($d=new DateTimeImmutable($from);$d->format('Y-m-d')<=$to;$d=$d->modify('+1 day')) yield $d->format('Y-m-d'); }
function tv3Month(string $month): array { if(!preg_match('/^[1-9][0-9]{3}-(0[1-9]|1[0-2])$/D',$month)||$month>date('Y-m')) throw new InvalidArgumentException('Hãy chọn tháng hợp lệ, không sau tháng hiện tại.'); $from=$month.'-01'; return [$from,(new DateTimeImmutable($from))->format('Y-m-t')]; }
function tv3Time(?string $value): string { return $value ? substr($value,11,5) : '—'; }
function tv3Metrics(string $date,string $in,?string $out,array $c): array {
    $i=strtotime($in); $start=strtotime($date.' '.$c['work_start']); $end=strtotime($date.' '.$c['work_end']);
    $late=$i>$start+60*(int)$c['late_grace_minutes'] ? max(0,intdiv($i-$start,60)):0;
    if (!$out) return ['late_minutes'=>$late,'early_minutes'=>0,'work_minutes'=>0];
    $o=strtotime($out); $overlap=max(0,min($o,strtotime($date.' '.$c['lunch_end']))-max($i,strtotime($date.' '.$c['lunch_start'])));
    return ['late_minutes'=>$late,'early_minutes'=>max(0,(int)floor(($end-$o)/60)),'work_minutes'=>max(0,(int)floor(($o-$i-$overlap)/60))];
}
function tv3Ip(): ?string { $ip=$_SERVER['REMOTE_ADDR']??''; return filter_var($ip,FILTER_VALIDATE_IP)?$ip:null; }
function tv3Quota(array $emp,array $company): float { return (float)($emp['leave_days_per_year']??$company['annual_leave_days']); }
function tv3Balance(int $cid,int $eid,int $year,float $quota,int $exclude=0): array {
    $r=one("SELECT COALESCE(SUM(CASE WHEN status='approved' THEN days ELSE 0 END),0) used,COALESCE(SUM(CASE WHEN status='pending' THEN days ELSE 0 END),0) pending FROM leaves WHERE company_id=? AND employee_id=? AND leave_type='annual' AND status IN ('approved','pending') AND start_date>=? AND start_date<? AND id<>?",[$cid,$eid,$year.'-01-01',($year+1).'-01-01',$exclude]);
    return ['quota'=>$quota,'used'=>(float)$r['used'],'pending'=>(float)$r['pending'],'remaining'=>$quota-(float)$r['used']-(float)$r['pending']];
}
function tv3Num(float|int $n): string { return number_format($n, fmod((float)$n,1.0)==0.0?0:1,',','.'); }
function tv3Period(array $l): string { return displayDate($l['start_date']).($l['start_date']!==$l['end_date']?' – '.displayDate($l['end_date']):'').((int)$l['half_day']?' ('.TV3_HALF[(int)$l['half_day']].')':''); }
function tv3LeaveDays(string $from,string $to,int $half,array $c): float { $n=leaveDays($from,$to,tv3Weekdays($c)); return $half ? $n*0.5 : (float)$n; }
function tv3Overlap(array $a,array $b): bool { if($a['start_date']>$b['end_date']||$b['start_date']>$a['end_date']) return false; return !($a['start_date']===$a['end_date'] && $a['start_date']===$b['start_date'] && $b['start_date']===$b['end_date'] && (int)$a['half_day']>0 && (int)$b['half_day']>0 && (int)$a['half_day']!==(int)$b['half_day']); }
function tv3ValidateLeave(array $v,int $cid,int $eid,array $emp,array $c): array {
    if(!isset(TV3_TYPES[$v['leave_type']])) throw new InvalidArgumentException('Hãy chọn loại nghỉ.');
    $from=$v['start_date']; $to=$v['end_date'];
    if(!tv3Date($from)||!tv3Date($to)) throw new InvalidArgumentException('Hãy chọn từ ngày và đến ngày hợp lệ.');
    if($from<date('Y-m-d',strtotime('-7 days'))) throw new InvalidArgumentException('Chỉ được xin nghỉ bù tối đa 7 ngày trước hôm nay.');
    if($to<$from) throw new InvalidArgumentException('Đến ngày phải sau hoặc bằng Từ ngày.');
    if(substr($from,0,4)!==substr($to,0,4)) throw new InvalidArgumentException('Đơn nghỉ không được kéo sang năm sau, hãy tách 2 đơn.');
    if(!tv3EmploymentPeriod($from,$to,$emp)) throw new InvalidArgumentException('Ngày nghỉ phải nằm trong thời gian làm việc của bạn.');
    if(!in_array($v['half_day'],['0','1','2'],true)||($v['half_day']!=='0'&&$from!==$to)) throw new InvalidArgumentException('Nghỉ nửa ngày chỉ áp dụng cho đơn 1 ngày.');
    if($v['reason']===''||tv3Len($v['reason'])>500) throw new InvalidArgumentException('Hãy nhập lý do, tối đa 500 ký tự.');
    $v['days']=tv3LeaveDays($from,$to,(int)$v['half_day'],$c);
    if($v['days']<=0) throw new InvalidArgumentException('Khoảng thời gian chọn không có ngày làm việc.');
    $existing=many("SELECT start_date,end_date,half_day FROM leaves WHERE company_id=? AND employee_id=? AND status IN ('pending','approved') AND start_date<=? AND end_date>=?",[$cid,$eid,$to,$from]);
    foreach($existing as $l) if(tv3Overlap($v,$l)) throw new InvalidArgumentException('Đã có đơn nghỉ khác trong khoảng thời gian này.');
    if($v['leave_type']==='annual') { $b=tv3Balance($cid,$eid,(int)substr($from,0,4),tv3Quota($emp,$c)); if($v['days']>$b['remaining']) throw new InvalidArgumentException('Bạn chỉ còn '.tv3Num($b['remaining']).' ngày phép năm.'); }
    return $v;
}
function tv3Mail(?string $to,string $subject,string $body): bool { try { if(!$to) throw new RuntimeException('Thiếu email'); sendMail($to,$subject,$body); return true; } catch(Throwable $ex) { error_log('TV3 mail: '.$ex->getMessage()); return false; } }
function tv3HrEmail(int $cid): ?string { return one('SELECT email FROM users WHERE company_id=? AND status=1',[$cid])['email']??null; }
function tv3Name(array $emp): string { return $emp['name']??trim($emp['last_name'].' '.$emp['first_name']); }
function tv3Code(array $emp): string { return $emp['code']??$emp['employee_code']; }
function tv3Index(array $records,array $leaves,array $c,string $from,string $to): array {
    $a=[];$l=[]; foreach($records as $r) $a[(int)$r['employee_id']][$r['work_date']]=$r;
    foreach($leaves as $r) foreach(tv3Range(max($from,$r['start_date']),min($to,$r['end_date'])) as $date) if(tv3Working($date,$c)) $l[(int)$r['employee_id']][$date][]=$r;
    return [$a,$l];
}
function tv3Cell(string $date,?array $a,array $leaves,array $c,?array $emp=null,?string $now=null): array {
    $now??=date('Y-m-d H:i:s'); $today=substr($now,0,10); $working=tv3Working($date,$c);
    $tot=['work'=>0,'late'=>0,'early'=>0,'paid'=>0,'unpaid'=>0,'absent'=>0,'late_minutes'=>0];
    $symbol=''; $note='';
    if($date>$today||($emp&&!tv3EmploymentPeriod($date,$date,$emp))) return ['symbol'=>'','working'=>$working,'tot'=>$tot,'note'=>''];
    foreach($leaves as $l) { $f=(int)$l['half_day']?0.5:1; $tot[$l['leave_type']==='unpaid'?'unpaid':'paid']+=$f; }
    $leaveFraction=min(1,$tot['paid']+$tot['unpaid']);
    if($a) { $tot['late']=(int)($a['late_minutes']>0); $tot['late_minutes']=(int)$a['late_minutes']; $tot['early']=(int)($a['early_minutes']>0); if($a['check_out']) $tot['work']=1-$leaveFraction; }
    if(!$working&&!$a) $symbol='';
    elseif($leaves) { $parts=[]; if($tot['paid']) $parts[]=$tot['paid']==0.5?'½P':'P'; if($tot['unpaid']) $parts[]=$tot['unpaid']==0.5?'½KL':'KL'; $symbol=implode('/',$parts); }
    elseif($a&&!$a['check_out']) $symbol=$date===$today?'•':'T';
    elseif($a) $symbol=($tot['late']?'M':'').($tot['early']?'S':'') ?: '✓';
    elseif($working&&($date<$today||substr($now,11)>=$c['work_end'])) { $symbol='V';$tot['absent']=1; }
    if($a&&$a['edited_reason']) $note='HR đã sửa: '.$a['edited_reason'];
    if(!$working&&$a) $note=trim($note.' Ngoài ngày làm việc');
    foreach($leaves as $l) $note=trim($note.' '.TV3_TYPES[$l['leave_type']].' ('.TV3_HALF[(int)$l['half_day']].')');
    return ['symbol'=>$symbol,'working'=>$working,'tot'=>$tot,'note'=>$note];
}
function tv3AddTotals(array &$tot,array $cell): void { foreach($cell['tot'] as $k=>$v) $tot[$k]=($tot[$k]??0)+$v; }
function tv3CsvSafe(string $s): string { return preg_match('/^[\s\x00-\x1f]*[=+@-]|^[\t\r\n]/u',$s)?"'".$s:$s; }
function tv3Render(string $view,string $title,array $vars): void { extract($vars,EXTR_SKIP); $pageTitle=$title; require ROOT.'/app/views/layouts/header.php'; require ROOT.'/app/views/'.$view.'.php'; require ROOT.'/app/views/layouts/footer.php'; }
