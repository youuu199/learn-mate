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
$messageType = '';
$filterClassId = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;
$search = trim($_GET['search'] ?? '');
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 8;
$totalRows = 0;
$totalPages = 1;

function lessonRedirect(string $basePath, array $params, string $flag): void
{
    $query = [];
    if (!empty($params['page'])) $query['page'] = (int)$params['page'];
    if (!empty($params['class_id'])) $query['class_id'] = (int)$params['class_id'];
    if (!empty($params['search'])) $query['search'] = (string)$params['search'];
    $query[$flag] = 1;
    header('Location: ' . $basePath . '/teacher/lessons.php?' . http_build_query($query));
    exit;
}

// class options
$classOptions = [];
try {
    $stmt = $pdo->prepare("SELECT class_id, class_name, year FROM Classes WHERE main_teacher_id = ? ORDER BY class_name");
    $stmt->execute([$teacherId]);
    $classOptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Teacher lessons class options failed: ' . $e->getMessage());
}

// create lesson
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    $title = trim($_POST['lesson_title'] ?? '');
    $description = trim($_POST['lesson_description'] ?? '');
    $lessonDate = trim($_POST['lesson_date'] ?? '');
    $classId = (int)($_POST['class_id'] ?? 0);
    $youtubeLink = trim($_POST['youtube_link'] ?? '');
    $pdfUrl = trim($_POST['pdf_url'] ?? '');
    $imageUrl = trim($_POST['image_url'] ?? '');
    $returnPage = (int)($_POST['return_page'] ?? 1);
    $returnClass = (int)($_POST['return_class_id'] ?? 0);
    $returnSearch = trim($_POST['return_search'] ?? '');

    if ($title === '' || $lessonDate === '' || $classId <= 0) {
        $message = 'Title, date, and class are required.';
        $messageType = 'error';
    } else {
        try {
            $check = $pdo->prepare("SELECT 1 FROM Classes WHERE class_id = ? AND main_teacher_id = ? LIMIT 1");
            $check->execute([$classId, $teacherId]);
            if ($check->fetchColumn()) {
                $stmt = $pdo->prepare("INSERT INTO Lessons (class_id, lesson_title, lesson_description, lesson_date, youtube_link, pdf_url, image_url, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $classId,
                    $title,
                    $description === '' ? null : $description,
                    $lessonDate,
                    $youtubeLink === '' ? null : $youtubeLink,
                    $pdfUrl === '' ? null : $pdfUrl,
                    $imageUrl === '' ? null : $imageUrl,
                    $teacherId
                ]);
                lessonRedirect($basePath, ['page' => $returnPage, 'class_id' => $returnClass, 'search' => $returnSearch], 'created');
            } else {
                $message = 'Invalid class selection.';
                $messageType = 'error';
            }
        } catch (PDOException $e) {
            error_log('Teacher lesson create failed: ' . $e->getMessage());
            $message = 'Unable to create lesson.';
            $messageType = 'error';
        }
    }
}

// update lesson
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
    $lessonId = (int)($_POST['lesson_id'] ?? 0);
    $title = trim($_POST['lesson_title'] ?? '');
    $description = trim($_POST['lesson_description'] ?? '');
    $lessonDate = trim($_POST['lesson_date'] ?? '');
    $classId = (int)($_POST['class_id'] ?? 0);
    $youtubeLink = trim($_POST['youtube_link'] ?? '');
    $pdfUrl = trim($_POST['pdf_url'] ?? '');
    $imageUrl = trim($_POST['image_url'] ?? '');
    $returnPage = (int)($_POST['return_page'] ?? 1);
    $returnClass = (int)($_POST['return_class_id'] ?? 0);
    $returnSearch = trim($_POST['return_search'] ?? '');

    if ($lessonId <= 0 || $title === '' || $lessonDate === '' || $classId <= 0) {
        $message = 'Title, date, and class are required.';
        $messageType = 'error';
    } else {
        try {
            $check = $pdo->prepare("SELECT 1 FROM Classes WHERE class_id = ? AND main_teacher_id = ? LIMIT 1");
            $check->execute([$classId, $teacherId]);
            if ($check->fetchColumn()) {
                $stmt = $pdo->prepare("
                    UPDATE Lessons l
                    JOIN Classes c ON c.class_id = l.class_id
                    SET l.lesson_title = ?, l.lesson_description = ?, l.lesson_date = ?, l.class_id = ?, l.youtube_link = ?, l.pdf_url = ?, l.image_url = ?
                    WHERE l.lesson_id = ? AND c.main_teacher_id = ?
                ");
                $stmt->execute([
                    $title,
                    $description === '' ? null : $description,
                    $lessonDate,
                    $classId,
                    $youtubeLink === '' ? null : $youtubeLink,
                    $pdfUrl === '' ? null : $pdfUrl,
                    $imageUrl === '' ? null : $imageUrl,
                    $lessonId,
                    $teacherId
                ]);
                lessonRedirect($basePath, ['page' => $returnPage, 'class_id' => $returnClass, 'search' => $returnSearch], 'updated');
            } else {
                $message = 'Invalid class selection.';
                $messageType = 'error';
            }
        } catch (PDOException $e) {
            error_log('Teacher lesson update failed: ' . $e->getMessage());
            $message = 'Unable to update lesson.';
            $messageType = 'error';
        }
    }
}

// delete lesson
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $lessonId = (int)($_POST['lesson_id'] ?? 0);
    $returnPage = (int)($_POST['return_page'] ?? 1);
    $returnClass = (int)($_POST['return_class_id'] ?? 0);
    $returnSearch = trim($_POST['return_search'] ?? '');
    if ($lessonId > 0) {
        try {
            $stmt = $pdo->prepare("
                DELETE l FROM Lessons l
                JOIN Classes c ON c.class_id = l.class_id
                WHERE l.lesson_id = ? AND c.main_teacher_id = ?
            ");
            $stmt->execute([$lessonId, $teacherId]);
            lessonRedirect($basePath, ['page' => $returnPage, 'class_id' => $returnClass, 'search' => $returnSearch], 'deleted');
        } catch (PDOException $e) {
            error_log('Teacher lesson delete failed: ' . $e->getMessage());
            $message = 'Unable to delete lesson.';
            $messageType = 'error';
        }
    }
}

// list lessons
$lessons = [];
try {
    $where = " WHERE c.main_teacher_id = :teacher_id ";
    $params = ['teacher_id' => $teacherId];
    if ($filterClassId > 0) {
        $where .= " AND c.class_id = :class_id ";
        $params['class_id'] = $filterClassId;
    }
    if ($search !== '') {
        $where .= " AND (l.lesson_title LIKE :search OR l.lesson_description LIKE :search) ";
        $params['search'] = '%' . $search . '%';
    }

    $countStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM Lessons l
        JOIN Classes c ON c.class_id = l.class_id
        $where
    ");
    $countStmt->execute($params);
    $totalRows = (int)$countStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($totalRows / $perPage));
    if ($page > $totalPages) $page = $totalPages;

    $stmt = $pdo->prepare("
        SELECT l.lesson_id, l.lesson_title, l.lesson_description, l.lesson_date, l.youtube_link, l.pdf_url, l.image_url, c.class_id, c.class_name, c.year
        FROM Lessons l
        JOIN Classes c ON c.class_id = l.class_id
        $where
        ORDER BY l.lesson_id DESC
        LIMIT :limit OFFSET :offset
    ");
    foreach ($params as $key => $value) {
        $stmt->bindValue(':' . $key, $value);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
    $stmt->execute();
    $lessons = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Teacher lessons list failed: ' . $e->getMessage());
}

$pageTitle = 'Lessons';
include __DIR__ . '/layout/header.php';
include __DIR__ . '/layout/sidebar.php';
?>
    <main>
        <div style="display:flex; align-items:center; gap:12px; justify-content:space-between; flex-wrap:wrap; margin-bottom:12px;">
            <div>
                <div class="muted" style="font-size:13px; margin-bottom:4px;">Classes / Lessons</div>
                <h1 style="margin:0;">Lessons</h1>
            </div>
            <a class="button" href="<?php echo htmlspecialchars($basePath . '/teacher/manage-class.php'); ?>">Back to Classes</a>
        </div>

        <?php if (isset($_GET['created'])): ?>
            <div class="card" id="flash-msg" style="background:#ecfdf3; color:#15803d; border:1px solid #d1fae5; margin-bottom:12px;">
                Lesson created.
            </div>
        <?php elseif (isset($_GET['updated'])): ?>
            <div class="card" id="flash-msg" style="background:#ecfdf3; color:#15803d; border:1px solid #d1fae5; margin-bottom:12px;">
                Lesson updated.
            </div>
        <?php elseif (isset($_GET['deleted'])): ?>
            <div class="card" id="flash-msg" style="background:#ecfdf3; color:#15803d; border:1px solid #d1fae5; margin-bottom:12px;">
                Lesson deleted.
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
            <h2 style="margin-top:0;">Create Lesson</h2>
            <form method="post" style="display:grid; gap:10px; max-width:640px;">
                <input type="hidden" name="action" value="create">
                <input type="hidden" name="return_page" value="<?php echo (int)$page; ?>">
                <input type="hidden" name="return_class_id" value="<?php echo (int)$filterClassId; ?>">
                <input type="hidden" name="return_search" value="<?php echo htmlspecialchars($search); ?>">
                <div>
                    <label class="muted" style="font-size:12px;">Lesson Title</label>
                    <input name="lesson_title" type="text" required style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                </div>
                <div>
                    <label class="muted" style="font-size:12px;">Description (optional)</label>
                    <textarea name="lesson_description" rows="3" style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;"></textarea>
                </div>
                <div style="display:grid; gap:10px; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));">
                    <div>
                        <label class="muted" style="font-size:12px;">Lesson Date</label>
                        <input name="lesson_date" type="date" required style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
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
                </div>
                <div style="display:grid; gap:10px; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));">
                    <div>
                        <label class="muted" style="font-size:12px;">YouTube Link (optional)</label>
                        <input name="youtube_link" type="url" placeholder="https://" style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                    </div>
                    <div>
                        <label class="muted" style="font-size:12px;">PDF URL (optional)</label>
                        <input name="pdf_url" type="url" placeholder="https://" style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                    </div>
                </div>
                <div>
                    <label class="muted" style="font-size:12px;">Image URL (optional)</label>
                    <input name="image_url" type="url" placeholder="https://" style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                </div>
                <button type="submit" class="button" style="width:max-content; background:#4f46e5;">Create</button>
            </form>
        </div>

        <div class="card" style="margin-bottom:14px;">
            <h2 style="margin-top:0;">My Lessons</h2>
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
                    <a class="button" href="<?php echo htmlspecialchars($basePath . '/teacher/lessons.php'); ?>" style="background:#6b7280;">Reset</a>
                </div>
            </form>
            <?php if (!empty($lessons)): ?>
                <div style="overflow-x:auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Lesson</th>
                                <th>Class</th>
                                <th>Date</th>
                                <th>Links</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lessons as $l): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($l['lesson_title']); ?></strong><br>
                                        <span class="muted"><?php echo htmlspecialchars($l['lesson_description'] ?: '-'); ?></span>
                                    </td>
                                    <td><?php echo htmlspecialchars($l['class_name'] . ' - Year ' . $l['year']); ?></td>
                                    <td><?php echo htmlspecialchars($l['lesson_date']); ?></td>
                                    <td>
                                        <?php if (!empty($l['youtube_link'])): ?>
                                            <a href="<?php echo htmlspecialchars($l['youtube_link']); ?>" target="_blank" rel="noopener">YouTube</a>
                                        <?php else: ?>
                                            <span class="muted">-</span>
                                        <?php endif; ?>
                                        <?php if (!empty($l['pdf_url'])): ?>
                                            <span class="muted"> | </span>
                                            <a href="<?php echo htmlspecialchars($l['pdf_url']); ?>" target="_blank" rel="noopener">PDF</a>
                                        <?php endif; ?>
                                        <?php if (!empty($l['image_url'])): ?>
                                            <span class="muted"> | </span>
                                            <a href="<?php echo htmlspecialchars($l['image_url']); ?>" target="_blank" rel="noopener">Image</a>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button
                                            type="button"
                                            class="button js-edit-lesson"
                                            style="padding:6px 10px; background:#0ea5e9;"
                                            data-id="<?php echo (int)$l['lesson_id']; ?>"
                                            data-title="<?php echo htmlspecialchars($l['lesson_title'], ENT_QUOTES); ?>"
                                            data-description="<?php echo htmlspecialchars($l['lesson_description'] ?? '', ENT_QUOTES); ?>"
                                            data-date="<?php echo htmlspecialchars($l['lesson_date']); ?>"
                                            data-class-id="<?php echo (int)$l['class_id']; ?>"
                                            data-youtube="<?php echo htmlspecialchars($l['youtube_link'] ?? '', ENT_QUOTES); ?>"
                                            data-pdf="<?php echo htmlspecialchars($l['pdf_url'] ?? '', ENT_QUOTES); ?>"
                                            data-image="<?php echo htmlspecialchars($l['image_url'] ?? '', ENT_QUOTES); ?>"
                                        >Edit</button>
                                        <form method="post" style="display:inline;" onsubmit="return confirm('Delete this lesson?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="lesson_id" value="<?php echo (int)$l['lesson_id']; ?>">
                                            <input type="hidden" name="return_page" value="<?php echo (int)$page; ?>">
                                            <input type="hidden" name="return_class_id" value="<?php echo (int)$filterClassId; ?>">
                                            <input type="hidden" name="return_search" value="<?php echo htmlspecialchars($search); ?>">
                                            <button type="submit" class="button" style="padding:6px 10px; background:#ef4444;">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="muted" style="margin:0;">No lessons yet.</p>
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
                    <a class="button" style="background:#e5e7eb; color:#111827;" href="<?php echo htmlspecialchars($basePath . '/teacher/lessons.php?page=' . $prev . $filterQueryString); ?>">Prev</a>
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <a class="button" style="<?php echo $p === $page ? 'background:#4f46e5;' : 'background:#e5e7eb; color:#111827;'; ?>" href="<?php echo htmlspecialchars($basePath . '/teacher/lessons.php?page=' . $p . $filterQueryString); ?>"><?php echo $p; ?></a>
                        <?php if ($p >= 5 && $p < $totalPages) { echo '<span class="muted" style="padding:6px 4px;">...</span>'; $p = $totalPages - 1; } ?>
                    <?php endfor; ?>
                    <a class="button" style="background:#e5e7eb; color:#111827;" href="<?php echo htmlspecialchars($basePath . '/teacher/lessons.php?page=' . $next . $filterQueryString); ?>">Next</a>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <div id="editLessonModal" style="position:fixed; inset:0; background:rgba(15,23,42,0.55); display:none; align-items:center; justify-content:center; padding:20px; z-index:60;">
        <div class="card" style="width:min(680px, 100%);">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:8px;">
                <h3 style="margin:0;">Edit Lesson</h3>
                <button type="button" class="button js-close-lesson-modal" style="background:#6b7280;">Close</button>
            </div>
            <form method="post" style="display:grid; gap:10px;">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="lesson_id" id="edit-lesson-id" value="">
                <input type="hidden" name="return_page" value="<?php echo (int)$page; ?>">
                <input type="hidden" name="return_class_id" value="<?php echo (int)$filterClassId; ?>">
                <input type="hidden" name="return_search" value="<?php echo htmlspecialchars($search); ?>">
                <div>
                    <label class="muted" style="font-size:12px;">Lesson Title</label>
                    <input name="lesson_title" id="edit-lesson-title" type="text" required style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                </div>
                <div>
                    <label class="muted" style="font-size:12px;">Description (optional)</label>
                    <textarea name="lesson_description" id="edit-lesson-description" rows="3" style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;"></textarea>
                </div>
                <div style="display:grid; gap:10px; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));">
                    <div>
                        <label class="muted" style="font-size:12px;">Lesson Date</label>
                        <input name="lesson_date" id="edit-lesson-date" type="date" required style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                    </div>
                    <div>
                        <label class="muted" style="font-size:12px;">Class</label>
                        <select name="class_id" id="edit-lesson-class" required style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                            <option value="">Select a class</option>
                            <?php foreach ($classOptions as $opt): ?>
                                <option value="<?php echo (int)$opt['class_id']; ?>">
                                    <?php echo htmlspecialchars($opt['class_name'] . ' - Year ' . $opt['year']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div style="display:grid; gap:10px; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));">
                    <div>
                        <label class="muted" style="font-size:12px;">YouTube Link (optional)</label>
                        <input name="youtube_link" id="edit-lesson-youtube" type="url" placeholder="https://" style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                    </div>
                    <div>
                        <label class="muted" style="font-size:12px;">PDF URL (optional)</label>
                        <input name="pdf_url" id="edit-lesson-pdf" type="url" placeholder="https://" style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                    </div>
                </div>
                <div>
                    <label class="muted" style="font-size:12px;">Image URL (optional)</label>
                    <input name="image_url" id="edit-lesson-image" type="url" placeholder="https://" style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                </div>
                <div style="display:flex; gap:8px;">
                    <button type="submit" class="button" style="background:#4f46e5;">Save</button>
                    <button type="button" class="button js-close-lesson-modal" style="background:#6b7280;">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    <script>
    (function(){
        var modal = document.getElementById('editLessonModal');
        var closeBtns = Array.prototype.slice.call(document.querySelectorAll('.js-close-lesson-modal'));
        var editButtons = Array.prototype.slice.call(document.querySelectorAll('.js-edit-lesson'));
        var idInput = document.getElementById('edit-lesson-id');
        var titleInput = document.getElementById('edit-lesson-title');
        var descInput = document.getElementById('edit-lesson-description');
        var dateInput = document.getElementById('edit-lesson-date');
        var classSelect = document.getElementById('edit-lesson-class');
        var youtubeInput = document.getElementById('edit-lesson-youtube');
        var pdfInput = document.getElementById('edit-lesson-pdf');
        var imageInput = document.getElementById('edit-lesson-image');

        function openModal(data){
            if (!modal) return;
            if (idInput) idInput.value = data.id || '';
            if (titleInput) titleInput.value = data.title || '';
            if (descInput) descInput.value = data.description || '';
            if (dateInput) dateInput.value = data.date || '';
            if (classSelect) classSelect.value = data.classId || '';
            if (youtubeInput) youtubeInput.value = data.youtube || '';
            if (pdfInput) pdfInput.value = data.pdf || '';
            if (imageInput) imageInput.value = data.image || '';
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
                    title: btn.getAttribute('data-title'),
                    description: btn.getAttribute('data-description'),
                    date: btn.getAttribute('data-date'),
                    classId: btn.getAttribute('data-class-id'),
                    youtube: btn.getAttribute('data-youtube'),
                    pdf: btn.getAttribute('data-pdf'),
                    image: btn.getAttribute('data-image')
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
