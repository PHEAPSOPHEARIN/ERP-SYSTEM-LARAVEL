# ERP System mobile app

Flutter app for the ERP System, using the same Laravel API as the web front end.

## What it does

- Sign in and stay signed in (the token is kept in Android Keystore or iOS Keychain)
- Dashboard figures and low-stock list
- Search products and adjust stock
- List sales orders, create a draft, then confirm or cancel it
- Ship and deliver shipments

What you see depends on your role. A `viewer` can read only, and a new account waits until an admin gives it a role.

## Run it

You need Flutter 3.35 or newer and the API running:

```powershell
cd back-end
php artisan serve
```

Then, in another terminal:

```powershell
cd mobile
flutter pub get
flutter run
```

Sign in with an account that works on the web app.

## Server address

Change it under **Server** on the sign-in screen. The default depends on where the app runs:

| Where the app runs | Address |
| --- | --- |
| Android emulator | `http://10.0.2.2:8000` (default) |
| iOS simulator or Chrome | `http://localhost:8000` (default) |
| Phone on the same Wi-Fi | `http://<your computer's IP>:8000` |

For a phone on Wi-Fi, start the API with `php artisan serve --host=0.0.0.0`. This makes it reachable by other devices on that network, so do it only on a network you trust.

To build with another default address:

```powershell
flutter build apk --debug --dart-define=API_URL=http://192.168.1.10:8000
```

Only debug builds on Android allow plain `http`. A release build needs an `https` server.

## Before releasing

- Replace the application ID `com.example.erp_mobile`
- Add a release signing key (release builds are currently signed with the debug key)
- Replace the default Flutter launcher icon

## Test

```powershell
flutter analyze
flutter test
```
