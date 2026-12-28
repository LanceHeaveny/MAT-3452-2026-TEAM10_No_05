<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__, 2));
date_default_timezone_set('Asia/Ho_Chi_Minh');
const POSITIONS = ['staff'=>'Nhân viên','lead'=>'Trưởng nhóm','manager'=>'Trưởng phòng','director'=>'Giám đốc'];
const GRADES = ['intern'=>'Thực tập','junior'=>'Sơ cấp','middle'=>'Trung cấp','senior'=>'Cao cấp'];
const CONTRACT_TYPES = ['trial'=>'Thử việc','fixed'=>'Có thời hạn','permanent'=>'Không thời hạn'];
const LEAVE_TYPES = ['annual'=>'Nghỉ năm','sick'=>'Nghỉ ốm','unpaid'=>'Không lương','other'=>'Khác'];
const PENDING = 0, ACTIVE = 1, LOCKED = 2;
const ROLES = ['admin'=>'Quản trị viên','user'=>'Quản lý nhân sự','employee'=>'Nhân viên'];

function config(string $key, string $default = ''): string
{
    static $vars = null;
    if ($vars === null) {
        $vars = [];
        if (is_file(ROOT.'/.env')) {
            foreach (file(ROOT.'/.env', FILE_IGNORE_NEW_LINES) as $line) {
                if (preg_match('/^([A-Z_0-9]+)=(.*)$/', trim(ltrim($line, "\xEF\xBB\xBF")), $m)) {
                    $vars[$m[1]] = $m[2];
                }
            }
        }
    }
    $value = getenv($key);
    return $value === false ? ($vars[$key] ?? $default) : $value;
}
