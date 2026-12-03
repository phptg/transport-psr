# PSR Transport for Telegram Bot API Change Log

## 0.4 under development

- New #48: Add `PsrTransport::longPoll()` with support for long polling in `phptg/bot-api` `^0.25` and the
  `PsrTransport` constructor parameter `$longPollingClient` — a separate PSR-18 HTTP client for long polling requests,
  `null` by default, in which case the main client is used.
- Chg #19: Bump `phptg/bot-api` version to `^0.25`.

## 0.3.5 November 22, 2026

- Enh #45: Add support for `phptg/bot-api` version `^0.24`.

## 0.3.4 November 10, 2026

- Enh #43: Add support for `phptg/bot-api` version `^0.23`.

## 0.3.3 October 30, 2026

- Enh #40: Replace Psalm with PHPStan for static analysis.
- Enh #41: Add PHP 8.6 support.

## 0.3.2 August 25, 2026

- Enh #33: Add support for `phptg/bot-api` version `^0.22`.

## 0.3.1 May 9, 2026

- Enh #21: Add support for `phptg/bot-api` version `^0.21`.

## 0.3 April 26, 2026

- Chg #19: Bump `phptg/bot-api` version to `^0.20`.
- Chg #19: Remove `StreamResourceReader`.

## 0.2.2 April 4, 2026

- Enh #16: Add support for `phptg/bot-api` version `^0.18`.

## 0.2.1 March 1, 2026

- Enh #14: Add support for `phptg/bot-api` version `^0.17`.

## 0.2 February 28, 2026

- New #10: Add `PsrUpdateFactory`.
- New #11: Add `StreamResourceReader`.
- Chg #12: Adapt `PsrTransport` to work with `phptg/bot-api` version `^0.15`.
- Chg #9, #11, #12, #13: Bump `phptg/bot-api` version to `^0.16`.

## 0.1.1 January 27, 2026

- New #6: Add `PsrWebhookResponseFactory`.

## 0.1 January 24, 2026

- Initial release.
