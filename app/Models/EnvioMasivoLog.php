<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EnvioMasivoLog extends Model
{
    protected $table = 'envios_masivos_logs';

    protected $fillable = ['envio_masivo_id','telefono','nombre','status','respuesta'];

    public function envio()
    {
        return $this->belongsTo(EnvioMasivo::class, 'envio_masivo_id');
    }
}
