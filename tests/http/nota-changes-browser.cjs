const {chromium} = require(process.env.PORTAL_BROWSER_MODULE);
(async () => {
    const browser = await chromium.launch({executablePath: process.env.PORTAL_BROWSER_EXECUTABLE, headless: true});
    const base = process.env.PORTAL_HTTP_BASE;
    const detail = base + 'printing/nota/detail/' + process.env.PORTAL_9G_NOTA;
    try {
        const page = await browser.newPage();
        await page.goto(base + 'login');
        await page.locator('[name=email]').fill(process.env.PORTAL_BROWSER_EMAIL);
        await page.locator('[name=password]').fill(process.env.PORTAL_BROWSER_PASSWORD);
        await Promise.all([page.waitForURL(base), page.locator('button[type=submit]').click()]);
        if (process.argv[2] === 'refund') {
            await page.goto(base + 'printing/pembayaran');
            await page.locator('#refundNota').fill(process.env.PORTAL_9G_NUMBER);
            await page.getByRole('button', {name: 'Buka refund'}).click();
            await page.waitForURL(base + 'printing/pembayaran/refund/' + process.env.PORTAL_9G_NOTA);
            await page.locator('[name=nominal]').fill('100');
            await page.locator('[name=metode]').selectOption('1');
            await page.locator('[name=laporan_id]').selectOption('0');
            await page.locator('[name=aktual]').check();
            await page.getByRole('button', {name: 'Catat refund', exact: true}).click();
            await page.getByText('Refund tercatat Rp100', {exact: false}).waitFor();
            return;
        }
        await page.goto(detail);
        await page.getByRole('link', {name: 'Ubah nota'}).click();
        await page.locator('#editItems [name=tema]').fill('Tema dari Edge');
        await page.getByRole('button', {name: 'Preview perubahan'}).click();
        await page.getByText('Total: Rp60000', {exact: false}).waitFor();
        await Promise.all([page.waitForURL(detail), page.getByRole('button', {name: 'Simpan perubahan'}).click()]);
        await page.getByText('Tema dari Edge', {exact: false}).waitFor();
        await page.getByRole('link', {name: 'Batalkan nota'}).click();
        await page.locator('#alasan-batal').fill('Kesalahan input browser');
        await Promise.all([page.waitForURL(detail), page.getByRole('button', {name: 'Batalkan nota'}).click()]);
        await page.getByText('Alasan batal: Kesalahan input browser').waitFor();
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });