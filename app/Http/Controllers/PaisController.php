<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaisRequest;
use App\Models\Municipio;
use App\Models\Pais;
use Illuminate\Http\Request;

class PaisController extends Controller
{
    public function index(Request $request)
    {
        // ?q[]=x llegaba como arreglo: TypeError en buscar() y en la vista (500).
        if (! is_string($request->query('q'))) {
            $request->query->remove('q');
        }

        $paises = Pais::with('capital')
            ->buscar($request->query('q'))
            ->orderBy('pais_nomb')
            ->orderBy('pais_codi')
            ->paginate(config('geografia.por_pagina'))
            ->withQueryString();

        return $this->paginaFueraDeRango($paises) ?? view('paises.index', compact('paises'));
    }

    public function create()
    {
        // Un país nuevo no tiene municipios: la capital se elige al editarlo.
        return view('paises.new', ['municipios' => collect()]);
    }

    public function store(PaisRequest $request)
    {
        Pais::create($request->validated());

        return redirect()->route('paises.index')->with('success', 'País creado correctamente.');
    }

    public function edit(Pais $pais)
    {
        return view('paises.edit', ['pais' => $pais, 'municipios' => $this->municipios($pais)]);
    }

    public function update(PaisRequest $request, Pais $pais)
    {
        $pais->update($request->validated());

        return redirect()->route('paises.index')->with('success', 'País actualizado correctamente.');
    }

    public function destroy(Pais $pais)
    {
        // La llave foránea también lo impide si otro administrador crea un hijo entre la
        // comprobación y el borrado: antes eso era un 500.
        if ($pais->departamentos()->exists() || ! $this->borrarSiNoTieneDependientes($pais)) {
            return redirect()->route('paises.index')
                ->with('error', 'No se puede eliminar el país porque tiene departamentos asociados.');
        }

        return redirect()->route('paises.index')->with('success', 'País eliminado correctamente.');
    }

    private function municipios(Pais $pais)
    {
        return Municipio::with('departamento')
            ->whereHas('departamento', fn ($q) => $q->where('pais_codi', $pais->pais_codi))
            ->orderBy('muni_nomb')
            ->get();
    }
}
