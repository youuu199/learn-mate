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

// pull summary of assignments/quizzes per class
$reportRows = [];
try {
    $stmt = $pdo->prepare("
        SELECT
            c.class_id,
            c.class_name,
            c.year,
            (SELECT COUNT(*) FROM Assignments a WHERE a.class_id = c.class_id) AS assignments,
            (SELECT COUNT(*) FROM Quizzes q WHERE q.class_id = c.class_id) AS quizzes,
            (SELECT COUNT(*) FROM Enrollments e WHERE e.class_id = c.class_id) AS students
        FROM Classes c
        WHERE c.main_teacher_id = ?
        ORDER BY c.class_name ASC
    ");
    $stmt->execute([$teacherId]);
    $reportRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Teacher reports fetch failed: ' . $e->getMessage());
}

$pageTitle = 'Reports';
include __DIR__ . '/layout/header.php';
include __DIR__ . '/layout/sidebar.php';
?>
    <main>
        <div style="display:flex; align-items:center; gap:12px; justify-content:space-between; flex-wrap:wrap; margin-bottom:12px;">
            <div>
                <div class="muted" style="font-size:13px; margin-bottom:4px;">Classes / Reports</div>
                <h1 style="margin:0;">Reports</h1>
            </div>
            <a class="button" href="<?php echo htmlspecialchars($basePath . '/teacher/manage-class.php'); ?>">Back to Classes</a>
        </div>

        <div class="card">
            <h2 style="margin-top:0;">Class Summary</h2>
            <?php if (!empty($reportRows)): ?>
                <div style="overflow-x:auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Class</th>
                                <th>Students</th>
                                <th>Assignments</th>
                                <th>Quizzes</th>
                                <th>Year</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reportRows as $row): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['class_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['students']); ?></td>
                                    <td><?php echo htmlspecialchars($row['assignments']); ?></td>
                                    <td><?php echo htmlspecialchars($row['quizzes']); ?></td>
                                    <td><?php echo htmlspecialchars($row['year']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="muted" style="margin:0;">No classes found.</p>
            <?php endif; ?>
        </div>
    </main>
<?php include __DIR__ . '/layout/footer.php'; ?>
