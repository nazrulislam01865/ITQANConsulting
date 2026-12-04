# ITQAN browser icons

The default favicon and home screen icon. They are used until a favicon is uploaded in
Admin > Site settings & logo, and that page's "Restore default" brings them back.

| File | Size | Used for |
| --- | --- | --- |
| `favicon.ico` | 16, 32 and 48 px | Browser tabs (older browsers) |
| `favicon-32x32.png` | 32 x 32 | Browser tabs |
| `apple-touch-icon.png` | 180 x 180 | iPhone and iPad home screen |

## Source

These icons are made from the favicon of the live ITQAN website,
https://itqanconsulting.com/favicon.png. That file is the blue "IC" mark, 1210 x 944 px, and was
downloaded on 2026-12-04.

No new artwork was drawn. The icons were made in three steps:

1. The original's thin, lighter 6 px edge was trimmed.
2. The image was centred on a square of its own blue (rgb 56, 99, 238).
3. The square was scaled down to the sizes above.

The link tags are written by `App\Support\Favicon::links()` through
`resources/views/frontend/partials/favicon.blade.php`. The public site layout and the admin layouts
both include that partial.

`public/favicon.ico` in the web root is the file that Site Settings uploads replace. An empty file there
means "nothing uploaded".
