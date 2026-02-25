<?php
require_once __DIR__ . '/../db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$basePath = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
if ($basePath === '/' || $basePath === '\\') $basePath = '';

if (empty($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'student') {
    header('Location: ' . $basePath . '/?forbidden=1');
    exit;
}

$userId = $_SESSION['user']['id'];

$enrollments = [];
try {
    $stmt = $pdo->prepare("
        SELECT 
            e.class_id,
            e.transaction_status,
            e.transaction_screenshot,
            e.enrollment_date,
            c.class_name,
            c.class_img,
            c.year,
            u.full_name AS teacher_name
        FROM Enrollments e
        JOIN Classes c ON c.class_id = e.class_id
        LEFT JOIN Users u ON c.main_teacher_id = u.user_id
        WHERE e.user_id = ?
        ORDER BY e.enrollment_date DESC
    ");
    $stmt->execute([$userId]);
    $enrollments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('My Learning enrollments fetch failed: ' . $e->getMessage());
}

include __DIR__ . '/header.php';
?>

<!-- dY"s My Learning Page -->
<section class="bg-gray-50 py-20 px-6 min-h-screen">
    <div class="max-w-7xl mx-auto">

        <!-- Page Header -->
        <div class="text-center mb-12">
            <h1 class="text-4xl md:text-5xl font-bold text-gray-800 mb-4">My Learning Journey</h1>
            <p class="text-gray-600 text-lg md:text-xl max-w-3xl mx-auto">
                Track your enrollments and see their status. Approved classes show their lessons inside each course page.
            </p>
        </div>

        <!-- Ongoing Courses -->
        <h2 class="text-2xl font-semibold text-gray-800 mb-6">My Enrollments</h2>
        <?php if (!empty($enrollments)): ?>
            <div class="grid gap-6 sm:grid-cols-2 md:grid-cols-3">
                <?php foreach ($enrollments as $enroll):
                    $status = strtolower(trim($enroll['transaction_status'] ?? 'pending'));
                    $labelClass = 'bg-yellow-100 text-yellow-700';
                    $labelText = 'Pending';
                    if ($status === 'approved') { $labelClass = 'bg-green-100 text-green-700'; $labelText = 'Approved'; }
                    elseif ($status === 'rejected') { $labelClass = 'bg-red-100 text-red-700'; $labelText = 'Rejected'; }
                    $img = !empty($enroll['class_img']) ? $enroll['class_img'] : 'https://images.unsplash.com/photo-1498050108023-c5249f4df085?auto=format&fit=crop&w=600&q=80';
                    $teacher = !empty($enroll['teacher_name']) ? $enroll['teacher_name'] : 'Instructor TBD';
                ?>
                <div class="bg-white rounded-2xl shadow hover:shadow-lg transition p-5 flex flex-col">
                    <img src="<?php echo htmlspecialchars($img); ?>"
                        alt="<?php echo htmlspecialchars($enroll['class_name']); ?>" class="rounded-lg mb-4 w-full h-48 object-cover">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($enroll['class_name']); ?></h3>
                        <span class="text-xs px-2 py-1 rounded <?php echo $labelClass; ?>"><?php echo htmlspecialchars($labelText); ?></span>
                    </div>
                    <div class="text-gray-500 text-sm mb-3">Instructor: <?php echo htmlspecialchars($teacher); ?></div>
                    <div class="text-gray-400 text-xs mb-3">Year <?php echo htmlspecialchars($enroll['year']); ?></div>
                    <p class="text-gray-600 text-sm mb-4">Submitted on <?php echo htmlspecialchars(date('M d, Y', strtotime($enroll['enrollment_date']))); ?></p>
                    <div class="mt-auto flex gap-2">
                        <a class="flex-1 text-center bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition" href="<?php echo htmlspecialchars($basePath . '/user/course-detail.php?class_id=' . urlencode($enroll['class_id'])); ?>">View Class</a>
                        <a class="text-indigo-600 text-sm underline" href="<?php echo htmlspecialchars($enroll['transaction_screenshot']); ?>" target="_blank" rel="noopener">Receipt</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="bg-white rounded-2xl shadow p-6 text-center text-gray-600">
                You have no enrollments yet. Explore courses and enroll to get started.
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/footer.php'; ?>



