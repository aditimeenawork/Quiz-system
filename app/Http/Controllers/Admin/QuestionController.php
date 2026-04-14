<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\QuestionType;
use App\Models\Quiz;
use App\QuestionTypes\QuestionTypeHandler;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class QuestionController extends Controller
{
    public function create(Quiz $quiz): View
    {
        return view('admin.questions.create', array_merge(
            $this->formData(),
            [
                'quiz' => $quiz,
                'question' => new Question(['position' => $quiz->questions()->count() + 1]),
            ]
        ));
    }

    public function store(Request $request, Quiz $quiz): RedirectResponse
    {
        $questionType = $this->selectedQuestionType($request);
        $validated = $this->validatedData($request, $questionType->handler());

        $question = new Question;
        $this->saveQuestion($request, $quiz, $question, $questionType, $validated);
        $questionType->handler()->store($question, $validated);

        return redirect()
            ->route('admin.quizzes.show', $quiz)
            ->with('success', 'Question created successfully.');
    }

    public function edit(Quiz $quiz, Question $question): View
    {
        $this->ensureQuestionBelongsToQuiz($quiz, $question);
        $question->load('options', 'questionType');

        return view('admin.questions.edit', array_merge(
            $this->formData(),
            compact('quiz', 'question')
        ));
    }

    public function update(Request $request, Quiz $quiz, Question $question): RedirectResponse
    {
        $this->ensureQuestionBelongsToQuiz($quiz, $question);

        $questionType = $this->selectedQuestionType($request);
        $validated = $this->validatedData($request, $questionType->handler());

        $this->saveQuestion($request, $quiz, $question, $questionType, $validated);
        $questionType->handler()->store($question, $validated);

        return redirect()
            ->route('admin.quizzes.show', $quiz)
            ->with('success', 'Question updated successfully.');
    }

    public function destroy(Quiz $quiz, Question $question): RedirectResponse
    {
        $this->ensureQuestionBelongsToQuiz($quiz, $question);

        $question->delete();

        return redirect()
            ->route('admin.quizzes.show', $quiz)
            ->with('success', 'Question deleted successfully.');
    }

    private function formData(): array
    {
        $questionTypes = QuestionType::orderBy('id')->get();
        $typeConfigs = $questionTypes->mapWithKeys(
            fn (QuestionType $type): array => [$type->id => $type->handler()->formConfig()]
        );

        return compact('questionTypes', 'typeConfigs');
    }

    private function selectedQuestionType(Request $request): QuestionType
    {
        $request->validate([
            'question_type_id' => ['required', 'integer', 'exists:question_types,id'],
        ]);

        return QuestionType::findOrFail($request->integer('question_type_id'));
    }

    private function validatedData(Request $request, QuestionTypeHandler $handler): array
    {
        $rules = array_merge($this->baseRules(), $handler->validationRules());
        $attributes = array_merge($this->baseAttributes(), $handler->validationAttributes());

        return $request->validate($rules, [], $attributes);
    }

    private function baseRules(): array
    {
        return [
            'question_type_id' => ['required', 'integer', 'exists:question_types,id'],
            'question_text' => ['required', 'string'],
            'image' => ['nullable', 'image', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
            'video_url' => [
                'nullable',
                'url',
                function (string $attribute, mixed $value, callable $fail): void {
                    $host = Str::lower((string) parse_url((string) $value, PHP_URL_HOST));
                    $isYoutube = $host === 'youtu.be' || $host === 'youtube.com' || Str::endsWith($host, '.youtube.com');
                    $isVimeo = $host === 'vimeo.com' || Str::endsWith($host, '.vimeo.com');

                    if (! $isYoutube && ! $isVimeo) {
                        $fail('The video URL must be from YouTube or Vimeo.');
                    }
                },
            ],
            'marks' => ['nullable', 'integer', 'min:0'],
            'position' => ['nullable', 'integer', 'min:1'],
        ];
    }

    private function baseAttributes(): array
    {
        return [
            'question_type_id' => 'question type',
            'question_text' => 'question text',
            'video_url' => 'video URL',
        ];
    }

    private function saveQuestion(
        Request $request,
        Quiz $quiz,
        Question $question,
        QuestionType $questionType,
        array $data
    ): void {
        $question->quiz()->associate($quiz);
        $question->questionType()->associate($questionType);
        $question->fill([
            'question_text' => $data['question_text'],
            'video_url' => $data['video_url'] ?? null,
            'marks' => $data['marks'] ?? null,
            'position' => $data['position'] ?? 1,
        ]);

        if ($request->boolean('remove_image')) {
            $question->image_path = null;
        }

        if ($request->hasFile('image')) {
            $question->image_path = $request->file('image')->store('quiz-question-images', 'public');
        }

        $question->save();
    }

    private function ensureQuestionBelongsToQuiz(Quiz $quiz, Question $question): void
    {
        abort_unless($question->quiz_id === $quiz->id, 404);
    }
}
