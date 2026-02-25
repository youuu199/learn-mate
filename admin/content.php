<?php
require_once __DIR__ . '/_common.php';

$pageTitle = 'Content Oversight';

$tab = $_GET['tab'] ?? 'assignments';
$search = trim($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;
$loadError = '';
$message = '';
$messageType = '';

function fetchRows(PDO $pdo, string $table, string $searchCol, string $searchVal, array $fields, int $limit, int $offset, int &$totalRows)
{
    $where = '';
    $params = [];
    if ($searchVal !== '') {
        $where = "WHERE $searchCol LIKE ?";
        $params[] = '%' . $searchVal . '%';
    }
    $countSql = "SELECT COUNT(*) FROM $table $where";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $totalRows = (int)$countStmt->fetchColumn();

    $sql = "SELECT " . implode(', ', $fields) . " FROM $table $where ORDER BY 1 DESC LIMIT :limit OFFSET :offset";
    $stmt = $pdo->prepare($sql);
    $bindIndex = 1;
    foreach ($params as $val) {
        $stmt->bindValue($bindIndex, $val, PDO::PARAM_STR);
        $bindIndex++;
    }
    $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_content') {
    $contentType = $_POST['content_type'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $map = [
        'assignment' => ['table' => 'Assignments', 'pk' => 'assignment_id'],
        'quiz' => ['table' => 'Quizzes', 'pk' => 'quiz_id'],
        'material' => ['table' => 'Learning_Materials', 'pk' => 'material_id'],
        'announcement' => ['table' => 'Announcements', 'pk' => 'announcement_id'],
    ];
    if ($id > 0 && isset($map[$contentType])) {
        try {
            $stmt = $pdo->prepare("DELETE FROM {$map[$contentType]['table']} WHERE {$map[$contentType]['pk']} = ?");
            $stmt->execute([$id]);
            header('Location: ' . $basePath . '/admin/content.php?tab=' . urlencode($tab) . '&deleted=1');
            exit;
        } catch (PDOException $e) {
            error_log('Admin delete content failed: ' . $e->getMessage());
            $message = 'Unable to delete item.';
            $messageType = 'error';
        }
    } else {
        $message = 'Invalid item.';
        $messageType = 'error';
    }
}

if (isset($_GET['deleted'])) {
    $message = 'Item deleted.';
    $messageType = 'success';
}

$assignments = $quizzes = $materials = $announcements = [];
$totalRows = 0;
try {
    if ($tab === 'assignments') {
        $assignments = fetchRows($pdo, 'Assignments a JOIN Classes c ON c.class_id = a.class_id', 'a.title', $search, [
            'a.assignment_id',
            'a.title',
            'c.class_name',
            'a.due_date'
        ], $perPage, $offset, $totalRows);
    } elseif ($tab === 'quizzes') {
        $quizzes = fetchRows($pdo, 'Quizzes q JOIN Classes c ON c.class_id = q.class_id', 'q.title', $search, [
            'q.quiz_id',
            'q.title',
            'c.class_name',
            'q.due_date'
        ], $perPage, $offset, $totalRows);
    } elseif ($tab === 'materials') {
        $materials = fetchRows($pdo, 'Learning_Materials m JOIN Classes c ON c.class_id = m.class_id', 'm.title', $search, [
            'm.material_id',
            'm.title',
            'm.material_type',
            'c.class_name',
            'm.upload_date'
        ], $perPage, $offset, $totalRows);
    } else {
        $announcements = fetchRows($pdo, 'Announcements a JOIN Classes c ON c.class_id = a.class_id', 'a.announcement_text', $search, [
            'a.announcement_id',
            'a.announcement_text',
            'c.class_name',
            'a.post_date'
        ], $perPage, $offset, $totalRows);
        $tab = 'announcements';
    }
} catch (PDOException $e) {
    error_log('Admin content fetch failed: ' . $e->getMessage());
    $loadError = 'Unable to load content right now.';
}

include __DIR__ . '/layout/header.php';
include __DIR__ . '/layout/sidebar.php';
?>
    <main>
        <div style="margin-bottom:12px;">
            <p class="muted" style="margin:0;">Admin / Content</p>
            <h1 style="margin:0;">Content Oversight</h1>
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
            <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center; margin-bottom:8px;">
                <?php
                    $tabs = ['assignments' => 'Assignments', 'quizzes' => 'Quizzes', 'materials' => 'Materials', 'announcements' => 'Announcements'];
                    foreach ($tabs as $key => $label):
                        $active = $tab === $key;
                ?>
                    <a class="button" style="background:<?php echo $active ? '#4f46e5' : '#e5e7eb'; ?>; color:<?php echo $active ? '#fff' : '#111827'; ?>;"
                       href="<?php echo htmlspecialchars($basePath . '/admin/content.php?tab=' . $key); ?>"><?php echo htmlspecialchars($label); ?></a>
                <?php endforeach; ?>
            </div>
            <form method="get" style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap;">
                <input type="hidden" name="tab" value="<?php echo htmlspecialchars($tab); ?>">
                <div style="display:flex; flex-direction:column; gap:4px; flex:1; min-width:220px;">
                    <label class="muted" style="font-size:12px;">Search</label>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search..." style="padding:8px 10px; border:1px solid #d1d5db; border-radius:8px;">
                </div>
                <div style="display:flex; gap:8px; align-items:center;">
                    <button class="button" type="submit">Filter</button>
                    <a class="button" style="background:#6b7280;" href="<?php echo htmlspecialchars($basePath . '/admin/content.php?tab=' . $tab); ?>">Reset</a>
                </div>
            </form>
        </div>

        <div class="card">
            <?php if ($loadError !== ''): ?>
                <p class="muted" style="margin:0; color:#b91c1c;"><?php echo htmlspecialchars($loadError); ?></p>
            <?php elseif ($tab === 'assignments'): ?>
                <h3 style="margin-top:0;">Assignments</h3>
                <?php if ($assignments): ?>
                    <div style="overflow-x:auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Title</th>
                                    <th>Class</th>
                                    <th>Due</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($assignments as $a): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($a['assignment_id']); ?></td>
                                        <td><?php echo htmlspecialchars($a['title']); ?></td>
                                        <td><?php echo htmlspecialchars($a['class_name'] ?? ''); ?></td>
                                        <td><?php echo htmlspecialchars($a['due_date'] ?? '—'); ?></td>
                                        <td>
                                            <form method="post" style="margin:0;">
                                                <input type="hidden" name="action" value="delete_content">
                                                <input type="hidden" name="content_type" value="assignment">
                                                <input type="hidden" name="id" value="<?php echo (int)$a['assignment_id']; ?>">
                                                <button type="submit" class="button" style="background:#ef4444;">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="muted" style="margin:0;">No assignments found.</p>
                <?php endif; ?>

            <?php elseif ($tab === 'quizzes'): ?>
                <h3 style="margin-top:0;">Quizzes</h3>
                <?php if ($quizzes): ?>
                    <div style="overflow-x:auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Title</th>
                                    <th>Class</th>
                                    <th>Due</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($quizzes as $q): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($q['quiz_id']); ?></td>
                                        <td><?php echo htmlspecialchars($q['title']); ?></td>
                                        <td><?php echo htmlspecialchars($q['class_name'] ?? ''); ?></td>
                                        <td><?php echo htmlspecialchars($q['due_date'] ?? '—'); ?></td>
                                        <td>
                                            <form method="post" style="margin:0;">
                                                <input type="hidden" name="action" value="delete_content">
                                                <input type="hidden" name="content_type" value="quiz">
                                                <input type="hidden" name="id" value="<?php echo (int)$q['quiz_id']; ?>">
                                                <button type="submit" class="button" style="background:#ef4444;">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="muted" style="margin:0;">No quizzes found.</p>
                <?php endif; ?>

            <?php elseif ($tab === 'materials'): ?>
                <h3 style="margin-top:0;">Learning Materials</h3>
                <?php if ($materials): ?>
                    <div style="overflow-x:auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Title</th>
                                    <th>Type</th>
                                    <th>Class</th>
                                    <th>Uploaded</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($materials as $m): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($m['material_id']); ?></td>
                                        <td><?php echo htmlspecialchars($m['title']); ?></td>
                                        <td><?php echo htmlspecialchars($m['material_type']); ?></td>
                                        <td><?php echo htmlspecialchars($m['class_name'] ?? ''); ?></td>
                                        <td><?php echo htmlspecialchars($m['upload_date'] ?? ''); ?></td>
                                        <td>
                                            <form method="post" style="margin:0;">
                                                <input type="hidden" name="action" value="delete_content">
                                                <input type="hidden" name="content_type" value="material">
                                                <input type="hidden" name="id" value="<?php echo (int)$m['material_id']; ?>">
                                                <button type="submit" class="button" style="background:#ef4444;">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="muted" style="margin:0;">No materials found.</p>
                <?php endif; ?>

            <?php else: ?>
                <h3 style="margin-top:0;">Announcements</h3>
                <?php if ($announcements): ?>
                    <div style="overflow-x:auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Class</th>
                                    <th>Text</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($announcements as $a): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($a['announcement_id']); ?></td>
                                        <td><?php echo htmlspecialchars($a['class_name'] ?? ''); ?></td>
                                        <td><?php echo htmlspecialchars(mb_strimwidth($a['announcement_text'], 0, 80, '...')); ?></td>
                                        <td><?php echo htmlspecialchars($a['post_date'] ?? ''); ?></td>
                                        <td>
                                            <form method="post" style="margin:0;">
                                                <input type="hidden" name="action" value="delete_content">
                                                <input type="hidden" name="content_type" value="announcement">
                                                <input type="hidden" name="id" value="<?php echo (int)$a['announcement_id']; ?>">
                                                <button type="submit" class="button" style="background:#ef4444;">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="muted" style="margin:0;">No announcements found.</p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php
            $totalPages = $perPage > 0 ? (int)ceil($totalRows / $perPage) : 1;
            $baseQuery = http_build_query(['tab' => $tab, 'search' => $search]);
        ?>
        <?php if ($totalPages > 1): ?>
            <div class="card" style="margin-top:12px;">
                <div style="display:flex; gap:8px; align-items:center;">
                    <a class="button" style="background:<?php echo $page <= 1 ? '#9ca3af' : '#4f46e5'; ?>; pointer-events:<?php echo $page <= 1 ? 'none' : 'auto'; ?>;"
                       href="<?php echo htmlspecialchars($basePath . '/admin/content.php?' . $baseQuery . '&page=' . max(1, $page - 1)); ?>">Prev</a>
                    <span class="muted">Page <?php echo htmlspecialchars($page); ?> of <?php echo htmlspecialchars($totalPages); ?></span>
                    <a class="button" style="background:<?php echo $page >= $totalPages ? '#9ca3af' : '#4f46e5'; ?>; pointer-events:<?php echo $page >= $totalPages ? 'none' : 'auto'; ?>;"
                       href="<?php echo htmlspecialchars($basePath . '/admin/content.php?' . $baseQuery . '&page=' . min($totalPages, $page + 1)); ?>">Next</a>
                </div>
            </div>
        <?php endif; ?>
    </main>
<?php include __DIR__ . '/layout/footer.php'; ?>
