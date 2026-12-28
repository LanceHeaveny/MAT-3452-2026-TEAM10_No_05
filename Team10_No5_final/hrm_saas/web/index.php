<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'self'; object-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
set_exception_handler(function (Throwable $e): void {
    error_log(get_class($e).' '.$e->getCode().' at '.$e->getFile().':'.$e->getLine());
    http_response_code(500);
    echo 'Không thể xử lý yêu cầu. Vui lòng kiểm tra cấu hình máy chủ.';
});
require_once __DIR__.'/../app/common/auth.php';
require_once ROOT.'/app/common/helper.php';
require_once ROOT.'/app/common/mail.php';
startSession();
$me = currentAccount();
$legacyPage = $_GET['page'] ?? null;
$subAction = $_GET['action'] ?? '';
$action = is_string($legacyPage) ? $legacyPage : $subAction;
if (!is_string($action) || $action === '') {
    $action = $me ? homeAction($me['role']) : 'login';
}
$routes = [
    'login'           => ['guest',    'auth/login',           ['GET','POST']],
    'forgot_password' => ['guest',    'auth/forgot_password', ['GET','POST']],
    'register'        => ['guest',    'auth/register',        ['GET','POST']],
    'activate'        => ['guest',    'auth/activate',        ['GET']],
    'set_password'    => ['guest',    'auth/set_password',    ['GET','POST']],
    'logout'          => ['signed',   'auth/login',           ['POST']],
    'admin/home'      => ['admin',    'admin/home',           ['GET']],
    'admin/users'     => ['admin',    'admin/users',          ['GET','POST']],
    'hr/home'         => ['user',     'hr/home',              ['GET']],
    'hr/profile'      => ['user',     'hr/profile',           ['GET','POST']],
    'hr/company'      => ['user',     'hr/company',           ['GET','POST']],
    'hr/departments'  => ['user',     'hr/departments',       ['GET','POST']],
    'hr/employees'    => ['user',     'hr/employees',         ['GET','POST']],
    'hr/attendances'  => ['user',     'hr/attendances',       ['GET','POST']],
    'hr/leaves'       => ['user',     'hr/leaves',            ['GET','POST']],
    'employee/home'   => ['employee', 'employee/home',        ['GET']],
    'employee/profile'=> ['employee', 'employee/profile',     ['GET','POST']],
    'employee/attendance'=>['employee','employee/attendance', ['GET','POST']],
    'employee/leaves' => ['employee', 'employee/leaves',      ['GET','POST']],
];
if (!is_string($action) || !isset($routes[$action])) {
    http_response_code(404);
    exit('Không tìm thấy trang.');
}
[$role,$controller,$methods] = $routes[$action];
$action = is_string($subAction) ? $subAction : '';
$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method,$methods,true)) {
    header('Allow: '.implode(', ',$methods));
    http_response_code(405);
    exit('Phương thức không được hỗ trợ.');
}
if ($role === 'guest' && $me && in_array($action, ['login', 'forgot_password', 'register'], true)) {
    go(homeAction($me['role']));
}
if ($role !== 'guest' && !$me) go('login');
if ($role !== 'guest' && $role !== 'signed' && $role !== $me['role']) {
    http_response_code(403);
    exit('Bạn không có quyền xem trang này.');
}
if ($method === 'POST') checkCsrf();
require ROOT.'/app/controllers/'.$controller.'.php';
