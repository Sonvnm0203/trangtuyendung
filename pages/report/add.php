<?php
// Chỉ cho phép Admin thêm báo cáo
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
    echo "<div class='alert alert-danger'>Bạn không có quyền thêm báo cáo.</div>";
    exit;
}

// Xử lý khi submit form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $report_type = trim($_POST['report_type'] ?? '');
    $content     = trim($_POST['content'] ?? '');
    $company_id  = intval($_POST['company_id'] ?? 0);
    $user_id     = $_SESSION['user_id'] ?? 0;

    $errors = [];
    if (empty($report_type)) $errors[] = "Vui lòng nhập loại báo cáo.";
    if (empty($content)) $errors[] = "Vui lòng nhập nội dung.";

    if (empty($errors)) {
        $db->query("INSERT INTO reports (report_type, content, user_id, target_company_id, created_at)
                    VALUES (:type, :content, :user_id, :company_id, NOW())");
        $db->bind(':type', $report_type);
        $db->bind(':content', $content);
        $db->bind(':user_id', $user_id);
        $db->bind(':company_id', $company_id > 0 ? $company_id : null);

        if ($db->execute()) {
            echo "<div class='alert alert-success'>Thêm báo cáo thành công!</div>";
            echo "<meta http-equiv='refresh' content='1;url=index.php?page=report-list'>";
            exit;
        } else {
            echo "<div class='alert alert-danger'>Lỗi khi lưu báo cáo.</div>";
        }
    } else {
        echo "<div class='alert alert-warning'><ul>";
        foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>";
        echo "</ul></div>";
    }
}

// Lấy danh sách công ty
$db->query("SELECT company_id, company_name FROM companies ORDER BY company_name ASC");
$companies = $db->resultSet();
?>

<section class="content">
  <div class="container-fluid">
    <h3>Thêm Báo cáo</h3>

    <form method="POST">
      <div class="form-group">
        <label>Loại báo cáo</label>
        <input type="text" name="report_type" class="form-control" required>
      </div>

      <div class="form-group">
        <label>Nội dung</label>
        <textarea name="content" class="form-control" rows="5" required></textarea>
      </div>

      <div class="form-group">
        <label>Công ty liên quan (nếu có)</label>
        <select name="company_id" class="form-control">
          <option value="">-- Không chọn --</option>
          <?php foreach ($companies as $c): ?>
            <option value="<?php echo $c['company_id']; ?>">
              <?php echo htmlspecialchars($c['company_name']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <button type="submit" class="btn btn-success">Lưu báo cáo</button>
      <a href="index.php?page=report-list" class="btn btn-secondary">Hủy</a>
    </form>
  </div>
</section>
