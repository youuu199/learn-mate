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

if ($classId <= 0) {
    header('Location: ' . $basePath . '/teacher/manage-class.php');
    exit;
}

// validate class ownership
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

function extractTeacherFeedback(?string $feedback): string
{
    if (!$feedback) return '';
    $marker = 'Teacher feedback:';
    $pos = strpos($feedback, $marker);
    if ($pos === false) return '';
    return trim(substr($feedback, $pos + strlen($marker)));
}

// handle grade save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'grade') {
    $assignmentId = (int)($_POST['assignment_id'] ?? 0);
    $studentId = (int)($_POST['student_id'] ?? 0);
    $grade = trim($_POST['grade'] ?? '');
    $feedback = trim($_POST['feedback'] ?? '');

    if ($assignmentId > 0 && $studentId > 0) {
        try {
            // verify assignment belongs to this class/teacher
            $stmt = $pdo->prepare("
                SELECT 1 FROM Assignments a
                JOIN Classes c ON c.class_id = a.class_id
                WHERE a.assignment_id = ? AND a.class_id = ? AND c.main_teacher_id = ?
                LIMIT 1
            ");
            $stmt->execute([$assignmentId, $classId, $teacherId]);
            $validAssignment = $stmt->fetchColumn();

            // verify student enrolled in class
            $stmt = $pdo->prepare("SELECT 1 FROM Enrollments WHERE class_id = ? AND user_id = ? LIMIT 1");
            $stmt->execute([$classId, $studentId]);
            $validStudent = $stmt->fetchColumn();

            if ($validAssignment && $validStudent) {
                $stmt = $pdo->prepare("SELECT submission_id, feedback FROM Assignment_Submissions WHERE assignment_id = ? AND user_id = ? LIMIT 1");
                $stmt->execute([$assignmentId, $studentId]);
                $existing = $stmt->fetch(PDO::FETCH_ASSOC);
                $mergedFeedback = mergeTeacherFeedback($existing['feedback'] ?? '', $feedback);

                if ($existing) {
                    $stmt = $pdo->prepare("UPDATE Assignment_Submissions SET grade = ?, feedback = ? WHERE submission_id = ?");
                    $stmt->execute([$grade === '' ? null : $grade, $mergedFeedback === '' ? null : $mergedFeedback, $existing['submission_id']]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO Assignment_Submissions (assignment_id, user_id, grade, feedback) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$assignmentId, $studentId, $grade === '' ? null : $grade, $mergedFeedback === '' ? null : $mergedFeedback]);
                }
                $message = 'Saved grade.';
            } else {
                $message = 'Invalid assignment or student.';
            }
        } catch (PDOException $e) {
            error_log('Save grade failed: ' . $e->getMessage());
            $message = 'Could not save grade.';
        }
    } else {
        $message = 'Assignment and student are required.';
    }
}

// fetch assignments for class
$assignments = [];
try {
    $stmt = $pdo->prepare("SELECT assignment_id, title, due_date FROM Assignments WHERE class_id = ? ORDER BY assignment_id DESC");
    $stmt->execute([$classId]);
    $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Assignments fetch failed: ' . $e->getMessage());
}

// fetch students enrolled
$students = [];
try {
    $stmt = $pdo->prepare("
        SELECT u.user_id, u.full_name
        FROM Enrollments e
        JOIN Users u ON u.user_id = e.user_id
        WHERE e.class_id = ?
        ORDER BY u.full_name ASC
    ");
    $stmt->execute([$classId]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Students fetch failed: ' . $e->getMessage());
}

// fetch existing grades for quick display
$grades = [];
try {
    $stmt = $pdo->prepare("SELECT assignment_id, user_id, grade, feedback FROM Assignment_Submissions WHERE assignment_id IN (SELECT assignment_id FROM Assignments WHERE class_id = ?)");
    $stmt->execute([$classId]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $grades[$row['assignment_id']][$row['user_id']] = ['grade' => $row['grade'], 'feedback' => $row['feedback']];
    }
} catch (PDOException $e) {
    error_log('Grades fetch failed: ' . $e->getMessage());
}

$pageTitle = 'Grades';
include __DIR__ . '/layout/header.php';
include __DIR__ . '/layout/sidebar.php';
?>
    <main>
        <div style="display:flex; align-items:center; gap:12px; justify-content:space-between; flex-wrap:wrap; margin-bottom:12px;">
            <div>
                <div class="muted" style="font-size:13px; margin-bottom:4px;">Classes / <?php echo htmlspecialchars($class['class_name']); ?> / Grades</div>
                <h1 style="margin:0;">Grades</h1>
                <p class="muted" style="margin:4px 0 0;">Assign grades and feedback for enrolled students.</p>
            </div>
            <a class="button" href="<?php echo htmlspecialchars($basePath . '/teacher/class-manage.php?class_id=' . urlencode($classId)); ?>">Back to Class</a>
        </div>

        <?php if ($message !== ''): ?>
            <div class="card" id="flash-msg" style="background:#ecfdf3; color:#15803d; border:1px solid #d1fae5; margin-bottom:12px;">
                <?php echo htmlspecialchars($message); ?>
            </div>
            <script>
                setTimeout(function () {
                    var el = document.getElementById('flash-msg');
                    if (el) el.style.display = 'none';
                }, 3000);
            </script>
        <?php endif; ?>

        <div class="card">
            <h2 style="margin-top:0;">Grade Students</h2>
            <?php if (empty($assignments)): ?>
                <p class="muted" style="margin:0;">No assignments for this class yet.</p>
            <?php elseif (empty($students)): ?>
                <p class="muted" style="margin:0;">No enrolled students to grade.</p>
            <?php else: ?>
                <div style="overflow-x:auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Student</th>
                                <?php foreach ($assignments as $a): ?>
                                    <th><?php echo htmlspecialchars($a['title']); ?><br><span class="muted" style="font-size:12px;"><?php echo htmlspecialchars($a['due_date'] ?: 'No deadline'); ?></span></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $student): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                                    <?php foreach ($assignments as $a): ?>
                                        <?php
                                            $existing = $grades[$a['assignment_id']][$student['user_id']] ?? ['grade' => '', 'feedback' => ''];
                                            $teacherFeedback = extractTeacherFeedback($existing['feedback'] ?? '');
                                        ?>
                                        <td>
                                            <form method="post" style="display:grid; gap:6px; min-width:180px;">
                                                <input type="hidden" name="action" value="grade">
                                                <input type="hidden" name="class_id" value="<?php echo (int)$classId; ?>">
                                                <input type="hidden" name="assignment_id" value="<?php echo (int)$a['assignment_id']; ?>">
                                                <input type="hidden" name="student_id" value="<?php echo (int)$student['user_id']; ?>">
                                                <input name="grade" type="text" placeholder="Grade" value="<?php echo htmlspecialchars($existing['grade']); ?>" style="padding:6px 8px; border:1px solid #d1d5db; border-radius:6px; font-size:13px;">
                                                <textarea name="feedback" rows="2" placeholder="Feedback" style="padding:6px 8px; border:1px solid #d1d5db; border-radius:6px; font-size:13px;"><?php echo htmlspecialchars($teacherFeedback); ?></textarea>
                                                <button type="submit" class="button" style="background:#4f46e5; padding:6px 8px; font-size:13px;">Save</button>
                                            </form>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </main>
<?php include __DIR__ . '/layout/footer.php'; ?>
