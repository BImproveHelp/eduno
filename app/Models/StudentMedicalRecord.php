<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'user_id', 'allergies', 'conditions', 'medications', 'doctor_name', 'doctor_phone',
    'emergency_contact_name', 'emergency_contact_phone',
])]
class StudentMedicalRecord extends Model {}
