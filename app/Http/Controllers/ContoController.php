<?php

namespace App\Http\Controllers;

use App\Models\Conto;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ContoController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:admin,contabile');
    }

    public function index(Request $request)
    {
        $query = Conto::query()
            ->withCount(['movimenti', 'incassi']);

        if ($request->filled('search')) {
            $term = '%' . $request->search . '%';
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)->orWhere('code', 'like', $term);
            });
        }

        $sorting = $this->applySorting($query, $request, [
            'name' => 'name',
            'code' => 'code',
            'type' => 'type',
            'iban' => 'iban',
            'ordine' => fn ($q, $dir) => $q->orderBy('ordine', $dir)->orderBy('name', $dir),
            'attivo' => 'attivo',
            'movimenti' => 'movimenti_count',
        ], 'ordine', 'asc');

        $conti = $query->paginate(15)->withQueryString();

        return Inertia::render('Conti/Index', [
            'conti' => $conti,
            'filters' => array_merge($request->only('search'), $sorting),
        ]);
    }

    public function create()
    {
        return Inertia::render('Conti/Create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'type' => 'required|in:cassa,banca,altro',
            'iban' => 'nullable|string|max:34',
            'metodo_pagamento' => 'nullable|string|max:255',
            'ordine' => 'nullable|integer',
            'attivo' => 'boolean',
        ]);
        $data['attivo'] = $request->boolean('attivo', true);
        $data['ordine'] = $data['ordine'] ?? 0;
        if (($data['type'] ?? '') !== 'banca') {
            $data['iban'] = null;
        }
        Conto::create($data);
        return redirect()->route('conti.index')->with('flash', ['type' => 'success', 'message' => 'Conto creato.']);
    }

    public function edit(Conto $conti)
    {
        return Inertia::render('Conti/Edit', ['conto' => $conti]);
    }

    public function update(Request $request, Conto $conti)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'type' => 'required|in:cassa,banca,altro',
            'iban' => 'nullable|string|max:34',
            'metodo_pagamento' => 'nullable|string|max:255',
            'ordine' => 'nullable|integer',
            'attivo' => 'boolean',
        ]);
        $data['attivo'] = $request->boolean('attivo', true);
        $data['ordine'] = $data['ordine'] ?? 0;
        if (($data['type'] ?? '') !== 'banca') {
            $data['iban'] = null;
        }
        $conti->update($data);
        return redirect()->route('conti.index')->with('flash', ['type' => 'success', 'message' => 'Conto aggiornato.']);
    }

    public function destroy(Conto $conti)
    {
        if ($conti->movimenti()->exists()) {
            return redirect()->route('conti.index')
                ->with('flash', ['type' => 'error', 'message' => 'Impossibile eliminare il conto: ha movimenti collegati.']);
        }
        if ($conti->incassi()->exists()) {
            return redirect()->route('conti.index')
                ->with('flash', ['type' => 'error', 'message' => 'Impossibile eliminare il conto: è usato da incassi.']);
        }
        $conti->delete();
        return redirect()->route('conti.index')->with('flash', ['type' => 'success', 'message' => 'Conto eliminato.']);
    }
}
