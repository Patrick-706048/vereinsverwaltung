@extends('layouts.app')
@section('titel', $n->artEnum()->bezeichnung())
@section('inhalt')
<div style="max-width:560px;margin:0 auto">
 <h2>{{ $n->artEnum()->bezeichnung() }}</h2>
<x-hilfe k="unterschrift" />
 @if($n->art === 'foto')<p class="hint"><a href="#ablehnen">Keine Fotos erlaubt? Zum Knopf „Nicht einverstanden“ ›</a></p>@endif
 <p class="dim">{{ $n->projekt ? 'Projekt: '.$n->projekt->name : 'Jahr '.$n->jahr }} · für {{ $n->person->name }}</p>
 <div class="card"><h3>{{ $n->text->titel }}</h3><p style="white-space:pre-wrap">{{ $n->text_gerendert ?? $n->text->text }}</p>
  @if($n->text->anhang_pfad)<p class="hint">Dazu gehört das Dokument „{{ $n->text->anhang_name }}“ aus der E-Mail.</p>@endif</div>
 @if($n->hinweise_gerendert)<details class="card"><summary><b>Hinweise zum Datenschutz</b> (bitte lesen, antippen zum Aufklappen)</summary><p style="white-space:pre-wrap">{{ $n->hinweise_gerendert }}</p></details>@endif
 <form method="post" action="{{ $aktion }}" id="f" novalidate>@csrf
  <div id="fehler" class="card bad" role="alert" tabindex="-1" @if(! $errors->any()) hidden @endif>@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
  <label class="row" style="border:0"><input type="checkbox" name="gelesen" id="gelesen" value="1" @checked(old('gelesen'))> <span>Ich habe den Text{{ $n->hinweise_gerendert ? ' und die Hinweise' : '' }} gelesen und verstanden.</span></label>
  @if($n->person->minderjaehrig())<label class="row" style="border:0"><input type="checkbox" name="sorgeberechtigt" id="sorge" value="1" @checked(old('sorgeberechtigt'))> <span>Ich bin sorgeberechtigt und unterschreibe für {{ $n->person->name }}.</span></label>@endif
  @if($n->zusatzfrage_gerendert)<label class="row" style="border:0"><input type="checkbox" name="oeffentlich" value="1" @checked(old('oeffentlich'))> <span>{{ $n->zusatzfrage_gerendert }}</span></label>@endif
  @if($nameFest ?? false)
   <p>Es unterschreibt <b>{{ $n->person->name }}</b> selbst.</p>
  @else
   <label class="f" for="name">Name der unterschreibenden Person</label><input id="name" name="name" type="text" value="{{ old('name', $nameVorschlag ?? '') }}" autocomplete="{{ isset($nameFest) ? 'off' : 'name' }}">
   @if($nameVorschlag ?? false)<p class="hint">Kein Geburtsdatum hinterlegt. Ist die Person minderjährig, hier den Namen der sorgeberechtigten Person eintragen.</p>@endif
  @endif
  <h3 style="margin:14px 0 6px">Unterschrift</h3>
  <canvas id="c" style="width:100%;height:180px;background:#f4f5f8;border:2px dashed #9a9cab;border-radius:12px;touch-action:none"></canvas>
  <input type="hidden" name="unterschrift" id="u" value="{{ old('unterschrift') }}">
  <p class="row" style="border:0"><button type="button" id="clr">Löschen</button> <button class="primary" style="flex:1">Unterschreiben und absenden</button></p>
  @if($n->art === 'foto')<p id="ablehnen"><button name="ablehnen" value="1" style="width:100%">Nicht einverstanden</button><span class="hint">Die Erlaubnis ist freiwillig. Dafür ist keine Unterschrift nötig.</span></p>@endif
 </form></div>
<script nonce="{{ $cspNonce }}">
const c=document.getElementById('c'),x=c.getContext('2d'),u=document.getElementById('u');let d=false,hat=false;
function size(){const r=c.getBoundingClientRect(),s=window.devicePixelRatio||1;c.width=r.width*s;c.height=r.height*s;x.setTransform(s,0,0,s,0,0);x.lineWidth=2.5;x.lineCap='round';x.strokeStyle='#111111'}
size();
if(u.value){const i=new Image();i.onload=()=>{x.drawImage(i,0,0,c.getBoundingClientRect().width,c.getBoundingClientRect().height);hat=true};i.src=u.value}
const p=e=>{const r=c.getBoundingClientRect();return[e.clientX-r.left,e.clientY-r.top]};
c.onpointerdown=e=>{d=true;hat=true;c.setPointerCapture(e.pointerId);x.beginPath();x.moveTo(...p(e))};c.onpointermove=e=>{if(d){x.lineTo(...p(e));x.stroke()}};c.onpointerup=()=>d=false;
document.getElementById('clr').onclick=()=>{x.save();x.setTransform(1,0,0,1,0,0);x.clearRect(0,0,c.width,c.height);x.restore();hat=false;u.value=''};
function melde(t){const f=document.getElementById('fehler');f.innerHTML='';t.forEach(z=>{const v=document.createElement('div');v.textContent=z;f.appendChild(v)});f.hidden=false;f.scrollIntoView({behavior:'smooth',block:'center'});f.focus()}
document.getElementById('f').onsubmit=e=>{const m=[];
 if(e.submitter&&e.submitter.name==='ablehnen'){const s=document.getElementById('sorge'),nm=document.getElementById('name');
  if(s&&!s.checked)m.push('Bitte bestätige mit dem Häkchen, dass du sorgeberechtigt bist.');if(nm&&!nm.value.trim())m.push('Bitte trage deinen Namen ein.');
  if(m.length){e.preventDefault();melde(m)}else if(!confirm('Wirklich festhalten, dass die Erlaubnis nicht erteilt wird?'))e.preventDefault();return}
 if(!document.getElementById('gelesen').checked)m.push('Bitte bestätige mit dem Häkchen, dass du den Text gelesen hast.');
 const s=document.getElementById('sorge');if(s&&!s.checked)m.push('Bitte bestätige mit dem Häkchen, dass du sorgeberechtigt bist.');
 const nm=document.getElementById('name');if(nm&&!nm.value.trim())m.push('Bitte trage deinen Namen ein.');
 if(!hat)m.push('Bitte unterschreibe im grauen Feld mit dem Finger oder der Maus.');
 if(m.length){e.preventDefault();melde(m);return}
 u.value=c.toDataURL('image/png')};
</script>
@endsection
