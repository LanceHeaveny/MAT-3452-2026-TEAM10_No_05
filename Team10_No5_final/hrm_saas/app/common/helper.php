<?php
declare(strict_types=1);
require_once __DIR__.'/define.php';

function e(mixed $value): string
{
    return htmlspecialchars((string)$value,ENT_QUOTES | ENT_SUBSTITUTE,'UTF-8');
}
function postValue(string $key): string
{
    return is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
}
function url(string $action): string
{
    return 'index.php?action='.rawurlencode($action);
}
function go(string $action): never
{
    header('Location: '.url($action),true,303);
    exit;
}
function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="'.e($_SESSION['csrf']).'">';
}
function displayDate(?string $date): string
{
    return $date ? (new DateTimeImmutable($date))->format('d/m/Y') : '—';
}
function workMinutes(string $start, string $end, int $breakMinutes = 0): int
{
    $seconds = (new DateTimeImmutable($end))->getTimestamp() - (new DateTimeImmutable($start))->getTimestamp();
    return max(0,intdiv($seconds,60)-max(0,$breakMinutes));
}
function leaveDays(string $from,string $to,array $weekdays,array $holidays = []): int
{
    $days = 0;
    $end = new DateTimeImmutable($to);
    $schedule = array_map('intval',$weekdays);
    for ($day = new DateTimeImmutable($from); $day <= $end; $day = $day->modify('+1 day')) {
        if (in_array((int)$day->format('N'),$schedule,true) && !in_array($day->format('Y-m-d'),$holidays,true)) $days++;
    }
    return $days;
}
function avatarName(?string $name): bool
{
    return (bool)preg_match('/^[a-f0-9]{32}\.jpg$/D',$name ?? '');
}
function avatarUrl(?string $name): string
{
    return avatarName($name) && is_file(ROOT.'/web/avatar/'.$name)
        ? 'avatar/'.$name : 'assets/img/default_avatar.png';
}
function uploadAvatar(array $file): string
{
    $tmp = $file['tmp_name'] ?? '';
    if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($tmp) ||
        !is_uploaded_file($tmp) || filesize($tmp)>2*1024*1024) {
        throw new InvalidArgumentException('Chọn ảnh tối đa 2 MB.');
    }
    $size = @getimagesize($tmp);
    if (!$size || $size[0]*$size[1]>8000000 || max($size[0],$size[1])>4096 ||
        !in_array((new finfo(FILEINFO_MIME_TYPE))->file($tmp),['image/png','image/jpeg'],true)) {
        throw new InvalidArgumentException('Ảnh JPG hoặc PNG tối đa 8 megapixel, mỗi cạnh tối đa 4096 px.');
    }
    $img = @imagecreatefromstring(file_get_contents($tmp));
    if (!$img) throw new InvalidArgumentException('Không thể đọc ảnh.');
    $name = bin2hex(random_bytes(16)).'.jpg';
    if (!imagejpeg($img,ROOT.'/web/avatar/'.$name,88)) throw new RuntimeException('Không thể lưu ảnh.');
    return $name;
}
function deleteAvatar(?string $name): void
{
    if (avatarName($name) && is_file(ROOT.'/web/avatar/'.$name)) unlink(ROOT.'/web/avatar/'.$name);
}
