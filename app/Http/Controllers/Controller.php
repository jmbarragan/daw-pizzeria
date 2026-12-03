<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /** @var int MySQL impide borrar una fila mientras otra tabla la referencia. */
    protected const FILA_CON_HIJOS = 1451;
}
