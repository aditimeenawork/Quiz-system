<?php

namespace App\QuestionTypes;

use App\Models\Question;

class SingleChoiceQuestionType implements QuestionTypeHandler
{
    use StoresQuestionOptions;

    public function validationRules(): array
    {
        return array_merge($this->optionRules(2), [
            'correct_option' => ['required', $this->optionIndexRule()],
        ]);
    }

    public function validationAttributes(): array
    {
        return [
            'correct_option' => 'correct answer',
            'options.*.text' => 'option text',
            'options.*.image' => 'option image',
        ];
    }

    public function store(Question $question, array $data): void
    {
        $question->update(['correct_answer' => null]);
        $this->replaceOptions($question, $data, [(string) $data['correct_option']]);
    }

    public function formConfig(): array
    {
        return [
            'uses_options' => true,
            'min_options' => 2,
            'max_options' => null,
            'correct_mode' => 'single',
            'default_options' => ['', ''],
        ];
    }

    public function answerValidationRules(Question $question): array
    {
        return $this->singleOptionAnswerRules($question);
    }

    public function answerValidationAttributes(Question $question): array
    {
        return $this->optionAnswerAttributes($question);
    }

    public function prepareAnswer(Question $question, array $data): array
    {
        return $this->prepareSingleOptionAnswer($question, $data);
    }

    public function isAnswerCorrect(Question $question, array $answerData): bool
    {
        return $this->singleOptionIsCorrect($question, $answerData);
    }

    public function answerView(): string
    {
        return 'user.quizzes.question-types.single-option';
    }
}
