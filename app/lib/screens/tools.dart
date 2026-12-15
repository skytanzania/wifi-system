import 'dart:async';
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

Widget _note(String t, {Object icon = Icons.info_outline}) => Padding(
      padding: const EdgeInsets.fromLTRB(2, 4, 2, 12),
      child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
        anyIcon(icon, size: 16, color: C.muted),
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
                          anyIcon(i['level'] == 'warn' ? Icons.warning_amber_rounded : Icons.info_outline, size: 18, color: i['level'] == 'warn' ? C.amber : C.cyan),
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
                title: 'Access points (30 days)',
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
              _note('Learns what is normal for each access point and reports what is not: access point silent, sudden surge or drop of customers, one user eating the line, many failed logins, huge downloads.'),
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
              const SectionTitle('Access points'),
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
              _note('How long each access point was online. Outages are found from the RADIUS and controller signals.'),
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
                const EmptyView('No access points yet.')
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
                  ? 'Sellers now add their WiFi names themselves (RADIUS Server only) — no approval needed. Older requests are kept here.'
                  : 'No approval needed any more: add WiFi names from Access points → WiFi names. Older requests are kept here.'),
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
                            '${cap(toStr(r['ssid_type']))} • ${r['target'] == 'all' ? 'All access points' : toStr(r['device_name'], '—')}${Session.isAdmin ? ' • ${toStr(r['seller_name'])}' : ''} • ${fmtDate(r['created_at'])}',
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

// =====================================================================
// WIFI GUARD (App 1.8 — website v9.12): phones using the WiFi without paying → blocked until they pay
// =====================================================================
class GuardScreen extends StatefulWidget {
  const GuardScreen({super.key});
  @override
  State<GuardScreen> createState() => _GuardScreenState();
}

class _GuardScreenState extends State<GuardScreen> {
  int _n = 0;
  Timer? _auto;   // App 1.9 — real-time WiFi Guard: refresh every few seconds while the screen is open

  @override
  void dispose() {
    _auto?.cancel();
    super.dispose();
  }

  void _setAuto(bool on, int every) {
    _auto?.cancel();
    _auto = on ? Timer.periodic(Duration(seconds: every < 10 ? 10 : (every > 60 ? 60 : every)), (_) { if (mounted) setState(() => _n++); }) : null;
    setState(() {});
  }

  static String _ago(int s) => s < 0 ? 'no check yet' : (s < 90 ? '$s s ago' : (s < 5400 ? '${s ~/ 60} min ago' : '${s ~/ 3600} h ago'));
  static const _kinds = {
    'bypass': 'Using data without login',
    'unpaid_auth': 'Online without paying',
    'clone': 'Cloned MAC',
    'voucher_share': 'Shared voucher',
  };
  static const _acts = {'blocked': 'Blocked', 'disconnected': 'Disconnected', 'flagged': 'Reported'};

  Future<void> _blockByHand() async {
    final mac = TextEditingController(), why = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Block a phone until it pays'),
        content: Column(mainAxisSize: MainAxisSize.min, children: [
          Field(mac, 'Phone MAC address', hint: 'AA-BB-CC-DD-EE-FF', icon: Icons.smartphone),
          Field(why, 'Reason', hint: 'Optional'),
        ]),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Cancel')),
          FilledButton(style: FilledButton.styleFrom(backgroundColor: C.red), onPressed: () => Navigator.pop(ctx, true), child: const Text('Block')),
        ],
      ),
    );
    if (ok != true || !mounted) return;
    if (await webAct(context, 'guard_block', {'mac': mac.text.trim(), 'reason': why.text.trim()})) setState(() => _n++);
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: skyBar('WiFi Guard'),
        floatingActionButton: FloatingActionButton.extended(
          backgroundColor: C.red,
          onPressed: _blockByHand,
          icon: const Icon(Icons.block),
          label: const Text('Block a phone'),
        ),
        body: AsyncPage<Map<String, dynamic>>(
          key: ValueKey(_n),
          skeleton: const SkeletonDetail(),
          load: () => Api.I.getMap('guard'),
          build: (ctx, d, reload) {
            final c = toMap(d['counts']);
            final cfg = toMap(d['cfg']);
            final blocks = toList(d['blocks']).map(toMap).toList();
            final events = toList(d['events']).map(toMap).toList();
            final adm = d['is_admin'] == true;
            final scanAt = toInt(d['scan_at']);
            return [
              _note('Catches phones that USE the internet without paying: a neighbour who copied (cloned) the MAC of a paying customer, or a phone online without any paid voucher. '
                  'People on the captive portal are never touched. A caught phone is sent back to the portal with a message — it pays or types a valid voucher and is connected again.',
                  icon: Icons.shield_outlined),
              if (d['enabled'] != true) _note('WiFi Guard is switched off by the administrator.', icon: Icons.pause_circle_outline),
              Builder(builder: (_) {
                final every = toInt(d['interval']) > 0 ? toInt(d['interval']) : 15;
                final ago = scanAt > 0 ? toInt(d['now'], DateTime.now().millisecondsSinceEpoch ~/ 1000) - scanAt : -1;
                final rt = cfg['realtime'] == true;
                final live = rt && ago >= 0 && ago <= (every * 4 < 120 ? 120 : every * 4);
                const sens = {'instant': 'Instant (45 s)', 'balanced': 'Balanced (2 min)', 'relaxed': 'Relaxed (5 min+)'};
                return GlowCard(
                  glow: live ? C.green : C.amber,
                  child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                    Row(children: [
                      Icon(Icons.shield, color: live ? C.green : C.muted),
                      const SizedBox(width: 8),
                      Expanded(child: Text(rt ? 'Real time — checks every $every s' : 'Interval mode — every ${toInt(cfg['every'])} min', style: TextStyle(color: C.text, fontWeight: FontWeight.w800))),
                      Switch(value: _auto != null, onChanged: (v) => _setAuto(v, every)),
                    ]),
                    Text('Last check ${_ago(ago)} • ${sens[toStr(cfg['sens'])] ?? toStr(cfg['sens'])}${_auto != null ? ' • auto-refresh on' : ''}', style: TextStyle(color: C.muted, fontSize: 12.5)),
                    Text('Only phones that USE the internet: cloned MAC of a paid customer, or online without paying (after ${toInt(cfg['grace'])} s). '
                        'People on the captive portal are never touched. A caught phone goes back to the portal: it pays or types a valid voucher and is connected.',
                        style: TextStyle(color: C.muted, fontSize: 12)),
                  ]),
                );
              }),
              Builder(builder: (_) {
                final w = toList(d['watching']).map(toMap).toList();
                if (w.isEmpty) return const SizedBox.shrink();
                return Padding(
                  padding: const EdgeInsets.only(top: 10),
                  child: GlowCard(
                    glow: C.brand,
                    child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                      Text('Paid phones under watch (${w.length})', style: TextStyle(color: C.text, fontWeight: FontWeight.w800)),
                      Text('Their device name, system and IP must not change during the paid session — else the MAC was copied.', style: TextStyle(color: C.muted, fontSize: 12)),
                      const SizedBox(height: 6),
                      for (final x in w.take(30))
                        ListTile(
                          dense: true,
                          contentPadding: EdgeInsets.zero,
                          leading: const Icon(Icons.fingerprint),
                          title: Text(toStr(x['mac']).replaceAll(':', '-'), style: const TextStyle(fontFamily: kMono, fontWeight: FontWeight.w700)),
                          subtitle: Text('${toStr(x['host']).isEmpty ? '—' : toStr(x['host'])}${toStr(x['os']).isEmpty ? '' : ' • ${toStr(x['os'])}'} • ${toStr(x['ip'])}'
                              '${x['ip_warn'] == true ? ' (other IP than its session)' : ''}\n${toStr(x['router'])}${adm ? ' • ${toStr(x['seller'])}' : ''}'),
                          isThreeLine: true,
                        ),
                    ]),
                  ),
                );
              }),
              const SizedBox(height: 10),
              _grid2([
                StatCard(variant: 's5', icon: FontAwesomeIcons.userSlash, label: 'Caught today', value: '${toInt(c['today'])}', sub: '${toInt(c['week'])} in 7 days'),
                StatCard(variant: 's6', icon: FontAwesomeIcons.ban, label: 'Blocked until they pay', value: '${toInt(c['blocked'])}'),
                StatCard(variant: 's3', icon: FontAwesomeIcons.sackDollar, label: 'Paid after block', value: '${toInt(c['paid'])}', sub: '30 days'),
                StatCard(
                  variant: 's2',
                  icon: FontAwesomeIcons.satelliteDish,
                  label: 'Last scan',
                  value: scanAt > 0 ? fmtDate(DateTime.fromMillisecondsSinceEpoch(scanAt * 1000).toString()) : '—',
                  sub: 'Tap to scan now',
                  onTap: () async {
                    if (await webAct(context, 'guard_scan')) setState(() => _n++);
                  },
                ),
              ]),
              const SizedBox(height: 6),
              Text('Blocked until they pay', style: TextStyle(color: C.text, fontWeight: FontWeight.w800, fontSize: 16)),
              const SizedBox(height: 8),
              if (blocks.isEmpty)
                GlowCard(glow: C.green, child: Row(children: [const Icon(Icons.check_circle, color: C.green), const SizedBox(width: 10), Expanded(child: Text('No phone is blocked.', style: TextStyle(color: C.text)))]))
              else
                for (final b in blocks)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 8),
                    child: GlowCard(
                      glow: C.red,
                      child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                        Row(children: [
                          Expanded(child: Text(toStr(b['mac']).replaceAll(':', '-'), style: const TextStyle(fontFamily: kMono, fontWeight: FontWeight.w900, fontSize: 15))),
                          TextButton.icon(
                            onPressed: () async {
                              if (!await confirm(context, 'Unblock', 'Unblock this phone without payment?', ok: 'Unblock')) return;
                              if (!context.mounted) return;
                              if (await webAct(context, 'guard_unblock', {'id': b['id']})) setState(() => _n++);
                            },
                            icon: const Icon(Icons.lock_open, size: 18),
                            label: const Text('Unblock'),
                          ),
                        ]),
                        Text(toStr(b['reason']).replaceFirst('WiFi Guard: ', ''), style: TextStyle(color: C.text, fontSize: 13)),
                        Text('${toStr(b['device_name']).isEmpty ? '—' : toStr(b['device_name'])}${adm ? ' • ${toStr(b['seller'])}' : ''} • since ${fmtDate(b['created_at'])}'
                            '${toStr(b['expires_at']).isNotEmpty ? ' • blocked on the AP until ${fmtDate(b['expires_at'])}' : ''}',
                            style: TextStyle(color: C.muted, fontSize: 12.5)),
                      ]),
                    ),
                  ),
              const SizedBox(height: 10),
              Text('What WiFi Guard found', style: TextStyle(color: C.text, fontWeight: FontWeight.w800, fontSize: 16)),
              const SizedBox(height: 8),
              if (events.isEmpty)
                GlowCard(glow: C.green, child: Row(children: [const Icon(Icons.check_circle, color: C.green), const SizedBox(width: 10), Expanded(child: Text('Nothing found — every phone online has paid.', style: TextStyle(color: C.text)))]))
              else
                for (final e in events)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 8),
                    child: GlowCard(
                      glow: toStr(e['kind']) == 'unpaid_auth' ? C.amber : C.red,
                      child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                        Row(children: [
                          Expanded(child: Text(_kinds[toStr(e['kind'])] ?? cap(toStr(e['kind'])), style: TextStyle(color: C.text, fontWeight: FontWeight.w800))),
                          if (toStr(e['resolved_at']).isNotEmpty)
                            StatusChip('paid', label: toStr(e['resolution']).length > 22 ? '${toStr(e['resolution']).substring(0, 22)}…' : toStr(e['resolution']))
                          else
                            StatusChip(toStr(e['action']) == 'blocked' ? 'failed' : 'pending', label: _acts[toStr(e['action'])] ?? toStr(e['action'])),
                        ]),
                        Text(toStr(e['mac']).replaceAll(':', '-'), style: const TextStyle(fontFamily: kMono, fontWeight: FontWeight.w700)),
                        Text(toStr(e['detail']), style: TextStyle(color: C.text, fontSize: 12.5)),
                        Text('${fmtDate(e['last_at'])}${toInt(e['hits']) > 1 ? ' • ×${toInt(e['hits'])}' : ''} • ${toStr(e['device_name']).isEmpty ? '—' : toStr(e['device_name'])}${adm ? ' • ${toStr(e['seller'])}' : ''}',
                            style: TextStyle(color: C.muted, fontSize: 12)),
                      ]),
                    ),
                  ),
              const SizedBox(height: 10),
              _GuardSettings(adm: adm, on: d['seller_on'] == true, enabled: d['enabled'] == true, cfg: cfg, saved: () => setState(() => _n++)),
              _note('Omada needs the controller\'s Open API keys (client list); MikroTik needs its REST API. "Cloned MAC" by two sessions works on every access point brand. '
                  'A phone that shares its own paid internet (mobile hotspot) cannot be seen from the network.'),
              const SizedBox(height: 70),
            ];
          },
        ),
      );
}

class _GuardSettings extends StatefulWidget {
  final bool adm, on, enabled;
  final Map<String, dynamic> cfg;
  final VoidCallback saved;
  const _GuardSettings({required this.adm, required this.on, required this.enabled, required this.cfg, required this.saved});
  @override
  State<_GuardSettings> createState() => _GuardSettingsState();
}

class _GuardSettingsState extends State<_GuardSettings> {
  late bool _on = widget.adm ? widget.enabled : widget.on;
  late bool _ua = widget.cfg['unpaid_auth'] == true;
  late String _clone = toStr(widget.cfg['clone']).isEmpty ? 'disconnect' : toStr(widget.cfg['clone']);
  late final _every = TextEditingController(text: '${toInt(widget.cfg['every'])}');
  late bool _rt = widget.cfg['realtime'] != false;
  late bool _mt = widget.cfg['mikrotik'] != false;
  late bool _fp = widget.cfg['fingerprint'] != false;
  late bool _pp = widget.cfg['protect_paid'] != false;   // v1.15
  late final _sec = TextEditingController(text: '${toInt(widget.cfg['every_sec']) > 0 ? toInt(widget.cfg['every_sec']) : 15}');
  late String _sens = ['instant', 'balanced', 'relaxed'].contains(toStr(widget.cfg['sens'])) ? toStr(widget.cfg['sens']) : 'instant';

  @override
  Widget build(BuildContext context) => GlowCard(
        child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          Text('Settings', style: TextStyle(color: C.text, fontWeight: FontWeight.w800, fontSize: 16)),
          SwitchListTile(
            contentPadding: EdgeInsets.zero,
            value: _on,
            onChanged: (v) => setState(() => _on = v),
            title: Text(widget.adm ? 'WiFi Guard on (all sellers)' : 'WiFi Guard on for my access points'),
          ),
          if (widget.adm) ...[
            SwitchListTile(
              contentPadding: EdgeInsets.zero,
              value: _rt,
              onChanged: (v) => setState(() => _rt = v),
              title: const Text('Real time (check every few seconds)'),
            ),
            Row(children: [
              Expanded(child: Field(_sec, 'Check every (seconds)', keyboard: TextInputType.number)),
              const SizedBox(width: 10),
              Expanded(
                child: DropdownButtonFormField<String>(
                  initialValue: _sens,
                  isExpanded: true,
                  decoration: const InputDecoration(labelText: 'Sensitivity'),
                  items: const [
                    DropdownMenuItem(value: 'instant', child: Text('Instant (45 s)')),
                    DropdownMenuItem(value: 'balanced', child: Text('Balanced (2 min)')),
                    DropdownMenuItem(value: 'relaxed', child: Text('Relaxed (5 min+)')),
                  ],
                  onChanged: (v) => setState(() => _sens = v ?? 'instant'),
                ),
              ),
            ]),
            SwitchListTile(
              contentPadding: EdgeInsets.zero,
              value: _mt,
              onChanged: (v) => setState(() => _mt = v),
              title: const Text('MikroTik: log out users that are not vouchers (REST API)'),
            ),
            SwitchListTile(
              contentPadding: EdgeInsets.zero,
              value: _fp,
              onChanged: (v) => setState(() => _fp = v),
              title: const Text('Watch paid phones (device name / system / IP change = cloned MAC)'),
            ),
            SwitchListTile(   // v1.15 — website v9.43
              contentPadding: EdgeInsets.zero,
              value: _pp,
              onChanged: (v) => setState(() => _pp = v),
              title: const Text('Never disconnect a phone whose voucher / payment is still running (recommended)'),
            ),
            Field(_every, 'Interval mode: scan every (min)', keyboard: TextInputType.number),
            DropdownButtonFormField<String>(
              initialValue: _clone,
              decoration: const InputDecoration(labelText: 'Cloned MAC'),
              items: const [
                DropdownMenuItem(value: 'disconnect', child: Text('Back to the portal (owner types his code)')),
                DropdownMenuItem(value: 'flag', child: Text('Only report')),
              ],
              onChanged: (v) => setState(() => _clone = v ?? 'disconnect'),
            ),
            SwitchListTile(
              contentPadding: EdgeInsets.zero,
              value: _ua,
              onChanged: (v) => setState(() => _ua = v),
              title: const Text('Catch phones online without paying'),
            ),
          ],
          const SizedBox(height: 6),
          FilledButton.icon(
            onPressed: () async {
              final body = widget.adm
                  ? <String, dynamic>{
                      if (_on) 'guard_enabled': '1',
                      if (_ua) 'guard_unpaid_auth': '1',
                      'guard_every_min': _every.text.trim(),
                      'guard_clone': _clone,
                      if (_rt) 'guard_realtime': '1',
                      if (_mt) 'guard_mikrotik': '1',
                      if (_fp) 'guard_fingerprint': '1',
                      'guard_protect_paid_f': '1',
                      if (_pp) 'guard_protect_paid': '1',
                      'guard_every_sec': _sec.text.trim(),
                      'guard_sens': _sens,
                    }
                  : <String, dynamic>{if (_on) 'guard_mine': '1'};
              if (await webAct(context, 'guard_settings', body)) widget.saved();
            },
            icon: const Icon(Icons.save_outlined, size: 18),
            label: const Text('Save'),
          ),
        ]),
      );
}

// =====================================================================
// DAKIKA 2 ZA BURE (App 1.8 — website v9.13.1): free minutes ONCE A DAY on ONE WiFi name, then the customer buys a package
// =====================================================================
class FreeMinutesScreen extends StatefulWidget {
  const FreeMinutesScreen({super.key});
  @override
  State<FreeMinutesScreen> createState() => _FreeMinutesScreenState();
}

class _FreeMinutesScreenState extends State<FreeMinutesScreen> {
  int _n = 0;
  void _reload() => setState(() => _n++);

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: skyBar('Dakika 2 za Bure'),
        body: AsyncPage<Map<String, dynamic>>(
          key: ValueKey(_n),
          skeleton: const SkeletonDetail(),
          load: () => Api.I.getMap('free2'),
          build: (ctx, d, reload) {
            final st = toMap(d['stats']);
            final mins = toInt(d['minutes']);
            final adm = d['is_admin'] == true;
            final sellers = toList(d['sellers']).map(toMap).toList();
            return [
              if (d['enabled'] != true) _note('Free minutes are switched off for all sellers by the administrator.', icon: Icons.pause_circle_outline),
              _Free2Mine(d: d, saved: _reload),
              const SizedBox(height: 12),
              _grid2([
                StatCard(variant: 's2', icon: FontAwesomeIcons.mobileScreen, label: 'Given today', value: '${toInt(st['today'])}', sub: '${toInt(st['week'])} in 7 days'),
                StatCard(variant: 's1', icon: FontAwesomeIcons.sackDollar, label: 'Paid after', value: '${toInt(st['paid_week'])}', sub: '7 days'),
                StatCard(variant: 's6', icon: FontAwesomeIcons.chartLine, label: 'Bought a package', value: '${toDouble(st['conversion'])}%', sub: 'of phones that tried'),
                StatCard(variant: 's3', icon: FontAwesomeIcons.wifi, label: 'Free on WiFi', value: toStr(d['ssid']).isEmpty ? '—' : toStr(d['ssid']), sub: 'once a day per phone'),
              ]),
              _note('The chosen WiFi name shows a green "DAKIKA $mins ZA BURE" card on the captive portal. After $mins minutes the internet stops and the phone '
                  'must buy a package. A phone that used its free minutes today does not see the card again on any of your WiFi names until tomorrow.'),
              if (adm) ...[
                const SizedBox(height: 4),
                _Free2Admin(d: d, saved: _reload),
                const SizedBox(height: 14),
                Text('Sellers', style: TextStyle(color: C.text, fontWeight: FontWeight.w800, fontSize: 16)),
                const SizedBox(height: 8),
                for (final s in sellers)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 8),
                    child: GlowCard(
                      glow: s['on'] == true ? C.green : C.muted,
                      child: Row(children: [
                        Expanded(
                          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                            Text(toStr(s['username']), style: TextStyle(color: C.text, fontWeight: FontWeight.w800)),
                            const SizedBox(height: 2),
                            Text('WiFi: ${toStr(s['ssid']).isEmpty ? '—' : toStr(s['ssid'])} • ${toInt(s['week'])} free in 7 days',
                                style: TextStyle(color: C.muted, fontSize: 12.5), maxLines: 2, overflow: TextOverflow.ellipsis),
                          ]),
                        ),
                        const SizedBox(width: 8),
                        StatusChip(s['on'] == true ? 'active' : 'expired', label: s['on'] == true ? 'ON' : 'OFF'),
                        Switch(
                          value: s['on'] == true,
                          onChanged: (v) async {
                            if (await webAct(context, 'free2_save', {'seller': s['id'], if (v) 'on': '1'})) _reload();
                          },
                        ),
                      ]),
                    ),
                  ),
              ],
              const SizedBox(height: 24),
            ];
          },
        ),
      );
}

/// The seller's own switch + the ONE WiFi name that shows the free minutes.
class _Free2Mine extends StatefulWidget {
  final Map<String, dynamic> d;
  final VoidCallback saved;
  const _Free2Mine({required this.d, required this.saved});
  @override
  State<_Free2Mine> createState() => _Free2MineState();
}

class _Free2MineState extends State<_Free2Mine> {
  late bool _on = widget.d['my_on'] == true;
  late final List<String> _opts = toList(widget.d['ssid_options']).map((e) => toStr(e)).where((e) => e.isNotEmpty).toList();
  late String? _ssid = _opts.contains(toStr(widget.d['ssid'])) ? toStr(widget.d['ssid']) : (_opts.isEmpty ? null : _opts.first);
  bool _busy = false;

  Future<void> _save({bool? on}) async {
    if (_busy) return;
    final want = on ?? _on;
    setState(() { _busy = true; _on = want; });
    final ok = await webAct(context, 'free2_save', {if (want) 'on': '1', if (_ssid != null) 'ssid': _ssid});
    if (!mounted) return;
    setState(() => _busy = false);
    if (ok) widget.saved();
  }

  @override
  Widget build(BuildContext context) {
    final mins = toInt(widget.d['minutes']);
    final live = widget.d['seller_on'] == true;
    return GlowCard(
      glow: live ? C.green : C.muted,
      child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        Row(children: [
          const Text('🎁', style: TextStyle(fontSize: 34)),
          const SizedBox(width: 12),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text('DAKIKA $mins ZA BURE', style: TextStyle(color: C.text, fontWeight: FontWeight.w900, fontSize: 17)),
              const SizedBox(height: 2),
              Text(live ? 'ON — customers see it' : 'OFF — hidden from customers',
                  style: TextStyle(color: live ? C.green : C.muted, fontWeight: FontWeight.w700, fontSize: 12.5)),
            ]),
          ),
          _busy
              ? const SizedBox(width: 28, height: 28, child: CircularProgressIndicator(strokeWidth: 2.5))
              : Transform.scale(scale: 1.15, child: Switch(value: _on, onChanged: (v) => _save(on: v))),
        ]),
        const SizedBox(height: 6),
        Text('Every phone gets $mins free minutes of internet once a day, on ONE WiFi name. Then the internet stops and the phone must buy a package.',
            style: TextStyle(color: C.muted, fontSize: 12.5, height: 1.35)),
        const Divider(height: 22),
        Text('Show free minutes only on this WiFi name', style: TextStyle(color: C.text, fontWeight: FontWeight.w700, fontSize: 13.5)),
        const SizedBox(height: 8),
        if (_opts.isEmpty)
          Text('No WiFi name yet — add your access point and its WiFi name first.', style: TextStyle(color: C.amber, fontSize: 12.5))
        else
          DropdownButtonFormField<String>(
            initialValue: _ssid,
            isExpanded: true,
            decoration: const InputDecoration(prefixIcon: Icon(Icons.wifi, size: 19)),
            items: [for (final o in _opts) DropdownMenuItem(value: o, child: Text(o, overflow: TextOverflow.ellipsis))],
            onChanged: (v) => setState(() => _ssid = v),
          ),
        const SizedBox(height: 12),
        FilledButton.icon(
          onPressed: _busy ? null : () => _save(),
          icon: const Icon(Icons.save_outlined, size: 18),
          label: const Text('Save'),
        ),
      ]),
    );
  }
}

class _Free2Admin extends StatefulWidget {
  final Map<String, dynamic> d;
  final VoidCallback saved;
  const _Free2Admin({required this.d, required this.saved});
  @override
  State<_Free2Admin> createState() => _Free2AdminState();
}

class _Free2AdminState extends State<_Free2Admin> {
  late bool _on = widget.d['enabled'] == true;
  late final _min = TextEditingController(text: '${toInt(widget.d['minutes'])}');
  late final _dn = TextEditingController(text: '${toDouble(widget.d['down_mbps'])}');
  late final _up = TextEditingController(text: '${toDouble(widget.d['up_mbps'])}');

  @override
  Widget build(BuildContext context) => GlowCard(
        child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          Text('All sellers (administrator)', style: TextStyle(color: C.text, fontWeight: FontWeight.w800, fontSize: 16)),
          SwitchListTile(contentPadding: EdgeInsets.zero, value: _on, onChanged: (v) => setState(() => _on = v), title: const Text('Free minutes on for the platform')),
          Field(_min, 'Free minutes', keyboard: TextInputType.number),
          Row(children: [
            Expanded(child: Field(_dn, 'Download (Mbps)', keyboard: const TextInputType.numberWithOptions(decimal: true))),
            const SizedBox(width: 10),
            Expanded(child: Field(_up, 'Upload (Mbps)', keyboard: const TextInputType.numberWithOptions(decimal: true))),
          ]),
          FilledButton.icon(
            onPressed: () async {
              final ok = await webAct(context, 'free2_save', {
                'global': '1',
                if (_on) 'free2_enabled': '1',
                'free2_minutes': _min.text.trim(),
                'free2_down': _dn.text.trim(),
                'free2_up': _up.text.trim(),
              });
              if (ok) widget.saved();
            },
            icon: const Icon(Icons.save_outlined, size: 18),
            label: const Text('Save for all sellers'),
          ),
        ]),
      );
}

// =====================================================================
// MIKROTIK GATEWAY (App 1.8 — website v9.14, API 1.6.0): a MikroTik runs the captive portal for any access point
// =====================================================================
// App 1.9 (api 1.8.0, website v9.16) — MikroTik: ONE MikroTik PER ACCESS POINT + live data through the MikroTik REST API.
class MikroTikScreen extends StatefulWidget {
  const MikroTikScreen({super.key});
  @override
  State<MikroTikScreen> createState() => _MikroTikScreenState();
}

String _mtAgo(int at) {
  if (at <= 0) return 'never';
  final s = DateTime.now().millisecondsSinceEpoch ~/ 1000 - at;
  if (s < 90) return '${s < 0 ? 0 : s} s ago';
  if (s < 5400) return '${s ~/ 60} min ago';
  if (s < 172800) return '${s ~/ 3600} h ago';
  return '${s ~/ 86400} days ago';
}

class _MikroTikScreenState extends State<MikroTikScreen> {
  int _n = 0;
  void _reload() => setState(() => _n++);

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: skyBar('MikroTik'),
        body: AsyncPage<Map<String, dynamic>>(
          key: ValueKey(_n),
          skeleton: const SkeletonDetail(),
          load: () => Api.I.getMap('mikrotik'),
          build: (ctx, d, reload) {
            final adm = d['is_admin'] == true;
            final on = d['enabled'] == true;
            final perAp = d['per_ap'] == true;
            final gws = toList(d['gateways']).map(toMap).toList();
            final rts = toList(d['routers']).map(toMap).toList();
            final free = toList(d['free']).map(toMap).toList();
            final now = DateTime.now().millisecondsSinceEpoch ~/ 1000;
            return [
              _note('If you use MikroTik, EVERY access point gets its OWN MikroTik (Omada, Ruijie, Cudy or any brand). '
                  'The access point plugs into its MikroTik only; the MikroTik runs the captive portal, voucher login, speed and accounting.', icon: FontAwesomeIcons.networkWired),
              if (adm)
                GlowCard(
                  glow: on ? C.green : C.muted,
                  child: SwitchListTile(
                    contentPadding: EdgeInsets.zero,
                    value: on,
                    title: Text('MikroTik support on (all sellers)', style: TextStyle(color: C.text, fontWeight: FontWeight.w700)),
                    onChanged: (v) async {
                      if (await webAct(context, 'mt_settings', {if (v) 'mt_enabled': '1'})) _reload();
                    },
                  ),
                )
              else if (!on)
                _note('MikroTik support is switched off by the administrator.', icon: Icons.pause_circle_outline),
              if (!adm && on) ...[
                const SizedBox(height: 4),
                GlowCard(
                  glow: perAp ? C.green : C.brand,
                  child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                    Row(children: [
                      Expanded(child: Text('Use MikroTik — every access point its own', style: TextStyle(color: C.text, fontWeight: FontWeight.w800, fontSize: 15))),
                      Switch(
                        value: perAp,
                        onChanged: (v) async {
                          final q = v
                              ? 'Give EVERY access point its own MikroTik? One is made here for each access point without one — then paste each script into that MikroTik.'
                              : 'Stop using MikroTik? Every access point runs its own captive portal again.';
                          if (!await confirm(context, 'MikroTik', q, ok: v ? 'Use MikroTik' : 'Stop')) return;
                          if (!context.mounted) return;
                          if (await webAct(context, 'mt_mode', {'on': v ? 1 : 0})) _reload();
                        },
                      ),
                    ]),
                    Text(perAp ? 'On: new access points get their own MikroTik automatically.' : 'Off: every access point runs its own captive portal.',
                        style: TextStyle(color: C.muted, fontSize: 12.5)),
                  ]),
                ),
              ],
              const SizedBox(height: 14),
              Text('Access points and their MikroTik (${rts.length})', style: TextStyle(color: C.text, fontWeight: FontWeight.w800, fontSize: 16)),
              const SizedBox(height: 8),
              if (rts.isEmpty) _note('No access point yet.'),
              for (final r in rts)
                Padding(
                  padding: const EdgeInsets.only(bottom: 8),
                  child: GlowCard(
                    glow: toInt(r['gateway_id']) > 0 ? (r['shared'] == true ? C.amber : C.green) : C.muted,
                    child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                      Text('${toStr(r['name'])}  ·  ${toStr(r['brand'])}${adm ? '  ·  ${toStr(r['seller'])}' : ''}',
                          style: TextStyle(color: C.text, fontWeight: FontWeight.w700), maxLines: 2, overflow: TextOverflow.ellipsis),
                      if (r['shared'] == true) Text('Shares a MikroTik — it needs its own', style: TextStyle(color: C.amber, fontSize: 12.5)),
                      const SizedBox(height: 6),
                      if (on)
                        DropdownButtonFormField<int>(
                          initialValue: toInt(r['gateway_id']) > 0 ? toInt(r['gateway_id']) : (perAp ? -1 : 0),
                          isExpanded: true,
                          decoration: const InputDecoration(labelText: 'Its MikroTik', isDense: true),
                          items: [
                            if (toInt(r['gateway_id']) > 0) DropdownMenuItem(value: toInt(r['gateway_id']), child: Text('MikroTik: ${toStr(r['gateway_name'])}', overflow: TextOverflow.ellipsis)),
                            if (!perAp) const DropdownMenuItem(value: 0, child: Text('None — the access point runs the portal')),
                            const DropdownMenuItem(value: -1, child: Text('+ New MikroTik for this access point')),
                            for (final f in free.where((f) => toInt(f['seller_id']) == toInt(r['seller_id'])))
                              DropdownMenuItem(value: toInt(f['id']), child: Text('MikroTik: ${toStr(f['name'])} (free)', overflow: TextOverflow.ellipsis)),
                          ],
                          onChanged: (v) async {
                            if (v == null || v == toInt(r['gateway_id'])) return;
                            if (await webAct(context, 'mt_gateway', {'id': r['id'], 'gw': v})) _reload();
                          },
                        )
                      else
                        Text(toInt(r['gateway_id']) > 0 ? 'MikroTik: ${toStr(r['gateway_name'])}' : 'Own captive portal', style: TextStyle(color: C.muted, fontSize: 12.5)),
                    ]),
                  ),
                ),
              const SizedBox(height: 10),
              Row(children: [
                Expanded(child: Text('MikroTik routers (${gws.length})', style: TextStyle(color: C.text, fontWeight: FontWeight.w800, fontSize: 16))),
                if (on)
                  TextButton.icon(
                    onPressed: () => showMessage(context, 'Turn on "Use MikroTik" (one is made for every access point), or choose "+ New MikroTik" for one access point, or add it under Access Points → Add access point → MikroTik.',
                        type: 'info', title: 'Add MikroTik'),
                    icon: const Icon(Icons.add),
                    label: const Text('Add'),
                  ),
              ]),
              const SizedBox(height: 6),
              if (gws.isEmpty) _note('No MikroTik yet.'),
              for (final g in gws)
                Padding(
                  padding: const EdgeInsets.only(bottom: 8),
                  child: InkWell(
                    borderRadius: BorderRadius.circular(16),
                    onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => MikroTikDetailScreen(id: toInt(g['id']), name: toStr(g['name'])))).then((_) => _reload()),
                    child: GlowCard(
                      glow: g['shared'] == true ? C.amber : (toInt(g['sync_at']) > now - 300 ? C.green : C.muted),
                      child: Row(children: [
                        const FaIcon(FontAwesomeIcons.networkWired, size: 22),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                            Text(toStr(g['name']), style: TextStyle(color: C.text, fontWeight: FontWeight.w800)),
                            Text(toInt(g['aps']) == 0 ? 'Free — no access point yet' : 'Access point: ${toStr(g['ap_name'])}${g['shared'] == true ? ' (+${toInt(g['aps']) - 1} shared)' : ''}',
                                style: TextStyle(color: toInt(g['aps']) == 1 ? C.text : C.amber, fontSize: 12.5)),
                            Text('Sync ${_mtAgo(toInt(g['sync_at']))} • ${toInt(g['online_phones'])} phones${toStr(g['version']).isNotEmpty ? ' • RouterOS ${toStr(g['version'])}' : ''}',
                                style: TextStyle(color: C.muted, fontSize: 12.5)),
                            Text('API: ${toInt(g['api_at']) == 0 ? 'not tried' : (g['api_ok'] == true ? 'reachable' : 'not reachable')}${adm ? ' • ${toStr(g['seller'])}' : ''}',
                                style: TextStyle(color: g['api_ok'] == true ? C.green : C.muted, fontSize: 12)),
                          ]),
                        ),
                        const Icon(Icons.chevron_right),
                      ]),
                    ),
                  ),
                ),
              _note('Phone → access point (open WiFi) → ITS MikroTik → this portal → voucher or payment → the MikroTik asks the RADIUS server. '
                  'The website reaches each MikroTik through its REST API when it has a public address, and through the 1-minute sync always (even behind the ISP NAT).'),
              const SizedBox(height: 24),
            ];
          },
        ),
      );
}

class MikroTikDetailScreen extends StatefulWidget {
  final int id;
  final String name;
  const MikroTikDetailScreen({super.key, required this.id, required this.name});
  @override
  State<MikroTikDetailScreen> createState() => _MikroTikDetailScreenState();
}

class _MikroTikDetailScreenState extends State<MikroTikDetailScreen> {
  int _n = 0;
  static const _icons = {'ok': Icons.check_circle, 'warn': Icons.warning_amber_rounded, 'fail': Icons.cancel, 'skip': Icons.remove_circle_outline};

  Color _col(String s) => s == 'ok' ? C.green : (s == 'fail' ? C.red : (s == 'warn' ? C.amber : C.muted));

  Future<void> _act(String act, {String? confirmText, Map<String, dynamic>? more}) async {
    if (confirmText != null && !await confirm(context, widget.name, confirmText, ok: 'Yes')) return;
    if (!mounted) return;
    if (await webAct(context, act, {'id': widget.id, ...?more})) setState(() => _n++);
  }

  Future<void> _apiSettings(Map<String, dynamic> a) async {
    final host = TextEditingController(text: toStr(a['host']));
    final port = TextEditingController(text: '${toInt(a['port']) > 0 ? toInt(a['port']) : 8443}');
    final user = TextEditingController(text: a['auth'] == 'custom' ? toStr(a['user']) : '');
    final pass = TextEditingController();
    var https = a['https'] != false;
    var verify = ['pin', 'ca', 'off'].contains(toStr(a['verify'])) ? toStr(a['verify']) : 'pin';
    final ok = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: C.card,
      builder: (c) => StatefulBuilder(
        builder: (c, set) => Padding(
          padding: EdgeInsets.fromLTRB(18, 16, 18, 18 + MediaQuery.of(c).viewInsets.bottom),
          child: SingleChildScrollView(
            child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
              const Text('REST API settings', style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
              const SizedBox(height: 12),
              Field(host, 'Address (public IP or name)', hint: toStr(a['cloud'], '41.59.10.20'), helper: 'Empty = automatic: MikroTik cloud name or the IP of its last sync.'),
              Field(port, 'Port', keyboard: TextInputType.number),
              SwitchListTile(contentPadding: EdgeInsets.zero, value: https, title: const Text('HTTPS (recommended)'), onChanged: (v) => set(() => https = v)),
              DropdownButtonFormField<String>(
                initialValue: verify,
                isExpanded: true,
                decoration: const InputDecoration(labelText: 'Certificate check'),
                items: const [
                  DropdownMenuItem(value: 'pin', child: Text('Pinned (reported by the router) — recommended')),
                  DropdownMenuItem(value: 'ca', child: Text('Public certificate (Let\'s Encrypt / CA)')),
                  DropdownMenuItem(value: 'off', child: Text('No check (not safe)')),
                ],
                onChanged: (v) => set(() => verify = v ?? 'pin'),
              ),
              const SizedBox(height: 12),
              Field(user, 'Own user (optional)', hint: 'sky-api', helper: 'Empty = the sky-api user made by the script.'),
              Field(pass, 'Password of your own user', obscure: true),
              FilledButton(onPressed: () => Navigator.pop(c, true), child: const Text('Save + test')),
            ]),
          ),
        ),
      ),
    );
    if (ok != true || !mounted) return;
    if (await webAct(context, 'mt_api_save', {
      'id': widget.id,
      'api_host': host.text.trim(),
      'api_port': port.text.trim(),
      'api_https': https ? '1' : '0',
      'api_verify': verify,
      'api_user': user.text.trim(),
      'api_pass': pass.text,
      if (user.text.trim().isEmpty) 'api_clear': '1',
      'test': '1',
    })) {
      setState(() => _n++);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: skyBar(widget.name),
        body: AsyncPage<Map<String, dynamic>>(
          key: ValueKey(_n),
          skeleton: const SkeletonDetail(),
          load: () => Api.I.getMap('mikrotik/script', {'id': widget.id}),
          build: (ctx, d, reload) {
            final script = toStr(d['script']);
            final health = toList(d['health']).map(toMap).toList();
            final aps = toList(d['access_points']).map(toMap).toList();
            final freeAps = toList(d['free_aps']).map(toMap).toList();
            final perAp = d['per_ap'] == true;
            final a = toMap(d['api']);
            final st = toMap(a['state']);
            final info = toMap(st['info']);
            final apiOk = st['ok'] == true;
            return [
              GlowCard(
                glow: aps.length == 1 ? C.green : C.amber,
                child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  Text('Its access point', style: TextStyle(color: C.text, fontWeight: FontWeight.w800, fontSize: 16)),
                  const SizedBox(height: 4),
                  if (aps.isEmpty) Text('None yet — one MikroTik serves ONE access point.', style: TextStyle(color: C.amber, fontSize: 12.5)),
                  for (final ap in aps)
                    ListTile(
                      dense: true,
                      contentPadding: EdgeInsets.zero,
                      leading: const Icon(Icons.wifi),
                      title: Text(toStr(ap['name'])),
                      subtitle: Text(toStr(ap['mac']).replaceAll(':', '-'), style: const TextStyle(fontFamily: kMono)),
                      trailing: perAp
                          ? null
                          : IconButton(
                              tooltip: 'Own portal again',
                              icon: const Icon(Icons.link_off),
                              onPressed: () async {
                                if (await webAct(context, 'mt_gateway', {'id': ap['id'], 'gw': 0})) setState(() => _n++);
                              },
                            ),
                    ),
                  if (aps.length > 1) ...[
                    Text('Several access points share this MikroTik — each needs its own.', style: TextStyle(color: C.amber, fontSize: 12.5)),
                    const SizedBox(height: 6),
                    FilledButton.icon(
                      onPressed: () => _act('mt_split', confirmText: 'Give every extra access point its own MikroTik (a free one or a new one)?'),
                      icon: const Icon(Icons.call_split, size: 18),
                      label: const Text('Give each access point its own MikroTik'),
                    ),
                  ],
                  if (aps.isEmpty && freeAps.isNotEmpty)
                    DropdownButtonFormField<int>(
                      isExpanded: true,
                      decoration: const InputDecoration(labelText: 'Choose its access point', isDense: true),
                      items: [for (final f in freeAps) DropdownMenuItem(value: toInt(f['id']), child: Text(toStr(f['name']), overflow: TextOverflow.ellipsis))],
                      onChanged: (v) async {
                        if (v == null) return;
                        if (await webAct(context, 'mt_gateway', {'id': v, 'gw': widget.id})) setState(() => _n++);
                      },
                    ),
                ]),
              ),
              const SizedBox(height: 12),
              GlowCard(
                glow: apiOk ? C.green : C.muted,
                child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  Row(children: [
                    Expanded(child: Text('REST API (RouterOS v7)', style: TextStyle(color: C.text, fontWeight: FontWeight.w800, fontSize: 16))),
                    Text(toInt(st['at']) == 0 ? 'not tried' : (apiOk ? 'reachable' : 'not reachable'), style: TextStyle(color: apiOk ? C.green : C.amber, fontWeight: FontWeight.w700, fontSize: 12.5)),
                  ]),
                  const SizedBox(height: 6),
                  KV('Address', toStr(a['using_host']).isEmpty ? '— (after the first sync)' : '${toStr(a['using_host'])}:${toInt(a['port'])} (${toStr(a['host_from'])})'),
                  KV('Login', '${toStr(a['user'])} • ${a['https'] == false ? 'HTTP' : 'HTTPS'} • ${toStr(a['verify'])}'),
                  if (toStr(info['version']).isNotEmpty) KV('Router', '${toStr(info['model'], toStr(info['board']))} • RouterOS ${toStr(info['version'])}'),
                  if (!apiOk && toStr(st['error']).isNotEmpty) Text(toStr(st['error']), style: TextStyle(color: C.amber, fontSize: 12.5)),
                  const SizedBox(height: 8),
                  Wrap(spacing: 8, runSpacing: 8, children: [
                    FilledButton.icon(onPressed: () => _act('mt_api_test'), icon: const Icon(Icons.power, size: 18), label: const Text('Test')),
                    OutlinedButton.icon(
                      onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => MikroTikLiveScreen(id: widget.id, name: widget.name))).then((_) => setState(() => _n++)),
                      icon: const Icon(Icons.bolt, size: 18),
                      label: const Text('Live'),
                    ),
                    OutlinedButton.icon(onPressed: () => _apiSettings(a), icon: const Icon(Icons.settings, size: 18), label: const Text('Settings')),
                    OutlinedButton.icon(onPressed: () => _act('mt_sync_update'), icon: const Icon(Icons.sync, size: 18), label: const Text('Update sync')),
                    if (apiOk)
                      OutlinedButton.icon(
                        onPressed: () => _act('mt_apply', confirmText: 'Send the whole setup script to this MikroTik now? Phones may be logged out for a moment.'),
                        icon: const Icon(Icons.cloud_upload_outlined, size: 18),
                        label: const Text('Apply script'),
                      ),
                    OutlinedButton.icon(
                      onPressed: () => _act('mt_reboot', confirmText: 'Restart this MikroTik? Phones are offline for about one minute.'),
                      icon: const Icon(Icons.restart_alt, size: 18, color: C.red),
                      label: const Text('Reboot', style: TextStyle(color: C.red)),
                    ),
                  ]),
                  const SizedBox(height: 8),
                  Text('Needs RouterOS v7 and a public IP or a port forward of TCP 8443. Behind 4G / carrier NAT the 1-minute sync still logs phones out, reboots and updates.',
                      style: TextStyle(color: C.muted, fontSize: 12)),
                ]),
              ),
              const SizedBox(height: 12),
              GlowCard(
                glow: C.brand,
                child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  Text('RouterOS script', style: TextStyle(color: C.text, fontWeight: FontWeight.w800, fontSize: 16)),
                  const SizedBox(height: 4),
                  Text('Winbox → New Terminal → paste everything. Its access point: WiFi open, NO captive portal, plugged into this MikroTik.', style: TextStyle(color: C.muted, fontSize: 12.5)),
                  const SizedBox(height: 10),
                  Row(children: [
                    Expanded(
                      child: FilledButton.icon(
                        onPressed: () => copyText(context, script, what: 'Script copied'),
                        icon: const Icon(Icons.copy, size: 18),
                        label: const Text('Copy script'),
                      ),
                    ),
                    const SizedBox(width: 8),
                    OutlinedButton.icon(
                      onPressed: () => _act('mt_relogin'),
                      icon: const Icon(Icons.file_download_outlined, size: 18),
                      label: const Text('Login page'),
                    ),
                  ]),
                  const SizedBox(height: 10),
                  Container(
                    constraints: const BoxConstraints(maxHeight: 260),
                    padding: const EdgeInsets.all(10),
                    decoration: BoxDecoration(color: C.bg, borderRadius: BorderRadius.circular(12), border: Border.all(color: C.line)),
                    child: SingleChildScrollView(child: SelectableText(script, style: const TextStyle(fontFamily: kMono, fontSize: 11))),
                  ),
                  const SizedBox(height: 6),
                  Text('The script contains the RADIUS secret and API password of this MikroTik — do not share it.', style: TextStyle(color: C.amber, fontSize: 12)),
                ]),
              ),
              const SizedBox(height: 12),
              _MtOptions(id: widget.id, o: toMap(d['options']), saved: () => setState(() => _n++)),
              const SizedBox(height: 12),
              Text('Health', style: TextStyle(color: C.text, fontWeight: FontWeight.w800, fontSize: 16)),
              const SizedBox(height: 8),
              for (final h in health)
                Padding(
                  padding: const EdgeInsets.only(bottom: 6),
                  child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    anyIcon(_icons[toStr(h['state'])] ?? Icons.circle_outlined, color: _col(toStr(h['state'])), size: 20),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                        Text(toStr(h['label']), style: TextStyle(color: C.text, fontWeight: FontWeight.w700, fontSize: 13)),
                        Text(toStr(h['message']), style: TextStyle(color: C.muted, fontSize: 12.5)),
                      ]),
                    ),
                  ]),
                ),
              const SizedBox(height: 24),
            ];
          },
        ),
      );
}

/// Live data straight from the MikroTik (REST API): phones logged in (log one out), hotspot hosts, interfaces.
class MikroTikLiveScreen extends StatefulWidget {
  final int id;
  final String name;
  const MikroTikLiveScreen({super.key, required this.id, required this.name});
  @override
  State<MikroTikLiveScreen> createState() => _MikroTikLiveScreenState();
}

class _MikroTikLiveScreenState extends State<MikroTikLiveScreen> {
  int _n = 0;

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: skyBar('Live • ${widget.name}'),
        body: AsyncPage<Map<String, dynamic>>(
          key: ValueKey(_n),
          skeleton: const SkeletonDetail(),
          load: () => Api.I.getMap('mikrotik/live', {'id': widget.id}),
          build: (ctx, d, reload) {
            if (d['ok'] != true) {
              return [
                _note('REST API: ${toStr(d['error'])}', icon: Icons.power_off),
                _note('Needs RouterOS v7 and a public IP or a port forward of TCP 8443. Behind 4G / carrier NAT the 1-minute sync still does the work.'),
              ];
            }
            final info = toMap(d['info']);
            final active = toList(d['active']).map(toMap).toList();
            final hosts = toMap(d['hosts']);
            final ifs = toList(d['interfaces']).map(toMap).toList();
            final memT = toInt(info['mem_total']);
            return [
              GlowCard(
                glow: C.green,
                child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  Text('${toStr(info['model'], toStr(info['board']))} • RouterOS ${toStr(info['version'])}', style: TextStyle(color: C.text, fontWeight: FontWeight.w800)),
                  Text('Identity ${toStr(info['identity'])} • up ${toStr(info['uptime'])}', style: TextStyle(color: C.muted, fontSize: 12.5)),
                  Text('CPU ${toInt(info['cpu'])}% • RAM ${memT > 0 ? (100 - 100 * toInt(info['mem_free']) ~/ memT) : 0}% • ${toInt(d['ms'])} ms', style: TextStyle(color: C.muted, fontSize: 12.5)),
                  if (info['identity_ok'] == false) Text('Warning: this address answers as another router.', style: TextStyle(color: C.red, fontSize: 12.5)),
                ]),
              ),
              const SizedBox(height: 10),
              Text('Phones logged in (${active.length}) • hosts ${toInt(hosts['total'])}', style: TextStyle(color: C.text, fontWeight: FontWeight.w800, fontSize: 16)),
              if (toInt(d['unknown']) > 0) _note('${toInt(d['unknown'])} logged in with a user that is not a voucher of this system — log them out if you do not know them.', icon: Icons.warning_amber_rounded),
              const SizedBox(height: 6),
              if (active.isEmpty) _note('Nobody is logged in.'),
              for (final a in active)
                Card(
                  child: ListTile(
                    title: Text('${toStr(a['user'])}${a['known'] == true ? '' : '  (not from this system)'}', style: TextStyle(fontFamily: kMono, color: a['known'] == true ? C.text : C.amber)),
                    subtitle: Text('${toStr(a['mac']).replaceAll(':', '-')} • ${toStr(a['ip'])}\n${toStr(a['uptime'])} • ${fmtBytes(toInt(a['bytes_in']) + toInt(a['bytes_out']))}'),
                    isThreeLine: true,
                    trailing: IconButton(
                      icon: const Icon(Icons.person_remove, color: C.red),
                      onPressed: () async {
                        if (!await confirm(context, 'Log out', 'Log this phone out of the MikroTik?', ok: 'Log out', danger: true)) return;
                        if (!context.mounted) return;
                        if (await webAct(context, 'mt_kick', {'id': widget.id, 'aid': a['id'], 'mac': a['mac']})) setState(() => _n++);
                      },
                    ),
                  ),
                ),
              const SizedBox(height: 10),
              Text('Interfaces', style: TextStyle(color: C.text, fontWeight: FontWeight.w800, fontSize: 16)),
              for (final f in ifs)
                ListTile(
                  dense: true,
                  contentPadding: EdgeInsets.zero,
                  leading: Icon(Icons.circle, size: 10, color: f['running'] == true ? C.green : C.muted),
                  title: Text('${toStr(f['name'])}  ·  ${toStr(f['type'])}', style: const TextStyle(fontFamily: kMono)),
                  trailing: Text('↓ ${fmtBytes(f['rx'])}  ↑ ${fmtBytes(f['tx'])}', style: TextStyle(color: C.muted, fontSize: 12)),
                ),
              const SizedBox(height: 24),
            ];
          },
        ),
      );
}

class _MtOptions extends StatefulWidget {
  final int id;
  final Map<String, dynamic> o;
  final VoidCallback saved;
  const _MtOptions({required this.id, required this.o, required this.saved});
  @override
  State<_MtOptions> createState() => _MtOptionsState();
}

class _MtOptionsState extends State<_MtOptions> {
  late String _wan = toStr(widget.o['wan']).isEmpty ? 'dhcp' : toStr(widget.o['wan']);
  late final _wanIf = TextEditingController(text: toStr(widget.o['wan_if']));
  late final _user = TextEditingController(text: toStr(widget.o['pppoe_user']));
  final _pass = TextEditingController();
  late final _sip = TextEditingController(text: toStr(widget.o['static_ip']));
  late final _sgw = TextEditingController(text: toStr(widget.o['static_gw']));
  late final _lan = TextEditingController(text: toStr(widget.o['lan']));
  late final _hsIf = TextEditingController(text: toStr(widget.o['hs_if']));
  late final _net = TextEditingController(text: toStr(widget.o['net']));
  late final _dns = TextEditingController(text: toStr(widget.o['dns']));
  late bool _rest = toStr(widget.o['rest'], '1') == '1';

  @override
  Widget build(BuildContext context) => GlowCard(
        child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          Text('Internet and ports', style: TextStyle(color: C.text, fontWeight: FontWeight.w800, fontSize: 16)),
          const SizedBox(height: 8),
          DropdownButtonFormField<String>(
            initialValue: _wan,
            isExpanded: true,
            decoration: const InputDecoration(labelText: 'Internet (WAN)'),
            items: const [
              DropdownMenuItem(value: 'dhcp', child: Text('DHCP (ISP router / fibre box)')),
              DropdownMenuItem(value: 'pppoe', child: Text('PPPoE (user + password)')),
              DropdownMenuItem(value: 'static', child: Text('Static IP')),
              DropdownMenuItem(value: 'keep', child: Text('Keep my WAN as it is')),
            ],
            onChanged: (v) => setState(() => _wan = v ?? 'dhcp'),
          ),
          Field(_wanIf, 'WAN port', hint: 'ether1'),
          if (_wan == 'pppoe') ...[
            Field(_user, 'PPPoE user'),
            Field(_pass, 'PPPoE password', hint: widget.o['pppoe_pass_set'] == true ? 'unchanged' : ''),
          ],
          if (_wan == 'static') ...[
            Field(_sip, 'WAN address', hint: '41.59.10.20/29'),
            Field(_sgw, 'WAN gateway', hint: '41.59.10.17'),
          ],
          Field(_lan, 'LAN ports for the access points', hint: 'ether2,ether3,ether4'),
          Field(_hsIf, 'OR an existing interface', hint: 'bridge'),
          Field(_net, 'Hotspot network', hint: '10.5.50.1/24'),
          Field(_dns, 'DNS servers', hint: '8.8.8.8,1.1.1.1'),
          SwitchListTile(
            contentPadding: EdgeInsets.zero,
            value: _rest,
            title: const Text('REST API for the website (RouterOS v7)'),
            subtitle: const Text('User sky-api, HTTPS port 8443, MikroTik cloud name — live view and instant actions'),
            onChanged: (v) => setState(() => _rest = v),
          ),
          const SizedBox(height: 4),
          FilledButton.icon(
            onPressed: () async {
              final ok = await webAct(context, 'mt_opts_save', {
                'id': widget.id,
                'wan': _wan,
                'wan_if': _wanIf.text.trim(),
                'pppoe_user': _user.text.trim(),
                'pppoe_pass': _pass.text.trim(),
                'static_ip': _sip.text.trim(),
                'static_gw': _sgw.text.trim(),
                'lan': _lan.text.trim(),
                'hs_if': _hsIf.text.trim(),
                'net': _net.text.trim(),
                'dns': _dns.text.trim(),
                'rest': _rest ? '1' : '0',
              });
              if (ok) widget.saved();
            },
            icon: const Icon(Icons.refresh, size: 18),
            label: const Text('Make the script'),
          ),
        ]),
      );
}

// ============================================================ App 1.13 — TV devices (website index.php v9.24, api 1.10)
/// TVs / devices without a browser linked to a voucher: they join the WiFi and log in by their MAC address (RADIUS MAC login).
class TvDevicesScreen extends StatefulWidget {
  const TvDevicesScreen({super.key});
  @override
  State<TvDevicesScreen> createState() => _TvDevicesScreenState();
}

class _TvDevicesScreenState extends State<TvDevicesScreen> {
  int _n = 0;
  void _reload() => setState(() => _n++);

  Future<void> _add() async {
    final mac = await askText(context, 'TV MAC address', label: 'On the TV: Settings → Network → About (Wi-Fi MAC)', hint: 'AA:BB:CC:DD:EE:FF');
    if (mac == null || mac.isEmpty || !mounted) return;
    final code = await askText(context, 'Voucher code', hint: 'e.g. PLB8EFMY');
    if (code == null || code.isEmpty || !mounted) return;
    final name = await askText(context, 'TV name (optional)', hint: 'Bar TV');
    if (!mounted) return;
    final move = await confirm(context, 'Move the voucher?',
        'If this voucher is already used on another phone or device, move it to the TV? That device is logged out.', ok: 'Move if needed');
    if (!mounted) return;
    if (await webAct(context, 'tv_add', {'mac': mac, 'code': code, if ((name ?? '').isNotEmpty) 'name': name, if (move) 'move': '1'})) _reload();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: skyBar('TV devices'),
        floatingActionButton: FloatingActionButton.extended(onPressed: _add, icon: const Icon(Icons.tv), label: const Text('Link TV')),
        body: AsyncPage<Map<String, dynamic>>(
          key: ValueKey(_n),
          skeleton: const SkeletonDetail(),
          load: () => Api.I.getMap('tv'),
          build: (ctx, d, reload) {
            final items = toList(d['items']).map(toMap).toList();
            final help = toList(d['help']).map((e) => toList(e).map((x) => toStr(x)).toList()).toList();
            final adm = d['is_admin'] == true;
            return [
              if (d['enabled'] != true) _note('TV connection is switched off by the administrator.', icon: Icons.pause_circle_outline),
              _note('Customers can also link a TV themselves on the WiFi login page (📺 Unganisha TV) with a voucher, or pay for the TV with mobile money. '
                  'On Omada the website opens the internet for a linked TV by itself within 1–2 minutes after the TV joins the WiFi — or tap the green WiFi button.'),
              if (items.isEmpty) _note('No TV linked yet.', icon: Icons.tv_off),
              for (final t in items)
                Padding(
                  padding: const EdgeInsets.only(bottom: 8),
                  child: GlowCard(
                    glow: t['online'] == true ? C.green : C.muted,
                    child: Row(children: [
                      const Text('📺', style: TextStyle(fontSize: 28)),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                          Text(toStr(t['name']).isEmpty ? 'TV' : toStr(t['name']), style: TextStyle(color: C.text, fontWeight: FontWeight.w800)),
                          const SizedBox(height: 2),
                          Text(toStr(t['mac']), style: TextStyle(color: C.muted, fontSize: 12.5, fontFamily: 'monospace')),
                          Text('${toStr(t['code'])}${toStr(t['package']).isEmpty ? '' : ' • ${toStr(t['package'])}'}${adm && toStr(t['seller']).isNotEmpty ? ' • ${toStr(t['seller'])}' : ''}',
                              style: TextStyle(color: C.muted, fontSize: 12.5), maxLines: 2, overflow: TextOverflow.ellipsis),
                        ]),
                      ),
                      StatusChip(t['online'] == true ? 'active' : 'expired', label: t['online'] == true ? 'ONLINE' : 'OFFLINE'),
                      if (t['online'] != true)
                        IconButton(
                          tooltip: 'Open the internet for this TV now',
                          icon: Icon(Icons.wifi, color: C.green),
                          onPressed: () async {
                            if (await webAct(context, 'tv_go', {'id': t['id']})) _reload();
                          },
                        ),
                      IconButton(
                        tooltip: 'Remove',
                        icon: Icon(Icons.delete_outline, color: C.red),
                        onPressed: () async {
                          if (!await confirm(context, 'Remove this TV?', 'The TV is logged out and the voucher forgets it.', ok: 'Remove', danger: true)) return;
                          if (!context.mounted) return;
                          if (await webAct(context, 'tv_remove', {'id': t['id']})) _reload();
                        },
                      ),
                    ]),
                  ),
                ),
              const SizedBox(height: 10),
              Text('Switch on the TV login', style: TextStyle(color: C.text, fontWeight: FontWeight.w800, fontSize: 16)),
              const SizedBox(height: 6),
              for (final h in help)
                if (h.length >= 2) _note('${h[0]}: ${h[1]}', icon: Icons.router_outlined),
              const SizedBox(height: 60),
            ];
          },
        ),
      );
}
