document.addEventListener('DOMContentLoaded', function () {
    const table = $('#tabelNota').DataTable({serverSide: true, processing: true, ajax: {url: notaUrl + '/tabel', type: 'POST', data: data => {
        $('.nota-filter').each(function () {data[this.id] = this.value;});
    }}, language: {search: 'Nomor / konsumen / tema:'}});
    $('.nota-filter').on('change', () => table.ajax.reload());
});