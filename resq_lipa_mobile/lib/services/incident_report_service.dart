import 'dart:io';
import 'package:http/http.dart' as http;
import 'dart:convert';
import '../config.dart';


class IncidentReportService {
  static String get _baseUrl => '${AppConfig.baseUrl}/api';

  static Future<Map<String, dynamic>> submitReport({
    required String category,
    required String description,
    required String locationMode,
    double? latitude,
    double? longitude,
    String? manualLocation,
    String? reporterName,
    String? reporterContact,
    List<File> photos = const [],
  }) async {
    final uri = Uri.parse('$_baseUrl/incident-reports');
    final request = http.MultipartRequest('POST', uri);

    request.fields['category']      = category;
    request.fields['description']   = description;
    request.fields['location_mode'] = locationMode;

    if (locationMode == 'GPS' && latitude != null && longitude != null) {
      request.fields['latitude']  = latitude.toString();
      request.fields['longitude'] = longitude.toString();
    }
    if (locationMode == 'Manual' && manualLocation != null) {
      request.fields['manual_location'] = manualLocation;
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

    final streamedResponse = await request.send().timeout(
      const Duration(seconds: 30),
    );
    final response = await http.Response.fromStream(streamedResponse);
    final body = jsonDecode(response.body) as Map<String, dynamic>;

    if (response.statusCode == 201) {
      return body;
    } else {
      throw Exception(body['message'] ?? 'Submission failed (${response.statusCode})');
    }
  }


  static Future<List<Map<String, dynamic>>> getMyReports({String? reporterContact}) async {
    final uri = Uri.parse('$_baseUrl/incident-reports').replace(
      queryParameters: (reporterContact != null && reporterContact.isNotEmpty)
          ? {'reporter_contact': reporterContact}
          : null,
    );

    final response = await http.get(uri).timeout(const Duration(seconds: 20));
    final decoded = jsonDecode(response.body);

    if (response.statusCode == 200) {
      // Handles either a raw JSON array or { "data": [...] } / { "reports": [...] }
      final List list = decoded is List
          ? decoded
          : (decoded['data'] ?? decoded['reports'] ?? []);
      return list.cast<Map<String, dynamic>>();
    } else {
      final msg = decoded is Map ? decoded['message'] : null;
      throw Exception(msg ?? 'Failed to load reports (${response.statusCode})');
    }
  }

  // ── NEW: fetch a single report's full details (in case list is a summary) ─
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

  static String photoUrl(String pathOrUrl) {
  if (pathOrUrl.startsWith('http://') || pathOrUrl.startsWith('https://')) {
    return pathOrUrl;
  }
  final cleanPath = pathOrUrl.startsWith('/') ? pathOrUrl.substring(1) : pathOrUrl;
  
  return '${AppConfig.baseUrl}/storage/$cleanPath';
}
}