document.addEventListener('DOMContentLoaded', function () {
    const tipe = $('#tabelTipe').DataTable({serverSide: true, processing: true, ajax: {url: tipeUrl + '/tabel', type: 'POST'}, columnDefs: [{targets: 2, orderable: false}]});
    const konsumen = $('#tabelKonsumen').DataTable({serverSide: true, processing: true, ajax: {url: konsumenUrl + '/tabel', type: 'POST', data: data => {data.filter_tipe = $('#filter_tipe').val();}}, columnDefs: [{targets: 5, orderable: false}]});
    $('#konsumen_tipe_id').select2({dropdownParent: $('#modalKonsumen'), width: '100%'});
    function loadTipe(selected) {
        return $.getJSON(tipeUrl + '/dropdown').then(function (rows) {
            const filter = $('#filter_tipe').val();
            $('#filter_tipe').empty().append(new Option('Semua tipe', ''));
            $('#konsumen_tipe_id').empty().append(new Option('Pilih tipe', ''));
            rows.forEach(row => {$('#filter_tipe').append(new Option(row.nama, row.id)); $('#konsumen_tipe_id').append(new Option(row.nama, row.id));});
            $('#filter_tipe').val(filter || '');
            $('#konsumen_tipe_id').val(selected || '').trigger('change');
        });
    }
    loadTipe();
    $('#filter_tipe').on('change', () => konsumen.ajax.reload());
    $('#addTipe').on('click', () => {$('#formTipe')[0].reset(); $('#formTipe [name=id]').val(''); $('#modalTipe').modal('show');});
    $('#addKonsumen').on('click', () => {$('#formKonsumen')[0].reset(); $('#formKonsumen [name=id]').val(''); loadTipe().then(() => $('#modalKonsumen').modal('show'));});
    [[tipeUrl, '#formTipe', '#modalTipe', '#tabelTipe', tipe], [konsumenUrl, '#formKonsumen', '#modalKonsumen', '#tabelKonsumen', konsumen]].forEach(function ([url, form, modal, table, dt]) {
        $(form).validate($.extend(CirebonwebForm.Validasi(), {submitHandler: function () {
            const button = $(form).find('[type=submit]').prop('disabled', true);
            CirebonwebForm.Fetch(url + '/simpan', $(form).serialize(), 'POST').done(function (response) {
                if (!response.success) return;
                $(modal).modal('hide'); dt.ajax.reload(null, false); if (url === tipeUrl) loadTipe();
            }).always(() => button.prop('disabled', false));
            return false;
        }}));
        $(table).on('click', '[data-edit]', function () {
            CirebonwebForm.Fetch(url + '/get-id', {id: this.dataset.edit}, 'POST').done(function (response) {
                if (!response.success) return;
                $(form)[0].reset();
                Object.entries(response.data).forEach(([field, value]) => $(form).find('[name="' + field + '"]').val(value));
                if (url === konsumenUrl) loadTipe(response.data.konsumen_tipe_id);
                $(modal).modal('show');
            });
        }).on('click', '[data-delete]', function () {
            const id = this.dataset.delete;
            Swal.fire({title: 'Hapus master?', text: 'Data yang telah digunakan tidak dapat dihapus.', showCancelButton: true}).then(function (answer) {
                if (!answer.isConfirmed) return;
                CirebonwebForm.Fetch(url + '/hapus', {id}, 'POST').done(function (response) {if (response.success) {dt.ajax.reload(null, false); if (url === tipeUrl) loadTipe();}});
            });
        });
    });
});