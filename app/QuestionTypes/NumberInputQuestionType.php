<?php

namespace App\QuestionTypes;

use App\Models\Question;

class NumberInputQuestionType implements QuestionTypeHandler
{
    public function validationRules(): array
    {
        return [
            'correct_answer' => ['required', 'numeric'],
        ];
    }

    public function validationAttributes(): array
    {
        return [
            'correct_answer' => 'correct number answer',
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
            'correct_mode' => 'number',
            'answer_label' => 'Correct number answer',
        ];
    }

    public function answerValidationRules(Question $question): array
    {
        return [
            "answers.{$question->id}" => ['required', 'numeric'],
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
            'value' => data_get($data, "answers.{$question->id}"),
        ];
    }

    public function isAnswerCorrect(Question $question, array $answerData): bool
    {
        $correctAnswer = (float) data_get($question->correct_answer, 'value');
        $submittedAnswer = (float) ($answerData['value'] ?? null);

        return abs($correctAnswer - $submittedAnswer) < 0.00001;
    }

    public function answerView(): string
    {
        return 'user.quizzes.question-types.number';
    }
}
