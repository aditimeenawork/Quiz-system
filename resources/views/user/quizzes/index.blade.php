@extends('layouts.public')

@section('title', 'Available Quizzes')

@section('topbar-actions')
    @include('user._topbar')
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1>Available Quizzes</h1>
            <p class="help">Select a quiz to start.</p>
        </div>
        <a class="button secondary" href="{{ route('landing') }}">Back</a>
    </div>

    @if ($quizzes->isEmpty())
        <div class="panel">
            <p>No quizzes are available yet.</p>
        </div>
    @else
        <div class="grid">
            @foreach ($quizzes as $quiz)
                <section class="panel stack">
                    <div>
                        <h2>{{ $quiz->title }}</h2>
                        <p>{{ Str::limit($quiz->description ?: 'No description added.', 120) }}</p>
                        <p class="help">{{ $quiz->questions_count }} question(s)</p>
                    </div>
                    <a class="button" href="{{ route('quizzes.show', $quiz) }}">Start Quiz</a>
                </section>
            @endforeach
        </div>

        {{ $quizzes->links() }}
    @endif
@endsection
