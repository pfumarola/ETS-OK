<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Pagina per inviare email manuali (testo o HTML) tramite il mailer configurato (es. SMTP).
 * Accesso: admin e segreteria.
 */
class ComposeMailController extends Controller
{
    /** Limite del corpo (HTML senza le immagini incorporate). */
    private const BODY_MAX_BYTES = 262144; // 256 KiB

    /** Tipi immagine ammessi come data URL nel corpo HTML. */
    private const INLINE_IMAGE_MIMES = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    private const INLINE_IMAGE_MAX_BYTES = 3 * 1024 * 1024; // per immagine (decodificata)

    private const INLINE_IMAGES_MAX_COUNT = 10;

    private const INLINE_IMAGES_TOTAL_MAX_BYTES = 15 * 1024 * 1024; // totale decodificato

    /**
     * Limite grezzo del campo body: HTML + immagini in base64 (+33%) + margine per i prefissi data URL.
     */
    private const BODY_RAW_MAX_CHARS = self::BODY_MAX_BYTES + (self::INLINE_IMAGES_TOTAL_MAX_BYTES * 4 / 3) + 65536;

    public function __construct()
    {
        $this->middleware('role:admin,segreteria');
    }

    public function create()
    {
        $from = config('mail.from', []);

        return Inertia::render('Mail/Compose', [
            'mailer' => config('mail.default'),
            'postMaxBytes' => $this->postMaxBytes(),
            'fromPreview' => [
                'address' => $from['address'] ?? '',
                'name' => $from['name'] ?? '',
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'to' => 'required|string|max:2000',
            'cc' => 'nullable|string|max:2000',
            'bcc' => 'nullable|string|max:2000',
            'subject' => 'required|string|max:255',
            'body' => 'required|string|max:' . (int) self::BODY_RAW_MAX_CHARS,
            'is_html' => 'nullable|boolean',
        ]);

        $this->assertTokensValidForField($validated['to'], 'to');
        $this->assertTokensValidForField($validated['cc'] ?? '', 'cc');
        $this->assertTokensValidForField($validated['bcc'] ?? '', 'bcc');

        $to = $this->parseEmailList($validated['to']);
        $cc = $this->parseEmailList($validated['cc'] ?? '');
        $bcc = $this->parseEmailList($validated['bcc'] ?? '');

        if ($to === []) {
            throw ValidationException::withMessages([
                'to' => 'Indica almeno un indirizzo email valido in A.',
            ]);
        }

        $subject = $validated['subject'];
        $body = $validated['body'];
        $isHtml = $request->boolean('is_html');

        $images = [];
        if ($isHtml) {
            [$body, $images] = $this->extractInlineImages($body);
            if (trim(strip_tags($body, '<img>')) === '') {
                throw ValidationException::withMessages(['body' => 'Il messaggio è obbligatorio.']);
            }
        }
        if (strlen($body) > self::BODY_MAX_BYTES) {
            throw ValidationException::withMessages([
                'body' => 'Il messaggio è troppo lungo (massimo ' . (int) (self::BODY_MAX_BYTES / 1024) . ' KB, immagini escluse).',
            ]);
        }
        if ($isHtml) {
            $body = $this->wrapHtmlDocument($body);
        }

        $addressing = function ($message) use ($to, $cc, $bcc, $subject): void {
            $message->to($to)->subject($subject);
            if ($cc !== []) {
                $message->cc($cc);
            }
            if ($bcc !== []) {
                $message->bcc($bcc);
            }
        };

        try {
            if ($isHtml) {
                // Vista vuota: Mailer::send non aggiunge contenuti, l'HTML è impostato nel callback
                // dopo aver incorporato le immagini (embedData restituisce il riferimento cid:).
                Mail::send([], [], function ($message) use ($addressing, $body, $images): void {
                    $addressing($message);
                    $html = $body;
                    foreach ($images as $token => $image) {
                        $cid = $message->embedData($image['data'], $image['name'], $image['mime']);
                        $html = str_replace($token, $cid, $html);
                    }
                    $message->html($html);
                });
            } else {
                Mail::raw($body, $addressing);
            }
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('mail.compose')
                ->with('flash', ['type' => 'error', 'message' => 'Errore nell\'invio: ' . $e->getMessage()])
                ->withInput($request->except(['body']));
        }

        $count = count($to) + count($cc) + count($bcc);

        return redirect()->route('mail.compose')
            ->with('flash', [
                'type' => 'success',
                'message' => 'Email inviata correttamente' . ($count > 1 ? " ({$count} indirizzi totali tra A, CC e BCC)." : '.'),
            ]);
    }

    /**
     * @return list<string>
     */
    private function parseEmailList(string $raw): array
    {
        $raw = str_replace(["\r\n", "\r"], "\n", $raw);
        $parts = preg_split('/[\n,;]+/', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $out = [];
        foreach ($parts as $part) {
            $email = strtolower(trim($part));
            if ($email === '') {
                continue;
            }
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $out[] = $email;
            }
        }

        return array_values(array_unique($out));
    }

    /**
     * Ogni token non vuoto nella stringa deve essere un indirizzo valido.
     *
     * @throws ValidationException
     */
    private function assertTokensValidForField(string $raw, string $field): void
    {
        $raw = str_replace(["\r\n", "\r"], "\n", $raw);
        $parts = preg_split('/[\n,;]+/', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $invalid = [];
        foreach ($parts as $part) {
            $token = trim($part);
            if ($token === '') {
                continue;
            }
            if (! filter_var(strtolower($token), FILTER_VALIDATE_EMAIL)) {
                $invalid[] = $token;
            }
        }
        if ($invalid !== []) {
            $sample = implode(', ', array_slice($invalid, 0, 3)) . (count($invalid) > 3 ? '…' : '');
            throw ValidationException::withMessages([
                $field => 'Indirizzi non validi: ' . $sample,
            ]);
        }
    }

    /**
     * Sostituisce gli src con data URL base64 di immagini ammesse con un token (poi rimpiazzato dal cid).
     *
     * @return array{0: string, 1: array<string, array{data: string, mime: string, name: string}>}
     *
     * @throws ValidationException
     */
    private function extractInlineImages(string $html): array
    {
        $images = [];
        $byHash = [];
        $total = 0;
        $nonce = bin2hex(random_bytes(8));
        $error = null;

        $result = preg_replace_callback(
            '/(\bsrc\s*=\s*)(["\'])\s*(data:[^"\']*)\2/i',
            function (array $m) use (&$images, &$byHash, &$total, &$error, $nonce): string {
                if ($error !== null) {
                    return $m[0];
                }
                $dataUrl = html_entity_decode($m[3], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (! preg_match('#^data:([a-z0-9.+/-]+)((?:;[a-z0-9=._+-]*)*);base64,(.*)$#is', $dataUrl, $parts)) {
                    $error = 'Il messaggio contiene un contenuto incorporato non ammesso: sono consentite solo immagini PNG, JPEG, GIF o WebP.';

                    return $m[0];
                }
                $declared = strtolower($parts[1]);
                if (! isset(self::INLINE_IMAGE_MIMES[$declared])) {
                    $error = 'Tipo di immagine non ammesso (' . $declared . '): sono consentite solo PNG, JPEG, GIF o WebP.';

                    return $m[0];
                }
                $data = base64_decode(preg_replace('/\s+/', '', $parts[3]) ?? '', true);
                if ($data === false || $data === '') {
                    $error = 'Un\'immagine nel messaggio non è valida (dati base64 non leggibili).';

                    return $m[0];
                }
                $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($data) ?: '';
                if (! isset(self::INLINE_IMAGE_MIMES[$mime])) {
                    $error = 'Un\'immagine nel messaggio non è un file PNG, JPEG, GIF o WebP valido.';

                    return $m[0];
                }
                $size = strlen($data);
                if ($size > self::INLINE_IMAGE_MAX_BYTES) {
                    $error = 'Un\'immagine supera la dimensione massima di ' . (int) (self::INLINE_IMAGE_MAX_BYTES / 1048576) . ' MB.';

                    return $m[0];
                }

                $hash = hash('sha256', $data);
                if (! isset($byHash[$hash])) {
                    if (count($images) >= self::INLINE_IMAGES_MAX_COUNT) {
                        $error = 'Troppe immagini nel messaggio (massimo ' . self::INLINE_IMAGES_MAX_COUNT . ').';

                        return $m[0];
                    }
                    $total += $size;
                    if ($total > self::INLINE_IMAGES_TOTAL_MAX_BYTES) {
                        $error = 'Le immagini superano la dimensione totale massima di ' . (int) (self::INLINE_IMAGES_TOTAL_MAX_BYTES / 1048576) . ' MB.';

                        return $m[0];
                    }
                    $n = count($images) + 1;
                    $token = "inline-image-{$nonce}-{$n}";
                    $images[$token] = [
                        'data' => $data,
                        'mime' => $mime,
                        'name' => "immagine-{$n}." . self::INLINE_IMAGE_MIMES[$mime],
                    ];
                    $byHash[$hash] = $token;
                }

                return $m[1] . $m[2] . $byHash[$hash] . $m[2];
            },
            $html
        );

        if ($error !== null || $result === null) {
            throw ValidationException::withMessages(['body' => $error ?? 'Il messaggio non è valido.']);
        }

        return [$result, $images];
    }

    /**
     * Avvolge un frammento HTML in un documento minimale con font sans-serif.
     */
    private function wrapHtmlDocument(string $html): string
    {
        if (preg_match('/<html[\s>]/i', $html)) {
            return $html;
        }

        return '<!DOCTYPE html><html><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1"></head>'
            . '<body style="margin:0;padding:16px;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.5;color:#1f2937;">'
            . $html
            . '</body></html>';
    }

    /**
     * post_max_size di PHP in byte (0 = illimitato).
     */
    private function postMaxBytes(): int
    {
        $raw = trim((string) ini_get('post_max_size'));
        if ($raw === '') {
            return 0;
        }
        $unit = strtolower(substr($raw, -1));
        $value = (int) $raw;

        return match ($unit) {
            'g' => $value * 1024 ** 3,
            'm' => $value * 1024 ** 2,
            'k' => $value * 1024,
            default => $value,
        };
    }
}
