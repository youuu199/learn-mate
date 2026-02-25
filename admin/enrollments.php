<?php
require_once __DIR__ . '/_common.php';

$pageTitle = 'Enrollments';

$statusFilter = strtolower($_GET['status'] ?? '');
$search = trim($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;
$loadError = '';
$message = '';
$messageType = '';

// handle status update (approve/reject/pending)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    $enrollmentId = (int)($_POST['enrollment_id'] ?? 0);
    $decision = strtolower($_POST['decision'] ?? '');
    $map = ['approve' => 'approved', 'approved' => 'approved', 'reject' => 'rejected', 'rejected' => 'rejected', 'pending' => 'pending'];
    if ($enrollmentId > 0 && isset($map[$decision])) {
        try {
            $stmt = $pdo->prepare("UPDATE Enrollments SET transaction_status = ? WHERE enrollment_id = ?");
            $stmt->execute([$map[$decision], $enrollmentId]);
            header('Location: ' . $basePath . '/admin/enrollments.php?updated=1&status=' . urlencode($statusFilter) . '&search=' . urlencode($search));
            exit;
        } catch (PDOException $e) {
            error_log('Admin enrollment update failed: ' . $e->getMessage());
            $message = 'Unable to update enrollment status.';
            $messageType = 'error';
        }
    } else {
        $message = 'Invalid request.';
        $messageType = 'error';
    }
}

if (isset($_GET['updated'])) {
    $message = 'Enrollment status updated.';
    $messageType = 'success';
}

// counts
$pendingCount = $totalCount = 0;
try {
    $pendingCount = (int)$pdo->query("SELECT COUNT(*) FROM Enrollments WHERE LOWER(COALESCE(transaction_status,'pending')) = 'pending'")->fetchColumn();
    $totalCount = (int)$pdo->query("SELECT COUNT(*) FROM Enrollments")->fetchColumn();
} catch (PDOException $e) {
    error_log('Admin enrollment count failed: ' . $e->getMessage());
}

// fetch enrollments
$rows = [];
$totalRows = 0;
try {
    $where = [];
    $params = [];
    if (in_array($statusFilter, ['pending', 'approved', 'rejected'], true)) {
        $where[] = "LOWER(COALESCE(e.transaction_status,'pending')) = :status";
        $params[':status'] = $statusFilter;
    }
    if ($search !== '') {
        $where[] = "(u.full_name LIKE :search_name OR u.email LIKE :search_email OR c.class_name LIKE :search_class)";
        $params[':search_name'] = '%' . $search . '%';
        $params[':search_email'] = '%' . $search . '%';
        $params[':search_class'] = '%' . $search . '%';
    }
    $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

    $countStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM Enrollments e
        JOIN Classes c ON c.class_id = e.class_id
        LEFT JOIN Users u ON u.user_id = e.user_id
        $whereSql
    ");
    foreach ($params as $key => $val) {
        $countStmt->bindValue($key, $val, PDO::PARAM_STR);
    }
    $countStmt->execute();
    $totalRows = (int)$countStmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT
            e.enrollment_id,
            e.enrollment_date,
            e.transaction_status,
            e.transaction_screenshot,
            u.full_name,
            u.email,
            c.class_name,
            c.year
        FROM Enrollments e
        JOIN Classes c ON c.class_id = e.class_id
        LEFT JOIN Users u ON u.user_id = e.user_id
        $whereSql
        ORDER BY (LOWER(COALESCE(e.transaction_status,'pending'))='pending') DESC, e.enrollment_id DESC
        LIMIT :limit OFFSET :offset
    ");
    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Admin enrollments fetch failed: ' . $e->getMessage());
    $loadError = 'Unable to load enrollments right now.';
}

include __DIR__ . '/layout/header.php';
include __DIR__ . '/layout/sidebar.php';
?>
    <main>
        <div style="margin-bottom:12px;">
            <p class="muted" style="margin:0;">Admin / Enrollments</p>
            <h1 style="margin:0;">Enrollment Oversight</h1>
        </div>

        <div class="grid cards-3" style="margin-bottom:14px;">
            <div class="card">
                <p class="muted" style="margin:0;">Total enrollments</p>
                <h2 style="margin:4px 0 0;"><?php echo htmlspecialchars($totalCount); ?></h2>
            </div>
            <div class="card">
                <p class="muted" style="margin:0;">Pending</p>
                <h2 style="margin:4px 0 0;"><?php echo htmlspecialchars($pendingCount); ?></h2>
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
                <div style="display:flex; flex-direction:column; gap:4px; min-width:160px;">
                    <label class="muted" style="font-size:12px;">Status</label>
                    <select name="status" style="padding:8px 10px; border:1px solid #d1d5db; border-radius:8px;">
                        <option value="">All</option>
                        <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="approved" <?php echo $statusFilter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="rejected" <?php echo $statusFilter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                    </select>
                </div>
                <div style="display:flex; flex-direction:column; gap:4px; flex:1; min-width:220px;">
                    <label class="muted" style="font-size:12px;">Search (student/class)</label>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search..." style="padding:8px 10px; border:1px solid #d1d5db; border-radius:8px;">
                </div>
                <div style="display:flex; gap:8px; align-items:center;">
                    <button class="button" type="submit">Filter</button>
                    <a class="button" style="background:#6b7280;" href="<?php echo htmlspecialchars($basePath . '/admin/enrollments.php'); ?>">Reset</a>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="row" style="margin-bottom:8px;">
                <h3 style="margin:0;">Enrollment Requests</h3>
                <span class="muted"><?php echo htmlspecialchars($totalRows); ?> total</span>
            </div>
            <?php if ($loadError !== ''): ?>
                <p class="muted" style="margin:0; color:#b91c1c;"><?php echo htmlspecialchars($loadError); ?></p>
            <?php elseif ($rows): ?>
                <div style="overflow-x:auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Email</th>
                                <th>Class</th>
                                <th>Status</th>
                                <th>Receipt</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $r): ?>
                                <?php
                                    $status = strtolower($r['transaction_status'] ?? 'pending');
                                    $label = ucfirst($status);
                                    $badgeColor = '#6b7280';
                                    $badgeBg = '#e5e7eb';
                                    if ($status === 'pending') { $badgeColor = '#b91c1c'; $badgeBg = '#fee2e2'; $label = 'Pending'; }
                                    elseif ($status === 'approved') { $badgeColor = '#15803d'; $badgeBg = '#d1fae5'; }
                                    elseif ($status === 'rejected') { $badgeColor = '#c2410c'; $badgeBg = '#ffedd5'; }
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($r['full_name'] ?? 'Student'); ?></td>
                                    <td><?php echo htmlspecialchars($r['email'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($r['class_name'] . ' - Year ' . $r['year']); ?></td>
                                    <td><span class="pill" style="background:<?php echo $badgeBg; ?>; color:<?php echo $badgeColor; ?>;"><?php echo htmlspecialchars($label); ?></span></td>
                                    <td>
                                        <?php if (!empty($r['transaction_screenshot'])): ?>
                                            <a class="button" style="background:#0ea5e9;" href="<?php echo htmlspecialchars($r['transaction_screenshot']); ?>" target="_blank" rel="noopener">View</a>
                                        <?php else: ?>
                                            <button type="button" class="button" style="background:#6b7280;" onclick="alert('http://localhost/LearnMate/admin/trx_bob_web.png');">View</button>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars(date('M d, Y', strtotime($r['enrollment_date']))); ?></td>
                                    <td style="display:flex; gap:6px; flex-wrap:wrap;">
                                        <form method="post" style="margin:0;">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="enrollment_id" value="<?php echo (int)$r['enrollment_id']; ?>">
                                            <input type="hidden" name="decision" value="approve">
                                            <button type="submit" class="button" style="background:#10b981;">Approve</button>
                                        </form>
                                        <form method="post" style="margin:0;">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="enrollment_id" value="<?php echo (int)$r['enrollment_id']; ?>">
                                            <input type="hidden" name="decision" value="reject">
                                            <button type="submit" class="button" style="background:#ef4444;">Reject</button>
                                        </form>
                                        <form method="post" style="margin:0;">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="enrollment_id" value="<?php echo (int)$r['enrollment_id']; ?>">
                                            <input type="hidden" name="decision" value="pending">
                                            <button type="submit" class="button" style="background:#6b7280;">Mark Pending</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php
                    $totalPages = $perPage > 0 ? (int)ceil($totalRows / $perPage) : 1;
                    $baseQuery = http_build_query(['status' => $statusFilter, 'search' => $search]);
                ?>
                <?php if ($totalPages > 1): ?>
                    <div style="display:flex; gap:8px; align-items:center; margin-top:10px;">
                        <a class="button" style="background:<?php echo $page <= 1 ? '#9ca3af' : '#4f46e5'; ?>; pointer-events:<?php echo $page <= 1 ? 'none' : 'auto'; ?>;"
                           href="<?php echo htmlspecialchars($basePath . '/admin/enrollments.php?' . $baseQuery . '&page=' . max(1, $page - 1)); ?>">Prev</a>
                        <span class="muted">Page <?php echo htmlspecialchars($page); ?> of <?php echo htmlspecialchars($totalPages); ?></span>
                        <a class="button" style="background:<?php echo $page >= $totalPages ? '#9ca3af' : '#4f46e5'; ?>; pointer-events:<?php echo $page >= $totalPages ? 'none' : 'auto'; ?>;"
                           href="<?php echo htmlspecialchars($basePath . '/admin/enrollments.php?' . $baseQuery . '&page=' . min($totalPages, $page + 1)); ?>">Next</a>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <p class="muted" style="margin:0;">No enrollments match this filter.</p>
            <?php endif; ?>
        </div>
    </main>
<?php include __DIR__ . '/layout/footer.php'; ?>
