<?php

namespace App\Http\Requests;

use App\Grade;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Validates the midterm and final exam marks of every student in one course,
 * submitted from a single results form.
 */
class SaveResultsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'results' => ['required', 'array'],
            'results.*.midterm' => ['nullable', 'numeric', 'min:0', 'max:'.Grade::MIDTERM_MAX],
            'results.*.final_exam' => ['nullable', 'numeric', 'min:0', 'max:'.Grade::FINAL_MAX],
        ];
    }

    /**
     * Every row must belong to a student who is enrolled in this course.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $enrolledIds = $this->route('course')->students()->pluck('students.id')->all();
                $unknownIds = array_diff(array_keys($this->input('results', [])), $enrolledIds);

                if ($unknownIds !== []) {
                    $validator->errors()->add('results', 'Some of the students are not enrolled in this course.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'results.*.midterm' => 'midterm mark',
            'results.*.final_exam' => 'final exam mark',
        ];
    }

    /**
     * The submitted marks keyed by student id.
     *
     * @return array<int, array{midterm: ?string, final_exam: ?string}>
     */
    public function marks(): array
    {
        return collect($this->validated('results'))
            ->map(fn (array $row): array => [
                'midterm' => $row['midterm'] ?? null,
                'final_exam' => $row['final_exam'] ?? null,
            ])
            ->all();
    }
}
