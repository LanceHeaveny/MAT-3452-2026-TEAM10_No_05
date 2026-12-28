<?php
declare(strict_types=1);
use PHPMailer\PHPMailer\PHPMailer;
require_once __DIR__.'/define.php';

function sendMail(string $to, string $subject, string $body): void
{
    if (!filter_var($to,FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/',$subject)) {
        throw new InvalidArgumentException('Địa chỉ hoặc tiêu đề không hợp lệ.');
    }
    if (config('MAIL_DRIVER','log') === 'log') {
        $dir = ROOT.'/storage';
        if (!is_dir($dir) && !mkdir($dir,0700,true) && !is_dir($dir)) throw new RuntimeException('Không tạo được storage.');
        $entry = json_encode([date(DATE_ATOM),$to,$subject,$body],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        if (file_put_contents($dir.'/mail.log',$entry.PHP_EOL,FILE_APPEND|LOCK_EX)===false) {
            throw new RuntimeException('Không ghi được mail.log.');
        }
        return;
    }
    if (config('MAIL_DRIVER') !== 'smtp' || !is_file(ROOT.'/vendor/autoload.php')) {
        throw new RuntimeException('Kiểm tra MAIL_DRIVER và chạy composer install để gửi SMTP.');
    }
    require_once ROOT.'/vendor/autoload.php';
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->CharSet = 'UTF-8';
    $mail->Host = config('SMTP_HOST');
    $mail->Port = (int)config('SMTP_PORT','587');
    $mail->SMTPSecure = match (config('SMTP_ENCRYPTION','tls')) {
        'tls'=>PHPMailer::ENCRYPTION_STARTTLS, 'ssl'=>PHPMailer::ENCRYPTION_SMTPS
    };
    $mail->Username = config('SMTP_USER');
    $mail->Password = config('SMTP_PASS');
    $mail->SMTPAuth = $mail->Username !== '';
    $mail->setFrom(config('MAIL_FROM'),'HRM');
    $mail->addAddress($to);
    $mail->Subject = $subject;
    $mail->Body = $body;
    $mail->send();
}
function mailLink(string $action,string $token): string
{
    return rtrim(config('APP_URL'),'/').'/index.php?action='.rawurlencode($action).'&token='.rawurlencode($token);
}
function sendActivation(string $to,string $token): void
{
    sendMail($to,'Kích hoạt tài khoản HR','Liên kết có hiệu lực 24 giờ. '.mailLink('activate',$token));
}
function sendInvitation(string $to,string $code,string $token): void
{
    sendMail($to,'Mời tham gia HRM',"Mã công ty $code\nLiên kết có hiệu lực 7 ngày.\nĐặt mật khẩu tại ".mailLink('set_password',$token));
}
function sendEmployeePasswordReset(string $to,string $code,string $token): void
{
    sendMail($to,'Đặt lại mật khẩu HRM',"Mã công ty $code\nLiên kết có hiệu lực 7 ngày.\nĐặt mật khẩu mới tại ".mailLink('set_password',$token));
}
function sendReset(string $to,string $temporaryPassword): void
{
    sendMail($to,'Cấp lại mật khẩu HR',"Mật khẩu tạm thời của bạn là $temporaryPassword\nVui lòng đổi ngay sau khi đăng nhập.");
}
function sendUserReset(string $to,string $token): void
{
    sendMail($to,'Đặt lại mật khẩu HR','Liên kết có hiệu lực 1 giờ. '.mailLink('set_password',$token));
}
