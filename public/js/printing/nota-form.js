document.addEventListener('DOMContentLoaded', function () {
    let products = [], finishes = [], revision = 0, validated = -1, timer, pending = false;
    const money = n => new Intl.NumberFormat('id-ID').format(n);
    $('#notaKonsumen').select2({width: '100%', placeholder: 'Cari konsumen terdaftar', ajax: {url: printingUrl + '/konsumen/dropdown', dataType: 'json', delay: 250, data: p => ({q: p.term || '', page: p.page || 1}), processResults: rows => ({results: rows.map(r => ({id: r.id, text: r.nama}))})}});
    if (offerForm) {
        $('#formNota .card-header').first().text('Penawaran — nomor diterbitkan saat simpan');
        $('label[for="notaTanggal"]').text('Tanggal penawaran');
        $('label[for="diskonMode"]').text('Diskon penawaran');
        $('#formNota .text-muted').first().text('Harga dihitung server dari master saat preview. Diskon khusus memerlukan validasi H07 saat persetujuan.');
        $('#saveNota').text('Simpan Penawaran').next('a').attr('href', printingUrl + '/penawaran');
        $('#notaTanggal').val(offerForm.date);
        if (offerForm.id !== null) $('#diskonMode').val('nominal');
        $('#notaDiskon').val(offerForm.discount);
        if (offerForm.consumer) $('#notaKonsumen').append(new Option(offerForm.consumer.nama, offerForm.consumer.id, true, true)).trigger('change');
    }
    function payload() {
        return {...(offerForm ? {berlaku_sampai: $('#offerUntil').val(), revision: offerForm.revision} : {}), konsumen_id: $('#notaKonsumen').val(), tgl_nota: $('#notaTanggal').val(), diskon_mode: $('#diskonMode').val(), diskon: $('#notaDiskon').val(), konfirmasi_h07: $('#confirmH07').prop('checked') ? '1' : '0', items: $('.nota-item').map(function () {
            const row = $(this);
            return {produk_id: row.find('.item-produk').val(), tema: row.find('.item-tema').val(), qty: row.find('.item-qty').val(), lebar: row.find('.item-lebar').val(), panjang: row.find('.item-panjang').val(), harga_min: row.find('.item-minimum').prop('checked') ? '1' : '0', finishing_id: row.find('.item-finishing').val(), finishing_custom: row.find('.item-custom').val(), target_selesai: row.find('.item-target').val()};
        }).get()};
    }
    function invalidate() {
        ++revision; validated = -1; $('#saveNota').prop('disabled', true); $('#confirmH07').prop('checked', false);
        clearTimeout(timer); timer = setTimeout(calculate, 500);
    }
    function calculate() {
        if (!$('#formNota')[0].checkValidity() || !$('.nota-item').length) return;
        const current = revision;
        CirebonwebForm.Fetch(notaUrl + '/kalkulasi', {submit_token: $('#submitToken').val(), payload: JSON.stringify(payload())}, 'POST').done(response => {
            if (current !== revision) return;
            if (!response.success) {validated = -1; $('#saveNota').prop('disabled', true); $('#confirmH07').prop('checked', false); $('#notaSummary').text(typeof response.messages === 'string' ? response.messages : 'Periksa item.'); return;}
            const r = response.data;
            $('#confirmH07').prop('checked', false);
            $('#notaSummary').text('Subtotal Rp' + money(r.subtotal) + '; diskon ' + r.diskon_persen + '% / Rp' + money(r.diskon_nominal) + '; efektif Rp' + money(r.diskon_efektif) + '; Total Rp' + money(r.total) + (r.needs_approval ? (offerForm ? ' — wajib validasi H07 setelah simpan.' : ' — wajib validasi H07 saat simpan.') : ''));
            $('.nota-item').each(function (index) {const i = r.items[index]; $(this).find('.item-result').text('Harga Rp' + money(i.harga) + ' (' + i.sumber_harga + '), promo terpakai Rp' + money(i.promo_nominal) + '; jumlah Rp' + money(i.jumlah) + '; alokasi diskon Rp' + money(i.alokasi_diskon) + '; bersih Rp' + money(i.jumlah_bersih));});
            validated = current; $('#saveNota').prop('disabled', false);
        });
    }
    function add(initial) {
        const row = $($('#notaItemTemplate').html());
        row.find('.item-produk').append(new Option('Pilih produk', ''));
        products.forEach(p => row.find('.item-produk').append(new Option(p.nama, p.id)));
        row.find('.item-finishing').append(new Option('Tanpa finishing / custom', ''));
        finishes.forEach(f => row.find('.item-finishing').append(new Option(f.nama, f.id)));
        $('#notaEditor').append(row); row.find('select').select2({width: '100%'});
        row.find('.item-produk').on('change', function () {
            const p = products.find(p => String(p.id) === this.value); if (!p) return;
            ['lebar', 'panjang'].forEach(field => row.find('.item-' + field).val(p[field]).prop('readonly', Number(p[field]) > 0 || Number(p.rumus) === 1));
            row.find('.item-minimum').prop('checked', false).prop('disabled', Number(p.rumus) !== 0);
            invalidate();
        });
        if (initial) {
            row.find('.item-produk').val(String(initial.produk_id)).trigger('change');
            row.find('.item-finishing').val(initial.finishing_id ?? '').trigger('change');
            for (const field of ['tema', 'qty', 'lebar', 'panjang']) {
                const el = row.find('.item-' + field);
                if (!el.prop('readonly')) el.val(initial[field]);
            }
            row.find('.item-custom').val(initial.finishing_custom);
            row.find('.item-target').val(initial.target_selesai);
            const min = row.find('.item-minimum');
            min.prop('checked', !min.prop('disabled') && Number(initial.harga_min) === 1);
        }
        invalidate();
    }
    $.when($.getJSON(printingUrl + '/produk/dropdown'), $.getJSON(printingUrl + '/finishing/dropdown')).done((p, f) => {products = p[0]; finishes = f[0]; if (offerForm?.items.length) offerForm.items.forEach(add); else add();});
    $('#addNotaItem').on('click', () => add());
    $('#notaEditor').on('click', '.remove-item', function () {$(this).closest('.nota-item').remove(); invalidate();});
    $('#formNota').on('input change', 'input:not(#confirmH07),select', invalidate);
    $('#calculateNota').on('click', calculate);
    $('#formNota').on('submit', function (event) {
        event.preventDefault(); if (pending || validated !== revision) return;
        pending = true; $('#saveNota').prop('disabled', true);
        CirebonwebForm.Fetch(notaUrl + '/simpan', {submit_token: $('#submitToken').val(), payload: JSON.stringify(payload())}, 'POST').done(r => {if (r.success) window.location.assign((offerForm ? printingUrl + '/penawaran' : notaUrl) + '/detail/' + r.data.id);})
            .always(() => {pending = false; $('#saveNota').prop('disabled', validated !== revision);});
    });
});