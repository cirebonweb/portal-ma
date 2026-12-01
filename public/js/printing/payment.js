document.addEventListener('DOMContentLoaded', () => {
    const grid = $('#paymentTable');
    if (grid.length) {
        const table = grid.DataTable({serverSide: true, processing: true, order: [[2, 'desc']], columnDefs: [{targets: 12, orderable: false}],
            ajax: {url: grid.data('url'), type: 'POST', data: data => { $('.payment-filter').each(function () { data[this.id] = this.value; }); }}});
        $('.payment-filter').on('change', () => table.ajax.reload());
    }
    const form = document.getElementById('paymentForm');
    if (!form) return;
    const method = form.elements.metode_bayar, proof = form.elements.bukti_bayar;
    const message = document.getElementById('paymentMessage'), button = form.querySelector('[type=submit]');
    const toggle = () => {
        const required = method.value !== '0';
        proof.required = required;
        proof.disabled = !required;
        document.getElementById('paymentProofGroup').hidden = !required;
    };
    toggle(); method.addEventListener('change', toggle);
    form.addEventListener('submit', event => {
        event.preventDefault();
        if (button.disabled || !form.reportValidity()) return;
        button.disabled = true;
        $.ajax({url: form.action, type: 'POST', data: new FormData(form), processData: false, contentType: false, dataType: 'json'})
            .done(result => {
                message.textContent = result.messages || 'Periksa data pembayaran.';
                if (result.success) {
                    message.textContent += ' Bayar ke-' + result.data.urutan + '; Rp' + result.data.uang_bayar + '; sisa Rp' + result.data.sisa + '.';
                    form.querySelectorAll('input,select').forEach(field => { field.disabled = true; });
                    const next = document.createElement('a'); next.href = window.location.href; next.textContent = 'Muat ulang ringkasan nota';
                    message.append(' ', next);
                } else button.disabled = false;
            })
            .fail(() => { message.textContent = 'Respons tidak diterima. Periksa riwayat sebelum mencoba kembali.'; });
    });
});