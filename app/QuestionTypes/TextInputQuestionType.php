<?php

namespace App\QuestionTypes;

use App\Models\Question;
use Illuminate\Support\Str;

class TextInputQuestionType implements QuestionTypeHandler
{
    public function validationRules(): array
    {
        return [
            'correct_answer' => ['required', 'string', 'max:1000'],
        ];
    }

    public function validationAttributes(): array
    {
        return [
            'correct_answer' => 'correct text answer',
        ];
    }

    public function store(Question $question, array $data): void
    {
        $question->options()->delete();
        $question->update([
            'correct_answer' => ['value' => $data['correct_answer']],
        ]);
    }

    public function formConfig(): array
    {
        return [
            'uses_options' => false,
            'correct_mode' => 'text',
            'answer_label' => 'Correct text answer',
        ];
    }

    public function answerValidationRules(Question $question): array
    {
        return [
            "answers.{$question->id}" => ['required', 'string', 'max:1000'],
        ];
    }

    public function answerValidationAttributes(Question $question): array
    {
        return [
            "answers.{$question->id}" => "answer for question {$question->position}",
        ];
    }

    public function prepareAnswer(Question $question, array $data): array
    {
        return [
            'value' => trim((string) data_get($data, "answers.{$question->id}")),
        ];
    }

    public function isAnswerCorrect(Question $question, array $answerData): bool
    {
        $correctAnswer = Str::lower(trim((string) data_get($question->correct_answer, 'value')));
        $submittedAnswer = Str::lower(trim((string) ($answerData['value'] ?? '')));

        return $correctAnswer === $submittedAnswer;
    }

    public function answerView(): string
    {
        return 'user.quizzes.question-types.text';
    }
}
