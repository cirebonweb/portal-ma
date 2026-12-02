const assert = require('node:assert/strict');
const {chromium} = require(process.env.PORTAL_BROWSER_MODULE);

(async () => {
    const browser = await chromium.launch({executablePath: process.env.PORTAL_BROWSER_EXECUTABLE, headless: true});
    const base = process.env.PORTAL_HTTP_BASE;
    const [partial, cancelled, paid, open, locked] = process.env.PORTAL_DEMO_IDS.split(',');
    async function login(group) {
        const page = await browser.newPage();
        assert.equal((await page.goto(base + 'login')).status(), 200);
        await page.locator('[name=email]').fill(`demo9i_${group}@example.test`);
        await page.locator('[name=password]').fill(process.env.PORTAL_BROWSER_PASSWORD);
        await Promise.all([page.waitForURL(url => !url.pathname.endsWith('/login')), page.locator('button[type=submit]').click()]);
        return page;
    }
    try {
        const cs = await login('cs');
        assert.match(await cs.locator('a').filter({hasText: /^\s*Riwayat Pembayaran\s*$/}).getAttribute('href'), /\/printing\/pembayaran$/);
        assert.equal((await cs.goto(base + 'printing/pembayaran')).status(), 200);
        const response = await cs.goto(base + `printing/nota/cetak/${partial}`);
        assert.equal(response.status(), 200);
        assert.match(response.headers()['cache-control'], /no-store/);
        assert.equal(await cs.locator('#printNotaItems tbody tr').count(), 1);
        assert.equal(await cs.locator('#printNotaPayments, #printNotaPickup').count(), 0);
        await cs.locator('[name=pembayaran]').check();
        await cs.locator('[name=pengambilan]').check();
        await Promise.all([cs.waitForURL(/pengambilan=1/), cs.getByRole('button', {name: 'Terapkan'}).click()]);
        assert.match(await cs.locator('#printNotaPayments').innerText(), /Transfer[\s\S]*QRIS/);
        assert.match(await cs.locator('#printNotaPickup').innerText(), /SPB-/);
        assert.doesNotMatch(await cs.locator('body').innerText(), /Pengambil Demo Batal|HPP|BUKTI DUMMY/);
        await cs.emulateMedia({media: 'print'});
        assert.equal(await cs.locator('nav').isVisible(), false);
        if (process.env.PORTAL_DEMO_PDF_DIR) await cs.pdf({path: process.env.PORTAL_DEMO_PDF_DIR + '/nota.pdf', preferCSSPageSize: true});
        await cs.goto(base + `printing/nota/cetak/${cancelled}`);
        assert.equal(await cs.locator('.cancelled').innerText(), 'BATAL');
        await cs.goto(base + `printing/nota/cetak/${paid}?pembayaran=1`);
        assert.match(await cs.locator('body').innerText(), /Refund[\s\S]*22\.000/);
        await cs.goto(base + `printing/laporan/cetak/${open}?metode_bayar=0`);
        assert.equal(await cs.locator('#printReportRows tbody tr').count(), 2);
        assert.match(await cs.locator('header').innerText(), /Shift 2.*Terbuka/);
        assert.equal((await cs.goto(base + `printing/laporan/cetak/${locked}`)).status(), 200);
        assert.match(await cs.locator('header').innerText(), /Shift 1.*Terkunci/);
        assert.match(await cs.locator('#printReportRefunds').innerText(), /22000/);
        assert.match(await cs.locator('body').innerText(), /Pendapatan neto\s*78000/);
        if (process.env.PORTAL_DEMO_PDF_DIR) await cs.pdf({path: process.env.PORTAL_DEMO_PDF_DIR + '/laporan.pdf', preferCSSPageSize: true});
        assert.equal((await cs.goto(base + 'printing/statistik')).status(), 403);
        for (const group of ['supervisor', 'manajemen']) {
            const page = await login(group);
            assert.equal((await page.goto(base + 'printing/statistik?tahun=2026&bulan=12')).status(), 200);
            const daily = await page.locator('#salesChart meter').evaluateAll(nodes => nodes.map(node => node.value));
            assert.equal(daily.length, 31);
            assert.equal(daily.filter(value => value === 0).length, 30);
            assert.equal(daily.reduce((a,b) => a + b, 0), 503000);
            assert.equal(await page.locator('#salesTotal').getAttribute('data-total'), '503000');
            assert.match(await page.locator('#salesCards').innerText(), /4 nota terbit · 3 nota sah/);
            assert.equal((await page.goto(base + 'printing/statistik?tahun=2026&bulan=13')).status(), 404);
            await page.close();
        }
        const supervisor = await login('supervisor');
        await supervisor.goto(base + `printing/nota/cetak/${partial}?pembayaran=1`);
        assert.equal(await supervisor.locator('#printNotaPayments').count(), 0);
        const operator = await login('operator');
        assert.equal((await operator.goto(base + `printing/nota/cetak/${partial}`)).status(), 403);
        assert.equal((await operator.goto(base + `printing/laporan/cetak/${locked}`)).status(), 403);
        console.log('PASS demo browser: login, menu, print options, privacy, refund, report, statistics and role denial');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });