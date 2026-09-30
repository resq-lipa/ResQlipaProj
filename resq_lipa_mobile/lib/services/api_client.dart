import 'dart:convert';

import 'package:http/http.dart' as http;

import 'session_service.dart';

/// Requests to the ResQ-Lipa API that need the user to be signed in. Each one
/// carries the sign-in token; a 401 answer sends the user back to the login
/// screen, since it means the token no longer works.
class ApiClient {
  static Map<String, String> headers({bool json = false, Map<String, String>? extra}) => {
        'Accept': 'application/json',
        if (json) 'Content-Type': 'application/json',
        if (SessionService.token != null) 'Authorization': 'Bearer ${SessionService.token}',
        ...?extra,
      };

  static Future<http.Response> get(Uri uri, {Map<String, String>? extraHeaders, Duration? timeout}) =>
      _check(_limit(http.get(uri, headers: headers(extra: extraHeaders)), timeout));

  static Future<http.Response> post(Uri uri, {Object? body, Map<String, String>? extraHeaders, Duration? timeout}) =>
      _check(_limit(
        http.post(uri, headers: headers(json: body != null, extra: extraHeaders), body: body == null ? null : jsonEncode(body)),
        timeout,
      ));

  static Future<http.Response> patch(Uri uri, {Object? body, Duration? timeout}) =>
      _check(_limit(
        http.patch(uri, headers: headers(json: body != null), body: body == null ? null : jsonEncode(body)),
        timeout,
      ));

  static Future<http.Response> sendMultipart(http.MultipartRequest request, {Duration? timeout}) {
    request.headers.addAll(headers());
    return _check(_limit(request.send(), timeout).then(http.Response.fromStream));
  }

  static Future<T> _limit<T>(Future<T> pending, Duration? timeout) =>
      timeout == null ? pending : pending.timeout(timeout);

  static Future<http.Response> _check(Future<http.Response> pending) async {
    final response = await pending;
    if (response.statusCode == 401) {
      String message = 'Your session has ended. Please sign in again.';
      try {
        final body = jsonDecode(response.body);
        if (body is Map && body['message'] is String) message = body['message'] as String;
      } catch (_) {}
      await SessionService.expire(message);
    }
    return response;
  }
}
