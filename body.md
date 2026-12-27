### Release notes V 6.4.7: dependency security update

This release updates two bundled libraries to versions with known security issues fixed. Update the same way as 6.4.4. If you have not done the 6.4.4 steps yet, follow [SECURITY.md](https://github.com/counterstrikesharp-panel/css-bans/blob/main/SECURITY.md) first.

#### Updated
- Carbon 2.73.0 → 2.74.0. Backports five security fixes from Carbon 3: four CPU-exhaustion issues in date/interval parsing and formatting, and unsafe handling when restoring serialized date periods.
- league/commonmark 2.10.15 → 2.11.5. Fixes a CPU-exhaustion issue when parsing Markdown tables.
- The panel does not pass visitor input to the affected functions. Updating keeps your install free of known-vulnerable code.

#### Notes
- No configuration changes are needed. Only `vendor/` and `config/app.php` changed since 6.4.6.
- Some dependency scanners may still list Carbon 2.74.0 until their advisory data is updated; the fixes are listed in Carbon's 2.74.0 release notes.
- PHP 8.1 or newer is still supported. PHP 8.3 is recommended.
