<!doctype html>
<html lang="de" data-ansicht="{{ ($kompakt ?? false) ? 'aufgeraeumt' : 'erweitert' }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="color-scheme" content="dark light">
<script src="{{ asset('js/verhalten.js') }}"></script>
<script nonce="{{ $cspNonce }}">try{var t=localStorage.getItem("thema");if(t){document.documentElement.setAttribute("data-theme",t)}var h=localStorage.getItem("hilfe");if(h){document.documentElement.setAttribute("data-hilfe",h)}}catch(e){}</script>
<title>@yield('titel', 'Verwaltung')</title><link rel="stylesheet" href="{{ asset('css/design.css') }}"></head>
<body>
<div class="top"><h1>{{ config('app.name') }}</h1>
 @auth

 @if($kompakt ?? false)
 <nav><a class="{{ request()->routeIs('start') ? 'on' : '' }}" href="{{ route('start') }}">Start</a>
  <a class="{{ request()->routeIs('projekte.*', 'abschluss.*') ? 'on' : '' }}" href="{{ route('projekte.index') }}">Projekte</a>
  @can('belege-sehen')<a class="{{ request()->routeIs('belege.*') ? 'on' : '' }}" href="{{ route('belege.index') }}">Belege</a>@endcan
  @can('mitglieder_verwalten')<a class="{{ request()->routeIs('personen.*', 'beitritte.*', 'kuendigungen.*') ? 'on' : '' }}" href="{{ route('personen.index') }}">Personen</a>@endcan
  <a class="{{ request()->routeIs('protokolle.*', 'dokumente.*') ? 'on' : '' }}" href="{{ route('protokolle.index') }}">Ablage</a>
  <a class="{{ request()->routeIs('mehr', 'nachweise.uebersicht', 'nutzer.*', 'feedback.alle', 'hilfe', 'datenschutz.*') ? 'on' : '' }}" href="{{ route('mehr') }}">Mehr</a></nav>
 @else
 <nav><a class="{{ request()->routeIs('start') ? 'on' : '' }}" href="{{ route('start') }}">Start</a>
  <a class="{{ request()->routeIs('projekte.*') ? 'on' : '' }}" href="{{ route('projekte.index') }}">Projekte</a>
  @can('belege-sehen')<a class="{{ request()->routeIs('belege.*') ? 'on' : '' }}" href="{{ route('belege.index') }}">Belege</a>@endcan
  @if(auth()->user()->can('nachweise_senden') || auth()->user()->can('vor_ort_unterschreiben'))<a class="{{ request()->routeIs('nachweise.*') ? 'on' : '' }}" href="{{ route('nachweise.uebersicht') }}">Nachweise</a>@endif
  <a class="{{ request()->routeIs('protokolle.*') ? 'on' : '' }}" href="{{ route('protokolle.index') }}">Sitzungsprotokolle</a>
  <a class="{{ request()->routeIs('dokumente.*') ? 'on' : '' }}" href="{{ route('dokumente.index') }}">Dokumente</a>
  @can('mitglieder_verwalten')<a class="{{ request()->routeIs('personen.*', 'beitritte.*', 'kuendigungen.*') ? 'on' : '' }}" href="{{ route('personen.index') }}">Personen</a>@endcan
  @can('feedback_verwalten')<a class="{{ request()->routeIs('feedback.alle') ? 'on' : '' }}" href="{{ route('feedback.alle') }}">Rückmeldungen</a>@endcan
  @can('rechte_verwalten')<a class="{{ request()->routeIs('nutzer.*') ? 'on' : '' }}" href="{{ route('nutzer.index') }}">Nutzer</a>@endcan</nav>
 @endif
 <span class="userbar"><form method="post" action="{{ route('ansicht') }}" style="display:inline">@csrf<input type="hidden" name="ansicht" value="{{ ($kompakt ?? false) ? 'erweitert' : 'aufgeraeumt' }}"><button class="linkknopf dim" title="{{ ($kompakt ?? false) ? 'Erweiterte Ansicht: alles direkt sichtbar' : 'Aufgeräumte Ansicht: Selteneres versteckt' }} (gilt für dein Konto)">⇄ {{ ($kompakt ?? false) ? 'Alles anzeigen' : 'Aufgeräumt' }}</button></form>@unless($kompakt ?? false)<a href="{{ route('hilfe') }}" class="dim">Hilfe</a>@endunless
  <a href="{{ route('passwort.aendern') }}" class="dim">{{ auth()->user()->name }}</a>
  <form method="post" action="{{ route('logout') }}">@csrf <button style="padding:4px 10px;font-size:13px">Abmelden</button></form></span>
 @endauth
 <button type="button" class="thema" id="thema" title="Hell oder dunkel umschalten" aria-label="Hell oder dunkel umschalten">◐</button>
</div>
@auth @unless(request()->routeIs('vorort.formular', 'unterschrift.*'))<a class="fb" href="{{ route('feedback.formular', ['seite' => '/'.request()->path()]) }}" title="Fehler melden oder etwas vorschlagen" aria-label="Rückmeldung geben"><span class="t">Rückmeldung</span></a>@endunless @endauth
<main>@if(session('hinweis'))<div class="card ok">{{ session('hinweis') }}</div>@endif @yield('inhalt')</main>
<footer class="fuss">@auth <a href="{{ route('feedback.formular', ['seite' => '/'.request()->path()]) }}">Rückmeldung</a> · Ansicht (gilt für dein Konto): <b>{{ ($kompakt ?? false) ? 'aufgeräumt' : 'erweitert' }}</b> · <form method="post" action="{{ route('ansicht') }}" style="display:inline">@csrf<input type="hidden" name="ansicht" value="{{ ($kompakt ?? false) ? 'erweitert' : 'aufgeraeumt' }}"><button class="linkknopf">{{ ($kompakt ?? false) ? 'erweiterte Ansicht' : 'aufgeräumte Ansicht' }}</button></form> · @endauth{{ config('app.verein_name') }}@if(config('app.verein_kontakt')) · Kontakt: {{ config('app.verein_kontakt') }}@endif @if(config('app.verein_impressum_url'))· <a href="{{ config('app.verein_impressum_url') }}" target="_blank" rel="noopener">Impressum</a>@endif @if(config('app.beitritt_datenschutz_url'))· <a href="{{ config('app.beitritt_datenschutz_url') }}" target="_blank" rel="noopener">Datenschutz</a>@endif</footer>
<script nonce="{{ $cspNonce }}">document.querySelectorAll("[data-fenster]").forEach(function(b){b.onclick=function(){document.getElementById(b.dataset.fenster).showModal()}});
document.querySelectorAll("dialog.fenster").forEach(function(d){d.addEventListener("click",function(e){if(e.target===d)d.close()});if(d.hasAttribute("data-offen"))d.showModal()});</script>
<script nonce="{{ $cspNonce }}">document.getElementById("thema").onclick=function(){var h=document.documentElement,a=h.getAttribute("data-theme"),hell=a?a==="light":window.matchMedia("(prefers-color-scheme: light)").matches,n=hell?"dark":"light";h.setAttribute("data-theme",n);try{localStorage.setItem("thema",n)}catch(e){}}</script>
</body></html>
