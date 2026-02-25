<?php
require_once __DIR__ . '/../db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$basePath = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
if ($basePath === '/' || $basePath === '\\') $basePath = '';

// sample metrics (static placeholders)
$metrics = [
    ['label' => 'Learners', 'value' => '120K+'],
    ['label' => 'Expert Instructors', 'value' => '850+'],
    ['label' => 'Average Rating', 'value' => '4.9'],
    ['label' => 'Countries', 'value' => '75+'],
];

include __DIR__ . '/header.php';
?>

<!-- Hero -->
<section class="bg-gradient-to-r from-indigo-600 via-purple-600 to-pink-600 text-white text-center py-24 px-6">
    <h1 class="text-4xl md:text-6xl font-bold mb-6 leading-tight max-w-[1000px] mx-auto">
        About <span class="text-yellow-300">Learn Mate</span>
    </h1>
    <p class="text-base md:text-xl max-w-3xl mx-auto">
        Learn Mate is a Myanmar-based platform focused on practical, high-quality courses that connect learners with expert instructors.
    </p>
</section>

<!-- Mission & Vision -->
<section class="py-16 px-6 bg-gray-100">
    <div class="max-w-6xl mx-auto grid md:grid-cols-2 gap-8">
        <div class="bg-white p-8 rounded-2xl shadow">
            <h2 class="text-2xl font-bold text-gray-800 mb-3">Our Mission</h2>
            <p class="text-gray-600 leading-relaxed">Provide accessible, engaging learning experiences that help students build real-world skills and bridge the gap between knowledge and application.</p>
        </div>
        <div class="bg-white p-8 rounded-2xl shadow">
            <h2 class="text-2xl font-bold text-gray-800 mb-3">Our Vision</h2>
            <p class="text-gray-600 leading-relaxed">Empower every learner in Myanmar and beyond with tools, guidance, and support to unlock their potential, fostering innovation and lifelong learning.</p>
        </div>
    </div>
</section>

<!-- Core Values -->
<section class="py-16 px-6">
    <div class="max-w-6xl mx-auto text-center">
        <h2 class="text-3xl md:text-4xl font-bold mb-10 text-gray-800">Our Core Values</h2>
        <div class="grid gap-8 sm:grid-cols-2 md:grid-cols-4">
            <div class="bg-white p-6 rounded-2xl shadow hover:shadow-lg transition">
                <div class="text-indigo-600 text-3xl mb-3">🎯</div>
                <h3 class="text-xl font-semibold mb-2">Excellence</h3>
                <p class="text-gray-500 text-sm">High-quality education and continuous improvement.</p>
            </div>
            <div class="bg-white p-6 rounded-2xl shadow hover:shadow-lg transition">
                <div class="text-pink-500 text-3xl mb-3">🤝</div>
                <h3 class="text-xl font-semibold mb-2">Integrity</h3>
                <p class="text-gray-500 text-sm">Honesty, transparency, and ethical practice.</p>
            </div>
            <div class="bg-white p-6 rounded-2xl shadow hover:shadow-lg transition">
                <div class="text-yellow-500 text-3xl mb-3">💡</div>
                <h3 class="text-xl font-semibold mb-2">Innovation</h3>
                <p class="text-gray-500 text-sm">Embracing modern tools to enhance learning.</p>
            </div>
            <div class="bg-white p-6 rounded-2xl shadow hover:shadow-lg transition">
                <div class="text-purple-600 text-3xl mb-3">🌱</div>
                <h3 class="text-xl font-semibold mb-2">Community</h3>
                <p class="text-gray-500 text-sm">Supportive environment for learners and instructors.</p>
            </div>
        </div>
    </div>
</section>

<!-- Team -->
<section class="py-16 px-6 bg-gray-100">
    <div class="max-w-6xl mx-auto text-center">
        <h2 class="text-3xl md:text-4xl font-bold mb-10 text-gray-800">Meet Our Team</h2>
        <div class="grid gap-8 sm:grid-cols-2 md:grid-cols-3">
            <div class="bg-white shadow-lg rounded-2xl p-6">
                <img src="../images/Founder & CEO.webp" alt="Team member" class="w-24 h-24 rounded-full mx-auto mb-4 object-cover">
                <h4 class="text-indigo-600 font-semibold mb-1">Aung Min</h4>
                <p class="text-gray-500 text-sm">Founder & CEO</p>
            </div>
            <div class="bg-white shadow-lg rounded-2xl p-6">
                <img src="https://images.unsplash.com/photo-1524504388940-b1c1722653e1?auto=format&fit=crop&w=400&q=80" alt="Team member" class="w-24 h-24 rounded-full mx-auto mb-4 object-cover">
                <h4 class="text-indigo-600 font-semibold mb-1">Thandar Win</h4>
                <p class="text-gray-500 text-sm">Head of Education</p>
            </div>
            <div class="bg-white shadow-lg rounded-2xl p-6">
                <img src="../images/Lead Instructor.webp" alt="Team member" class="w-24 h-24 rounded-full mx-auto mb-4 object-cover">
                <h4 class="text-indigo-600 font-semibold mb-1">Ko Ko Lwin</h4>
                <p class="text-gray-500 text-sm">Lead Instructor</p>
            </div>
        </div>
    </div>
</section>

<!-- CTA -->
<section class="bg-indigo-700 text-white py-16 text-center px-6">
    <h2 class="text-3xl font-bold mb-4">Join Learn Mate Today</h2>
    <p class="mb-6 text-gray-200">Start your journey with us and unlock your full potential!</p>
    <a href="<?php echo htmlspecialchars($basePath . '/?register=open'); ?>"
        class="bg-white text-indigo-700 px-8 py-3 rounded-xl font-semibold hover:bg-gray-100 transition inline-block">
        Get Started
    </a>
</section>

<?php include __DIR__ . '/footer.php'; ?>
