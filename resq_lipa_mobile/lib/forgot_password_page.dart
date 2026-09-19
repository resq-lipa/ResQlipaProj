import 'dart:async';
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;

import 'config.dart';
import 'widgets/app_ui.dart';

class ForgotPasswordPage extends StatefulWidget {
  const ForgotPasswordPage({super.key});

  @override
  State<ForgotPasswordPage> createState() => _ForgotPasswordPageState();
}

class _ForgotPasswordPageState extends State<ForgotPasswordPage> {
  final _login = TextEditingController();
  final _otp = TextEditingController();
  final _password = TextEditingController();
  final _confirm = TextEditingController();
  Timer? _timer;
  int _userId = 0;
  int _seconds = 0;
  bool _codeSent = false, _loading = false, _hidePassword = true, _hideConfirm = true;
  String? _error;

  bool get _expired => _codeSent && _seconds == 0;
  String get _time => '${(_seconds ~/ 60).toString().padLeft(2, '0')}:${(_seconds % 60).toString().padLeft(2, '0')}';

  @override
  void dispose() { _timer?.cancel(); _login.dispose(); _otp.dispose(); _password.dispose(); _confirm.dispose(); super.dispose(); }

  void _startTimer() {
    _timer?.cancel();
    _seconds = 300;
    _timer = Timer.periodic(const Duration(seconds: 1), (timer) {
      if (!mounted || _seconds == 0) { timer.cancel(); return; }
      setState(() => _seconds--);
    });
  }

  Future<void> _sendCode() async {
    if (_login.text.trim().isEmpty) return _setError('Enter your username or email address.');
    setState(() { _loading = true; _error = null; });
    try {
      final response = await http.post(Uri.parse('${AppConfig.baseUrl}/api/forgot-password/send-otp'), headers: {'Content-Type': 'application/json', 'Accept': 'application/json'}, body: jsonEncode({'login': _login.text.trim()})).timeout(const Duration(seconds: 15));
      final body = jsonDecode(response.body) as Map<String, dynamic>;
      if (!mounted) return;
      if (response.statusCode >= 200 && response.statusCode < 300) {
        setState(() { _userId = body['user_id'] as int; _codeSent = true; _seconds = 300; });
        _startTimer();
      } else { _setError(body['message']?.toString() ?? 'Unable to send a code.'); }
    } catch (_) { if (mounted) _setError('Could not connect. Check your network.'); }
    finally { if (mounted) setState(() => _loading = false); }
  }

  Future<void> _resetPassword() async {
    final password = _password.text;
    if (_expired) return _setError('This code has expired. Please resend a new code.');
    if (_otp.text.trim().length != 6) return _setError('Enter the six-digit verification code.');
    if (password.length < 8 || !RegExp(r'[A-Za-z]').hasMatch(password) || !RegExp(r'[0-9]').hasMatch(password)) return _setError('Password must be at least 8 characters and include a letter and a number.');
    if (password != _confirm.text) return _setError('Passwords do not match.');
    setState(() { _loading = true; _error = null; });
    try {
      final response = await http.post(Uri.parse('${AppConfig.baseUrl}/api/forgot-password/reset'), headers: {'Content-Type': 'application/json', 'Accept': 'application/json'}, body: jsonEncode({'user_id': _userId, 'otp': _otp.text.trim(), 'password': password, 'password_confirmation': _confirm.text})).timeout(const Duration(seconds: 15));
      final body = jsonDecode(response.body) as Map<String, dynamic>;
      if (!mounted) return;
      if (response.statusCode >= 200 && response.statusCode < 300) { _timer?.cancel(); Navigator.pop(context); ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Password reset successfully. You can now sign in.'), backgroundColor: Color(0xFF16805B))); }
      else { _setError(body['message']?.toString() ?? 'Unable to reset password.'); }
    } catch (_) { if (mounted) _setError('Could not connect. Check your network.'); }
    finally { if (mounted) setState(() => _loading = false); }
  }

  void _setError(String message) { setState(() => _error = message); }
  InputDecoration _decoration(String label, IconData icon, {Widget? suffix}) => InputDecoration(labelText: label, prefixIcon: Icon(icon), suffixIcon: suffix, filled: true, fillColor: const Color(0xFFF8FAFC), border: OutlineInputBorder(borderRadius: BorderRadius.circular(16)), enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(16), borderSide: const BorderSide(color: Color(0xFFE2E8F0))), focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(16), borderSide: const BorderSide(color: Color(0xFFB42336), width: 2)));

  // Two-step progress: 1 find the account, 2 set the new password.
  Widget _stepIndicator() {
    Widget dot(int step, String label) {
      final active = (_codeSent ? 2 : 1) >= step;
      return Row(mainAxisSize: MainAxisSize.min, children: [
        AnimatedContainer(
          duration: const Duration(milliseconds: 250),
          width: 26, height: 26,
          decoration: BoxDecoration(color: active ? kBrandRed : const Color(0xFFE2E8F0), shape: BoxShape.circle),
          alignment: Alignment.center,
          child: Text('$step', style: TextStyle(color: active ? Colors.white : kMuted, fontWeight: FontWeight.w800, fontSize: 12)),
        ),
        const SizedBox(width: 6),
        Text(label, style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: active ? kInk : kMuted)),
      ]);
    }

    return Row(mainAxisAlignment: MainAxisAlignment.center, children: [
      dot(1, 'Find account'),
      Container(width: 28, height: 2, margin: const EdgeInsets.symmetric(horizontal: 8), color: _codeSent ? kBrandRed : const Color(0xFFE2E8F0)),
      dot(2, 'New password'),
    ]);
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    backgroundColor: const Color(0xFFF7F8FC),
    appBar: gradientAppBar(title: 'Reset Password'),
    body: Stack(children: [
      // Gradient band behind the card, same treatment as the login screen.
      Container(height: 150, decoration: const BoxDecoration(gradient: kBrandGradient)),
      SafeArea(top: false, child: SingleChildScrollView(padding: const EdgeInsets.fromLTRB(20, 24, 20, 24), child: Center(child: ConstrainedBox(constraints: const BoxConstraints(maxWidth: 480), child: Container(padding: const EdgeInsets.all(26), decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(28), boxShadow: [BoxShadow(color: const Color(0xFF1D2533).withOpacity(.14), blurRadius: 30, offset: const Offset(0, 12))]), child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        _stepIndicator(), const SizedBox(height: 22),
        Center(child: Container(width: 72, height: 72, decoration: const BoxDecoration(color: Color(0xFFFFE9EC), shape: BoxShape.circle), child: Icon(_codeSent ? Icons.mark_email_read_outlined : Icons.lock_reset_rounded, color: kBrandRed, size: 36))), const SizedBox(height: 16),
        Text(_codeSent ? 'Check your email' : 'Forgot your password?', textAlign: TextAlign.center, style: const TextStyle(fontSize: 24, fontWeight: FontWeight.w800, color: Color(0xFF1F2937))), const SizedBox(height: 8),
        Text(_codeSent ? 'Enter the 6-digit code we sent, then choose a new password.' : 'Enter your username or email and we will send a verification code to your registered email.', textAlign: TextAlign.center, style: const TextStyle(color: Color(0xFF64748B), height: 1.4)), const SizedBox(height: 26),
        if (!_codeSent) TextField(controller: _login, textInputAction: TextInputAction.done, onSubmitted: (_) => _loading ? null : _sendCode(), decoration: _decoration('Username or email', Icons.person_outline_rounded)) else ...[
          Container(padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12), decoration: BoxDecoration(color: _expired ? const Color(0xFFFFF1F2) : const Color(0xFFF8FAFC), borderRadius: BorderRadius.circular(14), border: Border.all(color: _expired ? const Color(0xFFFECACA) : const Color(0xFFE2E8F0))), child: Row(mainAxisAlignment: MainAxisAlignment.center, children: [Icon(_expired ? Icons.timer_off_outlined : Icons.timer_outlined, size: 18, color: _expired ? kBrandRed : const Color(0xFF64748B)), const SizedBox(width: 8), Text(_expired ? 'Code expired. Resend a new code.' : 'Code expires in $_time', style: TextStyle(color: _expired ? kBrandRed : const Color(0xFF475569), fontWeight: FontWeight.w700))])), const SizedBox(height: 16),
          TextField(controller: _otp, enabled: !_expired, keyboardType: TextInputType.number, maxLength: 6, decoration: _decoration('Verification code', Icons.pin_outlined).copyWith(counterText: '')), const SizedBox(height: 14),
          TextField(controller: _password, enabled: !_expired, obscureText: _hidePassword, decoration: _decoration('New password', Icons.lock_outline_rounded, suffix: IconButton(onPressed: () => setState(() => _hidePassword = !_hidePassword), icon: Icon(_hidePassword ? Icons.visibility_off_outlined : Icons.visibility_outlined)))), const SizedBox(height: 14),
          TextField(controller: _confirm, enabled: !_expired, obscureText: _hideConfirm, decoration: _decoration('Confirm new password', Icons.lock_outline_rounded, suffix: IconButton(onPressed: () => setState(() => _hideConfirm = !_hideConfirm), icon: Icon(_hideConfirm ? Icons.visibility_off_outlined : Icons.visibility_outlined)))), const SizedBox(height: 8), const Text('Use at least 8 characters, including letters and numbers.', style: TextStyle(fontSize: 12, color: Color(0xFF64748B))),
        ],
        if (_error != null) ...[const SizedBox(height: 16), Container(padding: const EdgeInsets.all(12), decoration: BoxDecoration(color: const Color(0xFFFFF1F2), borderRadius: BorderRadius.circular(14)), child: Row(children: [const Icon(Icons.error_outline_rounded, color: kBrandRed, size: 20), const SizedBox(width: 8), Expanded(child: Text(_error!, style: const TextStyle(color: kBrandRed, fontWeight: FontWeight.w600, fontSize: 13)))]))], const SizedBox(height: 24),
        SizedBox(height: 54, child: FilledButton(onPressed: _loading || (_codeSent && _expired) ? null : (_codeSent ? _resetPassword : _sendCode), style: FilledButton.styleFrom(backgroundColor: kBrandRed, shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16))), child: _loading ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2.5)) : Text(_codeSent ? 'Reset password' : 'Send verification code', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700)))),
        if (_codeSent) TextButton(onPressed: _loading ? null : _sendCode, style: TextButton.styleFrom(foregroundColor: kBrandRed), child: const Text('Resend code')),
        if (!_codeSent) TextButton(onPressed: () => Navigator.pop(context), style: TextButton.styleFrom(foregroundColor: const Color(0xFF64748B)), child: const Text('Back to sign in')),
      ])))))),
    ]),
  );
}
