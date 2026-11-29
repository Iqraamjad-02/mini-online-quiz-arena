-- Mini Online Quiz Arena - database schema
-- Import in phpMyAdmin (Import tab) or: mysql -u root < database.sql

CREATE DATABASE IF NOT EXISTS quiz_arena CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE quiz_arena;

DROP TABLE IF EXISTS attempt_answers;
DROP TABLE IF EXISTS attempts;
DROP TABLE IF EXISTS questions;
DROP TABLE IF EXISTS quizzes;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    email         VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('teacher','student') NOT NULL DEFAULT 'student',
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE quizzes (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    teacher_id     INT UNSIGNED NOT NULL,
    title          VARCHAR(200) NOT NULL,
    description    TEXT,
    time_limit_sec INT UNSIGNED NOT NULL DEFAULT 300,
    is_published   TINYINT(1) NOT NULL DEFAULT 0,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE questions (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    quiz_id        INT UNSIGNED NOT NULL,
    question_text  TEXT NOT NULL,
    option_a       VARCHAR(255) NOT NULL,
    option_b       VARCHAR(255) NOT NULL,
    option_c       VARCHAR(255) NOT NULL,
    option_d       VARCHAR(255) NOT NULL,
    correct_option CHAR(1) NOT NULL,
    position       INT UNSIGNED NOT NULL DEFAULT 0,
    FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE attempts (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    quiz_id        INT UNSIGNED NOT NULL,
    student_id     INT UNSIGNED NOT NULL,
    started_at     DATETIME NOT NULL,
    submitted_at   DATETIME NULL,
    score          INT UNSIGNED NOT NULL DEFAULT 0,
    total          INT UNSIGNED NOT NULL DEFAULT 0,
    time_taken_sec INT UNSIGNED NOT NULL DEFAULT 0,
    status         ENUM('in_progress','submitted','timed_out') NOT NULL DEFAULT 'in_progress',
    UNIQUE KEY one_attempt (quiz_id, student_id),
    FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE attempt_answers (
    attempt_id      INT UNSIGNED NOT NULL,
    question_id     INT UNSIGNED NOT NULL,
    selected_option CHAR(1) NULL,
    is_correct      TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (attempt_id, question_id),
    FOREIGN KEY (attempt_id) REFERENCES attempts(id) ON DELETE CASCADE,
    FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Demo accounts (password for both: password123)
INSERT INTO users (name, email, password_hash, role) VALUES
('Demo Teacher', 'teacher@quiz.test', '$2y$10$Du8WBNS3dEzQC/rqfT73uuUef/QS90PB8LMbmIHBs2fKiDA6GFf22', 'teacher'),
('Demo Student', 'student@quiz.test', '$2y$10$Du8WBNS3dEzQC/rqfT73uuUef/QS90PB8LMbmIHBs2fKiDA6GFf22', 'student');

-- Sample quiz
INSERT INTO quizzes (teacher_id, title, description, time_limit_sec, is_published) VALUES
(1, 'Web Basics Warm-up', 'Five quick questions on HTML, CSS, JS and PHP.', 120, 1);

INSERT INTO questions (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_option, position) VALUES
(1, 'What does HTML stand for?', 'Hyper Trainer Marking Language', 'HyperText Markup Language', 'HyperText Marketing Language', 'High Text Markup Language', 'B', 1),
(1, 'Which CSS property changes text color?', 'font-color', 'text-color', 'color', 'foreground', 'C', 2),
(1, 'Which keyword declares a block-scoped variable in JavaScript?', 'var', 'let', 'define', 'static', 'B', 3),
(1, 'Which PHP superglobal holds submitted form data sent with POST?', '$_GET', '$_FORM', '$_POST', '$_DATA', 'C', 4),
(1, 'Which SQL clause filters rows?', 'WHERE', 'ORDER BY', 'GROUP', 'SELECT', 'A', 5);
