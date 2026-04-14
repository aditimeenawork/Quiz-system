<div>
    <input
        type="text"
        name="answers[{{ $question->id }}]"
        value="{{ old("answers.{$question->id}") }}"
        placeholder="Enter your answer"
    >
</div>
