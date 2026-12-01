<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RecuerdaElListado;
use App\Http\Requests\PaisRequest;
use App\Models\Municipio;
use App\Models\Pais;
use Illuminate\Http\Request;

class PaisController extends Controller
{
    use RecuerdaElListado;

    public function index(Request $request)
    {
        // ?q[]=x llegaba como arreglo: TypeError en buscar() y en la vista (500).
        if (! is_string($request->query('q'))) {
            $request->query->remove('q');
        }

        $paises = Pais::with('capital')
            ->buscar($request->query('q'))
            ->orderBy('pais_nomb')
            ->paginate(config('geografia.por_pagina'))
            ->withQueryString();

        if ($redireccion = $this->recordarListado($request, 'paises', $paises)) {
            return $redireccion;
        }

        return view('paises.index', compact('paises'));
    }

    public function create()
    {
        return view('paises.new', ['municipios' => $this->municipios()]);
    }

    public function store(PaisRequest $request)
    {
        Pais::create($request->validated());

        return $this->volverAlListado('paises')->with('success', 'País creado correctamente.');
    }

    public function edit(Pais $pais)
    {
        return view('paises.edit', ['pais' => $pais, 'municipios' => $this->municipios()]);
    }

    public function update(PaisRequest $request, Pais $pais)
    {
        $pais->update($request->validated());

        return $this->volverAlListado('paises')->with('success', 'País actualizado correctamente.');
    }

    public function destroy(Pais $pais)
    {
        if ($pais->departamentos()->exists()) {
            return $this->volverAlListado('paises')
                ->with('error', 'No se puede eliminar el país porque tiene departamentos asociados.');
        }

        $pais->delete();

        return $this->volverAlListado('paises')->with('success', 'País eliminado correctamente.');
    }

    private function municipios()
    {
        return Municipio::with('departamento')->orderBy('muni_nomb')->get();
    }
}
