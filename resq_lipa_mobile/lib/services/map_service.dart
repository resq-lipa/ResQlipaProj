import 'dart:convert';

import 'package:geolocator/geolocator.dart';
import 'package:http/http.dart' as http;
import 'package:latlong2/latlong.dart';
import 'package:url_launcher/url_launcher.dart';

import '../config.dart';

class MapRoute {
  const MapRoute({required this.points, required this.distanceMeters, required this.durationSeconds});

  final List<LatLng> points;
  final double distanceMeters;
  final double durationSeconds;

  String get summary {
    final km = (distanceMeters / 1000).toStringAsFixed(1);
    final minutes = (durationSeconds / 60).round().clamp(1, 100000);
    return '$km km · about $minutes min by car';
  }
}

class BarangayShape {
  const BarangayShape({required this.name, required this.rings});

  final String name;

  /// Outer rings only (one per polygon part).
  final List<List<LatLng>> rings;
}

/// Location, road routing and barangay boundaries for the maps.
class MapService {
  static List<BarangayShape>? _boundaries;
  static bool _boundariesMissing = false;

  /// The phone's current position, asking for permission if needed.
  /// Throws an Exception with a message fit to show the user.
  static Future<LatLng> currentLocation() async {
    if (!await Geolocator.isLocationServiceEnabled()) {
      throw Exception('Turn on Location on your phone to see where you are.');
    }
    var permission = await Geolocator.checkPermission();
    if (permission == LocationPermission.denied) {
      permission = await Geolocator.requestPermission();
    }
    if (permission == LocationPermission.denied || permission == LocationPermission.deniedForever) {
      throw Exception('Allow location access for ResQ-Lipa to see where you are.');
    }
    final position = await Geolocator.getCurrentPosition(desiredAccuracy: LocationAccuracy.high)
        .timeout(const Duration(seconds: 20));
    return LatLng(position.latitude, position.longitude);
  }

  /// Road route by car from the public OSRM server.
  static Future<MapRoute> route(LatLng from, LatLng to) async {
    final uri = Uri.parse(
      'https://router.project-osrm.org/route/v1/driving/'
      '${from.longitude},${from.latitude};${to.longitude},${to.latitude}'
      '?overview=full&geometries=geojson',
    );
    final response = await http.get(uri, headers: {'User-Agent': 'ResQ-Lipa'}).timeout(const Duration(seconds: 15));
    final body = jsonDecode(response.body) as Map<String, dynamic>;
    final routes = body['routes'] as List?;
    if (response.statusCode != 200 || routes == null || routes.isEmpty) {
      throw Exception('No road route was found to this location.');
    }
    final first = routes.first as Map<String, dynamic>;
    final coords = (first['geometry']['coordinates'] as List)
        .map((c) => LatLng((c[1] as num).toDouble(), (c[0] as num).toDouble()))
        .toList();
    return MapRoute(
      points: coords,
      distanceMeters: (first['distance'] as num).toDouble(),
      durationSeconds: (first['duration'] as num).toDouble(),
    );
  }

  /// Opens Google Maps (or the browser) with directions to [to].
  static Future<void> openExternalDirections(LatLng to, {LatLng? from}) {
    final origin = from != null ? '&origin=${from.latitude},${from.longitude}' : '';
    return launchUrl(
      Uri.parse('https://www.google.com/maps/dir/?api=1$origin&destination=${to.latitude},${to.longitude}'),
      mode: LaunchMode.externalApplication,
    );
  }

  /// Barangay polygons from resqlipa.online/geo/lipa-barangays.geojson.
  /// Returns an empty list while that file hasn't been published yet.
  static Future<List<BarangayShape>> barangayBoundaries() async {
    if (_boundaries != null) return _boundaries!;
    if (_boundariesMissing) return const [];
    try {
      final response = await http
          .get(Uri.parse('${AppConfig.baseUrl}/geo/lipa-barangays.geojson'))
          .timeout(const Duration(seconds: 20));
      if (response.statusCode != 200) {
        _boundariesMissing = true;
        return const [];
      }
      final features = (jsonDecode(response.body) as Map<String, dynamic>)['features'] as List;
      _boundaries = features.map((f) {
        final feature = f as Map<String, dynamic>;
        final geometry = feature['geometry'] as Map<String, dynamic>;
        final parts = geometry['type'] == 'MultiPolygon'
            ? (geometry['coordinates'] as List)
            : [geometry['coordinates'] as List];
        return BarangayShape(
          name: (feature['properties']?['name'] ?? '').toString(),
          rings: parts
              .map((polygon) => ((polygon as List).first as List)
                  .map((c) => LatLng((c[1] as num).toDouble(), (c[0] as num).toDouble()))
                  .toList())
              .toList(),
        );
      }).toList();
      return _boundaries!;
    } catch (_) {
      return const [];
    }
  }
}
