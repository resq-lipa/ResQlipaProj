import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:package_info_plus/package_info_plus.dart';
import 'package:url_launcher/url_launcher.dart';

import '../config.dart';

/// Checks /api/app-version on startup and tells the user when a newer APK is
/// on resqlipa.online. The server side is `php artisan app:release`.
class AppUpdateService {
  static const Color _maroon = Color(0xFFB42336);
  static bool _checked = false;

  static Future<void> checkForUpdate(GlobalKey<NavigatorState> navigatorKey) async {
    if (kIsWeb || _checked) return;
    _checked = true;

    try {
      final info = await PackageInfo.fromPlatform();
      final installed = int.tryParse(info.buildNumber) ?? 0;

      final response = await http
          .get(Uri.parse('${AppConfig.baseUrl}/api/app-version'),
              headers: {'Accept': 'application/json'})
          .timeout(const Duration(seconds: 8));
      if (response.statusCode != 200) return;

      final body = jsonDecode(response.body) as Map<String, dynamic>;
      final latest = (body['latest_version_code'] as num?)?.toInt() ?? 0;
      final minimum = (body['min_version_code'] as num?)?.toInt() ?? 0;
      final url = body['download_url'] as String?;
      final notes = (body['notes'] as String?)?.trim() ?? '';

      if (url == null || url.isEmpty || latest <= installed) return;

      final context = navigatorKey.currentContext;
      if (context == null || !context.mounted) return;

      await _showDialog(
        context,
        url: url,
        notes: notes,
        required: installed < minimum,
      );
    } catch (e) {
      // Offline or server unreachable: never block the app over an update check.
      debugPrint('Update check skipped: $e');
    }
  }

  static Future<void> _showDialog(
    BuildContext context, {
    required String url,
    required String notes,
    required bool required,
  }) {
    return showDialog<void>(
      context: context,
      barrierDismissible: !required,
      builder: (dialogContext) => PopScope(
        canPop: !required,
        child: AlertDialog(
          icon: const Icon(Icons.system_update, color: _maroon, size: 36),
          title: Text(required ? 'Update required' : 'Update available'),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(required
                  ? 'This version of ResQ-Lipa is no longer supported. Please install the latest version to keep reporting.'
                  : 'A newer version of ResQ-Lipa is available.'),
              if (notes.isNotEmpty) ...[
                const SizedBox(height: 12),
                Text("What's new", style: Theme.of(dialogContext).textTheme.titleSmall),
                const SizedBox(height: 4),
                Text(notes),
              ],
              const SizedBox(height: 12),
              Text(
                'After downloading, open the file and tap Update. Your account stays signed in.',
                style: Theme.of(dialogContext).textTheme.bodySmall,
              ),
            ],
          ),
          actions: [
            if (!required)
              TextButton(
                onPressed: () => Navigator.of(dialogContext).pop(),
                child: const Text('Later'),
              ),
            FilledButton.icon(
              style: FilledButton.styleFrom(backgroundColor: _maroon),
              icon: const Icon(Icons.download),
              label: const Text('Download update'),
              onPressed: () {
                launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication);
                if (!required) Navigator.of(dialogContext).pop();
              },
            ),
          ],
        ),
      ),
    );
  }
}
