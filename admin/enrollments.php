<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$pdo = db();

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

/**
 * Resolve a users row (role=student) to a students.student_id,
 * provisioning the students row when it is missing (e.g. accounts
 * created from Admin -> Users, which do not create a students row).
 */
function provision_student(PDO $pdo, int $userId, int $courseId): ?int
{
    $stmt = $pdo->prepare('SELECT student_id FROM students WHERE user_id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $existing = $stmt->fetchColumn();
    if ($existing) {
        return (int) $existing;
    }

    $stmt = $pdo->prepare('SELECT role FROM users WHERE user_id = ? LIMIT 1');
    $stmt->execute([$userId]);
    if ($stmt->fetchColumn() !== 'student') {
        throw new RuntimeException('That user is not a student.');
    }

    // Prefer a program in the course's department, else any program.
    $stmt = $pdo->prepare(
        'SELECT p.program_id FROM programs p
         JOIN courses c ON c.department_id = p.department_id
         WHERE c.course_id = ? ORDER BY p.program_id LIMIT 1'
    );
    $stmt->execute([$courseId]);
    $programId = (int) $stmt->fetchColumn();
    if (!$programId) {
        $programId = (int) $pdo->query('SELECT program_id FROM programs ORDER BY program_id LIMIT 1')->fetchColumn();
    }
    if (!$programId) {
        throw new RuntimeException('No programs exist yet — create a program before enrolling students.');
    }

    $base = 'REG' . str_pad((string) $userId, 4, '0', STR_PAD_LEFT);
    $regNo = $base;
    $suffix = 1;
    $check = $pdo->prepare('SELECT 1 FROM students WHERE registration_number = ? LIMIT 1');
    while (true) {
        $check->execute([$regNo]);
        if (!$check->fetchColumn()) {
            break;
        }
        $regNo = $base . '-' . (++$suffix);
    }

    $pdo->prepare('INSERT INTO students (user_id, registration_number, program_id) VALUES (?, ?, ?)')
        ->execute([$userId, $regNo, $programId]);

    return (int) $pdo->lastInsertId();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['enrollment_id'])) {
        try {
            $pdo->prepare('DELETE FROM enrollments WHERE enrollment_id = ?')->execute([(int)$_POST['enrollment_id']]);
            $_SESSION['flash'] = ['type' => 'success', 'text' => 'Enrollment removed.'];
        } catch (Throwable $e) {
            $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Could not remove enrollment: ' . $e->getMessage()];
        }
    } else {
        $userId = (int)($_POST['student_user_id'] ?? 0);
        $cid = (int)($_POST['course_id'] ?? 0);
        $year = trim($_POST['academic_year'] ?? '') ?: date('Y');
        if ($userId && $cid) {
            try {
                $sid = provision_student($pdo, $userId, $cid);
                $pdo->prepare(
                    'INSERT INTO enrollments (student_id, course_id, enrollment_date, academic_year, status)
                     VALUES (?, ?, CURDATE(), ?, \'enrolled\')'
                )->execute([$sid, $cid, $year]);
                $_SESSION['flash'] = ['type' => 'success', 'text' => 'Student enrolled.'];
            } catch (Throwable $e) {
                $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Could not enroll student: ' . $e->getMessage()];
            }
        }
    }
    header('Location: /admin/enrollments.php');
    exit;
}
$students = $pdo->query(
    'SELECT u.user_id, u.full_name, st.student_id, st.registration_number
     FROM users u
     LEFT JOIN students st ON st.user_id = u.user_id
     WHERE u.role = \'student\'
     ORDER BY u.full_name'
)->fetchAll();
$courses = $pdo->query('SELECT course_id, course_code, course_name FROM courses WHERE status = \'active\' ORDER BY course_code')->fetchAll();
$rows = $pdo->query(
    'SELECT e.*, u.full_name, st.registration_number, c.course_code, p.program_name
     FROM enrollments e
     JOIN students st ON st.student_id = e.student_id
     JOIN users u ON u.user_id = st.user_id
     JOIN courses c ON c.course_id = e.course_id
     JOIN programs p ON p.program_id = st.program_id
     ORDER BY e.enrollment_date DESC LIMIT 100'
)->fetchAll();
$pageTitle = 'Enrollments';
$activeNav = 'enrollments';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/navbar.php';
?>
<div class="uh-page-head">
  <div>
    <div class="uh-breadcrumb"><a href="/admin/index.php">Dashboard</a> / Enrollments</div>
    <h1 class="uh-page-title">Enrollments</h1>
  </div>
</div>
<?php if (!empty($flash)): ?>
  <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> py-2 fs-sm"><?= htmlspecialchars($flash['text']) ?></div>
<?php endif; ?>
<div class="row g-3">
  <div class="col-lg-8">
    <div class="table-responsive-card">
      <table class="table table-hover mb-0">
        <thead><tr><th>Student</th><th>Reg</th><th>Course</th><th>Program</th><th>Status</th><th>Date</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td class="fw-semibold text-dark"><?= htmlspecialchars($r['full_name']) ?></td>
            <td class="font-mono fs-sm"><?= htmlspecialchars($r['registration_number']) ?></td>
            <td class="font-mono"><?= htmlspecialchars($r['course_code']) ?></td>
            <td class="fs-sm text-muted-2"><?= htmlspecialchars($r['program_name']) ?></td>
            <td><span class="badge badge-soft-success"><?= htmlspecialchars($r['status']) ?></span></td>
            <td class="fs-sm"><?= htmlspecialchars($r['enrollment_date']) ?></td>
            <td class="text-end">
              <form method="post" class="d-inline" onsubmit="return confirm('Remove this enrollment?');">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="enrollment_id" value="<?= (int)$r['enrollment_id'] ?>">
                <button class="btn btn-ghost btn-sm text-danger" type="submit"><i class="bi bi-trash"></i></button>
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
      <div class="card-header">New enrollment</div>
      <div class="card-body">
        <form method="post">
          <div class="mb-2">
            <label class="form-label">Student</label>
            <select class="form-select" name="student_user_id" required>
              <?php if (!$students): ?>
                <option value="">No student accounts yet</option>
              <?php endif; ?>
              <?php foreach ($students as $s): ?>
                <option value="<?= (int)$s['user_id'] ?>"><?= htmlspecialchars($s['full_name'] . ' (' . ($s['registration_number'] ?? 'no reg. no. yet') . ')') ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-2">
            <label class="form-label">Course</label>
            <select class="form-select" name="course_id" required>
              <?php foreach ($courses as $c): ?>
                <option value="<?= (int)$c['course_id'] ?>"><?= htmlspecialchars($c['course_code'] . ' — ' . $c['course_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3"><label class="form-label">Academic year</label><input class="form-control" name="academic_year" value="<?= date('Y') ?>"></div>
          <button class="btn btn-primary btn-sm" type="submit">Enroll</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
