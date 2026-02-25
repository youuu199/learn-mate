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
$classId = (int)($_GET['class_id'] ?? $_POST['class_id'] ?? 0);
$studentId = (int)($_GET['student_id'] ?? $_POST['student_id'] ?? 0);
$message = '';
$messageType = '';

// classes taught by teacher
$classOptions = [];
try {
    $stmt = $pdo->prepare("SELECT class_id, class_name, year FROM Classes WHERE main_teacher_id = ? ORDER BY class_name");
    $stmt->execute([$teacherId]);
    $classOptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Teacher chat class options failed: ' . $e->getMessage());
}

// students enrolled in selected class
$students = [];
if ($classId > 0) {
    try {
        $stmt = $pdo->prepare("
            SELECT u.user_id, u.full_name
            FROM Enrollments e
            JOIN Users u ON u.user_id = e.user_id
            JOIN Classes c ON c.class_id = e.class_id
            WHERE e.class_id = ? AND c.main_teacher_id = ?
            ORDER BY u.full_name
        ");
        $stmt->execute([$classId, $teacherId]);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Teacher chat students fetch failed: ' . $e->getMessage());
    }
}

// default student selection
if ($studentId === 0 && !empty($students)) {
    $studentId = (int)$students[0]['user_id'];
}

// handle send message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'send' && $classId > 0 && $studentId > 0) {
    $text = trim($_POST['message_text'] ?? '');
    if ($text === '') {
        $message = 'Message cannot be empty.';
        $messageType = 'error';
    } else {
        try {
            // ensure class/student belongs to teacher
            $stmt = $pdo->prepare("
                SELECT 1
                FROM Enrollments e
                JOIN Classes c ON c.class_id = e.class_id
                WHERE e.class_id = ? AND e.user_id = ? AND c.main_teacher_id = ?
                LIMIT 1
            ");
            $stmt->execute([$classId, $studentId, $teacherId]);
            if (!$stmt->fetchColumn()) {
                $message = 'Student is not in your class.';
                $messageType = 'error';
            } else {
                // find or create conversation
                $stmt = $pdo->prepare('SELECT conversation_id FROM Conversations WHERE (user1_id = ? AND user2_id = ?) OR (user1_id = ? AND user2_id = ?) LIMIT 1');
                $stmt->execute([$teacherId, $studentId, $studentId, $teacherId]);
                $conversationId = $stmt->fetchColumn();
                if (!$conversationId) {
                    $stmt = $pdo->prepare('INSERT INTO Conversations (user1_id, user2_id) VALUES (?, ?)');
                    $stmt->execute([$teacherId, $studentId]);
                    $conversationId = $pdo->lastInsertId();
                }

                // insert message
                $stmt = $pdo->prepare('INSERT INTO Messages (conversation_id, sender_id, message_text) VALUES (?, ?, ?)');
                $stmt->execute([$conversationId, $teacherId, $text]);
                $messageId = $pdo->lastInsertId();

                // recipient entries
                $stmt = $pdo->prepare('INSERT INTO Message_Recipients (message_id, user_id, read_status) VALUES (?, ?, FALSE)');
                $stmt->execute([$messageId, $studentId]);
                $stmt = $pdo->prepare('INSERT INTO Message_Recipients (message_id, user_id, read_status, read_at) VALUES (?, ?, TRUE, CURRENT_TIMESTAMP)');
                $stmt->execute([$messageId, $teacherId]);

                header('Location: ' . $basePath . '/teacher/messages.php?class_id=' . urlencode($classId) . '&student_id=' . urlencode($studentId) . '&sent=1');
                exit;
            }
        } catch (PDOException $e) {
            error_log('Teacher send chat failed: ' . $e->getMessage());
            $message = 'Unable to send message.';
            $messageType = 'error';
        }
    }
}

// fetch conversation messages
$conversationMessages = [];
if ($classId > 0 && $studentId > 0) {
    try {
        // locate conversation
        $stmt = $pdo->prepare('SELECT conversation_id FROM Conversations WHERE (user1_id = ? AND user2_id = ?) OR (user1_id = ? AND user2_id = ?) LIMIT 1');
        $stmt->execute([$teacherId, $studentId, $studentId, $teacherId]);
        $conversationId = $stmt->fetchColumn();
        if ($conversationId) {
            $stmt = $pdo->prepare('
                SELECT m.message_id, m.sender_id, m.message_text, m.sent_at, u.full_name AS sender_name
                FROM Messages m
                LEFT JOIN Users u ON u.user_id = m.sender_id
                WHERE m.conversation_id = ?
                ORDER BY m.sent_at ASC, m.message_id ASC
            ');
            $stmt->execute([$conversationId]);
            $conversationMessages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {
        error_log('Teacher chat fetch failed: ' . $e->getMessage());
    }
}

$pageTitle = 'Chats';
include __DIR__ . '/layout/header.php';
include __DIR__ . '/layout/sidebar.php';
?>
    <main>
        <div style="display:flex; align-items:center; gap:12px; justify-content:space-between; flex-wrap:wrap; margin-bottom:12px;">
            <div>
                <div class="muted" style="font-size:13px; margin-bottom:4px;">Classes / Chats</div>
                <h1 style="margin:0;">Class Chats</h1>
            </div>
            <a class="button" href="<?php echo htmlspecialchars($basePath . '/teacher/manage-class.php'); ?>">Back to Classes</a>
        </div>

        <?php if ($message !== ''): ?>
            <div id="notice-banner" class="card" style="background:<?php echo $messageType === 'error' ? '#fef2f2' : '#ecfdf3'; ?>; color:<?php echo $messageType === 'error' ? '#b91c1c' : '#15803d'; ?>; border:1px solid <?php echo $messageType === 'error' ? '#fee2e2' : '#d1fae5'; ?>; margin-bottom:12px;">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php elseif (isset($_GET['sent'])): ?>
            <div id="notice-banner" class="card" style="background:#ecfdf3; color:#15803d; border:1px solid #d1fae5; margin-bottom:12px;">Message sent.</div>
        <?php endif; ?>
        <script>
            (function(){
                var banner = document.getElementById('notice-banner');
                if (!banner) return;
                setTimeout(function(){
                    banner.style.display = 'none';
                }, 3000);
            })();
        </script>

        <div class="card" style="display:grid; grid-template-columns: 240px 1fr; gap:12px; min-height:480px;">
            <div>
                <h3 style="margin:0 0 8px;">Classes</h3>
                <div style="display:grid; gap:6px;">
                    <?php foreach ($classOptions as $c): ?>
                        <a class="button" style="display:block; background:<?php echo $classId === (int)$c['class_id'] ? '#0ea5e9' : '#4f46e5'; ?>;" href="<?php echo htmlspecialchars($basePath . '/teacher/messages.php?class_id=' . urlencode($c['class_id'])); ?>">
                            <?php echo htmlspecialchars($c['class_name'] . ' · Year ' . $c['year']); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
                <?php if ($classId > 0): ?>
                    <h4 style="margin:12px 0 6px;">Students</h4>
                    <div style="display:grid; gap:6px; max-height:300px; overflow-y:auto; border:1px solid #e5e7eb; border-radius:8px; padding:8px;">
                        <?php if (!empty($students)): ?>
                            <?php foreach ($students as $s): ?>
                                <a class="button" style="display:block; background:<?php echo $studentId === (int)$s['user_id'] ? '#0ea5e9' : '#6b7280'; ?>;" href="<?php echo htmlspecialchars($basePath . '/teacher/messages.php?class_id=' . urlencode($classId) . '&student_id=' . urlencode($s['user_id'])); ?>">
                                    <?php echo htmlspecialchars($s['full_name']); ?>
                                </a>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <span class="muted">No students.</span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div style="border:1px solid #e5e7eb; border-radius:12px; padding:12px; display:flex; flex-direction:column; min-height:440px; background:#fafafa;">
                <?php if ($classId <= 0): ?>
                    <p class="muted" style="margin:0;">Select a class to view chats.</p>
                <?php elseif ($studentId <= 0): ?>
                    <p class="muted" style="margin:0;">Select a student to view chats.</p>
                <?php else: ?>
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                        <div>
                            <strong>Chat with student</strong><br>
                            <span class="muted">Class ID: <?php echo htmlspecialchars($classId); ?></span>
                        </div>
                    </div>
                    <div style="flex:1; border:1px solid #e5e7eb; border-radius:8px; padding:10px; background:#fff; overflow-y:auto; margin-bottom:10px;">
                        <?php if (!empty($conversationMessages)): ?>
                            <?php foreach ($conversationMessages as $msg): ?>
                                <?php $isTeacher = ($msg['sender_id'] == $teacherId); ?>
                                <div style="margin-bottom:10px; display:flex; <?php echo $isTeacher ? 'justify-content:flex-end;' : 'justify-content:flex-start;'; ?>">
                                    <div style="max-width:80%; min-width:40%; background:<?php echo $isTeacher ? '#eef2ff' : '#f3f4f6'; ?>; border-radius:12px; padding:8px 10px;">
                                        <div style="font-size:12px; color:#6b7280; margin-bottom:4px;">
                                            <?php echo htmlspecialchars($msg['sender_name'] ?? 'User'); ?> · <?php echo htmlspecialchars($msg['sent_at'] ?? ''); ?>
                                        </div>
                                        <div style="font-size:14px; color:#111827; line-height:1.5;"><?php echo nl2br(htmlspecialchars($msg['message_text'])); ?></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="muted" style="margin:0;">No messages yet. Start the conversation.</p>
                        <?php endif; ?>
                    </div>
                    <form method="post" style="display:grid; gap:8px;">
                        <input type="hidden" name="action" value="send">
                        <input type="hidden" name="class_id" value="<?php echo (int)$classId; ?>">
                        <input type="hidden" name="student_id" value="<?php echo (int)$studentId; ?>">
                        <textarea name="message_text" rows="2" required style="width:100%; padding:10px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px;" placeholder="Type a message..."></textarea>
                        <button type="submit" class="button" style="width:max-content;">Send</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </main>
<?php include __DIR__ . '/layout/footer.php'; ?>
