# Nova 5 regression: attachable listing ignores the parent policy's `attach{Model}` method

Minimal reproduction for the Nova 5 behaviour change where the BelongsToMany attach
select (`GET /nova-api/{resource}/{id}/attachable/{related}`) is no longer filtered
through the parent resource policy's `attach{Model}` method.

The **same test passes on Nova 4 and fails on Nova 5** in this repository.

## Setup

Requires a Nova license (`auth.json` / `composer config http-basic.nova.laravel.com`).

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
```

## The scenario

- `Podcast` ↔ `Tag` BelongsToMany.
- Both models have a `category` column.
- `PodcastPolicy::attachTag(User $user, Podcast $podcast, Tag $tag)` allows attaching
  only tags whose `category` matches the podcast's `category` — the setup described in
  the [Nova authorization docs](https://nova.laravel.com/docs/v5/resources/authorization)
  (`attach{Model}` on the parent policy, receiving the parent and the related model).

Seeded data: one podcast (`The Tech Show`, category `tech`), two `tech` tags
(`PHP`, `Laravel`), two `music` tags (`Jazz`, `Rock`).

## Reproduce via the test

```bash
# Nova 5 — FAILS: the attach select offers the music tags the policy forbids
php artisan test tests/Feature/AttachableListingPolicyFilterTest.php

# Nova 4 — PASSES: candidates are filtered through PodcastPolicy::attachTag
composer require "laravel/nova:^4.33" --with-all-dependencies
php artisan optimize:clear
php artisan test tests/Feature/AttachableListingPolicyFilterTest.php
```

## Reproduce via the browser

```bash
php artisan serve
```

Log in as `admin@example.com` / `password`, open **Podcasts → The Tech Show → Tags →
Attach Tag**:

- **Nova 4**: the select offers only `PHP` and `Laravel` (the `tech` tags).
- **Nova 5**: the select also offers `Jazz` and `Rock` — and choosing one fails with
  **401** on submit, because `ResourceAttachController` still authorizes the write
  through `PodcastPolicy::attachTag`.

## Where the behaviour diverges

Nova 4 `AttachableController` filtered each candidate through the **parent** resource:

```php
$parentResource = $request->findResourceOrFail();
...
->mapInto($field->resourceClass)
->filter(fn ($resource) => $parentResource->authorizedToAttach($request, $resource->resource))
// → Gate ability "attachTag" on PodcastPolicy, per candidate tag
```

Nova 5 (5.0.0 through 5.9.5) inverted receiver and argument:

```php
$model = filled($request->resourceId) ? $request->findModelOrFail() : $request->model();
...
->mapInto($field->resourceClass)
->filter->authorizedToAttach($request, $model)
// → runs on each candidate Tag resource with the Podcast as argument
// → Gate ability "attachPodcast" on TagPolicy — does not exist → nothing is filtered
```

The write path (`ResourceAttachController`, `Rules\RelatableAttachment`) and every other
call site (`RelatableAuthorizationController`, detach paths) still authorize via the
parent resource — only the listing filter flipped. The result is a select that offers
options which can never be attached.

## Notes for dual-version testing

A few Nova 5 scaffold artifacts were adjusted so the same app boots under both majors
(none affect the reproduction): `config/nova.php` expands the Nova-5-only
`nova:serving` middleware alias into its underlying classes, `NovaServiceProvider`
guards the Nova-5-only Fortify registration, and the Nova-5-only passkeys migration
was removed.
