@if($kompakt)
 @php($fehltListe = collect(\App\Enums\NachweisArt::cases())->filter(fn ($a) => $z['person']->braucht($a) && ! in_array($z['stand'][$a->value]?->status(), $a->value === 'foto' ? ['unterschrieben', 'nicht erteilt', 'widerrufen'] : ['unterschrieben'], true))->map(fn ($a) => ['sicherheit' => 'Sicherheit', 'foto' => 'Foto', 'hygiene' => 'Hygiene'][$a->value].': '.($z['stand'][$a->value]?->status() ?? 'fehlt')))
 <div class="row"><span class="t"><a href="{{ route('nachweise.person', $z['person']) }}"><b>{{ $z['person']->name }}</b></a> @if($z['person']->minderjaehrig())<span class="pill warn">minderjährig</span>@endif
  <br><span class="hint">{{ $fehltListe->isEmpty() ? 'alles unterschrieben' : $fehltListe->implode(' · ') }}</span>
  @foreach(\App\Enums\NachweisArt::cases() as $art)@php($n = $z['stand'][$art->value])@if($n?->unterzeichnet_am && auth()->user()->can('projekt-nachweise-senden', $projekt))
   <a class="hint" href="{{ route('nachweise.show', ['nachweis' => $n, 'projekt' => $projekt->id]) }}" title="Unterschrift ansehen">{{ ['sicherheit'=>'Sicherheit','foto'=>'Foto','hygiene'=>'Hygiene'][$art->value] }} ✓ ›</a>@endif @endforeach</span>
  @can('projekt-vor-ort', $projekt) @if($z['fehlt'] && ! $zu)<a class="btn" href="{{ route('nachweise.person', $z['person']) }}">Vor Ort ›</a>@endif @endcan</div>
@else
  <div class="row"><span class="t"><a href="{{ route('nachweise.person', $z['person']) }}"><b>{{ $z['person']->name }}</b></a> @if($z['person']->minderjaehrig())<span class="pill warn">minderjährig</span>@endif</span>
   @foreach(\App\Enums\NachweisArt::cases() as $art)
    @php($n = $z['stand'][$art->value])
    @php($st = $n?->status() ?? ($z['person']->braucht($art) ? 'fehlt' : 'nicht nötig'))
    @php($kurz = ['sicherheit'=>'Sicherheit','foto'=>'Foto','hygiene'=>'Hygiene'][$art->value])
    @if($n?->unterzeichnet_am && auth()->user()->can('projekt-nachweise-senden', $projekt))<a class="pill {{ $farben[$st] }}" href="{{ route('nachweise.show', ['nachweis' => $n, 'projekt' => $projekt->id]) }}" title="Unterschrift ansehen">{{ $kurz }}: {{ $st }} ›</a>
    @else <span class="pill {{ $farben[$st] }}">{{ $kurz }}: {{ $st }}</span> @endif
   @endforeach
   @can('projekt-vor-ort', $projekt) @if($z['fehlt'] && ! $zu)<a class="btn" href="{{ route('nachweise.person', $z['person']) }}">Vor Ort ›</a>@endif @endcan</div>
@endif
