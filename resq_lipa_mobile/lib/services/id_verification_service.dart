import 'dart:convert';
import 'dart:io';
import 'dart:ui' as ui;

import 'package:flutter/foundation.dart' show visibleForTesting;

import 'package:google_mlkit_face_detection/google_mlkit_face_detection.dart';
import 'package:google_mlkit_text_recognition/google_mlkit_text_recognition.dart';
import 'package:http/http.dart' as http;

import '../config.dart';

enum IdPhotoKind { selfie, idFront, idBack }

class IdCheckResult {
  const IdCheckResult(this.problems);

  /// Plain-language reasons the photo was not accepted; empty when it passed.
  final List<String> problems;

  bool get passed => problems.isEmpty;
}

/// On-device checks for the registration photos (Google ML Kit, works
/// offline, nothing is uploaded until the resident submits).
///
/// These catch wrong or unusable photos: no face, several faces, eyes
/// closed, looking away, a picture that isn't an ID, or an ID in someone
/// else's name. They can't prove an ID is genuine; that needs a paid
/// identity-verification service. Admins can turn the checks off from the
/// web portal (Users > Verify IDs automatically) for testing.
class IdVerificationService {
  /// Whether the admin has the checks on. Defaults to on if the server
  /// can't be reached.
  static Future<bool> isEnabled() async {
    try {
      final response = await http
          .get(Uri.parse('${AppConfig.baseUrl}/api/app-config'), headers: {'Accept': 'application/json'})
          .timeout(const Duration(seconds: 8));
      if (response.statusCode != 200) return true;
      return (jsonDecode(response.body) as Map<String, dynamic>)['id_verification'] != false;
    } catch (_) {
      return true;
    }
  }

  static Future<IdCheckResult> check(File photo, IdPhotoKind kind, {String fullName = ''}) async {
    switch (kind) {
      case IdPhotoKind.selfie:
        return _checkSelfie(photo);
      case IdPhotoKind.idFront:
        return _checkIdFront(photo, fullName);
      case IdPhotoKind.idBack:
        return _checkIdBack(photo);
    }
  }

  static Future<IdCheckResult> _checkSelfie(File photo) async {
    final faces = await _faces(photo, minFaceSize: 0.15);
    if (faces.isEmpty) {
      return const IdCheckResult(['We couldn\'t find a face. Hold the phone at eye level in good light and fit your face in the oval.']);
    }
    if (faces.length > 1) {
      return const IdCheckResult(['More than one face is in the photo. Only you should be in the selfie.']);
    }

    final face = faces.first;
    final problems = <String>[];
    final shortSide = await _shortSide(photo);
    if (shortSide > 0 && face.boundingBox.width / shortSide < 0.22) {
      problems.add('Your face is too small. Move the phone closer.');
    }
    if ((face.headEulerAngleY ?? 0).abs() > 15 || (face.headEulerAngleZ ?? 0).abs() > 12) {
      problems.add('Look straight at the camera and keep your head level.');
    }
    final left = face.leftEyeOpenProbability, right = face.rightEyeOpenProbability;
    if (left != null && right != null && (left < 0.4 || right < 0.4)) {
      problems.add('Keep both eyes open, and remove sunglasses or tinted glasses.');
    }
    return IdCheckResult(problems);
  }

  static Future<IdCheckResult> _checkIdFront(File photo, String fullName) async {
    final text = await _text(photo);
    final problems = <String>[];

    if (text.replaceAll(RegExp(r'\s'), '').length < 25) {
      return const IdCheckResult(['We couldn\'t read the ID. Fill the frame with the ID, avoid glare, and hold still so the text is sharp.']);
    }
    if (!_idWords.any(_normalize(text).contains)) {
      problems.add('This doesn\'t look like the front of a valid ID. Use one of the IDs listed in the form.');
    }
    if ((await _faces(photo, minFaceSize: 0.03)).isEmpty) {
      problems.add('We couldn\'t see the ID photo. Make sure the picture on your ID is visible and not covered by glare.');
    }
    if (fullName.trim().isNotEmpty && !nameMatches(fullName, text)) {
      problems.add('The name on this ID doesn\'t match the name you entered. Check your name, or retake the photo so the name is readable.');
    }
    return IdCheckResult(problems);
  }

  static Future<IdCheckResult> _checkIdBack(File photo) async {
    final text = await _text(photo);
    if (text.replaceAll(RegExp(r'\s'), '').length < 10) {
      return const IdCheckResult(['We couldn\'t read the back of the ID. Fill the frame with it, avoid glare, and hold still.']);
    }
    return const IdCheckResult([]);
  }

  // Words that appear on Philippine IDs (normalized: lower case, letters only).
  static final List<String> _idWords = [
    'republic', 'pilipinas', 'philippine', 'identification', 'license', 'licence', 'passport', 'philsys',
    'umid', 'socialsecurity', 'gsis', 'philhealth', 'taxpayer', 'postal', 'voter', 'comelec',
    'professionalregulation', 'seniorcitizen', 'disability', 'barangay', 'student', 'school', 'university',
    'college', 'surname', 'apelyido', 'dateofbirth', 'birth', 'idno', 'cardno', 'ofw', 'owwa',
  ].map(_normalize).toList();

  // The surname must appear, or at least two parts of the name. Initials
  // and suffixes are ignored since IDs print them in different ways.
  @visibleForTesting
  static bool nameMatches(String fullName, String idText) {
    const suffixes = {'jr', 'sr', 'ii', 'iii', 'iv'};
    final parts = fullName
        .split(RegExp(r'[\s,]+'))
        .map(_normalize)
        .where((p) => p.length >= 2 && !suffixes.contains(p))
        .toList();
    if (parts.isEmpty) return true;
    final text = _normalize(idText);
    final found = parts.where(text.contains).length;
    return text.contains(parts.last) || found >= 2;
  }

  static String _normalize(String s) => s.toLowerCase().replaceAll('ñ', 'n').replaceAll(RegExp(r'[^a-z0-9]'), '');

  static Future<List<Face>> _faces(File photo, {required double minFaceSize}) async {
    final detector = FaceDetector(
      options: FaceDetectorOptions(
        enableClassification: true,
        performanceMode: FaceDetectorMode.accurate,
        minFaceSize: minFaceSize,
      ),
    );
    try {
      return await detector.processImage(InputImage.fromFilePath(photo.path));
    } finally {
      await detector.close();
    }
  }

  static Future<String> _text(File photo) async {
    final recognizer = TextRecognizer(script: TextRecognitionScript.latin);
    try {
      return (await recognizer.processImage(InputImage.fromFilePath(photo.path))).text;
    } finally {
      await recognizer.close();
    }
  }

  // Shorter side of the photo in pixels (reads the header only).
  static Future<double> _shortSide(File photo) async {
    try {
      final descriptor = await ui.ImageDescriptor.encoded(await ui.ImmutableBuffer.fromUint8List(await photo.readAsBytes()));
      final shortSide = descriptor.width < descriptor.height ? descriptor.width : descriptor.height;
      descriptor.dispose();
      return shortSide.toDouble();
    } catch (_) {
      return 0;
    }
  }
}
