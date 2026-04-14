@extends('layouts.public')

@section('title', 'Profile')

@section('topbar-actions')
    @include('user._topbar')
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ $name }}'s Profile</h1>
            <p class="help">Your quiz activity in this no-auth session.</p>
        </div>
        <a class="button secondary" href="{{ route('quizzes.index') }}">Back to Quizzes</a>
    </div>

    <div class="stack">
        <section class="panel stack">
            <h2>Last 3 Attempts</h2>

            @if ($lastAttempts->isEmpty())
                <p>No attempts yet.</p>
            @else
                @foreach ($lastAttempts as $attempt)
                    <div>
                        <strong>{{ $attempt->quiz->title }}</strong>
                        <p>
                            Marks:
                            {{ data_get($attempt->summary, 'score', 0) }}/{{ data_get($attempt->summary, 'total', 0) }}
                            ({{ data_get($attempt->summary, 'percentage', 0) }}%)
                        </p>
                        <p class="help">{{ optional($attempt->submitted_at)->format('M d, Y H:i') }}</p>
                    </div>
                @endforeach
            @endif
        </section>

        <section class="panel stack">
            <h2>Quizzes Attempted</h2>

            @if ($attemptedQuizzes->isEmpty())
                <p>You have not attempted any quizzes yet.</p>
            @else
                @foreach ($attemptedQuizzes as $quiz)
                    <div class="actions">
                        <div>
                            <strong>{{ $quiz->title }}</strong>
                            <p class="help">{{ $quiz->questions_count }} question(s)</p>
                        </div>
                        <a class="button secondary" href="{{ route('quizzes.show', $quiz) }}">Reattempt Quiz</a>
                    </div>
                @endforeach
            @endif
        </section>

        <section class="panel stack">
            <h2>Quizzes Not Yet Attempted</h2>

            @if ($notAttemptedQuizzes->isEmpty())
                <p>You have attempted every available quiz.</p>
            @else
                @foreach ($notAttemptedQuizzes as $quiz)
                    <div class="actions">
                        <div>
                            <strong>{{ $quiz->title }}</strong>
                            <p class="help">{{ Str::limit($quiz->description ?: 'No description added.', 120) }}</p>
                        </div>
                        <a class="button secondary" href="{{ route('quizzes.show', $quiz) }}">Start Quiz</a>
                    </div>
                @endforeach
            @endif
        </section>
    </div>
@endsection
