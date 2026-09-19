import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:url_launcher/url_launcher.dart';
import 'widgets/app_ui.dart';

// Single list of emergency hotlines, shown on the login screen (no account
// needed) and in Profile. Edit numbers here only.
const List<Map<String, String>> kHotlines = [
  {'name': 'Emergency Hotline', 'type': 'National', 'number': '911'},
  {'name': 'Lipa City Fire Station', 'type': 'Fire', 'number': '(043) 756-1234'},
  {'name': 'Lipa City Police', 'type': 'Police', 'number': '(043) 756-5678'},
  {'name': 'Lipa Medical Center', 'type': 'Medical', 'number': '(043) 756-9012'},
  {'name': 'NDRRMC', 'type': 'Disaster', 'number': '(02) 911-5061'},
];

IconData hotlineIcon(String type) {
  switch (type) {
    case 'Fire':
      return Icons.local_fire_department;
    case 'Police':
      return Icons.local_police_outlined;
    case 'Medical':
      return Icons.medical_services_outlined;
    case 'Disaster':
      return Icons.thunderstorm_outlined;
    default:
      return Icons.emergency_outlined;
  }
}

Future<void> callHotline(BuildContext context, String number) async {
  final uri = Uri(scheme: 'tel', path: number.replaceAll(RegExp(r'[^0-9+]'), ''));
  final launched = await launchUrl(uri);
  if (!launched && context.mounted) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text('Could not open the dialer for $number.')),
    );
  }
}

// Bottom sheet listing every hotline with a one-tap call button.
Future<void> showHotlinesSheet(BuildContext context) {
  return showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.white,
    shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
    builder: (sheetContext) => SafeArea(
      child: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(20, 12, 20, 16),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Center(
              child: Container(
                width: 40,
                height: 4,
                margin: const EdgeInsets.only(bottom: 16),
                decoration: BoxDecoration(color: const Color(0xFFE2E8F0), borderRadius: BorderRadius.circular(2)),
              ),
            ),
            const Row(
              children: [
                Icon(Icons.phone_in_talk_rounded, color: kBrandRed),
                SizedBox(width: 8),
                Text('Emergency Hotlines', style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: kInk)),
              ],
            ),
            const SizedBox(height: 4),
            const Text('Tap a number to call. You do not need to sign in.',
                style: TextStyle(fontSize: 12, color: kMuted)),
            const SizedBox(height: 16),
            // 911 gets a big button: it's the one people need fastest.
            SizedBox(
              width: double.infinity,
              height: 56,
              child: FilledButton.icon(
                onPressed: () => callHotline(sheetContext, '911'),
                icon: const Icon(Icons.call_rounded),
                label: const Text('Call 911', style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
                style: FilledButton.styleFrom(
                  backgroundColor: kBrandRed,
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
                ),
              ),
            ),
            const SizedBox(height: 14),
            for (final h in kHotlines.where((h) => h['number'] != '911'))
              Container(
                margin: const EdgeInsets.only(bottom: 8),
                decoration: BoxDecoration(
                  color: const Color(0xFFF8FAFC),
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(color: const Color(0xFFE2E8F0)),
                ),
                child: ListTile(
                  onTap: () => callHotline(sheetContext, h['number']!),
                  leading: Container(
                    width: 40,
                    height: 40,
                    decoration: const BoxDecoration(color: Color(0xFFFFE9EC), shape: BoxShape.circle),
                    child: Icon(hotlineIcon(h['type']!), color: kBrandRed, size: 20),
                  ),
                  title: Text(h['name']!, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14, color: kInk)),
                  subtitle: Text(h['number']!, style: const TextStyle(fontSize: 13, color: kMuted)),
                  trailing: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      IconButton(
                        tooltip: 'Copy number',
                        icon: const Icon(Icons.copy_outlined, size: 18, color: kMuted),
                        onPressed: () {
                          Clipboard.setData(ClipboardData(text: h['number']!));
                          ScaffoldMessenger.of(sheetContext).showSnackBar(
                            SnackBar(content: Text('${h['number']} copied.')),
                          );
                        },
                      ),
                      const Icon(Icons.call_rounded, color: kBrandRed),
                    ],
                  ),
                ),
              ),
          ],
        ),
      ),
    ),
  );
}
