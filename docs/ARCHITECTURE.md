# Architecture & class map

## Bootstrap

| Piece | Role |
| --- | --- |
| `odds-comparison-plugin.php` | Constants, PSR-4–style autoloader for `OddsComparison\*`, activation hook with default options. |
| `includes/Plugin.php` | Singleton; wires `init` (settings + block) and `rest_api_init` (REST). |

## Admin

| Class | Role |
| --- | --- |
| `OddsComparison\Admin\SettingsPage` | `add_menu_page`, `register_setting`, fields for enabled bookmakers, markets, cache TTL, affiliate URLs. |

## Domain: bookmakers

| Piece | Role |
| --- | --- |
| `BookmakerInterface` | Contract: `get_id()`, `get_label()`, `fetch_decimal_odds( $market, $event_key )`. |
| `BaseBookmaker` | Shared `remote_get()` wrapper for `wp_remote_get()` and `scrape_decimal_odds()` helper for scraping. |
| `Bet365`, `Betfair`, … | Concrete sources (demo logic today; replace with API/scrape). |
| `BookmakerFactory` | Maps slug → class; `create()`, `create_many()`. |

## Domain: odds

| Class | Role |
| --- | --- |
| `OddsConverter` | `fractional_to_decimal`, `decimal_to_fractional`, `decimal_to_american`, `american_to_decimal`. |
| `OddsService` | Reads options, resolves enabled IDs, builds rows, transient cache key per market/event/bookmakers, `format_display()` + best-odds flag. |

## Scraping (live odds)

| Class | Role |
| --- | --- |
| `OddsComparison\Scraping\HtmlScraper` | `wp_remote_get()` HTML fetch + DOMXPath extraction by XPath. |

## Presentation

| Class | Role |
| --- | --- |
| `OddsComparison\Block\BlockRegistrar` | `register_block_type_from_metadata` on `build/odds-comparison/block.json` + `render_callback` table markup. |
| `OddsComparison\REST\OddsRestController` | Public `GET /odds-comparison/v1/odds` and `GET /odds-comparison/v1/bookmakers`. |

## Block (JavaScript)

| Path | Role |
| --- | --- |
| `src/index.js` | Entry for `@wordpress/scripts`. |
| `src/odds-comparison/*` | `registerBlockType`, `Edit` + `ServerSideRender`, `save` (null), styles, optional `view.js` fetch. |

## Build output

`npm run build` emits `build/odds-comparison/` (scripts, styles, copied `block.json`). The PHP loader points at that folder.
