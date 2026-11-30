<?php

namespace App\Http\Controllers;

use App\Mail\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Throwable;

class ContactController extends Controller
{
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'nombre' => ['required', 'string', 'min:2', 'max:100', "regex:/^[\\p{L}\\p{M}]+(?:[\\s.'’\\-]+[\\p{L}\\p{M}]+)*$/u"],
            'correo' => ['required', 'email', 'max:254'],
            'mensaje' => ['required', 'string', 'max:1500'],
        ], [
            'nombre.required' => 'Escribe tu nombre.',
            'nombre.min' => 'El nombre debe tener al menos 2 caracteres.',
            'nombre.regex' => 'Escribe un nombre válido, sin números ni símbolos especiales.',
            'correo.required' => 'Escribe tu correo electrónico.',
            'correo.email' => 'Escribe un correo electrónico válido.',
            'mensaje.required' => 'Escribe tu mensaje.',
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Revisa los datos del formulario.', 'errors' => $validator->errors()], 422);
            }

            return redirect()->to(route('inicio').'#contacto')->withErrors($validator)->withInput();
        }

        $data = $validator->validated();

        try {
            if (! app()->environment('testing') && in_array(config('mail.default'), ['log', 'array'], true)) {
                throw new \RuntimeException('El correo de contacto no está configurado para envío.');
            }

            Mail::to('contacto.gantek@gmail.com')->send(new ContactMessage($data));
        } catch (Throwable $exception) {
            report($exception);

            if ($request->expectsJson()) {
                return response()->json(['message' => 'No pudimos enviar tu mensaje. Inténtalo de nuevo o escríbenos directamente por correo.'], 503);
            }

            return redirect()->to(route('inicio').'#contacto')->withInput()->withErrors([
                'contacto' => 'No pudimos enviar tu mensaje. Inténtalo de nuevo o escríbenos directamente por correo.',
            ]);
        }

        $message = 'Tu mensaje fue enviado. Gracias por comunicarte con nosotros.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return redirect()->to(route('inicio').'#contacto')->with('contact_status', $message);
    }
}
