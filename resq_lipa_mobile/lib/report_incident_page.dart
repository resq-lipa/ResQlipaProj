import 'dart:io';
import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';
import 'package:geocoding/geocoding.dart';
import 'package:image_picker/image_picker.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:latlong2/latlong.dart';
import 'package:geocoding/geocoding.dart' show locationFromAddress;
import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:url_launcher/url_launcher.dart';

import '../services/incident_report_service.dart';
import 'system_policy_page.dart';

// Lipa City map limits. The box is intentionally a little generous so edge
// barangays remain selectable, but the map cannot wander outside Lipa City.
const double _lipaNorthLat = 14.0200;
const double _lipaSouthLat = 13.8750;
const double _lipaWestLng = 121.0950;
const double _lipaEastLng = 121.2450;
const double _lipaCenterLat = 13.9411;
const double _lipaCenterLng = 121.1631;
final LatLngBounds _lipaBounds = LatLngBounds(
  const LatLng(_lipaSouthLat, _lipaWestLng),
  const LatLng(_lipaNorthLat, _lipaEastLng),
);

bool _isInsideLipa(LatLng pos) =>
    pos.latitude >= _lipaSouthLat &&
    pos.latitude <= _lipaNorthLat &&
    pos.longitude >= _lipaWestLng &&
    pos.longitude <= _lipaEastLng;

class ReportIncidentPage extends StatefulWidget {
  final String? preSelectedCategory;
  // Pass logged-in user info from your auth state
  final int? currentUserId;
  final String? currentUserName;
  final String? currentUserPhone;
  final double? currentLatitude;
  final double? currentLongitude;

  const ReportIncidentPage({
    super.key,
    this.preSelectedCategory,
    this.currentUserId,
    this.currentUserName,
    this.currentUserPhone,
     this.currentLatitude, 
    this.currentLongitude,
  });

  @override
  State<ReportIncidentPage> createState() => _ReportIncidentPageState();
}

class _ReportIncidentPageState extends State<ReportIncidentPage> {
  final _descriptionController     = TextEditingController();
  final _manualLocationController  = TextEditingController();
  final _reporterNameController    = TextEditingController();
  final _reporterContactController = TextEditingController();

  String? _selectedCategory;
  String  _locationMode  = 'GPS';
  bool    _isSubmitting  = false;
  bool    _isFetchingGps = false;
  String? _nextReferenceNumber;

  // GPS result
  double? _gpsLatitude;
  double? _gpsLongitude;
  String  _gpsStatusText   = 'Tap to fetch GPS location';
  String? _gpsPlaceName;   // human-readable reverse-geocoded name

  // Map picker (Manual mode)
  LatLng?          _pickedLatLng;
  String?          _pickedPlaceName;

  // Photos
  final List<File>  _selectedPhotos = [];
  final ImagePicker _imagePicker    = ImagePicker();

  final List<Map<String, dynamic>> _incidentTypes = [
    {'label': 'Fire',                'icon': Icons.local_fire_department, 'color': Color(0xFFE53935)},
    {'label': 'Accident',            'icon': Icons.car_crash,             'color': Color(0xFFF9A825)},
    {'label': 'Medical Emergency',   'icon': Icons.favorite,              'color': Color(0xFFE91E8C)},
    {'label': 'Crime / Theft',       'icon': Icons.remove_moderator,      'color': Color(0xFF7B1FA2)},
    {'label': 'Traffic Obstruction', 'icon': Icons.traffic,               'color': Color(0xFFE64A19)},
    {'label': 'Natural Disaster',    'icon': Icons.thunderstorm,          'color': Color(0xFF1976D2)},
    {'label': 'Flood',               'icon': Icons.water,                 'color': Color(0xFF0288D1)},
    {'label': 'Earthquake',          'icon': Icons.vibration,             'color': Color(0xFF795548)},
    {'label': 'Missing Person',      'icon': Icons.person_search,         'color': Color(0xFF00897B)},
    {'label': 'Power Outage',        'icon': Icons.power_off,             'color': Color(0xFFFB8C00)},
    {'label': 'Hazardous Material',  'icon': Icons.warning_amber,         'color': Color(0xFFD84315)},
    {'label': 'Other',               'icon': Icons.more_horiz,            'color': Color(0xFF546E7A)},
  ];

  // Snapshot of the reporter fields right after pre-filling, so we can
  // tell "the user typed something new" apart from "this was just
  // carried over from their profile" when deciding whether to warn on exit.
  late final String _initialReporterName;
  late final String _initialReporterContact;

  @override
  void initState() {
    super.initState();
    if (widget.preSelectedCategory != null) {
      _selectedCategory = widget.preSelectedCategory;
    }
    // Pre-fill reporter info from logged-in user
    if (widget.currentUserName != null) {
      _reporterNameController.text = widget.currentUserName!;
    }
    if (widget.currentUserPhone != null) {
      _reporterContactController.text = widget.currentUserPhone!;
    }
    _initialReporterName = _reporterNameController.text;
    _initialReporterContact = _reporterContactController.text;
    if (widget.currentLatitude != null && widget.currentLongitude != null) {
      _prefillGpsFromPassedCoordinates(
        widget.currentLatitude!,
        widget.currentLongitude!,
      );
    }
    _loadNextReferenceNumber();
  }

  Future<void> _loadNextReferenceNumber() async {
    try {
      final reference = await IncidentReportService.fetchNextReferenceNumber();
      if (mounted) setState(() => _nextReferenceNumber = reference);
    } catch (e) {
      debugPrint('Failed to load next reference number: $e');
    }
  }

  void _openSystemPolicy() {
    Navigator.push(
      context,
      MaterialPageRoute(builder: (_) => const SystemPolicyPage()),
    );
  }

   Future<void> _prefillGpsFromPassedCoordinates(double lat, double lng) async {
    final point = LatLng(lat, lng);
    if (!_isInsideLipa(point)) {
      setState(() {
        _gpsLatitude = null;
        _gpsLongitude = null;
        _gpsPlaceName = null;
        _gpsStatusText = 'Current location is outside Lipa City.';
      });
      return;
    }

    setState(() {
      _gpsLatitude   = lat;
      _gpsLongitude  = lng;
      _gpsStatusText = 'Resolving address...';
    });

    String placeName;
    try {
      final placemarks = await placemarkFromCoordinates(lat, lng);
      if (placemarks.isNotEmpty) {
        final p = placemarks.first;
        final parts = <String>[];
        if (p.thoroughfare != null && p.thoroughfare!.isNotEmpty) parts.add(p.thoroughfare!);
        if (p.subLocality != null && p.subLocality!.isNotEmpty) parts.add(p.subLocality!);
        if (p.locality != null && p.locality!.isNotEmpty) parts.add(p.locality!);
        if (p.administrativeArea != null &&
            p.administrativeArea!.isNotEmpty &&
            !parts.contains(p.administrativeArea)) {
          parts.add(p.administrativeArea!);
        }
        placeName = parts.isNotEmpty
            ? parts.join(', ')
            : '${lat.toStringAsFixed(5)}, ${lng.toStringAsFixed(5)}';
      } else {
        placeName = '${lat.toStringAsFixed(5)}, ${lng.toStringAsFixed(5)}';
      }
    } catch (_) {
      placeName = '${lat.toStringAsFixed(5)}, ${lng.toStringAsFixed(5)}';
    }

    if (!mounted) return;
    setState(() {
      _gpsPlaceName  = placeName;
      _gpsStatusText = placeName;
    });
  }

  @override
  void dispose() {
    _descriptionController.dispose();
    _manualLocationController.dispose();
    _reporterNameController.dispose();
    _reporterContactController.dispose();
    super.dispose();
  }
  

  // ─── GPS with reverse-geocoding ───────────────────────────────────────────
  Future<void> _fetchGpsLocation() async {
  setState(() {
    _isFetchingGps = true;
    _gpsStatusText = 'Fetching location...';
    _gpsLatitude   = null;
    _gpsLongitude  = null;
  });

  try {
    bool serviceEnabled = await Geolocator.isLocationServiceEnabled();
    if (!serviceEnabled) {
      setState(() => _gpsStatusText = 'Location services are disabled.');
      return;
    }

    LocationPermission permission = await Geolocator.checkPermission();
    if (permission == LocationPermission.denied) {
      permission = await Geolocator.requestPermission();
      if (permission == LocationPermission.denied) {
        setState(() => _gpsStatusText = 'Location permission denied.');
        return;
      }
    }
    if (permission == LocationPermission.deniedForever) {
      setState(() => _gpsStatusText = 'Location permission permanently denied.');
      return;
    }

    final position = await Geolocator.getCurrentPosition(
      desiredAccuracy: LocationAccuracy.high,
    );

    final point = LatLng(position.latitude, position.longitude);
    if (!_isInsideLipa(point)) {
      setState(() {
        _gpsLatitude = null;
        _gpsLongitude = null;
        _gpsPlaceName = null;
        _gpsStatusText = 'Current location is outside Lipa City.';
      });
      _showSnackBar('Reports can only be submitted for locations within Lipa City.');
      return;
    }

    // Set coordinates first so the green panel shows
    setState(() {
      _gpsLatitude  = position.latitude;
      _gpsLongitude = position.longitude;
      _gpsStatusText = 'Resolving address...';
    });

    // Now reverse-geocode
    String placeName = '';
    try {
      final placemarks = await placemarkFromCoordinates(
        position.latitude,
        position.longitude,
      );
      if (placemarks.isNotEmpty) {
        final p = placemarks.first;
        // Build: "Street, Barangay, City" — skip duplicates and nulls
        final parts = <String>[];
        if (p.thoroughfare != null && p.thoroughfare!.isNotEmpty)
          parts.add(p.thoroughfare!);
        if (p.subLocality != null && p.subLocality!.isNotEmpty)
          parts.add(p.subLocality!);
        if (p.locality != null && p.locality!.isNotEmpty)
          parts.add(p.locality!);
        if (p.administrativeArea != null && p.administrativeArea!.isNotEmpty &&
            !parts.contains(p.administrativeArea))
          parts.add(p.administrativeArea!);
        placeName = parts.isNotEmpty
            ? parts.join(', ')
            : '${position.latitude.toStringAsFixed(5)}, ${position.longitude.toStringAsFixed(5)}';
      }
    } catch (e) {
      placeName = '${position.latitude.toStringAsFixed(5)}, ${position.longitude.toStringAsFixed(5)}';
    }

    setState(() {
      _gpsPlaceName  = placeName;
      _gpsStatusText = placeName;
    });
  } catch (e) {
    setState(() {
      _gpsLatitude   = null;
      _gpsLongitude  = null;
      _gpsStatusText = 'Failed to get location: $e';
    });
  } finally {
    if (mounted) setState(() => _isFetchingGps = false);
  }
}

  // ─── Map Picker (Lipa City only) ──────────────────────────────────────────
 Future<void> _openMapPicker() async {
  if (kIsWeb) return; // never opens on web
  final result = await Navigator.push<_PickedLocation>(
    context,
    MaterialPageRoute(
      builder: (_) => _LipaCityMapPicker(  
        initialPosition: _pickedLatLng,
      ),
    ),
  );
  if (result != null) {
    setState(() {
      _pickedLatLng    = result.latLng;
      _pickedPlaceName = result.placeName;
      _manualLocationController.text = result.placeName;
    });
  }
}

  // ─── Photos (JPEG / PNG only) ─────────────────────────────────────────────
  Future<void> _pickPhotos() async {
    if (_selectedPhotos.length >= 5) {
      _showSnackBar('Maximum 5 photos allowed.');
      return;
    }

    final pickedFiles = await _imagePicker.pickMultiImage(imageQuality: 80);
    if (pickedFiles.isEmpty) return;

    final List<File> validFiles   = [];
    final List<String> rejected   = [];

    for (final xfile in pickedFiles) {
      final ext = xfile.path.split('.').last.toLowerCase();
      if (ext == 'jpg' || ext == 'jpeg' || ext == 'png') {
        validFiles.add(File(xfile.path));
      } else {
        rejected.add(xfile.name);
      }
    }

    if (rejected.isNotEmpty) {
      _showFormatError(rejected);
    }

    final remaining = 5 - _selectedPhotos.length;
    final toAdd     = validFiles.take(remaining).toList();
    if (toAdd.isNotEmpty) {
      setState(() => _selectedPhotos.addAll(toAdd));
    }

    if (validFiles.length > remaining) {
      _showSnackBar('Only $remaining more photo(s) could be added (max 5).');
    }
  }

  void _showFormatError(List<String> fileNames) {
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        title: Row(
          children: const [
            Icon(Icons.image_not_supported, color: Color(0xFFB71C1C)),
            SizedBox(width: 8),
            Text('Invalid Photo Format',
                style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
          ],
        ),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'The following file(s) were not added because only JPEG and PNG photos are accepted:',
              style: TextStyle(fontSize: 13),
            ),
            const SizedBox(height: 10),
            ...fileNames.map((name) => Padding(
                  padding: const EdgeInsets.only(bottom: 4),
                  child: Row(
                    children: [
                      const Icon(Icons.close, color: Color(0xFFB71C1C), size: 16),
                      const SizedBox(width: 6),
                      Expanded(
                        child: Text(name,
                            style: const TextStyle(
                                fontSize: 12, color: Color(0xFF333333))),
                      ),
                    ],
                  ),
                )),
            const SizedBox(height: 10),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
              decoration: BoxDecoration(
                color: const Color(0xFFFFEBEE),
                borderRadius: BorderRadius.circular(8),
              ),
              child: const Row(
                children: [
                  Icon(Icons.info_outline, color: Color(0xFFB71C1C), size: 16),
                  SizedBox(width: 6),
                  Expanded(
                    child: Text(
                      'Please convert your photos to JPEG (.jpg) or PNG (.png) format before uploading.',
                      style: TextStyle(
                          fontSize: 12, color: Color(0xFFB71C1C)),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: const Text('Got it',
                style: TextStyle(
                    color: Color(0xFFB71C1C), fontWeight: FontWeight.bold)),
          ),
        ],
      ),
    );
  }

  void _removePhoto(int index) =>
      setState(() => _selectedPhotos.removeAt(index));

  // ─── Submit ───────────────────────────────────────────────────────────────
  Future<void> _handleSubmit() async {
  if (_descriptionController.text.trim().isEmpty) {
    _showSnackBar('Please provide a description.');
    return;
  }
  if (_descriptionController.text.trim().length < 5) {
    _showSnackBar('Please provide a more detailed description.');
    return;
  }
  if (_locationMode == 'GPS' && (_gpsLatitude == null || _gpsLongitude == null)) {
    _showSnackBar('Please fetch your GPS location first.');
    return;
  }
  if (_locationMode == 'GPS' &&
      !_isInsideLipa(LatLng(_gpsLatitude!, _gpsLongitude!))) {
    _showSnackBar('Reports can only be submitted for locations within Lipa City.');
    return;
  }
  if (_locationMode == 'Manual') {
    if (kIsWeb) {
      if (_manualLocationController.text.trim().isEmpty) {
        _showSnackBar('Please type your location.');
        return;
      }
      // Fallback dummy coordinate for web testing to pass backend validation
      _pickedLatLng ??= const LatLng(_lipaCenterLat, _lipaCenterLng);
    } else {
      if (_pickedLatLng == null || _manualLocationController.text.trim().isEmpty) {
        _showSnackBar('Please pick a location on the map.');
        return;
      }
      if (!_isInsideLipa(_pickedLatLng!)) {
        _showSnackBar('Reports can only be submitted for locations within Lipa City.');
        return;
      }
    }
  }
  if (widget.currentUserId == null) {
    _showSnackBar('Could not identify your account. Please log in again.');
    return;
  }

  setState(() => _isSubmitting = true);

  try {
    await IncidentReportService.submitReport(
      userId:          widget.currentUserId!,
      category:        _selectedCategory,
      description:     _descriptionController.text.trim(),
      locationMode:    _locationMode,
      latitude:        _locationMode == 'GPS' ? _gpsLatitude  : _pickedLatLng?.latitude,
      longitude:       _locationMode == 'GPS' ? _gpsLongitude : _pickedLatLng?.longitude,
      // GPS mode resolves its place name into _gpsPlaceName (reverse
      // geocoding), while Manual mode writes directly into the text
      // controller from the map picker — send whichever is actually
      // populated for the active mode instead of always reading the
      // controller (which stays empty the whole time in GPS mode).
      manualLocation:  _locationMode == 'GPS'
          ? _gpsPlaceName
          : _manualLocationController.text.trim(),
      reporterName:    _reporterNameController.text.trim(),
      reporterContact: _reporterContactController.text.trim(),
      photos:          _selectedPhotos,
    );

    if (!mounted) return;
    _showSnackBar('Report submitted successfully!', isError: false);
    Navigator.pop(context);
  } catch (e) {
    if (!mounted) return;
    final msg = e.toString();
    // Show friendly message for false report rejection
    if (msg.contains('does not appear to describe')) {
      _showFalseReportDialog();
    } else {
      _showSnackBar('Failed to submit report: $e');
    }
  } finally {
    if (mounted) setState(() => _isSubmitting = false);
  }
}

void _showFalseReportDialog() {
  showDialog(
    context: context,
    builder: (ctx) => AlertDialog(
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      title: const Row(
        children: [
          Icon(Icons.warning_amber_rounded, color: Color(0xFFF9A825), size: 28),
          SizedBox(width: 8),
          Text('Invalid Report', style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
        ],
      ),
      content: const Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Our system could not detect a valid emergency in your description.',
            style: TextStyle(fontSize: 13),
          ),
          SizedBox(height: 10),
          Text('Please make sure to:', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w600)),
          SizedBox(height: 6),
          Text('• Describe the actual emergency clearly', style: TextStyle(fontSize: 12)),
          Text('• Include what is happening and where', style: TextStyle(fontSize: 12)),
          Text('• Use real incident details, not test messages', style: TextStyle(fontSize: 12)),
          SizedBox(height: 10),
          Text(
            'Submitting false reports is a violation of the system policy.',
            style: TextStyle(fontSize: 11, color: Color(0xFFB71C1C)),
          ),
        ],
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(ctx),
          child: const Text('I Understand',
              style: TextStyle(color: Color(0xFFB71C1C), fontWeight: FontWeight.bold)),
        ),
      ],
    ),
  );
}

  void _showSnackBar(String message, {bool isError = true}) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(message),
        backgroundColor:
            isError ? const Color(0xFFB71C1C) : const Color(0xFF388E3C),
      ),
    );
  }

  // Whether the user has entered anything meaningful since opening this
  // page — used to decide whether leaving needs a confirmation prompt.
  // Category pre-selected from the home page's tap, and GPS pre-filled
  // from the home page's live location, don't count on their own; only
  // an actual change or manual entry does.
  bool get _hasUnsavedInput {
    if (_descriptionController.text.trim().isNotEmpty) return true;
    if (_selectedPhotos.isNotEmpty) return true;
    if (_selectedCategory != widget.preSelectedCategory) return true;
    if (_locationMode == 'GPS' && _gpsLatitude != null && widget.currentLatitude == null) {
      return true; // user tapped "Fetch" themselves, not pre-filled
    }
    if (_locationMode == 'Manual' && (_pickedLatLng != null || _manualLocationController.text.trim().isNotEmpty)) {
      return true;
    }
    if (_reporterNameController.text != _initialReporterName) return true;
    if (_reporterContactController.text != _initialReporterContact) return true;
    return false;
  }

  Future<bool> _confirmDiscard() async {
    if (!_hasUnsavedInput) return true;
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
            const Text('Discard this report?',
                style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800, color: Color(0xFF1F2937))),
            const SizedBox(height: 8),
            const Text(
              'The details you entered will be lost if you leave now.',
              textAlign: TextAlign.center,
              style: TextStyle(color: Color(0xFF64748B), height: 1.4),
            ),
            const SizedBox(height: 24),
            SizedBox(
              width: double.infinity,
              height: 48,
              child: FilledButton(
                onPressed: () => Navigator.pop(dialogContext, true),
                style: FilledButton.styleFrom(
                  backgroundColor: const Color(0xFFB42336),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                ),
                child: const Text('Discard', style: TextStyle(fontWeight: FontWeight.w700)),
              ),
            ),
            const SizedBox(height: 8),
            TextButton(
              onPressed: () => Navigator.pop(dialogContext, false),
              child: const Text('Keep editing'),
            ),
          ]),
        ),
      ),
    );
    return shouldLeave ?? false;
  }

  Future<void> _handleBackPressed() async {
    if (await _confirmDiscard() && mounted) {
      Navigator.pop(context);
    }
  }

  // ─── UI ───────────────────────────────────────────────────────────────────
  @override
  Widget build(BuildContext context) {
    return WillPopScope(
      onWillPop: _confirmDiscard,
      child: Scaffold(
      backgroundColor: const Color(0xFFF2F2F2),
      appBar: AppBar(
        backgroundColor: Colors.transparent,
        flexibleSpace: Container(
          decoration: const BoxDecoration(
            gradient: LinearGradient(
              colors: [Color(0xFF7F1024), Color(0xFFB42336)],
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
            ),
          ),
        ),
        foregroundColor: Colors.white,
        elevation: 0,
        leading: IconButton(
          icon: const Icon(Icons.arrow_back),
          onPressed: _handleBackPressed,
        ),
        title: const Text('Report Incident',
            style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18)),
        actions: [
          IconButton(
            tooltip: 'System Policy',
            onPressed: _openSystemPolicy,
            icon: const Icon(Icons.policy_outlined),
          ),
          IconButton(
            onPressed: () => Navigator.popUntil(context, (route) => route.isFirst),
            icon: const Icon(Icons.home_outlined),
          ),
        ],
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            _buildEmergencyBanner(),
            const SizedBox(height: 16),
            _buildReferenceCard(),
            const SizedBox(height: 16),
            _buildIncidentDetailsCard(),
            const SizedBox(height: 16),
            _buildReporterCard(),
            const SizedBox(height: 24),
            _buildSubmitButton(),
            const SizedBox(height: 12),
            const SizedBox(height: 16),
          ],
        ),
      ),
      ),
    );
  }

  // (Keep all your existing _buildEmergencyBanner, _buildIncidentDetailsCard,
  //  _buildReporterCard, _fieldLabel, _buildCategoryDropdown,
  //  _buildDescriptionField, _buildLocationToggle, _locationButton,
  //  _buildSubmitButton, _buildSimpleTextField widgets unchanged)
  //
  // Only replace _buildGpsPanel, _buildManualLocationField,
  // and _buildPhotoUploader as shown below:

  // Opens the device dialer pre-filled with 911 — same tap-to-call
  // pattern used for the hotline list on the Profile page.
  Future<void> _call911() async {
    final launched = await launchUrl(Uri(scheme: 'tel', path: '911'));
    if (!launched && mounted) {
      _showSnackBar('Could not open the dialer.');
    }
  }

  Widget _buildReferenceCard() {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Row(
        children: [
          const Icon(Icons.confirmation_number_outlined, color: Color(0xFFB71C1C), size: 22),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Next Reference Number',
                  style: TextStyle(fontSize: 12, color: Colors.grey, fontWeight: FontWeight.w600),
                ),
                const SizedBox(height: 2),
                Text(
                  _nextReferenceNumber?.isNotEmpty == true ? _nextReferenceNumber! : 'Loading...',
                  style: const TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w800,
                    color: Color(0xFF1A2B4A),
                  ),
                ),
              ],
            ),
          ),
          TextButton(
            onPressed: _openSystemPolicy,
            child: const Text('Policy'),
          ),
        ],
      ),
    );
  }

  Widget _buildEmergencyBanner() {
    return InkWell(
      onTap: _call911,
      borderRadius: BorderRadius.circular(12),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
        decoration: BoxDecoration(
          color: const Color(0xFFFFEBEE),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: const Color(0xFFEF9A9A)),
        ),
        child: const Row(
          children: [
            Icon(Icons.error_outline, color: Color(0xFFB71C1C), size: 22),
            SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text('Emergency Hotline',
                      style: TextStyle(
                          color: Color(0xFFB71C1C),
                          fontWeight: FontWeight.bold,
                          fontSize: 13)),
                  SizedBox(height: 2),
                  Text('For life-threatening emergencies, tap to call 911 immediately',
                      style: TextStyle(color: Color(0xFFB71C1C), fontSize: 12)),
                ],
              ),
            ),
            Icon(Icons.phone, color: Color(0xFFB71C1C), size: 18),
          ],
        ),
      ),
    );
  }

  Widget _buildIncidentDetailsCard() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
          color: Colors.white, borderRadius: BorderRadius.circular(16)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text('Incident Details',
              style: TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                  color: Color(0xFF1A2B4A))),
          const SizedBox(height: 16),
          _fieldLabel('Category'),
          _buildCategoryDropdown(),
          const SizedBox(height: 16),
          _fieldLabel('Description', required: true),
          _buildDescriptionField(),
          const SizedBox(height: 6),
          const SizedBox(height: 16),
          _fieldLabel('Location', required: true),
          _buildLocationToggle(),
          const SizedBox(height: 10),
          if (_locationMode == 'GPS') _buildGpsPanel() else _buildManualLocationField(),
          const SizedBox(height: 16),
          _fieldLabel('Photos (Optional)'),
          _buildPhotoUploader(),
        ],
      ),
    );
  }

  Widget _buildReporterCard() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
          color: Colors.white, borderRadius: BorderRadius.circular(16)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text('Reporter Info',
              style: TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                  color: Color(0xFF1A2B4A))),
          const SizedBox(height: 16),
          _fieldLabel('Full Name'),
          _buildSimpleTextField(
              controller: _reporterNameController,
              hint: 'Your full name',
              enabled: false),
          const SizedBox(height: 12),
          _fieldLabel('Phone Number'),
          _buildSimpleTextField(
              controller: _reporterContactController,
              hint: 'Your phone number',
              keyboardType: TextInputType.phone,
              enabled: false),
        ],
      ),
    );
  }

  Widget _fieldLabel(String label, {bool required = false}) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: RichText(
        text: TextSpan(
          text: label,
          style: const TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.w600,
              color: Color(0xFF333333)),
          children: required
              ? const [
                  TextSpan(
                      text: ' *',
                      style: TextStyle(color: Color(0xFFB71C1C)))
                ]
              : [],
        ),
      ),
    );
  }

  Widget _buildCategoryDropdown() {
    return Container(
      decoration: BoxDecoration(
        color: const Color(0xFFF5F5F5),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: const Color(0xFFE0E0E0)),
      ),
      child: DropdownButtonHideUnderline(
        child: DropdownButton<String>(
          value: _selectedCategory,
          isExpanded: true,
          hint: const Padding(
            padding: EdgeInsets.only(left: 4),
            child: Text('Select incident type',
                style: TextStyle(color: Colors.grey, fontSize: 14)),
          ),
          icon: const Icon(Icons.keyboard_arrow_down, color: Colors.grey),
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
          borderRadius: BorderRadius.circular(12),
          items: _incidentTypes.map((type) {
            return DropdownMenuItem<String>(
              value: type['label'] as String,
              child: Row(
                children: [
                  Icon(type['icon'] as IconData,
                      color: type['color'] as Color, size: 18),
                  const SizedBox(width: 10),
                  Text(type['label'] as String,
                      style: const TextStyle(fontSize: 14)),
                ],
              ),
            );
          }).toList(),
          onChanged: (value) => setState(() => _selectedCategory = value),
        ),
      ),
    );
  }

  Widget _buildDescriptionField() {
    return TextField(
      controller: _descriptionController,
      maxLines: 5,
      decoration: InputDecoration(
        hintText: 'Describe what happened in detail...',
        hintStyle: const TextStyle(color: Colors.grey, fontSize: 13),
        prefixIcon: const Padding(
          padding: EdgeInsets.only(left: 12, top: 12),
          child: Icon(Icons.description_outlined, color: Colors.grey, size: 18),
        ),
        prefixIconConstraints: const BoxConstraints(minWidth: 0, minHeight: 0),
        filled: true,
        fillColor: const Color(0xFFF5F5F5),
        border: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: const BorderSide(color: Color(0xFFE0E0E0))),
        enabledBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: const BorderSide(color: Color(0xFFE0E0E0))),
        focusedBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide:
                const BorderSide(color: Color(0xFFB71C1C), width: 1.5)),
        contentPadding:
            const EdgeInsets.symmetric(vertical: 14, horizontal: 16),
      ),
    );
  }

  Widget _buildLocationToggle() {
    return Row(
      children: [
        Expanded(child: _locationButton('GPS', Icons.gps_fixed)),
        const SizedBox(width: 10),
        Expanded(child: _locationButton('Manual', Icons.map)),
      ],
    );
  }

  Widget _locationButton(String mode, IconData icon) {
    final isSelected = _locationMode == mode;
    return GestureDetector(
      onTap: () => setState(() => _locationMode = mode),
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 14),
        decoration: BoxDecoration(
          color: isSelected ? const Color(0xFFEEF4FF) : const Color(0xFFF5F5F5),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
            color: isSelected
                ? const Color(0xFF1976D2)
                : const Color(0xFFE0E0E0),
            width: isSelected ? 1.5 : 1,
          ),
        ),
        child: Column(
          children: [
            Icon(icon,
                color: isSelected ? const Color(0xFF1976D2) : Colors.grey,
                size: 22),
            const SizedBox(height: 4),
            Text(
              mode == 'GPS' ? 'Use GPS' : 'Pick on Map',
              style: TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.bold,
                  color: isSelected ? const Color(0xFF1976D2) : Colors.grey),
            ),
          ],
        ),
      ),
    );
  }

  // ── GPS panel: shows place name ───────────────────────────────────────────
  Widget _buildGpsPanel() {
    return GestureDetector(
      onTap: _isFetchingGps ? null : _fetchGpsLocation,
      child: Container(
        width: double.infinity,
        padding: const EdgeInsets.symmetric(vertical: 16, horizontal: 14),
        decoration: BoxDecoration(
          color: _gpsLatitude != null
              ? const Color(0xFFE8F5E9)
              : const Color(0xFFF5F5F5),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
            color: _gpsLatitude != null
                ? const Color(0xFF388E3C)
                : const Color(0xFFBDBDBD),
          ),
        ),
        child: Row(
          children: [
            _isFetchingGps
                ? const SizedBox(
                    width: 20,
                    height: 20,
                    child: CircularProgressIndicator(strokeWidth: 2))
                : Icon(
                    _gpsLatitude != null
                        ? Icons.check_circle
                        : Icons.gps_not_fixed,
                    color: _gpsLatitude != null
                        ? const Color(0xFF388E3C)
                        : Colors.grey,
                    size: 20),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    _gpsStatusText,
                    style: TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w600,
                        color: _gpsLatitude != null
                            ? const Color(0xFF388E3C)
                            : Colors.grey),
                  ),
                  if (_gpsLatitude != null) ...[
                    const SizedBox(height: 2),
                    Text(
                      '${_gpsLatitude!.toStringAsFixed(5)}, ${_gpsLongitude!.toStringAsFixed(5)}',
                      style: const TextStyle(
                          fontSize: 11, color: Colors.grey),
                    ),
                  ],
                ],
              ),
            ),
            if (!_isFetchingGps)
              Text(
                _gpsLatitude != null ? 'Re-fetch' : 'Fetch',
                style: const TextStyle(
                    fontSize: 12,
                    color: Color(0xFF1976D2),
                    fontWeight: FontWeight.bold),
              ),
          ],
        ),
      ),
    );
  }

  // ── Manual: shows picked place name + "Change" button ────────────────────
  Widget _buildManualLocationField() {
  return Column(
    crossAxisAlignment: CrossAxisAlignment.start,
    children: [
      // ── Web fallback: plain text field ──────────────────────────────
      if (kIsWeb) ...[
        TextField(
          controller: _manualLocationController,
          decoration: InputDecoration(
            hintText: 'Enter location (e.g. Brgy. Maraouy, Lipa City)',
            hintStyle: const TextStyle(color: Colors.grey, fontSize: 13),
            prefixIcon: const Icon(Icons.location_on_outlined,
                color: Colors.grey, size: 18),
            filled: true,
            fillColor: const Color(0xFFF5F5F5),
            border: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: const BorderSide(color: Color(0xFFE0E0E0))),
            enabledBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: const BorderSide(color: Color(0xFFE0E0E0))),
            focusedBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide:
                    const BorderSide(color: Color(0xFFB71C1C), width: 1.5)),
            contentPadding:
                const EdgeInsets.symmetric(vertical: 14, horizontal: 16),
          ),
        ),
        const SizedBox(height: 6),
        const Text(
          'Map picker is unavailable on web — please type your location',
          style: TextStyle(fontSize: 11, color: Color(0xFF5B8DB8)),
        ),
      ]

      // ── Mobile: tap-to-open map picker ──────────────────────────────
      else ...[
        GestureDetector(
          onTap: _openMapPicker,
          child: Container(
            width: double.infinity,
            padding:
                const EdgeInsets.symmetric(vertical: 16, horizontal: 14),
            decoration: BoxDecoration(
              color: _pickedLatLng != null
                  ? const Color(0xFFE8F5E9)
                  : const Color(0xFFF5F5F5),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(
                color: _pickedLatLng != null
                    ? const Color(0xFF388E3C)
                    : const Color(0xFFBDBDBD),
              ),
            ),
            child: Row(
              children: [
                Icon(
                  _pickedLatLng != null
                      ? Icons.location_on
                      : Icons.map_outlined,
                  color: _pickedLatLng != null
                      ? const Color(0xFF388E3C)
                      : Colors.grey,
                  size: 20,
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        _pickedPlaceName ??
                            'Tap to pick location in Lipa City',
                        style: TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.w600,
                            color: _pickedLatLng != null
                                ? const Color(0xFF388E3C)
                                : Colors.grey),
                      ),
                      if (_pickedLatLng != null) ...[
                        const SizedBox(height: 2),
                        Text(
                          '${_pickedLatLng!.latitude.toStringAsFixed(5)}, ${_pickedLatLng!.longitude.toStringAsFixed(5)}',
                          style: const TextStyle(
                              fontSize: 11, color: Colors.grey),
                        ),
                      ],
                    ],
                  ),
                ),
                Text(
                  _pickedLatLng != null ? 'Change' : 'Open Map',
                  style: const TextStyle(
                      fontSize: 12,
                      color: Color(0xFF1976D2),
                      fontWeight: FontWeight.bold),
                ),
              ],
            ),
          ),
        ),
        const SizedBox(height: 6),
        const Text(
          'Map is limited to Lipa City, Batangas only',
          style: TextStyle(fontSize: 11, color: Color(0xFF5B8DB8)),
        ),
      ],
    ],
  );
}

  Widget _buildSimpleTextField({
    required TextEditingController controller,
    required String hint,
    TextInputType keyboardType = TextInputType.text,
    bool enabled = true,
  }) {
    return TextField(
      controller: controller,
      keyboardType: keyboardType,
      enabled: enabled,
      style: TextStyle(
        color: enabled ? Colors.black87 : const Color(0xFF757575),
      ),
      decoration: InputDecoration(
        hintText: hint,
        hintStyle: const TextStyle(color: Colors.grey, fontSize: 13),
        filled: true,
        fillColor: enabled ? const Color(0xFFF5F5F5) : const Color(0xFFEDEDED),
        border: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: const BorderSide(color: Color(0xFFE0E0E0))),
        enabledBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: const BorderSide(color: Color(0xFFE0E0E0))),
        disabledBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: const BorderSide(color: Color(0xFFE0E0E0))),
        focusedBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide:
                const BorderSide(color: Color(0xFFB71C1C), width: 1.5)),
        contentPadding:
            const EdgeInsets.symmetric(vertical: 14, horizontal: 16),
      ),
    );
  }

  Widget _buildPhotoUploader() {
    return Column(
      children: [
        if (_selectedPhotos.isNotEmpty) ...[
          SizedBox(
            height: 80,
            child: ListView.separated(
              scrollDirection: Axis.horizontal,
              itemCount: _selectedPhotos.length,
              separatorBuilder: (_, __) => const SizedBox(width: 8),
              itemBuilder: (context, index) {
                return Stack(
                  children: [
                    ClipRRect(
                      borderRadius: BorderRadius.circular(8),
                      child: Image.file(_selectedPhotos[index],
                          width: 80, height: 80, fit: BoxFit.cover),
                    ),
                    Positioned(
                      top: 2,
                      right: 2,
                      child: GestureDetector(
                        onTap: () => _removePhoto(index),
                        child: Container(
                          decoration: const BoxDecoration(
                              color: Colors.black54,
                              shape: BoxShape.circle),
                          child: const Icon(Icons.close,
                              color: Colors.white, size: 16),
                        ),
                      ),
                    ),
                  ],
                );
              },
            ),
          ),
          const SizedBox(height: 10),
        ],
        if (_selectedPhotos.length < 5)
          GestureDetector(
            onTap: _pickPhotos,
            child: Container(
              width: double.infinity,
              padding: const EdgeInsets.symmetric(vertical: 24),
              decoration: BoxDecoration(
                color: const Color(0xFFF5F5F5),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: const Color(0xFFBDBDBD)),
              ),
              child: Column(
                children: [
                  const Icon(Icons.camera_alt_outlined,
                      color: Colors.grey, size: 32),
                  const SizedBox(height: 6),
                  Text(
                    _selectedPhotos.isEmpty
                        ? 'Tap to upload photos'
                        : 'Add more photos (${_selectedPhotos.length}/5)',
                    style: const TextStyle(
                        color: Colors.grey,
                        fontSize: 13,
                        fontWeight: FontWeight.w500),
                  ),
                  const SizedBox(height: 2),
                  const Text('JPEG and PNG only · Max 5 photos · 10MB each',
                      style: TextStyle(color: Colors.grey, fontSize: 11)),
                ],
              ),
            ),
          ),
      ],
    );
  }

  Widget _buildSubmitButton() {
    return SizedBox(
      width: double.infinity,
      height: 54,
      child: ElevatedButton.icon(
        onPressed: _isSubmitting ? null : _handleSubmit,
        icon: _isSubmitting
            ? const SizedBox(
                width: 20,
                height: 20,
                child: CircularProgressIndicator(
                    color: Colors.white, strokeWidth: 2.5))
            : const Icon(Icons.upload_outlined),
        label: Text(
          _isSubmitting ? 'Submitting...' : 'Submit Report',
          style: const TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.bold,
              letterSpacing: 0.5),
        ),
        style: ElevatedButton.styleFrom(
          backgroundColor: const Color(0xFFB71C1C),
          foregroundColor: Colors.white,
          disabledBackgroundColor:
              const Color(0xFFB71C1C).withOpacity(0.6),
          shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(14)),
          elevation: 3,
          shadowColor: const Color(0xFFB71C1C).withOpacity(0.4),
        ),
      ),
    );
  }
}

// ─────────────────────────────────────────────────────────────────────────────
// Lipa City Map Picker — full screen, bounded to Lipa City
// ─────────────────────────────────────────────────────────────────────────────
class _PickedLocation {
  final LatLng latLng;
  final String placeName;
  const _PickedLocation(this.latLng, this.placeName);
}

// One geocoded search result shown in the dropdown list below the search bar.
class _SearchResult {
  final LatLng latLng;
  final String placeName;
  const _SearchResult(this.latLng, this.placeName);
}

class _LipaCityMapPicker extends StatefulWidget {
  final LatLng? initialPosition;
  const _LipaCityMapPicker({this.initialPosition});

  @override
  State<_LipaCityMapPicker> createState() => _LipaCityMapPickerState();
}

class _LipaCityMapPickerState extends State<_LipaCityMapPicker> {
  final MapController _mapController = MapController();
  final TextEditingController _searchController = TextEditingController();
  LatLng? _markerPos;
  String  _placeName   = '';
  bool    _isResolving = false;

  bool _isSearching = false;
  List<_SearchResult> _searchResults = [];

  @override
  void initState() {
    super.initState();
    _markerPos = widget.initialPosition != null && _isInsideLipa(widget.initialPosition!)
        ? widget.initialPosition
        : null;
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _onTap(TapPosition tapPosition, LatLng pos) async {
    if (!_isInsideLipa(pos)) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Please choose a location within Lipa City only.')),
      );
      return;
    }

    setState(() {
      _markerPos   = pos;
      _isResolving = true;
      _placeName   = 'Resolving address...';
    });

    try {
      final placemarks = await placemarkFromCoordinates(
          pos.latitude, pos.longitude);
      if (placemarks.isNotEmpty) {
        final p = placemarks.first;
        final parts = <String>[];
        if (p.thoroughfare != null && p.thoroughfare!.isNotEmpty)
          parts.add(p.thoroughfare!);
        if (p.subLocality != null && p.subLocality!.isNotEmpty)
          parts.add(p.subLocality!);
        if (p.locality != null && p.locality!.isNotEmpty)
          parts.add(p.locality!);
        if (p.administrativeArea != null && p.administrativeArea!.isNotEmpty)
          parts.add(p.administrativeArea!);
        _placeName = parts.isNotEmpty
            ? parts.join(', ')
            : '${pos.latitude.toStringAsFixed(5)}, ${pos.longitude.toStringAsFixed(5)}';
      }
    } catch (_) {
      _placeName =
          '${pos.latitude.toStringAsFixed(5)}, ${pos.longitude.toStringAsFixed(5)}';
    } finally {
      if (mounted) setState(() => _isResolving = false);
    }
  }

  // Geocodes the typed query, biased toward Lipa City so a plain street
  // or landmark name (e.g. "Robinsons Lipa") resolves to the right place
  // instead of a same-named location elsewhere in the country.
  Future<void> _searchLocation() async {
    final query = _searchController.text.trim();
    if (query.isEmpty) return;

    FocusScope.of(context).unfocus();
    setState(() {
      _isSearching = true;
      _searchResults = [];
    });

    try {
      final locations = await locationFromAddress('$query, Lipa City, Batangas, Philippines');
      final results = <_SearchResult>[];

      for (final loc in locations) {
        final latLng = LatLng(loc.latitude, loc.longitude);
        if (!_isInsideLipa(latLng)) continue;

        String name = '${loc.latitude.toStringAsFixed(5)}, ${loc.longitude.toStringAsFixed(5)}';
        try {
          final placemarks = await placemarkFromCoordinates(loc.latitude, loc.longitude);
          if (placemarks.isNotEmpty) {
            final p = placemarks.first;
            final parts = <String>[];
            if (p.thoroughfare != null && p.thoroughfare!.isNotEmpty) parts.add(p.thoroughfare!);
            if (p.subLocality != null && p.subLocality!.isNotEmpty) parts.add(p.subLocality!);
            if (p.locality != null && p.locality!.isNotEmpty) parts.add(p.locality!);
            if (parts.isNotEmpty) name = parts.join(', ');
          }
        } catch (_) {
          // Keep the raw coordinates as the name if reverse geocoding fails.
        }
        results.add(_SearchResult(latLng, name));
        if (results.length >= 5) break;
      }

      if (!mounted) return;
      setState(() => _searchResults = results);
      if (results.isEmpty) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('No matching Lipa City locations found.')),
        );
      } else if (results.length == 1) {
        _selectSearchResult(results.first);
      }
    } catch (_) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('No matching locations found.')),
      );
    } finally {
      if (mounted) setState(() => _isSearching = false);
    }
  }

  // Places the pin at a chosen search result and re-centers the map —
  // the user can still tap elsewhere afterward or search again to re-pick.
  void _selectSearchResult(_SearchResult result) {
    if (!_isInsideLipa(result.latLng)) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Please choose a location within Lipa City only.')),
      );
      return;
    }

    setState(() {
      _markerPos = result.latLng;
      _placeName = result.placeName;
      _searchResults = [];
      _searchController.clear();
    });
    _mapController.move(result.latLng, 16);
  }

  void _confirmSelection() {
    if (_markerPos == null) return;
    Navigator.pop(context, _PickedLocation(_markerPos!, _placeName));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        backgroundColor: Colors.transparent,
        flexibleSpace: Container(
          decoration: const BoxDecoration(
            gradient: LinearGradient(
              colors: [Color(0xFF7F1024), Color(0xFFB42336)],
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
            ),
          ),
        ),
        elevation: 0,
        foregroundColor: Colors.white,
        title: const Text('Pick Location',
            style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
        actions: [
          if (_markerPos != null)
            TextButton(
              onPressed: _isResolving ? null : _confirmSelection,
              child: const Text('Confirm',
                  style: TextStyle(
                      color: Colors.white, fontWeight: FontWeight.bold)),
            ),
        ],
      ),
      body: Stack(
        children: [
          FlutterMap(
            mapController: _mapController,
            options: MapOptions(
              initialCenter: widget.initialPosition != null && _isInsideLipa(widget.initialPosition!)
                  ? widget.initialPosition!
                  : const LatLng(_lipaCenterLat, _lipaCenterLng),
              initialZoom: 14,
              minZoom: 12,
              maxZoom: 18,
              cameraConstraint: CameraConstraint.contain(bounds: _lipaBounds),
              onTap: _onTap,
            ),
            children: [
              // Free OpenStreetMap tiles — no API key needed
              TileLayer(
                urlTemplate:
                    'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                userAgentPackageName: 'com.example.resq_lipa_mobile', 
              ),
              if (_markerPos != null)
                MarkerLayer(
                  markers: [
                    Marker(
                      point: _markerPos!,
                      width: 40,
                      height: 40,
                      child: const Icon(
                        Icons.location_pin,
                        color: Color(0xFFB71C1C),
                        size: 40,
                      ),
                    ),
                  ],
                ),
            ],
          ),

          // Search bar
          Positioned(
            top: 12,
            left: 16,
            right: 16,
            child: Column(
              children: [
                Container(
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(14),
                    boxShadow: [
                      BoxShadow(color: Colors.black.withOpacity(0.12), blurRadius: 10),
                    ],
                  ),
                  child: TextField(
                    controller: _searchController,
                    textInputAction: TextInputAction.search,
                    onSubmitted: (_) => _searchLocation(),
                    decoration: InputDecoration(
                      hintText: 'Search a street, landmark, or barangay',
                      hintStyle: const TextStyle(fontSize: 13, color: Colors.grey),
                      prefixIcon: const Icon(Icons.search, color: Color(0xFFB71C1C)),
                      suffixIcon: _isSearching
                          ? const Padding(
                              padding: EdgeInsets.all(14),
                              child: SizedBox(
                                width: 18,
                                height: 18,
                                child: CircularProgressIndicator(strokeWidth: 2),
                              ),
                            )
                          : IconButton(
                              icon: const Icon(Icons.arrow_forward, color: Color(0xFFB71C1C)),
                              onPressed: _searchLocation,
                            ),
                      border: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(14),
                        borderSide: BorderSide.none,
                      ),
                      filled: true,
                      fillColor: Colors.white,
                      contentPadding: const EdgeInsets.symmetric(vertical: 14),
                    ),
                  ),
                ),
                if (_searchResults.isNotEmpty) ...[
                  const SizedBox(height: 6),
                  Container(
                    constraints: const BoxConstraints(maxHeight: 220),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(14),
                      boxShadow: [
                        BoxShadow(color: Colors.black.withOpacity(0.12), blurRadius: 10),
                      ],
                    ),
                    child: ListView.separated(
                      shrinkWrap: true,
                      padding: const EdgeInsets.symmetric(vertical: 4),
                      itemCount: _searchResults.length,
                      separatorBuilder: (_, __) => const Divider(height: 1),
                      itemBuilder: (context, index) {
                        final result = _searchResults[index];
                        return ListTile(
                          dense: true,
                          leading: const Icon(Icons.location_on_outlined, color: Color(0xFFB71C1C)),
                          title: Text(result.placeName, style: const TextStyle(fontSize: 13)),
                          onTap: () => _selectSearchResult(result),
                        );
                      },
                    ),
                  ),
                ],
              ],
            ),
          ),

          // Hint when no pin
          if (_markerPos == null)
            Positioned(
              top: 80,
              left: 0,
              right: 0,
              child: Center(
                child: Container(
                  padding: const EdgeInsets.symmetric(
                      horizontal: 16, vertical: 10),
                  decoration: BoxDecoration(
                    color: Colors.white.withOpacity(0.95),
                    borderRadius: BorderRadius.circular(20),
                    boxShadow: [
                      BoxShadow(
                          color: Colors.black.withOpacity(0.1),
                          blurRadius: 8),
                    ],
                  ),
                  child: const Text(
                    'Tap anywhere on the map to pin your location',
                    style:
                        TextStyle(fontSize: 13, color: Color(0xFF1A2B4A)),
                  ),
                ),
              ),
            ),

          // Bottom card with place name + confirm button
          if (_markerPos != null)
            Positioned(
              bottom: 24,
              left: 16,
              right: 16,
              child: Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(14),
                  boxShadow: [
                    BoxShadow(
                        color: Colors.black.withOpacity(0.12),
                        blurRadius: 12,
                        offset: const Offset(0, 4)),
                  ],
                ),
                child: Row(
                  children: [
                    const Icon(Icons.location_on,
                        color: Color(0xFFB71C1C), size: 22),
                    const SizedBox(width: 10),
                    Expanded(
                      child: _isResolving
                          ? const Text('Resolving address...',
                              style: TextStyle(
                                  fontSize: 13, color: Colors.grey))
                          : Text(
                              _placeName,
                              style: const TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.w600,
                                  color: Color(0xFF1A2B4A)),
                            ),
                    ),
                    const SizedBox(width: 8),
                    ElevatedButton(
                      onPressed: _isResolving ? null : _confirmSelection,
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFFB71C1C),
                        foregroundColor: Colors.white,
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(10)),
                        padding: const EdgeInsets.symmetric(
                            horizontal: 14, vertical: 10),
                      ),
                      child: const Text('Use this',
                          style: TextStyle(
                              fontSize: 13,
                              fontWeight: FontWeight.bold)),
                    ),
                  ],
                ),
              ),
            ),
        ],
      ),
    );
  }
}
