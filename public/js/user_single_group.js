// CORE tetap merender form; APP membatasi kontrak satu group tanpa menyalin CRUD.
document.addEventListener('DOMContentLoaded', function () {
    const group = $('#group');
    function limitGroup() {
        const select = group.data('select2');
        if (select) {
            select.options.set('maximumSelectionLength', 1);
        }
        $('#groupHelp').text('Pilih tepat satu group pengguna.');
    }
    limitGroup();
    $('#modal-div').on('shown.bs.modal', limitGroup);
    group.on('select2:opening', limitGroup);
    // Adapter Select2 sudah terbentuk sebelum opsi runtime diubah oleh APP.
    // Tegakkan juga pada event pemilihan; backend tetap sumber integritas.
    group.on('select2:selecting', function (event) {
        const selected = group.val() || [];
        if (selected.length >= 1 && !selected.includes(String(event.params.args.data.id))) {
            event.preventDefault();
            $('#groupHelp').text('Hapus pilihan lama sebelum memilih group lain.');
        }
    });
});