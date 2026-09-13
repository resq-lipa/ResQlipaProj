import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:latlong2/latlong.dart';
import 'report_detail_page.dart';

// Falls back to the Lipa City center when there are no located incidents yet.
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

/// Shows every incident assigned to [barangay] as a pin on an OpenStreetMap
/// view. [incidents] is expected to be the same shape OfficialHomePage
/// already builds via `_mapReportToCard` — each entry has a `'report'` key
/// holding the full raw report map (so we can read latitude/longitude and
/// hand the whole thing to ReportDetailPage on tap).
class LiveMapPage extends StatefulWidget {
  final String barangay;
  final List<Map<String, dynamic>> incidents;
  final int? currentUserId;
  final VoidCallback? onStatusUpdated;

  const LiveMapPage({
    super.key,
    required this.barangay,
    required this.incidents,
    this.currentUserId,
    this.onStatusUpdated,
  });

  @override
  State<LiveMapPage> createState() => _LiveMapPageState();
}

class _LiveMapPageState extends State<LiveMapPage> {
  final MapController _mapController = MapController();
  Map<String, dynamic>? _selectedIncident;
  String _selectedCategory = 'All Categories';

  List<String> get _categoryOptions {
    final categories = widget.incidents
        .map((incident) => incident['type']?.toString() ?? '')
        .where((category) => category.trim().isNotEmpty)
        .toSet()
        .toList()
      ..sort();
    return ['All Categories', ...categories];
  }

  List<Map<String, dynamic>> get _filteredIncidents {
    if (_selectedCategory == 'All Categories') return widget.incidents;
    return widget.incidents
        .where((incident) => incident['type']?.toString() == _selectedCategory)
        .toList();
  }

  Color _categoryColor(String category) {
    final key = category.toLowerCase();
    if (key.contains('fire')) return const Color(0xFFE53935);
    if (key.contains('accident')) return const Color(0xFFF9A825);
    if (key.contains('medical')) return const Color(0xFFE91E63);
    if (key.contains('crime') || key.contains('theft')) return const Color(0xFF7B1FA2);
    if (key.contains('traffic')) return const Color(0xFFE64A19);
    if (key.contains('flood')) return const Color(0xFF0288D1);
    if (key.contains('earthquake')) return const Color(0xFF795548);
    if (key.contains('missing')) return const Color(0xFF00897B);
    if (key.contains('power')) return const Color(0xFFFB8C00);
    if (key.contains('hazard')) return const Color(0xFFD84315);
    if (key.contains('disaster')) return const Color(0xFF1976D2);
    return const Color(0xFF546E7A);
  }

  // Only incidents with valid, parseable coordinates can be plotted.
  List<_MappablePoint> get _points {
    final result = <_MappablePoint>[];
    for (final incident in _filteredIncidents) {
      final report = incident['report'];
      if (report is! Map<String, dynamic>) continue;
      final lat = double.tryParse(report['latitude']?.toString() ?? '');
      final lng = double.tryParse(report['longitude']?.toString() ?? '');
      if (lat == null || lng == null) continue;
      final point = LatLng(lat, lng);
      if (!_isInsideLipa(point)) continue;
      result.add(_MappablePoint(incident: incident, report: report, point: point));
    }
    return result;
  }

  LatLng _initialCenter(List<_MappablePoint> points) {
    if (points.isEmpty) return const LatLng(_lipaCenterLat, _lipaCenterLng);
    final avgLat = points.map((p) => p.point.latitude).reduce((a, b) => a + b) / points.length;
    final avgLng = points.map((p) => p.point.longitude).reduce((a, b) => a + b) / points.length;
    return LatLng(avgLat, avgLng);
  }

  void _openDetails(Map<String, dynamic> report) {
    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (_) => ReportDetailPage(
          report: report,
          showMapAction: true,
          canUpdateStatus: true,
          currentUserId: widget.currentUserId,
          onStatusUpdated: widget.onStatusUpdated,
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final points = _points;
    final center = _initialCenter(points);
    final missingCount = _filteredIncidents.length - points.length;

    return Scaffold(
      appBar: AppBar(
        backgroundColor: const Color(0xFFB42336),
        foregroundColor: Colors.white,
        elevation: 0,
        title: Text(
          widget.barangay.isEmpty ? 'Live Map' : 'Live Map · ${widget.barangay}',
          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
        ),
      ),
      body: Stack(
        children: [
          FlutterMap(
            mapController: _mapController,
            options: MapOptions(
              initialCenter: center,
              initialZoom: points.length <= 1 ? 16 : 14,
              minZoom: 12,
              maxZoom: 18,
              cameraConstraint: CameraConstraint.contain(bounds: _lipaBounds),
              onTap: (_, __) => setState(() => _selectedIncident = null),
            ),
            children: [
              TileLayer(
                urlTemplate: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                userAgentPackageName: 'com.example.resq_lipa_mobile',
              ),
              MarkerLayer(
                markers: points.map((p) {
                  final isSelected = _selectedIncident != null &&
                      identical(_selectedIncident, p.incident);
                  final pinColor = _categoryColor(
                    p.incident['type']?.toString() ?? 'Incident',
                  );
                  return Marker(
                    point: p.point,
                    width: isSelected ? 50 : 42,
                    height: isSelected ? 50 : 42,
                    child: GestureDetector(
                      onTap: () => setState(() => _selectedIncident = p.incident),
                      child: Icon(
                        Icons.location_pin,
                        color: pinColor,
                        size: isSelected ? 50 : 42,
                      ),
                    ),
                  );
                }).toList(),
              ),
            ],
          ),
          // Incident count badge
          Positioned(
            top: 12,
            left: 12,
            right: 12,
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              decoration: BoxDecoration(
                color: Colors.white.withOpacity(0.95),
                borderRadius: BorderRadius.circular(10),
                boxShadow: [BoxShadow(color: Colors.black.withOpacity(0.08), blurRadius: 6)],
              ),
              child: Row(
                children: [
                  Expanded(
                    child: DropdownButtonHideUnderline(
                      child: DropdownButton<String>(
                        value: _selectedCategory,
                        isExpanded: true,
                        icon: const Icon(Icons.keyboard_arrow_down, size: 18),
                        style: const TextStyle(
                          fontSize: 12,
                          color: Color(0xFF1A2B4A),
                          fontWeight: FontWeight.w700,
                        ),
                        items: _categoryOptions
                            .map((category) => DropdownMenuItem(
                                  value: category,
                                  child: Text(category, overflow: TextOverflow.ellipsis),
                                ))
                            .toList(),
                        onChanged: (value) {
                          if (value == null) return;
                          setState(() {
                            _selectedCategory = value;
                            _selectedIncident = null;
                          });
                        },
                      ),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Text(
                    '${points.length} on map',
                    style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: Color(0xFF1A2B4A)),
                  ),
                ],
              ),
            ),
          ),

          if (points.isNotEmpty) _buildCategoryLegend(points),

          // Empty state
          if (points.isEmpty)
            Positioned(
              top: 70,
              left: 16,
              right: 16,
              child: Center(
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                  decoration: BoxDecoration(
                    color: Colors.white.withOpacity(0.95),
                    borderRadius: BorderRadius.circular(14),
                    boxShadow: [BoxShadow(color: Colors.black.withOpacity(0.1), blurRadius: 8)],
                  ),
                  child: Text(
                    widget.incidents.isEmpty
                        ? 'No incidents reported for ${widget.barangay.isEmpty ? "your barangay" : widget.barangay} yet.'
                        : 'None of the ${_filteredIncidents.length} incident(s) here have GPS coordinates yet.',
                    textAlign: TextAlign.center,
                    style: const TextStyle(fontSize: 13, color: Color(0xFF1A2B4A)),
                  ),
                ),
              ),
            )
          else if (missingCount > 0)
            Positioned(
              bottom: _selectedIncident != null ? 190 : 20,
              left: 16,
              right: 16,
              child: Center(
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                  decoration: BoxDecoration(
                    color: Colors.black87,
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Text(
                    '$missingCount incident(s) not shown — missing GPS coordinates',
                    style: const TextStyle(fontSize: 11, color: Colors.white),
                  ),
                ),
              ),
            ),

          // Bottom card for the selected incident
          if (_selectedIncident != null) _buildSelectedCard(),
        ],
      ),
    );
  }

  Widget _buildCategoryLegend(List<_MappablePoint> points) {
    final visibleCategories = points
        .map((point) => point.incident['type']?.toString() ?? 'Incident')
        .where((category) => category.trim().isNotEmpty)
        .toSet()
        .toList()
      ..sort();

    return Positioned(
      left: 12,
      right: 12,
      bottom: _selectedIncident != null ? 190 : 20,
      child: SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        child: Row(
          children: visibleCategories.map((category) {
            return Container(
              margin: const EdgeInsets.only(right: 8),
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 7),
              decoration: BoxDecoration(
                color: Colors.white.withOpacity(0.95),
                borderRadius: BorderRadius.circular(18),
                boxShadow: [
                  BoxShadow(
                    color: Colors.black.withOpacity(0.08),
                    blurRadius: 6,
                  ),
                ],
              ),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Container(
                    width: 10,
                    height: 10,
                    decoration: BoxDecoration(
                      color: _categoryColor(category),
                      shape: BoxShape.circle,
                    ),
                  ),
                  const SizedBox(width: 6),
                  Text(
                    category,
                    style: const TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w700,
                      color: Color(0xFF1A2B4A),
                    ),
                  ),
                ],
              ),
            );
          }).toList(),
        ),
      ),
    );
  }

  Widget _buildSelectedCard() {
    final incident = _selectedIncident!;
    final report = incident['report'] as Map<String, dynamic>;

    return Positioned(
      left: 16,
      right: 16,
      bottom: 20,
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(14),
          boxShadow: [
            BoxShadow(color: Colors.black.withOpacity(0.15), blurRadius: 12, offset: const Offset(0, 4)),
          ],
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    incident['type']?.toString() ?? 'Incident',
                    style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 15, color: Color(0xFF1A2B4A)),
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
                IconButton(
                  icon: const Icon(Icons.close, size: 18, color: Colors.grey),
                  onPressed: () => setState(() => _selectedIncident = null),
                  padding: EdgeInsets.zero,
                  constraints: const BoxConstraints(),
                ),
              ],
            ),
            const SizedBox(height: 6),
            Text(
              incident['code']?.toString() ?? '',
              style: const TextStyle(fontSize: 12, color: Colors.grey),
            ),
            const SizedBox(height: 2),
            Text(
              'Reporter: ${incident['reporter'] ?? 'Anonymous'}  •  ${incident['time'] ?? ''}',
              style: const TextStyle(fontSize: 11, color: Colors.grey),
            ),
            const SizedBox(height: 10),
            SizedBox(
              width: double.infinity,
              height: 40,
              child: ElevatedButton.icon(
                onPressed: () => _openDetails(report),
                icon: const Icon(Icons.visibility_outlined, size: 16),
                label: const Text('View Details', style: TextStyle(fontWeight: FontWeight.w600, fontSize: 13)),
                style: ElevatedButton.styleFrom(
                  backgroundColor: const Color(0xFF1976D2),
                  foregroundColor: Colors.white,
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  elevation: 0,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _MappablePoint {
  final Map<String, dynamic> incident;
  final Map<String, dynamic> report;
  final LatLng point;
  _MappablePoint({required this.incident, required this.report, required this.point});
}
