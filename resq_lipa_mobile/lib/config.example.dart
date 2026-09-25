// Copy to lib/config.dart (git-ignored) and set your LAN IP for local dev.
import 'package:flutter/foundation.dart';

class AppConfig {
  // Release builds: flutter build apk --release --dart-define=API_BASE_URL=https://resqlipa.online
  static const String _apiBaseUrl = String.fromEnvironment('API_BASE_URL');

  static String get baseUrl {
    if (_apiBaseUrl.isNotEmpty) return _apiBaseUrl;
    if (kIsWeb) {
      // Flutter Web (Chrome)
      return 'http://localhost:8000';
    } else {
      // Physical Android phone
      return 'http://YOUR_LAN_IP:8000';//change with your actual ip adress
    }
  }
}
