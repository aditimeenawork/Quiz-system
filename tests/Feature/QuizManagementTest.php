<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\QuestionType;
use App\Models\Quiz;
use Database\Seeders\QuestionTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QuizManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(QuestionTypeSeeder::class);
    }

    public function test_admin_can_create_update_and_delete_a_quiz(): void
    {
        $createResponse = $this->post(route('admin.quizzes.store'), [
            'title' => 'Laravel Basics',
            'description' => 'Simple Laravel quiz.',
        ]);

        $quiz = Quiz::first();

        $createResponse->assertRedirect(route('admin.quizzes.show', $quiz));
        $this->assertDatabaseHas('quizzes', [
            'title' => 'Laravel Basics',
        ]);

        $this->put(route('admin.quizzes.update', $quiz), [
            'title' => 'Laravel Basics Updated',
            'description' => 'Updated description.',
        ])->assertRedirect(route('admin.quizzes.show', $quiz));

        $this->assertDatabaseHas('quizzes', [
            'id' => $quiz->id,
            'title' => 'Laravel Basics Updated',
        ]);

        $this->delete(route('admin.quizzes.destroy', $quiz))
            ->assertRedirect(route('admin.quizzes.index'));

        $this->assertDatabaseMissing('quizzes', [
            'id' => $quiz->id,
        ]);
    }

    public function test_admin_quiz_and_question_pages_render(): void
    {
        $quiz = Quiz::create([
            'title' => 'Rendered Quiz',
            'description' => 'This page should render.',
        ]);
        $type = QuestionType::where('slug', 'binary')->firstOrFail();
        $question = Question::create([
            'quiz_id' => $quiz->id,
            'question_type_id' => $type->id,
            'question_text' => '<p>Ready?</p>',
            'position' => 1,
        ]);

        $question->options()->createMany([
            ['text' => 'Yes', 'is_correct' => true, 'position' => 1],
            ['text' => 'No', 'is_correct' => false, 'position' => 2],
        ]);

        $this->get(route('admin.quizzes.index'))->assertOk()->assertSee('Rendered Quiz');
        $this->get(route('admin.quizzes.create'))->assertOk()->assertSee('Create Quiz');
        $this->get(route('admin.quizzes.show', $quiz))->assertOk()->assertSee('Ready?');
        $this->get(route('admin.quizzes.edit', $quiz))->assertOk()->assertSee('Edit Quiz');
        $this->get(route('admin.quizzes.questions.create', $quiz))->assertOk()->assertSee('Add Question');
        $this->get(route('admin.quizzes.questions.edit', [$quiz, $question]))->assertOk()->assertSee('Edit Question');
    }

    public function test_admin_can_create_questions_for_all_supported_types(): void
    {
        $quiz = Quiz::create(['title' => 'Mixed Question Quiz']);
        $types = QuestionType::all()->keyBy('slug');

        $this->postQuestion($quiz, $types['binary']->id, [
            'options' => [
                ['text' => 'Yes', 'position' => 1],
                ['text' => 'No', 'position' => 2],
            ],
            'correct_option' => 0,
        ]);

        $this->postQuestion($quiz, $types['single_choice']->id, [
            'options' => [
                ['text' => 'Red', 'position' => 1],
                ['text' => 'Green', 'position' => 2],
                ['text' => 'Blue', 'position' => 3],
            ],
            'correct_option' => 2,
        ]);

        $this->postQuestion($quiz, $types['multiple_choice']->id, [
            'options' => [
                ['text' => 'PHP', 'position' => 1],
                ['text' => 'Laravel', 'position' => 2],
                ['text' => 'HTML', 'position' => 3],
            ],
            'correct_options' => [0, 1],
        ]);

        $this->postQuestion($quiz, $types['number_input']->id, [
            'correct_answer' => 12,
        ]);

        $this->postQuestion($quiz, $types['text_input']->id, [
            'correct_answer' => 'Taylor Otwell',
        ]);

        $this->assertDatabaseCount('questions', 5);
        $this->assertDatabaseCount('options', 8);

        $numberQuestion = Question::whereBelongsTo($types['number_input'], 'questionType')->first();
        $textQuestion = Question::whereBelongsTo($types['text_input'], 'questionType')->first();

        $this->assertSame(12, $numberQuestion->correct_answer['value']);
        $this->assertSame('Taylor Otwell', $textQuestion->correct_answer['value']);
    }

    public function test_question_update_preserves_existing_images_unless_replaced(): void
    {
        Storage::fake('public');

        $quiz = Quiz::create(['title' => 'Media Quiz']);
        $type = QuestionType::where('slug', 'single_choice')->firstOrFail();

        $this->post(route('admin.quizzes.questions.store', $quiz), [
            'question_type_id' => $type->id,
            'question_text' => '<p>Choose the logo.</p>',
            'image' => UploadedFile::fake()->create('question.jpg', 12, 'image/jpeg'),
            'marks' => 5,
            'position' => 1,
            'options' => [
                [
                    'text' => 'Laravel',
                    'image' => UploadedFile::fake()->create('laravel.jpg', 12, 'image/jpeg'),
                    'position' => 1,
                ],
                [
                    'text' => 'Symfony',
                    'position' => 2,
                ],
            ],
            'correct_option' => 0,
        ])->assertRedirect(route('admin.quizzes.show', $quiz));

        $question = Question::with('options')->firstOrFail();
        $questionImagePath = $question->image_path;
        $firstOptionImagePath = $question->options[0]->image_path;

        Storage::disk('public')->assertExists($questionImagePath);
        Storage::disk('public')->assertExists($firstOptionImagePath);

        $this->put(route('admin.quizzes.questions.update', [$quiz, $question]), [
            'question_type_id' => $type->id,
            'question_text' => '<p>Choose the framework.</p>',
            'marks' => 6,
            'position' => 2,
            'options' => [
                [
                    'text' => 'Laravel Updated',
                    'existing_image_path' => $firstOptionImagePath,
                    'position' => 1,
                ],
                [
                    'text' => 'Symfony Updated',
                    'position' => 2,
                ],
            ],
            'correct_option' => 1,
        ])->assertRedirect(route('admin.quizzes.show', $quiz));

        $question->refresh();
        $question->load('options');

        $this->assertSame($questionImagePath, $question->image_path);
        $this->assertSame($firstOptionImagePath, $question->options[0]->image_path);
        $this->assertFalse($question->options[0]->is_correct);
        $this->assertTrue($question->options[1]->is_correct);
    }

    public function test_question_validation_catches_missing_or_invalid_answer_data(): void
    {
        $quiz = Quiz::create(['title' => 'Validation Quiz']);
        $binaryType = QuestionType::where('slug', 'binary')->firstOrFail();
        $numberType = QuestionType::where('slug', 'number_input')->firstOrFail();

        $this->from(route('admin.quizzes.questions.create', $quiz))
            ->post(route('admin.quizzes.questions.store', $quiz), [
                'question_type_id' => $binaryType->id,
                'question_text' => 'Pick one.',
                'position' => 1,
                'options' => [
                    ['text' => 'Yes', 'position' => 1],
                    ['text' => 'No', 'position' => 2],
                ],
            ])
            ->assertSessionHasErrors('correct_option');

        $this->from(route('admin.quizzes.questions.create', $quiz))
            ->post(route('admin.quizzes.questions.store', $quiz), [
                'question_type_id' => $numberType->id,
                'question_text' => 'How many?',
                'video_url' => 'https://notyoutube.com/watch/1',
                'position' => 2,
                'correct_answer' => 'not a number',
            ])
            ->assertSessionHasErrors(['video_url', 'correct_answer']);
    }

    private function postQuestion(Quiz $quiz, int $questionTypeId, array $extraData): void
    {
        $this->post(route('admin.quizzes.questions.store', $quiz), array_merge([
            'question_type_id' => $questionTypeId,
            'question_text' => '<p>Sample question?</p>',
            'video_url' => 'https://www.youtube.com/watch?v=abc123',
            'marks' => 1,
            'position' => Question::count() + 1,
        ], $extraData))->assertRedirect(route('admin.quizzes.show', $quiz));
    }
}
