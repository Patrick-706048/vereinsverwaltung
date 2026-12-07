@extends('layouts.app')
@section('titel', 'Mitglied werden')
@section('inhalt')
<div style="max-width:520px;margin:0 auto"><h2>Mitglied werden</h2>
 <p class="dim">{{ config('app.verein_name') }}: Dein Antrag geht an den Vorstand. Zuerst bestätigst du deine E-Mail-Adresse.</p>
 <form method="post" action="{{ route('beitritt.absenden') }}" class="card" novalidate>@csrf
  <input type="hidden" name="zeit" value="{{ $zeit }}">
  <div style="position:absolute;left:-9999px" aria-hidden="true"><label>Bitte leer lassen <input name="website" type="text" tabindex="-1" autocomplete="off"></label></div>
  <label class="f" for="n">Name</label><input id="n" name="name" type="text" value="{{ old('name') }}" required autocomplete="name">@error('name')<div class="err">{{ $message }}</div>@enderror
  <label class="f" for="e">E-Mail</label><input id="e" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">@error('email')<div class="err">{{ $message }}</div>@enderror
  <label class="f" for="s">Straße und Hausnummer</label><input id="s" name="strasse" type="text" value="{{ old('strasse') }}" autocomplete="street-address">@error('strasse')<div class="err">{{ $message }}</div>@enderror
  <div class="row" style="border:0"><div style="flex:1"><label class="f" for="p">PLZ</label><input id="p" name="plz" type="text" value="{{ old('plz') }}" autocomplete="postal-code">@error('plz')<div class="err">{{ $message }}</div>@enderror</div>
   <div style="flex:2"><label class="f" for="o">Ort</label><input id="o" name="ort" type="text" value="{{ old('ort') }}" autocomplete="address-level2">@error('ort')<div class="err">{{ $message }}</div>@enderror</div></div>
  <label class="f" for="g">Geburtsdatum</label><input id="g" name="geburtsdatum" type="date" value="{{ old('geburtsdatum') }}" required>@error('geburtsdatum')<div class="err">{{ $message }}</div>@enderror
  <p class="hint">Mitglied werden kann man ab 7 Jahren. Unter 18 Jahren: Bitte zusätzlich die Sorgeberechtigten angeben, an sie geht die Bestätigung.</p>
  <label class="f" for="sn">Sorgeberechtigte Person (nur bei Minderjährigen)</label><input id="sn" name="sorgeberechtigte_name" type="text" value="{{ old('sorgeberechtigte_name') }}">@error('sorgeberechtigte_name')<div class="err">{{ $message }}</div>@enderror
  <label class="f" for="se">E-Mail der sorgeberechtigten Person</label><input id="se" name="sorgeberechtigte_email" type="email" value="{{ old('sorgeberechtigte_email') }}">@error('sorgeberechtigte_email')<div class="err">{{ $message }}</div>@enderror
  <label class="f" for="b">Anmerkung (optional)</label><input id="b" name="bemerkung" type="text" value="{{ old('bemerkung') }}">@error('bemerkung')<div class="err">{{ $message }}</div>@enderror
  <label class="row" style="border:0"><input type="checkbox" name="datenschutz" value="1" @checked(old('datenschutz'))>
   @error('datenschutz')<div class="err">{{ $message }}</div>@enderror
   <span>Ich habe die
    @if(config('app.beitritt_datenschutz_url'))
     <a href="{{ config('app.beitritt_datenschutz_url') }}" target="_blank" rel="noopener">Datenschutzhinweise</a>
    @else
     Datenschutzhinweise
    @endif
    @if(config('app.beitritt_satzung_url'))
     und die <a href="{{ config('app.beitritt_satzung_url') }}" target="_blank" rel="noopener">Satzung</a>
    @endif
    gelesen.</span></label>
  @if($errors->any())<div class="err" role="alert">Bitte prüfe die markierten Angaben oben.</div>@endif
  <p><button class="primary" style="width:100%">Antrag senden</button></p></form></div>
@endsection
