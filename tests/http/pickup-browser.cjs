const { chromium } = require(process.env.PORTAL_BROWSER_MODULE);
(async () => {
    const browser = await chromium.launch({ executablePath: process.env.PORTAL_BROWSER_EXECUTABLE, headless: true });
    const base = process.env.PORTAL_HTTP_BASE;
    const number = process.env.PORTAL_9H_NUMBER;
    try {
        const page = await browser.newPage();
        await page.goto(base + 'login');
        await page.locator('[name=email]').fill(process.env.PORTAL_BROWSER_EMAIL);
        await page.locator('[name=password]').fill(process.env.PORTAL_BROWSER_PASSWORD);
        await Promise.all([page.waitForURL(base), page.locator('button[type=submit]').click()]);
        await page.getByRole('link', { name: 'Pengambilan Barang' }).click();
        await page.locator('#pickup-search').fill(number);
        await page.getByRole('button', { name: 'Cari', exact: true }).click();
        await page.getByRole('link', { name: `${number} — ${number}` }).click();
        await page.getByRole('button', { name: 'Tandai Proses' }).click();
        await page.getByRole('button', { name: 'Tandai Selesai' }).click();
        await page.getByText('Catat pengambilan manual').waitFor();
        await page.locator('#pickup-name').fill('Pengambil Edge');
        await page.locator('#pickup-date').fill('2026-12-02');
        await page.getByRole('button', { name: 'Ambil semua barang tersisa yang siap' }).click();
        await page.getByRole('cell', { name: 'Pengambil Edge' }).waitFor();
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });