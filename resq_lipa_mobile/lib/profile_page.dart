import 'dart:async';
import 'dart:io';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:image_picker/image_picker.dart';
import 'package:url_launcher/url_launcher.dart';
import 'login_page.dart';
import '../services/user_service.dart';
import 'services/session_service.dart';

class ProfilePage extends StatefulWidget {
  final int userId;
  final String fullName;
  final String username;
  final String email;
  final String phoneNumber;
  final String barangay;
  final String accountStatus;
  final String? profilePhotoUrl;
  // Label shown under the name on the profile card, e.g. "Resident Account"
  // or "Barangay Official". Defaults to "Resident Account" so existing
  // callers (HomePage) don't need to change anything.
  final String roleLabel;
  // Called immediately after a successful photo upload so the parent
  // (HomePage) can keep its own copy in sync — otherwise navigating back
  // and re-opening this page hands it the old, stale URL again.
  final ValueChanged<String>? onPhotoUpdated;
  // When true, the page auto-scrolls down to the Emergency Hotlines
  // section right after it opens — used when the caller (e.g. the
  // HomePage bottom bar's Hotlines button) wants to land directly there.
  final bool scrollToHotlines;

  const ProfilePage({
    super.key,
    required this.userId,
    required this.fullName,
    required this.username,
    required this.email,
    required this.phoneNumber,
    required this.barangay,
    required this.accountStatus,
    this.profilePhotoUrl,
    this.roleLabel = 'Resident Account',
    this.onPhotoUpdated,
    this.scrollToHotlines = false,
  });

  @override
  State<ProfilePage> createState() => _ProfilePageState();
}

class _ProfilePageState extends State<ProfilePage> {
  late String? _profilePhotoUrl;
  File? _localPreviewFile; // shown instantly while the upload is in-flight
  bool _isUploadingPhoto = false;

  final ImagePicker _picker = ImagePicker();
  // Anchor used to scroll the Hotlines section into view on request.
  final GlobalKey _hotlinesKey = GlobalKey();

  // ─── Hotlines data ────────────────────────────────────────────────────────
  final List<Map<String, String>> _hotlines = const [
    {'name': 'Emergency Hotline', 'type': 'National', 'number': '911'},
    {'name': 'Lipa City Fire Station', 'type': 'Fire', 'number': '(043) 756-1234'},
    {'name': 'Lipa City Police', 'type': 'Police', 'number': '(043) 756-5678'},
    {'name': 'Lipa Medical Center', 'type': 'Medical', 'number': '(043) 756-9012'},
    {'name': 'NDRRMC', 'type': 'Disaster', 'number': '(02) 911-5061'},
  ];

  @override
  void initState() {
    super.initState();
    _profilePhotoUrl = widget.profilePhotoUrl;
    if (widget.scrollToHotlines) {
      // Wait for the first frame so the Hotlines section actually has a
      // render box to scroll to — calling this in initState directly
      // would run before layout happens.
      WidgetsBinding.instance.addPostFrameCallback((_) => _scrollToHotlines());
    }
  }

  void _scrollToHotlines() {
    final ctx = _hotlinesKey.currentContext;
    if (ctx == null) return;
    Scrollable.ensureVisible(
      ctx,
      duration: const Duration(milliseconds: 400),
      curve: Curves.easeInOut,
      alignment: 0.1, // leaves a little breathing room above the section
    );
  }

  // ── Pick + upload profile photo ─────────────────────────────────────────
  Future<void> _changeProfilePhoto() async {
    final source = await _showPhotoSourceSheet();
    if (source == null) return;

    final picked = await _picker.pickImage(source: source, imageQuality: 85);
    if (picked == null) return;

    final file = File(picked.path);

    setState(() {
      _localPreviewFile = file; // instant feedback
      _isUploadingPhoto = true;
    });

    try {
      final newUrl = await UserService.updateProfilePhoto(
        userId: widget.userId,
        photo: file,
      );
      if (!mounted) return;

      // Cache-bust in case the backend reuses the same filename/URL on
      // every re-upload — otherwise NetworkImage's cache key (the URL)
      // can serve the old cached bytes instead of the fresh photo.
      final displayUrl =
          '$newUrl${newUrl.contains('?') ? '&' : '?'}v=${DateTime.now().millisecondsSinceEpoch}';

      // Preload before swapping off the local preview so there's no gap
      // where neither image is ready to paint (which is what shows as
      // a blank avatar for a split second).
      try {
        await precacheImage(NetworkImage(displayUrl), context);
      } catch (_) {
        // If precache itself fails, fall through — the Image.network
        // widget below has its own errorBuilder as a second safety net.
      }
      if (!mounted) return;

      setState(() {
        _profilePhotoUrl = displayUrl;
        _localPreviewFile = null;
      });
      await SessionService.updateProfilePhotoUrl(newUrl);
      // Push the new URL up to HomePage right away so it survives even if
      // the user leaves this page via the system back button rather than
      // the in-app back arrow.
      widget.onPhotoUpdated?.call(newUrl);
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Profile photo updated.'),
          backgroundColor: Color(0xFF388E3C),
        ),
      );
    } catch (e) {
      if (!mounted) return;
      setState(() => _localPreviewFile = null);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Failed to update photo: $e'),
          backgroundColor: const Color(0xFFB71C1C),
        ),
      );
    } finally {
      if (mounted) setState(() => _isUploadingPhoto = false);
    }
  }

  Future<ImageSource?> _showPhotoSourceSheet() {
    return showModalBottomSheet<ImageSource>(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Padding(
              padding: EdgeInsets.only(top: 16, bottom: 8),
              child: Text('Update Profile Photo',
                  style: TextStyle(fontWeight: FontWeight.bold, fontSize: 15)),
            ),
            ListTile(
              leading: const Icon(Icons.camera_alt_outlined, color: Color(0xFFB71C1C)),
              title: const Text('Take a photo'),
              onTap: () => Navigator.pop(ctx, ImageSource.camera),
            ),
            ListTile(
              leading: const Icon(Icons.photo_library_outlined, color: Color(0xFFB71C1C)),
              title: const Text('Choose from gallery'),
              onTap: () => Navigator.pop(ctx, ImageSource.gallery),
            ),
            const SizedBox(height: 8),
          ],
        ),
      ),
    );
  }

  // ── About ResQ-Lipa ──────────────────────────────────────────────────────
  void _showAboutSheet() {
    showModalBottomSheet<void>(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 12, 20, 20),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Center(
                child: Container(
                  width: 40,
                  height: 4,
                  margin: const EdgeInsets.only(bottom: 16),
                  decoration: BoxDecoration(
                    color: Colors.grey.shade300,
                    borderRadius: BorderRadius.circular(4),
                  ),
                ),
              ),
              Row(
                children: const [
                  Icon(Icons.info_outline, color: Color(0xFF7B1FA2)),
                  SizedBox(width: 8),
                  Text('About ResQ-Lipa',
                      style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
                ],
              ),
              const SizedBox(height: 16),
              const Text(
                'ResQ-Lipa gives Lipa City residents one place to report '
                'emergencies and other incidents, instead of posting them on '
                'social media pages where they are easy to miss.\n\n'
                'Each report carries its exact location and goes straight to '
                'the barangay where it happened, while city disaster and '
                'emergency staff can see every report across Lipa City on one '
                'map and respond faster.\n\n'
                'Anyone living in Lipa City can sign up and start reporting '
                'right away. No approval wait.',
                style: TextStyle(fontSize: 13, color: Color(0xFF475569), height: 1.5),
              ),
              const SizedBox(height: 16),
              Row(
                children: const [
                  Icon(Icons.numbers, size: 16, color: Colors.grey),
                  SizedBox(width: 6),
                  Text('Version 1.0.0', style: TextStyle(fontSize: 12, color: Colors.grey)),
                ],
              ),
              const SizedBox(height: 20),
              SizedBox(
                width: double.infinity,
                child: FilledButton(
                  onPressed: () => Navigator.pop(ctx),
                  style: FilledButton.styleFrom(
                    backgroundColor: const Color(0xFFB71C1C),
                    padding: const EdgeInsets.symmetric(vertical: 14),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                  child: const Text('Close', style: TextStyle(fontWeight: FontWeight.bold)),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  // ── Delete account (password + email OTP) ───────────────────────────────
  void _showDeleteAccountSheet() {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => Padding(
        padding: EdgeInsets.only(bottom: MediaQuery.of(ctx).viewInsets.bottom),
        child: _DeleteAccountSheet(
          userId: widget.userId,
          email: widget.email,
          onDeleted: () async {
            await SessionService.clear();
            if (!mounted) return;
            Navigator.pushAndRemoveUntil(
              context,
              MaterialPageRoute(builder: (_) => const LoginPage()),
              (route) => false,
            );
            ScaffoldMessenger.of(context).showSnackBar(
              const SnackBar(content: Text('Your account has been deleted.')),
            );
          },
        ),
      ),
    );
  }

  // ── Change password (email OTP verified) ────────────────────────────────
  void _showChangePasswordSheet() {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => Padding(
        padding: EdgeInsets.only(bottom: MediaQuery.of(ctx).viewInsets.bottom),
        child: _ChangePasswordSheet(
          userId: widget.userId,
          email: widget.email,
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return AnnotatedRegion<SystemUiOverlayStyle>(
      // Matches the header's gradient so the status bar reads as an
      // extension of it rather than a plain system default.
      value: const SystemUiOverlayStyle(
        statusBarColor: Colors.transparent, // let the header gradient show through instead
        statusBarIconBrightness: Brightness.light, // Android: white icons/clock
        statusBarBrightness: Brightness.dark,      // iOS: white icons/clock
      ),
      child: Scaffold(
        backgroundColor: const Color(0xFFF2F2F2),
        body: Column(
          children: [
            _buildHeader(context),
            Expanded(
              child: SafeArea(
                top: false, // header already accounts for the status bar itself
                child: SingleChildScrollView(
                  padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      _buildProfileCard(),
                      const SizedBox(height: 16),
                      _buildPersonalInfo(),
                      const SizedBox(height: 16),
                      _buildSettingsCard(context),
                      const SizedBox(height: 16),
                      _buildHotlines(),
                      const SizedBox(height: 16),
                      _buildSignOut(context),
                      // Officials' accounts are managed by the admin on the web.
                      if (widget.roleLabel == 'Resident Account') ...[
                        const SizedBox(height: 4),
                        Center(
                          child: TextButton.icon(
                            onPressed: _showDeleteAccountSheet,
                            icon: const Icon(Icons.delete_forever_outlined, size: 18),
                            label: const Text('Delete account'),
                            style: TextButton.styleFrom(foregroundColor: const Color(0xFF94A3B8)),
                          ),
                        ),
                      ],
                      const SizedBox(height: 20),
                    ],
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  // ─── Header ───────────────────────────────────────────────────────────────
  Widget _buildHeader(BuildContext context) {
    return Container(
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          colors: [Color(0xFF7F1024), Color(0xFFB42336)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
      ),
      padding: EdgeInsets.fromLTRB(
        4,
        MediaQuery.of(context).padding.top + 4,
        4,
        4,
      ),
      child: Row(
        children: [
          IconButton(
            onPressed: () => Navigator.pop(context),
            icon: const Icon(Icons.arrow_back, color: Colors.white),
          ),
          const Expanded(
            child: Text(
              'Profile & Settings',
              style: TextStyle(
                color: Colors.white,
                fontSize: 17,
                fontWeight: FontWeight.bold,
              ),
            ),
          ),
          IconButton(
            onPressed: () => Navigator.pop(context),
            icon: const Icon(Icons.home_outlined, color: Colors.white),
          ),
        ],
      ),
    );
  }

  // ─── Profile Card ─────────────────────────────────────────────────────────
  Widget _buildProfileCard() {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [Color(0xFFB71C1C), Color(0xFF7B0000)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              _buildAvatar(),
              const SizedBox(width: 16),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      widget.fullName.isNotEmpty ? widget.fullName : 'Resident',
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 18,
                        fontWeight: FontWeight.bold,
                      ),
                      overflow: TextOverflow.ellipsis,
                    ),
                    const SizedBox(height: 4),
                    Text(
                      widget.roleLabel,
                      style: const TextStyle(color: Colors.white70, fontSize: 13),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
            decoration: BoxDecoration(
              color: Colors.white.withOpacity(0.15),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Row(
              children: [
                const Icon(Icons.shield_outlined, color: Colors.white70, size: 18),
                const SizedBox(width: 8),
                const Text(
                  'Account Status',
                  style: TextStyle(color: Colors.white70, fontSize: 13),
                ),
                const Spacer(),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 5),
                  decoration: BoxDecoration(
                    color: _statusColor(widget.accountStatus),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Text(
                    _statusLabel(widget.accountStatus),
                    style: const TextStyle(
                      color: Colors.white,
                      fontSize: 12,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildAvatar() {
    return GestureDetector(
      onTap: _isUploadingPhoto ? null : _changeProfilePhoto,
      child: Stack(
        children: [
          Container(
            width: 64,
            height: 64,
            decoration: const BoxDecoration(
              color: Colors.white24,
              shape: BoxShape.circle,
            ),
            clipBehavior: Clip.antiAlias,
            child: _avatarImage() == null
                ? const Icon(Icons.person, color: Colors.white, size: 36)
                : Image(
                    image: _avatarImage()!,
                    fit: BoxFit.cover,
                    width: 64,
                    height: 64,
                    // If the network image genuinely fails to load (bad
                    // URL, server hiccup, offline), fall back to the
                    // person icon instead of silently rendering nothing.
                    errorBuilder: (context, error, stackTrace) =>
                        const Icon(Icons.person, color: Colors.white, size: 36),
                  ),
          ),
          if (_isUploadingPhoto)
            Container(
              width: 64,
              height: 64,
              decoration: const BoxDecoration(
                color: Colors.black45,
                shape: BoxShape.circle,
              ),
              child: const Center(
                child: SizedBox(
                  width: 22,
                  height: 22,
                  child: CircularProgressIndicator(
                      color: Colors.white, strokeWidth: 2.5),
                ),
              ),
            ),
          Positioned(
            bottom: 0,
            right: 0,
            child: Container(
              width: 22,
              height: 22,
              decoration: BoxDecoration(
                color: Colors.white,
                shape: BoxShape.circle,
                border: Border.all(color: const Color(0xFFB71C1C), width: 1.5),
              ),
              child: const Icon(Icons.camera_alt, color: Color(0xFFB71C1C), size: 12),
            ),
          ),
        ],
      ),
    );
  }

  ImageProvider? _avatarImage() {
    if (_localPreviewFile != null) return FileImage(_localPreviewFile!);
    if (_profilePhotoUrl != null && _profilePhotoUrl!.isNotEmpty) {
      return NetworkImage(_profilePhotoUrl!);
    }
    return null;
  }

  // Avoids showing "Barangay Barangay 1" when the stored value already
  // includes the word "Barangay" (e.g. from the registration dropdown or
  // manual admin entry). Only prepends it when it's genuinely missing.
  String _formatBarangay(String barangay) {
    final trimmed = barangay.trim();
    if (trimmed.isEmpty) return '—';
    final display = trimmed.toLowerCase().startsWith('barangay')
        ? trimmed
        : 'Barangay $trimmed';
    return '$display, Lipa City';
  }

  Color _statusColor(String status) {
    switch (status) {
      case 'active':
        return const Color(0xFF388E3C);
      case 'suspended':
        return const Color(0xFFB71C1C);
      default:
        return Colors.grey;
    }
  }

  String _statusLabel(String status) {
    switch (status) {
      case 'active':
        return 'Active';
      case 'inactive':
        return 'Inactive';
      case 'suspended':
        return 'Suspended';
      default:
        return status.isNotEmpty ? status : 'Unknown';
    }
  }

  // ─── Personal Info ────────────────────────────────────────────────────────
  Widget _buildPersonalInfo() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Personal Information',
            style: TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.bold,
              color: Color(0xFF1A2B4A),
            ),
          ),
          const SizedBox(height: 14),
          _infoRow(
            icon: Icons.email_outlined,
            iconBg: const Color(0xFFE3F0FF),
            iconColor: const Color(0xFF1976D2),
            label: 'Email Address',
            value: widget.email.isNotEmpty ? widget.email : '—',
          ),
          const SizedBox(height: 10),
          _infoRow(
            icon: Icons.phone_outlined,
            iconBg: const Color(0xFFE8F5E9),
            iconColor: const Color(0xFF388E3C),
            label: 'Phone Number',
            value: widget.phoneNumber.isNotEmpty ? widget.phoneNumber : '—',
          ),
          const SizedBox(height: 10),
          _infoRow(
            icon: Icons.location_on_outlined,
            iconBg: const Color(0xFFF3E5F5),
            iconColor: const Color(0xFF7B1FA2),
            label: 'Barangay',
            value: _formatBarangay(widget.barangay),
          ),
        ],
      ),
    );
  }

  Widget _infoRow({
    required IconData icon,
    required Color iconBg,
    required Color iconColor,
    required String label,
    required String value,
  }) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
      decoration: BoxDecoration(
        color: iconBg.withOpacity(0.5),
        borderRadius: BorderRadius.circular(10),
      ),
      child: Row(
        children: [
          Container(
            width: 36,
            height: 36,
            decoration: BoxDecoration(
              color: iconBg,
              borderRadius: BorderRadius.circular(8),
            ),
            child: Icon(icon, color: iconColor, size: 18),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  label,
                  style: TextStyle(
                    fontSize: 11,
                    color: iconColor,
                    fontWeight: FontWeight.w500,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  value,
                  style: const TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w600,
                    color: Color(0xFF1A2B4A),
                  ),
                  overflow: TextOverflow.ellipsis,
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  // ─── Settings ─────────────────────────────────────────────────────────────
  // Trimmed down to only "Change Password" (email-OTP protected) and
  // "About ResQ-Lipa" per request — Notifications / Privacy & Security /
  // App Settings have been removed.
  Widget _buildSettingsCard(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Settings',
            style: TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.bold,
              color: Color(0xFF1A2B4A),
            ),
          ),
          const SizedBox(height: 8),
          _settingsRow(
            icon: Icons.lock_outline,
            color: const Color(0xFF5B8DB8),
            label: 'Change Password',
            onTap: _showChangePasswordSheet,
          ),
          _settingsRow(
            icon: Icons.info_outline,
            color: const Color(0xFF7B1FA2),
            label: 'About ResQ-Lipa',
            onTap: _showAboutSheet,
          ),
        ],
      ),
    );
  }

  Widget _settingsRow({
    required IconData icon,
    required Color color,
    required String label,
    required VoidCallback onTap,
  }) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(10),
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 4),
        child: Row(
          children: [
            Container(
              width: 36,
              height: 36,
              decoration: BoxDecoration(
                color: color.withOpacity(0.13),
                shape: BoxShape.circle,
              ),
              child: Icon(icon, color: color, size: 18),
            ),
            const SizedBox(width: 14),
            Expanded(
              child: Text(
                label,
                style: const TextStyle(
                  fontSize: 14,
                  color: Color(0xFF1A2B4A),
                  fontWeight: FontWeight.w500,
                ),
              ),
            ),
            const Icon(Icons.chevron_right, color: Colors.grey, size: 20),
          ],
        ),
      ),
    );
  }

  // ─── Emergency Hotlines ───────────────────────────────────────────────────
  Widget _buildHotlines() {
    return Container(
      key: _hotlinesKey,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Emergency Hotlines',
            style: TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.bold,
              color: Color(0xFF1A2B4A),
            ),
          ),
          const SizedBox(height: 12),
          ..._hotlines.map((h) => _hotlineRow(h)),
        ],
      ),
    );
  }

  // Opens the device dialer with the number pre-filled — we don't place
  // the call ourselves, the user still has to confirm and tap dial there.
  Future<void> _callHotline(String number) async {
    final uri = Uri(scheme: 'tel', path: number.replaceAll(RegExp(r'[^0-9+]'), ''));
    final launched = await launchUrl(uri);
    if (!launched && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Could not open the dialer for $number.'),
          backgroundColor: const Color(0xFFB71C1C),
        ),
      );
    }
  }

  Future<void> _copyHotlineNumber(String number) async {
    await Clipboard.setData(ClipboardData(text: number));
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text('$number copied to clipboard.'),
        backgroundColor: const Color(0xFF388E3C),
        duration: const Duration(seconds: 2),
      ),
    );
  }

  Widget _hotlineRow(Map<String, String> hotline) {
    return Container(
      margin: const EdgeInsets.only(bottom: 8),
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      decoration: BoxDecoration(
        color: const Color(0xFFB71C1C).withOpacity(0.06),
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: const Color(0xFFB71C1C).withOpacity(0.12)),
      ),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  hotline['name']!,
                  style: const TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w600,
                    color: Color(0xFF1A2B4A),
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  hotline['type']!,
                  style: const TextStyle(fontSize: 11, color: Colors.grey),
                ),
              ],
            ),
          ),
          InkWell(
            onTap: () => _callHotline(hotline['number']!),
            borderRadius: BorderRadius.circular(8),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 4),
              child: Row(
                children: [
                  Text(
                    hotline['number']!,
                    style: const TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFFB71C1C),
                    ),
                  ),
                  const SizedBox(width: 6),
                  const Icon(Icons.phone, color: Color(0xFFB71C1C), size: 18),
                ],
              ),
            ),
          ),
          IconButton(
            onPressed: () => _copyHotlineNumber(hotline['number']!),
            tooltip: 'Copy number',
            icon: const Icon(Icons.copy_outlined, color: Color(0xFFB71C1C), size: 18),
            padding: EdgeInsets.zero,
            constraints: const BoxConstraints(minWidth: 32, minHeight: 32),
          ),
        ],
      ),
    );
  }

  // ─── Sign Out ─────────────────────────────────────────────────────────────
  Widget _buildSignOut(BuildContext context) {
    return SizedBox(
      width: double.infinity,
      child: OutlinedButton.icon(
        onPressed: () => _confirmSignOut(context),
        icon: const Icon(Icons.logout, color: Color(0xFFB71C1C)),
        label: const Text(
          'Sign Out',
          style: TextStyle(
            color: Color(0xFFB71C1C),
            fontWeight: FontWeight.bold,
            fontSize: 15,
          ),
        ),
        style: OutlinedButton.styleFrom(
          padding: const EdgeInsets.symmetric(vertical: 14),
          side: const BorderSide(color: Color(0xFFB71C1C), width: 1.5),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
        ),
      ),
    );
  }

  void _confirmSignOut(BuildContext context) {
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        title: const Row(
          children: [
            Icon(Icons.logout, color: Color(0xFFB71C1C), size: 22),
            SizedBox(width: 8),
            Text('Sign Out', style: TextStyle(fontSize: 18)),
          ],
        ),
        content: const Text('Are you sure you want to sign out?'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: const Text(
              'Cancel',
              style: TextStyle(color: Colors.grey),
            ),
          ),
          ElevatedButton(
            onPressed: () async {
              await SessionService.clear();
              if (!ctx.mounted) return;
              Navigator.pop(ctx); // close dialog
              if (!context.mounted) return;
              // Clear all routes and go back to LoginPage
              Navigator.pushAndRemoveUntil(
                context,
                MaterialPageRoute(builder: (_) => const LoginPage()),
                (route) => false, // removes every page from the stack
              );
            },
            style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFFB71C1C),
              foregroundColor: Colors.white,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(10),
              ),
            ),
            child: const Text('Sign Out'),
          ),
        ],
      ),
    );
  }
}

// ─── Change Password sheet (email OTP verified) ──────────────────────────
// Flow:
//   1. User enters new password + confirmation.
//   2. Tapping "Send OTP" calls UserService.sendPasswordChangeOtp, which
//      emails a one-time code to the account's registered address.
//   3. User enters that code and taps "Verify & Change Password".
//   4. Only after the OTP is confirmed does UserService.verifyOtpAndChangePassword
//      actually write the new password to the database.
//
// NOTE: UserService needs two new methods to back this (not shown here,
// since user_service.dart wasn't provided):
//
//   static Future<void> sendPasswordChangeOtp({required int userId}) async { ... }
//   static Future<void> verifyOtpAndChangePassword({
//     required int userId,
//     required String otp,
//     required String newPassword,
//   }) async { ... }
//
// Both should hit your backend, which should independently verify the OTP
// server-side before touching the password column — never trust a
// client-side "OTP looked right" check alone.
class _ChangePasswordSheet extends StatefulWidget {
  final int userId;
  final String email;

  const _ChangePasswordSheet({
    required this.userId,
    required this.email,
  });

  @override
  State<_ChangePasswordSheet> createState() => _ChangePasswordSheetState();
}

class _ChangePasswordSheetState extends State<_ChangePasswordSheet> {
  final _formKey = GlobalKey<FormState>();
  final _newPasswordController = TextEditingController();
  final _confirmPasswordController = TextEditingController();
  final _otpController = TextEditingController();

  bool _otpSent = false;
  bool _isSendingOtp = false;
  bool _isVerifying = false;
  bool _obscureNew = true;
  bool _obscureConfirm = true;
  bool _passwordChanged = false;
  String? _errorText;
  Timer? _otpTimer;
  int _otpSecondsRemaining = 0;

  bool get _hasDraft =>
      _newPasswordController.text.isNotEmpty ||
      _confirmPasswordController.text.isNotEmpty ||
      _otpController.text.isNotEmpty ||
      _otpSent;
  bool get _otpExpired => _otpSent && _otpSecondsRemaining == 0;
  String get _otpTimeRemaining =>
      '${(_otpSecondsRemaining ~/ 60).toString().padLeft(2, '0')}:${(_otpSecondsRemaining % 60).toString().padLeft(2, '0')}';

  @override
  void dispose() {
    _otpTimer?.cancel();
    _newPasswordController.dispose();
    _confirmPasswordController.dispose();
    _otpController.dispose();
    super.dispose();
  }

  void _startOtpTimer() {
    _otpTimer?.cancel();
    _otpSecondsRemaining = 5 * 60;
    _otpTimer = Timer.periodic(const Duration(seconds: 1), (timer) {
      if (!mounted || _otpSecondsRemaining == 0) {
        timer.cancel();
        return;
      }
      setState(() => _otpSecondsRemaining--);
    });
  }

  Future<bool> _confirmCancel() async {
    if (_passwordChanged || !_hasDraft) return true;
    final shouldLeave = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => Dialog(
        insetPadding: const EdgeInsets.symmetric(horizontal: 28),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(28)),
        child: Padding(
          padding: const EdgeInsets.fromLTRB(24, 24, 24, 20),
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            Container(width: 56, height: 56, decoration: const BoxDecoration(color: Color(0xFFFFF4E5), shape: BoxShape.circle), child: const Icon(Icons.warning_amber_rounded, color: Color(0xFFD97706), size: 30)),
            const SizedBox(height: 18),
            const Text('Cancel password change?', style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800, color: Color(0xFF1F2937))),
            const SizedBox(height: 8),
            const Text('Your new password and verification code will be discarded.', textAlign: TextAlign.center, style: TextStyle(color: Color(0xFF64748B), height: 1.4)),
            const SizedBox(height: 24),
            SizedBox(width: double.infinity, height: 48, child: FilledButton(onPressed: () => Navigator.pop(dialogContext, true), style: FilledButton.styleFrom(backgroundColor: const Color(0xFFB42336), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14))), child: const Text('Discard changes', style: TextStyle(fontWeight: FontWeight.w700)))),
            const SizedBox(height: 8),
            TextButton(onPressed: () => Navigator.pop(dialogContext, false), child: const Text('Continue changing password')),
          ]),
        ),
      ),
    );
    return shouldLeave ?? false;
  }

  Future<void> _sendOtp() async {
    // Validate the password fields before we even bother sending an OTP.
    if (!_formKey.currentState!.validate()) return;

    setState(() {
      _isSendingOtp = true;
      _errorText = null;
    });

    try {
      await UserService.sendPasswordChangeOtp(userId: widget.userId);
      if (!mounted) return;
      setState(() {
        _otpSent = true;
        _otpSecondsRemaining = 5 * 60;
      });
      _startOtpTimer();
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('A verification code was sent to ${widget.email}.'),
          backgroundColor: const Color(0xFF388E3C),
        ),
      );
    } catch (e) {
      if (!mounted) return;
      setState(() => _errorText = 'Failed to send code: $e');
    } finally {
      if (mounted) setState(() => _isSendingOtp = false);
    }
  }

  Future<void> _verifyAndChangePassword() async {
    if (_otpExpired) {
      setState(() => _errorText = 'This code has expired. Please resend a new code.');
      return;
    }
    if (_otpController.text.trim().isEmpty) {
      setState(() => _errorText = 'Please enter the code sent to your email.');
      return;
    }

    setState(() {
      _isVerifying = true;
      _errorText = null;
    });

    try {
      // The backend must verify the OTP itself before updating the
      // password — this call only succeeds/updates the DB if the code
      // checks out server-side.
      await UserService.verifyOtpAndChangePassword(
        userId: widget.userId,
        otp: _otpController.text.trim(),
        newPassword: _newPasswordController.text,
      );
      if (!mounted) return;
      _passwordChanged = true;
      _otpTimer?.cancel();
      Navigator.pop(context);
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Password changed successfully.'),
          backgroundColor: Color(0xFF388E3C),
        ),
      );
    } catch (e) {
      if (!mounted) return;
      setState(() => _errorText = 'Incorrect or expired code: $e');
    } finally {
      if (mounted) setState(() => _isVerifying = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return WillPopScope(
      onWillPop: _confirmCancel,
      child: SafeArea(
      child: Padding(
        padding: const EdgeInsets.fromLTRB(20, 12, 20, 20),
        child: Form(
          key: _formKey,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Center(
                child: Container(
                  width: 40,
                  height: 4,
                  margin: const EdgeInsets.only(bottom: 16),
                  decoration: BoxDecoration(
                    color: Colors.grey.shade300,
                    borderRadius: BorderRadius.circular(4),
                  ),
                ),
              ),
              Row(
                children: const [
                  Icon(Icons.lock_outline, color: Color(0xFFB71C1C)),
                  SizedBox(width: 8),
                  Text(
                    'Change Password',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                  ),
                ],
              ),
              const SizedBox(height: 6),
              Text(
                _otpSent
                    ? 'Enter the code sent to ${widget.email} to confirm.'
                    : 'A verification code will be sent to ${widget.email} before this takes effect.',
                style: const TextStyle(fontSize: 13, color: Colors.grey),
              ),
              const SizedBox(height: 20),

              // New password
              TextFormField(
                controller: _newPasswordController,
                obscureText: _obscureNew,
                enabled: !_otpSent, // lock fields once OTP has been requested
                decoration: InputDecoration(
                  labelText: 'New Password',
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                  suffixIcon: IconButton(
                    icon: Icon(_obscureNew ? Icons.visibility_off : Icons.visibility),
                    onPressed: () => setState(() => _obscureNew = !_obscureNew),
                  ),
                ),
                validator: (value) {
                  if (value == null || value.length < 8) {
                    return 'Password must be at least 8 characters.';
                  }
                  if (!RegExp(r'[A-Za-z]').hasMatch(value) || !RegExp(r'[0-9]').hasMatch(value)) {
                    return 'Password must include at least one letter and one number.';
                  }
                  return null;
                },
              ),
              const SizedBox(height: 14),

              // Confirm password
              TextFormField(
                controller: _confirmPasswordController,
                obscureText: _obscureConfirm,
                enabled: !_otpSent,
                decoration: InputDecoration(
                  labelText: 'Confirm New Password',
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                  suffixIcon: IconButton(
                    icon: Icon(_obscureConfirm ? Icons.visibility_off : Icons.visibility),
                    onPressed: () => setState(() => _obscureConfirm = !_obscureConfirm),
                  ),
                ),
                validator: (value) {
                  if (value != _newPasswordController.text) {
                    return 'Passwords do not match.';
                  }
                  return null;
                },
              ),

              if (_otpSent) ...[
                const SizedBox(height: 14),
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                  decoration: BoxDecoration(
                    color: _otpExpired ? const Color(0xFFFFF1F2) : const Color(0xFFF8FAFC),
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: _otpExpired ? const Color(0xFFFECACA) : const Color(0xFFE2E8F0)),
                  ),
                  child: Row(children: [
                    Icon(_otpExpired ? Icons.timer_off_outlined : Icons.timer_outlined, color: _otpExpired ? const Color(0xFFB42336) : const Color(0xFF64748B), size: 18),
                    const SizedBox(width: 8),
                    Text(_otpExpired ? 'Code expired — resend a new code.' : 'Code expires in $_otpTimeRemaining', style: TextStyle(color: _otpExpired ? const Color(0xFFB42336) : const Color(0xFF475569), fontWeight: FontWeight.w700, fontSize: 13)),
                  ]),
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: _otpController,
                  keyboardType: TextInputType.number,
                  enabled: !_otpExpired,
                  maxLength: 6,
                  decoration: InputDecoration(
                    labelText: 'Verification Code',
                    counterText: '',
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                ),
              ],

              if (_errorText != null) ...[
                const SizedBox(height: 8),
                Text(
                  _errorText!,
                  style: const TextStyle(color: Color(0xFFB71C1C), fontSize: 13),
                ),
              ],

              const SizedBox(height: 20),

              SizedBox(
                width: double.infinity,
                child: ElevatedButton(
                  onPressed: _isSendingOtp || _isVerifying || _otpExpired
                      ? null
                      : (_otpSent ? _verifyAndChangePassword : _sendOtp),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFFB71C1C),
                    foregroundColor: Colors.white,
                    padding: const EdgeInsets.symmetric(vertical: 14),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                  ),
                  child: (_isSendingOtp || _isVerifying)
                      ? const SizedBox(
                          width: 20,
                          height: 20,
                          child: CircularProgressIndicator(
                            color: Colors.white,
                            strokeWidth: 2.5,
                          ),
                        )
                      : Text(
                          _otpSent ? 'Verify & Change Password' : 'Send Verification Code',
                          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 15),
                        ),
                ),
              ),

              if (_otpSent) ...[
                const SizedBox(height: 8),
                Center(
                  child: TextButton(
                    onPressed: _isSendingOtp ? null : _sendOtp,
                    child: const Text('Resend Code'),
                  ),
                ),
              ],
            ],
          ),
        ),
      ),
      ),
    );
  }
}

// ─── Delete Account sheet ────────────────────────────────────────────────
// Step 1 explains what gets deleted and emails a code.
// Step 2 asks for the code and the current password, then deletes.
class _DeleteAccountSheet extends StatefulWidget {
  const _DeleteAccountSheet({
    required this.userId,
    required this.email,
    required this.onDeleted,
  });

  final int userId;
  final String email;
  final Future<void> Function() onDeleted;

  @override
  State<_DeleteAccountSheet> createState() => _DeleteAccountSheetState();
}

class _DeleteAccountSheetState extends State<_DeleteAccountSheet> {
  static const _red = Color(0xFFB71C1C);

  final _passwordController = TextEditingController();
  final _otpController = TextEditingController();
  bool _codeSent = false;
  bool _busy = false;
  bool _obscure = true;
  String? _error;

  @override
  void dispose() {
    _passwordController.dispose();
    _otpController.dispose();
    super.dispose();
  }

  Future<void> _sendCode() async {
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await UserService.sendDeleteAccountOtp(userId: widget.userId);
      if (!mounted) return;
      setState(() => _codeSent = true);
    } catch (e) {
      if (mounted) setState(() => _error = e.toString().replaceFirst('Exception: ', ''));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _delete() async {
    if (_passwordController.text.isEmpty || _otpController.text.trim().length != 6) {
      setState(() => _error = 'Enter the 6-digit code and your password.');
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await UserService.deleteAccount(
        userId: widget.userId,
        otp: _otpController.text.trim(),
        password: _passwordController.text,
      );
      if (!mounted) return;
      Navigator.pop(context); // close the sheet
      await widget.onDeleted();
    } catch (e) {
      if (mounted) {
        setState(() {
          _error = e.toString().replaceFirst('Exception: ', '');
          _busy = false;
        });
      }
    }
  }

  Widget _bullet(String text) => Padding(
        padding: const EdgeInsets.only(bottom: 8),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Container(
              width: 6,
              height: 6,
              margin: const EdgeInsets.only(top: 7, right: 10),
              decoration: const BoxDecoration(color: _red, shape: BoxShape.circle),
            ),
            Expanded(child: Text(text, style: const TextStyle(fontSize: 13, height: 1.4, color: Color(0xFF475569)))),
          ],
        ),
      );

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      child: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(20, 12, 20, 20),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Center(
              child: Container(
                width: 40,
                height: 4,
                margin: const EdgeInsets.only(bottom: 16),
                decoration: BoxDecoration(color: Colors.grey.shade300, borderRadius: BorderRadius.circular(4)),
              ),
            ),
            const Row(
              children: [
                Icon(Icons.delete_forever_outlined, color: _red),
                SizedBox(width: 8),
                Text('Delete Account', style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
              ],
            ),
            const SizedBox(height: 14),
            Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: const Color(0xFFFFF1F2),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: const Color(0xFFFECACA)),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text('This cannot be undone.',
                      style: TextStyle(fontWeight: FontWeight.w800, color: _red, fontSize: 14)),
                  const SizedBox(height: 10),
                  _bullet('Your account, ID photos, selfie and profile photo are permanently deleted.'),
                  _bullet('Reports you already sent stay on record for the city, but without your name or contact number.'),
                  _bullet('You can register again later with the same email.'),
                ],
              ),
            ),
            const SizedBox(height: 16),
            if (_codeSent) ...[
              Text('Enter the code sent to ${widget.email} and your current password.',
                  style: const TextStyle(fontSize: 13, color: Colors.grey)),
              const SizedBox(height: 12),
              TextField(
                controller: _otpController,
                keyboardType: TextInputType.number,
                maxLength: 6,
                decoration: InputDecoration(
                  labelText: 'Verification Code',
                  counterText: '',
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                ),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _passwordController,
                obscureText: _obscure,
                decoration: InputDecoration(
                  labelText: 'Current Password',
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                  suffixIcon: IconButton(
                    icon: Icon(_obscure ? Icons.visibility_off : Icons.visibility),
                    onPressed: () => setState(() => _obscure = !_obscure),
                  ),
                ),
              ),
            ] else
              Text('To confirm, we will send a verification code to ${widget.email}.',
                  style: const TextStyle(fontSize: 13, color: Colors.grey)),
            if (_error != null) ...[
              const SizedBox(height: 10),
              Text(_error!, style: const TextStyle(color: _red, fontSize: 13)),
            ],
            const SizedBox(height: 18),
            SizedBox(
              width: double.infinity,
              child: ElevatedButton(
                onPressed: _busy ? null : (_codeSent ? _delete : _sendCode),
                style: ElevatedButton.styleFrom(
                  backgroundColor: _red,
                  foregroundColor: Colors.white,
                  padding: const EdgeInsets.symmetric(vertical: 14),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                ),
                child: _busy
                    ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2.5))
                    : Text(_codeSent ? 'Permanently Delete My Account' : 'Send Verification Code',
                        style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 15)),
              ),
            ),
            Center(
              child: TextButton(
                onPressed: _busy ? null : (_codeSent ? _sendCode : () => Navigator.pop(context)),
                child: Text(_codeSent ? 'Resend Code' : 'Cancel'),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
