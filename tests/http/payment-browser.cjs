const {chromium} = require(process.env.PORTAL_BROWSER_MODULE);
const fs = require('node:fs');
(async () => {
    const browser = await chromium.launch({executablePath: process.env.PORTAL_BROWSER_EXECUTABLE, headless: true});
    try {
        const page = await browser.newPage();
        const base = process.env.PORTAL_HTTP_BASE;
        const detail = base + 'printing/nota/detail/' + process.env.PORTAL_PAYMENT_NOTA;
        await page.goto(base + 'login');
        await page.locator('[name=email]').fill(process.env.PORTAL_BROWSER_EMAIL);
        await page.locator('[name=password]').fill(process.env.PORTAL_BROWSER_PASSWORD);
        await Promise.all([page.waitForURL(base), page.locator('button[type=submit]').click()]);
        await page.goto(detail);
        await page.getByRole('link', {name: 'Terima Pembayaran'}).click();
        await page.locator('#paymentDate').fill(process.env.PORTAL_PAYMENT_DATE);
        await page.locator('#paymentShift').selectOption('2');
        await page.locator('#paymentMethod').selectOption('2');
        await page.locator('#paymentReceived').fill('150000');
        await page.locator('#paymentProof').setInputFiles({name:'fixture.png', mimeType:'image/png', buffer:fs.readFileSync(process.env.PORTAL_PAYMENT_IMAGE)});
        const pending = page.waitForResponse(r => r.url().endsWith('/printing/pembayaran/simpan'));
        await page.getByRole('button', {name:'Simpan Pembayaran'}).click();
        const result = await (await pending).json();
        if (!result.success || String(result.data.sisa) !== '0') throw new Error(JSON.stringify(result));
        await page.goto(detail);
        await page.getByRole('cell', {name:'QRIS', exact:true}).waitFor();
        if (await page.getByRole('link', {name:'Terima Pembayaran'}).count()) throw new Error('Settled note still payable');
        await page.goto(base + 'printing/pembayaran');
        await page.locator('#paymentTable_filter input').fill(process.env.PORTAL_PAYMENT_NO);
        await page.locator('#metode_bayar').selectOption('2');
        await page.getByRole('cell', {name:'QRIS', exact:true}).waitFor();
        await page.getByRole('link', {name:process.env.PORTAL_PAYMENT_NO, exact:true}).waitFor();
    } finally { await browser.close(); }
})().catch(error => {console.error(error);process.exitCode = 1;});