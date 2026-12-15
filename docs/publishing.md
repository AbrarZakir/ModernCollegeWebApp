# News and events publishing

Use **News** or **Events** from the admin sidebar. Search by title or slug, or filter by
publication status. Create a record or edit an existing one. The URL slug is set at
creation. The editor records the staff member responsible for each save and detects stale
forms before replacing another administrator's changes.

## News

1. Enter a title and URL slug, then save as Draft while writing the article.
2. Add a summary and article text. The public page displays paragraphs separated by blank
   lines. Text is rendered as plain text.
3. Choose Published and leave publication time blank for immediate publication, or set a
   future UTC date and time. Scheduled articles appear in the staff list and become
   visible on the home page, archive and article URL when that time arrives.
4. Move an article back to Draft to take it off the public site.

## Events

Enter a title, slug, venue, description, and start and end times in UTC. The end must
be on or after the start. Public pages display dates in the site's configured time zone.

| Status | Behavior |
| --- | --- |
| Draft | Visible to staff in the admin list and editor |
| Published | Visible in the event directory and on its detail page. Events that have yet to end can appear on the home page |
| Cancelled | The directory and event page display the cancellation. The home page omits the event |

Events move to **Past events** after their end time. Cancelled events follow the same date
grouping, so existing links continue to show the cancellation. Select Draft if the event
should be private. Images are optional and can be chosen from project assets.

The public pages and admin editors use the existing `news` and `events` tables. The
[integration suite](enquiry-management.md#automated-verification) checks the role guard,
draft and scheduling rules, public links, date validation and event cancellation.
