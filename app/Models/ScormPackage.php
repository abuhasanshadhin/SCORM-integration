<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ScormPackage extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'uuid',
        'index_path',
    ];

    public function tracks()
    {
        return $this->hasMany(ScormTrack::class);
    }
}
