# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.2.0] - 2026-12-18

### Changed
- The authenticator app's part of the second-step page is a panel of **Two-step verification**, second after a passkey (`sort_order` 20) (with
  `hryvinskyi/magento2-customer-sign-in-frontend` 1.2, now required): the heading **Two-step verification**, the
  instructions `Open the authenticator app linked to your account and enter the 6-digit code displayed.`, the field
  **Verification code** (one field for the whole code, typed or pasted) and the button **Verify and sign in**. Under
  it, **Can't access your authenticator app?**; from another panel, **Use authenticator app instead** opens it.

### Removed
- The `alternative_label` argument of the **Sign-in & Security** section, and the phrases `Verify` and
  `Use an authenticator app instead` from the package's translations.

## [1.1.0] - 2026-12-10

### Added
- While a customer sets up their first second step, **Sign-in & Security** folds the authenticator app's section
  under **Use an authenticator app instead** (with `hryvinskyi/magento2-customer-sign-in-frontend` 1.1).

## [1.0.0] - 2026-12-02

### Added
- The **Authenticator app** sign-in method. A customer turns it on in **Sign-in & Security**: they scan a QR code with any authenticator app, or type the key shown under it, and enter the code the app shows. Turning it on needs a recent sign-in. The recovery codes created with it are shown once.
- After the app is on, every sign-in with a password or an e-mail code asks for a current code from the app on the **Finish signing in** page. A code works once.
- **Stores > Configuration > Customers > Sign-in Methods > Authenticator App**: switch the app on or off per website, and set the name the app shows above the store's codes. Customers who already use the app are still asked for it when it is switched off.
