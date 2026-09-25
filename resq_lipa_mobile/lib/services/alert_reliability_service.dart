import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Android's battery saver (strictest on Xiaomi, Oppo, Vivo, Realme and
/// Samsung) can hold back notifications from apps it thinks are idle. Asks
/// once to exempt ResQ-Lipa, so officials get new-report alerts on time.
class AlertReliabilityService {
  static const _askedKey = 'asked_battery_optimization';
  static const _channel = MethodChannel('resq_lipa/battery');

  static Future<void> promptOnce(BuildContext context) async {
    if (kIsWeb || !Platform.isAndroid) return;

    final prefs = await SharedPreferences.getInstance();
    if (prefs.getBool(_askedKey) == true) return;
    try {
      if (await _channel.invokeMethod<bool>('isExempt') == true) return;
    } catch (_) {
      return;
    }
    if (!context.mounted) return;

    final allow = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        icon: const Icon(Icons.notifications_active_outlined, color: Color(0xFFB42336), size: 36),
        title: const Text('Get alerts without delay'),
        content: const Text(
          'Your phone may delay ResQ-Lipa notifications to save battery. '
          'Allow ResQ-Lipa to run in the background so new reports reach you right away.',
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(dialogContext, false), child: const Text('Not now')),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: const Color(0xFFB42336)),
            onPressed: () => Navigator.pop(dialogContext, true),
            child: const Text('Allow'),
          ),
        ],
      ),
    );

    await prefs.setBool(_askedKey, true);
    if (allow == true) {
      try {
        await _channel.invokeMethod('requestExemption');
      } catch (_) {
        // Nothing more we can do on this phone.
      }
    }
  }
}
