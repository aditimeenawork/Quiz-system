<?php

namespace Tests\Feature;

use App\Models\Attempt;
use App\Models\Question;
use App\Models\QuestionType;
use App\Models\Quiz;
use Database\Seeders\QuestionTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserQuizAttemptTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(QuestionTypeSeeder::class);
    }

    public function test_user_can_see_quiz_listing_and_start_page(): void
    {
        $quiz = Quiz::create([
            'title' => 'User Side Quiz',
            'description' => 'This quiz is visible to users.',
        ]);
        $type = QuestionType::where('slug', 'text_input')->firstOrFail();

        Question::create([
            'quiz_id' => $quiz->id,
            'question_type_id' => $type->id,
            'question_text' => '<p>Who created Laravel?</p>',
            'position' => 1,
            'correct_answer' => ['value' => 'Taylor Otwell'],
        ]);

        $this->get(route('quizzes.index'))
            ->assertOk()
            ->assertSee('User Side Quiz')
            ->assertSee('Start Quiz');

        $this->get(route('quizzes.show', $quiz))
            ->assertOk()
            ->assertSee('Who created Laravel?', false)
            ->assertSee('Submit Answers');
    }

    public function test_user_can_submit_all_question_types_and_see_score(): void
    {
        $quiz = Quiz::create([
            'title' => 'Full Quiz',
            'description' => 'All supported question types.',
        ]);
        $types = QuestionType::all()->keyBy('slug');

        $binary = $this->createQuestion($quiz, $types['binary'], 'Is Laravel a PHP framework?', null);
        $binaryYes = $binary->options()->create(['text' => 'Yes', 'is_correct' => true, 'position' => 1]);
        $binary->options()->create(['text' => 'No', 'is_correct' => false, 'position' => 2]);

        $single = $this->createQuestion($quiz, $types['single_choice'], 'Pick the primary color.', 2);
        $single->options()->create(['text' => 'Red', 'is_correct' => false, 'position' => 1]);
        $singleBlue = $single->options()->create(['text' => 'Blue', 'is_correct' => true, 'position' => 2]);

        $multiple = $this->createQuestion($quiz, $types['multiple_choice'], 'Pick backend technologies.', 3);
        $php = $multiple->options()->create(['text' => 'PHP', 'is_correct' => true, 'position' => 1]);
        $laravel = $multiple->options()->create(['text' => 'Laravel', 'is_correct' => true, 'position' => 2]);
        $multiple->options()->create(['text' => 'CSS', 'is_correct' => false, 'position' => 3]);

        $number = $this->createQuestion($quiz, $types['number_input'], 'How many months are in a year?', 4, ['value' => 12]);
        $text = $this->createQuestion($quiz, $types['text_input'], 'Who created Laravel?', 5, ['value' => 'Taylor Otwell']);

        $response = $this->post(route('quizzes.submit', $quiz), [
            'answers' => [
                $binary->id => $binaryYes->id,
                $single->id => $singleBlue->id,
                $multiple->id => [$laravel->id, $php->id],
                $number->id => '12',
                $text->id => 'taylor otwell',
            ],
        ]);

        $attempt = Attempt::with('answers')->firstOrFail();

        $response->assertRedirect(route('quiz.result', $attempt));
        $this->assertNotNull($attempt->participant_email);
        $this->assertSame(15, $attempt->summary['score']);
        $this->assertSame(15, $attempt->summary['total']);
        $this->assertSame(100, $attempt->summary['percentage']);
        $this->assertCount(5, $attempt->answers);

        $this->get(route('quiz.result', $attempt))
            ->assertOk()
            ->assertSee('15/15')
            ->assertSee('100%');
    }

    public function test_user_submission_requires_answers_and_rejects_options_from_other_questions(): void
    {
        $quiz = Quiz::create(['title' => 'Validation Quiz']);
        $type = QuestionType::where('slug', 'single_choice')->firstOrFail();

        $firstQuestion = $this->createQuestion($quiz, $type, 'Pick one.', 1);
        $firstQuestion->options()->create(['text' => 'A', 'is_correct' => true, 'position' => 1]);
        $firstQuestion->options()->create(['text' => 'B', 'is_correct' => false, 'position' => 2]);

        $secondQuestion = $this->createQuestion($quiz, $type, 'Pick another.', 1);
        $foreignOption = $secondQuestion->options()->create(['text' => 'Other', 'is_correct' => true, 'position' => 1]);

        $this->from(route('quizzes.show', $quiz))
            ->post(route('quizzes.submit', $quiz), [
                'answers' => [],
            ])
            ->assertSessionHasErrors("answers.{$firstQuestion->id}");

        $this->from(route('quizzes.show', $quiz))
            ->post(route('quizzes.submit', $quiz), [
                'answers' => [
                    $firstQuestion->id => $foreignOption->id,
                    $secondQuestion->id => $foreignOption->id,
                ],
            ])
            ->assertSessionHasErrors("answers.{$firstQuestion->id}");
    }

    public function test_profile_shows_user_attempts_last_three_scores_and_not_attempted_quizzes(): void
    {
        $email = 'learner@example.com';
        $attemptedOne = Quiz::create(['title' => 'Attempted One']);
        $attemptedTwo = Quiz::create(['title' => 'Attempted Two']);
        $attemptedThree = Quiz::create(['title' => 'Attempted Three']);
        $freshQuiz = Quiz::create(['title' => 'Fresh Quiz']);
        $otherUserQuiz = Quiz::create(['title' => 'Other User Quiz']);

        Attempt::create([
            'quiz_id' => $attemptedOne->id,
            'participant_email' => $email,
            'summary' => ['score' => 1, 'total' => 10, 'percentage' => 10],
            'submitted_at' => now()->subMinutes(4),
        ]);
        Attempt::create([
            'quiz_id' => $attemptedTwo->id,
            'participant_email' => $email,
            'summary' => ['score' => 2, 'total' => 10, 'percentage' => 20],
            'submitted_at' => now()->subMinutes(3),
        ]);
        Attempt::create([
            'quiz_id' => $attemptedThree->id,
            'participant_email' => $email,
            'summary' => ['score' => 3, 'total' => 10, 'percentage' => 30],
            'submitted_at' => now()->subMinutes(2),
        ]);
        Attempt::create([
            'quiz_id' => $attemptedOne->id,
            'participant_email' => $email,
            'summary' => ['score' => 4, 'total' => 10, 'percentage' => 40],
            'submitted_at' => now()->subMinute(),
        ]);
        Attempt::create([
            'quiz_id' => $otherUserQuiz->id,
            'participant_email' => 'someone@example.com',
            'summary' => ['score' => 9, 'total' => 10, 'percentage' => 90],
            'submitted_at' => now(),
        ]);

        $this->withSession([
            'quiz_user_name' => 'Learner',
            'quiz_user_email' => $email,
        ])->get(route('user.profile'))
            ->assertOk()
            ->assertSee("Learner's Profile", false)
            ->assertSee('Attempted One')
            ->assertSee('Attempted Two')
            ->assertSee('Attempted Three')
            ->assertSee('Fresh Quiz')
            ->assertSee('Other User Quiz')
            ->assertSee('Reattempt Quiz')
            ->assertSee('2/10')
            ->assertSee('3/10')
            ->assertSee('4/10')
            ->assertDontSee('1/10');
    }

    private function createQuestion(
        Quiz $quiz,
        QuestionType $type,
        string $text,
        ?int $marks,
        ?array $correctAnswer = null
    ): Question {
        return Question::create([
            'quiz_id' => $quiz->id,
            'question_type_id' => $type->id,
            'question_text' => "<p>{$text}</p>",
            'marks' => $marks,
            'position' => Question::count() + 1,
            'correct_answer' => $correctAnswer,
        ]);
    }
}
