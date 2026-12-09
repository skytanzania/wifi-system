# SKY WIFI TANZANIA — Mobile App API (api.php v1.9.0)

`api.php` sits next to `index.php` (v9.6+) and `config.local.php`. It uses `index.php` as its engine, so every
action runs exactly the same code as the website (same checks, Omada / Ruijie / Cudy, RADIUS, Sonic Pesa, SMS).

> **Token not received?** Some hostings remove the `Authorization` header before PHP runs. api.php also reads `X-Api-Token` and
> renamed headers, and the app automatically switches to `?token=…` when the server answers `no_token` although it is signed in.
> To keep the header on Apache, add to `.htaccess`: `CGIPassAuth On` (Apache 2.4.13+) or
> `RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]`.

## 1. Basics

| | |
|---|---|
| Base URL | `https://wifi.skytanzania.co.tz/api.php?r=ROUTE` (or `/api.php/ROUTE` if the host supports PATH_INFO) |
| Body | JSON (`Content-Type: application/json`) **or** normal form fields. GET parameters for reads. |
| Auth | `Authorization: Bearer sk_…` (fallbacks: header `X-Api-Token: sk_…`, or `&token=sk_…`) |
| Time | `Y-m-d H:i:s`, Africa/Dar_es_Salaam (+03:00) |
| Money | TZS (numbers) |
| Paging | `page` (1…), `per_page` (max 100) → `meta: {page, per_page, total, pages}` |
| All routes | `GET ?r=routes` |

### Answers

```json
// data
{"ok": true, "data": {...}, "meta": {"page":1,"per_page":25,"total":80,"pages":4}}

// action (write) — same messages the website shows
{"ok": true, "type": "success", "message": "Saved successfully.", "message_html": "…",
 "action": "package_save", "redirect": "?page=packages", "params": {"page": "packages"}}

// error
{"ok": false, "error": "invalid_token", "message": "Token is invalid or expired — sign in again."}
```

`type` is `success | info | warning | danger`. `warning` / `info` are still `ok: true` (e.g. "saved, but…").
`params` holds useful values from the website redirect, e.g. `batch` after generating vouchers, `id` of a new router.

Live routes (marked **live**) return the website's live JSON as-is, plus `ok`
(e.g. `{"ok":true,"success":true,"unread":3}`).

### HTTP codes

| Code | error | Meaning |
|---|---|---|
| 400 | bad_json, bad_action | Bad request |
| 401 | no_token, invalid_token, invalid_credentials, invalid_ticket | Sign in (again) |
| 403 | forbidden, account_inactive, registration_closed | Not allowed |
| 404 | not_found | Unknown route / item |
| 405 | method_not_allowed | Wrong GET/POST |
| 409 | exists | Username / email / phone taken |
| 422 | (various) | Validation / action refused — show `message` |
| 423 | account_locked | Seller is locked → open `home` screen (`locked` or `commission`). Only routes marked 🔓 work |
| 429 | rate_limited | Too many tries |
| 500 | server_error | Show `ref` to support |
| 503 | api_disabled, payout_not_ready | Feature off |

## 2. Sign-in

| Route | Method | Body | Returns |
|---|---|---|---|
| `info` | GET | – | name, versions, currency, logo_url, portal_url, registration_open, features |
| `privacy` | GET | – | version, text, html (show at registration) |
| `auth/login` | POST | `username` (username / email / phone), `password`, `device_name`, `platform` | `token`, `expires_at`, `user` |
| `auth/register` | POST | `full_name`, `username`, `email`, `phone`, `password` (≥6), `privacy_accept: true`, `device_name` | **v1.2** with e-mail verification on (default): `verify_required: true`, `signup_token`, `email` (masked), `resend_in` — no account yet. Without verification: `token`, `user` |
| `auth/register/verify` | POST | `signup_token`, `code` (6 digits from the e-mail), `device_name` | **v1.2** creates the account → `token`, `user`. Errors: `wrong_code` (tries left in message), `signup_expired` (start again) |
| `auth/register/resend` | POST | `signup_token` | **v1.2** new code (after 60 s, max 5) → `resend_in` |
| `auth/forgot` | POST | `who` (username / email / phone) | reset link sent by e-mail / SMS |
| `auth/logout` 🔓 | POST | – | signs out this device |
| `auth/logout_all` 🔓 | POST | – | signs out every device |
| `auth/sessions` 🔓 | GET | – | signed-in devices (`current: true` = this one) |
| `auth/revoke` 🔓 | POST | `id` | signs out one device |

Tokens last 90 days after their last use and are revoked when the password changes (except the current device).

## 3. Account

| Route | Method | Body / query | Notes |
|---|---|---|---|
| `me` 🔓 | GET | – | profile, balance, sms_balance, `restricted`, `home`, locks, unread counts, privacy_accepted |
| `locked` 🔓 | GET | – | lock reason, owed commission, invoices, pending payment |
| `privacy/accept` | POST | – | accept the current Privacy Policy |
| `profile/update` | POST | `full_name`, `email`, `phone` (missing fields keep their value) | |
| `profile/password` | POST | `current`, `new` | other devices are signed out |
| `settings` | GET | – | sms/email notifications, portal announcement, monthly goal |
| `settings/prefs` | POST | `sms_enabled`, `email_enabled` (true/false) | |
| `settings/announce` | POST | `announce` (≤300 chars, banner on your captive portal) | |
| `notifications` 🔓 | GET | `unread=1`, paging | |
| `notifications/read` | POST | `id` | **live** |
| `notifications/read_all` | POST | – | |
| `badges` | GET | – | **live** chat + bell counts and the newest of each (poll every 5–10 s) |
| `live` | GET | – | **live** dashboard numbers |

## 4. Home

| Route | Method | Query | Notes |
|---|---|---|---|
| `dashboard` | GET | – | stats, earnings, routers, pending orders, recent sales (admin: + platform) |
| `dashboard` → `web` | | | (api 1.2.5) the cards exactly as the website: mobile, vouchers, total (no commission deducted), commission, wd_fees, expenses, withdrawn, available |
| `dashboard` → `this_month` | | | (api 1.2.4) {label, earnings, mobile, vouchers, platform} — earnings of the current month, no fees deducted |
| `dashboard` → `bandwidth` | | | (api 1.2.8) {today, week (bytes), trend (%), peak_hour, top {code, bytes}, days [{day, label, bytes}]} — website card "Bandwidth Intelligence" |
| `dashboard` → `netmon` | | | (api 1.2.8) {score (0–100), count, findings [{title, severity = crit / warn / info}]} — website card "AI Network Monitoring" |
| `web/link` 🔓 | GET | `page` (website page name, e.g. goals, sla, abuse, portal_theme, hotspot; admins also radius, ruijie, commissions, `admin_php` = admin.php …), optional `id`, `tab`, `period`, `q`, `status` | (api 1.2.8) {url, expires_in = 120} — one-time link that signs the user in on the website (normal browser session) and opens the page. Open it in a WebView: every website function works inside the app. |
| `earnings` | GET | admin: `seller` | summary + this / last month / all time |
| `insights` | GET | admin: `seller` | goal progress, heatmap, top packages, routers, customers, rank, tips |
| `insights/goal` | POST | `goal` (TZS per month) | |
| `top_sellers` | GET | `period` = today, 7d, 30d, month, all | |
| `reports` | GET | `type` = seller / router, `id`, `period` = today, yesterday, 7d, 30d, month, last_month, year, custom (+ `from`, `to` as Y-m-d) | |
| `export/report` | GET | same as reports | CSV file |

## 5. Routers / hotspot

| Route | Method | Body / query | Notes |
|---|---|---|---|
| `routers` | GET | `q` | your routers with online status |
| `routers/get` | GET | `id` | + RADIUS settings (`radius`), setup text for Ruijie / Cudy (`setup_sheet`), history, outages, RADIUS log |
| `routers/models` | GET | – | brands + models (`code` is used in `router_model`) |
| `routers/save` | POST | **new:** `router_model`, `device_name`, `ap_mac`, `ssid`, `site_name`, `location`, `lipa_info`, `omada_sn` (Omada S/N), `dev_user` / `dev_pass` (router login), `rj_model` (Ruijie / Cudy "any model"), `prov_pkg` + `prov_qty` (first vouchers), `latitude`, `longitude`, `map_public`, `is_active` · **edit:** `id` + only the fields that change | `params.id` = router id |
| `routers/delete` | POST | `id` | |
| `routers/toggle` | POST | `id` | start / stop the hotspot |
| `routers/regen_secrets` | POST | `id` | new RADIUS passwords |
| `routers/provision` | POST | `id` (+ `dev_user`, `dev_pass`) | Omada: run setup again |
| `routers/provision_step` | POST | `id` | **live** call every 3–5 s until `done: true` (`phase`, `msg`) |
| `routers/command` | POST | `id`, `cmd` = reboot / locate | Omada |
| `routers/link_check` / `routers/link_fix` | POST | `id` | health check / repair |
| `routers/sync_all` | POST | – | refresh all router statuses |
| `routers/ssid_create` | POST | `id`, `name`, `type` = hotspot / private / radius / enterprise, `psk` (private, 8–63), `band` = 1 (2.4 GHz) / 2 (5 GHz) / 3 (both) | extra WiFi name · **v1.1:** on Omada routers the type is always `radius` (RADIUS Server, joined to the router's portal + RADIUS profile) while the admin switch is on |
| `routers/ssid_delete` | POST | `id`, `ssid` (id from `extra_ssids`) | |
| `routers/cudy_portal` | POST | `id`, `secret`, `mode`, `port`, `https`, `path` | Cudy login settings |
| `routers/ruijie_portal` | POST | `id`, `tpl`, `method`, `ufield`, `pfield`, `echo` | Ruijie login settings |
| `routers/ruijie_sync` | POST | `id` | |
| `routers/omada` | GET | `id` | **v1.1** Omada choices: `radius_server`, `servers` (main + extra), `radius_profile_name`, `portal_name` (+ `_effective`, `_default`), `external_url` (https://wifi.skytanzania.co.tz), `omada_profiles` (RADIUS profiles in the router's Omada site), `synced_at` |
| `routers/omada_sync` | POST | `id`, `radius_server` (key), `radius_profile_pick` = `auto` or `"<id>|<name>"` of an Omada profile, `radius_profile_name`, `portal_name`, `save_only` (true = save without syncing) | **v1.1** writes RADIUS profile + portal named after the router + its RADIUS SSIDs into Omada |
| `wifi_names` | GET | – | every router's WiFi names |
| `wifi_names/add` | POST | `router` (id or `all`), `name`, `type`, `psk`, `band` | |
| `map` | GET | admin: `seller` | access points with position, status, sales today; `public_map_url` |
| `map/save` | POST | `id`, `latitude`, `longitude`, `map_public`, or `clear: true` | |

## 6. Packages & vouchers

| Route | Method | Body / query | Notes |
|---|---|---|---|
| `packages` | GET | – | + `unused_vouchers` |
| `packages/save` | POST | `id` (edit), `name`, `description`, `price`, `duration_minutes`, `time_mode` = continuous / online, `data_limit_mb`, `speed_down_mbps`, `speed_up_mbps`, `max_devices` (1–10), `validity_days`, `show_on_portal`, `is_active`, `sort_order`, `device_id` (0 = all routers), **v1.1** fair usage: `fup_mb` (0 = off), `fup_down_mbps`, `fup_up_mbps`; **v1.2.7** data bundle used up: `data_over` = cut / slow, `over_down_mbps`, `over_up_mbps` (slow speed until the time ends; needs `data_limit_mb`) | edit: send only changes |
| `packages/delete` | POST | `id` | |
| `vouchers` | GET | `status` = available / sold / active / expired / exhausted / blocked / cancelled, `batch`, `q`, `package_id`, paging | + `counts`, `remaining_seconds` |
| `vouchers/get` | GET | `id` or `code` | devices, sessions, adjustments, `qr_url` |
| `vouchers/batches` | GET | – | last 60 batches |
| `vouchers/generate` | POST | `package_id`, `quantity` | `params.batch` |
| `vouchers/status` | POST | `id`, `to` = blocked / cancelled / unblock | |
| `vouchers/delete` | POST | `id` | |
| `vouchers/delete_many` | POST | `ids` (array) | |
| `vouchers/delete_batch` | POST | `batch` | unused vouchers of the batch |
| `vouchers/print_link` | GET | `batch` | `print_url` / `posters_url` to open in a WebView (valid 15 min, no token in the address) |
| `export/vouchers` | GET | `batch` | CSV file |

## 7. Clients

| Route | Method | Body / query | Notes |
|---|---|---|---|
| `sessions` | GET | `device`, `q`, paging | online users + `remaining_seconds`, `phone` |
| `sessions/metrics` | GET | `device` | **live** speed per session / router (poll 15 s) |
| `sessions/blocked` | GET | – | blocked devices |
| `sessions/disconnect` | POST | `session_id` | |
| `sessions/adjust` | POST | `voucher_id`, `minutes` (+/−), `reason` | add / remove time |
| `sessions/bulk_adjust` | POST | `voucher_ids` (array), `minutes`, `reason` | |
| `sessions/block` | POST | `mac`, `reason` | |
| `sessions/unblock` | POST | `id` (from blocked list) | |
| `sessions/speed` | POST | `voucher_id`, `down`, `up` (Mbps, 0 = no limit) **or** `reset: true` (back to the package speed) | **v1.1** speed of ONE user; the phone is reconnected. Sessions carry `speed` = {down, up, source = package / fup / custom, label} |
| `export/sessions` | GET | – | CSV |
| `export/report_pdf` | GET | same as `reports` (`type`, `id`, `period`, `from`, `to`) | **v1.1** the report as a PDF file (`application/pdf`) |
| `customers` | GET | `q` (phone), paging; admin: `seller` | phone, purchases, total, last package |
| `adjustments` | GET | `q`, paging | time changes history |

## 8. Money

| Route | Method | Body / query | Notes |
|---|---|---|---|
| `orders` | GET | `status` = all / attention / pending / failed / expired / paid / cancelled, `q`, paging; admin: `seller` | portal payments + `counts` |
| `orders/get` | GET | `id` or `ref` | + payment events, `allowed_ops` |
| `orders/manage` | POST | `id`, `op` = recheck / fail / cancel / reconnect / set_status (+ `to`) / note (+ `note`); admin also confirm / edit / reverse | sellers cannot mark a payment paid |
| `orders/cancel` | POST | `id` | pending only |
| `orders/recheck_all` | POST | – | ask Sonic Pesa about unconfirmed payments |
| `export/payments` | GET | `status`, `q` | CSV |
| `transactions` | GET | `type` = purchase / commission / withdrawal / adjustment, `q`, paging | ledger + earnings |
| `withdrawals` | GET | paging | history + `balance`, `rules` (minimum, fees), `methods` |
| `withdraw` | POST | `amount`, `method` = mpesa / tigopesa / airtelmoney / halopesa / crdb / nmb / selcom, `account_number`, `account_name` | Sonic Pesa payout |
| `commission` 🔓 | GET | – | percent, running month, owed, invoices, per-day and per-voucher commission, pending payment |
| `commission/pay` 🔓 | POST | `id` (invoice), `phone` | USSD push to the phone |
| `commission/pay_now` 🔓 | POST | `phone` | pay everything owed now |
| `commission/pay_balance` 🔓 | POST | `id` (invoice; 0 = everything owed now) | (api 1.2.6) pay from the available mobile money balance — `commission` → `wallet` is that balance (api 1.2.8) |
| `commission/status` 🔓 | GET | `ref` | **live** `status` = pending / paid / failed (poll every 4 s) |

## 9. SMS & messages

| Route | Method | Body / query | Notes |
|---|---|---|---|
| `sms` | GET | paging | balance, bundles, client counts, purchases, sent messages, auto-SMS settings |
| `sms/buy` | POST | `bundle` (key, e.g. `b100`) + `phone` (USSD push) **or** `pay: "balance"` | then poll `sms/status` |
| `sms/status` | GET | `ref` | **live** |
| `sms/send` | POST | `text`, `scope` = all / 30 / 7 / list (+ `numbers`) | |
| `sms/auto` | POST | `auto` (true/false), `tpl`, `optout` | SMS with the voucher after payment |
| `messages` | GET | seller: – · admin: `seller` (none = inbox), `limit` | chat with the administrator |
| `messages/poll` | GET | `after` (last message id); admin: `seller` | **live** new messages (poll 2–3 s on the chat screen) |
| `messages/send` | POST | `body`; admin: `seller` | **live** (`message` = the new message object) |
| `messages/delete` | POST | `id` | **live** |
| `messages/count` | GET | – | **live** unread |

## 10. Administrator (user_type = admin)

| Route | Method | Body / query |
|---|---|---|
| `admin/stats` 🔓 | GET | – |
| `admin/users` 🔓 | GET | `q`, `type` = seller / admin / customer, paging |
| `admin/users/get` 🔓 | GET | `id` |
| `admin/users/status` 🔓 | POST | `id`, `status` = active / suspended |
| `admin/users/lock` 🔓 | POST | `id`, `reason`, `stop_hotspot`, `autopay` (unlock when commission is paid) |
| `admin/users/unlock` 🔓 | POST | `id` |
| `admin/routers` 🔓 | GET | `q`, `seller`, paging |
| `admin/withdrawals` 🔓 | GET | `q`, paging |
| `admin/commissions` 🔓 | GET | `status` = unpaid / overdue / paid / waived, `seller`, paging |
| `admin/visitors` 🔓 | GET | `period` = today / 7d / 30d, `by` = seller / router |
| `admin/broadcast` 🔓 | POST | `title`, `message` |
| `admin/sms_credit` 🔓 | POST | `seller`, `n` (+/−), `note` |
| `admin/inbox` 🔓 | GET | `q` (**live**) |
| `admin/sms_after_sale` 🔓 | GET | – → `enabled`, `always`, `template`, `sms_ready`, `sent_this_month` |
| `admin/sms_after_sale/save` 🔓 | POST | `enabled` (true/false), `always`, `template` (must contain `{code}`) — platform SMS to the clients of every seller after each sale |
| `admin/radius_servers` 🔓 | GET | – → RADIUS servers routers can choose, `external_url`, `ssid_radius_only` |

Admins can also use every seller route; many accept `seller=ID`.

## 10a. Staff roles (api 1.7.0, index.php v9.15)

Administrator accounts now have a **role**: `super_admin`, `admin`, `moderator` or `agent`.

- `GET me` → `staff`: `{role, role_label, is_super, permissions[], platform_earnings}` (null for sellers).
  The app shows only the menus whose permission is in `permissions`.
- Permissions: `sellers`, `chat`, `routers`, `vouchers`, `payments`, `commissions`, `messaging`, `reports`, `settings`, `expenses`.
  `staff` and `platform_earnings` belong to the super admin only and can never be given to anyone else.
- Defaults: admin = every permission · moderator = sellers, chat, routers, vouchers, payments, reports · agent = sellers, chat, routers, vouchers.
  The super admin can tick / untick each permission per person.
- A route or action outside the caller's permissions answers **403** `no_permission` with `{role, needs}`.
- Overall platform earnings (`platform` in `dashboard` and `admin/stats`, `admin/revenue`, expense balance) are only sent to the super admin;
  others get `null` / no key.

| Route | Method | Who | Body |
|---|---|---|---|
| `admin/staff` | GET | super admin | — → `{staff[], roles[], permissions[], super_only}` |
| `admin/staff/save` | POST | super admin | `id` (0 = new), `username`*, `password`* (new only, 8+), `full_name`, `email`, `phone`, `staff_role`, `perms` (array or `"chat,routers"`), `status` (`active`/`suspended`) |
| `admin/staff/password` | POST | super admin | `id`, `password` |
| `admin/staff/remove` | POST | super admin | `id` → the account becomes a suspended seller account |

There must always be one active super admin; nobody can suspend or remove their own account.

## 10c. MikroTik — one per access point + REST API (api 1.8.0, index.php v9.16)

If a seller uses MikroTik, **every access point has its own MikroTik** (never shared).

| Route | Method | Body / query | What it does |
|---|---|---|---|
| `mikrotik` | GET | `seller` (admin) | `per_ap`, `free[]`, `routers[]` (access points: `gateway_id`, `gateway_name`, `shared`), `gateways[]` (`ap_id`, `ap_name`, `shared`, `api_ok`, `api_host`, `cloud`) |
| `mikrotik/mode` | POST | `on` (1/0), `seller` (admin) | 1 = every access point gets its own MikroTik (made automatically) · 0 = every access point runs its own portal |
| `mikrotik/gateway` | POST | `id` (access point), `gw` | `gw` = a free MikroTik id · `-1` = a NEW MikroTik for this access point · `0` = own portal (refused while `per_ap`) |
| `mikrotik/split` | POST | `id` (MikroTik) | a MikroTik shared by several access points: every extra one gets its own |
| `mikrotik/script` | GET | `id` | + `per_ap`, `free_aps[]`, `api` (settings + state, never the password) |
| `mikrotik/api` | GET | `id` | REST API settings + last state: `using_host`, `host_from` (typed / cloud / sync), `fingerprint`, `state{ok, error, info}` |
| `mikrotik/api/save` | POST | `id, api_host, api_port, api_https, api_verify (pin/ca/off), api_user, api_pass, api_clear, test` | saves (password sealed) and optionally tests |
| `mikrotik/test` | POST | `id` | connects: identity, RouterOS, board, serial, cloud name |
| `mikrotik/live` | GET | `id` | live from the router: `info`, `active[]` (id, user, mac, ip, uptime, bytes, `known`), `hosts`, `interfaces[]`, `unknown` |
| `mikrotik/kick` | POST | `id, aid` and/or `mac` | logs a phone out (REST API now; else the router's next sync) |
| `mikrotik/reboot` | POST | `id` | REST API now, else at the next sync |
| `mikrotik/apply` | POST | `id` | sends the whole setup script through `/rest/execute` |
| `mikrotik/sync_update` | POST | `id` | newest 1-minute sync script (REST API now, else the router fetches it itself) |
| `mikrotik/allow` | POST | `mt_api_allow` (admin) | IPs / networks allowed to reach the REST API of every MikroTik |

The REST API needs RouterOS v7 and an address the internet can reach (public IP or a port forward of TCP 8443). Behind carrier NAT
the router's own 1-minute sync does the same jobs.

## 10d. Real-time WiFi Guard (api 1.8.1, index.php v9.17)

`GET guard` now also returns `interval` (seconds between checks), `now`, `tick_at` (last cron run) and `watching[]` — phones on the seller's
WiFi that are NOT logged in right now: `mac, router, ssid, ip, bytes, portal (opened the captive portal), limit_kb, pct`.
`cfg` adds `realtime, every_sec, sens (instant | balanced | relaxed), portal_kb, noportal_kb, rate_kb, grace, first_block, mikrotik`.
Admin: `POST action` `guard_settings` with `guard_realtime`, `guard_every_sec` (10–300), `guard_sens`, `guard_mikrotik`.
Cron (optional, keeps checking every few seconds): `* * * * * php /path/index.php guard` or `curl "https://site/index.php?cron=guard&secret=CRON_SECRET"`.

## 10e. WiFi Guard: only phones using the internet (api 1.8.2, index.php v9.18)

The guard never touches phones on the captive portal. It catches **cloned MACs** of paid customers (two sessions, two access points,
or the paid phone's device name / system / IP changing) and **phones online without paying**. A caught phone is cut off and sent back
to the portal (Omada `unauth`, MikroTik logout, RADIUS Disconnect); paying or a valid voucher connects it again.
`guard.watching[]` now lists **paid phones under watch**: `mac, host, os, ip, ip_warn, router, ssid, seller, since, seen`.
`cfg`: `grace` (seconds online without paying before it is caught), `fingerprint` (watch paid phones). Admin setting `guard_fingerprint`.

## 10f. Monetization — plans, add-ons, portal ads (api 1.9.0, index.php v9.20)

Sellers pay a monthly **plan** (Free / Pro / Business — names, prices, access-point limit, ad share and features are set by the
administrator) and can buy **add-ons** (+5 access points, WiFi Guard, MikroTik, own logo on the portal, portal without ads,
Developer API). Advertisers pay for **ads on every captive portal**; the seller of each portal gets his plan's share, credited
daily into his available balance. A plan never stops a running hotspot: limits only apply when adding new things.

`GET me` → `plan` = `{plan, name, until, trial, platform, enforced, days_left, routers_max (0 = ∞), routers_used, ad_share, features{guard,mikrotik,branding,no_ads,api}, addons{key:{until,qty}}}`.

| Route | Who | Body / query | Answer |
|---|---|---|---|
| `GET billing` | seller | — | `info` (as me.plan), `plans[]` {key,name,price,routers,ad_share,features[],feature_labels[]}, `addons[]` {key,name,price,label}, `features[]`, `months[]` {months,discount}, `history[]`, `ads` {earned, earned_month, views_month, pending, share, can_off, off}, `balance`, `mobile_money`, `logo_url`, `branding` |
| `POST billing/buy` | seller | `kind` plan\|addon, `item`, `months` 1/3/6/12, `method` mobile\|balance, `phone` | action answer; mobile money → `params.ref` to poll |
| `GET billing/status?ref=` | seller | — | `{ref, status: pending\|paid\|failed, label, amount, message}` |
| `POST billing/ads` | seller | `on` (1 = show ads) — needs "Portal without ads" | action answer |
| `POST billing/logo` | seller | `logo_b64` (PNG/JPG/WebP ≤ 700 KB) or `remove`=1 — needs "Own logo" | action answer |
| `GET admin/monetize` | admin (settings) | — | `enforced, ads_on, trial_days, trial_plan, discounts, plans{key:{…,sellers}}, addons, addons_all, addon_cfg, features, feature_labels, addon_labels, revenue` (null unless super admin) `{all,month,today:{plans,addons,ads,total}}`, `purchases[]`, `ads[]` (campaigns with views/clicks/watches/spent/image_url), `sellers[]` |
| `POST admin/monetize/settings` | admin | `plans_enforce`, `ads_enabled`, `plans_trial_days`, `plans_trial_plan`, `plans_discounts` "3=5,6=10,12=15", `plan{key:{name,price,routers,ad_share,features[]}}`, `addon{key:{on,price}}` | action answer |
| `POST admin/monetize/grant` | admin | `seller`, `item` "plan:pro" / "addon:guard", `months`, `via` cash\|gift, `amount` | action answer |
| `POST admin/ads/save` | admin | `id` (0 = new), `title`, `advertiser`, `phone`, `text`, `link_url`, `video_url`, `image_b64`, `cpm`, `cpw`, `budget`, `paid`, `reward_minutes`, `watch_seconds`, `sellers` "3,7" (empty = all), `starts_at`, `ends_at`, `status` active\|paused\|ended | action answer |
| `POST admin/ads/delete` | admin | `id` | action answer |

Public (index.php): `?ad_img=ID` (banner), `?ad_go=ID` (click, counted then redirected), `?brand_logo=SELLER_ID`.
Captive portal ajax: `portal_ad_view`, `portal_ad_start`, `portal_ad_reward` (free minutes after watching — one per phone per day).
Payments: Sonic Pesa refs start with `BL` (webhook + polling); balance payments `BLB…`.

## 10b. App pages (api 1.3.0)

Reads below; changes go through `POST action` with the website action (`act`) shown.

| Route | Method | Query / body | Notes |
|---|---|---|---|
| `goals` | GET | – | target, earned, pct, left_amt, days_left, need_day, avg, proj, streak, badges · save: act `goal_save` {target} |
| `sla` | GET | `days` = 7 / 30 / 90 | average, grade, outages, down, routers[] (uptime, outages, longest, mttr, grade) |
| `abuse` | GET | – | items[] shared vouchers · ban: act `abuse_ban` {id} |
| `guard` | GET | – | (api 1.4.0, website v9.12) WiFi Guard: {enabled, seller_on, is_admin, cfg{bypass_mb, block_hours, repeat, clone, unpaid_auth, every}, counts{today, week, blocked, paid}, events[], blocks[], scan_at} · acts `guard_scan`, `guard_block` {mac, reason}, `guard_unblock` {id}, `guard_settings` (seller: guard_mine · admin: guard_enabled, guard_bypass_mb, guard_block_hours, guard_repeat, guard_every_min, guard_clone, guard_unpaid_auth) |
| `free2` | GET | – | (api 1.5.1, website v9.13.1) DAKIKA 2 ZA BURE — once a day per phone, on ONE WiFi name: {enabled, seller_on, my_on, is_admin, minutes, once_a_day, ssid, ssid_options[], down_mbps, up_mbps, name, stats{today, week, month, paid_week, conversion}, sellers[] (admin: id, username, full_name, week, on, ssid)} · act `free2_save` (seller: {on, ssid} · admin: {seller, on} or {global:1, free2_enabled, free2_minutes, free2_down, free2_up}) |
| `mikrotik` | GET | seller=ID (admin, 0 = all) | (api 1.6.0, website v9.14) MikroTik gateways: {enabled, ready, is_admin, add_model, default, gateways[] {id, name, seller, seller_id, nas_id, active, sync_at, version, online_phones, last_auth, aps}, routers[] {id, name, brand, seller, seller_id, gateway_id, active}} |
| `mikrotik/script` | GET | id | One MikroTik (owner / admin): {id, name, nas_id, script (RouterOS — contains the RADIUS secret), options, sync, login_page, access_points[], health[] {key, label, state, message}} |
| `mikrotik/gateway` | POST | id, gw | Captive portal of one router: gw = MikroTik id, 0 = the router itself |
| `mikrotik/bulk` | POST | gw, seller (admin) | ALL routers of a seller behind MikroTik gw (0 = every router its own portal) |
| `mikrotik/default` | POST | gw, seller (admin) | New routers start behind MikroTik gw (0 = no) |
| `mikrotik/options` | POST | id, wan (dhcp/pppoe/static/keep), wan_if, pppoe_user, pppoe_pass, static_ip, static_gw, lan, hs_if, net, dns | Options of the RouterOS script |
| `mikrotik/relogin` | POST | id | The router downloads login.html again at its next sync |
| `mikrotik/settings` | POST | mt_enabled | Admin: MikroTik support on / off |
| `ssid_requests` | GET | `status` = pending / approved / rejected / all | cancel: act `ssid_req_cancel` {id}; admin: act `ssid_req_decide` {id, decision = approve / reject, note} |
| `voucher_manager` | GET | `q` (code / phone / MAC) or `id` | items[] or voucher + remaining, ends_at, speed_label, devices, sessions · act `vm_do` {id, op = ban / unban / disconnect / reset_lock / cancel / speed (down, up) / speed_reset / add_time (minutes, unit)} |
| `portal_theme` | GET | – | current {preset, c, l}, presets, colors, enums · act `portal_theme_save` {preset, c{}, l{}, reset?, platform? (admin)} |
| `exports` | GET | – | types, sellers (admin) |
| `export/data` | GET | `type`, `from`, `to` (Y-m-d), `seller` (admin) | CSV file |
| `security` 🔓 | GET | – | enabled (two-step login) |
| `security/start` 🔓 | POST | – | {secret, uri} — show the QR, keep the secret |
| `security/enable` 🔓 | POST | `secret`, `code` | turns two-step login on |
| `security/disable` 🔓 | POST | `password`, `code` | |
| `devkeys` | GET | – | keys[], base |
| `devkeys/create` | POST | `name` | {token} — shown once · revoke: act `devkey_revoke` {id} |
| `admin/revenue` | GET | – | periods (today, this_month, last_month, all: mm, vc_earned, vc_mobile, vc_balance, vc_other, vc_collected, wd, sms, earned, cash), months[] (every month, newest first), average, to_collect, balances |
| `admin/expenses` | GET | `month` = Y-m / all | items, total, balance, by_category, categories · acts `expense_add` {spent_on, category, amount, note}, `expense_delete` {id} |
| `admin/radius` | GET | – | server, settings, capacity, dae, log · acts `admin_settings` {form = radius, …}, `perf_save` {acct_interval, acct_tx}, `admin_run_hk` |
| `admin/ruijie` | GET | – | configuration (no secret) + devices · acts `rj_cloud_save`, `rj_cloud_test`, `rj_cloud_sync` |
| `admin/controllers` | GET | – | Omada controllers · acts `ctrl_test` / `ctrl_sync` {id} (own controllers) |
| `admin/messaging` | GET | – | SMS status, sellers' credits, latest SMS, purchases |
| `admin/visitors` | GET | `period`, `by` | + `list` [{id, name, unique, visits}] (api 1.3.0) |

## 11. Any other website action

`POST action` with `act` = the website form action plus its fields, e.g.
`{"act":"admin_settings", …}`. Sellers may only send seller actions.
`GET|POST ajax` with `name` = a live request (`live`, `live_badges`, `live_metrics`, `notif_read`, `sms_buy_status`,
`commission_status`, `chat_count`, `chat_poll`, `chat_send`, `chat_delete`, `chat_inbox`, `prov_step`, `visitors_live`, `simulate`).

## 12. Typical app flow

1. `GET info` → splash (logo, name, registration_open).
2. `POST auth/login` → save `token` securely (Keystore / Keychain).
3. `GET me` → if `restricted` open the `home` screen (`locked` / `commission`), else the dashboard.
4. Any **423** → the same lock screen. Any **401** → login screen.
5. Poll `badges` every 10 s while the app is open (chat + notification counts).
6. Add router: `routers/models` → `routers/save` → `routers/get?id=` (`setup_sheet` for Ruijie / Cudy) → Omada: `routers/provision_step` loop.
7. Sell: `packages/save` → `vouchers/generate` → `vouchers/print_link` (WebView) or share codes.

### Example (cURL)

```bash
curl -X POST "https://wifi.skytanzania.co.tz/api.php?r=auth/login" \
  -H "Content-Type: application/json" \
  -d '{"username":"seller1","password":"••••••","device_name":"Tecno Spark"}'

curl "https://wifi.skytanzania.co.tz/api.php?r=vouchers&status=available&page=1" \
  -H "Authorization: Bearer sk_…"

curl -X POST "https://wifi.skytanzania.co.tz/api.php?r=vouchers/generate" \
  -H "Authorization: Bearer sk_…" -H "Content-Type: application/json" \
  -d '{"package_id":2,"quantity":20}'
```

## 13. Server notes

- If the host strips the `Authorization` header (some Apache / CGI hosts), add to `.htaccess`:
  `SetEnvIf Authorization "(.*)" HTTP_AUTHORIZATION=$1` — or use the `X-Api-Token` header.
- Optional in `config.local.php`: `define('SKY_API_TOKEN_DAYS', '90');` and `define('SKY_API_CORS', '*');`
- Turn the API off: setting `api_enabled` = `0` (table `settings`).
- Tokens are stored as SHA-256 in table `hs_api_tokens` (created automatically).
