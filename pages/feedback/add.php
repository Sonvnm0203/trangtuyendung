<?php
// Chỉ cho phép Candidate (role_id = 3) gửi feedback
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 3) {
    echo "<div class='alert alert-danger'>Bạn không có quyền gửi feedback.</div>";
    exit;
}

$user_id = $_SESSION['user_id'] ?? 0;

// Xử lý khi submit form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $company_id = intval($_POST['company_id'] ?? 0);
    $rating     = intval($_POST['rating'] ?? 0);
    $comment    = trim($_POST['comment'] ?? '');
    $anonymous  = isset($_POST['anonymous']) ? 1 : 0;

    // Validate cơ bản
    $errors = [];
    if ($company_id <= 0) $errors[] = "Vui lòng chọn công ty.";
    if ($rating < 1 || $rating > 5) $errors[] = "Điểm đánh giá phải từ 1 đến 5.";
    if (empty($comment)) $errors[] = "Vui lòng nhập nội dung feedback.";

    // Bổ sung: Kiểm tra công ty đã được duyệt chưa
    if ($company_id > 0) {
        $db->query("SELECT company_id FROM companies WHERE company_id = :cid AND approval_status = 1");
        $db->bind(':cid', $company_id);
        if (!$db->single()) {
            $errors[] = "Công ty này không tồn tại hoặc chưa được Admin phê duyệt.";
        }
    }

    if (empty($errors)) {
        // Chèn feedback, BỔ SUNG created_at (sử dụng hàm NOW())
        $db->query("INSERT INTO feedback (user_id, company_id, rating, comment, anonymous, created_at)
                    VALUES (:user_id, :company_id, :rating, :comment, :anonymous, NOW())");
        $db->bind(':user_id', $user_id);
        $db->bind(':company_id', $company_id);
        $db->bind(':rating', $rating);
        $db->bind(':comment', $comment);
        $db->bind(':anonymous', $anonymous);

        if ($db->execute()) {
            echo "<div class='alert alert-success'>Gửi feedback thành công!</div>";
            echo "<meta http-equiv='refresh' content='1;url=index.php?page=feedback-list'>";
            exit;
        } else {
            echo "<div class='alert alert-danger'>Có lỗi xảy ra khi lưu feedback.</div>";
        }
    } else {
        echo "<div class='alert alert-warning'><ul style='margin:0;padding-left:18px;'>";
        foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>";
        echo "</ul></div>";
    }
}

// Lấy danh sách công ty để hiển thị trong form (chỉ các công ty đã duyệt)
$db->query("SELECT company_id, company_name FROM companies WHERE approval_status = 1 ORDER BY company_name ASC");
$companies = $db->resultSet();
?>

<section class="content">
  <div class="container-fluid">
    <h3>Gửi feedback về công ty</h3>

    <form method="POST" action="">
      <div class="form-group">
        <label for="company_id">Công ty</label>
        <select name="company_id" id="company_id" class="form-control" required>
          <option value="">-- Chọn công ty --</option>
          <?php foreach ($companies as $company): ?>
            <option value="<?php echo $company['company_id']; ?>">
              <?php echo htmlspecialchars($company['company_name']); ?>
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
        <label for="comment">Nội dung feedback</label>
        <textarea name="comment" id="comment" class="form-control" rows="5" required></textarea>
      </div>

      <div class="form-group form-check">
        <input type="checkbox" name="anonymous" id="anonymous" class="form-check-input">
        <label for="anonymous" class="form-check-label">Gửi ẩn danh</label>
      </div>

      <button type="submit" class="btn btn-success">
        <i class="fas fa-paper-plane"></i> Gửi feedback
      </button>
      <a href="index.php?page=feedback-list" class="btn btn-secondary">Hủy</a>
    </form>
  </div>
</section>