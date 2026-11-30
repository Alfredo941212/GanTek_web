<?php

namespace Tests\Feature;

use App\Mail\ContactMessage;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactTest extends TestCase
{
    public function test_contact_message_is_sent_to_gantek(): void
    {
        Mail::fake();

        $this->post(route('contacto.store'), [
            'nombre' => 'Usuario GanTek',
            'correo' => 'usuario@example.com',
            'mensaje' => 'Necesito información.',
        ])->assertRedirect(route('inicio').'#contacto')->assertSessionHas('contact_status');

        Mail::assertSent(ContactMessage::class, function (ContactMessage $message): bool {
            return $message->hasTo('contacto.gantek@gmail.com')
                && $message->contact['correo'] === 'usuario@example.com'
                && $message->envelope()->replyTo[0]->address === 'usuario@example.com';
        });
    }

    public function test_contact_message_requires_valid_data(): void
    {
        Mail::fake();

        $this->from(route('inicio'))->post(route('contacto.store'), [
            'nombre' => '',
            'correo' => 'correo-invalido',
            'mensaje' => '',
        ])->assertSessionHasErrors(['nombre', 'correo', 'mensaje']);

        Mail::assertNothingSent();
    }

    public function test_contact_rejects_invalid_names_and_returns_to_contact_section(): void
    {
        Mail::fake();

        $this->post(route('contacto.store'), [
            'nombre' => 'Usuario123',
            'correo' => 'usuario@example.com',
            'mensaje' => 'Hola',
        ])->assertRedirect(route('inicio').'#contacto')->assertSessionHasErrors('nombre');

        Mail::assertNothingSent();
    }

    public function test_contact_request_accepts_json_without_a_page_redirect(): void
    {
        Mail::fake();

        $this->postJson(route('contacto.store'), [
            'nombre' => 'María Gómez',
            'correo' => 'maria@example.com',
            'mensaje' => 'Necesito información.',
        ])->assertOk()->assertJsonPath('message', 'Tu mensaje fue enviado. Gracias por comunicarte con nosotros.');

        Mail::assertSent(ContactMessage::class);
    }

    public function test_invalid_json_contact_request_returns_validation_errors(): void
    {
        Mail::fake();

        $this->postJson(route('contacto.store'), [
            'nombre' => 'Usuario123',
            'correo' => 'incorrecto',
            'mensaje' => '',
        ])->assertUnprocessable()->assertJsonValidationErrors(['nombre', 'correo', 'mensaje']);

        Mail::assertNothingSent();
    }
}
