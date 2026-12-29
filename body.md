### Release notes V 6.4.8: dependency security update

This release updates three bundled libraries to versions with known security issues fixed. The most important is the email validator used by the public **Appeal** and **Report** forms. If you have those forms enabled, update now. Update the same way as 6.4.4. If you have not done the 6.4.4 steps yet, follow [SECURITY.md](https://github.com/counterstrikesharp-panel/css-bans/blob/main/SECURITY.md) first.

#### Updated
- egulias/email-validator 4.0.5 → 4.0.7. Fixes two high-severity issues in email address validation: some malformed addresses were accepted, and some long addresses used excessive CPU. The panel uses this validator for the email field on the public Appeal and Report forms, so these issues could be reached by visitors when those forms are enabled.
- league/commonmark 2.11.5 → 2.12.0. Fixes a denial-of-service issue in an optional Markdown extension. The panel does not use it.
- nette/utils 4.0.11 → 4.0.12. Fixes a low-severity CPU issue in a text helper. The panel does not call it.

#### Notes
- No configuration or database changes are needed. Only `vendor/` and `config/app.php` changed since 6.4.7.
- Appeal and Report forms now reject email addresses that contain line breaks. Normal addresses are accepted as before.
- Dependency scanners may still list Carbon 2.74.0 until their advisory data is updated. The fixes are listed in Carbon's 2.74.0 release notes.
- PHP 8.1 or newer is still supported. PHP 8.3 is recommended.
