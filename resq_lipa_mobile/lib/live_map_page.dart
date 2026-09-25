import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:latlong2/latlong.dart';
import 'report_detail_page.dart';
import 'services/live_sync_service.dart';
import 'services/map_service.dart';
import 'widgets/app_ui.dart';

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

/// Incidents for [barangay] on an OpenStreetMap view, with the official's
/// own location, road directions to a selected incident, and barangay
/// boundaries. [incidents] is the same shape OfficialHomePage builds via
/// `_mapReportToCard` (each entry's `'report'` key holds the raw report).
/// When [loadIncidents] is given, the map reloads itself on live updates.
class LiveMapPage extends StatefulWidget {
  final String barangay;
  final List<Map<String, dynamic>> incidents;
  final Future<List<Map<String, dynamic>>> Function()? loadIncidents;
  final int? currentUserId;
  final VoidCallback? onStatusUpdated;

  const LiveMapPage({
    super.key,
    required this.barangay,
    required this.incidents,
    this.loadIncidents,
    this.currentUserId,
    this.onStatusUpdated,
  });

  @override
  State<LiveMapPage> createState() => _LiveMapPageState();
}

class _LiveMapPageState extends State<LiveMapPage> {
  final MapController _mapController = MapController();
  late List<Map<String, dynamic>> _incidents = widget.incidents;
  Map<String, dynamic>? _selectedIncident;
  String _selectedCategory = 'All Categories';
  bool _activeOnly = false;

  LatLng? _myLocation;
  bool _locating = false;
  MapRoute? _route;
  bool _routing = false;
  List<BarangayShape> _boundaries = const [];
  bool _showBoundaries = true;

  @override
  void initState() {
    super.initState();
    LiveSyncService.instance.reports.addListener(_reload);
    MapService.barangayBoundaries().then((shapes) {
      if (mounted) setState(() => _boundaries = shapes);
    });
  }

  @override
  void dispose() {
    LiveSyncService.instance.reports.removeListener(_reload);
    super.dispose();
  }

  Future<void> _reload() async {
    final load = widget.loadIncidents;
    if (load == null) return;
    try {
      final fresh = await load();
      if (!mounted) return;
      setState(() {
        _incidents = fresh;
        // Keep the selection if that report is still here.
        final selectedId = _selectedIncident?['id'];
        _selectedIncident = fresh.where((i) => i['id'] == selectedId).firstOrNull;
        if (_selectedIncident == null) _route = null;
      });
    } catch (_) {
      // Keep the current pins; the next change will try again.
    }
  }

  List<String> get _categoryOptions {
    final categories = _incidents
        .map((incident) => incident['type']?.toString() ?? '')
        .where((category) => category.trim().isNotEmpty)
        .toSet()
        .toList()
      ..sort();
    return ['All Categories', ...categories];
  }

  bool _isActive(Map<String, dynamic> incident) =>
      const ['pending', 'reviewing'].contains(incident['status']?.toString().toLowerCase() ?? 'pending');

  List<Map<String, dynamic>> get _filteredIncidents => _incidents
      .where((i) => _selectedCategory == 'All Categories' || i['type']?.toString() == _selectedCategory)
      .where((i) => !_activeOnly || _isActive(i))
      .toList();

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

  void _showMessage(String message) {
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(SnackBar(content: Text(message)));
  }

  Future<LatLng?> _locate({bool moveMap = true}) async {
    setState(() => _locating = true);
    try {
      final here = await MapService.currentLocation();
      if (!mounted) return null;
      setState(() => _myLocation = here);
      if (moveMap) {
        if (_isInsideLipa(here)) {
          _mapController.move(here, 16);
        } else {
          _showMessage('You appear to be outside Lipa City, so the map stays on the city.');
        }
      }
      return here;
    } catch (e) {
      if (mounted) _showMessage(e.toString().replaceFirst('Exception: ', ''));
      return null;
    } finally {
      if (mounted) setState(() => _locating = false);
    }
  }

  Future<void> _directionsTo(_MappablePoint target) async {
    setState(() => _routing = true);
    try {
      final from = _myLocation ?? await _locate(moveMap: false);
      if (from == null) return;
      final route = await MapService.route(from, target.point);
      if (!mounted) return;
      setState(() => _route = route);
      _mapController.fitCamera(CameraFit.coordinates(
        coordinates: [from, target.point, ...route.points],
        padding: const EdgeInsets.fromLTRB(40, 90, 40, 260),
      ));
    } catch (e) {
      if (mounted) _showMessage(e.toString().replaceFirst('Exception: ', ''));
    } finally {
      if (mounted) setState(() => _routing = false);
    }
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

  List<Polygon> _boundaryPolygons() {
    final own = widget.barangay.trim().toLowerCase();
    return [
      for (final shape in _boundaries)
        for (final ring in shape.rings)
          Polygon(
            points: ring,
            isFilled: true,
            color: shape.name.toLowerCase() == own ? kBrandRed.withOpacity(0.10) : Colors.transparent,
            borderColor: shape.name.toLowerCase() == own ? kBrandRed : kBrandDark.withOpacity(0.45),
            borderStrokeWidth: shape.name.toLowerCase() == own ? 2.5 : 1,
          ),
    ];
  }

  @override
  Widget build(BuildContext context) {
    final points = _points;
    final center = _initialCenter(points);
    final missingCount = _filteredIncidents.length - points.length;
    final selected = _selectedIncident == null
        ? null
        : points.where((p) => identical(p.incident, _selectedIncident)).firstOrNull;
    final bottomInset = selected != null ? 230.0 : 20.0;

    return Scaffold(
      appBar: gradientAppBar(
        title: widget.barangay.isEmpty ? 'Live Map' : 'Live Map · ${widget.barangay}',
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
              onTap: (_, __) => setState(() {
                _selectedIncident = null;
                _route = null;
              }),
            ),
            children: [
              TileLayer(
                urlTemplate: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                userAgentPackageName: 'com.example.resq_lipa_mobile',
              ),
              if (_showBoundaries && _boundaries.isNotEmpty) PolygonLayer(polygons: _boundaryPolygons()),
              if (_route != null)
                PolylineLayer(polylines: [
                  Polyline(points: _route!.points, strokeWidth: 6, color: kBrandRed.withOpacity(0.85)),
                ]),
              MarkerLayer(
                markers: [
                  ...points.map((p) {
                    final isSelected = selected != null && identical(selected.incident, p.incident);
                    final style = categoryStyle(p.incident['type']?.toString() ?? 'Incident');
                    final size = isSelected ? 46.0 : 36.0;
                    return Marker(
                      point: p.point,
                      width: size,
                      height: size,
                      child: GestureDetector(
                        onTap: () => setState(() {
                          _selectedIncident = p.incident;
                          _route = null;
                        }),
                        child: Opacity(
                          opacity: _isActive(p.incident) ? 1 : 0.55,
                          child: Container(
                            decoration: BoxDecoration(
                              color: style.color,
                              shape: BoxShape.circle,
                              border: Border.all(color: Colors.white, width: 3),
                              boxShadow: [BoxShadow(color: Colors.black.withOpacity(0.3), blurRadius: 6)],
                            ),
                            child: Icon(style.icon, color: Colors.white, size: size * 0.5),
                          ),
                        ),
                      ),
                    );
                  }),
                  if (_myLocation != null)
                    Marker(
                      point: _myLocation!,
                      width: 26,
                      height: 26,
                      child: Container(
                        decoration: BoxDecoration(
                          color: const Color(0xFF2563EB),
                          shape: BoxShape.circle,
                          border: Border.all(color: Colors.white, width: 3),
                          boxShadow: [BoxShadow(color: const Color(0xFF2563EB).withOpacity(0.35), blurRadius: 10, spreadRadius: 4)],
                        ),
                      ),
                    ),
                ],
              ),
            ],
          ),

          // Filters
          Positioned(top: 12, left: 12, right: 12, child: _buildFilterBar(points.length)),

          // Map buttons
          Positioned(
            right: 12,
            bottom: bottomInset + 44,
            child: Column(
              children: [
                if (_boundaries.isNotEmpty)
                  _mapButton(
                    icon: _showBoundaries ? Icons.layers : Icons.layers_outlined,
                    tooltip: 'Barangay boundaries',
                    onTap: () => setState(() => _showBoundaries = !_showBoundaries),
                  ),
                const SizedBox(height: 10),
                _mapButton(
                  icon: Icons.my_location,
                  tooltip: 'My location',
                  busy: _locating,
                  onTap: _locate,
                ),
              ],
            ),
          ),

          if (points.isNotEmpty) _buildCategoryLegend(points, bottomInset),

          // Empty state
          if (points.isEmpty)
            Positioned(
              top: 80,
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
                    _incidents.isEmpty
                        ? 'No incidents reported for ${widget.barangay.isEmpty ? "your barangay" : widget.barangay} yet.'
                        : _filteredIncidents.isEmpty
                            ? 'No incidents match these filters.'
                            : 'None of the ${_filteredIncidents.length} incident(s) here have GPS coordinates yet.',
                    textAlign: TextAlign.center,
                    style: const TextStyle(fontSize: 13, color: kInk),
                  ),
                ),
              ),
            )
          else if (missingCount > 0 && selected == null)
            Positioned(
              top: 72,
              left: 16,
              right: 16,
              child: Center(
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                  decoration: BoxDecoration(color: Colors.black87, borderRadius: BorderRadius.circular(20)),
                  child: Text(
                    '$missingCount incident(s) not shown — missing GPS coordinates',
                    style: const TextStyle(fontSize: 11, color: Colors.white),
                  ),
                ),
              ),
            ),

          if (selected != null) _buildSelectedCard(selected),
        ],
      ),
    );
  }

  Widget _mapButton({required IconData icon, required String tooltip, required VoidCallback onTap, bool busy = false}) {
    return Material(
      color: Colors.white,
      shape: const CircleBorder(),
      elevation: 4,
      child: IconButton(
        tooltip: tooltip,
        onPressed: busy ? null : onTap,
        icon: busy
            ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2.5, color: kBrandRed))
            : Icon(icon, color: kInk),
      ),
    );
  }

  Widget _buildFilterBar(int shown) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
      decoration: BoxDecoration(
        color: Colors.white.withOpacity(0.96),
        borderRadius: BorderRadius.circular(12),
        boxShadow: [BoxShadow(color: Colors.black.withOpacity(0.08), blurRadius: 6)],
      ),
      child: Row(
        children: [
          Expanded(
            child: DropdownButtonHideUnderline(
              child: DropdownButton<String>(
                value: _categoryOptions.contains(_selectedCategory) ? _selectedCategory : 'All Categories',
                isExpanded: true,
                icon: const Icon(Icons.keyboard_arrow_down, size: 18),
                style: const TextStyle(fontSize: 12, color: kInk, fontWeight: FontWeight.w700),
                items: _categoryOptions
                    .map((category) => DropdownMenuItem(value: category, child: Text(category, overflow: TextOverflow.ellipsis)))
                    .toList(),
                onChanged: (value) {
                  if (value == null) return;
                  setState(() {
                    _selectedCategory = value;
                    _selectedIncident = null;
                    _route = null;
                  });
                },
              ),
            ),
          ),
          const SizedBox(width: 8),
          FilterChip(
            label: const Text('Active only', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700)),
            selected: _activeOnly,
            selectedColor: kBrandRed.withOpacity(0.15),
            checkmarkColor: kBrandRed,
            visualDensity: VisualDensity.compact,
            onSelected: (value) => setState(() {
              _activeOnly = value;
              _selectedIncident = null;
              _route = null;
            }),
          ),
          const SizedBox(width: 8),
          Text('$shown on map', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: kInk)),
        ],
      ),
    );
  }

  Widget _buildCategoryLegend(List<_MappablePoint> points, double bottomInset) {
    final visibleCategories = points
        .map((point) => point.incident['type']?.toString() ?? 'Incident')
        .where((category) => category.trim().isNotEmpty)
        .toSet()
        .toList()
      ..sort();

    return Positioned(
      left: 12,
      right: 70,
      bottom: bottomInset,
      child: SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        child: Row(
          children: visibleCategories.map((category) {
            final style = categoryStyle(category);
            return Container(
              margin: const EdgeInsets.only(right: 8),
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
              decoration: BoxDecoration(
                color: Colors.white.withOpacity(0.95),
                borderRadius: BorderRadius.circular(18),
                boxShadow: [BoxShadow(color: Colors.black.withOpacity(0.08), blurRadius: 6)],
              ),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Icon(style.icon, size: 14, color: style.color),
                  const SizedBox(width: 5),
                  Text(category, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: kInk)),
                ],
              ),
            );
          }).toList(),
        ),
      ),
    );
  }

  Widget _buildSelectedCard(_MappablePoint selected) {
    final incident = selected.incident;
    final status = incident['status']?.toString() ?? 'pending';
    final chipColor = statusColor(status);

    return Positioned(
      left: 16,
      right: 16,
      bottom: 20,
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(14),
          boxShadow: [BoxShadow(color: Colors.black.withOpacity(0.15), blurRadius: 12, offset: const Offset(0, 4))],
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
                    style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 15, color: kInk),
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                  decoration: BoxDecoration(color: chipColor.withOpacity(0.12), borderRadius: BorderRadius.circular(999)),
                  child: Text(statusLabel(status), style: TextStyle(color: chipColor, fontSize: 11, fontWeight: FontWeight.w800)),
                ),
                const SizedBox(width: 6),
                InkWell(
                  onTap: () => setState(() {
                    _selectedIncident = null;
                    _route = null;
                  }),
                  child: const Icon(Icons.close, size: 18, color: Colors.grey),
                ),
              ],
            ),
            const SizedBox(height: 4),
            Text('${incident['code'] ?? ''}  •  ${incident['reporter'] ?? 'Anonymous'}  •  ${incident['time'] ?? ''}',
                style: const TextStyle(fontSize: 11, color: Colors.grey), overflow: TextOverflow.ellipsis),
            if (_route != null) ...[
              const SizedBox(height: 8),
              Row(
                children: [
                  const Icon(Icons.directions_car, size: 16, color: kBrandRed),
                  const SizedBox(width: 6),
                  Expanded(
                    child: Text(_route!.summary, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: kInk)),
                  ),
                  TextButton(
                    onPressed: () => MapService.openExternalDirections(selected.point, from: _myLocation),
                    child: const Text('Google Maps', style: TextStyle(fontSize: 12, color: kBrandRed)),
                  ),
                ],
              ),
            ],
            const SizedBox(height: 10),
            Row(
              children: [
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: _routing ? null : () => _directionsTo(selected),
                    icon: _routing
                        ? const SizedBox(width: 14, height: 14, child: CircularProgressIndicator(strokeWidth: 2))
                        : const Icon(Icons.directions, size: 16),
                    label: Text(_route == null ? 'Directions' : 'Update route', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13)),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: kBrandRed,
                      side: const BorderSide(color: kBrandRed),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: ElevatedButton.icon(
                    onPressed: () => _openDetails(selected.report),
                    icon: const Icon(Icons.visibility_outlined, size: 16),
                    label: const Text('View Details', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 13)),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: kBrandRed,
                      foregroundColor: Colors.white,
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                      elevation: 0,
                    ),
                  ),
                ),
              ],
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
