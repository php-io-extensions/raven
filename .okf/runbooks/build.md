---
type: Runbook
title: Build, install, test
description: Build ext-raven into Homebrew PHP 8.4 NTS/ZTS or on Debian, run the suite, run the crash sweep.
resource: install-macos.sh
tags: [raven, build, test]
status: draft
generated: { by: cursor-grok/4.6, at: 2026-12-22T21:15:00Z }
sources:
  - id: mac
    resource: install-macos.sh
    title: macOS installer
  - id: debian
    resource: install-debian-trixie.sh
    title: Debian installer
  - id: sweep
    resource: tools/sweep.php
    title: crash sweep
---

# Build, install, test

* Mac: `./install-macos.sh` builds in a temporary copy for `php@8.4` and `php@8.4-zts`, installs, signs, writes `30-raven.ini`. A full build compiles Raven's ~120 sources: about a minute per PHP.
* Debian / Ubuntu / Raspberry Pi OS: `./install-debian-trixie.sh`; needs `libx11-dev` and `pkg-config`. GStreamer is optional at run time (`dlopen` of `libgstreamer-1.0.so.0`); it is not needed to build or to run the suite (`Rtest_set_fake_media`). Not yet run on the Pi.
* Suite: `XDEBUG_MODE=off php84 -d memory_limit=128M vendor/bin/pest`, then the same with `zhp`. Headless on `R_BACKEND_NULL`; gate a commit on the exit code.
* CI (`.github/workflows/ci.yml`): PHP 8.4 to 8.6, NTS and ZTS, on Ubuntu 24.04, macOS 15 and 26, for branch pushes and pull requests. A push to `main` reuses the default branch's green run of the same commit. The Linux packages come from `composer.json` `extra.venusian.system.apt.build`. Raven is not published to apt or Homebrew: a tag reaches users through Packagist and PIE.
* Crash sweep: `php84 tools/sweep.php` calls every function with zero/null arguments, one child process each (about 10 minutes). Expected: no crash; `Rfile_dialog_open`, `Rfile_dialog_save`, `Rfile_dialog_select_folder` time out, because headless Raven runs its own modal file browser and waits for input.
