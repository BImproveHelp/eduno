<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $hostel_bed_id
 * @property int|null $occupied_bed_id
 * @property string $name
 * @property string $occupation
 * @property int|null $age
 * @property string $gender
 * @property string $phone
 * @property string|null $guardian_name
 * @property string|null $guardian_phone
 * @property string $address
 * @property string $aadhaar_number
 * @property string $pan_number
 * @property string $photo
 * @property string $aadhaar_document
 * @property string $pan_document
 * @property Carbon $allocated_at
 * @property Carbon|null $vacated_at
 */
#[Fillable([
    'hostel_bed_id', 'occupied_bed_id', 'name', 'occupation', 'age', 'gender', 'phone', 'guardian_name', 'guardian_phone',
    'address', 'aadhaar_number', 'pan_number', 'photo', 'aadhaar_document', 'pan_document', 'allocated_at',
])]
#[Hidden(['aadhaar_number', 'pan_number', 'photo', 'aadhaar_document', 'pan_document'])]
class HostelResident extends Model
{
    public const GENDERS = ['male' => 'Male', 'female' => 'Female'];

    public const ADULT_AGE = 18;

    public const FILES = ['photo' => 'photo', 'aadhaar' => 'aadhaar_document', 'pan' => 'pan_document'];

    public function bed(): BelongsTo
    {
        return $this->belongsTo(HostelBed::class, 'hostel_bed_id');
    }

    public function maskedAadhaar(): string
    {
        return 'XXXX XXXX '.substr($this->aadhaar_number, -4);
    }

    public function maskedPan(): string
    {
        return str_repeat('X', 6).substr($this->pan_number, -4);
    }

    protected function casts(): array
    {
        return [
            'age' => 'integer',
            'aadhaar_number' => 'encrypted',
            'pan_number' => 'encrypted',
            'allocated_at' => 'datetime',
            'vacated_at' => 'datetime',
        ];
    }
}
