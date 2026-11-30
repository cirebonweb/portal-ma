document.addEventListener('DOMContentLoaded', function () {
    const finishing = $('#tabelFinishing').DataTable({serverSide: true, processing: true, ajax: {url: finishingUrl + '/tabel', type: 'POST'}, columnDefs: [{targets: 3, orderable: false}]});
    const produk = $('#tabelProduk').DataTable({serverSide: true, processing: true, ajax: {url: produkUrl + '/tabel', type: 'POST', data: data => {data.filter_kategori = $('#filter_kategori').val(); data.filter_status = $('#filter_status').val();}}, columnDefs: [{targets: 7, orderable: false}]});
    $('#filter_kategori,#filter_status').on('change', () => produk.ajax.reload());
    if (!$('#formProduk').length) return;
    $('#bahan_jenis_id,#material_jenis_id').select2({dropdownParent: $('#modalProduk'), width: '100%'});
    function options(data) {
        return $.getJSON(bahanUrl + '/dropdown').then(function (rows) {
            $('#bahan_jenis_id,#material_jenis_id').empty().append(new Option('Tanpa bahan/material', ''));
            rows.forEach(row => $(Number(row.kategori) === 0 ? '#bahan_jenis_id' : '#material_jenis_id').append(new Option(row.nama, row.id)));
            ['bahan_jenis_id', 'material_jenis_id'].forEach(field => $('#' + field).val(data?.[field] || '').trigger('change'));
        });
    }
    $('#addProduk').on('click', () => {$('#formProduk')[0].reset(); $('#formProduk [name=id]').val(''); options().then(() => $('#modalProduk').modal('show'));});
    $('#addFinishing').on('click', () => {$('#formFinishing')[0].reset(); $('#formFinishing [name=id]').val(''); $('#modalFinishing').modal('show');});
    [[produkUrl, '#formProduk', '#modalProduk', '#tabelProduk', produk], [finishingUrl, '#formFinishing', '#modalFinishing', '#tabelFinishing', finishing]].forEach(function ([url, form, modal, table, dt]) {
        $(form).validate($.extend(CirebonwebForm.Validasi(), {submitHandler: function () {
            if (url === produkUrl) {
                const harga = Number($('#harga').val()), hpp = Number($('#hpp').val()), promo = Number($('#promo').val());
                if (harga <= hpp || harga - promo <= hpp || ($('#promo').val() !== '' && (!$('#promo_awal').val() || !$('#promo_akhir').val() || $('#promo_awal').val() > $('#promo_akhir').val()))) {
                    Swal.fire({icon: 'warning', text: 'Periksa harga/HPP dan periode promo.'}); return false;
                }
            }
            const button = $(form).find('[type=submit]').prop('disabled', true);
            CirebonwebForm.Fetch(url + '/simpan', $(form).serialize(), 'POST').done(response => {if (response.success) {$(modal).modal('hide'); dt.ajax.reload(null, false);}}).always(() => button.prop('disabled', false));
            return false;
        }}));
        $(table).on('click', '[data-edit]', function () {
            CirebonwebForm.Fetch(url + '/get-id', {id: this.dataset.edit}, 'POST').done(function (response) {
                if (!response.success) return;
                $(form)[0].reset();
                Object.entries(response.data).forEach(([field, value]) => $(form).find('[name="' + field + '"]').val(value));
                if (url === produkUrl) {
                    options(response.data).then(function () {
                        CirebonwebForm.Fetch(url + '/hpp', {id: response.data.id}, 'POST').done(hpp => {if (hpp.success) {$('#hpp').val(hpp.data.hpp); $(modal).modal('show');}});
                    });
                } else $(modal).modal('show');
            });
        }).on('click', '[data-delete]', function () {
            const id = this.dataset.delete;
            Swal.fire({title: 'Hapus master?', showCancelButton: true}).then(answer => {
                if (answer.isConfirmed) CirebonwebForm.Fetch(url + '/hapus', {id}, 'POST').done(response => {if (response.success) dt.ajax.reload(null, false);});
            });
        });
    });
});