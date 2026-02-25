-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 25, 2026 at 12:29 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `learnmate`
--

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `announcement_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `announcement_text` text NOT NULL,
  `posted_by` int(11) NOT NULL,
  `post_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `announcements`
--

INSERT INTO `announcements` (`announcement_id`, `class_id`, `announcement_text`, `posted_by`, `post_date`) VALUES
(1, 1, 'Welcome to the PHP Programming for Beginners course.', 1, '2026-01-09 12:11:24'),
(2, 1, 'Please complete the assignments before due dates.', 1, '2026-01-09 12:11:24'),
(3, 1, 'Quiz 1 will be available after Lesson 5.', 1, '2026-01-09 12:11:24'),
(4, 2, 'Welcome to the JavaScript Beginner Course.', 1, '2026-01-09 12:11:24'),
(5, 2, 'DOM Mini Project is mandatory for course completion.', 1, '2026-01-09 12:11:24'),
(6, 2, 'Final quiz will be available after all lessons.', 1, '2026-01-09 12:11:24'),
(7, 3, 'Welcome to the Tailwind CSS course!', 1, '2026-01-09 12:11:24'),
(8, 3, 'Complete the setup assignment before next lesson.', 1, '2026-01-09 12:11:24'),
(9, 3, 'Final quiz will be after all lessons completed.', 1, '2026-01-09 12:11:24'),
(10, 4, 'Welcome! Start with Lesson 1 and complete Typography Practice by the due date.', 1, '2026-01-09 12:11:24'),
(11, 4, 'Final Project: Build a responsive landing page. Submit before the deadline.', 1, '2026-01-09 12:11:24'),
(12, 5, 'Welcome to React 19 Complete Tutorial. Follow lessons in order and submit assignments on time.', 1, '2026-01-09 12:12:53'),
(13, 5, 'Hooks Quiz opens after the useEffect + data fetching lessons.', 1, '2026-01-09 12:12:53'),
(14, 5, 'Final Project is required to complete this course.', 1, '2026-01-09 12:12:53');

-- --------------------------------------------------------

--
-- Table structure for table `assignments`
--

CREATE TABLE `assignments` (
  `assignment_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `due_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `assignments`
--

INSERT INTO `assignments` (`assignment_id`, `class_id`, `title`, `description`, `due_date`) VALUES
(1, 1, 'PHP Variables Exercise', 'Create a PHP script using variables and echo output', '2026-01-06'),
(2, 1, 'Condition & Loop Task', 'Use if/else and loops to process numbers', '2026-01-09'),
(3, 1, 'Form Handling Project', 'Create a form using POST method', '2026-01-13'),
(4, 1, 'MySQL CRUD Task', 'Build a simple PHP CRUD application', '2026-01-18'),
(5, 2, 'JavaScript Variables Task', 'Create variables using let and const', '2026-02-04'),
(6, 2, 'Condition & Loop Practice', 'Use if and loops to solve problems', '2026-02-07'),
(7, 2, 'Array & Object Task', 'Manipulate arrays and objects', '2026-02-10'),
(8, 2, 'DOM Mini Project', 'Create a DOM-based interactive page', '2026-02-15'),
(9, 3, 'Tailwind Setup Exercise', 'Set up Tailwind project and build first page', '2026-03-03'),
(10, 3, 'Typography & Spacing Task', 'Practice text styles and spacing', '2026-03-06'),
(11, 3, 'Responsive Layout Assignment', 'Create responsive navigation', '2026-03-08'),
(12, 3, 'Final UI Component Project', 'Build a fully responsive layout', '2026-03-12'),
(13, 4, 'Typography Practice', 'Choose 2 font pairs and apply a type scale to a sample page', '2026-04-04'),
(14, 4, 'Color Palette Task', 'Create a palette (primary/secondary/neutral) and test contrast', '2026-04-06'),
(15, 4, 'Landing Page Wireframe', 'Design a simple wireframe with sections + spacing rules', '2026-04-08'),
(16, 4, 'Final Project: Landing Page', 'Build a complete responsive landing page (hero, features, CTA)', '2026-04-13'),
(17, 5, 'Components & Props Practice', 'Build a UI with 5 components and pass props correctly', '2026-05-08'),
(18, 5, 'State & Events Task', 'Create counter + form input with validation', '2026-05-15'),
(19, 5, 'Hooks & Fetching Task', 'Fetch and render API data with loading & error state', '2026-05-19'),
(20, 5, 'Routing Task', 'Create multi-page app using React Router (home, list, detail)', '2026-05-24'),
(21, 5, 'Final Project Submission', 'Mini project using context/reducer + routing', '2026-06-02');

-- --------------------------------------------------------

--
-- Table structure for table `assignment_submissions`
--

CREATE TABLE `assignment_submissions` (
  `submission_id` int(11) NOT NULL,
  `assignment_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `submission_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `grade` decimal(5,2) DEFAULT NULL,
  `feedback` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `assignment_submissions`
--

INSERT INTO `assignment_submissions` (`submission_id`, `assignment_id`, `user_id`, `submission_date`, `grade`, `feedback`) VALUES
(1, 12, 25, '2026-01-09 13:08:49', 90.00, 'File: /LearnMate/uploads/assignments/assign_25_12_1767964129.pdf\nTeacher feedback: Good'),
(2, 11, 25, '2026-01-09 13:09:03', 86.00, 'File: /LearnMate/uploads/assignments/assign_25_11_1767964143.pdf\nTeacher feedback: Good'),
(3, 10, 25, '2026-01-09 13:09:13', 88.00, 'File: /LearnMate/uploads/assignments/assign_25_10_1767964153.pdf\nTeacher feedback: Good'),
(4, 9, 25, '2026-01-09 13:09:25', 95.00, 'File: /LearnMate/uploads/assignments/assign_25_9_1767964165.pdf\nTeacher feedback: Good'),
(5, 16, 32, '2026-01-13 02:46:37', 80.00, 'File: /LearnMate/uploads/assignments/assign_32_16_1768272397.pdf'),
(6, 15, 32, '2026-01-13 02:46:48', 80.00, 'File: /LearnMate/uploads/assignments/assign_32_15_1768272408.pdf'),
(7, 13, 32, '2026-01-13 02:46:57', 80.00, 'File: /LearnMate/uploads/assignments/assign_32_13_1768272417.pdf'),
(8, 12, 32, '2026-01-13 13:47:48', 86.00, 'File: /LearnMate/uploads/assignments/assign_32_12_1768312068.pdf'),
(9, 9, 32, '2026-01-13 13:50:38', 82.00, 'Note: Done\nFile: /LearnMate/uploads/assignments/assign_32_9_1768312238.pdf'),
(10, 10, 32, '2026-01-13 13:50:49', 80.00, 'File: /LearnMate/uploads/assignments/assign_32_10_1768312249.pdf'),
(11, 11, 32, '2026-01-13 13:51:04', 90.00, 'File: /LearnMate/uploads/assignments/assign_32_11_1768312264.pdf\nTeacher feedback: Nice'),
(12, 16, 34, '2026-01-30 03:41:32', 78.00, 'File: /LearnMate/uploads/assignments/assign_34_16_1769744492.pdf'),
(13, 15, 34, '2026-01-30 03:41:42', 88.00, 'File: /LearnMate/uploads/assignments/assign_34_15_1769744502.pdf'),
(14, 14, 34, '2026-01-30 03:41:52', 80.00, 'File: /LearnMate/uploads/assignments/assign_34_14_1769744512.pdf'),
(15, 13, 34, '2026-01-30 03:42:06', 90.00, 'File: /LearnMate/uploads/assignments/assign_34_13_1769744526.pdf');

-- --------------------------------------------------------

--
-- Table structure for table `certificates`
--

CREATE TABLE `certificates` (
  `certificate_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `issue_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `certificate_url` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `certificates`
--

INSERT INTO `certificates` (`certificate_id`, `user_id`, `class_id`, `issue_date`, `certificate_url`) VALUES
(1, 25, 3, '2026-01-09 13:05:15', '/LearnMate/uploads/certificates/cert_25_3_1767963915.txt'),
(2, 32, 3, '2026-01-13 13:57:41', '/LearnMate/uploads/certificates/cert_32_3_1768312661.txt'),
(3, 34, 4, '2026-01-30 03:43:20', '/LearnMate/uploads/certificates/cert_34_4_1769744600.txt');

-- --------------------------------------------------------

--
-- Table structure for table `classes`
--

CREATE TABLE `classes` (
  `class_id` int(11) NOT NULL,
  `class_name` varchar(255) NOT NULL,
  `categories` varchar(50) NOT NULL,
  `year` int(11) NOT NULL,
  `main_teacher_id` int(11) NOT NULL,
  `class_img` varchar(255) DEFAULT NULL,
  `class_price` int(11) NOT NULL,
  `description` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `classes`
--

INSERT INTO `classes` (`class_id`, `class_name`, `categories`, `year`, `main_teacher_id`, `class_img`, `class_price`, `description`) VALUES
(1, 'PHP Programming for Beginners (Complete Course)', 'Backend', 2026, 4, 'https://i.ytimg.com/vi/m52ljs78S24/hqdefault.jpg', 30000, 'Complete PHP beginner course based on YouTube playlist. Covers PHP basics, syntax, logic, forms and MySQL integration.'),
(2, 'JavaScript Tutorial for Beginners (Full Course)', 'Frontend', 2026, 6, 'https://i.ytimg.com/vi/DKnn8TlJ4MA/hqdefault.jpg', 35000, 'Complete JavaScript beginner course based on YouTube playlist. Covers JS basics, logic, DOM, events and practical examples.'),
(3, 'Tailwind CSS Tutorial for Beginners', 'Frontend', 2026, 3, 'https://i.ytimg.com/vi/bxmDnn7lrnk/hqdefault.jpg', 25000, 'Complete Tailwind CSS beginner course based on YouTube playlist. Covers utility classes, layout, typography, and responsive design.'),
(4, 'Web Design for Beginners (Full Course)', 'Frontend', 2026, 1, 'https://i.ytimg.com/vi/j6Ule7GXaRs/hqdefault.jpg', 40000, 'Beginner web design full course: layout, typography, color, responsive design, and building a complete website.'),
(5, 'React 19 Complete Tutorial (Codevolution)', 'Frontend', 2026, 1, 'https://i.ytimg.com/vi/H6QAY_VqvUc/hqdefault.jpg', 60000, 'Complete React 19 tutorial playlist by Codevolution (31 lessons). Covers setup, components, JSX, props, state, hooks, forms, routing, context, reducer, and advanced patterns.');

-- --------------------------------------------------------

--
-- Table structure for table `contact`
--

CREATE TABLE `contact` (
  `contact_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `contact_name` varchar(255) NOT NULL,
  `contact_email` varchar(255) DEFAULT NULL,
  `contact_phone` varchar(20) DEFAULT NULL,
  `subject` enum('family','friend','colleague','emergency') NOT NULL,
  `message` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contact`
--

INSERT INTO `contact` (`contact_id`, `user_id`, `contact_name`, `contact_email`, `contact_phone`, `subject`, `message`) VALUES
(1, 7, 'Aung Aung', 'aung@example.com', '0912345678', 'family', 'Emergency contact'),
(2, 8, 'Su Su', 'susu@gmail.com', '0923456789', 'friend', 'Close friend'),
(3, 9, 'Kyaw Kyaw', 'kyaw@example.com', '0934567890', 'colleague', 'Office colleague'),
(4, 10, 'Hnin Ei', 'hninei@gmail.com', '0945678901', 'family', 'Sister contact'),
(5, 11, 'Min Min', 'minmin@example.com', '0956789012', 'friend', 'University friend'),
(6, 12, 'Ko Ko', NULL, '0967890123', 'emergency', 'Emergency only phone'),
(7, 13, 'May Zin', 'mayzin@gmail.com', '0978901234', 'colleague', 'Project partner'),
(8, 14, 'Thazin', 'thazin@example.com', NULL, 'friend', 'No phone number'),
(9, 15, 'Win Htut', 'winhtut@gmail.com', '0989012345', 'family', 'Father contact'),
(10, 16, 'Nanda', 'nanda@example.com', '0990123456', 'emergency', 'Primary emergency contact');

-- --------------------------------------------------------

--
-- Table structure for table `conversations`
--

CREATE TABLE `conversations` (
  `conversation_id` int(11) NOT NULL,
  `user1_id` int(11) NOT NULL,
  `user2_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `conversations`
--

INSERT INTO `conversations` (`conversation_id`, `user1_id`, `user2_id`, `created_at`) VALUES
(1, 2, 6, '2026-01-09 12:34:23'),
(2, 2, 7, '2026-01-09 12:34:23'),
(3, 2, 8, '2026-01-09 12:34:23'),
(4, 2, 9, '2026-01-09 12:34:23'),
(5, 2, 10, '2026-01-09 12:34:23'),
(6, 2, 11, '2026-01-09 12:34:23'),
(7, 2, 12, '2026-01-09 12:34:23'),
(8, 2, 13, '2026-01-09 12:34:23'),
(9, 2, 14, '2026-01-09 12:34:23'),
(10, 2, 15, '2026-01-09 12:34:23'),
(11, 2, 16, '2026-01-09 12:34:23'),
(12, 2, 17, '2026-01-09 12:34:23'),
(13, 2, 18, '2026-01-09 12:34:23'),
(14, 2, 19, '2026-01-09 12:34:23'),
(15, 2, 20, '2026-01-09 12:34:23'),
(16, 2, 21, '2026-01-09 12:34:23'),
(17, 2, 22, '2026-01-09 12:34:23'),
(18, 2, 23, '2026-01-09 12:34:23'),
(19, 2, 24, '2026-01-09 12:34:23'),
(20, 2, 25, '2026-01-09 12:34:23'),
(21, 2, 26, '2026-01-09 12:34:23'),
(22, 2, 27, '2026-01-09 12:34:23'),
(23, 2, 28, '2026-01-09 12:34:23'),
(24, 2, 29, '2026-01-09 12:34:23'),
(25, 2, 30, '2026-01-09 12:34:23'),
(26, 3, 25, '2026-01-09 12:58:55'),
(27, 1, 32, '2026-01-13 02:56:27'),
(28, 34, 1, '2026-01-30 03:43:46');

-- --------------------------------------------------------

--
-- Table structure for table `enrollments`
--

CREATE TABLE `enrollments` (
  `enrollment_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `enrollment_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `transaction_screenshot` varchar(255) NOT NULL,
  `transaction_status` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `enrollments`
--

INSERT INTO `enrollments` (`enrollment_id`, `user_id`, `class_id`, `enrollment_date`, `transaction_screenshot`, `transaction_status`) VALUES
(1, 6, 1, '2026-01-09 12:32:22', 'uploads/tx/u6_c1.png', 'Approved'),
(2, 7, 1, '2026-01-09 12:32:22', 'uploads/tx/u7_c1.png', 'Approved'),
(3, 8, 1, '2026-01-09 12:32:22', 'uploads/tx/u8_c1.png', 'Approved'),
(4, 11, 1, '2026-01-09 12:32:22', 'uploads/tx/u11_c1.png', 'Approved'),
(5, 12, 1, '2026-01-09 12:32:22', 'uploads/tx/u12_c1.png', 'Approved'),
(6, 13, 1, '2026-01-09 12:32:22', 'uploads/tx/u13_c1.png', 'Approved'),
(7, 14, 1, '2026-01-09 12:32:22', 'uploads/tx/u14_c1.png', 'Approved'),
(8, 6, 2, '2026-01-09 12:32:22', 'uploads/tx/u6_c2.png', 'Approved'),
(9, 7, 2, '2026-01-09 12:32:22', 'uploads/tx/u7_c2.png', 'Approved'),
(10, 8, 2, '2026-01-09 12:32:22', 'uploads/tx/u8_c2.png', 'Approved'),
(11, 9, 2, '2026-01-09 12:32:22', 'uploads/tx/u9_c2.png', 'Approved'),
(12, 10, 2, '2026-01-09 12:32:22', 'uploads/tx/u10_c2.png', 'Approved'),
(13, 11, 2, '2026-01-09 12:32:22', 'uploads/tx/u11_c2.png', 'Approved'),
(14, 19, 2, '2026-01-09 12:32:22', 'uploads/tx/u19_c2.png', 'Approved'),
(15, 27, 2, '2026-01-09 12:32:22', 'uploads/tx/u27_c2.png', 'Approved'),
(16, 28, 2, '2026-01-09 12:32:22', 'uploads/tx/u28_c2.png', 'Approved'),
(17, 29, 2, '2026-01-09 12:32:22', 'uploads/tx/u29_c2.png', 'Approved'),
(18, 30, 2, '2026-01-09 12:32:22', 'uploads/tx/u30_c2.png', 'Approved'),
(19, 15, 3, '2026-01-09 12:32:22', 'uploads/tx/u15_c3.png', 'Approved'),
(20, 16, 3, '2026-01-09 12:32:22', 'uploads/tx/u16_c3.png', 'Approved'),
(21, 17, 3, '2026-01-09 12:32:22', 'uploads/tx/u17_c3.png', 'Approved'),
(22, 18, 3, '2026-01-09 12:32:22', 'uploads/tx/u18_c3.png', 'Approved'),
(23, 19, 3, '2026-01-09 12:32:22', 'uploads/tx/u19_c3.png', 'Approved'),
(24, 20, 3, '2026-01-09 12:32:22', 'uploads/tx/u20_c3.png', 'Approved'),
(25, 21, 3, '2026-01-09 12:32:22', 'uploads/tx/u21_c3.png', 'Approved'),
(26, 22, 3, '2026-01-09 12:32:22', 'uploads/tx/u22_c3.png', 'Approved'),
(27, 23, 3, '2026-01-09 12:32:22', 'uploads/tx/u23_c3.png', 'Approved'),
(28, 24, 3, '2026-01-09 12:32:22', 'uploads/tx/u24_c3.png', 'Approved'),
(29, 25, 3, '2026-01-09 12:32:22', 'uploads/tx/u25_c3.png', 'Approved'),
(30, 26, 3, '2026-01-09 12:32:22', 'uploads/tx/u26_c3.png', 'Approved'),
(31, 27, 3, '2026-01-09 12:32:22', 'uploads/tx/u27_c3.png', 'Approved'),
(32, 28, 3, '2026-01-09 12:32:22', 'uploads/tx/u28_c3.png', 'Approved'),
(33, 29, 3, '2026-01-09 12:32:22', 'uploads/tx/u29_c3.png', 'Approved'),
(34, 30, 3, '2026-01-09 12:32:22', 'uploads/tx/u30_c3.png', 'Approved'),
(35, 20, 4, '2026-01-09 12:32:22', 'uploads/tx/u20_c4.png', 'Approved'),
(36, 21, 4, '2026-01-09 12:32:22', 'uploads/tx/u21_c4.png', 'Approved'),
(37, 22, 4, '2026-01-09 12:32:22', 'uploads/tx/u22_c4.png', 'Approved'),
(38, 23, 4, '2026-01-09 12:32:22', 'uploads/tx/u23_c4.png', 'Approved'),
(39, 24, 4, '2026-01-09 12:32:22', 'uploads/tx/u24_c4.png', 'Approved'),
(40, 25, 4, '2026-01-09 12:32:22', 'uploads/tx/u25_c4.png', 'Approved'),
(41, 26, 4, '2026-01-09 12:32:22', 'uploads/tx/u26_c4.png', 'Approved'),
(42, 27, 4, '2026-01-09 12:32:22', 'uploads/tx/u27_c4.png', 'Approved'),
(43, 28, 4, '2026-01-09 12:32:22', 'uploads/tx/u28_c4.png', 'Approved'),
(44, 29, 4, '2026-01-09 12:32:22', 'uploads/tx/u29_c4.png', 'Approved'),
(45, 30, 4, '2026-01-09 12:32:22', 'uploads/tx/u30_c4.png', 'Approved'),
(46, 6, 5, '2026-01-09 12:32:22', 'uploads/tx/u6_c5.png', 'Approved'),
(47, 7, 5, '2026-01-09 12:32:22', 'uploads/tx/u7_c5.png', 'Approved'),
(48, 8, 5, '2026-01-09 12:32:22', 'uploads/tx/u8_c5.png', 'Approved'),
(49, 9, 5, '2026-01-09 12:32:22', 'uploads/tx/u9_c5.png', 'Approved'),
(50, 10, 5, '2026-01-09 12:32:22', 'uploads/tx/u10_c5.png', 'Approved'),
(51, 11, 5, '2026-01-09 12:32:22', 'uploads/tx/u11_c5.png', 'Approved'),
(52, 30, 5, '2026-01-09 12:32:22', 'uploads/tx/u30_c5.png', 'Approved'),
(53, 32, 4, '2026-01-13 02:44:43', '/LearnMate/uploads/transactions/txn_32_4_1768272283.png', 'Approved'),
(54, 32, 3, '2026-01-13 13:43:25', '/LearnMate/uploads/transactions/txn_32_3_1768311805.png', 'Approved'),
(55, 32, 1, '2026-01-14 02:57:03', '/LearnMate/uploads/transactions/txn_32_1_1768359423.png', 'approved'),
(56, 34, 4, '2026-01-30 03:35:21', '/LearnMate/uploads/transactions/txn_34_4_1769744121.jpg', 'approved');

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `feedback_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `rating` decimal(2,1) NOT NULL CHECK (`rating` between 1 and 5),
  `comment` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `learning_materials`
--

CREATE TABLE `learning_materials` (
  `material_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `material_type` enum('pdf','video','note') NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `file_url` varchar(255) NOT NULL,
  `uploaded_by` int(11) NOT NULL,
  `upload_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `learning_materials`
--

INSERT INTO `learning_materials` (`material_id`, `class_id`, `title`, `material_type`, `description`, `file_url`, `uploaded_by`, `upload_date`) VALUES
(1, 1, 'PHP Course Notes', 'pdf', 'Complete PHP beginner notes', 'https://example.com/php-course-notes.pdf', 1, '2026-01-09 12:11:24'),
(2, 1, 'PHP Full Playlist', 'video', 'Official YouTube playlist for the course', 'https://www.youtube.com/watch?v=m52ljs78S24', 1, '2026-01-09 12:11:24'),
(3, 1, 'PHP Cheat Sheet', 'note', 'Quick reference for PHP syntax', 'https://example.com/php-cheatsheet.txt', 1, '2026-01-09 12:11:24'),
(4, 2, 'JavaScript Course Notes', 'pdf', 'Complete JavaScript beginner notes', 'https://example.com/javascript-course-notes.pdf', 1, '2026-01-09 12:11:24'),
(5, 2, 'JavaScript Full Playlist', 'video', 'Official YouTube playlist for the course', 'https://www.youtube.com/watch?v=DKnn8TlJ4MA', 1, '2026-01-09 12:11:24'),
(6, 2, 'JavaScript Cheat Sheet', 'note', 'Quick reference for JavaScript syntax', 'https://example.com/javascript-cheatsheet.txt', 1, '2026-01-09 12:11:24'),
(7, 3, 'Tailwind CSS Notes', 'pdf', 'Compiled Tailwind CSS reference notes', 'https://example.com/tailwind-notes.pdf', 1, '2026-01-09 12:11:24'),
(8, 3, 'Tailwind Full Playlist', 'video', 'Official YouTube playlist for Tailwind tutorial', 'https://www.youtube.com/watch?v=bxmDnn7lrnk', 1, '2026-01-09 12:11:24'),
(9, 3, 'Tailwind Cheatsheet', 'note', 'Quick utility class reference', 'https://example.com/tailwind-cheatsheet.txt', 1, '2026-01-09 12:11:24'),
(10, 4, 'Web Design Course Video', 'video', 'Full course video (YouTube)', 'https://www.youtube.com/watch?v=j6Ule7GXaRs', 1, '2026-01-09 12:11:24'),
(11, 4, 'Typography Checklist', 'pdf', 'Basic typography checklist for web pages', 'https://example.com/webdesign-typography-checklist.pdf', 1, '2026-01-09 12:11:24'),
(12, 4, 'Color & Contrast Guide', 'pdf', 'Practical guide for color palettes and contrast', 'https://example.com/webdesign-color-contrast-guide.pdf', 1, '2026-01-09 12:11:24'),
(13, 4, 'Landing Page Wireframe Template', 'note', 'Simple wireframe template structure', 'https://example.com/landing-wireframe-template.txt', 1, '2026-01-09 12:11:24'),
(14, 5, 'React 19 Playlist', 'video', 'Official playlist for the course', 'https://www.youtube.com/playlist?list=PLC3y8-rFHvwg9D7EOSEBabuutIdKZN5V3', 1, '2026-01-09 12:12:53'),
(15, 5, 'React Hooks Notes', 'pdf', 'Notes for useState, useEffect, useReducer and custom hooks', 'https://example.com/react-hooks-notes.pdf', 1, '2026-01-09 12:12:53'),
(16, 5, 'React Router Quick Guide', 'pdf', 'Simple routing guide for projects', 'https://example.com/react-router-quick-guide.pdf', 1, '2026-01-09 12:12:53'),
(17, 5, 'React Patterns Cheatsheet', 'note', 'Best practices and patterns summary', 'https://example.com/react-patterns-cheatsheet.txt', 1, '2026-01-09 12:12:53');

-- --------------------------------------------------------

--
-- Table structure for table `lessons`
--

CREATE TABLE `lessons` (
  `lesson_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `lesson_title` varchar(255) NOT NULL,
  `lesson_description` text DEFAULT NULL,
  `lesson_date` date NOT NULL,
  `youtube_link` varchar(255) DEFAULT NULL,
  `pdf_url` varchar(255) DEFAULT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `lessons`
--

INSERT INTO `lessons` (`lesson_id`, `class_id`, `lesson_title`, `lesson_description`, `lesson_date`, `youtube_link`, `pdf_url`, `image_url`, `created_by`, `created_at`) VALUES
(1, 1, 'Introduction to PHP', 'What PHP is and how it works', '2026-01-01', 'https://www.youtube.com/watch?v=m52ljs78S24', NULL, 'https://i.ytimg.com/vi/m52ljs78S24/hqdefault.jpg', 1, '2026-01-09 12:11:24'),
(2, 1, 'Installing XAMPP & PHP', 'Setting up PHP development environment', '2026-01-02', 'https://www.youtube.com/watch?v=m52ljs78S24', NULL, NULL, 1, '2026-01-09 12:11:24'),
(3, 1, 'PHP Syntax Basics', 'Understanding PHP tags and syntax rules', '2026-01-03', 'https://www.youtube.com/watch?v=m52ljs78S24', NULL, NULL, 1, '2026-01-09 12:11:24'),
(4, 1, 'Variables in PHP', 'Declaring and using variables', '2026-01-04', 'https://www.youtube.com/watch?v=m52ljs78S24', NULL, NULL, 1, '2026-01-09 12:11:24'),
(5, 1, 'Data Types', 'Strings, integers, floats and booleans', '2026-01-05', 'https://www.youtube.com/watch?v=m52ljs78S24', NULL, NULL, 1, '2026-01-09 12:11:24'),
(6, 1, 'Operators', 'Arithmetic, comparison and logical operators', '2026-01-06', 'https://www.youtube.com/watch?v=m52ljs78S24', NULL, NULL, 1, '2026-01-09 12:11:24'),
(7, 1, 'Conditional Statements', 'if, else, elseif and switch', '2026-01-07', 'https://www.youtube.com/watch?v=m52ljs78S24', NULL, NULL, 1, '2026-01-09 12:11:24'),
(8, 1, 'Loops', 'for, while, do while and foreach', '2026-01-08', 'https://www.youtube.com/watch?v=m52ljs78S24', NULL, NULL, 1, '2026-01-09 12:11:24'),
(9, 1, 'Functions', 'Creating reusable functions', '2026-01-09', 'https://www.youtube.com/watch?v=m52ljs78S24', NULL, NULL, 1, '2026-01-09 12:11:24'),
(10, 1, 'Forms Handling', 'GET and POST methods', '2026-01-10', 'https://www.youtube.com/watch?v=m52ljs78S24', NULL, NULL, 1, '2026-01-09 12:11:24'),
(11, 1, 'PHP & MySQL Introduction', 'Connecting PHP to database', '2026-01-11', 'https://www.youtube.com/watch?v=m52ljs78S24', NULL, NULL, 1, '2026-01-09 12:11:24'),
(12, 1, 'CRUD Operations', 'Insert, Read, Update and Delete data', '2026-01-12', 'https://www.youtube.com/watch?v=m52ljs78S24', NULL, NULL, 1, '2026-01-09 12:11:24'),
(13, 2, 'JavaScript Introduction', 'What JavaScript is and how it works', '2026-02-01', 'https://www.youtube.com/watch?v=DKnn8TlJ4MA', NULL, 'https://i.ytimg.com/vi/DKnn8TlJ4MA/hqdefault.jpg', 1, '2026-01-09 12:11:24'),
(14, 2, 'JavaScript Setup', 'How to run JavaScript in browser', '2026-02-02', 'https://www.youtube.com/watch?v=DKnn8TlJ4MA', NULL, NULL, 1, '2026-01-09 12:11:24'),
(15, 2, 'Variables in JavaScript', 'var, let and const explained', '2026-02-03', 'https://www.youtube.com/watch?v=DKnn8TlJ4MA', NULL, NULL, 1, '2026-01-09 12:11:24'),
(16, 2, 'Data Types', 'Strings, numbers, booleans and null', '2026-02-04', 'https://www.youtube.com/watch?v=DKnn8TlJ4MA', NULL, NULL, 1, '2026-01-09 12:11:24'),
(17, 2, 'Operators', 'Arithmetic and comparison operators', '2026-02-05', 'https://www.youtube.com/watch?v=DKnn8TlJ4MA', NULL, NULL, 1, '2026-01-09 12:11:24'),
(18, 2, 'Conditional Statements', 'if, else and switch', '2026-02-06', 'https://www.youtube.com/watch?v=DKnn8TlJ4MA', NULL, NULL, 1, '2026-01-09 12:11:24'),
(19, 2, 'Loops', 'for, while and forEach loops', '2026-02-07', 'https://www.youtube.com/watch?v=DKnn8TlJ4MA', NULL, NULL, 1, '2026-01-09 12:11:24'),
(20, 2, 'Functions', 'Function declaration and arrow functions', '2026-02-08', 'https://www.youtube.com/watch?v=DKnn8TlJ4MA', NULL, NULL, 1, '2026-01-09 12:11:24'),
(21, 2, 'Arrays', 'Working with arrays', '2026-02-09', 'https://www.youtube.com/watch?v=DKnn8TlJ4MA', NULL, NULL, 1, '2026-01-09 12:11:24'),
(22, 2, 'Objects', 'JavaScript objects and properties', '2026-02-10', 'https://www.youtube.com/watch?v=DKnn8TlJ4MA', NULL, NULL, 1, '2026-01-09 12:11:24'),
(23, 2, 'DOM Introduction', 'What is DOM and how to use it', '2026-02-11', 'https://www.youtube.com/watch?v=DKnn8TlJ4MA', NULL, NULL, 1, '2026-01-09 12:11:24'),
(24, 2, 'DOM Events', 'Handling click and input events', '2026-02-12', 'https://www.youtube.com/watch?v=DKnn8TlJ4MA', NULL, NULL, 1, '2026-01-09 12:11:24'),
(25, 2, 'Mini Project', 'Build a simple interactive web app', '2026-02-13', 'https://www.youtube.com/watch?v=DKnn8TlJ4MA', NULL, NULL, 1, '2026-01-09 12:11:24'),
(26, 3, 'Introduction to Tailwind CSS', 'What Tailwind CSS is and how it works', '2026-03-01', 'https://www.youtube.com/watch?v=bxmDnn7lrnk', NULL, 'https://i.ytimg.com/vi/bxmDnn7lrnk/hqdefault.jpg', 1, '2026-01-09 12:11:24'),
(27, 3, 'Setup & Installation', 'Installing Tailwind CSS with npm & frameworks', '2026-03-02', 'https://www.youtube.com/watch?v=bxmDnn7lrnk', NULL, NULL, 1, '2026-01-09 12:11:24'),
(28, 3, 'Tailwind Utility Classes', 'Using core utilities', '2026-03-03', 'https://www.youtube.com/watch?v=bxmDnn7lrnk', NULL, NULL, 1, '2026-01-09 12:11:24'),
(29, 3, 'Typography', 'Text styling and font utilities', '2026-03-04', 'https://www.youtube.com/watch?v=bxmDnn7lrnk', NULL, NULL, 1, '2026-01-09 12:11:24'),
(30, 3, 'Spacing', 'Margin, padding, and spacing utilities', '2026-03-05', 'https://www.youtube.com/watch?v=bxmDnn7lrnk', NULL, NULL, 1, '2026-01-09 12:11:24'),
(31, 3, 'Flexbox & Grid', 'Layouts using Flex and Grid', '2026-03-06', 'https://www.youtube.com/watch?v=bxmDnn7lrnk', NULL, NULL, 1, '2026-01-09 12:11:24'),
(32, 3, 'Responsive Design', 'Breakpoints and responsive utilities', '2026-03-07', 'https://www.youtube.com/watch?v=bxmDnn7lrnk', NULL, NULL, 1, '2026-01-09 12:11:24'),
(33, 3, 'Components', 'Building reusable UI components', '2026-03-08', 'https://www.youtube.com/watch?v=bxmDnn7lrnk', NULL, NULL, 1, '2026-01-09 12:11:24'),
(34, 3, 'Project Setup', 'Creating a Tailwind project from scratch', '2026-03-09', 'https://www.youtube.com/watch?v=bxmDnn7lrnk', NULL, NULL, 1, '2026-01-09 12:11:24'),
(35, 3, 'Final Project Build', 'Putting it all together', '2026-03-10', 'https://www.youtube.com/watch?v=bxmDnn7lrnk', NULL, NULL, 1, '2026-01-09 12:11:24'),
(36, 4, 'Course Overview', 'What you will build and learn in this web design course', '2026-04-01', 'https://www.youtube.com/watch?v=j6Ule7GXaRs', NULL, 'https://i.ytimg.com/vi/j6Ule7GXaRs/hqdefault.jpg', 1, '2026-01-09 12:11:24'),
(37, 4, 'Design Fundamentals', 'Principles: hierarchy, contrast, alignment, whitespace', '2026-04-02', 'https://www.youtube.com/watch?v=j6Ule7GXaRs', NULL, NULL, 1, '2026-01-09 12:11:24'),
(38, 4, 'Typography Basics', 'Font pairing, scale, readability, line-height', '2026-04-03', 'https://www.youtube.com/watch?v=j6Ule7GXaRs', NULL, NULL, 1, '2026-01-09 12:11:24'),
(39, 4, 'Color Basics', 'Color theory, palettes, accessibility contrast', '2026-04-04', 'https://www.youtube.com/watch?v=j6Ule7GXaRs', NULL, NULL, 1, '2026-01-09 12:11:24'),
(40, 4, 'Layout Systems', 'Grids, containers, spacing systems, sections', '2026-04-05', 'https://www.youtube.com/watch?v=j6Ule7GXaRs', NULL, NULL, 1, '2026-01-09 12:11:24'),
(41, 4, 'Responsive Design', 'Breakpoints, mobile-first thinking, fluid layouts', '2026-04-06', 'https://www.youtube.com/watch?v=j6Ule7GXaRs', NULL, NULL, 1, '2026-01-09 12:11:24'),
(42, 4, 'UI Components', 'Buttons, cards, navbars, forms and consistency', '2026-04-07', 'https://www.youtube.com/watch?v=j6Ule7GXaRs', NULL, NULL, 1, '2026-01-09 12:11:24'),
(43, 4, 'Landing Page Structure', 'Hero, features, social proof, CTA sections', '2026-04-08', 'https://www.youtube.com/watch?v=j6Ule7GXaRs', NULL, NULL, 1, '2026-01-09 12:11:24'),
(44, 4, 'Content & Copy', 'Writing simple effective headings and CTA copy', '2026-04-09', 'https://www.youtube.com/watch?v=j6Ule7GXaRs', NULL, NULL, 1, '2026-01-09 12:11:24'),
(45, 4, 'Portfolio & Case Study', 'How to present work and explain decisions', '2026-04-10', 'https://www.youtube.com/watch?v=j6Ule7GXaRs', NULL, NULL, 1, '2026-01-09 12:11:24'),
(46, 4, 'Publish & Next Steps', 'Deploy, iterate, and improve with feedback', '2026-04-11', 'https://www.youtube.com/watch?v=j6Ule7GXaRs', NULL, NULL, 1, '2026-01-09 12:11:24'),
(47, 5, 'React 19 - Introduction', 'Course overview & what’s new in React 19', '2026-05-01', 'https://www.youtube.com/watch?v=H6QAY_VqvUc', NULL, 'https://i.ytimg.com/vi/H6QAY_VqvUc/hqdefault.jpg', 1, '2026-01-09 12:12:52'),
(48, 5, 'Your First React App', 'Create and run your first React app', '2026-05-02', 'https://www.youtube.com/playlist?list=PLC3y8-rFHvwg9D7EOSEBabuutIdKZN5V3', NULL, NULL, 1, '2026-01-09 12:12:52'),
(49, 5, 'Project Structure', 'Understand folders, files and build pipeline', '2026-05-03', 'https://www.youtube.com/playlist?list=PLC3y8-rFHvwg9D7EOSEBabuutIdKZN5V3', NULL, NULL, 1, '2026-01-09 12:12:52'),
(50, 5, 'JSX Basics', 'JSX syntax and rendering elements', '2026-05-04', 'https://www.youtube.com/playlist?list=PLC3y8-rFHvwg9D7EOSEBabuutIdKZN5V3', NULL, NULL, 1, '2026-01-09 12:12:52'),
(51, 5, 'Components', 'Create reusable components', '2026-05-05', 'https://www.youtube.com/playlist?list=PLC3y8-rFHvwg9D7EOSEBabuutIdKZN5V3', NULL, NULL, 1, '2026-01-09 12:12:52'),
(52, 5, 'Props - Basics', 'Pass data from parent to child', '2026-05-06', 'https://www.youtube.com/playlist?list=PLC3y8-rFHvwg9D7EOSEBabuutIdKZN5V3', NULL, NULL, 1, '2026-01-09 12:12:52'),
(53, 5, 'Props - Children', 'Use props.children and composition', '2026-05-07', 'https://www.youtube.com/playlist?list=PLC3y8-rFHvwg9D7EOSEBabuutIdKZN5V3', NULL, NULL, 1, '2026-01-09 12:12:52'),
(54, 5, 'State - Introduction', 'Component state and re-rendering', '2026-05-08', 'https://www.youtube.com/playlist?list=PLC3y8-rFHvwg9D7EOSEBabuutIdKZN5V3', NULL, NULL, 1, '2026-01-09 12:12:52'),
(55, 5, 'useState Hook', 'Update state correctly and avoid pitfalls', '2026-05-09', 'https://www.youtube.com/playlist?list=PLC3y8-rFHvwg9D7EOSEBabuutIdKZN5V3', NULL, NULL, 1, '2026-01-09 12:12:52'),
(56, 5, 'Event Handling', 'Handle clicks, inputs and events', '2026-05-10', 'https://www.youtube.com/playlist?list=PLC3y8-rFHvwg9D7EOSEBabuutIdKZN5V3', NULL, NULL, 1, '2026-01-09 12:12:52'),
(57, 5, 'Conditional Rendering', 'Render UI based on conditions', '2026-05-11', 'https://www.youtube.com/playlist?list=PLC3y8-rFHvwg9D7EOSEBabuutIdKZN5V3', NULL, NULL, 1, '2026-01-09 12:12:52'),
(58, 5, 'Rendering Lists', 'Map arrays to UI lists', '2026-05-12', 'https://www.youtube.com/playlist?list=PLC3y8-rFHvwg9D7EOSEBabuutIdKZN5V3', NULL, NULL, 1, '2026-01-09 12:12:52'),
(59, 5, 'Keys in Lists', 'Use keys correctly, avoid index pitfalls', '2026-05-13', 'https://www.youtube.com/playlist?list=PLC3y8-rFHvwg9D7EOSEBabuutIdKZN5V3', NULL, NULL, 1, '2026-01-09 12:12:52'),
(60, 5, 'Forms - Controlled Inputs', 'Build controlled form inputs', '2026-05-14', 'https://www.youtube.com/playlist?list=PLC3y8-rFHvwg9D7EOSEBabuutIdKZN5V3', NULL, NULL, 1, '2026-01-09 12:12:52'),
(61, 5, 'Forms - Validation', 'Basic validation patterns', '2026-05-15', 'https://www.youtube.com/playlist?list=PLC3y8-rFHvwg9D7EOSEBabuutIdKZN5V3', NULL, NULL, 1, '2026-01-09 12:12:52'),
(62, 5, 'useEffect Hook', 'Side effects, deps array, cleanup', '2026-05-16', 'https://www.youtube.com/playlist?list=PLC3y8-rFHvwg9D7EOSEBabuutIdKZN5V3', NULL, NULL, 1, '2026-01-09 12:12:52'),
(63, 5, 'Data Fetching', 'Fetch API data and handle loading/error', '2026-05-17', 'https://www.youtube.com/playlist?list=PLC3y8-rFHvwg9D7EOSEBabuutIdKZN5V3', NULL, NULL, 1, '2026-01-09 12:12:52'),
(64, 5, 'Component Lifecycle Thinking', 'Lifecycle concepts via hooks', '2026-05-18', 'https://www.youtube.com/playlist?list=PLC3y8-rFHvwg9D7EOSEBabuutIdKZN5V3', NULL, NULL, 1, '2026-01-09 12:12:52'),
(65, 5, 'React Router - Setup', 'Pages, routes, navigation', '2026-05-19', 'https://www.youtube.com/playlist?list=PLC3y8-rFHvwg9D7EOSEBabuutIdKZN5V3', NULL, NULL, 1, '2026-01-09 12:12:52'),
(66, 5, 'React Router - Params', 'Dynamic routes and URL params', '2026-05-20', 'https://www.youtube.com/playlist?list=PLC3y8-rFHvwg9D7EOSEBabuutIdKZN5V3', NULL, NULL, 1, '2026-01-09 12:12:52'),
(67, 5, 'Context API - Basics', 'Prop drilling solution with context', '2026-05-21', 'https://www.youtube.com/playlist?list=PLC3y8-rFHvwg9D7EOSEBabuutIdKZN5V3', NULL, NULL, 1, '2026-01-09 12:12:52'),
(68, 5, 'Context API - Practical', 'Global state for theme/auth/cart', '2026-05-22', 'https://www.youtube.com/playlist?list=PLC3y8-rFHvwg9D7EOSEBabuutIdKZN5V3', NULL, NULL, 1, '2026-01-09 12:12:52'),
(69, 5, 'useReducer - Introduction', 'Reducer pattern for complex state', '2026-05-23', 'https://www.youtube.com/playlist?list=PLC3y8-rFHvwg9D7EOSEBabuutIdKZN5V3', NULL, NULL, 1, '2026-01-09 12:12:52'),
(70, 5, 'useReducer - Advanced', 'Complex state & action objects', '2026-05-24', 'https://www.youtube.com/playlist?list=PLC3y8-rFHvwg9D7EOSEBabuutIdKZN5V3', NULL, NULL, 1, '2026-01-09 12:12:52'),
(71, 5, 'Performance - React.memo', 'Prevent unnecessary re-renders', '2026-05-25', 'https://www.youtube.com/playlist?list=PLC3y8-rFHvwg9D7EOSEBabuutIdKZN5V3', NULL, NULL, 1, '2026-01-09 12:12:52'),
(72, 5, 'useCallback Hook', 'Memoize callbacks for performance', '2026-05-26', 'https://www.youtube.com/playlist?list=PLC3y8-rFHvwg9D7EOSEBabuutIdKZN5V3', NULL, NULL, 1, '2026-01-09 12:12:52'),
(73, 5, 'useMemo Hook', 'Memoize expensive computations', '2026-05-27', 'https://www.youtube.com/playlist?list=PLC3y8-rFHvwg9D7EOSEBabuutIdKZN5V3', NULL, NULL, 1, '2026-01-09 12:12:52'),
(74, 5, 'Refs - useRef', 'Access DOM elements & mutable values', '2026-05-28', 'https://www.youtube.com/playlist?list=PLC3y8-rFHvwg9D7EOSEBabuutIdKZN5V3', NULL, NULL, 1, '2026-01-09 12:12:52'),
(75, 5, 'Custom Hooks', 'Extract reusable logic into hooks', '2026-05-29', 'https://www.youtube.com/playlist?list=PLC3y8-rFHvwg9D7EOSEBabuutIdKZN5V3', NULL, NULL, 1, '2026-01-09 12:12:52'),
(76, 5, 'React 19 Patterns', 'Best practices + project architecture tips', '2026-05-30', 'https://www.youtube.com/playlist?list=PLC3y8-rFHvwg9D7EOSEBabuutIdKZN5V3', NULL, NULL, 1, '2026-01-09 12:12:52'),
(77, 5, 'Final Project', 'Build a small React app using learned concepts', '2026-05-31', 'https://www.youtube.com/playlist?list=PLC3y8-rFHvwg9D7EOSEBabuutIdKZN5V3', NULL, NULL, 1, '2026-01-09 12:12:52');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `message_id` int(11) NOT NULL,
  `conversation_id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `message_text` text NOT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`message_id`, `conversation_id`, `sender_id`, `message_text`, `sent_at`) VALUES
(1, 1, 2, 'Hi! Welcome to the course. Which class are you focusing on first?', '2026-01-09 12:34:23'),
(2, 1, 6, 'Thanks teacher! I will start with PHP class (Class 1).', '2026-01-09 12:34:23'),
(3, 1, 2, 'Great. Finish Lessons 1-3 and do Assignment 1 before the due date.', '2026-01-09 12:34:23'),
(4, 1, 6, 'Okay teacher. If I get errors, can I ask here?', '2026-01-09 12:34:23'),
(5, 2, 2, 'Hello! What topic do you want help with today?', '2026-01-09 12:34:23'),
(6, 2, 7, 'I want to learn JavaScript basics and DOM.', '2026-01-09 12:34:23'),
(7, 2, 2, 'Start with Lessons 1-6 in JS class and practice variables + loops.', '2026-01-09 12:34:23'),
(8, 2, 7, 'Got it. I will submit the DOM assignment after learning events.', '2026-01-09 12:34:23'),
(9, 3, 2, 'Welcome! Which class do you like most so far?', '2026-01-09 12:34:23'),
(10, 3, 8, 'Tailwind class is interesting. Utilities are new to me.', '2026-01-09 12:34:23'),
(11, 3, 2, 'Practice spacing, flex and responsive breakpoints. Build a navbar.', '2026-01-09 12:34:23'),
(12, 3, 8, 'Thanks! I will build a responsive hero section too.', '2026-01-09 12:34:23'),
(13, 4, 2, 'Hi! Any issue with your assignments?', '2026-01-09 12:34:23'),
(14, 4, 9, 'I am stuck with PHP form POST handling.', '2026-01-09 12:34:23'),
(15, 4, 2, 'Use name attributes in inputs and read with $_POST. Validate empty fields.', '2026-01-09 12:34:23'),
(16, 4, 9, 'Okay teacher. I will try and update you.', '2026-01-09 12:34:23'),
(17, 5, 2, 'Hello! Which project are you working on?', '2026-01-09 12:34:23'),
(18, 5, 10, 'I am building a small CRUD app with PHP and MySQL.', '2026-01-09 12:34:23'),
(19, 5, 2, 'Nice. Make sure to use prepared statements to avoid SQL injection.', '2026-01-09 12:34:23'),
(20, 5, 10, 'Understood. I will use PDO prepared statements.', '2026-01-09 12:34:23'),
(21, 26, 3, 'Hello, Aye Aye', '2026-01-09 12:58:55'),
(22, 26, 25, 'Hi, Teacher', '2026-01-09 13:01:15'),
(23, 27, 1, 'Hello,Zar Ni', '2026-01-13 02:56:27'),
(24, 27, 32, 'hello, Teacher', '2026-01-13 02:56:51'),
(25, 28, 34, 'hello', '2026-01-30 03:43:46'),
(26, 28, 1, 'hello', '2026-01-30 03:44:29');

-- --------------------------------------------------------

--
-- Table structure for table `message_recipients`
--

CREATE TABLE `message_recipients` (
  `message_recipient_id` int(11) NOT NULL,
  `message_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `read_status` tinyint(1) DEFAULT 0,
  `read_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `message_recipients`
--

INSERT INTO `message_recipients` (`message_recipient_id`, `message_id`, `user_id`, `read_status`, `read_at`) VALUES
(1, 1, 2, 1, '2026-01-09 12:34:23'),
(2, 1, 6, 0, '2026-01-09 12:34:23'),
(3, 2, 6, 1, '2026-01-09 12:34:23'),
(4, 2, 2, 1, '2026-01-09 12:34:23'),
(5, 3, 2, 1, '2026-01-09 12:34:23'),
(6, 3, 6, 1, '2026-01-09 12:34:23'),
(7, 4, 6, 1, '2026-01-09 12:34:23'),
(8, 4, 2, 1, '2026-01-09 12:34:23'),
(9, 5, 2, 1, '2026-01-09 12:34:23'),
(10, 5, 7, 0, '2026-01-09 12:34:23'),
(11, 6, 7, 1, '2026-01-09 12:34:23'),
(12, 6, 2, 1, '2026-01-09 12:34:23'),
(13, 7, 2, 1, '2026-01-09 12:34:23'),
(14, 7, 7, 1, '2026-01-09 12:34:23'),
(15, 8, 7, 1, '2026-01-09 12:34:23'),
(16, 8, 2, 1, '2026-01-09 12:34:23'),
(17, 9, 2, 1, '2026-01-09 12:34:23'),
(18, 9, 8, 0, '2026-01-09 12:34:23'),
(19, 10, 8, 1, '2026-01-09 12:34:23'),
(20, 10, 2, 1, '2026-01-09 12:34:23'),
(21, 11, 2, 1, '2026-01-09 12:34:23'),
(22, 11, 8, 1, '2026-01-09 12:34:23'),
(23, 12, 8, 1, '2026-01-09 12:34:23'),
(24, 12, 2, 1, '2026-01-09 12:34:23'),
(25, 13, 2, 1, '2026-01-09 12:34:23'),
(26, 13, 9, 0, '2026-01-09 12:34:23'),
(27, 14, 9, 1, '2026-01-09 12:34:23'),
(28, 14, 2, 1, '2026-01-09 12:34:23'),
(29, 15, 2, 1, '2026-01-09 12:34:23'),
(30, 15, 9, 1, '2026-01-09 12:34:23'),
(31, 16, 9, 1, '2026-01-09 12:34:23'),
(32, 16, 2, 1, '2026-01-09 12:34:23'),
(33, 17, 2, 1, '2026-01-09 12:34:23'),
(34, 17, 10, 0, '2026-01-09 12:34:23'),
(35, 18, 10, 1, '2026-01-09 12:34:23'),
(36, 18, 2, 1, '2026-01-09 12:34:23'),
(37, 19, 2, 1, '2026-01-09 12:34:23'),
(38, 19, 10, 1, '2026-01-09 12:34:23'),
(39, 20, 10, 1, '2026-01-09 12:34:23'),
(40, 20, 2, 1, '2026-01-09 12:34:23'),
(41, 21, 25, 0, '2026-01-09 12:58:55'),
(42, 21, 3, 1, '2026-01-09 12:58:55'),
(43, 22, 3, 0, '2026-01-09 13:01:15'),
(44, 22, 25, 1, '2026-01-09 13:01:15'),
(45, 23, 32, 0, '2026-01-13 02:56:27'),
(46, 23, 1, 1, '2026-01-13 02:56:27'),
(47, 24, 1, 0, '2026-01-13 02:56:51'),
(48, 24, 32, 1, '2026-01-13 02:56:51'),
(49, 25, 1, 0, '2026-01-30 03:43:46'),
(50, 25, 34, 1, '2026-01-30 03:43:46'),
(51, 26, 34, 0, '2026-01-30 03:44:29'),
(52, 26, 1, 1, '2026-01-30 03:44:29');

-- --------------------------------------------------------

--
-- Table structure for table `quizzes`
--

CREATE TABLE `quizzes` (
  `quiz_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `due_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `quizzes`
--

INSERT INTO `quizzes` (`quiz_id`, `class_id`, `title`, `description`, `due_date`) VALUES
(1, 1, 'PHP Fundamentals Quiz', 'Covers syntax, variables and data types', '2026-01-05'),
(2, 1, 'Logic & Loops Quiz', 'Covers conditionals and loops', '2026-01-09'),
(3, 1, 'Forms & Database Quiz', 'Covers POST/GET and MySQL', '2026-01-14'),
(4, 2, 'JavaScript Basics Quiz', 'Variables, data types and operators', '2026-02-05'),
(5, 2, 'Logic & Loops Quiz', 'Conditionals and loops', '2026-02-08'),
(6, 2, 'DOM & Events Quiz', 'DOM manipulation and events', '2026-02-14'),
(7, 3, 'Tailwind Basics Quiz', 'Utility classes and setup quiz', '2026-03-04'),
(8, 3, 'Layout & Responsive Quiz', 'Flex, Grid & responsive utilities', '2026-03-08'),
(9, 4, 'Web Design Fundamentals Quiz', 'Design principles, typography & color basics', '2026-04-05'),
(10, 4, 'Layout & Responsive Quiz', 'Layout systems and responsive design', '2026-04-07'),
(11, 4, 'UI Components Quiz', 'Components, consistency and usability', '2026-04-10'),
(12, 5, 'React Basics Quiz', 'JSX, components, props, state', '2026-05-12'),
(13, 5, 'Hooks Quiz', 'useState, useEffect, data fetching', '2026-05-20'),
(14, 5, 'Advanced React Quiz', 'Context, reducer, memoization, refs', '2026-05-29');

-- --------------------------------------------------------

--
-- Table structure for table `quiz_answers`
--

CREATE TABLE `quiz_answers` (
  `answer_id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `answer_text` text NOT NULL,
  `is_correct` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `quiz_answers`
--

INSERT INTO `quiz_answers` (`answer_id`, `question_id`, `answer_text`, `is_correct`) VALUES
(1, 1, 'Web development', 1),
(2, 1, 'Graphic design', 0),
(3, 2, 'True', 1),
(4, 2, 'False', 0),
(5, 3, 'foreach', 1),
(6, 3, 'while', 0),
(7, 4, 'True', 1),
(8, 4, 'False', 0),
(9, 5, 'POST', 1),
(10, 5, 'GET', 0),
(11, 6, 'True', 1),
(12, 6, 'False', 0),
(13, 7, 'Web interactivity', 1),
(14, 7, 'Database management', 0),
(15, 8, 'True', 1),
(16, 8, 'False', 0),
(17, 9, 'const', 1),
(18, 9, 'var', 0),
(19, 10, 'True', 1),
(20, 10, 'False', 0),
(21, 11, 'True', 1),
(22, 11, 'False', 0),
(23, 12, 'getElementById()', 1),
(24, 12, 'querySelectorAll()', 0),
(25, 11, 'True', 1),
(26, 11, 'False', 0),
(27, 12, 'p-4', 1),
(28, 12, 'm-2', 0),
(29, 13, 'True', 1),
(30, 13, 'False', 0),
(31, 14, 'flex-', 1),
(32, 14, 'grid-', 0),
(33, 17, 'True', 1),
(34, 17, 'False', 0),
(35, 18, 'Use consistent font sizes and enough line-height', 1),
(36, 18, 'Use many different fonts in one page', 0),
(37, 19, 'True', 1),
(38, 19, 'False', 0),
(39, 20, 'True', 1),
(40, 20, 'False', 0),
(41, 21, 'Grid system', 1),
(42, 21, 'Random spacing without rules', 0),
(43, 22, 'Use size/contrast/spacing to highlight important elements', 1),
(44, 23, 'True', 1),
(45, 23, 'False', 0),
(46, 24, 'Navbar', 1),
(47, 24, 'Footer only', 0),
(48, 25, 'True', 1),
(49, 25, 'False', 0),
(50, 26, 'True', 1),
(51, 26, 'False', 0),
(52, 27, 'Read-only inputs passed to components', 1),
(53, 27, 'Always changeable like state', 0),
(54, 28, 'True', 1),
(55, 28, 'False', 0),
(56, 29, 'True', 1),
(57, 29, 'False', 0),
(58, 30, 'useState', 1),
(59, 30, 'useFetch', 0),
(60, 31, 'To control when the effect runs and avoid unnecessary re-runs', 1),
(61, 32, 'True', 1),
(62, 32, 'False', 0),
(63, 33, 'Complex state logic with actions', 1),
(64, 33, 'Only styling components', 0),
(65, 34, 'True', 1),
(66, 34, 'False', 0);

-- --------------------------------------------------------

--
-- Table structure for table `quiz_questions`
--

CREATE TABLE `quiz_questions` (
  `question_id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `question_text` text NOT NULL,
  `question_type` enum('multiple_choice','true_false','short_answer') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `quiz_questions`
--

INSERT INTO `quiz_questions` (`question_id`, `quiz_id`, `question_text`, `question_type`) VALUES
(1, 1, 'PHP is mainly used for?', 'multiple_choice'),
(2, 1, 'PHP code is executed on the server.', 'true_false'),
(3, 2, 'Which loop is best for arrays?', 'multiple_choice'),
(4, 2, 'if statement is used for decision making.', 'true_false'),
(5, 3, 'Which method is more secure for forms?', 'multiple_choice'),
(6, 3, 'PHP can connect to MySQL databases.', 'true_false'),
(7, 4, 'JavaScript is mainly used for?', 'multiple_choice'),
(8, 4, 'JavaScript runs in the browser.', 'true_false'),
(9, 5, 'Which keyword declares a constant?', 'multiple_choice'),
(10, 5, 'Loops are used for repetition.', 'true_false'),
(11, 6, 'DOM stands for Document Object Model.', 'true_false'),
(12, 6, 'Which method selects an element by ID?', 'multiple_choice'),
(13, 7, 'Tailwind CSS is a utility-first framework.', 'true_false'),
(14, 7, 'Which class adds padding?', 'multiple_choice'),
(15, 8, 'Responsive utilities use breakpoints like sm, md, lg.', 'true_false'),
(16, 8, 'Flex utilities start with which prefix?', 'multiple_choice'),
(17, 9, 'Whitespace in design is mainly used to improve readability and hierarchy.', 'true_false'),
(18, 9, 'Which choice is the BEST typography practice for readability?', 'multiple_choice'),
(19, 9, 'Good color contrast is important for accessibility.', 'true_false'),
(20, 10, 'Mobile-first design means designing for small screens first, then scaling up.', 'true_false'),
(21, 10, 'Which is a common layout tool in web design?', 'multiple_choice'),
(22, 10, 'Short Answer: Name one way to create visual hierarchy.', 'short_answer'),
(23, 11, 'Buttons should look consistent across the website.', 'true_false'),
(24, 11, 'Which component is commonly used for navigation?', 'multiple_choice'),
(25, 11, 'True/False: A form should have clear labels for inputs.', 'true_false'),
(26, 12, 'JSX allows you to write HTML-like syntax in JavaScript.', 'true_false'),
(27, 12, 'Props in React are _____.', 'multiple_choice'),
(28, 12, 'State updates can trigger re-rendering.', 'true_false'),
(29, 13, 'useEffect is commonly used for side effects like data fetching.', 'true_false'),
(30, 13, 'Which hook is used to manage state in function components?', 'multiple_choice'),
(31, 13, 'Short Answer: Why do we add dependencies to useEffect?', 'short_answer'),
(32, 14, 'Context API helps avoid prop drilling.', 'true_false'),
(33, 14, 'useReducer is useful for _____.', 'multiple_choice'),
(34, 14, 'React.memo can help performance by preventing unnecessary renders.', 'true_false');

-- --------------------------------------------------------

--
-- Table structure for table `quiz_submissions`
--

CREATE TABLE `quiz_submissions` (
  `submission_id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `submission_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `score` decimal(5,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `quiz_submissions`
--

INSERT INTO `quiz_submissions` (`submission_id`, `quiz_id`, `user_id`, `submission_date`, `score`) VALUES
(1, 3, 32, '2026-01-14 02:58:51', 50.00);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('student','teacher','admin') NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `email`, `password`, `role`, `phone`, `created_at`) VALUES
(1, 'Thae Su', 'thaesu@gmail.com', '$2y$10$1usbCh7GSPBnXxYKDeBUM.fxnurGgbcb0f0Xko0QHqFoc3UA91Ww.', 'teacher', '09788657843', '2026-01-09 07:47:45'),
(2, 'Admin', 'admin@gmail.com', '$2y$10$1usbCh7GSPBnXxYKDeBUM.fxnurGgbcb0f0Xko0QHqFoc3UA91Ww.', 'admin', '0900000000', '2026-01-09 12:16:02'),
(3, 'John Smith', 'john@gmail.com', '$2y$10$1usbCh7GSPBnXxYKDeBUM.fxnurGgbcb0f0Xko0QHqFoc3UA91Ww.', 'teacher', '0911111111', '2026-01-09 12:16:02'),
(4, 'Sarah Johnson', 'sarah@gmail.com', '$2y$10$1usbCh7GSPBnXxYKDeBUM.fxnurGgbcb0f0Xko0QHqFoc3UA91Ww.', 'teacher', '0922222222', '2026-01-09 12:16:02'),
(5, 'Michael Brown', 'michael.teacher@learnmate.com', '$2y$10$1usbCh7GSPBnXxYKDeBUM.fxnurGgbcb0f0Xko0QHqFoc3UA91Ww.', 'teacher', '0933333333', '2026-01-09 12:16:02'),
(6, 'Emily Davis', 'emily.teacher@learnmate.com', '$2y$10$1usbCh7GSPBnXxYKDeBUM.fxnurGgbcb0f0Xko0QHqFoc3UA91Ww.', 'teacher', '0944444444', '2026-01-09 12:16:02'),
(7, 'Aung Aung', 'aungaung1@student.com', '$2y$10$1usbCh7GSPBnXxYKDeBUM.fxnurGgbcb0f0Xko0QHqFoc3UA91Ww.', 'student', '0951111111', '2026-01-09 12:16:02'),
(8, 'Kyaw Kyaw', 'kyawkyaw2@student.com', '$2y$10$1usbCh7GSPBnXxYKDeBUM.fxnurGgbcb0f0Xko0QHqFoc3UA91Ww.', 'student', '0951111112', '2026-01-09 12:16:02'),
(9, 'Mg Mg', 'mgmg3@student.com', '$2y$10$1usbCh7GSPBnXxYKDeBUM.fxnurGgbcb0f0Xko0QHqFoc3UA91Ww.', 'student', '0951111113', '2026-01-09 12:16:02'),
(10, 'Hla Hla', 'hlahla4@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi$2y$10$1usbCh7GSPBnXxYKDeBUM.fxnurGgbcb0f0Xko0QHqFoc3UA91Ww.$2y$10$1usbCh7GSPBnXxYKDeBUM.fxnurGgbcb0f0Xko0QHqFoc3UA91Ww.', 'student', '0951111114', '2026-01-09 12:16:02'),
(11, 'Su Su', 'susu5@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi$2y$10$1usbCh7GSPBnXxYKDeBUM.fxnurGgbcb0f0Xko0QHqFoc3UA91Ww.', 'student', '0951111115', '2026-01-09 12:16:02'),
(12, 'Moe Moe', 'moemoe6@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi$2y$10$1usbCh7GSPBnXxYKDeBUM.fxnurGgbcb0f0Xko0QHqFoc3UA91Ww.', 'student', '0951111116', '2026-01-09 12:16:02'),
(13, 'Thazin', 'thazin7@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi$2y$10$1usbCh7GSPBnXxYKDeBUM.fxnurGgbcb0f0Xko0QHqFoc3UA91Ww.', 'student', '0951111117', '2026-01-09 12:16:02'),
(14, 'May Myat', 'maymyat8@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', '0951111118', '2026-01-09 12:16:02'),
(15, 'Nyein Nyein', 'nyein9@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', '0951111119', '2026-01-09 12:16:02'),
(16, 'Ei Ei', 'eiei10@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', '0951111120', '2026-01-09 12:16:02'),
(17, 'Phyo', 'phyo11@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', '0951111121', '2026-01-09 12:16:02'),
(18, 'Zaw Zaw', 'zawzaw12@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', '0951111122', '2026-01-09 12:16:02'),
(19, 'Min Min', 'minmin13@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', '0951111123', '2026-01-09 12:16:02'),
(20, 'Tun Tun', 'tuntun14@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', '0951111124', '2026-01-09 12:16:02'),
(21, 'Htet Aung', 'htetaung15@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', '0951111125', '2026-01-09 12:16:02'),
(22, 'Yamin', 'yamin16@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', '0951111126', '2026-01-09 12:16:02'),
(23, 'Pyae Phyo', 'pyaephyo17@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', '0951111127', '2026-01-09 12:16:02'),
(24, 'Shwe Sin', 'shwesin18@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', '0951111128', '2026-01-09 12:16:02'),
(25, 'Aye Aye', 'ayeaye19@student.com', '$2y$10$1usbCh7GSPBnXxYKDeBUM.fxnurGgbcb0f0Xko0QHqFoc3UA91Ww.', 'student', '0951111129', '2026-01-09 12:16:02'),
(26, 'Khin Khin', 'khinkhin20@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', '0951111130', '2026-01-09 12:16:02'),
(27, 'Nandar', 'nandar21@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', '0951111131', '2026-01-09 12:16:02'),
(28, 'Lin Lin', 'linlin22@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', '0951111132', '2026-01-09 12:16:02'),
(29, 'Hsu Mon', 'hsumon23@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', '0951111133', '2026-01-09 12:16:02'),
(30, 'Paing', 'paing24@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', '0951111134', '2026-01-09 12:16:02'),
(31, 'Thiha', 'thiha25@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', '0951111135', '2026-01-09 12:16:02'),
(32, 'Zar Ni Thway', 'zarni@gmail.com', '$2y$10$KLOTI8dWlBiip7JTW7lflefliamXunfeoo3DIWTnWOuiRrbFFfP1a', 'student', '09877687878', '2026-01-12 14:29:41'),
(33, 'Zar Ni Thway', 'thway@gmail.com', '$2y$10$pI/m2Y20JAq9Pfk2zrIm9u.A//3a8ergQdgKFcn0Ai3cqCaPpkMEi', 'student', '0988382833', '2026-01-13 05:27:58'),
(34, 'Zar Ni', 'zarnithway11@gmail.com', '$2y$10$j/M59PWdWsFrtX62verq.Ogquup9hPOKaA8gL.oEKKz3SdHu7PgaO', 'student', '09877877887', '2026-01-30 03:31:49');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`announcement_id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `posted_by` (`posted_by`);

--
-- Indexes for table `assignments`
--
ALTER TABLE `assignments`
  ADD PRIMARY KEY (`assignment_id`),
  ADD KEY `class_id` (`class_id`);

--
-- Indexes for table `assignment_submissions`
--
ALTER TABLE `assignment_submissions`
  ADD PRIMARY KEY (`submission_id`),
  ADD KEY `assignment_id` (`assignment_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `certificates`
--
ALTER TABLE `certificates`
  ADD PRIMARY KEY (`certificate_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `class_id` (`class_id`);

--
-- Indexes for table `classes`
--
ALTER TABLE `classes`
  ADD PRIMARY KEY (`class_id`),
  ADD KEY `main_teacher_id` (`main_teacher_id`);

--
-- Indexes for table `contact`
--
ALTER TABLE `contact`
  ADD PRIMARY KEY (`contact_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `conversations`
--
ALTER TABLE `conversations`
  ADD PRIMARY KEY (`conversation_id`),
  ADD KEY `user1_id` (`user1_id`),
  ADD KEY `user2_id` (`user2_id`);

--
-- Indexes for table `enrollments`
--
ALTER TABLE `enrollments`
  ADD PRIMARY KEY (`enrollment_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `class_id` (`class_id`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`feedback_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `class_id` (`class_id`);

--
-- Indexes for table `learning_materials`
--
ALTER TABLE `learning_materials`
  ADD PRIMARY KEY (`material_id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `uploaded_by` (`uploaded_by`);

--
-- Indexes for table `lessons`
--
ALTER TABLE `lessons`
  ADD PRIMARY KEY (`lesson_id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`message_id`),
  ADD KEY `conversation_id` (`conversation_id`),
  ADD KEY `sender_id` (`sender_id`);

--
-- Indexes for table `message_recipients`
--
ALTER TABLE `message_recipients`
  ADD PRIMARY KEY (`message_recipient_id`),
  ADD KEY `message_id` (`message_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `quizzes`
--
ALTER TABLE `quizzes`
  ADD PRIMARY KEY (`quiz_id`),
  ADD KEY `class_id` (`class_id`);

--
-- Indexes for table `quiz_answers`
--
ALTER TABLE `quiz_answers`
  ADD PRIMARY KEY (`answer_id`),
  ADD KEY `question_id` (`question_id`);

--
-- Indexes for table `quiz_questions`
--
ALTER TABLE `quiz_questions`
  ADD PRIMARY KEY (`question_id`),
  ADD KEY `quiz_id` (`quiz_id`);

--
-- Indexes for table `quiz_submissions`
--
ALTER TABLE `quiz_submissions`
  ADD PRIMARY KEY (`submission_id`),
  ADD KEY `quiz_id` (`quiz_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `announcement_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `assignments`
--
ALTER TABLE `assignments`
  MODIFY `assignment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `assignment_submissions`
--
ALTER TABLE `assignment_submissions`
  MODIFY `submission_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `certificates`
--
ALTER TABLE `certificates`
  MODIFY `certificate_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `classes`
--
ALTER TABLE `classes`
  MODIFY `class_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `contact`
--
ALTER TABLE `contact`
  MODIFY `contact_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `conversations`
--
ALTER TABLE `conversations`
  MODIFY `conversation_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `enrollments`
--
ALTER TABLE `enrollments`
  MODIFY `enrollment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=57;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `feedback_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `learning_materials`
--
ALTER TABLE `learning_materials`
  MODIFY `material_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `lessons`
--
ALTER TABLE `lessons`
  MODIFY `lesson_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=78;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `message_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `message_recipients`
--
ALTER TABLE `message_recipients`
  MODIFY `message_recipient_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=53;

--
-- AUTO_INCREMENT for table `quizzes`
--
ALTER TABLE `quizzes`
  MODIFY `quiz_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `quiz_answers`
--
ALTER TABLE `quiz_answers`
  MODIFY `answer_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=67;

--
-- AUTO_INCREMENT for table `quiz_questions`
--
ALTER TABLE `quiz_questions`
  MODIFY `question_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `quiz_submissions`
--
ALTER TABLE `quiz_submissions`
  MODIFY `submission_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `announcements`
--
ALTER TABLE `announcements`
  ADD CONSTRAINT `announcements_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`class_id`),
  ADD CONSTRAINT `announcements_ibfk_2` FOREIGN KEY (`posted_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `assignments`
--
ALTER TABLE `assignments`
  ADD CONSTRAINT `assignments_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`class_id`);

--
-- Constraints for table `assignment_submissions`
--
ALTER TABLE `assignment_submissions`
  ADD CONSTRAINT `assignment_submissions_ibfk_1` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`assignment_id`),
  ADD CONSTRAINT `assignment_submissions_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `certificates`
--
ALTER TABLE `certificates`
  ADD CONSTRAINT `certificates_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `certificates_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classes` (`class_id`);

--
-- Constraints for table `classes`
--
ALTER TABLE `classes`
  ADD CONSTRAINT `classes_ibfk_1` FOREIGN KEY (`main_teacher_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `contact`
--
ALTER TABLE `contact`
  ADD CONSTRAINT `contact_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `conversations`
--
ALTER TABLE `conversations`
  ADD CONSTRAINT `conversations_ibfk_1` FOREIGN KEY (`user1_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `conversations_ibfk_2` FOREIGN KEY (`user2_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `enrollments`
--
ALTER TABLE `enrollments`
  ADD CONSTRAINT `enrollments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `enrollments_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classes` (`class_id`);

--
-- Constraints for table `feedback`
--
ALTER TABLE `feedback`
  ADD CONSTRAINT `feedback_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `feedback_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classes` (`class_id`);

--
-- Constraints for table `learning_materials`
--
ALTER TABLE `learning_materials`
  ADD CONSTRAINT `learning_materials_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`class_id`),
  ADD CONSTRAINT `learning_materials_ibfk_2` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `lessons`
--
ALTER TABLE `lessons`
  ADD CONSTRAINT `lessons_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`class_id`),
  ADD CONSTRAINT `lessons_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`conversation_id`),
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`sender_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `message_recipients`
--
ALTER TABLE `message_recipients`
  ADD CONSTRAINT `message_recipients_ibfk_1` FOREIGN KEY (`message_id`) REFERENCES `messages` (`message_id`),
  ADD CONSTRAINT `message_recipients_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `quizzes`
--
ALTER TABLE `quizzes`
  ADD CONSTRAINT `quizzes_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`class_id`);

--
-- Constraints for table `quiz_answers`
--
ALTER TABLE `quiz_answers`
  ADD CONSTRAINT `quiz_answers_ibfk_1` FOREIGN KEY (`question_id`) REFERENCES `quiz_questions` (`question_id`);

--
-- Constraints for table `quiz_questions`
--
ALTER TABLE `quiz_questions`
  ADD CONSTRAINT `quiz_questions_ibfk_1` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`quiz_id`);

--
-- Constraints for table `quiz_submissions`
--
ALTER TABLE `quiz_submissions`
  ADD CONSTRAINT `quiz_submissions_ibfk_1` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`quiz_id`),
  ADD CONSTRAINT `quiz_submissions_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
