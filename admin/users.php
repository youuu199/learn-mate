<?php
require_once __DIR__ . '/_common.php';

$pageTitle = 'Users';

// Column checks so the page works across slightly different schemas.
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

// filters
$roleFilter = $_GET['role'] ?? '';
$search = trim($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;
$loadError = '';
$message = '';
$messageType = '';

// handle role update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_role') {
    $userId = (int)($_POST['user_id'] ?? 0);
    $newRole = $_POST['new_role'] ?? '';
    $allowedRoles = ['admin', 'teacher', 'student'];
    $currentAdminId = (int)($_SESSION['user']['id'] ?? 0);

    if ($userId === $currentAdminId) {
        $message = 'You cannot change your own role.';
        $messageType = 'error';
    } elseif ($userId > 0 && in_array($newRole, $allowedRoles, true)) {
        try {
            $stmt = $pdo->prepare("UPDATE Users SET role = ? WHERE user_id = ?");
            $stmt->execute([$newRole, $userId]);
            header('Location: ' . $basePath . '/admin/users.php?role=' . urlencode($roleFilter) . '&search=' . urlencode($search) . '&page=' . $page . '&updated=1');
            exit;
        } catch (PDOException $e) {
            error_log('Admin update role failed: ' . $e->getMessage());
            $message = 'Unable to update role.';
            $messageType = 'error';
        }
    } else {
        $message = 'Invalid role or user.';
        $messageType = 'error';
    }
}

if (isset($_GET['updated'])) {
    $message = 'Role updated.';
    $messageType = 'success';
}

// summary counts
$counts = ['all' => 0, 'admin' => 0, 'teacher' => 0, 'student' => 0];
try {
    $hasRoleForCounts = columnExists($pdo, 'Users', 'role', $columnCache);
    $counts['all'] = (int)$pdo->query("SELECT COUNT(*) FROM Users")->fetchColumn();
    if ($hasRoleForCounts) {
        $counts['admin'] = (int)$pdo->query("SELECT COUNT(*) FROM Users WHERE role = 'admin'")->fetchColumn();
        $counts['teacher'] = (int)$pdo->query("SELECT COUNT(*) FROM Users WHERE role = 'teacher'")->fetchColumn();
        $counts['student'] = (int)$pdo->query("SELECT COUNT(*) FROM Users WHERE role = 'student'")->fetchColumn();
    }
} catch (PDOException $e) {
    error_log('Admin user counts failed: ' . $e->getMessage());
}

// list users with pagination
$users = [];
$totalRows = 0;
try {
    $hasRole = columnExists($pdo, 'Users', 'role', $columnCache);
    $hasFullName = columnExists($pdo, 'Users', 'full_name', $columnCache);
    $hasName = columnExists($pdo, 'Users', 'name', $columnCache);
    $hasPhone = columnExists($pdo, 'Users', 'phone', $columnCache);
    $hasCreatedAt = columnExists($pdo, 'Users', 'created_at', $columnCache);

    $where = [];
    $params = [];
    if ($hasRole && in_array($roleFilter, ['admin', 'teacher', 'student'], true)) {
        $where[] = "u.role = :role";
        $params[':role'] = $roleFilter;
    }
    if ($search !== '') {
        $searchParts = [];
        $params[':search_email'] = '%' . $search . '%';
        $searchParts[] = "u.email LIKE :search_email";
        if ($hasFullName) {
            $params[':search_full'] = '%' . $search . '%';
            $searchParts[] = "u.full_name LIKE :search_full";
        }
        if ($hasName) {
            $params[':search_name'] = '%' . $search . '%';
            $searchParts[] = "u.name LIKE :search_name";
        }
        if ($hasPhone) {
            $params[':search_phone'] = '%' . $search . '%';
            $searchParts[] = "u.phone LIKE :search_phone";
        }
        $where[] = "(" . implode(' OR ', $searchParts) . ")";
    }
    $whereSql = $where ? (" WHERE " . implode(' AND ', $where)) : '';

    // total count
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM Users u" . $whereSql);
    $countStmt->execute($params);
    $totalRows = (int)$countStmt->fetchColumn();

    // paginated data
    $select = ['u.user_id', 'u.email'];
    $select[] = ($hasRole ? 'u.role' : 'NULL') . ' AS role';
    $select[] = ($hasPhone ? 'u.phone' : 'NULL') . ' AS phone';
    $select[] = ($hasCreatedAt ? 'u.created_at' : 'NULL') . ' AS created_at';
    if ($hasFullName) $select[] = 'u.full_name';
    if ($hasName) $select[] = 'u.name';
    $orderSql = $hasCreatedAt ? 'ORDER BY COALESCE(u.created_at, CURRENT_TIMESTAMP) DESC, u.user_id DESC' : 'ORDER BY u.user_id DESC';
    $sql = "
        SELECT
            " . implode(', ', $select) . "
        FROM Users u
        " . $whereSql . "
        " . $orderSql . "
        LIMIT :limit OFFSET :offset
    ";
    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Admin user list failed: ' . $e->getMessage());
    $loadError = 'Unable to load users right now.';
}

include __DIR__ . '/layout/header.php';
include __DIR__ . '/layout/sidebar.php';
?>
    <main>
        <div style="margin-bottom:12px;">
            <p class="muted" style="margin:0;">Admin / Users</p>
            <h1 style="margin:0;">User Management</h1>
        </div>

        <div class="grid cards-3" style="margin-bottom:14px;">
            <div class="card">
                <p class="muted" style="margin:0;">All users</p>
                <h2 style="margin:4px 0 0;"><?php echo htmlspecialchars($counts['all']); ?></h2>
            </div>
            <div class="card">
                <p class="muted" style="margin:0;">Teachers</p>
                <h2 style="margin:4px 0 0;"><?php echo htmlspecialchars($counts['teacher']); ?></h2>
            </div>
            <div class="card">
                <p class="muted" style="margin:0;">Students</p>
                <h2 style="margin:4px 0 0;"><?php echo htmlspecialchars($counts['student']); ?></h2>
                <div class="muted" style="font-size:12px;">Admins: <?php echo htmlspecialchars($counts['admin']); ?></div>
            </div>
        </div>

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

        <div class="card" style="margin-bottom:14px;">
            <form method="get" style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap;">
                <div style="display:flex; flex-direction:column; gap:4px;">
                    <label class="muted" style="font-size:12px;">Role</label>
                    <select name="role" style="padding:8px 10px; border:1px solid #d1d5db; border-radius:8px; min-width:160px;">
                        <option value="">All roles</option>
                        <option value="admin" <?php echo $roleFilter === 'admin' ? 'selected' : ''; ?>>Admin</option>
                        <option value="teacher" <?php echo $roleFilter === 'teacher' ? 'selected' : ''; ?>>Teacher</option>
                        <option value="student" <?php echo $roleFilter === 'student' ? 'selected' : ''; ?>>Student</option>
                    </select>
                </div>
                <div style="display:flex; flex-direction:column; gap:4px; flex:1; min-width:220px;">
                    <label class="muted" style="font-size:12px;">Search (name or email)</label>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search users..." style="padding:8px 10px; border:1px solid #d1d5db; border-radius:8px;">
                </div>
                <div style="display:flex; gap:8px; align-items:center;">
                    <button class="button" type="submit">Filter</button>
                    <a class="button" style="background:#6b7280;" href="<?php echo htmlspecialchars($basePath . '/admin/users.php'); ?>">Reset</a>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="row" style="margin-bottom:8px;">
                <h3 style="margin:0;">Users (latest 50)</h3>
                <span class="muted"><?php echo htmlspecialchars(count($users)); ?> shown</span>
            </div>
            <?php if ($loadError !== ''): ?>
                <p class="muted" style="margin:0; color:#b91c1c;"><?php echo htmlspecialchars($loadError); ?></p>
            <?php elseif ($users): ?>
                <div style="overflow-x:auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Role</th>
                                <th>Change role</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Created</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($u['user_id']); ?></td>
                                    <?php
                                        $displayName = $u['full_name'] ?? $u['name'] ?? ('User #' . $u['user_id']);
                                    ?>
                                    <td><?php echo htmlspecialchars($displayName); ?></td>
                                    <td><?php echo htmlspecialchars(!empty($u['role']) ? ucfirst($u['role']) : '-'); ?></td>
                                    <td>
                                        <?php $isSelf = ((int)$u['user_id'] === (int)($_SESSION['user']['id'] ?? 0)); ?>
                                        <?php if ($isSelf): ?>
                                            <span class="muted" style="font-size:12px;">Cannot change own role</span>
                                        <?php else: ?>
                                            <form method="post" style="display:flex; gap:6px; align-items:center; margin:0;">
                                                <input type="hidden" name="action" value="update_role">
                                                <input type="hidden" name="user_id" value="<?php echo (int)$u['user_id']; ?>">
                                                <select name="new_role" style="padding:6px 8px; border:1px solid #d1d5db; border-radius:6px;">
                                                    <option value="admin" <?php echo ($u['role'] === 'admin') ? 'selected' : ''; ?>>Admin</option>
                                                    <option value="teacher" <?php echo ($u['role'] === 'teacher') ? 'selected' : ''; ?>>Teacher</option>
                                                    <option value="student" <?php echo ($u['role'] === 'student') ? 'selected' : ''; ?>>Student</option>
                                                </select>
                                                <button type="submit" class="button" style="padding:6px 10px;">Save</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($u['email'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($u['phone'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars(!empty($u['created_at']) ? date('M d, Y', strtotime($u['created_at'])) : '—'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php
                    $totalPages = $perPage > 0 ? (int)ceil($totalRows / $perPage) : 1;
                    $baseQuery = http_build_query(['role' => $roleFilter, 'search' => $search]);
                ?>
                <?php if ($totalPages > 1): ?>
                    <div style="display:flex; gap:8px; align-items:center; margin-top:10px;">
                        <a class="button" style="background:<?php echo $page <= 1 ? '#9ca3af' : '#4f46e5'; ?>; pointer-events:<?php echo $page <= 1 ? 'none' : 'auto'; ?>;"
                           href="<?php echo htmlspecialchars($basePath . '/admin/users.php?' . $baseQuery . '&page=' . max(1, $page - 1)); ?>">Prev</a>
                        <span class="muted">Page <?php echo htmlspecialchars($page); ?> of <?php echo htmlspecialchars($totalPages); ?></span>
                        <a class="button" style="background:<?php echo $page >= $totalPages ? '#9ca3af' : '#4f46e5'; ?>; pointer-events:<?php echo $page >= $totalPages ? 'none' : 'auto'; ?>;"
                           href="<?php echo htmlspecialchars($basePath . '/admin/users.php?' . $baseQuery . '&page=' . min($totalPages, $page + 1)); ?>">Next</a>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <p class="muted" style="margin:0;">No users found for this filter. Try clearing role/search.</p>
            <?php endif; ?>
        </div>
    </main>
<?php include __DIR__ . '/layout/footer.php'; ?>

