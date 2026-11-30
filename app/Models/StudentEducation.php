<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('student_educations')]
#[Fillable(['user_id', 'qualification', 'board_or_university', 'institution', 'passing_year', 'roll_number', 'marks_type', 'marks'])]
class StudentEducation extends Model {}
