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
        // ?q[]=x llegaba como arreglo: TypeError en buscar() y en la vista (500).
        if (! is_string($request->query('q'))) {
            $request->query->remove('q');
        }

        $municipios = Municipio::with('departamento')
            ->buscar($request->query('q'))
            ->orderBy('muni_nomb')
            ->orderBy('muni_codi')
            ->paginate(config('geografia.por_pagina'))
            ->withQueryString();

        return $this->paginaFueraDeRango($municipios) ?? view('municipios.index', compact('municipios'));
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
        // tb_pais.pais_capi no tiene llave foránea: borrar la capital dejaría al país
        // apuntando a un municipio inexistente.
        if (Pais::where('pais_capi', $municipio->muni_codi)->exists()) {
            return redirect()->route('municipios.index')
                ->with('error', 'No se puede eliminar el municipio porque es la capital de un país.');
        }

        // La llave foránea también lo impide si otro administrador crea un hijo entre la
        // comprobación y el borrado: antes eso era un 500.
        if ($municipio->comunas()->exists() || ! $this->borrarSiNoTieneDependientes($municipio)) {
            return redirect()->route('municipios.index')
                ->with('error', 'No se puede eliminar el municipio porque tiene comunas asociadas.');
        }

        return redirect()->route('municipios.index')->with('success', 'Municipio eliminado correctamente.');
    }

    private function departamentos()
    {
        return Departamento::with('pais')->orderBy('depa_nomb')->get();
    }
}
