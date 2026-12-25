# Noonsill: search homes by sunlight

A WordPress plugin and child theme for a real estate site. Visitors pick a room, an hour and a month, and see the homes where the sun is in that room. Every floor plan shows where the light falls.

This is a demo project, not client work. Noonsill, the town and the homes are made up.

**Live demo:** https://property-demo.manogiftcard.com

![A listing page with the sun drawn on the floor plan at 8 am](docs/listing.png)

## What it does

- **Floor plans with sunlight.** Plans are drawn as SVG from room and window measurements. A slider moves the sun through the day.
- **Search by room, hour and month,** with filters for price, bedrooms, area, and sale or rent.
- **Viewing requests.** Visitors book a time that still has daylight. Each time can be booked once per home.
- **An editor for the owner.** Rooms and windows are entered in a table in wp-admin, with a preview of the plan.

![Searching homes by room, hour and month](docs/search.png)

![The floor plan editor in wp-admin](docs/editor.png)

## How it is built

| Part | What is in it |
|---|---|
| `plugin/noonsill-homes` | Homes, floor plans, sun sums, search and viewing requests |
| `theme/noonsill` | Child theme of Hello Elementor: templates, styles, font |
| `tests` | Tests for the sun sums. They run without WordPress |

The data lives in the plugin, so changing the theme doesn't lose any homes.

The sun is worked out twice: in PHP for the search, and in JavaScript so the slider moves without loading the page again. The tests check that both give the same answer for all 12 homes, in every month.

## Limits

- The sun is worked out for the 15th of each month. Trees, curtains and other buildings are not counted.
- The latitude, longitude and timezone are set once for the whole site, so all homes should be in the same town.
- The demo's page content and photos are not in this repository. A new install starts without homes.

## Install

You need WordPress 6.5 or later, PHP 8.0 or later, and the free Hello Elementor theme and Elementor plugin.

1. Copy `plugin/noonsill-homes` to `wp-content/plugins` and activate it.
2. Copy `theme/noonsill` to `wp-content/themes` and activate it.
3. Go to Homes > Settings and enter the latitude and longitude of the town. Check the timezone in Settings > General.
4. While demo mode is on, no emails are sent and viewing requests are deleted after a day. Turn it off for a real site.
5. Add a home.

## Run the tests

You need PHP 8 and Node 20 or later.

```
node --test tests/sun.test.js
```

## Credits

Made by Rino Fadillah, with help from an AI coding assistant.

The code is licensed under GPL 2.0 or later. The Ysabeau Office font is by The Ysabeau Project Authors, under the SIL Open Font License (`theme/noonsill/fonts/OFL.txt`).
