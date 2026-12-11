# Indian Recipe Manager

**Recipe publishing and bulk content management for WordPress.**

![Version](https://img.shields.io/badge/version-1.0.0-blue) ![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-21759b) ![PHP](https://img.shields.io/badge/PHP-7.4%2B-777bb4)

[![Buy Me a Coffee](https://img.shields.io/badge/Buy%20Me%20a%20Coffee-FFDD00?style=for-the-badge&logo=buymeacoffee&logoColor=black)](https://buymeacoffee.com/iamskyuvraj)

Developed by **[Sourabh Singh](https://github.com/inkorithm53)**.

Indian Recipe Manager adds a dedicated recipe publishing system to WordPress. It combines structured recipe fields, front-end recipe cards, regional cuisine classification and CSV imports in a standalone plugin. It is intended for food blogs, cooking websites and recipe publishers, with sample content focused on Indian cuisine. Recipes from other cuisines can also be created.

## Screenshots

The following screenshots illustrate Indian Recipe Manager in use.

> **Display disclaimer:** The screenshots are for demonstration purposes only. The actual appearance, layout, typography, colors and visible recipe details may vary depending on your active WordPress theme, plugin settings, custom styling, device and the content or data you provide.

![Indian Recipe Manager screenshot 1](screenshots/Screenshot%202026-12-11%20212224.png)

![Indian Recipe Manager screenshot 2](screenshots/Screenshot%202026-12-11%20212154.png)

![Indian Recipe Manager screenshot 3](screenshots/Screenshot%202026-12-11%20212138.png)

![Indian Recipe Manager screenshot 4](screenshots/Screenshot%202026-12-11%20212126.png)

![Indian Recipe Manager screenshot 5](screenshots/Screenshot%202026-12-11%20212037.png)

![Indian Recipe Manager screenshot 6](screenshots/Screenshot%202026-12-11%20211420.png)

![Indian Recipe Manager screenshot 7](screenshots/Screenshot%202026-12-11%20211309.png)

## Features

- Dedicated Recipes admin menu and `/recipes/` archive.
- Optional inclusion of recipes in the main blog feed (enabled by default).
- Recipe cards with featured images, ingredients, step-by-step instructions, preparation and cooking times, servings and video links.
- Recipe fields for dietary labels, keywords, calories, protein, carbohydrates, fat, gallery URLs and editorial sources.
- Standard WordPress categories and tags, plus regional cuisine and meal type taxonomies.
- Expandable FAQ sections and Recipe / FAQPage JSON-LD on recipe pages.
- CSV import that creates or updates recipes using a stable `recipe_id`.
- Browser-based likes, WhatsApp sharing, copy-link and print controls.
- Shortcodes for embedding recipe cards and FAQs in ordinary posts.
- Settings for blog integration, likes, sharing and schema output.

## What makes it different?

The plugin uses native WordPress posts and metadata instead of creating custom database tables. It combines publishing, structured recipe data and bulk imports without requiring a separate service, AI API or bundled front-end framework. The Indian cuisine focus is a starting point rather than a restriction on what can be published.

## Requirements

- WordPress 6.0 or later
- PHP 7.4 or later (use a currently supported PHP version in production)
- A working WordPress database and theme

## Installation

1. Obtain the installable `indian-recipe-manager.zip` package from the [Releases page](https://github.com/inkorithm53/indian-recipe-manager/releases) when available.
2. In WordPress, navigate to **Plugins > Add New Plugin > Upload Plugin**.
3. Upload the ZIP, install and activate it.
4. Open **Recipes > Settings** to configure the plugin.
5. If the recipe archive returns a 404, open **Settings > Permalinks** and save changes.

## Bulk import recipes

A sample CSV file is included to demonstrate the required import format. It contains two draft recipes: Kanda Poha and Aloo Paratha. No dish photographs are included.

**[Download the sample recipe CSV](sample-recipes-indian.csv)**

Use it as a template for your own recipes and review all imported content before publishing.

1. Download the sample CSV or prepare a UTF-8 CSV using the same column headers.
2. Go to **Recipes > Import Recipes** and upload the file.
3. Review imported recipes and add appropriate images before publishing.

`recipe_id` and `post_title` are required headers. Keep each recipe ID unique and stable. Reimporting an existing ID updates its content, metadata and status; back up your content first. Ingredients and instructions use one item per line inside the CSV field. FAQ pairs use `Question | Answer`, one per line. Gallery URLs use `|` as a separator. Supported post statuses are `draft`, `pending` and `publish`.

## Shortcodes

Replace `123` with the ID of a published recipe:

```text
[recipe_card id="123"]
[recipe_faq id="123"]
```

## Technology stack

| Technology | Purpose |
|---|---|
| PHP | Recipe processing, imports, rendering and structured data |
| WordPress Plugin API | Post types, taxonomies, hooks, settings, media and AJAX |
| MySQL / MariaDB | Existing WordPress database storage |
| Vanilla JavaScript | Likes and link copying |
| HTML / CSS | Recipe cards, FAQ layout and print styling |
| JSON-LD | Schema.org structured data |
| CSV | Bulk recipe import |

## Project structure

```text
indian-recipe-manager/
  .github/FUNDING.yml
  assets/recipe.css
  assets/recipe.js
  indian-recipe-manager.php
  screenshots/
  README.md
  README.txt
  sample-recipes-indian.csv
```

## Data and privacy

Recipes are stored using the WordPress custom post type `irm_recipe`, post metadata and native taxonomies. The plugin does not require an external recipe-processing service. If a CSV contains image URLs, WordPress may fetch them from external hosts. WhatsApp sharing opens an external service when clicked. Likes use browser localStorage and a server-side count; they are not fraud-resistant.

## Current limitations and testing

- The two sample recipes are drafts and require editorial review. Images are not bundled.
- Recipe JSON-LD is generated only if a featured image or recipe image URL is available. Structured data does not guarantee search rich results. FAQ rich results are generally restricted by Google.
- Nutrition and gallery data can be stored, but the current recipe card does not render all of those fields. Nutrition schema currently outputs calories only when calories and yield are present.
- The plugin does not calculate nutrition automatically or provide recipe ratings, a bulk export or an image library.
- Shortcode rendering needs a visibility/permissions review before use with private or unpublished recipes.
- PHP and JavaScript syntax and sample CSV structure have been checked; live WordPress compatibility, import behavior, rich results and independent security testing remain unverified.

## Contributing and support

Report bugs or propose improvements through GitHub Issues. Include the WordPress and PHP versions and steps to reproduce the issue. Avoid sharing private information.

If this project is useful, you can star the repository or [support its development on Buy Me a Coffee](https://buymeacoffee.com/iamskyuvraj).

## License

A distribution license has not yet been selected. Public availability of source code is not itself an open-source license grant. This section will be updated when the developer confirms the license.
