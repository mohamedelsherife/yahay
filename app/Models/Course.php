<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    protected $fillable = [
        'name',
        'code',
        'credit_hours',
        'course_description',
        'course_semester',
        'course_prereq',
        'file',
    ];

    public function students()
    {
        return $this->belongsToMany(Student::class)
            ->withPivot('course_group_id', 'midterm', 'final_exam')
            ->withTimestamps();
    }

    public function groups()
    {
        return $this->hasMany(CourseGroup::class);
    }
}
