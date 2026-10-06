import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:geolocator/geolocator.dart';
import 'package:geocoding/geocoding.dart';
import 'report_incident_page.dart';
import 'my_reports_page.dart';
import 'report_detail_page.dart';
import 'profile_page.dart';
import 'notifications_page.dart';
import '../services/incident_report_service.dart';
import 'widgets/app_ui.dart';
import 'services/live_sync_service.dart';
import '../services/notification_service.dart';

class HomePage extends StatefulWidget {
  final int currentUserId;
  final String currentUserName;
  final String currentUserUsername;
  final String currentUserEmail;
  final String currentUserPhone;
  final String currentUserBarangay;
  final String currentAccountStatus;
  final String? currentProfilePhotoUrl;

  const HomePage({
    super.key,
    this.currentUserId = 0,
    this.currentUserName = '',
    this.currentUserUsername = '',
    this.currentUserEmail = '',
    this.currentUserPhone = '',
    this.currentUserBarangay = '',
    this.currentAccountStatus = '',
    this.currentProfilePhotoUrl,
  });

  @override
  State<HomePage> createState() => _HomePageState();
}

// Tracks why we're (not) showing a live location, so the UI can render the
// right message/action for each case instead of just failing silently.
enum _LocationStatus {
  loading,
  granted,
  serviceDisabled,
  permissionDenied,
  permissionDeniedForever,
  error,
}

class _HomePageState extends State<HomePage> {
  // --- State ---
  bool _isLoadingReports = false;

  late String? _profilePhotoUrl;

  // All of the resident's reports, newest first; the card shows the first
  // three that match the filters.
  List<Map<String, dynamic>> _allMyReports = [];
  String _selectedType = 'All Types';
  String _selectedStatus = 'All Statuses';
  int _unreadCount = 0;

  static const Map<String, String> _statusFilters = {
    'All Statuses': '',
    'Pending': 'pending',
    'Reviewing': 'reviewing',
    'Resolved': 'resolved',
    'Dismissed': 'dismissed',
  };

  List<Map<String, dynamic>> get _filteredReports => _allMyReports.where((r) {
        final typeOk = _selectedType == 'All Types' ||
            _reportField(r, ['category', 'type'], 'Incident') == _selectedType;
        final status = _statusFilters[_selectedStatus] ?? '';
        final statusOk = status.isEmpty || _reportField(r, ['status'], 'pending').toLowerCase() == status;
        return typeOk && statusOk;
      }).toList();

  List<Map<String, dynamic>> get _myReports => _filteredReports.take(3).toList();

  List<String> get _typeOptions {
    final types = _allMyReports
        .map((r) => _reportField(r, ['category', 'type'], 'Incident'))
        .toSet()
        .toList()
      ..sort();
    return ['All Types', ...types];
  }

  // --- Live location state ---
  _LocationStatus _locationStatus = _LocationStatus.loading;
  String? _resolvedAddress; // human-readable address from reverse geocoding
  Position? _currentPosition;
  bool _hasPromptedLocation = false; // ensures the popup only shows once per session

  // --- Emergency categories config ---
  final List<Map<String, dynamic>> _categories = [
    {'label': 'Fire', 'icon': Icons.local_fire_department, 'color': Color(0xFFE53935), 'incidentLabel': 'Fire'},
    {'label': 'Accident', 'icon': Icons.car_crash, 'color': Color(0xFFF9A825), 'incidentLabel': 'Accident'},
    {'label': 'Medical', 'icon': Icons.favorite, 'color': Color(0xFFE91E8C), 'incidentLabel': 'Medical Emergency'},
    {'label': 'Crime', 'icon': Icons.remove_moderator, 'color': Color(0xFF7B1FA2), 'incidentLabel': 'Crime / Theft'},
    {'label': 'Traffic', 'icon': Icons.traffic, 'color': Color(0xFFE64A19), 'incidentLabel': 'Traffic Obstruction'},
    {'label': 'Disaster', 'icon': Icons.thunderstorm, 'color': Color(0xFF1976D2), 'incidentLabel': 'Natural Disaster'},
  ];

  // --- Barangay text fallback (used only while we don't yet have a GPS fix) ---
  String _formatBarangay(String barangay) {
    final trimmed = barangay.trim();
    if (trimmed.isEmpty) return 'Location not set';
    final display = trimmed.toLowerCase().startsWith('barangay')
        ? trimmed
        : 'Barangay $trimmed';
    return '$display, Lipa City';
  }

  String _reportField(Map<String, dynamic> report, List<String> keys, [String fallback = '—']) {
    for (final k in keys) {
      final v = report[k];
      if (v != null && v.toString().trim().isNotEmpty) return v.toString();
    }
    return fallback;
  }

  String _timeAgo(String rawDate) {
    if (rawDate.isEmpty) return '';
    final dt = DateTime.tryParse(rawDate)?.toLocal();
    if (dt == null) return rawDate;
    final diff = DateTime.now().difference(dt);
    if (diff.inMinutes < 1) return 'Just now';
    if (diff.inMinutes < 60) return '${diff.inMinutes} min${diff.inMinutes == 1 ? '' : 's'} ago';
    if (diff.inHours < 24) return '${diff.inHours} hour${diff.inHours == 1 ? '' : 's'} ago';
    if (diff.inDays < 7) return '${diff.inDays} day${diff.inDays == 1 ? '' : 's'} ago';
    return '${dt.month}/${dt.day}/${dt.year}';
  }

  DateTime _reportDate(Map<String, dynamic> report) {
    final raw = _reportField(report, ['created_at', 'submitted_at'], '');
    return DateTime.tryParse(raw) ?? DateTime.fromMillisecondsSinceEpoch(0);
  }

  // --- Fetch reports from API ---
  // [silent] is for live updates: no spinner, no error SnackBar.
  Future<void> _fetchReports({bool silent = false}) async {
    if (!silent) setState(() => _isLoadingReports = true);
    try {
      final reports = await IncidentReportService.fetchMyReports(
        userId: widget.currentUserId,
      );
      reports.sort((a, b) => _reportDate(b).compareTo(_reportDate(a)));
      if (mounted) {
        setState(() => _allMyReports = reports);
      }
    } catch (e) {
      if (mounted && !silent) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Failed to load reports: $e')),
        );
      }
    } finally {
      if (mounted) setState(() => _isLoadingReports = false);
    }
  }

  Future<void> _pollNotifications() async {
    try {
      final data = await NotificationService.fetchNotifications(
        widget.currentUserBarangay,
        userId: widget.currentUserId,
      );
      if (!mounted) return;
      setState(() => _unreadCount = data['unread_count'] as int? ?? 0);
    } catch (_) {
      // Keep the resident home screen quiet during brief network failures.
    }
  }

  void _onReportsChanged() => _fetchReports(silent: true);

  Future<void> _openNotificationsPage() async {
    await Navigator.push(
      context,
      MaterialPageRoute(
        builder: (_) => NotificationsPage(
          barangay: widget.currentUserBarangay,
          userId: widget.currentUserId,
        ),
      ),
    );
    _pollNotifications();
    _fetchReports();
  }

  // Pull-to-refresh: re-checks location and reloads the report previews
  // together so a single swipe-down refreshes everything on the page.
  Future<void> _handleRefresh() async {
    await Future.wait([
      _fetchReports(),
      _initLocation(),
      _pollNotifications(),
    ]);
  }

  // ─── Live location ─────────────────────────────────────────────────────
  // Full permission dance: checks the OS location toggle first, then the
  // app-level permission, requesting it if it hasn't been decided yet.
  // Every branch ends in a distinct _LocationStatus so the card can show
  // exactly what's going on instead of a generic failure.
  Future<void> _initLocation() async {
    setState(() => _locationStatus = _LocationStatus.loading);

    final serviceEnabled = await Geolocator.isLocationServiceEnabled();
    if (!serviceEnabled) {
      if (mounted) setState(() => _locationStatus = _LocationStatus.serviceDisabled);
      return;
    }

    LocationPermission permission = await Geolocator.checkPermission();
    if (permission == LocationPermission.denied) {
      permission = await Geolocator.requestPermission();
    }

    if (permission == LocationPermission.denied) {
      if (mounted) setState(() => _locationStatus = _LocationStatus.permissionDenied);
      return;
    }

    if (permission == LocationPermission.deniedForever) {
      if (mounted) setState(() => _locationStatus = _LocationStatus.permissionDeniedForever);
      return;
    }

    // whileInUse or always — we're good to fetch a fix.
    try {
      final position = await Geolocator.getCurrentPosition(
        desiredAccuracy: LocationAccuracy.high,
      );

      String? address;
      try {
        final placemarks = await placemarkFromCoordinates(
          position.latitude,
          position.longitude,
        );
        if (placemarks.isNotEmpty) {
          final p = placemarks.first;
          // Prefer subLocality (barangay-level) then locality (city).
          final parts = [
            if ((p.subLocality ?? '').isNotEmpty) p.subLocality,
            if ((p.locality ?? '').isNotEmpty) p.locality,
          ];
          if (parts.isNotEmpty) address = parts.join(', ');
        }
      } catch (_) {
        // Reverse geocoding failed (e.g. offline) — we still have raw
        // coordinates, so fall back to those rather than losing the fix.
      }

      if (!mounted) return;
      setState(() {
        _currentPosition = position;
        _resolvedAddress = address ??
            '${position.latitude.toStringAsFixed(5)}, ${position.longitude.toStringAsFixed(5)}';
        _locationStatus = _LocationStatus.granted;
      });
    } catch (e) {
      if (mounted) setState(() => _locationStatus = _LocationStatus.error);
    }
  }

  @override
  void initState() {
    super.initState();
    _profilePhotoUrl = widget.currentProfilePhotoUrl;
    _fetchReports();
    _pollNotifications();
    LiveSyncService.instance.reports.addListener(_onReportsChanged);
    LiveSyncService.instance.notifications.addListener(_pollNotifications);
    LiveSyncService.instance.start(widget.currentUserId);
    _initLocation().then((_) {
      if (mounted) _maybeShowLocationPrompt();
    });
  }

  @override
  void dispose() {
    LiveSyncService.instance.reports.removeListener(_onReportsChanged);
    LiveSyncService.instance.notifications.removeListener(_pollNotifications);
    LiveSyncService.instance.stop();
    super.dispose();
  }

  // Shows the one-time popup only if location isn't granted, and only once
  // per HomePage lifetime — the inline card keeps handling it after that.
  void _maybeShowLocationPrompt() {
    if (_hasPromptedLocation) return;
    if (_locationStatus == _LocationStatus.granted) return;
    _hasPromptedLocation = true;
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) _showLocationPromptDialog();
    });
  }

  Future<void> _showLocationPromptDialog() async {
    late String title;
    late String message;
    late String actionLabel;
    late Future<void> Function(BuildContext dialogContext) onAction;

    switch (_locationStatus) {
      case _LocationStatus.serviceDisabled:
        title = 'Turn On Location';
        message =
            'Please turn on location services so we can auto-fill your barangay and pinpoint your location when reporting an incident.';
        actionLabel = 'Turn On';
        onAction = (dialogContext) async {
          Navigator.pop(dialogContext);
          await Geolocator.openLocationSettings();
          _initLocation();
        };
        break;

      case _LocationStatus.permissionDenied:
        title = 'Allow Location Access';
        message =
            'Please allow location access so we can auto-fill your barangay for faster, more accurate emergency reports.';
        actionLabel = 'Allow Access';
        onAction = (dialogContext) async {
          Navigator.pop(dialogContext);
          _initLocation();
        };
        break;

      case _LocationStatus.permissionDeniedForever:
        title = 'Location Access Blocked';
        message =
            'You previously denied location access. You can enable it anytime in Settings.';
        actionLabel = 'Open Settings';
        onAction = (dialogContext) async {
          Navigator.pop(dialogContext);
          await Geolocator.openAppSettings();
        };
        break;

      case _LocationStatus.error:
        title = 'Location Unavailable';
        message =
            'We couldn\'t get a location fix right now. You can still use the app — we\'ll use your saved barangay instead.';
        actionLabel = 'Retry';
        onAction = (dialogContext) async {
          Navigator.pop(dialogContext);
          _initLocation();
        };
        break;

      case _LocationStatus.loading:
      case _LocationStatus.granted:
        return; // nothing to prompt
    }

    await showDialog<void>(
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
              decoration: const BoxDecoration(color: Color(0xFFFFE9EC), shape: BoxShape.circle),
              child: const Icon(Icons.location_on_outlined, color: Color(0xFFB42336), size: 30),
            ),
            const SizedBox(height: 18),
            Text(title, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800, color: Color(0xFF1F2937))),
            const SizedBox(height: 8),
            Text(message, textAlign: TextAlign.center, style: const TextStyle(color: Color(0xFF64748B), height: 1.4)),
            const SizedBox(height: 24),
            SizedBox(
              width: double.infinity,
              height: 48,
              child: FilledButton(
                onPressed: () => onAction(dialogContext),
                style: FilledButton.styleFrom(
                  backgroundColor: const Color(0xFFB42336),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                ),
                child: Text(actionLabel, style: const TextStyle(fontWeight: FontWeight.w700)),
              ),
            ),
            const SizedBox(height: 8),
            TextButton(
              onPressed: () => Navigator.pop(dialogContext),
              child: const Text('Not now'),
            ),
          ]),
        ),
      ),
    );
  }

  Future<bool> _confirmExit() async {
    final shouldExit = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => Dialog(
        insetPadding: const EdgeInsets.symmetric(horizontal: 28),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(28)),
        child: Padding(
          padding: const EdgeInsets.fromLTRB(24, 24, 24, 20),
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            Container(width: 56, height: 56, decoration: const BoxDecoration(color: Color(0xFFFFE9EC), shape: BoxShape.circle), child: const Icon(Icons.exit_to_app_rounded, color: Color(0xFFB42336), size: 30)),
            const SizedBox(height: 18),
            const Text('Exit ResQ-Lipa?', style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800, color: Color(0xFF1F2937))),
            const SizedBox(height: 8),
            const Text('Are you sure you want to exit the app?', textAlign: TextAlign.center, style: TextStyle(color: Color(0xFF64748B), height: 1.4)),
            const SizedBox(height: 24),
            SizedBox(width: double.infinity, height: 48, child: FilledButton(onPressed: () => Navigator.pop(dialogContext, true), style: FilledButton.styleFrom(backgroundColor: const Color(0xFFB42336), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14))), child: const Text('Exit app', style: TextStyle(fontWeight: FontWeight.w700)))),
            const SizedBox(height: 8),
            TextButton(onPressed: () => Navigator.pop(dialogContext, false), child: const Text('Stay on home page')),
          ]),
        ),
      ),
    );
    return shouldExit ?? false;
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
      // ignore: deprecated_member_use
      child: WillPopScope(
        onWillPop: _confirmExit,
        child: Scaffold(
          backgroundColor: const Color(0xFFF2F2F2),
          body: Column(
            children: [
              _buildHeader(),
              Expanded(
                child: SafeArea(
                  top: false,
                  child: RefreshIndicator(
                    color: const Color(0xFFB42336),
                    onRefresh: _handleRefresh,
                    child: SingleChildScrollView(
                      physics: const AlwaysScrollableScrollPhysics(),
                      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          _buildInfoCards(),
                          const SizedBox(height: 16),
                          _buildEmergencyCategories(),
                          const SizedBox(height: 20),
                          _buildMyReports(),
                          const SizedBox(height: 20),
                        ],
                      ),
                    ),
                  ),
                ),
              ),
              _buildBottomBar(),
            ],
          ),
        ),
      ),
    );
  }

  // ─── Header ────────────────────────────────────────────────────────────────
  Widget _buildHeader() {
    return Container(
      decoration: const BoxDecoration(gradient: LinearGradient(colors: [Color(0xFF7F1024), Color(0xFFB42336)])),
      padding: EdgeInsets.fromLTRB(16, MediaQuery.of(context).padding.top + 12, 16, 12),
      child: Row(
        children: [
          Container(width: 40, height: 40, padding: const EdgeInsets.all(2), decoration: const BoxDecoration(color: Color(0x33FFFFFF), shape: BoxShape.circle), child: ClipOval(child: Image.asset('assets/images/LC_logo.jpg', fit: BoxFit.cover))),
          const SizedBox(width: 8),
          const Column(crossAxisAlignment: CrossAxisAlignment.start, children: [Text('ResQ-Lipa', style: TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800)), Text('Resident portal', style: TextStyle(color: Color(0xFFEFCAD0), fontSize: 11))]),
          const Spacer(),

          IconButton(
            onPressed: _openNotificationsPage,
            icon: Stack(
              clipBehavior: Clip.none,
              children: [
                const Icon(Icons.notifications_outlined, color: Colors.white, size: 26),
                if (_unreadCount > 0)
                  Positioned(
                    top: -4,
                    right: -6,
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 1),
                      constraints: const BoxConstraints(minWidth: 16, minHeight: 16),
                      decoration: const BoxDecoration(
                        color: Colors.orange,
                        shape: BoxShape.circle,
                      ),
                      child: Center(
                        child: Text(
                          _unreadCount > 99 ? '99+' : '$_unreadCount',
                          textAlign: TextAlign.center,
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 9,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                      ),
                    ),
                  ),
              ],
            ),
          ),
          IconButton(
            onPressed: () {
              Navigator.push(
                context,
                MaterialPageRoute(
                  builder: (context) => ProfilePage(
                    userId:            widget.currentUserId,
                    fullName:          widget.currentUserName,
                    username:          widget.currentUserUsername,
                    email:             widget.currentUserEmail,
                    phoneNumber:       widget.currentUserPhone,
                    barangay:          widget.currentUserBarangay,
                    accountStatus:     widget.currentAccountStatus,
                    profilePhotoUrl:   _profilePhotoUrl,
                    onPhotoUpdated: (newUrl) {
                      setState(() => _profilePhotoUrl = newUrl);
                    },
                  ),
                ),
              );
            },
            icon: const Icon(Icons.person_outline, color: Colors.white, size: 26),
          ),
        ],
      ),
    );
  }

  // ─── Info Cards ────────────────────────────────────────────────────────────
  Widget _buildInfoCards() {
    return Column(
      children: [
        _buildLocationCard(),
      ],
    );
  }

  // Renders a different message/action for each _LocationStatus so the
  // person always understands why (or whether) their live location is
  // showing, instead of it just quietly falling back to profile data.
  Widget _buildLocationCard() {
    switch (_locationStatus) {
      case _LocationStatus.loading:
        return _locationStatusCard(
          icon: Icons.location_searching,
          title: 'Current Location',
          message: 'Detecting your location…',
          showSpinner: true,
        );

      case _LocationStatus.granted:
        return _infoCard(
          icon: Icons.location_on,
          label: 'Current Location',
          value: _resolvedAddress ?? _formatBarangay(widget.currentUserBarangay),
          trailing: IconButton(
            onPressed: _initLocation,
            icon: const Icon(Icons.refresh, color: Colors.white70, size: 18),
            tooltip: 'Refresh location',
            padding: EdgeInsets.zero,
            constraints: const BoxConstraints(),
          ),
        );

      case _LocationStatus.serviceDisabled:
        return _locationStatusCard(
          icon: Icons.location_off,
          title: 'Location Services Off',
          message: 'Turn on location services so we can auto-fill your barangay and pinpoint your location when reporting an incident.',
          actionLabel: 'Turn On',
          onAction: () async {
            await Geolocator.openLocationSettings();
            _initLocation();
          },
        );

      case _LocationStatus.permissionDenied:
        return _locationStatusCard(
          icon: Icons.location_off,
          title: 'Location Access Needed',
          message:
              'SIGABA uses your location to auto-fill your barangay for faster, more accurate emergency reports.',
          actionLabel: 'Allow Access',
          onAction: _initLocation,
        );

      case _LocationStatus.permissionDeniedForever:
        return _locationStatusCard(
          icon: Icons.location_off,
          title: 'Location Access Blocked',
          message:
              'You previously denied location access. Enable it in Settings to show your real-time location.',
          actionLabel: 'Open Settings',
          onAction: () async {
            await Geolocator.openAppSettings();
          },
        );

      case _LocationStatus.error:
        return _locationStatusCard(
          icon: Icons.error_outline,
          title: 'Location Unavailable',
          message: 'We couldn\'t get a location fix. Showing your saved barangay instead.',
          actionLabel: 'Retry',
          onAction: _initLocation,
          fallbackValue: _formatBarangay(widget.currentUserBarangay),
        );
    }
  }

  // Shared layout for the non-"granted" location states: an explanatory
  // message plus an optional action button (enable/retry/open settings).
  Widget _locationStatusCard({
    required IconData icon,
    required String title,
    required String message,
    bool showSpinner = false,
    String? actionLabel,
    VoidCallback? onAction,
    String? fallbackValue,
  }) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: [const Color(0xFFB71C1C).withOpacity(0.92), const Color(0xFF7F1024).withOpacity(0.92)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(16),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFFB71C1C).withOpacity(0.2),
            blurRadius: 10,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, color: Colors.white70, size: 18),
          const SizedBox(width: 8),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(title,
                    style: const TextStyle(
                        color: Colors.white70, fontSize: 11, fontWeight: FontWeight.w500)),
                const SizedBox(height: 2),
                if (showSpinner)
                  const Padding(
                    padding: EdgeInsets.only(top: 4),
                    child: SizedBox(
                      width: 14,
                      height: 14,
                      child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                    ),
                  )
                else ...[
                  Text(
                    fallbackValue ?? message,
                    style: const TextStyle(color: Colors.white, fontSize: 13),
                  ),
                  if (fallbackValue != null)
                    Padding(
                      padding: const EdgeInsets.only(top: 2),
                      child: Text(message,
                          style: const TextStyle(color: Colors.white70, fontSize: 11)),
                    ),
                ],
                if (actionLabel != null && onAction != null) ...[
                  const SizedBox(height: 8),
                  GestureDetector(
                    onTap: onAction,
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(20),
                      ),
                      child: Text(
                        actionLabel,
                        style: const TextStyle(
                            color: Color(0xFFB71C1C), fontSize: 12, fontWeight: FontWeight.bold),
                      ),
                    ),
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _infoCard({
    required IconData icon,
    required String label,
    required String value,
    Widget? trailing,
  }) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: [const Color(0xFFB71C1C).withOpacity(0.92), const Color(0xFF7F1024).withOpacity(0.92)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(16),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFFB71C1C).withOpacity(0.2),
            blurRadius: 10,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Row(
        children: [
          Icon(icon, color: Colors.white70, size: 18),
          const SizedBox(width: 8),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(label,
                    style: const TextStyle(
                        color: Colors.white70, fontSize: 11, fontWeight: FontWeight.w500)),
                const SizedBox(height: 2),
                Text(value,
                    style: const TextStyle(
                        color: Colors.white, fontSize: 14, fontWeight: FontWeight.bold)),
              ],
            ),
          ),
          if (trailing != null) trailing,
        ],
      ),
    );
  }
  
  // ─── Emergency Categories ──────────────────────────────────────────────────
  Widget _buildEmergencyCategories() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.05),
            blurRadius: 16,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text('Emergency Categories',
              style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold, color: Color(0xFF1A2B4A))),
          const SizedBox(height: 16),
          Wrap(
            spacing: 8,
            runSpacing: 16,
            children: _categories.map((cat) {
              final itemWidth = ((MediaQuery.of(context).size.width - 80) / 3)
                  .clamp(1.0, double.infinity)
                  .toDouble();
              return SizedBox(
                width: itemWidth,
                child: InkWell(
                onTap: () {
                  Navigator.push(
                    context,
                    MaterialPageRoute(
                      builder: (context) => ReportIncidentPage(
                        preSelectedCategory: cat['incidentLabel'] as String,
                        currentUserId:       widget.currentUserId,
                        currentUserName:     widget.currentUserName,
                        currentUserPhone:    widget.currentUserPhone,
                        currentLatitude:     _currentPosition?.latitude,
                        currentLongitude:    _currentPosition?.longitude,
                      ),
                    ),
                  ).then((_) => _fetchReports());
                },
                  borderRadius: BorderRadius.circular(12),
                  child: Padding(
                    padding: const EdgeInsets.symmetric(vertical: 8),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Container(
                          width: 56,
                          height: 56,
                          decoration: BoxDecoration(
                            color: (cat['color'] as Color).withOpacity(0.15),
                            shape: BoxShape.circle,
                          ),
                          child: Icon(cat['icon'] as IconData,
                              color: cat['color'] as Color, size: 26),
                        ),
                        const SizedBox(height: 6),
                        Text(
                          cat['label'] as String,
                          style: const TextStyle(fontSize: 12, color: Color(0xFF333333)),
                          textAlign: TextAlign.center,
                        ),
                      ],
                    ),
                  ),
                ),
              );
            }).toList(),
          ),
        ],
      ),
    );
  }

  // ─── My Reports ───────────────────────────────────────────────────────────
  Widget _buildMyReports() {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.05),
            blurRadius: 16,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text('My Recent Reports',
                  style: TextStyle(
                      fontSize: 15, fontWeight: FontWeight.bold, color: Color(0xFF1A2B4A))),
              GestureDetector(
                onTap: () {
                  Navigator.push(
                    context,
                    MaterialPageRoute(builder: (context) => MyReportsPage(userId: widget.currentUserId)),
                  ).then((_) => _fetchReports());
                },
                child: const Text('View All',
                    style: TextStyle(
                        fontSize: 13, color: Color(0xFFB71C1C), fontWeight: FontWeight.w500)),
              ),
            ],
          ),
          const SizedBox(height: 12),
          if (_allMyReports.isNotEmpty) ...[
            Row(
              children: [
                Expanded(
                  child: FilterDropdown(
                    value: _selectedType,
                    items: _typeOptions,
                    onChanged: (val) => setState(() => _selectedType = val!),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: FilterDropdown(
                    value: _selectedStatus,
                    items: _statusFilters.keys.toList(),
                    onChanged: (val) => setState(() => _selectedStatus = val!),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 8),
            Row(
              children: [
                Expanded(
                  child: Text(
                    'Showing ${_myReports.length} of ${_filteredReports.length} matching reports',
                    style: const TextStyle(fontSize: 12, color: kMuted),
                  ),
                ),
                if (_selectedType != 'All Types' || _selectedStatus != 'All Statuses')
                  GestureDetector(
                    onTap: () => setState(() {
                      _selectedType = 'All Types';
                      _selectedStatus = 'All Statuses';
                    }),
                    child: const Text('Clear filters',
                        style: TextStyle(fontSize: 12, color: Color(0xFFB71C1C), fontWeight: FontWeight.w600)),
                  ),
              ],
            ),
            const SizedBox(height: 4),
          ],
          if (_isLoadingReports)
            const Center(
              child: Padding(
                padding: EdgeInsets.symmetric(vertical: 20),
                child: CircularProgressIndicator(color: Color(0xFFB71C1C)),
              ),
            )
          else if (_myReports.isEmpty)
            Center(
              child: Padding(
                padding: const EdgeInsets.symmetric(vertical: 20),
                child: Text(_allMyReports.isEmpty ? 'No reports yet.' : 'No reports match these filters.',
                    style: const TextStyle(color: Colors.grey)),
              ),
            )
          else
            ListView.separated(
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              itemCount: _myReports.length,
              separatorBuilder: (_, __) => const Divider(height: 1),
              itemBuilder: (context, index) {
                final report = _myReports[index];

                final code      = _reportField(report, ['reference_number', 'report_code', 'code', 'id']);
                final type      = _reportField(report, ['category', 'type'], 'Incident');
                final location  = _reportField(report, ['barangay', 'manual_location', 'location_name'], 'Location unavailable');
                final timeText  = _timeAgo(_reportField(report, ['created_at', 'submitted_at'], ''));

                return ReportRow(
                  type: type,
                  status: _reportField(report, ['status'], 'pending'),
                  code: code,
                  location: location,
                  footer: timeText,
                  onTap: () {
                    Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (context) => ReportDetailPage(report: report),
                      ),
                    );
                  },
                );
              },
            ),
        ],
      ),
    );
  }

  // ─── Bottom Bar — now holds the Report Emergency button ───────────────────
  Widget _buildBottomBar() {
    return Container(
      height: 78,
      decoration: const BoxDecoration(color: Colors.white, border: Border(top: BorderSide(color: Color(0xFFE2E8F0)))),
      child: Row(mainAxisAlignment: MainAxisAlignment.spaceEvenly, children: [
        IconButton(tooltip: 'My Reports', icon: const Icon(Icons.description_outlined, color: Color(0xFF64748B)), onPressed: _openMyReports),
        Transform.translate(offset: const Offset(0, -20), child: Material(color: const Color(0xFFB42336), elevation: 6, shape: const CircleBorder(), child: IconButton(tooltip: 'Report Emergency', iconSize: 30, padding: const EdgeInsets.all(18), icon: const Icon(Icons.add_alert_rounded, color: Colors.white), onPressed: _openEmergencyReport))),
        IconButton(
          tooltip: 'Hotlines',
          icon: const Icon(Icons.phone_in_talk_outlined, color: Color(0xFF64748B)),
          onPressed: () {
            Navigator.push(
              context,
              MaterialPageRoute(
                builder: (context) => ProfilePage(
                  userId:            widget.currentUserId,
                  fullName:          widget.currentUserName,
                  username:          widget.currentUserUsername,
                  email:             widget.currentUserEmail,
                  phoneNumber:       widget.currentUserPhone,
                  barangay:          widget.currentUserBarangay,
                  accountStatus:     widget.currentAccountStatus,
                  profilePhotoUrl:   _profilePhotoUrl,
                  scrollToHotlines:  true,
                  onPhotoUpdated: (newUrl) {
                    setState(() => _profilePhotoUrl = newUrl);
                  },
                ),
              ),
            );
          },
        ),
      ]),
    );
  }

  Future<void> _openMyReports() async {
    await Navigator.push(context, MaterialPageRoute(builder: (_) => MyReportsPage(userId: widget.currentUserId)));
    if (mounted) _fetchReports();
  }

  Future<void> _openEmergencyReport() async {
    await Navigator.push(context, MaterialPageRoute(builder: (_) => ReportIncidentPage(currentUserId: widget.currentUserId, currentUserName: widget.currentUserName, currentUserPhone: widget.currentUserPhone, currentLatitude: _currentPosition?.latitude, currentLongitude: _currentPosition?.longitude)));
    if (mounted) _fetchReports();
  }

}
