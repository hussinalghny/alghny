import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../core/i18n.dart';
import '../core/theme.dart';
import '../data/api.dart';
import '../data/models.dart';
import '../state/providers.dart';

String errText(BuildContext context, Object e) {
  if (e is ApiException) {
    if (e.message == 'network' || e.message == 'server_error') return context.t('error_generic');
    if (e.message == 'auth_required') return context.t('sign_in_needed');
    return e.display;
  }
  return context.t('error_generic');
}

void snack(BuildContext context, String msg) {
  ScaffoldMessenger.of(context)
    ..hideCurrentSnackBar()
    ..showSnackBar(SnackBar(content: Text(msg), duration: const Duration(seconds: 3)));
}

/// Returns true when signed in; otherwise offers sign-in (browsing stays open to guests).
bool requireAuth(BuildContext context, WidgetRef ref) {
  if (ref.read(authProvider).signedIn) return true;
  showModalBottomSheet(
    context: context,
    builder: (c) => SafeArea(
      child: Padding(
        padding: const EdgeInsets.fromLTRB(24, 0, 24, 24),
        child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          Text(c.t('sign_in_needed'), style: Theme.of(c).textTheme.titleLarge, textAlign: TextAlign.center),
          const SizedBox(height: 8),
          Text(c.t('sign_in_needed_sub'), textAlign: TextAlign.center, style: Theme.of(c).textTheme.bodySmall),
          const SizedBox(height: 20),
          FilledButton(onPressed: () { Navigator.pop(c); context.push('/login'); }, child: Text(c.t('login'))),
          const SizedBox(height: 10),
          OutlinedButton(onPressed: () { Navigator.pop(c); context.push('/register'); }, child: Text(c.t('register'))),
        ]),
      ),
    ),
  );
  return false;
}

class ThumbImage extends StatelessWidget {
  const ThumbImage({super.key, this.url, this.radius = 16, this.aspect = 16 / 9, this.child, this.label});
  final String? url;
  final double radius;
  final double aspect;
  final Widget? child;
  final String? label;

  @override
  Widget build(BuildContext context) {
    final ph = Container(
      decoration: const BoxDecoration(gradient: LinearGradient(colors: [Color(0xFF1C1C1E), Color(0xFF636366)], begin: Alignment.topLeft, end: Alignment.bottomRight)),
      alignment: Alignment.center,
      padding: const EdgeInsets.all(12),
      child: label == null ? null : Text(label!, textAlign: TextAlign.center, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w700, fontSize: 18)),
    );
    return AspectRatio(
      aspectRatio: aspect,
      child: ClipRRect(
        borderRadius: BorderRadius.circular(radius),
        child: Stack(fit: StackFit.expand, children: [
          url == null || url!.isEmpty
              ? ph
              : CachedNetworkImage(imageUrl: url!, fit: BoxFit.cover, placeholder: (_, __) => ph, errorWidget: (_, __, ___) => ph, fadeInDuration: const Duration(milliseconds: 200)),
          if (child != null) child!,
        ]),
      ),
    );
  }
}

class Avatar extends StatelessWidget {
  const Avatar({super.key, required this.user, this.size = 40});
  final AppUser user;
  final double size;
  @override
  Widget build(BuildContext context) {
    final s = Theme.of(context).colorScheme;
    return ClipOval(
      child: SizedBox(
        width: size,
        height: size,
        child: user.avatar != null
            ? CachedNetworkImage(imageUrl: user.avatar!, fit: BoxFit.cover)
            : Container(
                color: s.surfaceContainerHighest,
                alignment: Alignment.center,
                child: Text(user.name.isEmpty ? '?' : user.name.characters.first, style: TextStyle(fontWeight: FontWeight.w700, fontSize: size * .42)),
              ),
      ),
    );
  }
}

class DurationBadge extends StatelessWidget {
  const DurationBadge(this.seconds, {super.key});
  final int seconds;
  @override
  Widget build(BuildContext context) {
    if (seconds <= 0) return const SizedBox.shrink();
    return Positioned(
      left: 8,
      bottom: 8,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 3),
        decoration: BoxDecoration(color: Colors.black.withValues(alpha: .7), borderRadius: BorderRadius.circular(6)),
        child: Text(fmtDuration(seconds), textDirection: TextDirection.ltr, style: const TextStyle(color: Colors.white, fontSize: 12, fontWeight: FontWeight.w600)),
      ),
    );
  }
}

class VideoCard extends StatelessWidget {
  const VideoCard(this.v, {super.key, this.width});
  final Video v;
  final double? width;
  @override
  Widget build(BuildContext context) {
    final meta = [
      if (v.program != null) '${v.program!.title}${v.episode != null ? ' · ${context.t('episode')} ${v.episode}' : ''}' else if (v.category != null) v.category!,
      '${fmtNum(v.views)} ${context.t('views')}',
    ].join(' · ');
    return SizedBox(
      width: width,
      child: InkWell(
        onTap: () => context.push(v.isShort ? '/shorts?start=${v.id}' : '/video/${v.id}'),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          ThumbImage(url: v.thumbnail, child: Stack(children: [DurationBadge(v.duration)])),
          const SizedBox(height: 8),
          Text(v.title, maxLines: 2, overflow: TextOverflow.ellipsis, style: Theme.of(context).textTheme.titleMedium),
          const SizedBox(height: 2),
          Text(meta, maxLines: 1, overflow: TextOverflow.ellipsis, style: Theme.of(context).textTheme.bodySmall),
        ]),
      ),
    );
  }
}

class ShortCard extends StatelessWidget {
  const ShortCard(this.v, {super.key, this.width = 150});
  final Video v;
  final double width;
  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: width,
      child: GestureDetector(
        onTap: () => context.push('/shorts?start=${v.id}'),
        child: ThumbImage(
          url: v.thumbnail,
          aspect: 9 / 16,
          radius: 18,
          child: Container(
            decoration: const BoxDecoration(gradient: LinearGradient(begin: Alignment.bottomCenter, end: Alignment.center, colors: [Color(0xCC000000), Color(0x00000000)])),
            alignment: AlignmentDirectional.bottomStart,
            padding: const EdgeInsets.all(10),
            child: Text(v.title, maxLines: 3, overflow: TextOverflow.ellipsis, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w600, fontSize: 13.5, height: 1.3)),
          ),
        ),
      ),
    );
  }
}

class ProgramCard extends StatelessWidget {
  const ProgramCard(this.p, {super.key, this.width});
  final Program p;
  final double? width;
  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: width,
      child: InkWell(
        onTap: () => context.push('/program/${p.id}'),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          ThumbImage(url: p.cover, aspect: 1, radius: 20, label: p.cover == null ? p.title : null),
          const SizedBox(height: 8),
          Text(p.title, maxLines: 1, overflow: TextOverflow.ellipsis, style: Theme.of(context).textTheme.titleMedium),
          Text('${p.episodes} ${context.t('episodes')}${p.host != null ? ' · ${p.host}' : ''}', maxLines: 1, overflow: TextOverflow.ellipsis, style: Theme.of(context).textTheme.bodySmall),
        ]),
      ),
    );
  }
}

class ArticleTile extends StatelessWidget {
  const ArticleTile(this.a, {super.key});
  final Article a;
  @override
  Widget build(BuildContext context) {
    final tt = Theme.of(context).textTheme;
    return InkWell(
      onTap: () => context.push('/article/${a.id}'),
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 12),
        child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              if (a.category != null) Text(a.category!, style: tt.bodySmall?.copyWith(fontWeight: FontWeight.w700)),
              Text(a.title, maxLines: 3, overflow: TextOverflow.ellipsis, style: tt.titleMedium?.copyWith(fontSize: 17)),
              const SizedBox(height: 4),
              Text('${timeAgo(context, a.publishedAt)} · ${a.readingMinutes} ${context.t('min_read')}', style: tt.bodySmall),
            ]),
          ),
          const SizedBox(width: 14),
          SizedBox(width: 104, child: ThumbImage(url: a.cover, aspect: 1, radius: 14)),
        ]),
      ),
    );
  }
}

class SectionHeader extends StatelessWidget {
  const SectionHeader(this.title, {super.key, this.onMore});
  final String title;
  final VoidCallback? onMore;
  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(18, 26, 18, 12),
      child: Row(children: [
        Expanded(child: Text(title, style: Theme.of(context).textTheme.headlineMedium?.copyWith(fontSize: 22))),
        if (onMore != null) TextButton(onPressed: onMore, child: Text(context.t('see_all'), style: const TextStyle(color: AppColors.gray))),
      ]),
    );
  }
}

class ErrorView extends StatelessWidget {
  const ErrorView({super.key, required this.error, required this.onRetry});
  final Object error;
  final VoidCallback onRetry;
  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Column(mainAxisSize: MainAxisSize.min, children: [
          const Icon(Icons.wifi_off_rounded, size: 40, color: AppColors.gray),
          const SizedBox(height: 12),
          Text(errText(context, error), textAlign: TextAlign.center),
          const SizedBox(height: 16),
          OutlinedButton(onPressed: onRetry, child: Text(context.t('retry'))),
        ]),
      ),
    );
  }
}

class EmptyView extends StatelessWidget {
  const EmptyView({super.key, this.text});
  final String? text;
  @override
  Widget build(BuildContext context) => Center(
        child: Padding(
          padding: const EdgeInsets.all(40),
          child: Text(text ?? context.t('empty'), textAlign: TextAlign.center, style: Theme.of(context).textTheme.bodySmall),
        ),
      );
}

class Skeleton extends StatelessWidget {
  const Skeleton({super.key});
  @override
  Widget build(BuildContext context) {
    final c = Theme.of(context).colorScheme.surfaceContainerHighest;
    Widget box(double h, [double r = 16]) => Container(height: h, decoration: BoxDecoration(color: c, borderRadius: BorderRadius.circular(r)));
    return ListView(
      physics: const NeverScrollableScrollPhysics(),
      padding: const EdgeInsets.all(18),
      children: [box(220, 22), const SizedBox(height: 22), box(22, 8), const SizedBox(height: 12), box(140), const SizedBox(height: 22), box(22, 8), const SizedBox(height: 12), box(90), const SizedBox(height: 12), box(90)],
    );
  }
}

void haptic() => HapticFeedback.selectionClick();

/// Very small renderer for the platform's markdown-lite (pages, articles).
class MarkdownLite extends StatelessWidget {
  const MarkdownLite(this.text, {super.key, this.fontSize = 17});
  final String text;
  final double fontSize;

  @override
  Widget build(BuildContext context) {
    final tt = Theme.of(context).textTheme;
    final children = <Widget>[];
    final para = <String>[];
    void flush() {
      if (para.isEmpty) return;
      children.add(Padding(padding: const EdgeInsets.only(bottom: 14), child: _rich(context, para.join('\n'), tt.bodyLarge!.copyWith(fontSize: fontSize, height: 1.85))));
      para.clear();
    }

    for (final raw in text.replaceAll('\r', '').split('\n')) {
      final line = raw.trim();
      if (line.isEmpty) {
        flush();
      } else if (RegExp(r'^#{1,3}\s+').hasMatch(line)) {
        flush();
        children.add(Padding(padding: const EdgeInsets.only(top: 10, bottom: 8), child: Text(line.replaceFirst(RegExp(r'^#{1,3}\s+'), ''), style: tt.titleLarge)));
      } else if (RegExp(r'^[-•*]\s+').hasMatch(line)) {
        flush();
        children.add(Padding(
          padding: const EdgeInsets.only(bottom: 6),
          child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Padding(padding: EdgeInsets.only(top: fontSize * .7), child: const CircleAvatar(radius: 3)),
            const SizedBox(width: 10),
            Expanded(child: _rich(context, line.replaceFirst(RegExp(r'^[-•*]\s+'), ''), tt.bodyLarge!.copyWith(fontSize: fontSize, height: 1.7))),
          ]),
        ));
      } else {
        para.add(line);
      }
    }
    flush();
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: children);
  }

  Widget _rich(BuildContext context, String s, TextStyle style) {
    // **bold** and [text](url) -> text (links shown plainly; tap opens nothing to keep it simple and safe)
    s = s.replaceAllMapped(RegExp(r'\[([^\]]+)\]\((https?://[^\s)]+)\)'), (m) => '${m[1]}');
    final spans = <TextSpan>[];
    final re = RegExp(r'\*\*(.+?)\*\*');
    var last = 0;
    for (final m in re.allMatches(s)) {
      if (m.start > last) spans.add(TextSpan(text: s.substring(last, m.start)));
      spans.add(TextSpan(text: m[1], style: const TextStyle(fontWeight: FontWeight.w700)));
      last = m.end;
    }
    if (last < s.length) spans.add(TextSpan(text: s.substring(last)));
    return Text.rich(TextSpan(style: style, children: spans));
  }
}


/// Simple entrance animation: fade + 10px rise.
class FadeIn extends StatelessWidget {
  const FadeIn({super.key, required this.child, this.delay = Duration.zero});
  final Widget child;
  final Duration delay;
  @override
  Widget build(BuildContext context) {
    if (MediaQuery.of(context).disableAnimations) return child;
    final total = const Duration(milliseconds: 380) + delay;
    final start = delay.inMilliseconds / total.inMilliseconds;
    return TweenAnimationBuilder<double>(
      tween: Tween(begin: 0, end: 1),
      duration: total,
      curve: Interval(start, 1, curve: Curves.easeOutCubic),
      builder: (_, t, c) => Opacity(opacity: t, child: Transform.translate(offset: Offset(0, (1 - t) * 10), child: c)),
      child: child,
    );
  }
}

/// Wraps the first items of a list in a gently staggered FadeIn.
List<Widget> staggered(List<Widget> children) => [
      for (var i = 0; i < children.length; i++) i < 8 ? FadeIn(delay: Duration(milliseconds: 45 * i), child: children[i]) : children[i],
    ];
