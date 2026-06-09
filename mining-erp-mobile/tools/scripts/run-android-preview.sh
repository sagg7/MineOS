#!/usr/bin/env bash

set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
ANDROID_SDK_ROOT="${ANDROID_SDK_ROOT:-$HOME/Android/Sdk}"
EMULATOR_BIN="$ANDROID_SDK_ROOT/emulator/emulator"
ADB_BIN="$ANDROID_SDK_ROOT/platform-tools/adb"
AVD_NAME="${1:-pixel_emu}"
APP_ID="com.mineos.mobile"
MAIN_ACTIVITY="$APP_ID/.MainActivity"

if [[ ! -x "$EMULATOR_BIN" ]]; then
  echo "No se encontro el binario del emulator en: $EMULATOR_BIN" >&2
  exit 1
fi

if [[ ! -x "$ADB_BIN" ]]; then
  echo "No se encontro adb en: $ADB_BIN" >&2
  exit 1
fi

if ! "$ADB_BIN" devices | grep -q "emulator-5554"; then
  echo "No hay emulador activo."
  echo
  echo "Abre el AVD en una terminal dedicada con:"
  echo "  $EMULATOR_BIN -avd $AVD_NAME -verbose -no-snapshot-load -gpu swiftshader_indirect -accel auto"
  echo
  echo "Cuando Android termine de bootear, vuelve a correr este mismo script."
  exit 1
fi

echo "Esperando emulador..."
"$ADB_BIN" wait-for-device

while true; do
  state="$("$ADB_BIN" get-state 2>/dev/null || true)"
  if [[ "$state" == "device" ]]; then
    break
  fi
  sleep 2
done

echo "Compilando APK..."
cd "$ROOT_DIR"
flutter build apk --debug

APK_PATH="$ROOT_DIR/build/app/outputs/flutter-apk/app-debug.apk"

echo "Instalando APK..."
"$ADB_BIN" install -r "$APK_PATH"

echo "Abriendo app..."
"$ADB_BIN" shell am start -n "$MAIN_ACTIVITY"

echo
echo "Preview lista en Android."
echo "AVD: $AVD_NAME"
echo "APK: $APK_PATH"
