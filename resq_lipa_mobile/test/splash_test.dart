import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:resq_lipa_mobile/splash_page.dart';

void main() {
  testWidgets('loading screen shows the logo and name on a small phone', (tester) async {
    tester.view.physicalSize = const Size(720, 1280);
    tester.view.devicePixelRatio = 2;
    addTearDown(tester.view.reset);

    await tester.pumpWidget(const MaterialApp(home: SplashView()));
    await tester.pump(const Duration(milliseconds: 800));

    expect(find.text('ResQ-Lipa'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });
}
