import 'package:flutter/material.dart';
import 'package:mining_erp_mobile_blueprint/src/shared/widgets/status_card.dart';

class DashboardScreen extends StatelessWidget {
  const DashboardScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Mining ERP'),
      ),
      body: ListView(
        padding: const EdgeInsets.all(24),
        children: const [
          Text(
            'Base operativa lista',
            style: TextStyle(fontSize: 28, fontWeight: FontWeight.w700),
          ),
          SizedBox(height: 12),
          Text(
            'Usa esta app como punto de partida para flujos de campo, aprobaciones y tableros operativos.',
          ),
          SizedBox(height: 24),
          StatusCard(
            title: 'Backend contract',
            description: 'API v1 preparada para health checks y contratos modulares.',
            stateLabel: 'Ready',
          ),
          SizedBox(height: 12),
          StatusCard(
            title: 'Quality gates',
            description: 'Flutter analyze y flutter test forman parte del gate base.',
            stateLabel: 'Enabled',
          ),
          SizedBox(height: 12),
          StatusCard(
            title: 'Security',
            description: 'Los cambios sensibles deben pasar por security-engineer y checklist agentic.',
            stateLabel: 'Required',
          ),
        ],
      ),
    );
  }
}
