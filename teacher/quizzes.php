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
$manageId = (int)($_GET['manage'] ?? 0);
$search = trim($_GET['q'] ?? '');
$filterClassId = (int)($_GET['class_id'] ?? 0);
$message = '';
$messageType = '';

// class options
$classOptions = [];
try {
    $stmt = $pdo->prepare("SELECT class_id, class_name, year FROM Classes WHERE main_teacher_id = ? ORDER BY class_name");
    $stmt->execute([$teacherId]);
    $classOptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Teacher quiz class options failed: ' . $e->getMessage());
}

// create quiz
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $dueDate = trim($_POST['due_date'] ?? '');
    $classId = (int)($_POST['class_id'] ?? 0);

    if ($title === '' || $classId <= 0) {
        $message = 'Title and class are required.';
        $messageType = 'error';
    } else {
        try {
            $check = $pdo->prepare("SELECT 1 FROM Classes WHERE class_id = ? AND main_teacher_id = ? LIMIT 1");
            $check->execute([$classId, $teacherId]);
            if ($check->fetchColumn()) {
                $stmt = $pdo->prepare("INSERT INTO Quizzes (class_id, title, description, due_date) VALUES (?, ?, ?, ?)");
                $stmt->execute([$classId, $title, $description === '' ? null : $description, $dueDate === '' ? null : $dueDate]);
                header('Location: ' . $basePath . '/teacher/quizzes.php?created=1');
                exit;
            } else {
                $message = 'Invalid class selection.';
                $messageType = 'error';
            }
        } catch (PDOException $e) {
            error_log('Teacher quiz create failed: ' . $e->getMessage());
            $message = 'Unable to create quiz.';
            $messageType = 'error';
        }
    }
}

// update quiz details
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_quiz') {
    $quizId = (int)($_POST['quiz_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $dueDate = trim($_POST['due_date'] ?? '');
    $classId = (int)($_POST['class_id'] ?? 0);

    if ($quizId <= 0 || $title === '' || $classId <= 0) {
        $message = 'Title and class are required.';
        $messageType = 'error';
    } else {
        try {
            $stmt = $pdo->prepare("
                SELECT 1
                FROM Quizzes q
                JOIN Classes c ON c.class_id = q.class_id
                WHERE q.quiz_id = ? AND c.main_teacher_id = ?
                LIMIT 1
            ");
            $stmt->execute([$quizId, $teacherId]);
            if ($stmt->fetchColumn()) {
                $check = $pdo->prepare("SELECT 1 FROM Classes WHERE class_id = ? AND main_teacher_id = ? LIMIT 1");
                $check->execute([$classId, $teacherId]);
                if ($check->fetchColumn()) {
                    $stmt = $pdo->prepare("UPDATE Quizzes SET class_id = ?, title = ?, description = ?, due_date = ? WHERE quiz_id = ?");
                    $stmt->execute([$classId, $title, $description === '' ? null : $description, $dueDate === '' ? null : $dueDate, $quizId]);
                    header('Location: ' . $basePath . '/teacher/quizzes.php?manage=' . $quizId . '&updated=1');
                    exit;
                } else {
                    $message = 'Invalid class selection.';
                    $messageType = 'error';
                }
            } else {
                $message = 'Invalid quiz.';
                $messageType = 'error';
            }
        } catch (PDOException $e) {
            error_log('Update quiz failed: ' . $e->getMessage());
            $message = 'Unable to update quiz.';
            $messageType = 'error';
        }
    }
}

// delete quiz
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_quiz') {
    $quizId = (int)($_POST['quiz_id'] ?? 0);
    if ($quizId > 0) {
        try {
            $stmt = $pdo->prepare("
                SELECT 1
                FROM Quizzes q
                JOIN Classes c ON c.class_id = q.class_id
                WHERE q.quiz_id = ? AND c.main_teacher_id = ?
                LIMIT 1
            ");
            $stmt->execute([$quizId, $teacherId]);
            if ($stmt->fetchColumn()) {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare("DELETE FROM Quiz_Answers WHERE question_id IN (SELECT question_id FROM Quiz_Questions WHERE quiz_id = ?)");
                $stmt->execute([$quizId]);
                $stmt = $pdo->prepare("DELETE FROM Quiz_Questions WHERE quiz_id = ?");
                $stmt->execute([$quizId]);
                $stmt = $pdo->prepare("DELETE FROM Quizzes WHERE quiz_id = ?");
                $stmt->execute([$quizId]);
                $pdo->commit();
                header('Location: ' . $basePath . '/teacher/quizzes.php?deleted=1');
                exit;
            } else {
                $message = 'Invalid quiz.';
                $messageType = 'error';
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Delete quiz failed: ' . $e->getMessage());
            $message = 'Unable to delete quiz.';
            $messageType = 'error';
        }
    }
}

// add question/answer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_question') {
    $quizId = (int)($_POST['quiz_id'] ?? 0);
    $questionText = trim($_POST['question_text'] ?? '');
    $questionType = trim($_POST['question_type'] ?? '');
    $answerText = trim($_POST['answer_text'] ?? '');
    $optionA = trim($_POST['option_a'] ?? '');
    $optionB = trim($_POST['option_b'] ?? '');
    $optionC = trim($_POST['option_c'] ?? '');
    $optionD = trim($_POST['option_d'] ?? '');
    $correctOption = strtoupper(trim($_POST['correct_option'] ?? ''));
    $tfAnswer = strtolower(trim($_POST['tf_answer'] ?? 'true'));

    $validTypes = ['multiple_choice', 'true_false', 'short_answer'];

    if ($quizId > 0 && $questionText !== '' && in_array($questionType, $validTypes, true)) {
        try {
            $stmt = $pdo->prepare("
                SELECT 1
                FROM Quizzes q
                JOIN Classes c ON c.class_id = q.class_id
                WHERE q.quiz_id = ? AND c.main_teacher_id = ?
                LIMIT 1
            ");
            $stmt->execute([$quizId, $teacherId]);
            if (!$stmt->fetchColumn()) {
                $message = 'Invalid quiz.';
                $messageType = 'error';
            } else {
                $stmt = $pdo->prepare("INSERT INTO Quiz_Questions (quiz_id, question_text, question_type) VALUES (?, ?, ?)");
                $stmt->execute([$quizId, $questionText, $questionType]);
                $questionId = (int)$pdo->lastInsertId();

                if ($questionType === 'multiple_choice') {
                    $options = [
                        ['key' => 'A', 'text' => $optionA],
                        ['key' => 'B', 'text' => $optionB],
                        ['key' => 'C', 'text' => $optionC],
                        ['key' => 'D', 'text' => $optionD],
                    ];
                    foreach ($options as $opt) {
                        if ($opt['text'] === '') continue;
                        $isCorrect = ($correctOption === $opt['key']);
                        $stmt = $pdo->prepare("INSERT INTO Quiz_Answers (question_id, answer_text, is_correct) VALUES (?, ?, ?)");
                        $stmt->execute([$questionId, $opt['text'], $isCorrect ? 1 : 0]);
                    }
                } elseif ($questionType === 'true_false') {
                    $isTrue = $tfAnswer === 'true';
                    $stmt = $pdo->prepare("INSERT INTO Quiz_Answers (question_id, answer_text, is_correct) VALUES (?, 'True', ?), (?, 'False', ?)");
                    $stmt->execute([$questionId, $isTrue ? 1 : 0, $questionId, $isTrue ? 0 : 1]);
                } else { // short answer
                    $stmt = $pdo->prepare("INSERT INTO Quiz_Answers (question_id, answer_text, is_correct) VALUES (?, ?, 1)");
                    $stmt->execute([$questionId, $answerText]);
                }

                header('Location: ' . $basePath . '/teacher/quizzes.php?manage=' . $quizId . '&qadded=1');
                exit;
            }
        } catch (PDOException $e) {
            error_log('Add quiz question failed: ' . $e->getMessage());
            $message = 'Unable to add question.';
            $messageType = 'error';
        }
    } else {
        $message = 'Question, type, and answers are required.';
        $messageType = 'error';
    }
}

// update existing question/answers
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_question') {
    $quizId = (int)($_POST['quiz_id'] ?? 0);
    $questionId = (int)($_POST['question_id'] ?? 0);
    $questionText = trim($_POST['question_text'] ?? '');
    $correctAnswerId = (int)($_POST['correct_answer'] ?? 0);
    $answerIds = $_POST['answer_id'] ?? [];
    $answerTexts = $_POST['answer_text'] ?? [];

    if ($quizId > 0 && $questionId > 0 && $questionText !== '') {
        try {
            $stmt = $pdo->prepare("
                SELECT 1
                FROM Quiz_Questions qq
                JOIN Quizzes q ON q.quiz_id = qq.quiz_id
                JOIN Classes c ON c.class_id = q.class_id
                WHERE qq.question_id = ? AND qq.quiz_id = ? AND c.main_teacher_id = ?
                LIMIT 1
            ");
            $stmt->execute([$questionId, $quizId, $teacherId]);
            if ($stmt->fetchColumn()) {
                $stmt = $pdo->prepare("UPDATE Quiz_Questions SET question_text = ? WHERE question_id = ?");
                $stmt->execute([$questionText, $questionId]);

                if (!empty($answerIds) && is_array($answerIds)) {
                    foreach ($answerIds as $idx => $aidRaw) {
                        $aid = (int)$aidRaw;
                        $text = trim($answerTexts[$idx] ?? '');
                        if ($aid <= 0) continue;
                        $isCorrect = ($aid === $correctAnswerId) ? 1 : 0;
                        $stmt = $pdo->prepare("UPDATE Quiz_Answers SET answer_text = ?, is_correct = ? WHERE answer_id = ? AND question_id = ?");
                        $stmt->execute([$text, $isCorrect, $aid, $questionId]);
                    }
                }

                header('Location: ' . $basePath . '/teacher/quizzes.php?manage=' . $quizId . '&qupdated=1');
                exit;
            } else {
                $message = 'Invalid question.';
                $messageType = 'error';
            }
        } catch (PDOException $e) {
            error_log('Update quiz question failed: ' . $e->getMessage());
            $message = 'Unable to update question.';
            $messageType = 'error';
        }
    } else {
        $message = 'Question text is required.';
        $messageType = 'error';
    }
}

// fetch quizzes
$quizzes = [];
try {
    $sql = "
        SELECT q.quiz_id, q.title, q.description, q.due_date, c.class_name, c.year
        FROM Quizzes q
        JOIN Classes c ON c.class_id = q.class_id
        WHERE c.main_teacher_id = ?
    ";
    $params = [$teacherId];
    if ($filterClassId > 0) {
        $sql .= " AND c.class_id = ?";
        $params[] = $filterClassId;
    }
    if ($search !== '') {
        $sql .= " AND q.title LIKE ?";
        $params[] = '%' . $search . '%';
    }
    $sql .= " ORDER BY q.quiz_id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $quizzes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Teacher quizzes list failed: ' . $e->getMessage());
}

// fetch questions for manage modal
$quizQuestions = [];
$manageQuiz = null;
if ($manageId > 0) {
    try {
        $stmt = $pdo->prepare("
            SELECT q.quiz_id, q.title, q.description, q.due_date, q.class_id
            FROM Quizzes q
            JOIN Classes c ON c.class_id = q.class_id
            WHERE q.quiz_id = ? AND c.main_teacher_id = ?
            LIMIT 1
        ");
        $stmt->execute([$manageId, $teacherId]);
        $manageQuiz = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

        $stmt = $pdo->prepare("
            SELECT qq.question_id, qq.question_text, qq.question_type, qa.answer_id, qa.answer_text, qa.is_correct
            FROM Quiz_Questions qq
            LEFT JOIN Quiz_Answers qa ON qa.question_id = qq.question_id
            JOIN Quizzes q ON q.quiz_id = qq.quiz_id
            JOIN Classes c ON c.class_id = q.class_id
            WHERE qq.quiz_id = ? AND c.main_teacher_id = ?
            ORDER BY qq.question_id DESC, qa.answer_id ASC
        ");
        $stmt->execute([$manageId, $teacherId]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $qid = $row['question_id'];
            if (!isset($quizQuestions[$qid])) {
                $quizQuestions[$qid] = [
                    'question_id' => $qid,
                    'question_text' => $row['question_text'],
                    'question_type' => $row['question_type'],
                    'answers' => [],
                ];
            }
            if ($row['answer_id'] !== null) {
                $quizQuestions[$qid]['answers'][] = [
                    'answer_id' => (int)$row['answer_id'],
                    'text' => $row['answer_text'],
                    'is_correct' => (bool)$row['is_correct'],
                ];
            }
        }
    } catch (PDOException $e) {
        error_log('Quiz questions fetch failed: ' . $e->getMessage());
    }
}

$pageTitle = 'Quizzes';
include __DIR__ . '/layout/header.php';
include __DIR__ . '/layout/sidebar.php';
?>
    <main>
        <div style="display:flex; align-items:center; gap:12px; justify-content:space-between; flex-wrap:wrap; margin-bottom:12px;">
            <div>
                <div class="muted" style="font-size:13px; margin-bottom:4px;">Classes / Quizzes</div>
                <h1 style="margin:0;">Quizzes</h1>
            </div>
            <a class="button" href="<?php echo htmlspecialchars($basePath . '/teacher/manage-class.php'); ?>">Back to Classes</a>
        </div>

        <?php if (isset($_GET['created'])): ?>
            <div class="card" id="flash-msg" style="background:#ecfdf3; color:#15803d; border:1px solid #d1fae5; margin-bottom:12px;">
                Quiz created.
            </div>
        <?php elseif (isset($_GET['updated'])): ?>
            <div class="card" id="flash-msg" style="background:#ecfdf3; color:#15803d; border:1px solid #d1fae5; margin-bottom:12px;">
                Quiz updated.
            </div>
        <?php elseif (isset($_GET['deleted'])): ?>
            <div class="card" id="flash-msg" style="background:#ecfdf3; color:#15803d; border:1px solid #d1fae5; margin-bottom:12px;">
                Quiz deleted.
            </div>
        <?php elseif (isset($_GET['qadded'])): ?>
            <div class="card" id="flash-msg" style="background:#ecfdf3; color:#15803d; border:1px solid #d1fae5; margin-bottom:12px;">
                Question added.
            </div>
        <?php elseif ($message !== ''): ?>
            <div class="card" id="flash-msg" style="background:<?php echo $messageType === 'error' ? '#fef2f2' : '#ecfdf3'; ?>; color:<?php echo $messageType === 'error' ? '#b91c1c' : '#15803d'; ?>; border:1px solid <?php echo $messageType === 'error' ? '#fee2e2' : '#d1fae5'; ?>; margin-bottom:12px;">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        <?php if (isset($_GET['created']) || isset($_GET['updated']) || isset($_GET['deleted']) || isset($_GET['qadded']) || $message !== ''): ?>
            <script>
                setTimeout(function () {
                    var el = document.getElementById('flash-msg');
                    if (el) el.style.display = 'none';
                }, 3000);
            </script>
        <?php endif; ?>

        <div class="card" style="margin-bottom:14px;">
            <h2 style="margin-top:0;">Create Quiz</h2>
            <form method="post" style="display:grid; gap:10px; max-width:520px;">
                <input type="hidden" name="action" value="create">
                <div>
                    <label class="muted" style="font-size:12px;">Title</label>
                    <input name="title" type="text" required style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                </div>
                <div>
                    <label class="muted" style="font-size:12px;">Description (optional)</label>
                    <textarea name="description" rows="2" style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;"></textarea>
                </div>
                <div>
                    <label class="muted" style="font-size:12px;">Due Date (optional)</label>
                    <input name="due_date" type="date" style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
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
                <button type="submit" class="button" style="width:max-content; background:#4f46e5;">Create</button>
            </form>
        </div>

        <div class="card">
            <h2 style="margin-top:0;">My Quizzes</h2>
            <form method="get" style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap; margin-bottom:12px;">
                <div style="display:flex; flex-direction:column; gap:4px; min-width:200px; flex:1;">
                    <label class="muted" style="font-size:12px;">Search</label>
                    <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by title" style="padding:8px 10px; border:1px solid #d1d5db; border-radius:8px;">
                </div>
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
                <div style="display:flex; gap:8px; align-items:center;">
                    <button class="button" type="submit">Apply</button>
                    <a class="button" style="background:#6b7280;" href="<?php echo htmlspecialchars($basePath . '/teacher/quizzes.php'); ?>">Reset</a>
                </div>
            </form>
            <?php if (!empty($quizzes)): ?>
                <div style="overflow-x:auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Class</th>
                                <th>Due</th>
                                <th>Description</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($quizzes as $q): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($q['title']); ?></td>
                                    <td><?php echo htmlspecialchars($q['class_name'] . ', Year ' . $q['year']); ?></td>
                                    <td><?php echo htmlspecialchars($q['due_date'] ?: '—'); ?></td>
                                    <td><?php echo nl2br(htmlspecialchars($q['description'] ?: '—')); ?></td>
                                    <td>
                                        <a class="button" style="background:#0ea5e9;" href="<?php echo htmlspecialchars($basePath . '/teacher/quizzes.php?manage=' . urlencode($q['quiz_id'])); ?>">Manage</a>
                                        <form method="post" style="margin:0; display:inline;">
                                            <input type="hidden" name="action" value="delete_quiz">
                                            <input type="hidden" name="quiz_id" value="<?php echo (int)$q['quiz_id']; ?>">
                                            <button type="submit" class="button" style="background:#ef4444;" onclick="return confirm('Delete this quiz and all its questions?');">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="muted" style="margin:0;">No quizzes yet.</p>
            <?php endif; ?>
        </div>

        <?php if ($manageId > 0 && !empty($manageQuiz)): ?>
            <div id="manage-modal" style="position:fixed; inset:0; background:rgba(0,0,0,0.4); display:flex; align-items:center; justify-content:center; z-index:50;">
                <div style="background:#fff; border-radius:12px; padding:16px; width:100%; max-width:780px; max-height:90vh; overflow-y:auto; box-shadow:0 10px 30px rgba(0,0,0,0.15);">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                        <h2 style="margin:0;">Manage Questions</h2>
                        <a class="button" style="background:#6b7280;" href="<?php echo htmlspecialchars($basePath . '/teacher/quizzes.php'); ?>">Close</a>
                    </div>
                    <div class="card" style="margin:0 0 14px;">
                        <h3 style="margin:0 0 8px;">Quiz Details</h3>
                        <form method="post" style="display:grid; gap:10px;">
                            <input type="hidden" name="action" value="update_quiz">
                            <input type="hidden" name="quiz_id" value="<?php echo (int)$manageQuiz['quiz_id']; ?>">
                            <div>
                                <label class="muted" style="font-size:12px;">Title</label>
                                <input name="title" type="text" value="<?php echo htmlspecialchars($manageQuiz['title']); ?>" required style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                            </div>
                            <div>
                                <label class="muted" style="font-size:12px;">Description</label>
                                <textarea name="description" rows="2" style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;"><?php echo htmlspecialchars($manageQuiz['description'] ?? ''); ?></textarea>
                            </div>
                            <div style="display:flex; gap:10px; align-items:end;">
                                <div style="flex:1;">
                                    <label class="muted" style="font-size:12px;">Class</label>
                                    <select name="class_id" required style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                                        <option value="">Select class</option>
                                        <?php foreach ($classOptions as $opt): ?>
                                            <option value="<?php echo (int)$opt['class_id']; ?>" <?php echo ((int)$manageQuiz['class_id'] === (int)$opt['class_id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($opt['class_name'] . ' - Year ' . $opt['year']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div style="width:180px;">
                                    <label class="muted" style="font-size:12px;">Due Date</label>
                                    <input name="due_date" type="date" value="<?php echo htmlspecialchars($manageQuiz['due_date'] ?? ''); ?>" style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                                </div>
                            </div>
                            <button type="submit" class="button" style="width:max-content;">Update Quiz</button>
                        </form>
                    </div>
                    <form method="post" style="display:grid; gap:10px; margin-bottom:14px;">
                        <input type="hidden" name="action" value="add_question">
                        <input type="hidden" name="quiz_id" value="<?php echo (int)$manageId; ?>">
                        <div>
                            <label class="muted" style="font-size:12px;">Question</label>
                            <textarea name="question_text" rows="3" required style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;"></textarea>
                        </div>
                        <div>
                            <label class="muted" style="font-size:12px;">Question Type</label>
                            <select name="question_type" required style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;">
                                <option value="multiple_choice">Multiple Choice</option>
                                <option value="true_false">True / False</option>
                                <option value="short_answer">Short Answer</option>
                            </select>
                        </div>
                        <div style="display:grid; gap:8px; padding:10px; border:1px dashed #d1d5db; border-radius:8px; background:#f9fafb;">
                            <div class="muted" style="font-size:12px;">Multiple Choice Options (A-D, mark one correct)</div>
                            <input name="option_a" type="text" placeholder="Option A" style="width:100%; padding:8px 10px; border:1px solid #d1d5db; border-radius:8px; font-size:13px;">
                            <input name="option_b" type="text" placeholder="Option B" style="width:100%; padding:8px 10px; border:1px solid #d1d5db; border-radius:8px; font-size:13px;">
                            <input name="option_c" type="text" placeholder="Option C" style="width:100%; padding:8px 10px; border:1px solid #d1d5db; border-radius:8px; font-size:13px;">
                            <input name="option_d" type="text" placeholder="Option D" style="width:100%; padding:8px 10px; border:1px solid #d1d5db; border-radius:8px; font-size:13px;">
                            <label class="muted" style="font-size:12px;">Correct Option (A-D)</label>
                            <input name="correct_option" type="text" maxlength="1" placeholder="A" style="width:80px; padding:8px 10px; border:1px solid #d1d5db; border-radius:8px; font-size:13px;">
                        </div>
                        <div style="display:flex; gap:8px; align-items:center;">
                            <label class="muted" style="font-size:12px; margin:0;">True/False correct:</label>
                            <select name="tf_answer" style="padding:8px 10px; border:1px solid #d1d5db; border-radius:8px; font-size:13px;">
                                <option value="true">True</option>
                                <option value="false">False</option>
                            </select>
                        </div>
                        <div>
                            <label class="muted" style="font-size:12px;">Short Answer (exact match)</label>
                            <input name="answer_text" type="text" style="width:100%; padding:8px 10px; border:1px solid #d1d5db; border-radius:8px; font-size:13px;">
                        </div>
                        <button type="submit" class="button" style="width:max-content;">Save Question</button>
                    </form>
                    <div class="card" id="view" style="margin:0;">
                        <h3 style="margin:0 0 8px;">Existing Questions</h3>
                        <?php if (!empty($quizQuestions)): ?>
                            <div style="display:grid; gap:8px;">
                                <?php $qIndex = 1; ?>
                                <?php foreach ($quizQuestions as $qq): ?>
                                    <div style="border:1px solid #e5e7eb; border-radius:8px; padding:10px;">
                                        <form method="post" style="display:grid; gap:8px;">
                                            <input type="hidden" name="action" value="update_question">
                                            <input type="hidden" name="quiz_id" value="<?php echo (int)$manageId; ?>">
                                            <input type="hidden" name="question_id" value="<?php echo (int)$qq['question_id']; ?>">
                                            <div>
                                                <label class="muted" style="font-size:12px;">Question <?php echo $qIndex; ?> (<?php echo htmlspecialchars($qq['question_type']); ?>)</label>
                                                <textarea name="question_text" rows="2" style="width:100%; padding:8px 10px; border:1px solid #d1d5db; border-radius:8px; font-size:13px;"><?php echo htmlspecialchars($qq['question_text']); ?></textarea>
                                            </div>
                                            <?php if (!empty($qq['answers'])): ?>
                                                <div class="muted" style="font-size:12px;">Answers</div>
                                                <?php foreach ($qq['answers'] as $ans): ?>
                                                    <div style="display:flex; gap:8px; align-items:center;">
                                                        <input type="hidden" name="answer_id[]" value="<?php echo (int)$ans['answer_id']; ?>">
                                                        <input name="answer_text[]" type="text" value="<?php echo htmlspecialchars($ans['text']); ?>" style="flex:1; padding:6px 8px; border:1px solid #d1d5db; border-radius:6px; font-size:13px;">
                                                        <label style="display:flex; align-items:center; gap:4px; font-size:12px; color:#374151;">
                                                            <input type="radio" name="correct_answer" value="<?php echo (int)$ans['answer_id']; ?>" <?php echo $ans['is_correct'] ? 'checked' : ''; ?>>
                                                            Correct
                                                        </label>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                            <button type="submit" class="button" style="width:max-content; background:#4f46e5; padding:6px 10px; font-size:13px;">Save changes</button>
                                        </form>
                                    </div>
                                    <?php $qIndex++; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="muted" style="margin:0;">No questions yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </main>
<?php include __DIR__ . '/layout/footer.php'; ?>
