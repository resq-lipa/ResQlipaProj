import 'package:flutter/material.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'widgets/app_ui.dart';

/// Three short intro pages shown the first time the app is opened, before
/// the login screen. Finishing or skipping them saves a flag on the phone, so
/// they don't come back (unless the app is reinstalled or its data cleared).
/// People who are already signed in never see them.
class OnboardingPage extends StatefulWidget {
  const OnboardingPage({super.key, required this.onDone, this.initialPage = 0});

  /// Called after Skip or Get started (the flag is already saved).
  final VoidCallback onDone;

  /// Page to open on (0-2); used for screenshots.
  final int initialPage;

  static const _seenKey = 'onboarding_seen_v1';

  static Future<bool> seen() async {
    final preferences = await SharedPreferences.getInstance();
    return preferences.getBool(_seenKey) ?? false;
  }

  static Future<void> markSeen() async {
    final preferences = await SharedPreferences.getInstance();
    await preferences.setBool(_seenKey, true);
  }

  @override
  State<OnboardingPage> createState() => _OnboardingPageState();
}

class _Slide {
  const _Slide(this.icon, this.title, this.body);

  final IconData icon;
  final String title;
  final String body;
}

const _slides = [
  _Slide(
    Icons.campaign_rounded,
    'Report an emergency in seconds',
    'Pick what happened, describe it, and add a photo. Your location is pinned automatically.',
  ),
  _Slide(
    Icons.location_on_rounded,
    'Sent to the right barangay',
    'Your report goes straight to the officials of the barangay where it happened, and they are alerted right away.',
  ),
  _Slide(
    Icons.notifications_active_rounded,
    'Follow it until it’s resolved',
    'Get notified when officials review or resolve your report. For life-threatening emergencies, call 911.',
  ),
];

class _OnboardingPageState extends State<OnboardingPage> {
  late final _controller = PageController(initialPage: widget.initialPage);
  late int _page = widget.initialPage;

  bool get _last => _page == _slides.length - 1;

  Future<void> _finish() async {
    await OnboardingPage.markSeen();
    widget.onDone();
  }

  void _next() {
    if (_last) {
      _finish();
    } else {
      _controller.nextPage(duration: const Duration(milliseconds: 350), curve: Curves.easeOutCubic);
    }
  }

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
        child: Column(
          children: [
            Align(
              alignment: Alignment.centerRight,
              child: AnimatedOpacity(
                opacity: _last ? 0 : 1,
                duration: const Duration(milliseconds: 200),
                child: TextButton(
                  onPressed: _last ? null : _finish,
                  child: const Text('Skip', style: TextStyle(color: kMuted, fontWeight: FontWeight.w600)),
                ),
              ),
            ),
            Expanded(
              child: PageView.builder(
                controller: _controller,
                itemCount: _slides.length,
                onPageChanged: (page) => setState(() => _page = page),
                itemBuilder: (_, i) => _SlideView(slide: _slides[i]),
              ),
            ),
            Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                for (var i = 0; i < _slides.length; i++)
                  AnimatedContainer(
                    duration: const Duration(milliseconds: 250),
                    margin: const EdgeInsets.symmetric(horizontal: 4),
                    width: i == _page ? 24 : 8,
                    height: 8,
                    decoration: BoxDecoration(
                      color: i == _page ? kBrandRed : const Color(0xFFE2E8F0),
                      borderRadius: BorderRadius.circular(4),
                    ),
                  ),
              ],
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(24, 28, 24, 24),
              child: SizedBox(
                width: double.infinity,
                height: 54,
                child: FilledButton(
                  onPressed: _next,
                  style: FilledButton.styleFrom(
                    backgroundColor: kBrandRed,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                  ),
                  child: Text(_last ? 'Get started' : 'Next', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _SlideView extends StatelessWidget {
  const _SlideView({required this.slide});

  final _Slide slide;

  @override
  Widget build(BuildContext context) {
    return LayoutBuilder(builder: (context, constraints) {
      // Smaller picture on short screens so the text always fits.
      final circle = (constraints.maxHeight * 0.4).clamp(110.0, 180.0);
      return SingleChildScrollView(
        padding: const EdgeInsets.symmetric(horizontal: 32),
        child: ConstrainedBox(
          constraints: BoxConstraints(minHeight: constraints.maxHeight),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Container(
                width: circle,
                height: circle,
                decoration: const BoxDecoration(color: Color(0xFFFDF0F2), shape: BoxShape.circle),
                alignment: Alignment.center,
                child: Container(
                  width: circle * 0.64,
                  height: circle * 0.64,
                  decoration: const BoxDecoration(gradient: kBrandGradient, shape: BoxShape.circle),
                  child: Icon(slide.icon, size: circle * 0.31, color: Colors.white),
                ),
              ),
              SizedBox(height: circle * 0.2),
              Text(
                slide.title,
                textAlign: TextAlign.center,
                style: const TextStyle(fontSize: 24, fontWeight: FontWeight.w800, color: kInk, height: 1.25),
              ),
              const SizedBox(height: 12),
              Text(
                slide.body,
                textAlign: TextAlign.center,
                style: const TextStyle(fontSize: 15, color: kMuted, height: 1.5),
              ),
            ],
          ),
        ),
      );
    });
  }
}
