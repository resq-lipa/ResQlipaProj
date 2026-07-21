import 'package:flutter/foundation.dart';

class AppConfig {
  static String get baseUrl {
    if (kIsWeb) {
      // Flutter Web (Chrome)
      return 'http://localhost:8000';
    } else {
      // Physical Android phone
      return 'http://192.168.197.201:8000';//change with your actual ip adress
    }
  }
}


