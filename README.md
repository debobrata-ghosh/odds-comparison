# odds-comparison
Compare betting odds from multiple bookmakers with a Gutenberg block and admin settings
# Odds Comparison (WordPress plugin)

Compare betting odds from multiple bookmakers in the block editor and on the frontend. Includes an admin settings page, transient caching, a REST endpoint, odds format conversion utilities, and a React-powered Gutenberg block (built with `@wordpress/scripts`).

## Requirements

- WordPress 6.2+
- PHP 7.4+
- Node.js 18+ and npm (to build the block assets)

## Setup

1. Copy this folder to `wp-content/plugins/odds-comparison-plugin/`.
2. From the plugin directory, install JavaScript dependencies and compile the block:

   ```bash
   npm install
   npm run build
   ```

3. Activate **Odds Comparison** under **Plugins** in wp-admin.
4. Configure **Odds Comparison** in the admin menu (bookmakers, markets, affiliate URLs, cache TTL).
5. Edit a post or page, add the **Odds Comparison** block, set market/event key and format, and publish.

### Development build (watch)

```bash
npm run start
```

### Smaller ZIP for submission (no `node_modules`)

After `npm run build`, create a release package that excludes `node_modules` and other dev-only paths:

```powershell
.\build-release.ps1
```

This writes `odds-comparison-plugin-release.zip` in the plugin folder (override with `-OutputPath "C:\path\to\file.zip"`). Install by uploading the ZIP in **Plugins → Add New → Upload Plugin**, or unzip into `wp-content/plugins/`.

## Architecture (short)

- **Singleton** `OddsComparison\Plugin` bootstraps hooks.
- **Factory** `BookmakerFactory` instantiates bookmaker classes by slug.
- **Polymorphism** Each bookmaker extends `BaseBookmaker` and implements `BookmakerInterface`.
- **OddsService** aggregates rows, applies `apply_filters( 'odds_comparison_rows', ... )`, and caches with `get_transient` / `set_transient`.
- **OddsConverter** provides fractional ↔ decimal ↔ American helpers.
- **REST** `GET /wp-json/odds-comparison/v1/odds` returns JSON (used by optional frontend `view.js` refresh).
- **Block** Dynamic server render (`save` returns `null`) for SEO and consistent caching.

## Live odds (scraping)

The assignment expects scraping an existing odds comparison site (e.g. Oddschecker). This plugin includes a **generic HTML + XPath scraper** (`includes/Scraping/HtmlScraper.php`) and a **settings-driven** way to configure:

- **Source mode**: Demo vs Live
- **Source URL template**: with `{market}`, `{event}`, `{bookmaker}`
- **Odds XPath**: XPath selecting a node whose text contains a decimal odds value

Reference implementation: `includes/Bookmakers/Bet365.php` tries live scraping when **Source mode = Live**, otherwise it falls back to demo odds.

## Extending

### Add a bookmaker

1. Create `includes/Bookmakers/YourBrand.php` extending `BaseBookmaker`.
2. Implement `fetch_decimal_odds()` (use `wp_remote_get()` or DOM parsing as appropriate).
3. Register the class in `BookmakerFactory::registry()`.
4. Re-save plugin settings so the new slug appears in admin checkboxes.

### Replace demo odds with live data

The included bookmakers return **deterministic demo decimals** derived from `crc32` so caching and comparisons work without external APIs. Swap `fetch_decimal_odds()` implementations for real integrations and respect site terms, robots.txt, and rate limits.

## Filters

- `odds_comparison_rows` — modify computed rows before render/API output.
- `odds_comparison_block_rows` — block-specific row shaping.
- `odds_comparison_rest_payload` — REST response rows.

## License

GPL-2.0-or-later (same as WordPress).
