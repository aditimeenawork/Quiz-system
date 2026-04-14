# Architecture

## Table of Contents

1. [System Overview](#1-system-overview)
2. [Architectural Style](#2-architectural-style)
3. [High-Level Architecture](#3-high-level-architecture)
4. [Core Design Decisions](#4-core-design-decisions)
5. [Workflow: End-to-End](#5-workflow-end-to-end)
6. [Data Flow](#6-data-flow)
7. [Database Design](#7-database-design)
8. [Question Type Handler Architecture](#8-question-type-handler-architecture)
9. [Key Components Breakdown](#9-key-components-breakdown)
10. [Edge Cases & Validation Strategy](#10-edge-cases--validation-strategy)
11. [Trade-offs](#11-trade-offs)
12. [Limitations](#12-limitations)
13. [Future Improvements](#13-future-improvements)
14. [Interview Explanation](#14-interview-explanation)

---

## 1. System Overview

### What the System Does

This is a Laravel-based Quiz Management System that allows an admin to create and manage quizzes, and allows users to attempt those quizzes, view their scores, and track their history on a profile page.

The core problem it solves is this: instead of manually writing quiz questions on paper and checking answers by hand, the system stores quiz structure and answer keys in a database, then automatically validates, scores, and records every submission.

### Roles

**Admin**
The admin manages all quiz content. They can create quizzes, add questions, choose question types, upload images, embed video links, define answer options, and mark correct answers.

**User**
The user browses available quizzes, attempts a quiz by answering all questions, submits answers in one go, and views their score. They can also visit a profile page to review their attempt history and reattempt quizzes.

### Real-World Analogy

Think of the admin as a teacher preparing an exam. The admin side is the teacher's desk: the exam paper and answer key are created here. The user side is the student's desk: the quiz is attempted here. The result page is the automatic grader that calculates and returns the score.

A quiz is like a notebook. Questions are the pages. Options are the multiple-choice answers written under some questions. An attempt is one student's submitted notebook. Answers are what the student wrote for each question.

---

## 2. Architectural Style

### Why MVC with Laravel

This project follows Laravel's standard MVC (Model-View-Controller) pattern.

- **Model** — Represents database tables and relationships. Examples: `Quiz`, `Question`, `Attempt`.
- **View** — Blade templates that render HTML pages for the browser.
- **Controller** — Receives HTTP requests, coordinates models and views, and returns responses.

MVC was chosen because it is Laravel's natural structure. It keeps database logic, request handling, and HTML presentation separated from each other, which makes the codebase easier to read, test, and maintain.

### Why Simplicity Was Prioritised

This project is scoped as an assignment. The constraints are:

- A junior-to-mid Laravel developer should be able to read and understand it.
- The implementation should avoid unnecessary dependencies.
- The logic should be explainable without a deep framework knowledge.

Simplicity was not chosen at the expense of design quality. Where the logic was genuinely complex — specifically, question type behaviour — a proper structural solution (the handler pattern) was applied. Where logic was straightforward, plain Laravel tools were used.

---

## 3. High-Level Architecture

The system has five layers that interact in sequence for every request.

```
Browser Request
      │
      ▼
 routes/web.php        ← Maps URLs to controller methods
      │
      ▼
  Controllers          ← Handles request, validates input, calls models
      │
      ▼
    Models             ← Talks to MySQL via Eloquent ORM
      │
      ▼
   Database            ← MySQL stores and returns data
      │
      ▼
  Blade Views          ← Renders HTML and sends response to browser
```

**Question Type Handler Layer** sits between controllers and models. When a controller needs to validate, store, or score a question, it delegates to the relevant handler instead of handling it directly. This layer is described in detail in Section 8.

### How Components Interact

- `routes/web.php` receives every request and routes it to the correct controller method.
- Controllers validate input, load data through Eloquent models, and pass data to Blade views.
- Models define relationships and cast JSON fields automatically.
- The handler layer handles all question-type-specific logic so controllers stay type-agnostic.
- Blade views render the final HTML, using handler-provided partials for question input forms.

---

## 4. Core Design Decisions

### 4.1 Blade Instead of React or Vue

**Decision:** Use Laravel Blade templates with minimal JavaScript.

**Why:** The dynamic behaviour in this project is limited to one feature: changing the question form fields when the admin selects a different question type. This does not require a full frontend framework. Blade is built into Laravel and easy to understand without any additional tooling or build knowledge.

**Alternative considered:** React or Vue for a more interactive admin form.

**Why rejected:** Adding a JavaScript frontend framework would introduce a separate build process, component state management, and API endpoints. For the level of interactivity needed here, that overhead is not justified. Basic JavaScript reading a JSON config object from the server is sufficient.

---

### 4.2 MySQL Instead of SQLite

**Decision:** Use MySQL as the database.

**Why:** The project requirement explicitly specifies MySQL. Beyond compliance, MySQL better represents a realistic production-style setup and avoids SQLite-specific limitations around concurrent writes and column types.

**Alternative considered:** SQLite, which Laravel uses by default for local development.

**Why rejected:** SQLite was not aligned with the stated requirements. MySQL also enforces stricter data types and constraints, which is more appropriate for a relational model with cascading deletes.

---

### 4.3 Login without Real Authentication

**Decision:** Use simple login pages that accept any input and store a session identity for users.

**Why:** The requirement specifically asked for a login layer without real authentication. The goal was a navigation boundary — a gate between the landing page and the panels — not a secure identity system. Building real authentication (user tables, guards, middleware, hashing, password resets) would add significant complexity outside the assignment's focus.

**How it works:** The admin login accepts any credentials and redirects. The user login validates email format optionally and stores `quiz_user_name`, `quiz_user_email`, and `quiz_user_key` in the session. If no email is entered, a UUID-backed guest email is generated and persisted in the session.

**Alternative considered:** Laravel Breeze or Fortify for real authentication.

**Why rejected:** Out of scope for this assignment. The login achieves the navigation goal without introducing authentication infrastructure.

---

### 4.4 Modular Question Type Handler System

**Decision:** Define a `QuestionTypeHandler` interface and implement one handler class per question type. Store the handler class name in the `question_types` database table.

**Why:** Five question types each need their own validation rules, answer storage logic, scoring logic, and rendering partial. Without a structured solution, controllers would grow into long chains of `if/else` or `switch` blocks. Every time a new question type was added, every relevant controller would need to be edited. This violates the Open/Closed Principle: the system should be open for extension but closed for modification.

**Alternative considered:** Placing all type-specific logic directly in controllers.

**Why rejected:** Controllers become hard to read and maintain as question types grow. Every new type requires touching existing, tested code.

This is described in full detail in Section 8.

---

### 4.5 JSON Storage for Flexible Data

**Decision:** Store certain fields as JSON: `questions.correct_answer`, `attempts.summary`, and `answers.answer_data`.

**Why:** These fields contain data whose structure varies by context. The attempt summary always has the same shape (`score`, `total`, `percentage`), while submitted answer data differs depending on question type. Storing this as JSON avoids creating multiple nullable columns or separate tables for minor structural differences.

**Alternative considered:** Dedicated columns or tables per question type.

**Why rejected:** Too much schema complexity for the small variation in data shape. JSON with Eloquent casting provides clean PHP array access without raw SQL or complex joins.

---

### 4.6 All-at-Once Quiz Submission

**Decision:** The user fills all answers on a single page and submits everything in one request.

**Why:** This is the simplest and most testable submission model. All validation runs together, the transaction saves everything atomically, and the result is immediately calculable.

**Alternative considered:** One-question-at-a-time flow with progress saving.

**Why rejected:** Requires a more complex partial-state model: saving incomplete attempts, resuming sessions, handling timeouts, and managing partially scored attempts. That complexity adds no value for the current scope.

---

## 5. Workflow: End-to-End

### Admin Flow

```
/ (landing page)
    │
    └──► /admin/login  (any input accepted)
              │
              └──► /admin/quizzes  (quiz list)
                        │
                        ├──► Create Quiz  →  Store in `quizzes` table
                        │
                        └──► Open Quiz  →  Add Questions
                                  │
                                  ├── Select question type
                                  ├── Form adjusts dynamically (via JS + handler config)
                                  ├── Fill question text, image, video URL, marks
                                  ├── Define options / correct answer
                                  └── Submit  →  Handler validates and stores data
```

1. Admin opens the landing page and navigates to `/admin/login`.
2. Any credentials are accepted. Admin is redirected to `/admin/quizzes`.
3. Admin creates a quiz with a title and optional description.
4. Admin opens the quiz and adds questions one by one.
5. For each question, admin selects a question type. The form updates its fields dynamically.
6. Admin submits the question form. The controller runs base validation, then delegates type-specific validation and storage to the handler.
7. Questions, options, and answer keys are stored in the database.

---

### User Flow

```
/ (landing page)
    │
    └──► /user/login  (optional name + email → session identity created)
              │
              └──► /quizzes  (quiz listing)
                        │
                        └──► /quizzes/{quiz}  (attempt form with all questions)
                                  │
                                  └──► POST /quizzes/{quiz}/submit
                                            │
                                            ├── Validate answers via handlers
                                            ├── Open DB transaction
                                            ├── Create attempt record
                                            ├── Score each question via handler
                                            ├── Save answer rows
                                            ├── Update attempt summary
                                            └──► /quiz-attempts/{attempt}/result
                                                          │
                                                          └──► /profile  (history view)
```

1. User opens the landing page and navigates to `/user/login`.
2. Name and email are optional. The session stores identity. A guest email is generated if none is provided.
3. User browses available quizzes and starts one.
4. All questions are shown at once with input fields chosen by each question type handler.
5. User submits all answers. The controller validates, scores, and stores everything inside a transaction.
6. User is redirected to the result page showing score, total, and percentage.
7. User can visit `/profile` to see all attempts, last 3 attempt scores, and quizzes not yet attempted.

---

## 6. Data Flow

### Creating a Quiz

```
Admin Form  →  POST /admin/quizzes
            →  QuizController@store  (validates title)
            →  Quiz::create()
            →  MySQL: INSERT INTO quizzes
            →  Redirect to quiz detail page
```

### Creating a Question

```
Admin Form  →  POST /admin/quizzes/{quiz}/questions
            →  QuestionController@store
            →  Load QuestionType record from DB
            →  Validate: baseRules() + handler->validationRules()
            →  saveQuestion(): INSERT INTO questions
            →  handler->store(): INSERT INTO options  (or store correct_answer as JSON)
            →  Redirect to quiz detail page
```

### Submitting a Quiz (Scoring Pipeline)

```
User Form   →  POST /quizzes/{quiz}/submit
            →  UserQuizController@submit
            →  Build validation rules: handler->answerValidationRules() per question
            →  Validate submitted answers
            →  DB::transaction() begins
            →  Attempt::create()
            →  For each question:
                  handler->prepareAnswer()     ← normalise submitted value
                  handler->isAnswerCorrect()   ← evaluate correctness
                  marksFor($question)          ← get mark value (default: 1)
                  Answer::create()             ← store answer_data as JSON
            →  attempt->update(summary)        ← store score, total, percentage
            →  transaction commits
            →  Redirect to result page
```

### Viewing Profile

```
GET /profile
    →  UserQuizController@profile
    →  Read quiz_user_email from session
    →  Query attempts by participant_email
    →  Load attempted quizzes
    →  Load latest 3 attempts
    →  Load quizzes not yet attempted
    →  Render profile.blade.php
```

---

## 7. Database Design

### Tables and Their Purpose

**`quizzes`**
Stores quiz title and description. The root of all quiz content.

**`question_types`**
Stores question type name, slug, and handler class name. This is what connects a database record to PHP behaviour. Example: a row with `handler = "App\QuestionTypes\SingleChoiceQuestionType"`.

**`questions`**
Stores question text, optional image path, optional video URL, marks, display position, a foreign key to the quiz, a foreign key to the question type, and a JSON `correct_answer` field for non-option types.

**`options`**
Stores option text, optional image path, display position, and an `is_correct` boolean. Belongs to a question. Used by Binary, Single Choice, and Multiple Choice types.

**`attempts`**
Stores participant name, participant email, quiz foreign key, submitted timestamp, and a JSON `summary` field containing `score`, `total`, and `percentage`.

**`answers`**
Stores a foreign key to the attempt, a foreign key to the question, and a JSON `answer_data` field containing the submitted answer, correctness flag, awarded marks, and possible marks.

### Relationships

```
Quiz ──< Question >── QuestionType
          │
          └──< Option

Quiz ──< Attempt ──< Answer >── Question
```

- A `Quiz` has many `Questions` and many `Attempts`.
- A `Question` belongs to a `Quiz` and a `QuestionType`, and has many `Options`.
- An `Attempt` belongs to a `Quiz` and has many `Answers`.
- An `Answer` belongs to an `Attempt` and a `Question`.

### Cascade Deletes

- Deleting a `Quiz` cascades to delete its `Questions` and `Attempts`.
- Deleting a `Question` cascades to delete its `Options` and `Answers`.

This keeps the database clean without requiring manual cleanup in application code.

### JSON Fields and Why They Exist

| Field | Table | Reason |
|---|---|---|
| `correct_answer` | `questions` | Stores numeric or text answer keys for non-option types. Shape varies by type. |
| `summary` | `attempts` | Stores `{score, total, percentage}` as a compact result record. |
| `answer_data` | `answers` | Stores submitted answer value, correctness, and marks. Shape differs by type. |

Eloquent model casts handle JSON serialisation and deserialisation automatically, so controllers and handlers work with plain PHP arrays.

---

## 8. Question Type Handler Architecture

### The Problem Being Solved

Five question types need different behaviour for:

- Admin form validation
- Admin answer key storage
- Admin form configuration (which fields to show)
- User answer validation
- User answer normalisation
- User answer correctness evaluation
- Which Blade partial to render for user input

Without a structured solution, every controller would contain logic like this:

```php
if ($type === 'single_choice') {
    // validate single choice answer
} elseif ($type === 'multiple_choice') {
    // validate multiple choice answer
} elseif ($type === 'number_input') {
    // validate number input
}
```

This pattern is fragile. Adding a sixth question type means editing every controller that has this check.

### The Solution: Strategy Pattern

The handler system is a direct application of the Strategy design pattern. In this pattern, a family of algorithms (question type behaviours) are each encapsulated in their own class, and the correct one is selected at runtime.

The `QuestionTypeHandler` interface acts as the contract. Every handler must implement these methods:

| Method | Used By |
|---|---|
| `validationRules()` | Admin question form validation |
| `validationAttributes()` | Human-readable field names for admin errors |
| `store()` | Storing type-specific answer data after save |
| `formConfig()` | JSON config telling the admin form what fields to show |
| `answerValidationRules()` | User answer submission validation |
| `answerValidationAttributes()` | Human-readable field names for user errors |
| `prepareAnswer()` | Normalising the submitted user answer |
| `isAnswerCorrect()` | Evaluating whether the answer is correct |
| `answerView()` | Path to the Blade partial for the answer input field |

### How It Works at Runtime

The `question_types` table stores the handler class name for each type. The `QuestionType` model exposes a `handler()` method that resolves the class through Laravel's service container:

```php
$handler = $question->questionType->handler();
```

Controllers never check the question type name. They just call the same interface methods and the correct behaviour is applied automatically.

### The StoresQuestionOptions Trait

Binary, Single Choice, and Multiple Choice all manage options. Rather than duplicating option-handling code across three handler classes, shared behaviour is extracted into the `StoresQuestionOptions` trait. This includes:

- Validating minimum and maximum option counts
- Filtering empty option rows
- Replacing old options with new ones on update
- Validating that submitted option IDs belong to the correct question
- Preparing and comparing selected option sets

### Current Handler Implementations

| Handler | Behaviour |
|---|---|
| `BinaryQuestionType` | Exactly 2 options, exactly 1 correct. Shares radio button view with Single Choice. |
| `SingleChoiceQuestionType` | At least 2 options, exactly 1 correct. Radio button input. |
| `MultipleChoiceQuestionType` | At least 2 options, at least 1 correct. Exact-match scoring. Checkbox input. |
| `NumberInputQuestionType` | Stores numeric correct answer. Compares with floating point tolerance. |
| `TextInputQuestionType` | Stores text correct answer. Trims and lowercases before comparison. |

### How to Add a New Question Type

Adding a new type requires no changes to any existing controller.

1. Create a handler class in `app/QuestionTypes` and implement `QuestionTypeHandler`.
2. Add the new type row to `QuestionTypeSeeder` with the handler class name.
3. Add a user answer Blade partial in `resources/views/user/partials/` if the input UI is new.
4. Run the seeder:

```bash
php artisan db:seed --class=QuestionTypeSeeder
```

The controllers, validation pipeline, and scoring loop will pick up the new type automatically.

---

## 9. Key Components Breakdown

### Controllers

**`LoginPageController`**
Manages login and logout for both admin and user. On user login, validates optional email, creates a UUID-backed guest email if none is provided, and stores session identity.

**`Admin\QuizController`**
Full CRUD for quizzes. Loads question counts on index. Redirects to quiz detail after create/update.

**`Admin\QuestionController`**
The most complex admin controller. Combines base validation rules with handler-specific rules. Saves common question fields, then delegates type-specific storage to the handler. Enforces that a question belongs to the correct quiz before allowing edit or delete.

**`UserQuizController`**
Handles quiz listing, quiz attempt form, answer submission (with scoring), result display, and profile display. The `submit()` method contains the full scoring pipeline inside a database transaction.

### Models

| Model | Table | Key Behaviour |
|---|---|---|
| `Quiz` | `quizzes` | Has many `Questions`, has many `Attempts` |
| `Question` | `questions` | Belongs to `Quiz` and `QuestionType`. `correct_answer` cast to array. |
| `QuestionType` | `question_types` | Exposes `handler()` method to resolve handler class |
| `Option` | `options` | `is_correct` cast to boolean |
| `Attempt` | `attempts` | `summary` cast to array |
| `Answer` | `answers` | `answer_data` cast to array |

### Routes

Defined in `routes/web.php`. Key groupings:

- Landing and login/logout routes
- User quiz routes (`/quizzes`, `/quizzes/{quiz}`, submit, result, profile)
- Admin resource routes for quizzes and nested routes for questions

Nested question routes (`/admin/quizzes/{quiz}/questions/{question}`) enforce quiz ownership context at the URL level.

### Views

Blade templates are organised by role:

```
resources/views/
├── layouts/
├── landing.blade.php
├── admin/
│   ├── quizzes/
│   └── questions/
│       └── _form.blade.php       ← Dynamic question form
└── user/
    ├── quizzes/
    │   ├── index.blade.php
    │   ├── show.blade.php        ← Attempt form, uses handler answerView()
    │   └── result.blade.php
    ├── partials/
    │   ├── single-option.blade.php
    │   ├── multiple-option.blade.php
    │   ├── number.blade.php
    │   └── text.blade.php
    └── profile.blade.php
```

The key line in the quiz attempt view is:

```php
@include($question->questionType->handler()->answerView())
```

This means the view has no knowledge of question type specifics. The handler decides how each question is rendered.

---

## 10. Edge Cases & Validation Strategy

### Input Validation

| Input | Rule |
|---|---|
| Quiz title | Required |
| Question type | Must exist in `question_types` table |
| Question image | Must be an image file, max 2 MB |
| Video URL | Must be a valid URL from YouTube or Vimeo only |
| Marks | Non-negative integer |
| Position | Minimum 1 |
| User email on login | Valid email format if provided |

### Question Type Validation

| Type | Rule |
|---|---|
| Binary | Exactly 2 options, exactly 1 correct |
| Single Choice | At least 2 options, exactly 1 correct |
| Multiple Choice | At least 2 options, at least 1 correct |
| Number Input | Numeric correct answer required |
| Text Input | Non-empty text correct answer required |

### Answer Submission Validation

- Option IDs submitted by the user are validated to belong to the specific question being answered. A user cannot submit an option from a different question.
- Multiple choice selections are deduplicated and sorted before evaluation to prevent duplicate submissions affecting scoring.
- Missing required answers are caught before any database writes occur.

### Scoring Edge Cases

- **Marks not set:** If `questions.marks` is null or zero, `marksFor()` defaults to 1.
- **Multiple choice:** Exact-match scoring — the submitted set of option IDs must precisely equal the correct set. One missed or extra selection counts as wrong.
- **Number input:** Comparison uses a tolerance of `0.00001` to handle floating point representation issues.
- **Text input:** Submitted text is trimmed and lowercased before comparison, making the check case-insensitive and whitespace-tolerant.

### Data Integrity

- A database transaction wraps the entire submission pipeline. If any answer fails to save, the whole attempt is rolled back. The database never holds a partial attempt.
- Admin question edits preserve the existing image path if no new image is uploaded. If the admin checks "remove image," the path is cleared.
- `ensureQuestionBelongsToQuiz()` in `QuestionController` aborts with 404 if a question is accessed through the wrong quiz URL.

---

## 11. Trade-offs

### Simplicity vs Security

Login is easy to implement and explains the navigation flow clearly. It is not secure. Admin routes are completely unprotected. In a production system, this trade-off is unacceptable. Here, it was the explicit requirement.

### Modular Handlers vs Flat Controller Logic

The handler system adds extra files and a layer of indirection. The payoff is that controllers stay clean, question types are self-contained, and adding a new type requires no edits to existing code. For five types, the overhead is worth it. For one or two types, it might be overkill.

### JSON Fields vs Strict Schema

JSON fields are flexible and require no schema changes when data shape evolves slightly. The trade-off is that JSON columns are less queryable than standard columns. Filtering or sorting by fields inside JSON requires database-specific functions. For reporting or analytics at scale, this becomes a limitation.

### All-at-Once Submission vs Progressive Saving

Submitting all answers together is simple to build and test, and the transaction keeps the data clean. The cost is that a user who loses their connection mid-attempt loses all progress. A progressive saving model would prevent this but adds significant complexity.

### All-or-Nothing Multiple Choice Scoring vs Partial Credit

Exact-match scoring is deterministic and easy to test. Partial credit requires rules about how many correct options equal how many marks, which introduces ambiguity and additional configuration.

### Plain Textarea vs Rich Text Editor

A plain textarea is dependency-free and easy for a junior developer to reason about. A rich text editor is easier for admins to use but introduces sanitisation requirements, dependency updates, and potential XSS risk if output is rendered unsanitised.

---

## 12. Limitations

### Authentication and Authorization

There is no real authentication. Anyone can access the admin panel by navigating directly to `/admin/quizzes`. There is no authorization layer, so there is no role enforcement. Any user can view any attempt result URL if they know the ID.

### Security Gaps

- **HTML injection:** Question text accepts HTML and is rendered as raw HTML on the quiz page. A malicious admin could inject scripts. In production, HTML output must be sanitised before rendering.
- **Result ownership:** The result page does not verify that the viewing user owns the attempt. Any user who guesses or knows an attempt ID can view it.
- **Guest identity fragility:** User profile grouping relies on a session-stored email. Clearing the session or switching browsers breaks the connection to previous attempts.

### Media Management

Deleted or replaced question images are not cleaned up from storage. Old files accumulate on disk. There is no image resizing, virus scanning, or cloud storage integration.

### Scalability

The current design works well at small to medium scale. For high traffic, the following are missing: database indexing on `participant_email`, `quiz_id`, and `submitted_at`; pagination on admin and user list pages; background job processing for any deferred work; and query optimisation for the profile page which runs multiple queries per request.

---

## 13. Future Improvements

### Authentication and Authorization

Replace login with Laravel authentication (Breeze or a custom implementation). Add role-based middleware to protect admin routes. Verify result and attempt ownership before displaying.

### HTML Sanitisation

Pass question text through an HTML sanitiser (such as HTMLPurifier) before rendering, to prevent script injection.

### Per-Question Result Feedback

After submission, show the user which questions they got right and wrong, and what the correct answers were.

### Partial Scoring for Multiple Choice

Allow partial marks when a user selects some but not all correct options. This requires a configurable marks-per-correct-option rule at the question level.

### Quiz Draft/Published Status

Add a status field to quizzes so unfinished quizzes are not visible to users until explicitly published.

### Media Cleanup

When a question image is removed or replaced, delete the old file from storage. Consider moving to cloud storage for scalability.

### Timed Quizzes

Record a `started_at` timestamp when the user opens a quiz. Enforce a time limit on submission.

### Database Indexing

Add indexes on `participant_email` in `attempts`, and on `quiz_id` and `submitted_at` for efficient profile queries.

### Admin Pagination and Search

Add search and pagination to the admin quiz list to handle large numbers of quizzes.

### Stronger Test Coverage

Extend tests to cover: cascade deletes, guest profile grouping, result ownership, video URL edge cases, image removal, and concurrent submission edge cases.

---

