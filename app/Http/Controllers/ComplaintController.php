<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class ComplaintController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'es_menor' => 'required|boolean',
            'nombre_apoderado' => 'required_if:es_menor,true,1|nullable|string|min:3|max:255',
            'tipo_documento' => 'required|string|max:20',
            'numero_documento' => ['required', 'string', 'regex:/^[A-Za-z0-9\-]{8,20}$/'],
            'nombres' => 'required|string|min:2|max:255',
            'apellidos' => 'required|string|min:2|max:255',
            'telefono' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'email' => 'required|email|max:255',
            'direccion' => 'required|string|min:5|max:255',
            'distrito' => 'required|string|min:2|max:255',
            'tipo_bien' => 'required|string|max:50',
            'monto_reclamado' => 'required|numeric|min:0|max:9999999.99',
            'descripcion_bien' => 'required|string|min:5|max:2000',
            'tipo_reclamo' => 'required|string|max:50',
            'detalle' => 'required|string|min:10|max:5000',
            'pedido' => 'nullable|string|max:2000',
            'acepta_privacidad' => 'required|accepted',
        ]);

        // Sanitize string inputs to prevent XSS
        foreach ($validated as $key => $value) {
            if (is_string($value) && $key !== 'email') {
                $validated[$key] = strip_tags($value);
            }
        }

        // Generate unique ID
        $prefix = $validated['tipo_reclamo'] === 'queja' ? 'QUE' : 'REC';
        $generatedId = $prefix . '-' . now()->format('Ymd-Hisv');

        $validated['generated_id'] = $generatedId;

        \App\Models\Complaint::create($validated);

        try {
            $adminEmail = config('tersal.admin_email', 'Llantastersal@gmail.com');
            $clientEmail = $validated['email'];
            $clientName = $validated['nombres'] . ' ' . $validated['apellidos'];
            $subject = 'Nuevo Registro en Libro de Reclamaciones - ' . $generatedId;

            // Enviar correo al administrador y con copia al cliente de forma inmediata
            Mail::send('emails.complaint', $validated, function ($message) use ($adminEmail, $clientEmail, $clientName, $subject) {
                $message->to($adminEmail, 'Administración Tersal')
                        ->cc($clientEmail, $clientName)
                        ->subject($subject);
            });

            return response()->json([
                'success' => true,
                'generated_id' => $generatedId
            ]);
        } catch (\Exception $e) {
            Log::error('Error al enviar correo por SMTP: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => true,
                'generated_id' => $generatedId,
                'warning' => 'Tu reclamo fue registrado correctamente, pero hubo un retraso al enviar la copia por correo.'
            ]);
        }
    }
}
