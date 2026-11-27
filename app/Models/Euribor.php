<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Euríbor a 12 meses, media mensual (BCE). */
class Euribor extends Model
{
    protected $table = 'euribor';

    protected $guarded = ['id'];

    public $timestamps = false;

    protected $dateFormat = 'Y-m-d';

    protected function casts(): array
    {
        return ['periodo' => 'immutable_date', 'valor' => 'float'];
    }
}
