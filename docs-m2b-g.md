# Milestone M2b-G: statement layout, homepage, header and footer, and fixes

Apply with `scripts/apply-bundle.sh ~/Downloads/payhub-lite-m2b-g.zip`. No migration (the passkey migration from the previous step is unchanged).

## Fixed
- **Statement import read nothing.** Your export has `Money In (KES)`, separate `Transaction Date` and `Time` columns, and 9-character receipts. The parser now reads that layout, uses the money-in column (not the signed amount), and combines the date and time. Rows it cannot read are reported instead of being skipped silently. Summary lines such as "Total" are ignored.
- **"This exact file was already imported".** An earlier attempt that read zero rows still saved an import record, which blocked the same file forever. Empty records are now replaced automatically, and the message says when the file was imported and that nothing changed.
- **Profile had no sidebar.** It now uses the full layout.
- **Search box in the header** is removed.
- **Passkeys section** has a heading. On a non-secure address (for example 127.0.0.1) it says to open http://localhost:8000 and disables the add button.

## Added
- **Homepage** at `/`, with How it works, Who it is for, What we do not do, and Contact.
- **Privacy and Terms pages** at `/privacy` and `/terms`. Both are marked as drafts that a Kenyan lawyer must review before use.
- **Shared header and footer** on the homepage, legal pages and the invitation page.
- **Sharper logo** and a wider email header.

## Not in this bundle
- The payment page (`/pay/...`) still has its own layout. Say if you want it on the shared header and footer.
- Email HTML check score. Mailpit scores the HTML for email-client compatibility. Send me the list of failing checks from the HTML Check tab and I will fix them one by one.
