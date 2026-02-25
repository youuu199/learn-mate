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

$userId = (int)($_SESSION['user']['id'] ?? 0);

$certificates = [];
try {
    $stmt = $pdo->prepare("
        SELECT
            e.class_id,
            e.enrollment_date,
            c.class_name,
            c.class_img,
            c.year,
            cert.certificate_id,
            cert.issue_date
        FROM Enrollments e
        JOIN Classes c ON c.class_id = e.class_id
        LEFT JOIN Certificates cert ON cert.user_id = e.user_id AND cert.class_id = e.class_id
        WHERE e.user_id = ?
          AND LOWER(COALESCE(e.transaction_status, 'pending')) = 'approved'
          AND NOT EXISTS (
                SELECT 1
                FROM Assignments a
                LEFT JOIN Assignment_Submissions s
                       ON s.assignment_id = a.assignment_id
                      AND s.user_id = e.user_id
                WHERE a.class_id = e.class_id
                  AND (s.grade IS NULL OR s.grade = '')
          )
        ORDER BY e.enrollment_date DESC
    ");
    $stmt->execute([$userId]);
    $certificates = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Certificates fetch failed: ' . $e->getMessage());
}

include __DIR__ . '/header.php';
?>

<section class="bg-gray-50 py-20 px-6 min-h-screen">
    <div class="max-w-6xl mx-auto">
        <div class="text-center mb-12">
            <h1 class="text-4xl md:text-5xl font-bold text-gray-800 mb-4">My Certificates</h1>
            <p class="text-gray-600 text-lg md:text-xl max-w-3xl mx-auto">
                Download certificates for classes that have been approved.
            </p>
        </div>

        <?php if (!empty($certificates)): ?>
            <div class="grid gap-6 sm:grid-cols-2 md:grid-cols-3">
                <?php foreach ($certificates as $cert):
                    $img = !empty($cert['class_img']) ? $cert['class_img'] : 'https://images.unsplash.com/photo-1498050108023-c5249f4df085?auto=format&fit=crop&w=600&q=80';
                    $issueDate = !empty($cert['issue_date']) ? $cert['issue_date'] : $cert['enrollment_date'];
                    $certificateId = !empty($cert['certificate_id']) ? $cert['certificate_id'] : ('LM-' . $userId . '-' . $cert['class_id']);
                ?>
                    <div class="bg-white rounded-2xl shadow hover:shadow-lg transition p-5 flex flex-col">
                        <img src="<?php echo htmlspecialchars($img); ?>" alt="<?php echo htmlspecialchars($cert['class_name']); ?>" class="rounded-lg mb-4 w-full h-48 object-cover">
                        <div class="mb-2">
                            <h3 class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($cert['class_name']); ?></h3>
                            <p class="text-gray-500 text-sm">Year <?php echo htmlspecialchars($cert['year']); ?></p>
                        </div>
                        <div class="text-gray-500 text-sm mb-3">
                            Certificate ID: <?php echo htmlspecialchars($certificateId); ?>
                        </div>
                        <div class="text-gray-400 text-xs mb-4">
                            Issued on <?php echo htmlspecialchars(date('M d, Y', strtotime($issueDate))); ?>
                        </div>
                        <div class="mt-auto">
                            <a class="block text-center bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition" href="<?php echo htmlspecialchars($basePath . '/user/certificate.php?class_id=' . urlencode($cert['class_id'])); ?>">Download PDF</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="bg-white rounded-2xl shadow p-6 text-center text-gray-600">
                No certificates yet. Certificates appear after enrollment is approved and all assignments are graded.
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/footer.php'; ?>
