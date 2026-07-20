import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:latlong2/latlong.dart';
import 'report_detail_page.dart';

// Falls back to the Lipa City center when there are no located incidents yet.
const double _lipaCenterLat = 13.9411;
const double _lipaCenterLng = 121.1631;

/// Shows every incident assigned to [barangay] as a pin on an OpenStreetMap
/// view. [incidents] is expected to be the same shape OfficialHomePage
/// already builds via `_mapReportToCard` — each entry has a `'report'` key
/// holding the full raw report map (so we can read latitude/longitude and
/// hand the whole thing to ReportDetailPage on tap).
class LiveMapPage extends StatefulWidget {
  final String barangay;
  final List<Map<String, dynamic>> incidents;

  const LiveMapPage({
    super.key,
    required this.barangay,
    required this.incidents,
  });

  @override
  State<LiveMapPage> createState() => _LiveMapPageState();
}

class _LiveMapPageState extends State<LiveMapPage> {
  final MapController _mapController = MapController();
  Map<String, dynamic>? _selectedIncident;

  // Only incidents with valid, parseable coordinates can be plotted.
  List<_MappablePoint> get _points {
    final result = <_MappablePoint>[];
    for (final incident in widget.incidents) {
      final report = incident['report'];
      if (report is! Map<String, dynamic>) continue;
      final lat = double.tryParse(report['latitude']?.toString() ?? '');
      final lng = double.tryParse(report['longitude']?.toString() ?? '');
      if (lat == null || lng == null) continue;
      result.add(_MappablePoint(incident: incident, report: report, point: LatLng(lat, lng)));
    }
    return result;
  }

  String _statusOf(Map<String, dynamic> report) {
    final s = (report['status'] ?? 'pending').toString().toLowerCase();
    if (s.contains('progress') || s == 'responding') return 'In Progress';
    if (s.contains('resolve')) return 'Resolved';
    if (s.contains('reject') || s.contains('cancel')) return 'Rejected';
    return 'Pending';
  }

  Color _statusColor(String status) {
    switch (status) {
      case 'In Progress': return const Color(0xFF1976D2);
      case 'Resolved':    return const Color(0xFF388E3C);
      case 'Rejected':    return const Color(0xFFB71C1C);
      default:            return const Color(0xFFF9A825); // pending
    }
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
        builder: (_) => ReportDetailPage(report: report, showMapAction: true),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final points = _points;
    final center = _initialCenter(points);
    final missingCount = widget.incidents.length - points.length;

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
              onTap: (_, __) => setState(() => _selectedIncident = null),
            ),
            children: [
              TileLayer(
                urlTemplate: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                userAgentPackageName: 'com.example.resq_lipa_mobile',
              ),
              MarkerLayer(
                markers: points.map((p) {
                  final status = _statusOf(p.report);
                  final color = _statusColor(status);
                  final isSelected = _selectedIncident != null &&
                      identical(_selectedIncident, p.incident);
                  return Marker(
                    point: p.point,
                    width: isSelected ? 50 : 42,
                    height: isSelected ? 50 : 42,
                    child: GestureDetector(
                      onTap: () => setState(() => _selectedIncident = p.incident),
                      child: Icon(
                        Icons.location_pin,
                        color: color,
                        size: isSelected ? 50 : 42,
                      ),
                    ),
                  );
                }).toList(),
              ),
            ],
          ),

          // Status legend
          Positioned(
            top: 12,
            left: 12,
            child: _buildLegend(),
          ),

          // Incident count badge
          Positioned(
            top: 12,
            right: 12,
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              decoration: BoxDecoration(
                color: Colors.white.withOpacity(0.95),
                borderRadius: BorderRadius.circular(10),
                boxShadow: [BoxShadow(color: Colors.black.withOpacity(0.08), blurRadius: 6)],
              ),
              child: Text(
                '${points.length} on map',
                style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: Color(0xFF1A2B4A)),
              ),
            ),
          ),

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
                        : 'None of the ${widget.incidents.length} incident(s) here have GPS coordinates yet.',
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

  Widget _buildLegend() {
    Widget dot(Color c, String label) => Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(width: 10, height: 10, decoration: BoxDecoration(color: c, shape: BoxShape.circle)),
            const SizedBox(width: 6),
            Text(label, style: const TextStyle(fontSize: 11, color: Color(0xFF444444))),
          ],
        );

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
      decoration: BoxDecoration(
        color: Colors.white.withOpacity(0.95),
        borderRadius: BorderRadius.circular(10),
        boxShadow: [BoxShadow(color: Colors.black.withOpacity(0.08), blurRadius: 6)],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisSize: MainAxisSize.min,
        children: [
          dot(const Color(0xFFF9A825), 'Pending'),
          const SizedBox(height: 4),
          dot(const Color(0xFF1976D2), 'In Progress'),
          const SizedBox(height: 4),
          dot(const Color(0xFF388E3C), 'Resolved'),
          const SizedBox(height: 4),
          dot(const Color(0xFFB71C1C), 'Rejected'),
        ],
      ),
    );
  }

  Widget _buildSelectedCard() {
    final incident = _selectedIncident!;
    final report = incident['report'] as Map<String, dynamic>;
    final status = _statusOf(report);
    final color = _statusColor(status);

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
                const SizedBox(width: 8),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                  decoration: BoxDecoration(color: color, borderRadius: BorderRadius.circular(20)),
                  child: Text(status,
                      style: const TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.bold)),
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