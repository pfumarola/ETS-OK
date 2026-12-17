<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailTemplate extends Model
{
    protected $table = 'email_templates';

    protected $fillable = ['tipo', 'subject', 'body_html', 'subject_en', 'body_html_en'];

    /** Lingue supportate per i template (it = subject/body_html, en = subject_en/body_html_en). */
    public const LANGUAGES = ['it', 'en'];

    /**
     * Sostituisce i placeholder {{key}} in subject e body_html con i valori in $replacements.
     * Nel body i valori sono escapati per HTML. Restituisce null se il template non esiste.
     *
     * Con $lang = 'en' usa oggetto e corpo inglesi; se il corpo inglese è vuoto ricade
     * sul testo italiano (e così l'oggetto, se quello inglese è vuoto).
     */
    public static function render(string $tipo, array $replacements, ?string $lang = 'it'): ?array
    {
        $template = self::where('tipo', $tipo)->first();
        if (! $template) {
            return null;
        }

        [$subjectText, $bodyText] = $template->textsFor($lang);

        $subject = self::replacePlaceholders($subjectText, $replacements, false);
        $body = self::replacePlaceholders($bodyText, $replacements, true);

        return ['subject' => $subject, 'body' => $body];
    }

    /**
     * Oggetto e corpo nella lingua richiesta, con ricaduta sull'italiano.
     *
     * @return array{0: string, 1: string}
     */
    public function textsFor(?string $lang): array
    {
        if (self::normalizeLanguage($lang) === 'en' && trim(strip_tags((string) $this->body_html_en)) !== '') {
            $subject = trim((string) $this->subject_en) !== '' ? (string) $this->subject_en : (string) $this->subject;

            return [$subject, (string) $this->body_html_en];
        }

        return [(string) $this->subject, (string) ($this->body_html ?? '')];
    }

    /** Riduce un valore qualsiasi a una lingua supportata ('it' predefinito). */
    public static function normalizeLanguage(?string $lang): string
    {
        return in_array($lang, self::LANGUAGES, true) ? $lang : 'it';
    }

    private static function replacePlaceholders(string $text, array $replacements, bool $escapeHtml): string
    {
        foreach ($replacements as $key => $value) {
            $placeholder = '{{' . $key . '}}';
            $value = (string) $value;
            if ($escapeHtml) {
                $value = htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
            $text = str_replace($placeholder, $value, $text);
        }

        return $text;
    }
}
