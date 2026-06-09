import 'package:flutter_test/flutter_test.dart';

import 'package:mining_erp_mobile_blueprint/src/app.dart';

void main() {
  testWidgets('renders bootstrap dashboard', (WidgetTester tester) async {
    await tester.pumpWidget(const MiningErpApp());

    expect(find.text('Mining ERP'), findsOneWidget);
    expect(find.text('Base operativa lista'), findsOneWidget);
    expect(find.text('Ready'), findsOneWidget);
  });
}
