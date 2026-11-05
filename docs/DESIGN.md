# Design: Scotland Tours

Light, restrained luxury at the Blacklane / Gleneagles / Aman bar. Photography carries the page; type and colour stay quiet.

## Colour (Restrained: tinted neutrals + one action colour)
| Token | Value | Use |
|---|---|---|
| ground | #F4F5F3 | Page background ("haar white") |
| paper | #FFFFFF | Header, booking panel, tours band, close |
| ink | #16212A | Text, footer ground |
| ink-soft | #4A5660 | Secondary text |
| stone | #D9DCD8 | Hairlines, input borders |
| mist | #E9EBE8 | Image frame fill |
| pine | #1E4A3B | Primary buttons, reviews band, focus |
| pine-deep | #163A2E | Button hover |
| slot | #8A6B2E | Placeholder marks only (remove when real content lands) |

## Type
- Display: Castoro (headings, routes, review quotes), weight 400, tracking -0.01em, balanced.
- Text/UI: Hanken Grotesk 400/500/600.
- Scale: 1 / 1.125 / 1.5 / 2.125 / clamp(2.5, 5.4vw, 4.5) rem.

## Components
- Buttons: 4px radius; solid pine primary, outlined ink ghost.
- Booking panel: white, one soft offset shadow, tabbed (Airport transfer / Point to point / By the hour / Day tour), docked over the hero's bottom edge.
- Journeys: ruled list (route in serif, time and miles below, fare at right), never cards.
- Tours: alternating 7/5 image-text rows.
- Image frames: full-bleed, square corners; caption chip bottom-left.

## Rules
- One name: Scotland Tours. Stag mark in pine.
- No eyebrows above headings, no icon-card grids, no gradients except image scrims, no invented reviews, prices or ratings.
- Light theme only.
