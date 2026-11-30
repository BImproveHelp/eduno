<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $relation
 * @property string $name
 * @property string|null $phone
 * @property bool $is_primary
 */
#[Fillable(['user_id', 'relation', 'name', 'phone', 'email', 'occupation', 'annual_income', 'is_primary'])]
class StudentGuardian extends Model
{
    protected function casts(): array
    {
        return ['is_primary' => 'boolean', 'annual_income' => 'decimal:2'];
    }
}
