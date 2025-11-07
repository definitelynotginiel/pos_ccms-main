<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CcmsRating extends Model
{
    protected $guarded = [];
    
    protected $casts = [
        'rating' => 'integer',
    ];

    public function ccmsUser() {
        return $this->belongsTo(CcmsUser::class, 'ccms_user_id');
    }
}
