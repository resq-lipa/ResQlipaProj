import 'dart:math' as math;

import 'package:flutter/material.dart';

// Shared look-and-feel pieces so resident and official screens stay in sync.

const Color kBrandDark = Color(0xFF7F1024);
const Color kBrandRed = Color(0xFFB42336);
const Color kInk = Color(0xFF1A2B4A);
const Color kMuted = Color(0xFF64748B);
const Color kPageBg = Color(0xFFF2F2F2);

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
