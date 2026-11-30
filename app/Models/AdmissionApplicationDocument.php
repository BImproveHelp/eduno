<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $document_type
 * @property string $file_path
 * @property string $original_name
 * @property bool $verified
 */
#[Fillable(['user_id', 'document_type', 'file_path', 'original_name', 'verified'])]
class AdmissionApplicationDocument extends Model
{
    protected function casts(): array
    {
        return ['verified' => 'boolean'];
    }
}
