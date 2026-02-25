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
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

// handle approve/reject actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $decision = strtolower($_POST['decision'] ?? '');
    $enrollmentId = (int)($_POST['enrollment_id'] ?? 0);
    $returnPage = (int)($_POST['return_page'] ?? 1);
    $statusMap = [
        'approve' => 'approved',
        'approved' => 'approved',
        'reject' => 'rejected',
        'rejected' => 'rejected',
        'pending' => 'pending'
    ];
    if (isset($statusMap[$decision]) && $enrollmentId > 0) {
        try {
            $stmt = $pdo->prepare("
                UPDATE Enrollments e
                JOIN Classes c ON c.class_id = e.class_id
                SET e.transaction_status = ?
                WHERE e.enrollment_id = ? AND c.main_teacher_id = ?
            ");
            $stmt->execute([$statusMap[$decision], $enrollmentId, $teacherId]);
        } catch (PDOException $e) {
            error_log('Teacher enrollment decision failed: ' . $e->getMessage());
        }
    }
    header('Location: ' . $basePath . '/teacher/enroll-requests.php?page=' . urlencode($returnPage));
    exit;
}

// pull requests (pending first, then recent)
$requests = [];
$totalRows = 0;
try {
    $countStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM Enrollments e
        JOIN Classes c ON c.class_id = e.class_id
        WHERE c.main_teacher_id = ?
    ");
    $countStmt->execute([$teacherId]);
    $totalRows = (int)$countStmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT
            e.enrollment_id,
            e.enrollment_date,
            e.user_id,
            e.transaction_status,
            e.transaction_screenshot,
            u.full_name,
            c.class_id,
            c.class_name,
            c.year
        FROM Enrollments e
        JOIN Classes c ON c.class_id = e.class_id
        LEFT JOIN Users u ON u.user_id = e.user_id
        WHERE c.main_teacher_id = :teacher_id
        ORDER BY (LOWER(COALESCE(e.transaction_status, 'pending')) = 'pending') DESC,
                 e.enrollment_date DESC,
                 e.enrollment_id DESC
        LIMIT :limit OFFSET :offset
    ");
    $stmt->bindValue(':teacher_id', $teacherId, PDO::PARAM_INT);
    $stmt->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
    $stmt->execute();
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Teacher enrollment requests fetch failed: ' . $e->getMessage());
}

// counts for badge
$pendingCount = 0;
foreach ($requests as $req) {
    $status = strtolower($req['transaction_status'] ?? 'pending');
    if ($status === 'pending') $pendingCount++;
}

$pageTitle = 'Enrollment Requests';
include __DIR__ . '/layout/header.php';
include __DIR__ . '/layout/sidebar.php';
?>
    <main>
        <div style="display:flex; align-items:center; gap:12px; justify-content:space-between; flex-wrap:wrap; margin-bottom:12px;">
            <h1 style="margin:0;">Enrollment Requests</h1>
            <div style="display:flex; gap:8px; align-items:center;">
                <?php if ($pendingCount > 0): ?>
                    <span class="pill pill-blue" style="background:#fee2e2; color:#b91c1c;">Pending: <?php echo htmlspecialchars($pendingCount); ?></span>
                <?php endif; ?>
                <a class="button" href="<?php echo htmlspecialchars($basePath . '/teacher/manage-class.php'); ?>">Back to Classes</a>
            </div>
        </div>

        <div class="card">
            <?php if (!empty($requests)): ?>
                <div style="overflow-x:auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Class</th>
                                <th>Year</th>
                                <th>Status</th>
                                <th>Requested On</th>
                                <th>Receipt</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($requests as $req): ?>
                                <?php
                                    $status = strtolower($req['transaction_status'] ?? 'pending');
                                    $statusLabel = ucfirst($status);
                                    $rowColor = '#fff';
                                    $pillColor = '#6b7280';
                                    $pillBg = '#e5e7eb';
                                    if ($status === 'pending') { $rowColor = '#fef2f2'; $pillColor = '#b91c1c'; $pillBg = '#fee2e2'; $statusLabel = 'Pending'; }
                                    elseif ($status === 'approved') { $rowColor = '#ecfdf3'; $pillColor = '#15803d'; $pillBg = '#d1fae5'; }
                                    elseif ($status === 'rejected') { $rowColor = '#fff7ed'; $pillColor = '#c2410c'; $pillBg = '#ffedd5'; }
                                ?>
                                <tr style="background:<?php echo $rowColor; ?>;">
                                    <td><?php echo htmlspecialchars($req['full_name'] ?: 'Student #' . $req['user_id']); ?></td>
                                    <td><?php echo htmlspecialchars($req['class_name']); ?></td>
                                    <td><?php echo htmlspecialchars($req['year']); ?></td>
                                    <td><span class="pill" style="background:<?php echo $pillBg; ?>; color:<?php echo $pillColor; ?>;"><?php echo htmlspecialchars($statusLabel); ?></span></td>
                                    <td><?php echo htmlspecialchars(date('M d, Y', strtotime($req['enrollment_date']))); ?></td>
                                    <td>
                                        <?php if (!empty($req['transaction_screenshot'])): ?>
                                            <a class="button" style="background:#0ea5e9;" href="<?php echo htmlspecialchars($req['transaction_screenshot']); ?>" target="_blank" rel="noopener">View</a>
                                        <?php else: ?>
                                            <span class="muted">None</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                                        <?php if ($status === 'pending'): ?>
                                            <form method="post" style="margin:0;">
                                                <input type="hidden" name="enrollment_id" value="<?php echo (int)$req['enrollment_id']; ?>">
                                                <input type="hidden" name="return_page" value="<?php echo (int)$page; ?>">
                                                <input type="hidden" name="decision" value="approve">
                                                <button type="submit" class="button" style="background:#10b981;">Approve</button>
                                            </form>
                                            <form method="post" style="margin:0;">
                                                <input type="hidden" name="enrollment_id" value="<?php echo (int)$req['enrollment_id']; ?>">
                                                <input type="hidden" name="return_page" value="<?php echo (int)$page; ?>">
                                                <input type="hidden" name="decision" value="reject">
                                                <button type="submit" class="button" style="background:#ef4444;">Reject</button>
                                            </form>
                                        <?php endif; ?>
                                        <form method="post" style="margin:0; display:flex; gap:6px; align-items:center;">
                                            <input type="hidden" name="enrollment_id" value="<?php echo (int)$req['enrollment_id']; ?>">
                                            <input type="hidden" name="return_page" value="<?php echo (int)$page; ?>">
                                            <select name="decision" style="padding:8px 10px; border:1px solid #d1d5db; border-radius:8px; font-size:13px;">
                                                <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="approved" <?php echo $status === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                                <option value="rejected" <?php echo $status === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                            </select>
                                            <button type="submit" class="button" style="background:#4f46e5;">Edit</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php
                    $totalPages = $perPage > 0 ? (int)ceil($totalRows / $perPage) : 1;
                ?>
                <?php if ($totalPages > 1): ?>
                    <div style="display:flex; gap:8px; align-items:center; margin-top:10px;">
                        <a class="button" style="background:<?php echo $page <= 1 ? '#9ca3af' : '#4f46e5'; ?>; pointer-events:<?php echo $page <= 1 ? 'none' : 'auto'; ?>;"
                           href="<?php echo htmlspecialchars($basePath . '/teacher/enroll-requests.php?page=' . max(1, $page - 1)); ?>">Prev</a>
                        <span class="muted">Page <?php echo htmlspecialchars($page); ?> of <?php echo htmlspecialchars($totalPages); ?></span>
                        <a class="button" style="background:<?php echo $page >= $totalPages ? '#9ca3af' : '#4f46e5'; ?>; pointer-events:<?php echo $page >= $totalPages ? 'none' : 'auto'; ?>;"
                           href="<?php echo htmlspecialchars($basePath . '/teacher/enroll-requests.php?page=' . min($totalPages, $page + 1)); ?>">Next</a>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <p class="muted" style="margin:0;">No enrollment requests found.</p>
            <?php endif; ?>
        </div>
    </main>
<?php include __DIR__ . '/layout/footer.php'; ?>
