import 'package:flutter/cupertino.dart';
import 'package:flutter/material.dart';

/// Black & white only. Media and avatars keep their own colours.
class AppColors {
  static const black = Color(0xFF000000);
  static const white = Color(0xFFFFFFFF);
  static const black2 = Color(0xFF111111);
  static const darkGray = Color(0xFF1C1C1E);
  static const gray = Color(0xFF8E8E93);
  static const lightGray = Color(0xFFF2F2F7);
}

const _font = 'IBMPlexSansArabic';

ThemeData buildTheme(Brightness b) {
  final dark = b == Brightness.dark;
  final bg = dark ? AppColors.black : AppColors.white;
  final ink = dark ? AppColors.white : AppColors.black;
  final surface = dark ? AppColors.darkGray : AppColors.lightGray;
  final scheme = ColorScheme(
    brightness: b,
    primary: ink,
    onPrimary: bg,
    secondary: ink,
    onSecondary: bg,
    error: ink,
    onError: bg,
    surface: bg,
    onSurface: ink,
    surfaceContainerHighest: surface,
    surfaceContainerHigh: surface,
    surfaceContainer: surface,
    outline: dark ? const Color(0x33FFFFFF) : const Color(0x1A000000),
    outlineVariant: dark ? const Color(0x22FFFFFF) : const Color(0x14000000),
  );
  final base = ThemeData(useMaterial3: true, brightness: b, colorScheme: scheme, fontFamily: _font);
  return base.copyWith(
    scaffoldBackgroundColor: bg,
    pageTransitionsTheme: const PageTransitionsTheme(builders: {
      TargetPlatform.iOS: CupertinoPageTransitionsBuilder(),
      TargetPlatform.android: FadeForwardsPageTransitionsBuilder(),
    }),
    splashFactory: NoSplash.splashFactory,
    highlightColor: Colors.transparent,
    textTheme: base.textTheme.apply(bodyColor: ink, displayColor: ink, fontFamily: _font).copyWith(
          headlineLarge: TextStyle(fontFamily: _font, fontSize: 32, fontWeight: FontWeight.w700, color: ink, height: 1.15, letterSpacing: -0.5),
          headlineMedium: TextStyle(fontFamily: _font, fontSize: 26, fontWeight: FontWeight.w700, color: ink, height: 1.2),
          titleLarge: TextStyle(fontFamily: _font, fontSize: 20, fontWeight: FontWeight.w700, color: ink, height: 1.3),
          titleMedium: TextStyle(fontFamily: _font, fontSize: 16, fontWeight: FontWeight.w600, color: ink, height: 1.35),
          bodyLarge: TextStyle(fontFamily: _font, fontSize: 16, color: ink, height: 1.6),
          bodyMedium: TextStyle(fontFamily: _font, fontSize: 14.5, color: ink, height: 1.5),
          bodySmall: TextStyle(fontFamily: _font, fontSize: 13, color: AppColors.gray, height: 1.4),
        ),
    appBarTheme: AppBarTheme(
      backgroundColor: bg,
      foregroundColor: ink,
      surfaceTintColor: Colors.transparent,
      elevation: 0,
      scrolledUnderElevation: 0,
      centerTitle: false,
      titleTextStyle: TextStyle(fontFamily: _font, fontSize: 18, fontWeight: FontWeight.w700, color: ink),
    ),
    navigationBarTheme: NavigationBarThemeData(
      backgroundColor: bg,
      surfaceTintColor: Colors.transparent,
      indicatorColor: Colors.transparent,
      elevation: 0,
      height: 62,
      labelTextStyle: WidgetStateProperty.resolveWith((s) => TextStyle(
            fontFamily: _font,
            fontSize: 11,
            fontWeight: FontWeight.w600,
            color: s.contains(WidgetState.selected) ? ink : AppColors.gray,
          )),
      iconTheme: WidgetStateProperty.resolveWith((s) => IconThemeData(color: s.contains(WidgetState.selected) ? ink : AppColors.gray, size: 25)),
    ),
    dividerTheme: DividerThemeData(color: scheme.outline, thickness: 0.6, space: 1),
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      fillColor: surface,
      contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      border: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: BorderSide.none),
      enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: BorderSide.none),
      focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: BorderSide(color: ink, width: 1.4)),
      errorBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: BorderSide(color: ink, width: 1.4)),
      hintStyle: const TextStyle(color: AppColors.gray),
      errorStyle: TextStyle(color: ink, fontWeight: FontWeight.w600, decoration: TextDecoration.underline),
    ),
    filledButtonTheme: FilledButtonThemeData(
      style: FilledButton.styleFrom(
        backgroundColor: ink,
        foregroundColor: bg,
        minimumSize: const Size(44, 50),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
        textStyle: const TextStyle(fontFamily: _font, fontWeight: FontWeight.w700, fontSize: 16),
      ),
    ),
    outlinedButtonTheme: OutlinedButtonThemeData(
      style: OutlinedButton.styleFrom(
        foregroundColor: ink,
        minimumSize: const Size(44, 46),
        side: BorderSide(color: scheme.outline),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
        textStyle: const TextStyle(fontFamily: _font, fontWeight: FontWeight.w600),
      ),
    ),
    textButtonTheme: TextButtonThemeData(style: TextButton.styleFrom(foregroundColor: ink, textStyle: const TextStyle(fontFamily: _font, fontWeight: FontWeight.w600))),
    snackBarTheme: SnackBarThemeData(
      backgroundColor: ink,
      contentTextStyle: TextStyle(fontFamily: _font, color: bg, fontWeight: FontWeight.w600),
      behavior: SnackBarBehavior.floating,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
    ),
    bottomSheetTheme: BottomSheetThemeData(
      backgroundColor: bg,
      surfaceTintColor: Colors.transparent,
      showDragHandle: true,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
    ),
    dialogTheme: DialogThemeData(backgroundColor: bg, surfaceTintColor: Colors.transparent, shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(22))),
    progressIndicatorTheme: ProgressIndicatorThemeData(color: ink, linearTrackColor: surface),
    checkboxTheme: CheckboxThemeData(
      fillColor: WidgetStateProperty.resolveWith((s) => s.contains(WidgetState.selected) ? ink : Colors.transparent),
      checkColor: WidgetStatePropertyAll(bg),
      side: BorderSide(color: ink, width: 1.5),
    ),
    listTileTheme: ListTileThemeData(iconColor: ink, textColor: ink),
  );
}
