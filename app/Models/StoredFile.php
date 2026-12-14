<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoredFile extends Model
{
    protected $table = 'stored_files';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'disk',
        'path',
        'mime_type',
        'size',
        'contents',
    ];
}
