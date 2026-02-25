# LearnMate

LearnMate is a role-based e-learning platform built with core PHP + MySQL.  
It provides course enrollment, lessons, assignments, quizzes, messaging, reports, and certificate generation for three roles: admin, teacher, and student.

## Features

- Role-based authentication (`admin`, `teacher`, `student`)
- Course/class catalog with details and teacher ownership
- Enrollment workflow with transaction screenshot upload + approval
- Lesson, assignment, quiz, material, and announcement management
- Assignment submissions with teacher grading and feedback
- Student-to-teacher direct messaging (conversation threads)
- Feedback/review system with approval flow
- Certificates for approved enrollments with graded work
- Admin analytics/report export and platform management pages

## Tech Stack

- PHP 8.2+ (no framework)
- MySQL / MariaDB
- Apache (XAMPP friendly)
- PDO for database access
- Tailwind CSS via CDN on user-facing pages

## Project Structure

```text
LearnMate/
|- admin/                 # Admin dashboard and management pages
|- teacher/               # Teacher dashboard and course management
|- user/                  # Student/public-facing pages
|- uploads/               # Runtime uploads (assignments, transactions, certificates, etc.)
|- images/                # Static images/logo/assets
|- db.php                 # Database connection config
|- index.php              # Landing page
|- login.php              # Login handler
|- register.php           # Registration handler
|- learnmate.sql          # Database dump (schema + seed data)
```

## Role Capabilities

### Admin

- Manage users, classes, enrollments, and site content
- Review contact messages
- Access platform reports and export report data

Key pages:
- `admin/index.php`
- `admin/users.php`
- `admin/classes.php`
- `admin/enrollments.php`
- `admin/content.php`
- `admin/messages.php`
- `admin/reports.php`

### Teacher

- Manage assigned classes and class images
- Create/manage lessons, assignments, quizzes, materials, announcements
- Review student assignment submissions and grade with feedback
- Approve/reject enrollment requests
- Message enrolled students

Key pages:
- `teacher/index.php`
- `teacher/manage-class.php`
- `teacher/class-manage.php`
- `teacher/lessons.php`
- `teacher/assignments.php`
- `teacher/assignment-submissions.php`
- `teacher/quizzes.php`
- `teacher/materials.php`
- `teacher/announcements.php`
- `teacher/enroll-requests.php`
- `teacher/messages.php`

### Student

- Browse courses and submit enrollment requests
- Upload transaction screenshot during enrollment
- Access lessons/materials after approval
- Submit assignments and attempt quizzes
- View grades/feedback
- Contact teacher for enrolled class
- Download certificates when requirements are met

Key pages:
- `index.php`
- `user/courses.php`
- `user/course-detail.php`
- `user/my-learning.php`
- `user/certificates.php`
- `user/profile.php`

## Local Setup (XAMPP)

1. Place project folder in XAMPP web root:
   - `c:\xampp\htdocs\LearnMate`
2. Start Apache and MySQL from XAMPP Control Panel.
3. Create database in phpMyAdmin:
   - Recommended name: `learnmate`
4. Import SQL dump:
   - phpMyAdmin -> `learnmate` -> Import -> select `learnmate.sql`
5. Configure DB connection in `db.php`:
   - `host`, `dbname`, `username`, `password`
6. Open application:
   - `http://localhost/LearnMate/`

## Database Notes

- The SQL dump comment shows database name `learnmate`.
- Current `db.php` uses `LearnMate`.
- On case-sensitive systems, match these names exactly to avoid connection failures.

Core tables:
- `users`
- `classes`
- `enrollments`
- `lessons`
- `assignments`
- `assignment_submissions`
- `quizzes`
- `quiz_questions`
- `quiz_answers`
- `quiz_submissions`
- `learning_materials`
- `announcements`
- `feedback`
- `contact`
- `conversations`
- `messages`
- `message_recipients`
- `certificates`

## Seed Data and Accounts

- `learnmate.sql` includes seeded users/classes/content.
- User emails are preloaded (including admin/teacher/student records).
- If you do not know a seeded password, reset one account:

```sql
UPDATE users
SET password = '$2y$10$L8Gc9UCIFydNHRrJQExumuCtUb3HXuaOQk3rcGcGA2OWGnNB/NWwi'
WHERE email = 'admin@gmail.com';
```

That hash corresponds to: `Password@123`

## File Upload Paths

Runtime-created folders under `uploads/` include:

- `uploads/assignments`
- `uploads/transactions`
- `uploads/materials`
- `uploads/classes`
- `uploads/certificates`

Ensure Apache/PHP has write permission to `uploads/`.

## Security/Validation Implemented

- Password hashing/verification via `password_hash` and `password_verify`
- Session-based CSRF tokens on critical POST flows
- Basic input validation for login/registration/profile flows
- Login rate-limiting per session key
- MIME + size checks for uploaded files

## Known Behavior

- Enrollment must be approved before student gets full class access.
- Certificate visibility depends on approved enrollment + graded submissions.
- Assignment feedback text currently stores both note and submitted file path in a single field.

## Troubleshooting

- `Connection failed`:
  - Verify `db.php` credentials and DB name.
- Blank/partial UI:
  - Confirm internet access for Tailwind CDN (`https://cdn.tailwindcss.com`).
- Upload errors:
  - Check PHP upload limits (`upload_max_filesize`, `post_max_size`) and folder permissions.
- Redirect to `?forbidden=1`:
  - Ensure account role matches target area (`/admin`, `/teacher`, student pages).

## License

No license file is currently included in this repository.
