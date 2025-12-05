<?php
// File: pages/job/edit.php
// Đã loại bỏ require_once 'config.php'; require_once 'includes/db.php';

// ✅ Cho phép Admin và Employer truy cập
if (!in_array($_SESSION['role_id'], [1, 2])) {
    echo "<div class='alert alert-danger'>Bạn không có quyền sửa việc làm.</div>";
    exit;
}

// Lấy ID việc làm từ URL
$job_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($job_id <= 0) {
    echo "<div class='alert alert-warning'>Thiếu ID việc làm cần sửa.</div>";
    exit;
}

// Lấy thông tin việc làm hiện tại
$db->query("SELECT * FROM jobs WHERE job_id = :job_id");
$db->bind(':job_id', $job_id);
$job = $db->single();

if (!$job) {
    echo "<div class='alert alert-danger'>Không tìm thấy việc làm.</div>";
    exit;
}

// ✅ Nếu là Employer thì phải thuộc công ty mình (Kiểm tra Quyền sở hữu)
if ($_SESSION['role_id'] == 2) {
    if (!isset($_SESSION['company_id']) || intval($_SESSION['company_id']) !== intval($job['company_id'])) {
        echo "<div class='alert alert-danger'>Bạn không có quyền sửa việc làm này.</div>";
        exit;
    }
}

// Xử lý khi submit form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title       = trim($_POST['title']);
    $description = trim($_POST['description']);
    $industry_id = intval($_POST['industry_id']);
    
    // Bổ sung các trường khác có thể chỉnh sửa
    $location    = trim($_POST['location'] ?? '');
    $salary      = trim($_POST['salary'] ?? '');
    $job_type    = trim($_POST['job_type'] ?? '');
    $deadline    = trim($_POST['deadline'] ?? '');
    
    // ✅ Admin chọn công ty từ form, Employer dùng công ty của mình
    if ($_SESSION['role_id'] == 1) {
        $company_id = intval($_POST['company_id']);
    } else {
        $company_id = $_SESSION['company_id'];
    }

    if (!empty($title) && !empty($description) && $company_id > 0 && $industry_id > 0) {
        $db->query("
            UPDATE jobs 
            SET title = :title, 
                description = :description, 
                company_id = :company_id, 
                industry_id = :industry_id,
                location = :location, 
                salary = :salary, 
                job_type = :job_type, 
                deadline = :deadline 
            WHERE job_id = :job_id
        ");

        $db->bind(':title', $title);
        $db->bind(':description', $description);
        $db->bind(':company_id', $company_id);
        $db->bind(':industry_id', $industry_id);
        $db->bind(':location', $location);
        $db->bind(':salary', $salary);
        $db->bind(':job_type', $job_type);
        $db->bind(':deadline', $deadline);
        $db->bind(':job_id', $job_id);

        if ($db->execute()) {
            echo "<div class='alert alert-success'>Cập nhật việc làm thành công!</div>";
            echo "<meta http-equiv='refresh' content='1;url=index.php?page=job-list'>";
            exit;
        } else {
            echo "<div class='alert alert-danger'>Có lỗi xảy ra khi cập nhật.</div>";
        }
    } else {
        echo "<div class='alert alert-warning'>Vui lòng nhập đầy đủ thông tin.</div>";
    }
}

// ✅ Lấy danh sách công ty (chỉ cho Admin) và ngành nghề
if ($_SESSION['role_id'] == 1) {
    $db->query("SELECT company_id, company_name FROM companies ORDER BY company_name ASC");
    $companies = $db->resultSet();
}

// Sửa tên bảng industries -> industry
$db->query("SELECT industry_id, industry_name FROM industry ORDER BY industry_name ASC");
$industries = $db->resultSet();
?>

<section class="content">
    <div class="container-fluid">
        <h3>Sửa việc làm</h3>

        <form method="POST" action="">
            <div class="form-group">
                <label for="title">Tiêu đề việc làm</label>
                <input type="text" name="title" id="title" class="form-control"
                    value="<?php echo htmlspecialchars($job['title']); ?>" required>
            </div>

            <div class="form-group">
                <label for="description">Mô tả công việc</label>
                <textarea name="description" id="description" class="form-control" rows="5" required><?php 
                    echo htmlspecialchars($job['description']); ?></textarea>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="location">Vị trí</label>
                        <input type="text" name="location" id="location" class="form-control"
                            value="<?php echo htmlspecialchars($job['location'] ?? ''); ?>">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="salary">Mức lương</label>
                        <input type="text" name="salary" id="salary" class="form-control"
                            value="<?php echo htmlspecialchars($job['salary'] ?? ''); ?>">
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="job_type">Loại hình công việc</label>
                        <input type="text" name="job_type" id="job_type" class="form-control"
                            value="<?php echo htmlspecialchars($job['job_type'] ?? ''); ?>">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="deadline">Hạn nộp hồ sơ</label>
                        <input type="date" name="deadline" id="deadline" class="form-control"
                            value="<?php echo date('Y-m-d', strtotime($job['deadline'])); ?>">
                    </div>
                </div>
            </div>


            <?php if ($_SESSION['role_id'] == 1): ?>
            <div class="form-group">
                <label for="company_id">Công ty</label>
                <select name="company_id" id="company_id" class="form-control" required>
                    <option value="">-- Chọn công ty --</option>
                    <?php foreach ($companies as $company): ?>
                        <option value="<?php echo $company['company_id']; ?>"
                            <?php if ($company['company_id'] == $job['company_id']) echo 'selected'; ?>>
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
                        <option value="<?php echo $industry['industry_id']; ?>"
                            <?php if ($industry['industry_id'] == $job['industry_id']) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($industry['industry_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Cập nhật
            </button>

            <a href="index.php?page=job-list" class="btn btn-secondary">Hủy</a>
        </form>
    </div>
</section>