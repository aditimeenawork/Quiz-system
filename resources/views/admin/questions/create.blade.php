@extends('layouts.admin')

@section('title', 'Add Question')

@section('content')
    <div class="page-header">
        <h1>Add Question</h1>
        <a class="button secondary" href="{{ route('admin.quizzes.show', $quiz) }}">Back to Quiz</a>
    </div>

    @include('admin.questions._form', [
        'action' => route('admin.quizzes.questions.store', $quiz),
        'method' => 'POST',
        'buttonText' => 'Create Question',
    ])
@endsection
