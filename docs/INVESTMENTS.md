# My Investments (REM INVEST)

Figma "Team 8 space": `02 · REM INVEST` (desktop + mobile, EN/MK/TR, light/dark), `03 · Slide-in menus`, `03 · Shared onboarding`.

## Checklist
Ticked means built. How it was checked: investor screens and onboarding in the browser and by tests; admin invite, confirm and request changes by Livewire tests only (not clicked through). The invitation email's look and tablet width were not checked visually.
### Frame
- [x] Site header and footer on portal pages; theme toggle and EN/MK (TR removed from the menus on request)
- [x] Desktop portal sidebar (Home, Investments, Projects, Analytics, Profile, "Invite-only access")
- [x] Mobile slide-in menu with an "Investor portal" group
### My Investments
- [x] Breadcrumb, "Demo data" badge, title, state-dependent subtitle
- [x] Committed capital (read-only, lock), agreement date, status badge, 3-step indicator
- [x] Six category cards: checkbox, historical return, amount, % input, 5% slider, limits
- [x] Project cards: photo, name, location, target, progress, own % and amount; "REM will propose a project"
- [x] Summary donut + table; empty text
- [x] "No funds are transferred"; sticky total bar with Save draft / Submit to REM
### States
- [x] A empty · B1 under · B2 over · C valid · D submitted (Edit plan) · E changes requested · F confirmed (Contact REM) · G confirm dialog
- [x] Saving, success, error and "no agreement yet" states
### Onboarding
- [x] Invitation email · create account · expired · already used
### Server and staff
- [x] Capital and agreement date set only by REM; drafts may be any total; submit must be 100% and projects must add up
- [x] Confirmed plans locked; submitted plans read-only until reopened
- [x] Admin: invite investor, request changes with a note, confirm

## Getting in
The "Investments" menu item opens `/invest/start` (also under `/en` and `/tr`): account holders log in and continue to the portal in the same language, everyone else goes to the contact page. It shows for signed-in visitors too. The pitch page stays at `/invest`.

## Assumptions to confirm
- Historical returns and projects come from the database, not from the Figma sample values.
- Project percentages are of total capital, in steps of 5; a project is selectable while `active`.
- Invitation links last 7 days; passwords are at least 8 characters.
- MK and TR page text was translated here (Figma leaves it in English) and needs proofreading.
- A confirmed plan cannot be un-confirmed from the admin panel.
- Mail uses the `log` driver; invitations are delivered only after SMTP is configured.
