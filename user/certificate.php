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
$classId = (int)($_GET['class_id'] ?? 0);
if ($classId <= 0) {
    header('Location: ' . $basePath . '/user/certificates.php');
    exit;
}

$certificate = null;
try {
    $stmt = $pdo->prepare("
        SELECT
            e.class_id,
            e.enrollment_date,
            c.class_name,
            c.year,
            cert.certificate_id,
            cert.issue_date
        FROM Enrollments e
        JOIN Classes c ON c.class_id = e.class_id
        LEFT JOIN Certificates cert ON cert.user_id = e.user_id AND cert.class_id = e.class_id
        WHERE e.user_id = ?
          AND e.class_id = ?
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
        LIMIT 1
    ");
    $stmt->execute([$userId, $classId]);
    $certificate = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
} catch (PDOException $e) {
    error_log('Certificate fetch failed: ' . $e->getMessage());
}

if (!$certificate) {
    header('Location: ' . $basePath . '/user/certificates.php?missing=1');
    exit;
}

$studentName = (string)($_SESSION['user']['name'] ?? 'Student');
$certificateId = !empty($certificate['certificate_id']) ? $certificate['certificate_id'] : ('LM-' . $userId . '-' . $classId);
$issueDate = !empty($certificate['issue_date']) ? $certificate['issue_date'] : $certificate['enrollment_date'];
$logoUrl = $basePath . '/images/LearnMate_Logo.png';
$siteName = 'Learn Mate';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Certificate - <?php echo htmlspecialchars($certificate['class_name']); ?></title>
    <style>
        :root {
            color-scheme: light;
        }
        body {
            margin: 0;
            font-family: "Times New Roman", serif;
            background: #f3f4f6;
            color: #111827;
        }
        .page {
            max-width: 1000px;
            margin: 32px auto;
            padding: 24px;
        }
        .certificate {
            background: #fff;
            border: 8px solid #1f2937;
            padding: 40px 48px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            position: relative;
        }
        .certificate::after {
            content: "";
            position: absolute;
            inset: 16px;
            border: 2px solid #e5e7eb;
            pointer-events: none;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            margin-bottom: 24px;
        }
        .logo {
            width: 90px;
            height: 90px;
            object-fit: contain;
        }
        .title {
            text-align: center;
            font-size: 32px;
            letter-spacing: 2px;
            margin: 0;
        }
        .subtitle {
            text-align: center;
            margin: 6px 0 0;
            color: #6b7280;
        }
        .recipient {
            text-align: center;
            margin: 32px 0 16px;
            font-size: 26px;
            font-weight: bold;
        }
        .message {
            text-align: center;
            font-size: 18px;
            line-height: 1.6;
            margin: 0 60px;
        }
        .details {
            display: flex;
            justify-content: space-between;
            margin-top: 36px;
            font-size: 14px;
            color: #374151;
        }
        .signature {
            margin-top: 50px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }
        .sig-block {
            text-align: center;
        }
        .sig-line {
            width: 220px;
            border-bottom: 1px solid #111827;
            margin: 0 auto 6px;
        }
        .sig-name {
            font-style: italic;
            font-size: 18px;
        }
        .sig-role {
            font-size: 12px;
            color: #6b7280;
        }
        .meta {
            font-size: 12px;
            color: #6b7280;
            margin-top: 24px;
            text-align: center;
        }
        .actions {
            margin-top: 16px;
            display: flex;
            justify-content: center;
            gap: 10px;
        }
        .btn {
            padding: 10px 16px;
            border-radius: 8px;
            border: 1px solid #111827;
            background: #111827;
            color: #fff;
            cursor: pointer;
            font-size: 14px;
        }
        .btn.secondary {
            background: #6b7280;
            border-color: #6b7280;
        }
        @media print {
            body {
                background: #fff;
            }
            .page {
                margin: 0;
                padding: 0;
            }
            .actions {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="page">
        <div class="certificate">
            <div class="header">
                <img src="<?php echo htmlspecialchars($logoUrl); ?>" alt="Logo" class="logo" />
                <div style="flex:1;">
                    <h1 class="title">Certificate of Completion</h1>
                    <p class="subtitle"><?php echo htmlspecialchars($siteName); ?></p>
                </div>
                <div style="width:90px;"></div>
            </div>

            <div class="recipient"><?php echo htmlspecialchars($studentName); ?></div>
            <p class="message">
                has successfully completed the class
                <strong><?php echo htmlspecialchars($certificate['class_name']); ?></strong>
                in Year <?php echo htmlspecialchars($certificate['year']); ?>.
            </p>

            <div class="details">
                <div>Certificate ID: <strong><?php echo htmlspecialchars($certificateId); ?></strong></div>
                <div>Date: <strong><?php echo htmlspecialchars(date('M d, Y', strtotime($issueDate))); ?></strong></div>
            </div>

            <div class="signature">
                <div class="sig-block">
                    <div class="sig-line"></div>
                    <div class="sig-name">Learn Mate</div>
                    <div class="sig-role">Authorized Signature</div>
                </div>
                <div class="sig-block">
                    <div class="sig-line"></div>
                    <div class="sig-name">Academics</div>
                    <div class="sig-role">Program Office</div>
                </div>
            </div>

            <div class="meta">This certificate is issued by <?php echo htmlspecialchars($siteName); ?>.</div>
        </div>
        <div class="actions">
            <button class="btn" onclick="window.print()">Download PDF</button>
            <a class="btn secondary" href="<?php echo htmlspecialchars($basePath . '/user/certificates.php'); ?>">Back to Certificates</a>
        </div>
    </div>
</body>
</html>
