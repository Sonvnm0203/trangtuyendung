<?php

try {

    // Lấy danh sách Roles để đổ vào dropdown filter

    $db->query('SELECT role_id, role_name FROM roles');

    $roles = $db->resultSet();



    // Xây dựng câu lệnh SQL động dựa trên filter

    $base_sql = 'SELECT u.*, r.role_name

                 FROM users u

                 JOIN roles r ON u.role_id = r.role_id';

    $where_conditions = [];

    $params = [];



    // 1. Filter theo từ khóa (tên, email, SĐT)

    if (!empty($_GET['search_keyword'])) {

        $keyword = '%' . $_GET['search_keyword'] . '%';

        $where_conditions[] = '(u.full_name LIKE ? OR u.email LIKE ? OR u.phone_number LIKE ?)';

        $params[] = $keyword;

        $params[] = $keyword;

        $params[] = $keyword;

    }



    // 2. Filter theo vai trò

    if (!empty($_GET['filter_role'])) {

        $where_conditions[] = 'u.role_id = ?';

        $params[] = $_GET['filter_role'];

    }



    // 3. Filter theo trạng thái tài khoản

    if (!empty($_GET['filter_status'])) {

        $where_conditions[] = 'u.account_status = ?';

        $params[] = $_GET['filter_status'];

    }



    // Ghép điều kiện WHERE nếu có

    if (!empty($where_conditions)) {

        $base_sql .= ' WHERE ' . implode(' AND ', $where_conditions);

    }



    $base_sql .= ' ORDER BY u.user_id DESC';



    // Thực thi truy vấn

    $db->query($base_sql);

    $i = 1;

    foreach ($params as $param) {

        $db->bind($i++, $param);

    }

    $users = $db->resultSet();



    // Debug ra console nếu cần

    echo '<script>';

    echo 'console.log("Dữ liệu người dùng: ", ' . json_encode($users) . ');';

    echo '</script>';



} catch (PDOException $e) {

    echo '<script>';

    echo 'console.error("Lỗi truy vấn SQL: ", ' . json_encode($e->getMessage()) . ');';

    echo '</script>';

}



// Lấy thông báo thành công nếu có

$success_message = '';

if (isset($_SESSION['success_message'])) {

    $success_message = $_SESSION['success_message'];

    unset($_SESSION['success_message']);

}

?>