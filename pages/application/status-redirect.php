<?php

// Chỉ cho phép Admin (role_id = 1) hoặc Employer (role_id = 2)
if (!isset($_SESSION['role_id']) || !in_array($_SESSION['role_id'], [1,2])) {
    echo "<meta http-equiv='refresh' content='0;url=index.php?page=application-list'>";
    exit;
}

$role_id = $_SESSION['role_id'];
$user_id = $_SESSION['user_id'];

if ($role_id == 1) {
    // Admin: lấy hồ sơ mới nhất bất kỳ
    $db->query("SELECT application_id FROM applications ORDER BY application_id DESC LIMIT 1");
    $app = $db->single();

} elseif ($role_id == 2) {
    // Employer: lấy hồ sơ mới nhất thuộc công ty của mình
    $db->query("SELECT a.application_id
                FROM applications a
                JOIN jobs j ON a.job_id = j.job_id
                JOIN companies c ON j.company_id = c.company_id
                WHERE c.user_id = :eid
                ORDER BY a.application_id DESC
                LIMIT 1");
    $db->bind(':eid', $user_id);
    $app = $db->single();
}

if ($app && isset($app['application_id'])) {
    $aid = $app['application_id'];
    echo "<meta http-equiv='refresh' content='0;url=index.php?page=application-status&id={$aid}'>";
} else {
    echo "<meta http-equiv='refresh' content='0;url=index.php?page=application-list'>";
}
exit;
