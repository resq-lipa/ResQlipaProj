import 'dart:convert';

import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:http/http.dart' as http;

import '../config.dart';
import 'live_sync_service.dart';

class PushNotificationService {
  static final FirebaseMessaging _messaging = FirebaseMessaging.instance;
  static final FlutterLocalNotificationsPlugin _localNotifications =
      FlutterLocalNotificationsPlugin();

  static bool _initialized = false;

  static const AndroidNotificationChannel _channel = AndroidNotificationChannel(
    'barangay_reports',
    'Barangay Reports',
    description: 'New incident reports assigned to your barangay.',
    importance: Importance.high,
  );

  static Future<void> initialize() async {
    if (_initialized) return;

    try {
      await Firebase.initializeApp();
    } catch (e) {
      debugPrint('Firebase is not configured yet: $e');
      return;
    }

    if (!kIsWeb) {
      await _localNotifications
          .resolvePlatformSpecificImplementation<
              AndroidFlutterLocalNotificationsPlugin>()
          ?.createNotificationChannel(_channel);
    }

    const androidSettings = AndroidInitializationSettings('@mipmap/ic_launcher');
    const initSettings = InitializationSettings(android: androidSettings);
    await _localNotifications.initialize(initSettings);

    FirebaseMessaging.onMessage.listen((message) {
      LiveSyncService.instance.poke();
      final notification = message.notification;
      if (notification == null) return;

      _localNotifications.show(
        notification.hashCode,
        notification.title,
        notification.body,
        NotificationDetails(
          android: AndroidNotificationDetails(
            _channel.id,
            _channel.name,
            channelDescription: _channel.description,
            importance: Importance.high,
            priority: Priority.high,
            icon: '@mipmap/ic_launcher',
          ),
        ),
        payload: jsonEncode(message.data),
      );
    });

    _initialized = true;
  }

  static Future<void> registerOfficialDevice({
    required int userId,
    required String barangay,
  }) async {
    await registerDevice(userId: userId, barangay: barangay);
  }

  static Future<void> registerDevice({
    required int userId,
    String barangay = '',
  }) async {
    if (kIsWeb || userId <= 0) return;

    try {
      await initialize();
      if (!_initialized) return;

      await _messaging.requestPermission();

      final token = await _messaging.getToken();
      if (token == null || token.isEmpty) return;

      await _sendToken(userId: userId, barangay: barangay, token: token);

      _messaging.onTokenRefresh.listen((newToken) {
        _sendToken(userId: userId, barangay: barangay, token: newToken);
      });
    } catch (e) {
      debugPrint('Push notification registration skipped: $e');
    }
  }

  static Future<void> _sendToken({
    required int userId,
    required String barangay,
    required String token,
  }) async {
    final uri = Uri.parse('${AppConfig.baseUrl}/api/device-tokens');

    await http
        .post(
          uri,
          headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
          },
          body: jsonEncode({
            'user_id': userId,
            'barangay': barangay,
            'token': token,
            'platform': 'android',
          }),
        )
        .timeout(const Duration(seconds: 15));
  }
}
