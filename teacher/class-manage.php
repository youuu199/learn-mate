<?php
require_once __DIR__ . '/../db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// normalize base path to project root (not /teacher)
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$basePath = rtrim(str_replace('\\', '/', dirname(dirname($scriptName))), '/');
if ($basePath === '/' || $basePath === '\\') $basePath = '';

if (empty($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'teacher') {
    header('Location: ' . $basePath . '/?forbidden=1');
    exit;
}

$teacherId = (int)($_SESSION['user']['id'] ?? 0);
$classId = (int)($_GET['class_id'] ?? $_POST['class_id'] ?? 0);
$imageStatus = $_GET['img'] ?? '';

if ($classId <= 0) {
    header('Location: ' . $basePath . '/teacher/manage-class.php');
    exit;
}

// handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // update class details (name/year/category)
    if ($action === 'update_class') {
        $name = trim($_POST['class_name'] ?? '');
        $categories = trim($_POST['categories'] ?? '');
        $year = (int)($_POST['year'] ?? 0);

        if ($name !== '' && $year > 0) {
            try {
                $stmt = $pdo->prepare("UPDATE Classes SET class_name = ?, categories = ?, year = ? WHERE class_id = ? AND main_teacher_id = ?");
                $stmt->execute([$name, $categories === '' ? null : $categories, $year, $classId, $teacherId]);
                header('Location: ' . $basePath . '/teacher/class-manage.php?class_id=' . $classId . '&updated=1');
                exit;
            } catch (PDOException $e) {
                error_log('Teacher class update failed: ' . $e->getMessage());
            }
        }
    }

    // upload/update class image
    if ($action === 'update_class_image') {
        $currentImg = null;
        try {
            $imgStmt = $pdo->prepare("SELECT class_img FROM Classes WHERE class_id = ? AND main_teacher_id = ? LIMIT 1");
            $imgStmt->execute([$classId, $teacherId]);
            $currentImg = $imgStmt->fetchColumn();
            if ($currentImg === false) {
                header('Location: ' . $basePath . '/teacher/manage-class.php?missing=1');
                exit;
            }
        } catch (PDOException $e) {
            error_log('Teacher class image lookup failed: ' . $e->getMessage());
            header('Location: ' . $basePath . '/teacher/class-manage.php?class_id=' . $classId . '&img=error');
            exit;
        }

        if (empty($_FILES['class_image']) || $_FILES['class_image']['error'] !== UPLOAD_ERR_OK) {
            header('Location: ' . $basePath . '/teacher/class-manage.php?class_id=' . $classId . '&img=missing');
            exit;
        }

        $file = $_FILES['class_image'];
        $allowed = ['image/jpeg', 'image/png', 'image/webp'];
        $maxSize = 3 * 1024 * 1024; // 3MB

        $detectedType = '';
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $detectedType = finfo_file($finfo, $file['tmp_name']) ?: '';
                finfo_close($finfo);
            }
        }
        if ($detectedType === '' && function_exists('mime_content_type')) {
            $detectedType = @mime_content_type($file['tmp_name']) ?: '';
        }
        $typeToCheck = $detectedType ?: ($file['type'] ?? '');
        $imageInfo = @getimagesize($file['tmp_name']);
        if ($file['size'] > $maxSize || !$imageInfo || !in_array($typeToCheck, $allowed, true)) {
            header('Location: ' . $basePath . '/teacher/class-manage.php?class_id=' . $classId . '&img=invalid');
            exit;
        }

        $uploadDir = __DIR__ . '/../uploads/classes';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($ext === '') {
            $mimeExtMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $ext = $mimeExtMap[$typeToCheck] ?? 'jpg';
        }
        $safeExt = preg_replace('/[^a-zA-Z0-9]/', '', $ext);
        if ($safeExt === '') $safeExt = 'jpg';
        $filename = 'class_' . $classId . '_' . time() . '.' . $safeExt;
        $targetPath = $uploadDir . '/' . $filename;
        $publicPath = $basePath . '/uploads/classes/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            header('Location: ' . $basePath . '/teacher/class-manage.php?class_id=' . $classId . '&img=upload');
            exit;
        }

        try {
            $updateImg = $pdo->prepare("UPDATE Classes SET class_img = ? WHERE class_id = ? AND main_teacher_id = ?");
            $updateImg->execute([$publicPath, $classId, $teacherId]);

            $uploadsRoot = realpath($uploadDir);
            if ($uploadsRoot && $currentImg && strpos($currentImg, $basePath . '/uploads/classes/') === 0) {
                $relative = ltrim(substr($currentImg, strlen($basePath)), '/');
                $oldPath = __DIR__ . '/../' . $relative;
                if (is_file($oldPath)) {
                    $normalizedOld = realpath($oldPath);
                    if ($normalizedOld && strpos($normalizedOld, $uploadsRoot) === 0) {
                        @unlink($normalizedOld);
                    }
                }
            }

            header('Location: ' . $basePath . '/teacher/class-manage.php?class_id=' . $classId . '&img=success');
            exit;
        } catch (PDOException $e) {
            error_log('Teacher class image update failed: ' . $e->getMessage());
            @unlink($targetPath);
            header('Location: ' . $basePath . '/teacher/class-manage.php?class_id=' . $classId . '&img=error');
            exit;
        }
    }
}

// fetch class info
$class = null;
try {
    $stmt = $pdo->prepare("
        SELECT
            c.class_id,
            c.class_name,
            c.categories,
            c.year,
            c.class_img,
            (SELECT COUNT(*) FROM Enrollments e WHERE e.class_id = c.class_id) AS student_count
        FROM Classes c
        WHERE c.class_id = ? AND c.main_teacher_id = ?
        LIMIT 1
    ");
    $stmt->execute([$classId, $teacherId]);
    $class = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
} catch (PDOException $e) {
    error_log('Teacher class fetch failed: ' . $e->getMessage());
}

if (!$class) {
    header('Location: ' . $basePath . '/teacher/manage-class.php?missing=1');
    exit;
}

$pageTitle = 'Manage Class';
include __DIR__ . '/layout/header.php';
include __DIR__ . '/layout/sidebar.php';
?>
<main>
        <div style="display:flex; align-items:center; gap:12px; justify-content:space-between; flex-wrap:wrap; margin-bottom:12px;">
            <div>
                <div class="muted" style="font-size:13px; margin-bottom:4px;">
                    <a href="<?php echo htmlspecialchars($basePath . '/teacher/manage-class.php'); ?>" style="color:inherit; text-decoration:underline;">Classes</a>
                    / <?php echo htmlspecialchars($class['class_name']); ?>
                </div>
                <h1 style="margin:0 0 6px;">Manage "<?php echo htmlspecialchars($class['class_name']); ?>"</h1>
                <p class="muted" style="margin:0;">Year <?php echo htmlspecialchars($class['year']); ?> · Students: <?php echo htmlspecialchars($class['student_count']); ?></p>
            </div>
            <a class="button" href="<?php echo htmlspecialchars($basePath . '/teacher/manage-class.php'); ?>">Back to Classes</a>
        </div>

        <?php if (isset($_GET['updated'])): ?>
            <div class="card" style="background:#ecfdf3; color:#15803d; border:1px solid #d1fae5; margin-bottom:12px;">
                Class details updated.
            </div>
        <?php endif; ?>
        <?php
            $imgMsg = ''; 
            $imgBg = '#ecfdf3';
            $imgColor = '#15803d';
            $imgBorder = '#d1fae5';
            if ($imageStatus === 'success') {
                $imgMsg = 'Class image updated.';
            } elseif ($imageStatus === 'missing') {
                $imgMsg = 'Please choose an image to upload.';
                $imgBg = '#fef2f2'; $imgColor = '#b91c1c'; $imgBorder = '#fee2e2';
            } elseif ($imageStatus === 'invalid') {
                $imgMsg = 'Invalid image. Use JPG, PNG, or WebP up to 3MB.';
                $imgBg = '#fef2f2'; $imgColor = '#b91c1c'; $imgBorder = '#fee2e2';
            } elseif ($imageStatus === 'upload') {
                $imgMsg = 'Upload failed. Please try again.';
                $imgBg = '#fef2f2'; $imgColor = '#b91c1c'; $imgBorder = '#fee2e2';
            } elseif ($imageStatus === 'error') {
                $imgMsg = 'Could not update class image right now.';
                $imgBg = '#fef2f2'; $imgColor = '#b91c1c'; $imgBorder = '#fee2e2';
            }
        ?>
        <?php if ($imgMsg !== ''): ?>
            <div class="card" style="background:<?php echo $imgBg; ?>; color:<?php echo $imgColor; ?>; border:1px solid <?php echo $imgBorder; ?>; margin-bottom:12px;">
                <?php echo htmlspecialchars($imgMsg); ?>
            </div>
        <?php endif; ?>

        <div class="card" style="margin-bottom:14px;">
            <h2 style="margin-top:0;">Class Image</h2>
            <div style="display:flex; gap:14px; flex-wrap:wrap; align-items:flex-start;">
                <div style="width:260px; height:150px; border:1px solid #e5e7eb; border-radius:12px; overflow:hidden; background:#f8fafc; display:flex; align-items:center; justify-content:center;">
                    <?php if (!empty($class['class_img'])): ?>
                        <img src="<?php echo htmlspecialchars($class['class_img']); ?>" alt="Class image" style="width:100%; height:100%; object-fit:cover;">
                    <?php else: ?>
                        <span class="muted" style="padding:8px; text-align:center;">No image set</span>
                    <?php endif; ?>
                </div>
                <form method="post" enctype="multipart/form-data" style="display:grid; gap:8px; flex:1; min-width:240px; max-width:420px;">
                    <input type="hidden" name="action" value="update_class_image">
                    <input type="hidden" name="class_id" value="<?php echo (int)$class['class_id']; ?>">
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <label class="muted" style="font-size:12px;">Upload new image (JPG/PNG/WebP, max 3MB)</label>
                        <input type="file" name="class_image" accept="image/jpeg,image/png,image/webp,image/*" required style="padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                        <p class="muted" style="margin:0; font-size:12px;">Tip: Landscape images look best in listings.</p>
                    </div>
                    <button type="submit" class="button" style="width:max-content; background:#0ea5e9;">Save Image</button>
                </form>
            </div>
        </div>

        <div class="card" style="margin-bottom:14px;">
            <h2 style="margin-top:0;">Class Details</h2>
            <form method="post" style="display:grid; gap:10px; max-width:420px;">
                <input type="hidden" name="action" value="update_class">
                <input type="hidden" name="class_id" value="<?php echo (int)$class['class_id']; ?>">
                <div>
                    <label class="muted" style="font-size:12px;">Class Name</label>
                    <input name="class_name" type="text" value="<?php echo htmlspecialchars($class['class_name']); ?>" required style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                </div>
                <div>
                    <label class="muted" style="font-size:12px;">Category</label>
                    <input name="categories" type="text" value="<?php echo htmlspecialchars($class['categories'] ?? ''); ?>" style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                </div>
                <div style="width:120px;">
                    <label class="muted" style="font-size:12px;">Year</label>
                    <input name="year" type="number" value="<?php echo htmlspecialchars($class['year']); ?>" required style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                </div>
                <button type="submit" class="button" style="width:max-content; background:#4f46e5;">Save Changes</button>
            </form>
        </div>

        <div class="card">
            <h2 style="margin-top:0;">Manage Content</h2>
            <p class="muted" style="margin:0 0 10px;">Add or manage materials for this class.</p>
            <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap:10px;">
                <a class="button" style="display:block; text-align:center; background:#4f46e5;" href="<?php echo htmlspecialchars($basePath . '/teacher/assignments.php?class_id=' . urlencode($class['class_id'])); ?>">Assignments</a>
                <a class="button" style="display:block; text-align:center; background:#4f46e5;" href="<?php echo htmlspecialchars($basePath . '/teacher/assignment-submissions.php?class_id=' . urlencode($class['class_id'])); ?>">Submissions / Grades</a>
                <a class="button" style="display:block; text-align:center; background:#4f46e5;" href="<?php echo htmlspecialchars($basePath . '/teacher/quizzes.php?class_id=' . urlencode($class['class_id'])); ?>">Quizzes</a>
                <a class="button" style="display:block; text-align:center; background:#4f46e5;" href="<?php echo htmlspecialchars($basePath . '/teacher/materials.php?class_id=' . urlencode($class['class_id'])); ?>">Materials</a>
                <a class="button" style="display:block; text-align:center; background:#4f46e5;" href="<?php echo htmlspecialchars($basePath . '/teacher/announcements.php?class_id=' . urlencode($class['class_id'])); ?>">Announcements</a>
                <a class="button" style="display:block; text-align:center; background:#4f46e5;" href="<?php echo htmlspecialchars($basePath . '/teacher/reports.php?class_id=' . urlencode($class['class_id'])); ?>">Reports</a>
                <a class="button" style="display:block; text-align:center; background:#4f46e5;" href="<?php echo htmlspecialchars($basePath . '/teacher/messages.php?class_id=' . urlencode($class['class_id'])); ?>">Chats</a>
            </div>
        </div>
    </main>
<?php include __DIR__ . '/layout/footer.php'; ?>

