if (process.env.LACLONG_RUN_CODEX_INTEGRATION_TEST !== "true") {
  console.error("Set LACLONG_RUN_CODEX_INTEGRATION_TEST=true to run this manual integration test.");
  process.exit(1);
}

const accountCode = process.env.LACLONG_TEST_ACCOUNT_CODE;
if (!accountCode) {
  console.error("Set LACLONG_TEST_ACCOUNT_CODE to the account code under test.");
  process.exit(1);
}

console.log(`Manual Codex login integration is intentionally operator-driven for ${accountCode}.`);
console.log("Start Laravel, queue worker, and account-worker, then use the account detail page to connect manually.");
