import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';
import 'widgets/app_ui.dart';

// System Policy & Terms of Use.
//
// Opened from registration (with [requireAcceptance] = true, so the page
// pops `true` when the person taps "I Agree") and from the report form.
class SystemPolicyPage extends StatefulWidget {
  const SystemPolicyPage({super.key, this.requireAcceptance = false});

  final bool requireAcceptance;

  @override
  State<SystemPolicyPage> createState() => _SystemPolicyPageState();
}

class _PolicySectionData {
  const _PolicySectionData({
    required this.icon,
    required this.title,
    required this.summary,
    required this.points,
  });

  final IconData icon;
  final String title;
  final String summary;
  final List<String> points;
}

const String _lastUpdated = 'September 19, 2026';

const List<_PolicySectionData> _sections = [
  _PolicySectionData(
    icon: Icons.info_outline_rounded,
    title: 'About ResQ-Lipa',
    summary: 'One place to report incidents in Lipa City.',
    points: [
      'ResQ-Lipa is an incident reporting and monitoring system for Lipa City, Batangas.',
      'Many residents post emergencies and other concerns on social media pages, where they are easy to miss and cannot be tracked. ResQ-Lipa gives those reports one official channel that responders can actually monitor.',
      'Residents report emergencies and incidents with a description, photos and an exact location.',
      'Each report goes straight to the barangay where the incident happened so barangay officials can review and respond.',
      "City disaster and emergency staff see every report on one map, so they know where incidents are happening across Lipa City.",
    ],
  ),
  _PolicySectionData(
    icon: Icons.verified_user_outlined,
    title: 'Accounts & Verification',
    summary: 'Sign up and start reporting right away.',
    points: [
      'Register with your real full name, an active mobile number and email, and the barangay where you live.',
      'There is no approval wait. Your account is ready as soon as you enter the code sent to your email.',
      'You also submit a valid ID (front and back) and a selfie. These are kept on file with your account and are only opened by authorized administrators when needed, for example to look into false or prank reports.',
      'Keep only one account. Do not share your login or let other people report using your account.',
      'Barangay official accounts are created and assigned to a barangay by the city administrator.',
      'Accounts with false information, or accounts used in violation of this policy, may be suspended or deactivated.',
    ],
  ),
  _PolicySectionData(
    icon: Icons.assignment_turned_in_outlined,
    title: 'Reporting Responsibilities',
    summary: 'Report real incidents, clearly and safely.',
    points: [
      'Submit only incidents that are really happening or have really happened.',
      'Choose the category that fits best and describe what you see: what happened, how many people are involved, and any immediate danger.',
      'Attach photos only if you can take them safely. Never put yourself at risk to get a photo.',
      'Before sending a new report, check whether you already reported the same incident. Repeated reports slow down the response.',
      'If the situation changes or gets worse, call the emergency hotline right away. Do not wait for a status update.',
    ],
  ),
  _PolicySectionData(
    icon: Icons.gpp_bad_outlined,
    title: 'False & Prank Reports',
    summary: 'Misuse is flagged, reviewed and sanctioned.',
    points: [
      'False, prank, joke, misleading or intentionally duplicated reports are not allowed.',
      'The system automatically checks reports and may flag suspicious ones. A barangay official reviews every flagged report before acting on it.',
      'Reports confirmed to be false are dismissed and recorded on the account that sent them. Because every account is tied to a confirmed email and an ID on file, misuse can be traced to the person responsible.',
      'Repeated or serious misuse can lead to account suspension or deactivation, and may be reported to the proper authorities under applicable laws.',
    ],
  ),
  _PolicySectionData(
    icon: Icons.my_location_rounded,
    title: 'Location Data',
    summary: 'Used to route your report to the right barangay.',
    points: [
      'With your permission, the app reads your device location to show where you are and to pin the incident location on your report.',
      'Maps and incident locations are limited to Lipa City. Reports outside the city boundary cannot be submitted.',
      'The assigned barangay is based on where the incident is, not on where you live.',
      'You can deny location access and set the location manually on the map. Pin the exact spot as closely as you can.',
      'Barangay officials may use their own location only to calculate the route and travel time to an incident.',
    ],
  ),
  _PolicySectionData(
    icon: Icons.photo_camera_outlined,
    title: 'Photos & Media',
    summary: 'Evidence for verification, handled with care.',
    points: [
      'Photos are used to verify the incident and help responders prepare.',
      'Avoid showing the faces of bystanders, victims or minors unless it is needed to understand the incident.',
      'Do not upload unrelated, offensive or explicit images. They will be removed and may lead to account action.',
      'Photos you upload may be viewed by the officials handling the report and by city administrators.',
    ],
  ),
  _PolicySectionData(
    icon: Icons.lock_outline_rounded,
    title: 'Data Privacy',
    summary: 'In line with the Data Privacy Act of 2012 (RA 10173).',
    points: [
      'We collect your name, username, email, mobile number and barangay; your ID images and selfie; the reports you submit (description, category, photos, location, time); and a device token used for push notifications.',
      'This data is used only to verify accounts, process and respond to incidents, send you updates, and produce incident statistics for the city.',
      'Your contact details are visible only to the barangay officials handling your report and to authorized city administrators.',
      'Your personal data is never sold or shared for advertising.',
      'Some report descriptions are also processed by a third-party AI service to help classify them (see Automated Classification).',
      'You can delete your account at any time from Profile > Delete account. Your ID photos, selfie and profile photo are deleted with it. Reports you already sent stay on record for the city, but without your name or contact number.',
      'Under RA 10173 you can also ask to see your data or have it corrected. Contact your barangay hall or the system administrator to make a request.',
    ],
  ),
  _PolicySectionData(
    icon: Icons.auto_awesome_outlined,
    title: 'Automated Classification',
    summary: 'The system helps sort reports. People decide.',
    points: [
      'Report descriptions are analyzed automatically to suggest a category and to detect possible false reports.',
      'When the system is unsure about a report, the text of its description is sent to a third-party AI service for a second opinion. Your name, contact details, photos and location are not sent, so avoid typing personal details in the description that are not needed.',
      'These second opinions are reviewed by people before they are used to improve ResQ-Lipa's own classifier.',
      'These suggestions can be wrong. They help officials prioritize but never replace human judgment.',
      'Every final decision to review, resolve or dismiss a report is made by an authorized official.',
    ],
  ),
  _PolicySectionData(
    icon: Icons.notifications_active_outlined,
    title: 'Notifications',
    summary: 'Status updates and new-report alerts.',
    points: [
      'Residents get a notification when the status of their report changes: Pending, Reviewing, Resolved or Dismissed.',
      'Barangay officials get a notification when a new report comes in for their barangay.',
      'Keep notifications turned on for ResQ-Lipa so you do not miss updates.',
    ],
  ),
  _PolicySectionData(
    icon: Icons.badge_outlined,
    title: 'For Barangay Officials',
    summary: 'Duties that come with an official account.',
    points: [
      'Review new reports quickly and set an accurate status for each one.',
      'Add clear remarks when you resolve a report, and always give a reason when you dismiss one.',
      'Use reporter information only to verify and respond to the incident.',
      'Do not share screenshots, photos or personal details from reports on social media or with unauthorized people.',
      'Official accounts may be audited. Every status change is logged with who made it and when.',
    ],
  ),
  _PolicySectionData(
    icon: Icons.report_gmailerrorred_outlined,
    title: 'Limitations',
    summary: 'This app does not replace emergency hotlines.',
    points: [
      'ResQ-Lipa is not a replacement for calling 911 or your local emergency hotline.',
      'Reports need an internet connection. If a report fails to send, call for help directly.',
      'Response times depend on how many responders are available and on conditions on the ground. They cannot be guaranteed.',
    ],
  ),
  _PolicySectionData(
    icon: Icons.update_rounded,
    title: 'Changes & Contact',
    summary: 'How this policy is updated.',
    points: [
      'This policy may be updated as the system improves. The date at the top of this page shows the latest version.',
      'If you keep using ResQ-Lipa after an update, you accept the updated policy.',
      'For questions, concerns or data requests, contact your barangay hall or the ResQ-Lipa system administrator.',
    ],
  ),
];

class _SystemPolicyPageState extends State<SystemPolicyPage> {
  final Set<int> _expanded = {};

  bool get _allExpanded => _expanded.length == _sections.length;

  void _toggleAll() {
    setState(() {
      if (_allExpanded) {
        _expanded.clear();
      } else {
        _expanded.addAll(List.generate(_sections.length, (i) => i));
      }
    });
  }

  Future<void> _call911() async {
    final ok = await launchUrl(Uri(scheme: 'tel', path: '911'));
    if (!ok && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Unable to open the phone dialer.')),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: kPageBg,
      appBar: gradientAppBar(title: 'System Policy & Terms'),
      body: SafeArea(
        top: false,
        child: Column(
          children: [
            Expanded(
              child: ListView(
                padding: const EdgeInsets.fromLTRB(16, 16, 16, 24),
                children: [
                  _buildHero(),
                  const SizedBox(height: 16),
                  _buildEmergencyCallout(),
                  const SizedBox(height: 16),
                  _buildAtAGlance(),
                  const SizedBox(height: 20),
                  Row(
                    children: [
                      const Expanded(
                        child: Text('Full Policy',
                            style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold, color: kInk)),
                      ),
                      TextButton(
                        onPressed: _toggleAll,
                        style: TextButton.styleFrom(foregroundColor: kBrandRed),
                        child: Text(_allExpanded ? 'Collapse all' : 'Expand all'),
                      ),
                    ],
                  ),
                  const SizedBox(height: 4),
                  for (var i = 0; i < _sections.length; i++) _buildSection(i),
                  const SizedBox(height: 8),
                  const Text(
                    'By creating an account or submitting a report, you confirm that you have read, understood and agree to this System Policy and Terms of Use.',
                    textAlign: TextAlign.center,
                    style: TextStyle(fontSize: 12, color: kMuted, height: 1.45),
                  ),
                ],
              ),
            ),
            if (widget.requireAcceptance) _buildAcceptBar(),
          ],
        ),
      ),
    );
  }

  Widget _buildHero() {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: heroCardDecoration(),
      child: Row(
        children: [
          Container(
            padding: const EdgeInsets.all(6),
            decoration: BoxDecoration(color: Colors.white.withOpacity(0.15), borderRadius: BorderRadius.circular(16)),
            child: const ResQLogo(size: 48, onTile: false),
          ),
          const SizedBox(width: 14),
          const Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('ResQ-Lipa', style: TextStyle(color: Colors.white70, fontSize: 12, fontWeight: FontWeight.w600)),
                SizedBox(height: 2),
                Text('System Policy & Terms of Use',
                    style: TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800, height: 1.2)),
                SizedBox(height: 6),
                Text('Last updated $_lastUpdated',
                    style: TextStyle(color: Color(0xFFEFCAD0), fontSize: 11)),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildEmergencyCallout() {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: const Color(0xFFFFF4E5),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFFFFD8A8)),
      ),
      child: Row(
        children: [
          const Icon(Icons.phone_in_talk_rounded, color: Color(0xFFE65100)),
          const SizedBox(width: 12),
          const Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('In immediate danger?',
                    style: TextStyle(fontWeight: FontWeight.w800, color: Color(0xFFB45309), fontSize: 14)),
                SizedBox(height: 2),
                Text('Call 911 first. Send a report once you are safe.',
                    style: TextStyle(color: Color(0xFF92400E), fontSize: 12, height: 1.35)),
              ],
            ),
          ),
          const SizedBox(width: 8),
          FilledButton(
            onPressed: _call911,
            style: FilledButton.styleFrom(
              backgroundColor: const Color(0xFFE65100),
              padding: const EdgeInsets.symmetric(horizontal: 14),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
            ),
            child: const Text('Call 911', style: TextStyle(fontWeight: FontWeight.w700)),
          ),
        ],
      ),
    );
  }

  Widget _buildAtAGlance() {
    const items = [
      (Icons.fact_check_outlined, 'Report only real incidents'),
      (Icons.place_outlined, 'Pin the exact location'),
      (Icons.lock_outline_rounded, 'Your data is protected'),
      (Icons.gavel_outlined, 'False reports have consequences'),
    ];

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: cardDecoration(),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text('At a Glance', style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold, color: kInk)),
          const SizedBox(height: 12),
          GridView.count(
            crossAxisCount: 2,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            mainAxisSpacing: 10,
            crossAxisSpacing: 10,
            childAspectRatio: 2.3,
            children: [
              for (final (icon, label) in items)
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
                  decoration: BoxDecoration(color: const Color(0xFFF8FAFC), borderRadius: BorderRadius.circular(12)),
                  child: Row(
                    children: [
                      Container(
                        width: 32,
                        height: 32,
                        decoration: const BoxDecoration(color: Color(0xFFFFE9EC), shape: BoxShape.circle),
                        child: Icon(icon, color: kBrandRed, size: 17),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text(label,
                            style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: kInk, height: 1.25)),
                      ),
                    ],
                  ),
                ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildSection(int index) {
    final section = _sections[index];
    final open = _expanded.contains(index);

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      decoration: cardDecoration(radius: 16),
      clipBehavior: Clip.antiAlias,
      child: Material(
        color: Colors.transparent,
        child: Column(
          children: [
            InkWell(
              onTap: () => setState(() => open ? _expanded.remove(index) : _expanded.add(index)),
              child: Padding(
                padding: const EdgeInsets.fromLTRB(14, 14, 10, 14),
                child: Row(
                  children: [
                    Container(
                      width: 38,
                      height: 38,
                      decoration: BoxDecoration(
                        color: open ? kBrandRed : const Color(0xFFFFE9EC),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: Icon(section.icon, color: open ? Colors.white : kBrandRed, size: 20),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text('${index + 1}. ${section.title}',
                              style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: kInk)),
                          const SizedBox(height: 2),
                          Text(section.summary, style: const TextStyle(fontSize: 12, color: kMuted)),
                        ],
                      ),
                    ),
                    AnimatedRotation(
                      turns: open ? 0.5 : 0,
                      duration: const Duration(milliseconds: 200),
                      child: const Icon(Icons.keyboard_arrow_down_rounded, color: kMuted),
                    ),
                  ],
                ),
              ),
            ),
            AnimatedCrossFade(
              duration: const Duration(milliseconds: 200),
              crossFadeState: open ? CrossFadeState.showSecond : CrossFadeState.showFirst,
              firstChild: const SizedBox(width: double.infinity),
              secondChild: Padding(
                padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
                child: Column(
                  children: [
                    const Divider(height: 1),
                    const SizedBox(height: 12),
                    for (final point in section.points)
                      Padding(
                        padding: const EdgeInsets.only(bottom: 10),
                        child: Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Container(
                              width: 6,
                              height: 6,
                              margin: const EdgeInsets.only(top: 7, right: 10),
                              decoration: const BoxDecoration(color: kBrandRed, shape: BoxShape.circle),
                            ),
                            Expanded(
                              child: Text(point,
                                  style: const TextStyle(fontSize: 13, height: 1.45, color: Color(0xFF475569))),
                            ),
                          ],
                        ),
                      ),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildAcceptBar() {
    return Container(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
      decoration: const BoxDecoration(
        color: Colors.white,
        border: Border(top: BorderSide(color: Color(0xFFE2E8F0))),
      ),
      child: Row(
        children: [
          Expanded(
            child: OutlinedButton(
              onPressed: () => Navigator.pop(context, false),
              style: OutlinedButton.styleFrom(
                foregroundColor: kMuted,
                minimumSize: const Size.fromHeight(48),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
              ),
              child: const Text('Close'),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            flex: 2,
            child: FilledButton.icon(
              onPressed: () => Navigator.pop(context, true),
              icon: const Icon(Icons.check_rounded),
              label: const Text('I Agree', style: TextStyle(fontWeight: FontWeight.w700)),
              style: FilledButton.styleFrom(
                backgroundColor: kBrandRed,
                minimumSize: const Size.fromHeight(48),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
