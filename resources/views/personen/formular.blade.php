<label class="f" for="n">Name</label><input id="n" name="name" type="text" value="{{ old('name', $person->name ?? '') }}" required>
<label class="f" for="e">E-Mail</label><input id="e" name="email" type="email" value="{{ old('email', $person->email ?? '') }}">
<label class="row" style="border:0"><input type="checkbox" name="ist_mitglied" value="1" @checked(old('ist_mitglied', $person->ist_mitglied ?? false))> <span>Ist Mitglied im Verein (nicht ankreuzen bei Gästen und Mitwirkenden ohne Mitgliedschaft)</span></label>
<label class="f" for="g">Geburtsdatum (nur nötig bei Minderjährigen)</label><input id="g" name="geburtsdatum" type="date" value="{{ old('geburtsdatum', isset($person) && $person->geburtsdatum ? $person->geburtsdatum->toDateString() : '') }}">
<label class="f" for="sn">Name der sorgeberechtigten Person (bei Minderjährigen, für die Anrede in Mails)</label><input id="sn" name="sorgeberechtigte_name" type="text" value="{{ old('sorgeberechtigte_name', $person->sorgeberechtigte_name ?? '') }}">
<label class="f" for="s">E-Mail der Sorgeberechtigten (bei Minderjährigen)</label><input id="s" name="sorgeberechtigte_email" type="email" value="{{ old('sorgeberechtigte_email', $person->sorgeberechtigte_email ?? '') }}">
@foreach($errors->all() as $e)<div class="err">{{ $e }}</div>@endforeach
