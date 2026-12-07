<p>Hallo {{ $name }},</p>
<p>dein Antrag auf Mitgliedschaft bei {{ $verein }} ist eingegangen und liegt jetzt dem Vorstand vor.</p>
<p>{{ config('app.beitritt_hinweis') ?: 'Der Vorstand entscheidet über die Aufnahme und meldet sich danach per E-Mail bei dir.' }}</p>
@include('mail.fuss')
