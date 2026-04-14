<?php

namespace App\QuestionTypes;

use App\Models\Question;

class MultipleChoiceQuestionType implements QuestionTypeHandler
{
    use StoresQuestionOptions;

    public function validationRules(): array
    {
        return array_merge($this->optionRules(2), [
            'correct_options' => ['required', 'array', 'min:1'],
            'correct_options.*' => [$this->optionIndexRule()],
        ]);
    }

    public function validationAttributes(): array
    {
        return [
            'correct_options' => 'correct answers',
            'correct_options.*' => 'correct answer',
            'options.*.text' => 'option text',
            'options.*.image' => 'option image',
        ];
    }

    public function store(Question $question, array $data): void
    {
        $question->update(['correct_answer' => null]);
        $this->replaceOptions($question, $data, array_map('strval', $data['correct_options']));
    }

    public function formConfig(): array
    {
        return [
            'uses_options' => true,
            'min_options' => 2,
            'max_options' => null,
            'correct_mode' => 'multiple',
            'default_options' => ['', ''],
        ];
    }

    public function answerValidationRules(Question $question): array
    {
        return $this->multipleOptionAnswerRules($question);
    }

    public function answerValidationAttributes(Question $question): array
    {
        return $this->optionAnswerAttributes($question);
    }

    public function prepareAnswer(Question $question, array $data): array
    {
        return $this->prepareMultipleOptionAnswer($question, $data);
    }

    public function isAnswerCorrect(Question $question, array $answerData): bool
    {
        return $this->multipleOptionIsCorrect($question, $answerData);
    }

    public function answerView(): string
    {
        return 'user.quizzes.question-types.multiple-option';
    }
}
