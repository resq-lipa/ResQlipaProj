import 'package:flutter/material.dart';
import 'report_incident_page.dart';
import 'my_reports_page.dart';
import 'report_detail_page.dart';
import 'profile_page.dart';

class HomePage extends StatefulWidget {
  final String currentUserName;
  final String currentUserPhone;

  const HomePage({
    super.key,
    this.currentUserName = '',
    this.currentUserPhone = '',
  });

  @override
  State<HomePage> createState() => _HomePageState();
}

class _HomePageState extends State<HomePage> {
  // --- State ---
  bool _isLoadingReports = false;
  String _currentLocation = 'Barangay Balete, Lipa City';
  String _accountType = 'Resident';

  // Dummy reports — replace with API response model
  List<Map<String, dynamic>> _myReports = [
    {
      'type': 'Fire',
      'code': 'RQL-2026-0547',
      'barangay': 'Balete',
      'time': '10 mins ago',
      'status': 'Responding',
    },
    {
      'type': 'Accident',
      'code': 'RQL-2026-0523',
      'barangay': 'Poblacion',
      'time': '1 hour ago',
      'status': 'Resolved',
    },
    {
      'type': 'Medical',
      'code': 'RQL-2026-0498',
      'barangay': 'Tambo',
      'time': '2 hours ago',
      'status': 'Pending',
    },
  ];

  // --- Emergency categories config ---
  final List<Map<String, dynamic>> _categories = [
    {'label': 'Fire', 'icon': Icons.local_fire_department, 'color': Color(0xFFE53935), 'incidentLabel': 'Fire'},
    {'label': 'Accident', 'icon': Icons.car_crash, 'color': Color(0xFFF9A825), 'incidentLabel': 'Accident'},
    {'label': 'Medical', 'icon': Icons.favorite, 'color': Color(0xFFE91E8C), 'incidentLabel': 'Medical Emergency'},
    {'label': 'Crime', 'icon': Icons.remove_moderator, 'color': Color(0xFF7B1FA2), 'incidentLabel': 'Crime / Theft'},
    {'label': 'Traffic', 'icon': Icons.traffic, 'color': Color(0xFFE64A19), 'incidentLabel': 'Traffic Obstruction'},
    {'label': 'Disaster', 'icon': Icons.thunderstorm, 'color': Color(0xFF1976D2), 'incidentLabel': 'Natural Disaster'},
  ];

  // --- Status badge color ---
  Color _statusColor(String status) {
    switch (status) {
      case 'Responding':
        return const Color(0xFF1976D2);
      case 'Resolved':
        return const Color(0xFF388E3C);
      case 'Pending':
        return const Color(0xFFF9A825);
      default:
        return Colors.grey;
    }
  }

  // --- Fetch reports from API (wire up later) ---
  Future<void> _fetchReports() async {
    setState(() => _isLoadingReports = true);
    try {
      // TODO: Replace with actual API call
      await Future.delayed(const Duration(seconds: 1));
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Failed to load reports: $e')),
        );
      }
    } finally {
      if (mounted) setState(() => _isLoadingReports = false);
    }
  }

  @override
  void initState() {
    super.initState();
    _fetchReports();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF2F2F2),
      body: SafeArea(
        child: Column(
          children: [
            _buildHeader(),
            Expanded(
              child: SingleChildScrollView(
                padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    _buildInfoCards(),
                    const SizedBox(height: 16),
                    _buildReportEmergencyButton(),
                    const SizedBox(height: 20),
                    _buildEmergencyCategories(),
                    const SizedBox(height: 20),
                    _buildMyReports(),
                    const SizedBox(height: 20),
                  ],
                ),
              ),
            ),
            _buildBottomBar(),
          ],
        ),
      ),
    );
  }

  // ─── Header ────────────────────────────────────────────────────────────────
  Widget _buildHeader() {
    return Container(
      color: const Color(0xFFB71C1C),
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      child: Row(
        children: [
          const Icon(Icons.health_and_safety, color: Colors.white, size: 28),
          const Spacer(),
          // Notification button
          IconButton(
            onPressed: () {
              // TODO: Navigator.push to NotificationsPage
            },
            icon: Stack(
              clipBehavior: Clip.none,
              children: [
                const Icon(Icons.notifications_outlined, color: Colors.white, size: 26),
                Positioned(
                  top: -2,
                  right: -2,
                  child: Container(
                    width: 10,
                    height: 10,
                    decoration: const BoxDecoration(
                      color: Colors.orange,
                      shape: BoxShape.circle,
                    ),
                  ),
                ),
              ],
            ),
          ),
          // ✅ Profile button — now navigates to ProfilePage
          IconButton(
            onPressed: () {
              Navigator.push(
                context,
                MaterialPageRoute(builder: (context) => const ProfilePage()),
              );
            },
            icon: const Icon(Icons.person_outline, color: Colors.white, size: 26),
          ),
          // Location button
          IconButton(
            onPressed: () {
              // TODO: Show location picker or map
            },
            icon: const Icon(Icons.location_on_outlined, color: Colors.white, size: 26),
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
          icon: Icons.location_on_outlined,
          label: 'Current Location',
          value: _currentLocation,
        ),
        const SizedBox(height: 10),
        _infoCard(
          icon: Icons.shield_outlined,
          label: 'Account Type',
          value: _accountType,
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
                      color: Colors.white70, fontSize: 11, fontWeight: FontWeight.w500)),
              const SizedBox(height: 2),
              Text(value,
                  style: const TextStyle(
                      color: Colors.white, fontSize: 14, fontWeight: FontWeight.bold)),
            ],
          ),
        ],
      ),
    );
  }

  // ─── Report Emergency Button ───────────────────────────────────────────────
  Widget _buildReportEmergencyButton() {
  return SizedBox(
    width: double.infinity,
    height: 58,
    child: ElevatedButton.icon(
      onPressed: () {
        Navigator.push(
          context,
          MaterialPageRoute(
            builder: (context) => ReportIncidentPage(
              currentUserName:  widget.currentUserName,   // ← add this
              currentUserPhone: widget.currentUserPhone,  // ← add this
            ),
          ),
        );
      },
      icon: const Icon(Icons.error_outline, size: 24),
      label: const Text(
        'REPORT EMERGENCY',
        style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold, letterSpacing: 1),
      ),
      style: ElevatedButton.styleFrom(
        backgroundColor: const Color(0xFFB71C1C),
        foregroundColor: Colors.white,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        elevation: 4,
        shadowColor: const Color(0xFFB71C1C).withOpacity(0.5),
      ),
    ),
  );
}

  // ─── Emergency Categories ──────────────────────────────────────────────────
  Widget _buildEmergencyCategories() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text('Emergency Categories',
              style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold, color: Color(0xFF1A2B4A))),
          const SizedBox(height: 16),
          // ✅ FIX: Use Wrap instead of GridView to avoid clipping/tap issues
          Wrap(
            spacing: 8,
            runSpacing: 16,
            children: _categories.map((cat) {
              final itemWidth = (MediaQuery.of(context).size.width - 32 - 32 - 16) / 3;
              return SizedBox(
                width: itemWidth,
                child: InkWell(
                onTap: () {
                  Navigator.push(
                    context,
                    MaterialPageRoute(
                      builder: (context) => ReportIncidentPage(
                        preSelectedCategory: cat['incidentLabel'] as String,
                        currentUserName:     widget.currentUserName,   // ← add this
                        currentUserPhone:    widget.currentUserPhone,  // ← add this
                      ),
                    ),
                  );
                },
                  borderRadius: BorderRadius.circular(12),
                  child: Padding(
                    padding: const EdgeInsets.symmetric(vertical: 8),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Container(
                          width: 56,
                          height: 56,
                          decoration: BoxDecoration(
                            color: (cat['color'] as Color).withOpacity(0.15),
                            shape: BoxShape.circle,
                          ),
                          child: Icon(cat['icon'] as IconData,
                              color: cat['color'] as Color, size: 26),
                        ),
                        const SizedBox(height: 6),
                        Text(
                          cat['label'] as String,
                          style: const TextStyle(fontSize: 12, color: Color(0xFF333333)),
                          textAlign: TextAlign.center,
                        ),
                      ],
                    ),
                  ),
                ),
              );
            }).toList(),
          ),
        ],
      ),
    );
  }

  // ─── My Reports ───────────────────────────────────────────────────────────
  Widget _buildMyReports() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text('My Reports',
                  style: TextStyle(
                      fontSize: 15, fontWeight: FontWeight.bold, color: Color(0xFF1A2B4A))),
              GestureDetector(
                onTap: () {
                  Navigator.push(
                    context,
                    MaterialPageRoute(builder: (context) => const MyReportsPage()),
                  );
                },
                child: const Text('View All',
                    style: TextStyle(
                        fontSize: 13, color: Color(0xFFB71C1C), fontWeight: FontWeight.w500)),
              ),
            ],
          ),
          const SizedBox(height: 12),
          if (_isLoadingReports)
            const Center(
              child: Padding(
                padding: EdgeInsets.symmetric(vertical: 20),
                child: CircularProgressIndicator(color: Color(0xFFB71C1C)),
              ),
            )
          else if (_myReports.isEmpty)
            const Center(
              child: Padding(
                padding: EdgeInsets.symmetric(vertical: 20),
                child: Text('No reports yet.', style: TextStyle(color: Colors.grey)),
              ),
            )
          else
            ListView.separated(
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              itemCount: _myReports.length,
              separatorBuilder: (_, __) => const Divider(height: 1),
              itemBuilder: (context, index) {
                final report = _myReports[index];
                return GestureDetector(
                  onTap: () {
                    Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (context) => ReportDetailPage(report: {
                          'code': report['code'],
                          'type': report['type'],
                          'barangay': 'Barangay ${report['barangay']}, Lipa City',
                          'datetime': report['time'],
                          'status': report['status'],
                          'priority': 'High Priority',
                          'timeline': [
                            {'label': 'Report Submitted', 'time': report['time'], 'done': true, 'icon': Icons.check_circle},
                            {'label': 'AI Classification Complete', 'time': 'Processing...', 'done': true, 'icon': Icons.check_circle},
                            {'label': 'Status Updated', 'time': 'Updated', 'done': true, 'icon': Icons.check_circle},
                            {'label': 'Team En Route', 'time': 'En Route', 'done': report['status'] != 'Pending', 'icon': Icons.people},
                            {'label': 'Team Arrived', 'time': 'Pending', 'done': report['status'] == 'Resolved', 'icon': Icons.location_on},
                            {'label': 'Incident Resolved', 'time': report['status'] == 'Resolved' ? 'Resolved' : 'Pending', 'done': report['status'] == 'Resolved', 'icon': Icons.check_circle_outline},
                          ],
                        }),
                      ),
                    );
                  },
                  child: Padding(
                    padding: const EdgeInsets.symmetric(vertical: 10),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(report['type'],
                                  style: const TextStyle(
                                      fontWeight: FontWeight.bold,
                                      fontSize: 14,
                                      color: Color(0xFF1A2B4A))),
                              const SizedBox(height: 4),
                              Row(
                                children: [
                                  Text(report['code'],
                                      style: const TextStyle(
                                          fontSize: 12, color: Colors.grey)),
                                  const SizedBox(width: 6),
                                  const Icon(Icons.location_on_outlined,
                                      size: 12, color: Colors.grey),
                                  const SizedBox(width: 2),
                                  Text(report['barangay'],
                                      style: const TextStyle(
                                          fontSize: 12, color: Colors.grey)),
                                ],
                              ),
                              const SizedBox(height: 2),
                              Text(report['time'],
                                  style: const TextStyle(fontSize: 11, color: Colors.grey)),
                            ],
                          ),
                        ),
                        Container(
                          padding:
                              const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                          decoration: BoxDecoration(
                            color: _statusColor(report['status']).withOpacity(0.12),
                            borderRadius: BorderRadius.circular(20),
                            border: Border.all(
                                color: _statusColor(report['status']).withOpacity(0.4)),
                          ),
                          child: Text(
                            report['status'],
                            style: TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.w600,
                              color: _statusColor(report['status']),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                );
              },
            ),
        ],
      ),
    );
  }

  // ─── Bottom Bar ───────────────────────────────────────────────────────────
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
            icon: Icons.description_outlined,
            label: 'My Reports',
            sublabel: 'Track status',
            onTap: () {
              Navigator.push(
                context,
                MaterialPageRoute(builder: (context) => const MyReportsPage()),
              );
            },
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
                  fontSize: 13, fontWeight: FontWeight.bold, color: Color(0xFF1A2B4A))),
          Text(sublabel,
              style: const TextStyle(fontSize: 10, color: Color(0xFF5B8DB8))),
        ],
      ),
    );
  }
}