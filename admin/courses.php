<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$pdo = db();

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete' && isset($_POST['course_id'])) {
        $pdo->prepare('DELETE FROM courses WHERE course_id = ?')->execute([(int)$_POST['course_id']]);
    } elseif ($action === 'assign' && isset($_POST['course_id'], $_POST['lecturer_user_id'])) {
        try {
            $lecturerId = provision_lecturer($pdo, (int) $_POST['lecturer_user_id'], (int) $_POST['course_id']);
            if ($lecturerId) {
                $stmt = $pdo->prepare(
                    'INSERT IGNORE INTO course_lecturers (course_id, lecturer_id) VALUES (?, ?)'
                );
                $stmt->execute([(int)$_POST['course_id'], $lecturerId]);
                if ($stmt->rowCount() >= 1) {
                    $_SESSION['flash'] = ['type' => 'success', 'text' => 'Lecturer assigned.'];
                } else {
                    $_SESSION['flash'] = ['type' => 'info', 'text' => 'Lecturer already assigned to this course.'];
                }
            }
        } catch (Throwable $e) {
            $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Could not assign lecturer: ' . $e->getMessage()];
        }
    } elseif ($action === 'unassign' && isset($_POST['course_id'], $_POST['lecturer_user_id'])) {
        $pdo->prepare(
            'DELETE FROM course_lecturers
             WHERE course_id = ?
               AND lecturer_id = (SELECT lecturer_id FROM lecturers WHERE user_id = ? LIMIT 1)'
        )->execute([(int)$_POST['course_id'], (int)$_POST['lecturer_user_id']]);
    } else {
        $dept = (int)($_POST['department_id'] ?? 0);
        $code = trim($_POST['course_code'] ?? '');
        $name = trim($_POST['course_name'] ?? '');
        $credits = (int)($_POST['credit_hours'] ?? 3);
        $desc = trim($_POST['description'] ?? '');
        if ($dept && $code && $name) {
            try {
                $pdo->prepare(
                    'INSERT INTO courses (department_id, course_code, course_name, description, credit_hours) VALUES (?, ?, ?, ?, ?)'
                )->execute([$dept, $code, $name, $desc ?: null, $credits]);
            } catch (Throwable $e) {}
        }
    }
    header('Location: /admin/courses.php');
    exit;
}

$depts = $pdo->query('SELECT department_id, department_name FROM departments ORDER BY department_name')->fetchAll();

/**
 * Resolve a users row (role=lecturer) to a lecturers.lecturer_id,
 * provisioning the lecturers row when it is missing.
 */
function provision_lecturer(PDO $pdo, int $userId, int $courseId): ?int
{
    $stmt = $pdo->prepare('SELECT lecturer_id FROM lecturers WHERE user_id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $existing = $stmt->fetchColumn();
    if ($existing) {
        return (int) $existing;
    }

    $stmt = $pdo->prepare('SELECT department_id FROM courses WHERE course_id = ? LIMIT 1');
    $stmt->execute([$courseId]);
    $deptId = (int) $stmt->fetchColumn();

    $empNo = 'EMP' . str_pad((string) $userId, 4, '0', STR_PAD_LEFT);
    $pdo->prepare('INSERT INTO lecturers (user_id, employee_number, department_id) VALUES (?, ?, ?)')
        ->execute([$userId, $empNo, $deptId]);

    return (int) $pdo->lastInsertId();
}

$lecturers = $pdo->query(
    'SELECT u.user_id, l.lecturer_id, u.full_name, u.status, d.department_name
     FROM users u
     LEFT JOIN lecturers l ON l.user_id = u.user_id
     LEFT JOIN departments d ON d.department_id = l.department_id
     WHERE u.role = \'lecturer\'
     ORDER BY u.full_name'
)->fetchAll();

$rows = $pdo->query(
    'SELECT c.*, d.department_name,
            (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.course_id AND e.status = \'enrolled\') AS enrolled,
            (SELECT GROUP_CONCAT(u.full_name SEPARATOR \', \')
             FROM course_lecturers cl
             JOIN lecturers l ON l.lecturer_id = cl.lecturer_id
             JOIN users u ON u.user_id = l.user_id
             WHERE cl.course_id = c.course_id) AS lecturers
     FROM courses c JOIN departments d ON d.department_id = c.department_id
     ORDER BY c.course_code'
)->fetchAll();

$pageTitle = 'Courses';
$activeNav = 'courses';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/navbar.php';
?>
<div class="uh-page-head">
  <div>
    <div class="uh-breadcrumb"><a href="/admin/index.php">Dashboard</a> / Courses</div>
    <h1 class="uh-page-title">Courses</h1>
  </div>
</div>
<?php if (!empty($flash)): ?>
  <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> py-2 fs-sm"><?= htmlspecialchars($flash['text']) ?></div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="table-responsive-card">
      <table class="table table-hover mb-0">
        <thead><tr><th>Code</th><th>Name</th><th>Dept</th><th>Credits</th><th>Lecturer(s)</th><th>Enrolled</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td class="font-mono fw-semibold"><?= htmlspecialchars($r['course_code']) ?></td>
            <td><?= htmlspecialchars($r['course_name']) ?></td>
            <td class="fs-sm text-muted-2"><?= htmlspecialchars($r['department_name']) ?></td>
            <td><?= (int)$r['credit_hours'] ?></td>
            <td class="fs-sm"><?= htmlspecialchars($r['lecturers'] ?? '—') ?></td>
            <td><?= (int)$r['enrolled'] ?></td>
            <td class="text-end">
              <button class="btn btn-ghost btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#lecturerModal<?= (int)$r['course_id'] ?>" title="Manage lecturers">
                <i class="bi bi-person-plus"></i>
              </button>
              <form method="post" class="d-inline" onsubmit="return confirm('Delete this course?');">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="course_id" value="<?= (int)$r['course_id'] ?>">
                <button class="btn btn-ghost btn-sm text-danger" type="submit" title="Delete course"><i class="bi bi-trash"></i></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">Add course</div>
      <div class="card-body">
        <form method="post">
          <div class="mb-2">
            <label class="form-label">Department</label>
            <select class="form-select" name="department_id" required>
              <?php foreach ($depts as $d): ?>
                <option value="<?= (int)$d['department_id'] ?>"><?= htmlspecialchars($d['department_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-2"><label class="form-label">Code</label><input class="form-control" name="course_code" required></div>
          <div class="mb-2"><label class="form-label">Name</label><input class="form-control" name="course_name" required></div>
          <div class="mb-2"><label class="form-label">Credits</label><input type="number" class="form-control" name="credit_hours" value="3"></div>
          <div class="mb-3"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="2"></textarea></div>
          <button class="btn btn-primary btn-sm" type="submit">Create</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php foreach ($rows as $r): ?>
<div class="modal fade" id="lecturerModal<?= (int)$r['course_id'] ?>" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Manage Lecturers — <?= htmlspecialchars($r['course_code']) ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <?php
        $current = [];
        $stmt = $pdo->prepare(
            'SELECT cl.lecturer_id, u.user_id, u.full_name
             FROM course_lecturers cl
             JOIN lecturers l ON l.lecturer_id = cl.lecturer_id
             JOIN users u ON u.user_id = l.user_id
             WHERE cl.course_id = ?'
        );
        $stmt->execute([(int)$r['course_id']]);
        $current = $stmt->fetchAll();
        $currentUserIds = array_column($current, 'user_id');
        $available = array_filter($lecturers, fn($l) => !in_array((int)$l['user_id'], $currentUserIds));
        ?>

        <?php if ($current): ?>
          <label class="form-label">Assigned</label>
          <?php foreach ($current as $c): ?>
            <div class="d-flex align-items-center justify-content-between mb-2 p-2 rounded" style="background:var(--brand-50);">
              <span class="fs-sm fw-semibold"><?= htmlspecialchars($c['full_name']) ?></span>
              <form method="post" class="d-inline">
                <input type="hidden" name="action" value="unassign">
                <input type="hidden" name="course_id" value="<?= (int)$r['course_id'] ?>">
                <input type="hidden" name="lecturer_user_id" value="<?= (int)$c['user_id'] ?>">
                <button class="btn btn-ghost btn-sm text-danger py-0" type="submit"><i class="bi bi-x-lg"></i></button>
              </form>
            </div>
          <?php endforeach; ?>
          <div class="uh-divider"></div>
        <?php endif; ?>

        <?php if ($available): ?>
          <label class="form-label">Assign lecturer</label>
          <?php foreach ($available as $l): ?>
            <div class="d-flex align-items-center justify-content-between mb-2 p-2 rounded" style="background:#FBFCFD;">
              <span class="fs-sm">
                <?= htmlspecialchars($l['full_name']) ?>
                <?php if ($l['department_name']): ?><span class="text-faint">(<?= htmlspecialchars($l['department_name']) ?>)</span><?php endif; ?>
                <?php if ($l['status'] !== 'active'): ?><span class="badge badge-soft-gray ms-1">inactive</span><?php endif; ?>
              </span>
              <form method="post" class="d-inline">
                <input type="hidden" name="action" value="assign">
                <input type="hidden" name="course_id" value="<?= (int)$r['course_id'] ?>">
                <input type="hidden" name="lecturer_user_id" value="<?= (int)$l['user_id'] ?>">
                <button class="btn btn-light-2 btn-sm" type="submit" <?= $l['status'] === 'active' ? '' : 'disabled' ?>>
                  <i class="bi bi-plus-lg me-1"></i>Assign
                </button>
              </form>
            </div>
          <?php endforeach; ?>
        <?php elseif (!$current): ?>
          <p class="text-muted-2 fs-sm mb-0">No lecturers available to assign.</p>
        <?php endif; ?>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light-2 btn-sm" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>
<?php endforeach; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>