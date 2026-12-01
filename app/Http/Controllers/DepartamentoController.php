<?php

namespace App\Http\Controllers;

use App\Http\Requests\DepartamentoRequest;
use App\Models\Departamento;
use App\Models\Pais;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DepartamentoController extends Controller
{
    public function index(Request $request)
    {
        // ?q[]=x llegaba como arreglo: TypeError en buscar() y en la vista (500).
        if (! is_string($request->query('q'))) {
            $request->query->remove('q');
        }

        $departamentos = Departamento::with('pais')
            ->buscar($request->query('q'))
            ->orderBy('depa_nomb')
            ->orderBy('depa_codi')
            ->paginate(config('geografia.por_pagina'))
            ->withQueryString();

        return $this->paginaFueraDeRango($departamentos) ?? view('departamentos.index', compact('departamentos'));
    }

    public function create()
    {
        return view('departamentos.new', ['paises' => $this->paises()]);
    }

    public function store(DepartamentoRequest $request)
    {
        Departamento::create($request->validated());

        return redirect()->route('departamentos.index')->with('success', 'Departamento creado correctamente.');
    }

    public function edit(Departamento $departamento)
    {
        return view('departamentos.edit', ['departamento' => $departamento, 'paises' => $this->paises()]);
    }

    public function update(DepartamentoRequest $request, Departamento $departamento)
    {
        $capital = $departamento->pais->pais_capi;

        if (strtoupper($request->validated('pais_codi')) !== $departamento->pais_codi
            && $capital !== null && $departamento->municipios()->whereKey($capital)->exists()) {
            throw ValidationException::withMessages([
                'pais_codi' => 'El departamento contiene la capital de su país; no se puede mover a otro país.',
            ]);
        }

        $departamento->update($request->validated());

        return redirect()->route('departamentos.index')->with('success', 'Departamento actualizado correctamente.');
    }

    public function destroy(Departamento $departamento)
    {
        // La llave foránea también lo impide si otro administrador crea un hijo entre la
        // comprobación y el borrado: antes eso era un 500.
        if ($departamento->municipios()->exists() || ! $this->borrarSiNoTieneDependientes($departamento)) {
            return redirect()->route('departamentos.index')
                ->with('error', 'No se puede eliminar el departamento porque tiene municipios asociados.');
        }

        return redirect()->route('departamentos.index')->with('success', 'Departamento eliminado correctamente.');
    }

    private function paises()
    {
        return Pais::orderBy('pais_nomb')->get();
    }
}
