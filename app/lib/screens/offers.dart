// Offers & happy hours (website v9.41): cheaper prices at chosen hours / days / dates on the captive portal
import 'package:flutter/material.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';

import '../api.dart';
import '../ui.dart';
import 'home.dart';

const _dayNames = {1: 'Mon', 2: 'Tue', 3: 'Wed', 4: 'Thu', 5: 'Fri', 6: 'Sat', 7: 'Sun'};

String _pct(dynamic v) {
  final d = toDouble(v);
  return d % 1 == 0 ? d.toStringAsFixed(0) : d.toStringAsFixed(1);
}

String offerWhen(Map<String, dynamic> o) {
  final w = <String>[];
  final days = toList(o['days']).map(toInt).toList();
  if (days.isNotEmpty) w.add(days.map((d) => _dayNames[d] ?? '').join(' '));
  if (toStr(o['time_from']).isNotEmpty && toStr(o['time_to']).isNotEmpty) w.add('${toStr(o['time_from'])}–${toStr(o['time_to'])}');
  if (toStr(o['date_from']).isNotEmpty || toStr(o['date_to']).isNotEmpty) {
    w.add('${toStr(o['date_from']).isEmpty ? '…' : fmtDate(o['date_from'], time: false)} → ${toStr(o['date_to']).isEmpty ? '…' : fmtDate(o['date_to'], time: false)}');
  }
  return w.isEmpty ? 'Always' : w.join(' • ');
}

class OffersScreen extends StatefulWidget {
  const OffersScreen({super.key});
  @override
  State<OffersScreen> createState() => _OffersScreenState();
}

class _OffersScreenState extends State<OffersScreen> {
  final _k = GlobalKey<AsyncPageState<Map<String, dynamic>>>();
  List<Map<String, dynamic>> _packages = [];

  Future<void> _edit([Map<String, dynamic>? o]) async {
    final saved = await Navigator.push<bool>(context, MaterialPageRoute(builder: (_) => OfferFormScreen(edit: o, packages: _packages)));
    if (saved == true) _k.currentState?.reload();
  }

  Future<void> _toggle(Map<String, dynamic> o) async {
    await runAction(context, 'offers/toggle', {'id': o['id']}, popupOnlyOnError: true);
    _k.currentState?.reload();
  }

  Future<void> _delete(Map<String, dynamic> o) async {
    if (!await confirm(context, 'Delete offer', 'Delete "${toStr(o['name'])}"?', ok: 'Delete', danger: true)) return;
    if (!mounted) return;
    await runAction(context, 'offers/delete', {'id': o['id']}, popupOnlyOnError: true);
    _k.currentState?.reload();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: skyBar('Offers & happy hours'),
        floatingActionButton: FloatingActionButton.extended(onPressed: () => _edit(), icon: const Icon(Icons.add), label: const Text('Offer')),
        body: AsyncPage<Map<String, dynamic>>(
          key: _k,
          skeleton: const SkeletonList(),
          load: () => Api.I.getMap('offers'),
          build: (ctx, d, reload) {
            if (d['ready'] == false) return [EmptyView(toStr(d['message'], 'Offers are not available yet.'), icon: Icons.sell_outlined)];
            _packages = toList(d['packages']).map(toMap).toList();
            final list = toList(d['offers']).map(toMap).toList();
            final live = list.where((o) => o['live'] == true).toList();
            return [
              GlowCard(
                glow: C.amber,
                child: Row(children: [
                  const FaIcon(FontAwesomeIcons.tags, color: C.amber, size: 28),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                      Text(live.isEmpty ? 'No offer on right now' : '🔥 On now: ${toStr(live.first['label'])}',
                          style: TextStyle(fontWeight: FontWeight.w800, fontSize: 15, color: live.isEmpty ? C.text : C.amber)),
                      const SizedBox(height: 4),
                      Text('Cheaper prices at chosen hours, days or dates. Customers see the old price crossed out on the captive portal and pay the offer price.',
                          style: TextStyle(color: C.muted, fontSize: 12.5)),
                    ]),
                  ),
                ]),
              ),
              const SectionTitle('Your offers'),
              if (list.isEmpty) const EmptyView('No offers yet. Tip: a happy hour at your quietest hours (Business Insights → busy hours) brings more customers.', icon: Icons.local_offer_outlined),
              for (final o in list)
                Padding(
                  padding: const EdgeInsets.only(bottom: 10),
                  child: Opacity(
                    opacity: o['is_active'] == true ? 1.0 : 0.55,
                    child: GlowCard(
                      glow: o['live'] == true ? C.amber : null,
                      onTap: () => _edit(o),
                      child: Row(children: [
                        Container(
                          width: 62,
                          padding: const EdgeInsets.symmetric(vertical: 12),
                          decoration: BoxDecoration(color: C.amber.withValues(alpha: .16), borderRadius: BorderRadius.circular(14)),
                          child: Text('−${_pct(o['percent'])}%', textAlign: TextAlign.center, style: const TextStyle(color: C.amber, fontWeight: FontWeight.w900, fontSize: 16)),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                            Row(children: [
                              Flexible(child: Text(toStr(o['name']), style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15), overflow: TextOverflow.ellipsis)),
                              if (o['live'] == true) const Padding(padding: EdgeInsets.only(left: 6), child: StatusChip('active', label: 'On now')),
                            ]),
                            const SizedBox(height: 2),
                            Text(toStr(o['package_name'], 'All packages'), style: TextStyle(color: C.muted, fontSize: 12.5)),
                            Text(offerWhen(o), style: TextStyle(color: C.text, fontSize: 12.5)),
                          ]),
                        ),
                        PopupMenuButton<String>(
                          onSelected: (v) => v == 'toggle' ? _toggle(o) : (v == 'delete' ? _delete(o) : _edit(o)),
                          itemBuilder: (_) => [
                            const PopupMenuItem(value: 'edit', child: Text('Edit')),
                            PopupMenuItem(value: 'toggle', child: Text(o['is_active'] == true ? 'Pause' : 'Switch on')),
                            const PopupMenuItem(value: 'delete', child: Text('Delete')),
                          ],
                        ),
                      ]),
                    ),
                  ),
                ),
            ];
          },
        ),
      );
}

class OfferFormScreen extends StatefulWidget {
  final Map<String, dynamic>? edit;
  final List<Map<String, dynamic>> packages;
  const OfferFormScreen({super.key, this.edit, required this.packages});
  @override
  State<OfferFormScreen> createState() => _OfferFormScreenState();
}

class _OfferFormScreenState extends State<OfferFormScreen> {
  final _name = TextEditingController(text: 'Happy hour');
  final _pctC = TextEditingController(text: '20');
  int _pkg = 0;
  final Set<int> _days = {};
  String _from = '', _to = '', _dFrom = '', _dTo = '';
  bool _active = true;

  @override
  void initState() {
    super.initState();
    final o = widget.edit;
    if (o != null) {
      _name.text = toStr(o['name']);
      _pctC.text = _pct(o['percent']);
      _pkg = toInt(o['package_id']);
      _days.addAll(toList(o['days']).map(toInt));
      _from = toStr(o['time_from']);
      _to = toStr(o['time_to']);
      _dFrom = toStr(o['date_from']);
      _dTo = toStr(o['date_to']);
      _active = o['is_active'] == true;
    }
    if (!widget.packages.any((p) => toInt(p['id']) == _pkg)) _pkg = 0;
  }

  String _ymd(DateTime d) => '${d.year}-${two(d.month)}-${two(d.day)}';

  void _preset(String n, int p, String f, String t, List<int> d, {bool today = false}) => setState(() {
        _name.text = n;
        _pctC.text = '$p';
        _from = f;
        _to = t;
        _days
          ..clear()
          ..addAll(d);
        _dFrom = today ? _ymd(DateTime.now()) : '';
        _dTo = _dFrom;
      });

  Future<void> _pickTime(bool start) async {
    final cur = start ? _from : _to;
    final parts = cur.split(':');
    final t = await showTimePicker(
      context: context,
      initialTime: parts.length == 2 ? TimeOfDay(hour: int.tryParse(parts[0]) ?? 12, minute: int.tryParse(parts[1]) ?? 0) : const TimeOfDay(hour: 14, minute: 0),
      builder: (c, w) => MediaQuery(data: MediaQuery.of(c).copyWith(alwaysUse24HourFormat: true), child: w!),
    );
    if (t == null) return;
    final v = '${two(t.hour)}:${two(t.minute)}';
    setState(() {
      if (start) {
        _from = v;
      } else {
        _to = v;
      }
    });
  }

  Future<void> _pickDate(bool start) async {
    final cur = DateTime.tryParse(start ? _dFrom : _dTo) ?? DateTime.now();
    final d = await showDatePicker(context: context, initialDate: cur, firstDate: DateTime.now().subtract(const Duration(days: 365)), lastDate: DateTime.now().add(const Duration(days: 730)));
    if (d == null) return;
    setState(() {
      if (start) {
        _dFrom = _ymd(d);
      } else {
        _dTo = _ymd(d);
      }
    });
  }

  Future<void> _save() async {
    final p = double.tryParse(_pctC.text.replaceAll(',', '.')) ?? 0;
    if (p < 1 || p > 90) {
      showMessage(context, 'Discount must be between 1 and 90 %.', type: 'warning');
      return;
    }
    final r = await runAction(context, 'offers/save', {
      if (widget.edit != null) 'id': widget.edit!['id'],
      'name': _name.text.trim(),
      'percent': p,
      'package_id': _pkg,
      'days': (_days.toList()..sort()),
      'time_from': _from,
      'time_to': _to,
      'date_from': _dFrom,
      'date_to': _dTo,
      if (_active) 'is_active': 1,
    });
    if (r != null && r.ok && mounted) Navigator.pop(context, true);
  }

  Widget _pickBox(String label, String value, VoidCallback onTap, VoidCallback onClear) => Expanded(
        child: Padding(
          padding: const EdgeInsets.only(bottom: 14),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Padding(padding: const EdgeInsets.only(bottom: 6, left: 2), child: Text(label, style: TextStyle(color: C.text, fontWeight: FontWeight.w600, fontSize: 13.5))),
            InkWell(
              onTap: onTap,
              borderRadius: BorderRadius.circular(12),
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 14),
                decoration: BoxDecoration(border: Border.all(color: C.line), borderRadius: BorderRadius.circular(12)),
                child: Row(children: [
                  Expanded(child: Text(value.isEmpty ? '—' : value, style: TextStyle(color: value.isEmpty ? C.muted : C.text, fontWeight: FontWeight.w600))),
                  if (value.isNotEmpty) InkWell(onTap: onClear, child: Icon(Icons.close, size: 18, color: C.muted)),
                ]),
              ),
            ),
          ]),
        ),
      );

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: skyBar(widget.edit == null ? 'New offer' : 'Edit offer'),
        body: ListView(padding: const EdgeInsets.fromLTRB(16, 12, 16, 40), children: [
          Wrap(spacing: 8, runSpacing: 8, children: [
            ActionChip(avatar: const Text('☀️'), label: const Text('Happy hour'), onPressed: () => _preset('Happy hour', 20, '14:00', '17:00', [1, 2, 3, 4, 5])),
            ActionChip(avatar: const Text('🌙'), label: const Text('Night'), onPressed: () => _preset('Usiku', 30, '22:00', '06:00', [])),
            ActionChip(avatar: const Text('🎉'), label: const Text('Weekend'), onPressed: () => _preset('Wikendi', 15, '', '', [6, 7])),
            ActionChip(avatar: const Text('⚡'), label: const Text('Flash (today)'), onPressed: () => _preset('Flash', 25, '', '', [], today: true)),
          ]),
          const SizedBox(height: 16),
          Field(_name, 'Name (shown to customers)'),
          Field(_pctC, 'Discount %', keyboard: const TextInputType.numberWithOptions(decimal: true)),
          labeled(
            'Package',
            DropdownButtonFormField<int>(
              initialValue: _pkg,
              isExpanded: true,
              items: [
                const DropdownMenuItem(value: 0, child: Text('All packages')),
                for (final p in widget.packages) DropdownMenuItem(value: toInt(p['id']), child: Text('${toStr(p['name'])} — ${money(p['price'])}', overflow: TextOverflow.ellipsis)),
              ],
              onChanged: (v) => setState(() => _pkg = v ?? 0),
            ),
          ),
          Padding(padding: const EdgeInsets.only(bottom: 6, left: 2), child: Text('Days', style: TextStyle(color: C.text, fontWeight: FontWeight.w600, fontSize: 13.5))),
          Wrap(spacing: 6, runSpacing: 6, children: [
            for (final e in _dayNames.entries)
              FilterChip(
                label: Text(e.value),
                selected: _days.contains(e.key),
                onSelected: (v) => setState(() {
                  if (v) {
                    _days.add(e.key);
                  } else {
                    _days.remove(e.key);
                  }
                }),
              ),
          ]),
          Padding(padding: const EdgeInsets.only(top: 4, bottom: 14, left: 2), child: Text('None selected = every day.', style: TextStyle(color: C.muted, fontSize: 12))),
          Row(children: [
            _pickBox('From (time)', _from, () => _pickTime(true), () => setState(() => _from = '')),
            const SizedBox(width: 10),
            _pickBox('To (time)', _to, () => _pickTime(false), () => setState(() => _to = '')),
          ]),
          Row(children: [
            _pickBox('From (date)', _dFrom, () => _pickDate(true), () => setState(() => _dFrom = '')),
            const SizedBox(width: 10),
            _pickBox('To (date)', _dTo, () => _pickDate(false), () => setState(() => _dTo = '')),
          ]),
          Text('Night hours like 22:00 → 06:00 work too. No time = all day.', style: TextStyle(color: C.muted, fontSize: 12)),
          SwitchListTile(value: _active, onChanged: (v) => setState(() => _active = v), title: const Text('Active'), contentPadding: EdgeInsets.zero),
          const SizedBox(height: 8),
          GradButton(label: 'Save offer', onPressed: _save, icon: Icons.check),
        ]),
      );
}
