<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['agency', 'reference', 'title', 'awarded_on', 'expires_on', 'details'])]
class Accreditation extends Model
{
    protected function casts(): array
    {
        return ['awarded_on' => 'date', 'expires_on' => 'date'];
    }
}
