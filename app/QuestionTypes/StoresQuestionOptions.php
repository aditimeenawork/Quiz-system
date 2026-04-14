<?php

namespace App\QuestionTypes;

use App\Models\Question;
use Illuminate\Http\UploadedFile;

trait StoresQuestionOptions
{
    protected function optionRules(int $min, ?int $max = null): array
    {
        return [
            'options' => [
                'required',
                'array',
                function (string $attribute, mixed $value, callable $fail) use ($min, $max): void {
                    $count = count($this->filledOptions((array) $value));

                    if ($count < $min) {
                        $fail("Please add at least {$min} option(s).");
                    }

                    if ($max !== null && $count > $max) {
                        $fail("Please add no more than {$max} option(s).");
                    }
                },
            ],
            'options.*.text' => ['nullable', 'string', 'max:1000'],
            'options.*.image' => ['nullable', 'image', 'max:2048'],
            'options.*.existing_image_path' => ['nullable', 'string', 'max:255'],
            'options.*.remove_image' => ['nullable', 'boolean'],
            'options.*.position' => ['nullable', 'integer', 'min:1'],
        ];
    }

    protected function optionIndexRule(): callable
    {
        return function (string $attribute, mixed $value, callable $fail): void {
            $options = request()->all()['options'] ?? [];
            $validIndexes = array_keys($this->filledOptions((array) $options));

            if (! in_array((string) $value, array_map('strval', $validIndexes), true)) {
                $fail('Please choose a correct answer from the available options.');
            }
        };
    }

    protected function filledOptions(array $options): array
    {
        return array_filter(
            $options,
            fn (mixed $option): bool => is_array($option) && $this->hasOptionContent($option)
        );
    }

    protected function replaceOptions(Question $question, array $data, array $correctIndexes): void
    {
        $question->options()->delete();

        foreach (($data['options'] ?? []) as $index => $option) {
            if (! $this->hasOptionContent((array) $option)) {
                continue;
            }

            $imagePath = $option['existing_image_path'] ?? null;

            if (! empty($option['remove_image'])) {
                $imagePath = null;
            }

            if (($option['image'] ?? null) instanceof UploadedFile) {
                $imagePath = $option['image']->store('quiz-option-images', 'public');
            }

            $question->options()->create([
                'text' => trim((string) ($option['text'] ?? '')) ?: null,
                'image_path' => $imagePath,
                'is_correct' => in_array((string) $index, $correctIndexes, true),
                'position' => (int) ($option['position'] ?? 1),
            ]);
        }
    }

    protected function singleOptionAnswerRules(Question $question): array
    {
        return [
            "answers.{$question->id}" => ['required', 'integer', $this->optionBelongsToQuestionRule($question)],
        ];
    }

    protected function multipleOptionAnswerRules(Question $question): array
    {
        return [
            "answers.{$question->id}" => ['required', 'array', 'min:1'],
            "answers.{$question->id}.*" => ['integer', $this->optionBelongsToQuestionRule($question)],
        ];
    }

    protected function optionAnswerAttributes(Question $question): array
    {
        return [
            "answers.{$question->id}" => "answer for question {$question->position}",
            "answers.{$question->id}.*" => "answer option for question {$question->position}",
        ];
    }

    protected function prepareSingleOptionAnswer(Question $question, array $data): array
    {
        return [
            'option_ids' => [(int) data_get($data, "answers.{$question->id}")],
        ];
    }

    protected function prepareMultipleOptionAnswer(Question $question, array $data): array
    {
        $optionIds = array_map('intval', data_get($data, "answers.{$question->id}", []));
        sort($optionIds);

        return [
            'option_ids' => array_values(array_unique($optionIds)),
        ];
    }

    protected function singleOptionIsCorrect(Question $question, array $answerData): bool
    {
        return $this->correctOptionIds($question) === ($answerData['option_ids'] ?? []);
    }

    protected function multipleOptionIsCorrect(Question $question, array $answerData): bool
    {
        $correctOptionIds = $this->correctOptionIds($question);
        $selectedOptionIds = array_map('intval', $answerData['option_ids'] ?? []);
        sort($selectedOptionIds);

        return $correctOptionIds === array_values(array_unique($selectedOptionIds));
    }

    private function optionBelongsToQuestionRule(Question $question): callable
    {
        return function (string $attribute, mixed $value, callable $fail) use ($question): void {
            $optionIds = $question->options->pluck('id')->map(fn (int $id): string => (string) $id)->all();

            if (! in_array((string) $value, $optionIds, true)) {
                $fail('Please choose one of the listed options.');
            }
        };
    }

    private function correctOptionIds(Question $question): array
    {
        $optionIds = $question->options
            ->where('is_correct', true)
            ->pluck('id')
            ->map(fn (int $id): int => $id)
            ->all();

        sort($optionIds);

        return $optionIds;
    }

    private function hasOptionContent(array $option): bool
    {
        $hasText = trim((string) ($option['text'] ?? '')) !== '';
        $hasNewImage = ($option['image'] ?? null) instanceof UploadedFile;
        $hasExistingImage = ! empty($option['existing_image_path']) && empty($option['remove_image']);

        return $hasText || $hasNewImage || $hasExistingImage;
    }
}
