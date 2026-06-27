// ============================================================
// lib/services/incident_report_service.dart
// ============================================================

import 'dart:io';
import 'package:http/http.dart' as http;
import 'dart:convert';


class IncidentReportService {
  // Change this to Laravel server IP when testing on a real device.
  // Use 10.0.2.2 for Android emulator, localhost for iOS simulator.
  static const String _baseUrl = 'http://192.168.1.13:8000/api';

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

    // Text fields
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

    // Attach photos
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
}
