document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('editNota');
    const items = document.getElementById('editItems');
    const summary = document.getElementById('editSummary');
    const save = form.querySelector('[type=submit]');
    const preview = document.getElementById('previewEdit');
    let version = 0;
    const invalidate = () => { ++version; save.disabled = true; };
    form.addEventListener('input', invalidate);
    document.getElementById('addEditItem').onclick = () => {
        items.append(document.getElementById('editItemTemplate').content.cloneNode(true)); invalidate();
    };
    items.addEventListener('click', event => {
        if (event.target.matches('.remove-item')) { event.target.closest('fieldset').remove(); invalidate(); }
    });
    items.addEventListener('change', event => {
        if (event.target.name !== 'produk_id') return;
        const option = event.target.selectedOptions[0];
        for (const axis of ['lebar', 'panjang']) {
            const input = event.target.closest('fieldset').querySelector(`[name=${axis}]`);
            input.value = option.dataset[axis] ?? '';
            input.readOnly = option.dataset.rumus !== '0' || !/^0(?:\.0+)?$/.test(input.value);
        }
    });
    const payload = () => {
        const fields = form.elements;
        const data = {revision: fields.revision.value, items: Array.from(items.children, item => {
            const values = {};
            if (item.dataset.item) values.id = item.dataset.item;
            item.querySelectorAll('[name]').forEach(input => {
                if (input.type !== 'checkbox' || input.checked) values[input.name] = input.value;
            });
            return values;
        })};
        if (fields.ubah_diskon.checked) Object.assign(data, {ubah_diskon: '1', diskon_mode: fields.diskon_mode.value, diskon: fields.diskon.value});
        if (fields.konfirmasi_h07?.checked) data.konfirmasi_h07 = '1';
        if (fields.konfirmasi_h12?.checked) data.konfirmasi_h12 = '1';
        if (fields.refund_aktual?.checked) data.refund = {aktual: '1', laporan_id: fields.refund_laporan.value, nominal: fields.refund_nominal.value,
            metode: fields.refund_metode.value, alasan: fields.refund_alasan.value};
        return data;
    };
    const submit = async commit => {
        if (!form.reportValidity()) return;
        const revision = version;
        save.disabled = preview.disabled = true;
        try {
            const body = new FormData(form);
            body.set('payload', JSON.stringify(payload()));
            const response = await fetch(form.action + (commit ? '' : '/preview'), {method: 'POST', body, headers: {'X-Requested-With': 'XMLHttpRequest'}});
            const result = await response.json();
            if (!result.success) { summary.textContent = result.messages; return; }
            if (commit) { location.assign(result.data.url); return; }
            if (revision !== version) { summary.textContent = 'Rincian berubah. Lakukan preview ulang.'; return; }
            summary.textContent = result.data.items.map(i => `${i.tema} · qty ${i.qty} · Rp${i.harga} · bersih Rp${i.jumlah_bersih}`).join('\n')
                + `\nTotal: Rp${result.data.header.total}\nTambahan kelebihan bayar: Rp${result.data.additional}\nLayout akan dilepas: ${result.data.detach}`
                + (result.data.approval ? '\nValidasi H07 diperlukan.' : '');
            save.disabled = false;
        } catch { summary.textContent = 'Respons tidak dikonfirmasi. Periksa nota sebelum mengirim ulang.'; }
        finally { preview.disabled = false; }
    };
    preview.onclick = () => submit(false);
    form.addEventListener('submit', event => { event.preventDefault(); if (!save.disabled) submit(true); });
});