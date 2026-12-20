<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'path',
    'original_name',
    'mime',
    'size',
    'format',
    'bitrate',
    'sample_rate',
    'channels',
])]
class File extends Model
{
    use HasUlids;

    const UPDATED_AT = null;
    const CREATED_AT = null;
}