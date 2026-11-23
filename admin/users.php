<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$pdo = db();
$error = '';
$departments = $pdo->query('SELECT department_id, department_name FROM departments ORDER BY department_name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create') {
        $name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = $_POST['role'] ?? 'student';
        $pass = $_POST['password'] ?? 'ChangeMe123!';
        $empNo = trim($_POST['employee_number'] ?? '');
        $deptId = (int) ($_POST['department_id'] ?? 0);
        if (!in_array($role, ['student','lecturer','admin'], true)) $role = 'student';
        if ($name && $email) {
            try {
                $pdo->beginTransaction();
                $pdo->prepare('INSERT INTO users (full_name, email, password_hash, role, status) VALUES (?, ?, ?, ?, \'active\')')
                    ->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT), $role]);
                $newUserId = (int) $pdo->lastInsertId();

                if ($role === 'lecturer') {
                    if ($deptId === 0 && $departments) {
                        $deptId = (int) $departments[0]['department_id'];
                    }
                    if ($empNo === '') {
                        $empNo = 'EMP' . str_pad((string) $newUserId, 4, '0', STR_PAD_LEFT);
                    }
                    $pdo->prepare('INSERT INTO lecturers (user_id, employee_number, department_id) VALUES (?, ?, ?)')
                        ->execute([$newUserId, $empNo, $deptId]);
                }
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = 'Could not create user (email may exist).';
            }
        }
    }
    if ($_POST['action'] === 'status' && isset($_POST['user_id'])) {
        $uid = (int)$_POST['user_id'];
        $newStatus = $_POST['status'] ?? '';
        if (!in_array($newStatus, ['active', 'inactive', 'suspended'], true)) {
            $error = 'Invalid status value.';
        } elseif ($uid === (int)($_SESSION['user']['user_id'] ?? 0)) {
            $error = 'You cannot change the status of your own account.';
        } else {
            $pdo->prepare('UPDATE users SET status = ? WHERE user_id = ?')->execute([$newStatus, $uid]);
        }
    }
    if ($_POST['action'] === 'delete' && isset($_POST['user_id'])) {
        $uid = (int)$_POST['user_id'];
        $pdo->prepare('DELETE FROM users WHERE user_id = ?')->execute([$uid]);
    }
    if (!$error) { header('Location: /admin/users.php'); exit; }
}

$roleFilter = $_GET['role'] ?? '';
$sql = 'SELECT user_id, full_name, email, role, status, profile_image, created_at FROM users WHERE 1=1';
$params = [];
if (in_array($roleFilter, ['student','lecturer','admin'], true)) {
    $sql .= ' AND role = ?';
    $params[] = $roleFilter;
}
$sql .= ' ORDER BY created_at DESC LIMIT 100';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();
$selfId = (int) ($_SESSION['user']['user_id'] ?? 0);
$statusLabels = ['active' => 'Active', 'inactive' => 'Inactive', 'suspended' => 'Suspended'];

$pageTitle = 'Users';
$activeNav = 'users';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/navbar.php';
?>
<div class="uh-page-head">
  <div>
    <div class="uh-breadcrumb"><a href="/admin/index.php">Dashboard</a> / Users</div>
    <h1 class="uh-page-title">User management</h1>
  </div>
</div>
<?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<div class="row g-3">
  <div class="col-lg-8">
    <div class="d-flex gap-2 mb-3">
      <a href="?" class="btn btn-sm <?= $roleFilter===''?'btn-primary':'btn-light-2' ?>">All</a>
      <a href="?role=student" class="btn btn-sm <?= $roleFilter==='student'?'btn-primary':'btn-light-2' ?>">Students</a>
      <a href="?role=lecturer" class="btn btn-sm <?= $roleFilter==='lecturer'?'btn-primary':'btn-light-2' ?>">Lecturers</a>
      <a href="?role=admin" class="btn btn-sm <?= $roleFilter==='admin'?'btn-primary':'btn-light-2' ?>">Admins</a>
    </div>
  <div class="table-responsive-card">
    <table class="table table-hover mb-0">
      <thead><tr><th></th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Created</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td style="width:44px;">
            <?php if (!empty($u['profile_image'])): ?>
              <img src="<?= htmlspecialchars($u['profile_image']) ?>" class="rounded-circle" style="width:36px;height:36px;object-fit:cover;">
            <?php else: ?>
              <div class="uh-avatar-sm rounded-circle d-flex align-items-center justify-content-center bg-light"><i class="bi bi-person text-muted-2"></i></div>
            <?php endif; ?>
          </td>
          <td class="fw-semibold text-dark"><?= htmlspecialchars($u['full_name']) ?></td>
          <td class="fs-sm text-muted-2"><?= htmlspecialchars($u['email']) ?></td>
          <td><span class="badge badge-soft-gray"><?= htmlspecialchars($u['role']) ?></span></td>
          <td><?= $u['status']==='active' ? '<span class="badge badge-soft-success">Active</span>' : '<span class="badge badge-soft-gray">'.htmlspecialchars($statusLabels[$u['status']] ?? $u['status']).'</span>' ?></td>
          <td class="fs-sm text-muted-2"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
          <td>
            <div class="d-flex gap-1 align-items-center justify-content-end">
              <form method="post" class="d-inline">
                <input type="hidden" name="action" value="status">
                <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                <select class="form-select form-select-sm" name="status" style="width:auto;min-width:112px;font-size:12.5px;"
                        aria-label="Change status" <?= (int)$u['user_id'] === $selfId ? 'disabled title="Your own account"' : '' ?>
                        onchange="this.form.submit()">
                  <?php foreach ($statusLabels as $value => $label): ?>
                    <option value="<?= $value ?>" <?= $u['status'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                  <?php endforeach; ?>
                </select>
              </form>
              <button class="btn btn-ghost btn-sm text-danger" type="button" title="Delete" onclick="confirmDeleteUser(<?= (int)$u['user_id'] ?>)" <?= (int)$u['user_id'] === $selfId ? 'disabled' : '' ?>><i class="bi bi-trash"></i></button>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  </div>
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">Add user</div>
      <div class="card-body">
        <form method="post">
          <input type="hidden" name="action" value="create">
          <div class="mb-2"><label class="form-label">Full name</label><input class="form-control" name="full_name" required></div>
          <div class="mb-2"><label class="form-label">Email</label><input type="email" class="form-control" name="email" required></div>
          <div class="mb-2">
            <label class="form-label">Role</label>
            <select class="form-select" name="role" id="newUserRole" onchange="document.getElementById('lecturerFields').style.display = this.value === 'lecturer' ? 'block' : 'none';">
              <option value="student">Student</option>
              <option value="lecturer">Lecturer</option>
              <option value="admin">Admin</option>
            </select>
          </div>
          <div id="lecturerFields" style="display:none;">
            <div class="mb-2">
              <label class="form-label">Department</label>
              <select class="form-select" name="department_id">
                <?php foreach ($departments as $d): ?>
                  <option value="<?= (int)$d['department_id'] ?>"><?= htmlspecialchars($d['department_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-2"><label class="form-label">Employee number</label><input class="form-control" name="employee_number" placeholder="Auto-generated if blank"></div>
          </div>
          <div class="mb-3"><label class="form-label">Temp password</label><input class="form-control" name="password" value="ChangeMe123!"></div>
          <button class="btn btn-primary btn-sm w-100" type="submit">Create user</button>
          <p class="form-text mt-2">Lecturers are registered in the <code>lecturers</code> table automatically, so they can be assigned to courses.</p>
        </form>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="deleteUserModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Delete user</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">Are you sure you want to delete this user? This action cannot be undone.</div>
      <div class="modal-footer">
        <button class="btn btn-light-2" data-bs-dismiss="modal">Cancel</button>
        <form method="post" class="d-inline"><input type="hidden" name="action" value="delete"><input type="hidden" name="user_id" id="deleteUserId"><button class="btn btn-danger" type="submit">Delete</button></form>
      </div>
    </div>
  </div>
</div>

<script>
function confirmDeleteUser(uid) { document.getElementById('deleteUserId').value = uid; new bootstrap.Modal(document.getElementById('deleteUserModal')).show(); }
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>