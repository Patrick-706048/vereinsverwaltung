<?php

namespace App\Enums;

/** Einzeln pro Nutzer an- oder abwählbare Funktionen. Keine festen Rollen. */
enum Funktion: string
{
    case ProjekteVerwalten = 'projekte_verwalten';
    case AufgabenBearbeiten = 'aufgaben_bearbeiten';
    case NachweiseSenden = 'nachweise_senden';
    case VorOrtUnterschreiben = 'vor_ort_unterschreiben';
    case BelegeErfassen = 'belege_erfassen';
    case BelegeErstatten = 'belege_erstatten';
    case MitgliederVerwalten = 'mitglieder_verwalten';
    case ProtokolleVerwalten = 'protokolle_verwalten';
    case RechteVerwalten = 'rechte_verwalten';
    case FeedbackVerwalten = 'feedback_verwalten';

    public function bezeichnung(): string
    {
        return match ($this) {
            self::ProjekteVerwalten => 'Projekte, Bereiche und Vorlagen verwalten',
            self::AufgabenBearbeiten => 'Aufgaben bearbeiten und abhaken',
            self::NachweiseSenden => 'Unterweisungen und Erlaubnisse versenden',
            self::VorOrtUnterschreiben => 'Vor Ort unterschreiben lassen',
            self::BelegeErfassen => 'Belege erfassen',
            self::BelegeErstatten => 'Belege bezahlen und Erstattungen markieren',
            self::MitgliederVerwalten => 'Mitglieder und Beitritte verwalten',
            self::ProtokolleVerwalten => 'Protokolle verwalten',
            self::RechteVerwalten => 'Rechte vergeben',
            self::FeedbackVerwalten => 'Rückmeldungen ansehen und Vorschläge freigeben',
        };
    }
}
