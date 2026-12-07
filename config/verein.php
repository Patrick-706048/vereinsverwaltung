<?php

/*
 * Regeln aus der Satzung. Die Voreinstellungen stammen vom Pilotverein, jeder Verein gleicht sie mit der eigenen Satzung ab.
 * Bei Änderung der Satzung hier anpassen oder per .env überschreiben.
 */
return [
    // §6: Austritt nur zum Ende eines Quartals, mindestens drei Monate vorher erklärt.
    'kuendigung_frist_monate' => (int) env('KUENDIGUNG_FRIST_MONATE', 3),
    'austritt_nur_zum_quartalsende' => (bool) env('AUSTRITT_NUR_ZUM_QUARTALSENDE', true),
    // §4: jugendliche Mitglieder von 7 bis 15 Jahren, ordentliche ab 16. §5: unter 18 Mitunterzeichnung durch Erziehungsberechtigte.
    'mindestalter' => (int) env('MINDESTALTER', 7),
    'jugendlich_bis' => (int) env('JUGENDLICH_BIS', 15),
    'volljaehrig' => 18,
];
