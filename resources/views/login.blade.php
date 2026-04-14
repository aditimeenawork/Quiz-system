@extends('layouts.public')

@section('title', $title)

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ $heading }}</h1>
        </div>
        <a class="button secondary" href="{{ route('landing') }}">Back to Home</a>
    </div>

    <form class="panel stack" method="POST" action="{{ $action }}">
        @csrf

        @if ($showNameField ?? false)
            <div class="stack">
                <label for="name">Name</label>
                <input id="name" name="name" type="text" placeholder="Your name">
            </div>
        @endif

        <div class="stack">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" placeholder="name@example.com">
        </div>

        <div class="stack">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" placeholder="Password">
        </div>


        <div class="actions">
            <button class="button" type="submit">{{ $buttonText }}</button>
        </div>
    </form>
@endsection
