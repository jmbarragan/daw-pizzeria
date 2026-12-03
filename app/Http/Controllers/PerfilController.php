<?php

/** Cambio de los datos propios en las dos zonas de la aplicación. */

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Usuario;
use App\Notifications\VerificarCorreoDeCliente;
use App\Servicios\RolDelEncargado;
use App\Validacion\ReglasDeDatos;
use App\Validacion\Telefono;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** La contraseña actual autoriza la escritura y el correo nuevo debe verificarse. */
class PerfilController extends Controller
{
    /**
     * Abre el formulario de la cuenta que ha iniciado sesión.
     *
     * @param  Request  $peticion  petición autenticada de clientes o personal
     * @return View
     */
    public function mostrar(Request $peticion): View
    {
        $personal = $peticion->routeIs('gestion.*');
        $titular = $this->titular($peticion, $personal ? 'personal' : 'cliente');
        $editarDatos = $titular instanceof Cliente || $titular->esAdministrador();

        return view('cuenta.perfil', compact('personal', 'titular', 'editarDatos'));
    }

    /**
     * Guarda los datos permitidos para la cuenta y comprueba la clave con la fila bloqueada.
     *
     * @param  Request  $peticion  formulario y contraseña actual del titular
     * @return RedirectResponse destino de la cuenta o del acceso tras cambiar el correo
     *
     * @throws ValidationException si falla una regla o cambia la contraseña durante el envío
     */
    public function guardar(Request $peticion): RedirectResponse
    {
        $personal = $peticion->routeIs('gestion.*');
        $guardia = $personal ? 'personal' : 'cliente';
        $titular = $this->titular($peticion, $guardia);
        $editarDatos = $titular instanceof Cliente || $titular->esAdministrador();
        $reglas = [
            'contrasena_actual' => ['required', 'string', 'max:255', 'current_password:'.$guardia],
            'contrasena' => [$editarDatos ? 'nullable' : 'required', 'confirmed', ...ReglasDeDatos::contrasena()],
        ];
        if ($editarDatos) {
            $correo = Rule::unique($titular->getTable())->ignore($titular);
            if ($titular instanceof Cliente) {
                $correo->whereNotNull('contrasena');
            }
            $peticion->merge([
                'nombre' => trim((string) $peticion->input('nombre')),
                'telefono' => $peticion->filled('telefono') ? Telefono::normalizar((string) $peticion->input('telefono')) : null,
                'email' => trim((string) $peticion->input('email')),
            ]);
            $reglas += [
                'nombre' => ['required', ...ReglasDeDatos::nombre(80)],
                'telefono' => [$personal ? 'nullable' : 'required', ...ReglasDeDatos::telefono()],
                'email' => ['required', ...ReglasDeDatos::correo(), $correo],
            ];
        }
        $datos = $peticion->validate($reglas, ['contrasena_actual.current_password' => 'La contraseña actual no es correcta.']);
        $actualizar = function () use ($titular, $datos, $editarDatos) {
            return DB::transaction(function () use ($titular, $datos, $editarDatos) {
                $cuenta = $titular->newQuery()->lockForUpdate()->findOrFail($titular->getKey());
                if (! Hash::check($datos['contrasena_actual'], $cuenta->getAuthPassword()) ||
                    ($cuenta instanceof Usuario && (! $cuenta->activo || ($editarDatos && ! $cuenta->esAdministrador()))) ||
                    ($cuenta instanceof Cliente && $cuenta->anonimizado_en)) {
                    throw ValidationException::withMessages(['contrasena_actual' => 'Los datos de acceso han cambiado. Vuelve a iniciar sesión.']);
                }
                if ($editarDatos) {
                    $cuenta->forceFill(['nombre' => $datos['nombre'], 'telefono' => $datos['telefono'], 'email' => $datos['email']]);
                    if ($cuenta instanceof Cliente && $cuenta->isDirty('email')) {
                        $cuenta->email_verificado_en = null;
                    }
                }
                if ($datos['contrasena'] ?? null) {
                    $cuenta->contrasena = $datos['contrasena'];
                }
                $cuenta->save();

                return $cuenta;
            });
        };
        try {
            $cuenta = $personal && $editarDatos ? RolDelEncargado::mientras($actualizar) : $actualizar();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Ese correo ya pertenece a otra cuenta.']);
        }

        if ($cuenta instanceof Cliente && $cuenta->wasChanged('email')) {
            $cuenta->notify(new VerificarCorreoDeCliente);
            Auth::guard('cliente')->logout();
            $peticion->session()->regenerate();

            return redirect()->route('acceder')->with('estado', 'Confirma el correo nuevo con el enlace que te acabamos de enviar.');
        }
        $peticion->session()->regenerate();

        return redirect()->route($personal ? 'gestion.mi-cuenta' : 'mi-cuenta')->with('estado', 'Datos de la cuenta guardados.');
    }

    /**
     * Recupera el modelo de la sesión correspondiente a esta zona.
     *
     * @param  Request  $peticion  petición que ya pasó por autenticación
     * @param  string  $guardia  cliente o personal
     * @return Cliente|Usuario titular de la cuenta
     */
    private function titular(Request $peticion, string $guardia): Cliente|Usuario
    {
        $cuenta = $peticion->user($guardia);
        abort_unless($cuenta instanceof Cliente || $cuenta instanceof Usuario, 403);

        return $cuenta;
    }
}
