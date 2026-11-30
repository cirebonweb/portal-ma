/* Browser runner memakai instalasi browser automation lokal, bukan dependency aplikasi. */
const fs = require('node:fs');
const { chromium } = require(process.env.PORTAL_BROWSER_MODULE);

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.PORTAL_BROWSER_EXECUTABLE, headless: true });
    try {
        const context = await browser.newContext();
        const page = await context.newPage();
        const errors = [];
        page.on('pageerror', error => { errors.push(error.message); console.error('Browser JS:', error.message); });
        await page.goto(process.env.PORTAL_HTTP_BASE + 'login');
        await page.locator('[name=email]').fill(process.env.PORTAL_BROWSER_EMAIL);
        await page.locator('[name=password]').fill(process.env.PORTAL_BROWSER_PASSWORD);
        await Promise.all([page.waitForURL(process.env.PORTAL_HTTP_BASE), page.locator('button[type=submit]').click()]);
        await page.goto(process.env.PORTAL_HTTP_BASE + 'vendor/user-list');
        await page.waitForFunction(() => window.jQuery && $.fn.dataTable && $.fn.dataTable.isDataTable('#tabelData'));
        await page.waitForFunction(() => $('#tabelData').DataTable().rows().count() > 0);
        await page.getByRole('button', { name: 'Add', exact: true }).click();
        await page.locator('#modal-div.show').waitFor();
        const groups = await page.locator('#group option').evaluateAll(options => options.map(option => option.value));
        for (const retired of ['beta', 'desainer', 'operator', 'kepala_produksi', 'admin_keuangan']) {
            if (groups.includes(retired)) throw new Error(`Retired group ${retired} offered`);
        }
        await page.locator('#username').fill(process.env.PORTAL_BROWSER_NEW_NAME);
        await page.locator('#email').fill(process.env.PORTAL_BROWSER_NEW_NAME + '@example.test');
        await page.locator('#password').fill(process.env.PORTAL_BROWSER_PASSWORD);
        await page.locator('#password_confirm').fill(process.env.PORTAL_BROWSER_PASSWORD);
        await page.locator('#groupField .select2-selection').click();
        await page.locator('.select2-results__option').filter({ hasText: /^Karyawan$/ }).click();
        await page.locator('#groupField .select2-selection').click();
        await page.locator('.select2-results__option').filter({ hasText: /^Admin Printing$/ }).click();
        if (await page.locator('#group').inputValue() !== 'user') throw new Error('Second group selection was not blocked');
        if (await page.locator('#groupField .select2-selection__choice').count() !== 1) throw new Error('Select2 selected multiple groups');
        await page.locator('#username').click();
        const responsePromise = page.waitForResponse(response => response.url().endsWith('/vendor/user-list/simpan') && response.request().method() === 'POST');
        await page.locator('#btnSubmit').click();
        const response = await responsePromise;
        const result = await response.json();
        if (!result.success || !result.data?.id) throw new Error(JSON.stringify(result));
        fs.writeFileSync(process.env.PORTAL_BROWSER_RESULT, JSON.stringify({ id: result.data.id, checks: ['login', 'DataTables AJAX', 'Select2 active groups', 'Select2 single selection', 'CORE create via CSRF AJAX'], errors }));
        if (errors.length) throw new Error(errors.join('\n'));
        console.log('SUCCESS browser CORE: login, DataTables, Select2, create/CSRF AJAX');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });