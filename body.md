### Release notes V 6.4.5: dependency security update

This release updates the panel's PHP and JavaScript dependencies to versions with known security issues fixed. Update the same way as 6.4.4. If you have not done the 6.4.4 steps yet, follow [SECURITY.md](https://github.com/counterstrikesharp-panel/css-bans/blob/main/SECURITY.md) first.

#### Updated
- Laravel framework 10.48.12 → 10.50.5. Fixes include the environment-switching issue through the query string on servers with `register_argc_argv` enabled.
- Symfony components → 6.4.53. Fixes include a PATH_INFO parsing issue that could bypass authorization rules, and email header injection.
- Guzzle 7.8.1 → 7.19.1 (host-check bypass), phpdotenv, league/commonmark, Carbon and other libraries to their latest compatible patch releases.
- JavaScript build dependencies: all known issues in shipped packages fixed.

#### Notes
- No configuration changes are needed.
- PHP 8.1 or newer is still supported. PHP 8.3 is recommended.
