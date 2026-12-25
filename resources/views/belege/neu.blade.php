@extends('layouts.app')
@section('titel', 'Beleg hochladen')
@section('inhalt')
<div style="max-width:520px"><h2>Beleg hochladen</h2>
<x-hilfe k="belege_neu" />
 <p class="dim">PDF, Foto oder E-Rechnung. Bei E-Rechnungen (XRechnung als XML, ZUGFeRD-PDF) werden die Felder automatisch ausgefüllt, du kannst sie überschreiben.
 Viele Anbieter schicken ab 2027 zwei Dateien: das <b>XML</b> ist das rechtsverbindliche Original, die <b>PDF</b> die lesbare Kopie. Wähle beide zusammen aus, beide werden unverändert aufbewahrt.</p>
<form method="post" action="{{ route('belege.speichern') }}" enctype="multipart/form-data" class="card" id="bf" novalidate>@csrf
  <p class="hint">Mit * markierte Angaben sind Pflicht. Bei E-Rechnungen werden sie nach dem Hochladen aus der Datei übernommen, du kannst dann alle Felder leer lassen.</p>
  <div id="fehler" class="card bad" role="alert" tabindex="-1" @if(! $errors->any()) hidden @endif>@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
   @if($errors->any())<div>Bitte wähle die Datei noch einmal aus. Aus Sicherheitsgründen kann der Browser sie nicht behalten, die übrigen Angaben sind erhalten.</div>@endif</div>
  <div id="scan" hidden>
   <p id="scan-knoepfe"><button type="button" id="scan-start">Beleg scannen</button> <button type="button" id="scan-weg" hidden>Letzte Seite entfernen</button></p>
   <input id="scan-kamera" type="file" accept="image/*" capture="environment" hidden>
   <div id="scan-meldung" class="hint" role="status"></div>
   <div id="scan-zuschnitt" hidden>
    <canvas id="scan-flaeche" style="display:block;max-width:100%;max-height:55vh;margin:0 auto;touch-action:none"></canvas>
    <p><button type="button" class="primary" id="scan-ok">Seite übernehmen</button> <button type="button" id="scan-drehen">Drehen</button> <button type="button" id="scan-abbruch">Verwerfen</button></p>
   </div>
   <div id="scan-seiten"></div>
  </div>
  <label class="f" for="d">Datei oder Dateien * (bis 10 MB, höchstens zwei)</label><input id="d" name="datei[]" type="file" accept=".pdf,.jpg,.jpeg,.png,.xml" multiple>
  @error('datei')<div class="err">{{ $message }}</div>@enderror
  <label class="f" for="t">Wofür? (Zweck) *</label><input id="t" name="titel" type="text" value="{{ old('titel') }}">@error('titel')<div class="err">{{ $message }}</div>@enderror
  <label class="f" for="l">Lieferant</label><input id="l" name="lieferant" type="text" value="{{ old('lieferant') }}">
  <label class="f" for="b">Betrag in Euro, z. B. 42,90 *</label><input id="b" name="betrag" type="text" inputmode="decimal" value="{{ old('betrag') }}">@error('betrag')<div class="err">{{ $message }}</div>@enderror
  <label class="f" for="r">Rechnungsdatum *</label><input id="r" name="rechnungsdatum" type="date" value="{{ old('rechnungsdatum') }}">@error('rechnungsdatum')<div class="err">{{ $message }}</div>@enderror
  <label class="f" for="fa">Fällig am (optional)</label><input id="fa" name="faelligkeit" type="date" value="{{ old('faelligkeit') }}">
  <label class="f" for="p">Projekt{{ $nurEigene ? '' : ' (optional)' }}</label><select id="p" name="projekt_id">@unless($nurEigene)<option value="">keins</option> @endunless @foreach($projekte as $p)<option value="{{ $p->id }}" @selected((string) old('projekt_id') === (string) $p->id)>{{ $p->name }}</option>@endforeach</select>
  <label class="f" for="s">Wie ist die Rechnung bezahlt? *</label>
  <select id="s" name="status">@foreach(['unbezahlt' => 'noch unbezahlt', 'privat_gezahlt' => 'ich habe privat bezahlt (Erstattung nötig)', 'vom_verein_bezahlt' => 'vom Verein bezahlt'] as $k => $t)<option value="{{ $k }}" @selected(old('status', 'unbezahlt') === $k)>{{ $t }}</option>@endforeach</select>
  <p><button class="primary">Hochladen</button></p></form></div>
<script nonce="{{ $cspNonce }}">
document.getElementById('bf').onsubmit=function(e){var f=document.getElementById('d').files,m=[];
 if(!f.length)m.push('Bitte wähle eine Datei aus.');
 var nurBilder=f.length>0&&Array.prototype.every.call(f,function(x){return /\.(jpe?g|png)$/i.test(x.name)||x.name==='scan.pdf'});
 if(nurBilder){if(!document.getElementById('t').value.trim())m.push('Bitte trage ein, wofür die Rechnung war.');if(!document.getElementById('b').value.trim())m.push('Bitte trage den Betrag ein, zum Beispiel 42,90.');if(!document.getElementById('r').value)m.push('Bitte trage das Rechnungsdatum ein.');
  var z=document.getElementById('b').value.replace(/[€ ]/g,'').trim();if(z.indexOf(',')>=0)z=z.replace(/\./g,'').replace(/,/g,'.');
  if(z&&!(/^\d{1,7}(\.\d{1,2})?$/.test(z)&&parseFloat(z)>0))m.push('Bitte trage einen gültigen Betrag ein, zum Beispiel 42,90.')}
 if(m.length){e.preventDefault();var b=document.getElementById('fehler');b.innerHTML='';m.forEach(function(z){var v=document.createElement('div');v.textContent=z;b.appendChild(v)});b.hidden=false;b.scrollIntoView({behavior:'smooth',block:'center'});b.focus()}};
</script>
<script src="{{ asset('js/scan.js') }}?v={{ filemtime(public_path('js/scan.js')) }}"></script>
@endsection
