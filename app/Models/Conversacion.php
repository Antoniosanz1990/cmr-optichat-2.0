<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Conversacion extends Model
{
  protected $casts = [
    'ultimo_mensaje_at' => 'datetime',
];
    use SoftDeletes;

    protected $table = 'conversaciones';

    protected $fillable = [
        'optica_id',
        'contacto_id',
        'canal',              // whatsapp
        'estado',             // open, pending, closed
        'asignado_a',
        'ultimo_mensaje_at',
    ];

    protected $dates = [
        'ultimo_mensaje_at',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    // ---------------------------
    // RELACIONES
    // ---------------------------

    public function contacto()
    {
        return $this->belongsTo(Contacto::class, 'contacto_id');
    }

    public function optica()
    {
        return $this->belongsTo(Optica::class, 'optica_id');
    }

    public function mensajes()
    {
        return $this->hasMany(Mensaje::class, 'conversacion_id')
            ->orderBy('created_at', 'asc');
    }

    public function ultimoMensaje()
    {
        return $this->hasOne(Mensaje::class, 'conversacion_id')
            ->latestOfMany();
    }
}
