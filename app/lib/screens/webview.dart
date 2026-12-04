// In-app web page (voucher printing, posters, public WiFi map)
import 'package:flutter/material.dart';
import 'package:webview_flutter/webview_flutter.dart';

import '../api.dart';
import '../ui.dart';

class WebPage extends StatefulWidget {
  final String title;
  final String url;
  const WebPage({super.key, required this.title, required this.url});
  @override
  State<WebPage> createState() => _WebPageState();
}

class _WebPageState extends State<WebPage> {
  late final WebViewController _c;
  int _progress = 0;

  @override
  void initState() {
    super.initState();
    _c = WebViewController()
      ..setJavaScriptMode(JavaScriptMode.unrestricted)
      ..setBackgroundColor(Colors.white)
      ..setNavigationDelegate(NavigationDelegate(onProgress: (p) {
        if (mounted) setState(() => _progress = p);
      }))
      ..loadRequest(Uri.parse(widget.url));
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(
          title: Text(widget.title),
          actions: [
            IconButton(tooltip: 'Reload', icon: const Icon(Icons.refresh), onPressed: () => _c.reload()),
            IconButton(tooltip: 'Open in browser', icon: const Icon(Icons.open_in_browser), onPressed: () => openUrl(context, widget.url)),
          ],
          bottom: _progress < 100
              ? PreferredSize(preferredSize: const Size.fromHeight(3), child: LinearProgressIndicator(value: _progress / 100, minHeight: 3, color: C.cyan))
              : null,
        ),
        body: WebViewWidget(controller: _c),
      );
}

/// App 1.6 — any website page, signed in (one-time link from api.php "web/link").
/// The page keeps a normal website session, so its links, forms and buttons all work — exactly as on the website.
class WebAppPage extends StatefulWidget {
  final String title;
  final String page;
  final Map<String, dynamic>? query;
  const WebAppPage({super.key, required this.title, required this.page, this.query});
  @override
  State<WebAppPage> createState() => _WebAppPageState();
}

class _WebAppPageState extends State<WebAppPage> {
  WebViewController? _c;
  String _url = '';
  String? _error;
  int _progress = 0;

  @override
  void initState() {
    super.initState();
    _open();
  }

  Future<void> _open() async {
    setState(() { _error = null; _progress = 0; });
    try {
      final u = await Api.I.webLink(widget.page, widget.query);
      if (!mounted) return;
      final c = WebViewController()
        ..setJavaScriptMode(JavaScriptMode.unrestricted)
        ..setBackgroundColor(Colors.white)
        ..setNavigationDelegate(NavigationDelegate(
          onProgress: (p) { if (mounted) setState(() => _progress = p); },
          onPageFinished: (u) { if (mounted) setState(() => _url = u); },
        ))
        ..loadRequest(Uri.parse(u));
      setState(() { _c = c; _url = u; });
    } catch (e) {
      if (mounted) setState(() => _error = e is ApiException ? e.message : 'Could not open the page. Check the internet connection.');
    }
  }

  Future<bool> _back() async {
    final c = _c;
    if (c != null && await c.canGoBack()) { await c.goBack(); return false; }
    return true;
  }

  @override
  Widget build(BuildContext context) => PopScope(
        canPop: false,
        onPopInvokedWithResult: (didPop, _) async {
          if (didPop) return;
          final nav = Navigator.of(context);
          if (await _back()) nav.pop();
        },
        child: Scaffold(
          appBar: AppBar(
            title: Text(widget.title),
            actions: [
              IconButton(tooltip: 'Reload', icon: const Icon(Icons.refresh), onPressed: () => _c == null ? _open() : _c!.reload()),
              if (_url.isNotEmpty && !_url.contains('sso='))
                IconButton(tooltip: 'Open in browser', icon: const Icon(Icons.open_in_browser), onPressed: () => openUrl(context, _url)),
            ],
            bottom: _c != null && _progress < 100
                ? PreferredSize(preferredSize: const Size.fromHeight(3), child: LinearProgressIndicator(value: _progress / 100, minHeight: 3, color: C.cyan))
                : null,
          ),
          body: _error != null
              ? Center(child: Padding(padding: const EdgeInsets.all(24), child: Column(mainAxisSize: MainAxisSize.min, children: [
                  Text(_error!, textAlign: TextAlign.center, style: TextStyle(color: C.text)),
                  const SizedBox(height: 12),
                  FilledButton.icon(onPressed: _open, icon: const Icon(Icons.refresh), label: const Text('Try again')),
                ])))
              : _c == null
                  ? const Center(child: CircularProgressIndicator())
                  : WebViewWidget(controller: _c!),
        ),
      );
}
