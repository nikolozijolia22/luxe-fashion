# Images

This repository ships **without product photos or banners**. The original demo photos were third-party
material and could not be redistributed, so they were removed. The store is built to work without them.

## What you see without images

| Place | Behaviour when the image file is missing |
|-------|------------------------------------------|
| Product cards, product page, cart, checkout, wishlist, admin product list | A branded **LUXE "image coming soon"** placeholder (`assets/images/placeholder.jpg`, 800 x 1000 px) is shown. This is handled by `getProductImage()` in `includes/config.php`. |
| Home page hero slider | A dark gradient background with the banner title, text and buttons. |
| Admin, *Banners* page | A dashed box saying the image file was not found. |

Nothing breaks, the database still points to the original file names, and as soon as a file with the
expected name appears in the right folder it is used automatically.

## Where images live

| Kind | Folder | Referenced by |
|------|--------|---------------|
| Product images | `assets/images/uploads/` | `products.main_image` and the `products.images` JSON column |
| Hero banners | `assets/images/` | `banners.image` |
| Placeholder | `assets/images/placeholder.jpg` | Fallback only, **do not delete** |

Supported formats: JPG, PNG, WebP, AVIF (GIF for banners). Uploads through the admin panel are limited to 5 MB.

## Adding your own images

### Option A: through the admin panel (easiest)

1. Log in at `/admin` (see the demo accounts in the main README).
2. **Products**: edit a product, upload the main image and add gallery images in the colour rows (each row maps one colour to one or more images).
3. **Banners**: edit a banner and choose a new image under *Replace Image*.

The admin panel validates the file type, saves it under a new unique name and updates the database for you.

### Option B: drop files in with the expected names

Copy your own files into the folders above, named exactly as listed below. No SQL change is needed.

## Recommended sizes

| Image | Size | Notes |
|-------|------|-------|
| Product image | 800 x 1000 px or larger, portrait 4:5 | Same ratio as the placeholder, so cards stay aligned |
| Hero banner | 1920 x 1080 px or larger, landscape | The text sits on the left, keep the subject on the right |

## Expected files (demo data)

### Hero banners (`assets/images/`)

| Slide | Expected file | Title in the demo data |
|-------|---------------|------------------------|
| 1 | `banner-hero-1-a65e2d78.jpg` | New Season. New You. |
| 2 | `banner-hero-2-2e30fcfa.jpg` | The Jacket Edit |
| 3 | `banner-hero-4.avif` | Sneaker Drop |

### Product images (`assets/images/uploads/`)

The first file of each product is its main image, the rest form the gallery. Products with colour
variants list one set of images per colour.

| ID | Product | Files |
|----|---------|-------|
| 1 | Essential Cotton Crew Tee | `essential-cotton-crew-tee-1.avif`, `essential-cotton-crew-tee-2.avif`, `essential-cotton-crew-tee-3.avif` |
| 2 | Oversized Graphic Statement Tee | `oversized-graphic-statement-tee-1.avif`, `oversized-graphic-statement-tee-2.avif`, `oversized-graphic-statement-tee-3.avif`, `oversized-graphic-statement-tee-4.avif` |
| 3 | Luxe Rib-Knit Tank Top | `luxe-rib-knit-tank-top-1.avif`, `luxe-rib-knit-tank-top-2.avif`, `luxe-rib-knit-tank-top-3.avif`, `luxe-rib-knit-tank-top-4.avif`, `luxe-rib-knit-tank-top-5.avif` |
| 4 | Heavyweight Fleece Pullover Hoodie | `heavyweight-fleece-pullover-hoodie-1.avif`, `heavyweight-fleece-pullover-hoodie-2.avif` |
| 5 | Zip-Up Tech Fleece Hoodie | `zip-up-tech-fleece-hoodie-1.avif`, `zip-up-tech-fleece-hoodie-2.avif`, `zip-up-tech-fleece-hoodie-3.avif`, `zip-up-tech-fleece-hoodie-4.avif`, `zip-up-tech-fleece-hoodie-5.avif` |
| 6 | Cropped French Terry Hoodie | `cropped-french-terry-hoodie-1.avif`, `cropped-french-terry-hoodie-2.avif`, `cropped-french-terry-hoodie-3.avif` |
| 7 | Premium Leather Biker Jacket | `premium-leather-biker-jacket-1.avif`, `premium-leather-biker-jacket-2.avif` |
| 8 | Technical Windbreaker Jacket | `technical-windbreaker-jacket-1.avif`, `technical-windbreaker-jacket-2.avif`, `technical-windbreaker-jacket-3.avif` |
| 9 | Oversized Wool-Blend Overcoat | `oversized-wool-blend-overcoat-1.avif`, `oversized-wool-blend-overcoat-2.avif`, `oversized-wool-blend-overcoat-3.avif` |
| 10 | Slim-Fit Tailored Trousers | `slim-fit-tailored-trousers-1.avif`, `slim-fit-tailored-trousers-2.avif`, `slim-fit-tailored-trousers-3.avif` |
| 11 | Wide-Leg Linen Pants | `wide-leg-linen-pants-1.avif`, `wide-leg-linen-pants-2.avif`, `wide-leg-linen-pants-3.avif`, `wide-leg-linen-pants-4.avif` |
| 12 | Cargo Utility Pants | `cargo-utility-pants-1.avif`, `cargo-utility-pants-2.avif`, `cargo-utility-pants-3.avif`, `cargo-utility-pants-4.avif` |
| 13 | Classic Leather Low-Top Sneaker | `classic-leather-low-top-sneaker-1.avif`, `classic-leather-low-top-sneaker-2.avif` |
| 14 | Performance Running Sneaker | `performance-running-sneaker-1.avif`, `performance-running-sneaker-2.avif`, `performance-running-sneaker-3.avif` |
| 15 | High-Top Canvas Street Sneaker | `high-top-canvas-street-sneaker-1.avif`, `high-top-canvas-street-sneaker-2.avif` |
| 16 | Suede Chelsea Boot | `suede-chelsea-boot-1.avif`, `suede-chelsea-boot-2.avif` |
| 17 | Structured Leather Tote Bag | `structured-leather-tote-bag-1.avif`, `structured-leather-tote-bag-2.avif` |
| 18 | Reversible Wool Beanie | `reversible-wool-beanie-1.avif`, `reversible-wool-beanie-2.avif`, `reversible-wool-beanie-3.avif`, `reversible-wool-beanie-4.avif` |
| 19 | Woven Leather Belt | `woven-leather-belt-1.avif`, `woven-leather-belt-2.avif`, `woven-leather-belt-3.avif` |
| 20 | Polarized Aviator Sunglasses | `polarized-aviator-sunglasses-1.avif`, `polarized-aviator-sunglasses-2.avif`, `polarized-aviator-sunglasses-3.avif` |
| 22 | Sweatsuit (Blue) | `s-van-i-blue-7b71a45bf9a1.avif`, `s-van-i-blue-1f404597caa7.avif`, `s-van-i-blue-41dd74ad236a.avif` |
| 22 | Sweatsuit (Red) | `s-van-i-red-4fa406baf61f.avif`, `s-van-i-red-ecc2f73977d7.avif`, `s-van-i-red-885e53a4658e.avif` |
| 22 | Sweatsuit (Green) | `s-van-i-green-60925dcbd746.avif`, `s-van-i-green-571e971153f8.avif`, `s-van-i-green-a99bf7f9f1ec.avif` |
| 22 | Sweatsuit (Pink) | `s-van-i-pink-3f5d42ac47f0.avif`, `s-van-i-pink-5d2d06451b8d.avif`, `s-van-i-pink-70a7a8d14720.avif` |
| 25 | Girls' Black Faux Denim Trousers (Gray) | `girls-black-faux-denim-trousers-gray-134ff1bfdae0.avif`, `girls-black-faux-denim-trousers-gray-beb5f4ec5130.avif`, `girls-black-faux-denim-trousers-gray-a9ee7ad41744.avif` |
| 26 | Classic Loose Fit Wide Leg Pants (Blue) | `classic-loose-fit-wide-leg-pants-blue-f94e02054d26.avif`, `classic-loose-fit-wide-leg-pants-blue-b6fc5434e5ad.avif`, `classic-loose-fit-wide-leg-pants-blue-aeef1778be98.avif` |

In total the demo data references **82 product images** and 3 banners.

## Where to find images you may use

Only use photos you are allowed to redistribute. Free-licence sources include
[Unsplash](https://unsplash.com), [Pexels](https://pexels.com) and
[Burst by Shopify](https://burst.shopify.com). Always check the licence on each photo's page, and
prefer clothing or product shots over photos of identifiable people.

## Keeping photos out of Git

`.gitignore` excludes everything in `assets/images/` except `placeholder.jpg` and `uploads/.gitkeep`.
Photos you add locally or upload through the admin panel are therefore never committed by accident.
If you publish your own fork with licensed photos, remove those rules from `.gitignore` first.
