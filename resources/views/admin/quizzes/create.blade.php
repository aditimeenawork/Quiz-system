@extends('layouts.admin')

@section('title', 'Create Quiz')

@section('content')
    <div class="page-header">
        <h1>Create Quiz</h1>
        <a class="button secondary" href="{{ route('admin.quizzes.index') }}">Back to Quizzes</a>
    </div>

    @include('admin.quizzes._form', [
        'action' => route('admin.quizzes.store'),
        'method' => 'POST',
        'buttonText' => 'Create Quiz',
    ])
@endsection
