import 'package:flutter_test/flutter_test.dart';

import 'package:mining_erp_mobile_blueprint/src/app.dart';
import 'package:mining_erp_mobile_blueprint/src/core/auth/data/fake_auth_repository.dart';

void main() {
  testWidgets('renders login screen on boot', (WidgetTester tester) async {
    await tester.pumpWidget(
      MiningErpApp(
        authRepository: FakeAuthRepository(),
      ),
    );
    await tester.pump(const Duration(milliseconds: 300));

    expect(find.text('MineOS Control'), findsOneWidget);
    expect(find.text('Entrar'), findsOneWidget);
  });
}
