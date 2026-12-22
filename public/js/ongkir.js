(function () {
    var f = document.getElementById('f-ongkir'); if (!f) return;
    var d = f.dataset, cari = document.getElementById('cari-lokasi'), hasil = document.getElementById('hasil-lokasi'),
        idt = document.getElementById('id_tujuan'), lbl = document.getElementById('lokasi_label'),
        pilih = document.getElementById('lokasi-terpilih'), box = document.getElementById('daftar-layanan'),
        btn = document.getElementById('btn-co'), elOngkir = document.getElementById('v-ongkir'), elTotal = document.getElementById('v-total'),
        subtotal = Number(d.subtotal), token = f.querySelector('input[name=_token]').value, lama = d.layanan || '', timer = null;

    function rp(n) { return 'Rp ' + Number(n).toLocaleString('id-ID'); }
    function set(o) { elOngkir.textContent = o === null ? 'Pilih layanan' : rp(o); elTotal.textContent = rp(subtotal + (o || 0)); btn.disabled = o === null; }
    function pesan(t) { box.className = 'muted'; box.textContent = t; set(null); }

    function hitung(id) {
        pesan('Menghitung ongkir...');
        fetch(d.urlHitung, {
            method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
            body: JSON.stringify({ tujuan: Number(id), mode: d.mode || null })
        })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
            .then(function (x) {
                if (!x.ok) { pesan(x.j.pesan || 'Ongkir tidak dapat dihitung.'); return; }
                box.className = ''; box.innerHTML = ''; set(null);
                x.j.layanan.forEach(function (l) {
                    var lab = document.createElement('label'); lab.className = 'kr-ship';
                    var r = document.createElement('input'); r.type = 'radio'; r.name = 'layanan'; r.value = l.layanan; r.required = true;
                    r.addEventListener('change', function () { set(l.biaya); });
                    var t = document.createElement('span'); t.textContent = ' ' + l.kurir + ' ' + l.layanan + (l.etd ? ' (' + l.etd + ')' : '');
                    var h = document.createElement('strong'); h.textContent = rp(l.biaya);
                    var kiri = document.createElement('span'); kiri.appendChild(r); kiri.appendChild(t);
                    lab.appendChild(kiri); lab.appendChild(h); box.appendChild(lab);
                    if (lama && lama === l.layanan) { r.checked = true; set(l.biaya); }
                });
            }).catch(function () { pesan('Layanan ongkir sedang bermasalah. Coba lagi.'); });
    }

    function pilihLokasi(x) {
        idt.value = x.id; lbl.value = x.label; pilih.textContent = 'Tujuan: ' + x.label;
        hasil.hidden = true; hasil.innerHTML = ''; cari.value = ''; hitung(x.id);
    }

    cari.addEventListener('input', function () {
        clearTimeout(timer); var v = cari.value.trim();
        if (v.length < 3) { hasil.hidden = true; return; }
        timer = setTimeout(function () {
            fetch(d.urlLokasi + '?q=' + encodeURIComponent(v), { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
                .then(function (x) {
                    hasil.innerHTML = ''; hasil.hidden = false;
                    if (!x.ok) { var e = document.createElement('li'); e.textContent = x.j.pesan || 'Pencarian gagal.'; hasil.appendChild(e); return; }
                    if (!x.j.data.length) { var n = document.createElement('li'); n.textContent = 'Lokasi tidak ditemukan.'; hasil.appendChild(n); return; }
                    x.j.data.forEach(function (it) {
                        var li = document.createElement('li'), b = document.createElement('button');
                        b.type = 'button'; b.textContent = it.label; b.addEventListener('click', function () { pilihLokasi(it); });
                        li.appendChild(b); hasil.appendChild(li);
                    });
                }).catch(function () { hasil.hidden = false; hasil.innerHTML = '<li>Pencarian gagal.</li>'; });
        }, 400);
    });

    f.addEventListener('submit', function () { btn.disabled = true; btn.textContent = 'Memproses...'; });
    if (idt.value) { pilih.textContent = 'Tujuan: ' + lbl.value; hitung(idt.value); }
})();