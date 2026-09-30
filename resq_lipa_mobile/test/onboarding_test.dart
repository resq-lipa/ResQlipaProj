import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:resq_lipa_mobile/onboarding_page.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  testWidgets('three pages, then Get started saves the flag', (tester) async {
    SharedPreferences.setMockInitialValues({});
    tester.view.physicalSize = const Size(720, 1280);
    tester.view.devicePixelRatio = 2;
    addTearDown(tester.view.reset);

    var done = false;
    await tester.pumpWidget(MaterialApp(home: OnboardingPage(onDone: () => done = true)));
    expect(await OnboardingPage.seen(), isFalse);
    expect(find.text('Report an emergency in seconds'), findsOneWidget);

    await tester.tap(find.text('Next'));
    await tester.pumpAndSettle();
    expect(find.text('Sent to the right barangay'), findsOneWidget);

    await tester.tap(find.text('Next'));
    await tester.pumpAndSettle();
    expect(find.text('Get started'), findsOneWidget);

    await tester.tap(find.text('Get started'));
    await tester.pumpAndSettle();
    expect(done, isTrue);
    expect(await OnboardingPage.seen(), isTrue);
    expect(tester.takeException(), isNull);
  });

  testWidgets('Skip also saves the flag', (tester) async {
    SharedPreferences.setMockInitialValues({});
    var done = false;
    await tester.pumpWidget(MaterialApp(home: OnboardingPage(onDone: () => done = true)));
    await tester.tap(find.text('Skip'));
    await tester.pumpAndSettle();
    expect(done, isTrue);
    expect(await OnboardingPage.seen(), isTrue);
  });
}
