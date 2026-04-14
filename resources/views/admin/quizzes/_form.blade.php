<form class="panel stack" method="POST" action="{{ $action }}">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="field">
        <label for="title">Title</label>
        <input id="title" name="title" type="text" value="{{ old('title', $quiz->title) }}" required>
    </div>

    <div class="field">
        <label for="description">Description</label>
        <textarea id="description" name="description">{{ old('description', $quiz->description) }}</textarea>
    </div>

    <div class="actions">
        <button class="button" type="submit">{{ $buttonText }}</button>
    </div>
</form>
