import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../core/i18n.dart';
import '../core/theme.dart';
import '../data/models.dart';
import '../state/providers.dart';
import 'common.dart';
import 'share.dart';

/// Like · comments · save · share · report — used under videos and articles.
class EngageBar extends ConsumerStatefulWidget {
  const EngageBar({super.key, required this.item, this.dark = false});
  final Engageable item;
  final bool dark;
  @override
  ConsumerState<EngageBar> createState() => _EngageBarState();
}

/// Toggle like with optimistic update. Shared by the engage bar and the reels feed.
Future<void> toggleLike(BuildContext context, WidgetRef ref, Engageable it, VoidCallback refresh, {bool onlyLike = false}) async {
  if (!requireAuth(context, ref)) return;
  if (onlyLike && it.liked) return;
  haptic();
  final prevLiked = it.liked, prevCount = it.likes;
  it.liked = !it.liked;
  it.likes += it.liked ? 1 : -1;
  refresh();
  try {
    final (liked, n) = await ref.read(apiProvider).toggleLike(it.type, it.id);
    it.liked = liked;
    it.likes = n;
  } catch (e) {
    it.liked = prevLiked;
    it.likes = prevCount;
    if (context.mounted) snack(context, errText(context, e));
  }
  refresh();
}

Future<void> toggleSave(BuildContext context, WidgetRef ref, Engageable it, VoidCallback refresh) async {
  if (!requireAuth(context, ref)) return;
  haptic();
  try {
    it.saved = await ref.read(apiProvider).toggleSave(it.type, it.id);
    refresh();
    if (context.mounted) snack(context, context.t(it.saved ? 'saved_ok' : 'unsaved_ok'));
  } catch (e) {
    if (context.mounted) snack(context, errText(context, e));
  }
}

class _EngageBarState extends ConsumerState<EngageBar> {
  Engageable get it => widget.item;
  void _refresh() {
    if (mounted) setState(() {});
  }

  @override
  Widget build(BuildContext context) {
    final fg = widget.dark ? Colors.white : Theme.of(context).colorScheme.onSurface;
    final bg = widget.dark ? Colors.white.withValues(alpha: .14) : Theme.of(context).colorScheme.surfaceContainerHighest;
    final onFg = widget.dark ? Colors.black : Theme.of(context).colorScheme.surface;
    Widget btn(IconData icon, String label, void Function(BuildContext) onTap, {bool on = false}) => Padding(
          padding: const EdgeInsetsDirectional.only(end: 8),
          child: Builder(
            builder: (bc) => Material(
              color: on ? fg : bg,
              borderRadius: BorderRadius.circular(999),
              child: InkWell(
                borderRadius: BorderRadius.circular(999),
                onTap: () => onTap(bc),
                child: AnimatedContainer(
                  duration: const Duration(milliseconds: 200),
                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                  child: Row(mainAxisSize: MainAxisSize.min, children: [
                    AnimatedScale(scale: on ? 1.12 : 1, duration: const Duration(milliseconds: 180), curve: Curves.easeOutBack, child: Icon(icon, size: 19, color: on ? onFg : fg)),
                    const SizedBox(width: 6),
                    Text(label, style: TextStyle(fontWeight: FontWeight.w600, fontSize: 13.5, color: on ? onFg : fg)),
                  ]),
                ),
              ),
            ),
          ),
        );
    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      child: Row(children: [
        btn(it.liked ? Icons.favorite_rounded : Icons.favorite_border_rounded, fmtNum(it.likes), (_) => toggleLike(context, ref, it, _refresh), on: it.liked),
        btn(Icons.chat_bubble_outline_rounded, fmtNum(it.comments), (_) => showComments(context, it, onChanged: _refresh)),
        btn(it.saved ? Icons.bookmark_rounded : Icons.bookmark_border_rounded, context.t('save'), (_) => toggleSave(context, ref, it, _refresh), on: it.saved),
        btn(Icons.ios_share_rounded, context.t('share'), (bc) => shareLink(bc, it.shareUrl, title: it.displayTitle)),
        btn(Icons.flag_outlined, context.t('report'), (_) => showReport(context, ref, it.type, it.id)),
      ]),
    );
  }
}

/// Report sheet (comment / user / video / article).
Future<void> showReport(BuildContext context, WidgetRef ref, String type, int id) async {
  if (!requireAuth(context, ref)) return;
  final reasons = await ref.read(reportReasonsProvider.future).catchError((_) => <ReportReason>[]);
  if (!context.mounted) return;
  final picked = await showModalBottomSheet<String>(
    context: context,
    isScrollControlled: true,
    builder: (c) => SafeArea(
      child: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(18, 0, 18, 18),
        child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          Text(c.t('report_title'), style: Theme.of(c).textTheme.titleLarge),
          const SizedBox(height: 12),
          for (final r in reasons)
            Padding(
              padding: const EdgeInsets.only(bottom: 8),
              child: Material(
                color: Theme.of(c).colorScheme.surfaceContainerHighest,
                borderRadius: BorderRadius.circular(14),
                child: ListTile(shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)), title: Text(r.label), trailing: const Icon(Icons.chevron_left_rounded), onTap: () => Navigator.pop(c, r.key)),
              ),
            ),
        ]),
      ),
    ),
  );
  if (picked == null) return;
  try {
    final msg = await ref.read(apiProvider).report(type, id, picked);
    if (context.mounted) snack(context, msg.isEmpty ? context.t('report_done') : msg);
  } catch (e) {
    if (context.mounted) snack(context, errText(context, e));
  }
}

Future<bool> confirmBlock(BuildContext context, WidgetRef ref, AppUser u) async {
  final ok = await showDialog<bool>(
    context: context,
    builder: (c) => AlertDialog(
      title: Text('${c.t('block_user')}: ${u.name}'),
      content: Text(c.t('block_confirm')),
      actions: [
        TextButton(onPressed: () => Navigator.pop(c, false), child: Text(c.t('cancel'))),
        FilledButton(onPressed: () => Navigator.pop(c, true), child: Text(c.t('block_user'))),
      ],
    ),
  );
  if (ok != true) return false;
  try {
    await ref.read(apiProvider).block(u.id, true);
    return true;
  } catch (e) {
    if (context.mounted) snack(context, errText(context, e));
    return false;
  }
}

Future<void> showComments(BuildContext context, Engageable item, {VoidCallback? onChanged}) {
  return showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    builder: (_) => FractionallySizedBox(heightFactor: .88, child: CommentsSheet(item: item, onChanged: onChanged)),
  );
}

class CommentsSheet extends ConsumerStatefulWidget {
  const CommentsSheet({super.key, required this.item, this.onChanged});
  final Engageable item;
  final VoidCallback? onChanged;
  @override
  ConsumerState<CommentsSheet> createState() => _CommentsSheetState();
}

class _CommentsSheetState extends ConsumerState<CommentsSheet> {
  final _ctl = TextEditingController();
  final _items = <Comment>[];
  int? _next;
  bool _loading = true;
  bool _sending = false;
  Object? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _ctl.dispose();
    super.dispose();
  }

  Future<void> _load({bool more = false}) async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final (list, next) = await ref.read(apiProvider).comments(widget.item.type, widget.item.id, before: more ? _next : null);
      setState(() {
        if (!more) _items.clear();
        _items.addAll(list);
        _next = next;
      });
    } catch (e) {
      setState(() => _error = e);
    }
    if (mounted) setState(() => _loading = false);
  }

  Future<void> _send() async {
    final body = _ctl.text.trim();
    if (body.isEmpty || _sending) return;
    if (!requireAuth(context, ref)) return;
    setState(() => _sending = true);
    try {
      final (c, pending) = await ref.read(apiProvider).addComment(widget.item.type, widget.item.id, body);
      _ctl.clear();
      FocusScope.of(context).unfocus();
      if (pending != null) {
        snack(context, pending);
      } else {
        setState(() => _items.insert(0, c));
        widget.item.comments++;
        widget.onChanged?.call();
      }
    } catch (e) {
      if (mounted) snack(context, errText(context, e));
    }
    if (mounted) setState(() => _sending = false);
  }

  Future<void> _menu(Comment c) async {
    final act = await showModalBottomSheet<String>(
      context: context,
      builder: (s) => SafeArea(
        child: Column(mainAxisSize: MainAxisSize.min, children: [
          if (c.mine)
            ListTile(leading: const Icon(Icons.delete_outline_rounded), title: Text(s.t('delete_comment')), onTap: () => Navigator.pop(s, 'del'))
          else ...[
            ListTile(leading: const Icon(Icons.flag_outlined), title: Text(s.t('report_comment')), onTap: () => Navigator.pop(s, 'rep')),
            ListTile(leading: const Icon(Icons.person_off_outlined), title: Text(s.t('report_user')), onTap: () => Navigator.pop(s, 'repu')),
            ListTile(leading: const Icon(Icons.block_rounded), title: Text(s.t('block_user')), onTap: () => Navigator.pop(s, 'block')),
          ],
          const SizedBox(height: 8),
        ]),
      ),
    );
    if (!mounted || act == null) return;
    if (act == 'del') {
      try {
        await ref.read(apiProvider).deleteComment(c.id);
        setState(() => _items.removeWhere((x) => x.id == c.id));
        widget.item.comments = widget.item.comments > 0 ? widget.item.comments - 1 : 0;
        widget.onChanged?.call();
      } catch (e) {
        if (mounted) snack(context, errText(context, e));
      }
    } else if (act == 'rep') {
      await showReport(context, ref, 'comment', c.id);
    } else if (act == 'repu') {
      await showReport(context, ref, 'user', c.user.id);
    } else if (act == 'block') {
      if (!requireAuth(context, ref)) return;
      if (await confirmBlock(context, ref, c.user)) {
        setState(() => _items.removeWhere((x) => x.user.id == c.user.id));
        if (mounted) snack(context, context.t('done'));
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final signedIn = ref.watch(authProvider).signedIn;
    final tt = Theme.of(context).textTheme;
    return Column(children: [
      Padding(
        padding: const EdgeInsets.fromLTRB(18, 0, 18, 8),
        child: Row(children: [Text(context.t('comments'), style: tt.titleLarge), const SizedBox(width: 8), Text('${widget.item.comments}', style: tt.bodySmall)]),
      ),
      const Divider(),
      Expanded(
        child: _error != null && _items.isEmpty
            ? ErrorView(error: _error!, onRetry: _load)
            : _items.isEmpty && !_loading
                ? EmptyView(text: context.t('no_comments'))
                : ListView.separated(
                    padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 8),
                    itemCount: _items.length + (_next != null || _loading ? 1 : 0),
                    separatorBuilder: (_, __) => const Divider(),
                    itemBuilder: (_, i) {
                      if (i >= _items.length) {
                        return Center(
                          child: _loading
                              ? const Padding(padding: EdgeInsets.all(16), child: CircularProgressIndicator(strokeWidth: 2))
                              : TextButton(onPressed: () => _load(more: true), child: Text(context.t('see_all'))),
                        );
                      }
                      final c = _items[i];
                      return Padding(
                        padding: const EdgeInsets.symmetric(vertical: 8),
                        child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
                          Avatar(user: c.user, size: 36),
                          const SizedBox(width: 10),
                          Expanded(
                            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                              Wrap(spacing: 6, crossAxisAlignment: WrapCrossAlignment.center, children: [
                                Text(c.user.name, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14)),
                                if (c.user.isStaff) Text(context.t('staff'), style: tt.bodySmall),
                                Text(timeAgo(context, c.createdAt), style: tt.bodySmall),
                              ]),
                              const SizedBox(height: 2),
                              Text(c.body, style: tt.bodyMedium),
                            ]),
                          ),
                          if (signedIn) IconButton(icon: const Icon(Icons.more_horiz_rounded, color: AppColors.gray), onPressed: () => _menu(c), tooltip: context.t('report')),
                        ]),
                      );
                    },
                  ),
      ),
      const Divider(),
      SafeArea(
        top: false,
        child: Padding(
          padding: EdgeInsets.fromLTRB(12, 8, 12, 8 + MediaQuery.of(context).viewInsets.bottom),
          child: !widget.item.commentsEnabled
              ? Padding(padding: const EdgeInsets.all(8), child: Text(context.t('comments_closed'), style: tt.bodySmall))
              : signedIn
                  ? Row(children: [
                      Expanded(
                        child: TextField(
                          controller: _ctl,
                          minLines: 1,
                          maxLines: 4,
                          maxLength: 1000,
                          textInputAction: TextInputAction.newline,
                          decoration: InputDecoration(hintText: context.t('add_comment'), counterText: ''),
                        ),
                      ),
                      const SizedBox(width: 8),
                      FilledButton(onPressed: _sending ? null : _send, child: _sending ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2)) : Text(context.t('send'))),
                    ])
                  : FilledButton(onPressed: () => requireAuth(context, ref), child: Text(context.t('login'))),
        ),
      ),
    ]);
  }
}
