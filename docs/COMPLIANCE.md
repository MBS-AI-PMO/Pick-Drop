# Compliance checklist

Status of each item for the admin panel and mobile APIs. "Needs you" means it cannot be settled in code.

| Item | Status |
|---|---|
| Privacy policy, Terms, Refund policy, Cookie policy | Done. Public pages at `/privacy-policy`, `/terms-and-conditions`, `/refund-policy`, `/cookie-policy`. The refund page reads the cancellation hours and fee from Platform settings. **Needs you:** have a lawyer review the wording, especially retention periods and the refund timeline. |
| Cookie consent banner | Done (`layout/partials/cookie-consent.blade.php`). The choice is saved in the browser as `pd_cookie_consent`. Today only essential cookies are set, so there is nothing optional to block yet; gate any future analytics on `window.pdCookieConsent === 'all'`. |
| Form consents | Login page now states agreement to Terms and Privacy. Mobile register endpoints accept `terms_accepted` and store `users.terms_accepted_at`. **Needs the app team:** send `terms_accepted: true` from the register screens (not enforced yet so the shipped app keeps working; make it `required` after the app update). |
| Kids' data / age consent | Child profiles accept `guardian_consent` and store `students.guardian_consent_at`. Terms require account holders to be 18+. **Needs the app team:** add the consent checkbox on the "add child" screen. No child date of birth or photo is collected. |
| Data deletion request | Done. Public form at `/data-deletion`, admin list under Settings > Privacy Requests. The app already has `DELETE account` for all three roles. |
| Unsubscribe link in email | Done for template emails (signed one-click link, turns off email, weekly updates and promotions). Verification and security emails still send. Invoice/refund emails have no footer yet. |
| Business details | Done. Settings > Portal & Branding has business name, registration number, address, phone and email; shown on legal pages and in the email footer. **Needs you:** fill them in. |
| Accessibility | Done: skip-to-content link, visible keyboard focus, keyboard-operable sidebar toggle, darker muted text and dashboard greys (WCAG AA). Existing images already carry `alt`; logo `alt` uses the portal name. |
| Image sizes | Uploads are resized (max 1600px, documents; 512px avatars; 800px logo) and recompressed by `App\Services\ImageShrinker`. |
| Dark patterns, hidden fees, fake reviews, unsupported claims | Audited the admin views and found no reviews, testimonials, countdowns, pre-ticked upsells or fee add-ons. Invoices list every line item. The login page marketing copy ("Safe & Secure") is a claim; keep it only if you can back it up. |
| Data minimisation | Collected: name, email, phone, address, child name/grade/school/emergency contact, driver CNIC/licence/selfie/vehicle documents/bank details. All are used for verification, trips or payouts. Review `drivers' bank details` and `CNIC` retention with your lawyer. |
| Third-party SDK audit | Web: Google Fonts, Google Maps, and scripts from cdn.jsdelivr.net and unpkg.com (icons, charts, etc.). `placehold.co` appears only in unused template demo pages. **Needs the app team:** audit the Android/iOS SDKs (Firebase/FCM, maps, payments). Consider self-hosting fonts and scripts to stop sending visitor IPs to third parties. |
| Font and image licences | Inter and Outfit (Google Fonts) are open-licensed (SIL OFL). **Needs you:** confirm you own or have a licence for `public/images/auth/login-van.jpg` and the logos in `public/build/images`. |
