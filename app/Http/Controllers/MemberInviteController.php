<?php

namespace App\Http\Controllers;

use App\Models\EmailTemplate;
use App\Models\Member;
use App\Models\MemberInvite;
use App\Models\MemberType;
use App\Models\Settings;
use App\Services\PlaceholderResolver;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;

class MemberInviteController extends Controller
{
    /**
     * Invio invito per domanda di ammissione (solo admin/segreteria).
     */
    public function create()
    {
        $this->authorize('create', Member::class);

        MemberInvite::runCleanupIfDue();

        return Inertia::render('Members/Invite');
    }

    /**
     * Crea l'invito: lo invia per email oppure mostra il link come QR code.
     */
    public function store(Request $request)
    {
        $this->authorize('create', Member::class);

        $request->validate([
            'invio' => 'nullable|in:email,qr',
            'email' => 'required_unless:invio,qr|nullable|email|max:255',
            'lingua' => 'nullable|in:it,en',
        ]);

        $invio = $request->input('invio') === 'qr' ? 'qr' : 'email';
        $email = $request->filled('email') ? $request->input('email') : null;
        $lingua = EmailTemplate::normalizeLanguage($request->input('lingua'));

        $invite = MemberInvite::create([
            'email' => $email,
            'token' => MemberInvite::generateUniqueToken(),
            'expires_at' => now()->addDays((int) config('member-invite.expiry_days', 7)),
            'invited_by' => $request->user()->id,
        ]);

        if ($invio === 'qr') {
            $params = ['invite' => $invite->id];
            if ($lingua === 'en') {
                $params['lang'] = 'en';
            }

            return redirect()->route('members.invites.qr', $params);
        }

        $link = self::admissionLink($invite, $lingua);
        $expiryDays = (int) config('member-invite.expiry_days', 7);
        $appName = Settings::get('nome_associazione', config('app.name'));
        $quotaImporto = number_format((float) Settings::get('quota_annuale', 0), 2, ',', '.');

        try {
            $rendered = EmailTemplate::render('invito_ammissione', [
                'link' => $link,
                // Compatibilità con template che usano ancora {{link_en}}.
                'link_en' => URL::route('members.admission-request.form', ['token' => $invite->token, 'lang' => 'en'], true),
                'expiry_days' => (string) $expiryDays,
                'appName' => $appName,
                'quota_importo' => $quotaImporto,
                'year' => (string) now()->year,
            ], $lingua);

            if ($rendered) {
                Mail::html($rendered['body'], function ($message) use ($email, $rendered) {
                    $message->to($email)->subject($rendered['subject']);
                });
            } elseif ($lingua === 'en') {
                Mail::raw(
                    "Hello,\n\n"
                    . "You have been invited to apply for membership of {$appName}.\n\n"
                    . "Click the link below to fill in the form (the link is personal and can be used only once):\n\n"
                    . "{$link}\n\n"
                    . "The link is valid for {$expiryDays} days. Please do not share it.\n\n"
                    . "Kind regards,\n{$appName}",
                    function ($message) use ($email, $appName) {
                        $message->to($email)
                            ->subject("[{$appName}] Invitation to apply for membership");
                    }
                );
            } else {
                Mail::raw(
                    "Buongiorno,\n\n"
                    . "Sei stato/a invitato/a a presentare domanda di ammissione come socio presso {$appName}.\n\n"
                    . "Clicca sul link qui sotto per compilare il modulo (il link è personale e a uso singolo):\n\n"
                    . "{$link}\n\n"
                    . "Il link è valido per {$expiryDays} giorni. Non condividerlo con altri.\n\n"
                    . "Cordiali saluti,\n{$appName}",
                    function ($message) use ($email, $appName) {
                        $message->to($email)
                            ->subject("[{$appName}] Invito a presentare domanda di ammissione");
                    }
                );
            }
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('members.invites.create')
                ->with('flash', ['type' => 'error', 'message' => 'Errore nell\'invio dell\'email: ' . $e->getMessage()])
                ->withInput();
        }

        return redirect()->route('members.index')
            ->with('flash', ['type' => 'success', 'message' => "Invito inviato a {$email}. Il destinatario riceverà il link per compilare la domanda di ammissione."]);
    }

    /**
     * Mostra il link di invito come QR code (da far inquadrare, stampare o scaricare).
     */
    public function qr(Request $request, MemberInvite $invite)
    {
        $this->authorize('create', Member::class);

        if (! $invite->isValid()) {
            return redirect()->route('members.invites.create')
                ->with('flash', ['type' => 'error', 'message' => 'Questo invito è già stato usato o è scaduto. Generane uno nuovo.']);
        }

        $lingua = $request->query('lang') === 'en' ? 'en' : 'it';
        $link = self::admissionLink($invite, $lingua);

        return Inertia::render('Members/InviteQr', [
            'link' => $link,
            'qrSvg' => self::qrSvg($link),
            'email' => $invite->email,
            'lingua' => $lingua,
            'expiresAt' => $invite->expires_at->format('d/m/Y H:i'),
            'appName' => Settings::get('nome_associazione', config('app.name')),
        ]);
    }

    /**
     * Link pubblico al modulo di domanda di ammissione; per l'inglese il modulo si apre già in inglese.
     */
    private static function admissionLink(MemberInvite $invite, string $lingua): string
    {
        $params = ['token' => $invite->token];
        if ($lingua === 'en') {
            $params['lang'] = 'en';
        }

        return URL::route('members.admission-request.form', $params, true);
    }

    /**
     * QR code SVG del link (senza intestazione XML, pronto da inserire nella pagina).
     */
    private static function qrSvg(string $link): string
    {
        $svg = (new Writer(
            new ImageRenderer(new RendererStyle(320, 2), new SvgImageBackEnd)
        ))->writeString($link);

        return trim(substr($svg, strpos($svg, "\n") + 1));
    }

    /**
     * Mostra il form pubblico per la domanda di ammissione (link dall'email).
     */
    public function showAdmissionRequestForm(string $token)
    {
        MemberInvite::runCleanupIfDue();

        $invite = MemberInvite::where('token', $token)->first();

        if (! $invite || ! $invite->isValid()) {
            return Inertia::render('Members/AdmissionRequestForm', [
                'token' => $token,
                'invalid' => true,
                'appName' => Settings::get('nome_associazione', config('app.name')),
            ]);
        }

        $privacyRaw = Settings::get('informativa_privacy_domanda_ammissione', '');
        return Inertia::render('Members/AdmissionRequestForm', [
            'token' => $token,
            'email' => $invite->email ?? '',
            'emailLocked' => (bool) $invite->email,
            'memberTypes' => MemberType::orderBy('name')->get(['id', 'name', 'display_name']),
            'appName' => Settings::get('nome_associazione', config('app.name')),
            'invalid' => false,
            'privacy_informativa' => PlaceholderResolver::resolve($privacyRaw, []),
        ]);
    }

    /**
     * Salva la domanda di ammissione inviata dal form pubblico.
     */
    public function storeAdmissionRequest(Request $request, string $token)
    {
        // Lingua scelta dall'utente nel form pubblico (toggle IT/EN): usata per i messaggi di validazione.
        $lang = $request->input('lang') === 'en' ? 'en' : 'it';
        App::setLocale($lang);

        $invite = MemberInvite::where('token', $token)->first();

        if (! $invite || ! $invite->isValid()) {
            return redirect()->route('members.admission-request.form', ['token' => $token])
                ->withErrors(['token' => $lang === 'en' ? 'Invalid or expired link.' : 'Link non valido o scaduto.']);
        }

        $rules = [
            'member_type_id' => 'required|exists:member_types,id',
            'nome' => 'required|string|max:255',
            'cognome' => 'required|string|max:255',
            // Invito via email: l'indirizzo è quello invitato. Invito via QR senza email: lo inserisce l'aspirante.
            'email' => $invite->email
                ? 'required|email|max:255|in:' . $invite->email
                : 'required|email|max:255',
            'codice_fiscale' => 'nullable|string|max:64',
            'data_nascita' => 'nullable|date',
            'indirizzo' => 'nullable|string|max:255',
            'telefono' => 'nullable|string|max:50',
            'note' => 'nullable|string',
            'privacy_accepted' => 'required|accepted',
        ];
        $request->validate($rules, [], self::admissionAttributeNames($lang));

        $numeroTessera = (int) Member::max('numero_tessera') + 1;
        Member::create([
            'member_type_id' => $request->member_type_id,
            'numero_tessera' => $numeroTessera,
            'nome' => $request->nome,
            'cognome' => $request->cognome,
            'email' => $request->email,
            'codice_fiscale' => $request->filled('codice_fiscale') ? $request->codice_fiscale : null,
            'data_nascita' => $request->filled('data_nascita') ? $request->data_nascita : null,
            'stato' => 'aspirante',
            'domanda_presentata_at' => now(),
            'data_iscrizione' => null,
            'indirizzo' => $request->input('indirizzo'),
            'telefono' => $request->input('telefono'),
            'lingua' => $lang,
            'note' => $request->input('note'),
        ]);

        $invite->markAsUsed();

        return Inertia::render('Members/AdmissionRequestForm', [
            'token' => $token,
            'submitted' => true,
            'appName' => Settings::get('nome_associazione', config('app.name')),
        ]);
    }

    /**
     * Nomi dei campi del form pubblico, nella lingua scelta, per i messaggi di validazione.
     */
    private static function admissionAttributeNames(string $lang): array
    {
        if ($lang === 'en') {
            return [
                'member_type_id' => 'membership type',
                'nome' => 'first name',
                'cognome' => 'last name',
                'email' => 'email',
                'codice_fiscale' => 'tax code',
                'data_nascita' => 'date of birth',
                'indirizzo' => 'address',
                'telefono' => 'phone',
                'note' => 'notes',
                'privacy_accepted' => 'privacy notice',
            ];
        }

        return [
            'member_type_id' => 'tipologia',
            'nome' => 'nome',
            'cognome' => 'cognome',
            'email' => 'email',
            'codice_fiscale' => 'codice fiscale',
            'data_nascita' => 'data di nascita',
            'indirizzo' => 'indirizzo',
            'telefono' => 'telefono',
            'note' => 'note',
            'privacy_accepted' => 'informativa privacy',
        ];
    }
}
