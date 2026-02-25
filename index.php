<?php
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// determine base path for redirects (e.g., /LearnMate)
$scriptName = str_replace(
    '\\',
    '/',
    $_SERVER['SCRIPT_NAME'] ?? ''
);
$basePath = rtrim(
    str_replace(
        '\\',
        '/',
        dirname($scriptName)
    ),
    '/'
);
if ($basePath === '/')
    $basePath = '';

// ensure CSRF token exists for feedback form
if (empty($_SESSION['csrf_token'])) {
    try {
        $_SESSION['csrf_token'] = bin2hex
        (random_bytes(32));
    } catch (Exception $e) {
        $_SESSION['csrf_token'] = bin2hex
        (openssl_random_pseudo_bytes(32));
    }
}

// handle feedback submission
$feedbackError = '';
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'add_feedback'
) {
    $token = $_POST['csrf_token'] ?? '';
    if (
        !hash_equals(
            $_SESSION['csrf_token'],
            $token
        )
    ) {
        $feedbackError = 'Invalid request. Please refresh and
         try again.';
    } elseif (empty($_SESSION['user'])) {
        $feedbackError = 'Please login to submit feedback.';
    } else {
        $message = trim($_POST['comment'] ?? '');
        $rating = (float) ($_POST['rating'] ?? 0);
        $classId = (int) ($_POST['class_id'] ?? 0);
        if ($classId <= 0) {
            $feedbackError = 'Please select a class.';
        } elseif ($message === '' || strlen($message)
         < 5 || strlen($message) > 500) {
            $feedbackError = 'Feedback must be between 5 and
             500 characters.';
        } elseif ($rating < 1 || $rating > 5) {
            $feedbackError = 'Please choose a rating from 1
             to 5.';
        } else {
            try {
                $stmt = $pdo->prepare('INSERT INTO
                 Feedback (user_id, class_id, rating, comment) VALUES (?, ?, ?, ?)');
                $stmt->execute([
                    (int) 
                    $_SESSION['user']['id'],
                    $classId,
                    $rating,
                    $message
                ]);
                $_SESSION['feedback_flash'] = 'Thanks for 
                your feedback! It will appear after approval.';
                header('Location: ' . $basePath .
                    '/index.php#feedback');
                exit;
            } catch (PDOException $e) {
                $feedbackError = 'Unable to save feedback 
                right now.';
                error_log('Feedback insert failed: ' . 
                $e->getMessage());
            }
        }
    }
}
// Pull recent classes as "popular courses"
$courses = [];
try {
    $stmt = $pdo->query('SELECT c.class_id, 
    c.class_name, c.year, c.class_img AS image_url,
     u.full_name AS teacher_name FROM Classes c 
     LEFT JOIN Users u ON c.main_teacher_id = u.user_id 
     ORDER BY c.class_id DESC LIMIT 6');
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Courses fetch failed: ' .
        $e->getMessage());
}

// Classes for feedback form
$feedbackClasses = [];
try {
    $stmt = $pdo->query('SELECT class_id, 
    class_name FROM Classes ORDER BY class_name ASC');
    $feedbackClasses =
        $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Feedback classes fetch failed: '
        . $e->getMessage());
}

// Approved feedback for homepage
$feedbackItems = [];
try {
    $stmt = $pdo->query("
        SELECT f.comment, f.rating, f.created_at, 
        u.full_name, c.class_name
        FROM Feedback f
        JOIN Users u ON u.user_id = f.user_id
        JOIN Classes c ON c.class_id = f.class_id
        WHERE f.status = 'approved'
        ORDER BY f.feedback_id DESC
        LIMIT 6
    ");
    $feedbackItems =
        $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Feedback fetch failed: ' . $e->getMessage());
}

$courseImages = [
    'https://images.unsplash.com/photo-1581091215367-59ab6b9c47f2?auto=format&fit=crop&w=800&q=80',
    'https://images.unsplash.com/photo-1558655146-d09347e92766?auto=format&fit=crop&w=800&q=80',
    'https://images.unsplash.com/photo-1581092334640-39c07b0c3b76?auto=format&fit=crop&w=800&q=80',
    'https://images.unsplash.com/photo-1523475472560-d2df97ec485c?auto=format&fit=crop&w=800&q=80',
    'https://images.unsplash.com/photo-1498050108023-c5249f4df085?auto=format&fit=crop&w=800&q=80',
    'https://images.unsplash.com/photo-1503676260728-1c00da094a0b?auto=format&fit=crop&w=800&q=80'
];

include 'user/header.php'; ?>

<!-- Hero Section -->
<section class="relative bg-gradient-to-r from-blue-600
 to-indigo-600 py-16 sm:py-20 lg:py-16 px-4 sm:px-6">
    <div class="max-w-7xl mx-auto bg-white rounded-3xl
     shadow-xl px-6 sm:px-10 lg:px-16 py-12 sm:py-14 
     lg:py-16">
        <div class="grid gap-10 lg:gap-12 items-center
         lg:grid-cols-3">
            <!-- Left Image -->
            <div class="order-2 lg:order-1 flex
             justify-center lg:justify-start">
                <div
                    class="relative w-56 h-72 sm:w-64 sm:h-80 md:w-72 md:h-96 lg:w-80 lg:h-[420px] rounded-full bg-gradient-to-b from-purple-200 to-purple-300 overflow-hidden shadow-xl flex items-center justify-center">
                    <img src="<?php echo htmlspecialchars(($basePath ?? '') . '/images/student1.png'); ?>" alt="Student"
                        class="w-full h-full object-cover object-top rounded-full">
                </div>
            </div>


            <!-- Center Text -->
            <div class="order-1 lg:order-2 text-center lg:text-left px-1">
                <span class="text-sm text-orange-500 font-semibold uppercase tracking-wide">
                    Learn From Today
                </span>

                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-bold text-gray-900 leading-tight mt-3">
                    Online Learning <br class="hidden sm:block">
                    Platform
                </h1>

                <p class="text-gray-500 mt-5 max-w-xl mx-auto lg:mx-0 text-base sm:text-lg">
                    Learn programming and professional skills with structured courses, quizzes, and verified
                    certificates.
                </p>

                <div class="mt-8 flex flex-col sm:flex-row gap-3 sm:gap-4 justify-center lg:justify-start">
                    <a href="#courses"
                        class="bg-indigo-600 text-white px-8 py-3 rounded-full font-semibold hover:bg-indigo-700 transition text-center shadow-md">
                        Explore Courses
                    </a>
                    <button onclick="toggleModal('register-modal')"
                        class="border border-indigo-600 text-indigo-700 px-8 py-3 rounded-full font-semibold hover:bg-indigo-50 transition text-center">
                        Get Started
                    </button>
                </div>
            </div>

            <!-- Right Image + Cards -->
            <div class="order-3 relative flex justify-center">
                <div
                    class="relative w-56 h-72 sm:w-64 sm:h-80 md:w-72 md:h-96 lg:w-80 lg:h-[420px] rounded-full bg-gradient-to-b from-purple-200 to-purple-300 overflow-hidden shadow-xl hidden md:flex items-center justify-center">
                    <img src="<?php echo htmlspecialchars(($basePath ?? '') . '/images/student2.png'); ?>" alt="Student"
                        class="object-cover w-full h-full rounded-full">
                </div>

                <!-- Compact badges for small screens -->
                <div class="absolute -bottom-10 inset-x-0 md:hidden flex justify-center">
                    <div
                        class="bg-white shadow-md rounded-full px-4 py-2 text-xs text-gray-700 flex items-center gap-3">
                        <span class="flex items-center gap-1"><span class="text-indigo-600">🎓</span>Courses</span>
                        <span class="flex items-center gap-1"><span class="text-green-600">✅</span>Certificates</span>
                        <span class="flex items-center gap-1"><span class="text-orange-500">📊</span>Progress</span>
                    </div>
                </div>
            </div>
        </div>

        <div
            class="mt-20 sm:mt-16 border-t pt-6 flex flex-wrap justify-center gap-4 sm:gap-6 text-xs sm:text-sm text-gray-600">
            <span class="flex items-center gap-1"># <span>Secure Enrollment</span></span>
            <span class="flex items-center gap-1">~ <span>Learn at Your Own Pace</span></span>
        </div>
    </div>
</section>

<section class="py-24 bg-gradient-to-b from-indigo-50 via-white to-white">
    <div class="max-w-7xl mx-auto px-6 text-center">

        <!-- Section Title -->
        <h2 class="text-4xl font-extrabold mb-4 text-gray-800">
            Why Choose <span class="text-indigo-600">Learn Mate</span>?
        </h2>
        <p class="text-gray-500 max-w-2xl mx-auto mb-16">
            A smarter way to learn with expert guidance, interactive content, and career-ready certifications.
        </p>

        <!-- Cards -->
        <div class="grid gap-10 sm:grid-cols-2 lg:grid-cols-3">
            <!-- Fallback Cards -->
            <div
                class="group bg-white/80 backdrop-blur-xl border border-gray-100 rounded-3xl p-8 shadow-md hover:shadow-xl transition-all duration-300 hover:-translate-y-2">
                <div
                    class="w-16 h-16 mx-auto mb-6 flex items-center justify-center rounded-2xl bg-indigo-100 text-indigo-600 text-3xl">
                    🎓</div>
                <h3 class="text-xl font-semibold mb-3">Expert Instructors</h3>
                <p class="text-gray-500 text-sm">
                    Learn from professionals with real-world experience and industry-level knowledge.
                </p>
            </div>

            <div
                class="group bg-white/80 backdrop-blur-xl border border-gray-100 rounded-3xl p-8 shadow-md hover:shadow-xl transition-all duration-300 hover:-translate-y-2">
                <div
                    class="w-16 h-16 mx-auto mb-6 flex items-center justify-center rounded-2xl bg-pink-100 text-pink-500 text-3xl">
                    📚</div>
                <h3 class="text-xl font-semibold mb-3">Interactive Learning</h3>
                <p class="text-gray-500 text-sm">
                    Practice with quizzes, projects, videos, and hands-on activities.
                </p>
            </div>

            <div
                class="group bg-white/80 backdrop-blur-xl border border-gray-100 rounded-3xl p-8 shadow-md hover:shadow-xl transition-all duration-300 hover:-translate-y-2">
                <div
                    class="w-16 h-16 mx-auto mb-6 flex items-center justify-center rounded-2xl bg-yellow-100 text-yellow-500 text-3xl">
                    🏆</div>
                <h3 class="text-xl font-semibold mb-3">Certifications</h3>
                <p class="text-gray-500 text-sm">
                    Earn verified certificates to strengthen your portfolio and career.
                </p>
            </div>
        </div>
    </div>
</section>


<!-- Popular Courses (from Classes) -->
<section id="courses" class="bg-gray-100 py-20 px-6">
    <div class="max-w-6xl mx-auto text-center">
        <h2 class="text-3xl font-bold mb-10">Popular Courses</h2>
        <div class="grid gap-8 sm:grid-cols-2 md:grid-cols-3">
            <?php if (!empty($courses)): ?>
                <?php foreach ($courses as $i => $course): ?>
                    <?php
                    $img = !empty($course['image_url']) ? $course['image_url'] : $courseImages[$i % count($courseImages)];
                    $teacher = trim($course['teacher_name'] ?? '') !== '' ? $course['teacher_name'] : 'Instructor TBD';
                    $subtitle = htmlspecialchars($teacher);
                    ?>
                    <div class="bg-white rounded-xl shadow hover:shadow-lg transition p-5">
                        <img src="<?php echo htmlspecialchars($img); ?>"
                            alt="<?php echo htmlspecialchars($course['class_name']); ?>"
                            class="rounded-lg mb-4 w-full h-48 object-cover">
                        <h3 class="text-lg font-semibold mb-2"><?php echo htmlspecialchars($course['class_name']); ?></h3>
                        <p class="text-gray-500 text-sm mb-1"><?php echo $subtitle; ?></p>
                        <p class="text-gray-400 text-xs mb-3">Year <?php echo htmlspecialchars($course['year']); ?> </p>
                        <a href="<?php echo htmlspecialchars(($basePath ?? '') . '/user/course-detail.php?class_id=' . urlencode($course['class_id'])); ?>"
                            class="block text-center bg-indigo-600 text-white px-5 py-2 rounded-lg hover:bg-indigo-700 transition w-full">View
                            Details</a>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div>
                    <h1>There have no classes...</h1>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>


<!--  Testimonials + Feedback -->
<section id="feedback" class="py-20 px-6 bg-gradient-to-b from-white to-indigo-50">
    <div class="max-w-6xl mx-auto">
        <div class="text-center mb-10">
            <h2 class="text-3xl font-bold text-gray-800">What Our Students Say</h2>
            <p class="text-gray-600 mt-2">Real feedback from learners across our classes.</p>
        </div>

        <div class="space-y-10">
            <div>
                <div class="relative overflow-hidden rounded-2xl">
                    <?php
                    $feedbackSlides = $feedbackItems;
                    if (empty($feedbackSlides)) {
                        $feedbackSlides = [
                            [
                                'full_name' => 'Alex Johnson',
                                'class_name' => 'Web Development',
                                'rating' => 5,
                                'comment' => 'Learn Mate helped me land my dream job as a web developer!',
                            ],
                            [
                                'full_name' => 'Maria Lopez',
                                'class_name' => 'Data Science',
                                'rating' => 5,
                                'comment' => 'The instructors are top-notch and the platform is so easy to use.',
                            ],
                            [
                                'full_name' => 'Kevin Zhang',
                                'class_name' => 'UI/UX Design',
                                'rating' => 4,
                                'comment' => 'I love the interactive quizzes and progress tracking features!',
                            ],
                        ];
                    }
                    $slideCount = count($feedbackSlides);
                    ?>
                    <div id="feedback-track" class="flex transition-transform duration-500 ease-in-out">
                        <?php foreach ($feedbackSlides as $fb): ?>
                            <div class="feedback-slide w-full shrink-0 px-4">
                                <div
                                    class="relative bg-white rounded-2xl shadow-md hover:shadow-xl transition p-7 h-full border border-gray-100">

                                    <!-- Class Badge -->
                                    <span
                                        class="inline-block mb-4 px-4 py-1 text-xs font-semibold rounded-full bg-indigo-50 text-indigo-600">
                                        <?php echo htmlspecialchars($fb['class_name'] ?? ''); ?>
                                    </span>

                                    <!-- Quote Icon -->
                                    <div class="absolute top-6 right-6 text-indigo-100 text-5xl leading-none">“</div>

                                    <!-- Comment -->
                                    <p class="text-gray-600 text-sm leading-relaxed mb-6">
                                        <?php echo htmlspecialchars($fb['comment']); ?>
                                    </p>

                                    <!-- Footer -->
                                    <div class="flex items-center justify-between">
                                        <!-- User -->
                                        <div class="flex items-center gap-3">
                                            <div
                                                class="w-10 h-10 rounded-full bg-indigo-600 text-white flex items-center justify-center font-bold uppercase">
                                                <?php echo strtoupper(substr($fb['full_name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <h4 class="text-sm font-semibold text-gray-800">
                                                    <?php echo htmlspecialchars($fb['full_name']); ?>
                                                </h4>
                                                <p class="text-xs text-gray-400">Student</p>
                                            </div>
                                        </div>

                                        <!-- Rating -->
                                        <div class="flex gap-1">
                                            <?php
                                            $stars = (int) round((float) ($fb['rating'] ?? 0));
                                            for ($i = 1; $i <= 5; $i++):
                                                ?>
                                                <svg class="w-4 h-4 <?php echo $i <= $stars ? 'text-amber-400' : 'text-gray-300'; ?>"
                                                    fill="currentColor" viewBox="0 0 20 20">
                                                    <path
                                                        d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.97a1 1 0 00.95.69h4.178c.969 0 1.371 1.24.588 1.81l-3.382 2.455a1 1 0 00-.364 1.118l1.287 3.97c.3.921-.755 1.688-1.538 1.118l-3.382-2.455a1 1 0 00-1.176 0l-3.382 2.455c-.783.57-1.838-.197-1.538-1.118l1.287-3.97a1 1 0 00-.364-1.118L2.049 9.397c-.783-.57-.38-1.81.588-1.81h4.178a1 1 0 00.95-.69l1.286-3.97z" />
                                                </svg>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button id="feedback-prev" type="button" class="group absolute left-3 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-white/90 backdrop-blur
                     border border-gray-200 shadow-md hover:shadow-lg flex items-center justify-center transition hover:bg-indigo-600 hover:border-indigo-600 focus:outline-none 
                     focus:ring-2 focus:ring-indigo-500">
                        <svg class="w-5 h-5 text-gray-600 group-hover:text-white transition" fill="none"
                            stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                    </button>

                    <button id="feedback-next" type="button" class="group absolute right-3 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-white/90 backdrop-blur
                    border border-gray-200 shadow-md hover:shadow-lg flex items-center justify-center transition hover:bg-indigo-600 hover:border-indigo-600
                    focus:outline-none focus:ring-2 focus:ring-indigo-500">

                        <svg class="w-5 h-5 text-gray-600 group-hover:text-white transition" fill="none"
                            stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>


                    <div class="flex justify-center gap-2 mt-4">
                        <?php for ($i = 0; $i < $slideCount; $i++): ?>
                            <button type="button" data-feedback-dot="<?php echo $i; ?>"
                                class="w-2.5 h-2.5 rounded-full bg-gray-300"></button>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>

            <div>
                <h3 class="text-2xl font-semibold mb-4 text-gray-800">Share Your Feedback</h3>
                <p class="text-gray-600 mb-6">
                    Tell us about your learning experience. Your feedback helps us improve and guides other learners.
                </p>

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

                <?php if (!empty($_SESSION['user'])): ?>
                    <form method="post" class="bg-white rounded-2xl shadow-md p-6 space-y-4">
                        <input type="hidden" name="action" value="add_feedback">
                        <input type="hidden" name="csrf_token"
                            value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <div>
                            <label for="class_id" class="block text-sm font-medium text-gray-700 mb-1">Class</label>
                            <select id="class_id" name="class_id" required
                                class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <option value="">Select a class</option>
                                <?php foreach ($feedbackClasses as $c): ?>
                                    <option value="<?php echo htmlspecialchars($c['class_id']); ?>">
                                        <?php echo htmlspecialchars($c['class_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="rating" class="block text-sm font-medium text-gray-700 mb-1">Rating</label>
                            <select id="rating" name="rating" required
                                class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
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
                            <textarea id="comment" name="comment" rows="4" required maxlength="500"
                                class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                placeholder="Share your thoughts..."></textarea>
                        </div>
                        <button type="submit"
                            class="w-full bg-indigo-600 text-white py-2 rounded-xl font-semibold hover:bg-indigo-700 transition">Submit
                            Feedback</button>
                        <p class="text-xs text-gray-500">Your feedback will appear after approval.</p>
                    </form>
                <?php else: ?>
                    <div class="bg-white rounded-2xl shadow-md p-6">
                        <p class="text-gray-600 mb-4">Please log in to submit feedback.</p>
                        <button onclick="toggleModal('login-modal')"
                            class="bg-indigo-600 text-white px-5 py-2 rounded-xl font-semibold hover:bg-indigo-700 transition">Login</button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<script>
    (function () {
        var track = document.getElementById('feedback-track');
        if (!track) return;
        var slides = track.querySelectorAll('.feedback-slide');
        if (slides.length === 0) return;
        var prev = document.getElementById('feedback-prev');
        var next = document.getElementById('feedback-next');
        var dots = document.querySelectorAll('[data-feedback-dot]');
        var index = 0;

        function update() {
            track.style.transform = 'translateX(-' + (index * 100) + '%)';
            dots.forEach(function (d, i) {
                if (i === index) {
                    d.classList.add('bg-indigo-600');
                    d.classList.remove('bg-gray-300');
                } else {
                    d.classList.add('bg-gray-300');
                    d.classList.remove('bg-indigo-600');
                }
            });
        }

        function go(n) {
            index = (n + slides.length) % slides.length;
            update();
        }

        if (prev) prev.addEventListener('click', function () { go(index - 1); });
        if (next) next.addEventListener('click', function () { go(index + 1); });
        dots.forEach(function (d, i) {
            d.addEventListener('click', function () { go(i); });
        });

        setInterval(function () { go(index + 1); }, 6000);
        update();
    })();
</script>

<!-- ðŸš€ CTA -->
<section class="bg-indigo-700 text-white py-16 text-center px-6">
    <h2 class="text-3xl font-bold mb-4">Start Your Learning Journey Today</h2>
    <p class="mb-6 text-gray-200">Join thousands of students already learning on Learn Mate.</p>
    <a href="<?php echo $basePath; ?>/?register=open"
        class="bg-white text-indigo-700 px-8 py-3 rounded-xl font-semibold hover:bg-gray-100 transition inline-block">Join
        Now</a>
</section>

<?php include 'user/footer.php'; ?>