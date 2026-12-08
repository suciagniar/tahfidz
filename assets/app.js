// Sidebar: ciutkan/lebarkan di layar lebar, laci geser di layar kecil
(function () {
  var root = document.documentElement, KEY = 'tahfidz.side';
  var lebar = window.matchMedia('(min-width:992px)');
  var tombol = document.querySelectorAll('[data-side-toggle]');
  function sinkron() {
    var terbuka = lebar.matches ? !root.classList.contains('side-collapsed') : document.body.classList.contains('side-open');
    tombol.forEach(function (b) {
      b.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
      if (lebar.matches) b.setAttribute('aria-label', terbuka ? 'Ciutkan menu samping' : 'Lebarkan menu samping');
      else b.setAttribute('aria-label', terbuka ? 'Tutup menu' : 'Buka menu');
    });
  }
  function tutupLaci() { document.body.classList.remove('side-open'); sinkron(); }
  tombol.forEach(function (b) {
    b.addEventListener('click', function () {
      if (lebar.matches) {
        var c = root.classList.toggle('side-collapsed');
        try { localStorage.setItem(KEY, c ? '1' : '0'); } catch (e) {}
      } else {
        document.body.classList.toggle('side-open');
      }
      sinkron();
    });
  });
  document.querySelectorAll('[data-side-close]').forEach(function (el) { el.addEventListener('click', tutupLaci); });
  document.querySelectorAll('.side a').forEach(function (a) { a.addEventListener('click', tutupLaci); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') tutupLaci(); });
  (lebar.addEventListener ? lebar.addEventListener.bind(lebar, 'change') : lebar.addListener.bind(lebar))(function () { tutupLaci(); });
  sinkron();
  // aktifkan animasi setelah posisi awal terpasang
  requestAnimationFrame(function () { requestAnimationFrame(function () { root.classList.add('side-ready'); }); });
})();

// Nilai geser (range) tampil langsung
document.querySelectorAll('input[type=range][data-out]').forEach(function (r) {
  var o = document.getElementById(r.dataset.out);
  var u = function () { if (o) o.textContent = r.value; };
  r.addEventListener('input', u); u();
});
// Tombol catatan cepat
document.querySelectorAll('[data-fill]').forEach(function (b) {
  b.addEventListener('click', function () {
    var f = b.closest('form'), t = f && f.querySelector('textarea[name=catatan]');
    if (t) { t.value = b.dataset.fill; t.focus(); }
  });
});
// Lihat / sembunyikan password
document.querySelectorAll('[data-toggle-pass]').forEach(function (b) {
  b.addEventListener('click', function () {
    var i = document.getElementById(b.dataset.togglePass);
    i.type = i.type === 'password' ? 'text' : 'password';
    b.firstElementChild.className = i.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
  });
});
// Konfirmasi sebelum kirim
document.querySelectorAll('form[data-confirm]').forEach(function (f) {
  f.addEventListener('submit', function (e) { if (!confirm(f.dataset.confirm)) e.preventDefault(); });
});
// Batas ayat mengikuti surah yang dipilih
document.querySelectorAll('select.surah-sel').forEach(function (sel) {
  var f = sel.closest('form'), m = f.querySelector('[name=ayat_mulai]'), s = f.querySelector('[name=ayat_selesai]'), h = f.querySelector('.ayat-hint');
  var u = function () {
    var n = sel.selectedOptions[0].dataset.ayat;
    m.max = n; s.max = n;
    if (h) h.textContent = 'Surah ini punya ' + n + ' ayat';
  };
  sel.addEventListener('change', u); u();
});
// Absen: tandai semua murid sekaligus
document.querySelectorAll('[data-semua]').forEach(function (b) {
  b.addEventListener('click', function () {
    document.querySelectorAll('input[type=radio][data-absen][value="' + b.dataset.semua + '"]').forEach(function (r) { r.checked = true; });
  });
});
// Panel progres hafalan: tab juz/surah, filter status, detail + tandai tuntas
document.querySelectorAll('.panel-prog').forEach(function (pn) {
  var views = pn.querySelectorAll('[data-view]');
  pn.querySelectorAll('[data-tab]').forEach(function (t) {
    t.addEventListener('click', function (e) {
      e.preventDefault();
      pn.querySelectorAll('[data-tab]').forEach(function (x) { x.classList.toggle('on', x === t); });
      views.forEach(function (v) { v.hidden = v.dataset.view !== t.dataset.tab; });
    });
  });
  function saring(v, f) {
    v.querySelectorAll('[data-filter]').forEach(function (b) { b.classList.toggle('on', b.dataset.filter === f); });
    v.querySelectorAll('[data-detail]').forEach(function (c) { c.hidden = f !== 'semua' && c.dataset.status !== f; });
  }
  views.forEach(function (v) {
    v.querySelectorAll('[data-filter]').forEach(function (b) { b.addEventListener('click', function () { saring(v, b.dataset.filter); }); });
    saring(v, pn.dataset.awal || 'semua');
  });
  var md = document.getElementById('mdHafalan');
  if (!md || !window.bootstrap) return;
  var modal = new bootstrap.Modal(md), $ = function (id) { return document.getElementById(id); };
  var label = { tuntas: ['c-ok', 'Tuntas'], sebagian: ['c-wait', 'Sebagian'], belum: ['c-mute', 'Belum tuntas'] };
  var form = $('mdForm');
  pn.querySelectorAll('[data-detail]').forEach(function (c) {
    c.addEventListener('click', function () {
      var d = c.dataset, l = label[d.status];
      $('mdJudul').textContent = d.judul;
      $('mdRentang').textContent = d.rentang;
      $('mdStatus').className = 'chip ' + l[0]; $('mdStatus').textContent = l[1];
      $('mdManual').hidden = d.manual !== '1';
      $('mdBar').style.width = d.persen + '%';
      $('mdAngka').textContent = d.hafal + ' dari ' + d.jumlah + ' ayat (' + d.persen + '%)';
      if (form) {
        form.querySelector('[name=jenis]').value = d.jenis;
        form.querySelector('[name=nomor]').value = d.nomor;
        $('mdTandai').hidden = d.status === 'tuntas';
        $('mdBatal').hidden = d.manual !== '1';
        $('mdFoot').hidden = $('mdTandai').hidden && $('mdBatal').hidden;
        $('mdInfo').textContent = d.manual === '1'
          ? 'Ditandai tuntas oleh guru. Ayat dari setoran yang sudah divalidasi tetap dihitung.'
          : (d.status === 'tuntas' ? 'Tuntas berdasarkan setoran yang sudah divalidasi, jadi tidak ada yang perlu dibatalkan.' : '');
      }
      modal.show();
    });
  });
  if (form) form.addEventListener('submit', function (e) {
    if (e.submitter && e.submitter.value === 'tandai' && !confirm('Tandai ' + $('mdJudul').textContent + ' sebagai tuntas? Seluruh ayatnya akan dihitung sebagai hafalan murid.')) e.preventDefault();
  });
});

// Absen: pilih cara absen (guru / murid sendiri) menampilkan bagian yang sesuai
document.querySelectorAll('input[data-mode]').forEach(function (r) {
  r.addEventListener('change', function () {
    var m = document.querySelector('input[data-mode]:checked').value, f = r.closest('form');
    f.querySelectorAll('[data-hanya]').forEach(function (el) { el.hidden = el.dataset.hanya !== m; });
    var b = f.querySelector('[data-label-guru]');
    if (b) b.querySelector('span').textContent = m === 'mandiri' ? b.dataset.labelMandiri : b.dataset.labelGuru;
  });
});
// Timer mundur: dihitung dari sisa detik server, jadi tidak terpengaruh jam perangkat
document.querySelectorAll('[data-sisa]').forEach(function (el) {
  var akhir = Date.now() + parseInt(el.dataset.sisa, 10) * 1000;
  var tik = function () {
    var s = Math.max(0, Math.round((akhir - Date.now()) / 1000));
    el.textContent = String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
    if (s <= 30) el.classList.add('habis-dekat');
    if (s === 0 && el.dataset.reload) { clearInterval(iv); setTimeout(function () { location.reload(); }, 1200); }
  };
  var iv = setInterval(tik, 1000); tik();
});
// Segarkan halaman otomatis (pemantauan absen)
document.querySelectorAll('[data-auto-muat]').forEach(function (el) {
  setTimeout(function () { location.reload(); }, parseInt(el.dataset.autoMuat, 10) * 1000);
});
