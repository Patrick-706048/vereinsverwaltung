// Allgemeines Verhalten ohne Inline-Attribute (onclick/onsubmit/onchange), wegen der Content-Security-Policy.
// Rueckfrage vor dem Abschicken: data-confirm auf dem <form> oder, bei mehreren Knoepfen mit unterschiedlichem Text, auf dem <button>.
document.addEventListener('submit', function (e) {
    var ziel = (e.submitter && e.submitter.hasAttribute('data-confirm')) ? e.submitter : e.target;
    var text = ziel.getAttribute('data-confirm');
    if (text && !window.confirm(text)) {
        e.preventDefault();
    }
});
// Automatisches Abschicken bei Aenderung (z. B. Auswahlliste, Haekchen) statt onchange="this.form.submit()".
document.addEventListener('change', function (e) {
    if (e.target.classList && e.target.classList.contains('auto-submit') && e.target.form) {
        e.target.form.submit();
    }
});
