document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form.printing-mutation').forEach(form => form.addEventListener('submit', async event => {
        event.preventDefault();
        const button = form.querySelector('button[type=submit]');
        if (button.disabled) return;
        button.disabled = true;
        const message = form.querySelector('.mutation-message');
        try {
            const response = await fetch(form.action, {method: 'POST', body: new FormData(form), headers: {'X-Requested-With': 'XMLHttpRequest'}});
            const result = await response.json();
            if (result.success) { location.assign(result.data.url); return; }
            message.textContent = result.messages;
            button.disabled = response.status >= 500;
        } catch {
            message.textContent = 'Respons tidak dikonfirmasi. Periksa riwayat sebelum mengirim ulang.';
        }
    }));
});