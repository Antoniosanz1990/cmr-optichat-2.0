<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Usuario extends Authenticatable
{
    use Notifiable;

    protected $table = 'usuarios';

    protected $fillable = [
        'nombre',
        'usuario',
        'email',
        'password',
        'role',
        'optica_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Laravel usará esta columna como "username" para Auth::attempt()
     * y otros flujos del guard.
     */
    public function getAuthIdentifierName(): string
    {
        return 'usuario';
    }
}
