<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GroupLecture extends Model
{
    /** Week days in display order (Saturday first), key => display label. */
    public const DAYS = [
        'saturday' => 'Saturday',
        'sunday' => 'Sunday',
        'monday' => 'Monday',
        'tuesday' => 'Tuesday',
        'wednesday' => 'Wednesday',
        'thursday' => 'Thursday',
        'friday' => 'Friday',
    ];

    protected $fillable = [
        'course_group_id',
        'day',
        'start_time',
        'end_time',
        'room',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(CourseGroup::class, 'course_group_id');
    }

    public function getDayLabelAttribute(): string
    {
        return self::DAYS[$this->day] ?? $this->day;
    }

    /** "HH:MM" start time. */
    public function getStartAttribute(): string
    {
        return substr($this->start_time, 0, 5);
    }

    /** "HH:MM" end time. */
    public function getEndAttribute(): string
    {
        return substr($this->end_time, 0, 5);
    }

    /** e.g. "Sunday 09:00–10:30". */
    public function getLabelAttribute(): string
    {
        return "{$this->day_label} {$this->start}–{$this->end}";
    }

    public function overlaps(GroupLecture $other): bool
    {
        return $this->day === $other->day
            && $this->start < $other->end
            && $this->end > $other->start;
    }

    /**
     * Sort lectures by week day (Saturday first), then start time.
     *
     * @param  Collection<int, GroupLecture>  $lectures
     * @return Collection<int, GroupLecture>
     */
    public static function sortForWeek(Collection $lectures): Collection
    {
        $dayOrder = array_flip(array_keys(self::DAYS));

        return $lectures
            ->sortBy(fn (GroupLecture $lecture) => [$dayOrder[$lecture->day] ?? 99, $lecture->start])
            ->values();
    }
}
