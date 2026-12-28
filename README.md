# survos/citeproc

A spec-first [CSL](https://citationstyles.org/) processor for PHP 8.4+. It renders CSL-JSON items in any CSL style and outputs HTML that matches citeproc-js.

- **Targets CSL 1.0.2** (the current release). The official [test suite](https://github.com/citation-style-language/test-suite) is the acceptance criterion.
- **CSL 1.1 draft, where it is defined.** Items may use EDTF date strings and `{start, end}` date ranges, and `and="none"` is accepted. Draft followed: `citation-style-language/schema` branch `v1.1` at its 2022-06-20 head.
- **Typed model.** Styles and locales are read by [survos/xml-mapper](https://github.com/survos/xml-mapper) into PHP 8.4 classes, mapped with attributes (`#[Element('text')]`, `#[Attr]`, `#[Children]`). Child order carries meaning in CSL, so elements that can interleave share one `#[Children]` property.
- **Framework-free.** A Symfony bundle can wrap it.

```sh
composer require survos/citeproc citation-style-language/styles
```

```php
use Survos\CiteProc\CiteProc;

$cp = new CiteProc(file_get_contents('vendor/citation-style-language/styles/apa.csl'));
echo $cp->bibliography($items);                                // <div class="csl-bib-body">…
echo $cp->citation([['id' => 'turing', 'locator' => '233']], $items); // (Turing, 1937, p. 233)
```

## Status

```
composer fetch-test-suite   # clones the official test suite into var/
composer spec               # pass counts per category (bin/spec-report --failures for the list)
composer test               # unit tests + every fixture in tests/Spec/passing.txt (the ratchet)
```

633 of the 802 runnable test-suite fixtures pass (78.9%), on PHP 8.4 and 8.6. 43 more are skipped because they need harness features not built yet (CITATIONS, BIBENTRIES, ABBREVIATIONS).

Disambiguation (more names, given names, `disambiguate` conditions, year suffixes) compares all the items you pass, so give `citation()` and `bibliography()` the same full `$items` list. Otherwise their 2020a/2020b suffixes can disagree.

Not yet implemented:
- cite collapsing and grouping ("Smith 2000a, 2000b")
- subsequent-author-substitute
- the CITATIONS (note number) harness

## Layout

| Path | What |
|---|---|
| `src/Style` | style model and `StyleParser`: Style, Macro, Citation, Bibliography, Layout, Sort, Formatting, NameOptions, `Node/*`, `Enum/*` |
| `src/Locale` | Locale, Term, LocaleChain (CSL locale fallback, ordinals), LocaleRepository (citation-style-language/locales) |
| `src/Data` | CSL-JSON Item, Name (particle parsing), DateValue (date-parts, raw, EDTF) |
| `src/Render` | Renderer, NamesRenderer, DateRenderer, Disambiguator, Sorter, Out tree, HtmlFormatter, Punctuation, TextCaser |
