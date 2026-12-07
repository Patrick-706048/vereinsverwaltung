@props(['k'])
@if($t = config('hilfe.texte.'.$k))<p class="hilfe"><span class="hilfe-i" tabindex="0" role="note" aria-label="Hilfe: {{ $t }}" title="Hilfe">ⓘ</span><span class="hilfe-text">{{ $t }}</span></p>@endif
