---
name: Helpdesk
description: Transit signage for support tickets. Each ticket is a journey with visible stops.
colors:
  sign: "#111111"
  ground: "#ffffff"
  muted: "#474747"
  panel: "#f1f2f4"
  track: "#c9c9c9"
  danger: "#a8201a"
  line-it: "#0a54c2"
  line-billing: "#0b7a4b"
  line-facilities: "#b94a00"
  line-other: "#555555"
  turn: "#ffd23f"
typography:
  page:
    fontFamily: "Overpass, ui-sans-serif, system-ui, sans-serif"
    fontSize: "2.5rem"
    fontWeight: 800
    lineHeight: 1.15
  row:
    fontFamily: "Overpass, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.25rem"
    fontWeight: 800
    lineHeight: 1.3
  body:
    fontFamily: "Overpass, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1rem"
    fontWeight: 400
    lineHeight: 1.5
  label:
    fontFamily: "Overpass, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1rem"
    fontWeight: 800
    lineHeight: 1.25
  detail:
    fontFamily: "Overpass, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.9375rem"
    fontWeight: 400
    lineHeight: 1.4
rounded:
  sm: "0.25rem"
  md: "0.375rem"
  full: "9999px"
spacing:
  field: "0.5rem"
  stack: "1rem"
  gutter: "1.25rem"
  row: "1.25rem"
  form: "1.5rem"
  section: "2rem"
  gutter-sm: "2.5rem"
  gutter-xl: "4.5rem"
components:
  button-primary:
    backgroundColor: "{colors.sign}"
    textColor: "{colors.ground}"
    typography: "{typography.label}"
    rounded: "{rounded.md}"
    padding: "0 1.5rem"
    height: "3rem"
  button-primary-hover:
    backgroundColor: "color-mix(in oklab, #111111, transparent 10%)"
  input:
    backgroundColor: "{colors.ground}"
    textColor: "{colors.sign}"
    typography: "{typography.body}"
    rounded: "{rounded.sm}"
    padding: "0 0.75rem"
    height: "2.5rem"
  header-band:
    backgroundColor: "{colors.sign}"
    textColor: "{colors.ground}"
    height: "4.5rem"
  badge-demo:
    textColor: "{colors.ground}"
    typography: "{typography.detail}"
    rounded: "{rounded.sm}"
    padding: "0.125rem 0.5rem"
  state:
    textColor: "{colors.sign}"
    typography: "{typography.row}"
  state-your-turn:
    backgroundColor: "{colors.turn}"
    textColor: "{colors.sign}"
    typography: "{typography.row}"
    rounded: "{rounded.sm}"
    padding: "0.375rem 0.875rem"
  tag-support:
    backgroundColor: "{colors.sign}"
    textColor: "{colors.ground}"
    typography: "{typography.detail}"
    rounded: "{rounded.sm}"
    padding: "0 0.375rem"
  ticket-row:
    backgroundColor: "{colors.ground}"
    textColor: "{colors.sign}"
    padding: "1.25rem 0"
  ticket-row-hover:
    backgroundColor: "{colors.panel}"
  message-requester:
    backgroundColor: "{colors.ground}"
    textColor: "{colors.sign}"
    rounded: "{rounded.md}"
    padding: "0.875rem 1.25rem"
  message-support:
    backgroundColor: "{colors.panel}"
    textColor: "{colors.sign}"
    rounded: "{rounded.md}"
    padding: "0.875rem 1.25rem"
  notice:
    backgroundColor: "{colors.ground}"
    textColor: "{colors.sign}"
    rounded: "{rounded.md}"
    padding: "0.75rem 1rem"
  pagination-item:
    textColor: "{colors.sign}"
    typography: "{typography.detail}"
    rounded: "{rounded.sm}"
    size: "2.75rem"
  pagination-item-current:
    backgroundColor: "{colors.sign}"
    textColor: "{colors.ground}"
---

# Design System: Helpdesk

## Overview

**Creative North Star: "Transit Signage"**

A ticket is a journey with visible stops. Every screen says where the ticket is and whose turn it is, the way a station sign does: a near-black band across the top, a three-colour stripe under it, a white ground, heavy rules, and thick coloured lines with circular stops. Department colours work as line colours. A reader who has never seen the product should be able to follow a line without instructions.

The system is flat, high in contrast and plain spoken. Hierarchy comes from weight, ink rules and space. Status is written in words, and the line diagram shows the same fact as a shape. The interface is light only.

It is built on the customer ticket screens (ticket list, new ticket, ticket, access refused), the agent inbox and the admin dashboard. There are no charts, so no chart styles are defined here.

**Key Characteristics:**

- Near-black header band with white type, followed by the three-colour stripe.
- One typeface, Overpass, in three weights and four content sizes.
- A department line colour on every ticket, always paired with the department name.
- A three-stop line diagram (Sent, Answered, Resolved or Closed) as the signature component.
- Yellow reserved for "it is your turn".
- Flat surfaces, 2px ink rules and borders, small corners, circular stops.

## Colors

Black ink on white, three saturated line colours for departments, and one yellow that means the reader has to act.

### Primary

- **Sign Black** (`sign`): the header band, all primary text, filled buttons, 2px rules and borders, the current stop's ring, the current page in pagination, the text caret, native control accents and text selection. It is also the component library's accent.

### Secondary

The line colours identify departments.

- **IT Line Blue** (`line-it`): IT Support. Also the focus ring on white surfaces.
- **Billing Line Green** (`line-billing`): Billing.
- **Facilities Line Orange** (`line-facilities`): Facilities.
- **Neutral Line Grey** (`line-other`): any department without its own colour. Also the dashed ring of a skipped stop and disabled pagination arrows.

### Tertiary

- **Your Turn Yellow** (`turn`): the background behind "Waiting for you", with Sign Black text.

### Neutral

- **Ground White** (`ground`): page, field and menu background; text on Sign Black and on filled line colours.
- **Muted Ink** (`muted`): secondary text such as ticket metadata, field descriptions, placeholders, timestamps and stops not yet reached.
- **Panel Grey** (`panel`): ticket row hover and support staff messages. A tint, never a border.
- **Track Grey** (`track`): the untravelled part of a line, the ring of a stop not yet reached, and the thin dividers in the ticket details list.
- **Signal Red** (`danger`): validation messages and the border of an invalid field.

### Named Rules

**The Line Colour Rule.** A line colour means a department. Set it through the department's line key so the bar, swatch and travelled track follow together. The only other uses are the header stripe, which shows all three at once, the blue focus ring, and the neutral grey uses listed above.

**The Your Turn Rule.** Yellow appears only when a ticket is waiting for the requester who is looking at it. Staff see the stored status words with no yellow. Nothing else in the interface is yellow.

**The Named Line Rule.** Colour never carries a fact alone. Print the department name beside its colour, keep a legend where rows are listed, and write status in words.

## Typography

**Display Font:** Overpass (with ui-sans-serif, system-ui, sans-serif)
**Body Font:** Overpass, the same family

**Character:** A signage sans in one family. Regular text reads quietly and the 800 weight does the work of signs: headings, states, actions and names. Weights 400, 600 and 800 are loaded.

### Hierarchy

- **Page** (800, 2.5rem, 1.15): the one page title, at the same size on phones and desktop. Headings balance their lines.
- **Row** (800, 1.25rem, 1.3): ticket subjects in lists, ticket state, section headings.
- **Body** (400, 1rem, 1.5): messages, explanations, navigation. Measures are capped between 45ch and 70ch.
- **Label** (800, 1rem, 1.25): field labels and button text.
- **Detail** (400, 0.9375rem, 1.4): metadata, timestamps, stop names, field descriptions and errors, legend, header utilities. 600 for header utilities and tags.

The wordmark is the one extra size: 800 at 1.5rem, 1.875rem from 64rem wide. Ticket numbers and metadata use tabular numerals.

### Named Rules

**The Four Sizes Rule.** Content uses page, row, body and detail. A new need is met with weight or space before a new size.

**The Three Weights Rule.** 400 for reading, 600 for links and utilities, 800 for anything that names a place, a state or an action.

## Layout

One centred page container, at most 90rem wide, with side padding of 1.25rem, 2.5rem from 40rem wide, and 4.5rem from 80rem wide. The header band and the content share it, so the wordmark and the page title align.

The header band is 4.5rem tall (5.5rem from 64rem) with the wordmark and main navigation at the start and utilities at the end. The stripe below it is 0.625rem tall and full bleed. Content starts 2rem below the stripe (2.25rem from 64rem).

Screens read top to bottom: back link where there is a parent, page title with its action or state at the far end, then content. Lists are full-width rows separated by ink rules, not boxed cards. Two-column screens appear from 64rem:

- **Ticket list row:** department bar (0.625rem), subject and metadata (16rem or more), line diagram (up to 32.5rem), state (14.5rem), with 1.75rem gaps and centred vertically.
- **Ticket:** conversation fills the width beside a 20rem details column, 4rem apart, under a full-width line diagram and an ink rule.
- **Form:** a column up to 40rem beside a supporting explanation, 5rem apart.

Below 64rem, columns stack. In a row the bar (0.5rem) runs down the left and the diagram and state sit under the subject. On the ticket screen the details move above the conversation, in two columns and then three from 40rem. Below 48rem the source code link moves into the user menu. Below 40rem the user name becomes an initials circle and the demo badge moves under the stripe. Titles and message text wrap long unbroken strings.

Spacing rhythm: 0.5rem inside a field, 1rem between messages, 1.25rem above and below a row, 1.5rem between form fields, 2rem to 2.5rem between sections. Standalone text links and the user menu button are at least 2.75rem tall.

## Elevation & Depth

The system is flat. Depth comes from the black band against white, ink borders and the grey panel tint. Fields, buttons, menus, toasts and pagination have their component-library shadows removed; an open menu or toast is separated from the page by a 2px ink border. The single box shadow in the system is a 3px ring in the row's surface colour around the current stop, which cuts it clear of the track.

### Named Rules

**The Flat Sign Rule.** No drop shadows, gradients or blur. Separate things with an ink rule, an ink border, a panel tint or space.

## Shapes

Squared and sturdy, with two kinds of roundness: small corners on things you read or press, and full circles for stops.

- **Small corner** (0.25rem): fields, tags, the your turn block, the demo badge, pagination items.
- **Medium corner** (0.375rem): buttons, messages, notices, menus, toasts, the pagination frame.
- **Circle:** stops on a line and the initials mark.
- **Square:** the stripe, department bars, legend swatches, ticket rows.

Strokes: 2px Sign Black for row rules, section rules, field borders, message and notice borders and menus. 1px Track Grey for the dividers in the details list. Lines are 0.375rem thick with 1.5rem stops, or 0.5rem with 2rem stops in the large size. A dashed ring marks a skipped stop.

### Named Rules

**The Ink Edge Rule.** An edge that matters is 2px Sign Black. Thin grey is only for dividing items inside one list.

## Components

Components are blunt and legible. Free Flux controls are restyled to this system, not replaced. Icons come from the library's line set and sit beside words.

### Buttons

- **Shape:** medium corner, 3rem tall on ticket screens, 1.5rem side padding.
- **Primary:** Sign Black fill, white 800 text, usually with a trailing right arrow.
- **Hover / Focus:** the fill lightens by 10 percent on hover; the global focus ring applies. Disabled buttons, including while a form is sending, drop to half opacity.
- **Secondary actions:** underlined 600 text links (Cancel, back links with a left arrow). A bordered or ghost button style is not yet defined.

### Tags and State

- **State:** plain row-size 800 words. The requester's "Waiting for you" gets the yellow block.
- **Support tag:** a small black block with white 600 detail text beside a staff author's name.
- **Demo badge:** 2px outline, white on the band and ink on white.
- **Priority:** written as text in the metadata, with no colour or chip.

### Cards / Containers

- **Messages:** the requester's are white with a 2px ink border; support's are Panel Grey with no border. Both carry author, timestamp, then text that keeps its line breaks.
- **Notice:** a 2px ink box with an icon, a bold first phrase and one sentence, announced as a status.
- **Details list:** muted term above an 800 value, thin grey divider under each pair.
- **Empty and closed states:** open content under an ink rule, with a bold statement, a plain explanation and the next action.

### Inputs / Fields

- **Style:** white, 2px ink border, small corner, no shadow, 1rem ink text, 2.5rem tall for single-line controls. Label in 800, muted description between label and control.
- **Select:** a native select grouped by department, with ink chevrons.
- **Focus:** 3px IT Line Blue outline, 2px outside the field.
- **Error:** Signal Red border, with an icon and a short red message under the field.

### Navigation

- **Header band:** Sign Black, wordmark in white 800, one main link per role in regular weight. The current section has a 4px white underline offset below the text.
- **Utilities:** underlined source code link, demo badge, and a user menu button (600 detail with a chevron).
- **Menu:** white, 2px ink border, medium corner, ink icons.
- **Pagination:** a 2px ink frame of 2.75rem items; the current page is filled black. No rule above it.
- **Focus:** the 3px ring is white on the band and blue on white, including menus opened from the band.
- **Skip link:** hidden until focused, then a white box with an ink border.

### Segmented Choice

A 2px ink frame holding a few buttons of semibold text, the chosen one filled black. Used for inbox views and date range presets; it wraps on narrow screens.

### Inbox Row

A compact row between ink rules: department bar, subject link with number, department, category and requester, then priority, handler, a status select and reply timing. Columns share one template with their headings from 64rem; below that the row stacks and the headings go. High and urgent priority, and an overdue reply, are 800 text. Only the subject is a link, because the row also holds a control.

### Figure Row

One dashboard figure between ink rules: name in row size, the tickets behind it in muted detail, and the value in page size at the far end (underneath on phones). A figure with nothing to average says so in words. No cards or charts.

### Ticket Row

The whole row is one link. A vertical department bar leads it, followed by the subject and metadata (the handler always on its own line), the line diagram and the state with at most one short muted next-step note. Hover tints the row Panel Grey. Keyboard focus draws the 3px blue ring inside the row. A 2px ink rule closes each row.

### Department Legend

A wrapping row of short colour bars, each followed by the department name, above a list. A single swatch of the same form precedes the department in the details list.

### Line Diagram

The signature component: three equal columns, each a circular stop with its name beneath, joined by a thick track.

- **Done:** stop and the segment leading to it filled in the department line colour; name in ink.
- **Current:** white stop with an ink ring. When it is the reply stop, the name turns 800 ink and states the due time ("Reply by 3:40 PM") or lateness ("Running late" for the requester, "Reply overdue" for staff).
- **Ahead:** white stop with a grey ring; muted name.
- **Skipped:** dashed grey ring and "No reply", with a grey segment leading in.
- **Sizes:** standard in rows, large on the ticket screen.
- **Motion:** a travelled segment draws from the left over 450ms with a sharp ease-out, and stop colours change over 300ms. On a ticket just sent, the next stop scales up into place. Reduced motion turns the stop and segment transitions off.
- **Access:** an ordered list whose stops also state done, next, skipped or not reached to screen readers.

### Stop Guide

The vertical form of the line for explaining the stops before they are travelled: ink-ringed circles on a grey track, each with an 800 name and a muted sentence.

## Do's and Don'ts

### Do:

- **Do** open a screen with the black band and put the stripe directly under it.
- **Do** say where a ticket is and whose turn it is, in words, near the top of whatever shows it.
- **Do** colour department things through the line key, with the department name beside the colour.
- **Do** separate list items with 2px ink rules on the white ground.
- **Do** keep a visible 3px focus ring: blue on white, white on black.
- **Do** keep text at WCAG 2.2 AA contrast and honor reduced motion.

### Don't:

- **Don't** use yellow for anything except the requester's turn.
- **Don't** use a line colour for priority, status, success or decoration.
- **Don't** give each status its own coloured pill; state is 800 text.
- **Don't** add drop shadows, gradients or blur.
- **Don't** add an app sidebar; main navigation lives in the header band.
- **Don't** add dark mode styles; the interface is light only.
- **Don't** introduce a second typeface, or sizes beyond the four content sizes and the wordmark.
