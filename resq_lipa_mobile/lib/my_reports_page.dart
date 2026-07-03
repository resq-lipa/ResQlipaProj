import 'package:flutter/material.dart';
import 'report_detail_page.dart';
import '../services/incident_report_service.dart';

class MyReportsPage extends StatefulWidget {
  // Pass this in once you have auth/session info wired up, so the API
  // can filter to "my" reports. Leave null for now to fetch everything.
  final String? reporterContact;

  const MyReportsPage({super.key, this.reporterContact});

  @override
  State<MyReportsPage> createState() => _MyReportsPageState();
}

class _MyReportsPageState extends State<MyReportsPage> {
  bool _isLoading = true;
  String? _errorMessage;
  List<Map<String, dynamic>> _reports = [];

  @override
  void initState() {
    super.initState();
    _fetchReports();
  }

  Future<void> _fetchReports() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });
    try {
      final reports = await IncidentReportService.getMyReports(
        reporterContact: widget.reporterContact,
      );
      if (!mounted) return;
      setState(() => _reports = reports);
    } catch (e) {
      if (!mounted) return;
      setState(() => _errorMessage = e.toString().replaceFirst('Exception: ', ''));
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  // ── Backend field names can vary — read the first matching key ────────────
  String _field(Map<String, dynamic> r, List<String> keys, [String fallback = '—']) {
    for (final k in keys) {
      final v = r[k];
      if (v != null && v.toString().trim().isNotEmpty) return v.toString();
    }
    return fallback;
  }

  String _code(Map<String, dynamic> r) =>
      _field(r, ['reference_number', 'report_code', 'code', 'id']);

  String _category(Map<String, dynamic> r) =>
      _field(r, ['category', 'type'], 'Incident');

  String _statusLabel(Map<String, dynamic> r) {
    final s = _field(r, ['status'], 'pending').toLowerCase();
    if (s.contains('progress') || s == 'responding') return 'In Progress';
    if (s.contains('resolve')) return 'Resolved';
    if (s.contains('reject') || s.contains('cancel')) return 'Rejected';
    return 'Pending';
  }

  String _priorityLabel(Map<String, dynamic> r) {
    final p = _field(r, ['priority'], 'normal').toLowerCase();
    if (p.contains('high')) return 'High Priority';
    if (p.contains('med')) return 'Medium Priority';
    if (p.contains('low')) return 'Low Priority';
    return 'Normal Priority';
  }

  String _formatDate(Map<String, dynamic> r) {
    final raw = _field(r, ['created_at', 'submitted_at', 'datetime'], '');
    if (raw.isEmpty || raw == '—') return '';
    final dt = DateTime.tryParse(raw)?.toLocal();
    if (dt == null) return raw;
    const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    final hour12 = dt.hour % 12 == 0 ? 12 : dt.hour % 12;
    final period = dt.hour >= 12 ? 'PM' : 'AM';
    final minute = dt.minute.toString().padLeft(2, '0');
    final now = DateTime.now();
    final isToday = dt.year == now.year && dt.month == now.month && dt.day == now.day;
    final datePart = isToday ? 'Today' : '${months[dt.month - 1]} ${dt.day}';
    return '$datePart, $hour12:$minute $period';
  }

  Color _statusColor(String status) {
    switch (status) {
      case 'In Progress': return const Color(0xFF1976D2);
      case 'Resolved':    return const Color(0xFF388E3C);
      case 'Rejected':    return const Color(0xFFB71C1C);
      case 'Pending':     return const Color(0xFFF9A825);
      default:            return Colors.grey;
    }
  }

  Color _priorityColor(String priority) {
    switch (priority) {
      case 'High Priority':   return const Color(0xFFB71C1C);
      case 'Medium Priority': return const Color(0xFFF9A825);
      case 'Low Priority':    return const Color(0xFF388E3C);
      default:                return Colors.grey;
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
        title: const Text('My Reports',
            style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18)),
        actions: [
          IconButton(onPressed: () {}, icon: const Icon(Icons.home_outlined)),
          IconButton(onPressed: _fetchReports, icon: const Icon(Icons.refresh)),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: _fetchReports,
        color: const Color(0xFFB71C1C),
        child: _buildBody(),
      ),
    );
  }

  Widget _buildBody() {
    if (_isLoading) {
      return const Center(child: CircularProgressIndicator(color: Color(0xFFB71C1C)));
    }
    if (_errorMessage != null) {
      return ListView(
        children: [
          const SizedBox(height: 80),
          const Icon(Icons.error_outline, color: Colors.grey, size: 40),
          const SizedBox(height: 12),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 24),
            child: Text(
              'Failed to load reports: $_errorMessage',
              textAlign: TextAlign.center,
              style: const TextStyle(color: Colors.grey),
            ),
          ),
          const SizedBox(height: 12),
          Center(child: TextButton(onPressed: _fetchReports, child: const Text('Try again'))),
        ],
      );
    }
    if (_reports.isEmpty) {
      return ListView(
        children: const [
          SizedBox(height: 100),
          Center(child: Text('No reports yet.', style: TextStyle(color: Colors.grey))),
        ],
      );
    }
    return ListView.separated(
      padding: const EdgeInsets.all(16),
      itemCount: _reports.length,
      separatorBuilder: (_, __) => const SizedBox(height: 12),
      itemBuilder: (context, index) => _buildReportCard(_reports[index]),
    );
  }

  Widget _buildReportCard(Map<String, dynamic> report) {
    final status = _statusLabel(report);
    final priority = _priorityLabel(report);

    return GestureDetector(
      onTap: () {
        Navigator.push(
          context,
          MaterialPageRoute(builder: (context) => ReportDetailPage(report: report)),
        );
      },
      child: Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(14),
          boxShadow: [
            BoxShadow(color: Colors.black.withOpacity(0.05), blurRadius: 6, offset: const Offset(0, 2)),
          ],
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Expanded(
                  child: Text(_code(report),
                      style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 15, color: Color(0xFF1A2B4A)),
                      overflow: TextOverflow.ellipsis),
                ),
                _badge(status, _statusColor(status)),
              ],
            ),
            const SizedBox(height: 6),
            Text(_category(report), style: const TextStyle(fontSize: 13, color: Color(0xFF444444))),
            const SizedBox(height: 4),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Expanded(child: Text(_formatDate(report), style: const TextStyle(fontSize: 12, color: Colors.grey))),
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
      padding: EdgeInsets.symmetric(horizontal: small ? 8 : 10, vertical: small ? 3 : 4),
      decoration: BoxDecoration(
        color: color.withOpacity(0.12),
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: color.withOpacity(0.4)),
      ),
      child: Text(label, style: TextStyle(fontSize: small ? 10 : 11, fontWeight: FontWeight.w600, color: color)),
    );
  }
}