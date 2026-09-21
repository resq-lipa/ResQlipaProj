import 'dart:io';
import 'package:http/http.dart' as http;
import 'dart:convert';
import '../config.dart';

class IncidentReportService {
  static String get _baseUrl => '${AppConfig.baseUrl}/api';

  static Future<Map<String, dynamic>> submitReport({
    required int userId,
    required String clientRequestId,
    String? category,
    required String description,
    required String locationMode,
    double? latitude,
    double? longitude,
    String? manualLocation,
    String? barangay,
    String? reporterName,
    String? reporterContact,
    List<File> photos = const [],
  }) async {
    final uri = Uri.parse('$_baseUrl/incident-reports');
    final request = http.MultipartRequest('POST', uri);

    request.fields['user_id'] = userId.toString();
    request.fields['client_request_id'] = clientRequestId;
    request.fields['description'] = description;
    request.fields['location_mode'] = locationMode;

    // Category is optional now — the backend falls back to the AI's
    // classification when the user skips it, so only send this field
    // when they actually picked something (omitting it entirely rather
    // than sending an empty string keeps Laravel's `nullable` validation
    // clean on the other end).
    if (category != null && category.isNotEmpty) {
      request.fields['category'] = category;
    }

    // Send coordinates whenever we have them — GPS mode and the map-picker
    // (Manual mode) both produce real lat/lng, so this must NOT be gated on
    // locationMode. Previously this only fired for 'GPS', so every Manual
    // (map-picker) submission silently dropped its coordinates and the
    // backend wrote NULL for latitude/longitude even though a pin was
    // dropped on the map.
    if (latitude != null && longitude != null) {
      request.fields['latitude'] = latitude.toString();
      request.fields['longitude'] = longitude.toString();
    }

    // manual_location (the human-readable place name / reverse-geocoded
    // address) is independent of which mode supplied it — GPS also has a
    // reverse-geocoded name (_gpsPlaceName) that's worth keeping if the
    // caller passes it in. Just guard against empty strings.
    if (manualLocation != null && manualLocation.isNotEmpty) {
      request.fields['manual_location'] = manualLocation;
    }

    if (barangay != null && barangay.isNotEmpty) {
      request.fields['barangay'] = barangay;
    }
    if (reporterName != null && reporterName.isNotEmpty) {
      request.fields['reporter_name'] = reporterName;
    }
    if (reporterContact != null && reporterContact.isNotEmpty) {
      request.fields['reporter_contact'] = reporterContact;
    }

    for (int i = 0; i < photos.length; i++) {
      request.files.add(
        await http.MultipartFile.fromPath('photos[$i]', photos[i].path),
      );
    }

    final streamedResponse =
        await request.send().timeout(const Duration(seconds: 30));
    final response = await http.Response.fromStream(streamedResponse);
    final body = jsonDecode(response.body) as Map<String, dynamic>;

    if (response.statusCode == 201) {
      return body;
    } else {
      throw Exception(
          body['message'] ?? 'Submission failed (${response.statusCode})');
    }
  }

  static Future<Map<String, dynamic>> getReportDetail(String id) async {
    final uri = Uri.parse('$_baseUrl/incident-reports/$id');
    final response = await http.get(uri).timeout(const Duration(seconds: 20));
    final decoded = jsonDecode(response.body);

    if (response.statusCode == 200) {
      return decoded is Map<String, dynamic>
          ? (decoded['data'] as Map<String, dynamic>? ?? decoded)
          : {};
    } else {
      final msg = decoded is Map ? decoded['message'] : null;
      throw Exception(msg ?? 'Failed to load report (${response.statusCode})');
    }
  }

  static Future<Map<String, dynamic>> updateStatus({
    required String reportId,
    required int userId,
    required String status,
    String? remarks,
  }) async {
    final uri = Uri.parse('$_baseUrl/incident-reports/$reportId/status');
    final response = await http.patch(
      uri,
      headers: const {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
      },
      body: jsonEncode({
        'user_id': userId,
        'status': status,
        if (remarks != null && remarks.trim().isNotEmpty)
          'remarks': remarks.trim(),
      }),
    ).timeout(const Duration(seconds: 20));

    final decoded = jsonDecode(response.body);
    if (response.statusCode == 200 && decoded is Map<String, dynamic>) {
      return decoded['data'] is Map<String, dynamic>
          ? decoded['data'] as Map<String, dynamic>
          : decoded;
    }

    final msg = decoded is Map ? decoded['message'] : null;
    throw Exception(msg ?? 'Failed to update status (${response.statusCode})');
  }

  static Future<String> fetchNextReferenceNumber() async {
    final uri = Uri.parse('$_baseUrl/incident-reports/next-reference');
    final response = await http.get(uri).timeout(const Duration(seconds: 20));
    final decoded = jsonDecode(response.body);

    if (response.statusCode == 200 && decoded is Map<String, dynamic>) {
      return decoded['reference_number']?.toString() ?? '';
    }

    throw Exception('Failed to load next reference number (${response.statusCode})');
  }

  static String photoUrl(String pathOrUrl) {
    if (pathOrUrl.startsWith('http://') || pathOrUrl.startsWith('https://')) {
      return pathOrUrl;
    }
    final cleanPath = pathOrUrl.startsWith('/') ? pathOrUrl.substring(1) : pathOrUrl;
    return '${AppConfig.baseUrl}/storage/$cleanPath';
  }

  static Future<List<Map<String, dynamic>>> fetchMyReports({
    required int userId,
  }) async {
    final uri = Uri.parse('$_baseUrl/incident-reports')
        .replace(queryParameters: {'user_id': userId.toString()});

    final response = await http
        .get(uri, headers: {'Accept': 'application/json'})
        .timeout(const Duration(seconds: 20));

    if (response.statusCode != 200) {
      throw Exception('Failed to load reports (${response.statusCode})');
    }

    final decoded = jsonDecode(response.body);
    final List rawList = decoded is Map<String, dynamic>
        ? (decoded['data'] as List? ?? [])
        : (decoded as List);

    return rawList.cast<Map<String, dynamic>>();
  }

  // NEW: reports routed to this official's barangay
  static Future<List<Map<String, dynamic>>> fetchBarangayIncidents({
    required String officialBarangay,
  }) async {
    final uri =
        Uri.parse('$_baseUrl/incident-reports').replace(queryParameters: {
      'official_barangay': officialBarangay,
    });

    final response = await http
        .get(uri, headers: {'Accept': 'application/json'})
        .timeout(const Duration(seconds: 20));

    if (response.statusCode != 200) {
      throw Exception(
          'Failed to load barangay incidents (${response.statusCode})');
    }

    final decoded = jsonDecode(response.body);
    final List rawList = decoded is Map<String, dynamic>
        ? (decoded['data'] as List? ?? [])
        : (decoded as List);

    return rawList.cast<Map<String, dynamic>>();
  }
}
