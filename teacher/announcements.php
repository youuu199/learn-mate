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
$message = '';
$filterClassId = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;
$search = trim($_GET['search'] ?? '');
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 8;
$totalRows = 0;
$totalPages = 1;

// class options
$classOptions = [];
try {
    $stmt = $pdo->prepare("SELECT class_id, class_name, year FROM Classes WHERE main_teacher_id = ? ORDER BY class_name");
    $stmt->execute([$teacherId]);
    $classOptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Teacher announcements class options failed: ' . $e->getMessage());
}

// create announcement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    $text = trim($_POST['announcement_text'] ?? '');
    $classId = (int)($_POST['class_id'] ?? 0);

    if ($text === '' || $classId <= 0) {
        $message = 'Announcement and class are required.';
    } else {
        try {
            $check = $pdo->prepare("SELECT 1 FROM Classes WHERE class_id = ? AND main_teacher_id = ? LIMIT 1");
            $check->execute([$classId, $teacherId]);
            if ($check->fetchColumn()) {
                $stmt = $pdo->prepare("INSERT INTO Announcements (class_id, announcement_text, posted_by, post_date) VALUES (?, ?, ?, NOW())");
                $stmt->execute([$classId, $text, $teacherId]);
                header('Location: ' . $basePath . '/teacher/announcements.php?created=1');
                exit;
            } else {
                $message = 'Invalid class selection.';
            }
        } catch (PDOException $e) {
            error_log('Teacher announcement create failed: ' . $e->getMessage());
            $message = 'Unable to post announcement.';
        }
    }
}

// update announcement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
    $announcementId = (int)($_POST['announcement_id'] ?? 0);
    $text = trim($_POST['announcement_text'] ?? '');
    $classId = (int)($_POST['class_id'] ?? 0);

    if ($announcementId <= 0 || $text === '' || $classId <= 0) {
        $message = 'Announcement and class are required.';
    } else {
        try {
            $check = $pdo->prepare("SELECT 1 FROM Classes WHERE class_id = ? AND main_teacher_id = ? LIMIT 1");
            $check->execute([$classId, $teacherId]);
            if ($check->fetchColumn()) {
                $stmt = $pdo->prepare("
                    UPDATE Announcements a
                    JOIN Classes c ON c.class_id = a.class_id
                    SET a.announcement_text = ?, a.class_id = ?
                    WHERE a.announcement_id = ? AND c.main_teacher_id = ?
                ");
                $stmt->execute([$text, $classId, $announcementId, $teacherId]);
                header('Location: ' . $basePath . '/teacher/announcements.php?updated=1');
                exit;
            } else {
                $message = 'Invalid class selection.';
            }
        } catch (PDOException $e) {
            error_log('Teacher announcement update failed: ' . $e->getMessage());
            $message = 'Unable to update announcement.';
        }
    }
}

// delete announcement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $announcementId = (int)($_POST['announcement_id'] ?? 0);
    if ($announcementId > 0) {
        try {
            $stmt = $pdo->prepare("
                DELETE a FROM Announcements a
                JOIN Classes c ON c.class_id = a.class_id
                WHERE a.announcement_id = ? AND c.main_teacher_id = ?
            ");
            $stmt->execute([$announcementId, $teacherId]);
            header('Location: ' . $basePath . '/teacher/announcements.php?deleted=1');
            exit;
        } catch (PDOException $e) {
            error_log('Teacher announcement delete failed: ' . $e->getMessage());
            $message = 'Unable to delete announcement.';
        }
    }
}

// list announcements
$announcements = [];
try {
    $where = " WHERE c.main_teacher_id = :teacher_id ";
    $params = ['teacher_id' => $teacherId];
    if ($filterClassId > 0) {
        $where .= " AND c.class_id = :class_id ";
        $params['class_id'] = $filterClassId;
    }
    if ($search !== '') {
        $where .= " AND (a.announcement_text LIKE :search OR c.class_name LIKE :search) ";
        $params['search'] = '%' . $search . '%';
    }

    $countStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM Announcements a
        JOIN Classes c ON c.class_id = a.class_id
        $where
    ");
    $countStmt->execute($params);
    $totalRows = (int)$countStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($totalRows / $perPage));
    if ($page > $totalPages) $page = $totalPages;

    $stmt = $pdo->prepare("
        SELECT a.announcement_id, a.announcement_text, a.post_date, a.posted_by, c.class_id, c.class_name, c.year
        FROM Announcements a
        JOIN Classes c ON c.class_id = a.class_id
        $where
        ORDER BY a.announcement_id DESC
        LIMIT :limit OFFSET :offset
    ");
    foreach ($params as $key => $value) {
        $stmt->bindValue(':' . $key, $value);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
    $stmt->execute();
    $announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Teacher announcements list failed: ' . $e->getMessage());
}

$pageTitle = 'Announcements';
include __DIR__ . '/layout/header.php';
include __DIR__ . '/layout/sidebar.php';
?>
    <main>
        <div style="display:flex; align-items:center; gap:12px; justify-content:space-between; flex-wrap:wrap; margin-bottom:12px;">
            <div>
                <div class="muted" style="font-size:13px; margin-bottom:4px;">Classes / Announcements</div>
                <h1 style="margin:0;">Announcements</h1>
            </div>
            <a class="button" href="<?php echo htmlspecialchars($basePath . '/teacher/manage-class.php'); ?>">Back to Classes</a>
        </div>

        <?php if (isset($_GET['created'])): ?>
            <div class="card" id="flash-msg" style="background:#ecfdf3; color:#15803d; border:1px solid #d1fae5; margin-bottom:12px;">
                Announcement posted.
            </div>
        <?php elseif (isset($_GET['updated'])): ?>
            <div class="card" id="flash-msg" style="background:#ecfdf3; color:#15803d; border:1px solid #d1fae5; margin-bottom:12px;">
                Announcement updated.
            </div>
        <?php elseif (isset($_GET['deleted'])): ?>
            <div class="card" id="flash-msg" style="background:#ecfdf3; color:#15803d; border:1px solid #d1fae5; margin-bottom:12px;">
                Announcement deleted.
            </div>
        <?php elseif ($message !== ''): ?>
            <div class="card" id="flash-msg" style="background:#fef2f2; color:#b91c1c; border:1px solid #fee2e2; margin-bottom:12px;">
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
            <h2 style="margin-top:0;">Post Announcement</h2>
            <form method="post" style="display:grid; gap:10px; max-width:520px;">
                <input type="hidden" name="action" value="create">
                <div>
                    <label class="muted" style="font-size:12px;">Announcement</label>
                    <textarea name="announcement_text" rows="3" required style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;"></textarea>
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
                <button type="submit" class="button" style="width:max-content; background:#4f46e5;">Post</button>
            </form>
        </div>

        <div class="card" style="margin-bottom:14px;">
            <h2 style="margin-top:0;">My Announcements</h2>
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
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search announcement or class" style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                </div>
                <div style="display:flex; gap:8px; align-items:center;">
                    <button type="submit" class="button" style="background:#4f46e5;">Apply</button>
                    <a class="button" href="<?php echo htmlspecialchars($basePath . '/teacher/announcements.php'); ?>" style="background:#6b7280;">Reset</a>
                </div>
            </form>
            <?php if (!empty($announcements)): ?>
                <div style="overflow-x:auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Class</th>
                                <th>Posted</th>
                                <th>Announcement</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($announcements as $a): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($a['class_name'] . ' - Year ' . $a['year']); ?></td>
                                    <td><?php echo htmlspecialchars($a['post_date']); ?></td>
                                    <td><?php echo nl2br(htmlspecialchars($a['announcement_text'])); ?></td>
                                    <td>
                                        <button
                                            type="button"
                                            class="button js-edit-announcement"
                                            style="padding:6px 10px; background:#0ea5e9;"
                                            data-id="<?php echo (int)$a['announcement_id']; ?>"
                                            data-text="<?php echo htmlspecialchars($a['announcement_text'], ENT_QUOTES); ?>"
                                            data-class-id="<?php echo (int)$a['class_id']; ?>"
                                        >Edit</button>
                                        <form method="post" style="display:inline;" onsubmit="return confirm('Delete this announcement?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="announcement_id" value="<?php echo (int)$a['announcement_id']; ?>">
                                            <button type="submit" class="button" style="padding:6px 10px; background:#ef4444;">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="muted" style="margin:0;">No announcements yet.</p>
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
                    <a class="button" style="background:#e5e7eb; color:#111827;" href="<?php echo htmlspecialchars($basePath . '/teacher/announcements.php?page=' . $prev . $filterQueryString); ?>">Prev</a>
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <a class="button" style="<?php echo $p === $page ? 'background:#4f46e5;' : 'background:#e5e7eb; color:#111827;'; ?>" href="<?php echo htmlspecialchars($basePath . '/teacher/announcements.php?page=' . $p . $filterQueryString); ?>"><?php echo $p; ?></a>
                        <?php if ($p >= 5 && $p < $totalPages) { echo '<span class="muted" style="padding:6px 4px;">...</span>'; $p = $totalPages - 1; } ?>
                    <?php endfor; ?>
                    <a class="button" style="background:#e5e7eb; color:#111827;" href="<?php echo htmlspecialchars($basePath . '/teacher/announcements.php?page=' . $next . $filterQueryString); ?>">Next</a>
                </div>
            </div>
        <?php endif; ?>
    </main>

        <div id="editAnnouncementModal" style="position:fixed; inset:0; background:rgba(15,23,42,0.55); display:none; align-items:center; justify-content:center; padding:20px; z-index:60;">
            <div class="card" style="width:min(520px, 100%);">
                <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:8px;">
                    <h3 style="margin:0;">Edit Announcement</h3>
                    <button type="button" class="button js-close-announcement-modal" style="background:#6b7280;">Close</button>
                </div>
                <form method="post" style="display:grid; gap:10px;">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="announcement_id" id="edit-announcement-id" value="">
                    <div>
                        <label class="muted" style="font-size:12px;">Announcement</label>
                        <textarea name="announcement_text" id="edit-announcement-text" rows="4" required style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;"></textarea>
                    </div>
                    <div>
                        <label class="muted" style="font-size:12px;">Class</label>
                        <select name="class_id" id="edit-announcement-class" required style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                            <option value="">Select a class</option>
                            <?php foreach ($classOptions as $opt): ?>
                                <option value="<?php echo (int)$opt['class_id']; ?>">
                                    <?php echo htmlspecialchars($opt['class_name'] . ' - Year ' . $opt['year']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="display:flex; gap:8px;">
                        <button type="submit" class="button" style="background:#4f46e5;">Save</button>
                        <button type="button" class="button js-close-announcement-modal" style="background:#6b7280;">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
        <script>
        (function(){
            var modal = document.getElementById('editAnnouncementModal');
            var closeBtns = Array.prototype.slice.call(document.querySelectorAll('.js-close-announcement-modal'));
            var editButtons = Array.prototype.slice.call(document.querySelectorAll('.js-edit-announcement'));
            var idInput = document.getElementById('edit-announcement-id');
            var textInput = document.getElementById('edit-announcement-text');
            var classSelect = document.getElementById('edit-announcement-class');

            function openModal(data){
                if (!modal) return;
                if (idInput) idInput.value = data.id || '';
                if (textInput) textInput.value = data.text || '';
                if (classSelect) classSelect.value = data.classId || '';
                modal.style.display = 'flex';
            }

            function closeModal(){
                if (!modal) return;
                modal.style.display = 'none';
            }

            editButtons.forEach(function(btn){
                btn.addEventListener('click', function(){
                    openModal({
                        id: btn.getAttribute('data-id'),
                        text: btn.getAttribute('data-text'),
                        classId: btn.getAttribute('data-class-id')
                    });
                });
            });

            closeBtns.forEach(function(btn){
                btn.addEventListener('click', closeModal);
            });

            if (modal) {
                modal.addEventListener('click', function(evt){
                    if (evt.target === modal) closeModal();
                });
            }
        })();
        </script>
<?php include __DIR__ . '/layout/footer.php'; ?>
