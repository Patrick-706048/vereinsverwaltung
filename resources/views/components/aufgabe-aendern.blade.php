@props(['aufgabe', 'aendern', 'loeschen'])
<details class="aendern"><summary>ändern</summary>
 <form method="post" action="{{ $aendern }}" class="row">@csrf @method('PUT')
  <input class="t" name="titel" type="text" value="{{ $aufgabe->titel }}" required aria-label="Titel">
  <input name="tage_vor_termin" type="number" value="{{ $aufgabe->tage_vor_termin }}" placeholder="Tage vor dem Termin" aria-label="Tage vor dem Termin" style="width:150px">
  <button>Speichern</button></form>
 <form method="post" action="{{ $loeschen }}" onsubmit="return confirm('Aufgabe wirklich entfernen?')">@csrf @method('DELETE')<button>Entfernen</button></form>
</details>
