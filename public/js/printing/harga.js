document.addEventListener('DOMContentLoaded', function () {
    // Satu request katalog aktif dipakai kedua form; harga/HPP tidak ditambahkan ke DOM.
    const products = $.getJSON(hargaBase + '/produk/dropdown');
    ['Tipe', 'Khusus'].forEach(function (key) {
        const special = key === 'Khusus', owner = special ? 'konsumen_id' : 'konsumen_tipe_id';
        const url = hargaBase + (special ? '/harga-khusus' : '/harga-tipe');
        const form = $('#form' + key), modal = $('#modal' + key), ownerSelect = $('#owner' + key), productSelect = $('#produk' + key), filter = $('#filter' + key);
        const table = $('#tabel' + key).DataTable({serverSide: true, processing: true, ajax: {url: url + '/tabel', type: 'POST', data: data => {data.filter_pemilik = filter.val();}}, columnDefs: [{targets: 5, orderable: false}]});
        ownerSelect.select2({dropdownParent: modal, width: '100%'});
        productSelect.select2({dropdownParent: modal, width: '100%'});
        const owners = $.getJSON(hargaBase + (special ? '/konsumen/dropdown' : '/konsumen-tipe/dropdown'));
        owners.then(rows => rows.forEach(row => filter.append(new Option(row.nama, row.id))));
        filter.on('change', () => table.ajax.reload());
        function options(data) {
            return $.when(owners, products).then(function (ownerResponse, productResponse) {
                const ownerRows = ownerResponse[0], productRows = productResponse[0];
                ownerSelect.empty().append(new Option('Pilih', ''));
                productSelect.empty().append(new Option('Pilih', ''));
                ownerRows.forEach(row => ownerSelect.append(new Option(row.nama, row.id)));
                productRows.forEach(row => productSelect.append(new Option(row.nama, row.id)));
                // Baris nonaktif yang sudah dirujuk tetap dapat dilihat; tidak tersedia untuk pilihan baru.
                if (data && !productRows.some(row => String(row.id) === String(data.produk_id))) productSelect.append(new Option('Produk nonaktif #' + data.produk_id, data.produk_id));
                if (data && !ownerRows.some(row => String(row.id) === String(data[owner]))) ownerSelect.append(new Option('Konsumen #' + data[owner], data[owner]));
                ownerSelect.val(data?.[owner] || '').trigger('change'); productSelect.val(data?.produk_id || '').trigger('change');
            });
        }
        // Konsumen besar: pencarian Select2 server-side, bukan memuat semua identitas.
        if (special) {
            ownerSelect.select2('destroy').select2({dropdownParent: modal, width: '100%', ajax: {url: hargaBase + '/konsumen/dropdown', dataType: 'json', delay: 250, data: params => ({q: params.term || ''}), processResults: rows => ({results: rows.map(row => ({id: row.id, text: row.nama}))})}});
            filter.select2({width: '100%', allowClear: true, placeholder: 'Semua konsumen', ajax: {url: hargaBase + '/konsumen/dropdown', dataType: 'json', delay: 250, data: params => ({q: params.term || ''}), processResults: rows => ({results: rows.map(row => ({id: row.id, text: row.nama}))})}});
        }
        $('#add' + key).on('click', () => {form[0].reset(); form.find('[name=id]').val(''); options().then(() => modal.modal('show'));});
        form.validate($.extend(CirebonwebForm.Validasi(), {submitHandler: function () {
            const button = form.find('[type=submit]').prop('disabled', true);
            CirebonwebForm.Fetch(url + '/simpan', form.serialize(), 'POST').done(response => {if (response.success) {modal.modal('hide'); table.ajax.reload(null, false);}}).always(() => button.prop('disabled', false));
            return false;
        }}));
        $('#tabel' + key).on('click', '[data-edit]', function () {
            CirebonwebForm.Fetch(url + '/get-id', {id: this.dataset.edit}, 'POST').done(response => {
                if (!response.success) return;
                form.find('[name=id]').val(response.data.id); form.find('[name=harga]').val(response.data.harga);
                options(response.data).then(() => modal.modal('show'));
            });
        }).on('click', '[data-delete]', function () {
            const id = this.dataset.delete;
            Swal.fire({title: 'Hapus tarif?', text: 'Snapshot harga transaksi lama tidak berubah.', showCancelButton: true}).then(answer => {
                if (answer.isConfirmed) CirebonwebForm.Fetch(url + '/hapus', {id}, 'POST').done(response => {if (response.success) table.ajax.reload(null, false);});
            });
        });
    });
});