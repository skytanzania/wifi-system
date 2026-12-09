// App 1.11 — notifications of the website as POP-UPS on the phone, also when the app is closed:
//   • while the app runs (also in the background): checks every minute;
//   • when Android has closed the app: WorkManager checks about every 15 minutes (the shortest Android allows),
//     also after the phone restarts.
// Every new notification (title + message) appears as a heads-up pop-up with sound. Asked on first open: notification
// permission (Android 13+). Older Android allows notifications from the install.
import 'dart:async';

import 'package:flutter/widgets.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:workmanager/workmanager.dart';

import 'api.dart';

const _task = 'sky-notifications';
const _channelId = 'sky_alerts';
const _channelName = 'SKY WIFI alerts';
const _lastKey = 'notif_last_id';

final FlutterLocalNotificationsPlugin _fln = FlutterLocalNotificationsPlugin();
bool _flnReady = false;

Future<void> _initFln() async {
  if (_flnReady) return;
  const settings = InitializationSettings(android: AndroidInitializationSettings('@mipmap/ic_launcher'));
  await _fln.initialize(settings);
  final android = _fln.resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>();
  await android?.createNotificationChannel(const AndroidNotificationChannel(
    _channelId,
    _channelName,
    description: 'Payments, withdrawals, access points offline, messages from the administrator',
    importance: Importance.max,
  ));
  _flnReady = true;
}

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

class BgNotify {
  static Timer? _timer;
  static bool _busy = false;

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

  /// After sign-in: ask for the notification permission (Android 13+) and check every minute while the app runs.
  static Future<bool> start() async {
    var allowed = true;
    try {
      await _initFln();
      final android = _fln.resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>();
      allowed = await android?.requestNotificationsPermission() ?? true;
    } catch (_) {}
    _timer?.cancel();
    _timer = Timer.periodic(const Duration(minutes: 1), (_) => check());
    unawaited(check());
    return allowed;
  }

  /// Signed out: no more checks for this account.
  static Future<void> stop() async {
    _timer?.cancel();
    _timer = null;
    try {
      final p = await SharedPreferences.getInstance();
      await p.remove(_lastKey);
    } catch (_) {}
  }

  /// New unread notifications since the last check → one pop-up each (max 5, then a summary).
  static Future<void> check() async {
    if (_busy || Api.I.token == null) return;
    _busy = true;
    try {
      await _initFln();
      final p = await SharedPreferences.getInstance();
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
      final fresh = items.where((n) => toInt(n['id']) > last).toList()..sort((a, b) => toInt(a['id']).compareTo(toInt(b['id'])));
      if (fresh.isEmpty) return;
      const details = NotificationDetails(
        android: AndroidNotificationDetails(_channelId, _channelName,
            importance: Importance.max, priority: Priority.high, ticker: 'SKY WIFI', category: AndroidNotificationCategory.message),
      );
      final shown = fresh.length > 5 ? fresh.sublist(fresh.length - 5) : fresh;
      for (final n in shown) {
        final body = _plain(toStr(n['message']));
        await _fln.show(toInt(n['id']) % 2000000000, _plain(toStr(n['title'], 'SKY WIFI')), body.length > 240 ? '${body.substring(0, 240)}…' : body, details);
      }
      if (fresh.length > 5) {
        await _fln.show(1, 'SKY WIFI', '${fresh.length} new notifications — open the app to see them all.', details);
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
