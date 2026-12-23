/* SIFUT — perilaku antarmuka (vanilla JS, tanpa pustaka) */
(function () {
  'use strict';

  // ---- menu mobile --------------------------------------------------
  document.querySelectorAll('[data-toggle-menu]').forEach(function (tombol) {
    tombol.addEventListener('click', function () {
      var menu = document.getElementById('menu-utama');
      if (menu) {
        menu.classList.toggle('terbuka');
        tombol.setAttribute('aria-expanded', menu.classList.contains('terbuka'));
      }
    });
  });

  // ---- konfirmasi sebelum kirim form --------------------------------
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (!window.confirm(form.getAttribute('data-confirm'))) {
        e.preventDefault();
      }
    });
  });

  // ---- pratinjau gambar sebelum unggah ------------------------------
  document.querySelectorAll('input[type="file"]').forEach(function (input) {
    input.addEventListener('change', function () {
      var pratinjau = document.querySelector('[data-preview-of="' + input.id + '"]');
      if (!pratinjau) {
        return;
      }
      var file = input.files && input.files[0];
      if (file && file.type && file.type.indexOf('image/') === 0) {
        pratinjau.src = URL.createObjectURL(file);
        pratinjau.hidden = false;
      } else {
        pratinjau.hidden = true;
        pratinjau.removeAttribute('src');
      }
    });
  });

  // ---- hitung mundur batas pembayaran -------------------------------
  function perbaruiMundur() {
    document.querySelectorAll('[data-countdown]').forEach(function (el) {
      var batas = new Date(el.getAttribute('data-countdown').replace(' ', 'T')).getTime();
      if (isNaN(batas)) {
        return;
      }
      var sisa = Math.floor((batas - Date.now()) / 1000);
      if (sisa <= 0) {
        el.textContent = 'batas terlewati — muat ulang halaman';
        el.classList.add('kedaluwarsa');
        return;
      }
      var jam = Math.floor(sisa / 3600);
      var menit = Math.floor((sisa % 3600) / 60);
      var detik = sisa % 60;
      el.textContent =
        (jam > 0 ? jam + ' jam ' : '') +
        (menit > 0 ? menit + ' menit ' : '') +
        detik + ' detik';
    });
  }
  perbaruiMundur();
  setInterval(perbaruiMundur, 1000);

  // ---- hilangkan alert flash otomatis --------------------------------
  document.querySelectorAll('.alert').forEach(function (alert) {
    setTimeout(function () {
      alert.style.transition = 'opacity .4s ease';
      alert.style.opacity = '0';
      setTimeout(function () { alert.remove(); }, 400);
    }, 6000);
  });

  // ---- cetak laporan --------------------------------------------------
  document.querySelectorAll('[data-cetak]').forEach(function (tombol) {
    tombol.addEventListener('click', function () {
      window.print();
    });
  });

  // ---- form tolak bukti: alasan wajib di sisi klien juga --------------
  document.querySelectorAll('.form-tolak').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      var alasan = form.querySelector('input[name="alasan"]');
      if (alasan && alasan.value.trim() === '') {
        e.preventDefault();
        alasan.focus();
        alert('Alasan penolakan wajib diisi.');
      }
    });
  });
})();
