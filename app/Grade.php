<?php

namespace App;

/**
 * Letter grade of a course, worked out from the midterm and final exam marks.
 */
enum Grade: string
{
    case A = 'A';
    case B = 'B';
    case C = 'C';
    case D = 'D';
    case F = 'F';

    public const MIDTERM_MAX = 40;

    public const FINAL_MAX = 60;

    /**
     * The total out of 100, or null while neither mark has been entered.
     */
    public static function total(int|float|string|null $midterm, int|float|string|null $finalExam): ?float
    {
        if ($midterm === null && $finalExam === null) {
            return null;
        }

        return (float) $midterm + (float) $finalExam;
    }

    /**
     * The letter grade, or null until both marks have been entered.
     */
    public static function fromMarks(int|float|string|null $midterm, int|float|string|null $finalExam): ?self
    {
        if ($midterm === null || $finalExam === null) {
            return null;
        }

        return self::fromTotal(self::total($midterm, $finalExam));
    }

    public static function fromTotal(float $total): self
    {
        return match (true) {
            $total >= 90 => self::A,
            $total >= 80 => self::B,
            $total >= 70 => self::C,
            $total >= 60 => self::D,
            default => self::F,
        };
    }

    /**
     * The CSS modifier used to colour the grade badge.
     */
    public function cssClass(): string
    {
        return 'grade--'.strtolower($this->value);
    }
}
