### Release notes V 6.4.6: dependency security update

This release updates the bundled phpseclib library to a version with known security issues fixed. Update the same way as 6.4.4. If you have not done the 6.4.4 steps yet, follow [SECURITY.md](https://github.com/counterstrikesharp-panel/css-bans/blob/main/SECURITY.md) first.

#### Updated
- phpseclib 4.0.4 → 4.0.5. This fixes 13 published advisories (4 high), including issues in SSH/SFTP handling, RSA/DSA key parsing and AES-GCM decryption.
- The panel's Steam login does not call the affected phpseclib code; the library is installed as a dependency of Laravel Socialite. Updating keeps your install clear of known-vulnerable code and clean in dependency audits.

#### Notes
- No configuration changes are needed. Only `vendor/` and `config/app.php` changed since 6.4.5.
- PHP 8.1 or newer is still supported. PHP 8.3 is recommended.
