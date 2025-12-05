<?php


$user_role_id = $_SESSION['role_id'] ?? null;
$page_title = ($user_role_id == 1) ? 'Trang Quản Trị' : 'Hệ thống Tuyển dụng PHP';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $page_title; ?></title>

    <link rel="icon" type="image/png" href="assets/dist/img/favicon.png">

    <link rel="stylesheet" href="assets/plugins/fontawesome-free/css/all.min.css">

    <link rel="stylesheet" href="assets/dist/css/adminlte.min.css">

    <link rel="stylesheet" href="assets/dist/css/custom.css">
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">