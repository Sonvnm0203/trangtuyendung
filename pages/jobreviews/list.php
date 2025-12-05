<?php
// File: pages/jobreviews/list.php

$role_id = $_SESSION['role_id'];
$user_id = $_SESSION['user_id'];
$where_clause = "";
$binds = [];

// Xây dựng truy vấn SQL với điều kiện lọc theo vai trò
// ĐÃ BỎ TRƯỜNG r.created_at để tránh lỗi "Unknown column 'created_at'"
$sql = "SELECT r.review_id, r.rating, r.comment,
                j.title AS job_title, j.company_id, c.company_name, u.full_name
        FROM jobreviews r
        JOIN jobs j ON r.job_id = j.job_id
        JOIN users u ON r.user_id = u.user_id
        JOIN companies c ON j.company_id = c.company_id "; 

// Nếu là Employer (Role 2): chỉ xem đánh giá của công ty mình quản lý
if ($role_id == 2) {
    if (isset($_SESSION['company_id'])) {
        $where_clause = "WHERE j.company_id = :cid";
        $binds[':cid'] = $_SESSION['company_id'];
    } else {
        // Nếu Employer chưa có công ty (trạng thái chờ duyệt), không hiển thị gì
        $where_clause = "WHERE 1 = 0"; 
    }
}
// Admin (Role 1) và Candidate (Role 3) xem toàn bộ

$sql .= $where_clause . " ORDER BY r.review_id DESC";

$db->query($sql);

foreach ($binds as $key => $val) {
    $db->bind($key, $val);
}

$reviews = $db->resultSet();
?>

<section class="content">
    <div class="container-fluid">
        <h3>Đánh giá về công việc</h3>
        
        <?php if ($role_id == 2 && empty($_SESSION['company_id'])): ?>
            <div class="alert alert-warning">
                Bạn chưa thể xem đánh giá vì tài khoản Employer của bạn chưa được gán với công ty nào.
            </div>
        <?php endif; ?>

        <table class="table table-bordered table-hover mt-3">
            <thead class="thead-dark">
                <tr>
                    <th>ID</th>
                    <th>Công việc</th>
                    <th>Công ty</th>
                    <th>Người đánh giá</th>
                    <th>Điểm</th>
                    <th>Bình luận</th>
                    <th>Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($reviews)): ?>
                    <?php foreach ($reviews as $r): ?>
                        <tr>
                            <td><?php echo $r['review_id']; ?></td>
                            <td><?php echo htmlspecialchars($r['job_title']); ?></td>
                            <td><?php echo htmlspecialchars($r['company_name']); ?></td>
                            <td><?php echo htmlspecialchars($r['full_name']); ?></td>
                            <td>
                                <span class="text-warning">
                                    <?php echo str_repeat("⭐", intval($r['rating'])); ?>
                                </span>
                            </td>
                            <td><?php echo nl2br(htmlspecialchars($r['comment'])); ?></td>
                            <td>
                                <a href="index.php?page=jobreviews-detail&id=<?php echo $r['review_id']; ?>" 
                                    class="btn btn-info btn-sm">
                                    <i class="fas fa-eye"></i> Xem
                                </a>

                                <?php if ($role_id == 1): ?>
                                    <a href="index.php?page=jobreviews-delete&id=<?php echo $r['review_id']; ?>" 
                                        class="btn btn-danger btn-sm"
                                        onclick="return confirm('Bạn có chắc muốn xóa đánh giá này?');">
                                        <i class="fas fa-trash"></i> Xóa
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center">Chưa có đánh giá nào.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <?php if ($role_id == 3): ?>
            <a href="index.php?page=jobreviews-add" class="btn btn-success mt-3">
                <i class="fas fa-plus"></i> Thêm đánh giá công việc
            </a>
        <?php endif; ?>
    </div>
</section>