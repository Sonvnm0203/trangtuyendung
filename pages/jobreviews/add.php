<?php
// File: pages/jobreviews/add.php

// Chỉ cho phép Candidate (role_id = 3) gửi jobreview
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 3) {
    echo "<div class='alert alert-danger'>Bạn không có quyền gửi đánh giá công việc.</div>";
    exit;
}

$user_id = $_SESSION['user_id'] ?? 0;

// Xử lý khi submit form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $job_id  = intval($_POST['job_id'] ?? 0);
    $rating  = intval($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    // Validate cơ bản
    $errors = [];
    if ($job_id <= 0) $errors[] = "Vui lòng chọn công việc.";
    if ($rating < 1 || $rating > 5) $errors[] = "Điểm đánh giá phải từ 1 đến 5.";
    if (empty($comment)) $errors[] = "Vui lòng nhập nội dung đánh giá.";
    
    // Bổ sung: Kiểm tra Job có tồn tại và đã được duyệt (Job và Công ty)
    if ($job_id > 0) {
        $db->query("SELECT j.job_id 
                    FROM jobs j 
                    JOIN companies c ON j.company_id = c.company_id 
                    WHERE j.job_id = :jid AND j.approval_status = 1 AND c.approval_status = 1");
        $db->bind(':jid', $job_id);
        $job_check = $db->single();
        if (!$job_check) {
            $errors[] = "Công việc không hợp lệ hoặc chưa được Admin phê duyệt.";
        }
    }

    if (empty($errors)) {
        // Chèn jobreview
        $db->query("INSERT INTO jobreviews (job_id, user_id, rating, comment, created_at)
                    VALUES (:job_id, :user_id, :rating, :comment, NOW())");
        $db->bind(':job_id', $job_id);
        $db->bind(':user_id', $user_id);
        $db->bind(':rating', $rating);
        $db->bind(':comment', $comment);

        if ($db->execute()) {
            echo "<div class='alert alert-success'>Gửi đánh giá thành công!</div>";
            echo "<meta http-equiv='refresh' content='1;url=index.php?page=jobreviews-list'>";
            exit;
        } else {
            echo "<div class='alert alert-danger'>Có lỗi xảy ra khi lưu đánh giá.</div>";
        }
    } else {
        echo "<div class='alert alert-warning'><ul style='margin:0;padding-left:18px;'>";
        foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>";
        echo "</ul></div>";
    }
}

// Lấy danh sách công việc ĐÃ DUYỆT để hiển thị trong form
$db->query("SELECT j.job_id, j.title FROM jobs j JOIN companies c ON j.company_id = c.company_id WHERE j.approval_status = 1 AND c.approval_status = 1 ORDER BY j.title ASC");
$jobs = $db->resultSet();
?>

<section class="content">
  <div class="container-fluid">
    <h3>Gửi đánh giá về công việc</h3>

    <form method="POST" action="">
      <div class="form-group">
        <label for="job_id">Công việc</label>
        <select name="job_id" id="job_id" class="form-control" required>
          <option value="">-- Chọn công việc --</option>
          <?php foreach ($jobs as $job): ?>
            <option value="<?php echo $job['job_id']; ?>">
              <?php echo htmlspecialchars($job['title']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="rating">Điểm đánh giá (1–5)</label>
        <select name="rating" id="rating" class="form-control" required>
          <?php for ($i = 1; $i <= 5; $i++): ?>
            <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
          <?php endfor; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="comment">Nội dung đánh giá</label>
        <textarea name="comment" id="comment" class="form-control" rows="5" required></textarea>
      </div>

      <button type="submit" class="btn btn-success">
        <i class="fas fa-paper-plane"></i> Gửi đánh giá
      </button>
      <a href="index.php?page=jobreviews-list" class="btn btn-secondary">Hủy</a>
    </form>
  </div>
</section>