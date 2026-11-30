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
});