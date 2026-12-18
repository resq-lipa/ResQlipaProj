import 'dart:math';

import 'package:flutter_test/flutter_test.dart';
import 'package:latlong2/latlong.dart';
import 'package:resq_lipa_mobile/services/lipa_geo.dart';

// Same points as the server check in BarangayBoundaryService, so the app and
// the server agree on which barangay a pin is in.
void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  setUpAll(LipaGeo.load);

  test('loads all 72 barangays', () {
    expect(LipaGeo.barangays.length, 72);
  });

  test('finds the barangay under a pin', () {
    expect(LipaGeo.barangayAt(const LatLng(13.9411, 121.1631)), 'Poblacion Barangay 11');
    expect(LipaGeo.barangayAt(const LatLng(13.94586, 121.15234)), 'San Carlos');
  });

  test('uses the real city limits, not a box', () {
    expect(LipaGeo.isInsideLipa(const LatLng(13.9411, 121.1631)), isTrue);
    // Inside the old rectangle but outside the city.
    expect(LipaGeo.isInsideLipa(const LatLng(13.97, 121.10)), isFalse);
    expect(LipaGeo.isInsideLipa(const LatLng(14.10, 121.16)), isFalse);
  });

  test('the city outline is one closed ring around every barangay', () {
    final outline = LipaGeo.cityOutline;
    expect(outline.length, greaterThan(1000));
    expect(outline.first, outline.last);
    final lats = outline.map((p) => p.latitude), lngs = outline.map((p) => p.longitude);
    for (final p in LipaGeo.barangays.expand((b) => b.rings).expand((r) => r)) {
      expect(p.latitude >= lats.reduce(min) && p.latitude <= lats.reduce(max), isTrue);
      expect(p.longitude >= lngs.reduce(min) && p.longitude <= lngs.reduce(max), isTrue);
    }
  });

  test('reads a barangay out of typed text', () {
    expect(LipaGeo.findInText('Brgy. Kayumanggi, Lipa City')?.name, 'Kayumanggi');
    expect(LipaGeo.findInText('near Poblacion Barangay 10')?.name, 'Poblacion Barangay 10');
    expect(LipaGeo.findInText('Lipa City'), isNull);
  });

  test('search matches barangay names as you type', () {
    expect(LipaGeo.search('kayu').map((b) => b.name), ['Kayumanggi']);
    expect(LipaGeo.search('pagol').length, 3);
  });

  test('every barangay center is inside that barangay', () {
    for (final barangay in LipaGeo.barangays) {
      expect(LipaGeo.barangayAt(barangay.center), barangay.name, reason: barangay.name);
    }
  });

  test('other spellings find the official barangay', () {
    expect(LipaGeo.search('marawoy').map((b) => b.name), ['Marauoy']);
    expect(LipaGeo.findInText('Purok 2, Marawoy, Lipa City')?.name, 'Marauoy');
  });

  test('registration list is the 72 official names in natural order', () {
    final names = LipaGeo.namesInOrder();
    expect(names.length, 72);
    expect(names, containsAll(['Sabang', 'Marauoy', 'Rizal', 'Adya']));
    expect(names.indexOf('Poblacion Barangay 2') < names.indexOf('Poblacion Barangay 10'), isTrue);
  });
}
