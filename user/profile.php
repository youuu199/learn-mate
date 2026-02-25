<?php
require_once __DIR__ . '/../db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$basePath = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
if ($basePath === '/' || $basePath === '\\') $basePath = '';

if (empty($_SESSION['user'])) {
    header('Location: ' . $basePath . '/?login=required');
    exit;
}

// ensure CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$userId = (int)($_SESSION['user']['id'] ?? 0);
if ($userId <= 0) {
    header('Location: ' . $basePath . '/?login=required');
    exit;
}

/**
 * ✅ Always load full user info from DB
 */
try {
    $stmt = $pdo->prepare('SELECT user_id, full_name, phone, email, role, created_at FROM Users WHERE user_id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        session_destroy();
        header('Location: ' . $basePath . '/?login=required');
        exit;
    }
} catch (PDOException $e) {
    error_log('Profile fetch failed: ' . $e->getMessage());
    header('Location: ' . $basePath . '/?login=required');
    exit;
}

// default display values
$name = $user['full_name'] ?? '';
$phone = $user['phone'] ?? '';
$email = $user['email'] ?? '';
$role = $user['role'] ?? '';
$createdAt = $user['created_at'] ?? '';

/**
 * ✅ Update profile (name + phone)
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_profile') {
    $csrf = (string)($_POST['csrf_token'] ?? '');
    $newName = trim((string)($_POST['name'] ?? ''));
    $newPhone = trim((string)($_POST['phone'] ?? ''));

    if ($csrf === '' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
        header('Location: ' . $basePath . '/user/profile.php?profile=csrf');
        exit;
    }

    $newName = trim(strip_tags($newName));
    $newPhone = trim(strip_tags($newPhone));

    if (mb_strlen($newName) < 2 || mb_strlen($newName) > 255) {
        header('Location: ' . $basePath . '/user/profile.php?profile=invalid_name');
        exit;
    }

    // phone validate (same as your register)
    if (!preg_match('/^[0-9+\-()\s]{7,20}$/', $newPhone)) {
        header('Location: ' . $basePath . '/user/profile.php?profile=invalid_phone');
        exit;
    }

    try {
        $stmt = $pdo->prepare('UPDATE Users SET full_name = ?, phone = ? WHERE user_id = ?');
        $stmt->execute([$newName, $newPhone, $userId]);

        // keep session updated
        $_SESSION['user']['name'] = $newName;
        $_SESSION['user']['phone'] = $newPhone;

        header('Location: ' . $basePath . '/user/profile.php?profile=success');
        exit;
    } catch (PDOException $e) {
        error_log('Profile update failed: ' . $e->getMessage());
        header('Location: ' . $basePath . '/user/profile.php?profile=error');
        exit;
    }
}

/**
 * ✅ Change password
 */
$passStatus = $_GET['password'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'change_password') {
    $csrf = (string)($_POST['csrf_token'] ?? '');
    $oldPass = (string)($_POST['old_password'] ?? '');
    $newPass = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['password_confirm'] ?? '');

    if ($csrf === '' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
        header('Location: ' . $basePath . '/user/profile.php?password=csrf');
        exit;
    }
    if ($oldPass === '') {
        header('Location: ' . $basePath . '/user/profile.php?password=missing_old');
        exit;
    }
    if ($newPass === '' || strlen($newPass) < 8) {
        header('Location: ' . $basePath . '/user/profile.php?password=short');
        exit;
    }
    if (!hash_equals($newPass, $confirm)) {
        header('Location: ' . $basePath . '/user/profile.php?password=mismatch');
        exit;
    }

    try {
        $stmt = $pdo->prepare('SELECT password FROM Users WHERE user_id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || !password_verify($oldPass, $row['password'])) {
            header('Location: ' . $basePath . '/user/profile.php?password=old_wrong');
            exit;
        }

        $hash = password_hash($newPass, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE Users SET password = ? WHERE user_id = ?');
        $stmt->execute([$hash, $userId]);

        // optional: refresh csrf after sensitive change
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        header('Location: ' . $basePath . '/user/profile.php?password=success');
        exit;
    } catch (PDOException $e) {
        error_log('Password change failed: ' . $e->getMessage());
        header('Location: ' . $basePath . '/user/profile.php?password=error');
        exit;
    }
}

/**
 * Messages
 */
$status = $_GET['profile'] ?? '';
$statusMsg = '';
if ($status === 'success') $statusMsg = 'Profile updated successfully.';
elseif ($status === 'invalid_name') $statusMsg = 'Please enter a valid name (2-255 chars).';
elseif ($status === 'invalid_phone') $statusMsg = 'Please enter a valid phone number.';
elseif ($status === 'csrf') $statusMsg = 'Session expired. Please try again.';
elseif ($status === 'error') $statusMsg = 'Could not update your profile right now.';

$passMsg = '';
if ($passStatus === 'success') $passMsg = 'Password updated successfully.';
elseif ($passStatus === 'missing_old') $passMsg = 'Please enter your current password.';
elseif ($passStatus === 'old_wrong') $passMsg = 'Current password is incorrect.';
elseif ($passStatus === 'short') $passMsg = 'Password must be at least 8 characters.';
elseif ($passStatus === 'mismatch') $passMsg = 'Passwords do not match.';
elseif ($passStatus === 'csrf') $passMsg = 'Session expired. Please try again.';
elseif ($passStatus === 'error') $passMsg = 'Could not update your password right now.';

include __DIR__ . '/header.php';
?>

<section class="bg-gray-50 py-16 px-6 min-h-screen">
    <div class="max-w-3xl mx-auto">
        <h1 class="text-3xl font-bold text-gray-800 mb-6">Your Profile</h1>

        <?php if ($statusMsg): ?>
            <div class="mb-4 px-4 py-3 rounded text-sm <?php echo $status === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                <?php echo htmlspecialchars($statusMsg); ?>
            </div>
        <?php endif; ?>

        <!-- ✅ SHOW ALL INFO -->
        <div class="bg-white shadow rounded-2xl p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-800 mb-3">Account Info</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                <div class="p-3 rounded-xl bg-gray-50"><span class="text-gray-500">User ID:</span> <strong><?php echo htmlspecialchars((string)$userId); ?></strong></div>
                <div class="p-3 rounded-xl bg-gray-50"><span class="text-gray-500">Role:</span> <strong><?php echo htmlspecialchars($role); ?></strong></div>
                <div class="p-3 rounded-xl bg-gray-50 sm:col-span-2"><span class="text-gray-500">Email:</span> <strong><?php echo htmlspecialchars($email); ?></strong></div>
                <div class="p-3 rounded-xl bg-gray-50 sm:col-span-2"><span class="text-gray-500">Created:</span> <strong><?php echo htmlspecialchars($createdAt); ?></strong></div>
            </div>
        </div>

        <!-- ✅ EDIT INFO -->
        <div class="bg-white shadow rounded-2xl p-6 space-y-4">
            <p class="text-gray-600 text-sm">Update your profile details below.</p>

            <form method="post" action="<?php echo htmlspecialchars($basePath . '/user/profile.php'); ?>" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="action" value="update_profile">

                <div>
                    <label class="block mb-1 font-medium text-gray-700" for="name">Name</label>
                    <input type="text" id="name" name="name" required value="<?php echo htmlspecialchars($name); ?>"
                           class="w-full px-4 py-2 border rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="block mb-1 font-medium text-gray-700" for="phone">Phone</label>
                    <input type="text" id="phone" name="phone" required value="<?php echo htmlspecialchars($phone); ?>"
                           class="w-full px-4 py-2 border rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="block mb-1 font-medium text-gray-700" for="email">Email (read-only)</label>
                    <input type="email" id="email" value="<?php echo htmlspecialchars($email); ?>"
                           class="w-full px-4 py-2 border rounded-xl bg-gray-100 cursor-not-allowed" readonly>
                </div>

                <div class="flex flex-wrap gap-3">
                    <button type="submit" class="bg-indigo-600 text-white px-6 py-3 rounded-xl font-semibold hover:bg-indigo-700 transition">
                        Save Changes
                    </button>
                    <button type="button" id="open-password-modal" class="border border-indigo-600 text-indigo-600 px-6 py-3 rounded-xl font-semibold hover:bg-indigo-50 transition">
                        Change Password
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>

<!-- Password Modal -->
<div id="password-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden justify-center items-center z-50">
    <div class="bg-white rounded-2xl w-96 p-6 relative">
        <button onclick="toggleModal('password-modal')" class="absolute top-4 right-4 text-gray-500 hover:text-gray-800 text-xl">&times;</button>
        <h2 class="text-2xl font-bold mb-4 text-indigo-600">Change Password</h2>

        <?php if ($passMsg): ?>
            <div class="mb-3 px-4 py-2 rounded text-sm <?php echo $passStatus === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                <?php echo htmlspecialchars($passMsg); ?>
            </div>
        <?php endif; ?>

        <form method="post" action="<?php echo htmlspecialchars($basePath . '/user/profile.php'); ?>" class="space-y-3">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            <input type="hidden" name="action" value="change_password">

            <div>
                <label class="block mb-1 font-medium text-gray-700" for="old_password">Current Password</label>
                <input type="password" id="old_password" name="old_password" required
                       class="w-full px-4 py-2 border rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block mb-1 font-medium text-gray-700" for="password">New Password</label>
                <input type="password" id="password" name="password" required
                       class="w-full px-4 py-2 border rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block mb-1 font-medium text-gray-700" for="password_confirm">Confirm Password</label>
                <input type="password" id="password_confirm" name="password_confirm" required
                       class="w-full px-4 py-2 border rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <button type="submit" class="w-full bg-indigo-600 text-white py-2 rounded-xl hover:bg-indigo-700 transition">
                Update Password
            </button>
        </form>
    </div>
</div>

<script>
(function(){
    function openModal(id){
        if(typeof ensureModalOpen === 'function'){
            ensureModalOpen(id);
        } else {
            var modal = document.getElementById(id);
            if(modal){
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }
        }
    }

    var openPass = document.getElementById('open-password-modal');
    if(openPass){
        openPass.addEventListener('click', function(e){
            e.preventDefault();
            openModal('password-modal');
        });
    }

    // auto-open password modal on errors/success feedback
    var passStatus = "<?php echo htmlspecialchars($passStatus); ?>";
    if(passStatus){
        openModal('password-modal');
    }
})();
</script>

<?php include __DIR__ . '/footer.php'; ?>
