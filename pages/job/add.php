<?php

// Chỉ cho phép Admin và Employer thêm việc làm
if (!in_array($_SESSION['role_id'], [1,2])) {
    echo "<div class='alert alert-danger'>Bạn không có quyền thêm việc làm.</div>";
    exit;
}

// Xử lý khi submit form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title       = trim($_POST['title']);
    $description = trim($_POST['description']);
    $industry_id = intval($_POST['industry_id']);
    $errors = [];

    // Nếu là Admin thì lấy company_id từ form, Employer thì lấy từ session
    if ($_SESSION['role_id'] == 1) {
        $company_id = intval($_POST['company_id']);
    } else {
        $company_id = $_SESSION['company_id'] ?? 0;
    }

    if (empty($title) || empty($description) || $company_id <= 0 || $industry_id <= 0) {
        $errors[] = "Vui lòng nhập đầy đủ thông tin bắt buộc.";
    }

    // Bổ sung: Kiểm tra Công ty đã được duyệt chưa (trừ khi là Admin)
    if ($_SESSION['role_id'] == 2 && $company_id > 0) {
        $db->query("SELECT company_id FROM companies WHERE company_id = :cid AND approval_status = 1");
        $db->bind(':cid', $company_id);
        if (!$db->single()) {
            $errors[] = "Công ty của bạn chưa được Admin phê duyệt để đăng tin tuyển dụng.";
        }
    }
    
    if (empty($errors)) {
        $db->query("INSERT INTO jobs (title, description, company_id, industry_id, created_at) 
                    VALUES (:title, :description, :company_id, :industry_id, NOW())");
        $db->bind(':title', $title);
        $db->bind(':description', $description);
        $db->bind(':company_id', $company_id);
        $db->bind(':industry_id', $industry_id);

        if ($db->execute()) {
            echo "<div class='alert alert-success'>Thêm việc làm thành công!</div>";
            echo "<meta http-equiv='refresh' content='1;url=index.php?page=job-list'>";
            exit;
        } else {
            echo "<div class='alert alert-danger'>Có lỗi xảy ra khi thêm việc làm.</div>";
        }
    } else {
        echo "<div class='alert alert-warning'><ul style='margin:0;padding-left:18px;'>";
        foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>";
        echo "</ul></div>";
    }
}

// Lấy danh sách công ty (chỉ cho Admin) và ngành nghề
if ($_SESSION['role_id'] == 1) {
    $db->query("SELECT company_id, company_name FROM companies ORDER BY company_name ASC");
    $companies = $db->resultSet();
}

// Lấy danh sách ngành nghề (ĐÃ SỬA TÊN BẢNG TỪ industries -> industry)
$db->query("SELECT industry_id, industry_name FROM industry ORDER BY industry_name ASC"); 
$industries = $db->resultSet();
?>

<section class="content">
  <div class="container-fluid">
    <h3>Thêm việc làm mới</h3>

    <form method="POST" action="">
      <div class="form-group">
        <label for="title">Tiêu đề việc làm</label>
        <input type="text" name="title" id="title" class="form-control" required>
      </div>

      <div class="form-group">
        <label for="description">Mô tả công việc</label>
        <textarea name="description" id="description" class="form-control" rows="5" required></textarea>
      </div>

      <?php if ($_SESSION['role_id'] == 1): ?>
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
      <?php else: ?>
        <input type="hidden" name="company_id" value="<?php echo $_SESSION['company_id']; ?>">
      <?php endif; ?>

      <div class="form-group">
        <label for="industry_id">Ngành nghề</label> 
        <select name="industry_id" id="industry_id" class="form-control" required> 
          <option value="">-- Chọn ngành nghề --</option>
          <?php foreach ($industries as $industry): ?>
            <option value="<?php echo $industry['industry_id']; ?>">
              <?php echo htmlspecialchars($industry['industry_name']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <button type="submit" class="btn btn-success">
        <i class="fas fa-plus"></i> Thêm việc làm
      </button>
      <a href="index.php?page=job-list" class="btn btn-secondary">Hủy</a>
    </form>
  </div>
</section>