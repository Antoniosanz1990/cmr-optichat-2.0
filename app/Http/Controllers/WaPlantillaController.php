<?php

namespace App\Http\Controllers;

use App\Models\WaPlantilla;
use Illuminate\Http\Request;

class WaPlantillaController extends Controller
{
  private function opticaId(Request $r): int { return (int)($r->user()->optica_id ?? 0); }

  public function index(Request $r)
  {
    $opticaId = $this->opticaId($r);
    $plantillas = WaPlantilla::where('optica_id',$opticaId)->orderByDesc('id')->paginate(15);
    return view('wa.plantillas.index', compact('plantillas'));
  }

  public function create() { return view('wa.plantillas.create'); }

  public function store(Request $r)
  {
    $opticaId = $this->opticaId($r);

    $data = $r->validate([
      'name' => 'required|string|max:120',
      'language' => 'required|string|max:20',
      'category' => 'required|in:MARKETING,UTILITY,AUTHENTICATION',
      'components_json' => 'required|string'
    ]);

    WaPlantilla::create([
      'optica_id' => $opticaId,
      'name' => $data['name'],
      'language' => $data['language'],
      'category' => $data['category'],
      'status' => 'DRAFT',
      'components' => json_decode($data['components_json'], true)
    ]);

    return redirect()->route('wa.plantillas.index')->with('ok','Plantilla guardada (DRAFT)');
  }
}
