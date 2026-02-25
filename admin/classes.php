<?php
require_once __DIR__ . '/_common.php';

$pageTitle = 'Classes';

$search = trim($_GET['search'] ?? '');
$yearFilter = $_GET['year'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;
$loadError = '';
$message = '';
$messageType = '';
$editId = (int)($_GET['edit'] ?? 0);
$editClass = null;

// Column checks so filters work across different schemas.
$columnCache = [];
if (!function_exists('columnExists')) {
    function columnExists(PDO $pdo, string $table, string $column, array &$cache): bool
    {
        $key = strtolower($table . '.' . $column);
        if (array_key_exists($key, $cache)) {
            return $cache[$key];
        }
        try {
            $stmt = $pdo->prepare('SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ? LIMIT 1');
            $stmt->execute([$table, $column]);
            $cache[$key] = (bool)$stmt->fetchColumn();
        } catch (PDOException $e) {
            $cache[$key] = false;
        }
        return $cache[$key];
    }
}

// handle create class
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_class') {
    $className = trim($_POST['class_name'] ?? '');
    $categories = trim($_POST['categories'] ?? '');
    $yearInput = (int)($_POST['year'] ?? 0);
    $sectionInput = '';
    $teacherId = (int)($_POST['main_teacher_id'] ?? 0);
    if ($className === '' || $yearInput <= 0 || $teacherId <= 0) {
        $message = 'All fields are required.';
        $messageType = 'error';
    } else {
        try {
            $check = $pdo->prepare("SELECT COUNT(*) FROM Users WHERE user_id = ? AND role = 'teacher'");
            $check->execute([$teacherId]);
            if (!$check->fetchColumn()) {
                $message = 'Selected main teacher is invalid.';
                $messageType = 'error';
            } else {
                $stmt = $pdo->prepare("INSERT INTO Classes (class_name, categories, year, main_teacher_id) VALUES (?, ?, ?, ?)");
                $stmt->execute([$className, $categories === '' ? null : $categories, $yearInput, $teacherId]);
                header('Location: ' . $basePath . '/admin/classes.php?created=1');
                exit;
            }
        } catch (PDOException $e) {
            error_log('Admin create class failed: ' . $e->getMessage());
            $message = 'Unable to create class.';
            $messageType = 'error';
        }
    }
}

if (isset($_GET['created'])) {
    $message = 'Class created.';
    $messageType = 'success';
}

// handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_class') {
    $classId = (int)($_POST['class_id'] ?? 0);
    if ($classId > 0) {
        try {
            $del = $pdo->prepare("DELETE FROM Classes WHERE class_id = ?");
            $del->execute([$classId]);
            header('Location: ' . $basePath . '/admin/classes.php?deleted=1');
            exit;
        } catch (PDOException $e) {
            error_log('Admin delete class failed: ' . $e->getMessage());
            $message = 'Unable to delete class (it may have linked data).';
            $messageType = 'error';
        }
    }
}

// handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_class') {
    $classId = (int)($_POST['class_id'] ?? 0);
    $className = trim($_POST['class_name'] ?? '');
    $categories = trim($_POST['categories'] ?? '');
    $yearInput = (int)($_POST['year'] ?? 0);
    $sectionInput = '';
    $teacherId = (int)($_POST['main_teacher_id'] ?? 0);
    if ($classId <= 0 || $className === '' || $yearInput <= 0 || $teacherId <= 0) {
        $message = 'All fields are required.';
        $messageType = 'error';
    } else {
        try {
            $check = $pdo->prepare("SELECT COUNT(*) FROM Users WHERE user_id = ? AND role = 'teacher'");
            $check->execute([$teacherId]);
            if (!$check->fetchColumn()) {
                $message = 'Selected main teacher is invalid.';
                $messageType = 'error';
            } else {
                $stmt = $pdo->prepare("UPDATE Classes SET class_name = ?, categories = ?, year = ?, main_teacher_id = ? WHERE class_id = ?");
                $stmt->execute([$className, $categories === '' ? null : $categories, $yearInput, $teacherId, $classId]);
                header('Location: ' . $basePath . '/admin/classes.php?updated=1');
                exit;
            }
        } catch (PDOException $e) {
            error_log('Admin update class failed: ' . $e->getMessage());
            $message = 'Unable to update class.';
            $messageType = 'error';
        }
    }
}

if (isset($_GET['deleted'])) {
    $message = 'Class deleted.';
    $messageType = 'success';
}
if (isset($_GET['updated'])) {
    $message = 'Class updated.';
    $messageType = 'success';
}

// summary
$totalClasses = $totalEnrollments = 0;
try {
    $totalClasses = (int)$pdo->query("SELECT COUNT(*) FROM Classes")->fetchColumn();
    $totalEnrollments = (int)$pdo->query("SELECT COUNT(*) FROM Enrollments")->fetchColumn();
} catch (PDOException $e) {
    error_log('Admin class counts failed: ' . $e->getMessage());
}

// list classes and teacher options
$classes = [];
$totalRows = 0;
$teacherOptions = [];
try {
    $hasYear = columnExists($pdo, 'Classes', 'year', $columnCache);
    $hasCategories = columnExists($pdo, 'Classes', 'categories', $columnCache);
    $hasClassImg = columnExists($pdo, 'Classes', 'class_img', $columnCache);
    $hasUserFull = columnExists($pdo, 'Users', 'full_name', $columnCache);
    $hasUserName = columnExists($pdo, 'Users', 'name', $columnCache);
    $hasUserRole = columnExists($pdo, 'Users', 'role', $columnCache);

    $where = [];
    $params = [];
    if ($yearFilter !== '') {
        if ($hasYear) {
            $where[] = "c.year = :year";
            $params[':year'] = (int)$yearFilter;
        }
    }
    if ($search !== '') {
        $searchParts = ["c.class_name LIKE :search_class"];
        $params[':search_class'] = '%' . $search . '%';
        if ($hasCategories) {
            $searchParts[] = "c.categories LIKE :search_cat";
            $params[':search_cat'] = '%' . $search . '%';
        }
        if ($hasUserFull || $hasUserName) {
            $searchParts[] = ($hasUserFull ? "u.full_name" : "u.name") . " LIKE :search_teacher";
            $params[':search_teacher'] = '%' . $search . '%';
        }
        $where[] = "(" . implode(' OR ', $searchParts) . ")";
    }
    $whereSql = $where ? (" WHERE " . implode(' AND ', $where)) : '';

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM Classes c LEFT JOIN Users u ON u.user_id = c.main_teacher_id" . $whereSql);
    $countStmt->execute($params);
    $totalRows = (int)$countStmt->fetchColumn();

    $teacherNameExpr = $hasUserFull ? 'u.full_name' : ($hasUserName ? 'u.name' : "CONCAT('User #', u.user_id)");
    $select = [
        'c.class_id',
        'c.class_name',
        ($hasCategories ? 'c.categories' : 'NULL') . ' AS categories',
        ($hasYear ? 'c.year' : 'NULL') . ' AS year',
        ($hasClassImg ? 'c.class_img' : 'NULL') . ' AS class_img',
        $teacherNameExpr . ' AS teacher_name',
        '(SELECT COUNT(*) FROM Enrollments e WHERE e.class_id = c.class_id) AS students'
    ];
    $sql = "
        SELECT
            " . implode(', ', $select) . "
        FROM Classes c
        LEFT JOIN Users u ON u.user_id = c.main_teacher_id
        " . $whereSql . "
        ORDER BY c.class_id DESC
        LIMIT :limit OFFSET :offset
    ";
    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
    $stmt->execute();
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // teachers for dropdown
    if ($hasUserRole) {
        $teacherSelect = $hasUserFull ? 'full_name' : ($hasUserName ? 'name' : 'NULL');
        $teacherStmt = $pdo->query("SELECT user_id, $teacherSelect AS full_name FROM Users WHERE role = 'teacher' ORDER BY $teacherSelect ASC");
        $teacherOptions = $teacherStmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // load class to edit
    if ($editId > 0) {
        $editSelect = [
            'class_id',
            'class_name',
            ($hasCategories ? 'categories' : 'NULL') . ' AS categories',
            ($hasYear ? 'year' : 'NULL') . ' AS year',
            'main_teacher_id'
        ];
        $editStmt = $pdo->prepare("
            SELECT " . implode(', ', $editSelect) . "
            FROM Classes
            WHERE class_id = ?
            LIMIT 1
        ");
        $editStmt->execute([$editId]);
        $editClass = $editStmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
} catch (PDOException $e) {
    error_log('Admin classes fetch failed: ' . $e->getMessage());
    $loadError = 'Unable to load classes right now.';
}

include __DIR__ . '/layout/header.php';
include __DIR__ . '/layout/sidebar.php';
?>
    <main>
        <div style="margin-bottom:12px;">
            <p class="muted" style="margin:0;">Admin / Classes</p>
            <h1 style="margin:0;">Class Management</h1>
        </div>

        <div class="grid cards-3" style="margin-bottom:14px;">
            <div class="card">
                <p class="muted" style="margin:0;">Total classes</p>
                <h2 style="margin:4px 0 0;"><?php echo htmlspecialchars($totalClasses); ?></h2>
            </div>
            <div class="card">
                <p class="muted" style="margin:0;">Enrollments</p>
                <h2 style="margin:4px 0 0;"><?php echo htmlspecialchars($totalEnrollments); ?></h2>
            </div>
            <div class="card">
                <p class="muted" style="margin:0;">Per page</p>
                <h2 style="margin:4px 0 0;"><?php echo htmlspecialchars($perPage); ?></h2>
            </div>
        </div>

        <?php if ($loadError !== ''): ?>
            <div class="card" style="margin-bottom:14px; background:#fef2f2; color:#b91c1c; border:1px solid #fee2e2;">
                <?php echo htmlspecialchars($loadError); ?>
            </div>
        <?php endif; ?>
        <?php if ($message !== ''): ?>
            <div class="card" id="flash-msg" style="margin-bottom:14px; background:<?php echo $messageType === 'error' ? '#fef2f2' : '#ecfdf3'; ?>; color:<?php echo $messageType === 'error' ? '#b91c1c' : '#15803d'; ?>; border:1px solid <?php echo $messageType === 'error' ? '#fee2e2' : '#d1fae5'; ?>;">
                <?php echo htmlspecialchars($message); ?>
            </div>
            <script>
                setTimeout(function () {
                    var el = document.getElementById('flash-msg');
                    if (el) el.style.display = 'none';
                }, 3000);
            </script>
        <?php endif; ?>
        <?php if ($editClass): ?>
            <div id="edit-modal" style="position:fixed; inset:0; background:rgba(0,0,0,0.45); display:flex; align-items:center; justify-content:center; z-index:60;">
                <div style="background:#fff; border-radius:14px; padding:16px; width:100%; max-width:640px; box-shadow:0 20px 40px rgba(0,0,0,0.25); max-height:90vh; overflow-y:auto;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                        <h3 style="margin:0;">Edit Class</h3>
                        <a class="button" style="background:#6b7280;" href="<?php echo htmlspecialchars($basePath . '/admin/classes.php'); ?>">Close</a>
                    </div>
                    <form method="post" style="display:grid; gap:10px; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
                        <input type="hidden" name="action" value="update_class">
                        <input type="hidden" name="class_id" value="<?php echo (int)$editClass['class_id']; ?>">
                        <div>
                            <label class="muted" style="font-size:12px;">Class name</label>
                            <input type="text" name="class_name" value="<?php echo htmlspecialchars($editClass['class_name']); ?>" required style="padding:10px; border:1px solid #d1d5db; border-radius:8px; width:100%;">
                        </div>
                        <div>
                            <label class="muted" style="font-size:12px;">Category</label>
                            <input type="text" name="categories" value="<?php echo htmlspecialchars($editClass['categories'] ?? ''); ?>" style="padding:10px; border:1px solid #d1d5db; border-radius:8px; width:100%;">
                        </div>
                        <div>
                            <label class="muted" style="font-size:12px;">Year</label>
                            <input type="number" name="year" value="<?php echo htmlspecialchars($editClass['year']); ?>" min="1" required style="padding:10px; border:1px solid #d1d5db; border-radius:8px; width:100%;">
                        </div>
                        <div>
                            <label class="muted" style="font-size:12px;">Main Teacher</label>
                            <select name="main_teacher_id" required style="padding:10px; border:1px solid #d1d5db; border-radius:8px; width:100%;">
                                <option value="">Select teacher</option>
                                <?php foreach ($teacherOptions as $t): ?>
                                    <option value="<?php echo (int)$t['user_id']; ?>" <?php echo ($editClass['main_teacher_id'] == $t['user_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($t['full_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div style="display:flex; align-items:flex-end; gap:8px;">
                            <button type="submit" class="button">Save</button>
                            <a class="button" style="background:#6b7280;" href="<?php echo htmlspecialchars($basePath . '/admin/classes.php'); ?>">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <div class="card" style="margin-bottom:14px;">
            <h3 style="margin-top:0;">Create Class</h3>
            <form method="post" style="display:grid; gap:10px; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
                <input type="hidden" name="action" value="create_class">
                <div>
                    <label class="muted" style="font-size:12px;">Class name</label>
                    <input type="text" name="class_name" required style="padding:10px; border:1px solid #d1d5db; border-radius:8px; width:100%;">
                </div>
                <div>
                    <label class="muted" style="font-size:12px;">Category</label>
                    <input type="text" name="categories" style="padding:10px; border:1px solid #d1d5db; border-radius:8px; width:100%;">
                </div>
                <div>
                    <label class="muted" style="font-size:12px;">Year</label>
                    <input type="number" name="year" min="1" required style="padding:10px; border:1px solid #d1d5db; border-radius:8px; width:100%;">
                </div>
                <div>
                    <label class="muted" style="font-size:12px;">Main Teacher</label>
                    <select name="main_teacher_id" required style="padding:10px; border:1px solid #d1d5db; border-radius:8px; width:100%;">
                        <option value="">Select teacher</option>
                        <?php foreach ($teacherOptions as $t): ?>
                            <option value="<?php echo (int)$t['user_id']; ?>"><?php echo htmlspecialchars($t['full_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="display:flex; align-items:flex-end;">
                    <button type="submit" class="button">Create</button>
                </div>
            </form>
        </div>

        <div class="card" style="margin-bottom:14px;">
            <form method="get" style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap;">
                <div style="display:flex; flex-direction:column; gap:4px; min-width:180px;">
                    <label class="muted" style="font-size:12px;">Year</label>
                    <input type="number" name="year" value="<?php echo htmlspecialchars($yearFilter); ?>" placeholder="e.g. 2027" style="padding:8px 10px; border:1px solid #d1d5db; border-radius:8px;">
                </div>
                <div style="display:flex; flex-direction:column; gap:4px; flex:1; min-width:220px;">
                    <label class="muted" style="font-size:12px;">Search (class, category, or teacher)</label>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search..." style="padding:8px 10px; border:1px solid #d1d5db; border-radius:8px;">
                </div>
                <div style="display:flex; gap:8px; align-items:center;">
                    <button class="button" type="submit">Filter</button>
                    <a class="button" style="background:#6b7280;" href="<?php echo htmlspecialchars($basePath . '/admin/classes.php'); ?>">Reset</a>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="row" style="margin-bottom:8px;">
                <h3 style="margin:0;">Classes</h3>
                <span class="muted"><?php echo htmlspecialchars($totalRows); ?> total</span>
            </div>
            <?php if ($classes): ?>
                <div style="overflow-x:auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Year</th>
                                <th>Main Teacher</th>
                                <th>Students</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($classes as $c): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($c['class_id']); ?></td>
                                    <td><?php echo htmlspecialchars($c['class_name']); ?></td>
                                    <td><?php echo htmlspecialchars($c['categories'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($c['year']); ?></td>
                                    <td><?php echo htmlspecialchars($c['teacher_name'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($c['students']); ?></td>
                                    <td style="display:flex; gap:6px; flex-wrap:wrap;">
                                        <a class="button" href="<?php echo htmlspecialchars($basePath . '/admin/classes.php?edit=' . urlencode($c['class_id'])); ?>">Edit</a>
                                        <form method="post" style="margin:0;">
                                            <input type="hidden" name="action" value="delete_class">
                                            <input type="hidden" name="class_id" value="<?php echo (int)$c['class_id']; ?>">
                                            <button type="submit" class="button" style="background:#ef4444;">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php
                    $totalPages = $perPage > 0 ? (int)ceil($totalRows / $perPage) : 1;
                    $baseQuery = http_build_query(['year' => $yearFilter, 'search' => $search]);
                ?>
                <?php if ($totalPages > 1): ?>
                    <div style="display:flex; gap:8px; align-items:center; margin-top:10px;">
                        <a class="button" style="background:<?php echo $page <= 1 ? '#9ca3af' : '#4f46e5'; ?>; pointer-events:<?php echo $page <= 1 ? 'none' : 'auto'; ?>;"
                           href="<?php echo htmlspecialchars($basePath . '/admin/classes.php?' . $baseQuery . '&page=' . max(1, $page - 1)); ?>">Prev</a>
                        <span class="muted">Page <?php echo htmlspecialchars($page); ?> of <?php echo htmlspecialchars($totalPages); ?></span>
                        <a class="button" style="background:<?php echo $page >= $totalPages ? '#9ca3af' : '#4f46e5'; ?>; pointer-events:<?php echo $page >= $totalPages ? 'none' : 'auto'; ?>;"
                           href="<?php echo htmlspecialchars($basePath . '/admin/classes.php?' . $baseQuery . '&page=' . min($totalPages, $page + 1)); ?>">Next</a>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <p class="muted" style="margin:0;">No classes found for this filter.</p>
            <?php endif; ?>
        </div>
    </main>
<?php include __DIR__ . '/layout/footer.php'; ?>
