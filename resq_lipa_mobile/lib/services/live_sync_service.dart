import 'dart:async';
import 'dart:convert';

import 'package:flutter/widgets.dart';
import 'package:http/http.dart' as http;

import '../config.dart';

/// Live updates without a refresh button.
///
/// Polls /api/sync every few seconds while the app is in the foreground. The
/// server answers with a small fingerprint of the user's reports and
/// notifications; when one changes, the matching notifier ticks and every
/// screen listening to it reloads its data quietly. Push notifications call
/// [poke] so changes show up right away instead of on the next poll.
class LiveSyncService with WidgetsBindingObserver {
  LiveSyncService._();
  static final LiveSyncService instance = LiveSyncService._();

  static const Duration _interval = Duration(seconds: 10);

  /// Ticks when the user's reports (or, for officials, any report) change.
  final ValueNotifier<int> reports = ValueNotifier(0);

  /// Ticks when the user's notifications change.
  final ValueNotifier<int> notifications = ValueNotifier(0);

  int _userId = 0;
  Timer? _timer;
  bool _observing = false;
  bool _checking = false;
  String? _reportsStamp;
  String? _notificationsStamp;

  void start(int userId) {
    if (userId <= 0) return;
    if (_userId != userId) {
      _reportsStamp = null;
      _notificationsStamp = null;
    }
    _userId = userId;
    if (!_observing) {
      WidgetsBinding.instance.addObserver(this);
      _observing = true;
    }
    _schedule();
  }

  void stop() {
    _timer?.cancel();
    _timer = null;
    _userId = 0;
    if (_observing) {
      WidgetsBinding.instance.removeObserver(this);
      _observing = false;
    }
  }

  /// Check right now, e.g. when a push notification arrives.
  Future<void> poke() => _check();

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (_userId <= 0) return;
    if (state == AppLifecycleState.resumed) {
      _schedule();
    } else if (state == AppLifecycleState.paused) {
      _timer?.cancel();
      _timer = null;
    }
  }

  void _schedule() {
    _timer?.cancel();
    _check();
    _timer = Timer.periodic(_interval, (_) => _check());
  }

  Future<void> _check() async {
    if (_userId <= 0 || _checking) return;
    _checking = true;
    try {
      final response = await http
          .get(Uri.parse('${AppConfig.baseUrl}/api/sync?user_id=$_userId'),
              headers: {'Accept': 'application/json'})
          .timeout(const Duration(seconds: 8));
      if (response.statusCode != 200) return;

      final body = jsonDecode(response.body) as Map<String, dynamic>;
      final reportsStamp = body['reports']?.toString();
      final notificationsStamp = body['notifications']?.toString();

      // The first answer is only a baseline; screens load their own data.
      if (_reportsStamp != null && reportsStamp != _reportsStamp) reports.value++;
      if (_notificationsStamp != null && notificationsStamp != _notificationsStamp) notifications.value++;

      _reportsStamp = reportsStamp;
      _notificationsStamp = notificationsStamp;
    } catch (_) {
      // Offline or slow network: try again on the next tick.
    } finally {
      _checking = false;
    }
  }
}
