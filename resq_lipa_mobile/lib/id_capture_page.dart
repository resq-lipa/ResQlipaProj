import 'dart:io';

import 'package:camera/camera.dart';
import 'package:flutter/material.dart';

import 'services/id_verification_service.dart';
import 'widgets/app_ui.dart';

/// Guided camera for the registration photos: a face oval for the selfie or
/// an ID-card frame, tips before shooting, then on-device checks
/// ("Verifying...") with the reasons and a retake if a photo doesn't pass.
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
  String? _cameraError;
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
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    final controller = _controller;
    if (controller == null || !controller.value.isInitialized) return;
    if (state == AppLifecycleState.inactive) {
      controller.dispose();
      _controller = null;
    } else if (state == AppLifecycleState.resumed && _stage == _Stage.camera) {
      _startCamera();
    }
  }

  Future<void> _startCamera() async {
    try {
      final cameras = await availableCameras();
      final wanted = _isSelfie ? CameraLensDirection.front : CameraLensDirection.back;
      final camera = cameras.firstWhere((c) => c.lensDirection == wanted, orElse: () => cameras.first);
      final controller = CameraController(camera, ResolutionPreset.high, enableAudio: false);
      await controller.initialize();
      if (!_isSelfie) await controller.setFlashMode(FlashMode.off);
      if (!mounted) {
        await controller.dispose();
        return;
      }
      setState(() {
        _controller = controller;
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
    setState(() {
      _photo = null;
      _problems = const [];
      _stage = _Stage.camera;
    });
    if (_controller == null) _startCamera();
  }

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
        CustomPaint(painter: _CutoutPainter(oval: _isSelfie)),
        Positioned(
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
        Positioned(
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
  _CutoutPainter({required this.oval});

  final bool oval;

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
        ..color = Colors.white
        ..style = PaintingStyle.stroke
        ..strokeWidth = 3,
    );
  }

  @override
  bool shouldRepaint(covariant _CutoutPainter old) => old.oval != oval;
}
