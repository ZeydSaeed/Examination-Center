# Examination Center (ECAS) — rules for every session

A Laravel modular monolith created on 2027-01-01 from
`D:\Projects\Engineering-Template` (commit 4c49ce4). The template stays
independent: do not change it from this project. Files under `docs/evidence`
and `docs/decisions` were inherited and describe the template's own history.

Local: http://examination-center-ecas.test (Herd, PHP 8.5), PostgreSQL database
`Examination Center`, tests on `ecas_testing`.

## Absolute boundaries

- Never read, modify, copy from, link to, or run anything inside
  `D:\Projects\External_Link` or `D:\Projects\sis`, nor touch their servers,
  databases, backups, keys, DNS, Cloudflare or GitHub repositories. A review
  authorization is not an implementation authorization; each access needs a
  separate, explicit, narrowly scoped approval from the owner.
- The template was built clean-room on a fresh Laravel skeleton. Patterns
  learned in earlier assessments are re-written, never copied.
- No production deployment, no pushes, no new remote repository, no purchases
  without explicit approval. Local work only.
- Never fabricate measurements. Mark every claim Implemented / Tested /
  Verified / Planned / Proposed / Blocked.

## Working rules

- Reports to the owner are in Arabic; code, comments and docs stay in English.
- End every phase with the Arabic report format in
  `docs/PHASE-0-DECISIONS.md` §6 and wait for approval before the next phase.
- A phase is complete only when its acceptance criteria are verified.

## Mandatory standards

- **Colour:** follow `docs/standards/COLOR-DESIGN-SYSTEM.md` for every new or
  changed component, page, theme, palette or visual style. Components use
  token utilities only; a palette change goes through
  `resources/design-system/palette.json`, never through component files.
  The specification lives only in that document; do not copy it here.

See `docs/PHASE-0-DECISIONS.md` for the approved decisions and backlog.
