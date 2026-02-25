<?php
require_once __DIR__ . '/../db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$basePath = rtrim(str_replace('\\', '/', dirname(dirname($scriptName))), '/');
if ($basePath === '/' || $basePath === '\\') $basePath = '';

if (empty($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'teacher') {
    header('Location: ' . $basePath . '/?forbidden=1');
    exit;
}

$teacherId = (int)($_SESSION['user']['id'] ?? 0);
$message = '';
$messageType = '';

// filters
$filterClassId = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;
$filterAssignmentId = isset($_GET['assignment_id']) ? (int)$_GET['assignment_id'] : 0;
$search = trim($_GET['search'] ?? '');

function mergeTeacherFeedback(?string $existing, string $teacherFeedback): string
{
    $existing = $existing ?? '';
    $marker = "\nTeacher feedback:";
    $pos = strpos($existing, $marker);
    if ($pos !== false) {
        $existing = substr($existing, 0, $pos);
    }
    $existing = rtrim($existing);
    $teacherFeedback = trim($teacherFeedback);
    if ($teacherFeedback === '') {
        return $existing;
    }
    $prefix = $existing === '' ? '' : ($existing . "\n");
    return $prefix . 'Teacher feedback: ' . $teacherFeedback;
}

function splitTeacherFeedback(?string $feedback): array
{
    if (!$feedback) return ['', ''];
    $marker = 'Teacher feedback:';
    $pos = strpos($feedback, $marker);
    if ($pos === false) {
        return [$feedback, ''];
    }
    $studentPart = rtrim(substr($feedback, 0, $pos));
    $teacherPart = trim(substr($feedback, $pos + strlen($marker)));
    return [$studentPart, $teacherPart];
}

// handle grade save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_grade') {
    $studentId = (int)($_POST['student_id'] ?? 0);
    $assignmentId = (int)($_POST['assignment_id'] ?? 0);
    $classId = (int)($_POST['class_id'] ?? 0);
    $gradeVal = trim($_POST['grade'] ?? '');
    $feedbackVal = trim($_POST['feedback'] ?? '');

    if ($assignmentId > 0 && $studentId > 0 && $classId > 0) {
        try {
            $stmt = $pdo->prepare("
                SELECT 1
                FROM Assignments a
                JOIN Classes c ON c.class_id = a.class_id
                WHERE a.assignment_id = ? AND a.class_id = ? AND c.main_teacher_id = ?
                LIMIT 1
            ");
            $stmt->execute([$assignmentId, $classId, $teacherId]);
            $validAssignment = $stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT 1 FROM Enrollments WHERE class_id = ? AND user_id = ? LIMIT 1");
            $stmt->execute([$classId, $studentId]);
            $validStudent = $stmt->fetchColumn();

            if ($validAssignment && $validStudent) {
                $stmt = $pdo->prepare("SELECT submission_id, feedback FROM Assignment_Submissions WHERE assignment_id = ? AND user_id = ? LIMIT 1");
                $stmt->execute([$assignmentId, $studentId]);
                $existing = $stmt->fetch(PDO::FETCH_ASSOC);
                $mergedFeedback = mergeTeacherFeedback($existing['feedback'] ?? '', $feedbackVal);

                if ($existing) {
                    $stmt = $pdo->prepare("UPDATE Assignment_Submissions SET grade = ?, feedback = ? WHERE submission_id = ?");
                    $stmt->execute([$gradeVal === '' ? null : $gradeVal, $mergedFeedback === '' ? null : $mergedFeedback, $existing['submission_id']]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO Assignment_Submissions (assignment_id, user_id, grade, feedback) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$assignmentId, $studentId, $gradeVal === '' ? null : $gradeVal, $mergedFeedback === '' ? null : $mergedFeedback]);
                }
                $message = 'Saved grade/feedback.';
                $messageType = 'success';
            } else {
                $message = 'Invalid assignment or student.';
                $messageType = 'error';
            }
        } catch (PDOException $e) {
            error_log('Save grade failed: ' . $e->getMessage());
            $message = 'Could not save grade.';
            $messageType = 'error';
        }
    } else {
        $message = 'Assignment and student are required.';
        $messageType = 'error';
    }
}

// class options
$classOptions = [];
try {
    $stmt = $pdo->prepare("SELECT class_id, class_name, year FROM Classes WHERE main_teacher_id = ? ORDER BY class_name");
    $stmt->execute([$teacherId]);
    $classOptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Teacher classes for assignments failed: ' . $e->getMessage());
}

// assignment options (based on class filter)
$assignmentOptions = [];
try {
    $sql = "
        SELECT a.assignment_id, a.title, a.class_id
        FROM Assignments a
        JOIN Classes c ON c.class_id = a.class_id
        WHERE c.main_teacher_id = ?
    ";
    $params = [$teacherId];
    if ($filterClassId > 0) {
        $sql .= " AND a.class_id = ?";
        $params[] = $filterClassId;
    }
    $sql .= " ORDER BY a.assignment_id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $assignmentOptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Teacher assignment options failed: ' . $e->getMessage());
}

// helper to extract file link from feedback text
function extractFileLink(?string $feedback): ?string {
    if (!$feedback) return null;
    if (preg_match('/File:\\s*(\\S+)/i', $feedback, $m)) {
        return $m[1];
    }
    return null;
}

// helper to strip file link from feedback for display
function cleanFeedback(?string $feedback): string {
    if (!$feedback) return '';
    return trim(preg_replace('/File:\\s*\\S+/i', '', $feedback));
}

// submissions
$submissions = [];
try {
    $where = " WHERE c.main_teacher_id = :teacher_id ";
    $params = ['teacher_id' => $teacherId];
    if ($filterClassId > 0) {
        $where .= " AND c.class_id = :class_id ";
        $params['class_id'] = $filterClassId;
    }
    if ($filterAssignmentId > 0) {
        $where .= " AND a.assignment_id = :assignment_id ";
        $params['assignment_id'] = $filterAssignmentId;
    }
    if ($search !== '') {
        $where .= " AND (u.full_name LIKE :search OR a.title LIKE :search) ";
        $params['search'] = '%' . $search . '%';
    }

    $stmt = $pdo->prepare("
        SELECT 
            s.submission_id,
            s.user_id,
            s.feedback,
            s.submission_date,
            u.full_name,
            a.assignment_id,
            a.title AS assignment_title,
            c.class_id,
            c.class_name,
            c.year,
            s.grade
        FROM Assignment_Submissions s
        JOIN Assignments a ON a.assignment_id = s.assignment_id
        JOIN Classes c ON c.class_id = a.class_id
        LEFT JOIN Users u ON u.user_id = s.user_id
        $where
        ORDER BY s.submission_date DESC, s.submission_id DESC
        LIMIT 100
    ");
    foreach ($params as $key => $value) {
        $stmt->bindValue(':' . $key, $value);
    }
    $stmt->execute();
    $submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Assignment submissions fetch failed: ' . $e->getMessage());
}

$pageTitle = 'Assignment Submissions';
include __DIR__ . '/layout/header.php';
include __DIR__ . '/layout/sidebar.php';
?>
    <main>
        <div style="display:flex; align-items:center; gap:12px; justify-content:space-between; flex-wrap:wrap; margin-bottom:12px;">
            <div>
                <div class="muted" style="font-size:13px; margin-bottom:4px;">Assignments / Submissions</div>
                <h1 style="margin:0;">Assignment Submissions</h1>
                <p class="muted" style="margin:4px 0 0;">Review student submissions and add grades or feedback.</p>
            </div>
            <a class="button" href="<?php echo htmlspecialchars($basePath . '/teacher/assignments.php'); ?>">Back to Assignments</a>
        </div>

        <?php if ($message !== ''): ?>
            <div id="notice-banner" class="card" style="background:<?php echo $messageType === 'success' ? '#ecfdf3' : '#fef2f2'; ?>; color:<?php echo $messageType === 'success' ? '#15803d' : '#b91c1c'; ?>; border:1px solid <?php echo $messageType === 'success' ? '#d1fae5' : '#fee2e2'; ?>; margin-bottom:12px; transition:opacity 0.3s;">
                <?php echo htmlspecialchars($message); ?>
            </div>
            <script>
                (function () {
                    var banner = document.getElementById('notice-banner');
                    if (!banner) return;
                    window.setTimeout(function () {
                        banner.style.opacity = '0';
                        window.setTimeout(function () { banner.style.display = 'none'; }, 300);
                    }, 3000);
                })();
            </script>
        <?php endif; ?>

        <div class="card" style="margin-bottom:14px;">
            <form method="get" style="display:grid; gap:10px; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); align-items:end;">
                <div>
                    <label class="muted" style="font-size:12px;">Class</label>
                    <select name="class_id" style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                        <option value="">All classes</option>
                        <?php foreach ($classOptions as $opt): ?>
                            <option value="<?php echo (int)$opt['class_id']; ?>" <?php echo $filterClassId === (int)$opt['class_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($opt['class_name'] . ' - Year ' . $opt['year']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="muted" style="font-size:12px;">Assignment</label>
                    <select name="assignment_id" style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                        <option value="">All assignments</option>
                        <?php foreach ($assignmentOptions as $opt): ?>
                            <option value="<?php echo (int)$opt['assignment_id']; ?>" <?php echo $filterAssignmentId === (int)$opt['assignment_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($opt['title']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="muted" style="font-size:12px;">Search</label>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Student or assignment" style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                </div>
                <div style="display:flex; gap:8px; align-items:center;">
                    <button type="submit" class="button" style="background:#4f46e5;">Apply</button>
                    <a class="button" href="<?php echo htmlspecialchars($basePath . '/teacher/assignment-requests.php'); ?>" style="background:#6b7280;">Reset</a>
                </div>
            </form>
        </div>

        <div class="card">
            <h2 style="margin-top:0;">Submissions</h2>
            <?php if (empty($submissions)): ?>
                <p class="muted" style="margin:0;">No submissions yet.</p>
            <?php else: ?>
                <div style="overflow-x:auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Class</th>
                                <th>Assignment</th>
                                <th>Submitted</th>
                                <th>File</th>
                                <th>Grade / Feedback</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($submissions as $sub): ?>
                                <?php
                                    [$studentFeedback, $teacherFeedback] = splitTeacherFeedback($sub['feedback']);
                                    $fileLink = extractFileLink($studentFeedback);
                                    $note = cleanFeedback($studentFeedback);
                                    $grade = $sub['grade'] ?? '';
                                    $gradeFb = $teacherFeedback;
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($sub['full_name'] ?: 'Student #' . $sub['user_id']); ?></td>
                                    <td><?php echo htmlspecialchars($sub['class_name'] . ' - Year ' . $sub['year']); ?></td>
                                    <td><?php echo htmlspecialchars($sub['assignment_title']); ?></td>
                                    <td><?php echo htmlspecialchars($sub['submission_date']); ?></td>
                                    <td>
                                        <?php if ($fileLink): ?>
                                            <a class="button" style="background:#0ea5e9;" href="<?php echo htmlspecialchars($fileLink); ?>" target="_blank" rel="noopener">Download</a>
                                        <?php else: ?>
                                            <span class="muted">No file</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="display:grid; gap:6px; min-width:220px;">
                                            <form method="post" style="display:grid; gap:6px;">
                                                <input type="hidden" name="action" value="save_grade">
                                                <input type="hidden" name="class_id" value="<?php echo (int)$sub['class_id']; ?>">
                                                <input type="hidden" name="assignment_id" value="<?php echo (int)$sub['assignment_id']; ?>">
                                                <input type="hidden" name="student_id" value="<?php echo (int)$sub['user_id']; ?>">
                                                <input name="grade" type="text" placeholder="Grade" value="<?php echo htmlspecialchars($grade); ?>" style="padding:6px 8px; border:1px solid #d1d5db; border-radius:6px; font-size:13px;">
                                                <textarea name="feedback" rows="2" placeholder="Feedback" style="padding:6px 8px; border:1px solid #d1d5db; border-radius:6px; font-size:13px;"><?php echo htmlspecialchars($gradeFb); ?></textarea>
                                                <button type="submit" class="button" style="background:#4f46e5; padding:6px 8px; font-size:13px;">Save</button>
                                            </form>
                                            <div class="muted" style="font-size:12px;">
                                                <?php if ($note !== ''): ?>
                                                    Student note: <?php echo nl2br(htmlspecialchars($note)); ?>
                                                <?php else: ?>
                                                    No student note.
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </main>
<?php include __DIR__ . '/layout/footer.php'; ?>
