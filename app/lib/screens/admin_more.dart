// App 1.7 — native administrator screens (API + Dart, no web view):
// platform revenue (overall + every month), expenses, RADIUS setup & capacity, Ruijie Cloud,
// Omada controllers, SMS & e-mail, captive portal visitors.
import 'package:flutter/material.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';

import '../api.dart';
import '../main.dart';
import '../ui.dart';
import 'home.dart';
import 'tools.dart';

Widget _g2(List<Widget> c) => Column(children: [
      for (var i = 0; i < c.length; i += 2)
        Padding(
          padding: const EdgeInsets.only(bottom: 10),
          child: IntrinsicHeight(
            child: Row(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
              Expanded(child: c[i]),
              const SizedBox(width: 10),
              Expanded(child: i + 1 < c.length ? c[i + 1] : const SizedBox()),
            ]),
          ),
        ),
    ]);

Widget _line(String a, String b, {bool bold = false, Color? color, bool sub = false}) => Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(children: [
        Expanded(child: Text(a, style: TextStyle(color: sub ? C.muted : C.text, fontSize: sub ? 12 : 13, fontWeight: bold ? FontWeight.w800 : FontWeight.w500))),
        Text(b, style: TextStyle(color: color ?? (sub ? C.muted : C.text), fontSize: sub ? 12 : 13, fontWeight: bold ? FontWeight.w900 : FontWeight.w600)),
      ]),
    );

// =====================================================================
// PLATFORM REVENUE — every source, overall and every month
// =====================================================================
class AdminRevenueScreen extends StatelessWidget {
  const AdminRevenueScreen({super.key});

  static const _per = [('today', 'Today'), ('this_month', 'This month'), ('last_month', 'Last month'), ('all', 'All time')];

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: skyBar('Platform revenue'),
        body: AsyncPage<Map<String, dynamic>>(
          skeleton: const SkeletonDashboard(),
          load: () => Api.I.getMap('admin/revenue'),
          build: (ctx, d, reload) {
            final p = toMap(d['periods']);
            final months = toList(d['months']).map(toMap).toList();
            final bal = toMap(d['balances']);
            final all = toMap(p['all']);
            return [
              _g2([
                StatCard(variant: 's1', icon: FontAwesomeIcons.sackDollar, label: 'Total revenue earned (all time)', value: money(all['earned']),
                    sub: 'Average ${money(d['average'])} / month'),
                StatCard(variant: 's2', icon: FontAwesomeIcons.moneyBillWave, label: 'Collected in cash (all time)', value: money(all['cash'])),
                StatCard(variant: 's5', icon: FontAwesomeIcons.hourglassHalf, label: 'Voucher commission to collect', value: money(d['to_collect'])),
                StatCard(variant: 's6', icon: FontAwesomeIcons.wallet, label: 'All users\' available balances', value: money(bal['total']),
                    sub: [for (final b in toList(bal['by_type']).map(toMap)) '${cap(toStr(b['user_type']))}: ${money(b['b'])}'].join(' • ')),
              ]),
              for (final (k, label) in _per)
                Padding(
                  padding: const EdgeInsets.only(bottom: 10),
                  child: WebCard(
                    title: label,
                    icon: FontAwesomeIcons.calendarDay,
                    trailing: Text(money(toMap(p[k])['earned']), style: const TextStyle(fontWeight: FontWeight.w900, color: C.green)),
                    child: Builder(builder: (_) {
                      final v = toMap(p[k]);
                      return Column(children: [
                        _line('Mobile-money commission', money(v['mm'])),
                        _line('Voucher commission earned', money(v['vc_earned'])),
                        _line('  ↳ paid by mobile money', money(v['vc_mobile']), sub: true),
                        _line('  ↳ paid from seller balance', money(v['vc_balance']), sub: true),
                        _line('  ↳ marked paid / other', money(v['vc_other']), sub: true),
                        _line('Voucher commission collected', money(v['vc_collected'])),
                        _line('Withdrawal fees (after gateway fee)', money(v['wd'])),
                        _line('SMS credits profit', money(v['sms'])),
                        const Divider(),
                        _line('Total revenue earned', money(v['earned']), bold: true),
                        _line('Total collected in cash', money(v['cash']), bold: true, color: C.green),
                      ]);
                    }),
                  ),
                ),
              SectionTitle('Every month (${toInt(d['month_count'])})'),
              GlowCard(
                child: Column(children: [
                  _line('OVERALL', money(all['earned']), bold: true, color: C.green),
                  const Divider(),
                  for (var i = 0; i < months.length; i++)
                    Builder(builder: (_) {
                      final m = months[i];
                      final prev = i + 1 < months.length ? toDouble(months[i + 1]['earned']) : null;
                      final ch = prev != null && prev > 0 && i > 0 ? (toDouble(m['earned']) - prev) / prev * 100 : null;
                      return ExpansionTile(
                        tilePadding: EdgeInsets.zero,
                        title: Text('${toStr(m['label'])}${i == 0 ? ' (so far)' : ''}', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14)),
                        subtitle: ch == null ? null : Text('${ch >= 0 ? '▲' : '▼'} ${ch.abs().toStringAsFixed(0)}% vs month before', style: TextStyle(fontSize: 11.5, color: ch >= 0 ? C.green : C.red)),
                        trailing: Text(money(m['earned']), style: const TextStyle(fontWeight: FontWeight.w900)),
                        children: [
                          _line('Mobile-money commission', money(m['mm']), sub: true),
                          _line('Voucher commission earned', money(m['vc_earned']), sub: true),
                          _line('Voucher commission collected', money(m['vc_collected']), sub: true),
                          _line('Withdrawal fees', money(m['wd']), sub: true),
                          _line('SMS profit', money(m['sms']), sub: true),
                          _line('Collected in cash', money(m['cash']), bold: true),
                          const SizedBox(height: 6),
                        ],
                      );
                    }),
                ]),
              ),
            ];
          },
        ),
      );
}

// =====================================================================
// EXPENSES
// =====================================================================
class AdminExpensesScreen extends StatefulWidget {
  const AdminExpensesScreen({super.key});
  @override
  State<AdminExpensesScreen> createState() => _AdminExpensesScreenState();
}

class _AdminExpensesScreenState extends State<AdminExpensesScreen> {
  String _m = '${DateTime.now().year}-${two(DateTime.now().month)}';
  int _n = 0;

  Future<void> _add(List<Map<String, dynamic>> cats) async {
    final amount = TextEditingController();
    final note = TextEditingController();
    var cat = cats.isNotEmpty ? toStr(cats.first['key']) : 'other';
    var day = DateTime.now();
    final ok = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: C.card,
      builder: (c) => StatefulBuilder(
        builder: (c, set) => Padding(
          padding: EdgeInsets.fromLTRB(18, 16, 18, 18 + MediaQuery.of(c).viewInsets.bottom),
          child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            const Text('New expense', style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
            const SizedBox(height: 12),
            OutlinedButton.icon(
              onPressed: () async {
                final v = await showDatePicker(context: c, initialDate: day, firstDate: DateTime(2020), lastDate: DateTime.now());
                if (v != null) set(() => day = v);
              },
              icon: const Icon(Icons.event),
              label: Text('${day.year}-${two(day.month)}-${two(day.day)}'),
            ),
            const SizedBox(height: 10),
            DropdownButtonFormField<String>(
              initialValue: cat,
              decoration: const InputDecoration(labelText: 'Category'),
              items: [for (final x in cats) DropdownMenuItem(value: toStr(x['key']), child: Text(toStr(x['label'])))],
              onChanged: (v) => set(() => cat = v ?? cat),
            ),
            const SizedBox(height: 10),
            Field(amount, 'Amount ($currency)', keyboard: TextInputType.number),
            Field(note, 'Note (optional)'),
            FilledButton(onPressed: () => Navigator.pop(c, true), child: const Text('Save expense')),
          ]),
        ),
      ),
    );
    if (ok != true || !mounted) return;
    if (await webAct(context, 'expense_add', {
      'spent_on': '${day.year}-${two(day.month)}-${two(day.day)}',
      'category': cat,
      'amount': amount.text.trim(),
      'note': note.text.trim(),
    })) {
      setState(() => _n++);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: skyBar('Expenses'),
        body: AsyncPage<Map<String, dynamic>>(
          key: ValueKey('$_m$_n'),
          skeleton: const SkeletonDetail(),
          load: () => Api.I.getMap('admin/expenses', {'month': _m}),
          build: (ctx, d, reload) {
            final items = toList(d['items']).map(toMap).toList();
            final cats = toList(d['categories']).map(toMap).toList();
            final lab = {for (final c in cats) toStr(c['key']): toStr(c['label'])};
            final byCat = toMap(d['by_category']);
            final now = DateTime.now();
            final months = [for (var i = 0; i < 12; i++) DateTime(now.year, now.month - i, 1)].map((x) => '${x.year}-${two(x.month)}').toList();
            return [
              Row(children: [
                Expanded(
                  child: DropdownButtonFormField<String>(
                    initialValue: _m,
                    decoration: const InputDecoration(labelText: 'Month'),
                    items: [for (final m in months) DropdownMenuItem(value: m, child: Text(m)), const DropdownMenuItem(value: 'all', child: Text('All'))],
                    onChanged: (v) => setState(() => _m = v ?? _m),
                  ),
                ),
                const SizedBox(width: 10),
                FilledButton.icon(onPressed: () => _add(cats), icon: const Icon(Icons.add), label: const Text('Add')),
              ]),
              const SizedBox(height: 12),
              _g2([
                StatCard(variant: 's5', icon: FontAwesomeIcons.receipt, label: _m == 'all' ? 'All expenses' : _m, value: '−${money(d['total'])}'),
                if (d['balance'] != null) StatCard(variant: 's6', icon: FontAwesomeIcons.wallet, label: 'Balance after expenses', value: money(d['balance'])),
              ]),
              if (byCat.isNotEmpty)
                Wrap(spacing: 8, runSpacing: 8, children: [for (final e in byCat.entries) Chip(label: Text('${lab[e.key] ?? cap(e.key)}: ${money(e.value)}'))]),
              const SizedBox(height: 10),
              if (items.isEmpty)
                const EmptyView('No expenses.')
              else
                for (final x in items)
                  Card(
                    child: ListTile(
                      title: Text('${lab[toStr(x['category'])] ?? cap(toStr(x['category']))} • ${money(x['amount'])}', style: const TextStyle(fontWeight: FontWeight.w700)),
                      subtitle: Text('${toStr(x['spent_on'])}${toStr(x['note']).isNotEmpty ? ' • ${toStr(x['note'])}' : ''} • ${toStr(x['username'])}'),
                      trailing: IconButton(
                        icon: const Icon(Icons.delete_outline, color: C.red),
                        onPressed: () async {
                          if (!await confirm(context, 'Delete expense', 'Delete this expense?', ok: 'Delete', danger: true)) return;
                          if (!context.mounted) return;
                          if (await webAct(context, 'expense_delete', {'id': x['id']})) setState(() => _n++);
                        },
                      ),
                    ),
                  ),
            ];
          },
        ),
      );
}

// =====================================================================
// RADIUS SETUP & CAPACITY
// =====================================================================
class AdminRadiusScreen extends StatefulWidget {
  const AdminRadiusScreen({super.key});
  @override
  State<AdminRadiusScreen> createState() => _AdminRadiusScreenState();
}

class _AdminRadiusScreenState extends State<AdminRadiusScreen> {
  final _k = GlobalKey<AsyncPageState<Map<String, dynamic>>>();
  final _ip = TextEditingController();
  final _acct = TextEditingController();
  final _idle = TextEditingController();
  final _url = TextEditingController();
  bool _dae = true;
  String _iv = 'auto';
  bool _tx = true;
  bool _filled = false;

  void _fill(Map<String, dynamic> d) {
    if (_filled) return;
    _filled = true;
    final s = toMap(d['settings']);
    final c = toMap(d['capacity']);
    _ip.text = toStr(s['radius_server_ip']);
    _acct.text = toStr(s['acct_server_ip']);
    _idle.text = toStr(s['radius_idle_timeout'], '900');
    _url.text = toStr(s['site_url']);
    _dae = s['dae_enabled'] == true;
    _iv = toStr(c['mode'], 'auto');
    _tx = c['tx'] == true;
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: skyBar('RADIUS Setup & Capacity'),
        body: AsyncPage<Map<String, dynamic>>(
          key: _k,
          skeleton: const SkeletonDetail(),
          load: () => Api.I.getMap('admin/radius'),
          build: (ctx, d, reload) {
            _fill(d);
            final srv = toMap(d['server']);
            final cap0 = toMap(d['capacity']);
            final dae = toList(d['dae']).map(toMap).toList();
            final log = toList(d['log']).map(toMap).toList();
            final on = srv['online'] == true;
            final old = toStr(srv['version']).isNotEmpty && toStr(srv['version']) != toStr(srv['latest_version']);
            return [
              GlowCard(
                glow: on ? C.green : C.red,
                child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  Row(children: [
                    Dot(on),
                    const SizedBox(width: 10),
                    Expanded(child: Text(on ? 'RADIUS server online' : 'RADIUS server not answering', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16))),
                  ]),
                  const SizedBox(height: 8),
                  KV('Version', '${toStr(srv['version'], '—')}${old ? ' (new: ${toStr(srv['latest_version'])} — reinstall the box)' : ''}'),
                  KV('Host', toStr(srv['host'], '—')),
                  KV('Last contact', fmtDate(srv['seen_at'])),
                  KV('Login workers', '${toInt(srv['workers'], 1)}'),
                  KV('Waiting accounting', '${toInt(srv['queue'])}'),
                ]),
              ),
              const SectionTitle('Capacity & speed'),
              GlowCard(
                child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  KV('Sessions online', '${toInt(cap0['online'])} • peak 24 h ${toInt(cap0['peak'])}'),
                  KV('Accounting interval', '${toInt(cap0['interval'])} s${cap0['mode'] == 'auto' ? ' (auto)' : ''}'),
                  KV('Updates per second', toStr(cap0['rate'])),
                  KV('PHP OPcache', cap0['opcache'] == true ? 'on' : 'OFF — turn it on in php.ini'),
                  KV('PHP', toStr(cap0['php'])),
                  const SizedBox(height: 10),
                  DropdownButtonFormField<String>(
                    initialValue: ['auto', '60', '120', '180', '300'].contains(_iv) ? _iv : 'auto',
                    decoration: const InputDecoration(labelText: 'Accounting interval'),
                    items: const [
                      DropdownMenuItem(value: 'auto', child: Text('Auto (by sessions online)')),
                      DropdownMenuItem(value: '60', child: Text('60 s')),
                      DropdownMenuItem(value: '120', child: Text('120 s')),
                      DropdownMenuItem(value: '180', child: Text('180 s')),
                      DropdownMenuItem(value: '300', child: Text('300 s')),
                    ],
                    onChanged: (v) => setState(() => _iv = v ?? 'auto'),
                  ),
                  SwitchListTile(value: _tx, onChanged: (v) => setState(() => _tx = v), title: const Text('Batch accounting in database transactions'), contentPadding: EdgeInsets.zero),
                  FilledButton(
                    onPressed: () async {
                      if (await webAct(context, 'perf_save', {'acct_interval': _iv, if (_tx) 'acct_tx': 1})) _k.currentState?.reload();
                    },
                    child: const Text('Save capacity settings'),
                  ),
                ]),
              ),
              const SectionTitle('RADIUS settings (shown to every seller)'),
              GlowCard(
                child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  Field(_ip, 'RADIUS Server IP', keyboard: TextInputType.number),
                  Field(_acct, 'Accounting Server IP (empty = same)', keyboard: TextInputType.number),
                  Field(_idle, 'Idle-Timeout (s, 0 = off)', keyboard: TextInputType.number),
                  Field(_url, 'Public website URL', keyboard: TextInputType.url),
                  SwitchListTile(value: _dae, onChanged: (v) => setState(() => _dae = v), title: const Text('Disconnect & speed changes (DAE / CoA)'), contentPadding: EdgeInsets.zero),
                  FilledButton(
                    onPressed: () async {
                      if (await webAct(context, 'admin_settings', {
                        'form': 'radius',
                        'radius_server_ip': _ip.text.trim(),
                        'acct_server_ip': _acct.text.trim(),
                        'radius_idle_timeout': _idle.text.trim(),
                        'site_url': _url.text.trim(),
                        if (_dae) 'dae_enabled': 1,
                      })) {
                        _filled = false;
                        _k.currentState?.reload();
                      }
                    },
                    child: const Text('Save RADIUS settings'),
                  ),
                ]),
              ),
              const SizedBox(height: 10),
              OutlinedButton.icon(
                onPressed: () async {
                  if (await webAct(context, 'admin_run_hk')) _k.currentState?.reload();
                },
                icon: const Icon(Icons.cleaning_services_outlined),
                label: const Text('Run housekeeping now'),
              ),
              if (dae.isNotEmpty) ...[
                const SectionTitle('Disconnect queue'),
                Wrap(spacing: 8, children: [for (final x in dae) Chip(label: Text('${cap(toStr(x['status']))}: ${toInt(x['n'])}'))]),
              ],
              const SectionTitle('Latest RADIUS log'),
              if (log.isEmpty)
                const EmptyView('No RADIUS traffic yet.')
              else
                GlowCard(
                  padding: const EdgeInsets.fromLTRB(12, 6, 12, 6),
                  child: Column(children: [
                    for (final l in log)
                      ListTile(
                        dense: true,
                        contentPadding: EdgeInsets.zero,
                        leading: anyIcon(l['result'] == 'accept' || l['result'] == 'ok' ? Icons.check_circle : Icons.cancel,
                            size: 18, color: l['result'] == 'accept' || l['result'] == 'ok' ? C.green : C.red),
                        title: Text('${toStr(l['kind']).toUpperCase()} ${toStr(l['username'])} • ${toStr(l['nas_id'])}', style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
                        subtitle: Text('${fmtDate(l['created_at'])} • ${toStr(l['message'])}', style: const TextStyle(fontSize: 11.5)),
                      ),
                  ]),
                ),
            ];
          },
        ),
      );
}

// =====================================================================
// RUIJIE CLOUD
// =====================================================================
class AdminRuijieScreen extends StatefulWidget {
  const AdminRuijieScreen({super.key});
  @override
  State<AdminRuijieScreen> createState() => _AdminRuijieScreenState();
}

class _AdminRuijieScreenState extends State<AdminRuijieScreen> {
  final _k = GlobalKey<AsyncPageState<Map<String, dynamic>>>();
  final _base = TextEditingController();
  final _app = TextEditingController();
  final _sec = TextEditingController();
  final _tpl = TextEditingController();
  String _conn = 'auto';
  String _method = 'POST';
  bool _auto = false;
  bool _filled = false;
  String _q = '';

  void _fill(Map<String, dynamic> d) {
    if (_filled) return;
    _filled = true;
    _base.text = toStr(d['base']);
    _app.text = toStr(d['appid']);
    _tpl.text = toStr(d['login_tpl']);
    _conn = toStr(d['conn'], 'auto');
    _method = toStr(d['login_method'], 'POST');
    _auto = d['add_auto'] == true;
  }

  Future<void> _do(String act, [Map<String, dynamic>? body]) async {
    if (await webAct(context, act, body)) {
      _filled = false;
      _k.currentState?.reload();
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: skyBar('Ruijie Cloud', actions: [IconButton(tooltip: 'Sync now', icon: const Icon(Icons.sync), onPressed: () => _do('rj_cloud_sync'))]),
        body: AsyncPage<Map<String, dynamic>>(
          key: _k,
          skeleton: const SkeletonDetail(),
          load: () => Api.I.getMap('admin/ruijie'),
          build: (ctx, d, reload) {
            _fill(d);
            final devs = toList(d['devices']).map(toMap).where((x) {
              if (_q.isEmpty) return true;
              final s = '${x['name']} ${x['sn']} ${x['mac']} ${x['model']} ${x['group_name']}'.toLowerCase();
              return s.contains(_q.toLowerCase());
            }).toList();
            return [
              _g2([
                StatCard(variant: d['configured'] == true ? 's3' : 's5', icon: FontAwesomeIcons.satelliteDish, label: 'Ruijie Cloud', value: d['configured'] == true ? 'Connected' : 'Not set up',
                    sub: 'Last sync ${fmtDate(d['synced_at'])}'),
                StatCard(variant: 's2', icon: FontAwesomeIcons.towerCell, label: 'Devices online', value: '${toInt(d['online'])}/${toList(d['devices']).length}'),
              ]),
              const SectionTitle('Connection'),
              GlowCard(
                child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  Field(_base, 'Ruijie Cloud address', hint: 'https://cloud-eu.ruijienetworks.com', keyboard: TextInputType.url),
                  Field(_app, 'App ID'),
                  Field(_sec, d['has_secret'] == true ? 'App secret (saved — leave empty to keep)' : 'App secret', obscure: true),
                  DropdownButtonFormField<String>(
                    initialValue: ['auto', 'direct', 'relay'].contains(_conn) ? _conn : 'auto',
                    decoration: const InputDecoration(labelText: 'Route'),
                    items: const [
                      DropdownMenuItem(value: 'auto', child: Text('Auto')),
                      DropdownMenuItem(value: 'direct', child: Text('Direct from the website')),
                      DropdownMenuItem(value: 'relay', child: Text('Via RADIUS server')),
                    ],
                    onChanged: (v) => setState(() => _conn = v ?? 'auto'),
                  ),
                  const SizedBox(height: 10),
                  Field(_tpl, 'Gateway login URL template (optional — leave empty for WiFiDog)', keyboard: TextInputType.url),
                  DropdownButtonFormField<String>(
                    initialValue: _method == 'GET' ? 'GET' : 'POST',
                    decoration: const InputDecoration(labelText: 'Login method'),
                    items: const [DropdownMenuItem(value: 'POST', child: Text('POST')), DropdownMenuItem(value: 'GET', child: Text('GET'))],
                    onChanged: (v) => setState(() => _method = v ?? 'POST'),
                  ),
                  SwitchListTile(value: _auto, onChanged: (v) => setState(() => _auto = v), title: const Text('Check new Ruijie access points in Ruijie Cloud automatically'), contentPadding: EdgeInsets.zero),
                  Row(children: [
                    Expanded(
                      child: FilledButton(
                        onPressed: () => _do('rj_cloud_save', {
                          'base': _base.text.trim(),
                          'appid': _app.text.trim(),
                          'secret': _sec.text.trim(),
                          'conn': _conn,
                          'login_tpl': _tpl.text.trim(),
                          'login_method': _method,
                          if (_auto) 'add_auto': 1,
                        }),
                        child: const Text('Save'),
                      ),
                    ),
                    const SizedBox(width: 8),
                    OutlinedButton(onPressed: () => _do('rj_cloud_test'), child: const Text('Test')),
                  ]),
                ]),
              ),
              SectionTitle('Devices (${toList(d['devices']).length})'),
              TextField(decoration: const InputDecoration(prefixIcon: Icon(Icons.search), hintText: 'Search name, S/N, MAC, model'), onChanged: (v) => setState(() => _q = v.trim())),
              const SizedBox(height: 8),
              for (final x in devs.take(200))
                Card(
                  child: ListTile(
                    leading: Dot(toInt(x['online']) == 1),
                    title: Text('${toStr(x['name'], toStr(x['sn']))} • ${toStr(x['model'])}', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5)),
                    subtitle: Text('S/N ${toStr(x['sn'])} • ${toStr(x['mac'])}\n${toStr(x['group_name'])} • ${toStr(x['ip'])} • ${toStr(x['fw'])}', style: const TextStyle(fontSize: 11.5)),
                    isThreeLine: true,
                  ),
                ),
            ];
          },
        ),
      );
}

// =====================================================================
// OMADA CONTROLLERS
// =====================================================================
class AdminControllersScreen extends StatefulWidget {
  const AdminControllersScreen({super.key});
  @override
  State<AdminControllersScreen> createState() => _AdminControllersScreenState();
}

class _AdminControllersScreenState extends State<AdminControllersScreen> {
  final _k = GlobalKey<AsyncPageState<Map<String, dynamic>>>();
  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: skyBar('Omada Controllers'),
        body: AsyncPage<Map<String, dynamic>>(
          key: _k,
          skeleton: const SkeletonDetail(),
          load: () => Api.I.getMap('admin/controllers'),
          build: (ctx, d, reload) {
            final items = toList(d['items']).map(toMap).toList();
            final me = toInt(Session.me['id']);
            return [
              GlowCard(
                glow: d['relay_alive'] == true ? C.green : C.amber,
                child: Row(children: [
                  Dot(d['relay_alive'] == true),
                  const SizedBox(width: 10),
                  Expanded(child: Text(d['relay_alive'] == true ? 'Omada relay (via RADIUS server) is running' : 'Omada relay is not running — the website reaches controllers directly')),
                ]),
              ),
              const SizedBox(height: 10),
              if (items.isEmpty)
                const EmptyView('No controllers yet.')
              else
                for (final c in items)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 8),
                    child: GlowCard(
                      glow: toStr(c['last_error']).isEmpty ? C.green : C.red,
                      child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                        Text(toStr(c['name']), style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15)),
                        Text('${toStr(c['base_url'])} • ${toStr(c['username'])}', style: TextStyle(color: C.muted, fontSize: 12)),
                        const SizedBox(height: 6),
                        KV('Hotspots', '${toInt(c['online'])} online / ${toInt(c['hotspots'])}'),
                        KV('Last OK', fmtDate(c['last_ok'])),
                        KV('Last sync', fmtDate(c['last_sync'])),
                        if (toStr(c['last_error']).isNotEmpty) Text(toStr(c['last_error']), style: const TextStyle(color: C.red, fontSize: 12)),
                        if (toInt(c['user_id']) == me) ...[
                          const SizedBox(height: 8),
                          Row(mainAxisAlignment: MainAxisAlignment.end, children: [
                            OutlinedButton(
                                onPressed: () async {
                                  if (await webAct(context, 'ctrl_test', {'id': c['id']})) _k.currentState?.reload();
                                },
                                child: const Text('Test')),
                            const SizedBox(width: 8),
                            FilledButton(
                                onPressed: () async {
                                  if (await webAct(context, 'ctrl_sync', {'id': c['id']})) _k.currentState?.reload();
                                },
                                child: const Text('Sync')),
                          ]),
                        ],
                      ]),
                    ),
                  ),
            ];
          },
        ),
      );
}

// =====================================================================
// SMS & E-MAIL
// =====================================================================
class AdminMessagingScreen extends StatefulWidget {
  const AdminMessagingScreen({super.key});
  @override
  State<AdminMessagingScreen> createState() => _AdminMessagingScreenState();
}

class _AdminMessagingScreenState extends State<AdminMessagingScreen> {
  final _k = GlobalKey<AsyncPageState<Map<String, dynamic>>>();

  Future<void> _credit(Map<String, dynamic> s) async {
    final n = await askText(context, 'SMS credit for ${toStr(s['username'])}', label: 'SMS to add (negative to remove)', keyboard: TextInputType.number);
    if (n == null || toInt(n) == 0 || !mounted) return;
    final r = await runAction(context, 'admin/sms_credit', {'seller': s['id'], 'n': toInt(n), 'note': 'app'});
    if (r != null && r.ok) _k.currentState?.reload();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: skyBar('SMS & Email'),
        body: AsyncPage<Map<String, dynamic>>(
          key: _k,
          skeleton: const SkeletonDetail(),
          load: () => Api.I.getMap('admin/messaging'),
          build: (ctx, d, reload) {
            final sellers = toList(d['sellers']).map(toMap).toList();
            final msgs = toList(d['messages']).map(toMap).toList();
            final buys = toList(d['purchases']).map(toMap).toList();
            final pr = toMap(d['profit']);
            return [
              _g2([
                StatCard(variant: d['sms_ready'] == true ? 's3' : 's5', icon: FontAwesomeIcons.commentSms, label: 'NEXT SMS', value: d['sms_ready'] == true ? 'Ready' : 'Not set up',
                    sub: d['sms_test_mode'] == true ? 'TEST MODE' : null),
                StatCard(variant: 's2', icon: FontAwesomeIcons.coins, label: 'Sellers\' SMS credits', value: '${toInt(d['seller_credits'])}'),
                if (pr.isNotEmpty) StatCard(variant: 's1', icon: FontAwesomeIcons.sackDollar, label: 'SMS profit this month', value: money(pr['profit'])),
              ]),
              const SectionTitle('Sellers'),
              for (final s in sellers.take(100))
                Card(
                  child: ListTile(
                    title: Text(toStr(s['full_name'], toStr(s['username'])), style: const TextStyle(fontWeight: FontWeight.w700)),
                    subtitle: Text('${toStr(s['username'])} • ${toStr(s['phone'])}${toBool(s['sms_auto_voucher']) ? ' • auto-SMS on' : ''}'),
                    trailing: TextButton(onPressed: () => _credit(s), child: Text('${toInt(s['sms_balance'])} SMS')),
                  ),
                ),
              const SectionTitle('Latest SMS'),
              if (msgs.isEmpty)
                const EmptyView('No SMS yet.')
              else
                for (final m in msgs)
                  Card(
                    child: ListTile(
                      dense: true,
                      title: Text('${toStr(m['phone'])} • ${toStr(m['username'], 'platform')}', style: const TextStyle(fontWeight: FontWeight.w700)),
                      subtitle: Text('${toStr(m['message'])}\n${fmtDate(m['created_at'])} • ${toStr(m['kind'])} • ${toInt(m['parts'])} part(s)', maxLines: 3, overflow: TextOverflow.ellipsis),
                      trailing: StatusChip(toStr(m['status'])),
                      isThreeLine: true,
                    ),
                  ),
              if (buys.isNotEmpty) ...[
                const SectionTitle('SMS bundle purchases'),
                for (final b in buys)
                  Card(
                    child: ListTile(
                      dense: true,
                      title: Text('${toStr(b['username'])} • ${toInt(b['sms'])} SMS • ${money(b['amount'])}'),
                      subtitle: Text(fmtDate(b['paid_at'] ?? b['created_at'])),
                      trailing: StatusChip(toStr(b['status'])),
                    ),
                  ),
              ],
            ];
          },
        ),
      );
}

// =====================================================================
// CAPTIVE PORTAL VISITORS
// =====================================================================
class PortalVisitorsScreen extends StatefulWidget {
  const PortalVisitorsScreen({super.key});
  @override
  State<PortalVisitorsScreen> createState() => _PortalVisitorsScreenState();
}

class _PortalVisitorsScreenState extends State<PortalVisitorsScreen> {
  String _per = 'today';
  String _by = 'seller';

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: skyBar('Portal Visitors'),
        body: AsyncPage<Map<String, dynamic>>(
          key: ValueKey('$_per$_by'),
          skeleton: const SkeletonDetail(),
          load: () => Api.I.getMap('admin/visitors', {'period': _per, 'by': _by}),
          build: (ctx, d, reload) {
            if (d['ready'] == false) return [const EmptyView('Visitor counting is not ready yet.')];
            final st = toMap(d['stats']);
            final chart = toMap(d['chart']);
            final list = toList(d['list']).map(toMap).toList();
            return [
              _g2([
                StatCard(variant: 's1', icon: FontAwesomeIcons.users, label: 'Phones today', value: '${toInt(st['today'])}', sub: 'New today: ${toInt(st['new_today'])}'),
                StatCard(variant: 's2', icon: FontAwesomeIcons.signal, label: 'On the portal now', value: '${toInt(st['now'])}'),
                StatCard(variant: 's3', icon: FontAwesomeIcons.calendarWeek, label: 'Last 7 / 30 days', value: '${toInt(st['d7'])} / ${toInt(st['d30'])}'),
                StatCard(variant: 's4', icon: FontAwesomeIcons.cartShopping, label: 'Paid (conversion)', value: '${toInt(st['paid'])}', sub: '${toDouble(st['conv']).toStringAsFixed(1)}% of ${toInt(st['unique'])} phones'),
              ]),
              if (chart.isNotEmpty)
                WebCard(
                  title: 'Phones per day',
                  icon: FontAwesomeIcons.chartColumn,
                  child: Bars([for (final e in chart.entries) (e.key.length >= 10 ? e.key.substring(8, 10) : e.key, toDouble(e.value))], color: C.cyan),
                ),
              Wrap(spacing: 8, runSpacing: 8, children: [
                for (final p in [('today', 'Today'), ('7d', '7 days'), ('30d', '30 days'), ('all', 'All')])
                  ChoiceChip(label: Text(p.$2), selected: _per == p.$1, onSelected: (_) => setState(() => _per = p.$1)),
                const SizedBox(width: 10),
                for (final b in [('seller', 'By seller'), ('router', 'By access point')])
                  ChoiceChip(label: Text(b.$2), selected: _by == b.$1, onSelected: (_) => setState(() => _by = b.$1)),
              ]),
              const SizedBox(height: 10),
              if (list.isEmpty)
                const EmptyView('No visitors in this period.')
              else
                GlowCard(
                  child: Column(children: [
                    for (final x in list) _line(toStr(x['name']), '${toInt(x['unique'])} phones • ${toInt(x['visits'])} visits'),
                  ]),
                ),
            ];
          },
        ),
      );
}

// =====================================================================
// STAFF & ROLES (App 1.9, api 1.7.0) — super admin only: admins, moderators and agents with their permissions
// =====================================================================
class StaffScreen extends StatefulWidget {
  const StaffScreen({super.key});
  @override
  State<StaffScreen> createState() => _StaffScreenState();
}

class _StaffScreenState extends State<StaffScreen> {
  int _n = 0;
  static Color _roleColor(String r) => switch (r) { 'super_admin' => C.red, 'admin' => C.brand, 'moderator' => C.amber, _ => C.green };

  Future<void> _edit(Map<String, dynamic> d, [Map<String, dynamic>? st]) async {
    final roles = toList(d['roles']).map(toMap).toList();
    final perms = toList(d['permissions']).map(toMap).toList();
    final isNew = st == null;
    final user = TextEditingController();
    final pw = TextEditingController();
    final name = TextEditingController(text: toStr(st?['full_name']));
    final email = TextEditingController(text: toStr(st?['email']));
    final phone = TextEditingController(text: toStr(st?['phone']));
    var role = toStr(st?['role'], 'moderator');
    var status = toStr(st?['status'], 'active') == 'active' ? 'active' : 'suspended';
    List<String> defs(String r) => toList(roles.firstWhere((x) => x['key'] == r, orElse: () => <String, dynamic>{})['defaults']).map(toStr).toList();
    final sel = <String>{...(isNew ? defs(role) : toList(st!['permissions']).map(toStr))};
    final me = st?['me'] == true;
    final ok = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: C.card,
      builder: (c) => StatefulBuilder(
        builder: (c, set) => Padding(
          padding: EdgeInsets.fromLTRB(18, 16, 18, 18 + MediaQuery.of(c).viewInsets.bottom),
          child: SingleChildScrollView(
            child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
              Text(isNew ? 'Add a staff member' : 'Edit ${toStr(st!['username'])}', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
              const SizedBox(height: 12),
              if (isNew) Field(user, 'Username *'),
              Field(name, 'Full name *'),
              Field(email, 'Email *', keyboard: TextInputType.emailAddress),
              Field(phone, 'Phone *', keyboard: TextInputType.phone, hint: '07XXXXXXXX'),
              if (isNew) Field(pw, 'Password * (8+)', obscure: true),
              labeled(
                'Role',
                DropdownButtonFormField<String>(
                  initialValue: roles.any((x) => x['key'] == role) ? role : (roles.isNotEmpty ? toStr(roles.first['key']) : null),
                  items: [for (final r in roles) DropdownMenuItem(value: toStr(r['key']), child: Text(toStr(r['label'])))],
                  onChanged: (v) => set(() {
                    role = v ?? role;
                    sel
                      ..clear()
                      ..addAll(defs(role));
                  }),
                ),
              ),
              if (!me)
                labeled(
                  'Status',
                  DropdownButtonFormField<String>(
                    initialValue: status,
                    items: const [DropdownMenuItem(value: 'active', child: Text('Active')), DropdownMenuItem(value: 'suspended', child: Text('Suspended'))],
                    onChanged: (v) => set(() => status = v ?? status),
                  ),
                ),
              const Text('Permissions', style: TextStyle(fontWeight: FontWeight.w700)),
              if (role == 'super_admin')
                Padding(padding: const EdgeInsets.symmetric(vertical: 8), child: Text('A super admin has every permission, manages staff and sees the platform earnings.', style: TextStyle(color: C.muted)))
              else
                for (final p in perms)
                  CheckboxListTile(
                    dense: true,
                    contentPadding: EdgeInsets.zero,
                    value: sel.contains(toStr(p['key'])),
                    title: Text(toStr(p['label'])),
                    subtitle: Text(toStr(p['about']), style: TextStyle(color: C.muted, fontSize: 12)),
                    onChanged: (v) => set(() => v == true ? sel.add(toStr(p['key'])) : sel.remove(toStr(p['key']))),
                  ),
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 8),
                child: Text('Managing staff and the overall platform earnings stay with the super admin.', style: TextStyle(color: C.muted, fontSize: 12)),
              ),
              FilledButton(onPressed: () => Navigator.pop(c, true), child: Text(isNew ? 'Create staff account' : 'Save')),
            ]),
          ),
        ),
      ),
    );
    if (ok != true || !mounted) return;
    if (await webAct(context, 'staff_save', {
      'id': isNew ? 0 : st!['id'],
      if (isNew) 'username': user.text.trim(),
      if (isNew) 'password': pw.text,
      'full_name': name.text.trim(),
      'email': email.text.trim(),
      'phone': phone.text.trim(),
      'staff_role': role,
      'status': me ? 'active' : status,
      'perms': sel.join(','),
    })) {
      setState(() => _n++);
    }
  }

  Future<void> _password(Map<String, dynamic> st) async {
    final pw = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (c) => AlertDialog(
        title: Text('New password — ${toStr(st['username'])}'),
        content: Field(pw, 'Password (8+)', obscure: true),
        actions: [TextButton(onPressed: () => Navigator.pop(c, false), child: const Text('Cancel')), FilledButton(onPressed: () => Navigator.pop(c, true), child: const Text('Set'))],
      ),
    );
    if (ok != true || !mounted) return;
    await webAct(context, 'staff_password', {'id': st['id'], 'password': pw.text});
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: skyBar('Staff & roles'),
        body: AsyncPage<Map<String, dynamic>>(
          key: ValueKey(_n),
          skeleton: const SkeletonDetail(),
          load: () => Api.I.getMap('admin/staff'),
          build: (ctx, d, reload) {
            final staff = toList(d['staff']).map(toMap).toList();
            final roles = toList(d['roles']).map(toMap).toList();
            final perms = {for (final p in toList(d['permissions']).map(toMap)) toStr(p['key']): toStr(p['label'])};
            return [
              Text('Only the super admin creates staff. Admins, moderators and agents see only what their permissions allow — never the overall platform earnings.', style: TextStyle(color: C.muted)),
              const SizedBox(height: 10),
              _g2([
                for (final r in roles)
                  StatCard(
                    variant: statFor(_roleColor(toStr(r['key']))),
                    icon: FontAwesomeIcons.userShield,
                    label: toStr(r['label']),
                    value: '${staff.where((s) => s['role'] == r['key']).length}',
                  ),
              ]),
              FilledButton.icon(onPressed: () => _edit(d), icon: const Icon(Icons.person_add_alt_1), label: const Text('Add staff member')),
              const SizedBox(height: 12),
              for (final st in staff)
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(12),
                    child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                      Row(children: [
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                          decoration: BoxDecoration(color: _roleColor(toStr(st['role'])).withValues(alpha: .18), borderRadius: BorderRadius.circular(20)),
                          child: Text(toStr(st['role_label']), style: TextStyle(color: _roleColor(toStr(st['role'])), fontWeight: FontWeight.w800, fontSize: 12)),
                        ),
                        const SizedBox(width: 8),
                        Expanded(child: Text('${toStr(st['username'])}${st['me'] == true ? ' (you)' : ''}', style: const TextStyle(fontWeight: FontWeight.w800))),
                        if (st['status'] != 'active') const Text('Suspended', style: TextStyle(color: C.amber, fontWeight: FontWeight.w700, fontSize: 12)),
                      ]),
                      const SizedBox(height: 4),
                      Text('${toStr(st['full_name'])} • ${toStr(st['phone'])}', style: TextStyle(color: C.muted, fontSize: 12.5)),
                      const SizedBox(height: 4),
                      Text(
                        st['role'] == 'super_admin'
                            ? 'All permissions + staff + platform earnings'
                            : (toList(st['permissions']).isEmpty ? 'No permissions' : toList(st['permissions']).map((p) => perms[toStr(p)] ?? toStr(p)).join(' • ')),
                        style: const TextStyle(fontSize: 12.5),
                      ),
                      Row(mainAxisAlignment: MainAxisAlignment.end, children: [
                        TextButton.icon(onPressed: () => _edit(d, st), icon: const Icon(Icons.edit, size: 18), label: const Text('Edit')),
                        TextButton.icon(onPressed: () => _password(st), icon: const Icon(Icons.key, size: 18), label: const Text('Password')),
                        if (st['me'] != true)
                          TextButton.icon(
                            onPressed: () async {
                              if (!await confirm(context, 'Remove staff', 'Remove ${toStr(st['username'])} from the staff? The account becomes a suspended seller account.', ok: 'Remove', danger: true)) return;
                              if (!context.mounted) return;
                              if (await webAct(context, 'staff_delete', {'id': st['id']})) setState(() => _n++);
                            },
                            icon: const Icon(Icons.person_remove, size: 18, color: C.red),
                            label: const Text('Remove', style: TextStyle(color: C.red)),
                          ),
                      ]),
                    ]),
                  ),
                ),
            ];
          },
        ),
      );
}
