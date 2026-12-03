<?php

/**
 * Modelo del catálogo de alérgenos (tabla alergenos).
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Uno de los 14 alérgenos que el Reglamento (UE) 1169/2011 obliga a indicar.
 * La descripción es el texto que ve el cliente en la carta (RF-01, RF-17).
 */
class Alergeno extends Model
{
    /** @var array<string, string> Colores de los símbolos del catálogo autoalojado. */
    public const DISTINTIVOS = [
        'gluten' => '#805312', 'crustaceos' => '#aa3930', 'huevos' => '#926409',
        'pescado' => '#265d82', 'cacahuetes' => '#784620', 'soja' => '#516936',
        'lacteos' => '#426589', 'frutos-de-cascara' => '#693d32', 'apio' => '#396042',
        'mostaza' => '#846000', 'sesamo' => '#744f34', 'sulfitos' => '#635080',
        'altramuces' => '#745d1f', 'moluscos' => '#735270', 'otro' => '#555555',
    ];

    /** @var array<string, string> Símbolos de Bootstrap Icons que amplían el selector. */
    public const ICONOS_ADICIONALES = [
        'advertencia' => 'exclamation-triangle',
        'hoja' => 'leaf',
        'gota' => 'droplet',
        'flor' => 'flower1',
        'estrella' => 'star',
        'rombo' => 'diamond',
    ];

    /**
     * Catálogo legal de alérgenos.
     *
     * @var string
     */
    protected $table = 'alergenos';

    /**
     * El catálogo no guarda fechas.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Campos editables desde la gestión del catálogo.
     *
     * @var list<string>
     */
    protected $fillable = ['nombre', 'descripcion', 'icono', 'color'];

    /**
     * Productos que declaran este alérgeno, a través de productos_alergenos.
     *
     * @return BelongsToMany<Producto, $this>
     */
    public function productos(): BelongsToMany
    {
        return $this->belongsToMany(Producto::class, 'productos_alergenos');
    }
}
