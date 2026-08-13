import 'package:flutter/material.dart';

class SystemPolicyPage extends StatelessWidget {
  const SystemPolicyPage({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF2F2F2),
      appBar: AppBar(
        backgroundColor: const Color(0xFFB42336),
        foregroundColor: Colors.white,
        title: const Text('System Policy'),
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: const [
          _PolicySection(
            title: 'Use truthful reports',
            body: 'Submit only real incidents with clear details. False, prank, repeated, or misleading reports may be flagged by the system.',
          ),
          _PolicySection(
            title: 'Share accurate locations',
            body: 'Use GPS or the map picker carefully. The assigned barangay is based on the incident location so officials can receive the correct report.',
          ),
          _PolicySection(
            title: 'Protect personal information',
            body: 'Do not include unnecessary private details about other people. Reporter contact information is used only for report verification and follow-up.',
          ),
          _PolicySection(
            title: 'Decision support only',
            body: 'ResQ-Lipa organizes incident data for barangay and city decision support. It does not replace direct emergency calls for life-threatening situations.',
          ),
          _PolicySection(
            title: 'Emergency hotline',
            body: 'For immediate danger, call 911 first. Submit a report after you are safe.',
          ),
        ],
      ),
    );
  }
}

class _PolicySection extends StatelessWidget {
  const _PolicySection({required this.title, required this.body});

  final String title;
  final String body;

  @override
  Widget build(BuildContext context) {
    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            title,
            style: const TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.w800,
              color: Color(0xFF1A2B4A),
            ),
          ),
          const SizedBox(height: 6),
          Text(
            body,
            style: const TextStyle(
              fontSize: 13,
              height: 1.4,
              color: Color(0xFF64748B),
            ),
          ),
        ],
      ),
    );
  }
}
