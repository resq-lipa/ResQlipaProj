import 'dart:io';

import 'package:camera/camera.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:google_mlkit_face_detection/google_mlkit_face_detection.dart';

import 'services/id_verification_service.dart';
import 'services/liveness_check.dart';
import 'widgets/app_ui.dart';

/// Guided camera for the registration photos: a face oval for the selfie or
/// an ID-card frame, tips before shooting, then on-device checks
/// ("Verifying...") with the reasons and a retake if a photo doesn't pass.
/// The selfie is taken only after a live-person check (blink plus one other
/// action, see LivenessCheck), so a printed photo can't be used.
/// Returns the accepted photo, or null if the resident backs out.
class IdCapturePage extends StatefulWidget {
  const IdCapturePage({super.key, required this.kind, this.fullName = ''});

  final IdPhotoKind kind;

  /// Name typed in the form, matched against the front of the ID.
  final String fullName;

  @override
  State<IdCapturePage> createState() => _IdCapturePageState();
}

enum _Stage { camera, verifying, passed, failed }

class _IdCapturePageState extends State<IdCapturePage> with WidgetsBindingObserver {
  CameraController? _controller;
  CameraDescription? _camera;
  String? _cameraError;

  // Live-person check (selfie only).
  LivenessCheck? _liveness;
  FaceDetector? _liveDetector;
  LivenessHint _hint = LivenessHint.none;
  bool _processingFrame = false;
  bool _livenessTimedOut = false;
  _Stage _stage = _Stage.camera;
  File? _photo;
  List<String> _problems = const [];
  bool _shooting = false;

  bool get _isSelfie => widget.kind == IdPhotoKind.selfie;

  String get _title => switch (widget.kind) {
        IdPhotoKind.selfie => 'Take a selfie',
        IdPhotoKind.idFront => 'Front of your ID',
        IdPhotoKind.idBack => 'Back of your ID',
      };

  List<String> get _tips => _isSelfie
      ? const ['Remove glasses, hat and face mask', 'Face the camera in good light', 'Fit your face inside the oval']
      : const ['Place the whole ID inside the frame', 'Avoid glare: tilt away from lights', 'Hold still so the text is sharp'];

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _startCamera();
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _controller?.dispose();
    _liveDetector?.close();
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    final controller = _controller;
    if (controller == null || !controller.value.isInitialized) return;
    if (state == AppLifecycleState.inactive) {
      controller.dispose();
      _controller = null;
      _stopLiveness();
    } else if (state == AppLifecycleState.resumed && _stage == _Stage.camera) {
      _startCamera();
    }
  }

  Future<void> _startCamera() async {
    try {
      final cameras = await availableCameras();
      final wanted = _isSelfie ? CameraLensDirection.front : CameraLensDirection.back;
      final camera = cameras.firstWhere((c) => c.lensDirection == wanted, orElse: () => cameras.first);
      final controller = CameraController(
        camera,
        ResolutionPreset.high,
        enableAudio: false,
        // Frames for the live-person check go straight to ML Kit.
        imageFormatGroup: Platform.isAndroid ? ImageFormatGroup.nv21 : ImageFormatGroup.bgra8888,
      );
      await controller.initialize();
      if (!_isSelfie) await controller.setFlashMode(FlashMode.off);
      if (!mounted) {
        await controller.dispose();
        return;
      }
      setState(() {
        _controller = controller;
        _camera = camera;
        _cameraError = null;
      });
    } on CameraException catch (e) {
      setState(() => _cameraError = e.code.contains('AccessDenied')
          ? 'ResQ-Lipa needs camera access for this. Allow it in Settings > Apps > ResQ-Lipa > Permissions.'
          : 'The camera could not start. Close other camera apps and try again.');
    } catch (_) {
      setState(() => _cameraError = 'The camera could not start. Close other camera apps and try again.');
    }
  }

  Future<void> _shoot() async {
    final controller = _controller;
    if (controller == null || _shooting) return;
    setState(() => _shooting = true);
    try {
      final picture = await controller.takePicture();
      final photo = File(picture.path);
      setState(() {
        _photo = photo;
        _stage = _Stage.verifying;
      });
      final result = await IdVerificationService.check(photo, widget.kind, fullName: widget.fullName);
      if (!mounted) return;
      setState(() {
        _problems = result.problems;
        _stage = result.passed ? _Stage.passed : _Stage.failed;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _problems = const ['Something went wrong while checking the photo. Please try again.'];
        _stage = _Stage.failed;
      });
    } finally {
      if (mounted) setState(() => _shooting = false);
    }
  }

  void _retake() {
    _stopLiveness();
    setState(() {
      _photo = null;
      _problems = const [];
      _stage = _Stage.camera;
    });
    if (_controller == null) _startCamera();
  }

  // ── Live-person check ───────────────────────────────────────────────────

  Future<void> _startLiveness() async {
    final controller = _controller;
    if (controller == null || controller.value.isStreamingImages) return;
    _liveDetector ??= FaceDetector(
      options: FaceDetectorOptions(
        enableClassification: true, // eyes open, smiling
        enableTracking: true, // the same face must stay in view
        performanceMode: FaceDetectorMode.fast,
        minFaceSize: 0.15,
      ),
    );
    setState(() {
      _liveness = LivenessCheck();
      _hint = LivenessHint.none;
      _livenessTimedOut = false;
    });
    await controller.startImageStream(_onFrame);
  }

  void _stopLiveness() {
    final controller = _controller;
    if (controller != null && controller.value.isInitialized && controller.value.isStreamingImages) {
      controller.stopImageStream().catchError((_) {});
    }
    _liveness = null;
    _processingFrame = false;
  }

  Future<void> _onFrame(CameraImage image) async {
    final check = _liveness, detector = _liveDetector;
    if (check == null || detector == null || _processingFrame || _shooting) return;
    final input = _toInputImage(image);
    if (input == null) return;
    _processingFrame = true;
    try {
      final shortSide = image.width < image.height ? image.width : image.height;
      final faces = await detector.processImage(input);
      if (!mounted || _liveness != check) return;
      final now = DateTime.now();
      final hint = check.update([
        for (final f in faces)
          FaceSample(
            trackingId: f.trackingId,
            leftEyeOpen: f.leftEyeOpenProbability,
            rightEyeOpen: f.rightEyeOpenProbability,
            smiling: f.smilingProbability,
            yaw: f.headEulerAngleY ?? 0,
            roll: f.headEulerAngleZ ?? 0,
            sizeRatio: shortSide > 0 ? f.boundingBox.width / shortSide : 1,
          ),
      ], now);

      if (check.readyForPhoto) {
        _stopLiveness();
        await _shoot();
        return;
      }
      if (check.timedOut(now)) {
        _stopLiveness();
        setState(() => _livenessTimedOut = true);
        return;
      }
      setState(() => _hint = hint);
    } catch (_) {
      // Skip a bad frame; the next one tries again.
    } finally {
      _processingFrame = false;
    }
  }

  // Camera frame -> ML Kit image, rotated the way the phone is held.
  InputImage? _toInputImage(CameraImage image) {
    final camera = _camera, controller = _controller;
    if (camera == null || controller == null) return null;

    InputImageRotation? rotation;
    if (Platform.isIOS) {
      rotation = InputImageRotationValue.fromRawValue(camera.sensorOrientation);
    } else {
      const degrees = {
        DeviceOrientation.portraitUp: 0,
        DeviceOrientation.landscapeLeft: 90,
        DeviceOrientation.portraitDown: 180,
        DeviceOrientation.landscapeRight: 270,
      };
      final device = degrees[controller.value.deviceOrientation] ?? 0;
      final turn = camera.lensDirection == CameraLensDirection.front
          ? (camera.sensorOrientation + device) % 360
          : (camera.sensorOrientation - device + 360) % 360;
      rotation = InputImageRotationValue.fromRawValue(turn);
    }
    final format = Platform.isAndroid ? InputImageFormat.nv21 : InputImageFormatValue.fromRawValue(image.format.raw);
    if (rotation == null || format == null || image.planes.length != 1) return null;

    final plane = image.planes.first;
    return InputImage.fromBytes(
      bytes: plane.bytes,
      metadata: InputImageMetadata(
        size: Size(image.width.toDouble(), image.height.toDouble()),
        rotation: rotation,
        format: format,
        bytesPerRow: plane.bytesPerRow,
      ),
    );
  }

  String _instruction(LivenessCheck check) {
    if (check.challengesDone) return 'Hold still and look at the camera';
    return switch (check.current!) {
      LivenessChallenge.blink => 'Blink your eyes',
      LivenessChallenge.smile => 'Smile',
      LivenessChallenge.turnHead => 'Turn your head to one side, then back',
    };
  }

  IconData _instructionIcon(LivenessCheck check) {
    if (check.challengesDone) return Icons.center_focus_strong;
    return switch (check.current!) {
      LivenessChallenge.blink => Icons.visibility_off_outlined,
      LivenessChallenge.smile => Icons.sentiment_satisfied_alt,
      LivenessChallenge.turnHead => Icons.swap_horiz,
    };
  }

  String? get _hintText => switch (_hint) {
        LivenessHint.noFace => 'Fit your face inside the oval.',
        LivenessHint.manyFaces => 'Only your face should be in view.',
        LivenessHint.moveCloser => 'Move the phone a little closer.',
        LivenessHint.faceChanged => 'A different face appeared, so the check started over.',
        LivenessHint.lookStraight => 'Look straight at the camera with your eyes open.',
        LivenessHint.none => null,
      };

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.black,
      appBar: AppBar(
        backgroundColor: Colors.black,
        foregroundColor: Colors.white,
        title: Text(_title, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 17)),
      ),
      body: _stage == _Stage.camera ? _buildCamera() : _buildReview(),
    );
  }

  Widget _buildCamera() {
    if (_cameraError != null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(28),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.no_photography_outlined, color: Colors.white70, size: 48),
              const SizedBox(height: 14),
              Text(_cameraError!, textAlign: TextAlign.center, style: const TextStyle(color: Colors.white, fontSize: 14)),
              const SizedBox(height: 18),
              OutlinedButton(onPressed: _startCamera, style: OutlinedButton.styleFrom(foregroundColor: Colors.white), child: const Text('Try again')),
            ],
          ),
        ),
      );
    }

    final controller = _controller;
    if (controller == null || !controller.value.isInitialized) {
      return const Center(child: CircularProgressIndicator(color: Colors.white));
    }

    return Stack(
      fit: StackFit.expand,
      children: [
        Center(child: CameraPreview(controller)),
        CustomPaint(painter: _CutoutPainter(oval: _isSelfie, done: _liveness?.challengesDone ?? false)),
        if (_liveness == null) Positioned(
          top: 16,
          left: 16,
          right: 16,
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
            decoration: BoxDecoration(color: Colors.black.withOpacity(0.55), borderRadius: BorderRadius.circular(12)),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: _tips
                  .map((tip) => Padding(
                        padding: const EdgeInsets.symmetric(vertical: 2),
                        child: Row(children: [
                          const Icon(Icons.check_circle_outline, color: Colors.white, size: 16),
                          const SizedBox(width: 8),
                          Expanded(child: Text(tip, style: const TextStyle(color: Colors.white, fontSize: 13, fontWeight: FontWeight.w600))),
                        ]),
                      ))
                  .toList(),
            ),
          ),
        ),
        if (_isSelfie)
          Positioned(left: 16, right: 16, bottom: 24, child: _buildLivenessPanel())
        else Positioned(
          bottom: 32,
          left: 0,
          right: 0,
          child: Center(
            child: GestureDetector(
              onTap: _shoot,
              child: Container(
                width: 76,
                height: 76,
                decoration: BoxDecoration(shape: BoxShape.circle, border: Border.all(color: Colors.white, width: 5)),
                child: Padding(
                  padding: const EdgeInsets.all(5),
                  child: Container(
                    decoration: const BoxDecoration(shape: BoxShape.circle, color: Colors.white),
                    child: _shooting ? const Padding(padding: EdgeInsets.all(20), child: CircularProgressIndicator(strokeWidth: 3, color: kBrandRed)) : null,
                  ),
                ),
              ),
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildLivenessPanel() {
    final check = _liveness;
    final white = BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(16));

    if (_livenessTimedOut) {
      return Container(
        padding: const EdgeInsets.all(16),
        decoration: white,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Text('Time ran out', style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: kInk)),
            const SizedBox(height: 6),
            const Text('Face a light source, keep your face inside the oval, and follow each step.',
                textAlign: TextAlign.center, style: TextStyle(fontSize: 13, color: kMuted)),
            const SizedBox(height: 12),
            SizedBox(
              width: double.infinity,
              child: FilledButton(
                onPressed: _startLiveness,
                style: FilledButton.styleFrom(backgroundColor: kBrandRed, padding: const EdgeInsets.symmetric(vertical: 13)),
                child: const Text('Try again'),
              ),
            ),
          ],
        ),
      );
    }

    if (check == null) {
      return Container(
        padding: const EdgeInsets.all(16),
        decoration: white,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Text('Face check', style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: kInk)),
            const SizedBox(height: 4),
            const Text('To confirm you are a real person, you will blink and do one more simple action. The selfie is taken automatically.',
                textAlign: TextAlign.center, style: TextStyle(fontSize: 13, color: kMuted)),
            const SizedBox(height: 12),
            SizedBox(
              width: double.infinity,
              child: FilledButton.icon(
                onPressed: _shooting ? null : _startLiveness,
                icon: const Icon(Icons.face_retouching_natural),
                label: const Text('Start face check'),
                style: FilledButton.styleFrom(backgroundColor: kBrandRed, padding: const EdgeInsets.symmetric(vertical: 13)),
              ),
            ),
          ],
        ),
      );
    }

    final total = check.challenges.length;
    final hint = _hintText;
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: white,
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Text(
            check.challengesDone ? 'Almost done' : 'Step ${check.step + 1} of $total',
            style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: kMuted),
          ),
          const SizedBox(height: 6),
          Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(_instructionIcon(check), color: kBrandRed, size: 26),
              const SizedBox(width: 10),
              Flexible(
                child: Text(_instruction(check),
                    textAlign: TextAlign.center, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: kInk)),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              for (var i = 0; i < total; i++)
                Container(
                  width: 28,
                  height: 6,
                  margin: const EdgeInsets.symmetric(horizontal: 3),
                  decoration: BoxDecoration(
                    color: i < check.step ? const Color(0xFF388E3C) : const Color(0xFFE2E8F0),
                    borderRadius: BorderRadius.circular(3),
                  ),
                ),
            ],
          ),
          if (hint != null) ...[
            const SizedBox(height: 10),
            Text(hint, textAlign: TextAlign.center, style: const TextStyle(fontSize: 13, color: Color(0xFFB26A00), fontWeight: FontWeight.w600)),
          ],
        ],
      ),
    );
  }

  Widget _buildReview() {
    final photo = _photo!;
    return Column(
      children: [
        Expanded(
          child: Stack(
            fit: StackFit.expand,
            children: [
              Image.file(photo, fit: BoxFit.contain),
              if (_stage == _Stage.verifying)
                Container(
                  color: Colors.black.withOpacity(0.55),
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      const CircularProgressIndicator(color: Colors.white),
                      const SizedBox(height: 18),
                      const Text('Verifying...', style: TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800)),
                      const SizedBox(height: 6),
                      Text(
                        _isSelfie ? 'Checking your face' : 'Reading your ID',
                        style: const TextStyle(color: Colors.white70, fontSize: 13),
                      ),
                    ],
                  ),
                ),
            ],
          ),
        ),
        Container(
          width: double.infinity,
          color: Colors.white,
          padding: const EdgeInsets.fromLTRB(20, 18, 20, 24),
          child: _stage == _Stage.verifying
              ? const SizedBox(height: 48, child: Center(child: Text('This takes a few seconds.', style: TextStyle(color: kMuted))))
              : Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Row(
                      children: [
                        Icon(_stage == _Stage.passed ? Icons.verified : Icons.error_outline,
                            color: _stage == _Stage.passed ? const Color(0xFF388E3C) : kBrandRed),
                        const SizedBox(width: 8),
                        Text(
                          _stage == _Stage.passed ? 'Looks good' : 'Please retake this photo',
                          style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: kInk),
                        ),
                      ],
                    ),
                    for (final problem in _problems)
                      Padding(
                        padding: const EdgeInsets.only(top: 8),
                        child: Text('• $problem', style: const TextStyle(fontSize: 13, color: Color(0xFF444444))),
                      ),
                    const SizedBox(height: 16),
                    Row(
                      children: [
                        Expanded(
                          child: OutlinedButton(
                            onPressed: _retake,
                            style: OutlinedButton.styleFrom(foregroundColor: kInk, padding: const EdgeInsets.symmetric(vertical: 13)),
                            child: const Text('Retake'),
                          ),
                        ),
                        if (_stage == _Stage.passed) ...[
                          const SizedBox(width: 12),
                          Expanded(
                            child: FilledButton(
                              onPressed: () => Navigator.pop(context, photo),
                              style: FilledButton.styleFrom(backgroundColor: kBrandRed, padding: const EdgeInsets.symmetric(vertical: 13)),
                              child: const Text('Use photo'),
                            ),
                          ),
                        ],
                      ],
                    ),
                  ],
                ),
        ),
      ],
    );
  }
}

// Darkens everything except a face oval or an ID-card shaped window.
class _CutoutPainter extends CustomPainter {
  _CutoutPainter({required this.oval, this.done = false});

  final bool oval;

  /// The live-person actions are done: the outline turns green.
  final bool done;

  @override
  void paint(Canvas canvas, Size size) {
    final Rect hole;
    if (oval) {
      final w = size.width * 0.66;
      hole = Rect.fromCenter(center: Offset(size.width / 2, size.height * 0.46), width: w, height: w * 1.3);
    } else {
      final w = size.width * 0.88;
      hole = Rect.fromCenter(center: Offset(size.width / 2, size.height * 0.48), width: w, height: w / 1.586);
    }

    final shape = oval ? (Path()..addOval(hole)) : (Path()..addRRect(RRect.fromRectAndRadius(hole, const Radius.circular(14))));
    canvas.drawPath(
      Path.combine(PathOperation.difference, Path()..addRect(Offset.zero & size), shape),
      Paint()..color = Colors.black.withOpacity(0.55),
    );
    canvas.drawPath(
      shape,
      Paint()
        ..color = done ? const Color(0xFF4ADE80) : Colors.white
        ..style = PaintingStyle.stroke
        ..strokeWidth = 3,
    );
  }

  @override
  bool shouldRepaint(covariant _CutoutPainter old) => old.oval != oval || old.done != done;
}
