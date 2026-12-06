## Summary

<!-- What does this PR do, and why? One or two sentences. -->

## Type of change

- [ ] `feat`: new feature
- [ ] `fix`: bug fix
- [ ] `chore`: tooling, config or dependencies
- [ ] `docs`: documentation only
- [ ] `refactor` / `test` / `style`

## Related issue / task

<!-- e.g. Week 1, Step 1: Project bootstrap. Closes #12 -->

## Changes

-
-

## Environment verified on

| Tool     | Version |
| -------- | ------- |
| PHP      |         |
| Laravel  |         |
| Node.js  |         |
| npm      |         |
| MySQL    |         |
| OS       |         |

## How to test

1. `composer install && npm install`
2. `cp .env.example .env && php artisan key:generate`
3. `php artisan migrate --seed`
4. `npm run build` (or `composer run dev`) and open http://127.0.0.1:8000

## Screenshots (UI changes only)

## Checklist

- [ ] Branch is named `feat/…`, `fix/…`, `chore/…` or `docs/…` and targets `develop`
- [ ] Commits follow [Conventional Commits](https://www.conventionalcommits.org/)
- [ ] `composer install`, `npm install` and `npm run build` succeed
- [ ] `php artisan test` passes
- [ ] No secrets committed: no `.env`, keys, tokens or real passwords
- [ ] Only synthetic / fake data in seeders, fixtures and screenshots
- [ ] README / `.env.example` updated if setup steps or variables changed
