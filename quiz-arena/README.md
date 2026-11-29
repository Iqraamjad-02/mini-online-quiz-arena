# Mini Online Quiz Arena

A timed MCQ quiz platform: PHP 8 + MySQL (PDO) + Tailwind CSS + vanilla JavaScript.

## Run on XAMPP

1. Copy the `quiz-arena` folder into `C:\xampp\htdocs\` (macOS: `/Applications/XAMPP/htdocs/`).
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open http://localhost/phpmyadmin, go to **Import**, choose `database.sql`, then click **Go**.
   (It creates the `quiz_arena` database with demo data.)
4. Visit http://localhost/quiz-arena/

Demo logins (password `password123`):
- Teacher: `teacher@quiz.test`
- Student: `student@quiz.test`

If your MySQL root user has a password, change `DB_PASS` in `config.php`.

> Tailwind loads from its CDN, so the browser needs internet access for styling.

## Features

| Feature | Where |
|---|---|
| Sign up / log in as teacher or student | `register.php`, `login.php` |
| Teacher creates quizzes with a time limit | `quiz_form.php` |
| Teacher adds, edits and deletes 4-option MCQs | `questions.php` |
| Publish / unpublish, delete, per-quiz stats | `teacher_dashboard.php` |
| JavaScript countdown with colour warnings and a progress bar | `take_quiz.php`, `assets/quiz.js` |
| Auto-submit when the timer reaches 0 | `assets/quiz.js` |
| Server-side time check (the clock can't be cheated) | `submit_quiz.php` |
| Instant score, rank and answer review | `result.php` |
| Per-quiz and overall leaderboard with a podium | `leaderboard.php` |

## Rules built in

- One attempt per student per quiz.
- The timer is based on the server's start time, so refreshing the page doesn't reset it. Picked answers are kept in localStorage across a refresh.
- A submission is accepted up to `GRACE_SECONDS` (30s) after time runs out. Anything later is marked **timed out** and scores 0.
- Leaderboard ranking: highest score first, then fastest time, then earliest submission.
- Correct answers are never sent to the browser during the quiz.
- All queries use prepared statements. Passwords are hashed and every form has a CSRF token.

## Files

```
quiz-arena/
├── config.php            DB settings + session
├── database.sql          Schema + demo data
├── includes/             functions, header, footer
├── assets/quiz.js        Timer, auto-submit, autosave
├── index.php             Quiz list
├── take_quiz.php / submit_quiz.php / result.php
├── leaderboard.php
├── teacher_dashboard.php / quiz_form.php / questions.php
└── register.php / login.php / logout.php
```
