import 'dart:convert';

import 'package:flutter/services.dart' show rootBundle;
import 'package:latlong2/latlong.dart';

class BarangayShape {
  const BarangayShape({required this.name, required this.rings, required this.center});

  final String name;

  /// Outer rings only (one per polygon part).
  final List<List<LatLng>> rings;

  /// Middle of the barangay's bounding box.
  final LatLng center;
}

/// Lipa City's 72 barangay boundaries, bundled with the app so they work
/// offline (assets/geo/lipa-barangays.geojson — the same file the server
/// publishes at /geo/lipa-barangays.geojson; update both together).
class LipaGeo {
  static const String _asset = 'assets/geo/lipa-barangays.geojson';

  // Rough box around the city, used only if the boundaries failed to load.
  static const double _north = 14.0200, _south = 13.8750, _west = 121.0950, _east = 121.2450;

  static List<BarangayShape> _barangays = const [];
  static Future<void>? _loading;

  static List<BarangayShape> get barangays => _barangays;

  /// Loads the boundaries once; safe to call repeatedly.
  static Future<void> load() => _loading ??= _load();

  static Future<void> _load() async {
    try {
      final data = jsonDecode(await rootBundle.loadString(_asset)) as Map<String, dynamic>;
      _barangays = (data['features'] as List).map((f) {
        final feature = f as Map<String, dynamic>;
        final geometry = feature['geometry'] as Map<String, dynamic>;
        final parts = geometry['type'] == 'MultiPolygon'
            ? (geometry['coordinates'] as List)
            : [geometry['coordinates'] as List];
        final rings = parts
            .map((polygon) => ((polygon as List).first as List)
                .map((c) => LatLng((c[1] as num).toDouble(), (c[0] as num).toDouble()))
                .toList())
            .toList();
        return BarangayShape(
          name: (feature['properties']?['name'] ?? '').toString(),
          rings: rings,
          center: _interiorPoint(rings),
        );
      }).toList();
    } catch (_) {
      _barangays = const [];
    }
  }

  /// The barangay containing [point], or null when it is outside Lipa City.
  static String? barangayAt(LatLng point) {
    for (final barangay in _barangays) {
      for (final ring in barangay.rings) {
        if (_inRing(point, ring)) return barangay.name;
      }
    }
    return null;
  }

  /// True inside the real city limits (falls back to a box if the
  /// boundaries could not be loaded).
  static bool isInsideLipa(LatLng point) {
    if (_barangays.isEmpty) {
      return point.latitude >= _south && point.latitude <= _north && point.longitude >= _west && point.longitude <= _east;
    }
    return barangayAt(point) != null;
  }

  /// Barangays whose name contains [query] (case-insensitive), best first.
  static List<BarangayShape> search(String query) {
    final q = _normalize(query);
    if (q.length < 2) return const [];
    final matches = _barangays.where((b) => _normalize(b.name).contains(q)).toList()
      ..sort((a, b) {
        final aStarts = _normalize(a.name).startsWith(q) ? 0 : 1;
        final bStarts = _normalize(b.name).startsWith(q) ? 0 : 1;
        return aStarts != bStarts ? aStarts - bStarts : a.name.compareTo(b.name);
      });
    return matches;
  }

  /// The barangay named somewhere in free text such as "Brgy. Kayumanggi,
  /// Lipa City" (longest name first, so "Pagolingin East" beats "Pagolingin").
  static BarangayShape? findInText(String text) {
    final t = _normalize(text);
    final byLength = [..._barangays]..sort((a, b) => b.name.length.compareTo(a.name.length));
    for (final barangay in byLength) {
      if (t.contains(_normalize(barangay.name))) return barangay;
    }
    return null;
  }

  static String _normalize(String s) =>
      s.toLowerCase().replaceAll('ñ', 'n').replaceAll(RegExp(r'\b(barangay|brgy|bgy)\b\.?'), '').replaceAll(RegExp(r'[^a-z0-9]'), '');

  // The middle of the bounding box, or (for odd shapes where that falls
  // outside) the closest point to it on a grid that is inside. Matches
  // BarangayBoundaryService::interiorPoint on the server.
  static LatLng _interiorPoint(List<List<LatLng>> rings) {
    final all = rings.expand((r) => r);
    final minLat = all.map((p) => p.latitude).reduce((a, b) => a < b ? a : b);
    final maxLat = all.map((p) => p.latitude).reduce((a, b) => a > b ? a : b);
    final minLng = all.map((p) => p.longitude).reduce((a, b) => a < b ? a : b);
    final maxLng = all.map((p) => p.longitude).reduce((a, b) => a > b ? a : b);
    bool inside(LatLng p) => rings.any((ring) => _inRing(p, ring));

    final mid = LatLng((minLat + maxLat) / 2, (minLng + maxLng) / 2);
    if (inside(mid)) return mid;

    LatLng? best;
    var bestDistance = double.infinity;
    for (var i = 1; i < 20; i++) {
      for (var j = 1; j < 20; j++) {
        final p = LatLng(minLat + (maxLat - minLat) * j / 20, minLng + (maxLng - minLng) * i / 20);
        final dLat = p.latitude - mid.latitude, dLng = p.longitude - mid.longitude;
        final distance = dLat * dLat + dLng * dLng;
        if (distance < bestDistance && inside(p)) {
          best = p;
          bestDistance = distance;
        }
      }
    }
    return best ?? mid;
  }

  // Ray casting.
  static bool _inRing(LatLng p, List<LatLng> ring) {
    var inside = false;
    for (var i = 0, j = ring.length - 1; i < ring.length; j = i++) {
      final xi = ring[i].longitude, yi = ring[i].latitude;
      final xj = ring[j].longitude, yj = ring[j].latitude;
      if (((yi > p.latitude) != (yj > p.latitude)) &&
          (p.longitude < (xj - xi) * (p.latitude - yi) / ((yj - yi) == 0 ? 1e-12 : (yj - yi)) + xi)) {
        inside = !inside;
      }
    }
    return inside;
  }
}
