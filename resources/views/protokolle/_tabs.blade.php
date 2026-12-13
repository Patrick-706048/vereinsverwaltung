<p class="btn-gruppe"><a class="btn {{ request()->routeIs('protokolle.*') ? 'primary' : '' }}" href="{{ route('protokolle.index') }}">Sitzungsprotokolle</a>
 <a class="btn {{ request()->routeIs('dokumente.*') ? 'primary' : '' }}" href="{{ route('dokumente.index') }}">Dokumente</a></p>
