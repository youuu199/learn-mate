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

// pending enrollment requests for notification badge
$pendingCount = 0;
try {
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM Enrollments e
        JOIN Classes c ON c.class_id = e.class_id
        WHERE c.main_teacher_id = ?
          AND LOWER(COALESCE(e.transaction_status, 'pending')) = 'pending'
    ");
    $stmt->execute([$teacherId]);
    $pendingCount = (int)$stmt->fetchColumn();
} catch (PDOException $e) {
    error_log('Teacher pending enroll count failed: ' . $e->getMessage());
}

// filters
$search = trim($_GET['q'] ?? '');
$sort = strtolower($_GET['sort'] ?? 'name');
$order = strtolower($_GET['order'] ?? 'asc');

$sortMap = [
    'name' => 'c.class_name',
    'students' => 'student_count',
    'year' => 'c.year',
];
$orderMap = ['asc' => 'ASC', 'desc' => 'DESC'];

$sortField = $sortMap[$sort] ?? $sortMap['name'];
$sortDir = $orderMap[$order] ?? $orderMap['asc'];

// fetch classes taught by this teacher
$classes = [];
try {
    $sql = "
        SELECT
            c.class_id,
            c.class_name,
            c.categories,
            c.year,
            c.class_img,
            (SELECT COUNT(*) FROM Enrollments e WHERE e.class_id = c.class_id) AS student_count
        FROM Classes c
        WHERE c.main_teacher_id = ?
    ";
    $params = [$teacherId];
    if ($search !== '') {
        $sql .= " AND (c.class_name LIKE ? OR c.categories LIKE ?)";
        $like = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
    }
    $sql .= " ORDER BY $sortField $sortDir, c.class_id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Teacher classes list failed: ' . $e->getMessage());
}

$pageTitle = 'Manage Classes';
include __DIR__ . '/layout/header.php';
include __DIR__ . '/layout/sidebar.php';
?>
    <main>
        <div style="display:flex; align-items:center; gap:12px; justify-content:space-between; flex-wrap:wrap; margin-bottom:12px;">
            <h1 style="margin:0;">My Classes</h1>
            <a class="button" href="<?php echo htmlspecialchars($basePath . '/teacher/enroll-requests.php'); ?>" style="background:<?php echo $pendingCount > 0 ? '#ef4444' : '#6b7280'; ?>;">
                Enrollment Requests<?php echo $pendingCount > 0 ? ' (' . htmlspecialchars($pendingCount) . ')' : ''; ?>
            </a>
        </div>

        <form method="get" class="card" style="display:flex; gap:12px; flex-wrap:wrap; align-items:flex-end; margin-bottom:14px;">
            <div style="display:flex; flex-direction:column; gap:6px; flex:1; min-width:220px;">
                <label for="search" class="muted" style="font-size:12px;">Search</label>
                <input id="search" name="q" type="text" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by class name or category" style="padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
            </div>
            <div style="display:flex; flex-direction:column; gap:6px; width:180px;">
                <label for="sort" class="muted" style="font-size:12px;">Sort by</label>
                <select id="sort" name="sort" style="padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                    <option value="name" <?php echo $sort === 'name' ? 'selected' : ''; ?>>Name</option>
                    <option value="students" <?php echo $sort === 'students' ? 'selected' : ''; ?>>Students</option>
                    <option value="year" <?php echo $sort === 'year' ? 'selected' : ''; ?>>Year</option>
                </select>
            </div>
            <div style="display:flex; flex-direction:column; gap:6px; width:140px;">
                <label for="order" class="muted" style="font-size:12px;">Order</label>
                <select id="order" name="order" style="padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                    <option value="asc" <?php echo $order === 'asc' ? 'selected' : ''; ?>>Ascending</option>
                    <option value="desc" <?php echo $order === 'desc' ? 'selected' : ''; ?>>Descending</option>
                </select>
            </div>
            <div style="display:flex; gap:8px; margin-left:auto;">
                <button type="submit" class="button">Apply</button>
                <a class="button" style="background:#6b7280;" href="<?php echo htmlspecialchars($basePath . '/teacher/manage-class.php'); ?>">Reset</a>
            </div>
        </form>

        <div class="card">
            <?php if (!empty($classes)): ?>
                <div style="overflow-x:auto;">
                    <table>
                        <thead>
                            <tr>
                                <th style="min-width:180px;">Class</th>
                                <th style="min-width:140px;">Category</th>
                                <th>Students</th>
                                <th style="min-width:120px;">Year</th>
                                <th style="min-width:180px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($classes as $row): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['class_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['categories'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($row['student_count']); ?></td>
                                    <td><?php echo htmlspecialchars($row['year']); ?></td>
                                    <td>
                                        <a class="button" style="background:#0ea5e9;" href="<?php echo htmlspecialchars($basePath . '/teacher/class-manage.php?class_id=' . urlencode($row['class_id'])); ?>">Manage</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="muted" style="margin:0;">No classes found. Try adjusting filters.</p>
            <?php endif; ?>
        </div>
    </main>
<?php include __DIR__ . '/layout/footer.php'; ?>
