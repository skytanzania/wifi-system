// SKY WIFI TANZANIA — API client for api.php (see server/API-DOCS.md)
import 'dart:async';
import 'dart:convert';
import 'dart:typed_data';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

/// The live server. Can be changed in the app (long-press the logo on the sign-in screen).
const String kDefaultApi = 'https://wifi.skytanzania.co.tz/api.php';

class ApiException implements Exception {
  final String message;
  final String code;
  final int status;
  final Map<String, dynamic>? body;
  ApiException(this.message, {this.code = 'error', this.status = 0, this.body});
  bool get isAuth => status == 401;
  bool get isLocked => status == 423;
  @override
  String toString() => message;
}

/// Answer of a write (website action): ok + type (success / info / warning / danger) + message.
class ActionResult {
  final bool ok;
  final String type;
  final String message;
  final Map<String, dynamic> params;
  final Map<String, dynamic> raw;
  ActionResult({required this.ok, required this.type, required this.message, this.params = const {}, this.raw = const {}});

  factory ActionResult.fromJson(Map<String, dynamic> j) {
    final ok = j['ok'] == true;
    var msg = j['message'];
    if (msg is! String) msg = ok ? 'Done' : (j['msg']?.toString() ?? 'Something went wrong');
    final p = j['params'];
    return ActionResult(
      ok: ok,
      type: (j['type'] ?? (ok ? 'success' : 'danger')).toString(),
      message: msg.toString(),
      params: p is Map ? Map<String, dynamic>.from(p) : <String, dynamic>{},
      raw: j,
    );
  }
}

/// One page of a list: items + paging + extra values sent with the list.
class PageResult {
  final List<dynamic> items;
  final int page;
  final int pages;
  final int total;
  final Map<String, dynamic> extra;
  PageResult(this.items, this.page, this.pages, this.total, this.extra);
  bool get hasMore => page < pages;
}

class Api {
  Api._();
  static final Api I = Api._();

  static const _secure = FlutterSecureStorage(aOptions: AndroidOptions(encryptedSharedPreferences: true));
  String base = kDefaultApi;
  String? token;

  /// Some hostings remove the Authorization / X-Api-Token headers before PHP sees them (the server then answers
  /// "Sign in first (Authorization: Bearer TOKEN)" although the app is signed in). When that happens once, the token
  /// is also sent in the address (?token=…) from then on — remembered on the phone.
  bool tokenInQuery = false;

  /// Called when the token is no longer valid (→ sign-in screen).
  void Function()? onUnauthorized;

  /// Called when the seller account is locked (HTTP 423) — home = "locked" or "commission".
  void Function(String home)? onLocked;

  Future<void> init() async {
    try {
      final p = await SharedPreferences.getInstance();
      base = p.getString('api_base') ?? kDefaultApi;
      tokenInQuery = p.getBool('token_in_query') ?? false;
    } catch (_) {}
    try {
      token = await _secure.read(key: 'token');
    } catch (_) {
      token = null;
    }
  }

  Future<void> setBase(String b) async {
    base = b.trim().isEmpty ? kDefaultApi : b.trim();
    final p = await SharedPreferences.getInstance();
    await p.setString('api_base', base);
  }

  /// [persist] = false ("Keep me logged in" unticked): the token lives only until the app is closed.
  Future<void> saveToken(String? t, {bool persist = true}) async {
    token = t;
    try {
      if (t == null || !persist) {
        await _secure.delete(key: 'token');
      } else {
        await _secure.write(key: 'token', value: t);
      }
    } catch (_) {}
  }

  Uri uri(String route, [Map<String, dynamic>? q]) {
    final u = Uri.parse(base);
    final params = <String, String>{...u.queryParameters, 'r': route};
    if (tokenInQuery && token != null) params['token'] = token!;
    q?.forEach((k, v) {
      if (v != null && '$v'.isNotEmpty) params[k] = '$v';
    });
    return u.replace(queryParameters: params);
  }

  /// One HTTP call that follows redirects itself (the website answers 301 for "api.php" → "api" etc.).
  /// Dart does not follow redirects for POST, and may drop headers on GET redirects — so the request is
  /// sent again to the new address with the same method, headers and body, and that address is remembered.
  Future<http.Response> _call(String method, Uri u, [String? body]) async {
    var target = u;
    for (var hop = 0; hop < 5; hop++) {
      final req = http.Request(method, target)
        ..followRedirects = false
        ..headers.addAll(_headers);
      if (body != null) req.body = body;
      final r = await http.Response.fromStream(await req.send());
      final loc = r.headers['location'];
      if (r.statusCode >= 300 && r.statusCode < 400 && loc != null && loc.isNotEmpty) {
        var next = target.resolve(loc);
        // keep our parameters (r=…, page=…) if the redirect lost them
        if (next.queryParameters['r'] == null && target.queryParameters.isNotEmpty) {
          next = next.replace(queryParameters: {...target.queryParameters, ...next.queryParameters});
        }
        await _learnBase(next);
        target = next;
        continue;
      }
      return r;
    }
    throw ApiException('The server keeps redirecting. Check the server address.', code: 'redirect_loop');
  }

  /// Remember the address the server redirected to (only the address — never the route parameters).
  Future<void> _learnBase(Uri u) async {
    // only an address that is still the API (…/api.php or …/api), never a web page
    if (!RegExp(r'/api(\.php)?/?$').hasMatch(u.path)) return;
    final nb = Uri(scheme: u.scheme, host: u.host, port: u.hasPort ? u.port : null, path: u.path).toString();
    if (nb != base && nb.startsWith('http')) {
      try {
        await setBase(nb);
      } catch (_) {
        base = nb;
      }
    }
  }

  Map<String, String> get _headers => {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        if (token != null) 'Authorization': 'Bearer $token',
        if (token != null) 'X-Api-Token': token!,
      };

  /// The server did not receive the token in the headers → send it in the address from now on.
  Future<bool> _switchToQueryToken() async {
    if (tokenInQuery || token == null) return false;
    tokenInQuery = true;
    try {
      final p = await SharedPreferences.getInstance();
      await p.setBool('token_in_query', true);
    } catch (_) {}
    return true;
  }

  Future<Map<String, dynamic>> _send(String route, Future<http.Response> Function() call) async {
    http.Response r;
    try {
      r = await call().timeout(const Duration(seconds: 60));
    } on TimeoutException {
      throw ApiException('The server is taking too long. Check your internet and try again.', code: 'timeout');
    } on ApiException {
      rethrow;
    } catch (_) {
      throw ApiException('No internet connection. Check your mobile data or WiFi and try again.', code: 'network');
    }
    Map<String, dynamic> j;
    try {
      final d = jsonDecode(utf8.decode(r.bodyBytes));
      j = d is Map<String, dynamic> ? d : <String, dynamic>{'ok': false, 'message': 'Unexpected answer from the server.'};
    } catch (_) {
      throw ApiException(
          r.statusCode == 404
              ? 'api.php was not found on the server (HTTP 404). Upload api.php next to index.php.'
              : 'Unexpected answer from the server (HTTP ${r.statusCode}). Try again in a moment.',
          code: 'bad_response',
          status: r.statusCode);
    }
    final msg = (j['message'] is String ? j['message'] as String : null) ?? 'Something went wrong (HTTP ${r.statusCode}).';
    if (r.statusCode == 401 && !route.startsWith('auth/login') && !route.startsWith('auth/register')) {
      // headers removed by the hosting: try again with the token in the address (once), before signing the user out
      if ((j['error'] ?? '').toString() == 'no_token' && await _switchToQueryToken()) return _send(route, call);
      if (token != null) {
        await saveToken(null);
        onUnauthorized?.call();
      }
      throw ApiException(msg, code: (j['error'] ?? 'invalid_token').toString(), status: 401, body: j);
    }
    if (r.statusCode == 423) {
      onLocked?.call((j['home'] ?? 'locked').toString());
      throw ApiException(msg, code: 'account_locked', status: 423, body: j);
    }
    if (r.statusCode >= 500) {
      throw ApiException(msg, code: (j['error'] ?? 'server_error').toString(), status: r.statusCode, body: j);
    }
    j['_status'] = r.statusCode;
    return j;
  }

  /// GET → the full JSON answer (used for live routes).
  Future<Map<String, dynamic>> raw(String route, [Map<String, dynamic>? q]) =>
      _send(route, () => _call('GET', uri(route, q)));

  /// GET a file (PDF report …) → its bytes. A JSON answer means an error (message shown to the user).
  Future<Uint8List> bytes(String route, [Map<String, dynamic>? q]) async {
    http.Response r;
    try {
      r = await _call('GET', uri(route, q)).timeout(const Duration(seconds: 90));
    } on TimeoutException {
      throw ApiException('The server is taking too long. Check your internet and try again.', code: 'timeout');
    } on ApiException {
      rethrow;
    } catch (_) {
      throw ApiException('No internet connection. Check your mobile data or WiFi and try again.', code: 'network');
    }
    final ct = (r.headers['content-type'] ?? '').toLowerCase();
    if (r.statusCode == 200 && !ct.contains('json') && !ct.contains('text/html')) return r.bodyBytes;
    if (r.statusCode == 401 && utf8.decode(r.bodyBytes, allowMalformed: true).contains('no_token') && await _switchToQueryToken()) return bytes(route, q);
    String msg = 'Could not download the file (HTTP ${r.statusCode}).';
    try {
      final j = jsonDecode(utf8.decode(r.bodyBytes));
      if (j is Map && j['message'] is String) msg = j['message'] as String;
    } catch (_) {}
    if (r.statusCode == 401 && token != null) {
      await saveToken(null);
      onUnauthorized?.call();
    }
    throw ApiException(msg, code: 'download_failed', status: r.statusCode);
  }

  /// GET → `data` (throws ApiException when ok = false).
  Future<dynamic> get(String route, [Map<String, dynamic>? q]) async {
    final j = await raw(route, q);
    if (j['ok'] != true) {
      throw ApiException((j['message'] ?? 'Something went wrong').toString(), code: (j['error'] ?? 'error').toString(), status: (j['_status'] ?? 0) as int, body: j);
    }
    return j['data'];
  }

  Future<Map<String, dynamic>> getMap(String route, [Map<String, dynamic>? q]) async {
    final d = await get(route, q);
    return d is Map ? Map<String, dynamic>.from(d) : <String, dynamic>{};
  }

  Future<List<dynamic>> getList(String route, [Map<String, dynamic>? q]) async {
    final d = await get(route, q);
    if (d is List) return d;
    if (d is Map && d['items'] is List) return d['items'] as List;
    return <dynamic>[];
  }

  /// Paged list: data is a list, or a map with "items" + extra values.
  Future<PageResult> page(String route, int page, [Map<String, dynamic>? q]) async {
    final j = await raw(route, {...?q, 'page': page, 'per_page': 25});
    if (j['ok'] != true) {
      throw ApiException((j['message'] ?? 'Something went wrong').toString(), code: (j['error'] ?? 'error').toString(), status: (j['_status'] ?? 0) as int);
    }
    final d = j['data'];
    final m = j['meta'] is Map ? Map<String, dynamic>.from(j['meta'] as Map) : <String, dynamic>{};
    List<dynamic> items = <dynamic>[];
    Map<String, dynamic> extra = <String, dynamic>{};
    if (d is List) {
      items = d;
    } else if (d is Map) {
      extra = Map<String, dynamic>.from(d);
      items = (extra.remove('items') as List?) ?? <dynamic>[];
    }
    return PageResult(items, toInt(m['page'], 1), toInt(m['pages'], 1), toInt(m['total'], items.length), extra);
  }

  /// App 1.6 — one-time link (2 min) that signs this user in on the website and opens [page]
  /// ('admin_php' = admin.php). Every website page then works inside the app.
  Future<String> webLink(String page, [Map<String, dynamic>? q]) async {
    final d = await getMap('web/link', {...?q, 'page': page});
    final u = toStr(d['url']);
    if (u.isEmpty) throw ApiException('The website did not return a link.');
    return u;
  }

  /// POST → the full JSON answer.
  Future<Map<String, dynamic>> postRaw(String route, [Map<String, dynamic>? body]) =>
      _send(route, () => _call('POST', uri(route), jsonEncode(body ?? <String, dynamic>{})));

  /// POST a website action → ActionResult (ok / type / message). Business errors do not throw.
  Future<ActionResult> post(String route, [Map<String, dynamic>? body]) async {
    final j = await postRaw(route, body);
    return ActionResult.fromJson(j);
  }

  /// POST that returns data (auth, withdraw, …): throws ApiException when ok = false.
  Future<Map<String, dynamic>> postData(String route, [Map<String, dynamic>? body]) async {
    final j = await postRaw(route, body);
    if (j['ok'] != true) {
      throw ApiException((j['message'] ?? 'Something went wrong').toString(), code: (j['error'] ?? 'error').toString(), status: (j['_status'] ?? 0) as int, body: j);
    }
    final d = j['data'];
    return d is Map ? Map<String, dynamic>.from(d) : <String, dynamic>{};
  }
}

// ---------- safe readers (the server sends numbers or strings) ----------
int toInt(dynamic v, [int def = 0]) {
  if (v is int) return v;
  if (v is num) return v.toInt();
  if (v is bool) return v ? 1 : 0;
  return int.tryParse('${v ?? ''}') ?? (double.tryParse('${v ?? ''}')?.toInt() ?? def);
}

double toDouble(dynamic v, [double def = 0]) {
  if (v is num) return v.toDouble();
  return double.tryParse('${v ?? ''}') ?? def;
}

String toStr(dynamic v, [String def = '']) => v == null ? def : '$v';

bool toBool(dynamic v) => v == true || v == 1 || v == '1' || v == 'true';

Map<String, dynamic> toMap(dynamic v) => v is Map ? Map<String, dynamic>.from(v) : <String, dynamic>{};

List<dynamic> toList(dynamic v) => v is List ? v : (v is Map ? v.values.toList() : <dynamic>[]);
