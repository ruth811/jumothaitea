/* Tombol −/+ dan total sementara pada form pilih menu (waiter dan pelanggan). Total resmi dihitung server. */
function hitungJumlah(idForm) {
    var form = document.getElementById(idForm);
    if (!form) return;
    var inputs = form.querySelectorAll('input[data-harga]');
    var rupiah = function (n) { return 'Rp' + n.toLocaleString('id-ID'); };
    function hitung() {
        var total = 0, item = 0;
        inputs.forEach(function (i) {
            var q = Math.max(0, parseInt(i.value, 10) || 0);
            total += q * parseInt(i.dataset.harga, 10);
            item += q;
        });
        var t = document.getElementById('total-tampil'); if (t) t.textContent = rupiah(total);
        var j = document.getElementById('jumlah-item'); if (j) j.textContent = item + ' item';
    }
    form.addEventListener('click', function (e) {
        var tombol = e.target.closest('[data-aksi]');
        if (!tombol) return;
        var i = tombol.parentElement.querySelector('input');
        var q = Math.max(0, parseInt(i.value, 10) || 0);
        i.value = tombol.dataset.aksi === 'tambah' ? Math.min(99, q + 1) : Math.max(0, q - 1);
        hitung();
    });
    form.addEventListener('input', hitung);
    hitung();
}
