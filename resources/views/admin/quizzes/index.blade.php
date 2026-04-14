@extends('layouts.admin')

@section('title', 'Quizzes')

@section('content')
    <div class="page-header">
        <div>
            <h1>Quizzes</h1>
            <p class="help">Create and manage quiz questions from one place.</p>
        </div>
        <a class="button" href="{{ route('admin.quizzes.create') }}">Create Quiz</a>
    </div>

    <div class="panel">
        @if ($quizzes->isEmpty())
            <p>No quizzes yet.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Description</th>
                        <th>Questions</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($quizzes as $quiz)
                        <tr>
                            <td><a href="{{ route('admin.quizzes.show', $quiz) }}">{{ $quiz->title }}</a></td>
                            <td>{{ Str::limit($quiz->description, 90) }}</td>
                            <td>{{ $quiz->questions_count }}</td>
                            <td>
                                <div class="actions">
                                    <a class="button secondary" href="{{ route('admin.quizzes.edit', $quiz) }}">Edit</a>
                                    <form method="POST" action="{{ route('admin.quizzes.destroy', $quiz) }}" onsubmit="return confirm('Delete this quiz?')">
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

            {{ $quizzes->links() }}
        @endif
    </div>
@endsection
