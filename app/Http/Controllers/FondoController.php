<?php

namespace App\Http\Controllers;

use App\Models\Fondo;
use App\Models\PrimaNotaEntry;
use Illuminate\Http\Request;
use Inertia\Inertia;

class FondoController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:admin,contabile');
    }

    public function index(Request $request)
    {
        $query = Fondo::query()
            ->withCount('movimenti')
            ->withSum('movimenti as saldo', 'amount');

        if ($request->filled('search')) {
            $term = '%' . $request->search . '%';
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)->orWhere('code', 'like', $term);
            });
        }

        $sorting = $this->applySorting($query, $request, [
            'name' => 'name',
            'code' => 'code',
            'saldo' => 'saldo',
            'movimenti' => 'movimenti_count',
            'attivo' => 'attivo',
            'ordine' => fn ($q, $dir) => $q->orderBy('ordine', $dir)->orderBy('name', $dir),
        ], 'ordine', 'asc');

        $fondi = $query->paginate(15)->withQueryString();

        return Inertia::render('Fondi/Index', [
            'fondi' => $fondi,
            'nonAssegnato' => [
                'name' => 'Non assegnato',
                'saldo' => (float) PrimaNotaEntry::whereNull('fondo_id')->sum('amount'),
                'movimenti_count' => PrimaNotaEntry::whereNull('fondo_id')->count(),
            ],
            'filters' => array_merge($request->only('search'), $sorting),
        ]);
    }

    public function create()
    {
        return Inertia::render('Fondi/Create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50|unique:fondi,code',
            'description' => 'nullable|string|max:2000',
            'ordine' => 'nullable|integer',
            'attivo' => 'boolean',
        ]);
        $data['attivo'] = $request->boolean('attivo', true);
        $data['ordine'] = $data['ordine'] ?? 0;
        if (($data['code'] ?? '') === '') {
            $data['code'] = null;
        }

        Fondo::create($data);

        return redirect()->route('fondi.index')->with('flash', ['type' => 'success', 'message' => 'Fondo creato.']);
    }

    public function show(Fondo $fondi)
    {
        $saldo = (float) $fondi->movimenti()->sum('amount');
        $movimenti = $fondi->movimenti()
            ->with('conto')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        return Inertia::render('Fondi/Show', [
            'fondo' => $fondi,
            'saldo' => $saldo,
            'movimenti' => $movimenti,
        ]);
    }

    public function showNonAssegnato()
    {
        $saldo = (float) PrimaNotaEntry::whereNull('fondo_id')->sum('amount');
        $movimenti = PrimaNotaEntry::whereNull('fondo_id')
            ->with('conto')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        return Inertia::render('Fondi/Show', [
            'fondo' => [
                'name' => 'Non assegnato',
                'code' => null,
                'description' => 'Movimenti di prima nota non etichettati con un fondo. Aggregazione virtuale, non modificabile.',
                'attivo' => true,
                'virtual' => true,
            ],
            'saldo' => $saldo,
            'movimenti' => $movimenti,
        ]);
    }

    public function edit(Fondo $fondi)
    {
        return Inertia::render('Fondi/Edit', ['fondo' => $fondi]);
    }

    public function update(Request $request, Fondo $fondi)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50|unique:fondi,code,' . $fondi->id,
            'description' => 'nullable|string|max:2000',
            'ordine' => 'nullable|integer',
            'attivo' => 'boolean',
        ]);
        $data['attivo'] = $request->boolean('attivo', true);
        $data['ordine'] = $data['ordine'] ?? 0;
        if (($data['code'] ?? '') === '') {
            $data['code'] = null;
        }

        $fondi->update($data);

        return redirect()->route('fondi.index')->with('flash', ['type' => 'success', 'message' => 'Fondo aggiornato.']);
    }

    public function destroy(Fondo $fondi)
    {
        if ($fondi->movimenti()->exists()) {
            return redirect()->route('fondi.index')
                ->with('flash', ['type' => 'error', 'message' => 'Impossibile eliminare il fondo: ha movimenti collegati.']);
        }

        $fondi->delete();

        return redirect()->route('fondi.index')->with('flash', ['type' => 'success', 'message' => 'Fondo eliminato.']);
    }
}
