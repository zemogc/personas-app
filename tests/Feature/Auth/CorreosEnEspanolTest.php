<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Los correos de restablecimiento y de verificación usan los textos del framework
 * (Lang::get) y la plantilla de notificaciones: sin sus claves en lang/es.json llegaban
 * en inglés, con solo el botón «Restablecer contraseña» en español.
 */
class CorreosEnEspanolTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_correo_para_restablecer_la_contrasena_llega_en_espanol()
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHasNoErrors();

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notificacion) use ($user) {
            $correo = $notificacion->toMail($user);
            $html = (string) $correo->render();

            $this->assertSame('Restablece tu contraseña', $correo->subject);
            $this->assertSame([
                'Recibes este correo porque se pidió restablecer la contraseña de tu cuenta.',
            ], $correo->introLines);
            $this->assertSame('Restablecer contraseña', $correo->actionText);
            $this->assertSame([
                'Este enlace para restablecer la contraseña vence en 60 minutos.',
                'Si no pediste restablecer la contraseña, no tienes que hacer nada.',
            ], $correo->outroLines);

            $this->assertStringContainsString('¡Hola!', $html);
            $this->assertStringContainsString('Saludos,', $html);
            $this->assertStringContainsString('Si el botón «Restablecer contraseña» no funciona', $html);
            $this->assertStringContainsString('Todos los derechos reservados.', $html);
            $this->assertStringNotContainsString('Hello!', $html);
            $this->assertStringNotContainsString('Regards', $html);
            $this->assertStringNotContainsString('All rights reserved.', $html);

            return true;
        });
    }

    public function test_el_correo_de_verificacion_llega_en_espanol()
    {
        Notification::fake();

        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->post(route('verification.send'))
            ->assertSessionHas('status', 'verification-link-sent');

        Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $notificacion) use ($user) {
            $correo = $notificacion->toMail($user);
            $html = (string) $correo->render();

            $this->assertSame('Verifica tu correo electrónico', $correo->subject);
            $this->assertSame(['Haz clic en el botón para verificar tu correo electrónico.'], $correo->introLines);
            $this->assertSame('Verificar correo electrónico', $correo->actionText);
            $this->assertSame(['Si no creaste una cuenta, no tienes que hacer nada.'], $correo->outroLines);
            $this->assertStringContainsString('Si el botón «Verificar correo electrónico» no funciona', $html);
            $this->assertStringNotContainsString('verify your email', $html);

            return true;
        });
    }
}
