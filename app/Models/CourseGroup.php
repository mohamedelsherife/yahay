<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourseGroup extends Model
{
    protected $fillable = [
        'course_id',
        'name',
        'instructor',
        'capacity',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function lectures(): HasMany
    {
        return $this->hasMany(GroupLecture::class);
    }

    /** Students enrolled in this group (through the course_student table). */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'course_student', 'course_group_id', 'student_id')
            ->withTimestamps();
    }

    /** Free seats left, or null when the group has no capacity limit. */
    public function seatsLeft(int $enrolled): ?int
    {
        return $this->capacity === null ? null : max(0, $this->capacity - $enrolled);
    }
}
