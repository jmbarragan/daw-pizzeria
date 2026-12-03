<?php

/** Verificación del correo y alta desde un pedido tomado por teléfono. */

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Pedido;
use App\Notifications\InvitacionTelefonica;
use App\Servicios\AjustesPublicos;
use App\Validacion\ReglasDeDatos;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Alta voluntaria y vinculación de un único pedido con una cuenta existente. */
class InvitacionTelefonicaController extends Controller
{
    /**
     * Prepara un enlace de alta y sustituye la invitación anterior.
     *
     * @param  Pedido  $pedido
     * @return void
     */
    public static function invitar(Pedido $pedido): void
    {
        DB::transaction(function () use ($pedido) {
            $pedido = Pedido::lockForUpdate()->findOrFail($pedido->id);
            $cliente = $pedido->cliente;
            abort_unless($pedido->canal === 'telefono' && $cliente->esInvitado() && $cliente->email, 422);
            $fila = DB::table('invitaciones_telefonicas')->where('pedido_id', $pedido->id);
            abort_if($fila->value('cuenta_id') !== null, 409);
            $clave = Str::random(64);
            $fila->updateOrInsert(['pedido_id' => $pedido->id], [
                'huella' => hash('sha256', $clave),
                'destinatario' => hash('sha256', $cliente->email),
                'caduca' => now('UTC')->addHours(24),
            ]);
            $cliente->notify((new InvitacionTelefonica(route('invitacion', $clave)))->afterCommit());
        });
    }

    /**
     * Renueva desde gestión la invitación del pedido.
     *
     * @param  Pedido  $pedido
     * @return RedirectResponse
     */
    public function reenviar(Pedido $pedido): RedirectResponse
    {
        self::invitar($pedido);

        return back()->with('estado', 'Se ha enviado un nuevo enlace al cliente.');
    }

    /**
     * Presenta el alta o la asociación con una cuenta existente.
     *
     * @param  string  $clave
     * @return View
     */
    public function mostrar(string $clave): View
    {
        [$pedido, $cuenta] = $this->buscar($clave);

        return view('cuenta.invitacion', compact('clave', 'pedido', 'cuenta'));
    }

    /**
     * Canjea la invitación y guarda el pedido en la cuenta.
     *
     * @param  Request  $peticion
     * @param  string  $clave
     * @return RedirectResponse
     */
    public function guardar(Request $peticion, string $clave): RedirectResponse
    {
        try {
            DB::transaction(function () use ($peticion, $clave) {
                [$pedido, $cuenta] = $this->buscar($clave, true);
                if ($cuenta) {
                    abort_unless($peticion->user('cliente')?->is($cuenta) && $cuenta->email_verificado_en, 403);
                } else {
                    $datos = $peticion->validate([
                        'contrasena' => ['required', 'confirmed', ...ReglasDeDatos::contrasena()],
                        'privacidad' => ['accepted'],
                    ]);
                    $cuenta = $pedido->cliente;
                    $cuenta->forceFill([
                        'contrasena' => $datos['contrasena'],
                        'email_verificado_en' => now(),
                        'privacidad_aceptada' => app(AjustesPublicos::class)->versionDePrivacidad(),
                    ])->save();
                }
                DB::table('invitaciones_telefonicas')->where('pedido_id', $pedido->id)->update(['cuenta_id' => $cuenta->id]);
            });
        } catch (UniqueConstraintViolationException) {
            return back()->withErrors(['contrasena' => 'Ya existe una cuenta con este correo. Accede para continuar.']);
        }

        return redirect()->route($peticion->user('cliente') ? 'mis-pedidos' : 'acceder')->with('estado', 'Tu pedido telefónico ya está en tu cuenta.');
    }

    /**
     * Comprueba el destinatario y la vigencia del enlace.
     *
     * @param  string  $clave
     * @param  bool  $bloquear
     * @return array{Pedido, Cliente|null}
     */
    private function buscar(string $clave, bool $bloquear = false): array
    {
        $consulta = DB::table('invitaciones_telefonicas')->where('huella', hash('sha256', $clave))
            ->whereNull('cuenta_id')->where('caduca', '>', now('UTC'));
        $fila = $consulta->when($bloquear, fn ($consulta) => $consulta->lockForUpdate())->first();
        abort_unless($fila !== null, 410);
        $pedido = Pedido::with('cliente')->findOrFail($fila->pedido_id);
        $cliente = $pedido->cliente;
        abort_unless($cliente->email && ! $cliente->anonimizado_en && hash_equals($fila->destinatario, hash('sha256', $cliente->email)), 410);

        return [$pedido, Cliente::where('email', $cliente->email)->whereNotNull('contrasena')->first()];
    }
}
