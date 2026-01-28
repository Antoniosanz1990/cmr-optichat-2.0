<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EnvioMasivo extends Model
{
    protected $table = 'envios_masivos';

    protected $fillable = [
        'user_id','nombre','tipo','texto','template_name','template_language',
        'archivo','total','enviados','fallidos','estado','error'
    ];

    public function logs()
    {
        return $this->hasMany(EnvioMasivoLog::class, 'envio_masivo_id');
    }
}
