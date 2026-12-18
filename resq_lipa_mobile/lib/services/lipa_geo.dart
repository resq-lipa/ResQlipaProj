import 'dart:convert';

import 'package:flutter/services.dart' show rootBundle;
import 'package:flutter_map/flutter_map.dart' show LatLngBounds;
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
  static const String _cityAsset = 'assets/geo/lipa-city.geojson';

  // The city's full extent from the boundary file, used only if the
  // boundaries failed to load.
  static const double _north = 14.0306, _south = 13.8611, _west = 121.0644, _east = 121.2731;

  /// How far maps can be moved: the whole city plus a margin, so far corners
  /// such as the tips of San Lucas or Talisay can be reached. Pins are still
  /// checked against the real city limits with [isInsideLipa].
  static final LatLngBounds mapBounds = LatLngBounds(
    const LatLng(_south - 0.03, _west - 0.03),
    const LatLng(_north + 0.03, _east + 0.03),
  );

  /// Where the center of a map can go (the location picker's pin).
  static final LatLngBounds pinBounds = LatLngBounds(
    const LatLng(_south - 0.005, _west - 0.005),
    const LatLng(_north + 0.005, _east + 0.005),
  );

  static const LatLng cityCenter = LatLng(13.9411, 121.1631);

  static List<BarangayShape> _barangays = const [];
  static List<LatLng> _cityOutline = const [];

  // Other spellings people use, normalized => official name. Same list as
  // BarangayRoutingService::ALIASES on the server.
  static const Map<String, String> _aliases = {
    'marawoy': 'Marauoy',
    'inosluban': 'Inosloban',
    'sansebastian': 'San Sebastian (Balagbag)',
    'balagbag': 'San Sebastian (Balagbag)',
  };

  /// The official names in natural order ("Poblacion Barangay 2" before
  /// "Poblacion Barangay 10"), for dropdowns.
  static List<String> namesInOrder() {
    final names = _barangays.map((b) => b.name).toList();
    names.sort(_naturalCompare);
    return names;
  }

  static int _naturalCompare(String a, String b) {
    final re = RegExp(r'(\d+)|(\D+)');
    final pa = re.allMatches(a.toLowerCase()).map((m) => m.group(0)!).toList();
    final pb = re.allMatches(b.toLowerCase()).map((m) => m.group(0)!).toList();
    for (var i = 0; i < pa.length && i < pb.length; i++) {
      final na = int.tryParse(pa[i]), nb = int.tryParse(pb[i]);
      final c = (na != null && nb != null) ? na.compareTo(nb) : pa[i].compareTo(pb[i]);
      if (c != 0) return c;
    }
    return pa.length.compareTo(pb.length);
  }
  static Future<void>? _loading;

  static List<BarangayShape> get barangays => _barangays;

  /// The city limit as one ring, for shading everything outside it.
  static List<LatLng> get cityOutline => _cityOutline;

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
    try {
      final city = jsonDecode(await rootBundle.loadString(_cityAsset)) as Map<String, dynamic>;
      final ring = (city['features'] as List).first['geometry']['coordinates'].first as List;
      _cityOutline = ring.map((c) => LatLng((c[1] as num).toDouble(), (c[0] as num).toDouble())).toList();
    } catch (_) {
      _cityOutline = const [];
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
    final aliased = _aliases.entries.where((e) => e.key.contains(q)).map((e) => e.value).toSet();
    final matches = _barangays.where((b) => _normalize(b.name).contains(q) || aliased.contains(b.name)).toList()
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
    for (final alias in _aliases.entries) {
      if (t.contains(alias.key)) return _barangays.where((b) => b.name == alias.value).firstOrNull;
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
