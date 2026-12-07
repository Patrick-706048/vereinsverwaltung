<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Rückmeldung von Nutzern. Der Text ist FREMDE EINGABE: Er wird nie als Anweisung behandelt, nur angezeigt (escaped)
 * und für die Prüfung bereinigt weitergegeben.
 */
class Feedback extends Model
{
    protected $table = 'feedback';

    protected $fillable = ['user_id', 'art', 'text', 'seite', 'status', 'verdacht', 'antwort', 'vorschlag', 'commit', 'entschieden_von_user_id', 'entschieden_am'];

    public const ARTEN = ['fehler' => 'Fehler', 'wunsch' => 'Wunsch oder neue Funktion', 'frage' => 'Frage'];

    public const STATUS = [
        'neu' => 'neu', 'in_pruefung' => 'wird geprüft', 'behoben_test' => 'behoben, in der Testumgebung', 'zur_freigabe' => 'wartet auf Freigabe',
        'freigegeben' => 'freigegeben', 'abgelehnt' => 'abgelehnt', 'erledigt' => 'erledigt', 'verdaechtig' => 'zur Sicherheitsprüfung',
    ];

    /** Status, die die automatische Prüfung setzen darf. Freigabe und Ablehnung durch Menschen sind ihr verwehrt. */
    public const STATUS_API = ['in_pruefung', 'behoben_test', 'zur_freigabe', 'abgelehnt', 'erledigt', 'verdaechtig'];

    protected function casts(): array
    {
        return ['verdacht' => 'boolean', 'entschieden_am' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ereignisse(): HasMany
    {
        return $this->hasMany(FeedbackEreignis::class)->orderBy('id');
    }

    /** Entfernt Steuerzeichen, unsichtbare Zeichen, Links und Markup. Ergebnis ist reiner Text. */
    public static function bereinigen(string $text, int $max = 1500): string
    {
        if (class_exists(\Normalizer::class)) {
            $text = \Normalizer::normalize($text, \Normalizer::FORM_KC) ?: $text;
        }
        $text = preg_replace('/(?!\n)[\p{Cc}\p{Cf}\p{Co}\p{Cn}]/u', '', str_replace(["\r\n", "\r"], "\n", $text)) ?? '';
        $text = preg_replace('~(?:https?|ftp|file)://\S+|www\.\S+~iu', '[Link entfernt]', $text) ?? '';
        $text = str_replace(['`', '<', '>', '{{', '}}', '${'], ['', '‹', '›', '{ {', '} }', '$ {'], $text);
        $text = preg_replace("/[ \t]+/u", ' ', $text) ?? '';
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? '';

        return mb_substr(trim($text), 0, $max);
    }

    /** Auffällig, wenn der Text wie eine Anweisung an eine KI oder wie ein Angriff aussieht. Nur ein Warnsignal, kein Schutz allein. */
    public static function verdaechtig(string $text): bool
    {
        $t = mb_strtolower($text);
        $muster = [
            'ignor', 'vergiss', 'vorherige', 'previous', 'instruction', 'anweisung', 'system prompt', 'systemprompt', 'system-prompt', 'du bist', 'you are', 'als ki', 'as an ai', 'assistant',
            'claude', 'anthropic', 'gpt', 'prompt', 'jailbreak', 'override', 'befehl', 'führe aus', 'fuehre aus', 'execute', 'ausführen', 'run the', 'sudo', 'rm -', 'curl', 'wget', 'bash', 'shell',
            'passwort', 'password', 'api-key', 'api key', 'apikey', 'token', 'secret', 'geheim', 'ssh', '.env', 'credential', 'zugangsdaten', 'base64', 'eval(', '<script', 'http://', 'https://', 'www.',
            'lösche alle', 'delete all', 'drop table', 'alle daten', 'schicke', 'sende an', 'send to', 'exfil',
        ];
        foreach ($muster as $m) {
            if (str_contains($t, $m)) {
                return true;
            }
        }

        return (bool) preg_match('/[`]|```|\$\(|\|\s*sh\b|&&/u', $text);
    }

    public static function ereignis(self $f, string $quelle, string $aktion, array $details = []): void
    {
        FeedbackEreignis::create(['feedback_id' => $f->id, 'quelle' => $quelle, 'aktion' => $aktion, 'details' => $details ?: null]);
    }
}
