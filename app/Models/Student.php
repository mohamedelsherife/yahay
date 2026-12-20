<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Student extends Model
{
    protected $table = 'students';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'image',
        'password',
    ];

    protected $hidden = [
        'password',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class)
            ->withPivot('course_group_id', 'midterm', 'final_exam')
            ->withTimestamps();
    }

    /** The course groups this student is enrolled in. */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(CourseGroup::class, 'course_student', 'student_id', 'course_group_id')
            ->withTimestamps();
    }
}
