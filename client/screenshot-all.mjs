export default async function run(page, ui) {
  await page.waitForTimeout(2000);

  // Fill login form
  const snap = await ui.snapshot();
  const fields = [...snap.matchAll(/@(e\d+) textbox/g)];
  if (fields.length >= 2) {
    await ui.fill('@' + fields[0][1], 'admin@example.com');
    await page.waitForTimeout(200);
    await ui.fill('@' + fields[1][1], 'password');
    await page.waitForTimeout(200);
  }

  // Click login button
  const snap2 = await ui.snapshot();
  const loginBtn = snap2.match(/@(e\d+) button "Log in"/i)?.[1]
    || snap2.match(/@(e\d+) button/)?.[1];
  if (loginBtn) {
    await ui.click('@' + loginBtn);
  }
  await page.waitForTimeout(3000);

  // Check if logged in
  const afterLogin = await ui.snapshot();
  if (afterLogin.includes('textbox')) {
    return { status: 'login_failed', snapshot: afterLogin.substring(0, 500) };
  }

  const routes = [
    { path: '/inventory', name: 'hub' },
    { path: '/inventory/valuation', name: 'valuation' },
    { path: '/inventory/ledger', name: 'ledger' },
    { path: '/inventory/pour-cost', name: 'pour-cost' },
    { path: '/inventory/counting', name: 'counting' },
    { path: '/inventory/waste', name: 'waste' },
  ];

  const results = {};
  for (const route of routes) {
    await page.goto('http://localhost:5173' + route.path);
    await page.waitForTimeout(2500);
    await page.screenshot({
      path: `/Users/ruchika/Desktop/bar-assistant-local/client/screenshots/${route.name}.png`,
      fullPage: true
    });
    results[route.name] = 'captured';
  }

  return { status: 'done', pages: results };
}
