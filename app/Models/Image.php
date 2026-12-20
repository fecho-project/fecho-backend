<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'width',
    'height',
    'hash',
])]
class Image extends Model
{
    use HasUlids;

    const UPDATED_AT = null;

    const SIZES = [128, 512, 1024];

    const BASE_SIZE = 512;
}
