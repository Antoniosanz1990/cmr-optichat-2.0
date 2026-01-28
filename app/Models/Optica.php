<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Optica extends Model
{
    protected $table = 'opticas';

    protected $fillable = [
        'nombre',
        'whatsapp_phone_number_id',
        'whatsapp_token',
        'waba_id',
    ];
}
