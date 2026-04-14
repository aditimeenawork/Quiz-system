<div class="stack">
    @foreach ($question->options as $option)
        <label class="option">
            <input
                type="radio"
                name="answers[{{ $question->id }}]"
                value="{{ $option->id }}"
                @checked((string) old("answers.{$question->id}") === (string) $option->id)
            >
            <span>
                {{ $option->text ?: 'Image option' }}
                @if ($option->image_path)
                    <img src="{{ asset('storage/'.$option->image_path) }}" alt="Option image">
                @endif
            </span>
        </label>
    @endforeach
</div>
