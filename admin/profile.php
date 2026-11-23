<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$user = refresh_current_user();
$pdo = db();

$stats = [
    'users'  => (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'active' => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'active'")->fetchColumn(),
];

$pageTitle = 'Profile';
$activeNav = 'profile';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/navbar.php';
?>
<div class="uh-page-head">
  <div>
    <div class="uh-breadcrumb"><a href="/admin/index.php">Dashboard</a> / Profile</div>
    <h1 class="uh-page-title">My Profile</h1>
  </div>
  <a href="/admin/edit_profile.php" class="btn btn-primary btn-sm"><i class="bi bi-pencil me-1"></i>Edit Profile</a>
</div>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-body text-center py-4">
        <?php if (!empty($user['profile_image'])): ?>
          <img src="<?= htmlspecialchars($user['profile_image']) ?>" class="rounded-circle mx-auto mb-3" style="width:76px;height:76px;object-fit:cover;border:2px solid var(--border);">
        <?php else: ?>
          <div class="uh-avatar-lg mx-auto mb-3"><?= htmlspecialchars(user_initials()) ?></div>
        <?php endif; ?>
        <h5 class="fw-bold mb-0"><?= htmlspecialchars($user['full_name']) ?></h5>
        <div class="text-muted-2 fs-sm mb-2"><?= htmlspecialchars($user['email']) ?></div>
        <span class="badge badge-soft-accent font-mono">Administrator</span>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card mb-3">
      <div class="card-header">Account information</div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-6"><div class="fs-xs text-faint">FULL NAME</div><div class="fw-semibold"><?= htmlspecialchars($user['full_name']) ?></div></div>
          <div class="col-md-6"><div class="fs-xs text-faint">EMAIL</div><div class="fw-semibold"><?= htmlspecialchars($user['email']) ?></div></div>
          <div class="col-md-6"><div class="fs-xs text-faint">PHONE</div><div class="fw-semibold"><?= htmlspecialchars($user['phone'] ?? '—') ?></div></div>
          <div class="col-md-6"><div class="fs-xs text-faint">ROLE</div><div class="fw-semibold text-capitalize"><?= htmlspecialchars($user['role']) ?></div></div>
          <div class="col-md-6"><div class="fs-xs text-faint">STATUS</div><div class="fw-semibold text-capitalize"><?= htmlspecialchars($user['status']) ?></div></div>
        </div>
      </div>
    </div>
    <div class="card">
      <div class="card-header">Platform</div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-6"><div class="fs-xs text-faint">TOTAL USERS</div><div class="fw-semibold"><?= $stats['users'] ?></div></div>
          <div class="col-md-6"><div class="fs-xs text-faint">ACTIVE ACCOUNTS</div><div class="fw-semibold"><?= $stats['active'] ?></div></div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>