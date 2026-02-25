<?php
require_once __DIR__ . '/../db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// base path for links when hosted in subfolder (normalize to project root, not /user)
$basePath = rtrim(str_replace('\\', '/', 
dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
if ($basePath === '/' || $basePath === '\\') $basePath = '';

$classId = isset($_GET['class_id']) ? (int) $_GET['class_id'] : 0;
if ($classId <= 0) {
    header('Location: ' . $basePath . '/user/courses.php');
    exit;
}

// ensure CSRF token exists for form submissions
if (empty($_SESSION['csrf_token'])) {
    try {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } catch (Exception $e) {
        $_SESSION['csrf_token'] = bin2hex(
            openssl_random_pseudo_bytes(32));
    }
}

$userId = $_SESSION['user']['id'] ?? null;

// small helper for clean JSON ajax responses
if (!function_exists('sendJsonResponse')) {
    function sendJsonResponse(array $payload): void {
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload);
        exit;
    }
}

// handle feedback submission
$feedbackError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 
'add_feedback') {
    $csrf = $_POST['csrf_token'] ?? '';
    $postClassId = isset($_POST['class_id']) ? (int) $_POST['class_id'] : 0;
    $rating = (float)($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');
    if (empty($csrf) || empty($_SESSION['csrf_token']) ||
     !hash_equals($_SESSION['csrf_token'], $csrf)) {
        $feedbackError = 'Invalid request. Please refresh and try again.';
    } elseif (!$userId) {
        $feedbackError = 'Please log in to submit feedback.';
    } elseif ($postClassId <= 0 || $postClassId !== $classId) {
        $feedbackError = 'Invalid class selection.';
    } elseif ($rating < 1 || $rating > 5) {
        $feedbackError = 'Please choose a rating from 1 to 5.';
    } elseif ($comment === '' || strlen($comment) < 5 || 
    strlen($comment) > 500) {
        $feedbackError = 'Feedback must be between 5 and 500 characters.';
    } else {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO Feedback (user_id, class_id, rating, comment) 
                VALUES (?, ?, ?, ?)');
            $stmt->execute([(int)$userId, $classId, $rating, $comment]);
            $_SESSION['feedback_flash'] = 'Thanks for your feedback! It will 
            appear after approval.';
            header('Location: ' . $basePath . 
            '/user/course-detail.php?class_id=' . urlencode($classId) . 
            '#feedback');
            exit;
        } catch (PDOException $e) {
            $feedbackError = 'Unable to save feedback right now.';
            error_log('Feedback insert failed: ' . $e->getMessage());
        }
    }
}

// handle enroll POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) 
    && $_POST['action'] === 'enroll') {
    $csrf = $_POST['csrf_token'] ?? '';
    $postClassId = isset($_POST['class_id']) ? (int) $_POST['class_id'] : 0;
    if (empty($csrf) || empty($_SESSION['csrf_token']) ||
     !hash_equals($_SESSION['csrf_token'], $csrf)) {
        header('Location: ' . $basePath . 
        '/user/course-detail.php?class_id=' . urlencode($postClassId) .
         '&enroll=csrf');
        exit;
    }
    if (!$userId) {
        header('Location: ' . $basePath . '/?login=required');
        exit;
    }
    if ($postClassId <= 0 || $postClassId !== $classId) {
        header('Location: ' . $basePath . '/?forbidden=1');
        exit;
    }
    // require transaction screenshot upload
    if (empty($_FILES['transaction_screenshot']) || 
    $_FILES['transaction_screenshot']['error'] !== UPLOAD_ERR_OK) {
        header('Location: ' . $basePath . 
        '/user/course-detail.php?class_id=' . urlencode($classId) . 
        '&enroll=missing_file');
        exit;
    }
    $file = $_FILES['transaction_screenshot'];
    $allowed = ['image/jpeg', 'image/png', 'image/webp'];
    $maxSize = 3 * 1024 * 1024; // 3MB
    if (!in_array($file['type'], $allowed, true) || 
    $file['size'] > $maxSize) {
        header('Location: ' . $basePath . 
        '/user/course-detail.php?class_id=' . urlencode($classId) . 
        '&enroll=invalid_file');
        exit;
    }
    $uploadDir = __DIR__ . '/../uploads/transactions';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    if ($ext === '') $ext = 'png';
    $filename = 'txn_' . $userId . '_' . $classId . '_' . time() . '.' . 
    preg_replace('/[^a-zA-Z0-9]+/', '', $ext);
    $targetPath = $uploadDir . '/' . $filename;
    $publicPath = $basePath . '/uploads/transactions/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        header('Location: ' . $basePath .
         '/user/course-detail.php?class_id=' . urlencode($classId) . 
         '&enroll=upload_error');
        exit;
    }
    try {
        // avoid duplicate enrollments
        $stmt = $pdo->prepare('SELECT 1 FROM Enrollments WHERE user_id
         = ? AND class_id = ? LIMIT 1');
        $stmt->execute([$userId, $classId]);
        if (!$stmt->fetchColumn()) {
            $stmt = $pdo->prepare('INSERT INTO Enrollments 
            (user_id, class_id, transaction_screenshot, transaction_status)
             VALUES (?, ?, ?, ?)');
            $stmt->execute([$userId, $classId, $publicPath, 'Pending']);
        }
        header('Location: ' . $basePath .
        '/user/course-detail.php?class_id=' . urlencode($classId) .
         '&enroll=success');
        exit;
    } catch (PDOException $e) {
        error_log('Enrollment insert failed: ' . $e->getMessage());
        header('Location: ' . $basePath . 
        '/user/course-detail.php?class_id=' . urlencode($classId) . 
        '&enroll=error');
        exit;
    }
}

// fetch class detail and teacher
$course = null;
$teacherId = null;
try {
    $stmt = $pdo->prepare('SELECT c.class_id, c.class_name, c.year,
     c.class_img, c.class_price, c.description, c.main_teacher_id, u.full_name
      AS teacher_name, u.email AS teacher_email FROM Classes c LEFT JOIN Users u 
      ON c.main_teacher_id = u.user_id WHERE c.class_id = ? LIMIT 1');
    $stmt->execute([$classId]);
    $course = $stmt->fetch(PDO::FETCH_ASSOC);
    $teacherId = $course['main_teacher_id'] ?? null;
} catch (PDOException $e) {
    error_log('Course detail fetch failed: ' . $e->getMessage());
}

if (!$course) {
    header('Location: ' . $basePath . '/user/courses.php');
    exit;
}

$heroImg = !empty($course['class_img'])
    ? $course['class_img']
    : 'https://images.unsplash.com/photo-1498050108023-c5249f4df085?auto=format&fit=crop&w=1200&q=80';

$enrolled = false;
$enrollmentStatus = '';
$isApproved = false;
if ($userId) {
    try {
        $stmt = $pdo->prepare('SELECT transaction_status FROM 
        Enrollments WHERE user_id = ? AND class_id = ? LIMIT 1');
        $stmt->execute([$userId, $classId]);
        $enrollmentStatus = (string) $stmt->fetchColumn();
        $enrolled = $enrollmentStatus !== '';
        $isApproved = strtolower($enrollmentStatus) === 'approved';
    } catch (PDOException $e) {
        error_log('Enrollment check failed: ' . $e->getMessage());
    }
}

// fetch lessons, assignments, quizzes
$lessons = [];
$lessonPage = 1;
$lessonTotal = 0;
$lessonsPerPage = 6;
try {
    if ($isApproved) {
        $lessonPage = max(1, (int)($_GET['lesson_page'] ?? 1));
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM Lessons WHERE 
        class_id = ?');
        $stmt->execute([$classId]);
        $lessonTotal = (int) $stmt->fetchColumn();
        $lessonOffset = ($lessonPage - 1) * $lessonsPerPage;
        $stmt = $pdo->prepare('SELECT lesson_id, lesson_title, 
        lesson_description, lesson_date, youtube_link, pdf_url FROM Lessons
         WHERE class_id = ? ORDER BY lesson_id DESC LIMIT ? OFFSET ?');
        $stmt->bindValue(1, $classId, PDO::PARAM_INT);
        $stmt->bindValue(2, $lessonsPerPage, PDO::PARAM_INT);
        $stmt->bindValue(3, $lessonOffset, PDO::PARAM_INT);
        $stmt->execute();
        $lessons = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $stmt = $pdo->prepare('SELECT lesson_id, lesson_title, 
        lesson_description, lesson_date, youtube_link, pdf_url
         FROM Lessons WHERE class_id = ? ORDER BY lesson_id DESC LIMIT 5');
        $stmt->execute([$classId]);
        $lessons = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $lessonTotal = count($lessons);
    }
} catch (PDOException $e) {
    error_log('Lessons fetch failed: ' . $e->getMessage());
}

$assignments = [];
try {
    $stmt = $pdo->prepare('SELECT assignment_id, title, 
    description, due_date FROM Assignments WHERE class_id = ? 
    ORDER BY assignment_id DESC');
    $stmt->execute([$classId]);
    $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Assignments fetch failed: ' . $e->getMessage());
}

$quizzes = [];
try {
    $stmt = $pdo->prepare('SELECT quiz_id, title,
     description, due_date FROM Quizzes WHERE class_id = 
     ? ORDER BY quiz_id DESC');
    $stmt->execute([$classId]);
    $quizzes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Quizzes fetch failed: ' . $e->getMessage());
}

$quizQuestions = [];
$quizAnswers = [];
if (!empty($quizzes)) {
    $quizIds = array_column($quizzes, 'quiz_id');
    $placeholders = implode(',',
     array_fill(0, count($quizIds), '?'));
    try {
        $stmt = $pdo->prepare("SELECT question_id, quiz_id, 
        question_text, question_type FROM Quiz_Questions WHERE quiz_id IN
         ($placeholders)");
        $stmt->execute($quizIds);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $quizQuestions[$row['quiz_id']][] = $row;
        }
    } catch (PDOException $e) {
        error_log('Quiz questions fetch failed: ' . $e->getMessage());
    }
    if (!empty($quizQuestions)) {
        $qIds = [];
        foreach ($quizQuestions as $qs) {
            foreach ($qs as $q) $qIds[] = $q['question_id'];
        }
        if (!empty($qIds)) {
            $phQ = implode(',',
             array_fill(0, count($qIds), '?'));
            try {
                $stmt = $pdo->prepare("SELECT answer_id,
                 question_id, answer_text, is_correct FROM Quiz_Answers
                  WHERE question_id IN ($phQ)");
                $stmt->execute($qIds);
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $quizAnswers[$row['question_id']][] = $row;
                }
            } catch (PDOException $e) {
                error_log('Quiz answers fetch failed: '
                 . $e->getMessage());
            }
        }
    }
}

$materials = [];
try {
    $stmt = $pdo->prepare('SELECT material_id, title, 
    material_type, file_url, upload_date FROM Learning_Materials 
    WHERE class_id = ? ORDER BY material_id DESC');
    $stmt->execute([$classId]);
    $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Materials fetch failed: ' . $e->getMessage());
}

// approved feedback for this class
$classFeedback = [];
try {
    $stmt = $pdo->prepare("
        SELECT f.comment, f.rating, f.created_at, u.full_name
        FROM Feedback f
        JOIN Users u ON u.user_id = f.user_id
        WHERE f.class_id = ? AND f.status = 'approved'
        ORDER BY f.feedback_id DESC
        LIMIT 6
    ");
    $stmt->execute([$classId]);
    $classFeedback = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Feedback fetch failed: ' . $e->getMessage());
}

$announcements = [];
try {
    $stmt = $pdo->prepare('SELECT a.announcement_id, 
    a.announcement_text, a.post_date, u.full_name AS posted_by_name 
    FROM Announcements a LEFT JOIN Users u ON a.posted_by = u.user_id 
    WHERE a.class_id = ? ORDER BY a.announcement_id DESC LIMIT 10');
    $stmt->execute([$classId]);
    $announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Announcements fetch failed: ' . $e->getMessage());
}

$userSubmissions = [];
$hasGradedSubmission = false;
$lastGradeValue = null;
if ($userId && !empty($assignments)) {
    $ids = array_column($assignments, 'assignment_id');
    if (!empty($ids)) {
        $placeholders = implode(',',
         array_fill(0, count($ids), '?'));
        $params = array_merge([$userId], $ids);
        try {
            $stmt = $pdo->prepare("SELECT assignment_id, 
            submission_date, feedback, grade FROM Assignment_Submissions 
            WHERE user_id = ? AND assignment_id IN ($placeholders)");
            $stmt->execute($params);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $sub) {
                $userSubmissions[(int)$sub['assignment_id']] = $sub;
                if ($sub['grade'] !== null && $sub['grade'] !== '') {
                    $hasGradedSubmission = true;
                    $lastGradeValue = $sub['grade'];
                }
            }
        } catch (PDOException $e) {
            error_log('Assignment submissions fetch failed: ' 
            . $e->getMessage());
        }
    }
}

// handle assignment submission
$certificateUrl = null;
if ($isApproved && $hasGradedSubmission) {
    try {
        $stmt = $pdo->prepare('SELECT certificate_url
         FROM Certificates WHERE user_id = ? AND class_id = ? LIMIT 1');
        $stmt->execute([$userId, $classId]);
        $certificateUrl = $stmt->fetchColumn();
        if (!$certificateUrl) {
            $certDir = __DIR__ . '/../uploads/certificates';
            if (!is_dir($certDir)) {
                mkdir($certDir, 0755, true);
            }
            $filename = 'cert_' . $userId . '_' . $classId . '_' . time() . '.txt';
            $filePath = $certDir . '/' . $filename;
            $publicPath = $basePath . '/uploads/certificates/' . $filename;
            $studentName = $_SESSION['user']['name'] ?? 
            ($_SESSION['user']['full_name'] ?? 'Student');
            $certificateText = "Certificate of Completion\n\nThis certifies that 
            {$studentName} has completed {$course['class_name']}
             with a recorded grade.\nDate: " . date('Y-m-d');
            file_put_contents($filePath, $certificateText);
            $stmt = $pdo->prepare('INSERT INTO Certificates 
            (user_id, class_id, certificate_url) VALUES (?, ?, ?)');
            $stmt->execute([$userId, $classId, $publicPath]);
            $certificateUrl = $publicPath;
        }
    } catch (PDOException $e) {
        error_log('Certificate generation failed: ' . $e->getMessage());
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])
     && $_POST['action'] === 'submit_assignment') {
    $csrf = $_POST['csrf_token'] ?? '';
    $assignmentId = isset($_POST['assignment_id']) ? 
    (int) $_POST['assignment_id'] : 0;
    $note = trim($_POST['submission_note'] ?? '');

    if (empty($csrf) || empty($_SESSION['csrf_token']) || 
    !hash_equals($_SESSION['csrf_token'], $csrf)) {
        header('Location: ' . $basePath . 
        '/user/course-detail.php?class_id=' . urlencode($classId) . 
        '&assignment=csrf');
        exit;
    }
    if (!$userId || !$isApproved) {
        header('Location: ' . $basePath . '/?login=required');
        exit;
    }
    if ($assignmentId <= 0) {
        header('Location: ' . $basePath . '/?forbidden=1');
        exit;
    }
    // verify assignment belongs to class
    try {
        $stmt = $pdo->prepare('SELECT 1 FROM Assignments WHERE 
        assignment_id = ? AND class_id = ? LIMIT 1');
        $stmt->execute([$assignmentId, $classId]);
        if (!$stmt->fetchColumn()) {
            header('Location: ' . $basePath . '/?forbidden=1');
            exit;
        }
    } catch (PDOException $e) {
        error_log('Assignment verification failed: ' . $e->getMessage());
        header('Location: ' . $basePath .
         '/user/course-detail.php?class_id=' . urlencode($classId) . 
         '&assignment=error');
        exit;
    }

    if (mb_strlen($note) > 1000) {
        header('Location: ' . $basePath .
         '/user/course-detail.php?class_id=' . urlencode($classId) . 
         '&assignment=invalid');
        exit;
    }

    if (empty($_FILES['submission_file']) || $_FILES['submission_file']['error'] !== UPLOAD_ERR_OK) {
        header('Location: ' . $basePath .
         '/user/course-detail.php?class_id=' . 
         urlencode($classId) . '&assignment=missing_file');
        exit;
    }

    $file = $_FILES['submission_file'];
    $allowed = ['application/pdf', 'image/jpeg',
     'image/png', 'image/webp'];
    $maxSize = 5 * 1024 * 1024; // 5MB
    if (!in_array($file['type'], $allowed, true) || $file['size'] > $maxSize) {
        header('Location: ' . $basePath . 
        '/user/course-detail.php?class_id=' . urlencode($classId) .
         '&assignment=invalid_file');
        exit;
    }
    $uploadDir = __DIR__ . '/../uploads/assignments';
    if (!is_dir($uploadDir)) mkdir($uploadDir,
     0755, true);
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    if ($ext === '') $ext = 'pdf';
    $safeExt = preg_replace('/[^a-zA-Z0-9]+/', '', $ext);
    $filename = 'assign_' . $userId . '_' . $assignmentId . '_' . 
    time() . '.' . $safeExt;
    $targetPath = $uploadDir . '/' . $filename;
    $publicPath = $basePath . '/uploads/assignments/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        header('Location: ' . $basePath . 
        '/user/course-detail.php?class_id=' . urlencode($classId) . 
        '&assignment=upload_error');
        exit;
    }
    $fileNote = "File: " . $publicPath;

    $feedback = trim(($note ? "Note: " . $note : '') .
     ($fileNote ? "\n" . $fileNote : ''));

    try {
        $stmt = $pdo->prepare('SELECT submission_id
         FROM Assignment_Submissions WHERE assignment_id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$assignmentId, $userId]);
        $existingId = $stmt->fetchColumn();
        if ($existingId) {
            $stmt = $pdo->prepare('UPDATE Assignment_Submissions SET submission_date = CURRENT_TIMESTAMP, feedback = ? WHERE submission_id = ?');
            $stmt->execute([$feedback, $existingId]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO Assignment_Submissions (assignment_id, user_id, feedback) VALUES (?, ?, ?)');
            $stmt->execute([$assignmentId, $userId, $feedback]);
        }
        header('Location: ' . $basePath . '/user/course-detail.php?class_id=' . urlencode($classId) . '&assignment=success');
        exit;
    } catch (PDOException $e) {
        error_log('Assignment submission failed: ' . $e->getMessage());
        header('Location: ' . $basePath . '/user/course-detail.php?class_id=' . urlencode($classId) . '&assignment=error');
        exit;
    }
}

// handle contact teacher message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'contact_teacher') {
    $csrf = $_POST['csrf_token'] ?? '';
    $message = trim($_POST['message_to_teacher'] ?? '');

    if (empty($csrf) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
        header('Location: ' . $basePath . '/user/course-detail.php?class_id=' . urlencode($classId) . '&contact_msg=csrf');
        exit;
    }
    if (!$userId || !$isApproved || !$teacherId || $teacherId == $userId) {
        header('Location: ' . $basePath . '/?login=required');
        exit;
    }
    if (mb_strlen($message) < 2 || mb_strlen($message) > 1000) {
        header('Location: ' . $basePath . '/user/course-detail.php?class_id=' . urlencode($classId) . '&contact_msg=invalid');
        exit;
    }

    try {
        // find or create conversation
        $stmt = $pdo->prepare('SELECT conversation_id FROM Conversations WHERE (user1_id = ? AND user2_id = ?) OR (user1_id = ? AND user2_id = ?) LIMIT 1');
        $stmt->execute([$userId, $teacherId, $teacherId, $userId]);
        $conversationId = $stmt->fetchColumn();
        if (!$conversationId) {
            $stmt = $pdo->prepare('INSERT INTO Conversations (user1_id, user2_id) VALUES (?, ?)');
            $stmt->execute([$userId, $teacherId]);
            $conversationId = $pdo->lastInsertId();
        }

        // insert message
        $stmt = $pdo->prepare('INSERT INTO Messages (conversation_id, sender_id, message_text) VALUES (?, ?, ?)');
        $stmt->execute([$conversationId, $userId, $message]);
        $messageId = $pdo->lastInsertId();

        // add recipient entry for teacher
        $stmt = $pdo->prepare('INSERT INTO Message_Recipients (message_id, user_id, read_status) VALUES (?, ?, FALSE)');
        $stmt->execute([$messageId, $teacherId]);

        // mark sender as read
        $stmt = $pdo->prepare('INSERT INTO Message_Recipients (message_id, user_id, read_status, read_at) VALUES (?, ?, TRUE, CURRENT_TIMESTAMP)');
        $stmt->execute([$messageId, $userId]);

        header('Location: ' . $basePath . '/user/course-detail.php?class_id=' . urlencode($classId) . '&contact_msg=sent');
        exit;
    } catch (PDOException $e) {
        error_log('Contact teacher failed: ' . $e->getMessage());
        header('Location: ' . $basePath . '/user/course-detail.php?class_id=' . urlencode($classId) . '&contact_msg=error');
        exit;
    }
}

// handle quiz submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_quiz') {
    $csrf = $_POST['csrf_token'] ?? '';
    $quizId = isset($_POST['quiz_id']) ? (int) $_POST['quiz_id'] : 0;
    $isAjax = isset($_POST['ajax']) && $_POST['ajax'] === '1';

    if (empty($csrf) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
        if ($isAjax) {
            sendJsonResponse(['status' => 'error', 'reason' => 'csrf']);
        }
        header('Location: ' . $basePath . '/user/course-detail.php?class_id=' . urlencode($classId) . '&quiz_status=csrf');
        exit;
    }
    if (!$userId || !$isApproved) {
        if ($isAjax) {
            sendJsonResponse(['status' => 'error', 'reason' => 'auth']);
        }
        header('Location: ' . $basePath . '/?login=required');
        exit;
    }
    if ($quizId <= 0) {
        if ($isAjax) {
            sendJsonResponse(['status' => 'error', 'reason' => 'forbidden']);
        }
        header('Location: ' . $basePath . '/?forbidden=1');
        exit;
    }
    // verify quiz belongs to class
    try {
        $stmt = $pdo->prepare('SELECT 1 FROM Quizzes WHERE quiz_id = ? AND class_id = ? LIMIT 1');
        $stmt->execute([$quizId, $classId]);
        if (!$stmt->fetchColumn()) {
            if ($isAjax) {
                sendJsonResponse(['status' => 'error', 'reason' => 'forbidden']);
            }
            header('Location: ' . $basePath . '/?forbidden=1');
            exit;
        }
    } catch (PDOException $e) {
        error_log('Quiz verify failed: ' . $e->getMessage());
        if ($isAjax) {
            sendJsonResponse(['status' => 'error', 'reason' => 'server']);
        }
        header('Location: ' . $basePath . '/user/course-detail.php?class_id=' . urlencode($classId) . '&quiz_status=error');
        exit;
    }

    // calculate score
    $correct = 0;
    $autoQuestions = 0;
    if (!empty($quizQuestions[$quizId])) {
        foreach ($quizQuestions[$quizId] as $q) {
            $qId = $q['question_id'];
            $type = $q['question_type'];
            if ($type === 'short_answer') {
                continue; // not auto-graded
            }
            $autoQuestions++;
            $selected = isset($_POST['question'][$qId]) ? (int) $_POST['question'][$qId] : 0;
            if ($selected && !empty($quizAnswers[$qId])) {
                foreach ($quizAnswers[$qId] as $ans) {
                    if ((int)$ans['answer_id'] === $selected && (int)$ans['is_correct'] === 1) {
                        $correct++;
                    }
                }
            }
        }
    }
    $score = $autoQuestions > 0 ? ($correct / $autoQuestions) * 100 : 0;

    try {
        $stmt = $pdo->prepare('SELECT submission_id FROM Quiz_Submissions WHERE quiz_id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$quizId, $userId]);
        $existingId = $stmt->fetchColumn();
        if ($existingId) {
            $stmt = $pdo->prepare('UPDATE Quiz_Submissions SET submission_date = CURRENT_TIMESTAMP, score = ? WHERE submission_id = ?');
            $stmt->execute([$score, $existingId]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO Quiz_Submissions (quiz_id, user_id, score) VALUES (?, ?, ?)');
            $stmt->execute([$quizId, $userId, $score]);
        }
        $correctCount = (int) $correct;
        $totalAuto = (int) $autoQuestions;
        if ($isAjax) {
            sendJsonResponse(['status' => 'success', 'correct' => $correctCount, 'total' => $totalAuto]);
        }
        header('Location: ' . $basePath . '/user/course-detail.php?class_id=' . urlencode($classId) . '&quiz_status=success&correct=' . $correctCount . '&total=' . $totalAuto);
        exit;
    } catch (PDOException $e) {
        error_log('Quiz submission failed: ' . $e->getMessage());
        if ($isAjax) {
            sendJsonResponse(['status' => 'error', 'reason' => 'server']);
        }
        header('Location: ' . $basePath . '/user/course-detail.php?class_id=' . urlencode($classId) . '&quiz_status=error');
        exit;
    }
}

$assignmentStatus = $_GET['assignment'] ?? '';
$contactStatus = $_GET['contact_msg'] ?? '';
$quizStatus = $_GET['quiz_status'] ?? '';
$quizCorrect = isset($_GET['correct']) ? (int) $_GET['correct'] : null;
$quizTotal = isset($_GET['total']) ? (int) $_GET['total'] : null;

// fetch recent conversation messages with teacher (if approved)
$conversationMessages = [];
if ($userId && $isApproved && $teacherId) {
    try {
        $stmt = $pdo->prepare('SELECT conversation_id FROM Conversations WHERE (user1_id = ? AND user2_id = ?) OR (user1_id = ? AND user2_id = ?) LIMIT 1');
        $stmt->execute([$userId, $teacherId, $teacherId, $userId]);
        $convId = $stmt->fetchColumn();
        if ($convId) {
            $stmt = $pdo->prepare('
                SELECT m.message_id, m.sender_id, u.full_name AS sender_name, m.message_text, m.sent_at
                FROM Messages m
                LEFT JOIN Users u ON m.sender_id = u.user_id
                WHERE m.conversation_id = ?
                ORDER BY m.sent_at ASC
                LIMIT 50
            ');
            $stmt->execute([$convId]);
            $conversationMessages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {
        error_log('Conversation fetch failed: ' . $e->getMessage());
    }
}

include __DIR__ . '/header.php';
?>

<!-- Enroll Modal -->
<div id="enroll-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden justify-center items-center z-50">
    <div class="bg-white rounded-2xl w-96 p-6 relative">
        <button onclick="toggleModal('enroll-modal')" class="absolute top-4 right-4 text-gray-500 hover:text-gray-800 text-xl">&times;</button>
        <h2 class="text-2xl font-bold mb-4 text-indigo-600">Submit Enrollment</h2>
        <p class="text-sm text-gray-600 mb-3">Upload your payment proof to request enrollment.</p>
        <form class="space-y-3" method="post" enctype="multipart/form-data" action="<?php echo htmlspecialchars($basePath . '/user/course-detail.php?class_id=' . urlencode($classId)); ?>">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            <input type="hidden" name="class_id" value="<?php echo htmlspecialchars($classId); ?>">
            <input type="hidden" name="action" value="enroll">
            <label class="block text-sm text-gray-600">Payment proof (JPEG/PNG/WebP, max 3MB)</label>
            <input type="file" name="transaction_screenshot" accept="image/*" required class="block w-full text-sm text-gray-700 border rounded px-3 py-2">
            <button type="submit" class="w-full bg-indigo-600 text-white py-2 rounded-xl hover:bg-indigo-700 transition">Submit</button>
        </form>
    </div>
</div>

<section class="bg-indigo-50 py-12 px-6">
    <div class="max-w-6xl mx-auto grid md:grid-cols-2 gap-8 items-center">
        <div>
            <p class="text-sm uppercase tracking-wide text-indigo-500 mb-2">Class #<?php echo htmlspecialchars($course['class_id']); ?></p>
            <h1 class="text-3xl md:text-4xl font-bold text-gray-800 mb-3"><?php echo htmlspecialchars($course['class_name']); ?></h1>
            <p class="text-gray-600 mb-2">Year <?php echo htmlspecialchars($course['year']); ?></p>
            <p class="text-gray-700 mb-2">Instructor: <?php echo htmlspecialchars($course['teacher_name'] ?: 'Instructor TBD'); ?></p>
            <p class="text-gray-600 mb-4">Contact: <?php echo htmlspecialchars($course['teacher_email'] ?: 'Not available'); ?></p>
            <p class="text-gray-800 font-semibold mb-6">Price: <?php echo htmlspecialchars($course['class_price']); ?></p>
            <?php if ($enrolled): ?>
                <p class="inline-block mb-4 px-3 py-1 rounded-full text-sm <?php echo $isApproved ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-800'; ?>">
                    Enrollment status: <?php echo htmlspecialchars($enrollmentStatus ?: 'Pending'); ?>
                </p>
            <?php endif; ?>
            <div class="flex flex-wrap gap-3">
                <?php if ($enrolled): ?>
                    <button class="bg-green-600 text-white px-6 py-2 rounded-xl cursor-default">Already Enrolled</button>
                <?php elseif ($userId): ?>
                    <button id="open-enroll-modal" class="bg-indigo-600 text-white px-6 py-2 rounded-xl hover:bg-indigo-700 transition">Enroll Now</button>
                <?php else: ?>
                    <button id="enroll-btn" class="bg-indigo-600 text-white px-6 py-2 rounded-xl hover:bg-indigo-700 transition">Enroll Now</button>
                <?php endif; ?>
                <a href="<?php echo htmlspecialchars($basePath . '/?register=open'); ?>" class="hidden" id="login-link-anchor"></a>
            </div>
            <p class="text-sm text-gray-500 mt-3">
                <?php
                    if ($enrolled) echo 'You are enrolled in this class.';
                    elseif ($userId) echo 'Submit a payment proof to enroll.';
                    else echo 'You must be logged in to enroll.';
                ?>
            </p>
        </div>
        <div class="rounded-2xl overflow-hidden shadow">
            <img src="<?php echo htmlspecialchars($heroImg); ?>" alt="<?php echo htmlspecialchars($course['class_name']); ?>" class="w-full h-72 object-cover">
        </div>
    </div>
</section>

<section class="max-w-6xl mx-auto py-12 px-6">
    <h2 class="text-2xl font-semibold text-gray-800 mb-4">About this class</h2>
    <p class="text-gray-600 mb-6">
        <?php
            $desc = trim((string)($course['description'] ?? ''));
            if ($desc !== '') {
                echo htmlspecialchars($desc);
            } else {
                echo 'Dive into ' . htmlspecialchars($course['class_name']) . '. This class is designed to guide students through hands-on learning with guidance from ' . htmlspecialchars($course['teacher_name'] ?: 'your instructor') . '.';
            }
        ?>
    </p>
    <div class="grid md:grid-cols-2 gap-6">
        <div class="bg-white shadow rounded-xl p-5">
            <h3 class="text-lg font-semibold text-gray-800 mb-3">Details</h3>
            <ul class="text-gray-600 space-y-2 text-sm">
                <li>Year: <?php echo htmlspecialchars($course['year']); ?></li>
                <li>Instructor: <?php echo htmlspecialchars($course['teacher_name'] ?: 'Instructor TBD'); ?></li>
                <li>Contact: <?php echo htmlspecialchars($course['teacher_email'] ?: 'Not available'); ?></li>
                <li>Price: <?php echo htmlspecialchars($course['class_price']); ?></li>
            </ul>
        </div>
        <div class="bg-white shadow rounded-xl p-5">
            <h3 class="text-lg font-semibold text-gray-800 mb-3">What you'll get</h3>
            <ul class="text-gray-600 space-y-2 text-sm list-disc list-inside">
                <li>Structured lessons and materials</li>
                <li>Progress tracking in your dashboard</li>
                <li>Assignments and quizzes (where available)</li>
            </ul>
        </div>
    </div>
</section>


<section class="max-w-6xl mx-auto py-10 px-6">
    <h2 class="text-2xl font-semibold text-gray-800 mb-4">Announcements</h2>
    <?php if (!$enrolled): ?>
        <p class="text-gray-500 text-sm">Enroll to see announcements for this class.</p>
    <?php elseif (empty($announcements)): ?>
        <p class="text-gray-500 text-sm">No announcements yet.</p>
    <?php else: ?>
        <div class="space-y-3">
            <?php foreach ($announcements as $note): ?>
                <div class="bg-white shadow rounded-lg p-4">
                    <div class="flex items-center justify-between text-xs text-gray-500 mb-1">
                        <span><?php echo htmlspecialchars($note['post_date']); ?></span>
                        <span><?php echo htmlspecialchars($note['posted_by_name'] ?? 'Instructor'); ?></span>
                    </div>
                    <p class="text-gray-800 text-sm"><?php echo nl2br(htmlspecialchars($note['announcement_text'])); ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>


<section id="feedback" class="max-w-6xl mx-auto py-10 px-6">
    <h2 class="text-2xl font-semibold text-gray-800 mb-4">Class Feedback</h2>

    <?php if (!empty($_SESSION['feedback_flash'])): ?>
        <div class="mb-4 rounded-xl bg-green-100 text-green-800 px-4 py-3 text-sm">
            <?php echo htmlspecialchars($_SESSION['feedback_flash']); ?>
        </div>
        <?php unset($_SESSION['feedback_flash']); ?>
    <?php endif; ?>

    <?php if ($feedbackError !== ''): ?>
        <div class="mb-4 rounded-xl bg-red-100 text-red-800 px-4 py-3 text-sm">
            <?php echo htmlspecialchars($feedbackError); ?>
        </div>
    <?php endif; ?>

    <div class="grid md:grid-cols-2 gap-6">
        <div class="bg-white shadow rounded-xl p-5">
            <h3 class="text-lg font-semibold text-gray-800 mb-3">Leave feedback</h3>
            <?php if (!empty($_SESSION['user'])): ?>
                <form method="post" class="space-y-4">
                    <input type="hidden" name="action" value="add_feedback">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <input type="hidden" name="class_id" value="<?php echo htmlspecialchars($classId); ?>">
                    <div>
                        <label for="rating" class="block text-sm font-medium text-gray-700 mb-1">Rating</label>
                        <select id="rating" name="rating" required class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="">Select rating</option>
                            <option value="5">5 - Excellent</option>
                            <option value="4">4 - Very Good</option>
                            <option value="3">3 - Good</option>
                            <option value="2">2 - Fair</option>
                            <option value="1">1 - Poor</option>
                        </select>
                    </div>
                    <div>
                        <label for="comment" class="block text-sm font-medium text-gray-700 mb-1">Comment</label>
                        <textarea id="comment" name="comment" rows="4" required maxlength="500" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Share your thoughts..."></textarea>
                    </div>
                    <button type="submit" class="bg-indigo-600 text-white px-5 py-2 rounded-xl font-semibold hover:bg-indigo-700 transition">Submit Feedback</button>
                    <p class="text-xs text-gray-500 mt-2">Your feedback will appear after approval.</p>
                </form>
            <?php else: ?>
                <p class="text-gray-600 mb-4">Please log in to submit feedback.</p>
                <button onclick="toggleModal('login-modal')" class="bg-indigo-600 text-white px-5 py-2 rounded-xl font-semibold hover:bg-indigo-700 transition">Login</button>
            <?php endif; ?>
        </div>

        <div class="bg-white shadow rounded-xl p-5">
            <h3 class="text-lg font-semibold text-gray-800 mb-3">Recent feedback</h3>
            <?php if (!empty($classFeedback)): ?>
                <div class="space-y-4">
                    <?php foreach ($classFeedback as $fb): ?>
                        <div class="border border-gray-100 rounded-lg p-4">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($fb['full_name']); ?></span>
                                <span class="text-sm text-amber-600">
                                    <?php
                                    $stars = (int)round((float)$fb['rating']);
                                    echo 'Rating: ' . $stars . '/5';
                                    ?>
                                </span>
                            </div>
                            <p class="text-gray-600 text-sm"><?php echo htmlspecialchars($fb['comment']); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-gray-500 text-sm">No feedback yet.</p>
            <?php endif; ?>
        </div>
    </div>
</section>


<section class="max-w-6xl mx-auto py-10 px-6">
    <h2 class="text-2xl font-semibold text-gray-800 mb-4">Lessons</h2>
    <?php if (!$enrolled): ?>
        <p class="text-gray-500 text-sm">Enroll to view lessons.</p>
    <?php elseif (!$isApproved): ?>
        <p class="text-gray-500 text-sm">Your enrollment is pending approval. Lessons will unlock once approved.</p>
    <?php else: ?>
        <?php if (!empty($lessons)): ?>
            <div class="grid md:grid-cols-2 gap-4">
                <?php foreach ($lessons as $idx => $lesson): ?>
                    <div class="bg-white shadow rounded-xl p-4 flex flex-col gap-3" data-progress-type="lesson" data-progress-id="<?php echo htmlspecialchars($lesson['lesson_id']); ?>">
                        <div>
                            <p class="text-xs text-gray-400 mb-1"><?php echo htmlspecialchars($lesson['lesson_date']); ?></p>
                            <h3 class="text-lg font-semibold text-gray-800">Lesson <?php echo ($lessonOffset + $idx + 1); ?>: <?php echo htmlspecialchars($lesson['lesson_title']); ?></h3>
                            <p class="text-gray-600 text-sm mt-2"><?php echo htmlspecialchars($lesson['lesson_description'] ?? ''); ?></p>
                        </div>
                        <?php
                            $hasVideo = !empty($lesson['youtube_link']) && strtolower(trim((string)$lesson['youtube_link'])) !== 'null';
                            $hasPdf = !empty($lesson['pdf_url']) && strtolower(trim((string)$lesson['pdf_url'])) !== 'null';
                        ?>
                        <?php if ($hasVideo || $hasPdf): ?>
                            <div class="flex gap-3 text-sm">
                                <?php if ($hasVideo): ?>
                                    <a class="text-indigo-600 hover:underline" href="<?php echo htmlspecialchars($lesson['youtube_link']); ?>" target="_blank" rel="noopener">Watch</a>
                                <?php endif; ?>
                                <?php if ($hasPdf): ?>
                                    <a class="text-indigo-600 hover:underline" href="<?php echo htmlspecialchars($lesson['pdf_url']); ?>" target="_blank" rel="noopener">Download PDF</a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <button type="button" class="mark-complete px-3 py-2 rounded border text-sm self-start">Mark as done</button>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php
                if ($isApproved && $lessonTotal > $lessonsPerPage) {
                    $lessonPages = (int) ceil($lessonTotal / $lessonsPerPage);
                    $buildLessonUrl = function($page) use ($basePath, $classId) {
                        $url = $basePath . '/user/course-detail.php?class_id=' . urlencode($classId);
                        if ($page > 1) $url .= '&lesson_page=' . $page;
                        return $url;
                    };
            ?>
                <div class="flex items-center gap-2 mt-4">
                    <?php if ($lessonPage > 1): ?>
                        <a class="px-3 py-1 rounded border text-sm" href="<?php echo htmlspecialchars($buildLessonUrl($lessonPage - 1)); ?>">&laquo; Prev</a>
                    <?php endif; ?>
                    <span class="text-sm text-gray-600">Page <?php echo $lessonPage; ?> of <?php echo $lessonPages; ?></span>
                    <?php if ($lessonPage < $lessonPages): ?>
                        <a class="px-3 py-1 rounded border text-sm" href="<?php echo htmlspecialchars($buildLessonUrl($lessonPage + 1)); ?>">Next &raquo;</a>
                    <?php endif; ?>
                </div>
            <?php } ?>
        <?php else: ?>
            <p class="text-gray-500 text-sm">No lessons published yet.</p>
        <?php endif; ?>
    <?php endif; ?>
</section>

<section class="max-w-6xl mx-auto py-10 px-6">
    <h2 class="text-2xl font-semibold text-gray-800 mb-4">Quizzes</h2>
    <?php if ($quizStatus === 'success'): ?>
        <?php $falseCount = ($quizTotal !== null && $quizTotal >= 0) ? max(0, $quizTotal - (int)$quizCorrect) : null; ?>
        <p class="mb-3 text-sm px-3 py-2 rounded bg-green-100 text-green-700 inline-block">
            Quiz submitted<?php if ($quizTotal !== null && $quizTotal > 0): ?> â€” Correct: <?php echo htmlspecialchars($quizCorrect); ?>, Incorrect: <?php echo htmlspecialchars($falseCount); ?><?php endif; ?>.
        </p>
    <?php elseif ($quizStatus === 'csrf'): ?>
        <p class="mb-3 text-sm px-3 py-2 rounded bg-red-100 text-red-700 inline-block">Session expired. Please retry.</p>
    <?php elseif ($quizStatus === 'error'): ?>
        <p class="mb-3 text-sm px-3 py-2 rounded bg-red-100 text-red-700 inline-block">Could not submit quiz.</p>
    <?php endif; ?>
    <?php if (!$enrolled): ?>
        <p class="text-gray-500 text-sm">Enroll to view quizzes.</p>
    <?php elseif (!$isApproved): ?>
        <p class="text-gray-500 text-sm">Your enrollment is pending approval. Quizzes will unlock once approved.</p>
    <?php elseif (!empty($quizzes)): ?>
        <div class="space-y-4">
            <?php foreach ($quizzes as $quiz): ?>
                <div class="bg-white shadow rounded-xl p-4 flex flex-col gap-4">
                    <div>
                        <p class="text-xs text-gray-400 mb-1"><?php echo htmlspecialchars($quiz['due_date'] ?? ''); ?></p>
                        <h3 class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($quiz['title']); ?></h3>
                        <p class="text-gray-600 text-sm mt-2"><?php echo htmlspecialchars($quiz['description'] ?? ''); ?></p>
                    </div>
                    <?php
                        $questions = $quizQuestions[$quiz['quiz_id']] ?? [];
                    ?>
                    <?php if (!empty($questions)): ?>
                        <button type="button" class="text-indigo-600 text-sm font-medium underline self-start quiz-toggle" data-quiz-toggle="<?php echo htmlspecialchars($quiz['quiz_id']); ?>">Answer quiz</button>
                        <form method="post" action="<?php echo htmlspecialchars($basePath . '/user/course-detail.php?class_id=' . urlencode($classId)); ?>" class="space-y-3 hidden" data-quiz-form="<?php echo htmlspecialchars($quiz['quiz_id']); ?>">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <input type="hidden" name="action" value="submit_quiz">
                            <input type="hidden" name="quiz_id" value="<?php echo htmlspecialchars($quiz['quiz_id']); ?>">
                            <input type="hidden" name="ajax" value="1">
                            <?php foreach ($questions as $idx => $q):
                                $answers = $quizAnswers[$q['question_id']] ?? [];
                            ?>
                                <div class="border border-gray-200 rounded-lg p-3">
                                    <p class="text-sm font-semibold text-gray-800 mb-2">Q<?php echo $idx + 1; ?>. <?php echo htmlspecialchars($q['question_text']); ?></p>
                                    <?php if ($q['question_type'] === 'multiple_choice' || $q['question_type'] === 'true_false'): ?>
                                        <div class="space-y-2">
                                            <?php foreach ($answers as $ans): ?>
                                                <label class="flex items-center gap-2 text-sm text-gray-700">
                                                    <input type="radio" name="question[<?php echo htmlspecialchars($q['question_id']); ?>]" value="<?php echo htmlspecialchars($ans['answer_id']); ?>" class="text-indigo-600">
                                                    <span><?php echo htmlspecialchars($ans['answer_text']); ?></span>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <textarea name="question_text[<?php echo htmlspecialchars($q['question_id']); ?>]" rows="2" class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Your answer"></textarea>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                            <div class="text-sm text-gray-600" data-quiz-result="<?php echo htmlspecialchars($quiz['quiz_id']); ?>"></div>
                            <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-indigo-700 transition">Submit quiz</button>
                        </form>
                    <?php else: ?>
                        <p class="text-sm text-gray-500">No questions available for this quiz.</p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="text-gray-500 text-sm">No quizzes available yet.</p>
    <?php endif; ?>
</section>

<section class="max-w-6xl mx-auto py-10 px-6">
    <h2 class="text-2xl font-semibold text-gray-800 mb-4">Learning Materials</h2>
    <?php if (!$enrolled): ?>
        <p class="text-gray-500 text-sm">Enroll to access materials.</p>
    <?php elseif (!$isApproved): ?>
        <p class="text-gray-500 text-sm">Materials unlock once your enrollment is approved.</p>
    <?php elseif (!empty($materials)): ?>
        <div class="grid md:grid-cols-2 gap-4">
            <?php foreach ($materials as $mat): ?>
                <div class="bg-white shadow rounded-xl p-4 flex items-center justify-between">
                    <div>
                        <p class="text-xs text-gray-400 mb-1"><?php echo htmlspecialchars($mat['upload_date']); ?></p>
                        <h3 class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($mat['title']); ?></h3>
                        <p class="text-gray-500 text-sm capitalize"><?php echo htmlspecialchars($mat['material_type']); ?></p>
                    </div>
                    <a class="text-indigo-600 hover:underline font-medium" href="<?php echo htmlspecialchars($mat['file_url']); ?>" target="_blank" rel="noopener">Open</a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="text-gray-500 text-sm">No materials available yet.</p>
    <?php endif; ?>
</section>

<section class="max-w-6xl mx-auto py-10 px-6">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-2xl font-semibold text-gray-800">Assignments</h2>
        <?php if ($assignmentStatus === 'success'): ?>
            <span class="text-sm px-3 py-1 rounded bg-green-100 text-green-700">Submission sent</span>
        <?php elseif ($assignmentStatus === 'invalid' || $assignmentStatus === 'invalid_file'): ?>
            <span class="text-sm px-3 py-1 rounded bg-red-100 text-red-700">Please provide a valid note/file.</span>
        <?php elseif ($assignmentStatus === 'missing_file'): ?>
            <span class="text-sm px-3 py-1 rounded bg-red-100 text-red-700">Please attach a file.</span>
        <?php elseif ($assignmentStatus === 'upload_error' || $assignmentStatus === 'error'): ?>
            <span class="text-sm px-3 py-1 rounded bg-red-100 text-red-700">Could not submit. Try again.</span>
        <?php elseif ($assignmentStatus === 'csrf'): ?>
            <span class="text-sm px-3 py-1 rounded bg-red-100 text-red-700">Session expired. Please retry.</span>
        <?php endif; ?>
    </div>
    <?php if (!$enrolled): ?>
        <p class="text-gray-500 text-sm">Enroll to view assignments.</p>
    <?php elseif (!$isApproved): ?>
        <p class="text-gray-500 text-sm">Assignments unlock once your enrollment is approved.</p>
    <?php elseif (!empty($assignments)): ?>
        <p id="assignment-lock" class="text-sm text-yellow-700 bg-yellow-50 border border-yellow-200 rounded px-3 py-2 mb-4 hidden">Complete all lessons before submitting assignments.</p>
        <div class="space-y-5">
            <?php foreach ($assignments as $assignment): 
                $submission = $userSubmissions[$assignment['assignment_id']] ?? null;
            ?>
                <div class="bg-white shadow rounded-xl p-5">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($assignment['title']); ?></h3>
                            <p class="text-gray-500 text-sm">Due: <?php echo htmlspecialchars($assignment['due_date'] ?? ''); ?></p>
                        </div>
                        <?php if ($submission): ?>
                            <span class="text-sm px-3 py-1 rounded bg-green-100 text-green-700">Submitted</span>
                        <?php endif; ?>
                    </div>
                    <p class="text-gray-600 text-sm mt-2 mb-4"><?php echo htmlspecialchars($assignment['description'] ?? ''); ?></p>
                    <form method="post" enctype="multipart/form-data" class="space-y-3" data-assignment-form action="<?php echo htmlspecialchars($basePath . '/user/course-detail.php?class_id=' . urlencode($classId)); ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <input type="hidden" name="class_id" value="<?php echo htmlspecialchars($classId); ?>">
                        <input type="hidden" name="assignment_id" value="<?php echo htmlspecialchars($assignment['assignment_id']); ?>">
                        <input type="hidden" name="action" value="submit_assignment">
                        <div>
                            <label class="block text-sm text-gray-700 mb-1">Submission note (optional)</label>
                            <textarea name="submission_note" rows="2" class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Add a short note or link..."></textarea>
                        </div>
                        <div>
                            <label class="block text-sm text-gray-700 mb-1">Attach file (PDF/Image, max 5MB)</label>
                            <input type="file" name="submission_file" accept=".pdf,image/*" class="w-full text-sm assignment-file" required>
                        </div>
                        <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-indigo-700 transition assignment-submit" disabled>
                            <?php echo $submission ? 'Resubmit' : 'Send submission'; ?>
                        </button>
                        <?php if ($submission): ?>
                            <p class="text-xs text-gray-500 mt-2">Last submitted: <?php echo htmlspecialchars($submission['submission_date']); ?></p>
                            <button type="button" class="mt-2 text-sm text-indigo-600 underline" data-feedback-toggle="fb-<?php echo htmlspecialchars($assignment['assignment_id']); ?>">View grade & feedback</button>
                            <div id="fb-<?php echo htmlspecialchars($assignment['assignment_id']); ?>" class="hidden mt-2 border border-gray-200 rounded p-3 text-sm bg-gray-50">
                                <?php
                                    $grade = $submission['grade'] ?? null;
                                    $feedbackText = $submission['feedback'] ?? '';
                                    $hasFeedback = trim((string)$feedbackText) !== '';
                                    $hasGrade = $grade !== null && $grade !== '';
                                ?>
                                <p class="font-semibold text-gray-800 mb-1">Grade: <?php echo $hasGrade ? htmlspecialchars($grade) : 'Not graded yet'; ?></p>
                                <p class="text-gray-700">
                                    <?php
                                        if ($hasFeedback) {
                                            $cleanFeedback = preg_replace('/File:\\s*\\S+/i', '[Attachment provided]', $feedbackText);
                                            echo nl2br(htmlspecialchars(trim($cleanFeedback)));
                                        } else {
                                            echo 'No feedback yet. Your instructor has not provided comments.';
                                        }
                                    ?>
                                </p>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="text-gray-500 text-sm">No assignments available yet.</p>
    <?php endif; ?>
</section>

<section class="max-w-6xl mx-auto py-10 px-6">
    <h2 class="text-2xl font-semibold text-gray-800 mb-4">Certificate</h2>
    <?php if (!$enrolled): ?>
        <p class="text-gray-500 text-sm">Enroll and complete your course to receive a certificate.</p>
    <?php elseif (!$isApproved): ?>
        <p class="text-gray-500 text-sm">Certificate unlocks once your enrollment is approved.</p>
    <?php elseif (!$hasGradedSubmission): ?>
        <p class="text-gray-500 text-sm">Certificate will be available after your work is graded.</p>
    <?php elseif (!empty($certificateUrl)): ?>
        <a class="inline-flex items-center gap-2 bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-indigo-700 transition" href="certificates.php" target="_blank" rel="noopener">Get certificate</a>
    <?php else: ?>
        <p class="text-gray-500 text-sm">Certificate is not available yet. Please try again shortly.</p>
    <?php endif; ?>
</section>

<section class="max-w-6xl mx-auto py-10 px-6">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-2xl font-semibold text-gray-800">Contact your instructor</h2>
        <?php if ($contactStatus === 'sent'): ?>
            <span class="text-sm px-3 py-1 rounded bg-green-100 text-green-700" data-contact-status>Message sent</span>
        <?php elseif ($contactStatus === 'invalid'): ?>
            <span class="text-sm px-3 py-1 rounded bg-red-100 text-red-700" data-contact-status>Please enter a message.</span>
        <?php elseif ($contactStatus === 'csrf'): ?>
            <span class="text-sm px-3 py-1 rounded bg-red-100 text-red-700" data-contact-status>Session expired. Try again.</span>
        <?php elseif ($contactStatus === 'error'): ?>
            <span class="text-sm px-3 py-1 rounded bg-red-100 text-red-700" data-contact-status>Could not send message.</span>
        <?php endif; ?>
    </div>
    <?php if (!$enrolled): ?>
        <p class="text-gray-500 text-sm">Enroll to contact your instructor.</p>
    <?php elseif (!$isApproved): ?>
        <p class="text-gray-500 text-sm">You can contact your instructor once your enrollment is approved.</p>
    <?php elseif (!$teacherId): ?>
        <p class="text-gray-500 text-sm">Instructor contact unavailable.</p>
    <?php else: ?>
        <div class="space-y-4">
            <form method="post" action="<?php echo htmlspecialchars($basePath . '/user/course-detail.php?class_id=' . urlencode($classId)); ?>" class="space-y-3 max-w-3xl">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="action" value="contact_teacher">
                <label class="block text-sm text-gray-700">Message</label>
                <textarea name="message_to_teacher" rows="3" class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Ask a question or share an update..." required></textarea>
                <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-indigo-700 transition">Send message</button>
            </form>

            <?php if (!empty($conversationMessages)): ?>
                <div class="max-w-3xl">
                    <h3 class="text-sm font-semibold text-gray-700 mb-2">Conversation history</h3>
                    <div class="bg-white border border-gray-200 rounded-lg divide-y divide-gray-100">
                        <?php foreach ($conversationMessages as $msg): ?>
                            <div class="p-3">
                                <div class="flex items-center justify-between text-xs text-gray-500 mb-1">
                                    <span class="font-medium text-gray-700"><?php echo htmlspecialchars($msg['sender_name'] ?? 'User'); ?></span>
                                    <span><?php echo htmlspecialchars($msg['sent_at']); ?></span>
                                </div>
                                <p class="text-sm text-gray-800"><?php echo nl2br(htmlspecialchars($msg['message_text'])); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php else: ?>
                <p class="text-sm text-gray-500">No messages yet. Send the first one above.</p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>

<script>
(function(){
    // strip contact_msg from URL after first paint so notification shows only once
    try {
        var url = new URL(window.location.href);
        if (url.searchParams.has('contact_msg')) {
            url.searchParams.delete('contact_msg');
            var newSearch = url.searchParams.toString();
            var newUrl = url.pathname + (newSearch ? '?' + newSearch : '') + url.hash;
            history.replaceState(null, '', newUrl);
        }
    } catch(e) {}

    var enrollBtn = document.getElementById('enroll-btn');
    if(enrollBtn){
        enrollBtn.addEventListener('click', function(e){
            e.preventDefault();
            if(typeof ensureModalOpen === 'function'){
                ensureModalOpen('login-modal');
            }
            var container = document.querySelector('#login-modal .bg-white');
            if(container){
                var alert = document.createElement('div');
                alert.className = 'mb-3 px-4 py-2 rounded text-sm bg-red-100 text-red-700';
                alert.textContent = "Please log in to enroll.";
                container.prepend(alert);
            } else {
                alert('Please log in to enroll.');
            }
        });
    }

    var openEnroll = document.getElementById('open-enroll-modal');
    if(openEnroll){
        openEnroll.addEventListener('click', function(e){
            e.preventDefault();
            if(typeof ensureModalOpen === 'function'){
                ensureModalOpen('enroll-modal');
            } else {
                var modal = document.getElementById('enroll-modal');
                if(modal){
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                }
            }
        });
    }

    // simple client-side progress tracker
    var userId = "<?php echo htmlspecialchars($userId ?? ''); ?>";
    var classId = "<?php echo htmlspecialchars($classId); ?>";
    var storageKey = userId ? 'progress_' + userId + '_' + classId : null;
    function loadProgress(){
        if(!storageKey) return {};
        try {
            var data = localStorage.getItem(storageKey);
            return data ? JSON.parse(data) : {};
        } catch(e){
            return {};
        }
    }
    function saveProgress(state){
        if(!storageKey) return;
        try {
            localStorage.setItem(storageKey, JSON.stringify(state));
        } catch(e){}
    }
    var progressState = loadProgress();
    document.querySelectorAll('.mark-complete').forEach(function(btn){
        var card = btn.closest('[data-progress-type]');
        if(!card) return;
        var type = card.getAttribute('data-progress-type');
        var id = card.getAttribute('data-progress-id');
        var key = type + '_' + id;
        function apply(){
            if(progressState[key]){
                btn.textContent = 'Done';
                btn.classList.add('bg-green-100','text-green-700','border-green-200');
            } else {
                btn.textContent = 'Mark as done';
                btn.classList.remove('bg-green-100','text-green-700','border-green-200');
            }
        }
        apply();
        btn.addEventListener('click', function(){
            progressState[key] = !progressState[key];
            apply();
            saveProgress(progressState);
            refreshAssignmentLock();
        });
    });

    var assignmentLocked = false;
    function refreshAssignmentLock(){
        var lessonCards = document.querySelectorAll('[data-progress-type="lesson"]');
        var totalLessons = lessonCards.length;
        var doneLessons = 0;
        lessonCards.forEach(function(card){
            var key = 'lesson_' + card.getAttribute('data-progress-id');
            if(progressState[key]) doneLessons++;
        });
        var locked = totalLessons > 0 && doneLessons < totalLessons;
        assignmentLocked = locked;
        var lockMsg = document.getElementById('assignment-lock');
        var forms = document.querySelectorAll('[data-assignment-form]');
        forms.forEach(function(form){
            var submitBtn = form.querySelector('.assignment-submit');
            var fileInput = form.querySelector('.assignment-file');
            var textareas = form.querySelectorAll('textarea');

            if(locked){
                if(submitBtn){
                    submitBtn.disabled = true;
                    submitBtn.classList.add('opacity-60','cursor-not-allowed');
                }
                if(fileInput){
                    fileInput.disabled = true;
                    fileInput.classList.add('opacity-60','cursor-not-allowed');
                }
                textareas.forEach(function(el){
                    el.disabled = true;
                    el.classList.add('opacity-60','cursor-not-allowed');
                });
            } else {
                if(fileInput){
                    fileInput.disabled = false;
                    fileInput.classList.remove('opacity-60','cursor-not-allowed');
                }
                textareas.forEach(function(el){
                    el.disabled = false;
                    el.classList.remove('opacity-60','cursor-not-allowed');
                });
                if(submitBtn){
                    var hasFile = fileInput && fileInput.files && fileInput.files.length > 0;
                    submitBtn.disabled = !hasFile;
                    submitBtn.classList.toggle('opacity-60', !hasFile);
                    submitBtn.classList.toggle('cursor-not-allowed', !hasFile);
                }
            }
        });
        if(lockMsg){
            if(locked) lockMsg.classList.remove('hidden');
            else lockMsg.classList.add('hidden');
        }
        return locked;
    }
    refreshAssignmentLock();

    // guard submission if locked or missing file
    document.querySelectorAll('[data-assignment-form]').forEach(function(form){
        var fileInput = form.querySelector('.assignment-file');
        var submitBtn = form.querySelector('.assignment-submit');
        function updateSubmitState(){
            var hasFile = fileInput && fileInput.files && fileInput.files.length > 0;
            var blocked = assignmentLocked || !hasFile;
            if(submitBtn){
                submitBtn.disabled = blocked;
                submitBtn.classList.toggle('opacity-60', blocked);
                submitBtn.classList.toggle('cursor-not-allowed', blocked);
            }
        }
        if(fileInput){
            fileInput.addEventListener('change', updateSubmitState);
        }
        form.addEventListener('submit', function(e){
            var hasFile = fileInput && fileInput.files && fileInput.files.length > 0;
            if(assignmentLocked || !hasFile){
                e.preventDefault();
                alert(assignmentLocked ? 'Please complete all lessons before submitting assignments.' : 'Please attach a file before submitting.');
            }
        });
        updateSubmitState();
    });

    // toggle feedback/grade panels
    document.querySelectorAll('[data-feedback-toggle]').forEach(function(btn){
        btn.addEventListener('click', function(){
            var target = document.getElementById(btn.getAttribute('data-feedback-toggle'));
            if(target){
                target.classList.toggle('hidden');
            }
        });
    });

    // quiz toggle show/hide
    document.querySelectorAll('.quiz-toggle').forEach(function(btn){
        btn.addEventListener('click', function(){
            var id = btn.getAttribute('data-quiz-toggle');
            var form = document.querySelector('[data-quiz-form="'+id+'"]');
            if(form){
                form.classList.toggle('hidden');
            }
        });
    });

    // ajax submit quizzes and show result inline without reload
    document.querySelectorAll('[data-quiz-form]').forEach(function(form){
        form.addEventListener('submit', function(e){
            e.preventDefault();
            var quizId = form.getAttribute('data-quiz-form');
            var resultEl = document.querySelector('[data-quiz-result="'+quizId+'"]');
            var btn = form.querySelector('button[type="submit"]');
            var actionUrl = form.getAttribute('action') || window.location.href;
            if(btn){
                btn.disabled = true;
                btn.classList.add('opacity-60','cursor-not-allowed');
            }
            var fd = new FormData(form);
            fetch(actionUrl, {
                method: 'POST',
                body: fd,
                headers: {'X-Requested-With': 'XMLHttpRequest'}
            }).then(function(res){
                if(!res.ok){
                    return res.text().then(function(txt){
                        throw {name:'http', status: res.status, raw: txt};
                    });
                }
                return res.text().then(function(txt){
                    try { return {data: JSON.parse(txt), raw: txt}; }
                    catch(e){ throw {name:'parse', raw: txt}; }
                });
            }).then(function(data){
                console.log('quiz submit response', data.data);
                if(!resultEl) return;
                var payload = data.data || {};
                if(payload.status === 'success'){
                    var correct = payload.correct || 0;
                    var total = payload.total || 0;
                    var incorrect = total > 0 ? Math.max(0, total - correct) : 0;
                    resultEl.textContent = 'Submitted. Correct: ' + correct + ', Incorrect: ' + incorrect + '.';
                    resultEl.className = 'text-sm text-green-700';
                } else {
                    var reason = payload.reason || '';
                    var msg = 'Could not submit quiz. Please try again.';
                    if(reason === 'csrf') msg = 'Session expired. Please refresh.';
                    else if(reason === 'auth') msg = 'Please log in and ensure enrollment is approved.';
                    else if(reason === 'forbidden') msg = 'This quiz is not available.';
                    else if(reason === 'server') msg = 'Server error. Please retry.';
                    resultEl.textContent = msg;
                    resultEl.className = 'text-sm text-red-700';
                }
            }).catch(function(err){
                console.error('quiz submit failed', err);
                if(resultEl){
                    var msg = 'Could not submit quiz. Please try again.';
                    if(err && err.name === 'parse') msg = 'Unexpected response: ' + (err.raw ? err.raw.substring(0,200) : 'parse error');
                    else if(err && err.name === 'http') msg = 'Request failed (' + (err.status || 'error') + '): ' + (err.raw ? err.raw.substring(0,200) : '');
                    resultEl.textContent = msg;
                    resultEl.className = 'text-sm text-red-700';
                }
            }).finally(function(){
                if(btn){
                    btn.disabled = false;
                    btn.classList.remove('opacity-60','cursor-not-allowed');
                }
            });
        });
    });

    // auto-hide contact status notification
    var contactStatusEl = document.querySelector('[data-contact-status]');
    if(contactStatusEl){
        setTimeout(function(){
            contactStatusEl.classList.add('hidden');
        }, 3000);
    }
})();
</script>

<?php include __DIR__ . '/footer.php'; ?>


