import 'dart:io';
import 'dart:ui';
import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/material.dart';
import 'services/lipa_geo.dart';
import 'package:http/http.dart' as http;
import 'dart:convert';
import 'package:image_picker/image_picker.dart';
import '../config.dart';
import 'id_capture_page.dart';
import 'otp_page.dart';
import 'services/id_verification_service.dart';
import 'system_policy_page.dart';

class RegisterPage extends StatefulWidget {
  const RegisterPage({super.key});

  @override
  State<RegisterPage> createState() => _RegisterPageState();
}

class _RegisterPageState extends State<RegisterPage> {
  final _fullNameController    = TextEditingController();
  final _usernameController    = TextEditingController();
  final _emailController       = TextEditingController();
  final _phoneController       = TextEditingController();
  final _passwordController    = TextEditingController();
  final _confirmPwController   = TextEditingController();

  bool    _obscurePw        = true;
  bool    _obscureConfirmPw = true;
  bool    _isLoading        = false;
  bool    _acceptedPolicy   = false;
  String? _errorMessage;
  String? _selectedBarangay;
  String? _selectedIdType;
  final Map<String, String> _fieldErrors = {};

  File? _selfie;
  File? _idFront;
  File? _idBack;

  final ImagePicker _picker = ImagePicker();

  // Automatic ID checks (admin switch on the web portal). While on, photos
  // go through the guided camera; while off, any photo is accepted.
  bool _idChecks = true;

  @override
  void initState() {
    super.initState();
    IdVerificationService.isEnabled().then((enabled) {
      if (mounted) setState(() => _idChecks = enabled);
    });
  }

  // The 72 official (PSA) barangay names, in natural order. Same list the
  // server routes by, so a resident's barangay always matches officials'.
  final List<String> _barangays = LipaGeo.namesInOrder();

  final List<String> _validIdTypes = [
    'PhilSys National ID', 'Passport', "Driver's License", 'UMID',
    'SSS ID', 'GSIS eCard', 'PhilHealth ID', 'TIN ID', 'Postal ID',
    'Voter\'s ID / Certificate', 'PRC ID', 'Senior Citizen ID', 'PWD ID',
    'Barangay ID', 'OFW ID', 'School ID',
  ];

  @override
  void dispose() {
    _fullNameController.dispose();
    _usernameController.dispose();
    _emailController.dispose();
    _phoneController.dispose();
    _passwordController.dispose();
    _confirmPwController.dispose();
    super.dispose();
  }

  // ── Camera helpers ────────────────────────────────────────────────────

  // Checks off (testing): camera or gallery, no checks.
  Future<File?> _pickAnyPhoto() async {
    final source = await showModalBottomSheet<ImageSource>(
      context: context,
      builder: (sheetContext) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            ListTile(leading: const Icon(Icons.photo_camera_outlined), title: const Text('Take a photo'), onTap: () => Navigator.pop(sheetContext, ImageSource.camera)),
            ListTile(leading: const Icon(Icons.photo_library_outlined), title: const Text('Choose from gallery'), onTap: () => Navigator.pop(sheetContext, ImageSource.gallery)),
          ],
        ),
      ),
    );
    if (source == null) return null;
    final picked = await _picker.pickImage(source: source, imageQuality: 85);
    return picked == null ? null : File(picked.path);
  }

  Future<File?> _getPhoto(IdPhotoKind kind) {
    // ML Kit runs on phones only; the Chrome build used for testing skips it.
    if (!_idChecks || kIsWeb) return _pickAnyPhoto();
    return Navigator.push<File>(
      context,
      MaterialPageRoute(builder: (_) => IdCapturePage(kind: kind, fullName: _fullNameController.text.trim())),
    );
  }

  Future<void> _captureSelfie() async {
    final file = await _getPhoto(IdPhotoKind.selfie);
    if (file != null) setState(() { _selfie = file; _fieldErrors.remove('selfie'); });
  }

  Future<void> _captureIdFront() async {
    // The front of the ID is matched against the name, so ask for it first.
    if (_idChecks && _fullNameController.text.trim().isEmpty) {
      setState(() => _fieldErrors['fullName'] = 'Enter your full name first, as it appears on your ID.');
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Enter your full name first, as it appears on your ID.')),
      );
      return;
    }
    final file = await _getPhoto(IdPhotoKind.idFront);
    if (file != null) setState(() { _idFront = file; _fieldErrors.remove('idFront'); });
  }

  Future<void> _captureIdBack() async {
    final file = await _getPhoto(IdPhotoKind.idBack);
    if (file != null) setState(() { _idBack = file; _fieldErrors.remove('idBack'); });
  }

  // ── Validation ────────────────────────────────────────────────────────
  String? _validateField(String field) {
    switch (field) {
      case 'fullName': return _fullNameController.text.trim().isEmpty ? 'Enter your full name.' : null;
      case 'username': return _usernameController.text.trim().isEmpty ? 'Choose a username.' : null;
      case 'email':
        if (_emailController.text.trim().isEmpty) return 'Enter your email address.';
        return RegExp(r'^[^@]+@[^@]+\.[^@]+').hasMatch(_emailController.text.trim()) ? null : 'Enter a valid email address.';
      case 'phone': return _phoneController.text.trim().isEmpty ? 'Enter your phone number.' : null;
      case 'barangay': return _selectedBarangay == null ? 'Select your barangay.' : null;
      case 'idType': return _selectedIdType == null ? 'Select the type of ID you will submit.' : null;
      case 'password':
        if (_passwordController.text.length < 8) return 'Use at least 8 characters.';
        return RegExp(r'[A-Za-z]').hasMatch(_passwordController.text) && RegExp(r'[0-9]').hasMatch(_passwordController.text) ? null : 'Include at least one letter and one number.';
      case 'confirmPassword': return _passwordController.text == _confirmPwController.text ? null : 'Passwords do not match.';
      case 'selfie': return _selfie == null ? 'Take a selfie photo.' : null;
      case 'idFront': return _idFront == null ? 'Take a photo of the front of your valid ID.' : null;
      case 'idBack': return _idBack == null ? 'Take a photo of the back of your valid ID.' : null;
      case 'policy': return _acceptedPolicy ? null : 'You must agree to the System Policy and Terms.';
    }
    return null;
  }

  Map<String, String> _validateAllFields() {
    const fields = ['fullName', 'username', 'email', 'phone', 'barangay', 'password', 'confirmPassword', 'idType', 'selfie', 'idFront', 'idBack', 'policy'];
    return {for (final field in fields) if (_validateField(field) case final error?) field: error};
  }

  void _refreshFieldError(String field) {
    if (!_fieldErrors.containsKey(field)) return;
    final error = _validateField(field);
    setState(() {
      if (error == null) _fieldErrors.remove(field); else _fieldErrors[field] = error;
    });
  }

  // ── Submit ────────────────────────────────────────────────────────────
  Future<void> _handleRegister() async {
    FocusScope.of(context).unfocus();
    final fieldErrors = _validateAllFields();
    if (fieldErrors.isNotEmpty) {
      setState(() {
        _fieldErrors..clear()..addAll(fieldErrors);
        _errorMessage = null;
      });
      return;
    }

    setState(() { _isLoading = true; _errorMessage = null; });

    try {
      final uri     = Uri.parse('${AppConfig.baseUrl}/api/register/init');
      final request = http.MultipartRequest('POST', uri);

      request.fields['full_name']         = _fullNameController.text.trim();
      request.fields['username']          = _usernameController.text.trim();
      request.fields['email']             = _emailController.text.trim();
      request.fields['phone_number']      = _phoneController.text.trim();
      request.fields['barangay']          = _selectedBarangay!;
      request.fields['valid_id_type']     = _selectedIdType!;
      request.fields['password']          = _passwordController.text;
      request.fields['password_confirmation'] = _confirmPwController.text;

      request.files.add(await http.MultipartFile.fromPath('selfie',        _selfie!.path));
      request.files.add(await http.MultipartFile.fromPath('valid_id_front', _idFront!.path));
      request.files.add(await http.MultipartFile.fromPath('valid_id_back',  _idBack!.path));

      final streamed = await request.send().timeout(const Duration(seconds: 30));
      final response = await http.Response.fromStream(streamed);
      final body     = jsonDecode(response.body) as Map<String, dynamic>;

      if (!mounted) return;

      if (response.statusCode == 201) {
        Navigator.pushReplacement(
          context,
          MaterialPageRoute(
            builder: (_) => OtpPage(
              userId:   body['user_id'] as int,
              email:    _emailController.text.trim(),
            ),
          ),
        );
      } else if (response.statusCode == 422 && body['errors'] is Map) {
        const fieldNames = {
          'full_name': 'fullName',
          'username': 'username',
          'email': 'email',
          'phone_number': 'phone',
          'barangay': 'barangay',
          'valid_id_type': 'idType',
          'password': 'password',
          'password_confirmation': 'confirmPassword',
          'selfie': 'selfie',
          'valid_id_front': 'idFront',
          'valid_id_back': 'idBack',
        };
        final errors = <String, String>{};
        for (final entry in (body['errors'] as Map).entries) {
          final field = fieldNames[entry.key.toString()];
          final messages = entry.value;
          if (field != null && messages is List && messages.isNotEmpty) {
            errors[field] = messages.first.toString();
          }
        }
        setState(() {
          _fieldErrors..clear()..addAll(errors);
          _errorMessage = errors.isEmpty ? body['message']?.toString() ?? 'Registration failed.' : null;
        });
      } else {
        setState(() => _errorMessage = body['message']?.toString() ?? 'Registration failed.');
      }
    } catch (e) {
      setState(() => _errorMessage = 'Could not connect. Check your network.');
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  // ── UI helpers ────────────────────────────────────────────────────────
  InputDecoration _fieldDeco({required String hint, required IconData icon, String? errorText}) {
    return InputDecoration(
      hintText: hint,
      hintStyle: const TextStyle(color: Color(0xFF94A3B8), fontSize: 14),
      prefixIcon: Icon(icon, color: const Color(0xFF64748B), size: 21),
      filled: true,
      fillColor: const Color(0xFFF8FAFC),
      border: OutlineInputBorder(borderRadius: BorderRadius.circular(16),
          borderSide: const BorderSide(color: Color(0xFFE2E8F0))),
      enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(16),
          borderSide: const BorderSide(color: Color(0xFFE2E8F0))),
      focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(16),
          borderSide: const BorderSide(color: Color(0xFFB42336), width: 2)),
      errorText: errorText,
      errorStyle: const TextStyle(fontSize: 12, fontWeight: FontWeight.w500),
      errorBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(16),
          borderSide: const BorderSide(color: Color(0xFFB42336))),
      focusedErrorBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(16),
          borderSide: const BorderSide(color: Color(0xFFB42336), width: 2)),
      contentPadding: const EdgeInsets.symmetric(vertical: 17, horizontal: 16),
    );
  }

  Widget _label(String text) => Padding(
    padding: const EdgeInsets.only(bottom: 8),
    child: Text(text,
        style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700,
            color: Color(0xFF344054))),
  );

  Widget _cameraCard(String label, File? file, VoidCallback onTap) {
    return Semantics(
      button: true,
      label: file == null ? label : 'Retake $label',
      child: SizedBox(
        width: double.infinity,
        child: Material(
          color: file != null ? const Color(0xFFF0FDF4) : const Color(0xFFF8FAFC),
          clipBehavior: Clip.antiAlias,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(18),
            side: BorderSide(
              color: file != null ? const Color(0xFF22A06B) : const Color(0xFFCBD5E1),
            ),
          ),
          child: InkWell(
            onTap: onTap,
            child: Padding(
              padding: const EdgeInsets.symmetric(vertical: 16),
              child: file != null
                ? Column(
                    children: [
                      ClipRRect(
                        borderRadius: BorderRadius.circular(10),
                        child: Image.file(file, height: 100, fit: BoxFit.cover),
                      ),
                      const SizedBox(height: 8),
                      const Row(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Icon(Icons.check_circle, color: Color(0xFF388E3C), size: 16),
                          SizedBox(width: 4),
                          Text('Tap to retake', style: TextStyle(fontSize: 12, color: Color(0xFF388E3C))),
                        ],
                      ),
                    ],
                  )
                : Column(
                    children: [
                      const Icon(Icons.camera_alt_outlined, color: Color(0xFF64748B), size: 32),
                      const SizedBox(height: 6),
                      Text(label, style: const TextStyle(color: Color(0xFF475569), fontSize: 13, fontWeight: FontWeight.w600)),
                      const SizedBox(height: 2),
                      const Text('Camera only', style: TextStyle(color: Color(0xFF64748B), fontSize: 11)),
                    ],
                  ),
            ),
          ),
        ),
      ),
    );
  }

  bool get _hasDraft =>
      _fullNameController.text.trim().isNotEmpty ||
      _usernameController.text.trim().isNotEmpty ||
      _emailController.text.trim().isNotEmpty ||
      _phoneController.text.trim().isNotEmpty ||
      _passwordController.text.isNotEmpty ||
      _confirmPwController.text.isNotEmpty ||
      _selectedBarangay != null ||
      _selectedIdType != null ||
      _selfie != null ||
      _idFront != null ||
      _idBack != null ||
      _acceptedPolicy;

  Future<void> _openSystemPolicy() async {
    final agreed = await Navigator.push<bool>(
      context,
      MaterialPageRoute(builder: (_) => const SystemPolicyPage(requireAcceptance: true)),
    );
    // Tapping "I Agree" on the policy page ticks the checkbox for them.
    if (agreed == true && mounted) {
      setState(() {
        _acceptedPolicy = true;
        _fieldErrors.remove('policy');
      });
    }
  }

  Future<bool> _confirmLeaveRegistration() async {
    if (!_hasDraft) return true;
    final shouldLeave = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => Dialog(
        insetPadding: const EdgeInsets.symmetric(horizontal: 28),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(28)),
        child: Padding(
          padding: const EdgeInsets.fromLTRB(24, 24, 24, 20),
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            Container(
              width: 56,
              height: 56,
              decoration: const BoxDecoration(color: Color(0xFFFFF4E5), shape: BoxShape.circle),
              child: const Icon(Icons.warning_amber_rounded, color: Color(0xFFD97706), size: 30),
            ),
            const SizedBox(height: 18),
            const Text('Leave registration?', style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800, color: Color(0xFF1F2937))),
            const SizedBox(height: 8),
            const Text('Your unfinished registration details will be discarded.', textAlign: TextAlign.center, style: TextStyle(color: Color(0xFF64748B), height: 1.4)),
            const SizedBox(height: 24),
            SizedBox(
              width: double.infinity,
              height: 48,
              child: FilledButton(
                onPressed: () => Navigator.pop(dialogContext, true),
                style: FilledButton.styleFrom(backgroundColor: const Color(0xFFB42336), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14))),
                child: const Text('Discard and leave', style: TextStyle(fontWeight: FontWeight.w700)),
              ),
            ),
            const SizedBox(height: 8),
            TextButton(onPressed: () => Navigator.pop(dialogContext, false), child: const Text('Continue registration')),
          ]),
        ),
      ),
    );
    return shouldLeave ?? false;
  }

  Future<void> _attemptBack() async {
    if (await _confirmLeaveRegistration() && mounted) Navigator.pop(context);
  }

  @override
  Widget build(BuildContext context) {
    return WillPopScope(
      onWillPop: _confirmLeaveRegistration,
      child: Scaffold(
      backgroundColor: const Color(0xFFF7F8FC),
      body: Stack(
        children: [
          const _RegisterHeroBackground(height: 220),
          SafeArea(
        child: Column(
          children: [
            // Logo
            const Padding(
              padding: EdgeInsets.symmetric(vertical: 22),
              child: _RegisterBrandHeader(),
            ),

            // White card
            Expanded(
              child: Container(
                width: double.infinity,
                margin: const EdgeInsets.fromLTRB(20, 0, 20, 0),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(28),
                  boxShadow: [BoxShadow(color: const Color(0xFF1D2533).withOpacity(0.14),
                      blurRadius: 30, offset: const Offset(0, 12))],
                ),
                child: SingleChildScrollView(
                  keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
                  padding: const EdgeInsets.symmetric(horizontal: 28, vertical: 30),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Center(child: Text('Create your account',
                          style: TextStyle(fontSize: 26, fontWeight: FontWeight.w800,
                              color: Color(0xFF1F2937)))),
                      const SizedBox(height: 4),
                      const Center(child: Text('A few details and we will get you set up.',
                          textAlign: TextAlign.center,
                          style: TextStyle(fontSize: 14, color: Color(0xFF64748B)))),
                      const SizedBox(height: 28),

                      // Error banner
                      if (_errorMessage != null) ...[
                        Container(
                          width: double.infinity,
                          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                          decoration: BoxDecoration(
                            color: const Color(0xFFFFEBEE),
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(color: const Color(0xFFFECACA)),
                          ),
                          child: Row(
                            children: [
                              const Icon(Icons.error_outline,
                                  color: Color(0xFFB71C1C), size: 16),
                              const SizedBox(width: 8),
                              Expanded(child: Text(_errorMessage!,
                                  style: const TextStyle(
                                      fontSize: 12, color: Color(0xFFB71C1C)))),
                            ],
                          ),
                        ),
                        const SizedBox(height: 14),
                      ],

                      _label('Full Name'),
                      TextField(controller: _fullNameController,
                          decoration: _fieldDeco(hint: 'Juan Dela Cruz',
                              icon: Icons.person_outline, errorText: _fieldErrors['fullName']),
                          onChanged: (_) => _refreshFieldError('fullName')),
                      const SizedBox(height: 14),

                      _label('Username'),
                      TextField(controller: _usernameController,
                          decoration: _fieldDeco(hint: 'juandelacruz',
                              icon: Icons.alternate_email, errorText: _fieldErrors['username']),
                          onChanged: (_) => _refreshFieldError('username')),
                      const SizedBox(height: 14),

                      _label('Email'),
                      TextField(controller: _emailController,
                          keyboardType: TextInputType.emailAddress,
                          decoration: _fieldDeco(hint: 'your.email@example.com',
                              icon: Icons.email_outlined, errorText: _fieldErrors['email']),
                          onChanged: (_) => _refreshFieldError('email')),
                      const SizedBox(height: 14),

                      _label('Phone Number'),
                      TextField(controller: _phoneController,
                          keyboardType: TextInputType.phone,
                          decoration: _fieldDeco(hint: '09XX XXX XXXX',
                              icon: Icons.phone_outlined, errorText: _fieldErrors['phone']),
                          onChanged: (_) => _refreshFieldError('phone')),
                      const SizedBox(height: 4),
                      const Text('Accepts: 09XXXXXXXXX, 9XXXXXXXXX, +639XXXXXXXXX',
                          style: TextStyle(fontSize: 11, color: Color(0xFF5B8DB8))),
                      const SizedBox(height: 14),

                      _label('Barangay'),
                      Container(
                        decoration: BoxDecoration(
                          color: const Color(0xFFF8FAFC),
                          borderRadius: BorderRadius.circular(16),
                          border: Border.all(color: _fieldErrors['barangay'] != null ? const Color(0xFFB42336) : const Color(0xFFE2E8F0)),
                        ),
                        child: DropdownButtonHideUnderline(
                          child: DropdownButton<String>(
                            value: _selectedBarangay,
                            isExpanded: true,
                            hint: const Padding(
                              padding: EdgeInsets.only(left: 4),
                              child: Text('Select your barangay',
                                  style: TextStyle(color: Colors.grey, fontSize: 13)),
                            ),
                            icon: const Icon(Icons.keyboard_arrow_down, color: Colors.grey),
                            padding: const EdgeInsets.symmetric(horizontal: 12),
                            borderRadius: BorderRadius.circular(16),
                            items: _barangays.map((b) => DropdownMenuItem(
                                value: b,
                                child: Text(b, style: const TextStyle(fontSize: 13)))
                            ).toList(),
                            onChanged: (v) => setState(() {
                              _selectedBarangay = v;
                              _fieldErrors.remove('barangay');
                            }),
                          ),
                        ),
                      ),
                      if (_fieldErrors['barangay'] != null)
                        Padding(
                          padding: const EdgeInsets.only(left: 12, top: 6),
                          child: Text(_fieldErrors['barangay']!, style: const TextStyle(color: Color(0xFFB42336), fontSize: 12, fontWeight: FontWeight.w500)),
                        ),
                      const SizedBox(height: 14),

                      _label('Password'),
                      TextField(
                        controller: _passwordController,
                        onChanged: (_) {
                          _refreshFieldError('password');
                          _refreshFieldError('confirmPassword');
                        },
                        obscureText: _obscurePw,
                        decoration: _fieldDeco(hint: '••••••••',
                            icon: Icons.lock_outline, errorText: _fieldErrors['password']).copyWith(
                          suffixIcon: IconButton(
                            icon: Icon(_obscurePw
                                ? Icons.visibility_off_outlined
                                : Icons.visibility_outlined,
                                color: Colors.grey, size: 20),
                            onPressed: () => setState(() => _obscurePw = !_obscurePw),
                          ),
                        ),
                      ),
                      const SizedBox(height: 6),
                      const Padding(
                        padding: EdgeInsets.only(left: 4),
                        child: Text('Use at least 8 characters, including letters and numbers.',
                            style: TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                      ),
                      const SizedBox(height: 14),

                      _label('Confirm Password'),
                      TextField(
                        controller: _confirmPwController,
                        onChanged: (_) => _refreshFieldError('confirmPassword'),
                        obscureText: _obscureConfirmPw,
                        decoration: _fieldDeco(hint: '••••••••',
                            icon: Icons.lock_outline, errorText: _fieldErrors['confirmPassword']).copyWith(
                          suffixIcon: IconButton(
                            icon: Icon(_obscureConfirmPw
                                ? Icons.visibility_off_outlined
                                : Icons.visibility_outlined,
                                color: Colors.grey, size: 20),
                            onPressed: () =>
                                setState(() => _obscureConfirmPw = !_obscureConfirmPw),
                          ),
                        ),
                      ),
                      const SizedBox(height: 20),

                      _label('Valid ID Type'),
                      Container(
                        decoration: BoxDecoration(
                          color: const Color(0xFFF8FAFC),
                          borderRadius: BorderRadius.circular(16),
                          border: Border.all(color: _fieldErrors['idType'] != null ? const Color(0xFFB42336) : const Color(0xFFE2E8F0)),
                        ),
                        child: DropdownButtonHideUnderline(
                          child: DropdownButton<String>(
                            value: _selectedIdType,
                            isExpanded: true,
                            hint: const Padding(
                              padding: EdgeInsets.only(left: 4),
                              child: Text('Select the ID you will submit', style: TextStyle(color: Colors.grey, fontSize: 13)),
                            ),
                            icon: const Icon(Icons.keyboard_arrow_down, color: Colors.grey),
                            padding: const EdgeInsets.symmetric(horizontal: 12),
                            borderRadius: BorderRadius.circular(16),
                            items: _validIdTypes.map((idType) => DropdownMenuItem(
                              value: idType,
                              child: Text(idType, style: const TextStyle(fontSize: 13)),
                            )).toList(),
                            onChanged: (value) => setState(() {
                              _selectedIdType = value;
                              _fieldErrors.remove('idType');
                            }),
                          ),
                        ),
                      ),
                      if (_fieldErrors['idType'] != null) _InlineFieldError(_fieldErrors['idType']!),
                      const SizedBox(height: 8),
                      const Text('Use the same ID type for the front and back photos below.', style: TextStyle(fontSize: 11, color: Color(0xFF64748B))),

                      // Photo section
                      const Divider(height: 36),
                      const Row(children: [
                        Icon(Icons.verified_user_outlined, color: Color(0xFFB42336)),
                        SizedBox(width: 10),
                        Text('Identity verification', style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: Color(0xFF1F2937))),
                      ]),
                      const SizedBox(height: 8),
                      const Text(
                        'Your ID and selfie are kept on file with your account. They help officials look into false or prank reports. Your account is ready as soon as you confirm your email.'
                        ' Use your name exactly as it appears on your ID.',
                        style: TextStyle(fontSize: 11, color: Color(0xFF5B8DB8)),
                      ),
                      const SizedBox(height: 16),

                      _label('Selfie Photo'),
                      _cameraCard('Take a selfie', _selfie, _captureSelfie),
                      if (_fieldErrors['selfie'] != null) _InlineFieldError(_fieldErrors['selfie']!),
                      const SizedBox(height: 14),

                      _label('Valid ID — Front'),
                      _cameraCard('Take photo of ID front', _idFront, _captureIdFront),
                      if (_fieldErrors['idFront'] != null) _InlineFieldError(_fieldErrors['idFront']!),
                      const SizedBox(height: 14),

                      _label('Valid ID — Back'),
                      _cameraCard('Take photo of ID back', _idBack, _captureIdBack),
                      if (_fieldErrors['idBack'] != null) _InlineFieldError(_fieldErrors['idBack']!),
                      const SizedBox(height: 28),

                      _buildPolicyAgreement(),
                      const SizedBox(height: 18),

                      // Submit
                      SizedBox(
                        width: double.infinity,
                        height: 56,
                        child: ElevatedButton(
                          onPressed: _isLoading ? null : _handleRegister,
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFFB42336),
                            foregroundColor: Colors.white,
                            disabledBackgroundColor:
                                const Color(0xFFB71C1C).withOpacity(0.6),
                            shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(16)),
                            elevation: 0,
                          ),
                          child: _isLoading
                              ? const Row(
                                  mainAxisAlignment: MainAxisAlignment.center,
                                  children: [
                                    SizedBox(width: 18, height: 18,
                                        child: CircularProgressIndicator(
                                            color: Colors.white, strokeWidth: 2.5)),
                                    SizedBox(width: 10),
                                    Text('Submitting...',
                                        style: TextStyle(fontSize: 15,
                                            fontWeight: FontWeight.bold)),
                                  ],
                                )
                              : const Text('Create Account',
                                  style: TextStyle(fontSize: 16,
                                      fontWeight: FontWeight.bold, letterSpacing: 0.5)),
                        ),
                      ),
                      const SizedBox(height: 16),

                      Center(
                        child: TextButton(
                          onPressed: _attemptBack,
                          child: const Text.rich(TextSpan(
                            text: 'Already have an account? ',
                            style: TextStyle(color: Color(0xFF5B8DB8), fontSize: 13),
                            children: [
                              TextSpan(text: 'Sign In',
                                  style: TextStyle(color: Color(0xFFB71C1C),
                                      fontWeight: FontWeight.bold)),
                            ],
                          )),
                        ),
                      ),
                      const SizedBox(height: 8),
                    ],
                  ),
                ),
              ),
            ),

            const Padding(
              padding: EdgeInsets.symmetric(vertical: 16),
              child: Text('Lipa City Incident Reporting System',
                  style: TextStyle(color: Color(0xFF64748B), fontSize: 12)),
            ),
          ],
        ),
          ),
        ],
      ),
      ),
    );
  }

  Widget _buildPolicyAgreement() {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: const Color(0xFFF8FAFC),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: _fieldErrors['policy'] != null
              ? const Color(0xFFB42336)
              : const Color(0xFFE2E8F0),
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Checkbox(
                value: _acceptedPolicy,
                activeColor: const Color(0xFFB42336),
                onChanged: (value) {
                  setState(() {
                    _acceptedPolicy = value ?? false;
                    _fieldErrors.remove('policy');
                  });
                },
              ),
              Expanded(
                child: Padding(
                  padding: const EdgeInsets.only(top: 10),
                  child: Wrap(
                    children: [
                      const Text(
                        'I agree to the ',
                        style: TextStyle(fontSize: 12, color: Color(0xFF475569)),
                      ),
                      GestureDetector(
                        onTap: _openSystemPolicy,
                        child: const Text(
                          'System Policy and Terms',
                          style: TextStyle(
                            fontSize: 12,
                            color: Color(0xFFB42336),
                            fontWeight: FontWeight.w800,
                            decoration: TextDecoration.underline,
                          ),
                        ),
                      ),
                      const Text(
                        ' before creating my account.',
                        style: TextStyle(fontSize: 12, color: Color(0xFF475569)),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
          if (_fieldErrors['policy'] != null)
            _InlineFieldError(_fieldErrors['policy']!),
        ],
      ),
    );
  }
}

class _RegisterHeroBackground extends StatelessWidget {
  const _RegisterHeroBackground({required this.height});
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

class _RegisterBrandHeader extends StatelessWidget {
  const _RegisterBrandHeader();
  @override
  Widget build(BuildContext context) => const Row(mainAxisAlignment: MainAxisAlignment.center, children: [
    _RegisterCitySeal(), SizedBox(width: 12),
    Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      Text('ResQ-Lipa', style: TextStyle(color: Colors.white, fontSize: 24, fontWeight: FontWeight.w800)),
      Text('Incident Reporting', style: TextStyle(color: Color(0xFFEFCAD0), fontSize: 12, fontWeight: FontWeight.w500)),
    ]),
  ]);
}

class _RegisterCitySeal extends StatelessWidget {
  const _RegisterCitySeal();
  @override
  Widget build(BuildContext context) => Container(width: 48, height: 48, padding: const EdgeInsets.all(3), decoration: const BoxDecoration(color: Color(0x33FFFFFF), shape: BoxShape.circle), child: ClipOval(child: Image.asset('assets/images/LC_logo.jpg', fit: BoxFit.contain, errorBuilder: (_, __, ___) => const Icon(Icons.location_city_rounded, color: Colors.white))));
}

class _InlineFieldError extends StatelessWidget {
  const _InlineFieldError(this.message);
  final String message;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(left: 12, top: 6),
    child: Row(children: [
      const Icon(Icons.error_outline_rounded, size: 15, color: Color(0xFFB42336)),
      const SizedBox(width: 6),
      Expanded(child: Text(message, style: const TextStyle(color: Color(0xFFB42336), fontSize: 12, fontWeight: FontWeight.w500))),
    ]),
  );
}
