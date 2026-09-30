import 'package:flutter/material.dart';

import 'widgets/app_ui.dart';

/// The loading screen shown when the app opens: the ResQ-Lipa logo in the
/// middle while the saved sign-in is restored (see _SessionGate in main.dart).
class SplashView extends StatefulWidget {
  const SplashView({super.key});

  @override
  State<SplashView> createState() => _SplashViewState();
}

class _SplashViewState extends State<SplashView> with SingleTickerProviderStateMixin {
  late final AnimationController _controller = AnimationController(
    vsync: this,
    duration: const Duration(milliseconds: 700),
  )..forward();

  late final Animation<double> _fade = CurvedAnimation(parent: _controller, curve: Curves.easeOut);
  late final Animation<double> _scale = Tween(begin: 0.85, end: 1.0)
      .animate(CurvedAnimation(parent: _controller, curve: Curves.easeOutBack));

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,
      body: SafeArea(
        child: Stack(
          children: [
            Center(
              child: FadeTransition(
                opacity: _fade,
                child: ScaleTransition(
                  scale: _scale,
                  child: const Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      ResQLogo(size: 112),
                      SizedBox(height: 20),
                      Text(
                        'ResQ-Lipa',
                        style: TextStyle(fontSize: 28, fontWeight: FontWeight.w800, color: kBrandDark, letterSpacing: -0.5),
                      ),
                      SizedBox(height: 4),
                      Text(
                        'Incident reporting for Lipa City',
                        style: TextStyle(fontSize: 14, color: Color(0xFF64748B)),
                      ),
                    ],
                  ),
                ),
              ),
            ),
            const Positioned(
              left: 0,
              right: 0,
              bottom: 40,
              child: Center(
                child: SizedBox(
                  width: 22,
                  height: 22,
                  child: CircularProgressIndicator(strokeWidth: 2.5, color: kBrandRed),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
