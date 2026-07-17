import 'dart:async';
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;

import 'config.dart';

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
  InputDecoration _decoration(String label, {Widget? suffix}) => InputDecoration(labelText: label, suffixIcon: suffix, filled: true, fillColor: const Color(0xFFF8FAFC), border: OutlineInputBorder(borderRadius: BorderRadius.circular(16)), enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(16), borderSide: const BorderSide(color: Color(0xFFE2E8F0))), focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(16), borderSide: const BorderSide(color: Color(0xFFB42336), width: 2)));

  @override
  Widget build(BuildContext context) => Scaffold(
    backgroundColor: const Color(0xFFF7F8FC),
    appBar: AppBar(backgroundColor: const Color(0xFF9F1D2C), foregroundColor: Colors.white, elevation: 0, title: const Text('Reset password')),
    body: SafeArea(child: SingleChildScrollView(padding: const EdgeInsets.all(24), child: Center(child: ConstrainedBox(constraints: const BoxConstraints(maxWidth: 480), child: Container(padding: const EdgeInsets.all(28), decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(28), boxShadow: [BoxShadow(color: Colors.black.withOpacity(.08), blurRadius: 24)]), child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      Icon(_codeSent ? Icons.mark_email_read_outlined : Icons.lock_reset_rounded, color: const Color(0xFFB42336), size: 48), const SizedBox(height: 16),
      Text(_codeSent ? 'Check your email' : 'Forgot your password?', textAlign: TextAlign.center, style: const TextStyle(fontSize: 24, fontWeight: FontWeight.w800)), const SizedBox(height: 8),
      Text(_codeSent ? 'Enter the code and choose a new password.' : 'We will send a verification code to your registered email.', textAlign: TextAlign.center, style: const TextStyle(color: Color(0xFF64748B))), const SizedBox(height: 26),
      if (!_codeSent) TextField(controller: _login, textInputAction: TextInputAction.done, decoration: _decoration('Username or email')) else ...[
        Container(padding: const EdgeInsets.all(12), decoration: BoxDecoration(color: _expired ? const Color(0xFFFFF1F2) : const Color(0xFFF8FAFC), borderRadius: BorderRadius.circular(14)), child: Text(_expired ? 'Code expired — resend a new code.' : 'Code expires in $_time', textAlign: TextAlign.center, style: TextStyle(color: _expired ? const Color(0xFFB42336) : const Color(0xFF475569), fontWeight: FontWeight.w700))), const SizedBox(height: 16),
        TextField(controller: _otp, enabled: !_expired, keyboardType: TextInputType.number, maxLength: 6, decoration: _decoration('Verification code').copyWith(counterText: '')), const SizedBox(height: 14),
        TextField(controller: _password, enabled: !_expired, obscureText: _hidePassword, decoration: _decoration('New password', suffix: IconButton(onPressed: () => setState(() => _hidePassword = !_hidePassword), icon: Icon(_hidePassword ? Icons.visibility_off_outlined : Icons.visibility_outlined)))), const SizedBox(height: 14),
        TextField(controller: _confirm, enabled: !_expired, obscureText: _hideConfirm, decoration: _decoration('Confirm new password', suffix: IconButton(onPressed: () => setState(() => _hideConfirm = !_hideConfirm), icon: Icon(_hideConfirm ? Icons.visibility_off_outlined : Icons.visibility_outlined)))), const SizedBox(height: 8), const Text('Use at least 8 characters, including letters and numbers.', style: TextStyle(fontSize: 12, color: Color(0xFF64748B))),
      ],
      if (_error != null) ...[const SizedBox(height: 16), Text(_error!, textAlign: TextAlign.center, style: const TextStyle(color: Color(0xFFB42336), fontWeight: FontWeight.w600))], const SizedBox(height: 24),
      SizedBox(height: 54, child: FilledButton(onPressed: _loading || (_codeSent && _expired) ? null : (_codeSent ? _resetPassword : _sendCode), style: FilledButton.styleFrom(backgroundColor: const Color(0xFFB42336), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16))), child: _loading ? const CircularProgressIndicator(color: Colors.white) : Text(_codeSent ? 'Reset password' : 'Send verification code'))),
      if (_codeSent) TextButton(onPressed: _loading ? null : _sendCode, child: const Text('Resend code')),
    ]))))),
  ));
}
