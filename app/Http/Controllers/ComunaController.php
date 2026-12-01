<?php

namespace App\Http\Controllers;

use App\Http\Requests\ComunaRequest;
use App\Models\Comuna;
use App\Models\Municipio;
use Illuminate\Http\Request;

class ComunaController extends Controller
{
    public function index(Request $request)
    {
        // ?q[]=x llegaba como arreglo: TypeError en buscar() y en la vista (500).
        if (! is_string($request->query('q'))) {
            $request->query->remove('q');
        }

        $comunas = Comuna::with('municipio')
            ->buscar($request->query('q'))
            ->orderBy('comu_nomb')
            ->orderBy('comu_codi')
            ->paginate(config('geografia.por_pagina'))
            ->withQueryString();

        return $this->paginaFueraDeRango($comunas) ?? view('comunas.index', compact('comunas'));
    }

    public function create()
    {
        return view('comunas.new', ['municipios' => $this->municipios()]);
    }

    public function store(ComunaRequest $request)
    {
        Comuna::create($request->validated());

        return redirect()->route('comunas.index')->with('success', 'Comuna creada correctamente.');
    }

    public function edit(Comuna $comuna)
    {
        return view('comunas.edit', ['comuna' => $comuna, 'municipios' => $this->municipios()]);
    }

    public function update(ComunaRequest $request, Comuna $comuna)
    {
        $comuna->update($request->validated());

        return redirect()->route('comunas.index')->with('success', 'Comuna actualizada correctamente.');
    }

    public function destroy(Comuna $comuna)
    {
        $comuna->delete();

        return redirect()->route('comunas.index')->with('success', 'Comuna eliminada correctamente.');
    }

    private function municipios()
    {
        return Municipio::with('departamento')->orderBy('muni_nomb')->get();
    }
}
