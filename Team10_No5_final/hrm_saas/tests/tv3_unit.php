<?php
// Chạy sau khi ghép các file app/common của TV1: php tests/tv3_unit.php
require_once dirname(__DIR__).'/app/services/tv3.php';
$c=['work_start'=>'08:30:00','work_end'=>'17:30:00','lunch_start'=>'12:00:00','lunch_end'=>'13:00:00','late_grace_minutes'=>5,'working_days'=>'1,2,3,4,5','annual_leave_days'=>12];
$n=0;
function testCase(string $name,mixed $actual,mixed $expected): void { global $n; if($actual!==$expected){fwrite(STDERR,"FAIL $name: ".var_export($actual,true).' expected '.var_export($expected,true).PHP_EOL);exit(1);} echo "PASS $name\n";$n++; }
$d='2026-12-21';
testCase('Within grace',tv3Metrics($d,"$d 08:35:00","$d 17:30:00",$c),['late_minutes'=>0,'early_minutes'=>0,'work_minutes'=>475]);
testCase('Late from start',tv3Metrics($d,"$d 08:36:00","$d 17:00:00",$c),['late_minutes'=>6,'early_minutes'=>30,'work_minutes'=>444]);
testCase('Partial lunch overlap',tv3Metrics($d,"$d 12:30:00","$d 14:00:00",$c)['work_minutes'],60);
testCase('No lunch overlap',tv3Metrics($d,"$d 08:30:00","$d 11:30:00",$c)['work_minutes'],180);
testCase('No checkout',tv3Metrics($d,"$d 08:40:00",null,$c),['late_minutes'=>10,'early_minutes'=>0,'work_minutes'=>0]);
testCase('Weekday count',tv3LeaveDays('2026-12-18','2026-12-21',0,$c),2.0);
testCase('Half day',tv3LeaveDays($d,$d,1,$c),0.5);
testCase('Weekend',tv3LeaveDays('2026-12-19','2026-12-20',0,$c),0.0);
$a=['start_date'=>$d,'end_date'=>$d,'half_day'=>1];$b=$a;$b['half_day']=2;
testCase('Opposite half days',tv3Overlap($a,$b),false);
testCase('Same half day',tv3Overlap($a,$a),true);
$b['half_day']=0;testCase('Full-day conflict',tv3Overlap($a,$b),true);
$r=['check_in'=>"$d 08:40:00",'check_out'=>"$d 17:00:00",'late_minutes'=>10,'early_minutes'=>30,'edited_reason'=>null];
testCase('Late and early symbol',tv3Cell($d,$r,[],$c,null,'2026-12-22 10:00:00')['symbol'],'MS');
$r['check_out']=null;testCase('Missing checkout',tv3Cell($d,$r,[],$c,null,'2026-12-22 10:00:00')['symbol'],'T');
testCase('Today incomplete',tv3Cell($d,$r,[],$c,null,"$d 10:00:00")['symbol'],'•');
testCase('Future blank',tv3Cell($d,null,[],$c,null,'2026-12-20 10:00:00')['symbol'],'');
testCase('Absent',tv3Cell($d,null,[],$c,null,'2026-12-22 10:00:00')['symbol'],'V');
testCase('Before end of shift',tv3Cell($d,null,[],$c,null,"$d 14:00:00")['symbol'],'');
$r['check_out']="$d 17:00:00";$l=['half_day'=>1,'leave_type'=>'annual'];$cell=tv3Cell($d,$r,[$l],$c,null,'2026-12-22 10:00:00');
testCase('Half-day leave symbol',$cell['symbol'],'½P');testCase('Half-day worked',$cell['tot']['work'],0.5);testCase('Half-day paid',$cell['tot']['paid'],0.5);
testCase('CSV formula',tv3CsvSafe('=1+1'),"'=1+1");testCase('CSV normal',tv3CsvSafe('NV001'),'NV001');
testCase('Quota fallback',tv3Quota(['leave_days_per_year'=>null],$c),12.0);testCase('Individual quota',tv3Quota(['leave_days_per_year'=>'15.5'],$c),15.5);
testCase('Valid leap date',tv3Date('2028-02-29'),true);testCase('Invalid date',tv3Date('2026-02-29'),false);
$employee=['hired_at'=>null,'hire_date'=>'2025-03-01','resignation_date'=>'2026-03-31'];
testCase('Employment period uses hire date fallback',tv3EmploymentPeriod('2025-03-01','2026-03-31',$employee),true);
testCase('Employment period rejects pre-hire',tv3EmploymentPeriod('2025-02-28','2025-03-01',$employee),false);
testCase('Employment period rejects post-resignation',tv3EmploymentPeriod('2026-03-31','2026-04-01',$employee),false);
echo "PASS $n/$n unit cases\n";
