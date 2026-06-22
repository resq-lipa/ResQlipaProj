import 'package:flutter/material.dart';

class ReportDetailPage extends StatelessWidget {
  final Map<String, dynamic> report;

  const ReportDetailPage({super.key, required this.report});

  Color _statusColor(String status) {
    switch (status) {
      case 'In Progress':
        return const Color(0xFF1976D2);
      case 'Resolved':
        return const Color(0xFF388E3C);
      case 'Pending':
        return const Color(0xFFF9A825);
      default:
        return Colors.grey;
    }
  }

  @override
  Widget build(BuildContext context) {
    final status = report['status'] as String;
    final timeline = report['timeline'] as List<Map<String, dynamic>>;

    return Scaffold(
      backgroundColor: const Color(0xFFF2F2F2),
      appBar: AppBar(
        backgroundColor: const Color(0xFFB71C1C),
        foregroundColor: Colors.white,
        elevation: 0,
        leading: IconButton(
          icon: const Icon(Icons.arrow_back),
          onPressed: () => Navigator.pop(context),
        ),
        title: const Text(
          'My Reports',
          style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18),
        ),
        actions: [
          IconButton(
            onPressed: () {
              // TODO: Navigate to HomePage
            },
            icon: const Icon(Icons.home_outlined),
          ),
          IconButton(
            onPressed: () {},
            icon: const Icon(Icons.grid_view_outlined),
          ),
        ],
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            _buildActiveReportCard(status),
            const SizedBox(height: 16),
            _buildTimelineCard(timeline),
            const SizedBox(height: 16),
            _buildStatusUpdateCard(),
            const SizedBox(height: 16),
            _buildReportHistoryCard(context, status),
            const SizedBox(height: 16),
          ],
        ),
      ),
    );
  }

  // ─── Active Report Card ────────────────────────────────────────────────────
  Widget _buildActiveReportCard(String status) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: const Color(0xFFB71C1C),
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Active Report',
            style: TextStyle(color: Colors.white70, fontSize: 12),
          ),
          const SizedBox(height: 8),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                report['code'],
                style: const TextStyle(
                  color: Colors.white,
                  fontSize: 22,
                  fontWeight: FontWeight.bold,
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
                decoration: BoxDecoration(
                  color: const Color(0xFFF9A825),
                  borderRadius: BorderRadius.circular(20),
                ),
                child: Text(
                  status,
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 12,
                    fontWeight: FontWeight.bold,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Row(
            children: [
              const Icon(Icons.location_on_outlined, color: Colors.white70, size: 14),
              const SizedBox(width: 4),
              Text(
                report['barangay'],
                style: const TextStyle(color: Colors.white70, fontSize: 13),
              ),
            ],
          ),
        ],
      ),
    );
  }

  // ─── Timeline Card ─────────────────────────────────────────────────────────
  Widget _buildTimelineCard(List<Map<String, dynamic>> timeline) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Incident Timeline',
            style: TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.bold,
              color: Color(0xFF1A2B4A),
            ),
          ),
          const SizedBox(height: 4),
          const Text(
            'Real-time status updates',
            style: TextStyle(fontSize: 12, color: Colors.grey),
          ),
          const SizedBox(height: 20),
          ...List.generate(timeline.length, (index) {
            final step = timeline[index];
            final isLast = index == timeline.length - 1;
            final isDone = step['done'] as bool;
            final isPending = !isDone;

            return Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Icon + vertical line
                Column(
                  children: [
                    Container(
                      width: 40,
                      height: 40,
                      decoration: BoxDecoration(
                        color: isDone
                            ? const Color(0xFF43A047)
                            : const Color(0xFFEEEEEE),
                        shape: BoxShape.circle,
                      ),
                      child: Icon(
                        step['icon'] as IconData,
                        color: isDone ? Colors.white : Colors.grey,
                        size: 20,
                      ),
                    ),
                    if (!isLast)
                      Container(
                        width: 2,
                        height: 36,
                        color: isDone
                            ? const Color(0xFF43A047)
                            : const Color(0xFFE0E0E0),
                      ),
                  ],
                ),
                const SizedBox(width: 14),
                Expanded(
                  child: Padding(
                    padding: const EdgeInsets.only(top: 8),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          step['label'] as String,
                          style: TextStyle(
                            fontSize: 14,
                            fontWeight: FontWeight.w600,
                            color: isPending
                                ? Colors.grey
                                : const Color(0xFF1A2B4A),
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          step['time'] as String,
                          style: TextStyle(
                            fontSize: 12,
                            color: isPending
                                ? const Color(0xFFF9A825)
                                : Colors.grey,
                          ),
                        ),
                        if (!isLast) const SizedBox(height: 16),
                      ],
                    ),
                  ),
                ),
              ],
            );
          }),
        ],
      ),
    );
  }

  // ─── Status Update Card ────────────────────────────────────────────────────
  Widget _buildStatusUpdateCard() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: const Color(0xFFE3F2FD),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: const Color(0xFF90CAF9)),
      ),
      child: Row(
        children: [
          Container(
            width: 42,
            height: 42,
            decoration: const BoxDecoration(
              color: Color(0xFF1976D2),
              shape: BoxShape.circle,
            ),
            child: const Icon(Icons.access_time, color: Colors.white, size: 22),
          ),
          const SizedBox(width: 12),
          const Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                'Status Update',
                style: TextStyle(
                  color: Color(0xFF1976D2),
                  fontWeight: FontWeight.bold,
                  fontSize: 14,
                ),
              ),
              SizedBox(height: 2),
              Text(
                'Incident is being monitored by officials',
                style: TextStyle(color: Color(0xFF1976D2), fontSize: 12),
              ),
            ],
          ),
        ],
      ),
    );
  }

  // ─── Report History Card ───────────────────────────────────────────────────
  Widget _buildReportHistoryCard(BuildContext context, String activeStatus) {
    // In the detail view, show the current report's history entry + siblings
    // TODO: Replace with actual API list of reports
    final historyItems = [
      {
        'code': report['code'],
        'type': report['type'],
        'datetime': report['datetime'],
        'status': report['status'],
        'priority': report['priority'],
      },
    ];

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Report History',
            style: TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.bold,
              color: Color(0xFF1A2B4A),
            ),
          ),
          const SizedBox(height: 12),
          ...historyItems.map((item) => _historyItem(item)),
        ],
      ),
    );
  }

  Widget _historyItem(Map<String, dynamic> item) {
    final status = item['status'] as String;
    final priority = item['priority'] as String;

    Color statusColor;
    switch (status) {
      case 'In Progress':
        statusColor = const Color(0xFF1976D2);
        break;
      case 'Resolved':
        statusColor = const Color(0xFF388E3C);
        break;
      default:
        statusColor = Colors.grey;
    }

    Color priorityColor;
    switch (priority) {
      case 'High Priority':
        priorityColor = const Color(0xFFB71C1C);
        break;
      case 'Medium Priority':
        priorityColor = const Color(0xFFF9A825);
        break;
      default:
        priorityColor = Colors.grey;
    }

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: const Color(0xFFF9F9F9),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: const Color(0xFFE0E0E0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                item['code'] as String,
                style: const TextStyle(
                  fontWeight: FontWeight.bold,
                  fontSize: 14,
                  color: Color(0xFF1A2B4A),
                ),
              ),
              _smallBadge(status, statusColor),
            ],
          ),
          const SizedBox(height: 4),
          Text(item['type'] as String,
              style: const TextStyle(fontSize: 12, color: Color(0xFF444444))),
          const SizedBox(height: 4),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(item['datetime'] as String,
                  style: const TextStyle(fontSize: 11, color: Colors.grey)),
              _smallBadge(priority, priorityColor),
            ],
          ),
        ],
      ),
    );
  }

  Widget _smallBadge(String label, Color color) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: color.withOpacity(0.12),
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: color.withOpacity(0.4)),
      ),
      child: Text(
        label,
        style: TextStyle(
          fontSize: 10,
          fontWeight: FontWeight.w600,
          color: color,
        ),
      ),
    );
  }
}