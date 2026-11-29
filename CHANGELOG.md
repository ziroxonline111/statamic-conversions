# Changelog

## 1.0.2 (2026-11-29)

Fixes:

- Works on Statamic 6.20 to 6.29, as the requirements say. The settings page needed Statamic 6.30, so on earlier versions of Statamic 6 the site stopped with an error once the addon was installed.
- Measuring can no longer break a form, a sign-up or a Cargo payment. Before, a queue that was down or not set up made the visitor's form submission fail with a server error. Now the error is reported and the conversion is sent right after the response instead.
- Broken characters (invalid UTF-8) in cookies or the browser's user agent are cleaned. Before, they stopped the conversion from being queued and left an empty line in the log.
- A form field named like `email_opt_in` or `phone_consent` no longer hides the real email address or phone number: only an actual address or number is taken from fields found by name.
- The support address is support@karelialabs.com.

Nothing to do when upgrading.

## 1.0.1 (2026-10-20)

- Consent from a banner's own cookie is checked exactly, never as "contains": a key and value such as `marketing:true`, or the exact cookie value. A refusal such as `marketing:false` or `advertisement:no` can no longer count as consent.
- Ready-made consent rules for Cookiebot, CookieYes and Complianz.
- Cargo orders: the shopper's IP address, browser and click IDs are only kept between checkout and payment when they have given consent.
- The documentation now says exactly what is hashed: Google Analytics 4 receives city, postcode and country in plain text, as its API requires.

## 1.0.0 (2026-10-20)

First release.

- Server-side conversions to the Meta Conversions API, Google Analytics 4 (Measurement Protocol) and the TikTok Events API.
- Forms chosen in the Control Panel send Lead, Contact, Sign-up or a custom event, with optional value and currency.
- Sign-ups from `user:register_form`, and paid Cargo orders as purchases with products.
- UTM tags and ad click IDs kept after consent with `{{ conversions:script }}`, also on statically cached pages.
- Consent with `KareliaConversions.consent(true)`, your banner's own cookie, or "always".
- Personal data hashed with SHA-256 on the server; nothing personal in the log.
- Control Panel log, totals per day, source and event, dashboard widget, test buttons and `conversions:test`.
