# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [4.5.0] - 2026-11-30

### Added

- Google Pay


## [4.4.5] - 2026-11-27

### Fixed

- Fixed access control on the order confirmation redirect
- Hardened notification signature check
- Updated HiPay PHP SDK to 2.24.2

## [4.4.4] - 2026-10-01

### Fixed

- Renamed Przelewy24 payment method to "Blik / Przelewy24"
- Fixed Apple Pay Button shown issue
- Send missing customer id
- Add possibility to refund Przelewy24 orders
- Oney merchant promotion code field
- Orders stuck in "Payment authorization pending" status when the Authorized notification is resent


## [4.4.3] - 2026-09-15

### Fixed

- Apple Pay initialization issue

## [4.4.2] - 2026-09-01

### Fixed

- Refund modal blocked on loading
- Fixed 500 error on module configuration page
- Keep GitHub update check throttle when the API request fails
- Apple Pay transactions not showing up on order detail page
- Fixed a fatal error caused by return types in `SettingsLoader::deserialize()` and `MainSettingsUpdater::update()`
- Make CB default network on Apple Pay
- Fixed order status being downgraded by a notification

## [4.4.1] - 2026-08-10

### Fixed

- Fixed a fatal error on module install

## [4.4.0] - 2026-07-27

### Added

- Added Hosted Page/Hosted Fields for other APMs

### Fixed

- Fixed null data error on Hosted Fields

## [4.3.1] - 2026-07-21

### Fixed

- Fixed a translation issue

## [4.3.0] - 2026-07-16

### Added

- Added Bancomat Pay
- Fixed min/max amount validation
- Added Apple Pay Multibrowser
- Fixed Payment Methods on Multi Store
- Fixed Apple Pay Credentials issue
- Added Bizum

## [4.2.4] - 2026-07-09

### Fixed

- Fixed Release package missing vendor directory

## [4.2.3] - 2026-06-12

### Changed

- Improved backorder management

## [4.2.2] - 2026-03-23

### Added

- Added Cartes Bancaires as ApplePay supported networks
- Added transaction reference in native table (Admin Order)
- Added additional fields for DSP2 

### Changed

- Changed lock type for notifications
- Changed token storage strategy

### Fixed

- Fixed update from previous versions
- Fixed Illicado with Hosted Fields
- Fixed countries & currencies listings
- Fixed Expired notifications for Alma
- Fixed upgrade from previous versions
- Fixed order request for ApplePay + HPP

## [4.2.1] - 2026-03-16

### Added

- Added control on Oney phone numbers
- Added logs on order validation

### Changed

- Updated CB logo

### Fixed

- Fixed status update (added priority)
- Fixed possibility of orders duplicates
- Fixed warning in logs file content

## [4.2.0] - 2026-01-31

### Added

- Added migration interface to migrate data from HiPay Enterprise
- Added new payment methods
- Added "Check Module Health" modal
- Added MO/TO transactions

## [4.1.0] - 2026-01-05

### Added

- Added Advanced Payment Methods (APM)

### Changed

- Changed hashing algorithm management
- Improved refund & capture processes

## [4.0.0] - 2025-11-27

### Added

- First major version
