# AGENTS — PHP Views

Read root [AGENTS.md](../../AGENTS.md) first. Security: [SECURITY.md](../../SECURITY.md).

## Purpose

HTML (and fragments) only. Use Flight's native **PHP templates** under `app/views/`.

## Nuances (easy to get wrong)

1. **Engine:** controllers call `$app->render('name', $data)`; Flight resolves the name to a `.php` file under `app/views/`.
2. **Layout:** include `header.php` before page content and `footer.php` after it when rendering a full HTML page.
3. **Globals available:** `csp_nonce`, `app_env`, `base_url` (from services). Prefer these over hardcoding hosts.
4. **Escaping:** PHP templates do not auto-escape. Use the `$e()` helper supplied by `header.php` for every dynamic value in HTML, attributes, and URLs.
5. **No business logic:** no DB calls, no `$_ENV`, no Flight facades in templates. Pass data from the controller.
6. **Links:** use the normalized `base_url` global (trailing slash) so root and subdirectory deployments both work.
7. **CSP:** inline `<script>` and `<style>` elements must include `nonce="<?= $e($csp_nonce) ?>"` and respect `SecurityHeadersMiddleware`.
8. **Partials:** use `include` for shared snippets and keep template names clear.
9. **JSON APIs** do not use views — controllers return `$app->json(...)`.

## Do not

- Add another template engine.
- Put secrets or env dumps in templates for “debugging” on shared environments.
- Output dynamic content without escaping it.
