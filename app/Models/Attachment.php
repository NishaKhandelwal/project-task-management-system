<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Attachment extends Model
{
    protected $fillable = ['user_id', 'disk', 'path', 'original_name', 'size'];

    protected $hidden = ['disk', 'path'];

    protected static function booted(): void
    {
        static::deleted(fn (Attachment $a) => Storage::disk($a->disk)->delete($a->path));
    }
}