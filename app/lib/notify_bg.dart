// App 1.12 — notifications of the website as POP-UPS on the phone, also when the app is closed:
//   • PUSH (Firebase Cloud Messaging): the website sends every new notification to the phone at once — it pops up in a
//     second, also when the app is closed. The Firebase values (project, app id, API key, sender id) come from the website
//     (GET push/config, set by the administrator in Settings → RADIUS → Push notifications) — nothing secret is in the app.
//   • BACKUP: while the app runs it checks every minute; when Android has closed the app, WorkManager checks about every
//     15 minutes (the shortest Android allows), also after the phone restarts. A notification already shown by the push
//     is never shown twice (the ids of the shown ones are remembered).
// Asked on first open: notification permission (Android 13+). Older Android allows notifications from the install.
import 'dart:async';
import 'dart:convert';
import 'dart:ui' show DartPluginRegistrant;

import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:workmanager/workmanager.dart';

import 'api.dart';

const _task = 'sky-notifications';
const _channelId = 'sky_alerts';
const _channelName = 'SKY WIFI alerts';
const _lastKey = 'notif_last_id';
const _shownKey = 'notif_shown_ids';
const _cfgKey = 'fcm_cfg';

final FlutterLocalNotificationsPlugin _fln = FlutterLocalNotificationsPlugin();
bool _flnReady = false;

Future<void> _initFln() async {
  if (_flnReady) return;
  const settings = InitializationSettings(android: AndroidInitializationSettings('@mipmap/ic_launcher'));
  await _fln.initialize(settings: settings);
  final android = _fln.resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>();
  await android?.createNotificationChannel(const AndroidNotificationChannel(
    _channelId,
    _channelName,
    description: 'Payments, withdrawals, access points offline, messages from the administrator',
    importance: Importance.max,
  ));
  _flnReady = true;
}

const _details = NotificationDetails(
  android: AndroidNotificationDetails(_channelId, _channelName,
      importance: Importance.max, priority: Priority.high, ticker: 'SKY WIFI', category: AndroidNotificationCategory.message),
);

/// Background entry point (WorkManager runs it in its own isolate, even when the app is closed).
@pragma('vm:entry-point')
void skyCallbackDispatcher() {
  Workmanager().executeTask((task, inputData) async {
    try {
      WidgetsFlutterBinding.ensureInitialized();
      await Api.I.init();
      await BgNotify.check();
    } catch (_) {}
    return true;
  });
}

/// A Firebase message arrived while the app is in the background or closed (own isolate). The website sends data-only
/// messages, so the pop-up is made here.
@pragma('vm:entry-point')
Future<void> skyFcmBackground(RemoteMessage message) async {
  try {
    DartPluginRegistrant.ensureInitialized();
    await BgNotify.showPush(message.data);
  } catch (_) {}
}

class BgNotify {
  static Timer? _timer;
  static bool _busy = false;
  static bool _fbReady = false;
  static bool _pushOk = false;
  static DateTime _pushTry = DateTime.fromMillisecondsSinceEpoch(0);
  static StreamSubscription<String>? _refreshSub;
  static StreamSubscription<RemoteMessage>? _msgSub;

  /// App start: notification plugin + the background check every 15 minutes.
  static Future<void> init() async {
    try {
      await _initFln();
      await Workmanager().initialize(skyCallbackDispatcher);
      await Workmanager().registerPeriodicTask(
        _task,
        _task,
        frequency: const Duration(minutes: 15),
        constraints: Constraints(networkType: NetworkType.connected),
        existingWorkPolicy: ExistingPeriodicWorkPolicy.keep,
      );
    } catch (_) {}
  }

  /// After sign-in: ask for the notification permission (Android 13+), start the push and check every minute while the app runs.
  static Future<bool> start() async {
    var allowed = true;
    try {
      await _initFln();
      final android = _fln.resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>();
      allowed = await android?.requestNotificationsPermission() ?? true;
    } catch (_) {}
    unawaited(startPush());
    _timer?.cancel();
    _timer = Timer.periodic(const Duration(minutes: 1), (_) {
      if (!_pushOk && DateTime.now().difference(_pushTry).inMinutes >= 10) unawaited(startPush());   // the administrator may have set Firebase up meanwhile
      check();
    });
    unawaited(check());
    return allowed;
  }

  /// Signed out: no more checks for this account (the website forgets this phone's push token at sign-out).
  static Future<void> stop() async {
    _timer?.cancel();
    _timer = null;
    _pushOk = false;
    try {
      final p = await SharedPreferences.getInstance();
      await p.remove(_lastKey);
      await p.remove(_shownKey);
    } catch (_) {}
  }

  // ---------------------------------------------------------------- Firebase push

  /// Start Firebase with the values of the website and give the website this phone's push token.
  static Future<void> startPush() async {
    _pushTry = DateTime.now();
    if (Api.I.token == null) return;
    try {
      if (!await _firebase()) return;
      final fm = FirebaseMessaging.instance;
      FirebaseMessaging.onBackgroundMessage(skyFcmBackground);
      _msgSub ??= FirebaseMessaging.onMessage.listen((m) => showPush(m.data));   // app open: Android shows no pop-up for data messages
      final token = await fm.getToken();
      if (token == null || token.isEmpty) return;
      await _sendToken(token);
      _refreshSub ??= fm.onTokenRefresh.listen((t) => _sendToken(t));
      _pushOk = true;
    } catch (_) {
      // no Google services on this phone / offline — the backup checks still work
    }
  }

  static Future<void> _sendToken(String token) async {
    if (Api.I.token == null) return;
    try {
      await Api.I.postData('push/register', {'token': token, 'platform': 'android', 'device': 'Android'});
    } catch (_) {}
  }

  /// Firebase is started once: with the google-services.json of the build when there is one, otherwise with the values the website gives.
  static Future<bool> _firebase() async {
    if (_fbReady) return true;
    try {
      await Firebase.initializeApp();
      _fbReady = true;
      return true;
    } catch (_) {}
    final p = await SharedPreferences.getInstance();
    Map<String, dynamic> cfg = {};
    try {
      final d = await Api.I.getMap('push/config');
      if (d['enabled'] == true) {
        cfg = d;
        await p.setString(_cfgKey, jsonEncode(d));
      } else {
        await p.remove(_cfgKey);   // the administrator switched push off
        return false;
      }
    } catch (_) {
      final saved = p.getString(_cfgKey);   // offline: the last values
      if (saved != null) cfg = toMap(jsonDecode(saved));
    }
    final apiKey = toStr(cfg['api_key']), appId = toStr(cfg['app_id']), sender = toStr(cfg['sender_id']), project = toStr(cfg['project_id']);
    if (apiKey.isEmpty || appId.isEmpty || sender.isEmpty || project.isEmpty) return false;
    await Firebase.initializeApp(
        options: FirebaseOptions(apiKey: apiKey, appId: appId, messagingSenderId: sender, projectId: project));
    _fbReady = true;
    return true;
  }

  /// One push (data: nid, title, body, link) → one pop-up. Used by the foreground and by the background isolate.
  static Future<void> showPush(Map<String, dynamic> data) async {
    final nid = toInt(data['nid']);
    final p = await SharedPreferences.getInstance();
    await p.reload();   // the other isolate may have shown it already
    final shown = (p.getStringList(_shownKey) ?? <String>[]);
    if (nid > 0 && shown.contains('$nid')) return;
    await _initFln();
    final body = _plain(toStr(data['body']));
    await _fln.show(
      id: nid > 0 ? nid % 2000000000 : DateTime.now().millisecondsSinceEpoch % 2000000000,
      title: _plain(toStr(data['title'], 'SKY WIFI')),
      body: body.length > 240 ? '${body.substring(0, 240)}…' : body,
      notificationDetails: _details,
    );
    if (nid > 0) await _remember(p, [nid]);
  }

  static Future<void> _remember(SharedPreferences p, List<int> ids) async {
    final shown = (p.getStringList(_shownKey) ?? <String>[]);
    for (final i in ids) {
      if (!shown.contains('$i')) shown.add('$i');
    }
    await p.setStringList(_shownKey, shown.length > 60 ? shown.sublist(shown.length - 60) : shown);
  }

  // ---------------------------------------------------------------- backup check

  /// New unread notifications since the last check → one pop-up each (max 5, then a summary).
  static Future<void> check() async {
    if (_busy || Api.I.token == null) return;
    _busy = true;
    try {
      await _initFln();
      final p = await SharedPreferences.getInstance();
      await p.reload();
      final d = await Api.I.getMap('notifications', {'unread': '1', 'per_page': '20'});
      final items = (d['items'] is List ? d['items'] as List : const []).whereType<Map>().toList();
      var maxId = 0;
      for (final n in items) {
        final id = toInt(n['id']);
        if (id > maxId) maxId = id;
      }
      final last = p.getInt(_lastKey);
      if (last == null) {
        // first check on this phone: remember where we are, do not flood with old notifications
        await p.setInt(_lastKey, maxId);
        return;
      }
      final shown = p.getStringList(_shownKey) ?? <String>[];
      final fresh = items.where((n) => toInt(n['id']) > last && !shown.contains('${toInt(n['id'])}')).toList()
        ..sort((a, b) => toInt(a['id']).compareTo(toInt(b['id'])));
      if (fresh.isNotEmpty) {
        final list = fresh.length > 5 ? fresh.sublist(fresh.length - 5) : fresh;
        for (final n in list) {
          final body = _plain(toStr(n['message']));
          await _fln.show(
            id: toInt(n['id']) % 2000000000,
            title: _plain(toStr(n['title'], 'SKY WIFI')),
            body: body.length > 240 ? '${body.substring(0, 240)}…' : body,
            notificationDetails: _details,
          );
        }
        if (fresh.length > 5) {
          await _fln.show(id: 1, title: 'SKY WIFI', body: '${fresh.length} new notifications — open the app to see them all.', notificationDetails: _details);
        }
        await _remember(p, fresh.map((n) => toInt(n['id'])).toList());
      }
      if (maxId > last) await p.setInt(_lastKey, maxId);
    } catch (_) {
      // offline / signed out — next check
    } finally {
      _busy = false;
    }
  }

  static String _plain(String s) => s.replaceAll(RegExp(r'<[^>]*>'), '').replaceAll('&amp;', '&').replaceAll('&nbsp;', ' ').trim();
}
