import 'package:flutter_test/flutter_test.dart';
import 'package:resq_lipa_mobile/services/id_verification_service.dart';

// OCR text from an ID vs the name typed at registration.
void main() {
  test('matches when the ID prints surname first', () {
    expect(IdVerificationService.nameMatches('Juan P. Dela Cruz', 'REPUBLIKA NG PILIPINAS\nDELA CRUZ, JUAN PEDRO\n1990-01-01'), isTrue);
  });

  test('matches with a missing middle name and a suffix', () {
    expect(IdVerificationService.nameMatches('Jose Rizal Jr.', 'Last Name RIZAL First Name JOSE PROTACIO'), isTrue);
  });

  test('handles n with tilde', () {
    expect(IdVerificationService.nameMatches('Santo Niño Reyes', 'REYES SANTO NINO'), isTrue);
  });

  test('rejects someone else\'s ID', () {
    expect(IdVerificationService.nameMatches('Maria Clara Santos', 'DELA CRUZ, JUAN PEDRO'), isFalse);
  });

  test('a shared first name alone is not enough', () {
    expect(IdVerificationService.nameMatches('Juan Santos', 'DELA CRUZ, JUAN PEDRO'), isFalse);
  });
}
