@extends('layouts.app')
@section('titel', 'Hilfe')
@section('inhalt')
<h2>Hilfe</h2>
<p class="dim">Kein Handbuch: Die Texte stehen auch kurz an den Stellen im Programm, wo man etwas tut. Hier sind sie gesammelt, zum Nachschlagen. Mit Strg+F (Cmd+F am Mac) suchst du darin.</p>
<div class="card"><label class="row" style="border:0"><input type="checkbox" id="hilfetoggle" checked> <span>Hilfe-Symbole (ⓘ) auf den Seiten anzeigen</span></label></div>
@foreach($gruppen as $titel => $keys)
 <div class="card"><h3>{{ $titel }}</h3>
  @foreach($keys as $k)<p style="display:flex;gap:8px;color:var(--dim);font-size:14px"><span aria-hidden="true" style="color:var(--blue)">ⓘ</span><span>{{ $texte[$k] }}</span></p>@endforeach</div>
@endforeach
<p class="dim">Etwas fehlt oder ist unklar? Unten rechts auf „Rückmeldung“ tippen.</p>
<script nonce="{{ $cspNonce }}">(function(){var c=document.getElementById("hilfetoggle");c.checked=document.documentElement.getAttribute("data-hilfe")!=="aus";c.onchange=function(){var w=c.checked?"an":"aus";document.documentElement.setAttribute("data-hilfe",w);try{localStorage.setItem("hilfe",w)}catch(e){}}})();</script>
@endsection
