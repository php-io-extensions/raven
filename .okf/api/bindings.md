---
type: API
title: Bindings
description: What ext-raven binds from Raven.h, the translations from C, and the five functions it leaves out.
resource: stubs/
tags: [raven, api]
status: draft
generated: { by: cursor-grok/4.6, at: 2026-12-22T21:15:00Z }

sources:
  - id: stubs
    resource: stubs/
    title: one stub per Raven header, plus manual.stub.php
  - id: spec
    resource: docs/superpowers/specs/2026-11-12-raven-design.md
    title: design spec, Names and translations
---

# Bindings

Every function `Raven.h` declares (its 24 headers, 1,805 `RAVEN_API` functions) under the C name, except `Rmemory_alloc`, `Rmemory_realloc`, `Rmemory_free`, `Rpixels_alloc`, `Rpixels_free`: raw memory has no PHP meaning. 1,777 are generated into `src/gen/<header>.c`, 23 are written in `src/manual.c` (lifecycle, allocator, Raven-owned memory including `Rpdf_document_save_memory`, `Rclipboard_get_data`, `Rdiff_unified`, `Rmermaid_view_to_svg`, `Rmermaid_check_message`, `Rimage_decode_frame`, `Rclipboard_get_image` and `Rimage_encode_png`, foreign-thread callbacks, the backend and host-platform tables). Generated stubs copy the header comment of each function. `tests/CoverageTest.php` checks the set. Main `12df392` (library still 0.3.1) binds restored device answers after a restart (`Rdevice_set_restored_callback`, `Rhost_service_restored`, `RDeviceRequest`, `RDeviceRestoredCallback`) plus VideoView and media players (`R_WIDGET_VIDEO_VIEW`, `Rmedia_is_supported` / `Rmedia_get_backend_name`, `Rmedia_player_*`, `Rsound_play` / `Rsound_stop_all`, `Rvideo_view_*`, `Rtest_set_fake_media`, `RMediaState`, `RMediaEvent`, `RMediaEventCallback`, `RVideoViewFullscreenCallback`) plus RichTextEditor (`R_WIDGET_RICH_TEXT_EDITOR`, `Rrich_text_editor_create`, `Rrich_text_editor_set_markdown` / `Rrich_text_editor_get_markdown`, `Rrich_text_editor_set_html` / `Rrich_text_editor_get_html`, the other `Rrich_text_editor_*` calls, `RRichTextStyle`, `RRichTextBlock`, `RRichTextChangedCallback`, `RRichTextLinkCallback`) and `Rwindow_get_count` / `Rwindow_get_at`, plus TreeTable (`R_WIDGET_TREE_TABLE`, `Rtree_table_add_node` / `Rtree_table_insert_node` / `Rtree_table_remove_node` / `Rtree_table_move_node`, `Rtree_table_set_virtual` and the other `Rtree_table_*` calls, `RTreeTableExpandCallback` / `RTreeTableChildCountCallback` / `RTreeTableChildCallback` / `RTreeTableHasChildrenCallback` / `RTreeTableNodeTextCallback` / `RTreeTableNodeIconCallback`), plus DatePicker range selection (`Rdate_picker_set_selection_mode` / `Rdate_picker_get_selection_mode`, `Rdate_picker_set_selection` / `Rdate_picker_get_selection`, `Rdate_picker_clear_selection`, `Rdate_picker_get_selection_instants`, `Rdate_picker_set_selection_callback`, `Rdate_picker_set_month_count` / `Rdate_picker_get_month_count`, `Rdate_picker_set_selection_limits`, `Rdate_picker_set_placeholder`, `Rdate_picker_add_preset` / `Rdate_picker_clear_presets` / `Rdate_picker_get_preset_count`, `RDateSelectionMode`, `RDateSelectionCallback`), plus remembered windows and layout (`Rapp_set_id`, `Rwindow_set_remember` / `Rwindow_get_remember`, `Rwindow_save_state` / `Rwindow_restore_state`, `Rwidget_set_remember` / `Rwidget_get_remember`, `Rstate_set_string` / `Rstate_get_string`, `Rstate_clear`, `Rstate_save`, `Rstate_set_path` / `Rstate_get_path`, `Rstate_set_save_delay`, `RRemember`), MermaidView and Markdown `mermaid` blocks (`Rmermaid_view_*`, `Rmermaid_check`, `Rlabel_set_mermaid` / `Rlabel_get_mermaid`), `raven_device.h` (permissions, pickers, camera, haptics, share), DiffView / `Rdiff_unified`, SystemWebView, table checkbox/progress columns, ComboBox editable/searchable, TextEditor search/replace and folding, spell check, animated GIF/APNG (`Rimage_decode_frame`), clipboard images and `RDataItem`, notification actions, time zones, and host-platform device services. Two consecutive `const uint8_t*` RGBA buffers are sized by the following `width`/`height` (`Rtest_compare_pixels`); a `uint8_t*` RGBA out-buffer is written back as `?string`. `const void*` plus a following `size_t` field is `?string` (`RDataItem`, `RHostServiceRequest`). A device callback's `const RPickedFile*` plus `count` is an array of `RPickedFile`.

Classes: one final class per struct of the headers (39 generated, with field tables in `src/gen/structs.c`, including `RDataItem`, `RPickedFile`, `RShareDesc`, `RHostServiceRequest`, `RNotificationAction`), plus `RPainter`, `RAllocator`, `RActionContext` (not constructible), `RCapture`, `RBackendVTable`, `RHostPlatformDesc` (in `stubs/manual.stub.php`).

Translations are the spec's list and nothing else. The ones found by testing:

* Every struct pointer parameter is `?T`: Raven checks `NULL` for all of them (the 18 non-const ones were read in its source).
* A `const char*` followed by a `size_t` is sized text (`Rxml_document_parse`, `Rwidget_create_from_xml`, `Rfont_create` and eight more): the size may not pass the string's end.
* Fixed C arrays default to `[]` in the stub (gen_stub cannot default a property to a non-empty array); every constructor fills the ones not given with N zeros.
* 32-bit PHP: a `uint32_t` (`Rid`, `Ruint`, colors, flags), an address and a `uint64_t` argument cross by their 32 bits, so `R_INVALID_ID` is -1 and an id of handle type 8 or more is negative. A `uint64_t` struct field is `int|string`, its decimal digits past `PHP_INT_MAX`; `size_t` fields have their own kind (`RAVEN_F_SIZE`), four bytes wide there. Raven narrows Vulkan image views, samplers and the render pass to pointer width itself (`vk_public.c`, `vk_frame.c`).
* Out-structs are written back after the call; a by-reference out-parameter is `?int` / `?float` / `?string`.
