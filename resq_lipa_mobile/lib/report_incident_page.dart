import 'dart:async';
import 'dart:io';
import 'dart:math';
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
import 'services/map_service.dart';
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

// The real city limits (barangay boundaries), not just the box above.
bool _isInsideLipa(LatLng pos) => LipaGeo.isInsideLipa(pos);

// "Street, Barangay, City" from the phone's address lookup, or the raw
// coordinates when that fails.
Future<String> _describePlace(LatLng pos) async {
  final fallback = '${pos.latitude.toStringAsFixed(5)}, ${pos.longitude.toStringAsFixed(5)}';
  try {
    final placemarks = await placemarkFromCoordinates(pos.latitude, pos.longitude);
    if (placemarks.isEmpty) return fallback;
    final p = placemarks.first;
    final parts = <String>[];
    for (final part in [p.thoroughfare, p.subLocality, p.locality, p.administrativeArea]) {
      if (part != null && part.isNotEmpty && !parts.contains(part)) parts.add(part);
    }
    return parts.isNotEmpty ? parts.join(', ') : fallback;
  } catch (_) {
    return fallback;
  }
}

const String _outsideLipaMessage = 'That spot is outside Lipa City. ResQ-Lipa only takes reports within the city.';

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
  String? _gpsBarangay;    // from the barangay boundaries
  double? _gpsAccuracy;    // meters; null once the resident adjusted the pin

  // Map picker (Manual mode)
  LatLng?          _pickedLatLng;
  String?          _pickedPlaceName;
  String?          _pickedBarangay;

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

  // One ID per report form. Resending after a timeout reuses it, so the
  // server returns the report it already saved instead of making a duplicate.
  final String _clientRequestId = _newClientRequestId();

  static String _newClientRequestId() {
    final random = Random.secure();
    return List.generate(16, (_) => random.nextInt(256).toRadixString(16).padLeft(2, '0')).join();
  }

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
    await LipaGeo.load();
    final point = LatLng(lat, lng);
    if (!_isInsideLipa(point)) {
      setState(() {
        _gpsLatitude = null;
        _gpsLongitude = null;
        _gpsPlaceName = null;
        _gpsBarangay = null;
        _gpsStatusText = 'You appear to be outside Lipa City. Use Pick on Map to choose the spot.';
      });
      return;
    }
    await _setGpsPoint(point, accuracy: null);
  }

  // Shows [point] as the GPS location, then fills in its address.
  Future<void> _setGpsPoint(LatLng point, {required double? accuracy}) async {
    setState(() {
      _gpsLatitude = point.latitude;
      _gpsLongitude = point.longitude;
      _gpsAccuracy = accuracy;
      _gpsBarangay = LipaGeo.barangayAt(point);
      _gpsStatusText = 'Finding the address...';
    });
    final placeName = await _describePlace(point);
    if (!mounted) return;
    setState(() {
      _gpsPlaceName = placeName;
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
      _gpsStatusText = 'Getting your location...';
      _gpsLatitude = null;
      _gpsLongitude = null;
      _gpsAccuracy = null;
      _gpsBarangay = null;
    });

    try {
      if (!await Geolocator.isLocationServiceEnabled()) {
        setState(() => _gpsStatusText = 'Location is turned off. Turn it on in your phone settings, or use Pick on Map.');
        return;
      }

      var permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission();
      }
      if (permission == LocationPermission.denied) {
        setState(() => _gpsStatusText = 'ResQ-Lipa needs location permission for this. Tap to try again, or use Pick on Map.');
        return;
      }
      if (permission == LocationPermission.deniedForever) {
        setState(() => _gpsStatusText = 'Location permission is blocked. Allow it in Settings > Apps > ResQ-Lipa, or use Pick on Map.');
        return;
      }

      final position = await Geolocator.getCurrentPosition(
        desiredAccuracy: LocationAccuracy.high,
        timeLimit: const Duration(seconds: 20),
      );

      final point = LatLng(position.latitude, position.longitude);
      if (!_isInsideLipa(point)) {
        setState(() => _gpsStatusText = 'You appear to be outside Lipa City. Use Pick on Map to choose the spot.');
        _showSnackBar(_outsideLipaMessage);
        return;
      }

      await _setGpsPoint(point, accuracy: position.accuracy);
    } on TimeoutException {
      if (mounted) {
        setState(() => _gpsStatusText = 'Could not get a GPS fix. Move near a window or outdoors and tap to try again, or use Pick on Map.');
      }
    } catch (_) {
      if (mounted) {
        setState(() => _gpsStatusText = 'Could not get your location. Tap to try again, or use Pick on Map.');
      }
    } finally {
      if (mounted) setState(() => _isFetchingGps = false);
    }
  }

  // Lets the resident drag the map so the pin sits exactly on the spot,
  // starting from the GPS reading.
  Future<void> _adjustGpsPin() async {
    if (_gpsLatitude == null || _gpsLongitude == null) return;
    final result = await Navigator.push<_PickedLocation>(
      context,
      MaterialPageRoute(builder: (_) => _LipaCityMapPicker(initialPosition: LatLng(_gpsLatitude!, _gpsLongitude!))),
    );
    if (result == null || !mounted) return;
    setState(() {
      _gpsLatitude = result.latLng.latitude;
      _gpsLongitude = result.latLng.longitude;
      _gpsAccuracy = null;
      _gpsBarangay = result.barangay;
      _gpsPlaceName = result.placeName;
      _gpsStatusText = result.placeName;
    });
  }

  // ─── Map Picker (Lipa City only) ──────────────────────────────────────────
  Future<void> _openMapPicker() async {
    if (kIsWeb) return; // never opens on web
    final result = await Navigator.push<_PickedLocation>(
      context,
      MaterialPageRoute(
        builder: (_) => _LipaCityMapPicker(
          initialPosition: _pickedLatLng ??
              (_gpsLatitude != null ? LatLng(_gpsLatitude!, _gpsLongitude!) : null),
        ),
      ),
    );
    if (result != null) {
      setState(() {
        _pickedLatLng    = result.latLng;
        _pickedPlaceName = result.placeName;
        _pickedBarangay  = result.barangay;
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

    // Camera for a photo of the scene right now, or gallery for ones already taken.
    final source = kIsWeb
        ? ImageSource.gallery
        : await showModalBottomSheet<ImageSource>(
            context: context,
            shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
            builder: (sheetContext) => SafeArea(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const SizedBox(height: 8),
                  ListTile(
                    leading: const Icon(Icons.photo_camera_outlined, color: Color(0xFFB71C1C)),
                    title: const Text('Take a photo'),
                    subtitle: const Text('Use the camera now'),
                    onTap: () => Navigator.pop(sheetContext, ImageSource.camera),
                  ),
                  ListTile(
                    leading: const Icon(Icons.photo_library_outlined, color: Color(0xFFB71C1C)),
                    title: const Text('Choose from gallery'),
                    subtitle: Text('Up to ${5 - _selectedPhotos.length} more'),
                    onTap: () => Navigator.pop(sheetContext, ImageSource.gallery),
                  ),
                  const SizedBox(height: 8),
                ],
              ),
            ),
          );
    if (source == null) return;

    final List<XFile> pickedFiles;
    if (source == ImageSource.camera) {
      final shot = await _imagePicker.pickImage(source: ImageSource.camera, imageQuality: 80);
      pickedFiles = shot == null ? [] : [shot];
    } else {
      pickedFiles = await _imagePicker.pickMultiImage(imageQuality: 80);
    }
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
    _showSnackBar(_outsideLipaMessage);
    return;
  }
  if (_locationMode == 'Manual') {
    if (kIsWeb) {
      if (_manualLocationController.text.trim().isEmpty) {
        _showSnackBar('Please type your location.');
        return;
      }
      // Web has no map picker. Use the center of the barangay named in the
      // typed location so the report is routed there (falls back to the
      // city center when no barangay is named).
      final named = LipaGeo.findInText(_manualLocationController.text);
      _pickedLatLng = named?.center ?? const LatLng(_lipaCenterLat, _lipaCenterLng);
      _pickedBarangay = named?.name;
    } else {
      if (_pickedLatLng == null || _manualLocationController.text.trim().isEmpty) {
        _showSnackBar('Please pick a location on the map.');
        return;
      }
      if (!_isInsideLipa(_pickedLatLng!)) {
        _showSnackBar(_outsideLipaMessage);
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
    final response = await IncidentReportService.submitReport(
      userId:          widget.currentUserId!,
      clientRequestId: _clientRequestId,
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
      barangay:        _locationMode == 'GPS' ? _gpsBarangay : _pickedBarangay,
      reporterName:    _reporterNameController.text.trim(),
      reporterContact: _reporterContactController.text.trim(),
      photos:          _selectedPhotos,
    );

    if (!mounted) return;
    final saved = response['data'] is Map<String, dynamic> ? response['data'] as Map<String, dynamic> : const <String, dynamic>{};
    await _showSubmittedDialog(saved);
    if (!mounted) return;
    Navigator.pop(context);
  } on TimeoutException {
    if (!mounted) return;
    _showSnackBar('The connection is slow and we could not confirm your report. '
        'Tap Submit again - it will not create a duplicate.');
  } catch (e) {
    if (!mounted) return;
    _showSnackBar('Failed to submit report: ${e.toString().replaceFirst('Exception: ', '')}');
  } finally {
    if (mounted) setState(() => _isSubmitting = false);
  }
}

  // Confirms the report with the reference number the server actually gave
  // it, and which barangay's officials it went to.
  Future<void> _showSubmittedDialog(Map<String, dynamic> report) {
    final reference = report['reference_number']?.toString() ?? '';
    final routedTo = (report['assigned_barangay'] ?? report['barangay'])?.toString();
    return showDialog<void>(
      context: context,
      barrierDismissible: false,
      builder: (dialogContext) => AlertDialog(
        icon: const Icon(Icons.check_circle, color: Color(0xFF388E3C), size: 44),
        title: const Text('Report sent'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            if (reference.isNotEmpty) ...[
              const Text('Your reference number', style: TextStyle(fontSize: 12, color: Colors.grey)),
              const SizedBox(height: 4),
              SelectableText(reference, style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w900, color: Color(0xFF1A2B4A))),
              const SizedBox(height: 12),
            ],
            Text(
              routedTo != null && routedTo.isNotEmpty
                  ? 'Barangay $routedTo officials have been notified. You will get an update when they act on it.'
                  : 'Barangay officials have been notified. You will get an update when they act on it.',
              textAlign: TextAlign.center,
              style: const TextStyle(fontSize: 13),
            ),
          ],
        ),
        actions: [
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: const Color(0xFFB71C1C)),
            onPressed: () => Navigator.of(dialogContext).pop(),
            child: const Text('OK'),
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
                // Only a preview: the number is assigned when the report is
                // saved, and the confirmation shows the real one.
                const Text(
                  'Reference number (confirmed when you submit)',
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

  // "Barangay X" under a picked location, so the resident can see where the
  // report will be sent.
  Widget _barangayLine(String? barangay) {
    if (barangay == null) return const SizedBox.shrink();
    return Padding(
      padding: const EdgeInsets.only(top: 4),
      child: Row(
        children: [
          const Icon(Icons.holiday_village_outlined, size: 13, color: Color(0xFFB71C1C)),
          const SizedBox(width: 4),
          Flexible(
            child: Text('Barangay $barangay · report goes to its officials',
                style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFFB71C1C))),
          ),
        ],
      ),
    );
  }

  // ── GPS panel: shows place name ───────────────────────────────────────────
  Widget _buildGpsPanel() {
    final hasFix = _gpsLatitude != null;
    final rough = _gpsAccuracy != null && _gpsAccuracy! > 50;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        GestureDetector(
          onTap: _isFetchingGps ? null : _fetchGpsLocation,
          child: Container(
            width: double.infinity,
            padding: const EdgeInsets.symmetric(vertical: 16, horizontal: 14),
            decoration: BoxDecoration(
              color: hasFix ? const Color(0xFFE8F5E9) : const Color(0xFFF5F5F5),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: hasFix ? const Color(0xFF388E3C) : const Color(0xFFBDBDBD)),
            ),
            child: Row(
              children: [
                _isFetchingGps
                    ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2))
                    : Icon(hasFix ? Icons.check_circle : Icons.gps_not_fixed,
                        color: hasFix ? const Color(0xFF388E3C) : Colors.grey, size: 20),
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
                            color: hasFix ? const Color(0xFF388E3C) : Colors.grey),
                      ),
                      if (hasFix) ...[
                        const SizedBox(height: 2),
                        Text(
                          '${_gpsLatitude!.toStringAsFixed(5)}, ${_gpsLongitude!.toStringAsFixed(5)}'
                          '${_gpsAccuracy != null ? '  ·  accurate to about ${_gpsAccuracy!.round()} m' : '  ·  pin set on map'}',
                          style: const TextStyle(fontSize: 11, color: Colors.grey),
                        ),
                        _barangayLine(_gpsBarangay),
                      ],
                    ],
                  ),
                ),
                if (!_isFetchingGps)
                  Text(
                    hasFix ? 'Re-fetch' : 'Fetch',
                    style: const TextStyle(fontSize: 12, color: Color(0xFF1976D2), fontWeight: FontWeight.bold),
                  ),
              ],
            ),
          ),
        ),
        if (hasFix && !_isFetchingGps) ...[
          if (rough)
            const Padding(
              padding: EdgeInsets.only(top: 8),
              child: Text(
                'Your GPS reading is approximate. Check the pin and move it to the exact spot if needed.',
                style: TextStyle(fontSize: 11, color: Color(0xFFB45309), fontWeight: FontWeight.w600),
              ),
            ),
          if (!kIsWeb)
            TextButton.icon(
              onPressed: _adjustGpsPin,
              icon: const Icon(Icons.edit_location_alt_outlined, size: 18),
              label: const Text('Adjust pin on map', style: TextStyle(fontWeight: FontWeight.w700)),
              style: TextButton.styleFrom(foregroundColor: const Color(0xFFB71C1C), padding: EdgeInsets.zero),
            ),
        ],
      ],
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
                        _barangayLine(_pickedBarangay),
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
                        ? 'Tap to take or choose photos'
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
  final String? barangay;
  const _PickedLocation(this.latLng, this.placeName, this.barangay);
}

// One geocoded search result shown in the dropdown list below the search bar.
class _SearchResult {
  final LatLng latLng;
  final String placeName;
  final bool isBarangay;
  const _SearchResult(this.latLng, this.placeName, {this.isBarangay = false});
}

class _LipaCityMapPicker extends StatefulWidget {
  final LatLng? initialPosition;
  const _LipaCityMapPicker({this.initialPosition});

  @override
  State<_LipaCityMapPicker> createState() => _LipaCityMapPickerState();
}

// The pin stays in the middle of the screen and the resident moves the map
// under it (more precise than tapping with a thumb). Tapping still works: it
// moves that spot to the pin.
class _LipaCityMapPickerState extends State<_LipaCityMapPicker> {
  static const Color _red = Color(0xFFB71C1C);
  static const Color _ink = Color(0xFF1A2B4A);

  final MapController _mapController = MapController();
  final TextEditingController _searchController = TextEditingController();

  late LatLng _center;
  late final bool _hadInitial;
  String _placeName = '';
  String? _barangay;
  bool _inside = true;
  bool _isResolving = false;
  bool _isSearching = false;
  bool _locating = false;
  List<_SearchResult> _searchResults = [];
  Timer? _debounce;
  int _resolveToken = 0;

  @override
  void initState() {
    super.initState();
    final initial = widget.initialPosition;
    _hadInitial = initial != null && _isInsideLipa(initial);
    _center = _hadInitial ? initial! : const LatLng(_lipaCenterLat, _lipaCenterLng);
    _onMoved(_center, resolveNow: true);
    if (!_hadInitial) _startAtLastKnownLocation();
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _searchController.dispose();
    super.dispose();
  }

  // Opens where the resident probably is, without waiting for a fresh fix.
  Future<void> _startAtLastKnownLocation() async {
    try {
      final last = await Geolocator.getLastKnownPosition();
      if (last == null || !mounted) return;
      final here = LatLng(last.latitude, last.longitude);
      if (_isInsideLipa(here)) _goTo(here, 16);
    } catch (_) {
      // Stay on the city center.
    }
  }

  void _onMoved(LatLng center, {bool resolveNow = false}) {
    final barangay = LipaGeo.barangayAt(center);
    setState(() {
      _center = center;
      _barangay = barangay;
      _inside = _isInsideLipa(center);
    });
    _debounce?.cancel();
    if (!_inside) return;
    _debounce = Timer(Duration(milliseconds: resolveNow ? 0 : 600), () => _resolveAddress(center));
  }

  Future<void> _resolveAddress(LatLng point) async {
    final token = ++_resolveToken;
    setState(() => _isResolving = true);
    final name = await _describePlace(point);
    if (!mounted || token != _resolveToken) return;
    setState(() {
      _placeName = name;
      _isResolving = false;
    });
  }

  void _goTo(LatLng point, double zoom) {
    _mapController.move(point, zoom);
    _onMoved(point, resolveNow: true);
  }

  Future<void> _locateMe() async {
    setState(() => _locating = true);
    try {
      final here = await MapService.currentLocation();
      if (!mounted) return;
      if (_isInsideLipa(here)) {
        _goTo(here, 17);
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('You appear to be outside Lipa City. Move the map to the incident location.')),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString().replaceFirst('Exception: ', ''))));
      }
    } finally {
      if (mounted) setState(() => _locating = false);
    }
  }

  // Barangay names match as you type; street and landmark search runs on
  // "search", biased toward Lipa City.
  void _onSearchChanged(String text) {
    setState(() {
      _searchResults = LipaGeo.search(text)
          .take(5)
          .map((b) => _SearchResult(b.center, 'Barangay ${b.name}', isBarangay: true))
          .toList();
    });
  }

  Future<void> _searchLocation() async {
    final query = _searchController.text.trim();
    if (query.isEmpty) return;

    FocusScope.of(context).unfocus();
    final barangays = LipaGeo.search(query)
        .take(3)
        .map((b) => _SearchResult(b.center, 'Barangay ${b.name}', isBarangay: true))
        .toList();
    setState(() {
      _isSearching = true;
      _searchResults = barangays;
    });

    final places = <_SearchResult>[];
    try {
      final locations = await locationFromAddress('$query, Lipa City, Batangas, Philippines');
      for (final loc in locations) {
        final latLng = LatLng(loc.latitude, loc.longitude);
        if (!_isInsideLipa(latLng)) continue;
        places.add(_SearchResult(latLng, await _describePlace(latLng)));
        if (places.length >= 4) break;
      }
    } catch (_) {
      // No street/landmark match; barangay matches may still be shown.
    }

    if (!mounted) return;
    final results = [...barangays, ...places];
    setState(() {
      _searchResults = results;
      _isSearching = false;
    });
    if (results.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('No matching places in Lipa City. Try a barangay name, or move the map to the spot.')),
      );
    } else if (results.length == 1) {
      _selectSearchResult(results.first);
    }
  }

  void _selectSearchResult(_SearchResult result) {
    FocusScope.of(context).unfocus();
    setState(() {
      _searchResults = [];
      _searchController.clear();
    });
    _goTo(result.latLng, result.isBarangay ? 15 : 17);
  }

  void _confirmSelection() {
    if (!_inside || _isResolving) return;
    final name = _placeName.isNotEmpty
        ? _placeName
        : '${_center.latitude.toStringAsFixed(5)}, ${_center.longitude.toStringAsFixed(5)}';
    Navigator.pop(context, _PickedLocation(_center, name, _barangay));
  }

  List<Polygon> _boundaryPolygons() {
    return [
      for (final shape in LipaGeo.barangays)
        for (final ring in shape.rings)
          Polygon(
            points: ring,
            isFilled: true,
            color: shape.name == _barangay ? _red.withOpacity(0.10) : Colors.transparent,
            borderColor: shape.name == _barangay ? _red : const Color(0xFF7F1024).withOpacity(0.35),
            borderStrokeWidth: shape.name == _barangay ? 2.5 : 1,
          ),
    ];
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
        title: const Text('Pick Location', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
      ),
      body: Stack(
        children: [
          FlutterMap(
            mapController: _mapController,
            options: MapOptions(
              initialCenter: _center,
              initialZoom: _hadInitial ? 17 : 14,
              minZoom: 12,
              maxZoom: 18,
              cameraConstraint: CameraConstraint.contain(bounds: _lipaBounds),
              onPositionChanged: (position, hasGesture) {
                final center = position.center;
                if (hasGesture && center != null) _onMoved(center);
              },
              onTap: (_, point) => _goTo(point, _mapController.camera.zoom),
            ),
            children: [
              TileLayer(
                urlTemplate: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                userAgentPackageName: 'com.example.resq_lipa_mobile',
              ),
              if (LipaGeo.barangays.isNotEmpty) PolygonLayer(polygons: _boundaryPolygons()),
            ],
          ),

          // Fixed pin: its tip marks the center of the map.
          IgnorePointer(
            child: Center(
              child: Transform.translate(
                offset: const Offset(0, -22),
                child: Icon(Icons.location_pin, size: 48, color: _inside ? _red : Colors.grey),
              ),
            ),
          ),

          // Search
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
                    boxShadow: [BoxShadow(color: Colors.black.withOpacity(0.12), blurRadius: 10)],
                  ),
                  child: TextField(
                    controller: _searchController,
                    textInputAction: TextInputAction.search,
                    onChanged: _onSearchChanged,
                    onSubmitted: (_) => _searchLocation(),
                    decoration: InputDecoration(
                      hintText: 'Search a barangay, street, or landmark',
                      hintStyle: const TextStyle(fontSize: 13, color: Colors.grey),
                      prefixIcon: const Icon(Icons.search, color: _red),
                      suffixIcon: _isSearching
                          ? const Padding(
                              padding: EdgeInsets.all(14),
                              child: SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2)),
                            )
                          : IconButton(icon: const Icon(Icons.arrow_forward, color: _red), onPressed: _searchLocation),
                      border: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: BorderSide.none),
                      filled: true,
                      fillColor: Colors.white,
                      contentPadding: const EdgeInsets.symmetric(vertical: 14),
                    ),
                  ),
                ),
                if (_searchResults.isNotEmpty) ...[
                  const SizedBox(height: 6),
                  Container(
                    constraints: const BoxConstraints(maxHeight: 260),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(14),
                      boxShadow: [BoxShadow(color: Colors.black.withOpacity(0.12), blurRadius: 10)],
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
                          leading: Icon(result.isBarangay ? Icons.holiday_village_outlined : Icons.location_on_outlined, color: _red),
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

          // My location
          Positioned(
            right: 16,
            bottom: 150,
            child: Material(
              color: Colors.white,
              shape: const CircleBorder(),
              elevation: 4,
              child: IconButton(
                tooltip: 'Go to my location',
                onPressed: _locating ? null : _locateMe,
                icon: _locating
                    ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2.5, color: _red))
                    : const Icon(Icons.my_location, color: _ink),
              ),
            ),
          ),

          // Selected spot + confirm
          Positioned(
            bottom: 24,
            left: 16,
            right: 16,
            child: Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(14),
                boxShadow: [BoxShadow(color: Colors.black.withOpacity(0.12), blurRadius: 12, offset: const Offset(0, 4))],
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisSize: MainAxisSize.min,
                children: [
                  if (!_inside)
                    const Text(
                      'Outside Lipa City — move the map so the pin is inside the city.',
                      style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: Color(0xFFB45309)),
                    )
                  else ...[
                    Text(
                      _barangay != null ? 'Barangay $_barangay' : 'Lipa City',
                      style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: _red),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      _isResolving ? 'Finding the address...' : _placeName,
                      style: TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: _isResolving ? Colors.grey : _ink),
                    ),
                  ],
                  const SizedBox(height: 10),
                  SizedBox(
                    width: double.infinity,
                    child: ElevatedButton(
                      onPressed: !_inside || _isResolving ? null : _confirmSelection,
                      style: ElevatedButton.styleFrom(
                        backgroundColor: _red,
                        foregroundColor: Colors.white,
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                        padding: const EdgeInsets.symmetric(vertical: 12),
                      ),
                      child: const Text('Use this location', style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold)),
                    ),
                  ),
                  const SizedBox(height: 4),
                  const Center(
                    child: Text('Move the map to place the pin exactly on the incident',
                        style: TextStyle(fontSize: 11, color: Colors.grey)),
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
