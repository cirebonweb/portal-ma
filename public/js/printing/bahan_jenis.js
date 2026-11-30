document.addEventListener('DOMContentLoaded', function () {
    const mesin = $('#tabelMesin').DataTable({serverSide: true, processing: true, ajax: {url: mesinUrl + '/tabel', type: 'POST'}, columnDefs: [{targets: 2, orderable: false}]});
    const bahan = $('#tabelBahan').DataTable({serverSide: true, processing: true, ajax: {url: bahanUrl + '/tabel', type: 'POST', data: data => {data.filter_kategori = $('#filter_kategori').val(); data.filter_mesin = $('#filter_mesin').val();}}, columnDefs: [{targets: 6, orderable: false}]});
    function loadMesin(selected) {
        return $.getJSON(mesinUrl + '/dropdown').then(function (rows) {
            const filter = $('#filter_mesin').val();
            $('#filter_mesin').empty().append(new Option('Semua', ''));
            $('#mesin_tipe_id').empty();
            rows.forEach(row => {
                $('#filter_mesin').append(new Option(row.nama, row.id));
                const input = $('<input>', {type: 'checkbox', name: 'mesin_tipe_id[]', value: row.id, class: 'mr-2'}).prop('checked', (selected || []).map(String).includes(String(row.id)));
                $('#mesin_tipe_id').append($('<label>', {class: 'd-block'}).append(input, document.createTextNode(row.nama)));
            });
            $('#filter_mesin').val(filter || '');
        });
    }
    function category() {
        const material = $('#kategori').val() === '1';
        if (material) $('#mesin_tipe_id input').prop('checked', false);
        $('#mesin_tipe_id input').prop('disabled', material);
    }
    loadMesin();
    $('#kategori').on('change', category);
    $('#filter_kategori,#filter_mesin').on('change', () => bahan.ajax.reload());
    $('#addMesin').on('click', () => {$('#formMesin')[0].reset(); $('#formMesin [name=id]').val(''); $('#modalMesin').modal('show');});
    $('#addBahan').on('click', () => {$('#formBahan')[0].reset(); $('#formBahan [name=id]').val(''); loadMesin().then(() => {category(); $('#modalBahan').modal('show');});});
    [[mesinUrl, '#formMesin', '#modalMesin', '#tabelMesin', mesin], [bahanUrl, '#formBahan', '#modalBahan', '#tabelBahan', bahan]].forEach(function ([url, form, modal, table, dt]) {
        $(form).validate($.extend(CirebonwebForm.Validasi(), {submitHandler: function () {
            if (url === bahanUrl && $('#kategori').val() === '0' && !$('#mesin_tipe_id input:checked').length) {
                Swal.fire({icon: 'warning', text: 'Pilih minimal satu tipe mesin.'}); return false;
            }
            const button = $(form).find('[type=submit]').prop('disabled', true);
            CirebonwebForm.Fetch(url + '/simpan', $(form).serialize(), 'POST').done(function (response) {
                if (!response.success) return;
                $(modal).modal('hide'); dt.ajax.reload(null, false); if (url === mesinUrl) loadMesin();
            }).always(() => button.prop('disabled', false));
            return false;
        }}));
        $(table).on('click', '[data-edit]', function () {
            CirebonwebForm.Fetch(url + '/get-id', {id: this.dataset.edit}, 'POST').done(function (response) {
                if (!response.success) return;
                $(form)[0].reset();
                Object.entries(response.data).forEach(([field, value]) => $(form).find('[name="' + field + '"]').val(value));
                if (url === bahanUrl) loadMesin(response.data.mesin_tipe_id).then(category);
                $(modal).modal('show');
            });
        }).on('click', '[data-delete]', function () {
            const id = this.dataset.delete;
            Swal.fire({title: 'Hapus master?', text: 'Data yang telah digunakan dilindungi.', showCancelButton: true}).then(function (answer) {
                if (!answer.isConfirmed) return;
                CirebonwebForm.Fetch(url + '/hapus', {id}, 'POST').done(function (response) {if (response.success) {dt.ajax.reload(null, false); if (url === mesinUrl) loadMesin();}});
            });
        });
    });
});