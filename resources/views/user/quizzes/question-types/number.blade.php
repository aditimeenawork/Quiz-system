<div>
    <input
        type="number"
        step="any"
        name="answers[{{ $question->id }}]"
        value="{{ old("answers.{$question->id}") }}"
        placeholder="Enter a number"
    >
</div>
