import 'dart:convert';

import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

import '../config.dart';

class SessionService {
  static const _key = 'remembered_user';
  static const _tokenKey = 'remembered_token';

  static String? _token;

  /// The sign-in token sent with every API request while someone is signed in.
  static String? get token => _token;

  /// Shows the login screen with [message]; set once in main.dart.
  static void Function(String message)? onExpired;

  /// Starts a signed-in session. With [remember], it also survives restarts.
  static Future<void> start(Map<String, dynamic> user, String token, {required bool remember}) async {
    _token = token;
    final preferences = await SharedPreferences.getInstance();
    if (remember) {
      await preferences.setString(_key, jsonEncode(user));
      await preferences.setString(_tokenKey, token);
    } else {
      await preferences.remove(_key);
      await preferences.remove(_tokenKey);
    }
  }

  /// The remembered user, restoring their token. Sessions saved by app
  /// 1.3.0 and older have no token, so those users must sign in again.
  static Future<Map<String, dynamic>?> read() async {
    final preferences = await SharedPreferences.getInstance();
    final value = preferences.getString(_key);
    final token = preferences.getString(_tokenKey);
    if (value == null) return null;
    if (token == null) {
      await preferences.remove(_key);
      return null;
    }
    try {
      final user = jsonDecode(value) as Map<String, dynamic>;
      _token = token;
      return user;
    } catch (_) {
      await preferences.remove(_key);
      await preferences.remove(_tokenKey);
      return null;
    }
  }

  static Future<void> updateProfilePhotoUrl(String profilePhotoUrl) async {
    final preferences = await SharedPreferences.getInstance();
    final value = preferences.getString(_key);
    if (value == null) return;

    final user = jsonDecode(value) as Map<String, dynamic>;
    user['profile_photo_url'] = profilePhotoUrl;
    await preferences.setString(_key, jsonEncode(user));
  }

  static Future<void> clear() async {
    _token = null;
    final preferences = await SharedPreferences.getInstance();
    await preferences.remove(_key);
    await preferences.remove(_tokenKey);
  }

  /// Signs out on the server too, so the token stops working. Signing out on
  /// the phone must not depend on the network, so failures are ignored.
  static Future<void> logout() async {
    final token = _token;
    await clear();
    if (token == null) return;
    try {
      await http.post(
        Uri.parse('${AppConfig.baseUrl}/api/logout'),
        headers: {'Accept': 'application/json', 'Authorization': 'Bearer $token'},
      ).timeout(const Duration(seconds: 8));
    } catch (_) {}
  }

  /// Called when the server rejects the token (signed out, password changed,
  /// account deactivated). Only the first rejection shows the login screen.
  static Future<void> expire(String message) async {
    if (_token == null) return;
    await clear();
    onExpired?.call(message);
  }
}
