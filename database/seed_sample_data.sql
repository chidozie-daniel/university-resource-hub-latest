-- ============================================================
-- UniHub sample data
-- ------------------------------------------------------------
-- Adds:        2 lecturers, 7 students
-- Tops up:     every other table to at least 5 rows
-- Already ok:  departments (5), programs (34)
--
-- All seeded accounts share the password:  Password123!
--
-- Rows are resolved through natural keys (email, course_code,
-- employee_number), so this file does not depend on AUTO_INCREMENT
-- values and can be re-run safely: entity rows use INSERT IGNORE
-- (unique keys) and content rows are guarded by NOT EXISTS.
-- ============================================================

SET @pw = '$2y$12$VR7PEkAfGjOv2VASAVEpie6EItzRIwQfvqdXyM70YVtUUmGuiXPiC';
SET @dept_it = 2;

-- ------------------------------------------------------------
-- 1. Users: 2 lecturers + 7 students
-- ------------------------------------------------------------
INSERT IGNORE INTO users (full_name, email, password_hash, phone, role, status) VALUES
('Miriam Achieng',  'miriam.achieng@uni.edu',  @pw, '+254700000301', 'lecturer', 'active'),
('Peter Njoroge',   'peter.njoroge@uni.edu',   @pw, '+254700000302', 'lecturer', 'active'),
('Alice Wanjiku',   'alice.wanjiku@uni.edu',   @pw, '+254700000401', 'student',  'active'),
('Brian Otieno',    'brian.otieno@uni.edu',    @pw, '+254700000402', 'student',  'active'),
('Cynthia Moraa',   'cynthia.moraa@uni.edu',   @pw, '+254700000403', 'student',  'active'),
('Dennis Kariuki',  'dennis.kariuki@uni.edu',  @pw, '+254700000404', 'student',  'active'),
('Esther Nasimiyu', 'esther.nasimiyu@uni.edu', @pw, '+254700000405', 'student',  'active'),
('Felix Mwangi',    'felix.mwangi@uni.edu',    @pw, '+254700000406', 'student',  'active'),
('Grace Akinyi',    'grace.akinyi@uni.edu',    @pw, '+254700000407', 'student',  'active');

-- ------------------------------------------------------------
-- 2. Lecturer profiles
-- ------------------------------------------------------------
INSERT IGNORE INTO lecturers (user_id, employee_number, department_id, specialization)
SELECT u.user_id, s.emp, @dept_it, s.spec
FROM (
          SELECT 'miriam.achieng@uni.edu' AS email, 'EMP0007' AS emp, 'Mobile Application Development' AS spec
UNION ALL SELECT 'peter.njoroge@uni.edu',  'EMP0008', 'Database Systems'
) s
JOIN users u ON u.email = s.email;

-- ------------------------------------------------------------
-- 3. Student profiles
-- ------------------------------------------------------------
INSERT IGNORE INTO students (user_id, registration_number, program_id, semester, year_level)
SELECT u.user_id, s.reg_no, p.program_id, s.sem, s.yr
FROM (
          SELECT 'alice.wanjiku@uni.edu'   AS email, 'REG0009' AS reg_no, 'Computer Science and Engineering' AS prog, 3 AS sem, 2 AS yr
UNION ALL SELECT 'brian.otieno@uni.edu',    'REG0010', 'Information Technology', 3, 2
UNION ALL SELECT 'cynthia.moraa@uni.edu',   'REG0011', 'Computer Science and Engineering (AI & ML)', 3, 2
UNION ALL SELECT 'dennis.kariuki@uni.edu',  'REG0012', 'Computer Science and Engineering', 1, 1
UNION ALL SELECT 'esther.nasimiyu@uni.edu', 'REG0013', 'Computer Science and Engineering', 1, 1
UNION ALL SELECT 'felix.mwangi@uni.edu',    'REG0014', 'Artificial Intelligence and Data Science', 1, 1
UNION ALL SELECT 'grace.akinyi@uni.edu',    'REG0015', 'Information Technology', 1, 1
) s
JOIN users u ON u.email = s.email
JOIN programs p ON p.department_id = @dept_it AND p.program_name = s.prog;

-- ------------------------------------------------------------
-- 4. Courses (2 exist, 3 more here -> 5 total)
-- ------------------------------------------------------------
INSERT IGNORE INTO courses (department_id, course_code, course_name, description, credit_hours, semester, academic_year, status) VALUES
(@dept_it, 'CE301', 'Database Management Systems', 'Relational modelling, normalisation, SQL and transactions.', 4, 1, '2026/2027', 'active'),
(@dept_it, 'CE305', 'Data Structures and Algorithms', 'Lists, trees, graphs, sorting and complexity analysis.',      4, 1, '2026/2027', 'active'),
(@dept_it, 'CE410', 'Web Application Security', 'OWASP risks, secure coding in PHP and session hardening.',           3, 2, '2026/2027', 'active');

-- ------------------------------------------------------------
-- 5. Lecturer assignments (2 exist -> 6 total)
-- ------------------------------------------------------------
INSERT IGNORE INTO course_lecturers (course_id, lecturer_id)
SELECT c.course_id, l.lecturer_id
FROM (
          SELECT 'CE301' AS code, 'EMP0007' AS emp
UNION ALL SELECT 'CE305', 'EMP0008'
UNION ALL SELECT 'CE410', 'EMP0002'
UNION ALL SELECT 'CE417', 'EMP0003'
UNION ALL SELECT 'CE417', 'EMP0007'
) m
JOIN courses c ON c.course_code = m.code
JOIN lecturers l ON l.employee_number = m.emp;

-- ------------------------------------------------------------
-- 6. Enrollments (3 exist -> 15 total)
-- ------------------------------------------------------------
INSERT IGNORE INTO enrollments (student_id, course_id, enrollment_date, semester, academic_year, status)
SELECT st.student_id, c.course_id, '2026-09-14', c.semester, '2026/2027', 'enrolled'
FROM (
          SELECT 'alice.wanjiku@uni.edu'   AS email, 'CE301' AS code
UNION ALL SELECT 'alice.wanjiku@uni.edu',   'CE305'
UNION ALL SELECT 'alice.wanjiku@uni.edu',   'CE410'
UNION ALL SELECT 'brian.otieno@uni.edu',    'CE301'
UNION ALL SELECT 'brian.otieno@uni.edu',    'CE305'
UNION ALL SELECT 'cynthia.moraa@uni.edu',   'CE301'
UNION ALL SELECT 'cynthia.moraa@uni.edu',   'CE410'
UNION ALL SELECT 'dennis.kariuki@uni.edu',  'CE301'
UNION ALL SELECT 'dennis.kariuki@uni.edu',  'CE305'
UNION ALL SELECT 'esther.nasimiyu@uni.edu', 'CE301'
UNION ALL SELECT 'felix.mwangi@uni.edu',    'CE301'
UNION ALL SELECT 'grace.akinyi@uni.edu',    'CE301'
) e
JOIN users u ON u.email = e.email
JOIN students st ON st.user_id = u.user_id
JOIN courses c ON c.course_code = e.code;

-- ------------------------------------------------------------
-- 7. Class sessions
-- ------------------------------------------------------------
INSERT INTO class_sessions (course_id, lecturer_id, day_of_week, start_time, end_time, room)
SELECT c.course_id, l.lecturer_id, s.dow, s.st, s.et, s.room
FROM (
          SELECT 'CE301' AS code, 'EMP0007' AS emp, 'Monday'    AS dow, '08:00:00' AS st, '10:00:00' AS et, 'Lab 3'  AS room
UNION ALL SELECT 'CE301', 'EMP0007', 'Wednesday', '08:00:00', '10:00:00', 'Lab 3'
UNION ALL SELECT 'CE305', 'EMP0008', 'Tuesday',   '10:00:00', '12:00:00', 'Room B12'
UNION ALL SELECT 'CE305', 'EMP0008', 'Thursday',  '10:00:00', '12:00:00', 'Room B12'
UNION ALL SELECT 'CE410', 'EMP0002', 'Friday',    '14:00:00', '16:00:00', 'Room C04'
UNION ALL SELECT 'CE417', 'EMP0003', 'Monday',    '14:00:00', '16:00:00', 'Room A01'
) s
JOIN courses c ON c.course_code = s.code
JOIN lecturers l ON l.employee_number = s.emp
WHERE NOT EXISTS (
    SELECT 1 FROM class_sessions x
    WHERE x.course_id = c.course_id AND x.day_of_week = s.dow AND x.start_time = s.st
);

-- ------------------------------------------------------------
-- 8. Attendance
-- ------------------------------------------------------------
INSERT INTO attendance (student_id, course_id, session_id, attendance_date, status)
SELECT st.student_id, c.course_id, cs.session_id, a.att_date, a.status
FROM (
          SELECT 'alice.wanjiku@uni.edu'   AS email, 'CE301' AS code, 'Monday'    AS dow, '2026-09-14' AS att_date, 'present' AS status
UNION ALL SELECT 'alice.wanjiku@uni.edu',   'CE301', 'Wednesday', '2026-09-16', 'late'
UNION ALL SELECT 'brian.otieno@uni.edu',    'CE301', 'Monday',    '2026-09-14', 'present'
UNION ALL SELECT 'brian.otieno@uni.edu',    'CE301', 'Wednesday', '2026-09-16', 'absent'
UNION ALL SELECT 'cynthia.moraa@uni.edu',   'CE301', 'Monday',    '2026-09-14', 'present'
UNION ALL SELECT 'cynthia.moraa@uni.edu',   'CE301', 'Wednesday', '2026-09-16', 'present'
UNION ALL SELECT 'dennis.kariuki@uni.edu',  'CE301', 'Monday',    '2026-09-14', 'absent'
UNION ALL SELECT 'dennis.kariuki@uni.edu',  'CE301', 'Wednesday', '2026-09-16', 'present'
UNION ALL SELECT 'esther.nasimiyu@uni.edu', 'CE301', 'Monday',    '2026-09-14', 'present'
UNION ALL SELECT 'esther.nasimiyu@uni.edu', 'CE301', 'Wednesday', '2026-09-16', 'late'
) a
JOIN users u ON u.email = a.email
JOIN students st ON st.user_id = u.user_id
JOIN courses c ON c.course_code = a.code
JOIN class_sessions cs ON cs.course_id = c.course_id AND cs.day_of_week = a.dow
WHERE NOT EXISTS (
    SELECT 1 FROM attendance x
    WHERE x.student_id = st.student_id AND x.session_id = cs.session_id AND x.attendance_date = a.att_date
);

-- ------------------------------------------------------------
-- 9. Assignments (1 exists -> 5 total)
-- ------------------------------------------------------------
INSERT INTO assignments (course_id, lecturer_id, title, description, due_date, total_marks)
SELECT c.course_id, l.lecturer_id, a.title, a.descr, a.due, a.marks
FROM (
          SELECT 'CE301' AS code, 'EMP0007' AS emp, 'Database Normalization Report' AS title, 'Normalize the given schema to 3NF and justify every step.' AS descr, '2026-12-10 23:59:00' AS due, 100 AS marks
UNION ALL SELECT 'CE301', 'EMP0007', 'SQL Query Lab', 'Write the ten required queries against the sample database.', '2026-12-01 23:59:00', 50
UNION ALL SELECT 'CE305', 'EMP0008', 'Graph Traversal Implementation', 'Implement BFS and DFS and compare their complexity.', '2026-12-05 23:59:00', 100
UNION ALL SELECT 'CE410', 'EMP0002', 'Secure Login Review', 'Audit the provided login form and list every vulnerability.', '2026-12-15 23:59:00', 50
) a
JOIN courses c ON c.course_code = a.code
JOIN lecturers l ON l.employee_number = a.emp
WHERE NOT EXISTS (
    SELECT 1 FROM assignments x WHERE x.course_id = c.course_id AND x.title = a.title
);

-- ------------------------------------------------------------
-- 10. Submissions
-- ------------------------------------------------------------
INSERT INTO submissions (assignment_id, student_id, file_path, submitted_at, marks, feedback, status)
SELECT a.assignment_id, st.student_id, s.file_path, s.submitted_at, s.marks, s.feedback, s.status
FROM (
          SELECT 'Database Normalization Report' AS title, 'alice.wanjiku@uni.edu'   AS email, 'uploads/submissions/alice-normalization.pdf'  AS file_path, '2026-12-08 18:20:00' AS submitted_at, 85 AS marks, 'Clear justification of each normal form.' AS feedback, 'graded' AS status
UNION ALL SELECT 'Database Normalization Report', 'brian.otieno@uni.edu',    'uploads/submissions/brian-normalization.pdf', '2026-12-10 21:05:00', NULL, NULL, 'submitted'
UNION ALL SELECT 'Database Normalization Report', 'cynthia.moraa@uni.edu',   'uploads/submissions/cynthia-normalization.pdf', '2026-12-09 11:40:00', 78, 'Good work, tighten the 3NF proof.', 'graded'
UNION ALL SELECT 'SQL Query Lab',                 'alice.wanjiku@uni.edu',   'uploads/submissions/alice-sql-lab.sql', '2026-12-02 08:15:00', NULL, NULL, 'late'
UNION ALL SELECT 'Graph Traversal Implementation', 'dennis.kariuki@uni.edu', 'uploads/submissions/dennis-graphs.zip', '2026-12-04 16:00:00', 91, 'Excellent complexity analysis.', 'graded'
) s
JOIN assignments a ON a.title = s.title
JOIN users u ON u.email = s.email
JOIN students st ON st.user_id = u.user_id
WHERE NOT EXISTS (
    SELECT 1 FROM submissions x WHERE x.assignment_id = a.assignment_id AND x.student_id = st.student_id
);

-- ------------------------------------------------------------
-- 11. Quizzes (1 exists -> 5 total)
-- ------------------------------------------------------------
INSERT INTO quizzes (course_id, lecturer_id, title, description, duration_minutes, total_marks, start_date, end_date)
SELECT c.course_id, l.lecturer_id, q.title, q.descr, q.duration, q.marks, q.start_date, q.end_date
FROM (
          SELECT 'CE301' AS code, 'EMP0007' AS emp, 'SQL Fundamentals Quiz' AS title, 'Covers SELECT, joins, keys and normal forms.' AS descr, 30 AS duration, 20 AS marks, '2026-11-20 08:00:00' AS start_date, '2026-11-27 20:00:00' AS end_date
UNION ALL SELECT 'CE305', 'EMP0008', 'Complexity Analysis Quiz', 'Big-O notation and recurrence relations.', 20, 20, '2026-11-23 08:00:00', '2026-11-30 20:00:00'
UNION ALL SELECT 'CE410', 'EMP0002', 'OWASP Top 10 Quiz', 'Identify the ten most common web risks.', 15, 10, '2026-11-25 08:00:00', '2026-12-02 20:00:00'
UNION ALL SELECT 'CE417', 'EMP0003', 'Flutter Widgets Quiz', 'Stateless vs stateful widgets and layout.', 15, 10, '2026-11-26 08:00:00', '2026-12-03 20:00:00'
) q
JOIN courses c ON c.course_code = q.code
JOIN lecturers l ON l.employee_number = q.emp
WHERE NOT EXISTS (
    SELECT 1 FROM quizzes x WHERE x.course_id = c.course_id AND x.title = q.title
);

-- ------------------------------------------------------------
-- 12. Quiz questions (5, on "SQL Fundamentals Quiz")
-- ------------------------------------------------------------
INSERT INTO quiz_questions (quiz_id, question_text, question_type, marks, question_order, correct_answer)
SELECT q.quiz_id, s.qtext, s.qtype, 4, s.qorder, s.correct
FROM (
          SELECT 'Which SQL clause filters rows returned by a query?'   AS qtext, 'multiple_choice' AS qtype, 1 AS qorder, 'WHERE' AS correct
UNION ALL SELECT 'What does a primary key enforce?',                  'multiple_choice', 2, 'Uniqueness and non-null values'
UNION ALL SELECT 'Which normal form removes partial dependencies?',   'multiple_choice', 3, 'Second Normal Form (2NF)'
UNION ALL SELECT 'Which statement adds new rows to a table?',         'multiple_choice', 4, 'INSERT'
UNION ALL SELECT 'Explain the difference between INNER JOIN and LEFT JOIN.', 'short_answer', 5, 'INNER JOIN returns only matching rows from both tables, while LEFT JOIN returns every row from the left table plus matches from the right, or NULL where there is none.'
) s
JOIN quizzes q ON q.title = 'SQL Fundamentals Quiz'
WHERE NOT EXISTS (
    SELECT 1 FROM quiz_questions x WHERE x.quiz_id = q.quiz_id AND x.question_text = s.qtext
);

-- ------------------------------------------------------------
-- 13. Quiz options (4 choices per multiple-choice question)
-- ------------------------------------------------------------
INSERT INTO quiz_options (question_id, option_text, is_correct)
SELECT qq.question_id, o.opt, o.ok
FROM (
          SELECT 'Which SQL clause filters rows returned by a query?' AS qtext, 'WHERE' AS opt, 1 AS ok
UNION ALL SELECT 'Which SQL clause filters rows returned by a query?', 'HAVING', 0
UNION ALL SELECT 'Which SQL clause filters rows returned by a query?', 'GROUP BY', 0
UNION ALL SELECT 'Which SQL clause filters rows returned by a query?', 'ORDER BY', 0

UNION ALL SELECT 'What does a primary key enforce?', 'Uniqueness and non-null values', 1
UNION ALL SELECT 'What does a primary key enforce?', 'Only uniqueness', 0
UNION ALL SELECT 'What does a primary key enforce?', 'Only referencing other tables', 0
UNION ALL SELECT 'What does a primary key enforce?', 'Nothing beyond an index', 0

UNION ALL SELECT 'Which normal form removes partial dependencies?', 'Second Normal Form (2NF)', 1
UNION ALL SELECT 'Which normal form removes partial dependencies?', 'First Normal Form (1NF)', 0
UNION ALL SELECT 'Which normal form removes partial dependencies?', 'Third Normal Form (3NF)', 0
UNION ALL SELECT 'Which normal form removes partial dependencies?', 'Boyce-Codd Normal Form (BCNF)', 0

UNION ALL SELECT 'Which statement adds new rows to a table?', 'INSERT', 1
UNION ALL SELECT 'Which statement adds new rows to a table?', 'UPDATE', 0
UNION ALL SELECT 'Which statement adds new rows to a table?', 'ALTER', 0
UNION ALL SELECT 'Which statement adds new rows to a table?', 'CREATE', 0
) o
JOIN quiz_questions qq ON qq.question_text = o.qtext
WHERE NOT EXISTS (
    SELECT 1 FROM quiz_options x WHERE x.question_id = qq.question_id AND x.option_text = o.opt
);

-- ------------------------------------------------------------
-- 14. Quiz attempts (5)
-- ------------------------------------------------------------
INSERT INTO quiz_attempts (quiz_id, student_id, start_time, end_time, score, status)
SELECT z.quiz_id, st.student_id, t.started, t.ended, t.score, 'graded'
FROM (
          SELECT 'alice.wanjiku@uni.edu'   AS email, '2026-11-20 09:00:00' AS started, '2026-11-20 09:22:00' AS ended, 20 AS score
UNION ALL SELECT 'brian.otieno@uni.edu',    '2026-11-21 09:05:00', '2026-11-21 09:25:00', 16
UNION ALL SELECT 'cynthia.moraa@uni.edu',   '2026-11-21 11:00:00', '2026-11-21 11:24:00', 16
UNION ALL SELECT 'dennis.kariuki@uni.edu',  '2026-11-22 10:30:00', '2026-11-22 10:58:00', 12
UNION ALL SELECT 'esther.nasimiyu@uni.edu', '2026-11-22 14:00:00', '2026-11-22 14:20:00', 8
) t
JOIN users u ON u.email = t.email
JOIN students st ON st.user_id = u.user_id
JOIN quizzes z ON z.title = 'SQL Fundamentals Quiz'
WHERE NOT EXISTS (
    SELECT 1 FROM quiz_attempts x WHERE x.quiz_id = z.quiz_id AND x.student_id = st.student_id
);

-- ------------------------------------------------------------
-- 15. Quiz answers (5, all questions of Alice's attempt)
-- ------------------------------------------------------------
SET @sql_quiz = (SELECT quiz_id FROM quizzes WHERE title = 'SQL Fundamentals Quiz');
SET @alice_attempt = (
    SELECT a.attempt_id
    FROM quiz_attempts a
    JOIN students st ON st.student_id = a.student_id
    JOIN users u ON u.user_id = st.user_id
    WHERE a.quiz_id = @sql_quiz AND u.email = 'alice.wanjiku@uni.edu'
    ORDER BY a.attempt_id LIMIT 1
);

INSERT INTO quiz_answers (attempt_id, question_id, selected_option_id, answer_text, is_correct)
SELECT @alice_attempt, q.question_id,
       (SELECT o.option_id FROM quiz_options o WHERE o.question_id = q.question_id AND o.is_correct = 1 LIMIT 1),
       CASE WHEN q.question_type = 'short_answer'
            THEN 'INNER JOIN returns only matching rows, LEFT JOIN keeps all left-table rows.'
       END,
       1
FROM quiz_questions q
WHERE q.quiz_id = @sql_quiz
  AND NOT EXISTS (
      SELECT 1 FROM quiz_answers x WHERE x.attempt_id = @alice_attempt AND x.question_id = q.question_id
  );

-- ------------------------------------------------------------
-- 16. Grades
-- ------------------------------------------------------------
INSERT INTO grades (student_id, course_id, assessment_name, marks, total_marks, grade, semester, academic_year)
SELECT st.student_id, c.course_id, g.assessment_name, g.marks, g.total_marks, g.grade, c.semester, '2026/2027'
FROM (
          SELECT 'alice.wanjiku@uni.edu'   AS email, 'CE301' AS code, 'Database Normalization Report' AS assessment_name, 85 AS marks, 100 AS total_marks, 'A' AS grade
UNION ALL SELECT 'brian.otieno@uni.edu',    'CE301', 'Database Normalization Report', 62, 100, 'C'
UNION ALL SELECT 'cynthia.moraa@uni.edu',   'CE301', 'Database Normalization Report', 78, 100, 'B'
UNION ALL SELECT 'dennis.kariuki@uni.edu',  'CE305', 'Graph Traversal Implementation', 91, 100, 'A'
UNION ALL SELECT 'esther.nasimiyu@uni.edu', 'CE301', 'SQL Query Lab', 35, 50, 'B'
) g
JOIN users u ON u.email = g.email
JOIN students st ON st.user_id = u.user_id
JOIN courses c ON c.course_code = g.code
WHERE NOT EXISTS (
    SELECT 1 FROM grades x
    WHERE x.student_id = st.student_id AND x.course_id = c.course_id AND x.assessment_name = g.assessment_name
);

-- ------------------------------------------------------------
-- 17. Announcements
-- ------------------------------------------------------------
INSERT INTO announcements (created_by, title, content, target_audience, course_id, department_id, status, priority)
SELECT u.user_id, a.title, a.content, a.audience, c.course_id, a.dept, a.status, a.priority
FROM (
          SELECT 'admin@uni.edu'           AS email, 'Semester 1 timetable published' AS title, 'The Semester 1 timetable is available on the notice board and in each course page.' AS content, 'all' AS audience, NULL AS code, NULL AS dept, 'published' AS status, 1 AS priority
UNION ALL SELECT 'miriam.achieng@uni.edu', 'CE301 lab moved to Lab 3',      'This week''s CE301 practical moves to Lab 3 at 08:00.', 'course', 'CE301', NULL, 'published', 0
UNION ALL SELECT 'peter.njoroge@uni.edu',  'CE305 extra consultation',      'Consultation hours added on Thursday 13:00 - 15:00 in Room B12.', 'course', 'CE305', NULL, 'published', 0
UNION ALL SELECT 'admin@uni.edu',          'Examination guidelines',        'Read the examination guidelines before the end of the semester.', 'students', NULL, NULL, 'published', 1
UNION ALL SELECT 'ethanshalom@gmail.com',  'CE417 project groups',          'Draft: project groups for CE417 will be posted next week.', 'course', 'CE417', NULL, 'draft', 0
) a
JOIN users u ON u.email = a.email
LEFT JOIN courses c ON c.course_code = a.code
WHERE NOT EXISTS (
    SELECT 1 FROM announcements x WHERE x.title = a.title
);

-- ------------------------------------------------------------
-- 18. Learning modules (2 exist -> 5 total)
-- ------------------------------------------------------------
INSERT INTO learning_modules (course_id, title, description, order_number)
SELECT c.course_id, m.title, m.descr, m.ord
FROM (
          SELECT 'CE301' AS code, 'The relational model' AS title, 'Tables, rows, keys and referential integrity.' AS descr, 1 AS ord
UNION ALL SELECT 'CE301', 'Normalisation', 'From unnormalised tables to 3NF with worked examples.', 2
UNION ALL SELECT 'CE301', 'Joins and subqueries', 'INNER, LEFT, RIGHT joins plus correlated subqueries.', 3
) m
JOIN courses c ON c.course_code = m.code
WHERE NOT EXISTS (
    SELECT 1 FROM learning_modules x WHERE x.course_id = c.course_id AND x.title = m.title
);

-- ------------------------------------------------------------
-- 19. Learning resources
-- ------------------------------------------------------------
SET @mod_relational = (SELECT module_id FROM learning_modules WHERE title = 'The relational model' LIMIT 1);
SET @mod_normal     = (SELECT module_id FROM learning_modules WHERE title = 'Normalisation' LIMIT 1);
SET @mod_joins      = (SELECT module_id FROM learning_modules WHERE title = 'Joins and subqueries' LIMIT 1);

INSERT INTO learning_resources (module_id, uploaded_by, title, description, resource_type, file_name, file_path, external_url)
SELECT r.module_id, l.lecturer_id, r.title, r.descr, r.rtype, r.fname, r.fpath, r.url
FROM (
          SELECT @mod_relational AS module_id, 'miriam.achieng@uni.edu' AS email, 'Relational model slides' AS title, 'Lecture slides for week 1.' AS descr, 'presentation' AS rtype, 'relational-model.pdf' AS fname, 'uploads/resources/relational-model.pdf' AS fpath, NULL AS url
UNION ALL SELECT @mod_normal,     'miriam.achieng@uni.edu', 'Normalisation worked examples', 'Step by step 1NF to 3NF walkthrough.', 'document', 'normalisation-examples.docx', 'uploads/resources/normalisation-examples.docx', NULL
UNION ALL SELECT @mod_normal,     'miriam.achieng@uni.edu', 'Normal forms cheat sheet', 'One page summary of 1NF, 2NF, 3NF and BCNF.', 'pdf', 'normal-forms-cheatsheet.pdf', 'uploads/resources/normal-forms-cheatsheet.pdf', NULL
UNION ALL SELECT @mod_joins,      'peter.njoroge@uni.edu', 'SQL joins video', 'Recorded walkthrough of every join type.', 'video', NULL, NULL, 'https://www.youtube.com/watch?v=9Pzj7Aj25lw'
UNION ALL SELECT @mod_joins,      'miriam.achieng@uni.edu', 'MySQL 8 reference manual', 'Official reference for SQL syntax.', 'link', NULL, NULL, 'https://dev.mysql.com/doc/refman/8.0/en/'
) r
JOIN users u ON u.email = r.email
JOIN lecturers l ON l.user_id = u.user_id
WHERE NOT EXISTS (
    SELECT 1 FROM learning_resources x WHERE x.module_id = r.module_id AND x.title = r.title
);

-- ------------------------------------------------------------
-- 20. Learning progress
-- ------------------------------------------------------------
INSERT INTO learning_progress (student_id, course_id, completion_percentage, completed_modules, completed_resources, last_accessed)
SELECT st.student_id, c.course_id, p.pct, p.mods, p.res, p.accessed
FROM (
          SELECT 'alice.wanjiku@uni.edu'   AS email, 'CE301' AS code, 66.67 AS pct, 2 AS mods, 3 AS res, '2026-11-25 20:10:00' AS accessed
UNION ALL SELECT 'brian.otieno@uni.edu',    'CE301', 33.33, 1, 2, '2026-11-24 19:05:00'
UNION ALL SELECT 'cynthia.moraa@uni.edu',   'CE301', 100.00, 3, 5, '2026-11-26 08:40:00'
UNION ALL SELECT 'dennis.kariuki@uni.edu',  'CE305', 25.00, 1, 1, '2026-11-23 17:15:00'
UNION ALL SELECT 'esther.nasimiyu@uni.edu', 'CE301', 0.00, 0, 0, '2026-11-22 12:00:00'
) p
JOIN users u ON u.email = p.email
JOIN students st ON st.user_id = u.user_id
JOIN courses c ON c.course_code = p.code
WHERE NOT EXISTS (
    SELECT 1 FROM learning_progress x WHERE x.student_id = st.student_id AND x.course_id = c.course_id
);

-- ------------------------------------------------------------
-- 21. Student profiles
-- ------------------------------------------------------------
INSERT INTO student_profiles (student_id, date_of_birth, address, emergency_contact)
SELECT st.student_id, p.dob, p.address, p.contact
FROM (
          SELECT 'alice.wanjiku@uni.edu'   AS email, '2004-03-11' AS dob, '12 Ngong Road, Nairobi' AS address, 'Mary Wanjiku +254711000401' AS contact
UNION ALL SELECT 'brian.otieno@uni.edu',    '2003-07-24', '48 Jogoo Road, Nairobi', 'Paul Otieno +254711000402'
UNION ALL SELECT 'cynthia.moraa@uni.edu',   '2004-11-02', '7 Kisii Town, Kisii', 'Jane Moraa +254711000403'
UNION ALL SELECT 'dennis.kariuki@uni.edu',  '2005-01-19', '31 Thika Road, Nairobi', 'Anne Kariuki +254711000404'
UNION ALL SELECT 'esther.nasimiyu@uni.edu', '2005-06-30', '9 Bungoma Town, Bungoma', 'Ruth Nasimiyu +254711000405'
) p
JOIN users u ON u.email = p.email
JOIN students st ON st.user_id = u.user_id
WHERE NOT EXISTS (
    SELECT 1 FROM student_profiles x WHERE x.student_id = st.student_id
);

-- ============================================================
-- Done. Seeded accounts (password: Password123!)
--   Lecturers: miriam.achieng@uni.edu, peter.njoroge@uni.edu
--   Students:  alice.wanjiku@uni.edu, brian.otieno@uni.edu,
--              cynthia.moraa@uni.edu, dennis.kariuki@uni.edu,
--              esther.nasimiyu@uni.edu, felix.mwangi@uni.edu,
--              grace.akinyi@uni.edu
-- ============================================================
