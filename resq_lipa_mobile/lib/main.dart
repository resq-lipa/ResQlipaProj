import 'package:flutter/material.dart';
import 'home_page.dart';
import 'login_page.dart';
import 'official_home_page.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'services/push_notification_service.dart';
import 'services/session_service.dart';

@pragma('vm:entry-point')
Future<void> firebaseMessagingBackgroundHandler(RemoteMessage message) async {
  await PushNotificationService.initialize();
}

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  FirebaseMessaging.onBackgroundMessage(firebaseMessagingBackgroundHandler);
  runApp(const MyApp());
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

class MyApp extends StatelessWidget {
  const MyApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'ResQ-Lipa',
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

  @override
  void initState() {
    super.initState();
    _restoreSession();
  }

  Future<void> _restoreSession() async {
    final user = await SessionService.read();
    if (user?['role'] == 'official') {
      await PushNotificationService.initialize();
      await PushNotificationService.registerOfficialDevice(
        userId: user?['id'] as int? ?? 0,
        barangay: user?['barangay'] as String? ?? '',
      );
    }
    if (mounted) setState(() => _home = _homeFor(user));
  }

  @override
  Widget build(BuildContext context) => _home ?? const Scaffold(
    backgroundColor: Color(0xFFF7F8FC),
    body: Center(child: CircularProgressIndicator(color: Color(0xFFB42336))),
  );
}
