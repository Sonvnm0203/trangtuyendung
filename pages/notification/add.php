<?php
// Chỉ cho phép Admin thêm thông báo
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
    echo "<div class='alert alert-danger'>Bạn không có quyền thêm thông báo.</div>";
    exit;
}

// Xử lý khi submit form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $target = $_POST['target'] ?? ''; // 'user_id' hoặc 'role_id' (2, 3) hoặc 'all'
    $user_id_single = intval($_POST['user_id_single'] ?? 0); // chỉ dùng nếu target là 'single'
    $title   = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');

    $errors = [];
    if (empty($title)) $errors[] = "Vui lòng nhập tiêu đề.";
    if (empty($content)) $errors[] = "Vui lòng nhập nội dung.";
    if (empty($target)) $errors[] = "Vui lòng chọn đối tượng nhận thông báo.";

    $recipient_ids = [];

    if (empty($errors)) {
        if ($target === 'all') {
            // Gửi cho TẤT CẢ người dùng
            $db->query("SELECT user_id FROM users");
            $recipient_ids = array_column($db->resultSet(), 'user_id');
        } elseif ($target === 'role_2') {
            // Gửi cho TẤT CẢ Employer (role_id = 2)
            $db->query("SELECT user_id FROM users WHERE role_id = 2");
            $recipient_ids = array_column($db->resultSet(), 'user_id');
        } elseif ($target === 'role_3') {
            // Gửi cho TẤT CẢ Candidate (role_id = 3)
            $db->query("SELECT user_id FROM users WHERE role_id = 3");
            $recipient_ids = array_column($db->resultSet(), 'user_id');
        } elseif ($target === 'single' && $user_id_single > 0) {
            // Gửi cho 1 người dùng cụ thể
            $recipient_ids[] = $user_id_single;
        } else {
             $errors[] = "Đối tượng nhận không hợp lệ.";
        }
        
        if (!empty($errors)) {
             echo "<div class='alert alert-warning'><ul>";
             foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>";
             echo "</ul></div>";
             goto end_process;
        }

        if (empty($recipient_ids)) {
             echo "<div class='alert alert-info'>Không tìm thấy người dùng nào thuộc đối tượng đã chọn.</div>";
             goto end_process;
        }

        $success_count = 0;
        foreach ($recipient_ids as $r_id) {
            $db->query("INSERT INTO notifications (user_id, title, content, created_at)
                        VALUES (:user_id, :title, :content, NOW())");
            $db->bind(':user_id', $r_id);
            $db->bind(':title', $title);
            $db->bind(':content', $content);

            if ($db->execute()) {
                $success_count++;
            }
        }

        if ($success_count > 0) {
            echo "<div class='alert alert-success'>Thêm thông báo thành công! Đã gửi đến **$success_count** người dùng.</div>";
            echo "<meta http-equiv='refresh' content='1;url=index.php?page=notification-list'>";
            exit;
        } else {
            echo "<div class='alert alert-danger'>Lỗi khi lưu thông báo.</div>";
        }
    } else {
        echo "<div class='alert alert-warning'><ul>";
        foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>";
        echo "</ul></div>";
    }
}
end_process:

// Lấy danh sách người dùng cho tùy chọn gửi đơn lẻ
$db->query("SELECT user_id, full_name FROM users ORDER BY full_name ASC");
$users = $db->resultSet();
?>

<section class="content">
  <div class="container-fluid">
    <h3>Thêm Thông báo</h3>

    <form method="POST">
      <div class="form-group">
        <label>Đối tượng nhận</label>
        <select name="target" id="target_select" class="form-control" required onchange="toggleUserSelect()">
          <option value="">-- Chọn đối tượng --</option>
          <option value="all">Tất cả người dùng</option>
          <option value="role_2">Tất cả Nhà tuyển dụng (Employer)</option>
          <option value="role_3">Tất cả Ứng viên (Candidate)</option>
          <option value="single">Một người dùng cụ thể</option>
        </select>
      </div>

      <div class="form-group" id="user_select_container" style="display:none;">
        <label>Chọn Người dùng cụ thể</label>
        <select name="user_id_single" class="form-control">
          <option value="">-- Chọn người dùng --</option>
          <?php foreach ($users as $u): ?>
            <option value="<?php echo $u['user_id']; ?>">
              <?php echo htmlspecialchars($u['full_name']); ?> (ID: <?php echo $u['user_id']; ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label>Tiêu đề</label>
        <input type="text" name="title" class="form-control" required>
      </div>

      <div class="form-group">
        <label>Nội dung</label>
        <textarea name="content" class="form-control" rows="5" required></textarea>
      </div>

      <button type="submit" class="btn btn-success">Gửi thông báo</button>
      <a href="index.php?page=notification-list" class="btn btn-secondary">Hủy</a>
    </form>
  </div>
</section>

<script>
    function toggleUserSelect() {
        const target = document.getElementById('target_select').value;
        const container = document.getElementById('user_select_container');
        const select = container.querySelector('select');

        if (target === 'single') {
            container.style.display = 'block';
            select.setAttribute('required', 'required');
        } else {
            container.style.display = 'none';
            select.removeAttribute('required');
        }
    }
</script>