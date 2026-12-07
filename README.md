# WP Application Password Fix

A tiny WordPress **must-use plugin** that makes [application passwords](https://make.wordpress.org/core/2020/11/05/application-passwords-integration-guide/) work on REST API and MCP requests when other plugins interfere with them.

Fixes the symptoms:

- REST API / MCP requests with a valid application password return `401 rest_forbidden` ("Sorry, you are not allowed to do that.")
- A deliberately wrong password also returns `rest_forbidden` instead of `incorrect_password`
- Newly generated application passwords are not 24 letters/digits, and never authenticate (`incorrect_password`)
- Site Health still says *"The Authorization header is working as expected"*, so the server is fine

## What it fixes

### 1. Application passwords skipped on REST requests

WordPress only checks application passwords when it knows the request is an API request, which it learns from the `REST_REQUEST` constant. Some plugins ask for the current user very early, for example on `plugins_loaded`, before that constant exists. WordPress then decides the visitor is anonymous, skips the application password, and caches that result for the rest of the request.

**Seen with:** Elementor Pro (`elementor-pro/plugin.php`, determining the current user on `plugins_loaded`).

**Fix:** the plugin filters `application_password_is_api_request` so any `/wp-json/…` or `?rest_route=…` request counts as an API request, however early the user is checked.

### 2. Generated application passwords contain symbols

WordPress generates application passwords with `wp_generate_password( 24, false )`, which means letters and digits only. When it checks an application password, it first strips everything that isn't a letter or digit. If a plugin adds symbols to generated passwords, the stored password and the checked password never match.

**Seen with:** Defender Pro's Strong Password feature (`WP_Defender\Component\Strong_Password::generate_password`).

**Fix:** the plugin filters `random_password` at the very last priority. When WordPress asked for a password without special characters but received one with symbols, or of the wrong length, the plugin returns a clean letters/digits password of the requested length. Passwords that are supposed to contain symbols, such as normal login passwords, are left untouched.

## Requirements

- WordPress 5.6 or newer (application passwords)
- PHP 7.4 or newer
- HTTPS (WordPress requires it for application passwords)

## Installation

1. Download `rest-app-password-fix.php`.
2. Upload it **directly** to `wp-content/mu-plugins/`. Create the folder if it doesn't exist.
   - ✅ `wp-content/mu-plugins/rest-app-password-fix.php`
   - ❌ `wp-content/mu-plugins/rest-app-password-fix/rest-app-password-fix.php`: WordPress ignores must-use plugins in subfolders.
3. Check **Plugins → Must-Use** in wp-admin. You should see **REST Application Password Fix**.

There's nothing to activate or configure. Must-use plugins load automatically.

**Important:** application passwords generated *before* installing this plugin may contain symbols and will never work. Revoke them and create new ones. A correct application password is 24 letters/digits, shown as 6 groups of 4 (`xxxx xxxx xxxx xxxx xxxx xxxx`).

## Testing

Replace `USERNAME`, `APP_PASSWORD` and `example.com` with your own values.

**Authentication:** expect `200 OK` with your site settings:

```bash
curl -i -u "USERNAME:APP_PASSWORD" "https://example.com/wp-json/wp/v2/settings"
```

**Header check:** a wrong password should return `incorrect_password`, not `rest_forbidden`:

```bash
curl -i -u "USERNAME:wrong wrong wrong" "https://example.com/wp-json/wp/v2/settings"
```

**MCP endpoint (optional):** expect `200 OK`, an `mcp-session-id` header and `serverInfo`:

```bash
curl -i -u "USERNAME:APP_PASSWORD" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json, text/event-stream" \
  -d '{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2025-06-18","capabilities":{},"clientInfo":{"name":"curl-test","version":"1.0"}}}' \
  "https://example.com/wp-json/mcp/mcp-adapter-default-server"
```

On Windows Command Prompt, put the command on one line and escape the JSON quotes as `\"`.

## Reading the error codes

| Response | Meaning |
|---|---|
| `200 OK` | Working |
| `rest_forbidden` (even with a wrong password) | Application password not checked: this plugin isn't loading, or the Authorization header isn't reaching PHP |
| `incorrect_password` | Password checked but wrong: regenerate it and copy it with the copy button |
| `invalid_username` | No user with that login name or email. Use the login username, not the display name or the application password's name |
| `301` redirect | Wrong URL variant (e.g. missing `www`). Use the exact URL from the `Location` header, because redirects drop the Authorization header |

## Notes

- Use the **site's canonical URL**, exactly as WordPress redirects to it (`https`, with or without `www`).
- An application password can do anything its user can do through the REST API. Treat it like a password, give clients their own user, and revoke it when it's no longer needed.
- After updating Elementor Pro or Defender Pro, re-run the tests. If the plugin authors fix these issues, this plugin stays harmless.

## Uninstall

Delete `wp-content/mu-plugins/rest-app-password-fix.php`.

## License

GPL-2.0-or-later, the same licence as WordPress.
