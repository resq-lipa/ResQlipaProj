import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'dart:convert';
import 'config.dart';
import 'login_page.dart';

class OtpPage extends StatefulWidget {
  final int    userId;
  final String email;

  const OtpPage({super.key, required this.userId, required this.email});

  @override
  State<OtpPage> createState() => _OtpPageState();
}

class _OtpPageState extends State<OtpPage> {
  final List<TextEditingController> _controllers =
      List.generate(6, (_) => TextEditingController());
  final List<FocusNode> _focusNodes =
      List.generate(6, (_) => FocusNode());

  bool    _isVerifying = false;
  bool    _isResending = false;
  bool    _verified    = false;
  String? _errorMessage;

  @override
  void dispose() {
    for (final c in _controllers) c.dispose();
    for (final f in _focusNodes) f.dispose();
    super.dispose();
  }

  String get _otp => _controllers.map((c) => c.text).join();

  Future<void> _verifyOtp() async {
    if (_otp.length != 6) {
      setState(() => _errorMessage = 'Please enter all 6 digits.');
      return;
    }

    setState(() { _isVerifying = true; _errorMessage = null; });

    try {
      final response = await http.post(
        Uri.parse('${AppConfig.baseUrl}/api/register/verify-otp'),
        headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
        body: jsonEncode({'user_id': widget.userId, 'otp': _otp}),
      ).timeout(const Duration(seconds: 15));

      final body = jsonDecode(response.body);

      if (!mounted) return;

      if (response.statusCode == 200) {
        setState(() => _verified = true);
      } else {
        setState(() => _errorMessage = body['message'] ?? 'Invalid OTP.');
      }
    } catch (e) {
      setState(() => _errorMessage = 'Could not connect. Try again.');
    } finally {
      if (mounted) setState(() => _isVerifying = false);
    }
  }

  Future<void> _resendOtp() async {
    setState(() { _isResending = true; _errorMessage = null; });
    try {
      await http.post(
        Uri.parse('${AppConfig.baseUrl}/api/register/resend-otp'),
        headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
        body: jsonEncode({'user_id': widget.userId}),
      ).timeout(const Duration(seconds: 15));
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('OTP resent to your email.'),
              backgroundColor: Color(0xFF388E3C)),
        );
      }
    } catch (_) {
    } finally {
      if (mounted) setState(() => _isResending = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFB71C1C),
      body: SafeArea(
        child: Column(
          children: [
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 20),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Container(width: 44, height: 44,
                    decoration: const BoxDecoration(
                        color: Colors.white24, shape: BoxShape.circle),
                    child: const Icon(Icons.health_and_safety,
                        color: Colors.white, size: 26)),
                  const SizedBox(width: 10),
                  const Column(mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text('ResQ-Lipa', style: TextStyle(color: Colors.white,
                          fontSize: 22, fontWeight: FontWeight.bold)),
                      Text('Emergency Response',
                          style: TextStyle(color: Colors.white70, fontSize: 11)),
                    ],
                  ),
                ],
              ),
            ),

            Expanded(
              child: Container(
                width: double.infinity,
                margin: const EdgeInsets.symmetric(horizontal: 24),
                decoration: BoxDecoration(color: Colors.white,
                  borderRadius: BorderRadius.circular(24),
                  boxShadow: [BoxShadow(color: Colors.black.withOpacity(0.15),
                      blurRadius: 20, offset: const Offset(0, 8))]),
                child: _verified ? _buildSuccessView() : _buildOtpView(),
              ),
            ),

            Padding(
              padding: const EdgeInsets.symmetric(vertical: 16),
              child: Text('Lipa City Emergency Response System',
                  style: TextStyle(color: Colors.white.withOpacity(0.7), fontSize: 12)),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildOtpView() {
    return SingleChildScrollView(
      padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 28),
      child: Column(
        children: [
          const Icon(Icons.mark_email_read_outlined,
              color: Color(0xFFB71C1C), size: 56),
          const SizedBox(height: 16),
          const Text('Verify Your Email',
              style: TextStyle(fontSize: 22, fontWeight: FontWeight.bold,
                  color: Color(0xFF1A2B4A))),
          const SizedBox(height: 8),
          Text('We sent a 6-digit code to\n${widget.email}',
              textAlign: TextAlign.center,
              style: const TextStyle(fontSize: 13, color: Color(0xFF5B8DB8))),
          const SizedBox(height: 28),

          if (_errorMessage != null) ...[
            Container(
              width: double.infinity,
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
              decoration: BoxDecoration(color: const Color(0xFFFFEBEE),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: const Color(0xFFEF9A9A))),
              child: Row(children: [
                const Icon(Icons.error_outline, color: Color(0xFFB71C1C), size: 16),
                const SizedBox(width: 8),
                Expanded(child: Text(_errorMessage!,
                    style: const TextStyle(fontSize: 12, color: Color(0xFFB71C1C)))),
              ]),
            ),
            const SizedBox(height: 16),
          ],

          // 6 digit boxes
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceEvenly,
            children: List.generate(6, (i) => SizedBox(
              width: 44,
              height: 54,
              child: TextField(
                controller: _controllers[i],
                focusNode: _focusNodes[i],
                textAlign: TextAlign.center,
                keyboardType: TextInputType.number,
                maxLength: 1,
                style: const TextStyle(fontSize: 22, fontWeight: FontWeight.bold),
                decoration: InputDecoration(
                  counterText: '',
                  filled: true,
                  fillColor: const Color(0xFFF5F5F5),
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(10),
                      borderSide: const BorderSide(color: Color(0xFFE0E0E0))),
                  enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(10),
                      borderSide: const BorderSide(color: Color(0xFFE0E0E0))),
                  focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(10),
                      borderSide: const BorderSide(color: Color(0xFFB71C1C), width: 2)),
                  contentPadding: EdgeInsets.zero,
                ),
                onChanged: (v) {
                  if (v.isNotEmpty && i < 5) {
                    _focusNodes[i + 1].requestFocus();
                  } else if (v.isEmpty && i > 0) {
                    _focusNodes[i - 1].requestFocus();
                  }
                  setState(() {});
                },
              ),
            )),
          ),
          const SizedBox(height: 28),

          SizedBox(
            width: double.infinity,
            height: 54,
            child: ElevatedButton(
              onPressed: _isVerifying ? null : _verifyOtp,
              style: ElevatedButton.styleFrom(
                backgroundColor: const Color(0xFFB71C1C),
                foregroundColor: Colors.white,
                disabledBackgroundColor: const Color(0xFFB71C1C).withOpacity(0.6),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                elevation: 3,
              ),
              child: _isVerifying
                  ? const Row(mainAxisAlignment: MainAxisAlignment.center, children: [
                      SizedBox(width: 18, height: 18,
                          child: CircularProgressIndicator(
                              color: Colors.white, strokeWidth: 2.5)),
                      SizedBox(width: 10),
                      Text('Verifying...', style: TextStyle(
                          fontSize: 15, fontWeight: FontWeight.bold)),
                    ])
                  : const Text('Verify OTP', style: TextStyle(
                      fontSize: 16, fontWeight: FontWeight.bold)),
            ),
          ),
          const SizedBox(height: 16),

          GestureDetector(
            onTap: _isResending ? null : _resendOtp,
            child: Text(
              _isResending ? 'Resending...' : 'Didn\'t receive the code? Resend',
              style: const TextStyle(color: Color(0xFFB71C1C),
                  fontSize: 13, fontWeight: FontWeight.w500),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildSuccessView() {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 28),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Container(
            width: 80, height: 80,
            decoration: const BoxDecoration(
                color: Color(0xFFE8F5E9), shape: BoxShape.circle),
            child: const Icon(Icons.check_circle_outline,
                color: Color(0xFF388E3C), size: 48),
          ),
          const SizedBox(height: 24),
          const Text('Email Verified!',
              style: TextStyle(fontSize: 22, fontWeight: FontWeight.bold,
                  color: Color(0xFF1A2B4A))),
          const SizedBox(height: 12),
          const Text(
            'Your account is now pending review by our administrators.',
            textAlign: TextAlign.center,
            style: TextStyle(fontSize: 13, color: Color(0xFF5B8DB8)),
          ),
          const SizedBox(height: 8),
          const Text(
            'You will receive an email once your account has been approved.',
            textAlign: TextAlign.center,
            style: TextStyle(fontSize: 13, color: Color(0xFF5B8DB8)),
          ),
          const SizedBox(height: 32),
          SizedBox(
            width: double.infinity,
            height: 54,
            child: ElevatedButton(
              onPressed: () => Navigator.pushAndRemoveUntil(
                context,
                MaterialPageRoute(builder: (_) => const LoginPage()),
                (route) => false,
              ),
              style: ElevatedButton.styleFrom(
                backgroundColor: const Color(0xFFB71C1C),
                foregroundColor: Colors.white,
                shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(14)),
                elevation: 3,
              ),
              child: const Text('Back to Login',
                  style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
            ),
          ),
        ],
      ),
    );
  }
}