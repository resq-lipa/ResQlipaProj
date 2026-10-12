import 'dart:math';

/// One face seen in a camera frame (taken from ML Kit's face detector).
class FaceSample {
  const FaceSample({
    this.trackingId,
    this.leftEyeOpen,
    this.rightEyeOpen,
    this.smiling,
    this.yaw = 0,
    this.roll = 0,
    this.sizeRatio = 1,
  });

  final int? trackingId;
  final double? leftEyeOpen;
  final double? rightEyeOpen;
  final double? smiling;

  /// Head turn left/right and tilt, in degrees.
  final double yaw;
  final double roll;

  /// Face width divided by the frame's shorter side.
  final double sizeRatio;
}

enum LivenessChallenge { blink, smile, turnHead }

/// Why the check is not moving forward right now, shown to the resident.
enum LivenessHint { none, noFace, manyFaces, moveCloser, faceChanged, lookStraight }

/// Checks that a real person is in front of the camera before the selfie is
/// taken: a printed photo or a picture on paper cannot blink, smile on
/// request, or turn its head. The resident always blinks, plus one random
/// other action, in random order. The same face must stay in view the whole
/// time (ML Kit's tracking ID); if it changes or leaves, the check starts
/// over. This stops photos and paper masks, not a video replayed on another
/// screen, which needs a paid identity service.
class LivenessCheck {
  LivenessCheck({Random? random, DateTime? now, this.timeout = const Duration(seconds: 30)})
      : challenges = _pick(random ?? Random()),
        _startedAt = now ?? DateTime.now();

  static const double minFaceSize = 0.25;

  final List<LivenessChallenge> challenges;
  final Duration timeout;
  DateTime _startedAt;

  int _step = 0;
  int _stage = 0; // progress inside the current challenge
  int? _trackingId;
  DateTime? _lastSeen;
  int _steadyFrames = 0;
  bool _ready = false;

  int get step => _step;
  bool get challengesDone => _step >= challenges.length;
  LivenessChallenge? get current => challengesDone ? null : challenges[_step];

  /// True once every challenge is done and the resident is facing the
  /// camera with eyes open: the moment to take the selfie.
  bool get readyForPhoto => _ready;

  bool timedOut(DateTime now) => !_ready && now.difference(_startedAt) > timeout;

  static List<LivenessChallenge> _pick(Random random) {
    final other = random.nextBool() ? LivenessChallenge.smile : LivenessChallenge.turnHead;
    return random.nextBool() ? [LivenessChallenge.blink, other] : [other, LivenessChallenge.blink];
  }

  void restart(DateTime now) {
    _startedAt = now;
    _reset();
  }

  void _reset() {
    _step = 0;
    _stage = 0;
    _trackingId = null;
    _lastSeen = null;
    _steadyFrames = 0;
    _ready = false;
  }

  /// Feeds one frame's faces; returns what (if anything) is in the way.
  LivenessHint update(List<FaceSample> faces, DateTime now) {
    if (_ready) return LivenessHint.none;

    if (faces.isEmpty) {
      // A short dropout (blur, a blink at an angle) is fine; leaving the
      // frame for over a second and a half starts over.
      if (_lastSeen != null && now.difference(_lastSeen!) > const Duration(milliseconds: 1500)) _reset();
      return LivenessHint.noFace;
    }
    if (faces.length > 1) return LivenessHint.manyFaces;

    final face = faces.first;
    if (_trackingId != null && face.trackingId != null && face.trackingId != _trackingId) {
      _reset();
      _trackingId = face.trackingId;
      _lastSeen = now;
      return LivenessHint.faceChanged;
    }
    _trackingId ??= face.trackingId;
    _lastSeen = now;

    if (face.sizeRatio < minFaceSize) return LivenessHint.moveCloser;

    final left = face.leftEyeOpen, right = face.rightEyeOpen;
    final eyesOpen = left != null && right != null && left > 0.7 && right > 0.7;
    final eyesClosed = left != null && right != null && left < 0.25 && right < 0.25;

    if (!challengesDone) {
      switch (challenges[_step]) {
        case LivenessChallenge.blink:
          // open -> closed -> open
          if (_stage == 0 && eyesOpen) _stage = 1;
          if (_stage == 1 && eyesClosed) _stage = 2;
          if (_stage == 2 && eyesOpen) _next();
        case LivenessChallenge.smile:
          // neutral first, so a smiling photo can't pass by itself
          if (_stage == 0 && (face.smiling ?? 1) < 0.3) _stage = 1;
          if (_stage == 1 && (face.smiling ?? 0) > 0.8) _next();
        case LivenessChallenge.turnHead:
          // facing the camera -> turned to either side -> back
          if (_stage == 0 && face.yaw.abs() < 10) _stage = 1;
          if (_stage == 1 && face.yaw.abs() > 25) _stage = 2;
          if (_stage == 2 && face.yaw.abs() < 10) _next();
      }
      return LivenessHint.none;
    }

    // All done: wait for a steady, straight face before the photo.
    final straight = face.yaw.abs() < 12 && face.roll.abs() < 12 && eyesOpen;
    _steadyFrames = straight ? _steadyFrames + 1 : 0;
    if (_steadyFrames >= 3) _ready = true;
    return straight ? LivenessHint.none : LivenessHint.lookStraight;
  }

  void _next() {
    _step++;
    _stage = 0;
  }
}
