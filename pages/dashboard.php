<?php
// Đếm tổng số hồ sơ ứng tuyển
$db->query('SELECT COUNT(application_id) as total_applications FROM applications');
$totalApplications = $db->single()['total_applications'];

// Đếm tổng số việc làm
$db->query('SELECT COUNT(job_id) as total_jobs FROM jobs');
$totalJobs = $db->single()['total_jobs'];

// Đếm tổng số công ty
$db->query('SELECT COUNT(company_id) as total_companies FROM companies');
$totalCompanies = $db->single()['total_companies'];

// Đếm tổng số người dùng
$db->query('SELECT COUNT(user_id) as total_users FROM users');
$totalUsers = $db->single()['total_users'];
?>

<section class="content-header">
  <div class="container-fluid">
    <div class="row mb-2">
      <div class="col-sm-6">
        <h1>Bảng điều khiển</h1>
      </div>
      <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
          <li class="breadcrumb-item"><a href="index.php">Trang chủ</a></li>
          <li class="breadcrumb-item active">Bảng điều khiển</li>
        </ol>
      </div>
    </div>
  </div>
</section>

<section class="content">
  <div class="container-fluid">
    <div class="row">
      <!-- Hồ sơ ứng tuyển -->
      <div class="col-lg-3 col-6">
        <div class="small-box bg-info">
          <div class="inner">
            <h3><?php echo $totalApplications; ?></h3>
            <p>Hồ sơ ứng tuyển</p>
          </div>
          <div class="icon">
            <i class="fas fa-file-alt"></i>
          </div>
          <a href="index.php?page=application-list" class="small-box-footer">Chi tiết <i class="fas fa-arrow-circle-right"></i></a>
        </div>
      </div>

      <!-- Việc làm -->
      <div class="col-lg-3 col-6">
        <div class="small-box bg-success">
          <div class="inner">
            <h3><?php echo $totalJobs; ?></h3>
            <p>Việc làm</p>
          </div>
          <div class="icon">
            <i class="fas fa-briefcase"></i>
          </div>
          <a href="index.php?page=job-list" class="small-box-footer">Chi tiết <i class="fas fa-arrow-circle-right"></i></a>
        </div>
      </div>

      <!-- Công ty -->
      <div class="col-lg-3 col-6">
        <div class="small-box bg-primary">
          <div class="inner">
            <h3><?php echo $totalCompanies; ?></h3>
            <p>Công ty</p>
          </div>
          <div class="icon">
            <i class="fas fa-building"></i>
          </div>
          <a href="index.php?page=company-list" class="small-box-footer">Chi tiết <i class="fas fa-arrow-circle-right"></i></a>
        </div>
      </div>

      <!-- Người dùng -->
      <div class="col-lg-3 col-6">
        <div class="small-box bg-warning">
          <div class="inner">
            <h3><?php echo $totalUsers; ?></h3>
            <p>Người dùng</p>
          </div>
          <div class="icon">
            <i class="fas fa-users"></i>
          </div>
          <a href="index.php?page=user-list" class="small-box-footer">Chi tiết <i class="fas fa-arrow-circle-right"></i></a>
        </div>
      </div>
    </div>
  </div>
</section>
