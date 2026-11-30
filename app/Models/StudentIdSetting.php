<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $user_id
 * @property string $prefix
 * @property bool $include_year
 * @property bool $include_course_code
 * @property string $separator
 * @property int $padding
 * @property int $next_number
 * @property int|null $card_valid_months
 */
#[Fillable(['prefix', 'include_year', 'include_course_code', 'separator', 'padding', 'card_valid_months'])]
class StudentIdSetting extends Model
{
    public const DEFAULTS = [
        'prefix' => 'STU', 'include_year' => true, 'include_course_code' => false,
        'separator' => '-', 'padding' => 4, 'card_valid_months' => 12,
    ];

    protected function casts(): array
    {
        return ['include_year' => 'boolean', 'include_course_code' => 'boolean', 'padding' => 'integer', 'next_number' => 'integer'];
    }

    public function format(int $number, ?string $courseCode, int $year): string
    {
        $parts = [$this->prefix];
        if ($this->include_year) {
            $parts[] = (string) $year;
        }
        if ($this->include_course_code && $courseCode) {
            $parts[] = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $courseCode));
        }
        $parts[] = str_pad((string) $number, $this->padding, '0', STR_PAD_LEFT);

        return implode($this->separator, array_filter($parts, fn ($part) => $part !== ''));
    }
}
