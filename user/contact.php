<?php
require_once __DIR__ . '/../db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$basePath = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
if ($basePath === '/' || $basePath === '\\')
    $basePath = '';

$isLoggedIn = !empty($_SESSION['user']);
$userName = $_SESSION['user']['name'] ?? '';
$userEmail = $_SESSION['user']['email'] ?? '';
$userId = $_SESSION['user']['id'] ?? null;

// ensure CSRF token exists
if (empty($_SESSION['csrf_token'])) {
    try {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } catch (Exception $e) {
        $_SESSION['csrf_token'] = bin2hex(openssl_random_pseudo_bytes(32));
    }
}

// handle contact form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isLoggedIn) {
        header('Location: ' . $basePath . '/?login=required');
        exit;
    }
    if (!$userId) {
        header('Location: ' . $basePath . '/?login=required');
        exit;
    }

    $csrf = $_POST['csrf_token'] ?? '';
    $name = trim($userName);
    $email = trim($userEmail);
    $subject = trim($_POST['subject'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (empty($csrf) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
        header('Location: ' . $basePath . '/user/contact.php?contact=csrf');
        exit;
    }

    $allowedSubjects = ['family', 'friend', 'colleague', 'emergency'];
    if (!in_array($subject, $allowedSubjects, true)) {
        header('Location: ' . $basePath . '/user/contact.php?contact=invalid');
        exit;
    }

    if ($name === '' || $email === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header('Location: ' . $basePath . '/user/contact.php?contact=invalid');
        exit;
    }
    if (strlen($phone) > 20) {
        header('Location: ' . $basePath . '/user/contact.php?contact=invalid');
        exit;
    }
    if (strlen($message) > 255) {
        header('Location: ' . $basePath . '/user/contact.php?contact=invalid');
        exit;
    }

    try {
        $stmt = $pdo->prepare('INSERT INTO Contact (user_id, contact_name, contact_email, contact_phone, subject, message) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$userId, $name, $email, $phone, $subject, $message]);
    } catch (PDOException $e) {
        error_log('Contact insert failed: ' . $e->getMessage());
        header('Location: ' . $basePath . '/user/contact.php?contact=error');
        exit;
    }

    header('Location: ' . $basePath . '/user/contact.php?contact=success');
    exit;
}
include __DIR__ . '/header.php';
?>

<!-- Hero -->
<section class="bg-gradient-to-r from-indigo-600 via-purple-600 to-pink-600 text-white text-center py-20 px-6">
    <h1 class="text-4xl md:text-5xl font-bold mb-4">Get in Touch with Learn Mate</h1>
    <p class="text-lg text-gray-100 max-w-2xl mx-auto">
        We'd love to hear from you. Questions, suggestions, or support - our team is ready to help.
    </p>
</section>

<!-- Contact Form & Info -->
<section class="py-20 px-6">
    <div class="max-w-6xl mx-auto grid gap-12 lg:grid-cols-2">

        <!-- Contact Form -->
        <div class="bg-white rounded-2xl shadow-lg p-8">
            <h2 class="text-2xl font-bold mb-6 text-gray-800">Send Us a Message</h2>
            <?php
            $contactStatus = $_GET['contact'] ?? '';
            $statusMsg = '';
            if ($contactStatus === 'success')
                $statusMsg = 'Message sent. We will get back to you soon.';
            elseif ($contactStatus === 'invalid')
                $statusMsg = 'Please fill all fields with a valid email.';
            elseif ($contactStatus === 'csrf')
                $statusMsg = 'Session expired. Please try again.';
            elseif ($contactStatus === 'error')
                $statusMsg = 'Could not send your message right now.';
            ?>
            <?php if ($statusMsg): ?>
                <div
                    class="mb-4 px-4 py-3 rounded text-sm <?php echo $contactStatus === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                    <?php echo htmlspecialchars($statusMsg); ?>
                </div>
            <?php endif; ?>
            <?php if (!$isLoggedIn): ?>
                <div class="mb-4 px-4 py-3 rounded text-sm bg-yellow-100 text-yellow-800">
                    Please log in to send us a message.
                </div>
            <?php endif; ?>
            <form action="<?php echo htmlspecialchars($basePath . '/user/contact.php'); ?>" method="POST"
                class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <div>
                    <label class="block mb-1 font-medium text-gray-700" for="name">Full Name</label>
                    <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($userName); ?>" <?php echo $isLoggedIn ? 'readonly' : 'disabled'; ?>
                        class="w-full px-4 py-2 border rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500 <?php echo $isLoggedIn ? '' : 'bg-gray-100 cursor-not-allowed'; ?>"
                        placeholder="Your Name">
                </div>
                <div>
                    <label class="block mb-1 font-medium text-gray-700" for="email">Email Address</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($userEmail); ?>"
                        <?php echo $isLoggedIn ? 'readonly' : 'disabled'; ?>
                        class="w-full px-4 py-2 border rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500 <?php echo $isLoggedIn ? '' : 'bg-gray-100 cursor-not-allowed'; ?>"
                        placeholder="you@example.com">
                </div>
                <div>
                    <label class="block mb-1 font-medium text-gray-700" for="phone">Phone (optional)</label>
                    <input type="text" id="phone" name="phone" maxlength="20" <?php echo $isLoggedIn ? '' : 'disabled'; ?>
                        class="w-full px-4 py-2 border rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500 <?php echo $isLoggedIn ? '' : 'bg-gray-100 cursor-not-allowed'; ?>"
                        placeholder="+1 234 567 890">
                </div>
                <div>
                    <label class="block mb-1 font-medium text-gray-700" for="subject">Subject</label>
                    <select id="subject" name="subject" required <?php echo $isLoggedIn ? '' : 'disabled'; ?>
                        class="w-full px-4 py-2 border rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500 <?php echo $isLoggedIn ? '' : 'bg-gray-100 cursor-not-allowed'; ?>">
                        <option value="">Select a subject</option>
                        <option value="family">Family</option>
                        <option value="friend">Friend</option>
                        <option value="colleague">Colleague</option>
                        <option value="emergency">Emergency</option>
                    </select>
                </div>
                <div>
                    <label class="block mb-1 font-medium text-gray-700" for="message">Message</label>
                    <textarea id="message" name="message" rows="5" required <?php echo $isLoggedIn ? '' : 'disabled'; ?>
                        class="w-full px-4 py-2 border rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500 <?php echo $isLoggedIn ? '' : 'bg-gray-100 cursor-not-allowed'; ?>"
                        placeholder="Write your message..."></textarea>
                </div>
                <button type="submit" <?php echo $isLoggedIn ? '' : 'disabled'; ?>
                    class="bg-indigo-600 text-white px-6 py-3 rounded-xl font-semibold hover:bg-indigo-700 transition w-full <?php echo $isLoggedIn ? '' : 'opacity-60 cursor-not-allowed'; ?>">
                    Send Message
                </button>
            </form>
        </div>

        <!-- Contact Info -->
        <div class="space-y-6">
            <div class="bg-white rounded-2xl shadow-lg p-8">
                <h2 class="text-2xl font-bold mb-4 text-gray-800">Contact Information</h2>
                <p class="mb-2"><strong>Email:</strong> <a href="mailto:support@learnmate.com"
                        class="text-indigo-600 hover:underline">support@learnmate.com</a></p>
                <p class="mb-2"><strong>Phone:</strong> <a href="tel:+959755675789"
                        class="text-indigo-600 hover:underline">+959755675789</a></p>
                <p class="mb-2"><strong>Address:</strong> 123 Learn Mate St, Yangon, Myanmar</p>
                <div class="flex space-x-4 mt-4 text-xl text-indigo-600">
                    <a href="#" class="hover:text-pink-500">Facebook</a>
                    <a href="#" class="hover:text-pink-500">Twitter</a>
                    <a href="#" class="hover:text-pink-500">Instagram</a>
                </div>
            </div>

            <!-- Map Embed -->
            <div class="bg-white rounded-2xl shadow-lg overflow-hidden h-64">
                <iframe class="w-full h-full"
                    src="https://maps.google.com/maps?q=Yangon%2C%20Myanmar&t=&z=12&ie=UTF8&iwloc=&output=embed"
                    frameborder="0" allowfullscreen loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>

        </div>

    </div>
</section>

<!-- CTA -->
<section class="bg-indigo-700 text-white text-center py-16 px-6">
    <h2 class="text-3xl font-bold mb-4">Ready to Start Learning?</h2>
    <p class="mb-6 text-gray-200">Join thousands of learners already mastering new skills on Learn Mate.</p>
    <a href="<?php echo htmlspecialchars($basePath . '/?register=open'); ?>"
        class="bg-white text-indigo-700 px-8 py-3 rounded-xl font-semibold hover:bg-gray-100 transition inline-block">
        Get Started Free
    </a>
</section>

<?php include __DIR__ . '/footer.php'; ?>