<?php
// Kiểm tra quyền truy cập: Chỉ cho phép Admin (role_id = 1)
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
    echo "<div class='alert alert-danger'>Bạn không có quyền chỉnh sửa ngành nghề.</div>";
    exit;
}

// Lấy id ngành nghề từ URL
$industry_id = $_GET['id'] ?? null;

if (!$industry_id) {
    echo "<div class='alert alert-danger'>Không tìm thấy ngành nghề cần sửa!</div>";
    exit;
}

// Lấy dữ liệu ngành nghề hiện tại
$db->query("SELECT * FROM industry WHERE industry_id = :id");
$db->bind(':id', $industry_id);
$industry = $db->single();

if (!$industry) {
    echo "<div class='alert alert-danger'>Ngành nghề không tồn tại!</div>";
    exit;
}

// Xử lý khi form được submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $industry_name = trim($_POST['industry_name'] ?? '');
    $description   = trim($_POST['description'] ?? '');

    if (!empty($industry_name)) {
        $db->query("UPDATE industry SET industry_name = :name, description = :desc WHERE industry_id = :id");
        $db->bind(':name', $industry_name);
        $db->bind(':desc', $description);
        $db->bind(':id', $industry_id);
        $db->execute();

        // Sau khi sửa xong, chuyển về danh sách
        header("Location: index.php?page=industry-list");
        exit;
    } else {
        $error = "Tên ngành nghề không được để trống!";
    }
}
?>

<section class="content">
  <div class="container-fluid">
    <h3>Sửa Ngành nghề</h3>

    <?php if (!empty($error)): ?>
      <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST" action="">
      <div class="form-group">
        <label for="industry_name">Tên ngành nghề</label>
        <input type="text" name="industry_name" id="industry_name" class="form-control" 
               value="<?php echo htmlspecialchars($industry['industry_name']); ?>" required>
      </div>

      <div class="form-group">
        <label for="description">Mô tả</label>
        <textarea name="description" id="description" class="form-control"><?php echo htmlspecialchars($industry['description']); ?></textarea>
      </div>

      <button type="submit" class="btn btn-success">Cập nhật</button>
      <a href="index.php?page=industry-list" class="btn btn-secondary">Hủy</a>
    </form>
  </div>
</section>