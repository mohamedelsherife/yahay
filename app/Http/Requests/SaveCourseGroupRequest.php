<?php

namespace App\Http\Requests;

use App\Models\GroupLecture;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validates a course group together with all of its lecture times,
 * submitted from a single form.
 */
class SaveCourseGroupRequest extends FormRequest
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
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('course_groups', 'name')
                    ->where('course_id', $this->route('course')->id)
                    ->ignore($this->route('group')?->id),
            ],
            'instructor' => ['nullable', 'string', 'max:255'],
            'capacity' => ['nullable', 'integer', 'min:1'],

            'lectures' => ['array'],
            'lectures.*.day' => ['required', Rule::in(array_keys(GroupLecture::DAYS))],
            'lectures.*.start_time' => ['required', 'date_format:H:i'],
            'lectures.*.end_time' => ['required', 'date_format:H:i', 'after:lectures.*.start_time'],
            'lectures.*.room' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'lectures.*.day' => 'day',
            'lectures.*.start_time' => 'start time',
            'lectures.*.end_time' => 'end time',
            'lectures.*.room' => 'room',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lectures.*.end_time.after' => 'Each lecture must end after it starts.',
        ];
    }

    /**
     * Reject lecture times in the same form that overlap on the same day.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $lectures = array_values($this->input('lectures', []));

                foreach ($lectures as $i => $a) {
                    foreach (array_slice($lectures, $i + 1) as $b) {
                        if ($a['day'] === $b['day'] && $a['start_time'] < $b['end_time'] && $a['end_time'] > $b['start_time']) {
                            $validator->errors()->add(
                                'lectures',
                                sprintf(
                                    'Two lecture times overlap on %s (%s–%s and %s–%s).',
                                    GroupLecture::DAYS[$a['day']],
                                    $a['start_time'], $a['end_time'],
                                    $b['start_time'], $b['end_time'],
                                ),
                            );
                        }
                    }
                }
            },
        ];
    }

    /**
     * The submitted lecture rows, ready to be created.
     *
     * @return array<int, array{day: string, start_time: string, end_time: string, room: ?string}>
     */
    public function lectures(): array
    {
        return collect($this->validated('lectures', []))
            ->map(fn (array $lecture) => [
                'day' => $lecture['day'],
                'start_time' => $lecture['start_time'],
                'end_time' => $lecture['end_time'],
                'room' => $lecture['room'] ?? null,
            ])
            ->values()
            ->all();
    }
}
