<?php

namespace App\Http\Controllers;

use App\Http\Requests\MunicipioRequest;
use App\Models\Departamento;
use App\Models\Municipio;
use App\Models\Pais;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MunicipioController extends Controller
{
    public function index(Request $request)
    {
        $municipios = Municipio::with('departamento')
            ->buscar($request->query('q'))
            ->orderBy('muni_nomb')
            ->paginate(config('geografia.por_pagina'))
            ->withQueryString();

        return view('municipios.index', compact('municipios'));
    }

    public function create()
    {
        return view('municipios.new', ['departamentos' => $this->departamentos()]);
    }

    public function store(MunicipioRequest $request)
    {
        Municipio::create($request->validated());

        return redirect()->route('municipios.index')->with('success', 'Municipio creado correctamente.');
    }

    public function edit(Municipio $municipio)
    {
        return view('municipios.edit', ['municipio' => $municipio, 'departamentos' => $this->departamentos()]);
    }

    public function update(MunicipioRequest $request, Municipio $municipio)
    {
        $paisActual = $municipio->departamento->pais_codi;
        $paisNuevo = Departamento::whereKey($request->validated('depa_codi'))->value('pais_codi');

        if ($paisNuevo !== $paisActual && Pais::whereKey($paisActual)->where('pais_capi', $municipio->muni_codi)->exists()) {
            throw ValidationException::withMessages([
                'depa_codi' => 'El municipio es la capital de su país; no se puede mover a un departamento de otro país.',
            ]);
        }

        $municipio->update($request->validated());

        return redirect()->route('municipios.index')->with('success', 'Municipio actualizado correctamente.');
    }

    public function destroy(Municipio $municipio)
    {
        if ($municipio->comunas()->exists()) {
            return redirect()->route('municipios.index')
                ->with('error', 'No se puede eliminar el municipio porque tiene comunas asociadas.');
        }

        $municipio->delete();

        return redirect()->route('municipios.index')->with('success', 'Municipio eliminado correctamente.');
    }

    private function departamentos()
    {
        return Departamento::with('pais')->orderBy('depa_nomb')->get();
    }
}
