import 'dart:convert';

import 'package:shared_preferences/shared_preferences.dart';

class SessionService {
  static const _key = 'remembered_user';

  static Future<void> save(Map<String, dynamic> user) async {
    final preferences = await SharedPreferences.getInstance();
    await preferences.setString(_key, jsonEncode(user));
  }

  static Future<Map<String, dynamic>?> read() async {
    final preferences = await SharedPreferences.getInstance();
    final value = preferences.getString(_key);
    if (value == null) return null;
    try {
      return jsonDecode(value) as Map<String, dynamic>;
    } catch (_) {
      await preferences.remove(_key);
      return null;
    }
  }

  static Future<void> updateProfilePhotoUrl(String profilePhotoUrl) async {
    final user = await read();
    if (user == null) return;

    user['profile_photo_url'] = profilePhotoUrl;
    await save(user);
  }

  static Future<void> clear() async {
    final preferences = await SharedPreferences.getInstance();
    await preferences.remove(_key);
  }
}
