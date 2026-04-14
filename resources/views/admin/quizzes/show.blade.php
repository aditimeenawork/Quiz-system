@extends('layouts.admin')

@section('title', $quiz->title)

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ $quiz->title }}</h1>
            @if ($quiz->description)
                <p>{{ $quiz->description }}</p>
            @endif
        </div>
        <div class="actions">
            <a class="button secondary" href="{{ route('admin.quizzes.index') }}">Back to Quizzes</a>
            <a class="button secondary" href="{{ route('admin.quizzes.edit', $quiz) }}">Edit Quiz</a>
            <a class="button" href="{{ route('admin.quizzes.questions.create', $quiz) }}">Add Question</a>
        </div>
    </div>

    <div class="panel">
        <h2>Questions</h2>

        @if ($quiz->questions->isEmpty())
            <p>No questions yet.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Position</th>
                        <th>Question</th>
                        <th>Type</th>
                        <th>Marks</th>
                        <th>Answer Key</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($quiz->questions as $question)
                        <tr>
                            <td>{{ $question->position }}</td>
                            <td>
                                {{ Str::limit(strip_tags($question->question_text), 110) }}
                                @if ($question->image_path)
                                    <br>
                                    <a href="{{ asset('storage/'.$question->image_path) }}" target="_blank">Question image</a>
                                @endif
                                @if ($question->video_url)
                                    <br>
                                    <a href="{{ $question->video_url }}" target="_blank">Video</a>
                                @endif
                            </td>
                            <td>{{ $question->questionType->name }}</td>
                            <td>{{ $question->marks ?? '-' }}</td>
                            <td>
                                @if ($question->options->isNotEmpty())
                                    @foreach ($question->options as $option)
                                        <div>
                                            @if ($option->is_correct)
                                                <strong>Correct:</strong>
                                            @endif
                                            {{ $option->text ?: 'Image option' }}
                                        </div>
                                    @endforeach
                                @else
                                    {{ data_get($question->correct_answer, 'value', '-') }}
                                @endif
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="button secondary" href="{{ route('admin.quizzes.questions.edit', [$quiz, $question]) }}">Edit</a>
                                    <form method="POST" action="{{ route('admin.quizzes.questions.destroy', [$quiz, $question]) }}" onsubmit="return confirm('Delete this question?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="button danger" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
