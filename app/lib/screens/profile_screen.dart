import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';
import '../core/i18n.dart';
import '../core/push.dart';
import '../core/theme.dart';
import '../state/providers.dart';
import '../widgets/common.dart';

class ProfileScreen extends ConsumerWidget {
  const ProfileScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final auth = ref.watch(authProvider);
    final settings = ref.watch(settingsProvider);
    final u = auth.user;
    final tt = Theme.of(context).textTheme;

    Widget group(String title, List<Widget> rows) => Padding(
          padding: const EdgeInsets.fromLTRB(18, 0, 18, 18),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Padding(padding: const EdgeInsets.only(bottom: 6, right: 4, left: 4), child: Text(title, style: tt.bodySmall?.copyWith(fontWeight: FontWeight.w700))),
            Material(
              color: Theme.of(context).colorScheme.surfaceContainerHighest,
              borderRadius: BorderRadius.circular(16),
              clipBehavior: Clip.antiAlias,
              child: Column(children: [
                for (var i = 0; i < rows.length; i++) ...[rows[i], if (i < rows.length - 1) const Divider(indent: 52)],
              ]),
            ),
          ]),
        );
    Widget row(IconData icon, String label, VoidCallback onTap, {String? value}) => ListTile(
          leading: Icon(icon),
          title: Text(label),
          trailing: Row(mainAxisSize: MainAxisSize.min, children: [if (value != null) Text(value, style: tt.bodySmall), const Icon(Icons.chevron_left_rounded, color: AppColors.gray)]),
          onTap: onTap,
        );

    return Scaffold(
      appBar: AppBar(title: Text(context.t('profile'), style: tt.headlineLarge), toolbarHeight: 64),
      body: ListView(padding: const EdgeInsets.only(bottom: 40), children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(18, 6, 18, 22),
          child: u == null
              ? Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  Text(context.t('guest'), style: tt.titleLarge),
                  const SizedBox(height: 4),
                  Text(context.t('guest_sub'), style: tt.bodySmall),
                  const SizedBox(height: 14),
                  FilledButton(onPressed: () => context.push('/login'), child: Text(context.t('login'))),
                  const SizedBox(height: 8),
                  OutlinedButton(onPressed: () => context.push('/register'), child: Text(context.t('register'))),
                ])
              : Row(children: [
                  Avatar(user: u, size: 68),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                      Row(children: [Flexible(child: Text(u.name, style: tt.titleLarge, overflow: TextOverflow.ellipsis)), if (u.verified) const Padding(padding: EdgeInsets.only(right: 4, left: 4), child: Icon(Icons.verified_rounded, size: 18))]),
                      Text('@${u.username}${u.governorate != null ? ' · ${u.governorate}' : ''}', style: tt.bodySmall),
                      if (u.bio != null && u.bio!.isNotEmpty) Padding(padding: const EdgeInsets.only(top: 4), child: Text(u.bio!, style: tt.bodyMedium)),
                    ]),
                  ),
                ]),
        ),
        if (u != null)
          group(context.t('account'), [
            row(Icons.edit_outlined, context.t('edit_profile'), () => context.push('/edit-profile')),
            row(Icons.bookmark_border_rounded, context.t('saved'), () => context.push('/saved')),
            row(Icons.block_rounded, context.t('blocked_users'), () => context.push('/blocked')),
            row(Icons.lock_outline_rounded, context.t('change_password'), () => _changePassword(context, ref)),
          ]),
        if (Push.available) const _PushTile(),
        group(context.t('appearance'), [
          row(Icons.translate_rounded, context.t('language'), () => ref.read(settingsProvider.notifier).setLang(settings.locale.languageCode == 'ar' ? 'en' : 'ar'), value: settings.locale.languageCode == 'ar' ? 'العربية' : 'English'),
          row(Icons.dark_mode_outlined, context.t('appearance'), () {
            final next = ThemeMode.values[(settings.themeMode.index + 1) % 3];
            ref.read(settingsProvider.notifier).setTheme(next);
          }, value: context.t(['system', 'light', 'dark'][settings.themeMode.index])),
        ]),
        group(context.t('legal'), [
          row(Icons.info_outline_rounded, context.t('about'), () => context.push('/page/about')),
          row(Icons.groups_outlined, context.t('guidelines'), () => context.push('/page/guidelines')),
          row(Icons.description_outlined, context.t('terms'), () => context.push('/page/terms')),
          row(Icons.privacy_tip_outlined, context.t('privacy'), () => context.push('/page/privacy')),
          row(Icons.support_agent_rounded, context.t('support'), () => context.push('/page/support')),
        ]),
        if (u != null)
          group('', [
            row(Icons.logout_rounded, context.t('logout'), () => ref.read(authProvider.notifier).logout()),
            row(Icons.delete_outline_rounded, context.t('delete_account'), () => _deleteAccount(context, ref)),
          ]),
        Center(child: Text('Club Iraqi · ${context.t('version')} 1.0.0', style: tt.bodySmall)),
        const SizedBox(height: 10),
        Center(
          child: InkWell(
            borderRadius: BorderRadius.circular(10),
            onTap: () => launchUrl(Uri.parse('https://ghanicode.com'), mode: LaunchMode.externalApplication),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
              child: Text.rich(
                TextSpan(style: tt.bodySmall, children: [
                  TextSpan(text: '${context.t('made_by')} '),
                  const TextSpan(text: 'Ghani Code', style: TextStyle(fontWeight: FontWeight.w700)),
                ]),
              ),
            ),
          ),
        ),
        Center(child: Text('© ${DateTime.now().year} Ghani Code · ${context.t('rights')}', style: tt.bodySmall)),
      ]),
    );
  }

  Future<void> _changePassword(BuildContext context, WidgetRef ref) async {
    final cur = TextEditingController(), next = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (c) => AlertDialog(
        title: Text(c.t('change_password')),
        content: Column(mainAxisSize: MainAxisSize.min, children: [
          TextField(controller: cur, obscureText: true, decoration: InputDecoration(labelText: c.t('current_password'))),
          const SizedBox(height: 10),
          TextField(controller: next, obscureText: true, decoration: InputDecoration(labelText: c.t('new_password'))),
        ]),
        actions: [TextButton(onPressed: () => Navigator.pop(c, false), child: Text(c.t('cancel'))), FilledButton(onPressed: () => Navigator.pop(c, true), child: Text(c.t('save_changes')))],
      ),
    );
    if (ok != true) return;
    try {
      await ref.read(apiProvider).changePassword(cur.text, next.text);
      if (context.mounted) snack(context, context.t('done'));
    } catch (e) {
      if (context.mounted) snack(context, errText(context, e));
    }
  }

  /// In-app account deletion (App Store Review Guideline 5.1.1(v)).
  Future<void> _deleteAccount(BuildContext context, WidgetRef ref) async {
    final pass = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (c) => AlertDialog(
        title: Text(c.t('delete_account_title')),
        content: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text(c.t('delete_account_body')),
          const SizedBox(height: 14),
          TextField(controller: pass, obscureText: true, decoration: InputDecoration(labelText: c.t('password'))),
        ]),
        actions: [TextButton(onPressed: () => Navigator.pop(c, false), child: Text(c.t('cancel'))), FilledButton(onPressed: () => Navigator.pop(c, true), child: Text(c.t('delete_forever')))],
      ),
    );
    if (ok != true) return;
    try {
      await ref.read(authProvider.notifier).deleteAccount(pass.text);
      if (context.mounted) snack(context, context.t('done'));
    } catch (e) {
      if (context.mounted) snack(context, errText(context, e));
    }
  }
}

class _PushTile extends StatefulWidget {
  const _PushTile();
  @override
  State<_PushTile> createState() => _PushTileState();
}

class _PushTileState extends State<_PushTile> {
  bool _on = Push.enabled;
  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(18, 0, 18, 18),
      child: Material(
        color: Theme.of(context).colorScheme.surfaceContainerHighest,
        borderRadius: BorderRadius.circular(16),
        child: SwitchListTile.adaptive(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
          secondary: const Icon(Icons.notifications_none_rounded),
          title: Text(context.t('notifications')),
          subtitle: Text(context.t('notifications_sub'), style: Theme.of(context).textTheme.bodySmall),
          value: _on,
          activeTrackColor: Theme.of(context).colorScheme.onSurface,
          onChanged: (v) async {
            if (v) {
              final ok = await Push.enable();
              setState(() => _on = ok);
              if (!ok && context.mounted) snack(context, context.t('notifications_denied'));
            } else {
              await Push.disable();
              setState(() => _on = false);
            }
          },
        ),
      ),
    );
  }
}
