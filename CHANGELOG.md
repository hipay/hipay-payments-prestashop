# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [5.3.0] - 2026-11-30

### Added

- Google Pay


## [5.2.4] - 2026-11-27

### Fixed

- Fixed access control on the order confirmation redirect
- Hardened notification signature check
- Updated HiPay PHP SDK to 2.24.2

## [5.2.3] - 2026-11-16

### Fixed

- Hosted Fields payment payload is now sent as application/json instead of a JSON string in a form field (ModSecurity/WAF compliance)

## [5.2.2] - 2026-10-01

### Fixed

- Renamed Przelewy24 payment method to "Blik / Przelewy24"
- Apple Pay button displayed on checkout after returning from a hosted page payment method
- Send missing customer id
- Oney merchant promotion code field
- Orders stuck in "Payment authorization pending" status when the Authorized notification is resent

## [5.2.1] - 2026-09-22

### Added

- Added Bancomat Pay
- Added Bizum

## [5.1.1] - 2026-08-27

### Fixed

- Apple Pay transactions not showing up on order detail page
- Refund modal blocked on loading
- make CB default network on Apple Pay
- Fixed order status being downgraded by a notification
- Apple Pay initialization issue

## [5.1.0] - 2026-07-24

### Added

- Added Apple Pay Multibrowser

## [5.0.2] - 2026-07-21

### Fixed

- Fixed a translation issue

## [5.0.1] - 2026-07-09

### Fixed

- Fixed Release package missing vendor directory

## [5.0.0] - 2026-05-13

### Added

- First major version for PrestaShop 9
