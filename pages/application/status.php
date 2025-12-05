<?php
// ✅ Bổ sung khởi tạo session an toàn
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Chỉ cho phép Admin (role_id = 1) hoặc Employer (role_id = 2) cập nhật trạng thái hồ sơ
if (!isset($_SESSION['role_id']) || !in_array($_SESSION['role_id'], [1,2])) {
    echo "<div class='alert alert-danger'>Bạn không có quyền cập nhật trạng thái hồ sơ.</div>";
    exit;
}

$application_id = 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['application_id'])) {
    $application_id = intval($_POST['application_id']);
} else {
    $application_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
}

if ($application_id <= 0) {
    echo "<div class='alert alert-warning'>Thiếu ID hồ sơ cần cập nhật trạng thái.</div>";
    exit;
}

// Lấy thông tin hồ sơ
$db->query("SELECT a.application_id, a.job_id, u.full_name, j.title AS job_title, 
                   s.status_name, a.status_id, j.company_id, a.user_id
            FROM applications a
            JOIN jobs j ON a.job_id = j.job_id
            JOIN users u ON a.user_id = u.user_id
            JOIN applicationstatus s ON a.status_id = s.status_id
            WHERE a.application_id = :aid");
$db->bind(':aid', $application_id);
$app = $db->single();

if (!$app) {
    echo "<div class='alert alert-danger'>Không tìm thấy hồ sơ ứng tuyển.</div>";
    exit;
}

// ✅ Lấy danh sách trạng thái trước khi xử lý POST
$db->query("SELECT * FROM applicationstatus ORDER BY status_id ASC");
$statuses = $db->resultSet();

// Kiểm tra quyền truy cập cho employer (Admin không cần kiểm tra)
$role_id = $_SESSION['role_id'];
$user_id = $_SESSION['user_id'];

if ($role_id === 2) {
    $db->query("SELECT user_id FROM companies WHERE company_id = :cid");
    $db->bind(':cid', $app['company_id']);
    $company = $db->single();
    if (!$company || $company['user_id'] != $user_id) {
        echo "<div class='alert alert-danger'>Bạn không có quyền cập nhật trạng thái hồ sơ này.</div>";
        exit;
    }
}

// Xử lý khi submit form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_status = intval($_POST['status_id'] ?? 0);

    if ($new_status > 0) {
        $db->query("UPDATE applications SET status_id = :sid WHERE application_id = :aid");
        $db->bind(':sid', $new_status);
        $db->bind(':aid', $application_id);

        if ($db->execute()) {
            if (!empty($_SESSION['user_id'])) {
                $db->query("INSERT INTO applicationhistory (user_id, job_id, action, created_at)
                            VALUES (:uid, :jid, 'Cập nhật trạng thái', NOW())");
                $db->bind(':uid', $_SESSION['user_id']);
                $db->bind(':jid', $app['job_id']);
                $db->execute();
            }

            // ✅ Gửi thông báo cho ứng viên theo trạng thái
            $status_name = '';
            $custom_message = '';
            foreach ($statuses as $s) {
                if ($s['status_id'] == $new_status) {
                    $status_name = $s['status_name'];
                    break;
                }
            }

            switch ($new_status) {
                case 3: // Đã duyệt
                    $custom_message = "Hồ sơ ứng tuyển của bạn cho công việc '" . $app['job_title'] . "' đã được duyệt. Nhà tuyển dụng sẽ lên lịch phỏng vấn trong thời gian tới.";
                    break;
                case 4: // Từ chối
                    $custom_message = "Rất tiếc, hồ sơ của bạn cho công việc '" . $app['job_title'] . "' đã bị từ chối. Bạn hãy thử lại lần sau nhé.";
                    break;
                case 5: // Phỏng vấn
                    $interview_date = date('d/m/Y', strtotime('+7 days'));
                    $custom_message = "Bạn có lịch hẹn phỏng vấn cho công việc '" . $app['job_title'] . "' vào ngày " . $interview_date . ". Vui lòng kiểm tra email để biết thêm chi tiết.";
                    break;
                case 6: // Trúng tuyển
                    $custom_message = "Xin chúc mừng! Bạn đã được nhận vào vị trí '" . $app['job_title'] . "'. Chúng tôi sẽ liên hệ để hoàn tất thủ tục.";
                    break;
                default:
                    $custom_message = "Hồ sơ ứng tuyển của bạn cho công việc '" . $app['job_title'] . "' đã được cập nhật thành trạng thái '" . $status_name . "'.";
                    break;
            }

            $db->query("INSERT INTO notifications (user_id, title, content, created_at)
                        VALUES (:candidate_id, :title, :content, NOW())");
            $db->bind(':candidate_id', $app['user_id']);
            $db->bind(':title', "Trạng thái hồ sơ đã được cập nhật");
            $db->bind(':content', $custom_message);
            $db->execute();

            // ✅ Ghi báo cáo vào bảng reports (chỉ dành cho Admin)
            if ($_SESSION['role_id'] == 1) {
                // Tính số hồ sơ đã nộp hôm nay
                $db->query("SELECT COUNT(*) AS total_apps FROM applications WHERE DATE(submitted_at) = CURDATE()");
                $total_apps = $db->single()['total_apps'];

                // Tính số hồ sơ được cập nhật trạng thái hôm nay
                $db->query("SELECT COUNT(*) AS total_updates FROM applicationhistory WHERE DATE(created_at) = CURDATE()");
                $total_updates = $db->single()['total_updates'];

                // Nội dung báo cáo
                $report_content = "Số lượng hồ sơ nộp hôm nay: $total_apps\nSố lượng hồ sơ được cập nhật trạng thái: $total_updates";

                // Kiểm tra đã có báo cáo "Theo ngày" hôm nay chưa
                $db->query("SELECT report_id FROM reports WHERE report_type = 'Theo ngày' AND DATE(created_at) = CURDATE()");
                $existing_report = $db->single();

                if ($existing_report) {
                    // Nếu đã có → cập nhật lại nội dung
                    $db->query("UPDATE reports SET content = :content WHERE report_id = :rid");
                    $db->bind(':content', $report_content);
                    $db->bind(':rid', $existing_report['report_id']);
                    $db->execute();
                } else {
                    // Nếu chưa có → thêm mới
                    $db->query("INSERT INTO reports (report_type, content, user_id, target_company_id, created_at)
                                VALUES ('Theo ngày', :content, NULL, NULL, NOW())");
                    $db->bind(':content', $report_content);
                    $db->execute();
                }
            }

            echo "<div class='alert alert-success'>Cập nhật trạng thái thành công!</div>";
            echo "<meta http-equiv='refresh' content='1;url=index.php?page=application-list'>";
            exit;
        } else {
            echo "<div class='alert alert-danger'>Có lỗi xảy ra khi cập nhật trạng thái.</div>";
        }
    } else {
        echo "<div class='alert alert-warning'>Vui lòng chọn trạng thái hợp lệ.</div>";
    }
}
?>

<section class="content">
  <div class="container-fluid">
    <h3>Cập nhật trạng thái hồ sơ</h3>

    <div class="card mt-3">
      <div class="card-header bg-info text-white">
        <h4>Hồ sơ #<?php echo $app['application_id']; ?> - <?php echo htmlspecialchars($app['job_title']); ?></h4>
      </div>

      <div class="card-body">
        <p><strong>Ứng viên:</strong> <?php echo htmlspecialchars($app['full_name']); ?></p>
        <p><strong>Trạng thái hiện tại:</strong> <?php echo htmlspecialchars($app['status_name']); ?></p>

        <form method="POST">
          <input type="hidden" name="application_id" value="<?php echo $app['application_id']; ?>">

          <div class="form-group">
            <label for="status_id">Chọn trạng thái mới</label>
            <select name="status_id" id="status_id" class="form-control" required>
              <option value="">-- Chọn trạng thái --</option>
              <?php if (!empty($statuses)): ?>
                <?php foreach ($statuses as $s): ?>
                  <option value="<?php echo $s['status_id']; ?>" 
                          <?php echo $s['status_id'] == $app['status_id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($s['status_name']); ?>
                  </option>
                <?php endforeach; ?>
              <?php endif; ?>
            </select>
          </div>

          <button type="submit" class="btn btn-primary">
            <i class="fas fa-save"></i> Lưu thay đổi
          </button>
          <a href="index.php?page=application-list" class="btn btn-secondary">Hủy</a>
        </form>
      </div>
    </div>
  </div>
</section>
