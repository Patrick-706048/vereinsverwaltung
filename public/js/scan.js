/* Belegscanner: Foto aufnehmen, Ecken erkennen und korrigieren, entzerren, als PDF ins Formular legen.
   Läuft komplett im Browser, ohne Fremdbibliothek. */
(function () {
  'use strict';
  var $ = function (id) { return document.getElementById(id); };
  var box = $('scan'), kamera = $('scan-kamera'), ziel = $('d'), flaeche = $('scan-flaeche');
  if (!box || !window.DataTransfer || !window.createImageBitmap) return;
  box.hidden = false;
  var seiten = [], bild = null, ecken = null, zug = -1;
  var MAX_FOTO = 2400, MAX_BYTES = 9.5 * 1024 * 1024;

  function leinwand(b, h) { var c = document.createElement('canvas'); c.width = b; c.height = h; return c; }
  function meldung(t) { $('scan-meldung').textContent = t; }

  // Größte zusammenhängende helle Fläche (Papier auf dunklerem Grund) suchen, ihre äußersten Punkte sind die Ecken.
  function erkennen(c) {
    var f = Math.min(1, 400 / Math.max(c.width, c.height)), b = Math.round(c.width * f), h = Math.round(c.height * f);
    var k = leinwand(b, h), x = k.getContext('2d'); x.drawImage(c, 0, 0, b, h);
    var p = x.getImageData(0, 0, b, h).data, n = b * h, g = new Uint8Array(n), hist = new Array(256).fill(0), i, summe = 0;
    for (i = 0; i < n; i++) { g[i] = (p[4 * i] * 299 + p[4 * i + 1] * 587 + p[4 * i + 2] * 114) / 1000; hist[g[i]]++; summe += g[i]; }
    var wd = 0, sd = 0, best = 0, schwelle = 128; // Schwellwert nach Otsu
    for (i = 0; i < 256; i++) {
      wd += hist[i]; sd += i * hist[i];
      if (!wd || wd === n) continue;
      var diff = sd / wd - (summe - sd) / (n - wd), v = wd * (n - wd) * diff * diff;
      if (v > best) { best = v; schwelle = i; }
    }
    var gesehen = new Uint8Array(n), stapel = new Int32Array(n), groesste = 0, erg = null;
    for (var s = 0; s < n; s++) {
      if (gesehen[s] || g[s] <= schwelle) continue;
      var oben = 0, anzahl = 0, e = [s, s, s, s], w = [Infinity, -Infinity, -Infinity, Infinity];
      stapel[oben++] = s; gesehen[s] = 1;
      while (oben) {
        var q = stapel[--oben], qx = q % b, qy = (q - qx) / b; anzahl++;
        var su = qx + qy, df = qx - qy;
        if (su < w[0]) { w[0] = su; e[0] = q; }
        if (df > w[1]) { w[1] = df; e[1] = q; }
        if (su > w[2]) { w[2] = su; e[2] = q; }
        if (df < w[3]) { w[3] = df; e[3] = q; }
        var nb = [qx > 0 ? q - 1 : -1, qx < b - 1 ? q + 1 : -1, qy > 0 ? q - b : -1, qy < h - 1 ? q + b : -1];
        for (var j = 0; j < 4; j++) { var m = nb[j]; if (m >= 0 && !gesehen[m] && g[m] > schwelle) { gesehen[m] = 1; stapel[oben++] = m; } }
      }
      if (anzahl > groesste) { groesste = anzahl; erg = e; }
    }
    if (!erg || groesste < n * 0.12) return null;
    var v4 = erg.map(function (q) { return { x: q % b, y: Math.floor(q / b) }; }), flaeche4 = 0;
    v4.forEach(function (a, i) { var z = v4[(i + 1) % 4]; flaeche4 += (a.x * z.y - z.x * a.y) / 2; });
    // Fast das ganze Bild (heller Tisch) oder Viereck passt nicht zur Fläche (stark gedreht): lieber selbst ziehen lassen.
    if (flaeche4 > n * 0.93 || flaeche4 < groesste * 0.8 || groesste < flaeche4 * 0.6) return null;
    return v4.map(function (p) { return { x: p.x / f, y: p.y / f }; });
  }

  function ganzesBild(c) {
    var rx = c.width * 0.04, ry = c.height * 0.04;
    return [{ x: rx, y: ry }, { x: c.width - rx, y: ry }, { x: c.width - rx, y: c.height - ry }, { x: rx, y: c.height - ry }];
  }

  function zeichnen() {
    flaeche.width = bild.width; flaeche.height = bild.height;
    var x = flaeche.getContext('2d'), r = Math.max(bild.width, bild.height) / 40;
    x.drawImage(bild, 0, 0);
    x.beginPath(); ecken.forEach(function (p, i) { x[i ? 'lineTo' : 'moveTo'](p.x, p.y); }); x.closePath();
    x.fillStyle = 'rgba(60,200,90,.25)'; x.fill(); x.strokeStyle = '#2fbf5b'; x.lineWidth = r / 4; x.stroke();
    ecken.forEach(function (p) { x.beginPath(); x.arc(p.x, p.y, r, 0, 7); x.fillStyle = 'rgba(255,255,255,.7)'; x.fill(); x.stroke(); });
  }

  function punkt(ev) {
    var r = flaeche.getBoundingClientRect(), f = flaeche.width / r.width;
    return { x: Math.max(0, Math.min(bild.width, (ev.clientX - r.left) * f)), y: Math.max(0, Math.min(bild.height, (ev.clientY - r.top) * f)) };
  }
  flaeche.addEventListener('pointerdown', function (ev) {
    var p = punkt(ev), min = Infinity;
    ecken.forEach(function (e, i) { var d = Math.hypot(e.x - p.x, e.y - p.y); if (d < min) { min = d; zug = i; } });
    if (min > Math.max(bild.width, bild.height) / 8) zug = -1; else { flaeche.setPointerCapture(ev.pointerId); ev.preventDefault(); }
  });
  flaeche.addEventListener('pointermove', function (ev) { if (zug >= 0) { ecken[zug] = punkt(ev); zeichnen(); } });
  ['pointerup', 'pointercancel'].forEach(function (n) { flaeche.addEventListener(n, function () { zug = -1; }); });

  // Perspektive: Abbildung vom geraden Rechteck auf das Viereck im Foto (Heckbert), bilinear abgetastet.
  function entzerren(c, e) {
    var l = function (a, b) { return Math.hypot(e[a].x - e[b].x, e[a].y - e[b].y); };
    var b = Math.max(l(0, 1), l(3, 2)), h = Math.max(l(0, 3), l(1, 2)), f = Math.min(1, 2000 / Math.max(b, h));
    b = Math.max(1, Math.round(b * f)); h = Math.max(1, Math.round(h * f));
    var p0 = e[0], p1 = e[1], p2 = e[2], p3 = e[3];
    var dx1 = p1.x - p2.x, dx2 = p3.x - p2.x, sx = p0.x - p1.x + p2.x - p3.x;
    var dy1 = p1.y - p2.y, dy2 = p3.y - p2.y, sy = p0.y - p1.y + p2.y - p3.y;
    var nenner = dx1 * dy2 - dx2 * dy1 || 1e-9;
    var G = (sx * dy2 - dx2 * sy) / nenner, H = (dx1 * sy - sx * dy1) / nenner;
    var A = p1.x - p0.x + G * p1.x, B = p3.x - p0.x + H * p3.x, D = p1.y - p0.y + G * p1.y, E = p3.y - p0.y + H * p3.y;
    var q = c.getContext('2d').getImageData(0, 0, c.width, c.height).data, W = c.width, aus = leinwand(b, h);
    var ax = aus.getContext('2d'), d = ax.createImageData(b, h), z = d.data, i = 0;
    for (var y = 0; y < h; y++) {
      var v = (y + 0.5) / h;
      for (var x = 0; x < b; x++, i += 4) {
        var u = (x + 0.5) / b, w = G * u + H * v + 1;
        var px = Math.max(0, Math.min(c.width - 1.001, (A * u + B * v + p0.x) / w)), py = Math.max(0, Math.min(c.height - 1.001, (D * u + E * v + p0.y) / w));
        var x0 = px | 0, y0 = py | 0, fx = px - x0, fy = py - y0, o = (y0 * W + x0) * 4, un = o + W * 4;
        for (var k = 0; k < 3; k++) z[i + k] = (q[o + k] * (1 - fx) + q[o + 4 + k] * fx) * (1 - fy) + (q[un + k] * (1 - fx) + q[un + 4 + k] * fx) * fy;
        z[i + 3] = 255;
      }
    }
    ax.putImageData(d, 0, 0);
    return aus;
  }

  // Kleinstes PDF: je Seite ein JPEG, A4-Breite.
  function pdf(liste) {
    var teile = [], laenge = 0, lagen = [], enc = new TextEncoder();
    function rein(t) { var u = typeof t === 'string' ? enc.encode(t) : t; teile.push(u); laenge += u.length; }
    function objekt(nr, kopf, daten) {
      lagen[nr] = laenge; rein(nr + ' 0 obj\n' + kopf + '\n');
      if (daten) { rein('stream\n'); rein(daten); rein('\nendstream\n'); }
      rein('endobj\n');
    }
    rein('%PDF-1.4\n');
    objekt(1, '<< /Type /Catalog /Pages 2 0 R >>');
    objekt(2, '<< /Type /Pages /Count ' + liste.length + ' /Kids [' + liste.map(function (s, i) { return (3 + 3 * i) + ' 0 R'; }).join(' ') + '] >>');
    liste.forEach(function (s, i) {
      var nr = 3 + 3 * i, h = (595 * s.h / s.b).toFixed(2), inhalt = 'q 595 0 0 ' + h + ' 0 0 cm /B Do Q';
      objekt(nr, '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 ' + h + '] /Resources << /XObject << /B ' + (nr + 2) + ' 0 R >> >> /Contents ' + (nr + 1) + ' 0 R >>');
      objekt(nr + 1, '<< /Length ' + inhalt.length + ' >>', inhalt);
      objekt(nr + 2, '<< /Type /XObject /Subtype /Image /Width ' + s.b + ' /Height ' + s.h + ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ' + s.jpg.length + ' >>', s.jpg);
    });
    var xref = laenge, n = lagen.length;
    rein('xref\n0 ' + n + '\n0000000000 65535 f \n');
    for (var i = 1; i < n; i++) rein(String(lagen[i]).padStart(10, '0') + ' 00000 n \n');
    rein('trailer\n<< /Size ' + n + ' /Root 1 0 R >>\nstartxref\n' + xref + '\n%%EOF\n');
    return new File(teile, 'scan.pdf', { type: 'application/pdf' });
  }

  function jpeg(c) {
    var s = atob(c.toDataURL('image/jpeg', 0.8).split(',')[1]), u = new Uint8Array(s.length);
    for (var i = 0; i < s.length; i++) u[i] = s.charCodeAt(i);
    return u;
  }

  function ablegen() {
    var dt = new DataTransfer();
    if (seiten.length) dt.items.add(pdf(seiten));
    ziel.files = dt.files;
    var angekommen = ziel.files.length === (seiten.length ? 1 : 0);
    $('scan-seiten').textContent = '';
    seiten.forEach(function (s) { $('scan-seiten').appendChild(s.vorschau); });
    $('scan-weg').hidden = !seiten.length;
    $('scan-start').textContent = seiten.length ? 'Weitere Seite scannen' : 'Beleg scannen';
    meldung(seiten.length ? 'Gescannt: ' + seiten.length + (seiten.length === 1 ? ' Seite' : ' Seiten') + ' als scan.pdf. Jetzt unten ausfüllen und hochladen.' : '');
    if (!angekommen) meldung('Dieser Browser kann den Scan nicht übernehmen. Bitte ein Foto über „Datei oder Dateien“ hochladen.');
  }

  function schliessen() { $('scan-zuschnitt').hidden = true; $('scan-knoepfe').hidden = false; bild = null; }

  $('scan-start').onclick = function () { kamera.value = ''; kamera.click(); };
  kamera.onchange = function () {
    if (!kamera.files.length) return;
    meldung('Foto wird geladen …');
    var foto = kamera.files[0];
    createImageBitmap(foto, { imageOrientation: 'from-image' }).catch(function () { return createImageBitmap(foto); }).then(function (b) {
      var f = Math.min(1, MAX_FOTO / Math.max(b.width, b.height));
      bild = leinwand(Math.round(b.width * f), Math.round(b.height * f));
      bild.getContext('2d').drawImage(b, 0, 0, bild.width, bild.height); b.close();
      var gefunden = erkennen(bild); ecken = gefunden || ganzesBild(bild); zeichnen();
      $('scan-zuschnitt').hidden = false; $('scan-knoepfe').hidden = true;
      meldung(gefunden ? 'Passen die Ecken? Sonst mit dem Finger verschieben.' : 'Ecken nicht erkannt. Bitte mit dem Finger auf die Ecken des Belegs ziehen.');
      var kopf = document.querySelector('.top'); // die feststehende Kopfleiste darf keine Ecke verdecken
      $('scan-meldung').style.scrollMarginTop = (kopf ? kopf.offsetHeight + 8 : 8) + 'px';
      $('scan-meldung').scrollIntoView({ block: 'start' });
    }).catch(function () { meldung('Das Foto konnte nicht gelesen werden. Bitte noch einmal versuchen.'); });
  };
  $('scan-drehen').onclick = function () {
    var c = leinwand(bild.height, bild.width), x = c.getContext('2d'), h = bild.height;
    x.translate(h, 0); x.rotate(Math.PI / 2); x.drawImage(bild, 0, 0);
    var e = ecken.map(function (p) { return { x: h - p.y, y: p.x }; });
    bild = c; ecken = [e[3], e[0], e[1], e[2]]; zeichnen();
  };
  $('scan-ok').onclick = function () {
    var c = entzerren(bild, ecken), s = { b: c.width, h: c.height, jpg: jpeg(c), vorschau: leinwand(Math.max(1, Math.round(c.width * 220 / c.height)), 220) };
    s.vorschau.getContext('2d').drawImage(c, 0, 0, s.vorschau.width, s.vorschau.height);
    if (seiten.reduce(function (a, x) { return a + x.jpg.length; }, s.jpg.length) > MAX_BYTES) {
      schliessen(); meldung('Mehr Seiten passen nicht in 10 MB. Bitte den Rest als eigenen Beleg hochladen.'); return;
    }
    s.vorschau.style.cssText = 'height:110px;width:auto;border:1px solid #888;margin:0 6px 6px 0';
    seiten.push(s); schliessen(); ablegen();
  };
  $('scan-abbruch').onclick = function () { schliessen(); meldung(''); };
  $('scan-weg').onclick = function () { seiten.pop(); ablegen(); };
  ziel.addEventListener('change', function () { if (seiten.length && ziel.files.length && ziel.files[0].name === 'scan.pdf') return; seiten = []; $('scan-seiten').textContent = ''; $('scan-weg').hidden = true; $('scan-start').textContent = 'Beleg scannen'; meldung(''); });
})();
