<?php
require_once __DIR__ . '/../db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// normalize base path to project root (not /teacher)
if (!isset($basePath)) {
    $basePath = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
    if ($basePath === '/' || $basePath === '\\') $basePath = '';
}

if (empty($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'teacher') {
    header('Location: ' . $basePath . '/?forbidden=1');
    exit;
}

$teacherId = (int)($_SESSION['user']['id'] ?? 0);

// summary metrics
$assignedClasses = $totalStudents = 0;
try {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM Classes WHERE main_teacher_id = ?');
    $stmt->execute([$teacherId]);
    $assignedClasses = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare('SELECT COUNT(DISTINCT e.user_id) FROM Classes c JOIN Enrollments e ON e.class_id = c.class_id WHERE c.main_teacher_id = ?');
    $stmt->execute([$teacherId]);
    $totalStudents = (int)$stmt->fetchColumn();
} catch (PDOException $e) {
    error_log('Teacher summary failed: ' . $e->getMessage());
}

// classes table
$classRows = [];
try {
    $stmt = $pdo->prepare("
        SELECT
            c.class_id,
            c.class_name,
            (SELECT COUNT(*) FROM Enrollments e WHERE e.class_id = c.class_id) AS student_count
        FROM Classes c
        WHERE c.main_teacher_id = ?
        ORDER BY c.class_name ASC
    ");
    $stmt->execute([$teacherId]);
    $classRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Teacher classes fetch failed: ' . $e->getMessage());
}

// assignments and quizzes
$assignments = $quizzes = [];
try {
    $stmt = $pdo->prepare("
        SELECT a.assignment_id, a.title, a.due_date, c.class_name
        FROM Assignments a
        JOIN Classes c ON c.class_id = a.class_id
        WHERE c.main_teacher_id = ?
        ORDER BY a.due_date IS NULL, a.due_date ASC, a.assignment_id DESC
        LIMIT 6
    ");
    $stmt->execute([$teacherId]);
    $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Teacher assignments fetch failed: ' . $e->getMessage());
}

try {
    $stmt = $pdo->prepare("
        SELECT q.quiz_id, q.title, q.due_date, c.class_name
        FROM Quizzes q
        JOIN Classes c ON c.class_id = q.class_id
        WHERE c.main_teacher_id = ?
        ORDER BY q.due_date IS NULL, q.due_date ASC, q.quiz_id DESC
        LIMIT 6
    ");
    $stmt->execute([$teacherId]);
    $quizzes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Teacher quizzes fetch failed: ' . $e->getMessage());
}

// learning materials
$materials = [];
try {
    $stmt = $pdo->prepare("
        SELECT m.material_id, m.title, m.material_type, m.upload_date, c.class_name
        FROM Learning_Materials m
        JOIN Classes c ON c.class_id = m.class_id
        WHERE c.main_teacher_id = ?
        ORDER BY m.material_id DESC
        LIMIT 6
    ");
    $stmt->execute([$teacherId]);
    $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Teacher materials fetch failed: ' . $e->getMessage());
}

// lessons
$lessons = [];
try {
    $stmt = $pdo->prepare("
        SELECT l.lesson_id, l.lesson_title, l.lesson_date, c.class_name
        FROM Lessons l
        JOIN Classes c ON c.class_id = l.class_id
        WHERE c.main_teacher_id = ?
        ORDER BY l.lesson_date IS NULL, l.lesson_date ASC, l.lesson_id DESC
        LIMIT 6
    ");
    $stmt->execute([$teacherId]);
    $lessons = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Teacher lessons fetch failed: ' . $e->getMessage());
}

// announcements authored by teacher or for their classes
$announcements = [];
try {
    $stmt = $pdo->prepare("
        SELECT a.announcement_id, a.announcement_text, a.post_date, c.class_name
        FROM Announcements a
        JOIN Classes c ON c.class_id = a.class_id
        WHERE c.main_teacher_id = ?
        ORDER BY a.announcement_id DESC
        LIMIT 6
    ");
    $stmt->execute([$teacherId]);
    $announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Teacher announcements fetch failed: ' . $e->getMessage());
}

$pageTitle = 'Teacher Dashboard';
include __DIR__ . '/layout/header.php';
include __DIR__ . '/layout/sidebar.php';
?>
    <main>
        <div style="display:flex; justify-content:space-between; align-items:center; margin:0 0 12px;">
            <div>
                <p class="muted" style="margin:0; letter-spacing:0.3px;">Welcome back</p>
                <h1 style="margin:0; font-size:28px; color:#0f172a;">Teacher Dashboard</h1>
            </div>
            <div style="display:flex; gap:10px;">
                <a class="button" href="<?php echo htmlspecialchars($basePath . '/teacher/assignments.php'); ?>">New Assignment</a>
                <a class="button" href="<?php echo htmlspecialchars($basePath . '/teacher/quizzes.php'); ?>">New Quiz</a>
            </div>
        </div>

        <div class="grid cards-3">
            <div class="card" style="background:linear-gradient(135deg,#4f46e5,#0ea5e9); color:#fff;">
                <p class="muted" style="color:#e0e7ff;">Assigned classes</p>
                <h2><?php echo htmlspecialchars($assignedClasses); ?></h2>
            </div>
            <div class="card" style="background:#fff; border:1px solid #e5e7eb;">
                <p class="muted">Total students</p>
                <h2><?php echo htmlspecialchars($totalStudents); ?></h2>
            </div>
        </div>

        <div class="section card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                <h2 style="margin:0;">My Classes</h2>
            </div>
            <?php if (!empty($classRows)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Class Name</th>
                            <th>Total Students</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($classRows as $row): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['class_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['student_count']); ?></td>
                                <td>
                                    <a class="button" style="background:#0ea5e9;" href="<?php echo htmlspecialchars($basePath . '/teacher/class-manage.php?class_id=' . urlencode($row['class_id'])); ?>">Manage</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="muted">No classes assigned yet.</p>
            <?php endif; ?>
        </div>

        <div class="section two-col">
            <div class="card">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                    <h3 style="margin:0;">Assignments</h3>
                    <a class="button" href="<?php echo htmlspecialchars($basePath . '/teacher/assignments.php'); ?>">Create</a>
                </div>
                <?php if (!empty($assignments)): ?>
                    <?php foreach ($assignments as $a): ?>
                        <div class="list-item" style="display:flex; align-items:center; justify-content:space-between; gap:10px;">
                            <div>
                                <div><strong><?php echo htmlspecialchars($a['title']); ?></strong> <span class="muted">- <?php echo htmlspecialchars($a['class_name']); ?></span></div>
                                <?php if (!empty($a['due_date'])): ?>
                                    <div class="muted">Due: <?php echo htmlspecialchars($a['due_date']); ?></div>
                                <?php endif; ?>
                            </div>
                            <div style="display:flex; gap:8px;">
                                <a class="button" href="<?php echo htmlspecialchars($basePath . '/teacher/assignments.php?edit=' . urlencode($a['assignment_id'])); ?>">Edit / Grade</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="muted">No assignments yet.</p>
                <?php endif; ?>
            </div>

            <div class="card">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                    <h3 style="margin:0;">Quizzes</h3>
                    <a class="button" href="<?php echo htmlspecialchars($basePath . '/teacher/quizzes.php'); ?>">Create</a>
                </div>
                <?php if (!empty($quizzes)): ?>
                    <?php foreach ($quizzes as $q): ?>
                        <div class="list-item" style="display:flex; align-items:center; justify-content:space-between; gap:10px;">
                            <div>
                                <div><strong><?php echo htmlspecialchars($q['title']); ?></strong> <span class="muted">- <?php echo htmlspecialchars($q['class_name']); ?></span></div>
                                <?php if (!empty($q['due_date'])): ?>
                                    <div class="muted">Due: <?php echo htmlspecialchars($q['due_date']); ?></div>
                                <?php endif; ?>
                            </div>
                            <div style="display:flex; gap:8px;">
                                <a class="button" href="<?php echo htmlspecialchars($basePath . '/teacher/quizzes.php?manage=' . urlencode($q['quiz_id'])); ?>">Edit</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="muted">No quizzes yet.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="section two-col">
            <div class="card">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                    <h3 style="margin:0;">Learning Materials</h3>
                    <a class="button" href="<?php echo htmlspecialchars($basePath . '/teacher/materials.php'); ?>">Upload</a>
                </div>
                <?php if (!empty($materials)): ?>
                    <?php foreach ($materials as $m): ?>
                        <div class="list-item">
                            <div><strong><?php echo htmlspecialchars($m['title']); ?></strong> <span class="pill pill-blue"><?php echo htmlspecialchars($m['material_type']); ?></span></div>
                            <div class="muted"><?php echo htmlspecialchars($m['class_name']); ?> - Uploaded <?php echo htmlspecialchars($m['upload_date']); ?></div>
                            <div style="margin-top:6px;">
                                <a class="button" href="<?php echo htmlspecialchars($basePath . '/teacher/materials.php?edit=' . urlencode($m['material_id'])); ?>">Edit</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="muted">No materials uploaded yet.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="section two-col">
            <div class="card">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                    <h3 style="margin:0;">Lessons</h3>
                    <a class="button" href="<?php echo htmlspecialchars($basePath . '/teacher/lessons.php'); ?>">Create</a>
                </div>
                <?php if (!empty($lessons)): ?>
                    <?php foreach ($lessons as $l): ?>
                        <div class="list-item" style="display:flex; align-items:center; justify-content:space-between; gap:10px;">
                            <div>
                                <div><strong><?php echo htmlspecialchars($l['lesson_title']); ?></strong> <span class="muted">- <?php echo htmlspecialchars($l['class_name']); ?></span></div>
                                <?php if (!empty($l['lesson_date'])): ?>
                                    <div class="muted">Date: <?php echo htmlspecialchars($l['lesson_date']); ?></div>
                                <?php endif; ?>
                            </div>
                            <div style="display:flex; gap:8px;">
                                <a class="button" href="<?php echo htmlspecialchars($basePath . '/teacher/lessons.php'); ?>">Manage</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="muted">No lessons yet.</p>
                <?php endif; ?>
            </div>

            <div class="card">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                    <h3 style="margin:0;">Announcements</h3>
                    <a class="button" href="<?php echo htmlspecialchars($basePath . '/teacher/announcements.php'); ?>">Post</a>
                </div>
                <?php if (!empty($announcements)): ?>
                    <?php foreach ($announcements as $a): ?>
                        <div class="list-item">
                            <div><strong><?php echo htmlspecialchars($a['class_name']); ?></strong> <span class="muted"><?php echo htmlspecialchars($a['post_date']); ?></span></div>
                            <div class="muted"><?php echo nl2br(htmlspecialchars($a['announcement_text'])); ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="muted">No announcements yet.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="section two-col">
            <div class="card">
                <h3 style="margin:0 0 8px;">Reports</h3>
                <p class="muted">View assignment and quiz grades, including distribution graphs.</p>
                <a class="button" href="<?php echo htmlspecialchars($basePath . '/teacher/reports.php'); ?>">Open Reports</a>
            </div>
            <div class="card">
                <h3 style="margin:0 0 8px;">Chats</h3>
                <p class="muted">Respond to student messages and manage conversations.</p>
                <a class="button" href="<?php echo htmlspecialchars($basePath . '/teacher/messages.php'); ?>">Open Chats</a>
            </div>
        </div>
    </main>
<?php include __DIR__ . '/layout/footer.php'; ?>




