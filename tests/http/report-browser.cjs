const {chromium} = require(process.env.PORTAL_BROWSER_MODULE);
(async () => {
    const browser = await chromium.launch({executablePath: process.env.PORTAL_BROWSER_EXECUTABLE, headless: true});
    const base = process.env.PORTAL_HTTP_BASE;
    const detail = base + 'printing/laporan/detail/' + process.env.PORTAL_REPORT_ID;
    const login = async email => {
        const page = await browser.newPage();
        await page.goto(base + 'login');
        await page.locator('[name=email]').fill(email);
        await page.locator('[name=password]').fill(process.env.PORTAL_BROWSER_PASSWORD);
        await Promise.all([page.waitForURL(base), page.locator('button[type=submit]').click()]);
        return page;
    };
    const mutate = async (page, label, action) => {
        const result = page.waitForResponse(r => r.url().includes('/printing/laporan/' + action + '/'));
        const navigation = page.waitForEvent('framenavigated', {predicate: frame => frame === page.mainFrame()});
        await page.getByRole('button', {name: label, exact: true}).click();
        const response = await result;
        if (!response.ok()) throw Error('Mutation HTTP ' + response.status());
        await navigation;
    };
    try {
        const cs = await login(process.env.PORTAL_BROWSER_CS);
        await cs.locator('aside.main-sidebar a[href$="/printing/log-laporan"]').click();
        await cs.waitForURL(base + 'printing/log-laporan');
        await cs.locator('aside.main-sidebar a[href$="/printing/laporan"]').click();
        await cs.waitForURL(base + 'printing/laporan');
        await cs.locator('#shift').selectOption('2');
        const row = cs.getByRole('link', {name: process.env.PORTAL_REPORT_DATE, exact: true});
        await row.click();
        await cs.locator('#metode_bayar').selectOption('1');
        await cs.locator('#status_bayar').selectOption('2');
        await cs.getByRole('button', {name: 'Filter rincian'}).click();
        await cs.getByText('Nama Master Kini (nama master saat ini)', {exact: true}).waitFor();
        if (await cs.getByText('Snapshot Dikoreksi', {exact: true}).count()) throw Error('Detail method/status filter did not apply');
        await cs.locator('#depositActual').fill('9007199254740993');
        await cs.locator('#alasan-serah').fill('Selisih browser');
        await mutate(cs, 'Serahkan', 'serah');
        await cs.getByText('9007199254740993', {exact: true}).waitFor();
        const management = await login(process.env.PORTAL_BROWSER_MANAGEMENT);
        await management.goto(detail);
        await mutate(management, 'Catat Mengetahui', 'tahu');
        await mutate(management, 'Terima dan kunci', 'terima');
        await management.locator('#alasan-buka').fill('Buka dari browser');
        await mutate(management, 'Buka kembali', 'buka');
        await management.getByText('Buka dari browser', {exact: true}).waitFor();
        await management.locator('h2').filter({hasText: 'Terbuka'}).waitFor();
    } finally { await browser.close(); }
})().catch(error => {console.error(error); process.exitCode = 1;});