<?php

namespace App\Services\Requests;

/** Automatic replies shown to the listener (form result + status page). */
class RequestReplies
{
    public const TEXT = [
        'received' => ['sr' => 'Hvala! Vaša muzička želja je primljena.', 'en' => 'Thank you! Your song request has been received.'],
        'accepted' => ['sr' => 'Vaša muzička želja je prihvaćena. Pesma je pronađena u našoj bazi i čeka emitovanje.', 'en' => 'Your song request has been accepted. The song is in our library and is waiting to be played.'],
        'duplicate' => ['sr' => 'Vaša muzička želja je prihvaćena. Ova pesma je već u redu za emitovanje.', 'en' => 'Your request has been accepted. This song is already queued for broadcast.'],
        'not_found' => ['sr' => 'Nažalost, ovu pesmu trenutno nemamo u našoj muzičkoj biblioteci.', 'en' => 'Unfortunately, we do not have this song in our music library at the moment.'],
        'unavailable' => ['sr' => 'Pesma postoji u našoj biblioteci, ali trenutno nije dostupna za emitovanje na zahtev.', 'en' => 'The song is in our library but is not available for requests at the moment.'],
        'escalated' => ['sr' => 'Vaš zahtev je prosleđen moderatoru.', 'en' => 'Your request has been forwarded to a moderator.'],
        'limit_listener' => ['sr' => 'Dostigli ste dnevni broj muzičkih želja. Pokušajte ponovo sutra.', 'en' => 'You have reached the daily number of song requests. Please try again tomorrow.'],
        'limit_recent' => ['sr' => 'Ova pesma je nedavno emitovana. Pošaljite želju ponovo malo kasnije.', 'en' => 'This song was played recently. Please request it again later.'],
        'limit_queue' => ['sr' => 'Red muzičkih želja je trenutno pun. Pokušajte ponovo za neko vreme.', 'en' => 'The request queue is full right now. Please try again later.'],
        'limit_hours' => ['sr' => 'Muzičke želje se trenutno ne primaju za emitovanje u ovom terminu.', 'en' => 'Song requests are not being scheduled at this time of day.'],
        'rejected' => ['sr' => 'Vaš zahtev nije prihvaćen.', 'en' => 'Your request was not accepted.'],
        'sent' => ['sr' => 'Vaša pesma je poslata u program.', 'en' => 'Your song has been sent to the playout system.'],
        'confirmed' => ['sr' => 'Vaša pesma je potvrđeno ubačena u program.', 'en' => 'Your song has been confirmed in the playout queue.'],
        'played' => ['sr' => 'Vaša pesma je emitovana. Hvala što slušate!', 'en' => 'Your song has been played. Thanks for listening!'],
        'failed' => ['sr' => 'Pesmu trenutno nije moguće poslati u program – moderator je obavešten.', 'en' => 'The song could not be sent to the playout system – a moderator has been notified.'],
        'expired' => ['sr' => 'Vaša želja nije stigla na red u predviđenom vremenu.', 'en' => 'Your request could not be scheduled in time.'],
    ];

    public static function text(?string $key, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $row = self::TEXT[$key ?? 'received'] ?? self::TEXT['received'];

        return $row[$locale] ?? $row['sr'];
    }
}
