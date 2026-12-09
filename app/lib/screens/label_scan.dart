// App 1.10 (api 1.8.3, website v9.20) — SCAN THE LABEL of a router / access point with the camera:
// the phone reads the S/N barcode, MAC barcode and QR code (Device Key) live; "AI photo" sends one photo to the website, where
// Claude reads the printed text (only when the administrator added an AI key). The result only fills the form — check it before saving.
import 'dart:async';
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:mobile_scanner/mobile_scanner.dart';

import '../api.dart';
import '../ui.dart';
import 'home.dart';

class LabelResult {
  String mac = '', sn = '', model = '', key = '';
  bool get isEmpty => mac.isEmpty && sn.isEmpty && model.isEmpty && key.isEmpty;
  /// Keep what was found already; fill the blanks from [o].
  void fillFrom(LabelResult o) {
    if (mac.isEmpty) mac = o.mac;
    if (sn.isEmpty) sn = o.sn;
    if (model.isEmpty) model = o.model;
    if (key.isEmpty) key = o.key;
  }
}

final _hex12 = RegExp(r'^[0-9A-F]{12}$');

String cleanMac(String v) {
  final s = v.toUpperCase().replaceAll('O', '0').replaceAll(RegExp(r'[^0-9A-F]'), '');
  if (!_hex12.hasMatch(s)) return '';
  return [for (var i = 0; i < 12; i += 2) s.substring(i, i + 2)].join('-');
}

String cleanSn(String v) {
  final s = v.toUpperCase().replaceAll(RegExp(r'[^A-Z0-9]'), '');
  return s.length >= 6 && s.length <= 32 ? s : '';
}

/// Same rules as the website's label scanner: key=value pairs (QR / URL), plain barcodes (12 hex = MAC, else S/N),
/// a QR code that is only a long code = the Omada Device Key, then the printed text (S/N:, MAC:, model).
LabelResult parseLabel(List<(String, String)> codes, [String text = '']) {
  final r = LabelResult();
  void kv(String k, String v) {
    k = k.toLowerCase().replaceAll(RegExp(r'[^a-z]'), '');
    v = v.trim();
    if (r.sn.isEmpty && RegExp(r'^(sn|serial|serialnumber|serialno)$').hasMatch(k)) {
      r.sn = cleanSn(v);
    } else if (r.mac.isEmpty && k.contains('mac')) {
      r.mac = cleanMac(v);
    } else if (r.key.isEmpty && RegExp(r'(devicekey|key|dk)$').hasMatch(k)) {
      final x = v.replaceAll(RegExp(r'[^A-Za-z0-9\-]'), '').toUpperCase();
      r.key = x.length > 64 ? x.substring(0, 64) : x;
    } else if (r.model.isEmpty && RegExp(r'^(model|pn|productname)$').hasMatch(k)) {
      r.model = v.length > 40 ? v.substring(0, 40) : v;
    }
  }

  for (final (_, v) in codes) {
    final u = Uri.tryParse(v);
    if (u != null && u.hasScheme && u.queryParameters.isNotEmpty) u.queryParameters.forEach(kv);
    for (final p in v.split(RegExp(r'[;,&|\n\r]+'))) {
      final m = RegExp(r'^\s*([A-Za-z][A-Za-z /_.\-]{0,20}?)\s*[:=]\s*(\S.*)$').firstMatch(p);
      if (m != null) kv(m.group(1)!, m.group(2)!);
    }
  }
  for (final (t, v) in codes) {
    if (t.contains('qr') || RegExp(r'[:=/]').hasMatch(v)) continue;
    final s = v.toUpperCase().replaceAll(RegExp(r'[^A-Z0-9]'), '');
    if (r.mac.isEmpty && _hex12.hasMatch(s)) {
      r.mac = cleanMac(s);
    } else if (r.sn.isEmpty && s.length >= 8 && s.length <= 24 && !_hex12.hasMatch(s)) {
      r.sn = s;
    }
  }
  for (final (t, v) in codes) {
    if (r.key.isNotEmpty || !t.contains('qr')) continue;
    final s = v.trim().toUpperCase();
    if (RegExp(r'^[A-Z0-9\-]{12,64}$').hasMatch(s) && s != r.sn && !_hex12.hasMatch(s)) r.key = s;
  }
  final up = text.toUpperCase();
  if (r.mac.isEmpty) {
    final m = RegExp(r'MAC[^0-9A-FO]{0,12}((?:[0-9A-FO]{2}[-:. ]?){5}[0-9A-FO]{2})').firstMatch(up) ??
        RegExp(r'\b((?:[0-9A-F]{2}[-:]){5}[0-9A-F]{2})\b').firstMatch(up);
    if (m != null) r.mac = cleanMac(m.group(1)!);
  }
  if (r.sn.isEmpty) {
    final m = RegExp(r'\bS\s?[/I1]?\s?N\b\s*[:.\-]?\s*([A-Z0-9]{8,24})').firstMatch(up);
    if (m != null) r.sn = cleanSn(m.group(1)!);
  }
  if (r.model.isEmpty) {
    final m = RegExp(r'\b(EAP\s?\d{3,4}(?:-[A-Z]+)?|ER\d{3,4}[A-Z]*|RG-[A-Z0-9\-]{3,20}|WR\d{3,5}[A-Z0-9]*)\b').firstMatch(up);
    if (m != null) r.model = m.group(1)!.replaceAll(RegExp(r'\s+'), '');
  }
  return r;
}

/// Opens the camera scanner; returns what was read (null = cancelled).
Future<LabelResult?> scanLabel(BuildContext context) =>
    Navigator.push<LabelResult>(context, MaterialPageRoute(builder: (_) => const LabelScanScreen()));

class LabelScanScreen extends StatefulWidget {
  const LabelScanScreen({super.key});
  @override
  State<LabelScanScreen> createState() => _LabelScanScreenState();
}

class _LabelScanScreenState extends State<LabelScanScreen> {
  final _ctl = MobileScannerController(
    detectionSpeed: DetectionSpeed.normal,
    formats: const [BarcodeFormat.qrCode, BarcodeFormat.code128, BarcodeFormat.code39, BarcodeFormat.code93, BarcodeFormat.dataMatrix, BarcodeFormat.ean13],
  );
  StreamSubscription<BarcodeCapture>? _sub;
  final List<(String, String)> _codes = [];
  LabelResult _ai = LabelResult();
  String _aiText = '';
  bool _busy = false;

  LabelResult get _res => parseLabel(_codes)..fillFrom(_ai);

  @override
  void initState() {
    super.initState();
    _sub = _ctl.barcodes.listen(_onCapture);
  }

  void _onCapture(BarcodeCapture c) {
    var added = false;
    for (final b in c.barcodes) {
      final v = (b.rawValue ?? '').trim();
      if (v.isEmpty || _codes.any((x) => x.$2 == v)) continue;
      _codes.add((b.format.name.toLowerCase(), v));
      added = true;
    }
    if (added && mounted) setState(() {});
  }

  /// One photo: barcodes in it (on the phone) + AI reading of the text on the website (when the administrator set it up).
  Future<void> _photo() async {
    setState(() => _busy = true);
    try {
      final f = await ImagePicker().pickImage(source: ImageSource.camera, maxWidth: 1400, maxHeight: 1400, imageQuality: 82);
      if (f == null) return;
      try {
        final cap = await _ctl.analyzeImage(f.path);
        if (cap != null) _onCapture(cap);
      } catch (_) {}
      final b64 = base64Encode(await f.readAsBytes());
      final d = await Api.I.postData('routers/label', {'image': b64});
      if (d['ai'] != true) {
        if (mounted) showMessage(context, toStr(d['message'], 'AI is not set up — point the camera at the barcodes and the QR code instead.'), type: 'warning');
        return;
      }
      final a = LabelResult()
        ..mac = cleanMac(toStr(d['mac']))
        ..sn = cleanSn(toStr(d['sn']))
        ..model = toStr(d['model'])
        ..key = toStr(d['key']);
      setState(() {
        _ai = a;
        _aiText = [if (a.model.isNotEmpty) a.model, if (toStr(d['brand']).isNotEmpty) toStr(d['brand'])].join(' • ');
      });
    } on ApiException catch (e) {
      if (mounted) showMessage(context, e.message, type: 'danger');
    } catch (e) {
      if (mounted) showMessage(context, 'Could not take the photo: $e', type: 'danger');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  void dispose() {
    _sub?.cancel();
    _ctl.dispose();
    super.dispose();
  }

  Widget _row(String label, String value) => Padding(
        padding: const EdgeInsets.symmetric(vertical: 3),
        child: Row(children: [
          anyIcon(value.isEmpty ? Icons.radio_button_unchecked : Icons.check_circle, size: 18, color: value.isEmpty ? C.muted : C.green),
          const SizedBox(width: 8),
          SizedBox(width: 92, child: Text(label, style: TextStyle(color: C.muted))),
          Expanded(child: Text(value.isEmpty ? '—' : value, style: TextStyle(color: C.text, fontFamily: kMono, fontWeight: FontWeight.w700))),
        ]),
      );

  @override
  Widget build(BuildContext context) {
    final r = _res;
    return Scaffold(
      appBar: skyBar('Scan the label', actions: [
        IconButton(icon: const Icon(Icons.flashlight_on_outlined), tooltip: 'Torch', onPressed: () => _ctl.toggleTorch()),
      ]),
      body: Column(children: [
        Expanded(
          child: Stack(fit: StackFit.expand, children: [
            MobileScanner(controller: _ctl),
            Center(
              child: Container(
                width: 280,
                height: 170,
                decoration: BoxDecoration(border: Border.all(color: Colors.white, width: 2), borderRadius: BorderRadius.circular(14)),
              ),
            ),
            Positioned(
              left: 12,
              right: 12,
              bottom: 12,
              child: Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(color: Colors.black54, borderRadius: BorderRadius.circular(10)),
                child: const Text('Point the camera at the sticker under the device: the S/N barcode, the MAC barcode and the QR code.',
                    textAlign: TextAlign.center, style: TextStyle(color: Colors.white, fontSize: 12.5)),
              ),
            ),
          ]),
        ),
        Container(
          color: C.card,
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 16),
          child: SafeArea(
            top: false,
            child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
              _row('MAC', r.mac),
              _row('S/N', r.sn),
              _row('Model', r.model),
              _row('Device Key', r.key),
              if (_aiText.isNotEmpty) Text('AI: $_aiText', style: TextStyle(color: C.muted, fontSize: 12)),
              if (_codes.isNotEmpty)
                Text('${_codes.length} code(s) read', style: TextStyle(color: C.muted, fontSize: 12)),
              const SizedBox(height: 10),
              Row(children: [
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: _busy ? null : _photo,
                    icon: _busy ? const SizedBox(width: 16, height: 16, child: CircularProgressIndicator(strokeWidth: 2)) : const Icon(Icons.auto_awesome, size: 18),
                    label: const Text('AI photo'),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: FilledButton.icon(
                    onPressed: r.isEmpty ? null : () => Navigator.pop(context, r),
                    icon: const Icon(Icons.check, size: 18),
                    label: const Text('Use these'),
                  ),
                ),
              ]),
            ]),
          ),
        ),
      ]),
    );
  }
}
