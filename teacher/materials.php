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
$editId = (int)($_GET['edit'] ?? 0);
$editMaterial = null;
$filterClassId = (int)($_GET['class_id'] ?? 0);
$filterType = trim($_GET['type'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$totalRows = 0;

// class options
$classOptions = [];
try {
    $stmt = $pdo->prepare("SELECT class_id, class_name, year FROM Classes WHERE main_teacher_id = ? ORDER BY class_name");
    $stmt->execute([$teacherId]);
    $classOptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Teacher materials class options failed: ' . $e->getMessage());
}

// create material
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    $title = trim($_POST['title'] ?? '');
    $type = trim($_POST['material_type'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $fileUrl = trim($_POST['file_url'] ?? '');
    $classId = (int)($_POST['class_id'] ?? 0);

    if ($title === '' || $type === '' || $classId <= 0 || $fileUrl === '') {
        $message = 'Title, type, file URL, and class are required.';
        $messageType = 'error';
    } else {
        try {
            $check = $pdo->prepare("SELECT 1 FROM Classes WHERE class_id = ? AND main_teacher_id = ? LIMIT 1");
            $check->execute([$classId, $teacherId]);
            if ($check->fetchColumn()) {
                $stmt = $pdo->prepare("INSERT INTO Learning_Materials (class_id, title, material_type, description, file_url, uploaded_by) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$classId, $title, $type, $description === '' ? null : $description, $fileUrl, $teacherId]);
                header('Location: ' . $basePath . '/teacher/materials.php?created=1');
                exit;
            } else {
                $message = 'Invalid class selection.';
                $messageType = 'error';
            }
        } catch (PDOException $e) {
            error_log('Teacher material create failed: ' . $e->getMessage());
            $message = 'Unable to create material.';
            $messageType = 'error';
        }
    }
}

// update material
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
    $materialId = (int)($_POST['material_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $type = trim($_POST['material_type'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $fileUrl = trim($_POST['file_url'] ?? '');
    $youtubeUrl = trim($_POST['youtube_link'] ?? '');
    $classId = (int)($_POST['class_id'] ?? 0);

    if ($materialId <= 0 || $title === '' || $type === '' || $classId <= 0) {
        $message = 'Title, type, and class are required.';
        $messageType = 'error';
    } else {
        try {
            $stmt = $pdo->prepare("
                SELECT 1
                FROM Learning_Materials m
                JOIN Classes c ON c.class_id = m.class_id
                WHERE m.material_id = ? AND c.main_teacher_id = ?
                LIMIT 1
            ");
            $stmt->execute([$materialId, $teacherId]);
            if ($stmt->fetchColumn()) {
                $check = $pdo->prepare("SELECT 1 FROM Classes WHERE class_id = ? AND main_teacher_id = ? LIMIT 1");
                $check->execute([$classId, $teacherId]);
                if ($check->fetchColumn()) {
                    $newFileUrl = $fileUrl;
                    if ($type === 'video') {
                        $newFileUrl = $youtubeUrl;
                    }
                    if ($type === 'pdf') {
                        if (!empty($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] === UPLOAD_ERR_OK) {
                            $file = $_FILES['pdf_file'];
                            $allowed = ['application/pdf'];
                            $maxSize = 5 * 1024 * 1024;
                            if (!in_array($file['type'], $allowed, true) || $file['size'] > $maxSize) {
                                $message = 'PDF must be under 5MB.';
                                $messageType = 'error';
                            } else {
                                $uploadDir = __DIR__ . '/../uploads/materials';
                                if (!is_dir($uploadDir)) {
                                    mkdir($uploadDir, 0755, true);
                                }
                                $filename = 'mat_' . $materialId . '_' . time() . '.pdf';
                                $targetPath = $uploadDir . '/' . $filename;
                                $publicPath = $basePath . '/uploads/materials/' . $filename;
                                if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
                                    $message = 'Unable to upload PDF.';
                                    $messageType = 'error';
                                } else {
                                    $newFileUrl = $publicPath;
                                }
                            }
                        }
                    }

                    if ($message === '') {
                        if ($newFileUrl === '') {
                            $message = 'File URL is required for notes or videos.';
                            $messageType = 'error';
                        } else {
                            $stmt = $pdo->prepare("
                                UPDATE Learning_Materials
                                SET class_id = ?, title = ?, material_type = ?, description = ?, file_url = ?
                                WHERE material_id = ?
                            ");
                            $stmt->execute([$classId, $title, $type, $description === '' ? null : $description, $newFileUrl, $materialId]);
                            header('Location: ' . $basePath . '/teacher/materials.php?updated=1');
                            exit;
                        }
                    }
                } else {
                    $message = 'Invalid class selection.';
                    $messageType = 'error';
                }
            } else {
                $message = 'Invalid material.';
                $messageType = 'error';
            }
        } catch (PDOException $e) {
            error_log('Teacher material update failed: ' . $e->getMessage());
            $message = 'Unable to update material.';
            $messageType = 'error';
        }
    }
}

// delete material
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $materialId = (int)($_POST['material_id'] ?? 0);
    if ($materialId > 0) {
        try {
            $stmt = $pdo->prepare("
                DELETE m
                FROM Learning_Materials m
                JOIN Classes c ON c.class_id = m.class_id
                WHERE m.material_id = ? AND c.main_teacher_id = ?
            ");
            $stmt->execute([$materialId, $teacherId]);
            header('Location: ' . $basePath . '/teacher/materials.php?deleted=1');
            exit;
        } catch (PDOException $e) {
            error_log('Teacher material delete failed: ' . $e->getMessage());
            $message = 'Unable to delete material.';
            $messageType = 'error';
        }
    }
}

// list materials
// list materials
$materials = [];
try {
    $where = " WHERE c.main_teacher_id = :teacher_id";
    $params = [':teacher_id' => $teacherId];
    if ($filterClassId > 0) {
        $where .= " AND c.class_id = :class_id";
        $params[':class_id'] = $filterClassId;
    }
    if (in_array($filterType, ['pdf', 'video', 'note'], true)) {
        $where .= " AND m.material_type = :material_type";
        $params[':material_type'] = $filterType;
    }

    $countStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM Learning_Materials m
        JOIN Classes c ON c.class_id = m.class_id
        $where
    ");
    $countStmt->execute($params);
    $totalRows = (int)$countStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($totalRows / $perPage));
    if ($page > $totalPages) $page = $totalPages;
    $offset = ($page - 1) * $perPage;

    $sql = "
        SELECT m.material_id, m.title, m.material_type, m.description, m.file_url, m.upload_date, c.class_name, c.year
        FROM Learning_Materials m
        JOIN Classes c ON c.class_id = m.class_id
        $where
        ORDER BY m.material_id DESC
        LIMIT :limit OFFSET :offset
    ";
    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Teacher materials list failed: ' . $e->getMessage());
}

// load material to edit
if ($editId > 0) {
    try {
        $stmt = $pdo->prepare("
            SELECT m.material_id, m.title, m.material_type, m.description, m.file_url, m.class_id
            FROM Learning_Materials m
            JOIN Classes c ON c.class_id = m.class_id
            WHERE m.material_id = ? AND c.main_teacher_id = ?
            LIMIT 1
        ");
        $stmt->execute([$editId, $teacherId]);
        $editMaterial = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (PDOException $e) {
        error_log('Teacher material edit load failed: ' . $e->getMessage());
    }
}

$pageTitle = 'Materials';
include __DIR__ . '/layout/header.php';
include __DIR__ . '/layout/sidebar.php';
?>
    <main>
        <div style="display:flex; align-items:center; gap:12px; justify-content:space-between; flex-wrap:wrap; margin-bottom:12px;">
            <div>
                <div class="muted" style="font-size:13px; margin-bottom:4px;">Classes / Materials</div>
                <h1 style="margin:0;">Learning Materials</h1>
            </div>
            <a class="button" href="<?php echo htmlspecialchars($basePath . '/teacher/manage-class.php'); ?>">Back to Classes</a>
        </div>

        <?php if (isset($_GET['created'])): ?>
            <div class="card" id="flash-msg" style="background:#ecfdf3; color:#15803d; border:1px solid #d1fae5; margin-bottom:12px;">
                Material added.
            </div>
        <?php elseif (isset($_GET['updated'])): ?>
            <div class="card" id="flash-msg" style="background:#ecfdf3; color:#15803d; border:1px solid #d1fae5; margin-bottom:12px;">
                Material updated.
            </div>
        <?php elseif (isset($_GET['deleted'])): ?>
            <div class="card" id="flash-msg" style="background:#ecfdf3; color:#15803d; border:1px solid #d1fae5; margin-bottom:12px;">
                Material deleted.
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
            <h2 style="margin-top:0;">Add Material</h2>
            <form method="post" style="display:grid; gap:10px; max-width:520px;">
                <input type="hidden" name="action" value="create">
                <div>
                    <label class="muted" style="font-size:12px;">Title</label>
                    <input name="title" type="text" required style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                </div>
                <div>
                    <label class="muted" style="font-size:12px;">Type</label>
                    <select name="material_type" required style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                        <option value="">Select type</option>
                        <option value="pdf">PDF</option>
                        <option value="video">Video</option>
                        <option value="note">Note</option>
                    </select>
                </div>
                <div>
                    <label class="muted" style="font-size:12px;">Description (optional)</label>
                    <textarea name="description" rows="2" style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;"></textarea>
                </div>
                <div>
                    <label class="muted" style="font-size:12px;">File URL</label>
                    <input name="file_url" type="url" required placeholder="https://..." style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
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
                <button type="submit" class="button" style="width:max-content; background:#4f46e5;">Add</button>
            </form>
        </div>

        <div class="card">
            <h2 style="margin-top:0;">My Materials</h2>
            <form method="get" style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap; margin-bottom:12px;">
                <div style="display:flex; flex-direction:column; gap:4px; min-width:200px;">
                    <label class="muted" style="font-size:12px;">Class</label>
                    <select name="class_id" style="padding:8px 10px; border:1px solid #d1d5db; border-radius:8px;">
                        <option value="0">All classes</option>
                        <?php foreach ($classOptions as $opt): ?>
                            <option value="<?php echo (int)$opt['class_id']; ?>" <?php echo $filterClassId === (int)$opt['class_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($opt['class_name'] . ' - Year ' . $opt['year']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="display:flex; flex-direction:column; gap:4px; min-width:160px;">
                    <label class="muted" style="font-size:12px;">Type</label>
                    <select name="type" style="padding:8px 10px; border:1px solid #d1d5db; border-radius:8px;">
                        <option value="">All types</option>
                        <option value="pdf" <?php echo $filterType === 'pdf' ? 'selected' : ''; ?>>PDF</option>
                        <option value="video" <?php echo $filterType === 'video' ? 'selected' : ''; ?>>Video</option>
                        <option value="note" <?php echo $filterType === 'note' ? 'selected' : ''; ?>>Note</option>
                    </select>
                </div>
                <div style="display:flex; gap:8px; align-items:center;">
                    <button class="button" type="submit">Apply</button>
                    <a class="button" style="background:#6b7280;" href="<?php echo htmlspecialchars($basePath . '/teacher/materials.php'); ?>">Reset</a>
                </div>
            </form>
            <?php if (!empty($materials)): ?>
                <div style="overflow-x:auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Type</th>
                                <th>Description</th>
                                <th>Class</th>
                                <th>File</th>
                                <th>Uploaded</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($materials as $m): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($m['title']); ?></td>
                                    <td><?php echo htmlspecialchars($m['material_type']); ?></td>
                                    <td><?php echo nl2br(htmlspecialchars($m['description'] ?: 'â€”')); ?></td>
                                    <td><?php echo htmlspecialchars($m['class_name'] . ' AÃº Year ' . $m['year']); ?></td>
                                    <td><a class="button" style="background:#0ea5e9;" href="<?php echo htmlspecialchars($m['file_url']); ?>" target="_blank" rel="noopener">Open</a></td>
                                    <td><?php echo htmlspecialchars($m['upload_date']); ?></td>
                                    <td style="display:flex; gap:6px; flex-wrap:wrap;">
                                        <a class="button" style="background:#0ea5e9;" href="<?php echo htmlspecialchars($basePath . '/teacher/materials.php?edit=' . urlencode($m['material_id'])); ?>">Edit</a>
                                        <form method="post" style="margin:0;">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="material_id" value="<?php echo (int)$m['material_id']; ?>">
                                            <button type="submit" class="button" style="background:#ef4444;" onclick="return confirm('Delete this material?');">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if (($totalRows ?? 0) > $perPage): ?>
                    <?php
                        $query = http_build_query([
                            'class_id' => $filterClassId ?: null,
                            'type' => $filterType ?: null,
                        ]);
                        $query = trim(preg_replace('/(?:^|&)\\w+=(&|$)/', '$1', $query), '&');
                        $query = $query !== '' ? $query . '&' : '';
                    ?>
                    <div style="display:flex; gap:8px; align-items:center; margin-top:10px; flex-wrap:wrap;">
                        <a class="button" style="background:<?php echo $page <= 1 ? '#9ca3af' : '#4f46e5'; ?>; pointer-events:<?php echo $page <= 1 ? 'none' : 'auto'; ?>;"
                           href="<?php echo htmlspecialchars($basePath . '/teacher/materials.php?' . $query . 'page=' . max(1, $page - 1)); ?>">Prev</a>
                        <span class="muted">Page <?php echo htmlspecialchars($page); ?> of <?php echo htmlspecialchars($totalPages); ?></span>
                        <a class="button" style="background:<?php echo $page >= $totalPages ? '#9ca3af' : '#4f46e5'; ?>; pointer-events:<?php echo $page >= $totalPages ? 'none' : 'auto'; ?>;"
                           href="<?php echo htmlspecialchars($basePath . '/teacher/materials.php?' . $query . 'page=' . min($totalPages, $page + 1)); ?>">Next</a>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <p class="muted" style="margin:0;">No materials yet.</p>
            <?php endif; ?>
        </div>
    </main>

<?php if ($editMaterial): ?>
    <div id="edit-modal" style="position:fixed; inset:0; background:rgba(0,0,0,0.45); display:flex; align-items:center; justify-content:center; z-index:60;">
        <div style="background:#fff; border-radius:14px; padding:16px; width:100%; max-width:640px; box-shadow:0 20px 40px rgba(0,0,0,0.25); max-height:90vh; overflow-y:auto;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                <h3 style="margin:0;">Edit Material</h3>
                <a class="button" style="background:#6b7280;" href="<?php echo htmlspecialchars($basePath . '/teacher/materials.php'); ?>">Close</a>
            </div>
            <form method="post" enctype="multipart/form-data" style="display:grid; gap:10px;">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="material_id" value="<?php echo (int)$editMaterial['material_id']; ?>">
                <div>
                    <label class="muted" style="font-size:12px;">Title</label>
                    <input name="title" type="text" value="<?php echo htmlspecialchars($editMaterial['title']); ?>" required style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                </div>
                <div>
                    <label class="muted" style="font-size:12px;">Type</label>
                    <select name="material_type" required style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                        <option value="">Select type</option>
                        <option value="pdf" <?php echo $editMaterial['material_type'] === 'pdf' ? 'selected' : ''; ?>>PDF</option>
                        <option value="video" <?php echo $editMaterial['material_type'] === 'video' ? 'selected' : ''; ?>>Video</option>
                        <option value="note" <?php echo $editMaterial['material_type'] === 'note' ? 'selected' : ''; ?>>Note</option>
                    </select>
                </div>
                <div class="edit-field edit-pdf">
                    <label class="muted" style="font-size:12px;">PDF File (optional)</label>
                    <input name="pdf_file" type="file" accept="application/pdf" style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                    <p class="muted" style="margin:4px 0 0; font-size:12px;">Leave empty to keep the current file.</p>
                </div>
                <div class="edit-field edit-video">
                    <label class="muted" style="font-size:12px;">YouTube Link</label>
                    <input name="youtube_link" type="url" value="<?php echo $editMaterial['material_type'] === 'video' ? htmlspecialchars($editMaterial['file_url']) : ''; ?>" placeholder="https://www.youtube.com/..." style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                </div>
                <div>
                    <label class="muted" style="font-size:12px;">Description (optional)</label>
                    <textarea name="description" rows="2" style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;"><?php echo htmlspecialchars($editMaterial['description'] ?? ''); ?></textarea>
                </div>
                <div class="edit-field edit-file">
                    <label class="muted" style="font-size:12px;">File URL</label>
                    <input name="file_url" type="url" value="<?php echo $editMaterial['material_type'] === 'note' ? htmlspecialchars($editMaterial['file_url']) : ''; ?>" placeholder="https://..." style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                </div>
                <div>
                    <label class="muted" style="font-size:12px;">Class</label>
                    <select name="class_id" required style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                        <option value="">Select a class</option>
                        <?php foreach ($classOptions as $opt): ?>
                            <option value="<?php echo (int)$opt['class_id']; ?>" <?php echo (int)$editMaterial['class_id'] === (int)$opt['class_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($opt['class_name'] . ' - Year ' . $opt['year']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="display:flex; gap:8px; align-items:center;">
                    <button type="submit" class="button">Save</button>
                    <a class="button" style="background:#6b7280;" href="<?php echo htmlspecialchars($basePath . '/teacher/materials.php'); ?>">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    <script>
        (function () {
            var modal = document.getElementById('edit-modal');
            if (!modal) return;
            var typeSelect = modal.querySelector('select[name="material_type"]');
            var pdfFields = modal.querySelectorAll('.edit-pdf');
            var videoFields = modal.querySelectorAll('.edit-video');
            var fileFields = modal.querySelectorAll('.edit-file');
            function toggleFields() {
                var type = typeSelect ? typeSelect.value : '';
                pdfFields.forEach(function (el) { el.style.display = (type === 'pdf') ? '' : 'none'; });
                videoFields.forEach(function (el) { el.style.display = (type === 'video') ? '' : 'none'; });
                fileFields.forEach(function (el) { el.style.display = (type === 'note') ? '' : 'none'; });
            }
            if (typeSelect) {
                typeSelect.addEventListener('change', toggleFields);
                toggleFields();
            }
        })();
    </script>
<?php endif; ?>
<?php include __DIR__ . '/layout/footer.php'; ?>


