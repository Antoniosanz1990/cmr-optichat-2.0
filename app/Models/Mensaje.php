<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Mensaje extends Model
{
    use SoftDeletes;

    protected $table = 'mensajes';

    protected $fillable = [
        'optica_id',
        'conversacion_id',
        'contacto_id',
        'wa_message_id',
        'direction',       // inbound | outbound
        'type',            // text, template, image, etc.
        'body_text',
        'payload',
        'status',
        'error_code',
        'error_message',
        'timestamp_wa',
    ];

    protected $casts = [
        'payload' => 'array',
        'timestamp_wa' => 'datetime',
    ];

    // RELACIONES
    public function conversacion()
    {
        return $this->belongsTo(Conversacion::class, 'conversacion_id');
    }

    public function contacto()
    {
        return $this->belongsTo(Contacto::class, 'contacto_id');
    }
}
