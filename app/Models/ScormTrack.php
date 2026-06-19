<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ScormTrack extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'scorm_package_id',
        'cmi_core_lesson_status',
        'cmi_core_score_raw',
        'cmi_core_lesson_location',
    ];

    public function package()
    {
        return $this->belongsTo(ScormPackage::class, 'scorm_package_id');
    }
}
