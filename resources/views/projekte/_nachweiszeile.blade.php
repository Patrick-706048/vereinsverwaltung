  <div class="row"><span class="t"><a href="{{ route('nachweise.person', $z['person']) }}"><b>{{ $z['person']->name }}</b></a> @if($z['person']->minderjaehrig())<span class="pill warn">minderjährig</span>@endif</span>
   @foreach(\App\Enums\NachweisArt::cases() as $art)
    @php($n = $z['stand'][$art->value])
    @php($st = $n?->status() ?? ($z['person']->braucht($art) ? 'fehlt' : 'nicht nötig'))
    @php($kurz = ['sicherheit'=>'Sicherheit','foto'=>'Foto','hygiene'=>'Hygiene'][$art->value])
    @if($n?->unterzeichnet_am && auth()->user()->can('projekt-nachweise-senden', $projekt))<a class="pill {{ $farben[$st] }}" href="{{ route('nachweise.show', ['nachweis' => $n, 'projekt' => $projekt->id]) }}" title="Unterschrift ansehen">{{ $kurz }}: {{ $st }} ›</a>
    @else <span class="pill {{ $farben[$st] }}">{{ $kurz }}: {{ $st }}</span> @endif
   @endforeach
   @can('projekt-vor-ort', $projekt) @if($z['fehlt'] && ! $zu)<a class="btn" href="{{ route('nachweise.person', $z['person']) }}">Vor Ort ›</a>@endif @endcan</div>
