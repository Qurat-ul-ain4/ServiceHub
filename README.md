# ServiceHub · Khyber Pakhtunkhwa

[Live website](https://qurat-ul-ain.kesug.com/index.php) · [Voice booking](https://qurat-ul-ain.kesug.com/index.php#sh-guide)

**Test mode** · New requests are browser previews only. No appointments, provider alerts or transfers are created. Use fictional details. Do not pay outside the site.

A web development semester project by **Qurat ul ain Inam**. Customers can describe a task in Urdu, Pashto or English, compare local services and review a booking before sending it.

## Try a request

> سبا سهار لس بجې په پېښور کې پلمبر غواړم، پنځلس سوه روپۍ

The guide looks for a plumber in Peshawar for tomorrow at 10 AM, with a proposed budget of PKR 1,500. It displays matching listings from the catalog. Customers can correct details, choose a provider and attach a separate voice note.

## Project tour

| Area | Implementation |
| --- | --- |
| Voice and text | Browser speech recognition or optional Whisper Tiny via Transformers.js, followed by rule-based field extraction. Language support varies by device. |
| Marketplace | KPK listings first, category and area filters, provider-declared urgent visits and female staff availability. |
| Booking | Offers, counteroffers, cancellations, post-visit reviews and private audio playback. |
| Trust | Provider approval and a separate manual identity check. Support tickets and replies are scoped by account. |
| Payments | Checkout is disabled. Historical payment claims are read-only and unverified. |
| Notifications | Opt-in Web Push and persistent dashboard alerts. Push requires HTTPS and a compatible device. |

## How location search works

Open **KPK area guide** and choose a city or district. For example, select Peshawar and Hayatabad. The guide prioritizes providers who mention Hayatabad and labels broader city results. Confirm coverage with the provider before booking.

The initial directory has 42 city and district options. Locality suggestions cover 14 of those options, with selected streets and roads in Peshawar, Mardan and Abbottabad. Names are suggestions, not verified service boundaries. Enter any missing place by hand. The booking address is separate from the public service area.

To extend the directory, edit `assets/js/areas.js`, update city aliases in `assets/js/guide.js` and the KPK filter in `index.php`, then run the tests. Keep house numbers and customer details out of the public directory.

## Local setup

Use PHP 8.3 with PDO MySQL, fileinfo, cURL and OpenSSL, plus MySQL 8 with InnoDB. Run from the repository root.

1. Import `schema.sql` into a new UTF-8 database named `servicehub`. Optional tables are created on first use, so grant the app account CREATE within this database.
2. Set environment variables `DB_USER`, `DB_PASSWORD`, `DB_HOST` and `DB_NAME`. Supply your HTTPS contact URL or mailto URI as `PUSH_CONTACT` for push. Keep credentials outside the source tree.
3. Start `php -S 127.0.0.1:8080` and open <http://127.0.0.1:8080/>. Use the built-in server only for local development.
4. Register accounts with your own test details. To bootstrap a local admin, change the role of your own local account to `admin` using your database client and sign in again. Approve a provider and add a service before testing discovery.

## Testing

With Node 24, run `npm install` then `npm test`. The suite exercises simulated speech transcripts, PHP syntax, role-specific rendering, SQLite-adapted workflows and backup recovery. Test MySQL, microphones and mobile push separately.

## Deployment notes

This public version uses a clean schema, environment-based configuration and local role guards. For hosting, publish the PHP application and assets only. Keep SQL, tests, configuration secrets, backups and version control metadata outside public directories. Use TLS, private backups and an appropriate privacy review before collecting real data.

The encrypted operations export omits passwords, push subscriptions, signing keys and audio. Keep a separate full database backup. Use `node tests/restore.cjs snapshot.shbackup` with the passphrase supplied via standard input to verify an export offline.

## Provider identity review

New providers consent to a manual review. An administrator checks the original CNIC in person, calls the registered phone and confirms the service area under **Help → Provider checks**. The administrator can then approve the listing under **Providers**. An old or revoked check cannot authorize a new approval. This manual process does not query NADRA or verify ownership of an Easypaisa account.

Private data collection defaults to off. Under that setting, keep identity numbers, private addresses and wallet details out of all fields. Before enabling collection, arrange appropriate restricted hosting, retention and deletion procedures, and legal review. Configure a dedicated base64-encoded random 32-byte key in the server secret store as `SERVICEHUB_PROVIDER_KEY`, with PHP OpenSSL AES-256-GCM support. Never commit or log the key. Keep a recoverable secure backup separately from the database. Changing the key requires migration of existing records.

When enabled, the separate private table stores an encrypted CNIC number, Easypaisa mobile number and address with a consent timestamp. Only masked number endings are shown in the admin review. Operational exports exclude this table. This feature does not enable checkout, transfers or payouts.
