# WP Event Manager

A full-featured WordPress event management plugin. Adds a custom **Event** post type with the **Event Type** taxonomy, meta boxes, front-end templates, shortcodes, RSVP (guest-friendly), automated email notifications, a full REST API, transient caching, localization support, and a PHPUnit test suite.

---

## Requirements

- WordPress 6.0+
- PHP 8.0+
- MySQL 5.7+ / MariaDB 10.4+

---

## Installation

1. Clone or download the repository into your `/wp-content/plugins/` directory:

   ```bash
   git clone https://github.com/Landbios/wp-Events-plugin.git wp-content/plugins/wem-event-manager
   ```

2. Activate the plugin from **Plugins > Installed Plugins** in the WordPress admin.

3. *(Optional)* Import sample data via **Tools > Import > WordPress**, selecting the file at `dummy-data/sample-data.xml`. This creates 5 events across 3 Event Type categories.

---

## Troubleshooting

### Event pages return 404

**Cause:** WordPress only builds its URL routing table (rewrite rules) when the rules are flushed. The plugin does this automatically on activation, but it requires the Permalinks setting to be set to anything other than **Plain**.

**Prevention (automatic):** The plugin registers the CPT and taxonomy before flushing rewrite rules on activation, so this is handled for you as long as you meet the requirement below.

**Requirement:** Go to **Settings → Permalinks** and make sure a "pretty" permalink structure is selected — **Post name** (`/%postname%/`) is recommended. Plain mode (`?p=123`) does not support CPT archive URLs and the `/events/` slug will never work with it.

**Fallback fix:** If you switch themes, move the plugin between sites, or the URLs stop working after a WordPress update, simply go to **Settings → Permalinks** and click **Save Changes**. No changes needed — just saving forces WordPress to rebuild its routing table.

---

### Confirmation emails not arriving (local development)

**Cause:** Local dev environments (Local by Flywheel, XAMPP, Laragon, etc.) do not have a configured mail server, so `wp_mail()` fails silently. The RSVP is still saved correctly in the database.

**Fix:** Install the free **[WP Mail SMTP](https://wordpress.org/plugins/wp-mail-smtp/)** plugin and connect it to a real mail relay (Gmail / Brevo / Mailgun). For quick testing, [Mailtrap.io](https://mailtrap.io) provides a free sandbox inbox that catches outgoing emails without actually delivering them.

---

## Usage

### Creating Events

Go to **Events > Add New**. Fill in the post content and the **Event Details** meta box:

| Field | Description |
|---|---|
| Start Date & Time | When the event begins |
| End Date & Time | When the event ends (optional) |
| Location | Venue name or address |
| Max Attendees | Set to `0` for unlimited |
| Organizer | Name of the organizer |
| Event Website | External event URL (optional) |

### Front-End Display

Events are available at:

- **Archive:** `/events/` — card grid with filter bar (type, date range, keyword)
- **Single event:** `/events/event-slug/` — full details, RSVP form

Both templates are loaded automatically. You can override them by placing `archive-event.php` or `single-event.php` in your active theme directory.

### Shortcode

Embed a dynamic list of events anywhere in your posts, pages, or widgets using the `[event_list]` shortcode.

#### Basic Usage
```
[event_list]
```
Shows the latest 10 events in a horizontal list format.

#### Advanced Usage & Attributes
You can customize the output using several attributes:

| Attribute | Default | Description |
|---|---|---|
| `limit` | `10` | Total number of events to show. |
| `layout` | `list` | Visual style: `list` (horizontal cards) or `grid` (box cards). |
| `type` | *(all)* | Filter by Event Type slug (e.g., `conference` or `workshop`). |
| `date_from` | *(none)* | Show events starting ON or AFTER this date (`YYYY-MM-DD`). |
| `date_to` | *(none)* | Show events ending ON or BEFORE this date (`YYYY-MM-DD`). |
| `order` | `ASC` | Sort order by event date (`ASC` or `DESC`). |

#### Examples

**Show 3 featured conferences in a grid:**
```
[event_list limit="3" type="conference" layout="grid"]
```

**Show all upcoming workshops only:**
```
[event_list type="workshop" date_from="2025-01-01"]
```

---

### RSVP

The RSVP form on each single event page is open to **all visitors** (no login required). Users provide their name, email, and optionally:

- ✅ Opt in to receive event update notifications
- ✅ Accept the Terms & Conditions (required)

Each RSVP generates a unique token. The confirmation email includes an unsubscribe link so attendees can opt out of future updates at any time.

### Email Notifications

| Trigger | Recipients |
|---|---|
| Event published (first time) | Admin only |
| Event updated | Admin + all confirmed attendees who opted in |
| RSVP confirmed | The RSVP submitter (confirmation + unsubscribe link) |

---

## REST API

Base namespace: `wem/v1`

### `GET /wp-json/wem/v1/events`

Returns a paginated list of published events.

**Query params:**

| Param | Type | Description |
|---|---|---|
| `page` | int | Page number (default: 1) |
| `per_page` | int | Results per page, max 100 (default: 10) |
| `event_type` | string | Filter by Event Type slug |
| `date_from` | string | ISO date string (`Y-m-d`) |
| `date_to` | string | ISO date string (`Y-m-d`) |
| `search` | string | Keyword search |

**Response:**

```json
{
  "total": 12,
  "totalPages": 2,
  "events": [
    {
      "id": 42,
      "title": "WordCamp 2025",
      "url": "https://mysite.com/events/wordcamp-2025",
      "excerpt": "Annual WordPress community conference.",
      "thumbnail": "https://mysite.com/.../image.jpg",
      "date": "2025-05-01 09:00:00",
      "end_date": "2025-05-03 18:00:00",
      "location": "Convention Center, San Francisco, CA",
      "organizer": "WordPress Foundation",
      "website": "https://wordcamp.org",
      "max_attendees": 500,
      "attendees": 38,
      "event_types": [{ "id": 1, "name": "Conference", "slug": "conference" }]
    }
  ]
}
```

### `GET /wp-json/wem/v1/events/{id}`

Returns a single event. Same shape as above, plus `"content"` (full HTML).

### `POST /wp-json/wem/v1/events/{id}/rsvp`

Submits an RSVP.

**Body params:**

| Param | Required | Description |
|---|---|---|
| `name` | ✅ | Attendee name |
| `email` | ✅ | Attendee email |
| `tos` | ✅ | Must be `true` |
| `receive_email` | — | `true` to opt in to update emails |

**Response codes:** `200` success, `409` duplicate/full, `422` validation error.

---

## Testing

### Setup

```bash
bash bin/install-wp-tests.sh wordpress_test root '' localhost latest
```

### Run all tests

```bash
phpunit --configuration phpunit.xml
```

### Run a single file

```bash
phpunit tests/test-rsvp.php
```

**Test coverage:**

| File | Tests |
|---|---|
| `test-post-types.php` | CPT & taxonomy registration |
| `test-meta-boxes.php` | Nonce validation, field sanitization |
| `test-rsvp.php` | Count, duplicate check, capacity enforcement |
| `test-rest-api.php` | All REST endpoints and error codes |
| `test-notifications.php` | Email triggers and opt-out exclusion |

---

## Plugin File Structure

```
wem-event-manager/
├── wem-event-manager.php          Main plugin file
├── phpunit.xml                    PHPUnit configuration
├── README.md
├── admin/
│   ├── css/wem-admin.css
│   └── js/wem-admin.js
├── bin/
│   └── install-wp-tests.sh
├── dummy-data/
│   └── sample-data.xml
├── includes/
│   ├── class-wem-activator.php    DB table creation on activation
│   ├── class-wem-admin.php        Admin asset enqueue + template loading
│   ├── class-wem-admin-columns.php
│   ├── class-wem-cache.php        Transient cache helper
│   ├── class-wem-i18n.php
│   ├── class-wem-loader.php       Hook manager
│   ├── class-wem-meta-boxes.php
│   ├── class-wem-notifications.php
│   ├── class-wem-post-types.php
│   ├── class-wem-rest-api.php
│   ├── class-wem-rsvp.php
│   └── class-wem-shortcodes.php
├── languages/
│   └── wem-event-manager.pot
├── public/
│   ├── css/wem-public.css
│   └── js/wem-public.js
├── templates/
│   ├── archive-event.php
│   ├── shortcode-event-list.php
│   └── single-event.php
└── tests/
    ├── bootstrap.php
    ├── test-meta-boxes.php
    ├── test-notifications.php
    ├── test-post-types.php
    ├── test-rest-api.php
    └── test-rsvp.php
```

---

## License

GPL-2.0+ — see [https://www.gnu.org/licenses/gpl-2.0.txt](https://www.gnu.org/licenses/gpl-2.0.txt)
