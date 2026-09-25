import 'package:flutter/material.dart';
import 'report_detail_page.dart';
import '../services/incident_report_service.dart';
import 'widgets/app_ui.dart';
import 'services/live_sync_service.dart';

class MyReportsPage extends StatefulWidget {
  // Required so the API can filter down to just this user's own reports.
  final int userId;

  const MyReportsPage({super.key, required this.userId});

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
    LiveSyncService.instance.reports.addListener(_onLiveUpdate);
  }

  @override
  void dispose() {
    LiveSyncService.instance.reports.removeListener(_onLiveUpdate);
    super.dispose();
  }

  void _onLiveUpdate() => _fetchReports(silent: true);

  // [silent] is for live updates: no spinner, and errors keep the old list.
  Future<void> _fetchReports({bool silent = false}) async {
    if (!silent) {
      setState(() {
        _isLoading = true;
        _errorMessage = null;
      });
    }
    try {
      final reports = await IncidentReportService.fetchMyReports(
        userId: widget.userId,
      );
      // Newest first.
      reports.sort((a, b) {
        final aDate = DateTime.tryParse(_field(a, ['created_at', 'submitted_at'], '')) ?? DateTime.fromMillisecondsSinceEpoch(0);
        final bDate = DateTime.tryParse(_field(b, ['created_at', 'submitted_at'], '')) ?? DateTime.fromMillisecondsSinceEpoch(0);
        return bDate.compareTo(aDate);
      });
      if (!mounted) return;
      setState(() => _reports = reports);
    } catch (e) {
      if (!mounted || silent) return;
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

  String _status(Map<String, dynamic> r) =>
      _field(r, ['status'], 'pending').toLowerCase();

  String _statusLabel(String status) {
    switch (status) {
      case 'reviewing':
        return 'Reviewing';
      case 'resolved':
        return 'Resolved';
      case 'dismissed':
        return 'Dismissed';
      default:
        return 'Pending';
    }
  }

  Color _statusColor(String status) {
    switch (status) {
      case 'reviewing':
        return const Color(0xFF1976D2);
      case 'resolved':
        return const Color(0xFF388E3C);
      case 'dismissed':
        return const Color(0xFF757575);
      default:
        return const Color(0xFFF9A825);
    }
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

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF2F2F2),
      appBar: gradientAppBar(
        title: 'My Reports',
        leading: IconButton(
          icon: const Icon(Icons.arrow_back),
          onPressed: () => Navigator.pop(context),
        ),
        actions: [
          IconButton(
            onPressed: () => Navigator.popUntil(context, (route) => route.isFirst),
            icon: const Icon(Icons.home_outlined),
          ),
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
    final status = _status(report);
    final statusColor = _statusColor(status);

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
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                  decoration: BoxDecoration(
                    color: statusColor.withOpacity(0.12),
                    borderRadius: BorderRadius.circular(999),
                  ),
                  child: Text(
                    _statusLabel(status),
                    style: TextStyle(
                      color: statusColor,
                      fontSize: 11,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 6),
            Text(_category(report), style: const TextStyle(fontSize: 13, color: Color(0xFF444444))),
            const SizedBox(height: 4),
            Text(_formatDate(report), style: const TextStyle(fontSize: 12, color: Colors.grey)),
          ],
        ),
      ),
    );
  }

}
