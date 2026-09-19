import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:geolocator/geolocator.dart';
import 'package:http/http.dart' as http;
import 'package:latlong2/latlong.dart';
import 'package:url_launcher/url_launcher.dart';
import '../services/incident_report_service.dart';
import 'widgets/app_ui.dart';

const double _lipaNorthLat = 14.0200;
const double _lipaSouthLat = 13.8750;
const double _lipaWestLng = 121.0950;
const double _lipaEastLng = 121.2450;
final LatLngBounds _lipaBounds = LatLngBounds(
  const LatLng(_lipaSouthLat, _lipaWestLng),
  const LatLng(_lipaNorthLat, _lipaEastLng),
);

class ReportDetailPage extends StatefulWidget {
  final Map<String, dynamic> report;
  final bool showMapAction;
  final bool canUpdateStatus;
  final int? currentUserId;
  final VoidCallback? onStatusUpdated;

  const ReportDetailPage({
    super.key,
    required this.report,
    this.showMapAction = false,
    this.canUpdateStatus = false,
    this.currentUserId,
    this.onStatusUpdated,
  });

  @override
  State<ReportDetailPage> createState() => _ReportDetailPageState();
}

class _ReportDetailPageState extends State<ReportDetailPage> {
  late Map<String, dynamic> _report;
  bool _isUpdatingStatus = false;

  @override
  void initState() {
    super.initState();
    _report = Map<String, dynamic>.from(widget.report);
  }

  // ── Backend field names can vary — read the first matching key ────────────
  String _field(List<String> keys, [String fallback = '—']) {
    for (final k in keys) {
      final v = _report[k];
      if (v != null && v.toString().trim().isNotEmpty) return v.toString();
    }
    return fallback;
  }

  String get _code => _field(['reference_number', 'report_code', 'code', 'id']);
  String get _category => _field(['ai_category', 'category', 'type'], 'Incident');
  String get _description => _field(['description'], 'No description provided.');
  String get _locationText => _field(['manual_location', 'location_name', 'address'], 'Location not available');
  String get _reporterName => _field(['reporter_name'], 'Not provided');
  String get _reporterContact => _field(['reporter_contact'], 'Not provided');
  String get _status => _field(['status'], 'pending').toLowerCase();
  String get _dismissalReason => _field(['dismissal_reason'], '');
  String get _resolutionNote => _field(['resolution_note'], '');
  bool get _isFlaggedFalse => _report['is_flagged_false'] == true || _report['is_flagged_false']?.toString() == '1';

  double? get _latitude {
    final v = _report['latitude'];
    if (v == null) return null;
    return double.tryParse(v.toString());
  }

  double? get _longitude {
    final v = _report['longitude'];
    if (v == null) return null;
    return double.tryParse(v.toString());
  }

  String get _formattedDate {
    final raw = _field(['created_at', 'submitted_at', 'datetime'], '');
    if (raw.isEmpty || raw == '—') return 'Unknown date';
    final dt = DateTime.tryParse(raw)?.toLocal();
    if (dt == null) return raw;
    const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    final hour12 = dt.hour % 12 == 0 ? 12 : dt.hour % 12;
    final period = dt.hour >= 12 ? 'PM' : 'AM';
    final minute = dt.minute.toString().padLeft(2, '0');
    return '${months[dt.month - 1]} ${dt.day}, ${dt.year} · $hour12:$minute $period';
  }

  // photos can come back as List<String> or List<{"url": ...}> depending on backend
  List<String> get _photoUrls {
    final raw = _report['photos'] ?? _report['photo_urls'] ?? _report['images'];
    if (raw is! List) return [];
    return raw.map((item) {
      if (item is String) return IncidentReportService.photoUrl(item);
      if (item is Map) {
        final path = item['url'] ?? item['path'] ?? item['photo_url'] ?? '';
        return IncidentReportService.photoUrl(path.toString());
      }
      return '';
    }).where((url) => url.isNotEmpty).toList();
  }

  void _openPhoto(BuildContext context, String url) {
    showDialog(
      context: context,
      barrierColor: Colors.black87,
      builder: (ctx) => Dialog(
        backgroundColor: Colors.transparent,
        insetPadding: const EdgeInsets.all(12),
        child: Stack(
          alignment: Alignment.topRight,
          children: [
            InteractiveViewer(
              child: Image.network(
                url,
                fit: BoxFit.contain,
                errorBuilder: (_, __, ___) => const Padding(
                  padding: EdgeInsets.all(24),
                  child: Icon(Icons.broken_image, color: Colors.white54, size: 48),
                ),
              ),
            ),
            IconButton(
              icon: const Icon(Icons.close, color: Colors.white),
              onPressed: () => Navigator.pop(ctx),
            ),
          ],
        ),
      ),
    );
  }

  void _openMap(BuildContext context) {
    final lat = _latitude;
    final lng = _longitude;

    if (lat == null || lng == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Map coordinates are not available for this report.')),
      );
      return;
    }

    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (_) => ReportLocationMapPage(
          title: _code,
          locationText: _locationText,
          latitude: lat,
          longitude: lng,
          enableRouting: widget.canUpdateStatus,
        ),
      ),
    );
  }

  String _statusLabel(String status) {
    switch (status) {
      case 'reviewing':
        return 'Reviewing';
      case 'resolved':
        return 'Resolved';
      case 'dismissed':
        return 'Dismissed';
      default:
        return 'Pending';
    }
  }

  String _statusMessage(String status) {
    switch (status) {
      case 'reviewing':
        return 'LGU or barangay personnel are checking this report.';
      case 'resolved':
        return 'This incident has been marked as handled.';
      case 'dismissed':
        return 'This report was dismissed after review or NLP validation.';
      default:
        return 'This report has been submitted and is waiting for review.';
    }
  }

  Color _statusColor(String status) {
    switch (status) {
      case 'reviewing':
        return const Color(0xFF1976D2);
      case 'resolved':
        return const Color(0xFF388E3C);
      case 'dismissed':
        return const Color(0xFF757575);
      default:
        return const Color(0xFFF9A825);
    }
  }

  IconData _statusIcon(String status) {
    switch (status) {
      case 'reviewing':
        return Icons.rate_review_outlined;
      case 'resolved':
        return Icons.check_circle_outline;
      case 'dismissed':
        return Icons.cancel_outlined;
      default:
        return Icons.hourglass_top_outlined;
    }
  }

  List<String> get _nextStatuses {
    switch (_status) {
      case 'pending':
        return ['reviewing', 'resolved', 'dismissed'];
      case 'reviewing':
        return ['resolved', 'dismissed'];
      default:
        return [];
    }
  }

  Future<void> _showStatusUpdateSheet(BuildContext context) async {
    final options = _nextStatuses;
    final userId = widget.currentUserId;

    if (userId == null || userId <= 0 || options.isEmpty) return;

    final remarksController = TextEditingController();
    String selectedStatus = options.first;

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(22)),
      ),
      builder: (sheetContext) {
        return StatefulBuilder(
          builder: (context, setSheetState) {
            final bottomInset = MediaQuery.of(context).viewInsets.bottom;
            return Padding(
              padding: EdgeInsets.fromLTRB(18, 18, 18, 18 + bottomInset),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text(
                    'Update Status',
                    style: TextStyle(
                      fontSize: 18,
                      fontWeight: FontWeight.w800,
                      color: Color(0xFF1A2B4A),
                    ),
                  ),
                  const SizedBox(height: 12),
                  ...options.map((status) {
                    final color = _statusColor(status);
                    return RadioListTile<String>(
                      value: status,
                      groupValue: selectedStatus,
                      activeColor: color,
                      contentPadding: EdgeInsets.zero,
                      title: Text(
                        _statusLabel(status),
                        style: const TextStyle(fontWeight: FontWeight.w700),
                      ),
                      subtitle: Text(
                        _statusMessage(status),
                        style: const TextStyle(fontSize: 12),
                      ),
                      onChanged: (value) {
                        if (value != null) {
                          setSheetState(() => selectedStatus = value);
                        }
                      },
                    );
                  }),
                  const SizedBox(height: 8),
                  TextField(
                    controller: remarksController,
                    minLines: 2,
                    maxLines: 4,
                    decoration: InputDecoration(
                      hintText: selectedStatus == 'dismissed'
                          ? 'Reason for dismissal'
                          : 'Remarks or action taken',
                      border: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(12),
                      ),
                    ),
                  ),
                  const SizedBox(height: 14),
                  SizedBox(
                    width: double.infinity,
                    height: 48,
                    child: ElevatedButton.icon(
                      onPressed: _isUpdatingStatus
                          ? null
                          : () async {
                              Navigator.pop(sheetContext);
                              await _updateStatus(
                                selectedStatus,
                                remarksController.text,
                              );
                            },
                      icon: const Icon(Icons.save_outlined),
                      label: const Text(
                        'Save Status',
                        style: TextStyle(fontWeight: FontWeight.bold),
                      ),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: kBrandRed,
                        foregroundColor: Colors.white,
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12),
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            );
          },
        );
      },
    );
  }

  Future<void> _updateStatus(String status, String remarks) async {
    final userId = widget.currentUserId;
    final reportId = _field(['id'], '');
    if (userId == null || userId <= 0 || reportId.isEmpty) return;

    setState(() => _isUpdatingStatus = true);
    try {
      final updated = await IncidentReportService.updateStatus(
        reportId: reportId,
        userId: userId,
        status: status,
        remarks: remarks,
      );
      if (!mounted) return;
      setState(() => _report = updated);
      widget.onStatusUpdated?.call();
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Status changed to ${_statusLabel(status)}.')),
      );
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.toString().replaceFirst('Exception: ', ''))),
      );
    } finally {
      if (mounted) setState(() => _isUpdatingStatus = false);
    }
  }

  Future<void> _openExternalMaps(BuildContext context) async {
    final lat = _latitude;
    final lng = _longitude;

    if (lat == null || lng == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Map coordinates are not available for this report.')),
      );
      return;
    }

    final queryParameters = widget.canUpdateStatus
        ? {
            'api': '1',
            'destination': '$lat,$lng',
            'travelmode': 'driving',
          }
        : {
            'api': '1',
            'query': '$lat,$lng',
          };

    final uri = Uri.https(
      'www.google.com',
      widget.canUpdateStatus ? '/maps/dir/' : '/maps/search/',
      queryParameters,
    );

    final opened = await launchUrl(uri, mode: LaunchMode.externalApplication);
    if (!opened && context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Unable to open maps on this device.')),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: kPageBg,
      appBar: gradientAppBar(
        title: 'Report Details',
        leading: IconButton(
          icon: const Icon(Icons.arrow_back),
          onPressed: () => Navigator.pop(context),
        ),
        actions: [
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
            _buildHeaderCard(),
            const SizedBox(height: 16),
            _buildStatusCard(context),
            const SizedBox(height: 16),
            _buildDescriptionCard(),
            const SizedBox(height: 16),
            _buildLocationCard(context),
            const SizedBox(height: 16),
            if (_photoUrls.isNotEmpty) ...[
              _buildPhotosCard(context),
              const SizedBox(height: 16),
            ],
            _buildReporterCard(),
            const SizedBox(height: 16),
          ],
        ),
      ),
    );
  }

  Widget _buildHeaderCard() {
    final color = _statusColor(_status);
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(18),
      decoration: heroCardDecoration(),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Text('Report', style: TextStyle(color: Colors.white70, fontSize: 12)),
              const Spacer(),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(999)),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(_statusIcon(_status), color: color, size: 13),
                    const SizedBox(width: 4),
                    Text(_statusLabel(_status),
                        style: TextStyle(color: color, fontSize: 11, fontWeight: FontWeight.w800)),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 6),
          Text(_code,
              style: const TextStyle(color: Colors.white, fontSize: 20, fontWeight: FontWeight.bold),
              overflow: TextOverflow.ellipsis),
          const SizedBox(height: 10),
          Row(
            children: [
              const Icon(Icons.category_outlined, color: Colors.white70, size: 15),
              const SizedBox(width: 4),
              Expanded(
                child: Text(_category,
                    style: const TextStyle(color: Colors.white, fontSize: 13, fontWeight: FontWeight.w600)),
              ),
            ],
          ),
          const SizedBox(height: 6),
          Row(
            children: [
              const Icon(Icons.schedule, color: Colors.white70, size: 14),
              const SizedBox(width: 4),
              Text(_formattedDate, style: const TextStyle(color: Colors.white70, fontSize: 12)),
            ],
          ),
        ],
      ),
    );
  }

  // Card title with a small tinted icon, shared by every section below.
  Widget _sectionTitle(IconData icon, String title) {
    return Row(
      children: [
        Container(
          width: 30,
          height: 30,
          decoration: const BoxDecoration(color: Color(0xFFFFE9EC), shape: BoxShape.circle),
          child: Icon(icon, color: kBrandRed, size: 16),
        ),
        const SizedBox(width: 10),
        Text(title, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold, color: kInk)),
      ],
    );
  }

  Widget _buildStatusCard(BuildContext context) {
    final color = _statusColor(_status);
    final canChange = widget.canUpdateStatus &&
        widget.currentUserId != null &&
        widget.currentUserId! > 0 &&
        _nextStatuses.isNotEmpty;
    final note = _status == 'dismissed' ? _dismissalReason : _resolutionNote;

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: cardDecoration(radius: 16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                width: 42,
                height: 42,
                decoration: BoxDecoration(
                  color: color.withOpacity(0.12),
                  shape: BoxShape.circle,
                ),
                child: Icon(_statusIcon(_status), color: color, size: 22),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'Status',
                      style: TextStyle(
                        fontSize: 12,
                        color: Colors.grey,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      _statusLabel(_status),
                      style: TextStyle(
                        color: color,
                        fontSize: 18,
                        fontWeight: FontWeight.w900,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      _statusMessage(_status),
                      style: const TextStyle(
                        fontSize: 12,
                        color: Color(0xFF64748B),
                        height: 1.35,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          if (_isFlaggedFalse) ...[
            const SizedBox(height: 12),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: const Color(0xFFFFF3E0),
                borderRadius: BorderRadius.circular(12),
              ),
              child: const Text(
                'This report was flagged by NLP as a possible false report.',
                style: TextStyle(
                  color: Color(0xFFE65100),
                  fontSize: 12,
                  fontWeight: FontWeight.w700,
                ),
              ),
            ),
          ],
          if (note.isNotEmpty && note != '—') ...[
            const SizedBox(height: 12),
            Text(
              note,
              style: const TextStyle(
                fontSize: 12,
                color: Color(0xFF444444),
                height: 1.35,
              ),
            ),
          ],
          if (canChange) ...[
            const SizedBox(height: 14),
            SizedBox(
              width: double.infinity,
              height: 44,
              child: ElevatedButton.icon(
                onPressed: _isUpdatingStatus
                    ? null
                    : () => _showStatusUpdateSheet(context),
                icon: _isUpdatingStatus
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: Colors.white,
                        ),
                      )
                    : const Icon(Icons.edit_outlined, size: 18),
                label: Text(
                  _isUpdatingStatus ? 'Updating...' : 'Update Status',
                  style: const TextStyle(fontWeight: FontWeight.bold),
                ),
                style: ElevatedButton.styleFrom(
                  backgroundColor: kBrandRed,
                  foregroundColor: Colors.white,
                  disabledBackgroundColor: const Color(0xFF90A4AE),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildDescriptionCard() {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: cardDecoration(radius: 16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _sectionTitle(Icons.notes_rounded, 'Description'),
          const SizedBox(height: 10),
          Text(_description, style: const TextStyle(fontSize: 13, color: Color(0xFF444444), height: 1.4)),
        ],
      ),
    );
  }

  // ── Location card: always shows an embedded OSM preview when the report
  // has coordinates, plus a button to open the full-screen map. This no
  // longer depends on `showMapAction` — if coordinates exist, the map shows.
  Widget _buildLocationCard(BuildContext context) {
    final lat = _latitude;
    final lng = _longitude;
    final hasCoords = lat != null && lng != null;

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: cardDecoration(radius: 16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _sectionTitle(Icons.place_outlined, 'Location'),
          const SizedBox(height: 10),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Icon(Icons.location_on_outlined, color: Color(0xFFB71C1C), size: 18),
              const SizedBox(width: 8),
              Expanded(child: Text(_locationText, style: const TextStyle(fontSize: 13, color: Color(0xFF444444)))),
            ],
          ),
          if (hasCoords) ...[
            const SizedBox(height: 6),
            Text('${lat.toStringAsFixed(5)}, ${lng.toStringAsFixed(5)}',
                style: const TextStyle(fontSize: 11, color: Colors.grey)),
            const SizedBox(height: 14),
            ClipRRect(
              borderRadius: BorderRadius.circular(12),
              child: SizedBox(
                height: 180,
                child: Stack(
                  children: [
                    GestureDetector(
                      // tapping the preview also opens the full-screen map
                      onTap: () => _openMap(context),
                      child: AbsorbPointer(
                        // preview map is a static-feeling snapshot; use the
                        // full-screen page for actual pan/zoom interaction
                        absorbing: false,
                        child: FlutterMap(
                          options: MapOptions(
                            initialCenter: LatLng(lat, lng),
                            initialZoom: 16,
                            minZoom: 12,
                            maxZoom: 18,
                            cameraConstraint: CameraConstraint.contain(bounds: _lipaBounds),
                          ),
                          children: [
                            TileLayer(
                              urlTemplate: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                              userAgentPackageName: 'com.example.resq_lipa_mobile',
                            ),
                            MarkerLayer(
                              markers: [
                                Marker(
                                  point: LatLng(lat, lng),
                                  width: 40,
                                  height: 40,
                                  child: const Icon(Icons.location_pin, color: Color(0xFFB71C1C), size: 40),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),
                    ),
                    Positioned(
                      right: 8,
                      bottom: 8,
                      child: Material(
                        color: Colors.white,
                        shape: const CircleBorder(),
                        elevation: 2,
                        child: IconButton(
                          icon: const Icon(Icons.fullscreen, color: kBrandRed),
                          tooltip: 'Open full map',
                          onPressed: () => _openMap(context),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 10),
            SizedBox(
              width: double.infinity,
              height: 44,
              child: ElevatedButton.icon(
                onPressed: () => _openExternalMaps(context),
                icon: const Icon(Icons.open_in_new, size: 18),
                label: Text(
                  widget.canUpdateStatus ? 'Open Directions' : 'Open in Maps',
                  style: const TextStyle(fontWeight: FontWeight.bold),
                ),
                style: ElevatedButton.styleFrom(
                  backgroundColor: kBrandRed,
                  foregroundColor: Colors.white,
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                ),
              ),
            ),
            const SizedBox(height: 8),
            SizedBox(
              width: double.infinity,
              height: 42,
              child: OutlinedButton.icon(
                onPressed: () => _openMap(context),
                icon: Icon(widget.canUpdateStatus ? Icons.route_outlined : Icons.map_outlined, size: 18),
                label: Text(
                  widget.canUpdateStatus ? 'View Route & ETA' : 'View Full Map',
                  style: const TextStyle(fontWeight: FontWeight.bold),
                ),
                style: OutlinedButton.styleFrom(
                  foregroundColor: kBrandRed,
                  side: const BorderSide(color: kBrandRed),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                ),
              ),
            ),
          ] else ...[
            const SizedBox(height: 12),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.symmetric(vertical: 22),
              decoration: BoxDecoration(
                color: const Color(0xFFF5F5F5),
                borderRadius: BorderRadius.circular(12),
              ),
              child: const Center(
                child: Text('No GPS coordinates available for this report.',
                    style: TextStyle(fontSize: 12, color: Colors.grey)),
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildPhotosCard(BuildContext context) {
    final urls = _photoUrls;
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: cardDecoration(radius: 16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _sectionTitle(Icons.photo_library_outlined, 'Photos (${urls.length})'),
          const SizedBox(height: 12),
          GridView.builder(
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            itemCount: urls.length,
            gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
              crossAxisCount: 3,
              crossAxisSpacing: 8,
              mainAxisSpacing: 8,
            ),
            itemBuilder: (context, index) {
              final url = urls[index];
              return GestureDetector(
                onTap: () => _openPhoto(context, url),
                child: ClipRRect(
                  borderRadius: BorderRadius.circular(10),
                  child: Image.network(
                    url,
                    fit: BoxFit.cover,
                    loadingBuilder: (context, child, progress) {
                      if (progress == null) return child;
                      return Container(
                        color: const Color(0xFFF5F5F5),
                        child: const Center(
                          child: SizedBox(
                            width: 18, height: 18,
                            child: CircularProgressIndicator(strokeWidth: 2),
                          ),
                        ),
                      );
                    },
                    errorBuilder: (_, __, ___) => Container(
                      color: const Color(0xFFF5F5F5),
                      child: const Icon(Icons.broken_image, color: Colors.grey),
                    ),
                  ),
                ),
              );
            },
          ),
        ],
      ),
    );
  }

  Widget _buildReporterCard() {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: cardDecoration(radius: 16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _sectionTitle(Icons.person_outline, 'Reporter Info'),
          const SizedBox(height: 10),
          Row(
            children: [
              const Icon(Icons.person_outline, color: Colors.grey, size: 18),
              const SizedBox(width: 8),
              Text(_reporterName, style: const TextStyle(fontSize: 13, color: Color(0xFF444444))),
            ],
          ),
          const SizedBox(height: 8),
          Row(
            children: [
              const Icon(Icons.phone_outlined, color: Colors.grey, size: 18),
              const SizedBox(width: 8),
              Text(_reporterContact, style: const TextStyle(fontSize: 13, color: Color(0xFF444444))),
            ],
          ),
        ],
      ),
    );
  }
}

class ReportLocationMapPage extends StatefulWidget {
  final String title;
  final String locationText;
  final double latitude;
  final double longitude;
  final bool enableRouting;

  const ReportLocationMapPage({
    super.key,
    required this.title,
    required this.locationText,
    required this.latitude,
    required this.longitude,
    this.enableRouting = false,
  });

  @override
  State<ReportLocationMapPage> createState() => _ReportLocationMapPageState();
}

class _ReportLocationMapPageState extends State<ReportLocationMapPage> {
  final MapController _mapController = MapController();
  final Distance _distance = const Distance();
  LatLng? _officialPoint;
  List<LatLng> _routePoints = [];
  double? _routeDistanceMeters;
  double? _routeDurationSeconds;
  bool _isLoadingRoute = false;
  String? _routeError;

  @override
  void initState() {
    super.initState();
    if (widget.enableRouting) {
      WidgetsBinding.instance.addPostFrameCallback((_) => _loadRoute());
    }
  }

  bool _isInsideLipa(LatLng point) =>
      point.latitude >= _lipaSouthLat &&
      point.latitude <= _lipaNorthLat &&
      point.longitude >= _lipaWestLng &&
      point.longitude <= _lipaEastLng;

  Future<Position?> _getCurrentPosition() async {
    final serviceEnabled = await Geolocator.isLocationServiceEnabled();
    if (!serviceEnabled) {
      _showRouteError('Turn on location services to calculate route and ETA.');
      return null;
    }

    var permission = await Geolocator.checkPermission();
    if (permission == LocationPermission.denied) {
      permission = await Geolocator.requestPermission();
    }

    if (permission == LocationPermission.denied) {
      _showRouteError('Allow location access to calculate route and ETA.');
      return null;
    }

    if (permission == LocationPermission.deniedForever) {
      _showRouteError('Location permission is blocked. Enable it in phone settings.');
      return null;
    }

    return Geolocator.getCurrentPosition(
      desiredAccuracy: LocationAccuracy.high,
      timeLimit: const Duration(seconds: 15),
    );
  }

  Future<void> _loadRoute() async {
    if (_isLoadingRoute) return;

    setState(() {
      _isLoadingRoute = true;
      _routeError = null;
    });

    try {
      final position = await _getCurrentPosition();
      if (position == null) return;

      final officialPoint = LatLng(position.latitude, position.longitude);
      final reportPoint = LatLng(widget.latitude, widget.longitude);

      if (!_isInsideLipa(officialPoint)) {
        _useFallbackEta(
          officialPoint,
          reportPoint,
          'Your current location is outside the Lipa City map limit.',
        );
        return;
      }

      if (mounted) {
        setState(() => _officialPoint = officialPoint);
      }

      final uri = Uri.https(
        'router.project-osrm.org',
        '/route/v1/driving/${officialPoint.longitude},${officialPoint.latitude};${reportPoint.longitude},${reportPoint.latitude}',
        {
          'overview': 'full',
          'geometries': 'geojson',
          'steps': 'false',
        },
      );

      final response = await http.get(uri).timeout(const Duration(seconds: 15));
      final decoded = jsonDecode(response.body);

      if (response.statusCode == 200 &&
          decoded is Map<String, dynamic> &&
          decoded['routes'] is List &&
          (decoded['routes'] as List).isNotEmpty) {
        final route = (decoded['routes'] as List).first as Map<String, dynamic>;
        final geometry = route['geometry'] as Map<String, dynamic>?;
        final coordinates = geometry?['coordinates'] as List?;
        final routePoints = coordinates
                ?.map((item) {
                  if (item is! List || item.length < 2) return null;
                  final lng = double.tryParse(item[0].toString());
                  final lat = double.tryParse(item[1].toString());
                  if (lat == null || lng == null) return null;
                  return LatLng(lat, lng);
                })
                .whereType<LatLng>()
                .toList() ??
            [];

        if (routePoints.length >= 2) {
          setState(() {
            _officialPoint = officialPoint;
            _routePoints = routePoints;
            _routeDistanceMeters = double.tryParse(route['distance']?.toString() ?? '');
            _routeDurationSeconds = double.tryParse(route['duration']?.toString() ?? '');
            _routeError = null;
          });
          return;
        }
      }

      _useFallbackEta(officialPoint, reportPoint, 'Road route is unavailable. Showing estimated ETA.');
    } catch (_) {
      final current = _officialPoint;
      final reportPoint = LatLng(widget.latitude, widget.longitude);
      if (current != null) {
        _useFallbackEta(current, reportPoint, 'Route service is unavailable. Showing estimated ETA.');
      } else {
        _showRouteError('Unable to calculate route right now.');
      }
    } finally {
      if (mounted) {
        setState(() => _isLoadingRoute = false);
      }
    }
  }

  void _useFallbackEta(LatLng officialPoint, LatLng reportPoint, String message) {
    final straightDistance = _distance.as(LengthUnit.Meter, officialPoint, reportPoint);
    const assumedMetersPerSecond = 25 / 3.6;

    if (!mounted) return;
    setState(() {
      _officialPoint = officialPoint;
      _routePoints = [officialPoint, reportPoint];
      _routeDistanceMeters = straightDistance;
      _routeDurationSeconds = straightDistance / assumedMetersPerSecond;
      _routeError = message;
    });
  }

  void _showRouteError(String message) {
    if (!mounted) return;
    setState(() => _routeError = message);
  }

  String _formatDistance(double? meters) {
    if (meters == null) return 'N/A';
    if (meters < 1000) return '${meters.round()} m';
    return '${(meters / 1000).toStringAsFixed(1)} km';
  }

  String _formatDuration(double? seconds) {
    if (seconds == null) return 'N/A';
    final minutes = (seconds / 60).round();
    if (minutes < 60) return '$minutes min';
    final hours = minutes ~/ 60;
    final remainder = minutes % 60;
    return remainder == 0 ? '$hours hr' : '$hours hr $remainder min';
  }

  @override
  Widget build(BuildContext context) {
    final point = LatLng(widget.latitude, widget.longitude);
    final hasRoute = _routePoints.length >= 2;

    return Scaffold(
      appBar: gradientAppBar(
        title: widget.title,
        actions: [
          if (widget.enableRouting)
            IconButton(
              tooltip: 'Refresh route',
              onPressed: _isLoadingRoute ? null : _loadRoute,
              icon: _isLoadingRoute
                  ? const SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                    )
                  : const Icon(Icons.my_location),
            ),
        ],
      ),
      body: Stack(
        children: [
          FlutterMap(
            mapController: _mapController,
            options: MapOptions(
              initialCenter: point,
              initialZoom: widget.enableRouting ? 14 : 17,
              minZoom: 12,
              maxZoom: 18,
              cameraConstraint: CameraConstraint.contain(bounds: _lipaBounds),
            ),
            children: [
              TileLayer(
                urlTemplate: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                userAgentPackageName: 'com.example.resq_lipa_mobile',
              ),
              if (hasRoute)
                PolylineLayer(
                  polylines: [
                    Polyline(
                      points: _routePoints,
                      color: const Color(0xFF1976D2),
                      strokeWidth: 5,
                    ),
                  ],
                ),
              MarkerLayer(
                markers: [
                  if (_officialPoint != null)
                    Marker(
                      point: _officialPoint!,
                      width: 46,
                      height: 46,
                      child: Container(
                        decoration: BoxDecoration(
                          color: const Color(0xFF1976D2),
                          shape: BoxShape.circle,
                          border: Border.all(color: Colors.white, width: 3),
                          boxShadow: [
                            BoxShadow(color: Colors.black.withOpacity(0.20), blurRadius: 8),
                          ],
                        ),
                        child: const Icon(Icons.person_pin_circle, color: Colors.white, size: 26),
                      ),
                    ),
                  Marker(
                    point: point,
                    width: 52,
                    height: 52,
                    child: const Icon(Icons.location_pin, color: Color(0xFFB71C1C), size: 52),
                  ),
                ],
              ),
            ],
          ),
          Positioned(
            left: 16,
            right: 16,
            bottom: 20,
            child: Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(14),
                boxShadow: [
                  BoxShadow(color: Colors.black.withOpacity(0.14), blurRadius: 12, offset: const Offset(0, 4)),
                ],
              ),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Icon(Icons.location_on, color: Color(0xFFB71C1C), size: 22),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(widget.locationText,
                            style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: Color(0xFF1A2B4A))),
                        const SizedBox(height: 3),
                        Text('${widget.latitude.toStringAsFixed(5)}, ${widget.longitude.toStringAsFixed(5)}',
                            style: const TextStyle(fontSize: 11, color: Colors.grey)),
                        if (widget.enableRouting) ...[
                          const SizedBox(height: 10),
                          Container(
                            width: double.infinity,
                            padding: const EdgeInsets.all(10),
                            decoration: BoxDecoration(
                              color: const Color(0xFFEFF6FF),
                              borderRadius: BorderRadius.circular(10),
                            ),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  children: [
                                    const Icon(Icons.route_outlined, size: 18, color: Color(0xFF1976D2)),
                                    const SizedBox(width: 6),
                                    Expanded(
                                      child: Text(
                                        _isLoadingRoute
                                            ? 'Calculating route...'
                                            : 'ETA ${_formatDuration(_routeDurationSeconds)} • ${_formatDistance(_routeDistanceMeters)}',
                                        style: const TextStyle(
                                          fontSize: 13,
                                          fontWeight: FontWeight.w900,
                                          color: Color(0xFF1A2B4A),
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                                if (_routeError != null) ...[
                                  const SizedBox(height: 5),
                                  Text(
                                    _routeError!,
                                    style: const TextStyle(
                                      fontSize: 11,
                                      fontWeight: FontWeight.w600,
                                      color: Color(0xFF64748B),
                                    ),
                                  ),
                                ],
                              ],
                            ),
                          ),
                        ],
                      ],
                    ),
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
