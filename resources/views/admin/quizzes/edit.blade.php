@extends('layouts.admin')

@section('title', 'Edit Quiz')

@section('content')
    <div class="page-header">
        <h1>Edit Quiz</h1>
        <a class="button secondary" href="{{ route('admin.quizzes.show', $quiz) }}">Back to Quiz</a>
    </div>

    @include('admin.quizzes._form', [
        'action' => route('admin.quizzes.update', $quiz),
        'method' => 'PUT',
        'buttonText' => 'Save Quiz',
    ])
@endsection
