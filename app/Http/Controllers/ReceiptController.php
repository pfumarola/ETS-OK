<?php

namespace App\Http\Controllers;

use App\Models\Receipt;
use App\Services\ReceiptService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

/**
 * Elenco ricevute e download PDF.
 */
class ReceiptController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:admin,segreteria,contabile');
    }

    public function index(Request $request)
    {
        $query = Receipt::with('member');

        if ($request->filled('member_id')) {
            $query->where('member_id', $request->member_id);
        }
        if ($request->filled('from')) {
            $query->whereDate('issued_at', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('issued_at', '<=', $request->to);
        }

        $sorting = $this->applySorting($query, $request, [
            'number' => 'number',
            'member' => function ($q, $dir) {
                $q->leftJoin('members', 'receipts.member_id', '=', 'members.id')
                    ->orderByRaw('COALESCE(members.cognome, receipts.recipient_name) ' . $dir)
                    ->orderBy('members.nome', $dir)
                    ->select('receipts.*');
            },
            'issued_at' => 'issued_at',
        ], 'issued_at', 'desc');

        $receipts = $query->paginate(20)->withQueryString();
        return Inertia::render('Receipts/Index', [
            'receipts' => $receipts,
            'filters' => array_merge($request->only('member_id', 'from', 'to'), $sorting),
        ]);
    }

    public function show(Receipt $receipt)
    {
        $receipt->load('member');
        $suggestedEmail = $receipt->member?->email;

        return Inertia::render('Receipts/Show', [
            'receipt' => $receipt,
            'suggestedEmail' => $suggestedEmail,
        ]);
    }

    /**
     * Download del file PDF della ricevuta.
     * Con ?inline=1 restituisce Content-Disposition: inline per anteprima nel browser.
     */
    public function download(Request $request, Receipt $receipt)
    {
        if (! $receipt->file_path || ! Storage::disk('local')->exists($receipt->file_path)) {
            abort(404, 'File non trovato.');
        }
        $safeNumber = str_replace(['/', '\\'], '-', $receipt->number);
        $filename = 'ricevuta-' . $safeNumber . '.pdf';
        $path = Storage::disk('local')->path($receipt->file_path);

        if ($request->boolean('inline')) {
            return response()->file($path, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $filename . '"',
            ]);
        }

        return Storage::disk('local')->download($receipt->file_path, $filename, ['Content-Type' => 'application/pdf']);
    }

    /**
     * Invia la ricevuta per email al destinatario indicato (PDF in allegato).
     */
    public function sendEmail(Request $request, Receipt $receipt, ReceiptService $receiptService)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $email = $request->input('email');

        try {
            $receiptService->sendByEmail($receipt, $email);

            return redirect()->route('receipts.show', $receipt)
                ->with('flash', ['type' => 'success', 'message' => 'Ricevuta inviata a ' . $email . '.']);
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('receipts.show', $receipt)
                ->with('flash', ['type' => 'error', 'message' => 'Errore nell\'invio: ' . $e->getMessage()]);
        }
    }

    /**
     * Rigenera il PDF della ricevuta (stesso numero, dati aggiornati dal template/incasso).
     */
    public function regenerate(Receipt $receipt, ReceiptService $receiptService)
    {
        try {
            $receiptService->regenerate($receipt);

            return redirect()->route('receipts.show', $receipt)
                ->with('flash', ['type' => 'success', 'message' => 'Ricevuta rigenerata. Puoi scaricare il nuovo PDF.']);
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('receipts.show', $receipt)
                ->with('flash', ['type' => 'error', 'message' => 'Errore nella rigenerazione: ' . $e->getMessage()]);
        }
    }
}
