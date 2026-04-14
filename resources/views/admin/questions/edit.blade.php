@extends('layouts.admin')

@section('title', 'Edit Question')

@section('content')
    <div class="page-header">
        <h1>Edit Question</h1>
        <a class="button secondary" href="{{ route('admin.quizzes.show', $quiz) }}">Back to Quiz</a>
    </div>

    @include('admin.questions._form', [
        'action' => route('admin.quizzes.questions.update', [$quiz, $question]),
        'method' => 'PUT',
        'buttonText' => 'Save Question',
    ])
@endsection
