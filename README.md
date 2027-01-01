# Cloud WhatsApp Click-to-Chat

A lightweight WordPress plugin that adds a floating WhatsApp chat button to your website. Visitors tap once and WhatsApp opens with your pre-filled message — no chat widget service, no tracking scripts, no cookies.

![Floating WhatsApp button on a website](docs/screenshot.svg)

![Settings page in WordPress admin](docs/settings-preview.svg)

## Features

- Floating WhatsApp button on every front-end page, bottom right or bottom left
- Pre-filled message text, so visitors do not have to type the first line
- Custom button label and colour
- Show on mobile only, desktop only, or both
- Optional show delay (0–60 seconds) so the button does not fight your hero section
- Optional label next to the icon (icon-only on small screens)
- Number validation: the button stays hidden until a valid international number (7–15 digits including country code) is saved, so visitors never hit a dead link
- Assets load only when the button will actually render
- Accessible: real link with `aria-label`, keyboard focus style, `prefers-reduced-motion` respected
- Clean uninstall: deleting the plugin removes its settings from the database

## Requirements

- WordPress 5.8 or newer
- PHP 7.4 or newer
- A WhatsApp number that can receive messages (personal or WhatsApp Business)

## Install

### Option A — Upload the zip (recommended)

1. Download the plugin zip from the [Releases](https://github.com/jahirulofficial0/cloud-whatsapp-click-to-chat/releases) page, or zip this repository's folder yourself.
2. In WordPress admin go to **Plugins → Add New → Upload Plugin**.
3. Choose the zip file and click **Install Now**.
4. Click **Activate Plugin**.
5. Go to **Settings → WhatsApp Chat** and enter your number (see Usage below).

### Option B — Manual upload

1. Copy the `cloud-whatsapp-click-to-chat` folder into `wp-content/plugins/` on your server (FTP, SFTP or your hosting file manager).
2. In WordPress admin go to **Plugins** and activate **Cloud WhatsApp Click-to-Chat**.
3. Go to **Settings → WhatsApp Chat** and enter your number.

## Usage

1. Open **Settings → WhatsApp Chat**.
2. Enter your WhatsApp number in full international format, for example `+971 50 123 4567` (UAE) or `+880 1712 345678` (Bangladesh). Spaces, dashes and a leading `+` are fine — only digits are stored.
3. Write the pre-filled message visitors will see, for example `Hello! I saw your website and I have a question.`
4. Choose position, colour, device display and delay.
5. Click **Save Changes**. A test link appears under the form — click it to confirm WhatsApp opens with the right number and message.
6. Visit your site (log out or use a private window if your theme caches) and check the button.

## Settings

| Setting | What it does | Default |
|---|---|---|
| Enable button | Master on/off switch | On |
| WhatsApp number | Country code + number, digits stored only | Empty (button hidden) |
| Pre-filled message | Text placed in the visitor's WhatsApp input | `Hello! I have a question.` |
| Button label | Text next to the icon, also the accessibility label | `Chat with us` |
| Position | Bottom right or bottom left | Bottom right |
| Button colour | Any hex colour | `#25d366` (WhatsApp green) |
| Show on | Mobile and desktop / mobile only / desktop only | Both |
| Show delay | Seconds before the button appears (0–60) | `0` |
| Tooltip label | Show or hide the text label next to the icon | On |

## Security

- The settings page requires the `manage_options` capability (administrators only).
- The form is protected by a WordPress nonce (`settings_fields()`).
- Every submitted value is sanitized before storage: phone digits validated, text fields stripped of tags, position/display checked against an allow-list, colour validated as hex, delay clamped to 0–60.
- All output is escaped (`esc_url`, `esc_attr`, `esc_html`).
- No credentials are stored or hard-coded anywhere in the plugin.

## Privacy

- **Data collected:** none. The plugin does not collect, store or send any visitor data.
- **Cookies / tracking:** none. No cookies, no local storage, no analytics, no external scripts or fonts.
- **What is stored:** only the settings an administrator enters (number, message, label, position, colour, display, delay), in the WordPress options table under `cwctc_settings`. Deleting the plugin removes them.
- **What visitors see:** a link to `wa.me/<your number>` with your pre-filled message. The number is visible in the page source, as with any click-to-chat link — use a business number if you do not want a personal number public.
- **Third party:** when a visitor clicks, they leave your site for WhatsApp (Meta). WhatsApp's own privacy policy applies from that point. Nothing is sent to WhatsApp before the click.

## Development / Tests

The helper functions (phone validation, URL building, settings sanitizing, display rules) have standalone tests that need no WordPress install:

```bash
php -l cloud-whatsapp-click-to-chat.php
php tests/test-plugin.php
node --check assets/button.js
```

All checks must pass before a release.

## FAQ

**The button does not appear.** Check that the plugin is activated, the button is enabled, and a valid number with country code is saved. If display is set to mobile-only, you will not see it on desktop.

**WhatsApp says the number is invalid.** The number must be the full international number without a leading zero after the country code. Example: UAE `+971 50 123 4567`, not `050 123 4567`.

**Can I use different numbers on different pages?** Not in this version — one number site-wide. Open an issue if you need per-page numbers.

## License

MIT — see [LICENSE](LICENSE).

## Developer

**Md Jahirul Islam** — Cloud Tech Digital
GitHub: [jahirulofficial0](https://github.com/jahirulofficial0)
