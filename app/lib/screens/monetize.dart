// App 1.10 (api 1.9.0, website v9.20) — MONETIZATION, the same as the website:
// sellers: Plan & billing (plans, add-ons, mobile money / balance, ad money from the captive portal, own logo);
// administrator: Monetization (plans, add-ons, trial, discounts, give a plan, payments, portal ad campaigns).
import 'dart:async';
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';
import 'package:image_picker/image_picker.dart';

import '../api.dart';
import '../main.dart';
import '../ui.dart';
import 'home.dart';
import 'tools.dart';

Widget _note(String t) => Padding(
      padding: const EdgeInsets.fromLTRB(2, 4, 2, 10),
      child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Icon(Icons.info_outline, size: 16, color: C.muted),
        const SizedBox(width: 8),
        Expanded(child: Text(t, style: TextStyle(color: C.muted, fontSize: 12.5))),
      ]),
    );

Widget _sec(String t, {IconData? icon}) => Padding(
      padding: const EdgeInsets.fromLTRB(2, 14, 2, 8),
      child: Row(children: [
        if (icon != null) ...[FaIcon(icon, size: 15, color: C.brand), const SizedBox(width: 8)],
        Expanded(child: Text(t, style: TextStyle(color: C.text, fontWeight: FontWeight.w800, fontSize: 16))),
      ]),
    );

Widget _tile(String label, String value, {Color? color}) => Expanded(
      child: Container(
        padding: const EdgeInsets.all(10),
        decoration: BoxDecoration(color: C.card2, borderRadius: BorderRadius.circular(12)),
        child: Column(children: [
          Text(label, textAlign: TextAlign.center, style: TextStyle(color: C.muted, fontSize: 11.5)),
          const SizedBox(height: 3),
          Text(value, textAlign: TextAlign.center, style: TextStyle(color: color ?? C.text, fontWeight: FontWeight.w800)),
        ]),
      ),
    );

String _period(Map<String, dynamic> b) {
  final s = toStr(b['starts_at']), e = toStr(b['ends_at']);
  if (s.isEmpty) return '—';
  return '${fmtDate(s, time: false)} → ${fmtDate(e, time: false)}';
}

const _via = {'sonicpesa': 'Mobile money', 'balance': 'Balance', 'trial': 'Trial', 'gift': 'Gift', 'cash': 'Cash'};

/// Pick a picture (gallery) → base64, max 700 KB (the server checks it again).
Future<String?> pickImageB64(BuildContext context) async {
  try {
    final f = await ImagePicker().pickImage(source: ImageSource.gallery, maxWidth: 1400, maxHeight: 1400, imageQuality: 82);
    if (f == null) return null;
    final bytes = await f.readAsBytes();
    if (bytes.length > 700 * 1024) {
      if (context.mounted) showMessage(context, 'The picture is bigger than 700 KB — choose a smaller one.', type: 'warning');
      return null;
    }
    return base64Encode(bytes);
  } catch (e) {
    if (context.mounted) showMessage(context, 'Could not open the picture: $e', type: 'danger');
    return null;
  }
}

// =====================================================================
// SELLER — PLAN & BILLING
// =====================================================================
class BillingScreen extends StatefulWidget {
  const BillingScreen({super.key});
  @override
  State<BillingScreen> createState() => _BillingScreenState();
}

class _BillingScreenState extends State<BillingScreen> {
  int _n = 0;
  void _reload() => setState(() => _n++);

  Future<void> _buy(Map<String, dynamic> d, String kind, String item, String name, double price, bool isPlan) async {
    final months = toList(d['months']).map(toMap).toList();
    final bal = toDouble(d['balance']);
    final phone = TextEditingController(text: toStr(Session.me['phone']));
    var m = months.isNotEmpty ? toInt(months.first['months'], 1) : 1;
    var method = toDouble(d['balance']) > 0 && d['mobile_money'] != true ? 'balance' : 'mobile';
    int disc(int mm) => isPlan ? toInt(months.firstWhere((x) => toInt(x['months']) == mm, orElse: () => <String, dynamic>{})['discount']) : 0;
    double total() => (price * m * (100 - disc(m)) / 100).roundToDouble();
    final ok = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: C.card,
      builder: (c) => StatefulBuilder(
        builder: (c, set) => Padding(
          padding: EdgeInsets.fromLTRB(18, 16, 18, 18 + MediaQuery.of(c).viewInsets.bottom),
          child: SingleChildScrollView(
            child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
              Text(name, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
              const SizedBox(height: 12),
              labeled(
                'Months',
                DropdownButtonFormField<int>(
                  initialValue: m,
                  items: [
                    for (final x in months)
                      DropdownMenuItem(
                        value: toInt(x['months']),
                        child: Text('${toInt(x['months'])} month(s)${isPlan && toInt(x['discount']) > 0 ? '  (−${toInt(x['discount'])}%)' : ''}'),
                      ),
                  ],
                  onChanged: (v) => set(() => m = v ?? m),
                ),
              ),
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(color: C.card2, borderRadius: BorderRadius.circular(14)),
                child: Row(children: [
                  Expanded(child: Text('Total', style: TextStyle(color: C.muted))),
                  Text(money(total()), style: TextStyle(color: C.text, fontWeight: FontWeight.w900, fontSize: 20)),
                ]),
              ),
              const SizedBox(height: 12),
              SegmentedButton<String>(
                segments: const [
                  ButtonSegment(value: 'mobile', icon: Icon(Icons.phone_android), label: Text('Mobile money')),
                  ButtonSegment(value: 'balance', icon: Icon(Icons.account_balance_wallet), label: Text('Balance')),
                ],
                selected: {method},
                onSelectionChanged: (v) => set(() => method = v.first),
              ),
              const SizedBox(height: 12),
              if (method == 'mobile') ...[
                Field(phone, 'Phone (M-Pesa, Mixx, Airtel, Halopesa)', keyboard: TextInputType.phone, hint: '07XXXXXXXX'),
                Text('A payment request comes to this phone — approve it with your PIN.', style: TextStyle(color: C.muted, fontSize: 12)),
              ] else
                Text('Available balance: ${money(bal)}${bal < total() ? ' — not enough' : ''}', style: TextStyle(color: bal < total() ? C.red : C.muted)),
              const SizedBox(height: 14),
              FilledButton.icon(
                onPressed: method == 'balance' && bal < total() ? null : () => Navigator.pop(c, true),
                icon: const Icon(Icons.lock, size: 18),
                label: Text('Pay ${money(total())}'),
              ),
            ]),
          ),
        ),
      ),
    );
    if (ok != true || !mounted) return;
    final r = await runAction(context, 'billing/buy', {'kind': kind, 'item': item, 'months': m, 'method': method, 'phone': phone.text.trim()},
        popup: method == 'balance');
    if (r == null || !mounted) return;
    final ref = toStr(r.params['ref']);
    if (method == 'mobile' && r.ok && ref.isNotEmpty) {
      await _waitPayment(ref, r.message);
    } else if (method == 'mobile' && !r.ok) {
      showMessage(context, r.message, type: 'danger');
    }
    _reload();
  }

  Future<void> _waitPayment(String ref, String first) async {
    var status = 'pending';
    var msg = first;
    Timer? t;
    await showDialog<void>(
      context: context,
      barrierDismissible: true,
      builder: (c) => StatefulBuilder(builder: (c, set) {
        t ??= Timer.periodic(const Duration(seconds: 5), (_) async {
          try {
            final s = await Api.I.getMap('billing/status', {'ref': ref});
            status = toStr(s['status'], 'pending');
            msg = toStr(s['message']);
            if (c.mounted) set(() {});
            if (status != 'pending') t?.cancel();
          } catch (_) {}
        });
        return AlertDialog(
          title: Text(status == 'paid' ? 'Paid' : (status == 'pending' ? 'Waiting for the payment…' : 'Not paid')),
          content: Row(children: [
            if (status == 'pending') const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2.5)),
            if (status == 'paid') const Icon(Icons.check_circle, color: C.green),
            if (status != 'pending' && status != 'paid') const Icon(Icons.error, color: C.red),
            const SizedBox(width: 12),
            Expanded(child: Text(msg)),
          ]),
          actions: [TextButton(onPressed: () => Navigator.pop(c), child: Text(status == 'pending' ? 'Close (keeps checking)' : 'OK'))],
        );
      }),
    );
    t?.cancel();
  }

  Future<void> _logo(bool remove) async {
    if (remove) {
      if (await webAct(context, 'brand_save', {'remove': 1})) _reload();
      return;
    }
    final b64 = await pickImageB64(context);
    if (b64 == null || !mounted) return;
    if (await webAct(context, 'brand_save', {'logo_b64': b64})) _reload();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: skyBar('Plan & billing'),
        body: AsyncPage<Map<String, dynamic>>(
          key: ValueKey(_n),
          skeleton: const SkeletonDetail(),
          load: () => Api.I.getMap('billing'),
          build: (ctx, d, reload) {
            final info = toMap(d['info']);
            final feats = toMap(info['features']);
            final featList = toList(d['features']).map(toMap).toList();
            final plans = toList(d['plans']).map(toMap).toList();
            final addons = toList(d['addons']).map(toMap).toList();
            final active = toMap(info['addons']);
            final ads = toMap(d['ads']);
            final hist = toList(d['history']).map(toMap).toList();
            final rMax = toInt(info['routers_max']);
            return [
              if (info['enforced'] != true) _note('Plans are not enforced right now — you have every feature.'),
              GlowCard(
                glow: C.amber,
                child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  Row(children: [
                    const FaIcon(FontAwesomeIcons.crown, color: C.amber, size: 20),
                    const SizedBox(width: 10),
                    Expanded(child: Text(toStr(info['name']), style: TextStyle(color: C.text, fontWeight: FontWeight.w900, fontSize: 20))),
                    if (info['trial'] == true) const Chip(label: Text('Trial'), visualDensity: VisualDensity.compact),
                  ]),
                  const SizedBox(height: 4),
                  Text(
                    info['platform'] == true
                        ? 'Platform administrator — everything included.'
                        : (toInt(info['until']) > 0 ? 'Active until ${fmtDate(DateTime.fromMillisecondsSinceEpoch(toInt(info['until']) * 1000).toIso8601String(), time: false)} (${toInt(info['days_left'])} days left)' : 'Free plan — no time limit'),
                    style: TextStyle(color: C.muted, fontSize: 12.5),
                  ),
                  const SizedBox(height: 10),
                  Text('Access points: ${toInt(info['routers_used'])} / ${rMax > 0 ? rMax : '∞'}', style: TextStyle(color: C.text, fontWeight: FontWeight.w700)),
                  if (rMax > 0) ...[
                    const SizedBox(height: 4),
                    LinearProgressIndicator(value: (toInt(info['routers_used']) / rMax).clamp(0, 1).toDouble(), minHeight: 6, backgroundColor: C.line),
                  ],
                  const SizedBox(height: 10),
                  Wrap(spacing: 8, runSpacing: 6, children: [
                    for (final f in featList)
                      Row(mainAxisSize: MainAxisSize.min, children: [
                        Icon(feats[f['key']] == true ? Icons.check_circle : Icons.lock, size: 15, color: feats[f['key']] == true ? C.green : C.muted),
                        const SizedBox(width: 4),
                        Text(toStr(f['label']), style: TextStyle(color: C.text, fontSize: 12.5)),
                      ]),
                  ]),
                  const SizedBox(height: 8),
                  Text('You get ${toInt(info['ad_share'])}% of the ad money from your portal', style: TextStyle(color: C.cyan, fontSize: 12.5)),
                ]),
              ),
              _sec('Ads on your captive portal', icon: FontAwesomeIcons.rectangleAd),
              GlowCard(
                child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  Row(children: [
                    _tile('This month', money(ads['earned_month']), color: C.green),
                    const SizedBox(width: 8),
                    _tile('In total', money(ads['earned'])),
                    const SizedBox(width: 8),
                    _tile('Views (month)', thousands(toInt(ads['views_month']))),
                  ]),
                  const SizedBox(height: 8),
                  Text('Your share is ${toInt(ads['share'])}% and goes into your available balance every day (waiting: ${money(ads['pending'])}).', style: TextStyle(color: C.muted, fontSize: 12.5)),
                  if (ads['can_off'] == true)
                    SwitchListTile(
                      contentPadding: EdgeInsets.zero,
                      value: ads['off'] != true,
                      title: const Text('Show ads on my portal (and earn from them)'),
                      onChanged: (v) async {
                        if (await webAct(context, 'bill_ads', {if (v) 'on': 1})) _reload();
                      },
                    )
                  else
                    Padding(
                      padding: const EdgeInsets.only(top: 6),
                      child: Text('Ads are always on with your plan — "Portal without ads" lets you switch them off.', style: TextStyle(color: C.muted, fontSize: 12)),
                    ),
                ]),
              ),
              _sec('Plans', icon: FontAwesomeIcons.layerGroup),
              for (final p in plans)
                Padding(
                  padding: const EdgeInsets.only(bottom: 10),
                  child: GlowCard(
                    glow: info['plan'] == p['key'] ? C.green : (p['key'] == 'pro' ? C.brand : null),
                    child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                      Row(children: [
                        Expanded(child: Text(toStr(p['name']), style: TextStyle(color: C.text, fontWeight: FontWeight.w900, fontSize: 17))),
                        if (info['plan'] == p['key']) const Chip(label: Text('Your plan'), visualDensity: VisualDensity.compact),
                      ]),
                      Text(toDouble(p['price']) > 0 ? '${money(p['price'])} / month' : 'Free', style: TextStyle(color: C.text, fontWeight: FontWeight.w800, fontSize: 18)),
                      const SizedBox(height: 6),
                      Text(toInt(p['routers']) > 0 ? 'Up to ${toInt(p['routers'])} access points' : 'Unlimited access points', style: TextStyle(color: C.muted, fontSize: 12.5)),
                      Text('${toInt(p['ad_share'])}% of the ad money', style: TextStyle(color: C.muted, fontSize: 12.5)),
                      Text(toList(p['feature_labels']).isEmpty ? 'No extra features' : toList(p['feature_labels']).map(toStr).join(' • '), style: TextStyle(color: C.text, fontSize: 12.5)),
                      if (toDouble(p['price']) > 0) ...[
                        const SizedBox(height: 10),
                        FilledButton.icon(
                          onPressed: () => _buy(d, 'plan', toStr(p['key']), toStr(p['name']), toDouble(p['price']), true),
                          icon: const FaIcon(FontAwesomeIcons.crown, size: 14),
                          label: Text(info['plan'] == p['key'] ? 'Renew' : 'Choose'),
                        ),
                      ],
                    ]),
                  ),
                ),
              if (addons.isNotEmpty) _sec('Add-ons', icon: FontAwesomeIcons.puzzlePiece),
              for (final a in addons)
                Card(
                  child: ListTile(
                    title: Text(toStr(a['label'])),
                    subtitle: Text(active.containsKey(a['key'])
                        ? '${money(a['price'])} / month • active until ${fmtDate(DateTime.fromMillisecondsSinceEpoch(toInt(toMap(active[a['key']])['until']) * 1000).toIso8601String(), time: false)}'
                        : '${money(a['price'])} / month'),
                    trailing: OutlinedButton(
                      onPressed: () => _buy(d, 'addon', toStr(a['key']), toStr(a['label']), toDouble(a['price']), false),
                      child: Text(active.containsKey(a['key']) ? 'Renew' : 'Buy'),
                    ),
                  ),
                ),
              _sec('Your own logo on the captive portal', icon: FontAwesomeIcons.palette),
              GlowCard(
                child: d['branding'] != true
                    ? Text('Not in your plan — buy a plan or the "Own logo on the portal" add-on.', style: TextStyle(color: C.muted))
                    : Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                        if (toStr(d['logo_url']).isNotEmpty)
                          Center(
                            child: Container(
                              padding: const EdgeInsets.all(8),
                              decoration: BoxDecoration(color: const Color(0xFF0B1220), borderRadius: BorderRadius.circular(12)),
                              child: Image.network(toStr(d['logo_url']), height: 64, errorBuilder: (_, __, ___) => const Icon(Icons.broken_image)),
                            ),
                          ),
                        const SizedBox(height: 8),
                        Text('Your logo replaces the SKY WIFI logo on your portal and the "powered by" line is hidden.', style: TextStyle(color: C.muted, fontSize: 12.5)),
                        const SizedBox(height: 8),
                        Row(children: [
                          Expanded(child: FilledButton.icon(onPressed: () => _logo(false), icon: const Icon(Icons.upload, size: 18), label: const Text('Choose logo'))),
                          if (toStr(d['logo_url']).isNotEmpty) ...[
                            const SizedBox(width: 8),
                            OutlinedButton(onPressed: () => _logo(true), child: const Text('Remove')),
                          ],
                        ]),
                      ]),
              ),
              _sec('Payments', icon: FontAwesomeIcons.receipt),
              if (hist.isEmpty) _note('No payment yet.'),
              for (final b in hist)
                ListTile(
                  dense: true,
                  contentPadding: EdgeInsets.zero,
                  title: Text(toStr(b['label'])),
                  subtitle: Text('${fmtDate(b['created_at'])} • ${_period(b)}'),
                  trailing: Column(mainAxisAlignment: MainAxisAlignment.center, crossAxisAlignment: CrossAxisAlignment.end, children: [
                    Text(money(b['amount']), style: const TextStyle(fontWeight: FontWeight.w800)),
                    Text(b['status'] == 'paid' ? (_via[b['paid_via']] ?? toStr(b['paid_via'])) : 'Waiting',
                        style: TextStyle(color: b['status'] == 'paid' ? C.green : C.amber, fontSize: 11.5)),
                  ]),
                ),
              const SizedBox(height: 24),
            ];
          },
        ),
      );
}

// =====================================================================
// ADMINISTRATOR — MONETIZATION
// =====================================================================
class MonetizeScreen extends StatefulWidget {
  const MonetizeScreen({super.key});
  @override
  State<MonetizeScreen> createState() => _MonetizeScreenState();
}

class _MonetizeScreenState extends State<MonetizeScreen> {
  int _n = 0;
  void _reload() => setState(() => _n++);

  Future<void> _settings(Map<String, dynamic> d) async {
    final plans = toMap(d['plans']);
    final labels = toMap(d['feature_labels']);
    final addonsAll = toMap(d['addons_all']);
    final addonCfg = toMap(d['addon_cfg']);
    final addonLabels = toMap(d['addon_labels']);
    var enforce = d['enforced'] == true;
    var adsOn = d['ads_on'] == true;
    var trialPlan = toStr(d['trial_plan'], 'pro');
    final trial = TextEditingController(text: '${toInt(d['trial_days'])}');
    final disc = TextEditingController(text: toStr(d['discounts']));
    final pc = <String, Map<String, TextEditingController>>{};
    final pf = <String, Set<String>>{};
    for (final k in plans.keys) {
      final p = toMap(plans[k]);
      pc[k] = {
        'name': TextEditingController(text: toStr(p['name'])),
        'price': TextEditingController(text: '${toDouble(p['price']).round()}'),
        'routers': TextEditingController(text: '${toInt(p['routers'])}'),
        'ad_share': TextEditingController(text: '${toInt(p['ad_share'])}'),
      };
      pf[k] = toList(p['features']).map(toStr).toSet();
    }
    final ac = <String, TextEditingController>{};
    final aon = <String, bool>{};
    for (final k in addonsAll.keys) {
      final cfg = toMap(addonCfg[k]);
      ac[k] = TextEditingController(text: '${toDouble(cfg['price'] ?? toMap(addonsAll[k])['price']).round()}');
      aon[k] = cfg['on'] != false;
    }
    final ok = await Navigator.push<bool>(
      context,
      MaterialPageRoute(
        builder: (c) => StatefulBuilder(
          builder: (c, set) => Scaffold(
            appBar: skyBar('Plans & add-ons', actions: [TextButton(onPressed: () => Navigator.pop(c, true), child: const Text('SAVE'))]),
            body: ListView(padding: const EdgeInsets.fromLTRB(14, 10, 14, 40), children: [
              SwitchListTile(contentPadding: EdgeInsets.zero, value: enforce, onChanged: (v) => set(() => enforce = v), title: const Text('Enforce plans')),
              SwitchListTile(contentPadding: EdgeInsets.zero, value: adsOn, onChanged: (v) => set(() => adsOn = v), title: const Text('Ads on captive portals')),
              Row(children: [
                Expanded(child: Field(trial, 'Trial for new sellers (days)', keyboard: TextInputType.number)),
                const SizedBox(width: 10),
                Expanded(
                  child: DropdownButtonFormField<String>(
                    initialValue: ['pro', 'business'].contains(trialPlan) ? trialPlan : 'pro',
                    decoration: const InputDecoration(labelText: 'Trial plan'),
                    items: [for (final k in ['pro', 'business']) DropdownMenuItem(value: k, child: Text(toStr(toMap(plans[k])['name'], k)))],
                    onChanged: (v) => set(() => trialPlan = v ?? trialPlan),
                  ),
                ),
              ]),
              Field(disc, 'Discounts (months=%)', hint: '3=5,6=10,12=15'),
              for (final k in plans.keys) ...[
                _sec('Plan: ${toStr(toMap(plans[k])['name'])}'),
                Field(pc[k]!['name']!, 'Name'),
                Row(children: [
                  if (k != 'free') ...[Expanded(child: Field(pc[k]!['price']!, 'Price / month', keyboard: TextInputType.number)), const SizedBox(width: 8)],
                  Expanded(child: Field(pc[k]!['routers']!, 'Access points (0 = ∞)', keyboard: TextInputType.number)),
                  const SizedBox(width: 8),
                  Expanded(child: Field(pc[k]!['ad_share']!, 'Ad share %', keyboard: TextInputType.number)),
                ]),
                Wrap(spacing: 6, runSpacing: 4, children: [
                  for (final f in labels.keys)
                    FilterChip(
                      label: Text(toStr(labels[f])),
                      selected: pf[k]!.contains(f),
                      onSelected: (v) => set(() => v ? pf[k]!.add(f) : pf[k]!.remove(f)),
                    ),
                ]),
              ],
              _sec('Add-ons'),
              for (final k in addonsAll.keys)
                Row(children: [
                  Checkbox(value: aon[k], onChanged: (v) => set(() => aon[k] = v == true)),
                  Expanded(child: Text(toStr(addonLabels[k], k))),
                  SizedBox(width: 120, child: Field(ac[k]!, 'Price', keyboard: TextInputType.number)),
                ]),
            ]),
          ),
        ),
      ),
    );
    if (ok != true || !mounted) return;
    final body = <String, dynamic>{
      if (enforce) 'plans_enforce': '1',
      if (adsOn) 'ads_enabled': '1',
      'plans_trial_days': trial.text.trim(),
      'plans_trial_plan': trialPlan,
      'plans_discounts': disc.text.trim(),
      'plan': {
        for (final k in plans.keys)
          k: {
            'name': pc[k]!['name']!.text.trim(),
            'price': pc[k]!['price']!.text.trim(),
            'routers': pc[k]!['routers']!.text.trim(),
            'ad_share': pc[k]!['ad_share']!.text.trim(),
            'features': pf[k]!.toList(),
          },
      },
      'addon': {for (final k in addonsAll.keys) k: {if (aon[k] == true) 'on': '1', 'price': ac[k]!.text.trim()}},
    };
    if (await webAct(context, 'mon_settings', body)) _reload();
  }

  Future<void> _grant(Map<String, dynamic> d) async {
    final sellers = toList(d['sellers']).map(toMap).toList();
    final plans = toMap(d['plans']);
    final addonLabels = toMap(d['addon_labels']);
    final items = <String, String>{
      for (final k in plans.keys)
        if (k != 'free') 'plan:$k': 'Plan: ${toStr(toMap(plans[k])['name'])}',
      for (final k in addonLabels.keys) 'addon:$k': 'Add-on: ${toStr(addonLabels[k])}',
    };
    int? seller;
    var item = items.keys.isNotEmpty ? items.keys.first : '';
    var via = 'cash';
    final months = TextEditingController(text: '1');
    final amount = TextEditingController(text: '0');
    final ok = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: C.card,
      builder: (c) => StatefulBuilder(
        builder: (c, set) => Padding(
          padding: EdgeInsets.fromLTRB(18, 16, 18, 18 + MediaQuery.of(c).viewInsets.bottom),
          child: SingleChildScrollView(
            child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
              const Text('Give a plan / add-on', style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
              const SizedBox(height: 12),
              DropdownButtonFormField<int>(
                initialValue: seller,
                isExpanded: true,
                decoration: const InputDecoration(labelText: 'Seller'),
                items: [for (final s in sellers) DropdownMenuItem(value: toInt(s['id']), child: Text('${toStr(s['username'])} — ${toStr(s['full_name'])}', overflow: TextOverflow.ellipsis))],
                onChanged: (v) => set(() => seller = v),
              ),
              const SizedBox(height: 10),
              DropdownButtonFormField<String>(
                initialValue: item.isEmpty ? null : item,
                isExpanded: true,
                decoration: const InputDecoration(labelText: 'Item'),
                items: [for (final e in items.entries) DropdownMenuItem(value: e.key, child: Text(e.value))],
                onChanged: (v) => set(() => item = v ?? item),
              ),
              const SizedBox(height: 10),
              Row(children: [
                Expanded(child: Field(months, 'Months', keyboard: TextInputType.number)),
                const SizedBox(width: 10),
                Expanded(
                  child: DropdownButtonFormField<String>(
                    initialValue: via,
                    decoration: const InputDecoration(labelText: 'Paid with'),
                    items: const [DropdownMenuItem(value: 'cash', child: Text('Cash')), DropdownMenuItem(value: 'gift', child: Text('Gift'))],
                    onChanged: (v) => set(() => via = v ?? via),
                  ),
                ),
              ]),
              if (via == 'cash') Field(amount, 'Cash received', keyboard: TextInputType.number),
              const SizedBox(height: 8),
              FilledButton(onPressed: seller == null ? null : () => Navigator.pop(c, true), child: const Text('Give it')),
            ]),
          ),
        ),
      ),
    );
    if (ok != true || seller == null || !mounted) return;
    if (await webAct(context, 'mon_grant', {'seller': seller, 'item': item, 'months': months.text.trim(), 'via': via, 'amount': amount.text.trim()})) _reload();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: skyBar('Monetization'),
        floatingActionButton: FloatingActionButton.extended(
          onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const AdEditScreen())).then((_) => _reload()),
          icon: const Icon(Icons.add),
          label: const Text('New ad'),
        ),
        body: AsyncPage<Map<String, dynamic>>(
          key: ValueKey(_n),
          skeleton: const SkeletonDetail(),
          load: () => Api.I.getMap('admin/monetize'),
          build: (ctx, d, reload) {
            final rv = toMap(d['revenue']);
            final plans = toMap(d['plans']);
            final ads = toList(d['ads']).map(toMap).toList();
            final buys = toList(d['purchases']).map(toMap).toList();
            final m = toMap(rv['month']), a = toMap(rv['all']);
            return [
              _note('Sellers pay plans and add-ons; advertisers pay for ads on every captive portal (sellers get a share). Plans never stop a running hotspot.'),
              Wrap(spacing: 8, runSpacing: 6, children: [
                Chip(label: Text(d['enforced'] == true ? 'Plans enforced' : 'Plans not enforced')),
                Chip(label: Text(d['ads_on'] == true ? 'Portal ads on' : 'Portal ads off')),
                Chip(label: Text('Trial ${toInt(d['trial_days'])} days')),
              ]),
              if (rv.isNotEmpty) ...[
                const SizedBox(height: 8),
                Row(children: [
                  Expanded(child: StatCard(variant: 's1', icon: FontAwesomeIcons.crown, label: 'Plans (month)', value: money(m['plans']), sub: 'all ${money(a['plans'])}')),
                  const SizedBox(width: 10),
                  Expanded(child: StatCard(variant: 's2', icon: FontAwesomeIcons.puzzlePiece, label: 'Add-ons (month)', value: money(m['addons']), sub: 'all ${money(a['addons'])}')),
                ]),
                const SizedBox(height: 10),
                Row(children: [
                  Expanded(child: StatCard(variant: 's3', icon: FontAwesomeIcons.rectangleAd, label: 'Ads, platform part', value: money(m['ads']), sub: 'all ${money(a['ads'])}')),
                  const SizedBox(width: 10),
                  Expanded(child: StatCard(variant: 's5', icon: FontAwesomeIcons.sackDollar, label: 'Monetization (month)', value: money(m['total']), sub: 'today ${money(toMap(rv['today'])['total'])}')),
                ]),
              ],
              const SizedBox(height: 10),
              Row(children: [
                Expanded(child: FilledButton.icon(onPressed: () => _settings(d), icon: const Icon(Icons.tune, size: 18), label: const Text('Plans & add-ons'))),
                const SizedBox(width: 8),
                Expanded(child: OutlinedButton.icon(onPressed: () => _grant(d), icon: const Icon(Icons.card_giftcard, size: 18), label: const Text('Give a plan'))),
              ]),
              _sec('Sellers by plan', icon: FontAwesomeIcons.layerGroup),
              for (final k in plans.keys)
                ListTile(
                  dense: true,
                  contentPadding: EdgeInsets.zero,
                  title: Text(toStr(toMap(plans[k])['name'])),
                  subtitle: Text('${money(toMap(plans[k])['price'])} / month • ${toInt(toMap(plans[k])['routers']) > 0 ? '${toInt(toMap(plans[k])['routers'])} access points' : 'unlimited'} • ad share ${toInt(toMap(plans[k])['ad_share'])}%'),
                  trailing: Text('${toInt(toMap(plans[k])['sellers'])}', style: const TextStyle(fontWeight: FontWeight.w900, fontSize: 18)),
                ),
              _sec('Ad campaigns (${ads.length})', icon: FontAwesomeIcons.rectangleAd),
              if (ads.isEmpty) _note('No campaign yet — tap "New ad".'),
              for (final ad in ads)
                Card(
                  child: ListTile(
                    leading: toStr(ad['image_url']).isNotEmpty
                        ? ClipRRect(borderRadius: BorderRadius.circular(6), child: Image.network(toStr(ad['image_url']), width: 56, height: 36, fit: BoxFit.cover, errorBuilder: (_, __, ___) => const Icon(Icons.image)))
                        : const Icon(Icons.campaign),
                    title: Text(toStr(ad['title'])),
                    subtitle: Text('${toStr(ad['status'])} • ${thousands(toInt(ad['views']))} views • ${thousands(toInt(ad['watches']))} watched\n'
                        '${money(ad['spent'])} / ${money(ad['budget'])}${toInt(ad['reward_minutes']) > 0 ? ' • 🎬 ${toInt(ad['reward_minutes'])} min' : ''}'),
                    isThreeLine: true,
                    onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => AdEditScreen(ad: ad))).then((_) => _reload()),
                  ),
                ),
              _sec('Plan & add-on payments', icon: FontAwesomeIcons.receipt),
              if (buys.isEmpty) _note('No payment yet.'),
              for (final b in buys)
                ListTile(
                  dense: true,
                  contentPadding: EdgeInsets.zero,
                  title: Text('${toStr(b['seller'])} • ${toStr(b['label'])}'),
                  subtitle: Text('${fmtDate(b['created_at'])} • ${_period(b)}'),
                  trailing: Column(mainAxisAlignment: MainAxisAlignment.center, crossAxisAlignment: CrossAxisAlignment.end, children: [
                    Text(money(b['amount']), style: const TextStyle(fontWeight: FontWeight.w800)),
                    Text(b['status'] == 'paid' ? (_via[b['paid_via']] ?? toStr(b['paid_via'])) : 'Waiting',
                        style: TextStyle(color: b['status'] == 'paid' ? C.green : C.amber, fontSize: 11.5)),
                  ]),
                ),
              const SizedBox(height: 80),
            ];
          },
        ),
      );
}

/// New / edit a captive-portal ad campaign (administrator).
class AdEditScreen extends StatefulWidget {
  final Map<String, dynamic>? ad;
  const AdEditScreen({super.key, this.ad});
  @override
  State<AdEditScreen> createState() => _AdEditScreenState();
}

class _AdEditScreenState extends State<AdEditScreen> {
  late final Map<String, dynamic> a = widget.ad ?? <String, dynamic>{};
  late final _c = <String, TextEditingController>{
    for (final k in ['title', 'advertiser', 'phone', 'text', 'link_url', 'video_url', 'starts_at', 'ends_at', 'sellers'])
      k: TextEditingController(text: toStr(a[k])),
    'cpm': TextEditingController(text: toStr(a['cpm'], '2000')),
    'cpw': TextEditingController(text: toStr(a['cpw'], '50')),
    'budget': TextEditingController(text: toStr(a['budget'], '100000')),
    'paid': TextEditingController(text: toStr(a['paid'], '0')),
    'reward_minutes': TextEditingController(text: toStr(a['reward_minutes'], '0')),
    'watch_seconds': TextEditingController(text: toStr(a['watch_seconds'], '15')),
  };
  late String _status = toStr(a['status'], 'active');
  String? _img;
  bool _busy = false;

  Future<void> _save() async {
    setState(() => _busy = true);
    final ok = await webAct(context, 'ad_save', {
      'id': toInt(a['id']),
      for (final e in _c.entries) e.key: e.value.text.trim(),
      'status': _status,
      if (_img != null) 'image_b64': _img,
    });
    if (!mounted) return;
    setState(() => _busy = false);
    if (ok) Navigator.pop(context, true);
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: skyBar(a.isEmpty ? 'New ad' : 'Edit ad', actions: [
          if (a.isNotEmpty)
            IconButton(
              icon: const Icon(Icons.delete_outline),
              onPressed: () async {
                if (!await confirm(context, 'Delete', 'Delete this campaign? (its money history stays)', ok: 'Delete', danger: true)) return;
                if (!context.mounted) return;
                if (await webAct(context, 'ad_delete', {'id': toInt(a['id'])}) && context.mounted) Navigator.pop(context, true);
              },
            ),
        ]),
        body: ListView(padding: const EdgeInsets.fromLTRB(14, 10, 14, 40), children: [
          Field(_c['title']!, 'Title *'),
          Row(children: [Expanded(child: Field(_c['advertiser']!, 'Advertiser')), const SizedBox(width: 8), Expanded(child: Field(_c['phone']!, 'Phone', keyboard: TextInputType.phone))]),
          Field(_c['text']!, 'Short text (Swahili, on the portal)'),
          GlowCard(
            child: Row(children: [
              if (_img != null)
                ClipRRect(borderRadius: BorderRadius.circular(8), child: Image.memory(base64Decode(_img!), width: 90, height: 56, fit: BoxFit.cover))
              else if (toStr(a['image_url']).isNotEmpty)
                ClipRRect(borderRadius: BorderRadius.circular(8), child: Image.network(toStr(a['image_url']), width: 90, height: 56, fit: BoxFit.cover, errorBuilder: (_, __, ___) => const Icon(Icons.image)))
              else
                const Icon(Icons.image_outlined, size: 40),
              const SizedBox(width: 12),
              Expanded(child: Text('Banner picture (PNG / JPG / WebP, max 700 KB, wide)', style: TextStyle(color: C.muted, fontSize: 12.5))),
              TextButton(
                onPressed: () async {
                  final b = await pickImageB64(context);
                  if (b != null) setState(() => _img = b);
                },
                child: const Text('Choose'),
              ),
            ]),
          ),
          const SizedBox(height: 10),
          Field(_c['link_url']!, 'Link (opens after connecting)', hint: 'https://'),
          Field(_c['video_url']!, 'Video (optional, https …mp4)', helper: 'Must be in the walled garden of the routers.'),
          Row(children: [
            Expanded(child: Field(_c['reward_minutes']!, 'Free minutes for watching (0 = no)', keyboard: TextInputType.number)),
            const SizedBox(width: 8),
            Expanded(child: Field(_c['watch_seconds']!, 'Watch for (seconds)', keyboard: TextInputType.number)),
          ]),
          Row(children: [
            Expanded(child: Field(_c['cpm']!, 'Price per 1000 views', keyboard: TextInputType.number)),
            const SizedBox(width: 8),
            Expanded(child: Field(_c['cpw']!, 'Price per watch', keyboard: TextInputType.number)),
          ]),
          Row(children: [
            Expanded(child: Field(_c['budget']!, 'Budget *', keyboard: TextInputType.number)),
            const SizedBox(width: 8),
            Expanded(child: Field(_c['paid']!, 'Paid by the advertiser', keyboard: TextInputType.number)),
          ]),
          Row(children: [
            Expanded(child: Field(_c['starts_at']!, 'From (YYYY-MM-DD)')),
            const SizedBox(width: 8),
            Expanded(child: Field(_c['ends_at']!, 'Until (YYYY-MM-DD)')),
          ]),
          Field(_c['sellers']!, 'Only on these seller IDs (empty = every portal)', hint: '12, 15'),
          DropdownButtonFormField<String>(
            initialValue: ['active', 'paused', 'ended'].contains(_status) ? _status : 'active',
            decoration: const InputDecoration(labelText: 'Status'),
            items: const [
              DropdownMenuItem(value: 'active', child: Text('Active')),
              DropdownMenuItem(value: 'paused', child: Text('Paused')),
              DropdownMenuItem(value: 'ended', child: Text('Ended')),
            ],
            onChanged: (v) => setState(() => _status = v ?? _status),
          ),
          const SizedBox(height: 16),
          FilledButton.icon(onPressed: _busy ? null : _save, icon: const Icon(Icons.save), label: const Text('Save')),
        ]),
      );
}
