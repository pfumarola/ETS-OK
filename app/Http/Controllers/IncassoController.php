<?php

namespace App\Http\Controllers;

use App\Models\Conto;
use App\Models\Incasso;
use App\Models\Member;
use App\Models\PrimaNotaEntry;
use App\Models\ReceiptTemplate;
use App\Models\Settings;
use App\Models\Subscription;
use App\Services\ReceiptService;
use App\Services\RendicontoCassaSchema;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

/**
 * Gestione incassi (quote e donazioni). Opzione emissione ricevuta e prima nota.
 */
class IncassoController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:admin,segreteria,contabile');
    }

    /**
     * Redirect per compatibilità: vecchi link incassi → quote sociali.
     */
    public function index(Request $request)
    {
        return redirect()->route('quote-sociali.index', $request->query());
    }

    /**
     * Elenco quote sociali (solo type = quota).
     */
    public function indexQuote(Request $request)
    {
        $query = Incasso::with(['member', 'subscription', 'conto', 'receipt'])
            ->where('type', Incasso::TYPE_QUOTA);

        if ($request->filled('member_id')) {
            $query->where('member_id', $request->member_id);
        }
        if ($request->filled('from')) {
            $query->whereDate('paid_at', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('paid_at', '<=', $request->to);
        }

        $sorting = $this->applySorting($query, $request, [
            'paid_at' => 'paid_at',
            'member' => function ($q, $dir) {
                $q->leftJoin('members', 'incassi.member_id', '=', 'members.id')
                    ->orderBy('members.cognome', $dir)
                    ->orderBy('members.nome', $dir)
                    ->select('incassi.*');
            },
            'amount' => 'amount',
            'conto' => function ($q, $dir) {
                $q->leftJoin('conti', 'incassi.conto_id', '=', 'conti.id')
                    ->orderBy('conti.name', $dir)
                    ->select('incassi.*');
            },
        ], 'paid_at', 'desc');

        $incassi = $query->paginate(20)->withQueryString();
        return Inertia::render('QuoteSociali/Index', [
            'incassi' => $incassi,
            'filters' => array_merge($request->only('member_id', 'from', 'to'), $sorting),
            'members' => Member::orderBy('cognome')->orderBy('nome')->get(['id', 'nome', 'cognome']),
        ]);
    }

    /**
     * Elenco erogazioni liberali (solo type = donazione).
     */
    public function indexDonazioni(Request $request)
    {
        $query = Incasso::with(['member', 'conto', 'receipt'])
            ->where('type', Incasso::TYPE_DONAZIONE);

        if ($request->filled('from')) {
            $query->whereDate('paid_at', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('paid_at', '<=', $request->to);
        }

        $sorting = $this->applySorting($query, $request, [
            'paid_at' => 'paid_at',
            'donor' => function ($q, $dir) {
                $q->leftJoin('members', 'incassi.member_id', '=', 'members.id')
                    ->orderByRaw('COALESCE(members.cognome, incassi.donor_name) ' . $dir)
                    ->orderBy('members.nome', $dir)
                    ->select('incassi.*');
            },
            'amount' => 'amount',
            'conto' => function ($q, $dir) {
                $q->leftJoin('conti', 'incassi.conto_id', '=', 'conti.id')
                    ->orderBy('conti.name', $dir)
                    ->select('incassi.*');
            },
        ], 'paid_at', 'desc');

        $incassi = $query->paginate(20)->withQueryString();
        return Inertia::render('Donazioni/Index', [
            'incassi' => $incassi,
            'filters' => array_merge($request->only('from', 'to'), $sorting),
        ]);
    }

    /**
     * Elenco incassi generici (solo type = altro).
     */
    public function indexIncassiGenerici(Request $request)
    {
        $query = Incasso::with(['member', 'conto', 'receipt'])
            ->where('type', Incasso::TYPE_ALTRO);

        if ($request->filled('from')) {
            $query->whereDate('paid_at', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('paid_at', '<=', $request->to);
        }

        $sorting = $this->applySorting($query, $request, [
            'paid_at' => 'paid_at',
            'member' => function ($q, $dir) {
                $q->leftJoin('members', 'incassi.member_id', '=', 'members.id')
                    ->orderByRaw('COALESCE(members.cognome, incassi.donor_name) ' . $dir)
                    ->orderBy('members.nome', $dir)
                    ->select('incassi.*');
            },
            'description' => 'description',
            'amount' => 'amount',
            'conto' => function ($q, $dir) {
                $q->leftJoin('conti', 'incassi.conto_id', '=', 'conti.id')
                    ->orderBy('conti.name', $dir)
                    ->select('incassi.*');
            },
        ], 'paid_at', 'desc');

        $incassi = $query->paginate(20)->withQueryString();
        $incassi->getCollection()->transform(function (Incasso $incasso) {
            $incasso->setAttribute('can_delete', $incasso->canBeDeleted());

            return $incasso;
        });

        return Inertia::render('IncassiGenerici/Index', [
            'incassi' => $incassi,
            'filters' => array_merge($request->only('from', 'to'), $sorting),
        ]);
    }

    public function create(Request $request)
    {
        $preselectedType = $request->get('type', 'quota');
        if (! in_array($preselectedType, ['quota', 'donazione', 'altro'], true)) {
            $preselectedType = 'quota';
        }
        $memberId = $request->get('member_id');
        $subscriptionId = $request->get('subscription_id');
        $member = $memberId ? Member::with('subscriptions')->find($memberId) : null;
        $preselectedSubscriptionId = null;
        $preselectedAmount = null;
        $preselectedDescription = null;
        $quotaAmount = Settings::get('quota_annuale', 0);
        $causaleDefaultQuota = Settings::get('causale_default_quota', 'Quota associativa');
        $causaleDefaultDonazione = Settings::get('causale_default_donazione', 'Erogazione liberale');
        if ($subscriptionId) {
            $sub = Subscription::find($subscriptionId);
            if ($sub) {
                $preselectedSubscriptionId = (int) $sub->id;
                $preselectedAmount = (string) number_format((float) $quotaAmount, 2, '.', '');
                $preselectedDescription = $causaleDefaultQuota . ' ' . $sub->year;
            }
        }
        if ($preselectedDescription === null && $preselectedType === 'quota') {
            $preselectedDescription = $causaleDefaultQuota;
        }
        if ($preselectedType === 'altro') {
            $preselectedDescription = '';
        }
        $conti = Conto::attivi()->ordered()->get(['id', 'name', 'code']);
        if ($conti->isEmpty()) {
            return redirect()->route('quote-sociali.index')->with('flash', [
                'type' => 'warning',
                'message' => 'Nessun conto tesoreria attivo. Creare almeno un conto prima di registrare incassi.',
            ]);
        }
        $rendicontoVociEntrata = [];
        foreach (RendicontoCassaSchema::getSelectableVoicesEntrata() as $v) {
            $rendicontoVociEntrata[] = [
                'code' => $v['code'],
                'label' => RendicontoCassaSchema::getLabelForCode($v['code']),
            ];
        }
        return Inertia::render('Incassi/Create', [
            'members' => Member::with('subscriptions')->orderBy('cognome')->orderBy('nome')->get(['id', 'nome', 'cognome', 'email']),
            'conti' => $conti,
            'preselectedType' => $preselectedType,
            'preselectedMember' => $member,
            'preselectedSubscriptionId' => $preselectedSubscriptionId,
            'preselectedAmount' => $preselectedAmount,
            'preselectedDescription' => $preselectedDescription,
            'quota_annuale' => $quotaAmount,
            'causale_default_quota' => $causaleDefaultQuota,
            'causale_default_donazione' => $causaleDefaultDonazione,
            'rendicontoVociEntrata' => $rendicontoVociEntrata,
            'receiptTemplateTexts' => [
                Incasso::TYPE_QUOTA => ReceiptTemplate::getBodyForTipo('incasso_quota'),
                Incasso::TYPE_DONAZIONE => ReceiptTemplate::getBodyForTipo('incasso_donazione'),
                Incasso::TYPE_ALTRO => ReceiptTemplate::getBodyForTipo('incasso_altro'),
            ],
        ]);
    }

    public function store(Request $request, ReceiptService $receiptService)
    {
        $rules = [
            'type' => 'required|in:quota,donazione,altro',
            'subscription_id' => 'nullable|exists:subscriptions,id',
            'amount' => 'required|numeric|min:0.01',
            'paid_at' => 'required|date',
            'conto_id' => 'required|exists:conti,id',
            'description' => 'nullable|string|max:255',
            'issue_receipt' => 'boolean',
            'send_receipt_email' => 'boolean',
            'genera_prima_nota' => 'boolean',
            'confirm_anno_precedente' => 'boolean',
            'receipt_text_override' => 'nullable|string|max:50000',
        ];
        if ($request->input('type') === 'quota') {
            $rules['member_id'] = 'required|exists:members,id';
        } else {
            $rules['member_id'] = 'nullable|exists:members,id';
            $rules['donor_name'] = 'nullable|string|max:255';
        }
        if ($request->input('type') === 'altro') {
            $rules['rendiconto_code'] = 'required|string|in:' . implode(',', RendicontoCassaSchema::getValidCodesEntrata());
            $rules['description'] = 'required|string|max:255';
        }
        $request->validate($rules);

        $paidAt = Carbon::parse($request->paid_at);
        $annoPrecedente = $paidAt->year < (int) date('Y');
        $sensibile = $annoPrecedente && ($request->boolean('genera_prima_nota', true) || $request->boolean('issue_receipt'));
        if ($sensibile && ! $request->boolean('confirm_anno_precedente')) {
            return redirect()->back()->withInput()->with('flash', [
                'type' => 'confirm_anno_precedente_required',
                'message' => 'Operazioni su anni precedenti possono alterare i rendiconti già generati. Vuoi procedere?',
            ]);
        }

        $type = $request->input('type');
        $subscriptionId = $type === 'quota' ? $request->subscription_id : null;
        $donorName = in_array($type, ['donazione', 'altro'], true) && $request->filled('donor_name')
            ? trim($request->donor_name)
            : null;

        $issueReceipt = $request->boolean('issue_receipt');
        $incasso = Incasso::create([
            'member_id' => $request->member_id ?: null,
            'donor_name' => $donorName,
            'subscription_id' => $subscriptionId,
            'amount' => $request->amount,
            'paid_at' => $request->paid_at,
            'conto_id' => $request->conto_id,
            'description' => $request->description,
            'genera_prima_nota' => $request->boolean('genera_prima_nota', true),
            'type' => $type,
            'receipt_text_override' => $issueReceipt ? $request->input('receipt_text_override') : null,
        ]);

        if ($incasso->genera_prima_nota) {
            if ($incasso->type === Incasso::TYPE_ALTRO) {
                $rendicontoCode = $request->input('rendiconto_code');
                $member = $incasso->member;
                $desc = $incasso->description;
                if ($member) {
                    $desc = $desc . ' – ' . trim($member->cognome . ' ' . $member->nome);
                } elseif ($incasso->donor_name) {
                    $desc = $desc . ' – ' . $incasso->donor_name;
                }
            } else {
                $rendicontoCode = $incasso->type === Incasso::TYPE_QUOTA
                    ? RendicontoCassaSchema::CODE_QUOTA
                    : RendicontoCassaSchema::CODE_DONAZIONE;
                $member = $incasso->member;
                $desc = $incasso->description;
                if ($incasso->type === Incasso::TYPE_DONAZIONE) {
                    $desc = $desc ?: ($incasso->donor_name ? 'Erogazione liberale - ' . $incasso->donor_name : 'Erogazione liberale');
                } else {
                    $baseDesc = $desc ?: 'Quota associativa';
                    $desc = $member
                        ? $baseDesc . ' – ' . trim($member->cognome . ' ' . $member->nome)
                        : $baseDesc;
                }
            }
            PrimaNotaEntry::create([
                'conto_id' => $incasso->conto_id,
                'rendiconto_code' => $rendicontoCode,
                'entryable_type' => Incasso::class,
                'entryable_id' => $incasso->id,
                'date' => $incasso->paid_at->toDateString(),
                'amount' => abs((float) $incasso->amount),
                'description' => $desc,
                'gestione' => 'istituzionale',
                'competenza_cassa' => true,
            ]);
        }

        $flash = ['type' => 'success', 'message' => 'Incasso registrato.'];
        if ($issueReceipt && ($incasso->member_id || $incasso->donor_name)) {
            $receipt = null;
            try {
                $receipt = $receiptService->generateForIncasso($incasso, $request->input('receipt_text_override'));
            } catch (\Throwable $e) {
            }

            // Invio della ricevuta per email al socio, se richiesto e se ha un indirizzo.
            $email = trim((string) $incasso->member?->email);
            if ($request->boolean('send_receipt_email') && $email !== '') {
                if ($receipt) {
                    try {
                        $receiptService->sendByEmail($receipt, $email);
                        $flash['message'] = 'Incasso registrato. Ricevuta inviata a ' . $email . '.';
                    } catch (\Throwable $e) {
                        report($e);
                        $flash = ['type' => 'warning', 'message' => 'Incasso registrato, ma invio della ricevuta non riuscito: ' . $e->getMessage()];
                    }
                } else {
                    $flash = ['type' => 'warning', 'message' => 'Incasso registrato, ma la ricevuta non è stata generata e non è stata inviata.'];
                }
            }
        }

        $route = $incasso->type === Incasso::TYPE_DONAZIONE ? 'donazioni.index'
            : ($incasso->type === Incasso::TYPE_ALTRO ? 'incassi-generici.index' : 'quote-sociali.index');
        return redirect()->route($route)->with('flash', $flash);
    }

    public function show(Incasso $incasso)
    {
        $incasso->load(['member', 'subscription', 'conto', 'receipt', 'primaNotaEntry']);
        $incasso->setAttribute('can_delete', $incasso->canBeDeleted());

        return Inertia::render('Incassi/Show', ['incasso' => $incasso]);
    }

    public function destroy(Incasso $incasso)
    {
        if (! $incasso->canBeDeleted()) {
            return redirect()->back()->with('flash', [
                'type' => 'error',
                'message' => 'Si possono eliminare solo gli incassi generici dell\'anno corrente.',
            ]);
        }

        DB::transaction(function () use ($incasso) {
            $incasso->load(['primaNotaEntry', 'receipt']);
            $incasso->primaNotaEntry?->delete();
            $incasso->receipt?->delete();
            $incasso->delete();
        });

        return redirect()->route('incassi-generici.index')->with('flash', [
            'type' => 'success',
            'message' => 'Incasso eliminato.',
        ]);
    }
}
