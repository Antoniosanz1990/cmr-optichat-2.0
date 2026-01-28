<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\WhatsApp\BulkTemplateService;

class BulkTemplateController extends Controller
{
    public function send(Request $request, BulkTemplateService $service)
    {
        $data = $request->validate([
            'optica_id'      => ['required','integer'],
            'template_name'  => ['required','string','max:255'],
            'language'       => ['required','string','max:20'],
            'excel'          => ['required','file','mimes:xlsx,xls'],
            'body_mode'      => ['nullable','in:with,without'],
            'header_mode'    => ['nullable','in:auto,upload,template,none'],
            'image'          => ['nullable','file','mimes:jpg,jpeg,png,webp,pdf,mp4'],
            'country_code'   => ['nullable','string','max:4'],
            'dry_run'        => ['nullable','boolean'],
        ]);

        $result = $service->run($request, $data);

        return response()->json($result);
    }
}
