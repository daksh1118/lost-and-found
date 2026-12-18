# Design: two-ink notice board

CampusConnect looks like a Risograph poster on a college notice board: two inks on white paper.

**The idea.** Lost is one ink and Found is the other. Where they overlap, they make a third colour. That overlap stands for a match, and it is also the colour of the text.

## Colours

| Name | Value | Use |
|---|---|---|
| `--lost` | `#ff5468` | Lost: solid areas and large lettering, with dark text on top |
| `--found` | `#00a67e` | Found: solid areas and large lettering, with dark text on top |
| `--both` | `#002f2c` | Text, main buttons, rules, admin bar, resolved items |
| `--lost-text` | `#c01a36` | Small red text, errors, delete buttons |
| `--found-text` | `#00694f` | Small green text |
| `--lost-tint`, `--found-tint` | `#ffe4e7`, `#d5f3ea` | Messages and claim comparison |

Do not add a third ink. Colour never carries a meaning alone: the word is always beside it.

## Type

- **Dela Gothic One**: page titles, the words Lost and Found, admin totals. Never for sentences.
- **Public Sans**: everything else.

## The one bold thing

The overlapping "Lost / Found" lettering on the home page. It appears only there, and gives way to a plain title when someone searches. Nothing moves in the background.

## Details that mean something

- **Two dots beside a claim** touch while it is pending, overlap when it is approved, and sit apart when it is rejected.
- **The claim review** shows the report and the student's answer as two sheets that overlap.
- **The ink behind a photo** is printed slightly off and slides into place on hover.
- **Empty pages** show the two inks apart.

## Rules

- Photos keep their true colours. People recognise their things by colour.
- Forms and lists are plain: white paper, dark lines, no texture behind text fields.
- Square corners, no shadows, no gradients.
- Text contrast is at least 4.5:1, or 3:1 for large lettering.
- Bio-data templates are separate. The student chooses those colours.
