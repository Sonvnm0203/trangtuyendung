<?php
// Lấy user_id từ session
$user_id = $_SESSION['user_id'];
$message = '';
$message_type = '';

// Cập nhật thông tin cơ bản
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update_info') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone_number = trim($_POST['phone_number']);

    if (empty($full_name) || empty($email)) {
        $message = 'Họ tên và Email là bắt buộc.';
        $message_type = 'danger';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Định dạng email không hợp lệ.';
        $message_type = 'danger';
    } else {
        $db->query('SELECT user_id FROM users WHERE email = :email AND user_id != :user_id');
        $db->bind(':email', $email);
        $db->bind(':user_id', $user_id);
        $db->execute();

        if ($db->rowCount() > 0) {
            $message = 'Email này đã được sử dụng bởi một tài khoản khác.';
            $message_type = 'danger';
        } else {
            try {
                $db->query('UPDATE users 
                            SET full_name = :full_name, email = :email, phone_number = :phone_number 
                            WHERE user_id = :user_id');
                $db->bind(':full_name', $full_name);
                $db->bind(':email', $email);
                $db->bind(':phone_number', $phone_number);
                $db->bind(':user_id', $user_id);

                if ($db->execute()) {
                    $message = 'Cập nhật thông tin thành công!';
                    $message_type = 'success';
                    $_SESSION['user_fullname'] = $full_name;
                } else {
                    $message = 'Đã có lỗi xảy ra, không thể cập nhật.';
                    $message_type = 'danger';
                }
            } catch (PDOException $e) {
                $message = 'Lỗi hệ thống: ' . $e->getMessage();
                $message_type = 'danger';
            }
        }
    }
}

// Cập nhật ảnh đại diện
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update_avatar') {
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
        $target_dir = "assets/uploads/avatars/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $file_extension = pathinfo($_FILES["avatar"]["name"], PATHINFO_EXTENSION);
        $target_file = $target_dir . 'user_' . $user_id . '_' . time() . '.' . $file_extension;
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];

        if (in_array(strtolower($file_extension), $allowed_types)) {
            // Xóa ảnh cũ
            $db->query('SELECT avatar_url FROM users WHERE user_id = :user_id');
            $db->bind(':user_id', $user_id);
            $old_image = $db->single()['avatar_url'];
            if ($old_image && file_exists($old_image)) {
                unlink($old_image);
            }

            if (move_uploaded_file($_FILES["avatar"]["tmp_name"], $target_file)) {
                $db->query('UPDATE users SET avatar_url = :avatar_url WHERE user_id = :user_id');
                $db->bind(':avatar_url', $target_file);
                $db->bind(':user_id', $user_id);
                if ($db->execute()) {
                    $message = 'Cập nhật ảnh đại diện thành công!';
                    $_SESSION['user_avatar'] = $target_file;
                    $message_type = 'success';
                } else {
                    $message = 'Lỗi khi cập nhật ảnh vào cơ sở dữ liệu.';
                    $message_type = 'danger';
                }
            } else {
                $message = 'Đã có lỗi khi tải ảnh lên.';
                $message_type = 'danger';
            }
        } else {
            $message = 'Chỉ cho phép các định dạng ảnh: JPG, JPEG, PNG, GIF.';
            $message_type = 'danger';
        }
    } else {
        $message = 'Vui lòng chọn một tệp ảnh.';
        $message_type = 'danger';
    }
}

// Lấy thông tin người dùng
$db->query('SELECT u.*, r.role_name 
            FROM users u 
            LEFT JOIN roles r ON u.role_id = r.role_id 
            WHERE u.user_id = :user_id');
$db->bind(':user_id', $user_id);
$user = $db->single();

// Lấy 5 hồ sơ ứng tuyển gần nhất
$db->query('SELECT a.application_id, s.status_name 
            FROM applications a 
            JOIN applicationstatus s ON a.status_id = s.status_id 
            WHERE a.user_id = :user_id 
            ORDER BY a.application_id DESC LIMIT 5');
$db->bind(':user_id', $user_id);
$recent_applications = $db->resultSet();
?>

<!-- Nội dung giao diện -->
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1>Hồ sơ cá nhân</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="index.php">Trang chủ</a></li>
                    <li class="breadcrumb-item active">Hồ sơ cá nhân</li>
                </ol>
            </div>
        </div>
    </div>
</section>
  <div class="container-fluid">
    <div class="row">
        <!-- Cột trái: thông tin cơ bản -->
        <div class="col-md-3">

            <!-- Ảnh đại diện + tên + vai trò -->
            <div class="card card-primary card-outline">
                <div class="card-body box-profile">
                    <div class="text-center">
                        <img class="profile-user-img img-fluid img-circle"
                            src="<?php echo !empty($user['avatar_url']) ? htmlspecialchars($user['avatar_url']) : 'assets/dist/img/avatar.png'; ?>"
                            alt="User profile picture">
                    </div>

                    <h3 class="profile-username text-center"><?php echo htmlspecialchars($user['full_name']); ?></h3>

                    <p class="text-muted text-center"><?php echo htmlspecialchars($user['role_name'] ?? 'Người dùng'); ?></p>

                    <button data-toggle="modal" data-target="#avatarModal" class="btn btn-primary btn-block"><b>Đổi ảnh đại diện</b></button>
                </div>
            </div>

            <!-- Thông tin thêm -->
            <div class="card card-primary">
                <div class="card-header">
                    <h3 class="card-title">Thông tin thêm</h3>
                </div>
                <div class="card-body">
                    <strong><i class="fas fa-phone-alt mr-1"></i> Số điện thoại</strong>
                    <p class="text-muted"><?php echo htmlspecialchars($user['phone_number'] ?? 'Chưa cập nhật'); ?></p>
                    <hr>
                    <strong><i class="far fa-clock mr-1"></i> Đăng nhập lần cuối</strong>
                    <p class="text-muted"><?php echo !empty($user['last_login']) ? date('H:i d/m/Y', strtotime($user['last_login'])) : 'Chưa đăng nhập'; ?></p>
                    <hr>
                    <strong><i class="fas fa-id-card mr-1"></i> Trạng thái tài khoản</strong>
                    <p class="text-muted"><?php echo htmlspecialchars($user['account_status']); ?></p>
                    <hr>
                    <strong><i class="fas fa-map-marker-alt mr-1"></i> Địa chỉ</strong>
                    <p class="text-muted"><?php echo htmlspecialchars($user['address'] ?? 'Chưa cập nhật'); ?></p>
                </div>
            </div>
        </div>

        <!-- Cột phải: hoạt động + cài đặt -->
        <div class="col-md-9">
            <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible">
                <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                <?php echo $message; ?>
            </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header p-2">
                    <ul class="nav nav-pills">
                        <li class="nav-item"><a class="nav-link active" href="#activity" data-toggle="tab">Hoạt động</a></li>
                        <li class="nav-item"><a class="nav-link" href="#settings" data-toggle="tab">Cài đặt</a></li>
                    </ul>
                </div>
                <div class="card-body">
                    <div class="tab-content">
                        
                        <!-- Tab Hoạt động -->
                        <div class="active tab-pane" id="activity">
                            <?php if (!empty($recent_applications)): ?>
                                <?php foreach($recent_applications as $app): ?>
                                <div class="post">
                                    <div class="user-block">
                                        <span class="username ml-0">
                                            <a href="#">Hồ sơ #<?php echo $app['application_id']; ?></a>
                                        </span>
                                        <span class="description ml-0">Ứng tuyển gần đây</span>
                                    </div>
                                    <p>
                                        Trạng thái: <span class="badge badge-info"><?php echo htmlspecialchars($app['status_name']); ?></span>
                                    </p>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p>Chưa có hoạt động ứng tuyển nào.</p>
                            <?php endif; ?>
                        </div>

                        <!-- Tab Cài đặt -->
                        <div class="tab-pane" id="settings">
                            <form class="form-horizontal" method="POST" action="">
                                <input type="hidden" name="action" value="update_info">
                                
                                <div class="form-group row">
                                    <label for="inputName" class="col-sm-2 col-form-label">Họ và tên</label>
                                    <div class="col-sm-10">
                                        <input type="text" class="form-control" id="inputName" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>">
                                    </div>
                                </div>
                                
                                <div class="form-group row">
                                    <label for="inputEmail" class="col-sm-2 col-form-label">Email</label>
                                    <div class="col-sm-10">
                                        <input type="email" class="form-control" id="inputEmail" name="email" value="<?php echo htmlspecialchars($user['email']); ?>">
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label for="inputPhone" class="col-sm-2 col-form-label">Số điện thoại</label>
                                    <div class="col-sm-10">
                                        <input type="text" class="form-control" id="inputPhone" name="phone_number" value="<?php echo htmlspecialchars($user['phone_number']); ?>">
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label for="inputAddress" class="col-sm-2 col-form-label">Địa chỉ</label>
                                    <div class="col-sm-10">
                                        <textarea class="form-control" id="inputAddress" name="address"><?php echo htmlspecialchars($user['address']); ?></textarea>
                                    </div>
                                </div>
                                
                                <div class="form-group row">
                                    <div class="offset-sm-2 col-sm-10">
                                        <button type="submit" class="btn btn-danger">Lưu thay đổi</button>
                                    </div>
                                </div>
                            </form>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
  </div>
</section>
<!-- Modal cập nhật ảnh đại diện -->
<div class="modal fade" id="avatarModal" tabindex="-1" role="dialog" aria-labelledby="avatarModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update_avatar">
                <div class="modal-header">
                    <h5 class="modal-title" id="avatarModalLabel">Cập nhật ảnh đại diện</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Đóng">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="avatar">Chọn ảnh mới</label>
                        <div class="input-group">
                            <div class="custom-file">
                                <input type="file" class="custom-file-input" id="avatar" name="avatar" accept=".jpg,.jpeg,.png,.gif" required>
                                <label class="custom-file-label" for="avatar">Chọn tệp</label>
                            </div>
                        </div>
                        <small class="form-text text-muted">Chỉ hỗ trợ các định dạng: JPG, JPEG, PNG, GIF.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Đóng</button>
                    <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Hiển thị tên file khi chọn ảnh
document.addEventListener('DOMContentLoaded', function () {
    var fileInput = document.querySelector('.custom-file-input');
    if(fileInput) {
        fileInput.addEventListener('change', function(e) {
            var fileName = e.target.files[0].name;
            var nextSibling = e.target.nextElementSibling;
            nextSibling.innerText = fileName;
        });
    }
});
</script>