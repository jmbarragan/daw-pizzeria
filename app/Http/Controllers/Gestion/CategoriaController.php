<?php

/**
 * Gestión de las categorías de la carta (RF-15, CU-14, pestaña Categorías de G-04).
 */

namespace App\Http\Controllers\Gestion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gestion\CategoriaRequest;
use App\Models\Categoria;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Listado por orden de la carta, alta, modificación y borrado. Una categoría
 * con productos no se borra (CU-14, 7a): se explica el motivo y se propone
 * ocultarla, que deja los productos como están.
 */
class CategoriaController extends Controller
{
    /**
     * Categorías en el orden en que salen en la carta, con cuántos productos tienen.
     *
     * @return View
     */
    public function listado(): View
    {
        return view('gestion.carta.categorias', [
            'categorias' => Categoria::with(['productos' => fn ($productos) => $productos
                ->select('id', 'categoria_id', 'nombre')->orderBy('nombre')])->orderBy('orden')->orderBy('nombre')->paginate(15),
        ]);
    }

    /**
     * Formulario de alta, con la categoría al final de la carta y visible.
     *
     * @return View
     */
    public function nueva(): View
    {
        $ultima = (int) Categoria::max('orden');

        return view('gestion.carta.categoria', [
            'categoria' => new Categoria(['orden' => min($ultima + 1, 255), 'activa' => true]),
        ]);
    }

    /**
     * Guarda una categoría nueva.
     *
     * @param  CategoriaRequest  $peticion  datos validados
     * @return RedirectResponse
     */
    public function guardar(CategoriaRequest $peticion): RedirectResponse
    {
        return $this->colocar($peticion, new Categoria);
    }

    /**
     * Carga la posición y visibilidad de la categoría elegida.
     *
     * @param  Categoria  $categoria  categoría de la dirección
     * @return View
     */
    public function editar(Categoria $categoria): View
    {
        return view('gestion.carta.categoria', ['categoria' => $categoria]);
    }

    /**
     * Guarda los cambios de una categoría.
     *
     * @param  CategoriaRequest  $peticion  datos validados
     * @param  Categoria  $categoria  categoría de la dirección
     * @return RedirectResponse
     */
    public function actualizar(CategoriaRequest $peticion, Categoria $categoria): RedirectResponse
    {
        return $this->colocar($peticion, $categoria);
    }

    /**
     * Muestra u oculta la categoría sin cambiar su posición ni su contenido.
     *
     * @param  Request  $peticion  visibilidad confirmada en el listado
     * @param  Categoria  $categoria  categoría de la dirección
     * @return RedirectResponse
     */
    public function visibilidad(Request $peticion, Categoria $categoria): RedirectResponse
    {
        $datos = $peticion->validate(['activa' => ['required', 'boolean']]);
        $categoria->update(['activa' => $datos['activa']]);

        return back()->with('estado', "Visibilidad de «{$categoria->nombre}» guardada.");
    }

    /**
     * Intercambia una categoría con su vecina y numera el listado desde uno.
     *
     * @param  Request  $peticion  dirección del desplazamiento
     * @param  Categoria  $categoria  categoría que se mueve
     * @return RedirectResponse
     */
    public function mover(Request $peticion, Categoria $categoria): RedirectResponse
    {
        $datos = $peticion->validate(['direccion' => ['required', 'in:subir,bajar']]);
        DB::transaction(function () use ($datos, $categoria) {
            $filas = Categoria::orderBy('orden')->lockForUpdate()->get();
            $orden = $filas->modelKeys();
            $actual = array_search($categoria->id, $orden, true);
            abort_if($actual === false, 404);
            $vecina = $actual + ($datos['direccion'] === 'subir' ? -1 : 1);
            if (isset($orden[$vecina])) {
                [$orden[$actual], $orden[$vecina]] = [$orden[$vecina], $orden[$actual]];
            }
            $salto = (int) $filas->max('orden') + count($orden) + 1;
            Categoria::query()->increment('orden', $salto);
            foreach ($orden as $posicion => $id) {
                Categoria::whereKey($id)->update(['orden' => $posicion + 1]);
            }
        }, 3);

        return back()->with('estado', 'Orden de las categorías guardado.');
    }

    /**
     * Reserva la posición y aplica la elección sobre el orden que vio el empleado.
     *
     * @param  CategoriaRequest  $peticion  Número de orden y opción elegida.
     * @param  Categoria  $categoria  Categoría nueva o existente.
     * @return RedirectResponse Formulario de confirmación o listado de la carta.
     */
    private function colocar(CategoriaRequest $peticion, Categoria $categoria): RedirectResponse
    {
        $datos = $peticion->datos();

        return DB::transaction(function () use ($peticion, $categoria, $datos) {
            $filas = Categoria::orderBy('orden')->orderBy('nombre')->lockForUpdate()->get();
            $siguiente = $datos['orden'];
            $cambios = [];
            $ocupantes = [];
            foreach ($filas as $fila) {
                if ($fila->is($categoria) || $fila->orden < $datos['orden']) {
                    continue;
                }
                if ($fila->orden > $siguiente) {
                    break;
                }
                if ($fila->orden == $datos['orden']) {
                    $ocupantes[] = $fila->id;
                }
                $cambios[$fila->id] = ['nombre' => $fila->nombre, 'antes' => $fila->orden, 'despues' => ++$siguiente];
            }

            if ($ocupantes) {
                $firma = hash('sha256', serialize([$categoria->id, $cambios]));
                $accion = $peticion->input('colocacion');
                if ($peticion->input('orden_visto') !== $firma || ! in_array($accion, ['insertar', 'ocultar'], true)
                    || ($accion === 'insertar' && $siguiente > 255)) {
                    return back()->withInput()->with('orden_ocupado', compact('firma', 'cambios', 'ocupantes', 'siguiente'));
                }
                if ($accion === 'ocultar') {
                    Categoria::whereKey($ocupantes)->update(['activa' => false, 'orden' => (int) $filas->max('orden') + 1]);
                } else {
                    if ($categoria->exists) {
                        Categoria::whereKey($categoria->id)->update(['orden' => (int) $filas->max('orden') + 2]);
                    }
                    foreach (array_reverse($cambios, true) as $id => $cambio) {
                        Categoria::whereKey($id)->update(['orden' => $cambio['despues']]);
                    }
                }
            }
            $verbo = $categoria->exists ? 'guardada' : 'creada';
            $categoria->fill($datos);
            if ($categoria->exists && $ocupantes && $accion === 'insertar') {
                Categoria::whereKey($categoria->id)->update($datos);
            } else {
                $categoria->save();
            }

            return redirect()->route('gestion.carta.categorias')
                ->with('estado', "Categoría «{$categoria->nombre}» {$verbo}.");
        }, 3);
    }

    /**
     * Borra una categoría vacía. Si tiene productos, vuelve al listado con el
     * motivo; la clave externa de productos lo impediría igualmente, y su error
     * se convierte en el mismo mensaje por si alguien añade un producto a la vez.
     *
     * @param  Categoria  $categoria  categoría de la dirección
     * @return RedirectResponse
     *
     * @throws QueryException si MySQL falla por otra causa
     */
    public function borrar(Categoria $categoria): RedirectResponse
    {
        $productos = $categoria->productos()->count();

        try {
            if ($productos === 0) {
                $categoria->delete();

                return redirect()->route('gestion.carta.categorias')
                    ->with('estado', "Categoría «{$categoria->nombre}» borrada.");
            }
        } catch (QueryException $error) {
            if (($error->errorInfo[1] ?? null) !== self::FILA_CON_HIJOS) {
                throw $error;
            }
            $productos = max(1, $categoria->productos()->count());
        }

        $texto = $productos === 1 ? 'un producto' : "{$productos} productos";

        return redirect()->route('gestion.carta.categorias')->with('error',
            "No se puede borrar «{$categoria->nombre}» porque tiene {$texto}, también los retirados. "
            .'Si no quieres que se vea en la carta, edítala y desmarca «Visible en la carta».');
    }
}
