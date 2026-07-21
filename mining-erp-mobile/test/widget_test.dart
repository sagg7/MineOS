import 'package:flutter_test/flutter_test.dart';
import 'package:flutter/widgets.dart';

import 'package:mining_erp_mobile_blueprint/src/app.dart';
import 'package:mining_erp_mobile_blueprint/src/core/auth/data/fake_auth_repository.dart';

void main() {
  testWidgets('renders login screen on boot', (WidgetTester tester) async {
    await tester.pumpWidget(
      MiningErpApp(
        authRepository: FakeAuthRepository(),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.byType(EditableText), findsWidgets);
    expect(
      find.text('Entrar').evaluate().isNotEmpty ||
          find.text('Sign in').evaluate().isNotEmpty,
      isTrue,
    );
  });
}
