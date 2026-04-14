<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserQuizController extends Controller
{
    public function index(): View
    {
        $quizzes = Quiz::withCount('questions')
            ->latest()
            ->paginate(10);

        return view('user.quizzes.index', compact('quizzes'));
    }

    public function show(Quiz $quiz): View
    {
        $quiz->load($this->quizRelations());

        return view('user.quizzes.show', compact('quiz'));
    }

    public function submit(Request $request, Quiz $quiz): RedirectResponse
    {
        $quiz->load($this->quizRelations());

        $validated = $request->validate(
            $this->answerRules($quiz),
            [],
            $this->answerAttributes($quiz)
        );

        $attempt = DB::transaction(function () use ($request, $quiz, $validated): Attempt {
            $attempt = $quiz->attempts()->create([
                'participant_name' => $this->userName($request),
                'participant_email' => $this->userEmail($request),
                'submitted_at' => now(),
            ]);

            $score = 0;
            $total = 0;

            foreach ($quiz->questions as $question) {
                $handler = $question->questionType->handler();
                $answerData = $handler->prepareAnswer($question, $validated);
                $possibleMarks = $this->marksFor($question);
                $awardedMarks = $handler->isAnswerCorrect($question, $answerData) ? $possibleMarks : 0;

                $score += $awardedMarks;
                $total += $possibleMarks;

                $attempt->answers()->create([
                    'question_id' => $question->id,
                    'answer_data' => [
                        'submitted' => $answerData,
                        'is_correct' => $awardedMarks === $possibleMarks,
                        'awarded_marks' => $awardedMarks,
                        'possible_marks' => $possibleMarks,
                    ],
                ]);
            }

            $attempt->update([
                'summary' => [
                    'score' => $score,
                    'total' => $total,
                    'percentage' => $total > 0 ? round(($score / $total) * 100, 2) : 0,
                ],
            ]);

            return $attempt;
        });

        return redirect()->route('quiz.result', $attempt);
    }

    public function profile(Request $request): View
    {
        $email = $this->userEmail($request);
        $name = $this->userName($request);

        $attemptedQuizIds = Attempt::where('participant_email', $email)
            ->pluck('quiz_id')
            ->unique()
            ->values();

        $attemptedQuizzes = Quiz::withCount('questions')
            ->whereIn('id', $attemptedQuizIds)
            ->orderBy('title')
            ->get();

        $lastAttempts = Attempt::with('quiz')
            ->where('participant_email', $email)
            ->latest('submitted_at')
            ->latest('id')
            ->take(3)
            ->get();

        $notAttemptedQuizzes = Quiz::withCount('questions')
            ->whereNotIn('id', $attemptedQuizIds)
            ->latest()
            ->get();

        return view('user.profile', compact(
            'attemptedQuizzes',
            'lastAttempts',
            'name',
            'notAttemptedQuizzes'
        ));
    }

    public function result(Attempt $attempt): View
    {
        $attempt->load('quiz');

        return view('user.quizzes.result', compact('attempt'));
    }

    private function answerRules(Quiz $quiz): array
    {
        $rules = [];

        foreach ($quiz->questions as $question) {
            $rules = array_merge($rules, $question->questionType->handler()->answerValidationRules($question));
        }

        return $rules;
    }

    private function answerAttributes(Quiz $quiz): array
    {
        $attributes = [];

        foreach ($quiz->questions as $question) {
            $attributes = array_merge($attributes, $question->questionType->handler()->answerValidationAttributes($question));
        }

        return $attributes;
    }

    private function marksFor(Question $question): int
    {
        return (int) ($question->marks ?: 1);
    }

    private function quizRelations(): array
    {
        return [
            'questions.questionType',
            'questions.options',
        ];
    }

    private function userName(Request $request): string
    {
        return $request->session()->get('quiz_user_name', 'Guest User');
    }

    private function userEmail(Request $request): string
    {
        if ($request->session()->has('quiz_user_email')) {
            return $request->session()->get('quiz_user_email');
        }

        if (! $request->session()->has('quiz_user_key')) {
            $request->session()->put('quiz_user_key', Str::uuid()->toString());
        }

        $email = 'guest-'.$request->session()->get('quiz_user_key').'@quiz.local';
        $request->session()->put('quiz_user_email', $email);

        return $email;
    }
}
