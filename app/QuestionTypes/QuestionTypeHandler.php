<?php

namespace App\QuestionTypes;

use App\Models\Question;

interface QuestionTypeHandler
{
    public function validationRules(): array;

    public function validationAttributes(): array;

    public function store(Question $question, array $data): void;

    public function formConfig(): array;

    public function answerValidationRules(Question $question): array;

    public function answerValidationAttributes(Question $question): array;

    public function prepareAnswer(Question $question, array $data): array;

    public function isAnswerCorrect(Question $question, array $answerData): bool;

    public function answerView(): string;
}
