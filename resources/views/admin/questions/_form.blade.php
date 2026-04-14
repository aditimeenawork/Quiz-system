@php
    $selectedTypeId = (string) old('question_type_id', $question->question_type_id ?: optional($questionTypes->first())->id);
    $optionRows = old('options');

    if ($optionRows === null && $question->exists) {
        $optionRows = $question->options->values()->map(fn ($option) => [
            'text' => $option->text,
            'existing_image_path' => $option->image_path,
            'position' => $option->position,
            'is_correct' => $option->is_correct,
        ])->all();
    }

    $optionRows = $optionRows ?? [];
    $correctOption = (string) old('correct_option', '');

    if ($correctOption === '' && $question->exists) {
        foreach ($question->options->values() as $index => $option) {
            if ($option->is_correct) {
                $correctOption = (string) $index;
                break;
            }
        }
    }

    $correctOptions = old('correct_options');

    if ($correctOptions === null && $question->exists) {
        $correctOptions = $question->options->values()
            ->filter(fn ($option) => $option->is_correct)
            ->keys()
            ->map(fn ($index) => (string) $index)
            ->all();
    }

    $correctOptions = array_map('strval', $correctOptions ?? []);
    $correctAnswer = old('correct_answer', data_get($question->correct_answer, 'value'));
@endphp

<form class="panel stack" method="POST" action="{{ $action }}" enctype="multipart/form-data">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="field">
        <label for="question_type_id">Question Type</label>
        <select id="question_type_id" name="question_type_id" required>
            @foreach ($questionTypes as $type)
                <option value="{{ $type->id }}" @selected($selectedTypeId === (string) $type->id)>
                    {{ $type->name }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="field">
        <label for="question_text">Question Text HTML</label>
        <textarea id="question_text" name="question_text" required>{{ old('question_text', $question->question_text) }}</textarea>
        <p class="help">You can write plain text or HTML, for example: &lt;strong&gt;Important&lt;/strong&gt;.</p>
        <button class="button secondary" id="preview-question" type="button">Preview HTML</button>
        <div class="preview" id="question-preview" hidden></div>
    </div>

    <div class="field">
        <label for="image">Question Image</label>
        <input id="image" name="image" type="file" accept="image/*">
        @if ($question->image_path)
            <img class="thumb" src="{{ asset('storage/'.$question->image_path) }}" alt="Current question image">
            <label class="inline-choice">
                <input type="checkbox" name="remove_image" value="1">
                Remove current image
            </label>
        @endif
    </div>

    <div class="field">
        <label for="video_url">Video URL</label>
        <input id="video_url" name="video_url" type="url" value="{{ old('video_url', $question->video_url) }}" placeholder="https://www.youtube.com/watch?v=...">
        <p class="help">YouTube and Vimeo URLs are accepted.</p>
    </div>

    <div class="field">
        <label for="marks">Marks</label>
        <input id="marks" name="marks" type="number" min="0" step="1" value="{{ old('marks', $question->marks) }}">
    </div>

    <div class="field">
        <label for="position">Position</label>
        <input id="position" name="position" type="number" min="1" step="1" value="{{ old('position', $question->position ?: 1) }}">
    </div>

    <section class="stack" id="options-section">
        <div>
            <h2>Options</h2>
            <p class="help">Each option can have text, an image, or both.</p>
        </div>

        <div class="stack" id="option-list">
            @foreach ($optionRows as $index => $option)
                @php
                    $existingImagePath = $option['existing_image_path'] ?? null;
                    $optionIndex = (string) $index;
                @endphp
                <div class="option-row" data-option-row>
                    <input type="hidden" name="options[{{ $optionIndex }}][existing_image_path]" value="{{ $existingImagePath }}">

                    <div class="option-header">
                        <strong>Option <span data-option-number>{{ $loop->iteration }}</span></strong>
                        <button class="button secondary" type="button" data-remove-option>Remove</button>
                    </div>

                    <div class="option-grid">
                        <div class="field">
                            <label>Text</label>
                            <input name="options[{{ $optionIndex }}][text]" type="text" value="{{ $option['text'] ?? '' }}">
                        </div>

                        <div class="field">
                            <label>Image</label>
                            <input name="options[{{ $optionIndex }}][image]" type="file" accept="image/*">
                            @if ($existingImagePath)
                                <a href="{{ asset('storage/'.$existingImagePath) }}" target="_blank">Current image</a>
                                <label class="inline-choice">
                                    <input type="checkbox" name="options[{{ $optionIndex }}][remove_image]" value="1">
                                    Remove image
                                </label>
                            @endif
                        </div>

                        <div class="field">
                            <label>Position</label>
                            <input name="options[{{ $optionIndex }}][position]" type="number" min="1" step="1" value="{{ $option['position'] ?? $loop->iteration }}">
                        </div>
                    </div>

                    <label class="inline-choice" data-correct-single>
                        <input type="radio" name="correct_option" value="{{ $optionIndex }}" @checked($correctOption === $optionIndex)>
                        Correct answer
                    </label>
                    <label class="inline-choice" data-correct-multiple>
                        <input type="checkbox" name="correct_options[]" value="{{ $optionIndex }}" @checked(in_array($optionIndex, $correctOptions, true))>
                        Correct answer
                    </label>
                </div>
            @endforeach
        </div>

        <div class="actions">
            <button class="button secondary" id="add-option" type="button">Add Option</button>
        </div>
    </section>

    <section class="field" id="answer-section">
        <label id="answer-label" for="correct_answer">Correct Answer</label>
        <input id="correct_answer" name="correct_answer" type="text" value="{{ $correctAnswer }}">
    </section>

    <div class="actions">
        <button class="button" type="submit">{{ $buttonText }}</button>
    </div>
</form>

<template id="option-row-template">
    <div class="option-row" data-option-row>
        <input type="hidden" name="options[__INDEX__][existing_image_path]" value="">

        <div class="option-header">
            <strong>Option <span data-option-number></span></strong>
            <button class="button secondary" type="button" data-remove-option>Remove</button>
        </div>

        <div class="option-grid">
            <div class="field">
                <label>Text</label>
                <input name="options[__INDEX__][text]" type="text" value="__TEXT__">
            </div>

            <div class="field">
                <label>Image</label>
                <input name="options[__INDEX__][image]" type="file" accept="image/*">
            </div>

            <div class="field">
                <label>Position</label>
                <input name="options[__INDEX__][position]" type="number" min="1" step="1" value="__POSITION__">
            </div>
        </div>

        <label class="inline-choice" data-correct-single>
            <input type="radio" name="correct_option" value="__INDEX__">
            Correct answer
        </label>
        <label class="inline-choice" data-correct-multiple>
            <input type="checkbox" name="correct_options[]" value="__INDEX__">
            Correct answer
        </label>
    </div>
</template>

@section('scripts')
    <script>
        const typeConfigs = @json($typeConfigs);
        const typeSelect = document.getElementById('question_type_id');
        const optionsSection = document.getElementById('options-section');
        const optionList = document.getElementById('option-list');
        const addOptionButton = document.getElementById('add-option');
        const optionTemplate = document.getElementById('option-row-template');
        const answerSection = document.getElementById('answer-section');
        const answerInput = document.getElementById('correct_answer');
        const answerLabel = document.getElementById('answer-label');
        const previewButton = document.getElementById('preview-question');
        const previewBox = document.getElementById('question-preview');
        const questionText = document.getElementById('question_text');

        let nextOptionIndex = {{ count($optionRows) ? max(array_map('intval', array_keys($optionRows))) + 1 : 0 }};

        function optionRows() {
            return Array.from(optionList.querySelectorAll('[data-option-row]'));
        }

        function addOption(text = '', shouldSync = true) {
            const position = optionRows().length + 1;
            const html = optionTemplate.innerHTML
                .replaceAll('__INDEX__', String(nextOptionIndex))
                .replaceAll('__POSITION__', String(position))
                .replaceAll('__TEXT__', escapeAttribute(text));

            optionList.insertAdjacentHTML('beforeend', html);
            nextOptionIndex += 1;

            if (shouldSync) {
                syncQuestionEditor();
            }
        }

        function escapeAttribute(value) {
            const div = document.createElement('div');
            div.textContent = value;
            return div.innerHTML;
        }

        function removeExtraOptions(maxOptions) {
            while (maxOptions && optionRows().length > maxOptions) {
                optionRows().at(-1).remove();
            }
        }

        function syncQuestionEditor() {
            const config = typeConfigs[typeSelect.value] || {};
            const usesOptions = Boolean(config.uses_options);
            const rows = optionRows();

            optionsSection.hidden = !usesOptions;
            answerSection.hidden = usesOptions;

            if (usesOptions) {
                const defaultOptions = rows.length === 0 ? (config.default_options || []) : [];

                defaultOptions.forEach((text) => addOption(text, false));

                while (optionRows().length < Number(config.min_options || 0)) {
                    addOption('', false);
                }

                removeExtraOptions(config.max_options);
                updateOptionRows(config);
                addOptionButton.disabled = Boolean(config.max_options && optionRows().length >= config.max_options);
                return;
            }

            answerInput.type = config.correct_mode === 'number' ? 'number' : 'text';
            answerInput.step = config.correct_mode === 'number' ? 'any' : '';
            answerLabel.textContent = config.answer_label || 'Correct Answer';
        }

        function updateOptionRows(config) {
            const rows = optionRows();

            rows.forEach((row, index) => {
                row.querySelector('[data-option-number]').textContent = index + 1;

                const positionInput = row.querySelector('input[name$="[position]"]');
                if (positionInput && positionInput.value === '') {
                    positionInput.value = index + 1;
                }

                const removeButton = row.querySelector('[data-remove-option]');
                removeButton.disabled = rows.length <= Number(config.min_options || 0);

                row.querySelector('[data-correct-single]').hidden = config.correct_mode !== 'single';
                row.querySelector('[data-correct-multiple]').hidden = config.correct_mode !== 'multiple';
            });
        }

        typeSelect.addEventListener('change', syncQuestionEditor);
        addOptionButton.addEventListener('click', () => addOption(''));

        optionList.addEventListener('click', (event) => {
            if (!event.target.matches('[data-remove-option]')) {
                return;
            }

            event.target.closest('[data-option-row]').remove();
            syncQuestionEditor();
        });

        previewButton.addEventListener('click', () => {
            previewBox.innerHTML = questionText.value;
            previewBox.hidden = false;
        });

        syncQuestionEditor();
    </script>
@endsection
