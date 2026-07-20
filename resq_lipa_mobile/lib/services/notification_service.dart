import 'dart:convert';
import 'package:http/http.dart' as http;
import '../config.dart';

/// Talks to the /api/notifications endpoints on the Laravel backend.
///
/// These endpoints aren't behind an auth guard (matching the rest of this
/// app's API) — every call is scoped by passing the official's barangay
/// explicitly, the same way IncidentReportService.fetchBarangayIncidents
/// already does.
class NotificationService {
  static String get _baseUrl => '${AppConfig.baseUrl}/api';

  static const Map<String, String> _headers = {
    'Accept': 'application/json',
    'Content-Type': 'application/json',
    // Harmless if you're not on ngrok; required if you are — without it,
    // ngrok's free-tier interstitial HTML page is returned instead of
    // your API response, which throws FormatException("<!DOCTYPE...").
    'ngrok-skip-browser-warning': 'true',
  };

  /// Parses a response body as JSON, or throws a readable error showing
  /// exactly what came back — e.g. a 404 page, a 500 error page, or an
  /// ngrok warning page — instead of a bare FormatException.
  static Map<String, dynamic> _decodeJsonOrThrow(http.Response response) {
    final body = response.body.trim();
    if (body.startsWith('<')) {
      final preview = body.length > 300 ? body.substring(0, 300) : body;
      throw Exception(
          'Expected JSON but got HTML from ${response.request?.url} '
          '(status ${response.statusCode}). First bytes: $preview');
    }
    return jsonDecode(body) as Map<String, dynamic>;
  }

  /// Returns {'unread_count': int, 'notifications': List<Map<String, dynamic>>}
  static Future<Map<String, dynamic>> fetchNotifications(String barangay) async {
    final response = await http.get(
      Uri.parse('$_baseUrl/notifications?barangay=${Uri.encodeComponent(barangay)}'),
      headers: _headers,
    );

    if (response.statusCode == 200) {
      final data = _decodeJsonOrThrow(response);
      return {
        'unread_count': data['unread_count'] ?? 0,
        'notifications':
            List<Map<String, dynamic>>.from(data['notifications'] ?? []),
      };
    }
    throw Exception('Failed to load notifications (${response.statusCode}): '
        '${response.body}');
  }

  static Future<int> fetchUnreadCount(String barangay) async {
    final response = await http.get(
      Uri.parse('$_baseUrl/notifications/unread-count?barangay=${Uri.encodeComponent(barangay)}'),
      headers: _headers,
    );

    if (response.statusCode == 200) {
      final data = _decodeJsonOrThrow(response);
      return data['count'] ?? 0;
    }
    throw Exception('Failed to load unread count (${response.statusCode}): '
        '${response.body}');
  }

  static Future<void> markAsRead(int notificationId, String barangay) async {
    final response = await http.post(
      Uri.parse('$_baseUrl/notifications/$notificationId/read?barangay=${Uri.encodeComponent(barangay)}'),
      headers: _headers,
    );

    if (response.statusCode != 200) {
      throw Exception(
          'Failed to mark notification as read (${response.statusCode}): '
          '${response.body}');
    }
  }

  static Future<void> markAllAsRead(String barangay) async {
    final response = await http.post(
      Uri.parse('$_baseUrl/notifications/read-all?barangay=${Uri.encodeComponent(barangay)}'),
      headers: _headers,
    );

    if (response.statusCode != 200) {
      throw Exception(
          'Failed to mark all notifications as read (${response.statusCode}): '
          '${response.body}');
    }
  }
}