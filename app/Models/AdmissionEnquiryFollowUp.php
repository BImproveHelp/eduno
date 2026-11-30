<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'followed_up_on', 'mode', 'remark', 'next_follow_up_on'])]
class AdmissionEnquiryFollowUp extends Model
{
    public const MODES = ['call', 'visit', 'email', 'sms', 'whatsapp'];

    protected function casts(): array
    {
        return ['followed_up_on' => 'date', 'next_follow_up_on' => 'date'];
    }

    /** @return BelongsTo<AdmissionEnquiry, $this> */
    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(AdmissionEnquiry::class, 'admission_enquiry_id');
    }
}
