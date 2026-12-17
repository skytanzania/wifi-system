# SKY WIFI TANZANIA — Mobile App API (api.php v1.8.4)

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

## 10f. Omada portal made automatically + label scan (api 1.8.3, index.php v9.20)

Every Omada portal the website makes (add router, "Sync to Omada", "Push to all routers") is: Authentication Type **RADIUS Server**,
the seller's own RADIUS profile, Authentication Mode **PAP**, External Web Portal **https://wifi.skytanzania.co.tz**, **all the
seller's WiFi names** in that Omada site (one portal per seller and site), Authentication Timeout **8 hours**, NAS ID **TP-Link**.
The administrator changes NAS ID / hours / "all WiFi names" in Settings → RADIUS. The RADIUS server knows each router by its own
Authentication Password (PAP), so the same NAS ID on every portal is fine.

| Route | Who | Body | Answer |
|---|---|---|---|
| `POST routers/label` | seller | `image` = base64 JPEG/PNG photo of the device sticker (or a `data:` URL), max ~3 MB | `{ai:true, mac, sn, key, model, brand}` read by Claude — or `{ai:false, message}` when the administrator has no AI key (the app then reads the barcodes / QR code on the phone) |

## 10g. Withdrawal fees + wording (api 1.8.4, index.php v9.21)

`GET withdrawals` → `rules` (and `POST withdraw`) use the administrator's fees: `platform_fee_percent` (Settings → Platform,
default **0**) and `sonic_fee_percent` (default **6** — what Sonic Pesa charges); `fee_percent_shown` is the total a seller pays.
Every text says **access point** instead of router (route names such as `routers/…` stay the same).
The app shows unread `notifications` as phone pop-ups: every minute while it runs, about every 15 minutes when closed.

## 10h. Push notifications with Firebase (api 1.9.0, index.php v9.22)

Every website notification (`Notify::add`: payments, withdrawals, access point offline, messages, WiFi Guard …) is also sent to the phones of that user with
Firebase Cloud Messaging (HTTP v1), so the pop-up arrives at once, also when the app is closed. The Firebase service-account JSON is kept **sealed in the
database** (Settings → RADIUS → *Push notifications (Firebase)*, or admin.php → Settings); nothing secret is in the app or in this repository.

| Route | Method | Answer |
|---|---|---|
| `push/config` | GET | `{enabled, project_id, app_id, api_key, sender_id}` — the public Firebase client values; `enabled` is true only when the JSON and all three values are saved |
| `push/register` | POST `{token, platform?, device?}` | the phone gives its Firebase token (idempotent; the same token moves to the signed-in user) |
| `push/unregister` | POST `{token}` | forget this token |

* Messages are **data-only**, high priority: `{nid, title, body, link, type}`. `nid` is the id of the row in `notifications`, so the app shows each notification once
  (push and the 1-minute / 15-minute backup check never double up).
* Sign-out (`auth/logout`, `auth/logout_all`) removes the push tokens of that sign-in. Tokens Google reports as `UNREGISTERED` are deleted automatically.
* Table `hs_push_tokens` is created on first use. Optional constants for tests: `SKY_FCM_OAUTH`, `SKY_FCM_BASE` (config.local.php).

## 10i. Load balance — admin.php v1.20

admin.php → Finance → **Load balance**: the administrator pays money into the Sonic Pesa account (USSD push to his mobile-money number through the same Sonic Pesa collection used for customers), so sellers' withdrawals (`SonicPesaPayout`) can be paid. Table `hs_balance_loads` (created on first use). Pending loads are confirmed with `payment/order_status` whenever the page opens or *Check* is pressed. The page also shows what sellers are waiting for (pending + processing withdrawals) and what was already sent to Sonic Pesa. Permission: *Payments & withdrawals*. No API route (admin panel only).

## 10j. Paid but not connected — fixes + speed (index.php v9.23, schema 55)

* **Phone MAC changed after paying** (private / random WiFi address, new browser): the voucher of a paid order now follows the phone when it proves
  the order is its own — voucher code + the order ref saved on the phone (`portal_check` param `refs`), or the order ref alone (`portal_mine`).
  Only while the voucher was never used. Logged in the payment events as `rebind NEW_MAC`.
* **Order refs** are now `SKY` + time + 8 random hex (23 chars, cannot be guessed): the page that has the ref is the phone that paid.
* **New portal action `portal_recover`** {phone} (CSRF): "Umeshalipa lakini hujaunganishwa?" — the number that paid finds its paid order of this
  seller (last 6 h; unconfirmed ones are checked with Sonic Pesa first). Same phone → code; another MAC on the same hotspot (same public IP) → only
  while the voucher is unused, then it moves to this phone.
* **One Sonic Pesa call per order at a time** (`sp_checked_at` claim): portal polls, background polls and extra tabs no longer repeat the call;
  user-facing checks time out after 9 s. `portal_mine` makes at most 2 calls (was up to 10) and answers paid orders first. Read-only portal
  checks release the PHP session lock before calling Sonic Pesa.
* **Fair background polling**: the order checked longest ago comes first (before: always the 8 newest).
* **Underpaid** payments notify the seller and the administrators once (confirm by hand → customer connected).
* Housekeeping also reconnects paid-but-offline phones (`nudgeLate`) — before, hosts without `fastcgi_finish_request` never did.
* Speed: dashboard / transactions no longer wait for Sonic Pesa (checks run after the page is sent); no `SHOW TABLES` on every request; the
  "online → continuous" voucher conversion runs hourly instead of 4 full table scans every minute; new indexes (migration v55):
  `hs_radius_log(username,kind,created_at)`, `hs_radius_log(kind,result,created_at)`, `hs_orders(status,sp_checked_at)`,
  `hs_orders(phone,seller_id,status,paid_at)`, `hs_vouchers(time_mode,status)`, `notifications(user_id,id)`; `users.email_enabled` added where missing.

## 10k. TV connection + Happy New Year pop-up (index.php v9.24, admin.php v1.21, api 1.10.0, app 1.13.0, schema 56)

**TV connection** (Admin → Platform settings → *TV connection*, on by default): a smart TV / device without a browser uses a voucher through
**RADIUS MAC login**. The access point sends the TV's MAC as User-Name (password empty or the MAC, PAP or CHAP); the website finds the TV link
(`hs_tv_links`) and answers with that voucher's time, speed and data (plus `User-Name` = voucher code in the Accept). Accounting that arrives with
the MAC as user name is booked on the voucher. MAC logins of phones that are not linked are rejected quietly (no log line) so the portal opens.

* Captive portal: **📺 Unganisha TV** — TV MAC + voucher code (`portal_tv_link` {mac, code, name?, move?}; `need_move` when the voucher is
  used on another device → move logs that device out), or **Lipia TV** (`portal_tv_buy` {mac, package_id, phone} → USSD push; the paid voucher is
  registered on the TV, `hs_orders.for_tv=1`, the phone is not connected; poll `portal_order` → `tv`).
* Seller: `?page=tv_devices` (link / remove, setup help). Admin panel: `?p=tv`. API: `GET tv`, actions `tv_add` {mac, code, name?, move?}, `tv_remove` {id}.
* MikroTik: setup script uses `login-by=mac,http-chap,http-pap` + `mac-auth-mode=mac-as-username-and-password`; sync script version 3 —
  routers with version 2 update themselves (`!U`). Switching TV connection on/off queues `!U` for every MikroTik.
* Omada: Wireless Networks → MAC-Based Authentication with the same RADIUS profile (a separate WiFi name for TVs, or MAC-auth fallback → Portal).
  The RADIUS box needs no update.

**Happy New Year pop-up** (Admin → Platform settings, or admin.php → Settings): `ny_popup_on` (off by default), `ny_popup_year` (2027),
`ny_popup_msg` (empty = Swahili greeting). Shown at the top of the captive portal with confetti, once a day per phone; a small ribbon stays under the title.

## 10l. Admin free vouchers (index.php v9.25, admin.php v1.22, schema 57)

Administrator only: **Admin free vouchers** (index.php `?page=admin_vouchers`, admin.php `?p=freevouchers`). Long vouchers — 1 to 90 days from the
first use, 1–50 at once, devices / speed / data per voucher, a note, unused expiry — for **one chosen seller**.
* Stored in `hs_vouchers` with `seller_id` = the administrator, `for_seller_id` = the seller, price 0, source `manual`, batch `ADM…`. No transaction:
  never in the seller's earnings or commission, never in the seller's voucher lists.
* `Vouchers::check` treats them as the chosen seller's voucher → they work only on that seller's access points (portal and RADIUS).
* Their sessions get `hs_sessions.seller_id` = the seller (so WiFi Guard and limits work) and `hidden = 1`: not in the seller's sessions,
  dashboard / access-point live counts, reports, exports; their RADIUS log lines carry no NAS ID (not on the seller's access point page).
* Actions: `av_create`, `av_extend` {id, days} (total max 90 days), `av_cancel` {id} (phones logged out).

## 10m. MikroTik is a helper router, not an access point (index.php v9.26, admin.php v1.23, api 1.11.0, schema 58)

* A MikroTik is never counted as an access point: seller dashboard (`devices`, `devices_online`; new `mikrotiks`), admin dashboards and seller
  lists, Top Sellers, `GET admin/stats` (`routers`, `routers_online`) and the Access points list (website + `GET routers`; `include_mikrotik=1` keeps them).
  `RouterModels::apSql()` is the SQL condition "is an access point".
* The seller decides **per access point**: the access point form (Add / Edit) and the access point's MikroTik card offer *No MikroTik* · *Add a new
  MikroTik* · a free MikroTik. *No MikroTik* is always allowed (also when "MikroTik for all access points" is on) and is remembered in
  `hs_devices.mt_off`, so that access point is never given a MikroTik automatically. Turning "for all access points" on again clears it.
  API: `POST mikrotik/gateway {id, gw}` (gw 0 = none, -1 = new, > 0 = that MikroTik).

## 10n. TV internet on Omada without any controller setting (index.php v9.27, admin.php v1.24, api 1.11.1, app 1.13.1, schema 59)

A TV joins the WiFi but cannot open the login page, so Omada keeps it unauthorised ("connected, no internet"). The website now logs the TV in for it,
exactly like a phone's browser: `Tv::omadaLogin()` finds the TV in the Omada controller (the seller's own Open API link first, then the administrator's
controller in the sites of the seller's access points), then POSTs `authType=2, username=password=voucher, clientMac, clientIp, apMac, gatewayMac,
ssidName, radioId, vid` to the controller login address (`/portal/radius/browserauth`, same URL as the portal). The controller asks the RADIUS server
(voucher + TV MAC) and opens the internet. Success = an ACCEPT for that MAC in the RADIUS log.
* Runs right after a TV is linked, every minute in Housekeeping for linked TVs that are not online (each at most every 2 minutes,
  `hs_tv_links.last_try_at / last_try_msg`), and on demand: portal `portal_tv_go {mac}` ("Fungua intaneti ya TV"), seller / admin / app action `tv_go {id}`.
* MikroTik sites keep using the hotspot MAC login (nothing to do).

## 10o. Downloads that work everywhere (index.php v9.28)

* **MikroTik one-line install**: the MikroTik page shows one short line for Winbox → New Terminal. It adds the internet client on ether1, then
  `/tool fetch` downloads the router's own setup script from `?mtk=<NAS ID>&do=setup&t=<token>` and `/import … verbose=yes` runs it. There's no long
  paste for the terminal to cut, and no file to download on a computer. **Download .rsc** is now a real file from the website (`&dl=1`), which also
  works in the app and on phones (the old in-page download did not).
* **RADIUS box one-command update** (Settings → RADIUS): `curl` downloads the newest index.php with a key (`?export=source&k=<sourceKey()>`), runs
  `php -l`, keeps a backup and restarts `skyradius`. **Download index.php** also comes as **.zip** (`?export=source&zip=1`) for browsers that
  refuse a `.php` file.

## 10p. v9.30 — MikroTik NAS ID, safer MikroTik setup, RADIUS box self-update

- "NAS ID received from …" names the real router type (MikroTik, Ruijie, Cudy or Omada) — notifications and device pages.
- MikroTik setup script: the 1-minute sync is installed **before** the REST API part, and the REST API part is wrapped
  in `:do { … } on-error={ … }` — a RouterOS version that refuses one of its lines only skips that part. The sync script
  runs with policy `ftp,read,write,policy,test,reboot,sensitive` and logs `SKY WIFI: sync could not reach the website`
  when it cannot reach the website. The one-line install prints `/log print where message~"SKY WIFI"` at the end.
- RADIUS box v6.5.0: the `?radius=clients` heartbeat answer carries `box_update` `{v, url, sha}` when the box runs an
  older version. The box downloads that index.php, checks the SHA-256 and `php -l`, keeps a backup (3 newest),
  replaces itself and stops — systemd (`Restart=always`) starts the new version. Off: `define('RADIUS_AUTO_UPDATE', '0');`
  in the box `config.local.php`; website side: setting `radius_auto_update` = `0`.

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

## 10q. v9.31–v9.33 — MikroTik in daily use

- v9.31: the MikroTik Walled Garden also gets the website address the router resolves itself (`[:resolve host]`).
- v9.32: setup takes the internet port out of any factory bridge and switches off every other DHCP client
  (two default routes to the same ISP router made half of all connections fail).
- v9.33: a MikroTik works **as the access point it serves** (`MikroTik::customerDev()`): the captive portal context
  (`apMac`, `ssidName`), packages, `portal_check` / `portal_buy`, RADIUS `authorize` and accounting (`Device::resolve`) use
  that access point, so its vouchers, payments, sessions and earnings are the same as without the MikroTik.
  `Vouchers::sameNetwork()` treats a MikroTik and the access points behind it (`gateway_id`) as one network.
  "Phones reach the captive portal" stays on the MikroTik; its accounting check counts sessions by its NAS ID.

## 10r. v9.34 — one voucher database for the seller's whole site

- `Vouchers::check()`: a voucher works on **every** hotspot of its seller (Omada, Ruijie, MikroTik, Cudy), whatever access
  point it was made or bought on. Still refused: another seller's voucher (`voucher_wrong_hotspot`), and the
  "pay per WiFi name" lock when the administrator has it on.
- Vouchers made in the Omada controller (`source='omada'`) are no longer refused through RADIUS (`voucher_omada_only` is gone).
- MikroTik hotspot profile: `login-by=mac,http-pap` (TV MAC login on) or `http-pap` — no CHAP. `MikroTik::SYNC_V` = 4, so
  routers running the 1-minute sync update their profile themselves (`!U`).

## 10s. v9.35 — speed (admin 1.25, API 1.11.2)

- Migration v60: indexes for big tables (hs_orders status+paid_at / payment follow-up, hs_sessions nas_id+updated_at and
  voucher_id+device_id, hs_vouchers seller+batch, transactions covering indexes for earnings, notifications), built online.
  Also adds columns older installs miss: users.sms_enabled / email_enabled / referral_code, withdrawals.sonic_pesa_withdrawal_id.
- `DATE(col)=CURDATE()` and month comparisons rewritten as ranges (indexes are used); admin earnings read `completed_at`.
- `Earnings::summary()` once per page + cached 60 s (a new transaction refreshes it); admin `a_earn()` cached 2 min;
  voucher batch lists (website + `GET vouchers/batches`) cached 30 s.
- Housekeeping cleanup every 10 minutes in batches of 5 000 rows (no long table locks).
- Every page sends `Server-Timing: app;dur=…, db;dur=…;desc="N queries"`.
- admin.php → System → **Speed check**: OPcache, background work (PHP-FPM / LiteSpeed), PHP version, compression, database, cron.
- Fixes: seller report "last N days" was 0 days without `?d=`; app `GET settings` failed on installs without users.sms_enabled.

## 10t. v9.36 — access points cannot be deleted by sellers; restore (admin 1.26, API 1.12.0, app 1.13.2)

- `device_delete` (website, `POST routers/delete` in the app): **administrators only**. Sellers get
  "Access points cannot be deleted by sellers…" (use Stop hotspot). The app shows Delete only to administrators.
- Every administrator delete (seller page, All routers, admin.php) goes through `DeviceRestore::delete()`: the full row and
  its packages are kept in `hs_device_trash` (migration v61; also `hs_sessions.idx_ap_mac`).
- admin.php → Network → **Restore access points** (`?p=restore_aps`):
  - *Deleted access points*: `ap_restore_trash` puts the row back with the same id, hotspot key, NAS ID and RADIUS
    passwords (Omada keeps working), re-links its packages; vouchers / sessions / payments are linked again by id.
  - *Live in Omada, missing in the system*: `ap_scan` reads every Omada controller with Open API keys (all sites, all APs)
    and lists the APs whose MAC is not in `hs_devices`, with the seller guessed from (1) a saved copy, (2) its customers'
    sessions (also the old access point number), (3) another AP of the same site, (4) the controller owner, (5) site name.
    `ap_restore_omada` re-creates it for the chosen seller (old id when free, the seller's own link to that controller),
    makes new RADIUS passwords and runs the Omada setup right after the page.

## 10u. v9.37 — Omada access points: health check that matches the one-portal-per-site setup

- Since v9.20 a seller has ONE Omada portal per site (NAS ID "TP-Link", RADIUS profile of the site's first router). The health
  check still demanded each access point's own NAS ID and own profile → every Omada AP showed "portal fail", every 2nd AP of a
  site "RADIUS profile missing", and AutoHeal re-ran the setup over and over. Now the shared NAS ID, the NAS IDs and the RADIUS
  profile of the site's other access points count as correct; the External Web Portal host (Settings) counts too.
- New real failure detected and auto-repaired: the site portal uses a RADIUS profile no access point in the system has
  (deleted / re-added access point) → the RADIUS box cannot check the passwords → every login on the site fails.
- RADIUS box "unknown NAS" drops from this site's internet address → `router` fail (Setup writes the right passwords).
- RADIUS traffic row shows the last RADIUS request that named this access point (`hs_radius_log.idx_ap_mac`, migration v62).
- The access point a phone is on (shared portal) records its RADIUS source address too.
- Pre-Authentication Access uses the website's PUBLIC IP (`websitePublicIp()`): a cPanel server may resolve its own domain to a
  local address; then the address the RADIUS box resolved is used (box v6.6.0 sends `site_host` / `site_ip`, it updates itself).

## 10v. v9.38 — Quick start "Hotspot is live"

- Done when an access point had RADIUS traffic in the last 24 h, OR the seller's hotspot ever had customer sessions / an accepted
  RADIUS login for one of the seller's access points (restored and quiet access points count) — and it stays done (`qs_live_<uid>`).
- Health "RADIUS traffic" of an access point without recent traffic uses its earlier logins (old sessions / RADIUS log):
  "no phone online right now" instead of "no RADIUS request". A restored access point gets its last activity back.

## 10w. v9.39 — Omada portal update on newer controllers

- Newer Omada versions refuse a portal update / creation whose `portalCustomize` misses fields ("portalCustomize parameter
  [welcomeEnable] should not be null …", errorCode -1001). The portal's own customisation is now sent completed with neutral
  values (defaultLanguage 1, the *Enable / *Display flags false …); any further field Omada names is added and the request
  is repeated (up to 4×). The External Web Portal (this website) is unchanged — those settings only affect Omada's own page.

## 10x. v9.40 — voucher commission: month-end cycle (admin 1.27)

- Setting `commission_cycle` = `month_end` (default) | `grace` (old: invoice on the 1st + `commission_grace_days`).
- Month end: from `commission_warn_days` (default 3) days before the LAST day of the month, every seller with commission to pay
  (open + unpaid invoices) gets a popup on the dashboard (amount, deadline, live countdown, Pay now; every 2 hours) and one
  notification / phone push a day. At the start of the last day an invoice is made of all commission used before it, due at
  23:59:59 of the last day; unpaid at that moment → overdue → account, captive portal and RADIUS locked (as before), so every
  seller starts the new month paid up or locked. Commission of the last day itself goes to next month. Below
  `commission_min_invoice` → carried to next month (no lock).
- Settings: Commission settings (website and admin.php) → Billing cycle + reminder days.

## 10y. v9.41 — smart selling (schema 63, admin 1.28)

- **Offers & happy hours** (seller → WiFi → Offers, `?page=offers`; table `hs_offers`): discount % (1–90) for all packages or
  one, limited by weekdays, a time window (overnight like 22:00→06:00 works) and/or dates. Presets: Happy hour, Night, Weekend,
  Flash (today). While an offer is on, the captive portal shows the old price crossed out, a 🔥 badge and "mpaka saa …"; the
  customer pays the offer price (portal buy, TV buy and renew page), so the order, voucher price, transactions and commission
  all use the price actually paid. Best offer wins; price rounded down to 10 TZS.
- **Expiry reminder + 1-tap renew** (seller → SMS → Smart reminders, `users.sms_expiry_remind`): ~15 min (admin setting
  `expiry_remind_min`, 5–60) before a paid time voucher ends, the phone that paid gets one SMS (seller's credits, kind `expiry`,
  `hs_vouchers.remind_at` = sent once; opt-out list respected). Own text possible (`{package} {time} {link} {seller} {code}`,
  must contain `{link}`). Link `index.php?rn=<voucher id>.<hmac>` opens a Swahili page: packages (same one first, offers
  applied), phone prefilled, Pay → USSD push → new code shown (`?rn=…&do=pay|status`, order `hs_orders.renew_of`).
- **Sales forecast** (Insights): next 7 days = average of the same weekday over the last 4 weeks × trend of the last 7 days vs
  the 7 before (clamped −30 %…+30 %), cached 1 h.
- **Daily summary**: every day after 07:00 each seller (switch `users.daily_summary`, on by default) gets a notification /
  phone push with yesterday's sales, vouchers used, customers and today's forecast; optional SMS to the seller's own phone
  (`users.daily_sms`, 1 credit a day, kind `summary`).

## 10z. api.php 1.13.0 + app 1.14.0 — smart selling in the app

| Route | Method | Body / query | Answer |
|---|---|---|---|
| `offers` | GET | — | `ready, offers[] {id, name, percent, package_id, package_name, days[1-7], time_from, time_to, date_from, date_to, is_active, live, label, until}, packages[] {id, name, price}, live` |
| `offers/save` | POST | `id?, name, percent (1–90), package_id (0 = all), days[] (1 = Mon … 7 = Sun), time_from, time_to (HH:MM), date_from, date_to (YYYY-MM-DD), is_active` | action result |
| `offers/toggle` | POST | `id` | pause / switch on |
| `offers/delete` | POST | `id` | action result |
| `sms/smart` | POST | `expiry (1/absent), summary, summary_sms, expiry_tpl (must contain {link})` | action result |

- `sms` now also returns `smart {expiry, summary, summary_sms, expiry_tpl, expiry_minutes, default_tpl}`.
- `insights` returns `forecast {days[] {date, amount}, total, trend (%), last7, has_data}`.
- `dashboard` and `commission` return `month_end {amount, lock_at, seconds_left}` (null outside the reminder window / nothing to pay).
- App 1.14.0: Offers & Happy Hours screen (menu + Packages → Offers), Smart reminders card on SMS, 7-day forecast on Business
  Insights, month-end commission popup (every 2 h) + banner on Home and a note on Commission.

## 11a. v9.42 — Omada login from the website (fix: "omada…/portal/radius/browserauth could not be loaded")

- Captive portal (Omada access points): after the voucher check, the page calls `?ajax=portal_login` (code). The WEBSITE posts the
  controller login (`authType=2`, voucher as username + password, clientMac / clientIp / apMac (or gatewayMac) / ssidName / radioId /
  vid from the Omada redirect, originUrl) to the controller — fixed HTTPS address first, then the portal service Omada named
  (`target:targetPort`), then the access point's controller on 8843 — and waits up to 7 s for the RADIUS answer of that phone.
  `success:true` → the phone goes to the "done" page; `state:"reject"` → the RADIUS reason is shown; anything else → the phone's
  browser posts the form to the controller as before (fallback). The phone no longer has to open the controller address.
- Provisioning always sets Pre-Authentication Access in RADIUS mode (also when the portal step did not finish).
- Health check: Pre-Authentication Access warns when the controller login domain is missing; new row "Phone login (website →
  controller)" shows the last website login of that access point (`owl_last_<device id>` setting).
- `browserauth.php` v4 (hand-off page on the website, not in this repo): same server-side login first (errorCode 0 → originUrl),
  `?diag=` shows DNS of the controller domain and a POST test (JSON `errorCode` = nginx `/portal/` reaches Omada port 8843).

## 11b. v9.43 — keep paid clients online until the voucher ends (schema 64)

- **Omada Authentication Timeout** of the portal is never shorter than the seller's longest package / running voucher
  (`OmadaProvision::portalTimeout`; the old default of 8 hours threw daily / weekly / monthly customers off after 8 h). The admin
  setting `omada_portal_timeout_h` is now a minimum. Health check: "Authentication Timeout … is shorter than your longest package"
  (fail → Repair / AutoHeal patches the portal). After the update the admin sees "push to all routers" once.
- **Automatic re-login** (`KeepOnline`, tables `hs_portal_ctx` + `hs_relogin`, setting `keep_online`): the phone's Omada portal
  details are saved when it opens the portal. When a session of a still-running voucher stops for a reason other than
  User-Request / Lost-Carrier (Session-Timeout while time is left, Idle-Timeout, NAS-Reboot, NAS-Request …) or after this system's
  own non-punitive Disconnect (speed change, fair usage, data bundle), the website logs the phone in again through
  `OmadaWebLogin` (retries after 20 s / 60 s / 180 s, max 8 per phone per hour; skipped when it is online again by itself).
- **WiFi Guard** never disconnects a paying phone (`WifiGuard::paidMac`: MAC on a running voucher, the voucher's last / QR phone,
  or a paid order whose voucher runs) — findings are only recorded; setting `guard_protect_paid` (default on). A session waiting for
  its next accounting update ('stale') counts as paid.
- **Accounting-On / Off** (access point restart) now only touches the sessions of that access point (NAS-IP) and marks them
  'stale'; the next interim update brings a still-online phone back (before, one restart ended every session of the site for good,
  and WiFi Guard then cut those paying phones as "unpaid").

## 11c. v9.44 — Omada portal "Status: Error" (schema 65)

- The Status column of an Omada portal shows the state of its Disconnect-Request receiver port (Running / Disabled / Error).
  Every portal used UDP 3799; on one controller only one portal can listen on a port, so the others showed "Error".
- Each portal (seller + Omada site) now gets its own receiver port: 3799, 3800, 3801 … (`hs_devices.dae_port`, shared by the access
  points of the portal; `OmadaProvision::daePort`). Provisioning sends it as `externalRadius.receiverPort`; the RADIUS box sends
  Disconnect-Requests to `<router address>:<dae_port>`; the manual setup sheet shows the access point's own port.
- Health check: "Disconnect receiver port N is also used by another portal" (fail → Repair / AutoHeal). After the update the admin
  sees "push to all routers" once. The controller host must accept UDP 3799–3899 from the RADIUS box (ufw / Docker port mapping).

## 11d. v9.45 — sellers add WiFi names themselves (RADIUS Server only)

- No administrator approval any more (`SsidApproval::needs()` = false; the admin setting was removed). Old requests stay visible
  on the WiFi Name Approvals page.
- Sellers can only create **RADIUS Server** WiFi names (open WiFi on the access point's captive portal, checked by the RADIUS
  server and RADIUS profile the access point already uses). Every create path forces it server-side: Hotspot page, WiFi names page,
  Omada Controller page and the API action `router_ssid_create` (app). The form shows a single option: "RADIUS Server — <the
  access point's RADIUS server (IP)>". Administrators keep every type (hotspot / private / RADIUS / enterprise).

## 11e. app 1.15.0 (index.php v9.45)

- Add WiFi name (access point page and WiFi names page): sellers see one type only — "RADIUS Server — <their access point's
  RADIUS server (IP)>" — and a note that it is created at once without approval. Administrators keep every type.
- WiFi Name Approvals page: notes that approval is no longer needed (old requests kept).
- WiFi Guard settings (admin): new switch "Never disconnect a phone whose voucher / payment is still running" (`cfg.protect_paid`,
  saved with `guard_protect_paid_f=1` + `guard_protect_paid`; an older app that does not send the marker leaves the setting on).

## 11f. v9.46 — portal "Status: Error" on the whole controller

- `PortalPortFixer`: reads EVERY site of each controller with Open API keys (administrator's copy first), lists every RADIUS
  portal with Disconnect-Requests and gives each one a receiver port no other portal uses (PATCH of `externalRadius.receiverPort`
  only, the rest of the portal kept). Covers portals the system does not manage: sellers set up by hand, deleted access points,
  portals made in Omada directly. Runs every 6 hours (housekeeping) and with "Fix portal Status Error now" (Admin → RADIUS,
  act `admin_portal_ports`). The ports seen on the controller are remembered (`omada_ports_<md5 url>`) so new portals never get a
  port already in use; the health check also flags a port shared with such a portal.

## 11g. admin.php 1.29 — total purchases + live dashboard

- Dashboard card "Total purchases (completed) — whole system": today / this month (vs last month) / last month / overall, each with
  the number of purchases and the split mobile money / vouchers; table OVERALL + every month (latest 24, "show all"), with platform
  commission and sellers' share for staff who may see platform earnings. Source: `transactions` type='purchase' status='completed'.
- Live dashboard: `admin.php?p=dashboard&json=dash` (signed-in staff) returns every changing figure, keyed by the page element
  (`data-live="…"`): purchases, payments today, withdrawals, clients, live sessions, vouchers, platform earnings (if allowed), the
  latest payments table and the last purchase. The page polls it every 10 s (paused while the tab is hidden), flashes changed
  values and shows "💰 New purchase" for each new completed sale. Cached sums are rebuilt only when a new sale / payment arrives.

## 11h. admin.php 1.30 — Command center (charts, trends, company insights)

Top of the admin dashboard, all live (`admin.php?p=dashboard&json=charts&range=30d|90d|12m`, every 30 s; Chart.js 4.4.1 from cdnjs,
jsDelivr as fallback):
- KPI tiles with 14-day sparklines and ▲/▼ trends: revenue today (vs yesterday same time), revenue this month (vs same days last
  month), purchases today, paying customers today (+ this month, new this month), average purchase, live sessions.
- Revenue trend: stacked mobile money + vouchers with a 7-day (3-month) moving average; 30 days / 90 days / 12 months; tooltips.
- Month forecast: projection to month end, % of last month — or of the company monthly target (super admin sets it in the header,
  setting `company_target_month`), daily average, best day, what is needed per day to beat last month.
- "When customers buy": weekday × hour heatmap of purchases (last 28 days) with the busiest hour.
- Mobile networks: Vodacom M-Pesa / Mixx by Yas / Airtel Money / HaloPesa / TTCL T-Pesa share of paid portal payments (30 days),
  from the phone prefix.
- Top sellers this month (vs same days last month) and top access points (30 days) with progress bars.
- System health: access points online %, RADIUS server, payment success today, withdrawals waiting, unpaid commission, outages.
- Header: "Monthly report" CSV (`?export=purchases_monthly`) and Print (print-friendly layout).

## 11i. v9.47 — Halotel / weak 4G internet

- `IspInfo`: the site's public IP is recorded when a phone opens the captive portal (`pubip_<device id>`, last IPs of 24 h);
  the provider is looked up once per IP (ip-api.com, cached 30 days in `isp_<ip>`) and classified (Halotel, Vodacom, Airtel,
  Yas, TTCL, Zuku, Raha, SimbaNET, Starlink). Shown on the access point page and as health row "Internet provider of this site"
  (warn for Halotel or a public IP that changes often) with a link to `?page=isp_guide&id=<device>`.
- Provider guide page: Halotel router settings (DNS 8.8.8.8 / 1.1.1.1, MTU 1400, IPv4 only / IPv6 off, APN `internet`, signal
  and bundle, daily reboot), Omada and MikroTik steps, and (admin) VPS commands (TCP MTU probing + MSS clamp).
- Captive portal requests now have a time limit and are retried twice on a weak network (toast "Mtandao unasuasua — tunajaribu
  tena…"); payment requests (buy / renew / pay) are never repeated.
- MikroTik setup script: TCP MSS clamp (`SKY MSS`, change-mss clamp-to-pmtu).

## 11j. v9.48 — MikroTik: paid phones stay online

- Hotspot user profile: keep-alive timeout **30 min** (was 2 min — phones with the screen off were logged out), idle timeout
  none; DHCP lease **1 day** (was 1 h). Setting `mt_keepalive` (e.g. `30m`, `2h`, `none`).
- Sync script v5 (routers update themselves through "!U" within ~30 min): every minute the router sends the phones that are on
  the WiFi but not logged in (`&h=MAC_IP~…`, from `/ip hotspot host … authorized=no`). For each phone with a running voucher of
  the seller (`Vouchers::activeForMac`), the website answers `!I:MAC_IP_CODE` and the router logs it in itself
  (`/ip hotspot active login`). Covers keep-alive drops, a new IP, speed-change / fair-usage disconnects and router restarts or
  power cuts. Not for blocked phones, phones logged out on purpose in the last 30 min (`mtkick_<mac>`), expired / stopped
  vouchers; one try per phone per ~2 min. Setting `mt_keep_online` (default 1).
