import 'dart:async';
import 'dart:convert';
import 'dart:ui';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:http/http.dart' as http;

import 'config.dart';
import 'login_page.dart';

class OtpPage extends StatefulWidget {
  const OtpPage({super.key, required this.userId, required this.email});
  final int userId;
  final String email;

  @override
  State<OtpPage> createState() => _OtpPageState();
}

class _OtpPageState extends State<OtpPage> {
  final _controllers = List.generate(6, (_) => TextEditingController());
  final _focusNodes = List.generate(6, (_) => FocusNode());
  bool _isVerifying = false;
  bool _isResending = false;
  bool _verified = false;
  // Set from the server: true when the barangay still has to approve the account.
  bool _pendingApproval = false;
  String? _successMessage;
  String? _errorMessage;
  Timer? _countdownTimer;
  int _secondsRemaining = 5 * 60;

  String get _otp => _controllers.map((controller) => controller.text).join();
  bool get _isExpired => _secondsRemaining == 0;
  String get _remainingTime => '${(_secondsRemaining ~/ 60).toString().padLeft(2, '0')}:${(_secondsRemaining % 60).toString().padLeft(2, '0')}';

  @override
  void initState() {
    super.initState();
    _startCountdown();
  }

  void _startCountdown() {
    _countdownTimer?.cancel();
    _secondsRemaining = 5 * 60;
    _countdownTimer = Timer.periodic(const Duration(seconds: 1), (timer) {
      if (!mounted || _secondsRemaining == 0) {
        timer.cancel();
        return;
      }
      setState(() => _secondsRemaining--);
    });
  }

  @override
  void dispose() {
    _countdownTimer?.cancel();
    for (final controller in _controllers) {
      controller.dispose();
    }
    for (final node in _focusNodes) {
      node.dispose();
    }
    super.dispose();
  }

  Future<void> _verifyOtp() async {
    if (_isExpired) {
      setState(() => _errorMessage = 'This code has expired. Please resend a code.');
      return;
    }
    if (_otp.length != 6) {
      setState(() => _errorMessage = 'Please enter all six digits.');
      return;
    }
    FocusScope.of(context).unfocus();
    setState(() {
      _isVerifying = true;
      _errorMessage = null;
    });
    try {
      final response = await http.post(
        Uri.parse('${AppConfig.baseUrl}/api/register/verify-otp'),
        headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
        body: jsonEncode({'user_id': widget.userId, 'otp': _otp}),
      ).timeout(const Duration(seconds: 15));
      final body = jsonDecode(response.body) as Map<String, dynamic>;
      if (!mounted) return;
      if (response.statusCode == 200) {
        _countdownTimer?.cancel();
        setState(() {
          _verified = true;
          _pendingApproval = body['pending'] == true;
          _successMessage = body['message']?.toString();
        });
      } else {
        setState(() => _errorMessage = body['message']?.toString() ?? 'Invalid verification code.');
      }
    } catch (_) {
      if (mounted) setState(() => _errorMessage = 'Could not connect. Try again.');
    } finally {
      if (mounted) setState(() => _isVerifying = false);
    }
  }

  Future<void> _resendOtp() async {
    setState(() {
      _isResending = true;
      _errorMessage = null;
    });
    try {
      final response = await http.post(
        Uri.parse('${AppConfig.baseUrl}/api/register/resend-otp'),
        headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
        body: jsonEncode({'user_id': widget.userId}),
      ).timeout(const Duration(seconds: 15));
      if (!mounted) return;
      if (response.statusCode >= 200 && response.statusCode < 300) {
        for (final controller in _controllers) {
          controller.clear();
        }
        _focusNodes.first.requestFocus();
        _startCountdown();
        ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
          content: Text('A new verification code was sent to your email.'),
          backgroundColor: Color(0xFF16805B),
        ));
      } else {
        final body = jsonDecode(response.body) as Map<String, dynamic>;
        setState(() => _errorMessage = body['message']?.toString() ?? 'Could not resend the code. Try again.');
      }
    } catch (_) {
      if (mounted) setState(() => _errorMessage = 'Could not resend the code. Try again.');
    } finally {
      if (mounted) setState(() => _isResending = false);
    }
  }

  void _onDigitChanged(int index, String value) {
    if (value.length > 1) {
      final digits = value.replaceAll(RegExp(r'\D'), '').split('');
      for (var i = 0; i < digits.length && index + i < _controllers.length; i++) {
        _controllers[index + i].text = digits[i];
      }
      _focusNodes[(index + digits.length).clamp(0, 5).toInt()].requestFocus();
    } else if (value.isNotEmpty && index < 5) {
      _focusNodes[index + 1].requestFocus();
    } else if (value.isEmpty && index > 0) {
      _focusNodes[index - 1].requestFocus();
    }
    if (_errorMessage != null) setState(() => _errorMessage = null);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF7F8FC),
      body: Stack(children: [
        const _OtpHeroBackground(height: 270),
        SafeArea(
          child: LayoutBuilder(
            builder: (context, constraints) => SingleChildScrollView(
              padding: const EdgeInsets.fromLTRB(20, 24, 20, 32),
              child: ConstrainedBox(
                constraints: BoxConstraints(minHeight: constraints.maxHeight - 56),
                child: Center(
                  child: ConstrainedBox(
                    constraints: const BoxConstraints(maxWidth: 480),
                    child: Column(mainAxisAlignment: MainAxisAlignment.center, children: [
                      const _OtpBrandHeader(),
                      const SizedBox(height: 30),
                      _OtpCard(child: _verified ? _buildSuccessView() : _buildOtpView()),
                      const SizedBox(height: 22),
                      const Text('Lipa City Incident Reporting System', style: TextStyle(color: Color(0xFF64748B), fontSize: 12)),
                    ]),
                  ),
                ),
              ),
            ),
          ),
        ),
      ]),
    );
  }

  Widget _buildOtpView() => Column(children: [
        Container(
          width: 72,
          height: 72,
          decoration: const BoxDecoration(color: Color(0xFFFCEBEE), shape: BoxShape.circle),
          child: const Icon(Icons.mark_email_read_outlined, color: Color(0xFFB42336), size: 36),
        ),
        const SizedBox(height: 20),
        const Text('Verify your email', style: TextStyle(fontSize: 26, fontWeight: FontWeight.w800, color: Color(0xFF1F2937))),
        const SizedBox(height: 8),
        const Text('Enter the six-digit code we sent to', textAlign: TextAlign.center, style: TextStyle(color: Color(0xFF64748B), fontSize: 14)),
        const SizedBox(height: 4),
        Text(widget.email, textAlign: TextAlign.center, style: const TextStyle(color: Color(0xFF344054), fontSize: 14, fontWeight: FontWeight.w700)),
        const SizedBox(height: 20),
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
          decoration: BoxDecoration(
            color: _isExpired ? const Color(0xFFFFF1F2) : const Color(0xFFF8FAFC),
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: _isExpired ? const Color(0xFFFECACA) : const Color(0xFFE2E8F0)),
          ),
          child: Row(mainAxisSize: MainAxisSize.min, children: [
            Icon(_isExpired ? Icons.timer_off_outlined : Icons.timer_outlined, size: 18, color: _isExpired ? const Color(0xFFB42336) : const Color(0xFF64748B)),
            const SizedBox(width: 8),
            Text(_isExpired ? 'Code expired — resend a new code.' : 'Code expires in $_remainingTime', style: TextStyle(color: _isExpired ? const Color(0xFFB42336) : const Color(0xFF475569), fontSize: 13, fontWeight: FontWeight.w700)),
          ]),
        ),
        const SizedBox(height: 22),
        if (_errorMessage != null) ...[_ErrorBanner(message: _errorMessage!), const SizedBox(height: 20)],
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: List.generate(6, (index) => SizedBox(
            width: 43,
            height: 58,
            child: TextField(
              controller: _controllers[index],
              focusNode: _focusNodes[index],
              autofocus: index == 0 && !_isExpired,
              enabled: !_isExpired,
              textAlign: TextAlign.center,
              keyboardType: TextInputType.number,
              textInputAction: index == 5 ? TextInputAction.done : TextInputAction.next,
              inputFormatters: [FilteringTextInputFormatter.digitsOnly],
              maxLength: 1,
              style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800, color: Color(0xFF1F2937)),
              decoration: _digitDecoration,
              onChanged: (value) => _onDigitChanged(index, value),
              onSubmitted: (_) => index == 5 ? _verifyOtp() : null,
            ),
          )),
        ),
        const SizedBox(height: 30),
        SizedBox(
          width: double.infinity,
          height: 56,
          child: FilledButton(
            onPressed: _isVerifying || _isExpired ? null : _verifyOtp,
            style: FilledButton.styleFrom(backgroundColor: const Color(0xFFB42336), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16))),
            child: _isVerifying
                ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2.5))
                : const Text('Verify code', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
          ),
        ),
        const SizedBox(height: 14),
        TextButton(
          onPressed: _isResending ? null : _resendOtp,
          child: Text(_isResending ? 'Sending a new code...' : "Didn't receive a code? Resend", style: const TextStyle(fontWeight: FontWeight.w700)),
        ),
      ]);

  Widget _buildSuccessView() => Column(children: [
        Container(
          width: 80,
          height: 80,
          decoration: BoxDecoration(color: _pendingApproval ? const Color(0xFFFEF3C7) : const Color(0xFFDCFCE7), shape: BoxShape.circle),
          child: Icon(_pendingApproval ? Icons.hourglass_top_rounded : Icons.check_rounded,
              color: _pendingApproval ? const Color(0xFFB45309) : const Color(0xFF16805B), size: 44),
        ),
        const SizedBox(height: 22),
        Text(_pendingApproval ? 'Almost there!' : 'Email verified!', style: const TextStyle(fontSize: 26, fontWeight: FontWeight.w800, color: Color(0xFF1F2937))),
        const SizedBox(height: 12),
        Text(
          _pendingApproval
              ? (_successMessage ?? 'Your barangay will verify your registration. We will email you once it is approved, then you can sign in.')
              : 'Your account is ready. Sign in to start reporting incidents in Lipa City.',
          textAlign: TextAlign.center,
          style: const TextStyle(color: Color(0xFF64748B), fontSize: 14, height: 1.5),
        ),
        const SizedBox(height: 30),
        SizedBox(
          width: double.infinity,
          height: 56,
          child: FilledButton(
            onPressed: () => Navigator.pushAndRemoveUntil(context, MaterialPageRoute(builder: (_) => const LoginPage()), (_) => false),
            style: FilledButton.styleFrom(backgroundColor: const Color(0xFFB42336), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16))),
            child: const Text('Sign in now', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
          ),
        ),
      ]);

  static final _digitDecoration = InputDecoration(
    counterText: '',
    filled: true,
    fillColor: const Color(0xFFF8FAFC),
    contentPadding: EdgeInsets.zero,
    border: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: const BorderSide(color: Color(0xFFE2E8F0))),
    enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: const BorderSide(color: Color(0xFFE2E8F0))),
    focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: const BorderSide(color: Color(0xFFB42336), width: 2)),
  );
}

class _OtpCard extends StatelessWidget {
  const _OtpCard({required this.child});
  final Widget child;
  @override
  Widget build(BuildContext context) => Container(
    width: double.infinity,
    padding: const EdgeInsets.all(28),
    decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(28), boxShadow: [BoxShadow(color: const Color(0xFF1D2533).withOpacity(.14), blurRadius: 30, offset: const Offset(0, 12))]),
    child: child,
  );
}

class _ErrorBanner extends StatelessWidget {
  const _ErrorBanner({required this.message});
  final String message;
  @override
  Widget build(BuildContext context) => Container(
    width: double.infinity,
    padding: const EdgeInsets.all(14),
    decoration: BoxDecoration(color: const Color(0xFFFFF1F2), borderRadius: BorderRadius.circular(14), border: Border.all(color: const Color(0xFFFECACA))),
    child: Row(children: [const Icon(Icons.error_outline_rounded, color: Color(0xFFB42336)), const SizedBox(width: 10), Expanded(child: Text(message, style: const TextStyle(color: Color(0xFFB42336), fontSize: 13)))]),
  );
}

class _OtpHeroBackground extends StatelessWidget {
  const _OtpHeroBackground({required this.height});
  final double height;
  @override
  Widget build(BuildContext context) => SizedBox(height: height, width: double.infinity, child: Stack(fit: StackFit.expand, children: [
    ImageFiltered(
      imageFilter: ImageFilter.blur(sigmaX: 2.5, sigmaY: 2.5),
      child: Image.asset(
        'assets/images/lipa-city.jpg',
        fit: BoxFit.cover,
        errorBuilder: (_, __, ___) => const ColoredBox(color: Color(0xFF8C1B2C)),
      ),
    ),
    const DecoratedBox(decoration: BoxDecoration(gradient: LinearGradient(begin: Alignment.topLeft, end: Alignment.bottomRight, colors: [Color(0xE67F1024), Color(0xD9B42336), Color(0xCC691021)]))),
  ]));
}

class _OtpBrandHeader extends StatelessWidget {
  const _OtpBrandHeader();
  @override
  Widget build(BuildContext context) => const Row(mainAxisAlignment: MainAxisAlignment.center, children: [
    _OtpCitySeal(), SizedBox(width: 12),
    Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      Text('ResQ-Lipa', style: TextStyle(color: Colors.white, fontSize: 26, fontWeight: FontWeight.w800, letterSpacing: -.5)),
      Text('Incident Reporting', style: TextStyle(color: Color(0xFFEFCAD0), fontSize: 12, fontWeight: FontWeight.w500)),
    ]),
  ]);
}

class _OtpCitySeal extends StatelessWidget {
  const _OtpCitySeal();
  @override
  Widget build(BuildContext context) => Container(width: 54, height: 54, padding: const EdgeInsets.all(3), decoration: const BoxDecoration(color: Color(0x33FFFFFF), shape: BoxShape.circle), child: ClipOval(child: Image.asset('assets/images/LC_logo.jpg', fit: BoxFit.contain, errorBuilder: (_, __, ___) => const Icon(Icons.location_city_rounded, color: Colors.white))));
}
