import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:share_plus/share_plus.dart';
import '../core/i18n.dart';
import 'common.dart';

/// Opens the system share sheet. Passes the button position (required on iPad and on recent iOS),
/// and falls back to copying the link if sharing is unavailable.
Future<void> shareLink(BuildContext context, String url, {String? title}) async {
  if (url.isEmpty) return;
  Rect? origin;
  final box = context.findRenderObject();
  if (box is RenderBox && box.hasSize) {
    origin = box.localToGlobal(Offset.zero) & box.size;
  }
  if (origin == null || origin.isEmpty) {
    final size = MediaQuery.of(context).size;
    origin = Rect.fromCenter(center: Offset(size.width / 2, size.height / 2), width: 1, height: 1);
  }
  haptic();
  try {
    await SharePlus.instance.share(ShareParams(
      text: title == null || title.isEmpty ? url : '$title\n$url',
      subject: title,
      sharePositionOrigin: origin,
    ));
  } catch (_) {
    await Clipboard.setData(ClipboardData(text: url));
    if (context.mounted) snack(context, context.isEn ? 'Link copied' : 'نُسخ الرابط');
  }
}
