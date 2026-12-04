# Changelog

Theme versions from 1.1.5 on. Earlier changes are in the git history.
This file is left out of the release zip (tools/build-release-zips.sh strips `.md`).

## 1.1.5 (4 Dec 2026)

- Footer: new "Find us on" line above "Sister company", linking to Visit Kent,
  Euan's Guide and Accessible Holiday Escapes. Same type and link style as the
  sister line. Links open in a new tab and say so to screen readers. The group
  is a `nav` labelled "Find us on", and the dots between names are CSS that
  screen readers skip. To add a site (e.g. Sandcastle Retreats, Sawday's), add
  a label and URL to `$footer_listings` at the top of `footer.php`.
