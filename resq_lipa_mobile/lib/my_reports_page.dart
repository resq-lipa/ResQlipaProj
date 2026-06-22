import 'package:flutter/material.dart';
import 'report_detail_page.dart';

class MyReportsPage extends StatefulWidget {
  const MyReportsPage({super.key});

  @override
  State<MyReportsPage> createState() => _MyReportsPageState();
}

class _MyReportsPageState extends State<MyReportsPage> {
  bool _isLoading = false;

  // Dummy data — replace with API response
  final List<Map<String, dynamic>> _reports = [
    {
      'code': 'RQL-2026-0547',
      'type': 'Fire Emergency',
      'barangay': 'Barangay Poblacion, Lipa City',
      'datetime': 'Today, 2:30 PM',
      'status': 'In Progress',
      'priority': 'High Priority',
      'timeline': [
        {'label': 'Report Submitted', 'time': '2:30 PM', 'done': true, 'icon': Icons.check_circle},
        {'label': 'AI Classification Complete', 'time': '2:31 PM', 'done': true, 'icon': Icons.check_circle},
        {'label': 'Status Updated', 'time': '2:35 PM', 'done': true, 'icon': Icons.check_circle},
        {'label': 'Team En Route', 'time': '2:40 PM', 'done': true, 'icon': Icons.people},
        {'label': 'Team Arrived', 'time': 'Pending', 'done': false, 'icon': Icons.location_on},
        {'label': 'Incident Resolved', 'time': 'Pending', 'done': false, 'icon': Icons.check_circle_outline},
      ],
    },
    {
      'code': 'RQL-2026-0523',
      'type': 'Accident Emergency',
      'barangay': 'Barangay Poblacion, Lipa City',
      'datetime': 'May 21, 3:45 PM',
      'status': 'Resolved',
      'priority': 'Medium Priority',
      'timeline': [
        {'label': 'Report Submitted', 'time': '3:45 PM', 'done': true, 'icon': Icons.check_circle},
        {'label': 'AI Classification Complete', 'time': '3:46 PM', 'done': true, 'icon': Icons.check_circle},
        {'label': 'Status Updated', 'time': '3:50 PM', 'done': true, 'icon': Icons.check_circle},
        {'label': 'Team En Route', 'time': '3:55 PM', 'done': true, 'icon': Icons.people},
        {'label': 'Team Arrived', 'time': '4:10 PM', 'done': true, 'icon': Icons.location_on},
        {'label': 'Incident Resolved', 'time': '4:45 PM', 'done': true, 'icon': Icons.check_circle_outline},
      ],
    },
    {
      'code': 'RQL-2026-0498',
      'type': 'Medical Emergency',
      'barangay': 'Barangay Tambo, Lipa City',
      'datetime': 'May 20, 10:15 AM',
      'status': 'Resolved',
      'priority': 'High Priority',
      'timeline': [
        {'label': 'Report Submitted', 'time': '10:15 AM', 'done': true, 'icon': Icons.check_circle},
        {'label': 'AI Classification Complete', 'time': '10:16 AM', 'done': true, 'icon': Icons.check_circle},
        {'label': 'Status Updated', 'time': '10:20 AM', 'done': true, 'icon': Icons.check_circle},
        {'label': 'Team En Route', 'time': '10:25 AM', 'done': true, 'icon': Icons.people},
        {'label': 'Team Arrived', 'time': '10:40 AM', 'done': true, 'icon': Icons.location_on},
        {'label': 'Incident Resolved', 'time': '11:10 AM', 'done': true, 'icon': Icons.check_circle_outline},
      ],
    },
  ];

  Future<void> _fetchReports() async {
    setState(() => _isLoading = true);
    try {
      // TODO: Replace with actual API call
      // final reports = await ApiService.getMyReports();
      // setState(() => _reports = reports);
      await Future.delayed(const Duration(milliseconds: 500));
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Failed to load reports: $e')),
        );
      }
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  @override
  void initState() {
    super.initState();
    _fetchReports();
  }

  Color _statusColor(String status) {
    switch (status) {
      case 'In Progress':
        return const Color(0xFF1976D2);
      case 'Resolved':
        return const Color(0xFF388E3C);
      case 'Pending':
        return const Color(0xFFF9A825);
      case 'Responding':
        return const Color(0xFF1976D2);
      default:
        return Colors.grey;
    }
  }

  Color _priorityColor(String priority) {
    switch (priority) {
      case 'High Priority':
        return const Color(0xFFB71C1C);
      case 'Medium Priority':
        return const Color(0xFFF9A825);
      case 'Low Priority':
        return const Color(0xFF388E3C);
      default:
        return Colors.grey;
    }
  }

  @override
  Widget build(BuildContext context) {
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
      body: _isLoading
          ? const Center(child: CircularProgressIndicator(color: Color(0xFFB71C1C)))
          : _reports.isEmpty
              ? const Center(child: Text('No reports yet.', style: TextStyle(color: Colors.grey)))
              : ListView.separated(
                  padding: const EdgeInsets.all(16),
                  itemCount: _reports.length,
                  separatorBuilder: (_, __) => const SizedBox(height: 12),
                  itemBuilder: (context, index) {
                    final report = _reports[index];
                    return _buildReportCard(report);
                  },
                ),
    );
  }

  Widget _buildReportCard(Map<String, dynamic> report) {
    final status = report['status'] as String;
    final priority = report['priority'] as String;

    return GestureDetector(
      onTap: () {
        Navigator.push(
          context,
          MaterialPageRoute(
            builder: (context) => ReportDetailPage(report: report),
          ),
        );
      },
      child: Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(14),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withOpacity(0.05),
              blurRadius: 6,
              offset: const Offset(0, 2),
            ),
          ],
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  report['code'],
                  style: const TextStyle(
                    fontWeight: FontWeight.bold,
                    fontSize: 15,
                    color: Color(0xFF1A2B4A),
                  ),
                ),
                _badge(status, _statusColor(status)),
              ],
            ),
            const SizedBox(height: 6),
            Text(
              report['type'],
              style: const TextStyle(fontSize: 13, color: Color(0xFF444444)),
            ),
            const SizedBox(height: 4),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  report['datetime'],
                  style: const TextStyle(fontSize: 12, color: Colors.grey),
                ),
                _badge(priority, _priorityColor(priority), small: true),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _badge(String label, Color color, {bool small = false}) {
    return Container(
      padding: EdgeInsets.symmetric(
        horizontal: small ? 8 : 10,
        vertical: small ? 3 : 4,
      ),
      decoration: BoxDecoration(
        color: color.withOpacity(0.12),
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: color.withOpacity(0.4)),
      ),
      child: Text(
        label,
        style: TextStyle(
          fontSize: small ? 10 : 11,
          fontWeight: FontWeight.w600,
          color: color,
        ),
      ),
    );
  }
}