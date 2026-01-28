<?php

namespace App\Http\Controllers;

use App\Models\EnvioMasivo;
use App\Jobs\ProcesarEnvioMasivo;
use Illuminate\Http\Request;
use App\Services\WhatsAppCloudApi;

class EnvioMasivoController extends Controller
{
    public function index()
    {
        $envios = EnvioMasivo::orderByDesc('id')->paginate(12);
        return view('envios.index', compact('envios'));
    }

    public function create()
    {
        return view('envios.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nombre' => ['nullable','string','max:120'],
            'tipo' => ['required','in:TEXT,TEMPLATE'],
            'texto' => ['nullable','string','max:4096'],
            'template_name' => ['nullable','string','max:200'],
            'template_language' => ['nullable','string','max:20'],
            'archivo' => ['required','file','mimes:xlsx,csv,txt','max:5120'],
        ]);

        if ($data['tipo'] === 'TEXT' && empty($data['texto'])) {
            return back()->with('error', 'Debes escribir el texto para envío masivo.')->withInput();
        }
        if ($data['tipo'] === 'TEMPLATE' && (empty($data['template_name']) || empty($data['template_language']))) {
            return back()->with('error', 'Debes seleccionar plantilla y idioma.')->withInput();
        }

        $path = $request->file('archivo')->store('envios_masivos');

        $envio = EnvioMasivo::create([
            'user_id' => auth()->id(),
            'nombre' => $data['nombre'] ?? null,
            'tipo' => $data['tipo'],
            'texto' => $data['texto'] ?? null,
            'template_name' => $data['template_name'] ?? null,
            'template_language' => $data['template_language'] ?? null,
            'archivo' => $path,
            'estado' => 'PENDIENTE',
        ]);

        ProcesarEnvioMasivo::dispatch($envio->id);

        return redirect()->route('envios.show', $envio)->with('success', 'Envío masivo en cola. Se procesará en segundo plano.');
    }

    public function show(EnvioMasivo $envio)
    {
        $logs = $envio->logs()->orderByDesc('id')->paginate(20);
        return view('envios.show', compact('envio','logs'));
    }
    

public function templatesAprobadas(WhatsAppCloudApi $wa)
{
    // Ajusta esta obtención según tu modelo (user->optica_id, etc.)
    $opticaId = auth()->user()->optica_id ?? null;

    if (!$opticaId) {
        return response()->json(['ok' => false, 'error' => 'OPTICA_ID_MISSING'], 422);
    }

    $res = $wa->listApprovedTemplates($opticaId);

    return response()->json($res, $res['ok'] ? 200 : 422);
}

}
