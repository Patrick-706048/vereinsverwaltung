<?php

return [
    // Token für die Schnittstelle, über die die Rückmeldungen geprüft werden. Leer = Schnittstelle aus (404).
    'api_token' => env('FEEDBACK_API_TOKEN'),
    'aufbewahrung_monate' => (int) env('FEEDBACK_MONATE', 12),
    'max_zeichen' => 2000,
];
