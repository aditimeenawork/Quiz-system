<?php

namespace Database\Seeders;

use App\Models\QuestionType;
use App\QuestionTypes\BinaryQuestionType;
use App\QuestionTypes\MultipleChoiceQuestionType;
use App\QuestionTypes\NumberInputQuestionType;
use App\QuestionTypes\SingleChoiceQuestionType;
use App\QuestionTypes\TextInputQuestionType;
use Illuminate\Database\Seeder;

class QuestionTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['name' => 'Binary', 'slug' => 'binary', 'handler_class' => BinaryQuestionType::class],
            ['name' => 'Single Choice', 'slug' => 'single_choice', 'handler_class' => SingleChoiceQuestionType::class],
            ['name' => 'Multiple Choice', 'slug' => 'multiple_choice', 'handler_class' => MultipleChoiceQuestionType::class],
            ['name' => 'Number Input', 'slug' => 'number_input', 'handler_class' => NumberInputQuestionType::class],
            ['name' => 'Text Input', 'slug' => 'text_input', 'handler_class' => TextInputQuestionType::class],
        ];

        foreach ($types as $type) {
            QuestionType::updateOrCreate(
                ['slug' => $type['slug']],
                $type
            );
        }
    }
}
