INDIAN RECIPE MANAGER
Version 1.0.0

INSTALL
1. In WordPress, open Plugins > Add New Plugin > Upload Plugin.
2. Upload indian-recipe-manager.zip, install it, and activate the plugin.
3. Open Settings > Permalinks and click Save Changes once if recipe URLs show a 404.

WHAT IT ADDS
- A Recipes menu with a separate /recipes archive and individual recipe pages.
- Recipes in the main blog feed by default. This can be changed under Recipes > Settings.
- Recipe fields for ingredients, instructions, times, yield, cuisine, dietary labels, nutrition, images, gallery, video, FAQs, and editorial source URL.
- Recipe card, FAQ display, print button, share links, and a browser-based like counter.
- Recipe JSON-LD when a recipe image is available. Visible FAQs are marked up as FAQPage.
- CSV importer at Recipes > Import Recipes. Rows with the same recipe_id update the existing recipe.
- [recipe_card id="123"] and [recipe_faq id="123"] shortcodes for embedding a saved recipe in a regular post.

IMPORT THE INCLUDED RECIPES
1. Use the included sample-recipes-indian.csv, or prepare your own CSV UTF-8 file. Keep the column names and order unchanged.
2. In WordPress, open Recipes > Import Recipes and upload the CSV.
3. The included two recipes are marked draft. Review the text, measurements, ingredients, and images before publishing.

RECIPE IMAGES AND SCHEMA
The recipe data contains no dish photographs. Add a featured image to each recipe before publishing. Recipe JSON-LD is emitted only when an image is available. The importer can download an image from featured_image_url when a public image URL is supplied and the WordPress user can upload media. Confirm you have rights to use every image.

FAQ structured data is emitted for visible FAQ content. Google does not generally show FAQ rich results for food blogs. Recipe structured data does not guarantee an enhanced search result. If another plugin already adds Recipe schema, turn off this plugin's schema option at Recipes > Settings to prevent duplicates.

LIKE BUTTON
The like counter increments when a visitor clicks Like. The browser stores a local flag to disable another click on that browser. This is a lightweight counter, not a fraud-resistant voting system.

CSV FIELDS
- One recipe per row.
- Put one ingredient per line in ingredients and one step per line in instructions.
- Put one FAQ per line in faq_pairs as Question | Answer.
- Separate gallery_image_urls with |.
- Set post_status to draft, pending, or publish. The included rows use draft.
- recipe_id must stay unique and should remain stable for future CSV updates.

DATA HANDLING
The plugin stores recipe data in WordPress posts and post metadata. It does not send recipe information to an external service. source_url is stored for editorial reference and is not displayed publicly.

COMPATIBILITY
Requires WordPress 6.0+ and PHP 7.4+. The package is designed as a standalone plugin. If another plugin already provides recipe cards or Recipe schema, avoid enabling both systems for the same pages.
