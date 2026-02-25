<?php
require_once __DIR__ . '/_common.php';

$pageTitle = 'Messages';

$search = trim($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;
$message = '';
$messageType = '';

// handle delete contact message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_contact') {
    $contactId = (int)($_POST['contact_id'] ?? 0);
    if ($contactId > 0) {
        try {
            $stmt = $pdo->prepare("DELETE FROM Contact WHERE contact_id = ?");
            $stmt->execute([$contactId]);
            header('Location: ' . $basePath . '/admin/messages.php?deleted=1&search=' . urlencode($search));
            exit;
        } catch (PDOException $e) {
            error_log('Admin delete contact message failed: ' . $e->getMessage());
            $message = 'Unable to delete contact message.';
            $messageType = 'error';
        }
    }
}

if (isset($_GET['deleted'])) {
    $message = 'Contact message deleted.';
    $messageType = 'success';
}

// fetch latest contact messages (for quick delete)
$messages = [];
$totalRows = 0;
try {
    $where = '';
    $params = [];
    if ($search !== '') {
        $where = "WHERE (c.contact_name LIKE :search_name OR c.contact_email LIKE :search_email OR c.subject LIKE :search_subject OR c.message LIKE :search_message)";
        $params[':search_name'] = '%' . $search . '%';
        $params[':search_email'] = '%' . $search . '%';
        $params[':search_subject'] = '%' . $search . '%';
        $params[':search_message'] = '%' . $search . '%';
    }
    $countStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM Contact c
        $where
    ");
    foreach ($params as $key => $val) {
        $countStmt->bindValue($key, $val, PDO::PARAM_STR);
    }
    $countStmt->execute();
    $totalRows = (int)$countStmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT c.contact_id, c.contact_name, c.contact_email, c.contact_phone, c.subject, c.message
        FROM Contact c
        $where
        ORDER BY c.contact_id DESC
        LIMIT :limit OFFSET :offset
    ");
    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
    $stmt->execute();
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Admin contact messages fetch failed: ' . $e->getMessage());
}

include __DIR__ . '/layout/header.php';
include __DIR__ . '/layout/sidebar.php';
?>
    <main>
        <div style="margin-bottom:12px;">
            <p class="muted" style="margin:0;">Admin / Messages</p>
            <h1 style="margin:0;">Contact Messages</h1>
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
                <div style="display:flex; flex-direction:column; gap:4px; flex:1; min-width:220px;">
                    <label class="muted" style="font-size:12px;">Search messages</label>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by name, email, subject, or message..." style="padding:8px 10px; border:1px solid #d1d5db; border-radius:8px;">
                </div>
                <div style="display:flex; gap:8px; align-items:center;">
                    <button class="button" type="submit">Filter</button>
                    <a class="button" style="background:#6b7280;" href="<?php echo htmlspecialchars($basePath . '/admin/messages.php'); ?>">Reset</a>
                </div>
            </form>
        </div>


        <div class="card">
            <div class="row" style="margin-bottom:8px;">
                <h3 style="margin:0;">Contact Messages</h3>
                <span class="muted"><?php echo htmlspecialchars($totalRows); ?> total</span>
            </div>
            <?php if ($messages): ?>
                <div style="overflow-x:auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Subject</th>
                                <th>Message</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($messages as $m): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($m['contact_id']); ?></td>
                                    <td><?php echo htmlspecialchars($m['contact_name']); ?></td>
                                    <td><?php echo htmlspecialchars($m['contact_email']); ?></td>
                                    <td><?php echo htmlspecialchars($m['contact_phone'] ?: '-'); ?></td>
                                    <td><?php echo htmlspecialchars($m['subject']); ?></td>
                                    <td><?php echo htmlspecialchars(mb_strimwidth($m['message'], 0, 80, '...')); ?></td>
                                    <td style="display:flex; gap:6px; flex-wrap:wrap;">
                                        <form method="post" style="margin:0;">
                                            <input type="hidden" name="action" value="delete_contact">
                                            <input type="hidden" name="contact_id" value="<?php echo (int)$m['contact_id']; ?>">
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
                    $baseQuery = http_build_query(['search' => $search]);
                ?>
                <?php if ($totalPages > 1): ?>
                    <div style="display:flex; gap:8px; align-items:center; margin-top:10px;">
                        <a class="button" style="background:<?php echo $page <= 1 ? '#9ca3af' : '#4f46e5'; ?>; pointer-events:<?php echo $page <= 1 ? 'none' : 'auto'; ?>;"
                           href="<?php echo htmlspecialchars($basePath . '/admin/messages.php?' . $baseQuery . '&page=' . max(1, $page - 1)); ?>">Prev</a>
                        <span class="muted">Page <?php echo htmlspecialchars($page); ?> of <?php echo htmlspecialchars($totalPages); ?></span>
                        <a class="button" style="background:<?php echo $page >= $totalPages ? '#9ca3af' : '#4f46e5'; ?>; pointer-events:<?php echo $page >= $totalPages ? 'none' : 'auto'; ?>;"
                           href="<?php echo htmlspecialchars($basePath . '/admin/messages.php?' . $baseQuery . '&page=' . min($totalPages, $page + 1)); ?>">Next</a>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <p class="muted" style="margin:0;">No messages found.</p>
            <?php endif; ?>
        </div>
    </main>
<?php include __DIR__ . '/layout/footer.php'; ?>
