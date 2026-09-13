import 'dart:async';
import 'package:flutter/material.dart';
import 'profile_page.dart';
import 'report_detail_page.dart';
import 'notifications_page.dart';
import 'live_map_page.dart';
import '../services/incident_report_service.dart';
import '../services/notification_service.dart';

class OfficialHomePage extends StatefulWidget {
  const OfficialHomePage({
    super.key,
    this.currentUserId = 0,
    this.currentUserName = '',
    this.currentUserUsername = '',
    this.currentUserEmail = '',
    this.currentUserPhone = '',
    this.currentUserBarangay = '',
    this.currentAccountStatus = '',
    this.currentProfilePhotoUrl,
  });

  final int currentUserId;
  final String currentUserName,
      currentUserUsername,
      currentUserEmail,
      currentUserPhone,
      currentUserBarangay,
      currentAccountStatus;
  final String? currentProfilePhotoUrl;

  @override
  State<OfficialHomePage> createState() => _OfficialHomePageState();
}

class _OfficialHomePageState extends State<OfficialHomePage> {
  // --- State ---
  bool _isLoadingIncidents = false;
  late String? _profilePhotoUrl;

  String _selectedIncidentType = 'All Types';
  int _incidentPage = 0;
  static const int _rowsPerPage = 10;

  // Populated from the API via _fetchIncidents() — routed to this official's barangay.
  List<Map<String, dynamic>> _allIncidents = [];

  // --- Notifications state ---
  int _unreadCount = 0;
  Timer? _pollTimer;

  List<Map<String, dynamic>> get _filteredIncidents {
    return _allIncidents.where((incident) {
      return _selectedIncidentType == 'All Types' ||
          incident['type'] == _selectedIncidentType;
    }).toList();
  }

  List<String> get _incidentTypeOptions {
    final types = _allIncidents
        .map((incident) => incident['type']?.toString() ?? '')
        .where((type) => type.trim().isNotEmpty)
        .toSet()
        .toList()
      ..sort();
    return ['All Types', ...types];
  }

  List<Map<String, dynamic>> get _pagedIncidents {
    final start = _incidentPage * _rowsPerPage;
    if (start >= _filteredIncidents.length) return [];
    final end = start + _rowsPerPage > _filteredIncidents.length
        ? _filteredIncidents.length
        : start + _rowsPerPage;
    return _filteredIncidents.sublist(start, end);
  }

  int get _incidentPageCount {
    if (_filteredIncidents.isEmpty) return 1;
    return ((_filteredIncidents.length - 1) ~/ _rowsPerPage) + 1;
  }

  // --- Fetch from API ---
  Future<void> _fetchIncidents() async {
    setState(() => _isLoadingIncidents = true);
    try {
      final reports = await IncidentReportService.fetchBarangayIncidents(
        officialBarangay: widget.currentUserBarangay,
      );
      setState(() {
        _allIncidents = reports.map(_mapReportToCard).toList();
        _incidentPage = 0;
      });
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Failed to load incidents: $e')),
        );
      }
    } finally {
      if (mounted) setState(() => _isLoadingIncidents = false);
    }
  }

  Future<void> _refreshHome() async {
    await Future.wait([
      _fetchIncidents(),
      _pollNotifications(),
    ]);
  }

  // Normalizes a raw API report into the shape the card/detail UI expects.
  Map<String, dynamic> _mapReportToCard(Map<String, dynamic> r) {
    String field(List<String> keys, [String fallback = '—']) {
      for (final k in keys) {
        final v = r[k];
        if (v != null && v.toString().trim().isNotEmpty) return v.toString();
      }
      return fallback;
    }

    String timeAgo() {
      final raw = field(['created_at', 'submitted_at', 'datetime'], '');
      final dt = DateTime.tryParse(raw)?.toLocal();
      if (dt == null) return '';
      final diff = DateTime.now().difference(dt);
      if (diff.inMinutes < 1) return 'Just now';
      if (diff.inMinutes < 60) return '${diff.inMinutes} mins ago';
      if (diff.inHours < 24) return '${diff.inHours} hour${diff.inHours == 1 ? '' : 's'} ago';
      return '${diff.inDays} day${diff.inDays == 1 ? '' : 's'} ago';
    }

    return {
      'id': field(['id']),
      'type': field(['category', 'type'], 'Incident'),
      'code': field(['reference_number', 'report_code', 'code', 'id']),
      'barangay': field(['assigned_barangay', 'barangay', 'manual_location'], widget.currentUserBarangay),
      'reporter': field(['reporter_name'], 'Anonymous'),
      'time': timeAgo(),
      'status': field(['status'], 'pending'),
      'report': r,
    };
  }

  void _openReportDetails(Map<String, dynamic> incident) {
    final report = incident['report'];
    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (_) => ReportDetailPage(
          report: report is Map<String, dynamic> ? report : incident,
          showMapAction: true,
          canUpdateStatus: true,
          currentUserId: widget.currentUserId,
          onStatusUpdated: _fetchIncidents,
        ),
      ),
    );
  }

  String _statusLabel(String status) {
    switch (status.toLowerCase()) {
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
    switch (status.toLowerCase()) {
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

  // ─── Live Map ───────────────────────────────────────────────────────────
  // Shows every incident currently loaded for this official's barangay
  // (unfiltered by the type dropdown — the map is meant to give the full
  // picture) as pins on an OpenStreetMap view.
  void _openLiveMap() {
    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (_) => LiveMapPage(
          barangay: widget.currentUserBarangay,
          incidents: _allIncidents,
          currentUserId: widget.currentUserId,
          onStatusUpdated: _fetchIncidents,
        ),
      ),
    );
  }

  // ─── Notifications ──────────────────────────────────────────────────────
  void _startNotificationPolling() {
    _pollNotifications(); // fire immediately so the badge isn't stale on open
    _pollTimer = Timer.periodic(const Duration(seconds: 5), (_) {
      _pollNotifications();
    });
  }

  Future<void> _pollNotifications() async {
    try {
      final data = await NotificationService.fetchNotifications(
        widget.currentUserBarangay,
        userId: widget.currentUserId,
      );
      final unreadCount = data['unread_count'] as int;

      if (!mounted) return;
      setState(() {
        _unreadCount = unreadCount;
      });
    } catch (_) {
      // Silent failure — polling just tries again in 5s. Surfacing a
      // SnackBar every 5s on a flaky connection would be worse than
      // a stale badge.
    }
  }

  void _openNotificationsPage() async {
    await Navigator.push(
      context,
      MaterialPageRoute(builder: (_) => NotificationsPage(
        barangay: widget.currentUserBarangay,
        userId: widget.currentUserId,
        canUpdateStatus: true,
      )),
    );
    // Refresh the badge in case notifications were read on that screen.
    _pollNotifications();
  }

  @override
  void initState() {
    super.initState();
    _profilePhotoUrl = widget.currentProfilePhotoUrl;
    _fetchIncidents();
    _startNotificationPolling();
  }

  @override
  void dispose() {
    _pollTimer?.cancel();
    super.dispose();
  }

  Future<bool> _confirmExit() async {
    final shouldExit = await showDialog<bool>(context: context, builder: (dialogContext) => Dialog(
      insetPadding: const EdgeInsets.symmetric(horizontal: 28), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(28)),
      child: Padding(padding: const EdgeInsets.fromLTRB(24, 24, 24, 20), child: Column(mainAxisSize: MainAxisSize.min, children: [
        Container(width: 56, height: 56, decoration: const BoxDecoration(color: Color(0xFFFFE9EC), shape: BoxShape.circle), child: const Icon(Icons.exit_to_app_rounded, color: Color(0xFFB42336), size: 30)),
        const SizedBox(height: 18), const Text('Exit ResQ-Lipa?', style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800, color: Color(0xFF1F2937))), const SizedBox(height: 8),
        const Text('Are you sure you want to exit the app?', textAlign: TextAlign.center, style: TextStyle(color: Color(0xFF64748B), height: 1.4)), const SizedBox(height: 24),
        SizedBox(width: double.infinity, height: 48, child: FilledButton(onPressed: () => Navigator.pop(dialogContext, true), style: FilledButton.styleFrom(backgroundColor: const Color(0xFFB42336), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14))), child: const Text('Exit app', style: TextStyle(fontWeight: FontWeight.w700)))),
        const SizedBox(height: 8), TextButton(onPressed: () => Navigator.pop(dialogContext, false), child: const Text('Stay on home page')),
      ])),
    ));
    return shouldExit ?? false;
  }

  @override
  Widget build(BuildContext context) {
    return WillPopScope(
      onWillPop: _confirmExit,
      child: Scaffold(
      backgroundColor: const Color(0xFFF2F2F2),
      body: SafeArea(
        child: Column(
          children: [
            _buildHeader(),
            Expanded(
              child: RefreshIndicator(
                onRefresh: _refreshHome,
                color: const Color(0xFFB71C1C),
                child: SingleChildScrollView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      _buildInfoCards(),
                      const SizedBox(height: 16),
                      _buildFilterCard(),
                      const SizedBox(height: 16),
                      _buildIncidentList(),
                      const SizedBox(height: 16),
                    ],
                  ),
                ),
              ),
            ),
            _buildBottomBar(),
          ],
        ),
      ),
      ),
    );
  }

  // ─── Header ────────────────────────────────────────────────────────────────
  Widget _buildHeader() {
    return Container(
      decoration: const BoxDecoration(gradient: LinearGradient(colors: [Color(0xFF7F1024), Color(0xFFB42336)])),
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      child: Row(
        children: [
          Container(width: 40, height: 40, padding: const EdgeInsets.all(2), decoration: const BoxDecoration(color: Color(0x33FFFFFF), shape: BoxShape.circle), child: ClipOval(child: Image.asset('assets/images/LC_logo.jpg', fit: BoxFit.cover))),
          const SizedBox(width: 8),
          const Text('ResQ-Lipa', style: TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800)),
          const Spacer(),
          IconButton(
            onPressed: _openNotificationsPage,
            icon: Stack(
              clipBehavior: Clip.none,
              children: [
                const Icon(Icons.notifications_outlined, color: Colors.white, size: 26),
                if (_unreadCount > 0)
                  Positioned(
                    top: -4,
                    right: -6,
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 1),
                      constraints: const BoxConstraints(minWidth: 16, minHeight: 16),
                      decoration: const BoxDecoration(
                        color: Colors.orange,
                        shape: BoxShape.circle,
                      ),
                      child: Center(
                        child: Text(
                          _unreadCount > 99 ? '99+' : '$_unreadCount',
                          textAlign: TextAlign.center,
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 9,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                      ),
                    ),
                  ),
              ],
            ),
          ),
          IconButton(
            onPressed: () {
              Navigator.push(context, MaterialPageRoute(builder: (_) => ProfilePage(
                userId: widget.currentUserId,
                fullName: widget.currentUserName,
                username: widget.currentUserUsername,
                email: widget.currentUserEmail,
                phoneNumber: widget.currentUserPhone,
                barangay: widget.currentUserBarangay,
                accountStatus: widget.currentAccountStatus,
                profilePhotoUrl: _profilePhotoUrl,
                roleLabel: 'Barangay Official',
                onPhotoUpdated: (url) => setState(() => _profilePhotoUrl = url),
              )));
            },
            icon: const Icon(Icons.person_outline, color: Colors.white, size: 26),
          ),
        ],
      ),
    );
  }

  // ─── Info Cards ────────────────────────────────────────────────────────────
  Widget _buildInfoCards() {
    return Column(
      children: [
        _infoCard(
          icon: Icons.assignment_ind_outlined,
          label: 'Assigned Barangay',
          value: widget.currentUserBarangay.isEmpty
                  ? 'No assigned barangay'
                  : widget.currentUserBarangay,
        ),
      ],
    );
  }

  Widget _infoCard({
    required IconData icon,
    required String label,
    required String value,
  }) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      decoration: BoxDecoration(
        color: const Color(0xFFB71C1C).withOpacity(0.85),
        borderRadius: BorderRadius.circular(12),
      ),
      child: Row(
        children: [
          Icon(icon, color: Colors.white70, size: 18),
          const SizedBox(width: 8),
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(label,
                  style: const TextStyle(
                      color: Colors.white70,
                      fontSize: 11,
                      fontWeight: FontWeight.w500)),
              const SizedBox(height: 2),
              Text(value,
                  style: const TextStyle(
                      color: Colors.white,
                      fontSize: 14,
                      fontWeight: FontWeight.bold)),
            ],
          ),
        ],
      ),
    );
  }

  // ─── Filter Card ───────────────────────────────────────────────────────────
  Widget _buildFilterCard() {
    final filtered = _filteredIncidents;
    final total = _allIncidents.length;

    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text('Filter Incident Type',
                      style: TextStyle(
                          fontWeight: FontWeight.bold,
                          fontSize: 14,
                          color: Color(0xFF1A2B4A))),
                  Text(
                    widget.currentUserBarangay.isEmpty
                            ? 'Assigned barangay'
                            : widget.currentUserBarangay,
                    style: TextStyle(fontSize: 12, color: Colors.grey[600]),
                  ),
                ],
              ),
              const Icon(Icons.filter_list, color: Colors.grey),
            ],
          ),
          const SizedBox(height: 12),
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text('Incident Type',
                  style: TextStyle(fontSize: 12, color: Colors.grey)),
              const SizedBox(height: 4),
              _filterDropdown(
                value: _selectedIncidentType,
                items: _incidentTypeOptions,
                onChanged: (val) => setState(() {
                  _selectedIncidentType = val!;
                  _incidentPage = 0;
                }),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Text(
            'Showing ${filtered.length} of $total incidents',
            style: const TextStyle(
                fontSize: 12,
                color: Color(0xFF1976D2),
                fontWeight: FontWeight.w500),
          ),
        ],
      ),
    );
  }

  Widget _filterDropdown({
    required String value,
    required List<String> items,
    required ValueChanged<String?> onChanged,
  }) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10),
      decoration: BoxDecoration(
        border: Border.all(color: const Color(0xFFE0E0E0)),
        borderRadius: BorderRadius.circular(8),
        color: const Color(0xFFF5F5F5),
      ),
      child: DropdownButtonHideUnderline(
        child: DropdownButton<String>(
          value: value,
          isExpanded: true,
          icon: const Icon(Icons.keyboard_arrow_down, size: 18, color: Colors.grey),
          style: const TextStyle(fontSize: 13, color: Color(0xFF333333)),
          items: items
              .map((item) => DropdownMenuItem(value: item, child: Text(item)))
              .toList(),
          onChanged: onChanged,
        ),
      ),
    );
  }

  // ─── Incident List ─────────────────────────────────────────────────────────
  Widget _buildIncidentList() {
    final incidents = _filteredIncidents;
    final pagedIncidents = _pagedIncidents;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            const Text('Barangay Incidents',
                style: TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.bold,
                    color: Color(0xFF1A2B4A))),
            Row(
              children: [
                IconButton(
                  tooltip: 'Refresh reports',
                  onPressed: _isLoadingIncidents ? null : _refreshHome,
                  icon: const Icon(Icons.refresh, color: Color(0xFF1976D2)),
                  visualDensity: VisualDensity.compact,
                ),
                GestureDetector(
                  onTap: _openLiveMap,
                  child: const Text('View Map',
                      style: TextStyle(
                          fontSize: 13,
                          color: Color(0xFF1976D2),
                          fontWeight: FontWeight.w500)),
                ),
              ],
            ),
          ],
        ),
        const SizedBox(height: 12),
        if (_isLoadingIncidents)
          const Center(
            child: Padding(
              padding: EdgeInsets.symmetric(vertical: 30),
              child: CircularProgressIndicator(color: Color(0xFFB71C1C)),
            ),
          )
        else if (incidents.isEmpty)
          const Center(
            child: Padding(
              padding: EdgeInsets.symmetric(vertical: 30),
              child: Text('No incidents found.',
                  style: TextStyle(color: Colors.grey)),
            ),
          )
        else
          Column(
            children: [
              ListView.separated(
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                itemCount: pagedIncidents.length,
                separatorBuilder: (_, __) => const SizedBox(height: 10),
                itemBuilder: (context, index) =>
                    _buildIncidentCard(pagedIncidents[index]),
              ),
              const SizedBox(height: 12),
              _buildPaginationControls(
                totalRows: incidents.length,
                currentPage: _incidentPage,
                pageCount: _incidentPageCount,
                onPrevious: _incidentPage == 0
                    ? null
                    : () => setState(() => _incidentPage--),
                onNext: _incidentPage >= _incidentPageCount - 1
                    ? null
                    : () => setState(() => _incidentPage++),
              ),
            ],
          ),
      ],
    );
  }

  Widget _buildPaginationControls({
    required int totalRows,
    required int currentPage,
    required int pageCount,
    required VoidCallback? onPrevious,
    required VoidCallback? onNext,
  }) {
    final start = totalRows == 0 ? 0 : currentPage * _rowsPerPage + 1;
    final pageEnd = currentPage * _rowsPerPage + _rowsPerPage;
    final end = pageEnd > totalRows ? totalRows : pageEnd;

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Row(
        children: [
          Expanded(
            child: Text(
              'Rows $start-$end of $totalRows',
              style: const TextStyle(fontSize: 12, color: Colors.grey),
            ),
          ),
          IconButton(
            tooltip: 'Previous page',
            onPressed: onPrevious,
            icon: const Icon(Icons.chevron_left),
          ),
          Text(
            '${currentPage + 1} / $pageCount',
            style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700),
          ),
          IconButton(
            tooltip: 'Next page',
            onPressed: onNext,
            icon: const Icon(Icons.chevron_right),
          ),
        ],
      ),
    );
  }

  Widget _buildIncidentCard(Map<String, dynamic> incident) {
    final status = incident['status']?.toString() ?? 'pending';
    final statusColor = _statusColor(status);

    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.04),
            blurRadius: 6,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Row 1: incident type
          Row(
            children: [
              Expanded(
                child: Text(incident['type'],
                    style: const TextStyle(
                        fontWeight: FontWeight.bold,
                        fontSize: 15,
                        color: Color(0xFF1A2B4A))),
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
          // Row 2: code + location
          Row(
            children: [
              Text(incident['code'],
                  style: const TextStyle(fontSize: 12, color: Colors.grey)),
              const SizedBox(width: 6),
              const Icon(Icons.location_on_outlined,
                  size: 12, color: Colors.grey),
              const SizedBox(width: 2),
              Text(incident['barangay'],
                  style: const TextStyle(fontSize: 12, color: Colors.grey)),
            ],
          ),
          const SizedBox(height: 6),
          // Row 3: reporter + time + update button
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                'Reporter: ${incident['reporter']}  •  ${incident['time']}',
                style: const TextStyle(fontSize: 11, color: Colors.grey),
              ),
              SizedBox(
                height: 32,
                child: ElevatedButton.icon(
                  onPressed: () => _openReportDetails(incident),
                  icon: const Icon(Icons.visibility_outlined, size: 13),
                  label: const Text('View',
                      style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600)),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF1976D2),
                    foregroundColor: Colors.white,
                    padding: const EdgeInsets.symmetric(horizontal: 12),
                    shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(8)),
                    elevation: 0,
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  // ─── Bottom Bar ────────────────────────────────────────────────────────────
  Widget _buildBottomBar() {
    return Container(
      decoration: const BoxDecoration(
        color: Colors.white,
        border: Border(top: BorderSide(color: Color(0xFFE0E0E0))),
      ),
      padding: const EdgeInsets.symmetric(vertical: 10),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceEvenly,
        children: [
          _bottomBarItem(
            icon: Icons.map_outlined,
            label: 'Live Map',
            sublabel: 'Track incidents',
            onTap: _openLiveMap,
          ),
          _bottomBarItem(
            icon: Icons.phone_outlined,
            label: 'Hotlines',
            sublabel: 'Emergency contacts',
            iconColor: const Color(0xFF388E3C),
            onTap: () {
              // TODO: Navigator.push to HotlinesPage
            },
          ),
        ],
      ),
    );
  }

  Widget _bottomBarItem({
    required IconData icon,
    required String label,
    required String sublabel,
    required VoidCallback onTap,
    Color iconColor = const Color(0xFF1A2B4A),
  }) {
    return GestureDetector(
      onTap: onTap,
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, color: iconColor, size: 28),
          const SizedBox(height: 4),
          Text(label,
              style: const TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.bold,
                  color: Color(0xFF1A2B4A))),
          Text(sublabel,
              style: const TextStyle(fontSize: 10, color: Color(0xFF5B8DB8))),
        ],
      ),
    );
  }
}
