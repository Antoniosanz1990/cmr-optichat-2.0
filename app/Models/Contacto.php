<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Contacto extends Model
{
    use SoftDeletes;

    protected $table = 'contactos';

    protected $fillable = [
        'optica_id',
        'nombre',
        'apellido',
        'telefono_e164',
        'email',
    ];

    /**
     * Relación: un contacto pertenece a una óptica.
     */
    public function optica()
    {
        return $this->belongsTo(Optica::class, 'optica_id');
    }

    /**
     * Relación: un contacto tiene muchas conversaciones.
     */
    public function conversaciones()
    {
        return $this->hasMany(Conversacion::class, 'contacto_id');
    }
}
