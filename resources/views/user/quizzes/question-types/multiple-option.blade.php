@php
    $selectedAnswers = array_map('strval', old("answers.{$question->id}", []));
@endphp

<div class="stack" data-multiple-choice>
    <p class="help"><span data-selected-count>0</span> option(s) selected</p>

    @foreach ($question->options as $option)
        <label class="option">
            <input
                type="checkbox"
                name="answers[{{ $question->id }}][]"
                value="{{ $option->id }}"
                @checked(in_array((string) $option->id, $selectedAnswers, true))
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
