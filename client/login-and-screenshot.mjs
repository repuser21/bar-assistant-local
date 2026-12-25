export default async function run(page, ui) {
  // Wait for the page to load
  await page.waitForTimeout(2000);

  // Take a snapshot to see what's on the page
  const snap = await ui.snapshot();

  // Look for email/password fields
  const emailField = snap.match(/@(e\d+) textbox/)?.[1];
  if (!emailField) {
    // Maybe already logged in or different structure
    return { status: 'no_login_form', snapshot: snap };
  }

  // Fill email
  await ui.fill('@' + emailField, 'admin@example.com');
  await page.waitForTimeout(300);

  // Re-snapshot for password field
  const snap2 = await ui.snapshot();
  const fields = [...snap2.matchAll(/@(e\d+) textbox/g)];
  // Password field is usually the second textbox
  if (fields.length >= 2) {
    await ui.fill('@' + fields[1][1], 'password');
  }

  await page.waitForTimeout(300);

  // Find and click login/submit button
  const snap3 = await ui.snapshot();
  const loginBtn = snap3.match(/@(e\d+) button "(?:Log ?[Ii]n|Sign ?[Ii]n|Submit)"/)?.[1];
  if (loginBtn) {
    await ui.click('@' + loginBtn);
  } else {
    // Try finding any submit button
    const anyBtn = snap3.match(/@(e\d+) button/)?.[1];
    if (anyBtn) await ui.click('@' + anyBtn);
  }

  // Wait for navigation
  await page.waitForTimeout(3000);

  // Check if we're logged in
  const afterLogin = await ui.snapshot({ full: true });

  // Now navigate to inventory pages and take screenshots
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
    await page.waitForTimeout(2000);

    // Take screenshot
    await page.screenshot({
      path: `/Users/ruchika/Desktop/bar-assistant-local/client/screenshots/${route.name}.png`,
      fullPage: true
    });

    // Get accessibility tree
    const tree = await ui.snapshot({ full: true });
    results[route.name] = tree.substring(0, 500);
  }

  return { status: 'done', pages: results };
}
