---
type: API
title: Bindings
description: What ext-raven binds from Raven.h, the translations from C, and the five functions it leaves out.
resource: stubs/
tags: [raven, api]
status: draft
generated: { by: claude-opus-5-5, at: 2026-12-02T17:40:25Z }
sources:
  - id: stubs
    resource: stubs/
    title: one stub per Raven header, plus manual.stub.php
  - id: spec
    resource: docs/superpowers/specs/2026-11-12-raven-design.md
    title: design spec, Names and translations
---

# Bindings

Every function `Raven.h` declares (its 24 headers, 1,677 `RAVEN_API` functions) under the C name, except `Rmemory_alloc`, `Rmemory_realloc`, `Rmemory_free`, `Rpixels_alloc`, `Rpixels_free`: raw memory has no PHP meaning. 1,649 are generated into `src/gen/<header>.c`, 23 are written in `src/manual.c` (lifecycle, allocator, Raven-owned memory including `Rpdf_document_save_memory`, `Rclipboard_get_data`, `Rdiff_unified`, `Rmermaid_view_to_svg`, `Rmermaid_check_message`, `Rimage_decode_frame`, `Rclipboard_get_image` and `Rimage_encode_png`, foreign-thread callbacks, the backend and host-platform tables). Generated stubs copy the header comment of each function. `tests/CoverageTest.php` checks the set. Main `0151adf` (library still 0.3.1) binds DatePicker range selection (`Rdate_picker_set_selection_mode` / `Rdate_picker_get_selection_mode`, `Rdate_picker_set_selection` / `Rdate_picker_get_selection`, `Rdate_picker_clear_selection`, `Rdate_picker_get_selection_instants`, `Rdate_picker_set_selection_callback`, `Rdate_picker_set_month_count` / `Rdate_picker_get_month_count`, `Rdate_picker_set_selection_limits`, `Rdate_picker_set_placeholder`, `Rdate_picker_add_preset` / `Rdate_picker_clear_presets` / `Rdate_picker_get_preset_count`, `RDateSelectionMode`, `RDateSelectionCallback`), plus remembered windows and layout (`Rapp_set_id`, `Rwindow_set_remember` / `Rwindow_get_remember`, `Rwindow_save_state` / `Rwindow_restore_state`, `Rwidget_set_remember` / `Rwidget_get_remember`, `Rstate_set_string` / `Rstate_get_string`, `Rstate_clear`, `Rstate_save`, `Rstate_set_path` / `Rstate_get_path`, `Rstate_set_save_delay`, `RRemember`), MermaidView and Markdown `mermaid` blocks (`Rmermaid_view_*`, `Rmermaid_check`, `Rlabel_set_mermaid` / `Rlabel_get_mermaid`), `raven_device.h` (permissions, pickers, camera, haptics, share), DiffView / `Rdiff_unified`, SystemWebView, table checkbox/progress columns, ComboBox editable/searchable, TextEditor search/replace and folding, spell check, animated GIF/APNG (`Rimage_decode_frame`), clipboard images and `RDataItem`, notification actions, time zones, and host-platform device services. A `const uint8_t*` RGBA buffer sized by the following `width`/`height` is `string|int`: a string is checked against width × height × 4 bytes (stride × height when a `stride` follows, 0 meaning width × 4); an int is an address, read in place and trusted, and 0 or a negative address is refused before Raven is called (`Rtexture_create_from_pixels`, `Rtexture_update`, `Rimage_save_png`, `Rclipboard_set_image`, `Rwindow_set_icon`, `Rdrag_set_image`, `Rtray_set_icon`, `Rmap_view_set_tile`, `Rpdf_document_draw_image`, `Rtest_compare_pixels`, and the manual `Rimage_encode_png`). Two consecutive `const uint8_t*` RGBA buffers are sized by the following `width`/`height` (`Rtest_compare_pixels`); a `uint8_t*` RGBA out-buffer is written back as `?string`. `const void*` plus a following `size_t` field is `?string` (`RDataItem`, `RHostServiceRequest`). A device callback's `const RPickedFile*` plus `count` is an array of `RPickedFile`.

Classes: one final class per struct of the headers (39 generated, with field tables in `src/gen/structs.c`, including `RDataItem`, `RPickedFile`, `RShareDesc`, `RHostServiceRequest`, `RNotificationAction`), plus `RPainter`, `RAllocator`, `RActionContext` (not constructible), `RCapture`, `RBackendVTable`, `RHostPlatformDesc` (in `stubs/manual.stub.php`).

Translations are the spec's list and nothing else. The ones found by testing:

* Every struct pointer parameter is `?T`: Raven checks `NULL` for all of them (the 18 non-const ones were read in its source).
* A `const char*` followed by a `size_t` is sized text (`Rxml_document_parse`, `Rwidget_create_from_xml`, `Rfont_create` and eight more): the size may not pass the string's end.
* Fixed C arrays default to `[]` in the stub (gen_stub cannot default a property to a non-empty array); every constructor fills the ones not given with N zeros.
* Out-structs are written back after the call; a by-reference out-parameter is `?int` / `?float` / `?string`.
