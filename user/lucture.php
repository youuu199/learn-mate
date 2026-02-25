<!DOCTYPE html>
<html lang="en" class="scroll-smooth">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UI/UX Design | Learn Mate</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        article {
            transition: opacity 0.3s ease;
        }
    </style>
</head>

<body class="bg-gray-50 text-gray-800">

    <!-- Navbar -->
    <header class="sticky top-0 bg-white shadow-md z-50">
        <nav class="max-w-7xl mx-auto flex justify-between items-center px-6 py-2">
            <a href="index.html" class="flex items-center md:space-x-2">
                <img src="LearnMate_Logo.png" alt="Logo" class="w-16 h-16 object-contain">
                <span class="text-xl font-bold text-indigo-600 hidden sm:inline">Learn<span
                        class="text-pink-500">Mate</span></span>
            </a>
            <ul class="hidden md:flex space-x-8 font-medium">
                <li><a href="index.html" class="hover:text-indigo-600">Home</a></li>
                <li><a href="courses.html" class="hover:text-indigo-600">Courses</a></li>
                <li><a href="instructors.html" class="hover:text-indigo-600">Instructors</a></li>
                <li><a href="about.html" class="hover:text-indigo-600">About</a></li>
                <li><a href="contact.html" class="hover:text-indigo-600">Contact</a></li>
            </ul>
        </nav>
    </header>

    <!-- Hero -->
    <section class="bg-gradient-to-r from-indigo-600 via-purple-600 to-pink-600 text-white py-16 px-6 text-center">
        <h1 class="text-4xl md:text-5xl font-bold mb-4" id="course-title">UI/UX Design Masterclass</h1>
        <p class="text-lg md:text-xl max-w-3xl mx-auto" id="lecture-title"></p>
    </section>

    <main class="max-w-7xl mx-auto py-12 px-6 grid md:grid-cols-4 gap-8">
        <!-- Sidebar -->
        <aside class="md:col-span-1 bg-white p-6 rounded-2xl shadow sticky top-24">
            <h2 class="text-xl font-bold mb-4">Course Contents</h2>
            <ul class="space-y-2 text-gray-700" id="lecture-sidebar"></ul>
        </aside>

        <!-- Lecture Content -->
        <article class="md:col-span-3 bg-white p-6 rounded-2xl shadow space-y-10">
            <!-- Video -->
            <div class="aspect-video">
                <iframe id="lecture-video" class="w-full h-full rounded-lg" allowfullscreen></iframe>
            </div>

            <!-- Notes -->
            <section>
                <h2 class="text-2xl font-bold mb-4">Lecture Notes</h2>
                <ul class="list-disc list-inside text-gray-700 space-y-1" id="lecture-notes"></ul>
            </section>

            <!-- Resources -->
            <section>
                <h2 class="text-2xl font-bold mb-4">Resources</h2>
                <ul class="space-y-2" id="lecture-resources"></ul>
            </section>

            <!-- Quiz -->
            <section id="quiz-section" style="display:none;">
                <h2 class="text-2xl font-bold mb-4">Quiz</h2>
                <div id="quiz-questions"></div>
                <p id="quiz-feedback" class="mt-2 font-semibold"></p>
                <button id="try-again-btn"
                    class="bg-yellow-500 text-white px-4 py-2 rounded mt-2 hover:bg-yellow-600 transition"
                    style="display:none;" onclick="retryQuiz()">Try Again</button>
            </section>

            <!-- Navigation & Complete -->
            <section class="flex justify-between items-center">
                <button onclick="prevLecture()"
                    class="bg-gray-200 text-gray-700 px-6 py-2 rounded-xl hover:bg-gray-300 transition">← Previous
                    Lecture</button>
                <button id="complete-lecture-btn" onclick="completeLecture()"
                    class="bg-green-500 text-white px-6 py-2 rounded-xl hover:bg-green-600 transition">Complete
                    Lecture</button>
                <button onclick="nextLecture()"
                    class="bg-indigo-600 text-white px-6 py-2 rounded-xl hover:bg-indigo-700 transition">Next Lecture
                    →</button>
            </section>

            <!-- Certificate -->
            <section id="certificate-section" style="display:none;" class="mt-4">
                <button onclick="generateCertificate()"
                    class="bg-yellow-500 text-white px-6 py-2 rounded-xl hover:bg-yellow-600 transition">Get
                    Certificate</button>
                <p id="certificate-feedback" class="mt-2 font-semibold text-green-600 whitespace-pre-line"></p>
            </section>
        </article>
    </main>

    <footer class="bg-gray-900 text-gray-400 py-12 px-6 mt-12">
        <div class="max-w-6xl mx-auto grid gap-8 sm:grid-cols-2 md:grid-cols-4">
            <div>
                <h3 class="text-white font-bold text-xl mb-3">Learn Mate</h3>
                <p>Empowering learners worldwide with high-quality online education.</p>
            </div>
            <div>
                <h4 class="text-white font-semibold mb-3">Quick Links</h4>
                <ul class="space-y-2">
                    <li><a href="#" class="hover:text-white">Courses</a></li>
                    <li><a href="#" class="hover:text-white">Pricing</a></li>
                    <li><a href="#" class="hover:text-white">Support</a></li>
                </ul>
            </div>
            <div>
                <h4 class="text-white font-semibold mb-3">Company</h4>
                <ul class="space-y-2">
                    <li><a href="#" class="hover:text-white">About Us</a></li>
                    <li><a href="#" class="hover:text-white">Contact</a></li>
                    <li><a href="#" class="hover:text-white">Privacy Policy</a></li>
                </ul>
            </div>
            <div>
                <h4 class="text-white font-semibold mb-3">Follow Us</h4>
                <div class="flex space-x-4 text-xl">
                    <a href="#" class="hover:text-white">🌐</a>
                    <a href="#" class="hover:text-white">🐦</a>
                    <a href="#" class="hover:text-white">📸</a>
                    <a href="#" class="hover:text-white">💼</a>
                </div>
            </div>
        </div>
        <p class="text-center text-gray-500 mt-10">© 2025 Learn Mate. All Rights Reserved.</p>
    </footer>

    <script>
        const lectures = [
            {
                title: "Lecture 1: UI/UX Intro",
                video: "https://www.youtube.com/embed/dQw4w9WgXcQ",
                notes: ["Definition of UI/UX", "Importance of UX", "Design Thinking"],
                resources: [],
                quiz: [
                    { question: "Goal of UX?", options: ["Make it pretty", "Solve user problems", "Add features"], correct: 1 },
                    { question: "UI stands for?", options: ["User Interface", "Unique Input", "Universal Icon"], correct: 0 },
                    { question: "Color theory affects?", options: ["Readability", "Sound", "Speed"], correct: 0 }
                ]
            },
            {
                title: "Lecture 2: Color Theory",
                video: "https://www.youtube.com/embed/oHg5SJYRHA0",
                notes: ["Primary colors", "Secondary colors", "Color contrast"],
                resources: [],
                quiz: [
                    { question: "Complementary to blue?", options: ["Red", "Orange", "Yellow", "Green"], correct: 3 },
                    { question: "Primary colors are?", options: ["Red, Green, Blue", "Red, Yellow, Blue", "Green, Yellow, Black"], correct: 1 }
                ]
            },
            {
                title: "Lecture 3: Wireframing",
                video: "https://www.youtube.com/embed/dQw4w9WgXcQ",
                notes: ["Low/mid/high fidelity", "Sketching", "Hierarchy"],
                resources: [],
                quiz: null
            }
        ];

        let currentLecture = 0;
        let completedLectures = new Set();
        let quizAnswers = {};

        const lectureTitleEl = document.getElementById("lecture-title");
        const videoEl = document.getElementById("lecture-video");
        const notesEl = document.getElementById("lecture-notes");
        const sidebar = document.getElementById("lecture-sidebar");
        const quizSection = document.getElementById("quiz-section");
        const quizQuestionsEl = document.getElementById("quiz-questions");
        const quizFeedbackEl = document.getElementById("quiz-feedback");
        const tryAgainBtn = document.getElementById("try-again-btn");
        const certificateSection = document.getElementById("certificate-section");
        const certificateFeedbackEl = document.getElementById("certificate-feedback");
        const articleEl = document.querySelector("article");

        function switchLecture(index) {
            currentLecture = index;
            quizAnswers = {};
            fadeLecture(renderLecture);
        }

        function fadeLecture(callback) {
            articleEl.style.opacity = 0;
            setTimeout(() => {
                callback();
                articleEl.style.opacity = 1;
            }, 200);
        }

        function renderSidebar() {
            sidebar.innerHTML = lectures.map((lec, idx) => `<li class="p-2 rounded cursor-pointer ${idx === currentLecture ? 'bg-indigo-100 font-semibold' : 'hover:bg-indigo-50'}" onclick="switchLecture(${idx})">${lec.title}${completedLectures.has(idx) ? ' ✅' : ''}</li>`).join('');
        }

        function renderLecture() {
            const lec = lectures[currentLecture];
            lectureTitleEl.textContent = lec.title;
            videoEl.src = lec.video;
            notesEl.innerHTML = lec.notes.map(n => `<li>${n}</li>`).join('');
            if (lec.quiz) {
                quizSection.style.display = 'block';
                renderQuiz();
            } else {
                quizSection.style.display = 'none';
            }
            tryAgainBtn.style.display = 'none';
            quizFeedbackEl.textContent = '';
            renderSidebar();
            certificateSection.style.display = completedLectures.size === lectures.length ? 'block' : 'none';
        }

        function renderQuiz() {
            const quiz = lectures[currentLecture].quiz;
            quizQuestionsEl.style.opacity = 0;
            setTimeout(() => {
                quizQuestionsEl.innerHTML = quiz.map((q, i) => `
            <div class="mb-4">
                <p class="font-semibold">${i + 1}. ${q.question}</p>
                ${q.options.map((opt, j) => `<button class="w-full text-left px-4 py-2 my-1 rounded bg-gray-200 hover:bg-gray-300 transition-opacity" onclick="answerQuiz(${i},${j})">${opt}</button>`).join('')}
            </div>
        `).join('');
                quizQuestionsEl.style.opacity = 1;
            }, 150);
        }

        function answerQuiz(qIndex, optIndex) {
            const q = lectures[currentLecture].quiz[qIndex];
            const buttons = quizQuestionsEl.children[qIndex].querySelectorAll("button");

            // Mark correct/incorrect instantly
            buttons.forEach((btn, i) => {
                btn.disabled = true;
                btn.style.transition = "background-color 0.3s ease";
                if (i === q.correct) btn.classList.add('bg-green-400');  // correct
                else if (i === optIndex && optIndex !== q.correct) btn.classList.add('bg-red-400'); // wrong selection
            });

            quizAnswers[qIndex] = optIndex === q.correct;

            const answeredCount = Object.keys(quizAnswers).length;
            if (answeredCount === lectures[currentLecture].quiz.length) {
                const correctCount = Object.values(quizAnswers).filter(v => v).length;
                const percentage = Math.round((correctCount / answeredCount) * 100);

                // Fade in feedback
                quizFeedbackEl.style.opacity = 0;
                setTimeout(() => {
                    quizFeedbackEl.textContent = `You scored ${percentage}% correct`;
                    quizFeedbackEl.style.opacity = 1;
                }, 150);

                // Fade in Try Again button
                tryAgainBtn.style.display = 'inline-block';
                tryAgainBtn.style.opacity = 0;
                setTimeout(() => tryAgainBtn.style.opacity = 1, 150);
            }
        }


        function retryQuiz() {
            quizAnswers = {};
            quizQuestionsEl.style.opacity = 0;
            quizFeedbackEl.style.opacity = 0;
            tryAgainBtn.style.opacity = 0;
            setTimeout(() => {
                renderQuiz();
                quizFeedbackEl.textContent = '';
                tryAgainBtn.style.display = 'none';
            }, 150);
        }


        function prevLecture() { switchLecture(currentLecture - 1 < 0 ? lectures.length - 1 : currentLecture - 1); }
        function nextLecture() { switchLecture(currentLecture + 1 >= lectures.length ? 0 : currentLecture + 1); }

        function completeLecture() { completedLectures.add(currentLecture); renderSidebar(); certificateSection.style.display = completedLectures.size === lectures.length ? 'block' : 'none'; }

        function generateCertificate() {
            const name = prompt("Enter your name for the certificate:");
            if (!name) return;
            certificateFeedbackEl.textContent = `Certificate of Completion\n\n${name} has completed the UI/UX course.`;
        }

        renderLecture();
    </script>

</body>

</html>