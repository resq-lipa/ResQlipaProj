import 'dart:convert';
import 'dart:ui';

import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:package_info_plus/package_info_plus.dart';

import 'config.dart';
import 'forgot_password_page.dart';
import 'home_page.dart';
import 'hotlines.dart';
import 'official_home_page.dart';
import 'register_page.dart';
import 'services/push_notification_service.dart';
import 'services/session_service.dart';
import 'widgets/app_ui.dart';

class LoginPage extends StatefulWidget {
  const LoginPage({super.key});

  @override
  State<LoginPage> createState() => _LoginPageState();
}

class _LoginPageState extends State<LoginPage> with SingleTickerProviderStateMixin {
  final _emailController = TextEditingController();
  final _passwordController = TextEditingController();
  late final AnimationController _animationController;
  late final Animation<double> _fadeAnimation;
  bool _obscurePassword = true;
  bool _isLoading = false;
  bool _rememberMe = false;
  String _version = '';

  @override
  void initState() {
    super.initState();
    _animationController = AnimationController(vsync: this, duration: const Duration(milliseconds: 450));
    _fadeAnimation = CurvedAnimation(parent: _animationController, curve: Curves.easeOutCubic);
    _animationController.forward();
    PackageInfo.fromPlatform().then((info) {
      if (mounted) setState(() => _version = info.version);
    }).catchError((_) {});
  }

  @override
  void dispose() {
    _emailController.dispose();
    _passwordController.dispose();
    _animationController.dispose();
    super.dispose();
  }

  String? _validate() {
    if (_emailController.text.trim().isEmpty || _passwordController.text.isEmpty) return 'Please fill in all fields.';
    if (_passwordController.text.length < 6) return 'Password must be at least 6 characters.';
    return null;
  }

  Future<void> _handleSignIn() async {
    FocusScope.of(context).unfocus();
    final validationError = _validate();
    if (validationError != null) return _showErrorDialog(validationError);
    setState(() => _isLoading = true);
    try {
      final response = await http.post(
        Uri.parse('${AppConfig.baseUrl}/api/login'),
        headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
        body: jsonEncode({'login': _emailController.text.trim(), 'password': _passwordController.text}),
      ).timeout(const Duration(seconds: 15));
      final body = jsonDecode(response.body) as Map<String, dynamic>;
      if (!mounted) return;
      if (response.statusCode == 200) {
        final user = body['user'] as Map<String, dynamic>;
        final token = body['token'] as String?;
        if (token == null || token.isEmpty) {
          _showErrorDialog('Sign-in could not be completed. Please try again later.');
          return;
        }
        await SessionService.start(user, token, remember: _rememberMe);
        if (user['id'] != null) {
          await PushNotificationService.initialize();
          await PushNotificationService.registerDevice(
            userId: user['id'] as int? ?? 0,
            barangay: user['barangay'] as String? ?? '',
          );
        }
        if (!mounted) return;
        Haptics.success();
        _routeByRole(user);
      } else {
        _showErrorDialog(body['message']?.toString() ?? 'Login failed.');
      }
    } catch (_) {
      if (mounted) _showErrorDialog('Could not connect. Check your network.');
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  void _showErrorDialog(String message) {
    Haptics.error();
    showDialog<void>(
      context: context,
      builder: (dialogContext) => Dialog(
        insetPadding: const EdgeInsets.symmetric(horizontal: 28),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(28)),
        child: Padding(
          padding: const EdgeInsets.fromLTRB(24, 24, 24, 20),
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            Container(width: 56, height: 56, decoration: const BoxDecoration(color: Color(0xFFFFE9EC), shape: BoxShape.circle), child: const Icon(Icons.error_outline_rounded, color: Color(0xFFB42336), size: 30)),
            const SizedBox(height: 18),
            const Text('Unable to sign in', style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800, color: Color(0xFF1F2937))),
            const SizedBox(height: 8),
            Text(message, textAlign: TextAlign.center, style: const TextStyle(color: Color(0xFF64748B), height: 1.4)),
            const SizedBox(height: 24),
            SizedBox(width: double.infinity, height: 48, child: FilledButton(onPressed: () => Navigator.pop(dialogContext), style: FilledButton.styleFrom(backgroundColor: const Color(0xFFB42336), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14))), child: const Text('Try again', style: TextStyle(fontWeight: FontWeight.w700)))),
          ]),
        ),
      ),
    );
  }

  void _routeByRole(Map<String, dynamic> user) {
    final destination = switch (user['role'] as String? ?? 'resident') {
      'official' => OfficialHomePage(
          currentUserId: user['id'] as int? ?? 0,
          currentUserName: user['full_name'] as String? ?? '',
          currentUserUsername: user['username'] as String? ?? '',
          currentUserEmail: user['email'] as String? ?? '',
          currentUserPhone: user['phone_number'] as String? ?? '',
          currentUserBarangay: user['barangay'] as String? ?? '',
          currentAccountStatus: user['account_status'] as String? ?? '',
          currentProfilePhotoUrl: user['profile_photo_url'] as String?,
        ),
      _ => HomePage(
          currentUserId: user['id'] as int? ?? 0,
          currentUserName: user['full_name'] as String? ?? '',
          currentUserUsername: user['username'] as String? ?? '',
          currentUserEmail: user['email'] as String? ?? '',
          currentUserPhone: user['phone_number'] as String? ?? '',
          currentUserBarangay: user['barangay'] as String? ?? '',
          currentAccountStatus: user['account_status'] as String? ?? '',
          currentProfilePhotoUrl: user['profile_photo_url'] as String?,
        ),
    };
    Navigator.pushAndRemoveUntil(context, MaterialPageRoute(builder: (_) => destination), (_) => false);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF7F8FC),
      resizeToAvoidBottomInset: true,
      body: Stack(
        children: [
          const _LoginHeroBackground(height: 270),
          SafeArea(
            child: LayoutBuilder(
              builder: (context, constraints) => SingleChildScrollView(
                keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
                padding: const EdgeInsets.fromLTRB(20, 24, 20, 32),
                child: ConstrainedBox(
                  constraints: BoxConstraints(minHeight: constraints.maxHeight - 56),
                  child: Center(
                    child: ConstrainedBox(
                      constraints: const BoxConstraints(maxWidth: 480),
                      child: Column(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          const _LoginBrandHeader(),
                          const SizedBox(height: 18),
                          // Reachable without an account, for anyone in an emergency.
                          OutlinedButton.icon(
                            onPressed: () => showHotlinesSheet(context),
                            icon: const Icon(Icons.phone_in_talk_rounded, size: 18),
                            label: const Text('Emergency? Call a hotline', style: TextStyle(fontWeight: FontWeight.w700)),
                            style: OutlinedButton.styleFrom(
                              foregroundColor: Colors.white,
                              backgroundColor: const Color(0x26FFFFFF),
                              side: const BorderSide(color: Color(0x80FFFFFF)),
                              padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 12),
                              shape: const StadiumBorder(),
                            ),
                          ),
                          const SizedBox(height: 22),
                          FadeTransition(
                            opacity: _fadeAnimation,
                            child: _AuthCard(
                              title: 'Welcome back',
                              subtitle: 'Sign in to your account.',
                              child: AutofillGroup(
                                child: Column(
                                  children: [
                                    _AuthField(
                                      controller: _emailController,
                                      label: 'Username or Email',
                                      hint: 'Enter your username or email',
                                      icon: Icons.mail_outline_rounded,
                                      textInputAction: TextInputAction.next,
                                      autofillHints: const [AutofillHints.username, AutofillHints.email],
                                    ),
                                    const SizedBox(height: 18),
                                    _AuthField(
                                      controller: _passwordController,
                                      label: 'Password',
                                      hint: 'Enter your password',
                                      icon: Icons.lock_outline_rounded,
                                      obscureText: _obscurePassword,
                                      textInputAction: TextInputAction.done,
                                      autofillHints: const [AutofillHints.password],
                                      onSubmitted: (_) => _isLoading ? null : _handleSignIn(),
                                      suffix: IconButton(
                                        tooltip: _obscurePassword ? 'Show password' : 'Hide password',
                                        onPressed: () => setState(() => _obscurePassword = !_obscurePassword),
                                        icon: Icon(_obscurePassword ? Icons.visibility_off_outlined : Icons.visibility_outlined),
                                      ),
                                    ),
                                    const SizedBox(height: 8),
                                    Row(
                                      children: [
                                        Checkbox(
                                          value: _rememberMe,
                                          activeColor: const Color(0xFFB42336),
                                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(5)),
                                          onChanged: _isLoading ? null : (value) => setState(() => _rememberMe = value ?? false),
                                        ),
                                        const Text('Remember me', style: TextStyle(color: Color(0xFF475569), fontSize: 13)),
                                        const Spacer(),
                                        TextButton(
                                          onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const ForgotPasswordPage())),
                                          child: const Text('Forgot password?', style: TextStyle(color: Color(0xFFB42336), fontWeight: FontWeight.w700)),
                                        ),
                                      ],
                                    ),
                                    const SizedBox(height: 18),
                                    SizedBox(
                                      width: double.infinity,
                                      height: 56,
                                      child: FilledButton(
                                        onPressed: _isLoading ? null : _handleSignIn,
                                        style: FilledButton.styleFrom(
                                          backgroundColor: const Color(0xFFB42336),
                                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
                                        ),
                                        child: _isLoading
                                            ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2.5))
                                            : const Text('Sign in', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
                                      ),
                                    ),
                                    const SizedBox(height: 16),
                                    TextButton(
                                      onPressed: _isLoading ? null : () => Navigator.push(context, MaterialPageRoute(builder: (_) => const RegisterPage())),
                                      child: const Text.rich(TextSpan(
                                        text: "New to ResQ-Lipa? ",
                                        style: TextStyle(color: Color(0xFF64748B)),
                                        children: [TextSpan(text: 'Create an account', style: TextStyle(color: Color(0xFFB42336), fontWeight: FontWeight.w700))],
                                      )),
                                    ),
                                  ],
                                ),
                              ),
                            ),
                          ),
                          const SizedBox(height: 22),
                          if (_version.isNotEmpty)
                            Text('Version $_version', style: const TextStyle(color: Color(0xFF64748B), fontSize: 12)),
                          const Text('Lipa City Incident Reporting System', style: TextStyle(color: Color(0xFF64748B), fontSize: 12)),
                        ],
                      ),
                    ),
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _AuthCard extends StatelessWidget {
  const _AuthCard({required this.title, required this.subtitle, required this.child});
  final String title;
  final String subtitle;
  final Widget child;
  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.all(28),
    decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(28), boxShadow: [BoxShadow(color: const Color(0xFF1D2533).withValues(alpha: .14), blurRadius: 30, offset: const Offset(0, 12))]),
    child: Column(children: [
      Text(title, style: const TextStyle(fontSize: 26, fontWeight: FontWeight.w800, color: Color(0xFF1F2937))),
      const SizedBox(height: 6),
      Text(subtitle, textAlign: TextAlign.center, style: const TextStyle(fontSize: 14, color: Color(0xFF64748B))),
      const SizedBox(height: 30),
      child,
    ]),
  );
}

class _AuthField extends StatelessWidget {
  const _AuthField({required this.controller, required this.label, required this.hint, required this.icon, this.textInputAction, this.autofillHints, this.obscureText = false, this.suffix, this.onSubmitted}) : keyboardType = null;
  final TextEditingController controller;
  final String label, hint;
  final IconData icon;
  final TextInputType? keyboardType;
  final TextInputAction? textInputAction;
  final Iterable<String>? autofillHints;
  final bool obscureText;
  final Widget? suffix;
  final ValueChanged<String>? onSubmitted;
  @override
  Widget build(BuildContext context) => Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
    Text(label, style: const TextStyle(fontWeight: FontWeight.w700, color: Color(0xFF344054))),
    const SizedBox(height: 8),
    TextField(
      controller: controller, keyboardType: keyboardType, textInputAction: textInputAction, autofillHints: autofillHints, obscureText: obscureText, onSubmitted: onSubmitted,
      decoration: InputDecoration(
        hintText: hint, prefixIcon: Icon(icon), suffixIcon: suffix, filled: true, fillColor: const Color(0xFFF8FAFC),
        contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 18),
        border: OutlineInputBorder(borderRadius: BorderRadius.circular(16), borderSide: const BorderSide(color: Color(0xFFE2E8F0))),
        enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(16), borderSide: const BorderSide(color: Color(0xFFE2E8F0))),
        focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(16), borderSide: const BorderSide(color: Color(0xFFB42336), width: 2)),
      ),
    ),
  ]);
}

class _LoginHeroBackground extends StatelessWidget {
  const _LoginHeroBackground({required this.height});
  final double height;
  @override
  Widget build(BuildContext context) => SizedBox(
    height: height, width: double.infinity,
    child: Stack(fit: StackFit.expand, children: [
      ImageFiltered(
        imageFilter: ImageFilter.blur(sigmaX: 2.5, sigmaY: 2.5),
        child: Image.asset(
          'assets/images/lipa-city.jpg',
          fit: BoxFit.cover,
          errorBuilder: (_, __, ___) => const ColoredBox(color: Color(0xFF8C1B2C)),
        ),
      ),
      const DecoratedBox(decoration: BoxDecoration(gradient: LinearGradient(begin: Alignment.topLeft, end: Alignment.bottomRight, colors: [Color(0xE67F1024), Color(0xD9B42336), Color(0xCC691021)]))),
    ]),
  );
}

class _LoginBrandHeader extends StatelessWidget {
  const _LoginBrandHeader();
  @override
  Widget build(BuildContext context) => const Row(mainAxisAlignment: MainAxisAlignment.center, children: [
    _LoginCitySeal(), SizedBox(width: 12),
    Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      Text('ResQ-Lipa', style: TextStyle(color: Colors.white, fontSize: 26, fontWeight: FontWeight.w800, letterSpacing: -.5)),
      Text('Incident Reporting', style: TextStyle(color: Color(0xFFEFCAD0), fontSize: 12, fontWeight: FontWeight.w500)),
    ]),
  ]);
}

class _LoginCitySeal extends StatelessWidget {
  const _LoginCitySeal();
  @override
  Widget build(BuildContext context) => Container(
    width: 54, height: 54, padding: const EdgeInsets.all(3),
    decoration: const BoxDecoration(color: Color(0x33FFFFFF), shape: BoxShape.circle),
    child: ClipOval(child: Image.asset('assets/images/LC_logo.jpg', fit: BoxFit.contain, errorBuilder: (_, __, ___) => const Icon(Icons.location_city_rounded, color: Colors.white))),
  );
}
