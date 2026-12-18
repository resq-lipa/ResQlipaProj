import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter/services.dart' show HapticFeedback;
import 'package:flutter_map/flutter_map.dart' show Polygon;
import 'package:latlong2/latlong.dart' show LatLng;

import '../services/lipa_geo.dart';

// Shared look-and-feel pieces so resident and official screens stay in sync.

const Color kBrandDark = Color(0xFF7F1024);
const Color kBrandRed = Color(0xFFB42336);
const Color kInk = Color(0xFF1A2B4A);
const Color kMuted = Color(0xFF64748B);
const Color kPageBg = Color(0xFFF2F2F2);

// Short vibrations, kept to results that matter: signing in, sending a
// report, and saving a status change.
class Haptics {
  static void success() => HapticFeedback.mediumImpact();
  static void error() => HapticFeedback.vibrate();
}

const LinearGradient kBrandGradient = LinearGradient(
  colors: [kBrandDark, kBrandRed],
  begin: Alignment.topLeft,
  end: Alignment.bottomRight,
);

// AppBar with the same maroon→red gradient as the home headers.
AppBar gradientAppBar({
  required String title,
  List<Widget>? actions,
  Widget? leading,
  PreferredSizeWidget? bottom,
}) {
  return AppBar(
    backgroundColor: Colors.transparent,
    flexibleSpace: Container(decoration: const BoxDecoration(gradient: kBrandGradient)),
    foregroundColor: Colors.white,
    elevation: 0,
    leading: leading,
    title: Text(title, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 18)),
    actions: actions,
    bottom: bottom,
  );
}

// White rounded card with the soft shadow used on the resident home page.
BoxDecoration cardDecoration({double radius = 20}) => BoxDecoration(
      color: Colors.white,
      borderRadius: BorderRadius.circular(radius),
      boxShadow: [
        BoxShadow(
          color: Colors.black.withOpacity(0.05),
          blurRadius: 16,
          offset: const Offset(0, 4),
        ),
      ],
    );

// Red gradient card used for the "Current Location" / "Assigned Barangay" banner.
BoxDecoration heroCardDecoration() => BoxDecoration(
      gradient: LinearGradient(
        colors: [const Color(0xFFB71C1C).withOpacity(0.92), kBrandDark.withOpacity(0.92)],
        begin: Alignment.topLeft,
        end: Alignment.bottomRight,
      ),
      borderRadius: BorderRadius.circular(16),
      boxShadow: [
        BoxShadow(
          color: const Color(0xFFB71C1C).withOpacity(0.2),
          blurRadius: 10,
          offset: const Offset(0, 4),
        ),
      ],
    );

// Where a report really is, plus the barangay it was sent to when that
// differs (a barangay with no active official passes its reports to the
// nearest one that has one).
({String actual, String? assignedElsewhere}) reportBarangays(Map<String, dynamic> report) {
  String? clean(dynamic v) => (v == null || v.toString().trim().isEmpty) ? null : v.toString().trim();
  var actual = clean(report['barangay']);
  if (actual == null) {
    final lat = double.tryParse('${report['latitude']}');
    final lng = double.tryParse('${report['longitude']}');
    if (lat != null && lng != null) actual = LipaGeo.barangayAt(LatLng(lat, lng));
  }
  final assigned = clean(report['assigned_barangay']);
  final differs = assigned != null && actual != null && assigned.toLowerCase() != actual.toLowerCase();
  return (actual: actual ?? assigned ?? 'Lipa City', assignedElsewhere: differs ? assigned : null);
}

// "Tambo" or, for a report passed on from another barangay, "Tambo · near Lodlod".
String reportBarangayLabel(Map<String, dynamic> report) {
  final b = reportBarangays(report);
  return b.assignedElsewhere == null ? b.actual : '${b.actual} · near ${b.assignedElsewhere}';
}

// Category icon/color, the same language as the resident's Emergency
// Categories grid. Used by report rows and map pins for both roles.
({IconData icon, Color color}) categoryStyle(String type) {
  final t = type.toLowerCase();
  if (t.contains('fire')) return (icon: Icons.local_fire_department, color: const Color(0xFFE53935));
  if (t.contains('accident')) return (icon: Icons.car_crash, color: const Color(0xFFF9A825));
  if (t.contains('medical')) return (icon: Icons.favorite, color: const Color(0xFFE91E8C));
  if (t.contains('crime') || t.contains('theft')) return (icon: Icons.remove_moderator, color: const Color(0xFF7B1FA2));
  if (t.contains('traffic')) return (icon: Icons.traffic, color: const Color(0xFFE64A19));
  if (t.contains('disaster') || t.contains('flood')) return (icon: Icons.thunderstorm, color: const Color(0xFF1976D2));
  return (icon: Icons.report_outlined, color: kMuted);
}

String statusLabel(String status) {
  switch (status.toLowerCase()) {
    case 'reviewing':
      return 'Reviewing';
    case 'resolved':
      return 'Resolved';
    case 'dismissed':
      return 'Dismissed';
    default:
      return 'Pending';
  }
}

Color statusColor(String status) {
  switch (status.toLowerCase()) {
    case 'reviewing':
      return const Color(0xFF1976D2);
    case 'resolved':
      return const Color(0xFF388E3C);
    case 'dismissed':
      return const Color(0xFF757575);
    default:
      return const Color(0xFFF9A825);
  }
}

// One report in a list: category icon, type + status chip, code + location,
// and a small footer line. Shared by the resident and official home pages.
class ReportRow extends StatelessWidget {
  const ReportRow({
    super.key,
    required this.type,
    required this.status,
    required this.code,
    required this.location,
    required this.footer,
    this.onTap,
  });

  final String type;
  final String status;
  final String code;
  final String location;
  final String footer;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final style = categoryStyle(type);
    final chipColor = statusColor(status);

    return InkWell(
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 12),
        child: Row(
          children: [
            Container(
              width: 42,
              height: 42,
              decoration: BoxDecoration(color: style.color.withOpacity(0.15), shape: BoxShape.circle),
              child: Icon(style.icon, color: style.color, size: 20),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Text(type,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14, color: kInk)),
                      ),
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                        decoration: BoxDecoration(
                          color: chipColor.withOpacity(0.12),
                          borderRadius: BorderRadius.circular(999),
                        ),
                        child: Text(statusLabel(status),
                            style: TextStyle(color: chipColor, fontSize: 11, fontWeight: FontWeight.w800)),
                      ),
                    ],
                  ),
                  const SizedBox(height: 4),
                  Row(
                    children: [
                      Text(code, style: const TextStyle(fontSize: 12, color: Colors.grey)),
                      const SizedBox(width: 6),
                      const Icon(Icons.location_on_outlined, size: 12, color: Colors.grey),
                      const SizedBox(width: 2),
                      Expanded(
                        child: Text(location,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(fontSize: 12, color: Colors.grey)),
                      ),
                    ],
                  ),
                  const SizedBox(height: 2),
                  Text(footer,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontSize: 11, color: Colors.grey)),
                ],
              ),
            ),
            const SizedBox(width: 4),
            const Icon(Icons.chevron_right, color: Color(0xFFCBD5E1)),
          ],
        ),
      ),
    );
  }
}

// Flat ResQ-Lipa mark: a map pin with a rescue cross inside, on a red tile.
// Mirrors assets/images/resq_lipa_app_icon.png so the in-app logo and the
// launcher icon look the same.
class ResQLogo extends StatelessWidget {
  const ResQLogo({super.key, this.size = 40, this.onTile = true});

  final double size;

  // false draws only the white pin (for use on an already-red background).
  final bool onTile;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: size,
      height: size,
      child: CustomPaint(painter: _ResQLogoPainter(onTile: onTile)),
    );
  }
}

class _ResQLogoPainter extends CustomPainter {
  _ResQLogoPainter({required this.onTile});

  final bool onTile;

  @override
  void paint(Canvas canvas, Size size) {
    final s = size.width;

    if (onTile) {
      final tile = RRect.fromRectAndRadius(Offset.zero & size, Radius.circular(s * 0.24));
      canvas.drawRRect(
        tile,
        Paint()
          ..shader = const LinearGradient(
            colors: [kBrandRed, kBrandDark],
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
          ).createShader(Offset.zero & size),
      );
    }

    final cx = s / 2;
    final headY = s * 0.42;
    final r = s * 0.24;
    final tipY = s * 0.84;

    // Ground ring under the tip marks "this exact spot"; drawn first so the
    // pin tip sits on top of it.
    canvas.drawOval(
      Rect.fromCenter(center: Offset(cx, tipY + s * 0.015), width: s * 0.34, height: s * 0.09),
      Paint()
        ..color = Colors.white.withOpacity(0.55)
        ..style = PaintingStyle.stroke
        ..strokeWidth = s * 0.025,
    );

    // Pin: circle head joined to the tip by tangent lines.
    final d = tipY - headY;
    final tx = r * math.sqrt(1 - (r / d) * (r / d));
    final ty = headY + r * r / d;
    // Drawn as two shapes: in one path the overlap cancels out and leaves a hole.
    final white = Paint()..color = Colors.white;
    canvas.drawCircle(Offset(cx, headY), r, white);
    canvas.drawPath(
      Path()
        ..moveTo(cx - tx, ty)
        ..lineTo(cx, tipY)
        ..lineTo(cx + tx, ty)
        ..lineTo(cx, headY)
        ..close(),
      white,
    );

    // Rescue cross cut into the pin head.
    final arm = r * 0.26;
    final len = r * 0.62;
    final cross = Paint()..color = onTile ? kBrandRed : kBrandDark;
    canvas.drawRRect(
      RRect.fromRectAndRadius(
        Rect.fromCenter(center: Offset(cx, headY), width: arm * 2, height: len * 2),
        Radius.circular(arm * 0.35),
      ),
      cross,
    );
    canvas.drawRRect(
      RRect.fromRectAndRadius(
        Rect.fromCenter(center: Offset(cx, headY), width: len * 2, height: arm * 2),
        Radius.circular(arm * 0.35),
      ),
      cross,
    );
  }

  @override
  bool shouldRepaint(covariant _ResQLogoPainter old) => old.onTile != onTile;
}

// Barangay boundaries drawn on a map, with [highlight] (a barangay name)
// shaded. Shared by the live map and the report maps.
/// A light grey shade over everything outside Lipa City, with the city limit
/// drawn as its edge, so the eye stays on the city.
List<Polygon> outsideLipaShade() {
  if (LipaGeo.cityOutline.isEmpty) return const [];
  return [
    Polygon(
      // Far past the area the maps can be moved to.
      points: const [LatLng(13.0, 120.2), LatLng(13.0, 122.2), LatLng(15.0, 122.2), LatLng(15.0, 120.2)],
      holePointsList: [LipaGeo.cityOutline],
      isFilled: true,
      color: const Color(0xFF334155).withOpacity(0.22),
      borderColor: kBrandDark.withOpacity(0.8),
      borderStrokeWidth: 2,
    ),
  ];
}

List<Polygon> barangayPolygons(List<BarangayShape> shapes, {String? highlight}) {
  final own = highlight?.trim().toLowerCase();
  return [
    for (final shape in shapes)
      for (final ring in shape.rings)
        Polygon(
          points: ring,
          isFilled: true,
          color: shape.name.toLowerCase() == own ? kBrandRed.withOpacity(0.10) : Colors.transparent,
          borderColor: shape.name.toLowerCase() == own ? kBrandRed : kBrandDark.withOpacity(0.45),
          borderStrokeWidth: shape.name.toLowerCase() == own ? 2.5 : 1,
        ),
  ];
}

// The filter dropdown used above report lists.
class FilterDropdown extends StatelessWidget {
  const FilterDropdown({super.key, required this.value, required this.items, required this.onChanged});

  final String value;
  final List<String> items;
  final ValueChanged<String?> onChanged;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12),
      decoration: BoxDecoration(
        border: Border.all(color: const Color(0xFFE2E8F0)),
        borderRadius: BorderRadius.circular(12),
        color: const Color(0xFFF8FAFC),
      ),
      child: DropdownButtonHideUnderline(
        child: DropdownButton<String>(
          value: items.contains(value) ? value : items.first,
          isExpanded: true,
          icon: const Icon(Icons.keyboard_arrow_down, size: 18, color: Colors.grey),
          style: const TextStyle(fontSize: 13, color: Color(0xFF333333)),
          items: items
              .map((item) => DropdownMenuItem(value: item, child: Text(item, overflow: TextOverflow.ellipsis)))
              .toList(),
          onChanged: onChanged,
        ),
      ),
    );
  }
}
