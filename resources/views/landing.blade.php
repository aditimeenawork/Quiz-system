@extends('layouts.public')

@section('title', 'Quiz Home')

@section('content')
    <div class="page-header">
        <div>
            <h1>Quiz Management System</h1>
            <p class="help">Choose where you want to go.</p>
        </div>
    </div>

    <div class="role-grid">
        <section class="role-section role-section-admin stack" aria-labelledby="admin-section-title">
            <div>
                <p class="eyebrow">Admin Section</p>
                <h2 id="admin-section-title">Admin Panel</h2>
            </div>

            <p>Create quizzes, add questions, set correct answers, and manage options.</p>

            <ul class="section-list">
                <li>Create and update quizzes</li>
                <li>Add questions and answer options</li>
                <li>Set marks and correct answers</li>
            </ul>

            <div class="actions">
                <a class="button" href="{{ route('admin.login') }}">Go to Admin Panel</a>
            </div>
        </section>

        <section class="role-section role-section-user stack" aria-labelledby="user-section-title">
            <div>
                <p class="eyebrow">User Section</p>
                <h2 id="user-section-title">User Quiz Section</h2>
            </div>

            <p>Pick a quiz, submit your answers, and view your score.</p>

            <ul class="section-list">
                <li>Browse available quizzes</li>
                <li>Submit answers</li>
                <li>Review scores and profile history</li>
            </ul>

            <div class="actions">
                <a class="button" href="{{ route('user.login') }}">Go to User Quiz Section</a>
            </div>
        </section>
    </div>
@endsection
