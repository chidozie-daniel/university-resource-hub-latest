# Profile Fix, Global Edit Access & Lecturer Column Fix

## Goal

1. Make profile edits actually visible after saving (no more "it didn't save").
2. Make **Edit Profile** reachable from every page, not only from the Profile page.
3. Make the lecturer assigned to a course show in the admin Courses table instead of `-`.
4. Confirm whether a DB migration is needed (it is **not**).

---

## Findings — root causes (verified in code)

### 1. No database change needed

`users.profile_image` already exists in both the schema and the live export:

- `unihub_database_final.sql:53` → `profile_image VARCHAR(255) NULL`
- `unihub_database_export_2026-09-27.sql:746` → `` `profile_image` varchar(255) DEFAULT NULL ``
- `UniHub Dev.session.sql:746` → same

No `profile_picture` column should be added. Adding one would duplicate existing data.

### 2. Profile "not saving" is a read bug, not a write bug

The `UPDATE users SET full_name = ?, phone = ?` writes do succeed. The problem is that
nothing ever reads the value back:

- `login.php:20-23` — the login `SELECT` does **not** include `phone`.
- `includes/auth.php:43-53` — `login_user()` stores only `user_id, full_name, email, role, status, profile_image`. `phone` is never in `$_SESSION['user']`.
- Every profile / edit page uses `$user = current_user()` (session snapshot):
  - `admin/profile.php:4` → prints `$user['phone']` → always `—`
  - `admin/edit_profile.php:4`, `lecturer/edit_profile.php:5`, `student/edit_profile.php:5` → phone box is always empty when reopened
  - `lecturer/profile.php` and `student/profile.php` do not display phone at all

Net effect: the admin types a phone number, saves, and sees `—` / an empty box → "it is not saving".

### 3. Edit Profile is only reachable from the Profile page

`includes/navbar.php:110-116` builds the topbar dropdown with a single `My Profile`
entry. There is no `Edit Profile` shortcut, so the user must first open Profile, then
click Edit. That is the "I can only access it on a certain page" complaint.

### 4. Lecturer column shows `-`

`admin/courses.php` has three defects that together produce a silent failure:

- `admin/courses.php:19` → `catch (Throwable $e) {}` swallows every DB error, so a failed
  `INSERT` produces no message at all.
- `admin/courses.php:236` → loads `bootstrap.bundle.min.js` a **second** time
  (`includes/footer.php:9` already loads it). Duplicate Bootstrap JS attaches duplicate
  delegated `[data-bs-toggle]` handlers, which makes modal open/close unreliable.
- The modal footer button says **Done** right next to **Assign** (lines 221 and 228), so it
  is easy to pick a lecturer and click Done, which only closes the dialog and saves nothing.

The table query itself (`admin/courses.php:79-89`) is correct — `GROUP_CONCAT` over
`course_lecturers → lecturers → users`. If no row is inserted, the column correctly renders `-`.

---

## Decisions

| Question | Decision |
|---|---|
| Add a `profile_picture` column? | **No.** `users.profile_image` already exists and is used end to end. |
| Should admins edit *other* users' profiles? | **Out of scope.** This change fixes each role editing *their own* profile. Admin can still create/deactivate/delete users. |
| Where should Edit Profile live? | Topbar dropdown, role-aware, present on every page (in addition to the existing sidebar Profile page). |
| Keep `profile_image` as the column name? | Yes — renaming would require a migration and code changes for no benefit. |

---

## Implementation Tasks

### A. Auth layer — stop serving stale session data

**A1. `includes/auth.php`** — add a refresh helper after `current_user()`:

```php
function refresh_current_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }
    static $loaded = false;
    $stmt = db()->prepare(
        'SELECT user_id, full_name, email, phone, role, status, profile_image
         FROM users WHERE user_id = ? LIMIT 1'
    );
    $stmt->execute([$_SESSION['user']['user_id']]);
    $row = $stmt->fetch();
    if ($row) {
        $_SESSION['user'] = [
            'user_id'       => (int) $row['user_id'],
            'full_name'     => $row['full_name'],
            'email'         => $row['email'],
            'phone'         => $row['phone'],
            'role'          => $row['role'],
            'status'        => $row['status'],
            'profile_image' => $row['profile_image'],
        ];
        return $_SESSION['user'];
    }
    return current_user();
}
```
(Do not use a `static` cache — profile pages must see the freshly written row.)

**A2. `includes/auth.php` → `login_user()`** — add `'phone' => $userRow['phone'] ?? null`.

**A3. `login.php:20-23`** — add `phone` to the `SELECT` column list.

### B. Profile pages — read from DB

Replace `current_user()` with `refresh_current_user()` in:

- `admin/profile.php:4`
- `admin/edit_profile.php:4`
- `lecturer/profile.php:4`
- `lecturer/edit_profile.php:5`
- `student/profile.php:5`
- `student/edit_profile.php:5`

Leave `navbar.php:7`, `admin/index.php:5`, `lecturer/index.php:6`, `student/index.php:6`,
and the two `announcements.php` files on `current_user()` — they only need role/name and
a DB round-trip per page is unnecessary there.

**B1. Add a PHONE row** to `lecturer/profile.php` and `student/profile.php` so the saved
value is visible for every role (admin already has one). Match the existing markup:

```php
<div class="col-md-6"><div class="fs-xs text-faint">PHONE</div><div class="fw-semibold"><?= htmlspecialchars($user['phone'] ?? '—') ?></div></div>
```

### C. Global Edit Profile access

**`includes/navbar.php`** — in the topbar dropdown (currently lines 110-116), add a
role-aware Edit link before `My Profile`:

```php
$editProfileHref = [
    'admin'    => '/admin/edit_profile.php',
    'lecturer' => '/lecturer/edit_profile.php',
    'student'  => '/student/edit_profile.php',
][$role] ?? '/student/edit_profile.php';
```

```php
<li><a class="dropdown-item" href="<?= $editProfileHref ?>"><i class="bi bi-pencil me-2"></i>Edit Profile</a></li>
<li><a class="dropdown-item" href="<?= $profileHref ?>"><i class="bi bi-person me-2"></i>My Profile</a></li>
```

The sidebar Profile entries added earlier stay as they are.

### D. `admin/courses.php` — make assignment reliable and visible

**D1. Remove the duplicate Bootstrap script** at line 236 (footer already loads it).

**D2. Stop swallowing errors.** Replace `catch (Throwable $e) {}` at line 19 with:

```php
} catch (Throwable $e) {
    $flash = ['type' => 'danger', 'text' => 'Could not assign lecturer: ' . $e->getMessage()];
}
```

**D3. Add a flash message.** Use a one-shot session value (set before the redirect, read
and cleared after it) and render a Bootstrap alert directly under `.uh-page-head`:

```php
<?php if (!empty($flash)): ?>
  <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> py-2 fs-sm"><?= htmlspecialchars($flash['text']) ?></div>
<?php endif; ?>
```

Set a success flash when the `INSERT IGNORE` reports `rowCount() >= 1`, and a neutral
info flash when it reports `0` (already assigned).

**D4. Replace the ambiguous select + Assign + Done flow** with one-click assignment:
each available lecturer becomes a row with their own `Assign` button, so there is no
"select then forget to press Assign" trap. The footer button becomes **Close**
(`data-bs-dismiss="modal"`), which is clearly not a save action.

```php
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
```

**D5. Remove dead code:** the unused `$assigned` block (lines 91-96) and the empty
`<tr class="d-none" id="lecturerRow...">` (line 135).

**D6. Keep the table column** as `Lecturer(s)`; no change to the query at lines 79-89.

### E. Database

No migration. Verification only (run once during implementation):

```sql
SHOW COLUMNS FROM users LIKE 'profile_image';
SELECT user_id, full_name, phone, profile_image FROM users;
SELECT cl.course_id, u.full_name
FROM course_lecturers cl
JOIN lecturers l ON l.lecturer_id = cl.lecturer_id
JOIN users u ON u.user_id = l.user_id;
```

---

## Validation

Run against `localhost:8000` (PHP built-in server from the project root).

1. **Phone persists and displays**
   - Log in as admin → Profile → Edit Profile → set Phone → Save.
   - Profile page shows the number (not `—`).
   - Reopen Edit Profile → the phone box is pre-filled.
   - Repeat for a lecturer and a student account.
2. **Photo persists and displays**
   - Upload a JPG/PNG under 2 MB → Save → avatar shows on the Profile page and in the
     topbar after re-login.
   - Confirm the file lands in `assets/uploads/profiles/` (not outside the project).
3. **Edit Profile is reachable everywhere**
   - From Dashboard, Users, Courses, Announcements: open the topbar dropdown →
     `Edit Profile` → the correct role page loads.
4. **Lecturer assignment reflects in the table**
   - Admin → Courses → person-plus icon → **Assign** a lecturer.
   - Success alert appears; the modal now lists them under **Assigned**.
   - `Lecturer(s)` column shows the name instead of `-`.
   - Reload the page → the name is still there (proves it is persisted).
   - Unassign (×) → column returns to `-`; reload confirms.
   - Log in as that lecturer → **My Courses** lists the course.
5. **Status switching still works** — set a user inactive → they can no longer log in
   ("This account is not active").
6. **No PHP warnings/notices** on any of the touched pages.

---

## Risks / notes

- `refresh_current_user()` adds one `SELECT` per profile-page view. Acceptable.
- `profile_image` stores a web-root-absolute path (`/assets/uploads/...`). This matches
  the rest of the app's absolute links, but would break if the app were served from a
  subfolder. Pre-existing behaviour; not changed here.
- Assigning an inactive lecturer is allowed by the UI (button disabled, row visible). If
  the requirement is to block it server-side too, add a status check in the `assign`
  branch — flagged as an open decision, not implemented.