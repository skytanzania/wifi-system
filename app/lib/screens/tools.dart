// App 1.7 — native screens for the website's extra pages (API + Dart, no web view):
// Goals, Bandwidth Intelligence, AI Network Monitoring, Uptime & SLA, WiFi Name Approvals,
// Voucher Manager, Voucher Abuse Guard, Portal Themes, Export & Backup, Two-step Login, Developer API.
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';
import 'package:pdf/pdf.dart';
import 'package:pdf/widgets.dart' as pw;
import 'package:printing/printing.dart';
import 'package:qr_flutter/qr_flutter.dart';

import '../api.dart';
import '../main.dart';
import '../ui.dart';
import 'home.dart';

/// A website form action (POST action {act, …}) → popup with the website's message. True when it worked.
Future<bool> webAct(BuildContext context, String act, [Map<String, dynamic>? body, bool popup = true]) async {
  final r = await runAction(context, 'action', {'act': act, ...?body}, popup: popup);
  return r != null && r.ok;
}

Widget _grid2(List<Widget> c) => Column(children: [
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

Widget _note(String t, {IconData icon = Icons.info_outline}) => Padding(
      padding: const EdgeInsets.fromLTRB(2, 4, 2, 12),
      child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Icon(icon, size: 16, color: C.muted),
        const SizedBox(width: 8),
        Expanded(child: Text(t, style: TextStyle(color: C.muted, fontSize: 12.5))),
      ]),
    );

Widget _bar(double pct, Color c, {String? label, double h = 14}) => ClipRRect(
      borderRadius: BorderRadius.circular(8),
      child: Stack(alignment: Alignment.center, children: [
        LinearProgressIndicator(value: (pct / 100).clamp(0.0, 1.0), minHeight: h, backgroundColor: C.card3, color: c),
        if (label != null) Text(label, style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: Colors.white)),
      ]),
    );

Widget _row(String a, String b, {Color? color, bool bold = false}) => Padding(
      padding: const EdgeInsets.symmetric(vertical: 5),
      child: Row(children: [
        Expanded(child: Text(a, style: TextStyle(color: C.text, fontSize: 13))),
        Text(b, style: TextStyle(color: color ?? C.text, fontWeight: bold ? FontWeight.w800 : FontWeight.w600, fontSize: 13)),
      ]),
    );

Color _scoreColor(num v, {num good = 80, num ok = 50}) => v >= good ? C.green : (v >= ok ? C.amber : C.red);

// =====================================================================
// GOALS & TARGETS
// =====================================================================
class GoalsScreen extends StatefulWidget {
  const GoalsScreen({super.key});
  @override
  State<GoalsScreen> createState() => _GoalsScreenState();
}

class _GoalsScreenState extends State<GoalsScreen> {
  final _k = GlobalKey<AsyncPageState<Map<String, dynamic>>>();
  final _t = TextEditingController();

  Future<void> _save() async {
    if (await webAct(context, 'goal_save', {'target': _t.text.replaceAll(RegExp(r'\D'), '')})) _k.currentState?.reload();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: skyBar('Goals & Targets'),
        body: AsyncPage<Map<String, dynamic>>(
          key: _k,
          skeleton: const SkeletonDetail(),
          load: () => Api.I.getMap('goals'),
          build: (ctx, d, reload) {
            final target = toDouble(d['target']);
            final pct = toInt(d['pct']);
            final proj = toDouble(d['proj']);
            if (_t.text.isEmpty && target > 0) _t.text = '${target.round()}';
            final col = pct >= 100 ? C.green : (proj >= target ? C.cyan : C.amber);
            return [
              _note('Set a monthly sales target and follow your progress.'),
              GlowCard(
                child: Row(crossAxisAlignment: CrossAxisAlignment.end, children: [
                  Expanded(child: Field(_t, 'Monthly target ($currency)', keyboard: TextInputType.number, icon: FontAwesomeIcons.bullseye)),
                  const SizedBox(width: 10),
                  Padding(padding: const EdgeInsets.only(bottom: 14), child: FilledButton(onPressed: _save, child: const Text('Save'))),
                ]),
              ),
              const SizedBox(height: 12),
              if (target <= 0)
                const EmptyView('No target yet — enter one above.', icon: Icons.flag_outlined)
              else ...[
                GlowCard(
                  glow: col,
                  child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                    Row(children: [
                      Expanded(child: Text('${money(d['earned'])} / ${money(target)}', style: const TextStyle(fontWeight: FontWeight.w800))),
                      Text('$pct%', style: TextStyle(fontWeight: FontWeight.w900, color: col)),
                    ]),
                    const SizedBox(height: 8),
                    _bar(pct.toDouble(), col, h: 18),
                    const SizedBox(height: 8),
                    Text(pct >= 100 ? 'Target reached — well done!' : (proj >= target ? 'On track to reach the target' : 'Behind — sell more per day to reach it'),
                        style: TextStyle(color: col, fontWeight: FontWeight.w700)),
                  ]),
                ),
                const SizedBox(height: 12),
                _grid2([
                  StatCard(variant: 's3', icon: FontAwesomeIcons.flagCheckered, label: 'Left to reach', value: money(d['left_amt'])),
                  StatCard(variant: 's5', icon: FontAwesomeIcons.calendarDay, label: 'Days left', value: '${toInt(d['days_left'])}'),
                  StatCard(variant: 's2', icon: FontAwesomeIcons.gaugeHigh, label: 'Needed per day', value: money(d['need_day']), sub: 'Average so far: ${money(d['avg'])}'),
                  StatCard(variant: 's4', icon: FontAwesomeIcons.chartLine, label: 'Projected month', value: money(proj)),
                ]),
              ],
              WebCard(
                title: 'Streak & badges',
                icon: FontAwesomeIcons.fire,
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Text('${toInt(d['streak'])} day(s) in a row with sales', style: const TextStyle(fontWeight: FontWeight.w700)),
                  const SizedBox(height: 10),
                  Wrap(spacing: 8, runSpacing: 8, children: [
                    for (final b in toList(d['badges']).map(toMap))
                      Chip(
                        avatar: Icon(Icons.military_tech, size: 18, color: pct >= toInt(b['pct']) ? C.green : C.muted),
                        label: Text(toStr(b['label'])),
                      ),
                  ]),
                ]),
              ),
            ];
          },
        ),
      );
}

// =====================================================================
// BANDWIDTH INTELLIGENCE
// =====================================================================
class BandwidthScreen extends StatelessWidget {
  const BandwidthScreen({super.key});
  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: skyBar('Bandwidth Intelligence'),
        body: AsyncPage<Map<String, dynamic>>(
          skeleton: const SkeletonDashboard(),
          load: () => Api.I.getMap('analytics/bandwidth'),
          build: (ctx, d, reload) {
            final t = toMap(d['totals']);
            final daily = toMap(d['daily']);
            final hours = toMap(toMap(d['hourly'])['hours']);
            final hList = toList(toMap(d['hourly'])['hours']);
            final top = toList(d['top_users']).map(toMap).toList();
            final rts = toList(d['routers']).map(toMap).toList();
            final pk = toList(d['packages']).map(toMap).toList();
            final ins = toList(d['insights']).map(toMap).toList();
            double tot(String a, String b) => toDouble(t[a]) + toDouble(t[b]);
            final hourVals = hList.isNotEmpty ? hList.map(toDouble).toList() : [for (var i = 0; i < 24; i++) toDouble(hours['$i'])];
            return [
              _grid2([
                StatCard(variant: 's1', icon: FontAwesomeIcons.clock, label: 'Last 24 hours', value: fmtBytes(tot('d1', 'u1')), sub: '↓ ${fmtBytes(t['d1'])} • ↑ ${fmtBytes(t['u1'])}'),
                StatCard(variant: 's2', icon: FontAwesomeIcons.calendarWeek, label: 'Last 7 days', value: fmtBytes(tot('d7', 'u7')), sub: '↓ ${fmtBytes(t['d7'])} • ↑ ${fmtBytes(t['u7'])}'),
                StatCard(variant: 's3', icon: FontAwesomeIcons.calendar, label: 'Last 30 days', value: fmtBytes(tot('d30', 'u30')), sub: '↓ ${fmtBytes(t['d30'])} • ↑ ${fmtBytes(t['u30'])}'),
                StatCard(
                    variant: 's4',
                    icon: FontAwesomeIcons.users,
                    label: 'Users (7 days)',
                    value: '${toInt(t['users7'])}',
                    sub: '${toInt(t['sessions7'])} sessions${t['trend'] != null ? ' • ${toDouble(t['trend']) >= 0 ? '▲' : '▼'} ${toDouble(t['trend']).abs().toStringAsFixed(0)}%' : ''}'),
              ]),
              if (ins.isNotEmpty)
                WebCard(
                  title: 'Insights',
                  icon: FontAwesomeIcons.lightbulb,
                  child: Column(children: [
                    for (final i in ins)
                      Padding(
                        padding: const EdgeInsets.only(bottom: 8),
                        child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
                          Icon(i['level'] == 'warn' ? Icons.warning_amber_rounded : Icons.info_outline, size: 18, color: i['level'] == 'warn' ? C.amber : C.cyan),
                          const SizedBox(width: 8),
                          Expanded(child: Text(toStr(i['text']), style: const TextStyle(fontSize: 13))),
                        ]),
                      ),
                  ]),
                ),
              if (daily.isNotEmpty)
                WebCard(
                  title: 'Data per day (MB)',
                  icon: FontAwesomeIcons.chartColumn,
                  child: Bars([
                    for (final e in daily.entries) (e.key.length >= 10 ? e.key.substring(8, 10) : e.key, (toDouble(toMap(e.value)['d']) + toDouble(toMap(e.value)['u'])) / 1048576)
                  ], color: C.cyan),
                ),
              WebCard(
                title: 'Data per hour of the day (MB, last 7 days) • peak ${toInt(toMap(d['hourly'])['peak']).toString().padLeft(2, '0')}:00',
                icon: FontAwesomeIcons.clock,
                child: Bars([for (var i = 0; i < hourVals.length; i++) (i % 3 == 0 ? i.toString().padLeft(2, '0') : '', hourVals[i] / 1048576)], color: C.brand2, height: 100),
              ),
              WebCard(
                title: 'Top users (30 days)',
                icon: FontAwesomeIcons.rankingStar,
                child: top.isEmpty
                    ? Text('No data yet.', style: TextStyle(color: C.muted))
                    : Column(children: [
                        for (final r in top)
                          _row('${toStr(r['code']).isNotEmpty ? toStr(r['code']) : toStr(r['mac']).replaceAll(':', '-')} • ${fmtSecs(r['secs'])}', fmtBytes(r['b']), bold: true),
                      ]),
              ),
              WebCard(
                title: 'Routers (30 days)',
                icon: FontAwesomeIcons.towerBroadcast,
                child: rts.isEmpty
                    ? Text('No data yet.', style: TextStyle(color: C.muted))
                    : Column(children: [
                        for (final r in rts) _row('${toStr(r['device_name'])} • ${toInt(r['users'])} users', '↓ ${fmtBytes(r['d'])}  ↑ ${fmtBytes(r['u'])}'),
                      ]),
              ),
              WebCard(
                title: 'Packages (30 days)',
                icon: FontAwesomeIcons.box,
                child: pk.isEmpty
                    ? Text('No data yet.', style: TextStyle(color: C.muted))
                    : Column(children: [
                        for (final r in pk)
                          _row('${toStr(r['name'])} • ${toInt(r['vouchers'])} vouchers${r['avg'] != null ? ' • avg ${fmtBytes(r['avg'])}' : ''}', fmtBytes(r['bytes']), bold: true),
                      ]),
              ),
            ];
          },
        ),
      );
}

// =====================================================================
// AI NETWORK MONITORING
// =====================================================================
class NetmonScreen extends StatefulWidget {
  const NetmonScreen({super.key});
  @override
  State<NetmonScreen> createState() => _NetmonScreenState();
}

class _NetmonScreenState extends State<NetmonScreen> {
  final _k = GlobalKey<AsyncPageState<Map<String, dynamic>>>();

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: skyBar('AI Network Monitoring', actions: [
          IconButton(
            tooltip: 'Analyse now',
            icon: const FaIcon(FontAwesomeIcons.magnifyingGlassChart, size: 18),
            onPressed: () async {
              if (await webAct(context, 'netmon_run')) _k.currentState?.reload();
            },
          ),
        ]),
        body: AsyncPage<Map<String, dynamic>>(
          key: _k,
          skeleton: const SkeletonDetail(),
          load: () => Api.I.getMap('monitor/status'),
          build: (ctx, d, reload) {
            final score = toInt(d['overall'], 100);
            final open = toList(d['open']).map(toMap).toList();
            final rts = toList(d['routers']).map(toMap).toList();
            return [
              _grid2([
                StatCard(variant: 's3', icon: FontAwesomeIcons.heartPulse, label: 'Health score', value: '$score/100', sub: score >= 80 ? 'Good' : (score >= 50 ? 'Needs attention' : 'Poor')),
                StatCard(variant: 's5', icon: FontAwesomeIcons.triangleExclamation, label: 'Findings', value: '${open.length}', sub: 'Last check: ${fmtDate(d['checked_at'])}'),
              ]),
              if (d['enabled'] == false) _note('Automatic monitoring is switched off by the administrator.', icon: Icons.pause_circle_outline),
              _note('Learns what is normal for each router and reports what is not: router silent, sudden surge or drop of customers, one user eating the line, many failed logins, huge downloads.'),
              const SectionTitle('Findings'),
              if (open.isEmpty)
                GlowCard(glow: C.green, child: Row(children: [const Icon(Icons.check_circle, color: C.green), const SizedBox(width: 10), Expanded(child: Text('No problems found.', style: TextStyle(color: C.text)))]))
              else
                for (final e in open)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 8),
                    child: GlowCard(
                      glow: e['severity'] == 'crit' ? C.red : (e['severity'] == 'warn' ? C.amber : C.cyan),
                      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                        Row(children: [
                          StatusChip(e['severity'] == 'crit' ? 'failed' : (e['severity'] == 'warn' ? 'pending' : 'active'), label: toStr(e['severity']).toUpperCase()),
                          const SizedBox(width: 8),
                          Expanded(child: Text(toStr(e['title']), style: const TextStyle(fontWeight: FontWeight.w800))),
                        ]),
                        const SizedBox(height: 6),
                        Text(toStr(e['detail']), style: const TextStyle(fontSize: 13)),
                        const SizedBox(height: 4),
                        Text('Advice: ${toStr(e['advice'])} • since ${fmtDate(e['since'])}', style: TextStyle(color: C.muted, fontSize: 12)),
                      ]),
                    ),
                  ),
              const SectionTitle('Routers'),
              if (rts.isEmpty)
                const EmptyView('Not analysed yet — tap the search icon above.')
              else
                GlowCard(
                  child: Column(children: [
                    for (final r in rts)
                      Padding(
                        padding: const EdgeInsets.symmetric(vertical: 6),
                        child: Row(children: [
                          Expanded(flex: 4, child: Text(toStr(r['name']), style: const TextStyle(fontWeight: FontWeight.w700))),
                          Expanded(flex: 5, child: _bar(toDouble(r['score']), _scoreColor(toDouble(r['score'])), label: '${toInt(r['score'])}')),
                        ]),
                      ),
                  ]),
                ),
            ];
          },
        ),
      );
}

// =====================================================================
// UPTIME & SLA
// =====================================================================
class SlaScreen extends StatefulWidget {
  const SlaScreen({super.key});
  @override
  State<SlaScreen> createState() => _SlaScreenState();
}

class _SlaScreenState extends State<SlaScreen> {
  int _days = 30;

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: skyBar('Uptime & SLA'),
        body: AsyncPage<Map<String, dynamic>>(
          key: ValueKey(_days),
          skeleton: const SkeletonDetail(),
          load: () => Api.I.getMap('sla', {'days': _days}),
          build: (ctx, d, reload) {
            final rs = toList(d['routers']).map(toMap).toList();
            final avg = toDouble(d['average'], 100);
            Color c(num v) => _scoreColor(v, good: 99, ok: 95);
            return [
              _note('How long each router was online. Outages are found from the RADIUS and controller signals.'),
              SegmentedButton<int>(
                segments: const [ButtonSegment(value: 7, label: Text('7 days')), ButtonSegment(value: 30, label: Text('30 days')), ButtonSegment(value: 90, label: Text('90 days'))],
                selected: {_days},
                onSelectionChanged: (s) => setState(() => _days = s.first),
              ),
              const SizedBox(height: 12),
              _grid2([
                StatCard(variant: 's3', icon: FontAwesomeIcons.chartLine, label: 'Average uptime', value: '${avg.toStringAsFixed(2)}%', sub: 'Grade ${toStr(d['grade'])}'),
                StatCard(variant: 's5', icon: FontAwesomeIcons.plugCircleXmark, label: 'Outages', value: '${toInt(d['outages'])}'),
                StatCard(variant: 's2', icon: FontAwesomeIcons.hourglassHalf, label: 'Total downtime', value: fmtSecs(d['down'])),
              ]),
              if (rs.isEmpty)
                const EmptyView('No routers yet.')
              else
                for (final r in rs)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 8),
                    child: GlowCard(
                      glow: c(toDouble(r['uptime'])),
                      child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                        Row(children: [
                          Expanded(
                              child: Text('${toStr(r['name'])}${Session.isAdmin && toStr(r['seller']).isNotEmpty ? ' • ${toStr(r['seller'])}' : ''}',
                                  style: const TextStyle(fontWeight: FontWeight.w800))),
                          StatusChip(toDouble(r['uptime']) >= 99 ? 'active' : (toDouble(r['uptime']) >= 95 ? 'pending' : 'failed'), label: toStr(r['grade'])),
                        ]),
                        const SizedBox(height: 8),
                        _bar(toDouble(r['uptime']), c(toDouble(r['uptime'])), label: '${toDouble(r['uptime']).toStringAsFixed(2)}%', h: 16),
                        const SizedBox(height: 6),
                        Text('${toInt(r['outages'])} outage(s) • longest ${toInt(r['longest']) > 0 ? fmtSecs(r['longest']) : '—'} • back online in ${toInt(r['mttr']) > 0 ? fmtSecs(r['mttr']) : '—'}',
                            style: TextStyle(color: C.muted, fontSize: 12)),
                      ]),
                    ),
                  ),
            ];
          },
        ),
      );
}

// =====================================================================
// WIFI NAME APPROVALS
// =====================================================================
class SsidRequestsScreen extends StatefulWidget {
  const SsidRequestsScreen({super.key});
  @override
  State<SsidRequestsScreen> createState() => _SsidRequestsScreenState();
}

class _SsidRequestsScreenState extends State<SsidRequestsScreen> {
  String _st = 'pending';
  int _n = 0;

  Future<void> _decide(Map<String, dynamic> r, bool ok) async {
    final note = ok ? '' : (await askText(context, 'Reject ${toStr(r['name'])}', label: 'Reason (optional)') ?? '');
    if (!mounted) return;
    if (await webAct(context, 'ssid_req_decide', {'id': r['id'], 'decision': ok ? 'approve' : 'reject', 'note': note})) setState(() => _n++);
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: skyBar('WiFi Name Approvals'),
        body: AsyncPage<Map<String, dynamic>>(
          key: ValueKey('$_st$_n'),
          skeleton: const SkeletonDetail(),
          load: () => Api.I.getMap('ssid_requests', {'status': _st}),
          build: (ctx, d, reload) {
            final rows = toList(d['items']).map(toMap).toList();
            return [
              _note(Session.isAdmin
                  ? 'Sellers\' new WiFi names wait here. Approve = created in Omada.'
                  : 'New WiFi names are checked by the administrator before they go live.'),
              Wrap(spacing: 8, children: [
                for (final s in ['pending', 'approved', 'rejected', 'all'])
                  ChoiceChip(label: Text(cap(s)), selected: _st == s, onSelected: (_) => setState(() => _st = s)),
              ]),
              const SizedBox(height: 10),
              if (rows.isEmpty)
                const EmptyView('Nothing here.')
              else
                for (final r in rows)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 8),
                    child: GlowCard(
                      glow: statusColor(toStr(r['status'])),
                      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                        Row(children: [
                          Expanded(child: Text(toStr(r['name']), style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15))),
                          StatusChip(toStr(r['status'])),
                        ]),
                        const SizedBox(height: 4),
                        Text(
                            '${cap(toStr(r['ssid_type']))} • ${r['target'] == 'all' ? 'All routers' : toStr(r['device_name'], '—')}${Session.isAdmin ? ' • ${toStr(r['seller_name'])}' : ''} • ${fmtDate(r['created_at'])}',
                            style: TextStyle(color: C.muted, fontSize: 12.5)),
                        if (toStr(r['admin_note']).isNotEmpty || toStr(r['result']).isNotEmpty)
                          Text(toStr(r['admin_note']).isNotEmpty ? toStr(r['admin_note']) : toStr(r['result']), style: TextStyle(color: C.muted, fontSize: 12)),
                        if (r['status'] == 'pending') ...[
                          const SizedBox(height: 8),
                          Row(mainAxisAlignment: MainAxisAlignment.end, children: [
                            if (Session.isAdmin) ...[
                              OutlinedButton(onPressed: () => _decide(r, false), child: const Text('Reject')),
                              const SizedBox(width: 8),
                              FilledButton(onPressed: () => _decide(r, true), child: const Text('Approve')),
                            ] else
                              OutlinedButton(
                                onPressed: () async {
                                  if (await webAct(context, 'ssid_req_cancel', {'id': r['id']})) setState(() => _n++);
                                },
                                child: const Text('Cancel request'),
                              ),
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
// VOUCHER MANAGER
// =====================================================================
class VoucherManagerScreen extends StatefulWidget {
  final int id;
  const VoucherManagerScreen({super.key, this.id = 0});
  @override
  State<VoucherManagerScreen> createState() => _VoucherManagerScreenState();
}

class _VoucherManagerScreenState extends State<VoucherManagerScreen> {
  final _q = TextEditingController();
  int _id = 0;
  String _search = '';
  int _n = 0;

  @override
  void initState() {
    super.initState();
    _id = widget.id;
  }

  Future<void> _op(String op, [Map<String, dynamic>? extra, bool ask = true]) async {
    if (ask && !await confirm(context, 'Voucher', 'Are you sure?', ok: 'Yes')) return;
    if (!mounted) return;
    if (await webAct(context, 'vm_do', {'id': _id, 'op': op, ...?extra})) setState(() => _n++);
  }

  Future<void> _speed(Map<String, dynamic> v) async {
    final down = TextEditingController(text: toStr(v['speed_down_mbps'], '0'));
    final up = TextEditingController(text: toStr(v['speed_up_mbps'], '0'));
    final ok = await showDialog<bool>(
      context: context,
      builder: (c) => AlertDialog(
        title: const Text('Speed of this voucher'),
        content: Column(mainAxisSize: MainAxisSize.min, children: [
          Field(down, 'Download Mbps (0 = no limit)', keyboard: const TextInputType.numberWithOptions(decimal: true)),
          Field(up, 'Upload Mbps', keyboard: const TextInputType.numberWithOptions(decimal: true)),
        ]),
        actions: [
          TextButton(onPressed: () => Navigator.pop(c, null), child: const Text('Close')),
          TextButton(onPressed: () => Navigator.pop(c, false), child: const Text('Back to package speed')),
          FilledButton(onPressed: () => Navigator.pop(c, true), child: const Text('Set')),
        ],
      ),
    );
    if (ok == null || !mounted) return;
    await _op(ok ? 'speed' : 'speed_reset', {'down': toDouble(down.text), 'up': toDouble(up.text)}, false);
  }

  Future<void> _addTime() async {
    final m = TextEditingController();
    var unit = 60;
    final ok = await showDialog<bool>(
      context: context,
      builder: (c) => StatefulBuilder(
        builder: (c, set) => AlertDialog(
          title: const Text('Add time'),
          content: Column(mainAxisSize: MainAxisSize.min, children: [
            Field(m, 'How much', keyboard: TextInputType.number),
            DropdownButtonFormField<int>(
              initialValue: unit,
              items: const [DropdownMenuItem(value: 1, child: Text('Minutes')), DropdownMenuItem(value: 60, child: Text('Hours')), DropdownMenuItem(value: 1440, child: Text('Days'))],
              onChanged: (v) => set(() => unit = v ?? 60),
            ),
          ]),
          actions: [TextButton(onPressed: () => Navigator.pop(c, false), child: const Text('Cancel')), FilledButton(onPressed: () => Navigator.pop(c, true), child: const Text('Add'))],
        ),
      ),
    );
    if (ok != true || toInt(m.text) <= 0 || !mounted) return;
    await _op('add_time', {'minutes': toInt(m.text), 'unit': unit}, false);
  }

  Widget _detail(Map<String, dynamic> d) {
    final v = toMap(d['voucher']);
    final st = toStr(v['status']);
    final banned = st == 'blocked' || st == 'cancelled';
    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      TextButton.icon(onPressed: () => setState(() => _id = 0), icon: const Icon(Icons.arrow_back, size: 18), label: const Text('Back to search')),
      GlowCard(
        glow: statusColor(st),
        child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          Row(children: [
            Expanded(child: SelectableText(toStr(v['code']), style: const TextStyle(fontFamily: kMono, fontSize: 22, fontWeight: FontWeight.w900))),
            StatusChip(st),
          ]),
          const SizedBox(height: 8),
          KV('Package', '${toStr(v['package_name'])} • ${money(v['price'])}'),
          KV('Time left', toInt(d['remaining']) > 0 ? fmtSecs(d['remaining']) : '—'),
          KV('First use', fmtDate(v['first_used_at'])),
          KV('Ends', fmtDate(d['ends_at'])),
          KV('Speed now', toStr(d['speed_label'])),
          KV('Data', '${fmtBytes(v['data_used_bytes'])}${toInt(v['data_limit_mb']) > 0 ? ' / ${fmtBytes(toDouble(v['data_limit_mb']) * 1048576)}' : ''}'),
          if (toStr(v['sold_to_phone']).isNotEmpty) KV('Phone', toStr(v['sold_to_phone']), copy: true),
          if (toStr(v['ssid_lock']).isNotEmpty) KV('WiFi', toStr(v['ssid_lock'])),
          if (Session.isAdmin) KV('Seller', toStr(v['seller_name'])),
        ]),
      ),
      const SectionTitle('Actions'),
      Wrap(spacing: 8, runSpacing: 8, children: [
        if (banned)
          FilledButton.icon(onPressed: () => _op('unban'), icon: const Icon(Icons.lock_open), label: const Text('Unban'))
        else
          FilledButton.icon(style: FilledButton.styleFrom(backgroundColor: C.red), onPressed: () => _op('ban'), icon: const Icon(Icons.block), label: const Text('Ban')),
        OutlinedButton.icon(onPressed: () => _op('disconnect'), icon: const Icon(Icons.power_off_outlined), label: const Text('Disconnect')),
        OutlinedButton.icon(onPressed: () => _op('reset_lock'), icon: const Icon(Icons.phonelink_erase), label: const Text('Reset phone lock')),
        if (st != 'cancelled') OutlinedButton.icon(onPressed: () => _op('cancel'), icon: const Icon(Icons.close), label: const Text('Cancel voucher')),
        OutlinedButton.icon(onPressed: () => _speed(v), icon: const Icon(Icons.speed), label: const Text('Speed')),
        OutlinedButton.icon(onPressed: _addTime, icon: const Icon(Icons.more_time), label: const Text('Add time')),
      ]),
      if (toList(d['devices']).isNotEmpty) ...[
        const SectionTitle('Phones'),
        GlowCard(
            child: Column(children: [
          for (final x in toList(d['devices']).map(toMap)) _row(toStr(x['mac']).replaceAll(':', '-'), 'last ${fmtDate(x['last_seen'])}'),
        ])),
      ],
      if (toList(d['sessions']).isNotEmpty) ...[
        const SectionTitle('Last sessions'),
        GlowCard(
            child: Column(children: [
          for (final x in toList(d['sessions']).map(toMap))
            _row('${fmtDate(x['started_at'])} • ${toStr(x['mac']).replaceAll(':', '-')}',
                '${fmtSecs(x['session_time'])} • ${fmtBytes(toDouble(x['bytes_in']) + toDouble(x['bytes_out']))}'),
        ])),
      ],
    ]);
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: skyBar('Voucher Manager'),
        body: AsyncPage<Map<String, dynamic>>(
          key: ValueKey('$_id|$_search|$_n'),
          skeleton: const SkeletonDetail(),
          load: () async {
            if (_id > 0) return Api.I.getMap('voucher_manager', {'id': _id});
            if (_search.isEmpty) return <String, dynamic>{};
            return Api.I.getMap('voucher_manager', {'q': _search});
          },
          build: (ctx, d, reload) {
            if (d['voucher'] != null) {
              final vid = toInt(toMap(d['voucher'])['id']);
              if (_id != vid) WidgetsBinding.instance.addPostFrameCallback((_) { if (mounted) setState(() => _id = vid); });
              return [_detail(d)];
            }
            final items = toList(d['items']).map(toMap).toList();
            return [
              TextField(
                controller: _q,
                textInputAction: TextInputAction.search,
                style: const TextStyle(fontFamily: kMono),
                decoration: InputDecoration(
                  hintText: 'ABC123 • 0712345678 • AA-BB-CC-DD-EE-FF',
                  prefixIcon: const Icon(Icons.search),
                  suffixIcon: IconButton(icon: const Icon(Icons.arrow_forward), onPressed: () => setState(() => _search = _q.text.trim())),
                ),
                onSubmitted: (v) => setState(() => _search = v.trim()),
              ),
              _note('Find any voucher by its code, the customer\'s phone number or the phone\'s MAC — then ban, unban, disconnect, change speed or add time.'),
              if (_search.isNotEmpty && items.isEmpty) const EmptyView('No voucher found.'),
              for (final r in items)
                Card(
                  child: ListTile(
                    title: Text(toStr(r['code']), style: const TextStyle(fontFamily: kMono, fontWeight: FontWeight.w800)),
                    subtitle: Text('${toStr(r['package_name'])}${toStr(r['sold_to_phone']).isNotEmpty ? ' • ${toStr(r['sold_to_phone'])}' : ''}'),
                    trailing: StatusChip(toStr(r['status'])),
                    onTap: () => setState(() => _id = toInt(r['id'])),
                  ),
                ),
            ];
          },
        ),
      );
}

// =====================================================================
// VOUCHER ABUSE GUARD
// =====================================================================
class AbuseScreen extends StatefulWidget {
  const AbuseScreen({super.key});
  @override
  State<AbuseScreen> createState() => _AbuseScreenState();
}

class _AbuseScreenState extends State<AbuseScreen> {
  int _n = 0;
  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: skyBar('Voucher Abuse Guard'),
        body: AsyncPage<Map<String, dynamic>>(
          key: ValueKey(_n),
          skeleton: const SkeletonDetail(),
          load: () => Api.I.getMap('abuse'),
          build: (ctx, d, reload) {
            final rows = toList(d['items']).map(toMap).toList();
            return [
              _note('Vouchers used by more phones than they allow (last 7 days) — shared or resold codes.'),
              StatCard(variant: rows.isEmpty ? 's3' : 's5', icon: FontAwesomeIcons.userSecret, label: 'Shared vouchers', value: '${rows.length}'),
              const SizedBox(height: 10),
              if (rows.isEmpty)
                GlowCard(glow: C.green, child: Row(children: [const Icon(Icons.check_circle, color: C.green), const SizedBox(width: 10), Expanded(child: Text('No shared vouchers found.', style: TextStyle(color: C.text)))]))
              else
                for (final r in rows)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 8),
                    child: GlowCard(
                      glow: C.red,
                      child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                        Row(children: [
                          Expanded(child: Text(toStr(r['code']), style: const TextStyle(fontFamily: kMono, fontWeight: FontWeight.w900, fontSize: 16))),
                          StatusChip('failed', label: '${toInt(r['macs'])} phones / ${toInt(r['allowed'])} allowed'),
                        ]),
                        Text('${toStr(r['pkg'])}${Session.isAdmin ? ' • ${toStr(r['seller_name'])}' : ''} • last ${fmtDate(r['last_seen'])}', style: TextStyle(color: C.muted, fontSize: 12.5)),
                        const SizedBox(height: 8),
                        Row(mainAxisAlignment: MainAxisAlignment.end, children: [
                          OutlinedButton(onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => VoucherManagerScreen(id: toInt(r['id'])))), child: const Text('Open')),
                          const SizedBox(width: 8),
                          FilledButton.icon(
                            style: FilledButton.styleFrom(backgroundColor: C.red),
                            onPressed: () async {
                              if (!await confirm(context, 'Ban ${toStr(r['code'])}', 'The voucher stops working on every phone.', ok: 'Ban', danger: true)) return;
                              if (!context.mounted) return;
                              if (await webAct(context, 'abuse_ban', {'id': r['id']})) setState(() => _n++);
                            },
                            icon: const Icon(Icons.block, size: 18),
                            label: const Text('Ban'),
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

// =====================================================================
// PORTAL THEMES
// =====================================================================
class PortalThemeScreen extends StatefulWidget {
  const PortalThemeScreen({super.key});
  @override
  State<PortalThemeScreen> createState() => _PortalThemeScreenState();
}

class _PortalThemeScreenState extends State<PortalThemeScreen> {
  Map<String, dynamic>? _d;
  Object? _err;
  String _preset = 'custom';
  Map<String, String> _c = {};
  Map<String, String> _l = {};
  bool _platform = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final d = await Api.I.getMap('portal_theme');
      final cur = toMap(d['current']);
      setState(() {
        _d = d;
        _err = null;
        _preset = toStr(cur['preset'], 'custom');
        _c = toMap(cur['c']).map((k, v) => MapEntry(k, toStr(v)));
        _l = toMap(cur['l']).map((k, v) => MapEntry(k, toStr(v)));
      });
    } catch (e) {
      setState(() => _err = e);
    }
  }

  Color _col(String hex) {
    final h = hex.replaceAll('#', '');
    return Color(int.tryParse(h.length == 6 ? 'FF$h' : 'FF5B8CFF', radix: 16) ?? 0xFF5B8CFF);
  }

  Future<void> _pick(String key, String label) async {
    final c = TextEditingController(text: _c[key] ?? '#5b8cff');
    const swatch = ['#5b8cff', '#8b5cf6', '#06b6d4', '#3b82f6', '#22c55e', '#14b8a6', '#f59e0b', '#f97316', '#ec4899', '#ef4444', '#eef2f9', '#ffffff', '#0e1524', '#05080f', '#111827', '#1f2937'];
    final v = await showDialog<String>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(label),
        content: Column(mainAxisSize: MainAxisSize.min, children: [
          Wrap(spacing: 8, runSpacing: 8, children: [
            for (final s in swatch)
              InkWell(
                onTap: () => Navigator.pop(ctx, s),
                child: Container(width: 34, height: 34, decoration: BoxDecoration(color: _col(s), borderRadius: BorderRadius.circular(8), border: Border.all(color: C.line2))),
              ),
          ]),
          const SizedBox(height: 12),
          TextField(controller: c, decoration: const InputDecoration(labelText: 'Colour code', hintText: '#22c55e')),
        ]),
        actions: [TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Cancel')), FilledButton(onPressed: () => Navigator.pop(ctx, c.text.trim()), child: const Text('OK'))],
      ),
    );
    if (v != null && RegExp(r'^#[0-9a-fA-F]{6}$').hasMatch(v)) setState(() { _c[key] = v.toLowerCase(); _preset = 'custom'; });
  }

  Future<void> _save({bool reset = false}) async {
    if (reset && !await confirm(context, 'Reset theme', 'Go back to the default look?')) return;
    if (!mounted) return;
    if (await webAct(context, 'portal_theme_save', {
      'preset': _preset,
      'c': _c,
      'l': _l,
      if (reset) 'reset': 1,
      if (_platform) 'platform': 1,
    })) {
      _load();
    }
  }

  Widget _preview() {
    final dark = _l['mode'] != 'light';
    final bg = _col(_c['bg'] ?? '#05080f');
    final card = _col(_c['card'] ?? '#0e1524');
    final txt = _col(_c['txt'] ?? '#eef2f9');
    final r = _l['radius'] == 'sharp' ? 4.0 : (_l['radius'] == 'pill' ? 24.0 : 12.0);
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: dark ? bg : Colors.white,
        gradient: _l['bgfx'] == 'gradient' ? LinearGradient(colors: [bg, _col(_c['pri2'] ?? '#8b5cf6').withValues(alpha: .5)]) : null,
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        Text('SKY WIFI', textAlign: TextAlign.center, style: TextStyle(color: _col(_c['pri'] ?? '#5b8cff'), fontWeight: FontWeight.w900, fontSize: 18)),
        const SizedBox(height: 10),
        for (final p in ['Saa 1 • 500', 'Siku 1 • 1,000'])
          Container(
            margin: const EdgeInsets.only(bottom: 8),
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: _l['card'] == 'outline' ? Colors.transparent : card,
              borderRadius: BorderRadius.circular(r),
              border: Border.all(color: _col(_c['pri'] ?? '#5b8cff').withValues(alpha: .5)),
            ),
            child: Text(p, style: TextStyle(color: dark ? txt : Colors.black87, fontWeight: FontWeight.w700)),
          ),
        Container(
          padding: const EdgeInsets.symmetric(vertical: 11),
          decoration: BoxDecoration(color: _col(_c['btn'] ?? '#22c55e'), borderRadius: BorderRadius.circular(r)),
          child: const Text('Nunua / Ingia', textAlign: TextAlign.center, style: TextStyle(color: Colors.white, fontWeight: FontWeight.w800)),
        ),
      ]),
    );
  }

  @override
  Widget build(BuildContext context) {
    final d = _d;
    return Scaffold(
      appBar: skyBar('Portal Themes'),
      body: _err != null
          ? ErrorView(_err!, _load)
          : d == null
              ? const SkeletonDetail()
              : ListView(padding: const EdgeInsets.fromLTRB(14, 10, 14, 60), children: [
                  _note('The look of your captive portal (the page customers see when they join your WiFi).${d['custom'] == true ? '' : ' You use the default theme now.'}'),
                  const SectionTitle('Preview'),
                  _preview(),
                  const SectionTitle('Ready-made themes'),
                  Wrap(spacing: 8, runSpacing: 8, children: [
                    for (final p in toList(d['presets']).map(toMap))
                      ChoiceChip(
                        avatar: CircleAvatar(backgroundColor: _col(toStr(toMap(p['colors'])['pri']))),
                        label: Text(toStr(p['name'])),
                        selected: _preset == p['key'],
                        onSelected: (_) => setState(() {
                          _preset = toStr(p['key']);
                          _c = toMap(p['colors']).map((k, v) => MapEntry(k, toStr(v)));
                          _l = toMap(p['look']).map((k, v) => MapEntry(k, toStr(v)));
                        }),
                      ),
                  ]),
                  const SectionTitle('Colours'),
                  Wrap(spacing: 8, runSpacing: 8, children: [
                    for (final k in toList(d['colors']).map(toStr))
                      ActionChip(
                        avatar: CircleAvatar(backgroundColor: _col(_c[k] ?? '#000000')),
                        label: Text(toStr(toMap(d['labels'])[k], k)),
                        onPressed: () => _pick(k, toStr(toMap(d['labels'])[k], k)),
                      ),
                  ]),
                  const SectionTitle('Design'),
                  for (final e in toMap(d['enums']).entries)
                    Padding(
                      padding: const EdgeInsets.only(bottom: 10),
                      child: DropdownButtonFormField<String>(
                        initialValue: toList(e.value).map(toStr).contains(_l[e.key]) ? _l[e.key] : toStr(toList(e.value).first),
                        decoration: InputDecoration(labelText: toStr(toMap(d['labels'])[e.key], e.key)),
                        items: [for (final o in toList(e.value).map(toStr)) DropdownMenuItem(value: o, child: Text(o == '1' ? 'On' : (o == '0' ? 'Off' : cap(o))))],
                        onChanged: (v) => setState(() { _l[e.key] = v ?? ''; _preset = 'custom'; }),
                      ),
                    ),
                  if (d['is_admin'] == true)
                    CheckboxListTile(
                      value: _platform,
                      onChanged: (v) => setState(() => _platform = v == true),
                      title: const Text('Default for every seller (platform theme)'),
                      contentPadding: EdgeInsets.zero,
                    ),
                  const SizedBox(height: 8),
                  FilledButton.icon(onPressed: _save, icon: const Icon(Icons.save_outlined), label: const Text('Save theme')),
                  const SizedBox(height: 8),
                  OutlinedButton.icon(onPressed: () => _save(reset: true), icon: const Icon(Icons.restart_alt), label: const Text('Reset to default')),
                ]),
    );
  }
}

// =====================================================================
// EXPORT & BACKUP
// =====================================================================
class ExportsScreen extends StatefulWidget {
  const ExportsScreen({super.key});
  @override
  State<ExportsScreen> createState() => _ExportsScreenState();
}

class _ExportsScreenState extends State<ExportsScreen> {
  String _type = 'orders';
  DateTime _from = DateTime(DateTime.now().year, DateTime.now().month, 1);
  DateTime _to = DateTime.now();
  int _seller = 0;
  List<List<String>> _rows = [];
  String _csv = '';
  bool _busy = false;

  String _d(DateTime x) => '${x.year}-${two(x.month)}-${two(x.day)}';

  static List<List<String>> _parse(String csv) {
    final out = <List<String>>[];
    var row = <String>[];
    final f = StringBuffer();
    var q = false;
    for (var i = 0; i < csv.length; i++) {
      final ch = csv[i];
      if (q) {
        if (ch == '"') {
          if (i + 1 < csv.length && csv[i + 1] == '"') {
            f.write('"');
            i++;
          } else {
            q = false;
          }
        } else {
          f.write(ch);
        }
      } else if (ch == '"') {
        q = true;
      } else if (ch == ',' || ch == ';') {
        row.add(f.toString());
        f.clear();
      } else if (ch == '\n') {
        row.add(f.toString());
        f.clear();
        out.add(row);
        row = <String>[];
      } else if (ch != '\r') {
        f.write(ch);
      }
    }
    if (f.isNotEmpty || row.isNotEmpty) {
      row.add(f.toString());
      out.add(row);
    }
    return out.where((r) => r.any((c) => c.trim().isNotEmpty)).toList();
  }

  Future<void> _run() async {
    setState(() => _busy = true);
    try {
      final b = await Api.I.bytes('export/data', {'type': _type, 'from': _d(_from), 'to': _d(_to), if (_seller > 0) 'seller': _seller});
      var s = utf8.decode(b, allowMalformed: true);
      if (s.startsWith('﻿')) s = s.substring(1);
      setState(() {
        _csv = s;
        _rows = _parse(s);
      });
    } catch (e) {
      if (mounted) showError(context, e);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _pdf() async {
    final doc = pw.Document();
    final head = _rows.isEmpty ? <String>[] : _rows.first;
    final body = _rows.length > 1 ? _rows.sublist(1) : <List<String>>[];
    doc.addPage(pw.MultiPage(
      pageFormat: PdfPageFormat.a4.landscape,
      margin: const pw.EdgeInsets.all(20),
      build: (_) => [
        pw.Text('SKY WIFI TANZANIA — ${cap(_type)} ${_d(_from)} → ${_d(_to)}', style: pw.TextStyle(fontSize: 13, fontWeight: pw.FontWeight.bold)),
        pw.SizedBox(height: 8),
        pw.TableHelper.fromTextArray(headers: head, data: body, cellStyle: const pw.TextStyle(fontSize: 7), headerStyle: pw.TextStyle(fontSize: 7.5, fontWeight: pw.FontWeight.bold)),
      ],
    ));
    await Printing.layoutPdf(name: 'sky-wifi-$_type-${_d(_from)}-${_d(_to)}.pdf', onLayout: (_) => doc.save());
  }

  Future<void> _date(bool from) async {
    final v = await showDatePicker(context: context, initialDate: from ? _from : _to, firstDate: DateTime(2020), lastDate: DateTime.now());
    if (v == null) return;
    setState(() {
      if (from) {
        _from = v;
      } else {
        _to = v;
      }
    });
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: skyBar('Export & Backup'),
        body: AsyncPage<Map<String, dynamic>>(
          skeleton: const SkeletonDetail(),
          load: () => Api.I.getMap('exports'),
          build: (ctx, d, reload) {
            final types = toList(d['types']).map(toStr).toList();
            final sellers = toList(d['sellers']).map(toMap).toList();
            return [
              _note('Download your data (Excel-ready CSV) or print / share it as PDF.'),
              GlowCard(
                child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  DropdownButtonFormField<String>(
                    initialValue: types.contains(_type) ? _type : (types.isNotEmpty ? types.first : 'orders'),
                    decoration: const InputDecoration(labelText: 'What'),
                    items: [for (final t in types) DropdownMenuItem(value: t, child: Text(cap(t)))],
                    onChanged: (v) => setState(() => _type = v ?? 'orders'),
                  ),
                  const SizedBox(height: 10),
                  Row(children: [
                    Expanded(child: OutlinedButton.icon(onPressed: () => _date(true), icon: const Icon(Icons.event, size: 18), label: Text('From ${_d(_from)}'))),
                    const SizedBox(width: 8),
                    Expanded(child: OutlinedButton.icon(onPressed: () => _date(false), icon: const Icon(Icons.event, size: 18), label: Text('To ${_d(_to)}'))),
                  ]),
                  if (sellers.isNotEmpty) ...[
                    const SizedBox(height: 10),
                    DropdownButtonFormField<int>(
                      initialValue: _seller,
                      decoration: const InputDecoration(labelText: 'Seller'),
                      items: [const DropdownMenuItem(value: 0, child: Text('All sellers')), for (final s in sellers) DropdownMenuItem(value: toInt(s['id']), child: Text(toStr(s['username'])))],
                      onChanged: (v) => setState(() => _seller = v ?? 0),
                    ),
                  ],
                  const SizedBox(height: 12),
                  FilledButton.icon(
                    onPressed: _busy ? null : _run,
                    icon: _busy ? const SizedBox(width: 16, height: 16, child: CircularProgressIndicator(strokeWidth: 2)) : const Icon(Icons.download),
                    label: const Text('Get data'),
                  ),
                ]),
              ),
              if (_rows.isNotEmpty) ...[
                SectionTitle('${_rows.length - 1} row(s)', trailing: Row(mainAxisSize: MainAxisSize.min, children: [
                  IconButton(
                      tooltip: 'Copy CSV',
                      icon: const Icon(Icons.copy),
                      onPressed: () async {
                        await Clipboard.setData(ClipboardData(text: _csv));
                        if (context.mounted) showMessage(context, 'CSV copied — paste it into Excel / Google Sheets.');
                      }),
                  IconButton(tooltip: 'PDF (print / save / share)', icon: const Icon(Icons.picture_as_pdf_outlined), onPressed: _pdf),
                ])),
                GlowCard(
                  padding: const EdgeInsets.all(8),
                  child: SingleChildScrollView(
                    scrollDirection: Axis.horizontal,
                    child: DataTable(
                      headingRowHeight: 34,
                      dataRowMinHeight: 30,
                      dataRowMaxHeight: 36,
                      columnSpacing: 16,
                      columns: [for (final h in _rows.first) DataColumn(label: Text(h, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 12)))],
                      rows: [
                        for (final r in _rows.skip(1).take(100))
                          DataRow(cells: [for (var i = 0; i < _rows.first.length; i++) DataCell(Text(i < r.length ? r[i] : '', style: const TextStyle(fontSize: 12)))]),
                      ],
                    ),
                  ),
                ),
                if (_rows.length > 101) _note('Showing the first 100 rows — the CSV and PDF have all of them.'),
              ],
            ];
          },
        ),
      );
}

// =====================================================================
// TWO-STEP LOGIN
// =====================================================================
class SecurityScreen extends StatefulWidget {
  const SecurityScreen({super.key});
  @override
  State<SecurityScreen> createState() => _SecurityScreenState();
}

class _SecurityScreenState extends State<SecurityScreen> {
  final _k = GlobalKey<AsyncPageState<Map<String, dynamic>>>();
  String _secret = '';
  String _uri = '';
  final _code = TextEditingController();
  final _pw = TextEditingController();
  final _who = TextEditingController();

  Future<void> _call(String route, Map<String, dynamic> body, {bool reload = true}) async {
    try {
      final d = await Api.I.postData(route, body);
      if (!mounted) return;
      if (route == 'security/start') {
        setState(() {
          _secret = toStr(d['secret']);
          _uri = toStr(d['uri']);
        });
        return;
      }
      await showMessage(context, toStr(d['message'], 'Saved'));
      setState(() {
        _secret = '';
        _uri = '';
        _code.clear();
        _pw.clear();
      });
      if (reload) _k.currentState?.reload();
    } catch (e) {
      if (mounted) showError(context, e);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: skyBar('Two-step Login'),
        body: AsyncPage<Map<String, dynamic>>(
          key: _k,
          skeleton: const SkeletonDetail(),
          load: () => Api.I.getMap('security'),
          build: (ctx, d, reload) {
            final on = d['enabled'] == true;
            return [
              _note('Protect your website login with a 6-digit code from an authenticator app (Google Authenticator, Microsoft Authenticator, Authy).'),
              GlowCard(
                glow: on ? C.green : C.amber,
                child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  Row(children: [
                    Icon(Icons.shield, color: on ? C.green : C.muted),
                    const SizedBox(width: 10),
                    Text(on ? 'Two-step login is ON' : 'Two-step login is OFF', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16)),
                  ]),
                  const SizedBox(height: 12),
                  if (on) ...[
                    Field(_pw, 'Password', obscure: true),
                    Field(_code, '6-digit code', keyboard: TextInputType.number),
                    OutlinedButton(onPressed: () => _call('security/disable', {'password': _pw.text, 'code': _code.text.trim()}), child: const Text('Turn off')),
                  ] else if (_secret.isEmpty)
                    FilledButton.icon(onPressed: () => _call('security/start', {}), icon: const Icon(Icons.lock), label: const Text('Turn on'))
                  else ...[
                    const Text('1. Scan this QR code in your authenticator app (or type the key).'),
                    const SizedBox(height: 10),
                    Center(
                      child: Container(
                        color: Colors.white,
                        padding: const EdgeInsets.all(8),
                        child: QrImageView(data: _uri, size: 190, backgroundColor: Colors.white),
                      ),
                    ),
                    const SizedBox(height: 8),
                    KV('Key', _secret.replaceAllMapped(RegExp(r'.{4}'), (m) => '${m[0]} ').trim(), copy: true, mono: true),
                    const SizedBox(height: 10),
                    const Text('2. Enter the 6-digit code it shows.'),
                    const SizedBox(height: 8),
                    Field(_code, '6-digit code', keyboard: TextInputType.number),
                    FilledButton(onPressed: () => _call('security/enable', {'secret': _secret, 'code': _code.text.trim()}), child: const Text('Confirm & turn on')),
                  ],
                ]),
              ),
              if (d['is_admin'] == true) ...[
                const SectionTitle('Reset a user\'s two-step login'),
                GlowCard(
                  child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                    Field(_who, 'Username / e-mail / phone'),
                    OutlinedButton(
                      onPressed: () async {
                        if (_who.text.trim().isEmpty) return;
                        await webAct(context, 'tf_admin_reset', {'who': _who.text.trim()});
                      },
                      child: const Text('Reset'),
                    ),
                  ]),
                ),
              ],
            ];
          },
        ),
      );
}

// =====================================================================
// DEVELOPER API (personal API keys)
// =====================================================================
class DevKeysScreen extends StatefulWidget {
  const DevKeysScreen({super.key});
  @override
  State<DevKeysScreen> createState() => _DevKeysScreenState();
}

class _DevKeysScreenState extends State<DevKeysScreen> {
  final _k = GlobalKey<AsyncPageState<Map<String, dynamic>>>();
  String _new = '';

  Future<void> _create() async {
    final name = await askText(context, 'New API key', label: 'Name (e.g. My website)');
    if (name == null || name.trim().isEmpty) return;
    try {
      final d = await Api.I.postData('devkeys/create', {'name': name.trim()});
      setState(() => _new = toStr(d['token']));
      _k.currentState?.reload();
    } catch (e) {
      if (mounted) showError(context, e);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: skyBar('Developer API', actions: [IconButton(tooltip: 'New key', icon: const Icon(Icons.add), onPressed: _create)]),
        body: AsyncPage<Map<String, dynamic>>(
          key: _k,
          skeleton: const SkeletonDetail(),
          load: () => Api.I.getMap('devkeys'),
          build: (ctx, d, reload) {
            final keys = toList(d['keys']).map(toMap).toList();
            final base = toStr(d['base']);
            return [
              if (_new.isNotEmpty)
                GlowCard(
                  glow: C.green,
                  child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                    const Text('Your new key — copy it now, it is shown only once:', style: TextStyle(fontWeight: FontWeight.w800)),
                    const SizedBox(height: 8),
                    KV('Key', _new, copy: true, mono: true),
                  ]),
                ),
              _note('Keys let your own programs use the SKY WIFI API as you (same rights as your login). They last 1 year and renew while used. Revoke a key at once if it leaks.'),
              GlowCard(
                child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  KV('Base URL', '$base?r=ROUTE', copy: true, mono: true),
                  KV('Header', 'Authorization: Bearer sk_…', mono: true),
                  KV('All routes', '$base?r=routes', copy: true, mono: true),
                ]),
              ),
              SectionTitle('Your keys (${keys.length})', trailing: TextButton.icon(onPressed: _create, icon: const Icon(Icons.add, size: 18), label: const Text('New key'))),
              if (keys.isEmpty)
                const EmptyView('No keys yet.', icon: Icons.key_off_outlined)
              else
                for (final k in keys)
                  Card(
                    child: ListTile(
                      leading: const Icon(Icons.key),
                      title: Text(toStr(k['name']), style: const TextStyle(fontWeight: FontWeight.w700)),
                      subtitle: Text('Last used: ${k['last_used_at'] == null ? 'never' : fmtDate(k['last_used_at'])} • expires ${fmtDate(k['expires_at'], time: false)}'),
                      trailing: IconButton(
                        tooltip: 'Revoke',
                        icon: const Icon(Icons.delete_outline, color: C.red),
                        onPressed: () async {
                          if (!await confirm(context, 'Revoke key', 'Programs using "${toStr(k['name'])}" stop working.', ok: 'Revoke', danger: true)) return;
                          if (!context.mounted) return;
                          if (await webAct(context, 'devkey_revoke', {'id': k['id']})) _k.currentState?.reload();
                        },
                      ),
                    ),
                  ),
            ];
          },
        ),
      );
}
