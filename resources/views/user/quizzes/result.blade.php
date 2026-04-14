@extends('layouts.public')

@section('title', 'Quiz Result')

@section('topbar-actions')
    @include('user._topbar')
@endsection

@section('content')
    @php
        $summary = $attempt->summary ?? ['score' => 0, 'total' => 0, 'percentage' => 0];
    @endphp

    <div class="page-header">
        <div>
            <h1>Result</h1>
            <p class="help">{{ $attempt->quiz->title }}</p>
        </div>
        <a class="button secondary" href="{{ route('quizzes.index') }}">Back to Quizzes</a>
    </div>

    <section class="panel stack">
        <p class="score">{{ $summary['score'] }}/{{ $summary['total'] }}</p>
        <p>{{ $summary['percentage'] }}%</p>
        <p class="help">Submitted {{ optional($attempt->submitted_at)->format('M d, Y H:i') }}</p>
    </section>
@endsection
