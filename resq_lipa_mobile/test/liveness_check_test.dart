import 'dart:math';

import 'package:flutter_test/flutter_test.dart';
import 'package:resq_lipa_mobile/services/liveness_check.dart';

const _open = FaceSample(trackingId: 1, leftEyeOpen: 0.95, rightEyeOpen: 0.95, smiling: 0.1, sizeRatio: 0.4);
const _closed = FaceSample(trackingId: 1, leftEyeOpen: 0.05, rightEyeOpen: 0.05, smiling: 0.1, sizeRatio: 0.4);
const _smile = FaceSample(trackingId: 1, leftEyeOpen: 0.9, rightEyeOpen: 0.9, smiling: 0.95, sizeRatio: 0.4);
const _turned = FaceSample(trackingId: 1, leftEyeOpen: 0.9, rightEyeOpen: 0.9, smiling: 0.1, yaw: 35, sizeRatio: 0.4);

void main() {
  final t0 = DateTime(2026, 10, 12, 9);
  DateTime at(int ms) => t0.add(Duration(milliseconds: ms));

  // Plays the frames that complete one challenge.
  List<FaceSample> framesFor(LivenessChallenge c) => switch (c) {
        LivenessChallenge.blink => [_open, _closed, _open],
        LivenessChallenge.smile => [_open, _smile],
        LivenessChallenge.turnHead => [_open, _turned, _open],
      };

  void run(LivenessCheck check, List<FaceSample> frames, [int startMs = 0]) {
    for (var i = 0; i < frames.length; i++) {
      check.update([frames[i]], at(startMs + i * 100));
    }
  }

  test('always asks for a blink plus one other action', () {
    for (var seed = 0; seed < 20; seed++) {
      final c = LivenessCheck(random: Random(seed), now: t0).challenges;
      expect(c.length, 2);
      expect(c.contains(LivenessChallenge.blink), isTrue);
      expect(c.toSet().length, 2);
    }
  });

  test('a live face doing the actions is ready for the photo', () {
    final check = LivenessCheck(random: Random(1), now: t0);
    run(check, [for (final c in check.challenges) ...framesFor(c)]);
    expect(check.challengesDone, isTrue);
    expect(check.readyForPhoto, isFalse); // still needs a steady straight face
    run(check, [_open, _open, _open], 2000);
    expect(check.readyForPhoto, isTrue);
  });

  test('a printed photo (eyes always open, no movement) never passes', () {
    final check = LivenessCheck(random: Random(2), now: t0);
    run(check, List.filled(200, _open));
    expect(check.challengesDone, isFalse);
    expect(check.readyForPhoto, isFalse);
    expect(check.timedOut(at(31000)), isTrue);
  });

  test('a smiling photo cannot pass the smile action without a neutral face first', () {
    // Find an order that starts with the smile.
    final check = [for (var seed = 0; seed < 100; seed++) LivenessCheck(random: Random(seed), now: t0)]
        .firstWhere((c) => c.challenges.first == LivenessChallenge.smile);
    run(check, List.filled(20, _smile));
    expect(check.step, 0);
  });

  test('swapping to another face starts over', () {
    final check = LivenessCheck(random: Random(4), now: t0);
    run(check, framesFor(check.challenges.first));
    expect(check.step, 1);
    final hint = check.update([const FaceSample(trackingId: 2, leftEyeOpen: 0.9, rightEyeOpen: 0.9, sizeRatio: 0.4)], at(1000));
    expect(hint, LivenessHint.faceChanged);
    expect(check.step, 0);
  });

  test('leaving the frame for long starts over, a short dropout does not', () {
    final check = LivenessCheck(random: Random(5), now: t0);
    run(check, framesFor(check.challenges.first));
    check.update([], at(800));
    expect(check.step, 1);
    check.update([], at(2500));
    expect(check.step, 0);
  });

  test('two faces or a face too far away do not count', () {
    final check = LivenessCheck(random: Random(6), now: t0);
    expect(check.update([_open, _open], t0), LivenessHint.manyFaces);
    expect(check.update([const FaceSample(trackingId: 1, leftEyeOpen: 0.9, rightEyeOpen: 0.9, sizeRatio: 0.1)], t0), LivenessHint.moveCloser);
  });
}
