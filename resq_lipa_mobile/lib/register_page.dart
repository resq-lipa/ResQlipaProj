import 'dart:io';
import 'dart:ui';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'dart:convert';
import 'package:image_picker/image_picker.dart';
import '../config.dart';
import 'otp_page.dart';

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
  String? _errorMessage;
  String? _selectedBarangay;

  File? _selfie;
  File? _idFront;
  File? _idBack;

  final ImagePicker _picker = ImagePicker();

  final List<String> _barangays = [
    'Bagong Pook','Balintawak','Banaybanay','Barangay I (Poblacion)',
    'Barangay II (Poblacion)','Barangay III (Poblacion)','Barangay IV (Poblacion)',
    'Bolbok','Bukal','Bulacnin','Calamias','Cumba','Dagatan','Halang',
    'Inosluban','Kayumanggi','Lipa City Proper','Lodlod','Lumbang','Mabini',
    'Malagonlong','Marawoy','Mataas na Lupa','Munting Pulo','Pagolingin Bata',
    'Pagolingin Malaki','Pangao','Pinagkawitan','Pinagtongulan','Plaridel',
    'Poblacion Barangay 5','Poblacion Barangay 6','Poblacion Barangay 7',
    'Poblacion Barangay 8','Pusil','Quezon','Sampaguita','San Benito',
    'San Carlos','San Celestino','San Francisco','San Guillermo','San Jose',
    'San Lucas','San Salvador','San Sebastian','Santo Niño','Santo Toribio',
    'Sapac','Sico','Talisay','Tambo','Tangob','Tanguay','Tibig','Tipacan',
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
  Future<File?> _takePhoto() async {
    final picked = await _picker.pickImage(
      source: ImageSource.camera,
      imageQuality: 85,
    );
    return picked == null ? null : File(picked.path);
  }

  Future<void> _captureSelfie() async {
    final file = await _takePhoto();
    if (file != null) setState(() => _selfie = file);
  }

  Future<void> _captureIdFront() async {
    final file = await _takePhoto();
    if (file != null) setState(() => _idFront = file);
  }

  Future<void> _captureIdBack() async {
    final file = await _takePhoto();
    if (file != null) setState(() => _idBack = file);
  }

  // ── Validation ────────────────────────────────────────────────────────
  String? _validate() {
    if (_fullNameController.text.trim().isEmpty) return 'Full name is required.';
    if (_usernameController.text.trim().isEmpty) return 'Username is required.';
    if (_emailController.text.trim().isEmpty)    return 'Email is required.';
    if (!RegExp(r'^[^@]+@[^@]+\.[^@]+').hasMatch(_emailController.text.trim()))
      return 'Enter a valid email.';
    if (_phoneController.text.trim().isEmpty)    return 'Phone number is required.';
    if (_selectedBarangay == null)               return 'Please select your barangay.';
    if (_passwordController.text.length < 8)     return 'Password must be at least 8 characters.';
    if (_passwordController.text != _confirmPwController.text)
      return 'Passwords do not match.';
    if (_selfie == null)  return 'Please take a selfie photo.';
    if (_idFront == null) return 'Please take a photo of the front of your valid ID.';
    if (_idBack == null)  return 'Please take a photo of the back of your valid ID.';
    return null;
  }

  // ── Submit ────────────────────────────────────────────────────────────
  Future<void> _handleRegister() async {
    FocusScope.of(context).unfocus();
    final error = _validate();
    if (error != null) {
      setState(() => _errorMessage = error);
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
  InputDecoration _fieldDeco({required String hint, required IconData icon}) {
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

  @override
  Widget build(BuildContext context) {
    return Scaffold(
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
                              icon: Icons.person_outline)),
                      const SizedBox(height: 14),

                      _label('Username'),
                      TextField(controller: _usernameController,
                          decoration: _fieldDeco(hint: 'juandelacruz',
                              icon: Icons.alternate_email)),
                      const SizedBox(height: 14),

                      _label('Email'),
                      TextField(controller: _emailController,
                          keyboardType: TextInputType.emailAddress,
                          decoration: _fieldDeco(hint: 'your.email@example.com',
                              icon: Icons.email_outlined)),
                      const SizedBox(height: 14),

                      _label('Phone Number'),
                      TextField(controller: _phoneController,
                          keyboardType: TextInputType.phone,
                          decoration: _fieldDeco(hint: '09XX XXX XXXX',
                              icon: Icons.phone_outlined)),
                      const SizedBox(height: 4),
                      const Text('Accepts: 09XXXXXXXXX, 9XXXXXXXXX, +639XXXXXXXXX',
                          style: TextStyle(fontSize: 11, color: Color(0xFF5B8DB8))),
                      const SizedBox(height: 14),

                      _label('Barangay'),
                      Container(
                        decoration: BoxDecoration(
                          color: const Color(0xFFF8FAFC),
                          borderRadius: BorderRadius.circular(16),
                          border: Border.all(color: const Color(0xFFE2E8F0)),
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
                            onChanged: (v) => setState(() => _selectedBarangay = v),
                          ),
                        ),
                      ),
                      const SizedBox(height: 14),

                      _label('Password'),
                      TextField(
                        controller: _passwordController,
                        obscureText: _obscurePw,
                        decoration: _fieldDeco(hint: '••••••••',
                            icon: Icons.lock_outline).copyWith(
                          suffixIcon: IconButton(
                            icon: Icon(_obscurePw
                                ? Icons.visibility_off_outlined
                                : Icons.visibility_outlined,
                                color: Colors.grey, size: 20),
                            onPressed: () => setState(() => _obscurePw = !_obscurePw),
                          ),
                        ),
                      ),
                      const SizedBox(height: 14),

                      _label('Confirm Password'),
                      TextField(
                        controller: _confirmPwController,
                        obscureText: _obscureConfirmPw,
                        decoration: _fieldDeco(hint: '••••••••',
                            icon: Icons.lock_outline).copyWith(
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

                      // Photo section
                      const Divider(height: 36),
                      const Row(children: [
                        Icon(Icons.verified_user_outlined, color: Color(0xFFB42336)),
                        SizedBox(width: 10),
                        Text('Identity verification', style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: Color(0xFF1F2937))),
                      ]),
                      const SizedBox(height: 8),
                      const Text(
                        'Photos are required for account verification. Camera only — no gallery uploads.',
                        style: TextStyle(fontSize: 11, color: Color(0xFF5B8DB8)),
                      ),
                      const SizedBox(height: 16),

                      _label('Selfie Photo'),
                      _cameraCard('Take a selfie', _selfie, _captureSelfie),
                      const SizedBox(height: 14),

                      _label('Valid ID — Front'),
                      _cameraCard('Take photo of ID front', _idFront, _captureIdFront),
                      const SizedBox(height: 14),

                      _label('Valid ID — Back'),
                      _cameraCard('Take photo of ID back', _idBack, _captureIdBack),
                      const SizedBox(height: 28),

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
                          onPressed: () => Navigator.pop(context),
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
              child: Text('Lipa City Emergency Response System',
                  style: TextStyle(color: Color(0xFF64748B), fontSize: 12)),
            ),
          ],
        ),
          ),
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
      Text('Emergency Response', style: TextStyle(color: Color(0xFFEFCAD0), fontSize: 12, fontWeight: FontWeight.w500)),
    ]),
  ]);
}

class _RegisterCitySeal extends StatelessWidget {
  const _RegisterCitySeal();
  @override
  Widget build(BuildContext context) => Container(width: 48, height: 48, padding: const EdgeInsets.all(3), decoration: const BoxDecoration(color: Color(0x33FFFFFF), shape: BoxShape.circle), child: ClipOval(child: Image.asset('assets/images/LC_logo.jpg', fit: BoxFit.contain, errorBuilder: (_, __, ___) => const Icon(Icons.location_city_rounded, color: Colors.white))));
}
