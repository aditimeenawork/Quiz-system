@extends('layouts.public')

@section('title', $quiz->title)

@section('topbar-actions')
    @include('user._topbar')
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ $quiz->title }}</h1>
            @if ($quiz->description)
                <p>{{ $quiz->description }}</p>
            @endif
        </div>
        <a class="button secondary" href="{{ route('quizzes.index') }}">Back to Quizzes</a>
    </div>

    @if ($quiz->questions->isEmpty())
        <div class="panel">
            <p>This quiz does not have questions yet.</p>
        </div>
    @else
        <form class="stack" method="POST" action="{{ route('quizzes.submit', $quiz) }}">
            @csrf

            @foreach ($quiz->questions as $question)
                <section class="question stack" data-question>
                    <div>
                        <p class="help">Question {{ $loop->iteration }} of {{ $quiz->questions->count() }} | {{ $question->marks ?: 1 }} mark(s)</p>
                        <div>{!! $question->question_text !!}</div>

                        @if ($question->image_path)
                            <img class="question-media" src="{{ asset('storage/'.$question->image_path) }}" alt="Question image">
                        @endif

                        @if ($question->video_url)
                            <p><a href="{{ $question->video_url }}" target="_blank">Open video</a></p>
                        @endif
                    </div>

                    @include($question->questionType->handler()->answerView(), ['question' => $question])
                </section>
            @endforeach

            <div class="actions">
                <button class="button" type="submit">Submit Answers</button>
            </div>
        </form>
    @endif
@endsection

@section('scripts')
    <script>
        document.querySelectorAll('[data-multiple-choice]').forEach((group) => {
            const counter = group.querySelector('[data-selected-count]');

            function updateCount() {
                const checkedCount = group.querySelectorAll('input[type="checkbox"]:checked').length;
                counter.textContent = String(checkedCount);
            }

            group.addEventListener('change', updateCount);
            updateCount();
        });
    </script>
@endsection
