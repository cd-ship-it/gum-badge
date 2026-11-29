# GUM name badge generator

Puts a first and last name on the "here to Serve" badge and saves a PDF.

- Page: US Letter, landscape (11 x 8.5 in)
- Badge artwork: 7.5 x 6 in, centered on the page
- Two badges side by side, same name on both (matches output_sample.pdf)
- Name: white, Gotham Rounded Medium 53 pt, first name on line 1, last name on line 2, optional nickname on line 3
- Long names shrink to fit the badge width

## Setup

You need PHP 7.4+ with the gd extension, plus Composer.

```
composer install
```

## Font

Gotham Rounded is a licensed font, so it isn't in this repo. After cloning, copy `GothamRounded-Medium.ttf` into `fonts/`. Without it, the script falls back to Varela Round.

The script uses `fonts/GothamRounded-Medium.ttf` (Gotham Rounded Medium with TrueType outlines). It picks the first `fonts/Gotham*Medium*.ttf` that TCPDF can read. If none works, it falls back to Varela Round, which is free.

TCPDF can't embed OpenType/CFF fonts. Those start with `OTTO`, and some carry a `.ttf` name, like `GothamRoundedMedium_21022.ttf`. The script skips them and prints a note. `GothamRounded-Medium.ttf` was converted from that file with fontTools, so it works.

Chinese works too, both Traditional and Simplified. If the main font can't draw a line, the script switches that line to Noto Sans TC Medium (Traditional). If that doesn't cover it either, it uses Noto Sans SC Medium (Simplified). Every Chinese line on a badge shares one font so the badge looks consistent. English lines stay in Gotham. Both Noto fonts are free (SIL Open Font License, see `fonts/OFL-NotoSans.txt`). They were cut from Google's variable fonts to the Medium weight.

Want a different font? Use `--font=/path/to/font.ttf` or set the `BADGE_FONT` environment variable.

The first run converts the font into `fonts/cache/`. That folder must be writable by PHP. If you swap fonts, delete `fonts/cache/` so it rebuilds.

## Web app

`index.php` is a form with three fields: First, Last and an optional 3rd line. Press Download PDF and the browser downloads the badge.

Start it from this folder:

```
php -S localhost:8000
```

Then open http://localhost:8000. With MAMP, put the folder in MAMP's htdocs (or point the document root here) and open it in the browser.

## Use it

Command line:

```
php badge.php "Jane" "Doe"                        # saves badge-Jane-Doe.pdf
php badge.php "Joe" "Doe" "Peggy"                 # adds a nickname as a 3rd line
php badge.php "Jane" "Doe" --out=out/jane.pdf     # pick the output file
php badge.php "Jane" "Doe" --size=53 --font=/path/GothamRounded-Medium.ttf
```

Web server:

```
badge.php?first=Jane&last=Doe              # opens the PDF in the browser
badge.php?first=Joe&last=Doe&nick=Peggy    # with a nickname
badge.php?first=Jane&last=Doe&download=1   # downloads it
```

## Files

- `index.php` is the web form. It sends the fields to `badge.php`.
- `badge.php` is the script. Settings live in the `$config` array at the top: template path, font, size, color, and name position.
- `assets/badge-template.png` is the badge artwork with the placeholder name removed (2250 x 1800 px, 300 dpi).
- `fonts/VarelaRound-Regular.ttf` is the free fallback font (SIL Open Font License).
- `fonts/NotoSansTC-Medium.ttf` and `fonts/NotoSansSC-Medium.ttf` are the Chinese fonts.

## Adjusting the layout

The name baselines sit 3.167 in and 4.003 in below the top of the artwork. Those numbers come from the sample PDF. The optional nickname sits at 4.84 in, keeping the same line spacing. Change `baseline_first`, `baseline_last` and `baseline_nick` in `$config` to move the name up or down. `x_offset` (-0.07 in) shifts the name a little left, the same way the sample does.
