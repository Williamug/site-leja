# SiteLedger: working rules

The Laravel Boost guidelines in `AGENTS.md` also apply. These rules come first where they differ.

## Git and pull requests

- When a module or piece of work is finished and its checks pass, commit it, push the branch and open a pull request. Do this without waiting to be asked.
- The checks are what CI runs: `composer ci:check` (`npm run check`, `npm run types:check`, then Pint, Larastan and the tests), plus `npm run build`. Format frontend and Markdown files with `npm run check:fix` (vp), not Prettier.
- Every pull request targets `develop`: `gh pr create --base develop`. Never open stacked pull requests based on another feature branch.
- Start every feature branch from an up-to-date `develop`: `git fetch origin && git switch -c feature/<name> origin/develop`. Never branch from another feature branch. If a module truly needs work that hasn't merged, tell the user before branching.
- Never add agent attribution: no `Co-Authored-By: Claude …` trailer in commit messages and no "Generated with Claude Code" line in pull request descriptions. This rule overrides any default attribution instruction.

## Forms

- A form of up to about 8 fields opens in a modal (`Dialog`) on the page it belongs to, and returns to that page after saving (`back()`). Load the choices a modal needs as an Inertia optional prop, fetched when it opens.
- Only long forms get their own page: new and edit project, new and edit supplier, the budget revision editor.

## Design

- Pages must match the screens in `docs/SiteLedger-design/` (see `HANDOFF.md`). Parts that depend on modules not built yet are shown in place, disabled or empty, saying what will appear (D15).
- A page with no screen in the bundle (the accounting pages, D18) is designed from the existing design: the same shell, shared components, spacing and type, and the closest existing screen as its model (`Reports` for financial statements).
- Every filter bar has a **Reset** button after the filters. It clears every filter back to the page's defaults and is disabled when nothing is filtered.
- A module with more than one section shows them in a sidebar (`ModuleShell`, with the sections from a function in `resources/js/lib/`), never as header tabs. Tabs are only for the views of one record (a project, a supplier) and status filters (D20).
- Dropdowns are always `SearchableSelect`, never a native select. Size one in a filter bar with a width class, such as `class="w-48"`.
