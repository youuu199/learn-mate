<?php
require_once __DIR__ . '/../db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// normalize base path to project root
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$basePath = rtrim(str_replace('\\', '/', dirname(dirname($scriptName))), '/');
if ($basePath === '/' || $basePath === '\\') $basePath = '';

if (empty($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
    header('Location: ' . $basePath . '/?forbidden=1');
    exit;
}

$totalUsers = $totalStudents = $totalTeachers = $totalAdmins = 0;
$totalClasses = $pendingEnrollments = $totalEnrollments = 0;
$totalAssignments = $totalQuizzes = $totalMaterials = $totalAnnouncements = 0;
$recentEnrollments = $recentClasses = $recentUsers = [];

// Small helper to avoid SQL errors when columns differ between installs.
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

try {
    $totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM Users")->fetchColumn();
    $totalStudents = (int)$pdo->query("SELECT COUNT(*) FROM Users WHERE role = 'student'")->fetchColumn();
    $totalTeachers = (int)$pdo->query("SELECT COUNT(*) FROM Users WHERE role = 'teacher'")->fetchColumn();
    $totalAdmins = (int)$pdo->query("SELECT COUNT(*) FROM Users WHERE role = 'admin'")->fetchColumn();

    $totalClasses = (int)$pdo->query("SELECT COUNT(*) FROM Classes")->fetchColumn();
    $totalEnrollments = (int)$pdo->query("SELECT COUNT(*) FROM Enrollments")->fetchColumn();
    $pendingEnrollments = (int)$pdo->query("SELECT COUNT(*) FROM Enrollments WHERE LOWER(COALESCE(transaction_status, 'pending')) = 'pending'")->fetchColumn();

    $totalAssignments = (int)$pdo->query("SELECT COUNT(*) FROM Assignments")->fetchColumn();
    $totalQuizzes = (int)$pdo->query("SELECT COUNT(*) FROM Quizzes")->fetchColumn();
    $totalMaterials = (int)$pdo->query("SELECT COUNT(*) FROM Learning_Materials")->fetchColumn();
    $totalAnnouncements = (int)$pdo->query("SELECT COUNT(*) FROM Announcements")->fetchColumn();

    $hasEnrollDate = columnExists($pdo, 'Enrollments', 'enrollment_date', $columnCache);
    $hasEnrollCreated = columnExists($pdo, 'Enrollments', 'created_at', $columnCache);
    $hasEnrollStatus = columnExists($pdo, 'Enrollments', 'transaction_status', $columnCache);
    $hasUserFull = columnExists($pdo, 'Users', 'full_name', $columnCache);
    $hasUserName = columnExists($pdo, 'Users', 'name', $columnCache);
    $hasUserRole = columnExists($pdo, 'Users', 'role', $columnCache);
    $hasUserCreated = columnExists($pdo, 'Users', 'created_at', $columnCache);
    $hasClassName = columnExists($pdo, 'Classes', 'class_name', $columnCache);
    $hasClassYear = columnExists($pdo, 'Classes', 'year', $columnCache);
    $hasClassSection = columnExists($pdo, 'Classes', 'section', $columnCache);

    $enrollDateExpr = $hasEnrollDate ? 'e.enrollment_date' : ($hasEnrollCreated ? 'e.created_at' : 'NULL');
    $classNameExpr = $hasClassName ? 'c.class_name' : "CONCAT('Class #', c.class_id)";

    $enrollSelect = [
        'e.enrollment_id',
        $enrollDateExpr . ' AS enrollment_date',
        ($hasEnrollStatus ? 'e.transaction_status' : 'NULL') . ' AS transaction_status',
        'u.user_id',
        $classNameExpr . ' AS class_name',
        ($hasClassYear ? 'c.year' : 'NULL') . ' AS year',
        ($hasClassSection ? 'c.section' : 'NULL') . ' AS section'
    ];
    if ($hasUserFull) $enrollSelect[] = 'u.full_name';
    if ($hasUserName) $enrollSelect[] = 'u.name';

    $enrollOrder = $hasEnrollStatus
        ? "ORDER BY (LOWER(COALESCE(e.transaction_status,'pending'))='pending') DESC, e.enrollment_id DESC"
        : "ORDER BY e.enrollment_id DESC";

    $stmt = $pdo->query("
        SELECT " . implode(', ', $enrollSelect) . "
        FROM Enrollments e
        JOIN Classes c ON c.class_id = e.class_id
        LEFT JOIN Users u ON u.user_id = e.user_id
        $enrollOrder
        LIMIT 6
    ");
    $recentEnrollments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $classSelect = [
        'c.class_id',
        $classNameExpr . ' AS class_name',
        ($hasClassYear ? 'c.year' : 'NULL') . ' AS year',
        ($hasClassSection ? 'c.section' : 'NULL') . ' AS section',
        '(SELECT COUNT(*) FROM Enrollments e WHERE e.class_id = c.class_id) AS students'
    ];
    $stmt = $pdo->query("
        SELECT " . implode(', ', $classSelect) . "
        FROM Classes c
        ORDER BY c.class_id DESC
        LIMIT 6
    ");
    $recentClasses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $userSelect = ['u.user_id'];
    $userSelect[] = ($hasUserRole ? 'u.role' : 'NULL') . ' AS role';
    if ($hasUserFull) $userSelect[] = 'u.full_name';
    if ($hasUserName) $userSelect[] = 'u.name';
    $userSelect[] = ($hasUserCreated ? 'u.created_at' : 'NULL') . ' AS created_at';
    $userOrder = $hasUserCreated ? 'ORDER BY COALESCE(u.created_at, CURRENT_TIMESTAMP) DESC, u.user_id DESC' : 'ORDER BY u.user_id DESC';
    $stmt = $pdo->query("
        SELECT " . implode(', ', $userSelect) . "
        FROM Users u
        $userOrder
        LIMIT 6
    ");
    $recentUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Admin dashboard stats failed: ' . $e->getMessage());
}

$pageTitle = 'Admin Dashboard';
include __DIR__ . '/layout/header.php';
include __DIR__ . '/layout/sidebar.php';
?>
    <main>
        <div style="margin-bottom:16px;">
            <p class="muted" style="margin:0;">Control panel</p>
            <h1 style="margin:0;">Admin Dashboard</h1>
        </div>

        <div class="grid cards-3" style="margin-bottom:16px;">
            <div class="card">
                <p class="muted" style="margin:0;">Total Users</p>
                <h2 style="margin:4px 0 0;"><?php echo htmlspecialchars($totalUsers); ?></h2>
                <div class="muted" style="font-size:12px;">Admins: <?php echo htmlspecialchars($totalAdmins); ?> • Teachers: <?php echo htmlspecialchars($totalTeachers); ?> • Students: <?php echo htmlspecialchars($totalStudents); ?></div>
            </div>
            <div class="card">
                <p class="muted" style="margin:0;">Classes</p>
                <h2 style="margin:4px 0 0;"><?php echo htmlspecialchars($totalClasses); ?></h2>
                <div class="muted" style="font-size:12px;">Enrollments: <?php echo htmlspecialchars($totalEnrollments); ?> | Pending: <?php echo htmlspecialchars($pendingEnrollments); ?></div>
            </div>
            <div class="card">
                <p class="muted" style="margin:0;">Content</p>
                <h2 style="margin:4px 0 0;"><?php echo htmlspecialchars($totalAssignments + $totalQuizzes + $totalMaterials); ?></h2>
                <div class="muted" style="font-size:12px;">Assignments: <?php echo htmlspecialchars($totalAssignments); ?> • Quizzes: <?php echo htmlspecialchars($totalQuizzes); ?> • Materials: <?php echo htmlspecialchars($totalMaterials); ?> • Announcements: <?php echo htmlspecialchars($totalAnnouncements); ?></div>
            </div>
        </div>

        <div class="section two-col">
            <div class="card">
                <div class="row" style="margin-bottom:8px;">
                    <h3 style="margin:0;">Latest Enrollments</h3>
                    <span class="muted"><?php echo htmlspecialchars(count($recentEnrollments)); ?> items</span>
                </div>
                <?php if ($recentEnrollments): ?>
                    <div style="overflow-x:auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Class</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentEnrollments as $en): ?>
                                    <?php
                                        $status = strtolower($en['transaction_status'] ?? 'pending');
                                        $label = ucfirst($status);
                                    ?>
                                    <tr>
                                        <?php
                                            $displayName = $en['full_name'] ?? $en['name'] ?? ('User #' . $en['user_id']);
                                            $classMeta = [];
                                            if (!empty($en['year'])) $classMeta[] = 'Year ' . $en['year'];
                                            if (!empty($en['section'])) $classMeta[] = $en['section'];
                                            $classSuffix = $classMeta ? (' - ' . implode(' / ', $classMeta)) : '';
                                        ?>
                                        <td><?php echo htmlspecialchars($displayName); ?></td>
                                        <td><?php echo htmlspecialchars($en['class_name'] . $classSuffix); ?></td>
                                        <td>
                                            <?php
                                                $badgeColor = '#6b7280';
                                                $badgeBg = '#e5e7eb';
                                                if ($status === 'pending') { $badgeColor = '#b91c1c'; $badgeBg = '#fee2e2'; }
                                                elseif ($status === 'approved') { $badgeColor = '#15803d'; $badgeBg = '#d1fae5'; }
                                                elseif ($status === 'rejected') { $badgeColor = '#c2410c'; $badgeBg = '#ffedd5'; }
                                            ?>
                                            <span class="pill" style="background:<?php echo $badgeBg; ?>; color:<?php echo $badgeColor; ?>;"><?php echo htmlspecialchars($label); ?></span>
                                        </td>
                                        <td><?php echo htmlspecialchars(!empty($en['enrollment_date']) ? date('M d, Y', strtotime($en['enrollment_date'])) : '-'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="muted" style="margin:0;">No recent enrollments.</p>
                <?php endif; ?>
            </div>

            <div class="card">
                <div class="row" style="margin-bottom:8px;">
                    <h3 style="margin:0;">Recent Classes</h3>
                    <span class="muted"><?php echo htmlspecialchars(count($recentClasses)); ?> items</span>
                </div>
                <?php if ($recentClasses): ?>
                    <div style="overflow-x:auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Class</th>
                                    <th>Year/Section</th>
                                    <th>Students</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentClasses as $c): ?>
                                    <tr>
                                        <?php
                                            $classMeta = [];
                                            if (!empty($c['year'])) $classMeta[] = $c['year'];
                                            if (!empty($c['section'])) $classMeta[] = $c['section'];
                                        ?>
                                        <td><?php echo htmlspecialchars($c['class_name']); ?></td>
                                        <td><?php echo htmlspecialchars($classMeta ? implode(' / ', $classMeta) : '-'); ?></td>
                                        <td><?php echo htmlspecialchars($c['students']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="muted" style="margin:0;">No classes found.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="section card">
                <div class="row" style="margin-bottom:8px;">
                    <h3 style="margin:0;">Recent Users</h3>
                    <span class="muted"><?php echo htmlspecialchars(count($recentUsers)); ?> items</span>
                </div>
                <?php if ($recentUsers): ?>
                    <div style="overflow-x:auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Role</th>
                                    <th>ID</th>
                                    <th>Created</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentUsers as $u): ?>
                                    <?php
                                        $displayName = $u['full_name'] ?? $u['name'] ?? ('User #' . $u['user_id']);
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($displayName); ?></td>
                                        <td><?php echo htmlspecialchars(!empty($u['role']) ? ucfirst($u['role']) : '-'); ?></td>
                                        <td><?php echo htmlspecialchars($u['user_id']); ?></td>
                                        <td><?php echo htmlspecialchars(!empty($u['created_at']) ? date('M d, Y', strtotime($u['created_at'])) : '-'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="muted" style="margin:0;">No users found.</p>
                <?php endif; ?>
            </div>
    </main>
<?php include __DIR__ . '/layout/footer.php'; ?>


