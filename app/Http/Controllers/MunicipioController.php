<?php

namespace App\Http\Controllers;

use App\Http\Requests\MunicipioRequest;
use App\Models\Departamento;
use App\Models\Municipio;
use App\Models\Pais;
use Illuminate\Http\Request;

class MunicipioController extends Controller
{
    public function index(Request $request)
    {
        // ?q[]=x llegaba como arreglo: TypeError en buscar() y en la vista (500).
        if (! is_string($request->query('q'))) {
            $request->query->remove('q');
        }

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
        $municipio->update($request->validated());

        return redirect()->route('municipios.index')->with('success', 'Municipio actualizado correctamente.');
    }

    public function destroy(Municipio $municipio)
    {
        if ($municipio->comunas()->exists()) {
            return redirect()->route('municipios.index')
                ->with('error', 'No se puede eliminar el municipio porque tiene comunas asociadas.');
        }

        // tb_pais.pais_capi no tiene llave foránea: borrar la capital dejaría al país
        // apuntando a un municipio inexistente.
        if (Pais::where('pais_capi', $municipio->muni_codi)->exists()) {
            return redirect()->route('municipios.index')
                ->with('error', 'No se puede eliminar el municipio porque es la capital de un país.');
        }

        $municipio->delete();

        return redirect()->route('municipios.index')->with('success', 'Municipio eliminado correctamente.');
    }

    private function departamentos()
    {
        return Departamento::orderBy('depa_nomb')->get();
    }
}
