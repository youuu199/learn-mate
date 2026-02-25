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
$classId = (int)($_GET['class_id'] ?? $_POST['class_id'] ?? 0);
$assignmentId = (int)($_GET['assignment_id'] ?? $_POST['assignment_id'] ?? 0);

if ($classId <= 0) {
    header('Location: ' . $basePath . '/teacher/manage-class.php');
    exit;
}

// validate class ownership
$class = null;
try {
    $stmt = $pdo->prepare("SELECT class_id, class_name, year, section FROM Classes WHERE class_id = ? AND main_teacher_id = ? LIMIT 1");
    $stmt->execute([$classId, $teacherId]);
    $class = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$class) {
        header('Location: ' . $basePath . '/teacher/manage-class.php?missing=1');
        exit;
    }
} catch (PDOException $e) {
    error_log('Class validation failed: ' . $e->getMessage());
    header('Location: ' . $basePath . '/teacher/manage-class.php?error=1');
    exit;
}


$message = '';
$messageType = '';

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
    $gradeVal = trim($_POST['grade'] ?? '');
    $feedbackVal = trim($_POST['feedback'] ?? '');

    if ($assignmentId > 0 && $studentId > 0) {
        try {
            // verify assignment belongs to class/teacher
            $stmt = $pdo->prepare("
                SELECT 1 FROM Assignments a
                JOIN Classes c ON c.class_id = a.class_id
                WHERE a.assignment_id = ? AND a.class_id = ? AND c.main_teacher_id = ?
                LIMIT 1
            ");
            $stmt->execute([$assignmentId, $classId, $teacherId]);
            $validAssignment = $stmt->fetchColumn();

            // verify student enrollment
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

// pull assignments for this class
$assignments = [];
try {
    $stmt = $pdo->prepare("SELECT assignment_id, title, due_date FROM Assignments WHERE class_id = ? ORDER BY due_date IS NULL, due_date ASC, assignment_id DESC");
    $stmt->execute([$classId]);
    $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Assignments fetch failed: ' . $e->getMessage());
}

// set default assignment if not provided
if ($assignmentId <= 0 && !empty($assignments)) {
    $assignmentId = (int)$assignments[0]['assignment_id'];
}

// fetch submissions for chosen assignment
$submissions = [];
if ($assignmentId > 0) {
    try {
        $stmt = $pdo->prepare("
            SELECT 
                s.submission_id,
                s.user_id,
                s.feedback,
                s.submission_date,
                u.full_name,
                s.grade
            FROM Assignment_Submissions s
            JOIN Assignments a ON a.assignment_id = s.assignment_id
            JOIN Classes c ON c.class_id = a.class_id
            LEFT JOIN Users u ON u.user_id = s.user_id
            WHERE s.assignment_id = ? AND c.class_id = ? AND c.main_teacher_id = ?
            ORDER BY s.submission_date DESC, s.submission_id DESC
        ");
        $stmt->execute([$assignmentId, $classId, $teacherId]);
        $submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Assignment submissions fetch failed: ' . $e->getMessage());
    }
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

$pageTitle = 'Assignment Submissions';
include __DIR__ . '/layout/header.php';
include __DIR__ . '/layout/sidebar.php';
?>
    <main>
        <div style="display:flex; align-items:center; gap:12px; justify-content:space-between; flex-wrap:wrap; margin-bottom:12px;">
            <div>
                <div class="muted" style="font-size:13px; margin-bottom:4px;">Classes / <?php echo htmlspecialchars($class['class_name']); ?> / Submissions</div>
                <h1 style="margin:0;">Assignment Submissions</h1>
                <p class="muted" style="margin:4px 0 0;">View, download, and grade student uploads.</p>
            </div>
            <a class="button" href="<?php echo htmlspecialchars($basePath . '/teacher/class-manage.php?class_id=' . urlencode($classId)); ?>">Back to Class</a>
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
            <form method="get" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                <input type="hidden" name="class_id" value="<?php echo (int)$classId; ?>">
                <label class="muted" style="font-size:12px;">Assignment</label>
                <select name="assignment_id" style="padding:8px 10px; border:1px solid #d1d5db; border-radius:8px; font-size:14px; min-width:260px;">
                    <?php foreach ($assignments as $a): ?>
                        <option value="<?php echo (int)$a['assignment_id']; ?>" <?php echo $assignmentId === (int)$a['assignment_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($a['title']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="button">Load</button>
            </form>
        </div>

        <div class="card">
            <h2 style="margin-top:0;">Submissions</h2>
            <?php if ($assignmentId <= 0): ?>
                <p class="muted" style="margin:0;">No assignment selected.</p>
            <?php elseif (empty($submissions)): ?>
                <p class="muted" style="margin:0;">No submissions yet.</p>
            <?php else: ?>
                <div style="overflow-x:auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Student</th>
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
                                                <input type="hidden" name="class_id" value="<?php echo (int)$classId; ?>">
                                                <input type="hidden" name="assignment_id" value="<?php echo (int)$assignmentId; ?>">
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
