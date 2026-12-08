<div class="row"><a class="t" href="{{ route('protokolle.datei', $p) }}">{{ $p->titel }}</a><span class="dim">{{ $p->datum->format('d.m.Y') }}@if(in_array($p->art, \App\Models\Protokoll::SITZUNGEN, true)) · {{ \App\Models\Protokoll::ARTEN[$p->art] }}@endif</span>
 @can('protokolle_verwalten')<details class="aendern"><summary>ändern</summary>
  <form method="post" action="{{ route('protokolle.aendern', $p) }}" class="row">@csrf @method('PUT')
   <input class="t" name="titel" type="text" value="{{ $p->titel }}" required aria-label="Titel">
   <input name="datum" type="date" value="{{ $p->datum->toDateString() }}" required aria-label="Datum" style="width:auto">
   <select name="art" aria-label="Art" style="width:auto">@foreach(\App\Models\Protokoll::ARTEN as $k => $t)<option value="{{ $k }}" @selected($p->art === $k)>{{ $t }}</option>@endforeach</select>
   @isset($ordner)<select name="ordner_id" aria-label="Ordner" style="width:auto"><option value="">ohne Ordner</option>@foreach($ordner as $o)<option value="{{ $o->id }}" @selected($p->ordner_id === $o->id)>{{ $o->name }}</option>@endforeach</select>@endisset
   <button>Speichern</button></form>
  <form method="post" action="{{ route('protokolle.loeschen', $p) }}" onsubmit="return confirm('Aus der Liste entfernen? Die Datei bleibt im Archiv.')">@csrf @method('DELETE')<button>Aus Liste entfernen</button></form></details>@endcan</div>
