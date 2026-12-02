const {chromium} = require(process.env.PORTAL_BROWSER_MODULE);

(async () => {
    const browser = await chromium.launch({executablePath: process.env.PORTAL_BROWSER_EXECUTABLE, headless: true});
    const base = process.env.PORTAL_HTTP_BASE;
    const label = process.env.PORTAL_OFFER_FIXTURE;
    const login = async email => {
        const page = await browser.newPage();
        await page.goto(base + 'login');
        await page.locator('[name=email]').fill(email);
        await page.locator('[name=password]').fill(process.env.PORTAL_BROWSER_PASSWORD);
        await Promise.all([page.waitForURL(url => !url.pathname.endsWith('/login')), page.locator('button[type=submit]').click()]);
        return page;
    };
    const choose = async (page, control) => {
        await control.click();
        await page.locator('.select2-search__field').fill(label);
        await page.locator('.select2-results__option').filter({hasText: label}).click();
    };
    const save = async page => {
        await page.locator('#calculateNota').click();
        await page.locator('#notaSummary').getByText(/Subtotal Rp/).waitFor();
        await Promise.all([page.waitForURL('**/printing/penawaran/detail/*'), page.locator('#saveNota').click()]);
    };
    try {
        const admin = await login(process.env.PORTAL_BROWSER_EMAIL);
        await admin.goto(base + 'printing/penawaran/baru');
        await choose(admin, admin.locator('#select2-notaKonsumen-container'));
        const row = admin.locator('.nota-item').first();
        await choose(admin, row.locator('.select2-selection').first());
        await row.locator('.item-tema').fill(label + ' Edge');
        await row.locator('.item-lebar').fill('1');
        await row.locator('.item-panjang').fill('1');
        await admin.locator('#diskonMode').selectOption('nominal');
        await admin.locator('#notaDiskon').fill('1');
        await save(admin);
        const original = admin.url();
        await admin.getByRole('link', {name: 'Revisi', exact: true}).click();
        await admin.locator('.nota-item').first().waitFor();
        if (await admin.locator('#diskonMode').inputValue() !== 'nominal' || await admin.locator('#notaDiskon').inputValue() !== '1') throw new Error('Nominal Rp1 hilang');
        await admin.locator('#diskonMode').selectOption('persen');
        await admin.locator('#notaDiskon').fill('100');
        await save(admin);
        if (admin.url() !== original) throw new Error('Revisi sebelum persetujuan mengganti nomor');
        const supervisor = await login(process.env.PORTAL_OFFER_H07_EMAIL);
        await supervisor.goto(original);
        await supervisor.locator('[name=konfirmasi_h07]').check();
        await supervisor.getByRole('button', {name: 'Validasi H07'}).click();
        await supervisor.getByText(/H07: pengguna/).waitFor();
        await admin.reload();
        await admin.getByRole('button', {name: 'Setujui', exact: true}).click();
        await admin.getByRole('button', {name: 'Konversi ke Nota'}).click();
        await admin.getByText(/Nota resmi:/).waitFor();
        console.log('PASS Edge Penawaran: nominal eksak, revisi, H07 dan konversi');
    } finally { await browser.close(); }
})().catch(e => { console.error(e); process.exit(1); });