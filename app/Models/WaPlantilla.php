<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class WaPlantilla extends Model
{
  use SoftDeletes;

  protected $table = 'wa_plantillas';
  protected $fillable = ['optica_id','name','language','category','status','components','meta_template_id','quality_score'];
  protected $casts = ['components' => 'array'];
}
