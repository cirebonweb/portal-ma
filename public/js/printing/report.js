document.addEventListener('DOMContentLoaded', () => {
    const grid = $('#reportTable');
    if (grid.length) {
        const table = grid.DataTable({serverSide: true, processing: true, searching: false, order: [[0, 'desc'], [1, 'desc']],
            ajax: {url: grid.data('url'), type: 'POST', data: data => { $('.report-filter').each(function () { data[this.id] = this.value; }); }}});
        $('.report-filter').on('change', () => table.ajax.reload());
    }
    const forms = Array.from(document.querySelectorAll('.report-action'));
    const lock = disabled => forms.forEach(form => { form.querySelector('button').disabled = disabled; });
    forms.forEach(form => form.addEventListener('submit', event => {
        event.preventDefault();
        lock(true);
        const message = document.getElementById('reportMessage');
        $.ajax({url: form.action, type: 'POST', data: new FormData(form), processData: false, contentType: false, dataType: 'json'})
            .done(result => {
                if (result.success) window.location.reload();
                else { message.textContent = result.messages; lock(false); }
            })
            .fail(xhr => {
                message.textContent = xhr.responseJSON?.messages || 'Respons tidak dikonfirmasi. Muat ulang laporan sebelum mencoba kembali.';
                if (xhr.status === 422) lock(false);
            });
    }));
});