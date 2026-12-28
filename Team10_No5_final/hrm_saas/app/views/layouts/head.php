<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?> · HRM</title>
<link rel="stylesheet" href="assets/css/style.css">
<?php if (in_array($currentPage, ['hr/attendances','hr/leaves','employee/home','employee/attendance','employee/leaves'], true)): ?>
<link rel="stylesheet" href="assets/css/tv3.css">
<?php endif; ?>
<script src="assets/js/app.js" defer></script>
</head>
<body>
