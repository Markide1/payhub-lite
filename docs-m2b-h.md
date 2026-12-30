# Milestone M2b-H: new homepage (Ascend design, Payhub copy)

Apply with `scripts/apply-bundle.sh ~/Downloads/payhub-lite-m2b-h.zip`. No migration.

## What changed
- **Homepage** rebuilt from the Ascend design: a full-screen 3D planet behind the page, scroll-driven zoom and turn, glass cards, a dashboard illustration, and a call to action. The copy is Payhub's. The page shows the same text when WebGL is unavailable or the visitor prefers reduced motion.
- Removed the made-up customer names and invented figures from the design. The stats now state product facts (0 shillings held, 3 ways to pay, 8 webhook attempts, 100% confirmed with the provider). The dashboard is labelled as an illustration.
- `PAYHUB_HOME_ASSETS_URL` sets where the planet textures are loaded from.

## Before you publish it
- **The planet files are hosted on `api.getlayers.ai`**, a third-party bucket. Confirm you have the right to use them, or download the three files and host them yourself, then set `PAYHUB_HOME_ASSETS_URL` to your own address.
- The page loads three.js and Lenis from unpkg, and fonts from Google. Those are public CDNs; host them yourself if you need them to be fully under your control.
- Test in a real browser on a phone and a laptop. The 3D scene could not be run in my sandbox.
