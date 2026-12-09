# Changelog

Theme versions from 1.1.5 on. Earlier changes are in the git history.
This file is left out of the release zip (tools/build-release-zips.sh strips `.md`).

## 1.1.13 (9 Dec 2026)

- **SEO checks now read the page text.** SEO → each page's screen reads the
  published page and checks: words to read (warns under 300), keyphrase in
  the opening paragraph, a subheading that uses it, how many sentences use it
  (aim 2–4), and a photo-description hint. Long keyphrases may miss a third
  of their words, so nothing gets stuffed in. The all-pages table uses a
  reading cached daily and after each save, so it never stalls.
- **Opening paragraphs and subheadings** (migration v135) now use the phrase
  each page's title aims at: Home, The Property, Accessibility, Who it's for,
  Optional care, Funding, FAQ, Whitstable guide, How it works, Pricing and
  Our story. Only wording the theme shipped is replaced.
- **Street and postcode in the schema:** LodgingBusiness shows Russell Drive,
  Whitstable, CT5 2RQ (house number still private), matching Tourism for All.
  Editable in SEO → Site-wide; also in llms.txt.
- **Defaults match the live site.** Fresh installs and empty fields now get
  the SEO titles, descriptions and keyphrases set in wp-admin, the share
  image picked for each page, and the FAQ and Our story headings. Blog post
  default titles no longer run the site name on ("…KentRestwell Retreats"),
  and the Funding page's defaults now apply under its real slug.
- **Guides aimed at what people type** (migration v136): the days-out guide
  now aims at "accessible days out kent", the Care Act guide at "do social
  services pay for holidays", the CHC guide at "does the nhs pay for respite
  care". New guide: "Holiday grants for carers" (Revitalise, the Respite
  Association, the council, Turn2us; checked 9 Dec 2026), linked from the
  carers' respite guide; its share photo is set by v137. Each guide is only
  replaced if its text is still exactly what the theme shipped.
- Blog page default title: "Accessible holiday guides from Restwell Retreats".

## 1.1.12 (9 Dec 2026)

- **Page titles aimed at real searches** (migration v133). Each main page
  now aims at a phrase people type, proved by Google suggestions and search
  volumes in December, and no two pages share one:
  - Home: "disabled holiday cottages by the sea". New H1: "Disabled holiday
    cottage by the sea in Whitstable".
  - The Property: "holiday cottage with disabled access". New H1: "A ground
    floor holiday cottage with disabled access".
  - Accessibility: title adds the hoists and the hospital-style bed.
  - Who it's for: "holidays for disabled adults" (was "respite holidays in
    kent", which Google reads as care homes).
  - Optional care: "disabled holidays with carers provided". New H1.
  - Funding: "grants for disabled holidays".
  The migration only replaces wording the theme shipped, never an edit
  made in wp-admin.
- **Business schema:** check-in 3pm, check-out 11am, dogs allowed, and a
  link to the Google Business Profile (hasMap and sameAs).
- **Date and author archives** (such as /2026/) are now noindex, like the
  category archives.
- **Blog author tags** show the byline name, never the wp-admin login name.
- **Pricing:** peak periods that have ended drop off the list by themselves.
- **https:** http visits are redirected to https in PHP as a fallback. The
  host's Force HTTPS setting is still needed for cached pages.
- **llms.txt** refreshed: page links, dogs, check-in times, carers wording.
- **Ahrefs Web Analytics** (cookieless) loads on every page. The key is in
  SEO → Site-wide; clear it to switch it off.
- **Privacy policy** (migration v134, version 9 December 2026) names Ahrefs:
  cookieless, runs without the banner, IP used for town and visitor counts
  then discarded, data stored in the US. A stored policy is edited in place,
  so changes made in wp-admin are kept.

## 1.1.11 (7 Dec 2026)

- Post-stay email: links to Euan's Guide as well as Google and Facebook,
  for guests who want to describe the access.
- The "Send post-stay email" button now shows on Booked enquiries as well
  as Closed ones, so a review can be asked for without closing the booking.
  The confirm box says to send it only once the guest has stayed.
- **Guest emails, spam score.** A mail-tester check scored the enquiry
  email 4.2/10. The hidden inbox-preview text in every site email is gone
  (spam filters count invisible text against a message, -2.5).
- **Plainer words.** The "We've got your enquiry" and post-stay emails are
  rewritten in short, everyday sentences. Gone: "There's no such thing as
  a silly question", "one conversation rather than two", "Rest Easy, Stay
  Well." The urgent note loses its coloured left edge.
- **Faster hero photos.** LiteSpeed Cache was lazy-loading the hero photo
  on every page, so the largest thing on the first screen waited for a
  script. Hero images now carry data-no-lazy="1", and the theme tells
  LiteSpeed to skip the hero class.

## 1.1.10 (7 Dec 2026)

- **Media Library gets the full set.** The media zip now also adds the
  logos and partner marks to Media → Library, plus 20 photos and 4 videos
  from the photo list that no page uses (kept in
  `assets/images/library-extras/`). Still one of each, however often the
  zip is uploaded.
- **Titles, captions and descriptions.** Library items now get these from
  `media-metadata.csv` as well as alt text. Only empty fields are filled,
  plus a title that is still the file name. Migration v132 fills the items
  already in the library, so no re-upload is needed for those.
- The filler sentence "Useful for Restwell accessible holiday information"
  is gone from the descriptions.

## 1.1.9 (7 Dec 2026)

- **Media Import puts photos in the Media Library.** Uploading the media
  zip (Media → Restwell Media Import) now adds each photo to Media →
  Library, where the live site already loads its photos from. A photo
  whose name is already in the library is left alone, so uploading the zip
  again makes no duplicates. The zip's width variants (name-480w.webp and
  so on) are left out, because WordPress makes its own sizes. Logos,
  partner marks and the alt-text list still go into the theme folder,
  where emails and the access statement load them by name. A long import
  stops after about 20 seconds and says how many photos are left; upload
  the same zip again to carry on.

## 1.1.8 (7 Dec 2026)

- **Carer wording.** Home, the FAQ, Who It's For, Optional care and two
  guides no longer promise the second bedroom to a carer: a carer "can stay
  as one of the five guests". Migration v131 applies it to live content,
  keeping wp-admin edits.
- Home heading is now "Accessible holiday cottage in Whitstable, Kent", and
  the hoist fact reads "covering the whole bedroom". The FAQ's hoist answer
  links to the hoist guide (v131).
- Schema: the organisation's description no longer copies the "from Homely
  Housing" tagline.
- **Enquiry form fix.** The page cache keeps the enquiry, pricing and FAQ
  pages for a week, but the hidden security code in their forms only lasts
  about a day. A visitor on a cached page got "Security check failed" and
  the enquiry was lost. Signed-out visitors are now let through; the
  honeypot, timing and rate-limit checks still stop bots.
- **Update fix.** Two visits landing at the same moment after a theme
  upload could both run the same content update. On the test site that
  published the hoist guide twice, giving the page two main headings and
  two sitemap entries. Only one visit at a time now runs updates.
- The Property: new "Dogs" tab in the room-by-room tour, headed
  "Dog-friendly, with an enclosed garden", for dog-friendly Kent searches.
  No charge for dogs, risk assessment on booking, assistance dogs on the
  same terms. Editable in wp-admin (Dogs heading and body). The one-line dog
  mention left the "Outside" tab.
- Train travel guide: one line recommending Abacus Cars for accessible
  taxis, under getting from the station (a five-question checklist was cut
  before release as off-topic).
- The Property care section: "Plenty of guests bring their own carer" no
  longer adds "and the second bedroom is there for them" (it isn't kept for
  a carer, and with five guests there may be no spare bed).
- Migration v127 applies all three to live content, keeping wp-admin edits.
- New guide: "Holiday cottages with a hoist: what to check before you
  book" (ceiling or mobile hoist, track coverage, weight limits, slings,
  LOLER checks, questions to ask). The packing list's sling line links to
  it. Migrations v128 (publish and link) and v129 (share photo).
- Photo alt text: 17 photos that printed an empty alt now describe the
  photo. Alt text set in Media → Library wins, then
  `assets/images/media-metadata.csv`, then the theme's own list. The CSV
  moved into the theme and ships in both release zips; uploading the media
  zip, and migration v130, fill Media Library photos that have no alt text
  and keep any set in wp-admin. Team photos keep an empty alt because the
  name is in the caption beside them.
- Schema: guides with no featured image give Google their share photo, and
  the business entry falls back to the bungalow's photos. The hoist feature
  now reads "covering the whole accessible bedroom".

## 1.1.7 (7 Dec 2026)

- Home: stopped the hero text jumping on slow connections. Real-visitor
  layout shift (CLS) was 0.10 on desktop, and a throttled live run put Home
  at 0.104, almost all of it one jump of the hero text; every other page was
  under 0.012. Two causes: Chrome drew the hero before the rest of it and the
  at-a-glance strip had downloaded, and the hero's foot padding came from
  `.hero:has(+ .facts-strip)`, which only matches once the strip exists.
  The hero now carries `.hero--glance` in the HTML, and Home's head asks
  Chrome to wait for `#at-a-glance` before first paint
  (`<link rel="expect" blocking="render">`, inc/performance.php; other
  browsers ignore it). With the HTML stalled mid-hero, Home went from 0.059
  to 0.0004 on 9410.
- Critical CSS rebuilt.

## 1.1.6 (7 Dec 2026)

- In-text links to five guides Search Console showed with no referring page:
  access statement, quieter times, travel insurance, packing list and Blue
  Badge parking. Five sit on pages (Accessibility x3, Pricing, Who it's for,
  Whitstable guide) and are drawn by the templates; Accessibility's two
  "around town" links use `restwell_link_phrases()` and drop quietly if the
  phrase is reworded in wp-admin. Nine sit in posts: the seed files carry them
  and migration v126 adds them to live posts that still hold the old sentence.
- Single posts: the related block is now "You might also find useful". Same
  category first, topped up with the most recent posts, never a noindex post.
- Category archives are `noindex, follow` and no longer in the sitemap.
- functions.php: removed a stray blank line at the end (phpcs).

## 1.1.5 (4 Dec 2026)

- Footer: new "Find us on" line above "Sister company", linking to Visit Kent,
  Euan's Guide and Accessible Holiday Escapes. Same type and link style as the
  sister line. Links open in a new tab and say so to screen readers. The group
  is a `nav` labelled "Find us on", and the dots between names are CSS that
  screen readers skip. To add a site (e.g. Sandcastle Retreats, Sawday's), add
  a label and URL to `$footer_listings` at the top of `footer.php`.
