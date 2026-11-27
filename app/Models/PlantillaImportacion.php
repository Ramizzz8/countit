<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlantillaImportacion extends Model
{
    protected $table = 'plantillas_importacion';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'columnas' => 'array',
        ];
    }
}
