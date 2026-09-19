import 'dart:io';
import 'package:http/http.dart' as http;
import 'dart:convert';
import '../config.dart';

class UserService {
  static String get _baseUrl => '${AppConfig.baseUrl}/api';

  /// Uploads a new profile photo for [userId]. Returns the full public
  /// URL of the stored photo on success.
  static Future<String> updateProfilePhoto({
    required int userId,
    required File photo,
  }) async {
    final uri = Uri.parse('$_baseUrl/profile/photo');
    final request = http.MultipartRequest('POST', uri);

    request.fields['user_id'] = userId.toString();
    request.files.add(await http.MultipartFile.fromPath('photo', photo.path));

    final streamedResponse = await request.send().timeout(
      const Duration(seconds: 30),
    );
    final response = await http.Response.fromStream(streamedResponse);
    final body = jsonDecode(response.body) as Map<String, dynamic>;

    if (response.statusCode == 200) {
      return body['profile_photo_url'] as String;
    } else {
      throw Exception(body['message'] ?? 'Photo upload failed (${response.statusCode})');
    }
  }

  /// Step 1 of the change-password flow: asks the backend to generate a
  /// one-time code and email it to the account's registered address.
  /// This does NOT touch the password column — it only triggers the email.
  static Future<void> sendPasswordChangeOtp({
    required int userId,
  }) async {
    final uri = Uri.parse('$_baseUrl/profile/password/send-otp');

    final response = await http
        .post(
          uri,
          headers: {'Content-Type': 'application/json'},
          body: jsonEncode({'user_id': userId}),
        )
        .timeout(const Duration(seconds: 30));

    final body = jsonDecode(response.body) as Map<String, dynamic>;

    if (response.statusCode != 200) {
      throw Exception(body['message'] ?? 'Failed to send verification code (${response.statusCode})');
    }
  }

  /// Step 2 of the change-password flow: sends the code the user received
  /// by email along with the new password. The backend must verify the
  /// OTP itself (matching code, not expired, matching user_id) before it
  /// writes [newPassword] to the database — the app never assumes the
  /// code is correct on its own.
  static Future<void> verifyOtpAndChangePassword({
    required int userId,
    required String otp,
    required String newPassword,
  }) async {
    final uri = Uri.parse('$_baseUrl/profile/password/verify-otp');

    final response = await http
        .post(
          uri,
          headers: {'Content-Type': 'application/json'},
          body: jsonEncode({
            'user_id': userId,
            'otp': otp,
            'new_password': newPassword,
          }),
        )
        .timeout(const Duration(seconds: 30));

    final body = jsonDecode(response.body) as Map<String, dynamic>;

    if (response.statusCode != 200) {
      throw Exception(body['message'] ?? 'Invalid or expired code (${response.statusCode})');
    }
  }

  /// Step 1 of deleting a resident account: emails a one-time code.
  static Future<void> sendDeleteAccountOtp({required int userId}) async {
    final response = await http
        .post(
          Uri.parse('$_baseUrl/profile/delete/send-otp'),
          headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
          body: jsonEncode({'user_id': userId}),
        )
        .timeout(const Duration(seconds: 30));

    final body = jsonDecode(response.body) as Map<String, dynamic>;
    if (response.statusCode != 200) {
      throw Exception(body['message'] ?? 'Failed to send verification code (${response.statusCode})');
    }
  }

  /// Step 2: permanently deletes the account. The backend checks both the
  /// emailed code and the current password before deleting anything.
  static Future<void> deleteAccount({
    required int userId,
    required String otp,
    required String password,
  }) async {
    final response = await http
        .post(
          Uri.parse('$_baseUrl/profile/delete'),
          headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
          body: jsonEncode({'user_id': userId, 'otp': otp, 'password': password}),
        )
        .timeout(const Duration(seconds: 30));

    final body = jsonDecode(response.body) as Map<String, dynamic>;
    if (response.statusCode != 200) {
      throw Exception(body['message'] ?? 'Could not delete the account (${response.statusCode})');
    }
  }
}