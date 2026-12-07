@extends('layouts.app')
@section('titel', 'Mitgliedschaft kündigen')
@section('inhalt')
<div style="max-width:520px;margin:0 auto"><h2>Mitgliedschaft kündigen</h2>
 <p class="dim">{{ config('app.verein_name') }}: Nach dem Absenden bestätigst du die Kündigung mit einem Link in einer E-Mail. Erst dann gilt sie als eingegangen.<br>Nach der Satzung ist der Austritt {{ config('verein.austritt_nur_zum_quartalsende') ? 'nur zum Ende eines Quartals' : 'zu einem Termin' }} möglich und muss mindestens {{ config('verein.kuendigung_frist_monate') }} Monate vorher erklärt werden.</p>
 <form method="post" action="{{ route('kuendigung.absenden') }}" class="card" novalidate>@csrf
  <input type="hidden" name="zeit" value="{{ $zeit }}">
  <div style="position:absolute;left:-9999px" aria-hidden="true"><label>Bitte leer lassen <input name="website" type="text" tabindex="-1" autocomplete="off"></label></div>
  <label class="f" for="n">Name</label><input id="n" name="name" type="text" value="{{ old('name') }}" required autocomplete="name">@error('name')<div class="err">{{ $message }}</div>@enderror
  <label class="f" for="e">E-Mail-Adresse (die der Verein von dir kennt)</label><input id="e" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">@error('email')<div class="err">{{ $message }}</div>@enderror
  <label class="f" for="w">Gewünschtes Austrittsdatum (optional, es gilt die Satzung)</label><input id="w" name="wunschdatum" type="date" value="{{ old('wunschdatum') }}">@error('wunschdatum')<div class="err">{{ $message }}</div>@enderror
  <label class="f" for="g">Grund (freiwillig)</label><input id="g" name="grund" type="text" value="{{ old('grund') }}">@error('grund')<div class="err">{{ $message }}</div>@enderror
  @if($errors->any())<div class="err" role="alert">Bitte prüfe die markierten Angaben oben.</div>@endif
  <p><button class="primary" style="width:100%">Kündigung absenden</button></p></form></div>
@endsection
