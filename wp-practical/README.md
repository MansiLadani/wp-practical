# WordPress Practical – Portfolio CPT, Featured Posts, Team Member Spotlight, Woo Fields

## What’s included
- **mu-plugins/site-core.php**
  - Portfolio custom post type (public, archive, proper labels/menu) + meta fields:
    - Project URL, Client Name, Project Date
  - “Mark as featured” checkbox on Posts and blog Home shows only featured posts
  - WooCommerce product fields:
    - Installation Required (checkbox)
    - Warranty Period (6 months, 1 year, 2 years)
    - Renders on single product pages
  - Optional: Display Portfolio meta under the content on single portfolio pages

- **plugins/team-member-spotlight/**
  - Proper plugin header
  - Activation hook creates table: `id, member_name, position, bio, featured_until`
  - Deactivation leaves data intact
  - Admin page lists all members and provides a form
  - AJAX adds members without refresh, with nonce & future-date validation
  - Shortcode: `[team_spotlight count="3" position="developer"]`
    - Shows members where `featured_until > now` (site timezone)
    - Filters by position and limit
    - Returns “No featured members” if none

## Install
1. Copy `mu-plugins/site-core.php` to `wp-content/mu-plugins/`
2. Copy `plugins/team-member-spotlight/` to `wp-content/plugins/` and **Activate** it
3. Flush permalinks: **Settings → Permalinks → Save**
4. (WooCommerce) Ensure WooCommerce is active

## Verify
- Visit `/portfolio/` (archive), open a single Portfolio to see meta under content
- Edit a Post → check **Home Feature** → view blog Home (shows only featured)
- Products → General tab: set Installation Required / Warranty; view single product
- Admin → **Team Spotlight**: add member (future Featured Until); use shortcode on a Page

## Notes
- Uses WordPress MySQL DB.