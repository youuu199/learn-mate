<?php
require_once __DIR__ . '/../db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// normalize base path to project root (not /teacher)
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
$editId = (int)($_GET['edit'] ?? 0);
$editAssignment = null;
$filterClassId = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;
$search = trim($_GET['search'] ?? '');
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 8;
$totalRows = 0;
$totalPages = 1;

// fetch teacher classes for select options
$classOptions = [];
try {
    $stmt = $pdo->prepare("SELECT class_id, class_name, year FROM Classes WHERE main_teacher_id = ? ORDER BY class_name");
    $stmt->execute([$teacherId]);
    $classOptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Teacher assignment class options failed: ' . $e->getMessage());
}

// handle update assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
    $assignmentId = (int)($_POST['assignment_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $classId = (int)($_POST['class_id'] ?? 0);

    if ($assignmentId > 0 && $title !== '' && $classId > 0) {
        try {
            // ensure assignment belongs to teacher
            $stmt = $pdo->prepare("
                SELECT a.assignment_id
                FROM Assignments a
                JOIN Classes c ON c.class_id = a.class_id
                WHERE a.assignment_id = ? AND c.main_teacher_id = ?
                LIMIT 1
            ");
            $stmt->execute([$assignmentId, $teacherId]);
            if (!$stmt->fetchColumn()) {
                $message = 'Invalid assignment.';
                $messageType = 'error';
            } else {
                // ensure new class belongs to teacher
                $check = $pdo->prepare("SELECT 1 FROM Classes WHERE class_id = ? AND main_teacher_id = ? LIMIT 1");
                $check->execute([$classId, $teacherId]);
                if (!$check->fetchColumn()) {
                    $message = 'Invalid class selection.';
                    $messageType = 'error';
                } else {
                    $stmt = $pdo->prepare("UPDATE Assignments SET title = ?, description = ?, class_id = ? WHERE assignment_id = ?");
                    $stmt->execute([$title, $description === '' ? null : $description, $classId, $assignmentId]);
                    header('Location: ' . $basePath . '/teacher/assignments.php?updated=1');
                    exit;
                }
            }
        } catch (PDOException $e) {
            error_log('Teacher assignment update failed: ' . $e->getMessage());
            $message = 'Unable to update assignment.';
            $messageType = 'error';
        }
    } else {
        $message = 'All fields are required.';
        $messageType = 'error';
    }
}

// handle create assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $classId = (int)($_POST['class_id'] ?? 0);

    if ($title === '' || $classId <= 0) {
        $message = 'Title and class are required.';
        $messageType = 'error';
    } else {
        try {
            // ensure class belongs to teacher
            $check = $pdo->prepare("SELECT 1 FROM Classes WHERE class_id = ? AND main_teacher_id = ? LIMIT 1");
            $check->execute([$classId, $teacherId]);
            if ($check->fetchColumn()) {
                $stmt = $pdo->prepare("INSERT INTO Assignments (class_id, title, description) VALUES (?, ?, ?)");
                $stmt->execute([$classId, $title, $description === '' ? null : $description]);
                header('Location: ' . $basePath . '/teacher/assignments.php?created=1');
                exit;
            } else {
                $message = 'Invalid class selection.';
                $messageType = 'error';
            }
        } catch (PDOException $e) {
            error_log('Teacher assignment create failed: ' . $e->getMessage());
            $message = 'Unable to create assignment.';
            $messageType = 'error';
        }
    }
}

// handle delete assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $assignmentId = (int)($_POST['assignment_id'] ?? 0);
    if ($assignmentId > 0) {
        try {
            $stmt = $pdo->prepare("
                DELETE a FROM Assignments a
                JOIN Classes c ON c.class_id = a.class_id
                WHERE a.assignment_id = ? AND c.main_teacher_id = ?
            ");
            $stmt->execute([$assignmentId, $teacherId]);
            header('Location: ' . $basePath . '/teacher/assignments.php?deleted=1');
            exit;
        } catch (PDOException $e) {
            error_log('Teacher assignment delete failed: ' . $e->getMessage());
            $message = 'Unable to delete assignment.';
            $messageType = 'error';
        }
    }
}

// fetch assignments for this teacher
$assignments = [];
try {
    $where = " WHERE c.main_teacher_id = :teacher_id ";
    $params = ['teacher_id' => $teacherId];
    if ($filterClassId > 0) {
        $where .= " AND c.class_id = :class_id ";
        $params['class_id'] = $filterClassId;
    }
    if ($search !== '') {
        $where .= " AND (a.title LIKE :search OR a.description LIKE :search) ";
        $params['search'] = '%' . $search . '%';
    }

    $countStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM Assignments a
        JOIN Classes c ON c.class_id = a.class_id
        $where
    ");
    $countStmt->execute($params);
    $totalRows = (int)$countStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($totalRows / $perPage));
    if ($page > $totalPages) $page = $totalPages;

    $stmt = $pdo->prepare("
        SELECT a.assignment_id, a.title, a.description, a.class_id, c.class_name, c.year
        FROM Assignments a
        JOIN Classes c ON c.class_id = a.class_id
        $where
        ORDER BY a.assignment_id DESC
        LIMIT :limit OFFSET :offset
    ");
    foreach ($params as $key => $value) {
        $stmt->bindValue(':' . $key, $value);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
    $stmt->execute();
    $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Teacher assignments list failed: ' . $e->getMessage());
}

// load assignment to edit
if ($editId > 0) {
    try {
        $stmt = $pdo->prepare("
            SELECT a.assignment_id, a.title, a.description, a.class_id
            FROM Assignments a
            JOIN Classes c ON c.class_id = a.class_id
            WHERE a.assignment_id = ? AND c.main_teacher_id = ?
            LIMIT 1
        ");
        $stmt->execute([$editId, $teacherId]);
        $editAssignment = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (PDOException $e) {
        error_log('Teacher assignment fetch failed: ' . $e->getMessage());
    }
}

$pageTitle = 'Assignments';
include __DIR__ . '/layout/header.php';
include __DIR__ . '/layout/sidebar.php';
?>
    <main>
        <div style="display:flex; align-items:center; gap:12px; justify-content:space-between; flex-wrap:wrap; margin-bottom:12px;">
            <div>
                <div class="muted" style="font-size:13px; margin-bottom:4px;">Classes / Assignments</div>
                <h1 style="margin:0;">Assignments</h1>
            </div>
            <a class="button" href="<?php echo htmlspecialchars($basePath . '/teacher/manage-class.php'); ?>">Back to Classes</a>
        </div>

        <?php if (isset($_GET['created'])): ?>
            <div class="card" id="flash-msg" style="background:#ecfdf3; color:#15803d; border:1px solid #d1fae5; margin-bottom:12px;">
                Assignment created.
            </div>
        <?php elseif (isset($_GET['updated'])): ?>
            <div class="card" id="flash-msg" style="background:#ecfdf3; color:#15803d; border:1px solid #d1fae5; margin-bottom:12px;">
                Assignment updated.
            </div>
        <?php elseif (isset($_GET['deleted'])): ?>
            <div class="card" id="flash-msg" style="background:#ecfdf3; color:#15803d; border:1px solid #d1fae5; margin-bottom:12px;">
                Assignment deleted.
            </div>
        <?php elseif ($message !== ''): ?>
            <div class="card" id="flash-msg" style="background:<?php echo $messageType === 'error' ? '#fef2f2' : '#ecfdf3'; ?>; color:<?php echo $messageType === 'error' ? '#b91c1c' : '#15803d'; ?>; border:1px solid <?php echo $messageType === 'error' ? '#fee2e2' : '#d1fae5'; ?>; margin-bottom:12px;">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        <?php if (isset($_GET['created']) || isset($_GET['updated']) || isset($_GET['deleted']) || $message !== ''): ?>
            <script>
                setTimeout(function () {
                    var el = document.getElementById('flash-msg');
                    if (el) el.style.display = 'none';
                }, 3000);
            </script>
        <?php endif; ?>

        <div class="card" style="margin-bottom:14px;">
            <h2 style="margin-top:0;">Create Assignment</h2>
            <form method="post" style="display:grid; gap:10px; max-width:460px;">
                <input type="hidden" name="action" value="create">
                <div>
                    <label class="muted" style="font-size:12px;">Title</label>
                    <input name="title" type="text" required style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                </div>
                <div>
                    <label class="muted" style="font-size:12px;">Description (optional)</label>
                    <textarea name="description" rows="3" style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;"></textarea>
                </div>
                <div>
                    <label class="muted" style="font-size:12px;">Class</label>
                    <select name="class_id" required style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                        <option value="">Select a class</option>
                        <?php foreach ($classOptions as $opt): ?>
                            <option value="<?php echo (int)$opt['class_id']; ?>">
                                <?php echo htmlspecialchars($opt['class_name'] . ' - Year ' . $opt['year']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="button" style="width:max-content; background:#4f46e5;">Create</button>
            </form>
        </div>

        <?php if ($editAssignment): ?>
            <div id="edit-modal" style="position:fixed; inset:0; background:rgba(0,0,0,0.45); display:flex; align-items:center; justify-content:center; z-index:60;">
                <div style="background:#fff; border-radius:14px; padding:16px; width:100%; max-width:640px; box-shadow:0 20px 40px rgba(0,0,0,0.25); max-height:90vh; overflow-y:auto;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                        <h2 style="margin:0;">Edit Assignment</h2>
                        <a class="button" style="background:#6b7280;" href="<?php echo htmlspecialchars($basePath . '/teacher/assignments.php'); ?>">Close</a>
                    </div>
                    <form method="post" style="display:grid; gap:10px;">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="assignment_id" value="<?php echo (int)$editAssignment['assignment_id']; ?>">
                        <div>
                            <label class="muted" style="font-size:12px;">Title</label>
                            <input name="title" type="text" value="<?php echo htmlspecialchars($editAssignment['title']); ?>" required style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                        </div>
                        <div>
                            <label class="muted" style="font-size:12px;">Description (optional)</label>
                            <textarea name="description" rows="3" style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;"><?php echo htmlspecialchars($editAssignment['description'] ?? ''); ?></textarea>
                        </div>
                        <div>
                            <label class="muted" style="font-size:12px;">Class</label>
                            <select name="class_id" required style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                                <option value="">Select a class</option>
                                <?php foreach ($classOptions as $opt): ?>
                                    <option value="<?php echo (int)$opt['class_id']; ?>" <?php echo ($editAssignment['class_id'] == $opt['class_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($opt['class_name'] . ' - Year ' . $opt['year']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div style="display:flex; gap:8px;">
                            <button type="submit" class="button" style="background:#4f46e5;">Save</button>
                            <a class="button" style="background:#6b7280;" href="<?php echo htmlspecialchars($basePath . '/teacher/assignments.php'); ?>">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <div class="card">
            <h2 style="margin-top:0;">My Assignments</h2>
            <form method="get" style="display:grid; gap:10px; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); align-items:end; margin-bottom:12px;">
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
                    <label class="muted" style="font-size:12px;">Search</label>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search title or description" style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                </div>
                <div style="display:flex; gap:8px; align-items:center;">
                    <button type="submit" class="button" style="background:#4f46e5;">Apply</button>
                    <a class="button" href="<?php echo htmlspecialchars($basePath . '/teacher/assignments.php'); ?>" style="background:#6b7280;">Reset</a>
                </div>
            </form>
            <?php if (!empty($assignments)): ?>
                <div style="overflow-x:auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Class</th>
                                <th>Description</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($assignments as $a): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($a['title']); ?></td>
                                    <td><?php echo htmlspecialchars($a['class_name'] . ' - Year ' . $a['year']); ?></td>
                                    <td><?php echo nl2br(htmlspecialchars($a['description'] ?: '-')); ?></td>
                                    <td>
                                        <a class="button" href="<?php echo htmlspecialchars($basePath . '/teacher/assignments.php?edit=' . urlencode($a['assignment_id'])); ?>">Edit</a>
                                        <form method="post" style="display:inline;" onsubmit="return confirm('Delete this assignment?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="assignment_id" value="<?php echo (int)$a['assignment_id']; ?>">
                                            <button type="submit" class="button" style="background:#ef4444;">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="muted" style="margin:0;">No assignments yet.</p>
            <?php endif; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <?php
                $filterQuery = [];
                if ($filterClassId > 0) $filterQuery['class_id'] = $filterClassId;
                if ($search !== '') $filterQuery['search'] = $search;
                $filterQueryString = http_build_query($filterQuery);
                $filterQueryString = $filterQueryString !== '' ? '&' . $filterQueryString : '';
            ?>
            <div class="card" style="margin-top:14px;">
                <div style="display:flex; justify-content:center; gap:8px; flex-wrap:wrap;">
                    <?php $prev = max(1, $page - 1); $next = min($totalPages, $page + 1); ?>
                    <a class="button" style="background:#e5e7eb; color:#111827;" href="<?php echo htmlspecialchars($basePath . '/teacher/assignments.php?page=' . $prev . $filterQueryString); ?>">Prev</a>
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <a class="button" style="<?php echo $p === $page ? 'background:#4f46e5;' : 'background:#e5e7eb; color:#111827;'; ?>" href="<?php echo htmlspecialchars($basePath . '/teacher/assignments.php?page=' . $p . $filterQueryString); ?>"><?php echo $p; ?></a>
                        <?php if ($p >= 5 && $p < $totalPages) { echo '<span class="muted" style="padding:6px 4px;">...</span>'; $p = $totalPages - 1; } ?>
                    <?php endfor; ?>
                    <a class="button" style="background:#e5e7eb; color:#111827;" href="<?php echo htmlspecialchars($basePath . '/teacher/assignments.php?page=' . $next . $filterQueryString); ?>">Next</a>
                </div>
            </div>
        <?php endif; ?>
    </main>
<?php include __DIR__ . '/layout/footer.php'; ?>







