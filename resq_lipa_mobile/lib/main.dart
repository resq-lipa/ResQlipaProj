import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'home_page.dart';
import 'login_page.dart';
import 'official_home_page.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'services/app_update_service.dart';
import 'services/lipa_geo.dart';
import 'services/push_notification_service.dart';
import 'services/session_service.dart';
import 'onboarding_page.dart';
import 'splash_page.dart';

@pragma('vm:entry-point')
Future<void> firebaseMessagingBackgroundHandler(RemoteMessage message) async {
  await PushNotificationService.initialize();
}

// resqlipa.online's certificate chains to "SSL.com TLS RSA Root CA 2022",
// which older Android versions don't have in their trust store, so the app
// failed there with HandshakeException. Trust it explicitly.
Future<void> _trustBundledRootCerts() async {
  if (kIsWeb) return;
  try {
    final pem = await rootBundle.load('assets/certs/ssl_com_tls_rsa_root_ca_2022.pem');
    SecurityContext.defaultContext.setTrustedCertificatesBytes(pem.buffer.asUint8List());
  } catch (_) {
    // Already trusted by the system store (newer Android) or on hot restart.
  }
}

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await _trustBundledRootCerts();
  await LipaGeo.load();
  FirebaseMessaging.onBackgroundMessage(firebaseMessagingBackgroundHandler);
  SessionService.onExpired = _backToLogin;
  runApp(const MyApp());
}

// The server stopped accepting this phone's sign-in (signed out, password
// changed, or account deactivated): go back to the login screen and say why.
void _backToLogin(String message) {
  final navigator = appNavigatorKey.currentState;
  if (navigator == null) return;
  navigator.pushAndRemoveUntil(MaterialPageRoute(builder: (_) => const LoginPage()), (_) => false);
  WidgetsBinding.instance.addPostFrameCallback((_) {
    final context = appNavigatorKey.currentContext;
    if (context != null) {
      ScaffoldMessenger.maybeOf(context)?.showSnackBar(SnackBar(content: Text(message)));
    }
  });
}

Widget _homeFor(Map<String, dynamic>? user) {
  if (user == null) return const LoginPage();
  if (user['role'] == 'official') return OfficialHomePage(
    currentUserId: user['id'] as int? ?? 0,
    currentUserName: user['full_name'] as String? ?? '',
    currentUserUsername: user['username'] as String? ?? '',
    currentUserEmail: user['email'] as String? ?? '',
    currentUserPhone: user['phone_number'] as String? ?? '',
    currentUserBarangay: user['barangay'] as String? ?? '',
    currentAccountStatus: user['account_status'] as String? ?? '',
    currentProfilePhotoUrl: user['profile_photo_url'] as String?,
  );
  return HomePage(
    currentUserId: user['id'] as int? ?? 0,
    currentUserName: user['full_name'] as String? ?? '',
    currentUserUsername: user['username'] as String? ?? '',
    currentUserEmail: user['email'] as String? ?? '',
    currentUserPhone: user['phone_number'] as String? ?? '',
    currentUserBarangay: user['barangay'] as String? ?? '',
    currentAccountStatus: user['account_status'] as String? ?? '',
    currentProfilePhotoUrl: user['profile_photo_url'] as String?,
  );
}

final GlobalKey<NavigatorState> appNavigatorKey = GlobalKey<NavigatorState>();

class MyApp extends StatelessWidget {
  const MyApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'ResQ-Lipa',
      navigatorKey: appNavigatorKey,
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        colorScheme: ColorScheme.fromSeed(seedColor: const Color(0xFFB71C1C)),
        useMaterial3: true,
      ),
      home: const _SessionGate(),
    );
  }
}

class _SessionGate extends StatefulWidget {
  const _SessionGate();

  @override
  State<_SessionGate> createState() => _SessionGateState();
}

class _SessionGateState extends State<_SessionGate> {
  Widget? _home;

  // Keep the logo up long enough to register, even when the sign-in is
  // restored instantly.
  bool _splashShown = false;

  @override
  void initState() {
    super.initState();
    _restoreSession();
    Future.delayed(const Duration(milliseconds: 1500), () {
      if (mounted) setState(() => _splashShown = true);
    });
  }

  Future<void> _restoreSession() async {
    final user = await SessionService.read();
    if (user != null) {
      await PushNotificationService.initialize();
      await PushNotificationService.registerDevice(
        userId: user?['id'] as int? ?? 0,
        barangay: user?['barangay'] as String? ?? '',
      );
    }
    // First time the app is opened: three intro pages, then the login screen.
    // Someone already signed in has used the app, so they never see them.
    Widget home = _homeFor(user);
    if (user != null) {
      await OnboardingPage.markSeen();
    } else if (!await OnboardingPage.seen()) {
      home = OnboardingPage(onDone: () {
        if (mounted) setState(() => _home = const LoginPage());
      });
    }
    if (mounted) setState(() => _home = home);
    AppUpdateService.checkForUpdate(appNavigatorKey);
  }

  @override
  Widget build(BuildContext context) {
    final ready = _home != null && _splashShown;
    return AnimatedSwitcher(
      duration: const Duration(milliseconds: 400),
      child: ready ? _home! : const SplashView(),
    );
  }
}
