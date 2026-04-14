<div class="actions">
    <a class="topbar-button" href="{{ route('user.profile') }}">Profile</a>
    <a class="topbar-button" href="{{ route('quizzes.index') }}">Quizzes</a>
    <form method="POST" action="{{ route('user.logout') }}">
        @csrf
        <button type="submit">Logout</button>
    </form>
</div>
