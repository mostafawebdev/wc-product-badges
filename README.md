# Product badges for WooCommerce

Badges on a shop page are usually three lines of code in a theme: an "on sale" flag, a hardcoded "New" for anything published this month, and a promise to come back and add the stock one later. Then the shop grows, the rules differ per category, and the theme file becomes the place where merchandising decisions go to die.

This plugin moves that into rules you can edit without a deploy: new arrivals, low stock, bestsellers, and anything you want to say by hand, each with the conditions that earn it, a placement, and a priority. Every rule can be tested against a real product before it goes live.

![Badges in the shop loop](docs/screenshots/01-shop.png)

## What it does

- **Four rule types:** *new arrival* (published within N days), *low stock* (stock at or below a threshold, only for products that manage stock), *bestseller* (total sales at or above a threshold), and *custom* (a label you write, matched by the conditions you set).
- **Conditions that stack on any type:** product category, tag, sale state, and a price range. A "bestseller" can be limited to one category; a "save 25%" badge can be limited to products that are actually on sale.
- **Placement per rule:** the shop loop, the product page, or both; above the title or under it. The badges use WooCommerce's own hooks, so a theme that removes those hooks takes the badges with it instead of leaving them stranded.
- **Priority and a limit.** Rules are evaluated in priority order, and the shop shows at most N badges per product (1-5, default 2), so a product that qualifies for everything does not turn into a wall of labels.
- **Labels with placeholders:** `{stock}`, `{sales}`, `{price}`. A product can also carry its own badge text in the `_pbadge_text` meta, which is the case that should not need a rule per product.
- **A rule tester.** Type a product ID and every rule is evaluated against it with the reason it did or did not match, plus a preview of the badges the shop would show. It runs the same function the shop page runs, so the answer is the real answer.
- **A shortcode** for anywhere the hooks do not reach: `[pbadge_badges id="123"]`.

![A product page with a low-stock badge](docs/screenshots/02-product.png)

![The rules screen](docs/screenshots/03-rules.png)

![The rule tester](docs/screenshots/04-tester.png)

## Stack

| Layer | Choice |
| --- | --- |
| Platform | WordPress 7.1.5 + WooCommerce 10.x, tested on a clean install |
| PHP | 8.1+ (7.4 floor in the plugin header) |
| Storage | One option, `pbadge_rules` |
| Admin | Server-rendered screens, `admin-post.php` handlers, no build step |
| Front end | Two hooks per context, one stylesheet |
| Tests | `tests/test-pbadges.php`, run inside a real WooCommerce install |

## Install

Copy the folder into `wp-content/plugins/wc-product-badges` and activate it. The screen is under **WooCommerce → Product badges**.

```bash
git clone <this-repo> wp-content/plugins/wc-product-badges
wp plugin activate wc-product-badges
```

The plugin refuses to load its classes without WooCommerce, and says so in an admin notice instead of fataling.

## Tests

The tests run inside a real WordPress + WooCommerce install, so the products, the categories and the hooks are the real ones:

```bash
wp eval-file tests/test-pbadges.php
```

36 checks: each rule type against a product that should match and one that should not, the stock and sale conditions, the category and price conditions, a disabled rule, priority ordering, the per-product limit and its clamp, placement filtering, the markup (including escaping), the product-level label override, the hook registrations, and the shortcode.

Two of them are worth naming. `a product without stock management does not match` is the difference between a low-stock badge that works and one that shows "Only 0 left" on every made-to-order item. And `badges are capped by the display setting` is the rule that keeps a bestseller that is also new and also nearly gone from showing three badges in a two-badge shop.

Last run on a clean WordPress 7.1.5 + WooCommerce install: **36 checks, 0 failed**.

## Layout

```
wc-product-badges.php              plugin header, WooCommerce check, boot
includes/class-pbadge-rules.php    the store, the conditions, the evaluation
includes/class-pbadge-render.php   hooks, markup, shortcode
includes/class-pbadge-admin.php    screens, handlers
views/rules.php                    the rules table
views/rule-form.php                add or edit a rule
views/tester.php                   per-product verdicts and a preview
assets/badges.css                  the badges themselves, front end and admin
assets/admin.css                   the admin screens
tests/test-pbadges.php             the suite
```

## Decisions worth reading about

**One evaluation function, used twice.** The tester and the shop page call `Pbadge_Rules::evaluate()`. The alternative, a tester that reimplements the conditions to explain them, drifts from the real code within a release. The reason string is built inside `evaluate()` for the same reason.

**Verdicts carry a reason.** Every non-match returns a sentence: "Published 46 days ago, older than 30", "Stock is not managed for this product", "31 sales, below the threshold of 90". That sentence is what makes the tester useful and what makes a support question answerable.

**Stock is checked, not assumed.** A low-stock rule skips products that do not manage stock, and skips negative stock (backorders). Without those two guards the badge is a lie on exactly the products a shop cannot afford to lie about.

**The label is a template, not a format.** `{stock}` is replaced at render time, so "Only {stock} left" stays correct as stock changes, and a rule does not need re-saving. A product's own `_pbadge_text` wins over the rule label, which covers the one-off case without a rule per product.

**Escaped on output, sanitised on input.** Labels go through `sanitize_text_field()` when saved (tags removed) and `esc_html()` when rendered. The test pins both: a label of `Café & "co" <b>now</b>` is stored as `Café & "co" now` and printed with `&amp;` and `&quot;`.

**Placement by priority, not by a second hook.** `before_title` and `after_title` are the same two hooks at different priorities (3 and 6 on the product page, 8 on both loop hooks). A rule picks a side; the plugin does not add hooks a theme does not know about.

**The enumerated fields resolve before they are tested.** The first version of `sanitize()` used the shorthand `in_array( $input['placement'] ?? 'both', ... ) ? $input['placement'] : 'both'`, which tests the fallback but stores the unset key: `null`. Rules created without an explicit placement then matched nothing, and the tests caught it because they saved rules the way the form does. The fix is two lines and a comment, and it is in the README because the same shorthand is everywhere in WordPress code.

## Notes and limits

- Rules are stored in one option and read on every product render. That is fine for a few dozen rules; a shop with hundreds would want a transient or a table.
- Badge output is plain markup with no JavaScript. It is positioned by the theme's product grid, so a heavily customised loop template may need a small CSS adjustment.
- Sale badges sit next to WooCommerce's own sale flash unless the theme has removed it. Both are shown in the shop screenshot on purpose.
- Screenshots are from a local install with six fictional products and generated placeholder images. No client content, no real data.

## License

MIT. See [LICENSE](LICENSE).
