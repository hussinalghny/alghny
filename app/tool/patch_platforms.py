"""Apply store-ready settings to the generated iOS and Android projects."""
import pathlib, plistlib, re, sys

bundle = sys.argv[1] if len(sys.argv) > 1 else "iq.clubiraqi.app"
root = pathlib.Path(__file__).resolve().parent.parent

# ---------------- iOS ----------------
plist_path = root / "ios/Runner/Info.plist"
with open(plist_path, "rb") as f:
    p = plistlib.load(f)
p.update({
    "CFBundleDisplayName": "Club Iraqi",
    "CFBundleName": "Club Iraqi",
    "CFBundleDevelopmentRegion": "ar",
    "CFBundleLocalizations": ["ar", "en"],
    "ITSAppUsesNonExemptEncryption": False,
    "NSPhotoLibraryUsageDescription": "يستخدم Club Iraqi مكتبة الصور فقط عندما تختار صورتك الشخصية.",
    "NSCameraUsageDescription": "يستخدم Club Iraqi الكاميرا فقط إذا اخترت التقاط صورتك الشخصية.",
    "UIStatusBarHidden": False,
    "UIViewControllerBasedStatusBarAppearance": True,
    "UIBackgroundModes": ["remote-notification"],
    "FirebaseAppDelegateProxyEnabled": True,
    # Landscape stays allowed here: the app locks itself to portrait (main.dart) and the
    # full-screen video player switches to landscape.
    "UISupportedInterfaceOrientations": ["UIInterfaceOrientationPortrait", "UIInterfaceOrientationLandscapeLeft", "UIInterfaceOrientationLandscapeRight"],
    "UISupportedInterfaceOrientations~ipad": ["UIInterfaceOrientationPortrait", "UIInterfaceOrientationPortraitUpsideDown", "UIInterfaceOrientationLandscapeLeft", "UIInterfaceOrientationLandscapeRight"],
})
with open(plist_path, "wb") as f:
    plistlib.dump(p, f)

ent = root / "ios/Runner/Runner.entitlements"
with open(ent, "wb") as f:
    plistlib.dump({"aps-environment": "production"}, f)

pbx = root / "ios/Runner.xcodeproj/project.pbxproj"
s = pbx.read_text()
if "CODE_SIGN_ENTITLEMENTS" not in s:
    s = re.sub(r"(PRODUCT_BUNDLE_IDENTIFIER = (?![^;]*RunnerTests)[^;]*;)", r"\1\n\t\t\t\tCODE_SIGN_ENTITLEMENTS = Runner/Runner.entitlements;", s)
s = re.sub(r"PRODUCT_BUNDLE_IDENTIFIER = [^;]*RunnerTests;", f"PRODUCT_BUNDLE_IDENTIFIER = {bundle}.RunnerTests;", s)
s = re.sub(r"PRODUCT_BUNDLE_IDENTIFIER = (?![^;]*RunnerTests)[^;]*;", f"PRODUCT_BUNDLE_IDENTIFIER = {bundle};", s)
s = re.sub(r"IPHONEOS_DEPLOYMENT_TARGET = [0-9.]+;", "IPHONEOS_DEPLOYMENT_TARGET = 15.0;", s)
# iPhone only (no iPad build, so no iPad screenshots or iPad review)
s = re.sub(r'TARGETED_DEVICE_FAMILY = "?[0-9,]+"?;', 'TARGETED_DEVICE_FAMILY = 1;', s)
pbx.write_text(s)

podfile = root / "ios/Podfile"
if podfile.exists():
    t = podfile.read_text()
    t = re.sub(r"^#?\s*platform :ios, '[0-9.]+'", "platform :ios, '15.0'", t, flags=re.M)
    podfile.write_text(t)

# ---------------- Android ----------------
man = root / "android/app/src/main/AndroidManifest.xml"
m = man.read_text()
if "android.permission.INTERNET" not in m:
    m = m.replace("<application", '<uses-permission android:name="android.permission.INTERNET"/>\n    <application', 1)
m = re.sub(r'android:label="[^"]*"', 'android:label="Club Iraqi"', m, count=1)
if "POST_NOTIFICATIONS" not in m:
    m = m.replace("<application", '<uses-permission android:name="android.permission.POST_NOTIFICATIONS"/>\n    <application', 1)
if "default_notification_icon" not in m:
    m = m.replace("</application>", '''    <meta-data android:name="com.google.firebase.messaging.default_notification_icon" android:resource="@drawable/ic_stat_notify"/>
        <meta-data android:name="com.google.firebase.messaging.default_notification_color" android:resource="@android:color/black"/>
    </application>''', 1)
import shutil
res_src = root / "tool/android_res"
for d in res_src.iterdir():
    dst = root / "android/app/src/main/res" / d.name
    dst.mkdir(parents=True, exist_ok=True)
    for f in d.iterdir():
        shutil.copy(f, dst / f.name)
if "usesCleartextTraffic" not in m:
    m = m.replace("<application", '<application\n        android:usesCleartextTraffic="false"', 1)
man.write_text(m)

for name in ("build.gradle.kts", "build.gradle"):
    g = root / "android/app" / name
    if not g.exists():
        continue
    t = g.read_text()
    kts = name.endswith(".kts")
    t = re.sub(r"applicationId\s*=?\s*\"[^\"]+\"", f'applicationId = "{bundle}"' if kts else f'applicationId "{bundle}"', t)
    t = re.sub(r"targetSdk(Version)?\s*=?\s*[\w.]+", "targetSdk = 36" if kts else "targetSdkVersion 36", t)
    t = re.sub(r"compileSdk(Version)?\s*=?\s*[\w.]+", "compileSdk = 36" if kts else "compileSdkVersion 36", t)
    t = re.sub(r"minSdk(Version)?\s*=?\s*[\w.]+", "minSdk = 23" if kts else "minSdkVersion 23", t)
    if "checkReleaseBuilds" not in t:
        t = t.replace("android {", "android {\n    lint {\n        checkReleaseBuilds = false\n    }" if kts else "android {\n    lint {\n        checkReleaseBuilds false\n    }", 1)
    g.write_text(t)
print("patched iOS + Android")
