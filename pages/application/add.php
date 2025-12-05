<?php

// Chỉ cho phép Candidate (role_id = 3) nộp hồ sơ
if (!isset($_SESSION['role_id']) || $_SESSION['role_id'] != 3) {
    echo "<div class='alert alert-danger'>Bạn không có quyền nộp hồ sơ.</div>";
    exit;
}

$user_id = $_SESSION['user_id'] ?? 0;

// Xử lý khi submit form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $job_id       = intval($_POST['job_id'] ?? 0);
    $cover_letter = trim($_POST['cover_letter'] ?? '');
    $attachment   = $_FILES['attachment']['name'] ?? '';

    $errors = [];
    if ($job_id <= 0) $errors[] = "Vui lòng chọn công việc.";
    if (empty($cover_letter)) $errors[] = "Vui lòng nhập thư ứng tuyển.";

    // Kiểm tra job có tồn tại và đã được duyệt
    if ($job_id > 0) {
        $db->query("SELECT j.job_id 
                    FROM jobs j 
                    JOIN companies c ON j.company_id = c.company_id 
                    WHERE j.job_id = :jid AND c.approval_status = 1");
        $db->bind(':jid', $job_id);
        $job_check = $db->single();
        if (!$job_check) {
            $errors[] = "Công việc không hợp lệ hoặc chưa được duyệt.";
        }
    }

    // Xử lý upload file nếu có
    if (!empty($attachment)) {
        $target_dir = "uploads/applications/";

        // Bổ sung logic TẠO THƯ MỤC nếu chưa tồn tại
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $file_type = strtolower(pathinfo($attachment, PATHINFO_EXTENSION));

        if (!in_array($file_type, ['pdf', 'doc', 'docx'])) {
            $errors[] = "File đính kèm phải là PDF hoặc Word.";
        } else {
            // Đổi tên file để tránh trùng lặp
            $new_name = time() . "_" . $user_id . "." . $file_type;
            $target_file = $target_dir . $new_name;
            if (move_uploaded_file($_FILES['attachment']['tmp_name'], $target_file)) {
                $attachment = $new_name;
            } else {
                $errors[] = "Không thể upload file. Kiểm tra quyền ghi của thư mục uploads.";
            }
        }
    }

    if (empty($errors)) {
        // Mặc định trạng thái là "Đã nộp" (status_id = 1)
        $db->query("INSERT INTO applications (job_id, user_id, status_id, cover_letter, attachment_file)
                    VALUES (:job_id, :user_id, 1, :cover_letter, :attachment)");
        $db->bind(':job_id', $job_id);
        $db->bind(':user_id', $user_id);
        $db->bind(':cover_letter', $cover_letter);
        $db->bind(':attachment', $attachment);

        if ($db->execute()) {
            // Ghi vào bảng lịch sử
            $db->query("INSERT INTO applicationhistory (user_id, job_id, action)
                        VALUES (:uid, :jid, 'Nộp hồ sơ')");
            $db->bind(':uid', $user_id);
            $db->bind(':jid', $job_id);
            $db->execute();

            echo "<div class='alert alert-success'>Nộp hồ sơ thành công!</div>";
            echo "<meta http-equiv='refresh' content='1;url=index.php?page=application-list'>";
            exit;
        } else {
            echo "<div class='alert alert-danger'>Có lỗi xảy ra khi nộp hồ sơ.</div>";
        }
    } else {
        echo "<div class='alert alert-warning'><ul style='margin:0;padding-left:18px;'>";
        foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>";
        echo "</ul></div>";
    }
}

// Lấy danh sách công việc để hiển thị (chỉ công ty đã duyệt)
$db->query("SELECT j.job_id, j.title AS job_title
            FROM jobs j
            JOIN companies c ON j.company_id = c.company_id
            WHERE c.approval_status = 1
            ORDER BY j.title ASC");
$jobs = $db->resultSet();
?>

<section class="content">
  <div class="container-fluid">
    <h3>Nộp hồ sơ ứng tuyển</h3>

    <form method="POST" enctype="multipart/form-data">
      <div class="form-group">
        <label for="job_id">Công việc</label>
        <select name="job_id" id="job_id" class="form-control" required>
          <option value="">-- Chọn công việc --</option>
          <?php foreach ($jobs as $job): ?>
            <option value="<?php echo $job['job_id']; ?>">
              <?php echo htmlspecialchars($job['job_title']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="cover_letter">Thư ứng tuyển</label>
        <textarea name="cover_letter" id="cover_letter" class="form-control" rows="5" required></textarea>
      </div>

      <div class="form-group">
        <label for="attachment">File đính kèm (PDF hoặc Word)</label>
        <input type="file" name="attachment" id="attachment" class="form-control-file">
      </div>

      <button type="submit" class="btn btn-success">
        <i class="fas fa-paper-plane"></i> Nộp hồ sơ
      </button>
      <a href="index.php?page=application-list" class="btn btn-secondary">Hủy</a>
    </form>
  </div>
</section>